<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer;

/**
 * Pendaftaran situs ini ke toko LeazyCMS. Sebelum memberikan API key, toko membuka /cloud-proof/{kode} di domain
 * ini. Hanya situs yang membuat kodenya yang bisa menjawab, jadi orang lain tidak bisa meminta key domain ini.
 */
class CloudRegistration
{
    private const MINUTES = 5;

    /** Alasan pendaftaran terakhir gagal, untuk ditampilkan ke admin. */
    public static ?string $error = null;

    public static function register(string $domain): ?string
    {
        self::$error = null;
        $code = Str::random(40);
        Cache::put(self::cacheKey($code), true, now()->addMinutes(self::MINUTES));

        try {
            $response = Http::withOptions(['verify' => !app()->isLocal()])
                ->withUserAgent('LeazyCMS-Installer/1.1 (PHP ' . PHP_VERSION . '; ' . PHP_OS . ')')
                ->acceptJson()->timeout(30)
                ->post(rtrim(RuntimeConfigOptimizer::get(), '/') . '/api/register-client', [
                    'domain' => $domain,
                    'proof' => $code,
                    'server_ip' => gethostbyname(gethostname()),
                    'php_version' => PHP_VERSION,
                    'os' => PHP_OS,
                ]);

            $key = $response->successful() ? $response->json('api_key') : null;
            if (is_string($key) && $key !== '') {
                return $key;
            }
            $message = $response->json('message');
            self::$error = is_string($message) && $message !== '' ? Str::limit(strip_tags($message), 300)
                : 'Toko menolak pendaftaran situs ini (' . $response->status() . ').';
        } catch (\Throwable $e) {
            report($e);
            self::$error = 'Toko LeazyCMS belum bisa dihubungi. Coba lagi beberapa saat.';
        } finally {
            Cache::forget(self::cacheKey($code));
        }

        return null;
    }

    /** Jawaban untuk toko, atau null bila kode ini bukan buatan situs ini. */
    public static function answer(string $code): ?string
    {
        return Cache::has(self::cacheKey($code)) ? hash('sha256', 'leazycms-cloud|' . $code) : null;
    }

    private static function cacheKey(string $code): string
    {
        return 'cloud-proof:' . $code;
    }
}
