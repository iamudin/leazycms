<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Leazycms\Web\Models\Post;
use Symfony\Component\HttpFoundation\Response;

/** Tulisan yang dibatasi dengan kode akses 4 angka. */
class PostLock
{
    /** Lama tulisan tetap terbuka setelah kodenya benar, dalam menit. */
    private const TERBUKA = 60;

    /** Kode hanya 4 angka, jadi percobaannya dibatasi: 5 kali, lalu menunggu 5 menit. */
    private const COBA = 5;
    private const TUNGGU = 300;

    public static function buatKode(): string
    {
        return rtrim(enc64(sprintf('%04d', random_int(0, 9999))), '=');
    }

    public static function terbuka(Request $request, Post $post): bool
    {
        $izin = $request->session()->get(self::kunci($post));

        // Kode yang diganti langsung menutup izin yang lama
        return is_array($izin) && ($izin['sampai'] ?? 0) > time() && hash_equals(self::sidik($post), (string) ($izin['sidik'] ?? ''));
    }

    /** Halaman kode akses, atau null bila tulisannya boleh dibaca. */
    public static function periksa(Request $request, Post $post): ?Response
    {
        // Isi tulisan maupun halaman kodenya tidak boleh tersimpan di cache browser atau CDN
        $request->attributes->set('lz_tulisan_terbatas', true);
        if ($request->isMethod('post') && $request->has('secret_key')) {
            return self::coba($request, $post);
        }
        if (self::terbuka($request, $post)) {
            return null;
        }
        $request->attributes->set('lz_halaman_kode', true);
        $menit = RateLimiter::tooManyAttempts(self::batas($post), self::COBA) ? (int) ceil(RateLimiter::availableIn(self::batas($post)) / 60) : 0;

        return response(LogoMaker::pasangWarna(view('cms::layouts.terkunci', [
            'judul' => $post->title,
            'galat' => $menit ? "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit." : $request->session()->get('lz_galat_kode'),
            'ditahan' => $menit > 0,
        ])->render()), $menit ? 429 : 200);
    }

    public static function terbatas(Request $request): bool
    {
        return (bool) $request->attributes->get('lz_tulisan_terbatas');
    }

    /** Yang dikirim adalah halaman kode, bukan halaman template. */
    public static function halamanKode(Request $request): bool
    {
        return (bool) $request->attributes->get('lz_halaman_kode');
    }

    private static function coba(Request $request, Post $post): Response
    {
        $kembali = redirect()->to($request->url());
        if (RateLimiter::tooManyAttempts(self::batas($post), self::COBA)) {
            return $kembali;
        }
        $kode = $request->input('secret_key');
        if (!is_string($kode) || !preg_match('/^\d{1,4}$/', $kode)) {
            return $kembali->with('lz_galat_kode', 'Isi kode akses dengan 4 angka.');
        }
        // Kode lama bisa kurang dari 4 angka, misalnya "57"; dicocokkan sebagai 0057
        $penuh = fn (string $k) => str_pad($k, 4, '0', STR_PAD_LEFT);
        if (!hash_equals($penuh((string) dec64($post->password)), $penuh($kode))) {
            RateLimiter::hit(self::batas($post), self::TUNGGU);

            return $kembali->with('lz_galat_kode', 'Kode akses salah. Sisa ' . RateLimiter::remaining(self::batas($post), self::COBA) . ' percobaan.');
        }
        RateLimiter::clear(self::batas($post));
        $request->session()->put(self::kunci($post), ['sampai' => time() + self::TERBUKA * 60, 'sidik' => self::sidik($post)]);

        return $kembali;
    }

    private static function kunci(Post $post): string
    {
        return 'izin_tulisan_' . $post->id;
    }

    private static function batas(Post $post): string
    {
        return 'post_pin:' . $post->id . ':' . get_client_ip();
    }

    private static function sidik(Post $post): string
    {
        return hash_hmac('sha256', 'kode-tulisan|' . $post->id . '|' . $post->password, (string) config('app.key'));
    }
}
