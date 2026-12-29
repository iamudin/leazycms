<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Izin akses API milik website yang sedang dibuka: kunci akses, modul yang dibuka, dan data yang dikirim tiap modul.
 * Tanpa kunci dan tanpa IP yang diizinkan, API tertutup.
 */
class ApiAccess
{
    private const OPSI_KUNCI = 'api_kunci';

    private const OPSI_MODUL = 'api_modul';

    private const OPSI_PAKAI = 'api_pakai';

    public const MAKS_KUNCI = 20;

    public const JUMLAH = 10;

    public const MAKS_JUMLAH = 100;

    /** Permintaan per menit untuk satu kunci atau satu alamat IP. */
    public const BATAS = 120;

    /** Huruf, angka, garis bawah, atau strip. Titik memisahkan paling banyak tiga tingkat, dan satu tingkat tidak boleh angka saja. */
    public const POLA_KUNCI = '/^(?!\d+(?:\.|$))[A-Za-z0-9_-]{1,60}(?:\.(?!\d+(?:\.|$))[A-Za-z0-9_-]{1,60}){0,2}$/D';

    /** Fitur premium: di website tenant, Akses API baru ada setelah dinyalakan domain utama (Tenant > Kapasitas & izin). */
    public static function boleh(): bool
    {
        return !config('modules.multisite_enabled') || is_main_domain()
            || (app()->bound('tenant.options') && (app('tenant.options')['allow_api'] ?? null) === '1');
    }

    private static function baca(string $opsi): array
    {
        $isi = json_decode((string) SiteOption::baca($opsi), true);

        return is_array($isi) ? $isi : [];
    }

    /* ---------- Modul ---------- */

    /** @return array<string, object> modul publik di website ini */
    public static function modul(): array
    {
        return collect(get_module())->where('active', true)->where('public', true)->where('name', '!=', 'page')
            ->reject(fn ($m) => disallow_modules($m->name))->keyBy('name')->all();
    }

    /**
     * "kolom" untuk daftar, "detail" untuk satu data. Pengaturan lama hanya punya "kolom", dan tetap berlaku untuk keduanya.
     *
     * @return array{buka: bool, jumlah: int, kolom: array<string, string>, detail: array<string, string>, diatur: bool}
     */
    public static function setelan(object $modul): array
    {
        $isi = self::baca(self::OPSI_MODUL)[$modul->name] ?? [];
        // Isian yang sudah dihapus dari modulnya tidak ikut lagi
        $katalog = ApiFields::katalog($modul);
        $sah = fn ($kolom) => is_array($kolom)
            ? array_filter(array_intersect_key($kolom, $katalog), fn ($k) => is_string($k) && preg_match(self::POLA_KUNCI, $k))
            : [];
        $kolom = $sah($isi['kolom'] ?? null);
        $detail = $sah($isi['kolom_detail'] ?? $isi['kolom'] ?? null);

        return [
            'buka' => (bool) ($isi['buka'] ?? !empty($modul->web->api)),
            'jumlah' => min(self::MAKS_JUMLAH, max(1, (int) ($isi['jumlah'] ?? self::JUMLAH))),
            'kolom' => $kolom ?: ApiFields::bawaan($modul, false),
            'detail' => $detail ?: ApiFields::bawaan($modul, true),
            'diatur' => $kolom || $detail,
        ];
    }

    public static function simpanModul(string $nama, array $ubah): void
    {
        $semua = self::baca(self::OPSI_MODUL);
        $semua[$nama] = array_filter(array_merge($semua[$nama] ?? [], $ubah), fn ($v) => $v !== null);
        SiteOption::tulis(self::OPSI_MODUL, (string) json_encode($semua));
    }

    /* ---------- Kunci ---------- */

    /** @return array<int, array{id: string, nama: string, awal: string, hash: string, modul: array, ip: array, aktif: bool, dibuat: string}> */
    public static function kunci(): array
    {
        return array_values(array_filter(self::baca(self::OPSI_KUNCI), fn ($k) => is_array($k) && isset($k['id'], $k['hash'])));
    }

    private static function simpanKunci(array $daftar): void
    {
        SiteOption::tulis(self::OPSI_KUNCI, (string) json_encode(array_values($daftar)));
    }

    /** Hanya sidik kuncinya yang disimpan, jadi kunci utuh cuma bisa dilihat sekali saat dibuat. */
    public static function buat(string $nama, array $modul, array $ip): string
    {
        $utuh = 'lz_' . Str::random(40);
        self::simpanKunci(array_merge(self::kunci(), [[
            'id' => Str::lower(Str::random(12)), 'nama' => $nama, 'awal' => substr($utuh, 0, 7), 'hash' => hash('sha256', $utuh),
            'modul' => $modul, 'ip' => $ip, 'aktif' => true, 'dibuat' => now()->toDateTimeString(),
        ]]));

        return $utuh;
    }

