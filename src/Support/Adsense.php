<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Google AdSense. Tiap website menyimpan ID penerbitnya sendiri; CMS yang memasang tanda verifikasi, ads.txt, dan kode iklan.
 * Tenant di subdomain platform memakai akun domain utama, karena Google hanya menerima domain sendiri.
 */
class Adsense
{
    /** Setelan milik satu website. */
    private const OPSI = 'adsense';

    /** Setelan domain utama untuk website tenant, disimpan sebagai opsi induk. */
    private const OPSI_TENANT = 'adsense_tenant';

    public const HALAMAN = [
        'beranda' => ['Beranda', 'Halaman depan website'],
        'tulisan' => ['Isi tulisan', 'Halaman baca berita, artikel, dan sejenisnya'],
        'daftar' => ['Daftar dan arsip', 'Daftar isi, kategori, tag, dan pencarian'],
        'halaman' => ['Halaman tetap', 'Seperti Tentang Kami dan Kontak'],
    ];

    /** Kategori yang sebaiknya tanpa iklan, jadi tidak ikut terpilih sejak awal. */
    private const TANPA_IKLAN = ['Pemerintahan', 'Desa', 'Sekolah'];

    /* ---------- Setelan ---------- */

    /** @return array{id:?string,aktif:bool,halaman:array<int,string>,tutup:array<int,string>} */
    public static function setelan(): array
    {
        return self::rapikan(SiteOption::baca(self::OPSI));
    }

    public static function simpan(array $isi): void
    {
        SiteOption::tulis(self::OPSI, json_encode(self::rapikan($isi)));
    }

    /** Hanya bila ADS_TOOLS=true di .env. Tenant juga harus diizinkan. */
    public static function boleh(): bool
    {
        return config('modules.ads_tools') && self::punyaSendiri();
    }

    private static function punyaSendiri(): bool
    {
        return !config('modules.multisite_enabled') || is_main_domain() || (self::diizinkan() && !DemoMode::aktif());
    }

    private static function diizinkan(): bool
    {
        return SiteOption::baca('izin_adsense') === '1';
    }

    /** @return array{id:?string,aktif:bool,halaman:array<int,string>,tutup:array<int,string>,kategori:array<int,string>,tanpa_kategori:bool} */
    public static function setelanTenant(): array
    {
        $isi = self::uraikan(app()->bound('default.options') ? (app('default.options')[self::OPSI_TENANT] ?? null) : null);

        return self::rapikan($isi) + [
            'kategori' => isset($isi['kategori']) ? SiteCategory::chosen((array) $isi['kategori']) : array_values(array_diff(array_keys(SiteCategory::all()), SiteCategory::chosen(self::TANPA_IKLAN))),
            'tanpa_kategori' => !empty($isi['tanpa_kategori']),
        ];
    }

    public static function simpanTenant(array $isi): void
    {
        self::tulisInduk(self::OPSI_TENANT, json_encode(self::rapikan($isi) + ['kategori' => array_values($isi['kategori'] ?? []), 'tanpa_kategori' => !empty($isi['tanpa_kategori'])]));
    }

    /** Opsi induk dibaca semua tenant, jadi simpanan sementaranya ikut dibuang. */
    public static function tulisInduk(string $nama, string $nilai): void
    {
        DB::table('options')->updateOrInsert(['name' => $nama, 'tenant_id' => null], ['value' => $nilai, 'autoload' => 1]);
        Cache::forget('tenant:master:' . parse_url(config('app.url'), PHP_URL_HOST) . ':options');
        app()->forgetInstance('default.options');
    }

    /** ID penerbit dari apa pun yang ditempel: "pub-…", "ca-pub-…", atau seluruh kode dari Google. */
    public static function ambilId(?string $teks): ?string
    {
        return preg_match('/(?<![\w-])(?:ca-)?pub-(\d{16})(?!\d)/i', (string) $teks, $cocok) ? 'pub-' . $cocok[1] : null;
    }

    private static function uraikan(mixed $isi): array
    {
        $isi = is_string($isi) ? json_decode($isi, true) : $isi;

        return is_array($isi) ? $isi : [];
    }

    private static function rapikan(mixed $isi): array
    {
        $isi = self::uraikan($isi);
        $id = self::ambilId(is_string($isi['id'] ?? null) ? $isi['id'] : null);

        return [
            'id' => $id,
            'aktif' => $id && !empty($isi['aktif']),
            'halaman' => array_values(array_intersect(array_keys(self::HALAMAN), (array) ($isi['halaman'] ?? ['beranda', 'tulisan', 'daftar']))),
            'tutup' => array_values(array_filter((array) ($isi['tutup'] ?? []), 'is_string')),
        ];
    }

