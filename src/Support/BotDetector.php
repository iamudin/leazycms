<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Memisahkan kunjungan otomatis dari pengunjung sungguhan pada statistik. Hanya untuk penghitungan:
 * tidak ada yang diblokir, jadi salah duga paling jauh menggeser angka.
 */
class BotDetector
{
    /** Mengaku bot atau alat pada user agent-nya. */
    public const KNOWN = 'dikenal';
    /** Mengaku browser biasa, tetapi perilakunya otomatis. */
    public const DISGUISED = 'menyamar';

    /** Pengunjung seragam dalam 5 menit terakhir sebelum dianggap satu rombongan bot. */
    private const SWARM = 10;

    // "Cubot" adalah merek ponsel
    private const TOOLS = '/(?<!cu)bot\b|bot[\/;_-]|crawl|spider|slurp|scrapy|scraper|curl|wget|python|go-http|okhttp|axios|node-fetch|undici|libwww|httpclient|http_client|java\/|php\/|ruby|perl|headless|phantomjs|puppeteer|playwright|selenium|lighthouse|facebookexternalhit|meta-external|^whatsapp|bytespider|uptime|pingdom|postman|insomnia/i';

    public static function known(?string $userAgent): bool
    {
        $ua = trim((string) $userAgent);

        return strlen($ua) < 12 || preg_match(self::TOOLS, $ua) === 1;
    }

    /** Browser sungguhan selalu menyebut bahasanya, dan yang baru selalu mengirim Sec-Fetch-Mode lewat HTTPS. */
    public static function fromRequest(Request $request): ?string
    {
        $ua = (string) $request->userAgent();
        if (self::known($ua)) {
            return self::KNOWN;
        }
        if (!$request->headers->has('accept-language')) {
            return self::DISGUISED;
        }
        $https = $request->secure() || str_contains((string) $request->headers->get('cf-visitor'), 'https');
        $modern = preg_match('/(?:Chrome|Firefox)\/(\d+)/', $ua, $m) && (int) $m[1] >= 95;

        return $https && $modern && !$request->headers->has('sec-fetch-mode') ? self::DISGUISED : null;
    }

    /**
     * Rombongan: banyak IP dengan browser yang persis sama, masing-masing membuka satu halaman dalam yang
     * berbeda-beda tanpa asal. Tautan yang ramai dibagikan tidak kena, karena halamannya sama.
     */
    public static function inSwarm(string $domain, string $userAgent): bool
    {
        return Cache::remember('bot_rombongan_' . md5($domain . '|' . $userAgent), 60, function () use ($domain, $userAgent) {
            $n = DB::table('analytics_visitors')->where('domain', $domain)->where('user_agent', $userAgent)
                ->where('last_seen_at', '>=', now()->subMinutes(5))->whereNull('referrer')->where('current_page', '!=', '/')
                ->selectRaw('COUNT(*) as semua, COUNT(DISTINCT ip) as ip, COUNT(DISTINCT current_page) as halaman, SUM(CASE WHEN first_seen_at = last_seen_at THEN 1 ELSE 0 END) as sekali')->first();
            $batas = $n->semua * 0.7;

            return $n->semua >= self::SWARM && $n->ip >= $batas && $n->halaman >= $batas && $n->sekali >= $batas ? 'ya' : 'tidak';
        }) === 'ya';
    }
}
