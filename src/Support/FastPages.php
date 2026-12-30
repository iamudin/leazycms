<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengganti SPA selama iklan AdSense menyala. Iklan otomatis butuh halaman yang benar-benar dimuat ulang, jadi
 * browser diminta mengambil halaman tujuan saat tautannya disentuh dan berpindah dengan transisi halus.
 *
 * Halaman yang baru diambil belum tentu dibuka: penghitung kunjungan dilewati dulu, lalu dijalankan oleh
 * halaman itu sendiri begitu tampil.
 */
class FastPages
{
    /** Hanya halaman ini yang boleh diambil lebih dulu. Tautan lain bisa punya akibat saat dibuka, misalnya mengisi keranjang. */
    private const HALAMAN = ['home', 'index', 'detail', 'category', 'archive', 'post_parent', 'tags', 'author'];

    /** Batas pengambilan awal per pengunjung setiap menit. */
    private const BATAS = 60;

    /** Browser membuang halaman yang tidak dibuka dalam 5 menit. */
    private const UMUR = 600;

    public static function aktif(): bool
    {
        return SpaNavigate::frontendEnabled() && Adsense::menyala();
    }

    /** Permintaan ini hanya persiapan dari browser, belum dibuka pengunjung. */
    public static function diambilAwal(?Request $request = null): bool
    {
        $request ??= request();

        return $request->isMethod('GET') && str_contains((string) $request->headers->get('Sec-Purpose'), 'prefetch') && self::aktif();
    }

    /** Pindah dari halaman lain di website ini, jadi layar pemuat tidak perlu muncul lagi. */
    public static function pindahHalaman(Request $request): bool
    {
        return self::aktif() && (self::diambilAwal($request) || parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) === $request->getHost());
    }

    /** Ditolak sebelum halamannya dijalankan; saat tautannya diklik, browser membukanya seperti biasa. */
    public static function ditolak(Request $request): ?Response
    {
        $rute = $request->route();
        $boleh = $rute && !is_custom_web_route_matched() && str_ends_with(strtok((string) $rute->getAction('controller'), '@'), '\WebController') && in_array($rute->getActionMethod(), self::HALAMAN, true);
        if (!$boleh || !RateLimiter::attempt('ambil-awal:' . get_client_ip(), self::BATAS, fn () => true)) {
            return self::tolak();
        }

        return null;
    }

    public static function tolak(): Response
    {
        return response('', 503)->header('Cache-Control', 'no-store');
    }

    public static function pasang(string $html, Response $balasan): string
    {
        if ($balasan->getStatusCode() !== 200 || !self::aktif() || !SpaNavigate::templatePageRendered() || TemplatePreview::active() || PostPreview::aktif()) {
            return $html;
        }
        if (($di = stripos($html, '</head>')) !== false) {
            $html = substr_replace($html, self::kepala(), $di, 0);
        }
        if (self::diambilAwal() && ($di = strripos($html, '</body>')) !== false) {
            $html = substr_replace($html, '<script>fetch(' . json_encode(route('lz.kunjungan', ['isi' => self::segel()], false), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ',{keepalive:true,cache:"no-store"}).catch(function(){});</script>', $di, 0);
        }

        return $html;
    }

    private static function kepala(): string
    {
        $aturan = ['prefetch' => [[
            'where' => ['and' => [
                ['href_matches' => '/*'],
                ['not' => ['href_matches' => ['/media/*', '/search*', '/lz-*']]],
                ['not' => ['selector_matches' => '[download],[target=_blank],[onclick],[href^="#"],[rel~=nofollow],[data-no-spa],[data-no-spa] *,[href*="?"]:not([href*="?page="])']],
            ]],
            'eagerness' => 'moderate',
        ]]];

        return '<style>@media (prefers-reduced-motion:no-preference){@view-transition{navigation:auto}::view-transition-old(root),::view-transition-new(root){animation-duration:.18s}}</style>'
            . '<script type="speculationrules">' . json_encode($aturan, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    }

    /* ---------- Menghitung kunjungan setelah halaman tampil ---------- */

    private static function segel(): string
    {
        $rute = request()->route();
        $aksi = $rute->getActionMethod();

        return Crypt::encryptString(json_encode([
            'host' => request()->getHost(),
            'path' => request()->path(),
            'asal' => request()->headers->get('referer'),
            'post' => $aksi === 'detail' ? config('modules.data')?->id : null,
            'daftar' => in_array($aksi, ['tags', 'category'], true) ? [$aksi, (string) $rute->parameter('slug'), get_post_type()] : null,
            'sesi' => hash('sha256', request()->session()->getId()),
            'waktu' => time(),
        ]));
    }

    /** Isi segel dari halaman yang baru tampil, atau null bila bukan milik pengunjung ini atau sudah terlalu lama. */
    public static function bukaSegel(Request $request): ?array
    {
        $isi = rescue(fn () => json_decode(Crypt::decryptString((string) $request->query('isi')), true), null, false);

        return is_array($isi) && ($isi['host'] ?? null) === $request->getHost() && time() - ($isi['waktu'] ?? 0) <= self::UMUR
            && hash_equals((string) ($isi['sesi'] ?? ''), hash('sha256', $request->session()->getId())) ? $isi : null;
    }
}
