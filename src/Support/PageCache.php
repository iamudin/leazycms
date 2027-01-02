<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman jadi yang disimpan di cache server (opsi `page_cache`, bawaannya mati), supaya kunjungan berikutnya tidak menyusun
 * template lagi. Pemeriksaan tenant, IP diblokir, dan batas kunjungan tetap berjalan lebih dulu, dan kunjungan tetap dihitung.
 *
 * Yang disimpan hanya halaman yang isinya sama untuk semua orang. Pengunjung yang login, pernah mengisi sesuatu, atau membawa
 * penanda dari website ini selalu mendapat halaman yang disusun baru. Simpanan satu website kedaluwarsa serentak saat isinya
 * berubah, karena nomor versinya ikut menjadi bagian kuncinya.
 */
class PageCache
{
    public const OPSI = 'page_cache';

    private const HALAMAN = ['home', 'index', 'detail', 'category', 'archive', 'post_parent', 'tags', 'author'];

    /** Batas akhir bila ada perubahan yang tidak lewat CMS, misalnya berkas template diganti langsung di server. */
    private const UMUR = 600;

    /** Redis dipakai bersama semua tenant, jadi satu website tidak boleh menghabiskannya. */
    private const MAKS_HALAMAN = 300;

    private const MAKS_UKURAN = 153600;

    private const TANDA_TOKEN = '%%lz-token-pengunjung%%';

    /** Isi sesi yang dimiliki semua pengunjung. Selain ini berarti halamannya bisa berbeda, misalnya ada keranjang belanja. */
    private const SESI_UMUM = ['_token', '_previous', '_flash'];

    public static function menyala(): bool
    {
        return in_array((string) get_option(self::OPSI), ['1', 'Y'], true);
    }

    /** Kunci simpanan untuk permintaan ini, atau null bila harus disusun baru. */
    public static function kunci(Request $request): ?string
    {
        if (!$request->isMethod('GET') || !self::menyala() || !self::umum($request)) {
            return null;
        }
        $rute = $request->route();
        if (!$rute || !str_ends_with(strtok((string) $rute->getAction('controller'), '@'), '\WebController') || !in_array($rute->getActionMethod(), self::HALAMAN, true)
            || is_custom_web_route_matched() || is_plugin_domain($request->getHost())) {
            return null;
        }
        $tanya = $request->query();
        if ($tanya && (array_keys($tanya) !== ['page'] || !is_string($tanya['page']) || !preg_match('/^[1-9]\d{0,3}$/', $tanya['page']))) {
            return null;
        }
        if ($request->ajax() || $request->expectsJson() || strlen($request->path()) > 250 || FastPages::diambilAwal($request)
            || DemoMode::aktif() || TemplatePreview::active() || PostPreview::aktif() || collect(config('modules.no_cache_for_route', []))->contains(fn ($pola) => $request->is($pola))) {
            return null;
        }

        return 'lz-hal:' . sha1(json_encode([
            self::versi(self::tenant()), $request->getSchemeAndHttpHost(), $request->getPathInfo(), $tanya['page'] ?? null,
            // Dua bentuk halaman yang berbeda: dimuat penuh, atau dipanggil dari halaman lain di website yang sama
            SpaNavigate::isNavigateRequest(), FastPages::pindahHalaman($request),
        ]));
    }

    public static function ambil(string $kunci, Request $request): ?Response
    {
        $ada = Cache::get($kunci);
        if (!is_array($ada) || !isset($ada['isi'])) {
            return null;
        }
        $isi = @gzuncompress($ada['isi']);
        if (!is_string($isi)) {
            return null;
        }
        $balasan = response(str_replace(self::TANDA_TOKEN, $request->session()->token(), $isi));
        foreach ($ada['kepala'] as $nama => $nilai) {
            $balasan->headers->set($nama, $nilai);
        }
        self::hitung($ada, $request);

        return $balasan;
    }

    /** Dipanggil setelah halaman disusun. Baru disimpan pada kunjungan kedua, supaya halaman yang jarang dibuka tidak memenuhi cache. */
    public static function simpan(string $kunci, Request $request, Response $balasan): void
    {
        if ($balasan->getStatusCode() !== 200 || strtolower((string) $balasan->headers->get('Content-Type')) !== 'text/html; charset=utf-8'
            || !self::umum($request) || PostLock::terbatas($request) || PostLock::halamanKode($request)) {
            return;
        }
        foreach ($balasan->headers->getCookies() as $kuki) {
            if (!in_array($kuki->getName(), [config('session.cookie'), 'XSRF-TOKEN'], true)) {
                return;
            }
        }
        if (Cache::add($kunci . ':1', 1, self::UMUR)) {
            return;
        }
        $isi = (string) $balasan->getContent();
        $sesi = $request->session();
        // Selain token formulir, tidak boleh ada tanda milik satu pengunjung di dalam halaman
        if ($isi === '' || str_contains($isi, $sesi->getId()) || str_contains($isi, 'captcha-image/') || str_contains($isi, self::TANDA_TOKEN)) {
            return;
        }
        $padat = gzcompress(str_replace($sesi->token(), self::TANDA_TOKEN, $isi), 4);
        $jumlah = 'lz-hal-jumlah:' . self::tenant();
        Cache::add($jumlah, 0, self::UMUR);
        if (strlen($padat) > self::MAKS_UKURAN || Cache::increment($jumlah) > self::MAKS_HALAMAN) {
            return;
        }
        $rute = $request->route();
        $aksi = $rute->getActionMethod();
        $kepala = collect($balasan->headers->all())->except(['set-cookie', 'date', 'content-length'])->map(fn ($v) => $v[0])->all();
        Cache::put($kunci, [
            'isi' => $padat,
            'kepala' => $kepala,
            'post' => $aksi === 'detail' ? config('modules.data')?->id : null,
            'daftar' => in_array($aksi, ['tags', 'category'], true) ? [$aksi, (string) $rute->parameter('slug'), (string) get_post_type()] : null,
        ], self::UMUR);
    }

