<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class Web
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */

    public function handle(Request $request, Closure $next)
    {
        $host = $request->getHost();
        $isPluginDomain = is_plugin_domain($host);

        // Intercept rute '/' untuk custom domain plugin sebelum masuk ke WebController CMS utama
        if ($isPluginDomain && $request->path() === '/') {
            $routes = config('modules.custom_web_route', []);
            foreach ($routes as $r) {
                if (isset($r['path']) && ltrim($r['path'], '/') === '') {
                    if (isset($r['domain']) && $r['domain'] !== $host) {
                        continue;
                    }

                    $controller = app($r['controller']);
                    $response = $controller->{$r['function']}(request());

                    if (!$response instanceof \Symfony\Component\HttpFoundation\Response) {

                        $response = response($response);
                        $content = $response->getContent();

                        $disableSeo = config('modules.disable_dynamic_seo');
                        if (isset($r['seo']) && $r['seo'] === false) {
                            $disableSeo = true;
                        }
                        if (strpos($content, '<head>') !== false && !$disableSeo) {
                            $content = str_replace(
                                '<head>',
                                '<head>' . init_plugin_meta_header(),
                                $content
                            );
                        }
                        $response->setContent(minify_all_one_line($content));
                    }

                    // Injeksi SEO khusus halaman plugin
                    if (str($response->headers->get('Content-Type'))->lower() == 'text/html; charset=utf-8') {
                        $content = $response->getContent();
                        $disableSeo = config('modules.disable_dynamic_seo');
                        if (isset($r['seo']) && $r['seo'] === false) {
                            $disableSeo = true;
                        }
                        if (strpos($content, '<head>') !== false && !$disableSeo) {
                            $content = str_replace(
                                '<head>',
                                '<head>' . init_plugin_meta_header(),
                                $content
                            );
                        }
                        if (strpos($content, 'master-footer-brand') === false && config('modules.multisite_enabled') && !is_main_domain() && get_option('footer_brand_status', 'Y') !== 'N') {
                            $brandFooterHtml = init_brand_footer();
                            if (!empty($brandFooterHtml)) {
                                if (stripos($content, '</footer>') !== false) {
                                    $content = preg_replace('/<\/footer>/i', $brandFooterHtml . '</footer>', $content, 1);
                                } else {
                                    $content = preg_replace('/<\/body>/i', $brandFooterHtml . '</body>', $content, 1);
                                }
                            }
                        }
                        if (config('modules.data') && strpos($content, 'summernote-content') !== false) {
                            $footerProgress = init_reading_progress();
                            if (!empty($footerProgress)) {
                                $content = preg_replace('/<\/body>/i', $footerProgress . '</body>', $content, 1);
                            }
                        }
                        $response->setContent(minify_all_one_line($content));
                    }
                    return $response;
                }
            }
        }

        $response = $next($request);
        $diambilAwal = \Leazycms\Web\Support\FastPages::diambilAwal($request);
        if ($diambilAwal && $response->getStatusCode() !== 200) {
            return \Leazycms\Web\Support\FastPages::tolak();
        }
        $path = $request->path();
        if ($path !== strtolower($path) && !Route::is('tag.posts')) {
            return redirect(strtolower($request->fullUrl()), 301);
        }


        if (\Leazycms\Web\Support\PostLock::halamanKode($request)) {
            // Tanpa meta, iklan, dan sisipan lain: meta halamannya memuat ringkasan tulisan yang dikunci
            $response->setContent(\Leazycms\Web\Support\AdminBar::pasang((string) $response->getContent(), $response, $request));
        } elseif (str($response->headers->get('Content-Type'))->lower() == 'text/html; charset=utf-8') {
            $content = $response->getContent();

            // Navigasi SPA frontend (wire:navigate) untuk template yang mendukung.
            $spaFront = \Leazycms\Web\Support\SpaNavigate::frontendEnabled()
                && \Leazycms\Web\Support\SpaNavigate::templatePageRendered()
                && !is_custom_web_route_matched()
                && !\Leazycms\Web\Support\Adsense::menyala();
            $spaNavigateRequest = $spaFront && \Leazycms\Web\Support\SpaNavigate::isNavigateRequest();

            $disableSeo = config('modules.disable_dynamic_seo');
            if (!$disableSeo) {
                $currentRouteName = \Illuminate\Support\Facades\Route::currentRouteName();
                if ($currentRouteName) {
                    $customRoutes = config('modules.custom_web_route', []);
                    foreach ($customRoutes as $cr) {
                        if (isset($cr['name']) && $cr['name'] === $currentRouteName) {
                            if (isset($cr['seo']) && $cr['seo'] === false) {
                                $disableSeo = true;
                            }
                            break;
                        }
                    }
                }
            }

            if (strpos($content, '<head>') !== false && !$disableSeo) {
                if (!is_custom_web_route_matched()) {
                    $content = str_replace(
                        '<head>',
                        '<head>' . init_meta_header(),
                        $content
                    );
                } else {
                    $content = str_replace(
                        '<head>',
                        '<head>' . init_plugin_meta_header(),
                        $content
                    );
                }
            }
            if (!is_custom_web_route_matched()) {
                $content = \Leazycms\Web\Support\PageExtras::sisipkan(\Leazycms\Web\Support\PlatformAds::pasang($content, $response));
            }
            if (!is_custom_web_route_matched()) {
                $content = \Leazycms\Web\Support\BannerOrders::tautan($content, $response);
            }
            $content = \Leazycms\Web\Support\Adsense::pasang($content, $response);
            if (!is_custom_web_route_matched()) {
                $content = \Leazycms\Web\Support\AdsensePages::pasang($content, $response);
                $content = \Leazycms\Web\Support\FastPages::pasang($content, $response);
            }
            // Alamat logo diberi versi supaya logo baru langsung terlihat oleh pengunjung lama
            if (str_contains($content, '/logo.webp')) {
                $content = preg_replace('~(src=["\'][^"\'?]*/logo\.webp)(?=["\'])~', '$1?v=' . \Leazycms\Web\Support\LogoMaker::tersimpan()->kunci(), $content) ?? $content;
                $content = \Leazycms\Web\Support\LogoMaker::pasangWarna($content);
            }
            $content = preg_replace_callback('/<img\s+([^>]*?)src=["\']([^"\']*?)["\']([^>]*?)>/', function ($matches) use ($request) {
                $fullTag = $matches[0];
                if (strpos($fullTag, 'no-lazy') !== false || strpos($fullTag, 'eager') !== false || strpos($fullTag, 'fetchpriority') !== false) {
                    return $fullTag;
                }

                $attributes = $matches[1] . 'data-src="' . $matches[2] . '" ' . $matches[3];

                // Tambahkan class lazyload
                if (strpos($attributes, 'class="') !== false) {
                    $attributes = preg_replace('/class=["\']([^"\']*?)["\']/', 'class="$1 lazyload"', $attributes);
                } else {
                    $attributes .= ' class="lazyload"';
                }

                // Tambahkan atribut alt jika tidak ada
                if (!preg_match('/\balt=["\']([^"\']*?)["\']/', $attributes)) {
                    $altValue = pathinfo($matches[2], PATHINFO_FILENAME); // Ambil nama file dari src
                    $attributes .= ' alt="' . formatFilename(htmlspecialchars($altValue, ENT_QUOTES)) . '"';
                }

                // Tambahkan onerror untuk fallback ke noimage jika gagal memuat
                if (!preg_match('/\bonerror=["\']/', $attributes)) {
                    $attributes .= ' onerror="this.onerror=null;this.src=\'/noimage.webp\';"';
                }

                // Cache jika class mengandung lz-thumbnail

                return '<img ' . $attributes . ' src="/shimmer.gif">';
            }, $content);
            if (!is_custom_web_route_matched()) {
                $footer = '';

                $footer .= $request->is('/') ? init_popup() : null;
                $footer .= ($request->is('/') && get_option('welcome_speech_active') == 'Y' && get_option('welcome_speech')) ? init_welcome_speech() : null;
                $footer .= view('cms::layouts.melayang', ['atas' => get_option('top_button') === 'Y', 'wa' => true])->render();
                $footer .= get_option('accessibility_widget') && get_option('accessibility_widget') == 'Y' ? init_accessibility() : null;
                $footer .= (config('modules.data') && strpos($content, 'summernote-content') !== false) ? init_reading_progress() : null;
                $footer .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js"></script>';
                if (file_exists(public_path('template/' . template() . '/scripts.js'))) {
                    $footer .= '<script src="' . url('template/' . template() . '/scripts.js') . '"></script>';
                }
                if (get_option('default_jquery') && get_option('default_jquery') == 'Y') {
                    $footer .= '<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>';
                }

                $footer .= '<script>
document.addEventListener("lazybeforeunveil", function(e){
    var img = e.target;
    setTimeout(function(){
        if(img.classList.contains("lazyloading")){
            img.src = "/noimage.webp";
            img.classList.remove("lazyloading");
            img.classList.add("lazyloaded");
        }
    }, 5000);
});
</script>';

                $styleInjection = '<style>img.lazyload, img.lazyloading { background: url("/shimmer.gif") no-repeat center center; background-size: cover; color: transparent; }</style>';
                $content = preg_replace('/<\/head>/i', $styleInjection . '</head>', $content, 1);

                // Auto Inject Brand Footer directly above </body>
                if (strpos($content, 'master-footer-brand') === false && config('modules.multisite_enabled') && !is_main_domain()) {
                    $brandFooterHtml = init_brand_footer();
                    if (!empty($brandFooterHtml)) {
                        $footer = $brandFooterHtml . $footer;
                    }
                }
                if (strpos($content, 'error-code') === false) {
                    $content = \Leazycms\Web\Support\PublicStats::otomatis($content);
                }
                if (\Leazycms\Web\Support\DemoMode::aktif()) {
                    $footer .= view('cms::demo.tombol')->render();
                }
                if (strpos($content, 'error-code') === false) {
                    $content = preg_replace(
                        '/<\/body>/i',
                        $footer . '</body>',
                        $content
                    );
                }

            } else {
                $footer = '<script src="https://cdnjs.cloudflare.com/ajax/libs/lazysizes/5.3.2/lazysizes.min.js"></script>';

                // Auto Inject Brand Footer for custom web routes directly above </body>
                if (strpos($content, 'master-footer-brand') === false && config('modules.multisite_enabled') && !is_main_domain()) {
                    $brandFooterHtml = init_brand_footer();
                    if (!empty($brandFooterHtml)) {
                        $footer = $brandFooterHtml . $footer;
                    }
                }
                $footer .= (config('modules.data') && strpos($content, 'summernote-content') !== false) ? init_reading_progress() : null;

                $content = preg_replace(
                    '/<\/body>/i',
                    $footer . '</body>',
                    $content
                );
            }

            if (
                // Navigasi SPA memakai progress bar Livewire, bukan preloader layar penuh.
                !$spaNavigateRequest &&
                !\Leazycms\Web\Support\FastPages::pindahHalaman($request) &&
                strpos($content, '<body') !== false &&
                strpos($content, 'page-preloader') === false &&
                strpos($content, 'circular-spinner') === false &&
                strpos($content, 'error-code') === false
            ) {
                // Lewat callback: nama website yang memuat tanda $ tidak boleh dibaca sebagai rujukan pola
                $content = preg_replace_callback('/<body\b[^>]*>/i', fn ($m) => $m[0] . preload(), $content, 1);
            }

            $content = \Leazycms\Web\Support\AdminBar::pasang($content, $response, $request);

            if ($spaFront) {
                $content = \Leazycms\Web\Support\SpaNavigate::injectFrontend($content);
                // HTML untuk request navigate berbeda (script di-defer): jangan sampai tertukar di cache.
                $response->setVary('X-Livewire-Navigate', false);
            }

            if ($request->segment(1) == 'docs') {
                $content = isPre($content);
            } else {
                $content = minify_all_one_line($content);
            }

            $response->setContent($content);
        }
        $this->securityHeaders($response, $request);
        if ($diambilAwal) {
            if (!str_contains((string) $response->getContent(), 'lz-kunjungan?')) {
                return \Leazycms\Web\Support\FastPages::tolak(); // tidak akan terhitung bila dibuka
            }
            $response->headers->set('Cache-Control', 'private, no-store');
        } elseif (!$request->isMethod('GET') && \Leazycms\Web\Support\FastPages::aktif()) {
            // Setelah formulir dikirim, halaman yang terlanjur diambil masih membawa token lama
            $response->headers->set('Clear-Site-Data', '"prefetchCache"');
        }

        return $response;
    }
    protected function securityHeaders($response, Request $request): void
    {
        /*
        |--------------------------------------------------------------------------
        | Cache
        |--------------------------------------------------------------------------
        */

        $cacheEnabled = config('modules.multisite_enabled') ? true : app()->routesAreCached();

        $isCacheableRequest =
            $request->isMethod('GET')
            && !$request->expectsJson();

        $noCacheRoutes = config('modules.no_cache_for_route', []);

        $isExcludedRoute = collect($noCacheRoutes)
            ->contains(fn($pattern) => $request->is($pattern))
            || $request->is('pasang-banner*');

        if (
            $cacheEnabled &&
            get_option('cache_web') === 'Y' &&
            $isCacheableRequest &&
            !$isExcludedRoute &&
            !\Leazycms\Web\Support\AdminBar::tampil($request) &&
            !\Leazycms\Web\Support\PostLock::terbatas($request)
        ) {
            $response->setPublic();
            $response->setMaxAge(86400);
            $response->setSharedMaxAge(86400);
        } else {
            $response->headers->set(
                'Cache-Control',
                'private, no-cache, no-store, must-revalidate'
            );

            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        /*
        |--------------------------------------------------------------------------
        | Security Headers
        |--------------------------------------------------------------------------
        */

        // Prevent MIME sniffing
        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        // Prevent Clickjacking
        if (get_option('frame_embed') === 'N' && !Auth::check()) {
            $response->headers->set(
                'X-Frame-Options',
                'DENY'
            );
        }

        // Hide Referer
        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        // Browser Permissions. Lokasi hanya untuk website utama multisite (panel tidak memakai aturan ini), yang menanyakannya saat mendaftar dan saat akun diubah; browser tetap minta izin dulu
        $response->headers->set(
            'Permissions-Policy',
            'accelerometer=(), autoplay=(), camera=(), display-capture=(), geolocation=' . (config('modules.multisite_enabled') && is_main_domain() ? '(self)' : '()') . ', gyroscope=(), magnetometer=(), microphone=(), payment=(), publickey-credentials-get=(self), usb=(), xr-spatial-tracking=()'
        );

        // Cross Origin
        $response->headers->set(
            'Cross-Origin-Opener-Policy',
            'same-origin'
        );

        $response->headers->set(
            'Cross-Origin-Resource-Policy',
            'same-origin'
        );

        // HTTPS Only
        if ($request->isSecure()) {

            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains; preload'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Content Security Policy
        |--------------------------------------------------------------------------
        */

        $cspRules = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https:",
            "style-src 'self' 'unsafe-inline' https:",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: https:",
            "connect-src 'self' https: wss:",
            "media-src 'self' blob:",
            "worker-src 'self' blob:",
            "manifest-src 'self'",
            "frame-src 'self' https:",
            "upgrade-insecure-requests",
            "block-all-mixed-content"
        ];

        if (get_option('frame_embed') === 'N' && !Auth::check()) {
            $cspRules[] = "frame-ancestors 'none'";
        } else {
            $cspRules[] = "frame-ancestors *";
        }

        $csp = implode('; ', $cspRules);

        $response->headers->set(
            'Content-Security-Policy',
            $csp
        );
    }
}
