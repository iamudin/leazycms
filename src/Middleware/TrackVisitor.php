<?php
namespace Leazycms\Web\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Leazycms\Web\Services\AnalyticsService;
use Leazycms\Web\Support\FastPages;

class TrackVisitor
{
    public function __construct(
        protected AnalyticsService $analytics
    ) {
    }
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (!FastPages::diambilAwal($request)) {
            $this->catat($request);
        }

        return $response;
    }

    /** Halaman yang diambil lebih dulu oleh browser melapor di sini begitu tampil ($halaman = isi segelnya). */
    public function catat(Request $request, array $halaman = []): void
    {
        if (!is_local() && !\Leazycms\Web\Support\TemplatePreview::active() && !\Leazycms\Web\Support\PostPreview::aktif()) {
            try {
                $data = [
                    'domain' => $request->getHost(),
                    'path' => $halaman['path'] ?? $request->path(),
                    'ip' => get_client_ip(),
                    'session_id' => $request->session()->getId(),
                    'user_agent' => $request->userAgent(),
                    'referer' => $halaman ? $halaman['asal'] : $request->headers->get('referer'),
                    'is_post' => $request->isMethod('post'),
                    'is_ajax' => $request->ajax(),
                    'bot' => \Leazycms\Web\Support\BotDetector::fromRequest($request),
                ];

                $hash = md5(
                    $data['domain'] .
                    $data['path'] .
                    $data['ip'] .
                    $data['user_agent'] .
                    (app()->has('tenant') ? tenant()->id : '')
                );

                $cacheKey = "analytics_lock_" . $hash;

                if (!Cache::has($cacheKey)) {

                    Cache::put($cacheKey, true, now()->addMinutes(3));

                    dispatch(function () use ($data) {
                        $analytics = app(AnalyticsService::class);
                        $data['bot'] = $analytics->botKind($data);
                        // Jumlah dibaca hanya dari pengunjung sungguhan
                        $post = config('modules.data') ?: (($id = config('modules.hitung_post')) ? \Leazycms\Web\Models\Post::find($id) : null);
                        if (!$data['bot'] && $post) {
                            $post->timestamps = false;
                            $post->increment('visited');
                        }
                        $this->cleanupVisitors();
                        $analytics->track($data);
                    })->afterResponse();

                }

            } catch (\Throwable $e) {
            }
        }
    }
    protected function cleanupVisitors(): void
    {
        // Jalankan DELETE paling banyak sekali per menit (per tenant), bukan pada setiap kunjungan.
        $lockKey = 'analytics_cleanup_lock' . (app()->has('tenant') ? ':' . tenant()->id : '');
        if (!Cache::add($lockKey, true, now()->addMinute())) {
            return;
        }

        $query = DB::table('analytics_visitors')
            // Catatan bertanggal masa depan tersisa saat zona waktu situs diganti
            ->where(fn ($q) => $q->where('last_seen_at', '<', now()->subMinutes(5))->orWhere('last_seen_at', '>', now()->addMinutes(5)));

        if (app()->has('tenant')) {
            $query->where('tenant_id', tenant()->id);
        }

        $query->delete();
    }
}
