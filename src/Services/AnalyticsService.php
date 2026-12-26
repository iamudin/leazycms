<?php

namespace Leazycms\Web\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Leazycms\Web\Support\BotDetector;
use Leazycms\Web\Support\DeviceDetector;

class AnalyticsService
{
    /** Kolomnya bisa hanya 191 huruf; nama browser sering baru disebut di ujung. */
    private const UA = 185;

    /** Jenis bot, atau null untuk pengunjung biasa. Kunjungan kedua dengan sesi yang sama selalu dianggap orang. */
    public function botKind(array $data): ?string
    {
        if (!empty($data['bot'])) {
            return $data['bot'];
        }
        if (BotDetector::known($data['user_agent'])) {
            return BotDetector::KNOWN;
        }
        if ($data['is_ajax'] || $data['is_post'] || $data['referer'] || trim($data['path'], '/') === '') {
            return null;
        }
        $kembali = DB::table('analytics_visitors')->where('domain', $data['domain'])->where('visitor_key', $this->resolveVisitorKey($data))->exists();

        return !$kembali && BotDetector::inSwarm($data['domain'], (string) str($data['user_agent'])->limit(self::UA)) ? BotDetector::DISGUISED : null;
    }

    public function track(array $data)
    {

        if ($data['is_ajax'] || $data['is_post']) {
            return;
        }
        $bot = $this->botKind($data);

        $domain = $data['domain'];
        $tenantId = app()->has('tenant') ? tenant()->id : null;

        $now = now();
        $ip = $data['ip'];
        $date = $now->toDateString();

        if ($bot === BotDetector::KNOWN) {
            $this->incrementDaily($domain, $tenantId, $date, 'bot', $bot);
            return;
        }

        $page = str('/' . ltrim($data['path'], '/'))->limit(150);

        $device = DeviceDetector::detect($data['user_agent']);
        $user_agent = str($data['user_agent'])->limit(self::UA);
        $referrer = $this->extractReferrerHost($data['referer']);

        $visitorKey = $this->resolveVisitorKey($data);

        DB::transaction(function () use ($ip, $domain, $tenantId, $data, $now, $date, $page, $device, $referrer, $visitorKey, $user_agent, $bot) {

            $visitorResult = $this->upsertVisitor(
                ip: $ip,
                domain: $domain,
                tenantId: $tenantId,
                visitorKey: $visitorKey,
                sessionId: $data['session_id'],
                currentPage: $page,
                device: $bot ? 'bot' : $device,
                user_agent: $user_agent,
                referrer: $referrer,
                now: $now,
                today: $date
            );

            if ($bot) {
                $this->incrementDaily($domain, $tenantId, $date, 'bot', $bot);
                return;
            }

            $this->incrementDaily($domain, $tenantId, $date, 'page_view', $page);

            $this->incrementDaily($domain, $tenantId, $date, 'device', $device);

            if ($referrer) {
                $this->incrementDaily($domain, $tenantId, $date, 'referrer', $referrer);
            }

            if (get_post_type() == 'search') {
                $keyword = trim(request()->segment(2));
                if (strlen($keyword) > 1) {
                    $keyword = str($keyword)->headline();
                    $this->incrementDaily($domain, $tenantId, $date, 'search', $keyword);
                }
            }

            if (!empty($visitorResult['is_new_daily'])) {

                $this->incrementDaily($domain, $tenantId, $date, 'unique_total', 'site');
                $this->incrementDaily($domain, $tenantId, $date, 'os', DeviceDetector::os($data['user_agent']));
                $this->incrementDaily($domain, $tenantId, $date, 'browser', DeviceDetector::browser($data['user_agent']));

                if (!empty($visitorResult['country'])) {
                    $this->incrementDaily($domain, $tenantId, $date, 'country', $visitorResult['country']);
                }
            }
        });

    }

    public function record404(array|\Illuminate\Http\Request|null $data = null): void
    {
        try {
            if ($data instanceof \Illuminate\Http\Request) {
                $ua = strtolower((string) $data->userAgent());
                $domain = $data->getHost();
                $path = $data->path();
                $ip = get_client_ip() ?? '0.0.0.0';
            } elseif (is_array($data)) {
                $ua = strtolower((string) ($data['user_agent'] ?? ''));
                $domain = $data['host'] ?? $data['domain'] ?? request()->getHost();
                $path = $data['path'] ?? request()->path();
                $ip = $data['ip'] ?? get_client_ip() ?? '0.0.0.0';
            } else {
                $req = request();
                $ua = strtolower((string) $req->userAgent());
                $domain = $req->getHost();
                $path = $req->path();
                $ip = get_client_ip() ?? '0.0.0.0';
            }

            if (BotDetector::known($ua)) {
                return;
            }

            $cleanPath = str('/' . ltrim($path, '/'))->limit(191)->toString();
            $tenantId = (!is_main_domain() && app()->has('tenant')) ? tenant()->id : null;
            $date = now()->toDateString();

            // Throttle duplicate counts from same IP to the same 404 path within 30 seconds
            $cacheKey = 'analytics_404_lock_' . md5($domain . '|' . $cleanPath . '|' . $ip);
            if (Cache::has($cacheKey)) {
                return;
            }
            Cache::put($cacheKey, true, now()->addSeconds(30));

            $this->incrementDaily($domain, $tenantId, $date, '404', $cleanPath);
        } catch (\Throwable $e) {
            // Fail silently
        }
    }

