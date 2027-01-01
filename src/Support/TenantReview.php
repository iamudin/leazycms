<?php

namespace Leazycms\Web\Support;

use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\User;

/**
 * Masa tinjau website baru: pemiliknya sudah bisa mengisi lewat panel, pengunjung belum bisa membukanya.
 *
 * Catatannya disimpan sebagai pengaturan milik website utama, bukan milik tenant, supaya tenant tidak bisa
 * menyetujui dirinya sendiri lewat pengaturan atau pemulihan backup. Tidak ada catatan berarti sudah disetujui.
 */
class TenantReview
{
    public const MENUNGGU = 'menunggu';

    public const DITOLAK = 'ditolak';

    private const AWALAN = 'tinjau_tenant_';

    private const CACHE = 'tinjau_tenant';

    /** Keadaan panel pendaftar selama ditinjau. */
    public const TERBUKA = 'terbuka';

    public const PENGATURAN = 'pengaturan';

    public const TERKUNCI = 'terkunci';

    private const OPSI_PANEL = 'tinjau_panel';

    /** Nama yang sering ditiru penipu. Hanya memberi tanda; keputusannya tetap pada admin. */
    private const TIRUAN = [
        'bank' => '/\b(bank|bca|bri|brimo|bni|btn|bsi|cimb|danamon|permata|ocbc|maybank|jenius|livin|mybca|klikbca)\b|klikbca|mybca|brimo|bankmandiri|bankbri|bankbca|bankbni|livinmandiri|seabank/',
        'dompet digital atau pinjaman' => '/\b(ovo|gopay|linkaja|shopeepay|paypal|dana (kaget|bantuan|gratis|login|premium)|kredivo|akulaku|pinjol|pinjaman)\b|danakaget|shopeepay|linkaja|paypal|akulaku|kredivo/',
        'toko online besar' => '/shopee|tokopedia|lazada|bukalapak|blibli|tiktokshop|\btiktok\b/',
        'instansi negara' => '/\b(bpjs|pln|pertamina|polri|polda|polres|polsek|tni|kpk|kpu|djp|pajak|bansos|kemenkeu|kemensos|kemenkes|kominfo|komdigi|kejaksaan|imigrasi|bea cukai|samsat|dukcapil|kementerian)\b|bpjs|bansos|djponline|kemensos|kemenkeu|beacukai|dukcapil/',
        'layanan internet' => '/whatsapp|facebook|instagram|telegram|google|microsoft|netflix|\bapple\b|icloud/',
        'jasa kirim' => '/\b(jne|j&t|jnt|sicepat|anteraja|pos indonesia)\b|sicepat|anteraja|jntexpress/',
    ];

    private const PANCINGAN = '/hadiah|undian|pemenang|klaim|claim|\blogin\b|verifikasi|verification|\bverify\b|kuota gratis|kuotagratis|pulsa gratis|bantuan tunai|aktivasi|blokir kartu|upgrade akun|customer service|callcenter|call center/';

    private static function utama(): int
    {
        return ContentGuard::tenantUtama() ?: 1;
    }

    /** @return array<int, array{status: string, sejak: ?string, tanda: array<int, string>, alasan: ?string}> */
    public static function daftar(): array
    {
        if (!config('modules.multisite_enabled')) {
            return [];
        }

        return (array) Cache::rememberForever(self::CACHE, function () {
            $hasil = [];
            foreach (DB::table('options')->where('tenant_id', self::utama())->where('name', 'like', self::AWALAN . '%')->pluck('value', 'name') as $nama => $nilai) {
                $isi = json_decode((string) $nilai, true);
                $id = (int) substr($nama, strlen(self::AWALAN));
                if ($id && is_array($isi)) {
                    $hasil[$id] = ['status' => ($isi['status'] ?? '') === self::DITOLAK ? self::DITOLAK : self::MENUNGGU, 'sejak' => $isi['sejak'] ?? null, 'tanda' => (array) ($isi['tanda'] ?? []), 'alasan' => $isi['alasan'] ?? null] + (array_key_exists('unggah_semula', $isi) ? ['unggah_semula' => $isi['unggah_semula']] : []);
                }
            }

            return $hasil;
        });
    }

    public static function untuk(?int $id): ?array
    {
        return $id ? (self::daftar()[$id] ?? null) : null;
    }

    /** @return array<int, int> */
    public static function nomor(string $status): array
    {
        return array_keys(array_filter(self::daftar(), fn ($t) => $t['status'] === $status));
    }

