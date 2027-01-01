<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;

/**
 * Data yang dibutuhkan template supaya semua fiturnya tampil. Didaftarkan template lewat add_requirement() di
 * modules.blade.php, lalu yang belum terpenuhi ditampilkan sebagai himbauan di Dashboard admin.
 */
class TemplateNeeds
{
    /** Isian di menu Identitas Website (rute profile). */
    public const PROFIL = ['logo_organisasi', 'nama_organisasi', 'keterangan_organisasi', 'singkatan_organisasi', 'kelurahan', 'kecamatan',
        'kabupaten', 'provinsi', 'alamat', 'telepon', 'email', 'latitude', 'longitude', 'youtube', 'facebook', 'instagram', 'twitter',
        'whatsapp', 'jam_kerja_organisasi', 'visi', 'misi', 'welcome_speech'];
    /** Isian di Pengaturan › Umum (rute setting). */
    public const SETTING = ['site_title', 'site_description', 'site_meta_keyword', 'site_meta_description', 'logo', 'favicon', 'preview'];

    /** Tanpa ini pengunjung tidak tahu website siapa dan cara menghubunginya; menunya diberi titik kuning. */
    public const IDENTITAS_PENTING = ['nama_organisasi', 'logo_organisasi', 'alamat', 'whatsapp,telepon,email'];

    public static function identitasKurang(): bool
    {
        return !DemoMode::aktif() && collect(self::IDENTITAS_PENTING)
            ->contains(fn ($k) => collect(explode(',', $k))->every(fn ($o) => !is_scalar($n = get_option($o)) || trim((string) $n) === ''));
    }

    /**
     * Disimpan di container, bukan di config: isinya boleh berupa fungsi, dan fungsi di config membuat
     * `php artisan config:cache` gagal.
     */
    public static function daftarkan(string $nama, string|array $butuh, string $manfaat = ''): void
    {
        if (trim($nama) !== '' && $butuh) {
            app()->instance('template.needs', array_merge(self::semua(), [$nama => [$nama, $butuh, $manfaat]]));
        }
    }

    public static function semua(): array
    {
        return app()->bound('template.needs') ? app('template.needs') : [];
    }

    /**
     * Keadaan kebutuhan template untuk pengguna ini. Hanya admin yang bisa mengisi Identitas Website dan Pengaturan,
     * dan pengunjung akun demo tidak bisa mengubahnya, jadi keduanya tidak dihimbau.
     *
     * @return array{jumlah: int, kurang: array<int, array{nama: string, manfaat: string, url: ?string, tombol: string, kini: ?string}>}
     */
    public static function periksa(User $user): array
    {
        $hasil = ['jumlah' => 0, 'kurang' => []];
        if (!self::semua() || !$user->isAdmin() || DemoMode::aktif()) {
            return $hasil;
        }

        $modul = PanelModules::untuk($user)->pluck('name')->all();
        $terbit = self::terbit();
        foreach (self::semua() as [$nama, $butuh, $manfaat]) {
            try {
                $r = is_array($butuh) && isset($butuh['module']) ? self::modul($butuh, $modul, $terbit)
                    : (is_array($butuh) && isset($butuh['check']) ? self::khusus($butuh) : self::opsi((array) $butuh));
            } catch (\Throwable $e) {
                // Pemeriksaan buatan template yang rusak tidak boleh merusak Dashboard
                Log::warning("Kebutuhan template \"{$nama}\" gagal diperiksa: " . $e->getMessage());
                continue;
            }
            // Pengaturan dikunci selama website ditinjau, jadi yang dihimbau hanya isi modul
            if ($r === null || ($r !== true && !(is_array($butuh) && isset($butuh['module'])) && TenantReview::kunci() !== TenantReview::TERBUKA)) {
                continue;
            }
            $hasil['jumlah']++;
            if ($r !== true) {
                $hasil['kurang'][] = ['nama' => $nama, 'manfaat' => $manfaat] + $r + ['tombol' => 'Isi sekarang', 'kini' => null];
            }
        }

        return $hasil;
    }

    /**
     * 'a|b' cukup salah satu, ['a', 'b'] harus semuanya.
     *
     * @return array|true|null true = terpenuhi, null = tidak bisa diisi pengguna ini, array = belum terpenuhi
     */
    private static function opsi(array $syarat): array|true|null
    {
        foreach ($syarat as $pilihan) {
            $kunci = array_filter(array_map(fn ($k) => _us($k), explode('|', (string) $pilihan)));
            foreach ($kunci as $k) {
                // Sama dengan yang dibaca template, termasuk nilai bawaan dari add_option()
                $nilai = get_option($k);
                if (is_array($nilai) ? $nilai : trim((string) $nilai) !== '') {
                    continue 2;
                }
            }
            if (config('modules.multisite_enabled') && !is_main_domain()) {
                $kunci = array_filter($kunci, fn ($k) => !disallow_option_key($k));
            }

            return $kunci ? ['url' => self::halaman(reset($kunci))] : null;
        }

        return true;
    }

    /** Halaman panel tempat sebuah opsi diisi. `isi` membuat isiannya langsung dibuka dan disorot. */
    private static function halaman(string $kunci): ?string
    {
        foreach (config('modules.config.option', []) as $grup => $isian) {
            foreach (is_array($isian) ? $isian : [] as $f) {
                if (is_array($f) && $f && _us($f[0] ?? array_key_first($f)) === $kunci && ($f[1] ?? null) !== 'break') {
                    return $grup === 'template' ? route('appearance', ['isi' => $kunci]) : route('option', ['slug' => str($grup)->slug(), 'isi' => $kunci]);
                }
            }
        }

        return in_array($kunci, self::PROFIL, true) ? route('profile', ['isi' => $kunci])
            : (in_array($kunci, self::SETTING, true) ? route('setting', ['isi' => $kunci]) : null);
    }

    private static function modul(array $butuh, array $boleh, array $terbit): array|true|null
    {
        $m = $butuh['module'];
        if (!in_array($m, $boleh, true)) {
            return null;
        }
        $min = max(1, (int) ($butuh['min'] ?? 1));
        $ada = $terbit[$m] ?? 0;
        if ($ada >= $min) {
            return true;
        }
        $rute = Route::has($m . '.create') ? $m . '.create' : (Route::has($m) ? $m : null);

        return ['url' => $rute ? route($rute) : null, 'tombol' => 'Tambah', 'kini' => $min > 1 ? "Baru terbit {$ada} dari {$min}" : null];
    }

    private static function khusus(array $butuh): array|true
    {
        $url = $butuh['url'] ?? null;
        $url = $url instanceof \Closure ? $url() : $url;

        return $butuh['check']() ? true : ['url' => $url ? url($url) : null];
    }

    /** Jumlah konten terbit per modul, dihitung sekali saja. */
    private static function terbit(): array
    {
        $modul = collect(self::semua())->pluck(1)->filter(fn ($b) => is_array($b) && isset($b['module']))->pluck('module')->unique()->values();
        if ($modul->isEmpty()) {
            return [];
        }

        return Post::whereIn('type', $modul)->published()
            // Di domain utama, Post memuat konten semua tenant
            ->when(config('modules.multisite_enabled') && tenant(), fn ($q) => $q->where('tenant_id', tenant()->id))
            ->toBase()->selectRaw('type, COUNT(*) as n')->groupBy('type')->pluck('n', 'type')->map(fn ($n) => (int) $n)->all();
    }
}