    protected function resolveVisitorKey($data): string
    {

        $sessionId = $data['session_id'];

        $ip = get_client_ip() ?? '0.0.0.0';

        $ua = substr((string) $data['user_agent'], 0, 255);

        return hash('sha256', $sessionId . '|' . $ip . '|' . $ua);

    }

    protected function extractReferrerHost(?string $referer): ?string
    {

        if (!$referer)
            return null;

        $host = str($referer)->limit(191);

        return $host ? strtolower($host) : null;

    }

    protected function upsertVisitor(
        string $ip,
        string $domain,
        ?int $tenantId,
        string $visitorKey,
        ?string $sessionId,
        ?string $currentPage,
        ?string $device,
        ?string $user_agent,
        ?string $referrer,
        Carbon $now,
        string $today
    ): array {

        $visitor = DB::table('analytics_visitors')
            ->where('domain', $domain)
            ->where('visitor_key', $visitorKey)
            ->first();

        $dailyKey = "daily_visitor_{$domain}_{$today}_{$visitorKey}";
        $isBot = $device === 'bot';
        $isNewDaily = !Cache::has($dailyKey);
        if ($isNewDaily && !$isBot) {
            Cache::put($dailyKey, true, now()->endOfDay());
        }

        if (!$visitor) {

            // Lokasi dicari lewat layanan luar; tidak perlu untuk ribuan IP bot
            $location = $isBot ? [] : get_ip_info($ip);
            $country = $location['country'] ?? null;
            $region = $location['region'] ?? null;
            $city = $location['city'] ?? null;

            $payload = [
                'domain' => $domain,
                'ip' => $ip,
                'country' => $country,
                'region' => $region,
                'city' => $city,
                'visitor_key' => $visitorKey,
                'session_id' => $sessionId,
                'current_page' => $currentPage,
                'device' => $device,
                'user_agent' => $user_agent,
                'referrer' => $referrer,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_seen_date' => $today,
                'created_at' => $now,
                'updated_at' => $now
            ];

            if ($tenantId !== null) {
                $payload['tenant_id'] = $tenantId;
            }

            DB::table('analytics_visitors')->insert($payload);

            return [
                'is_new_daily' => true,
                'country' => $country,
            ];
        }

        if ($visitor->last_seen_date !== $today || $visitor->device === 'bot') {
            $isNewDaily = true;
        }

        $country = $visitor->country ?? null;
        $region = $visitor->region ?? null;
        $city = $visitor->city ?? null;

        if (empty($country) && $ip && !$isBot) {
            $location = get_ip_info($ip);
            $country = $location['country'] ?? null;
            $region = $location['region'] ?? null;
            $city = $location['city'] ?? null;
        }

        $update = [
            'ip' => $ip,
            'country' => $country,
            'region' => $region,
            'city' => $city,
            'session_id' => $sessionId,
            'current_page' => $currentPage,
            'device' => $device,
            'referrer' => $referrer,
            'last_seen_at' => $now,
            'last_seen_date' => $today,
            'updated_at' => $now
        ];

        if ($tenantId !== null) {
            $update['tenant_id'] = $tenantId;
        }

        DB::table('analytics_visitors')
            ->where('domain', $domain)
            ->where('visitor_key', $visitorKey)
            ->update($update);

        return [
            'is_new_daily' => $isNewDaily,
            'country' => $country,
        ];
    }

    protected function incrementDaily(
        string $domain,
        ?int $tenantId,
        string $date,
        string $type,
        string $key,
        int $count = 1
    ): void {

        $exists = DB::table('analytics_daily')
            ->where('domain', $domain)
            ->where('date', $date)
            ->where('type', $type)
            ->where('key', $key)
            ->exists();

        if ($exists) {

            DB::table('analytics_daily')
                ->where('domain', $domain)
                ->where('date', $date)
                ->where('type', $type)
                ->where('key', $key)
                ->increment('count', $count);

            return;
        }

        $payload = [
            'domain' => $domain,
            'date' => $date,
            'type' => $type,
            'key' => $key,
            'count' => $count
        ];

        if ($tenantId !== null) {
            $payload['tenant_id'] = $tenantId;
        }

        DB::table('analytics_daily')->insert($payload);
    }

}