    /** Dipanggil saat website baru dibuat oleh pendaftar. $halaman: halaman panel tempat admin memutuskannya, null bila admin sendiri yang menandainya. */
    public static function mulai(Tenant $tenant, ?string $keterangan = null, ?string $halaman = 'dashboard'): void
    {
        if (!config('modules.multisite_enabled') || (int) $tenant->id === self::utama()) {
            return;
        }
        $tanda = self::tanda((string) $tenant->name, (string) $tenant->domain, (string) $keterangan);
        self::simpan((int) $tenant->id, ['status' => self::MENUNGGU, 'sejak' => now()->toIso8601String(), 'tanda' => $tanda, 'alasan' => null, 'unggah_semula' => self::kecilkanUnggahan((int) $tenant->id)]);
        if ($halaman === null) {
            return;
        }
        rescue(fn () => Notification::create([
            'title' => $tanda ? 'Pendaftar baru perlu diperhatikan' : 'Pendaftar baru menunggu ditinjau',
            'message' => Str::limit(strip_tags((string) $tenant->name), 60) . ' di ' . $tenant->domain . '. ' . ($tanda ? implode('. ', $tanda) . '.' : 'Setujui supaya bisa dibuka pengunjung.'),
            'type' => 'tenant', 'url' => main_domain(admin_path() . '/' . $halaman), 'is_read' => false, 'user_id' => null,
        ]));
    }

