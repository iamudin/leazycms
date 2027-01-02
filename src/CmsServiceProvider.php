<?php

namespace Leazycms\Web;
use Carbon\Carbon;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Support\LogSensor;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Commands\AssetLink;
use Leazycms\Web\Commands\InstallCommand;
use Leazycms\Web\Commands\ResetPassword;
use Leazycms\Web\Commands\RouteListBlock;
use Leazycms\Web\Commands\ThemeUpdateCommand;
use Leazycms\Web\Commands\PluginUpdateCommand;
use Leazycms\Web\Commands\UpdateCMS;
use Leazycms\Web\Exceptions\NotFoundHandler;
use Leazycms\Web\Http\Controllers\VisitorStatsController;
use Leazycms\Web\Middleware\IdentifyTenant;
use Leazycms\Web\Middleware\Panel;
use Leazycms\Web\Middleware\RateLimit;
use Leazycms\Web\Middleware\TrackVisitor;
use Leazycms\Web\Middleware\Web;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CmsServiceProvider extends ServiceProvider
{

    protected function handle403()
    {
        $handler = $this->app->make(ExceptionHandler::class);

        $handler->renderable(function (Throwable $e, $request) {

            if (config('app.debug')) {
                return null;
            }

            if ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403) {
                return $this->render403($request, $e);
            }

            return null;
        });
    }
    protected function handle500()
    {
        $this->app->afterResolving(ExceptionHandler::class, function ($handler) {
            // Kode yang sedang diketik di editor template wajar salah: tampilkan letaknya, jangan penuhi log
            $handler->reportable(fn (Throwable $e) => \Leazycms\Web\Support\TemplatePreview::active() ? false : null);
            $handler->renderable(fn (Throwable $e) => \Leazycms\Web\Support\TemplatePreview::errorResponse($e));
            // Error yang sama persis cukup beberapa kali dalam 10 menit
            if (method_exists($handler, 'throttleUsing')) {
                $handler->throttleUsing(fn (Throwable $e) => \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 10)->by('log500:' . md5($e::class . $e->getFile() . $e->getLine() . (app()->bound('request') ? request()->getHost() : ''))));
            }
            $handler->renderable(function (Throwable $e, $request) {

                if (config('app.debug')) {
                    return null;
                }

                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return null;
                }

                if ($e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                    return null;
                }

                if ($e instanceof ValidationException) {
                    return null;
                }

                if ($e instanceof AuthorizationException) {
                    return null;
                }

                if ($e instanceof ModelNotFoundException) {
                    return null;
                }

                // Jika HttpException tapi bukan 500 → biarkan default
                if (
                    $e instanceof HttpExceptionInterface &&
                    $e->getStatusCode() !== 500
                ) {

                    return null;
                }

                // Generate unique request ID
                $requestId = (string) Str::uuid();

                Log::error('Server Error Occurred', [
                    'request_id' => $requestId,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'url' => $request->url(),
                    'method' => $request->method(),
                    'ip' => get_client_ip(),
                    'user' => Auth::id(),
                ]);

                // Jika request API / JSON
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => 500,
                        'message' => 'Server error occurred.',
                        'request_id' => $requestId,
                    ], 500)->header('X-Request-ID', $requestId);
                }

                $content = error500Msg($requestId);
                if (function_exists('minify_all_one_line')) {
                    $content = minify_all_one_line($content);
                }

                return response($content, 500)
                    ->header('Content-Type', 'text/html')
                    ->header('X-Request-ID', $requestId)
                    ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                    ->header('Pragma', 'no-cache');
            });

        });
    }
    protected function registerRoutes()
    {
        $webroute = get_domain_routes();
        if ($webroute) {
            $grouped = collect($webroute)->groupBy(function ($wr) {
                return parse_url($wr['path'], PHP_URL_HOST);
            });

            foreach ($grouped as $host => $routes) {
                Route::domain($host)
                    ->middleware(['web', 'public', TrackVisitor::class])
                    ->group(function () use ($routes) {
                        foreach ($routes as $wr) {
                            $uri = parse_url($wr['path'], PHP_URL_PATH) ?? '/';
                            Route::match(
                                is_array($wr['method']) ? $wr['method'] : [$wr['method']],
                                ltrim($uri, '/'),
                                [$wr['controller'], $wr['function']]
                            )->name($wr['name']);
                        }
                    });
            }
        }

        if (config('modules.multisite_enabled')) {
            Route::prefix(admin_path())
                ->middleware(['web', 'admin'])
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/admin.php');
                });
            Route::middleware(['web'])
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/auth.php');
                });
            Route::middleware(['web'])
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
                });
        } else {
            Route::prefix(admin_path())
                ->middleware(['web', 'admin'])
                ->domain(get_option('sub_app_enabled') && get_option('sub_app_enabled') == 'Y' ? parse_url(config('app.url'), PHP_URL_HOST) : null)
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/admin.php');
                });
            Route::middleware(['web'])
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/auth.php');
                });

            Route::middleware(['web'])
                ->domain(get_option('sub_app_enabled') && get_option('sub_app_enabled') == 'Y' ? parse_url(config('app.url'), PHP_URL_HOST) : null)
                ->group(function () {
                    $this->loadRoutesFrom(__DIR__ . '/routes/web.php');
                });
        }
        // Dibuka oleh toko LeazyCMS saat situs ini mendaftar, untuk memastikan domainnya benar milik situs ini.
        // Sengaja di luar grup web supaya tetap terbuka saat situs dalam mode perbaikan.
        Route::get('cloud-proof/{code}', function (string $code) {
            $answer = \Leazycms\Web\Support\CloudRegistration::answer($code);
            abort_if($answer === null, 404);

            return response($answer, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        })->where('code', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('cloud.proof');
    }
    protected function registerResources()
    {
        $this->loadViewsFrom(__DIR__ . '/views', 'cms');
    }
    protected function configure()
    {
        $this->mergeConfigFrom(__DIR__ . "/config/modules.php", "modules");
        config()->set('datatables.json.options', JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }
    protected function registerMigrations()
    {
        $this->loadMigrationsFrom(__DIR__ . "/database/migrations");
        if (config('modules.multisite_enabled')) {
            $this->loadMigrationsFrom(__DIR__ . "/database/multisite");
        }

        // Load plugin migrations
        $pluginsPaths = glob(resource_path('plugins/*'), GLOB_ONLYDIR);
        if ($pluginsPaths) {
            foreach ($pluginsPaths as $pluginPath) {
                $migrationPath = $pluginPath . '/migrations';
                if (is_dir($migrationPath)) {
                    $this->loadMigrationsFrom($migrationPath);
                }
            }
        }
    }
    protected function registerServices()
    {
        $this->app->singleton('public', Web::class);
        $this->app->singleton('admin', Panel::class);
        $this->app->singleton(ExceptionHandler::class, NotFoundHandler::class);
        $this->registerSafeViewEngine();
    }
    protected function registerSafeViewEngine()
    {
        $registerEngines = function ($resolver) {
            foreach (['blade', 'php', 'file'] as $engineName) {
                try {
                    $ref = new \ReflectionClass($resolver);
                    if ($ref->hasProperty('resolved')) {
                        $prop = $ref->getProperty('resolved');
                        $prop->setAccessible(true);
                        $resolved = $prop->getValue($resolver);
                        unset($resolved[$engineName]);
                        $prop->setValue($resolver, $resolved);
                    }

                    $originalEngine = $resolver->resolve($engineName);
                    if (!($originalEngine instanceof \Leazycms\Web\Engines\SafeViewEngine)) {
                        $safeEngine = new \Leazycms\Web\Engines\SafeViewEngine($originalEngine);
                        $resolver->register($engineName, function () use ($safeEngine) {
                            return $safeEngine;
                        });
                        if (isset($prop)) {
                            $resolved = $prop->getValue($resolver);
                            $resolved[$engineName] = $safeEngine;
                            $prop->setValue($resolver, $resolved);
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
        };

        if ($this->app->resolved('view.engine.resolver')) {
            $registerEngines($this->app->make('view.engine.resolver'));
        }

        $this->app->resolving('view.engine.resolver', function ($resolver) use ($registerEngines) {
            $registerEngines($resolver);
        });

        $this->app->booted(function () use ($registerEngines) {
            if ($this->app->resolved('view.engine.resolver')) {
                $registerEngines($this->app->make('view.engine.resolver'));
            }
        });
    }
    public function defineAssetPublishing()
    {
        $this->publishes([
            __DIR__ . '/public' => public_path('/'),
            __DIR__ . '/views/template' => resource_path('views/template')
        ], 'cms');
    }

    public function boot(Kernel $kernel)
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, [\Leazycms\Web\Support\SingleDevice::class, 'tandai']);

        Schema::defaultStringLength(191);
        load_default_module();
        if (config('modules.multisite_enabled')) {
            $kernel->prependMiddlewareToGroup('web', IdentifyTenant::class);
            $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\TenantReviewGate::class);
        }
        $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\CheckPluginAccess::class);
        @include(__DIR__ . "/Inc/Option.php");
        $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\PreviewTemplate::class);
        // Isi berkas dari editor template: baris kosong di awal menentukan nomor baris, di akhir milik berkasnya
        \Illuminate\Foundation\Http\Middleware\TrimStrings::except('file_src');
        // Sebelum RateLimit, yang memindai isi berkas: berkas raksasa tidak perlu dibaca dulu
        $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\BatasUnggah::class);
        $kernel->appendMiddlewareToGroup('web', RateLimit::class);
        if (config('modules.multisite_enabled')) {
            $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\DemoGuard::class);
            \Leazycms\Web\Support\DemoMode::pasang();
        }
        $kernel->appendMiddlewareToGroup('web', \Leazycms\Web\Middleware\PageCache::class);
        \Leazycms\Web\Support\PageCache::pasang();

        $this->registerResources();
        \Leazycms\Web\Support\SpaNavigate::registerTemplateMarker();
        \Leazycms\Web\Support\SpaNavigate::guardLivewireEndpoints();
        $this->registerMigrations();
        $this->defineAssetPublishing();
        $this->cmsHandler();
        $this->registerRoutes();
        $this->commands([
            InstallCommand::class,
            \Leazycms\Web\Commands\RunBackupCommand::class,
            \Leazycms\Web\Commands\RestoreBackupCommand::class,
            \Leazycms\Web\Commands\CleanDemoCommand::class,
            \Leazycms\Web\Commands\RegisterCloudCommand::class,
            RouteListBlock::class,
            ResetPassword::class,
            UpdateCMS::class,
            ThemeUpdateCommand::class,
            PluginUpdateCommand::class,
            AssetLink::class,
            \Leazycms\Web\Commands\TailwindCommand::class,
            \Leazycms\Web\Commands\CreateModuleCommand::class
        ]);
        // Kemajuan pemulihan tetap bisa dilihat saat website dalam mode perbaikan
        \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::except([admin_path() . '/backup', admin_path() . '/backup/*']);
        // Perintahnya sendiri yang memutuskan aktif atau tidak dan jamnya, jadi bisa diatur dari panel
        $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, fn ($jadwal) => $jadwal->command('cms:backup:run --otomatis')->everyThirtyMinutes());
        if (config('modules.multisite_enabled')) {
            $this->callAfterResolving(\Illuminate\Console\Scheduling\Schedule::class, fn ($jadwal) => $jadwal->command('cms:demo:bersihkan')->everyFiveMinutes()->withoutOverlapping(10));
        }
        $this->handle500();
        $this->handle403();
    }

    protected function render403($request, Throwable $e)
    {
        $requestId = (string) Str::uuid();

        // Robot membuka alamat terlarang ribuan kali: alamat yang sama dicatat sekali, dan paling banyak 10 per IP, tiap 10 menit
        $ip = get_client_ip();
        $catat = rescue(fn () => \Illuminate\Support\Facades\Cache::add('log403:' . md5($ip . '|' . $request->url()), 1, 600) && \Illuminate\Support\Facades\RateLimiter::attempt('log403:' . $ip, 10, fn () => true, 600), true, false);
        if ($catat) {
            Log::warning('Forbidden Access Attempt', [
                'request_id' => $requestId,
                'message' => $e->getMessage(),
                'url' => $request->url(),
                'method' => $request->method(),
                'ip' => $ip,
                'user' => Auth::id(),
            ]);
        }

        // Jika API / JSON
        if ($request->expectsJson()) {
            return response()->json([
                'status' => 403,
                'message' => 'Access forbidden.',
                'request_id' => $requestId,
            ], 403)->header('X-Request-ID', $requestId);
        }

        return response(
            preg_replace('/\s+/', ' ', error403Msg($requestId)),
            403
        )
            ->header('Content-Type', 'text/html')
            ->header('X-Request-ID', $requestId);
    }
    public function register()
    {
        LogSensor::pasang($this->app);
        // Penampil log lama bisa dibuka semua admin tenant. Paketnya mungkin masih terpasang, jadi alamatnya ditutup dari sini
        config(['log-viewer.enabled' => false]);

        // Custom Autoloader for Plugins in resources/plugins/
        spl_autoload_register(function ($class) {
            if (\Illuminate\Support\Str::startsWith($class, 'App\\Http\\Controllers\\Plugins\\')) {
                $relative = substr($class, strlen('App\\Http\\Controllers\\Plugins\\'));
                $parts = explode('\\', $relative);
                $pluginNamespace = array_shift($parts);
                $pluginDir = \Illuminate\Support\Str::kebab($pluginNamespace);
                $path = resource_path('plugins/' . $pluginDir . '/Controllers/' . implode('/', $parts) . '.php');

                if (file_exists($path)) {
                    require_once $path;
                }
            }

            if (\Illuminate\Support\Str::startsWith($class, 'App\\Models\\Plugins\\')) {
                $relative = substr($class, strlen('App\\Models\\Plugins\\'));
                $parts = explode('\\', $relative);
                $pluginNamespace = array_shift($parts);
                $pluginDir = \Illuminate\Support\Str::kebab($pluginNamespace);
                $path = resource_path('plugins/' . $pluginDir . '/Models/' . implode('/', $parts) . '.php');
                if (file_exists($path)) {
                    require_once $path;
                }
            }
        });

        $this->configure();
        $this->registerServices();
        $this->registerFunctions();

        if (config('modules.public_path')) {
            $this->app->usePublicPath(base_path() . '/' . config('modules.public_path'));
        }
    }

    protected function cmsHandler()
    {


        if (!config('modules.installed') && !$this->app->runningInConsole()) {
            $view = view('cms::backend.pre-install')->render();
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response(minify_all_one_line($view), 503)->header('Content-Type', 'text/html')
            );
        }

        Carbon::setLocale('ID');
        date_default_timezone_set(config('modules.timezone'));
        // Jadwal dan formulir membaca app.timezone, yang di config/app.php bisa tertulis tetap UTC
        config(['app.timezone' => config('modules.timezone')]);
        Config::set('auth.providers.users.model', 'Leazycms\Web\Models\User');
        // Sesi dan cookie masuk dipakai bersama semua website, sedangkan di domain utama data pengguna tidak disaring per tenant.
        // Tanpa ini, sesi admin sebuah tenant yang dibawa ke domain utama diterima sebagai admin utama.
        Auth::provider('eloquent', fn ($app, array $config) => (new \Illuminate\Auth\EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn ($q) => config('modules.multisite_enabled') && app()->has('tenant') && $q->getModel() instanceof \Leazycms\Web\Models\User
                ? $q->where($q->getModel()->getTable() . '.tenant_id', tenant()->id) : $q));

        if (
            !config('modules.multisite_enabled') && DB::connection()->getDatabaseName() &&
            (config('modules.installed', false) ? true : $this->checkAllTables())
        ) {
            try {
                if (!config('modules.option')) {
                    $options = \Leazycms\Web\Models\Option::pluck('value', 'name')->toArray();
                    config(['modules.option' => $options]);
                }
            } catch (\Exception $e) {
                return abort(500, $e->getMessage());
            }

        }
        $this->loadTemplateConfig();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }

    protected function loadTemplateConfig()
    {
        $templateName = template();
        $globalConfigFile = resource_path("views/template/modules.blade.php");

        // Di multisite, saat boot(), middleware belum jalan sehingga template() bernilai null.
        // Kita selesaikan pencarian tenant di sini, dan cache ke IdentifyTenant::$currentTenant
        // agar middleware nanti tinggal pakai (menghindari duplikasi cache hit).
        if (empty($templateName) && config('modules.multisite_enabled') && !app()->runningInConsole()) {
            $host = request()->getHost();

            if (\Leazycms\Web\Middleware\IdentifyTenant::$currentTenant === null) {
                \Leazycms\Web\Middleware\IdentifyTenant::$currentTenant = \Leazycms\Web\Models\Tenant::resolveByHost($host);
            }

            $currentTenant = \Leazycms\Web\Middleware\IdentifyTenant::$currentTenant;

            if ($currentTenant) {
                app()->instance('tenant', $currentTenant);
                $options = \Illuminate\Support\Facades\Cache::rememberForever("tenant:{$currentTenant->domain}:options", function () use ($currentTenant) {
                    return \Leazycms\Web\Models\Option::where('tenant_id', $currentTenant->id)->pluck('value', 'name')->toArray();
                });

                // Bind options ke container agar middleware IdentifyTenant 
                // tidak perlu me-resolve ulang dan hit Cache yang kedua kalinya.
                app()->instance('tenant.options', $options);

                $templateName = $options['template'] ?? null;
            }
        }

        if (empty($templateName)) {
            $templateName = 'default';
        }

        $templateConfigFile = resource_path("views/template/{$templateName}/modules.blade.php");
        if (config('modules.multisite_enabled') && file_exists($globalConfigFile)) {
            try {
                ob_start();
                @include $globalConfigFile;
                ob_end_clean();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Global template config gagal diload: " . $e->getMessage());
            }
        }

        // Muat modules.blade.php spesifik untuk template aktif (override / config template)
        if (file_exists($templateConfigFile)) {
            try {

                ob_start();
                @include $templateConfigFile;
                ob_end_clean();
            } catch (\Throwable $e) {

                \Illuminate\Support\Facades\Log::warning("Template config gagal diload: " . $e->getMessage());
            }
        }

        // Auto-load plugin routes and views
        $disabledPlugins = get_disabled_plugins();

        $pluginsPaths = [
            resource_path('plugins')
        ];

        foreach ($pluginsPaths as $pluginsPath) {
            if (file_exists($pluginsPath)) {
                $pluginDirs = array_map('basename', \Illuminate\Support\Facades\File::directories($pluginsPath));
                foreach ($pluginDirs as $pluginName) {
                    if (!in_array($pluginName, $disabledPlugins)) {
                        // Register Views
                        $viewPath = $pluginsPath . '/' . $pluginName . '/views';
                        if (is_dir($viewPath)) {
                            $this->loadViewsFrom($viewPath, $pluginName);
                        }

                        $pluginRouteFile = $pluginsPath . '/' . $pluginName . '/routes/web.php';
                        if (file_exists($pluginRouteFile)) {
                            try {
                                ob_start();
                                @include $pluginRouteFile;
                                ob_end_clean();
                            } catch (\Throwable $e) {
                                \Illuminate\Support\Facades\Log::warning("Plugin route config gagal diload [{$pluginName}]: " . $e->getMessage());
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Summary of register
     * @return void
     */
    protected function registerFunctions()
    {
        require_once(__DIR__ . "/Inc/Helpers.php");
    }


    protected function checkAllTables()
    {
        $existingTables = Schema::getTableListing();
        $requiredTables = ['users', 'files', 'posts', 'categories', 'visitors', 'comments', 'tags', 'roles', 'logs', 'options'];
        return count(array_intersect($requiredTables, $existingTables)) === count($requiredTables);
    }


}
