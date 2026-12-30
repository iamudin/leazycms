<?php
namespace Leazycms\Web\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

class RateLimit
{
    public const DANGEROUS_FUNCTIONS = [
        'hex2bin(',
        'exit(',
        'eval(',
        'phpinfo(',
        'exec(',
        'system(',
        'passthru(',
        'shell_exec(',
        'proc_open(',
        'popen(',
        'assert(',
        'base64_decode(',
        'file_put_contents(',
        'fopen(',
        'unlink(',
        'mkdir(',
        'curl_exec(',
        'create_function(',
        'file_get_contents(',
        'delete(',
        'update('
    ];

    /**
     * Field yang tidak boleh ikut tertulis ke log.
     */
    public const SENSITIVE_KEYS = [
        '_token',
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'old_password',
        'password_lama',
        'secret_key',
        'captcha',
        'token',
        'api_key',
        'apikey',
        'client_secret',
        'google_drive_client_secret',
        'google_drive_refresh_token',
        // Kunci pembuka backup
        'kunci',
    ];

    public function handle(Request $request, Closure $next)
    {

        $adminPath = admin_path();
        $isAdminRoute = $request->is($adminPath) || $request->is($adminPath . '/*');

        $renderUnderMaintenance = function () {
            return response(
                preg_replace(
                    '/\s+/',
                    ' ',
                    undermaintenance()
                ),
                503
            )->header('Content-Type', 'text/html');
        };
        $isNotLogo = !(Route::is('stream') && strpos(URL::current(), get_option('logo')) !== false);
        if (config('modules.multisite_enabled')) {
            $isMainDomain = is_main_domain();

            if (config('app.debug') && !Route::is('captcha') && $isNotLogo) {

                if (!$isMainDomain) {
                    return $renderUnderMaintenance();
                }
                if (!$isAdminRoute && !Auth::check()) {
                    return $renderUnderMaintenance();
                }
            }

            if (!config('app.debug') && app()->has('tenant') && !$isMainDomain) {
                $currentTenant = tenant();
                if (isset($currentTenant->status) && $currentTenant->status === 'maintenance' && !Route::is('captcha') && $isNotLogo) {
                    if (!$isAdminRoute && !Auth::check() && !in_array($request->segment(1), ['secure', 'login-token']) && $isNotLogo) {
                        return $renderUnderMaintenance();
                    }
                }
            }
        } elseif (config('app.debug') && !$isAdminRoute && !Route::is('captcha') && !Auth::check() && $isNotLogo) {
            return $renderUnderMaintenance();
        }

        $uri = $request->getRequestUri();
        $host = $request->getHost();
        $appUrl = config('app.url');
        $appUrlHost = parse_url($appUrl, PHP_URL_HOST);
        $isLocal = in_array($request->ip(), ['127.0.0.1', '::1']);
        $redirectUrl = null;
        // Deteksi apakah pakai Cloudflare
        $cfVisitor = $request->server('HTTP_CF_VISITOR');

        $isHttpsViaCf = $cfVisitor ? (json_decode($cfVisitor, true)['scheme'] ?? 'http') === 'https' : false;

        // Deteksi HTTPS native
        $isHttpsNative = $request->server('HTTPS') === 'on' || $request->server('SERVER_PORT') == 443;
        $isHttps = $isHttpsViaCf || $isHttpsNative;
        $scheme = $isHttps ? 'https' : 'http';
        // 1. Redirect jika ada "index.php/" di URI
        if (strpos($uri, 'index.php/') !== false) {
            $cleanUri = str_replace('index.php/', '', $uri);
            $redirectUrl = $scheme . '://' . $host . '/' . ltrim($cleanUri, '/');
        }

        // 2. Redirect ke HTTPS jika bukan lokal dan belum HTTPS
        elseif (!$isLocal && !$isHttps && app()->environment('production')) {
            $redirectUrl = 'https://' . $host . $uri;
        }
        // 3. Validasi domain jika sub_app_enabled diaktifkan
        elseif ($host !== $appUrlHost && !config('modules.multisite_enabled')) {
            // Jika host bukan domain utama, cek apakah ini adalah domain khusus plugin yang valid
            $isPluginDomain = is_plugin_domain($host);
            $isCustomRoute = function_exists('is_custom_web_route_matched') ? is_custom_web_route_matched() : false;

            if (!$isPluginDomain && !$isCustomRoute) {
                $redirectUrl = $scheme . '://' . $appUrlHost . $uri;
            }
        }

        if ($redirectUrl) {
            return redirect($redirectUrl);
        }

        if (!is_main_domain()) {
            if (!$isLocal && !$isHttps && app()->environment('production')) {
                return redirect('https://' . $host . $uri);
            }
        }
        if ($request->segment(1) == 'log-viewer') {
            abort_if($request->header('referer') != route('panel.logs'), 404);
        }
        if ($request->segment(1) !== admin_path()) {

            $modules = collect(get_module())->where('name', '!=', 'page')->where('public', true);
            foreach ($modules as $modul) {
                $attr['post_type'] = $modul->name;

                if ($modul->web->index && $request->is($modul->name)) {
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'index';
                    $attr['view_path'] = $modul->name . '.index';
                    config([
                        'modules.current' => $attr
                    ]);
                }
                if ($modul->web->detail && $request->is($modul->name . '/*') && empty($request->segment(3))) {
                    $attr['detail_visited'] = true;
                    $attr['view_type'] = 'detail';
                    $attr['view_path'] = $modul->name . '.detail';
                    config([
                        'modules.current' => $attr
                    ]);
                }
                if ($modul->form->category && $request->is($modul->name . '/category/*')) {
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'category';
                    $attr['view_path'] = $modul->name . '.category';
                    config([
                        'modules.current' => $attr
                    ]);
                }

                if ($modul->web->archive && ($request->is($modul->name . '/archive') || $request->is($modul->name . '/archive/*') || $request->is($modul->name . '/archive/*/*') || $request->is($modul->name . '/archive/*/*/*'))) {
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'archive';
                    $attr['view_path'] = $modul->name . '.archive';
                    config([
                        'modules.current' => $attr
                    ]);
                }
                if ($modul->form->post_parent && ($request->is($modul->name . '/' . $modul->form->post_parent[1]) || $request->is($modul->name . '/' . $modul->form->post_parent[1] . '/*'))) {
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'post-parent';
                    $attr['view_path'] = $modul->name . '.post-parent';
                    config([
                        'modules.current' => $attr
                    ]);
                }
            }


            if ($request->is('*') && !in_array($request->segment(1), array_merge([admin_path()], $modules->pluck('name')->toArray()))) {
                $attr['post_type'] = 'page';
                $attr['detail_visited'] = true;
                $attr['view_type'] = 'detail';
                $attr['view_path'] = 'page.detail';
                config([
                    'modules.current' => $attr
                ]);
            }
            if ($request->is('search') || $request->is('search/*')) {
                $attr['post_type'] = 'search';
                $attr['detail_visited'] = false;
                $attr['view_type'] = 'search';
                $attr['view_path'] = 'search';
                config([
                    'modules.current' => $attr
                ]);
            }
            if ($request->is('author') || $request->is('author/*')) {
                if ($request->is('author')) {
                    $attr['post_type'] = 'author';
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'author.index';
                    $attr['view_path'] = 'author.index';
                    config([
                        'modules.current' => $attr
                    ]);
                } else {
                    $attr['post_type'] = 'author';
                    $attr['detail_visited'] = false;
                    $attr['view_type'] = 'author.detail';
                    $attr['view_path'] = 'author.detail';
                    config([
                        'modules.current' => $attr
                    ]);
                }
            }
            if ($request->is('tags/*')) {
                $attr['post_type'] = 'tags';
                $attr['detail_visited'] = false;
                $attr['view_type'] = 'tags';
                $attr['view_path'] = 'tags.index';
                config([
                    'modules.current' => $attr
                ]);
            }
            if ($request->is(['sitemap.xml', 'swk.js', 'site.manifest'])) {
                $attr['detail_visited'] = false;
                config([
                    'modules.current' => $attr
                ]);
            }
            if ($request->is('/')) {
                $attr['post_type'] = 'home';
                $attr['detail_visited'] = false;
                $attr['view_type'] = 'home';
                $attr['view_path'] = 'home';
                config([
                    'modules.current' => $attr
                ]);
            }
            if (config('modules.multisite_enabled')) {
                $disallowedModules = app()->bound('tenant') ? app('tenant')->modules ?? [] : [];
                if (is_string($disallowedModules)) {
                    $disallowedModules = json_decode($disallowedModules, true) ?? [];
                }
                if (is_array($disallowedModules) && count($disallowedModules) > 0) {
                    if (config('modules.current.post_type') && in_array(get_post_type(), collect(get_module())->pluck('name')->toArray()) && in_array(get_post_type(), $disallowedModules)) {
                        abort(404);
                    }
                }
            }
        }
        $this->logging_request($request);
        $this->dangerous_request($request);
        $diambilAwal = \Leazycms\Web\Support\FastPages::diambilAwal($request);
        if ($diambilAwal && ($tolak = \Leazycms\Web\Support\FastPages::ditolak($request))) {
            return $tolak;
        }
        // Halaman yang diambil lebih dulu oleh browser punya batasnya sendiri
        if (!$diambilAwal && !in_array($request->segment(1), ['favicon.ico', 'logo.webp', 'stats.webp', 'stats.png', 'stats.jpg', 'captcha-image', admin_path()]) && !$request->ajax() && app()->environment('production') && !Route::is('stream') && !Route::is('captcha') && !\Leazycms\Web\Support\TemplatePreview::active() && !\Leazycms\Web\Support\ApiAccess::jalur($request)) {
            ratelimiter($request, get_option('time_limit_reload'));
        }
        forbidden($request);
        $response = $next($request);
        if (str($response->headers->get('Content-Type'))->lower() == 'text/html; charset=utf-8') {

            $content = $response->getContent();

            // Inject client side file validator if there is a file input and it is not a CMS layout
            $isCmsLayout = stripos($content, '/backend/css/main.css') !== false;
            if (!$isCmsLayout && (stripos($content, 'type="file"') !== false || stripos($content, "type='file'") !== false)) {
                try {
                    $jsSnippet = minify_all_one_line(view('cms::share.client-file-validator')->render());
                    if (stripos($content, '</body>') !== false) {
                        $content = str_ireplace('</body>', $jsSnippet . "</body>", $content);
                    } else {
                        $content .= $jsSnippet;
                    }
                    $content = minify_all_one_line($content);
                } catch (\Exception $e) {
                    // Ignore view render error if any
                }
            }

            $response->setContent($content);
        }
        return $response;
    }
    function dangerous_request($request)
    {
        if (
            $request->isMethod('POST') &&
            $request->has(['draw', 'columns'])
        ) {
            return;
        }
        foreach ($request->allFiles() as $file) {
            // Handle multiple file input (array of files)
            if (is_array($file)) {
                foreach ($file as $subfile) {
                    if (!$this->isFileSafe($subfile)) {
                        abort('403', 'Malicious file detected.');
                    }
                }
            } else {
                if (!$this->isFileSafe($file)) {

                    abort('403', 'Malicious file detected.');
                }
            }
        }
        $dangerousFunctions = self::DANGEROUS_FUNCTIONS;

        // Dapatkan semua konten dari request
        $payload = collect($request->all())
            ->reject(fn($v) => $v instanceof \Illuminate\Http\UploadedFile)
            ->toArray();
        if (empty($payload)) {
            return;
        }
        // stripos() sudah case-insensitive; sebelumnya payload di-lowercase ulang
        // untuk setiap fungsi (21x per request).
        $content = (string) json_encode($payload, JSON_UNESCAPED_UNICODE);
        foreach ($dangerousFunctions as $function) {
            if (stripos($content, $function) !== false) {
                Log::channel('daily')->critical('Potentially dangerous code detected in request.', [
                    'info' => 'Dangerous function detected: ' . $function,
                    'ip' => get_client_ip(),
                    'url' => $request->fullUrl(),
                    'referer' => $request->headers->get('referer'),
                    'payload' => $request->except(self::SENSITIVE_KEYS),
                ]);
                abort('403', 'Request contains potentially dangerous code');
            }
        }
    }
    function logging_request(Request $request): void
    {
        // 🚫 Skip Datatable POST
        if (
            $request->isMethod('POST') &&
            $request->has(['draw', 'columns'])
        ) {
            return;
        }

        // Draf pratinjau editor template terkirim setiap kali berhenti mengetik
        if ($request->input('type') === 'preview' && Route::is('appearance.editor')) {
            return;
        }

        $method = $request->method();

        // Mapping action + log level
        $map = [
            'POST' => ['CREATE ACTION', 'info'],
            'PUT' => ['UPDATE ACTION', 'warning'],
            'PATCH' => ['UPDATE ACTION', 'warning'],
            'DELETE' => ['DELETE ACTION', 'warning'], // danger
        ];

        if (!isset($map[$method])) {
            return;
        }

        [$message, $level] = $map[$method];

        $user = Auth::user();

        // Payload dibatasi & disaring
        $payload = $request->except(self::SENSITIVE_KEYS);

        Log::channel('daily')->{$level}($message, [
            'method' => $method,
            'url' => $request->path(), // lebih ringan dari fullUrl
            'ip' => get_client_ip(),

            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ] : null,

            'payload' => $payload,
        ]);
    }
    protected function isFileSafe($file): bool
    {
        if (!$file->isValid()) {
            return false;
        }

        $path = $file->getRealPath();

        // Skip scanning untuk file video/audio (mp4/mp3)
        $mime = $file->getMimeType();
        $skipScan = [
            'video/mp4',
            'audio/mpeg',
            'audio/mp3',
        ];

        if (in_array($mime, $skipScan)) {
            return true; // Aman, tidak perlu scan konten
        }

        // Skip file besar (lebih dari 5MB)
        if (filesize($path) > 5 * 1024 * 1024) {
            return true;
        }

        $content = file_get_contents($path);



        // Cek fungsi berbahaya hanya untuk file teks
        $danger = self::DANGEROUS_FUNCTIONS;

        foreach ($danger as $func) {
            if (stripos($content, $func) !== false) {
                Log::channel('daily')->critical('Malicious file detected in upload ' . $file->getClientOriginalName(), [
                    'info' => 'Dangerous function detected: ' . $func,
                    'ip' => get_client_ip(),
                    'url' => request()->fullUrl(),
                    'referer' => request()->header('referer'),
                ]);
                return false;
            }
        }

        return true;
    }
}