    /** @return string Kalimat hasilnya. */
    public static function putuskan(Tenant $tenant, bool $setuju, ?string $alasan = null): string
    {
        $baris = self::untuk((int) $tenant->id);
        if (!$baris || (!$setuju && $baris['status'] === self::DITOLAK)) {
            throw new DomainException('Website ini sudah diputuskan. Muat ulang halaman untuk melihat keadaannya.');
        }
        $alasan = trim(strip_tags((string) $alasan)) ?: null;
        if ($setuju) {
            self::kembalikanUnggahan((int) $tenant->id, $baris);
        }
        $setuju ? self::lupakan((int) $tenant->id) : self::simpan((int) $tenant->id, ['status' => self::DITOLAK, 'alasan' => $alasan] + $baris);

        rescue(function () use ($tenant, $setuju, $alasan) {
            $dasar = (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https') . '://' . $tenant->domain . '/';
            foreach (User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('level', 'admin')->pluck('id') as $id) {
                Notification::create([
                    'title' => $setuju ? 'Website Anda sudah disetujui' : 'Website Anda belum disetujui',
                    'message' => $setuju ? 'Pengunjung sekarang bisa membuka ' . $tenant->domain . '.' : ($alasan ? 'Alasannya: ' . Str::limit($alasan, 200) : 'Hubungi pengelola untuk mengetahui alasannya.'),
                    'type' => 'tenant', 'url' => $dasar . admin_path() . '/dashboard', 'is_read' => false, 'user_id' => $id,
                ]);
            }
        });

        return $tenant->name . ($setuju ? ' disetujui dan sudah bisa dibuka pengunjung.' : ' ditolak. Pengunjung tidak bisa membukanya.');
    }

    public static function lupakan(int $id): void
    {
        DB::table('options')->where('tenant_id', self::utama())->where('name', self::AWALAN . $id)->delete();
        Cache::forget(self::CACHE);
    }

    /** @return ?string batas unggahan sebelum ditinjau, null bila belum diatur sendiri */
    private static function kecilkanUnggahan(int $id): ?string
    {
        // Ditinjau ulang: 1 MB yang sekarang bukan nilai asalnya
        $lama = self::daftar()[$id] ?? null;
        $semula = $lama && array_key_exists('unggah_semula', $lama) ? $lama['unggah_semula']
            : DB::table('options')->where('tenant_id', $id)->where('name', 'max_upload_mb')->value('value');
        SiteOption::tulis('max_upload_mb', (string) MediaQuota::TINJAU_MB, $id);

        return $semula === null || (string) $semula === '' ? null : (string) $semula;
    }

    private static function kembalikanUnggahan(int $id, array $baris): void
    {
        $kini = DB::table('options')->where('tenant_id', $id)->where('name', 'max_upload_mb')->value('value');
        // Bila admin sudah mengubahnya di menu Tenants selama ditinjau, pilihannya yang dipakai
        if (array_key_exists('unggah_semula', $baris) && (int) $kini === MediaQuota::TINJAU_MB) {
            SiteOption::tulis('max_upload_mb', (string) $baris['unggah_semula'], $id);
        }
    }

    /** Pilihan admin website utama di pengaturan pendaftaran. */
    public static function panel(): string
    {
        $nilai = Cache::rememberForever(self::OPSI_PANEL, fn () => (string) DB::table('options')->where('tenant_id', self::utama())->where('name', self::OPSI_PANEL)->value('value'));

        return in_array($nilai, [self::TERBUKA, self::TERKUNCI], true) ? $nilai : self::PENGATURAN;
    }

    public static function aturPanel(string $nilai): void
    {
        $nilai = in_array($nilai, [self::TERBUKA, self::PENGATURAN, self::TERKUNCI], true) ? $nilai : self::PENGATURAN;
        DB::table('options')->updateOrInsert(['tenant_id' => self::utama(), 'name' => self::OPSI_PANEL], ['value' => $nilai, 'autoload' => 0]);
        Cache::forget(self::OPSI_PANEL);
    }

    /** Penguncian panel website yang sedang dibuka. Website yang ditolak selalu terkunci penuh. */
    public static function kunci(): string
    {
        $tinjau = config('modules.multisite_enabled') && !is_main_domain() ? self::untuk((int) tenant()?->id) : null;

        return !$tinjau ? self::TERBUKA : ($tinjau['status'] === self::DITOLAK ? self::TERKUNCI : self::panel());
    }

    /** Yang tetap terbuka saat pengaturan dikunci, selain semua modul konten. Yang tidak tertulis di sini ditolak. */
    private const BUKA = [
        'login', 'login.latar', 'logout', 'panel.dashboard', 'visitor.data', 'panel.search', 'user.account', 'menu-target', 'global.media.list',
        'upload_image_summernote', 'upload_file_summernote', 'print.posts', 'posts.filter_options', 'comments', 'comments.tindak', 'comments.balas', 'comments.get',
    ];

    private const BUKA_KELOMPOK = ['notifications', 'media-manager', 'post', 'tag', 'polling'];

    /** Apakah pengguna yang sudah masuk boleh membuka alamat ini selama websitenya ditinjau. */
    public static function panelBoleh(Request $request, string $kunci): bool
    {
        $nama = (string) $request->route()?->getName();
        if ($kunci === self::TERBUKA || in_array($nama, ['login', 'login.latar', 'logout'], true)) {
            return true;
        }
        $dasar = strtolower(admin_path());
        $jalur = strtolower(rawurldecode($request->path()));
        $panel = $jalur === $dasar || str_starts_with($jalur, $dasar . '/');
        $tulis = !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        if ($kunci === self::TERKUNCI) {
            return !$panel && !$tulis && !in_array($nama, ['media.upload', 'media.destroy'], true);
        }
        if (!$panel) {
            return !$tulis || in_array($nama, ['media.upload', 'media.destroy', 'pollingsubmit'], true) || in_array('public', (array) $request->route()?->gatherMiddleware(), true);
        }
        $depan = Str::before($nama, '.');

        return in_array($nama, self::BUKA, true) || in_array($depan, self::BUKA_KELOMPOK, true) || ($depan !== '' && (bool) get_module($depan));
    }

    private static function simpan(int $id, array $isi): void
    {
        DB::table('options')->updateOrInsert(['tenant_id' => self::utama(), 'name' => self::AWALAN . $id], ['value' => json_encode($isi, JSON_UNESCAPED_UNICODE), 'autoload' => 0]);
        Cache::forget(self::CACHE);
    }

    /** Permintaan yang tetap dilayani selama ditinjau: masuk ke panel, panelnya, dan pratinjau oleh yang sudah masuk. */
    public static function boleh(Request $request): bool
    {
        $panel = strtolower(admin_path());
        $jalur = strtolower($request->path());

        return auth()->check() || $jalur === $panel || str_starts_with($jalur, $panel . '/') || $request->is('login-token/*', 'captcha/refresh', 'captcha-image/*');
    }

    /** @return array<int, string> Hal yang perlu diperhatikan admin dari nama dan alamatnya. */
    public static function tanda(string $nama, string $domain, string $keterangan = ''): array
    {
        $sub = Str::before(strtolower($domain), '.');
        $teks = strtolower($nama . ' | ' . str_replace('-', ' ', $sub) . ' | ' . str_replace('-', '', $sub));
        // "bc4", "sh0pee": angka pengganti huruf
        $teks .= ' | ' . strtr($teks, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's']);
        $hasil = [];
        foreach (self::TIRUAN as $jenis => $pola) {
            if (preg_match($pola, $teks)) {
                $hasil[] = 'Namanya mirip ' . $jenis;
            }
        }
        if (preg_match(self::PANCINGAN, $teks . ' | ' . strtolower($keterangan))) {
            $hasil[] = 'Memakai kata yang sering dipakai penipuan, seperti hadiah, klaim, atau verifikasi';
        }
        $post = new \Leazycms\Web\Models\Post();
        $post->forceFill(['title' => $nama . ' ' . str_replace('-', ' ', $sub), 'description' => $keterangan]);
        foreach (rescue(fn () => ContentScanner::nilai($post), [], false) as $a) {
            $hasil[] = $a['teks'];
        }

        return array_values(array_unique($hasil));
    }
}