    /** Isi website ini berubah. Perubahan di website utama berlaku untuk semua, sebab iklan dan pengaturannya dipakai bersama. */
    public static function segarkan(?int $tenant = null): void
    {
        $tenant = config('modules.multisite_enabled') ? (int) $tenant : 0;
        Cache::forever('lz-hal-versi:' . ($tenant > 1 ? $tenant : 0), bin2hex(random_bytes(6)));
    }

    public static function segarkanSitusIni(): void
    {
        self::segarkan(self::tenant());
    }

    /** Simpanan dibuang begitu salah satu data ini berubah, dari mana pun asalnya. */
    public static function pasang(): void
    {
        \Illuminate\Support\Facades\Event::listen([\Illuminate\Cache\Events\KeyForgotten::class, \Illuminate\Cache\Events\KeyForgetFailed::class], fn ($e) => self::ikutCacheTenant((string) $e->key));
        $model = [
            \Leazycms\Web\Models\Post::class, \Leazycms\Web\Models\Category::class, \Leazycms\Web\Models\Tag::class, \Leazycms\Web\Models\Option::class,
            \Leazycms\Web\Models\PollingTopic::class, \Leazycms\Web\Models\PollingOption::class, \Leazycms\Web\Models\PollingResponse::class,
            \Leazycms\Web\Models\Tenant::class, \Leazycms\FLC\Models\Comment::class,
        ];
        foreach ($model as $kelas) {
            if (!class_exists($kelas)) {
                continue;
            }
            $segarkan = function ($baris) {
                $tenant = $baris instanceof \Leazycms\Web\Models\Tenant ? $baris->id : $baris->getAttribute('tenant_id');
                self::segarkan((int) ($tenant ?? self::tenant()));
            };
            $kelas::saved($segarkan);
            $kelas::deleted($segarkan);
        }
    }

    /**
     * Dashboard pelanggan dan pembayaran mengubah tema, domain, atau paket langsung di database, lalu membuang cache
     * `tenant:{domain}`. Halaman domain itu ikut dibuang pada saat yang sama.
     */
    public static function ikutCacheTenant(string $kunci): void
    {
        if (preg_match('/^tenant:([a-z0-9-]+(?:\.[a-z0-9-]+)+)(?::options)?$/i', $kunci, $m)) {
            Cache::put('lz-hal-versi:' . strtolower($m[1]), bin2hex(random_bytes(6)), self::UMUR * 2);
        }
    }

    /** Setelah ada yang disimpan dari panel. Banyak bagian panel menulis langsung ke database tanpa lewat model. */
    public static function setelahDisimpan(Request $request, Response $balasan): void
    {
        $nama = (string) Route::currentRouteName();
        if (!$request->isMethodSafe() && Auth::check() && $balasan->getStatusCode() < 400 && !preg_match('/datatable|visitor|notif|preview|cetak|print|media\.list|filter_options/i', $nama)) {
            self::segarkanSitusIni();
        }
    }

    private static function tenant(): int
    {
        return config('modules.multisite_enabled') && app()->has('tenant') ? (int) tenant()?->id : 0;
    }

    /** Versi website ini dan versi website utama. Yang hilang dari cache diganti nomor baru, tidak kembali ke nomor lama. */
    private static function versi(int $tenant): string
    {
        $nomor = $tenant > 1 ? [0, $tenant] : [0];
        $ada = Cache::many(array_map(fn ($n) => 'lz-hal-versi:' . $n, $nomor));
        foreach ($nomor as $n) {
            if (empty($ada['lz-hal-versi:' . $n])) {
                self::segarkan($n);
                $ada['lz-hal-versi:' . $n] = Cache::get('lz-hal-versi:' . $n);
            }
        }

        return implode('.', $ada) . '.' . Cache::get('lz-hal-versi:' . strtolower(request()->getHost())) . '.' . @filemtime(__DIR__ . '/../version');
    }

    /** Pengunjung biasa: tidak login, sesinya kosong, dan tidak membawa penanda yang dibuat website ini. */
    private static function umum(Request $request): bool
    {
        if (Auth::check() || !$request->hasSession()) {
            return false;
        }
        $sesi = $request->session()->all();
        if (array_diff(array_keys($sesi), self::SESI_UMUM) || !empty($sesi['_flash']['old']) || !empty($sesi['_flash']['new'])) {
            return false;
        }
        // Penanda dari pihak lain tidak terenkripsi, jadi Laravel sudah mengosongkannya
        foreach ($request->cookies->all() as $nama => $isi) {
            if ($isi !== null && $isi !== '' && !in_array($nama, [config('session.cookie'), 'XSRF-TOKEN'], true)) {
                return false;
            }
        }

        return true;
    }

    private static function hitung(array $ada, Request $request): void
    {
        config(['modules.hitung_post' => $ada['post'] ?? null]);
        app(\Leazycms\Web\Middleware\TrackVisitor::class)->catat($request);
        if ($daftar = $ada['daftar'] ?? null) {
            dispatch(function () use ($daftar) {
                [$jenis, $slug, $modul] = $daftar;
                $baris = $jenis === 'tags' ? \Leazycms\Web\Models\Tag::whereSlug(strtolower($slug))->first() : \Leazycms\Web\Models\Category::whereType($modul)->whereSlug($slug)->first();
                if ($baris) {
                    $baris->timestamps = false;
                    $baris->increment('visited');
                }
            })->afterResponse();
        }
    }
}