    public static function ubah(string $id, array $isi): bool
    {
        $daftar = self::kunci();
        $ke = array_search($id, array_column($daftar, 'id'), true);
        if ($ke === false) {
            return false;
        }
        $daftar[$ke] = array_merge($daftar[$ke], $isi);
        self::simpanKunci($daftar);

        return true;
    }

    public static function hapus(string $id): bool
    {
        $daftar = self::kunci();
        $sisa = array_filter($daftar, fn ($k) => $k['id'] !== $id);
        if (count($sisa) === count($daftar)) {
            return false;
        }
        self::simpanKunci($sisa);

        return true;
    }

    /** Alamat IP yang boleh tanpa kunci, seperti cara lama. Hanya dari domain utama, dan berlaku untuk semua website. */
    public static function ipBebas(): array
    {
        $ip = config('modules.multisite_enabled') ? (app()->bound('default.options') ? app('default.options')['allow_ip'] ?? null : null) : get_option('allow_ip');

        return is_string($ip) ? array_values(array_filter(array_map('trim', explode(',', $ip)))) : [];
    }

    /** Kunci yang benar-benar berlaku sekarang. */
    private static function berlaku(): array
    {
        return self::boleh() ? array_filter(self::kunci(), fn ($k) => !empty($k['aktif'])) : [];
    }

    public static function terbuka(): bool
    {
        return self::ipBebas() || self::berlaku();
    }

    /* ---------- Pemakaian ---------- */

    private static function barisPakai(): array
    {
        return ['name' => self::OPSI_PAKAI] + (config('modules.multisite_enabled') ? ['tenant_id' => tenant()->id] : []);
    }

    /** @return array<string, string> kunci => waktu terakhir dipakai */
    public static function pemakaian(): array
    {
        $isi = json_decode((string) DB::table('options')->where(self::barisPakai())->value('value'), true);

        return is_array($isi) ? $isi : [];
    }

    /** Dicatat paling sering lima menit sekali, langsung ke basis data tanpa mengosongkan cache pengaturan. */
    private static function catat(string $id): void
    {
        if (!Cache::add('api-pakai:' . $id, 1, 300)) {
            return;
        }
        $ada = array_flip(array_column(self::kunci(), 'id'));
        $isi = array_intersect_key(array_merge(self::pemakaian(), [$id => now()->toDateTimeString()]), $ada);
        DB::table('options')->updateOrInsert(self::barisPakai(), ['value' => json_encode($isi), 'autoload' => 0]);
    }

    /* ---------- Pemeriksaan ---------- */

    /** Alamat API: {modul}/api atau {modul}/api/{id}. */
    public static function jalur(Request $request): bool
    {
        return $request->segment(2) === 'api' && count($request->segments()) <= 3 && isset(self::modul()[$request->segment(1)]);
    }

    /** @return array{0: int, 1: string}|null alasan ditolak, atau null bila boleh */
    public static function tolak(Request $request, string $modul): ?array
    {
        $ip = (string) get_client_ip();
        $gagal = 'api-gagal:' . $ip;
        if (RateLimiter::tooManyAttempts($gagal, 30)) {
            return [429, 'Terlalu banyak percobaan yang ditolak. Coba lagi sebentar lagi.'];
        }
        $tolak = function (int $kode, string $pesan) use ($gagal) {
            RateLimiter::hit($gagal);

            return [$kode, $pesan];
        };

        if (!self::terbuka()) {
            return $tolak(404, 'API website ini belum dibuka.');
        }
        $dikirim = trim((string) ($request->bearerToken() ?: $request->header('X-API-Key')));
        $kunci = null;
        if ($dikirim !== '') {
            $sidik = hash('sha256', $dikirim);
            foreach (self::berlaku() as $k) {
                if (hash_equals((string) $k['hash'], $sidik)) {
                    $kunci = $k;
                }
            }
            if (!$kunci) {
                return $tolak(401, 'Kunci akses salah atau sudah dimatikan.');
            }
            if (!empty($kunci['ip']) && !in_array($ip, $kunci['ip'], true)) {
                return $tolak(403, 'Kunci ini tidak boleh dipakai dari alamat IP ' . $ip . '.');
            }
            if (!empty($kunci['modul']) && !in_array($modul, $kunci['modul'], true)) {
                return $tolak(403, 'Kunci ini tidak punya izin untuk data ini.');
            }
        } elseif (!in_array($ip, self::ipBebas(), true)) {
            return $tolak(401, 'Sertakan kunci akses di header Authorization: Bearer.');
        }

        $batas = 'api:' . ($kunci['id'] ?? $ip);
        if (RateLimiter::tooManyAttempts($batas, self::BATAS)) {
            return [429, 'Batas ' . self::BATAS . ' permintaan per menit sudah tercapai. Coba lagi sebentar lagi.'];
        }
        RateLimiter::hit($batas);
        if ($kunci) {
            rescue(fn () => self::catat($kunci['id']));
        }

        return null;
    }
}