    /* ---------- Domain ---------- */

    /** Alamat utama website ini: domain sendiri yang sudah terpasang, atau alamat tenantnya. */
    public static function domain(): string
    {
        if (config('modules.multisite_enabled') && !is_main_domain() && app()->has('tenant')) {
            $parkir = SiteOption::baca('parked_domain');
            $sah = in_array(SiteOption::baca('parked_domain_status'), ['verified', null], true);

            return self::tanpaWww($parkir && $sah ? $parkir : (string) tenant()->domain);
        }

        return self::tanpaWww(request()->getHost());
    }

    public static function subdomainUtama(string $host): bool
    {
        $utama = self::tanpaWww((string) parse_url(config('app.url'), PHP_URL_HOST));

        return $utama !== '' && str_ends_with(self::tanpaWww($host), '.' . $utama);
    }

    private static function tanpaWww(string $host): string
    {
        return preg_replace('/^www\./', '', strtolower($host));
    }

    /* ---------- Yang berlaku untuk pengunjung ---------- */

    /**
     * Setelan yang berlaku di website yang sedang dibuka, atau null bila tidak ada AdSense di sini.
     * Tanpa ADS_TOOLS=true, setelan di database diabaikan seluruhnya sehingga SPA bekerja seperti biasa.
     */
    public static function berlaku(): ?array
    {
        if (!config('modules.ads_tools')) {
            return null;
        }
        if (!config('modules.multisite_enabled') || is_main_domain()) {
            $isi = self::setelan();
        } elseif (!app()->has('tenant') || DemoMode::aktif()) {
            return null;
        } elseif (self::subdomainUtama(request()->getHost())) {
            $isi = self::setelanTenant();
            if (!$isi['aktif'] || PlatformAds::bebas() || !self::kategoriBoleh($isi, SiteOption::baca('category'))) {
                return null;
            }
        } else {
            $isi = self::diizinkan() ? self::setelan() : ['id' => null];
        }

        return $isi['id'] ? $isi : null;
    }

    public static function kategoriBoleh(array $isi, ?string $kategori): bool
    {
        $milik = SiteCategory::split($kategori);

        // Website dengan dua kategori hanya beriklan bila keduanya diizinkan
        return $milik ? !array_diff($milik, $isi['kategori']) : $isi['tanpa_kategori'];
    }

    /** Iklan menyala di website ini. Selama menyala, halaman dibuka dengan muat penuh karena iklan otomatis tidak mengikuti SPA. */
    public static function menyala(): bool
    {
        return (bool) (self::berlaku()['aktif'] ?? false);
    }

    public static function adsTxt(): ?string
    {
        $isi = self::berlaku();

        return $isi ? 'google.com, ' . $isi['id'] . ", DIRECT, f08c47fec0942fa0\n" : null;
    }

    /** Tanda verifikasi dipasang begitu ID diisi; kode iklannya hanya di halaman yang dipilih. */
    public static function pasang(string $html, Response $balasan): string
    {
        if (!($isi = self::berlaku()) || TemplatePreview::active() || PostPreview::aktif() || ($di = stripos($html, '</head>')) === false) {
            return $html;
        }
        $kode = '<meta name="google-adsense-account" content="ca-' . $isi['id'] . '">';
        if ($balasan->getStatusCode() === 200 && self::halamanBoleh($isi, $html)) {
            $kode .= '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-' . $isi['id'] . '" crossorigin="anonymous"></script>';
        }

        return substr_replace($html, $kode, $di, 0);
    }

    private static function halamanBoleh(array $isi, string $html): bool
    {
        if (!$isi['aktif'] || !request()->isMethod('GET') || is_custom_web_route_matched() || str_contains($html, 'error-code')) {
            return false;
        }
        [$jenis, $modul] = self::halamanKini();

        return $jenis && in_array($jenis, $isi['halaman'], true) && !in_array($modul, $isi['tutup'], true);
    }

    /** Jenis halaman publik yang sedang dibuka beserta modulnya. Tulisan ber-PIN baru dihitung setelah PIN-nya benar. */
    public static function halamanKini(): array
    {
        if (request()->is('/')) {
            return ['beranda', null];
        }
        if ($buka = config('modules.tulisan_dibuka')) {
            return [$buka['post']->type === 'page' ? 'halaman' : 'tulisan', $buka['post']->type];
        }
        $rute = request()->route();
        if (!$rute || !str_contains((string) $rute->getAction('controller'), 'WebController@')) {
            return [null, null];
        }

        return match ($rute->getActionMethod()) {
            'index', 'category', 'archive', 'post_parent' => ['daftar', get_post_type()],
            'tags', 'search', 'author' => ['daftar', null],
            default => [null, null],
        };
    }
}
