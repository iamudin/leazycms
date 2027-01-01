<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Leazycms\Web\Engines\SafeViewEngine;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Pratinjau editor template: halaman situs yang memakai isi editor yang belum disimpan.
 *
 * Isi editor ditulis ke folder draf milik admin yang mengedit, lalu folder itu didahulukan saat mencari view,
 * tetapi hanya pada request admin itu sendiri yang memakai parameter PARAM. Pengunjung tetap melihat berkas asli.
 * Jalur draf tetap memuat "/template/{slug}/", jadi SafeViewEngine memeriksanya seperti berkas template biasa.
 */
class TemplatePreview
{
    public const PARAM = 'lz-preview';

    private const ASSETS = ['/styles.css', '/scripts.js'];

    /* ---- Mode pratinjau pada request halaman ---- */

    /** Dipanggil middleware. Mengembalikan false bila pengunjung ini tidak berhak memakai pratinjau. */
    public static function start(Request $request): bool
    {
        if (!static::allowed()) {
            return false;
        }

        $finder = View::getFinder();
        $request->attributes->set('lz_preview_paths', $finder->getPaths());
        $finder->prependLocation(static::directory());
        $finder->flush();
        // Layar pemuat tidak perlu muncul setiap kali halaman dimuat ulang
        $request->query->set('preview_preload', 'none');

        return true;
    }

    public static function stop(Request $request): void
    {
        View::getFinder()->setPaths($request->attributes->get('lz_preview_paths'));
        View::getFinder()->flush();
    }

    public static function active(): bool
    {
        return request()->attributes->has('lz_preview_paths');
    }

    /** Syaratnya sama dengan membuka editor template. */
    private static function allowed(): bool
    {
        return (bool) Auth::user()?->isAdmin() && TemplateFiles::bolehMengedit();
    }

    /** Susunan halaman utama yang sedang dilihat admin di Pengaturan › Template sebelum disimpan. Pengunjung tidak bisa memakainya. */
    public static function susunan(Request $request): ?string
    {
        $pilih = $request->query('lz-susunan');
        if (!is_string($pilih) || !Auth::user()?->isAdmin()) {
            return null;
        }

        return $pilih === 'default' || (preg_match('/^home-[\w-]+\.blade\.php$/', $pilih) && is_file(resource_path('views/template/' . template() . '/' . $pilih))) ? $pilih : null;
    }

    /* ---- Draf ---- */

    private static function directory(): string
    {
        return storage_path('app/template-preview/' . md5(request()->getHost() . '|' . Auth::id()));
    }

    private static function draftPath(string $file): string
    {
        return static::directory() . '/template/' . template() . $file;
    }

    /** modules.blade.php dan Controller dijalankan sebelum halaman dibuat, jadi baru terlihat setelah disimpan. */
    private static function isDraftable(string $file): bool
    {
        return in_array($file, self::ASSETS, true)
            || (preg_match('#^(/[\w-][\w. -]*)+\.blade\.php$#', $file)
                && !str_contains($file, '..')
                && basename($file) !== 'modules.blade.php'
                && is_file(resource_path('views/template/' . template() . $file)));
    }

    /**
     * Simpan isi editor sebagai draf dan beri tahu halaman mana yang menampilkannya.
     * Kode yang belum selesai ditulis tidak disimpan, supaya pratinjau tetap di tampilan terakhir yang benar.
     */
    public static function store(string $file, string $content): array
    {
        $view = str_replace('/', '.', trim(Str::before($file, '.blade.php'), '/'));
        $url = str_ends_with($file, '.blade.php') ? static::pageUrl($view) : null;
        $result = [
            'msg' => 'success',
            'url' => url($url ?? '/') . ($url === '/' || $url === null ? '/' : '') . '?' . self::PARAM . '=1',
            // false: berkas ini dipakai di banyak halaman, jadi pratinjau boleh tetap di halaman yang sedang dibuka
            'exact' => $url !== null,
            // header dan footer dipasang oleh kerangka situs, jadi tidak disebut di berkas template mana pun
            'unused' => str_ends_with($file, '.blade.php') && $url === null && !in_array($view, ['header', 'footer', 'modules'], true),
            'draft' => static::isDraftable($file),
            'blocked' => null,
            // Gaya bisa diganti di halaman yang sedang terbuka, tanpa memuatnya ulang
            'style' => $file === '/styles.css' ? static::absoluteUrls($content) : null,
        ];

        if (!$result['draft']) {
            static::forget();

            return $result;
        }

        $content = str_replace("\r\n", "\n", $content);

        if (!in_array($file, self::ASSETS, true)) {
            if ($error = TemplateSyntax::check($file, $content)) {
                return ['msg' => 'error', 'error' => $error] + $result;
            }

            $content = TemplateSyntax::keepLineNumbers($content);
            $engine = View::getEngineResolver()->resolve('blade');
            $result['blocked'] = $engine instanceof SafeViewEngine ? $engine->forbiddenKeywordIn($content) : null;
        }

        $path = static::draftPath($file);
        static::forget($path);
        static::forgetCompiled($path);
        File::ensureDirectoryExists(dirname($path));
        File::replace($path, $content);
        touch(static::directory());

        return $result;
    }

    /** Hapus draf lama: milik admin ini (kecuali $except), dan milik siapa pun yang sudah lebih dari sehari. */
    private static function forget(?string $except = null): void
    {
        $own = static::directory();

        foreach (File::isDirectory(dirname($own)) ? File::directories(dirname($own)) : [] as $directory) {
            if ($directory !== $own && File::lastModified($directory) > now()->subDay()->getTimestamp()) {
                continue;
            }
            foreach (File::allFiles($directory) as $file) {
                if ($file->getPathname() !== $except) {
                    static::forgetCompiled($file->getPathname());
                    File::delete($file->getPathname());
                }
            }
            if ($directory !== $own) {
                File::deleteDirectory($directory);
            }
        }
    }

    /** Draf berubah beberapa kali per menit di alamat yang sama, jadi hasil olahan lamanya harus dilupakan. */
    private static function forgetCompiled(string $path): void
    {
        SafeViewEngine::recheck($path);
        $compiled = app('blade.compiler')->getCompiledPath($path);
        File::delete($compiled);

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($compiled, true);
        }
    }

    /* ---- Hasil halaman ---- */

    /** Sisipkan penghubung ke editor dan draf CSS/JS ke halaman yang sudah jadi. */
    public static function decorate(Request $request, Response $response): Response
    {
        if ($response->isRedirection() && ($target = $response->headers->get('Location'))) {
            if (parse_url($target, PHP_URL_HOST) === $request->getHost() && !str_contains($target, self::PARAM . '=')) {
                $response->headers->set('Location', $target . (str_contains($target, '?') ? '&' : '?') . self::PARAM . '=1');
            }

            return $response;
        }

        // Kebijakan same-origin memutus hubungan jendela pratinjau dengan editor yang membukanya
        $response->headers->remove('Cross-Origin-Opener-Policy');
        $response->headers->set('X-Robots-Tag', 'noindex');

        $content = $response->getContent();

        if (!is_string($content) || !str_contains((string) $response->headers->get('Content-Type'), 'text/html') || stripos($content, '</body>') === false) {
            return $response;
        }

        $script = '<script>window.lzPreviewError = ' . json_encode($request->attributes->get('lz_preview_error'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . ';</script>'
            . '<script>' . SpaNavigate::packageScript('backend/js/template-preview-page.js') . '</script>';
        $content = static::useDraftAssets($content);
        $response->setContent(substr_replace($content, $script, strripos($content, '</body>'), 0));

        return $response;
    }

    private static function useDraftAssets(string $content): string
    {
        $base = url('template/' . template());
        $style = is_file($css = static::draftPath('/styles.css'))
            ? '<style data-lz-style>' . str_ireplace('</style', '<\/style', static::absoluteUrls(File::get($css))) . '</style>'
            : null;

        // Penanda data-lz-style dipakai template-preview-page.js untuk mengganti gaya tanpa memuat ulang halaman
        $content = preg_replace_callback(
            '#<link([^>]*' . preg_quote($base . '/styles.css', '#') . '[^>]*>)#i',
            fn ($match) => $style ?? '<link data-lz-style' . $match[1],
            $content
        );

        if (is_file($js = static::draftPath('/scripts.js'))) {
            $script = '<script>' . str_ireplace('</script', '<\/script', File::get($js)) . '</script>';
            $content = preg_replace_callback('#<script[^>]*' . preg_quote($base . '/scripts.js', '#') . '[^>]*>\s*</script>#i', fn () => $script, $content);
        }

        return $content;
    }

    /** Alamat relatif dihitung dari letak styles.css, bukan dari halaman yang memuatnya. */
    private static function absoluteUrls(string $css): string
    {
        return preg_replace('#url\((["\']?)(?!["\']?(?:[a-z][a-z0-9+.-]*:|/|\#))#i', 'url($1' . url('template/' . template()) . '/', $css);
    }

    /** Ganti halaman galat umum dengan penjelasan letak kesalahannya. Null: bukan urusan pratinjau. */
    public static function errorResponse(\Throwable $e): ?Response
    {
        if (!static::active() || ($e instanceof HttpExceptionInterface && $e->getStatusCode() !== 500)
            || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException
            || $e instanceof \Illuminate\Auth\AuthenticationException
            || $e instanceof \Illuminate\Auth\Access\AuthorizationException
            || $e instanceof \Illuminate\Validation\ValidationException
            || $e instanceof \Illuminate\Session\TokenMismatchException) {
            return null;
        }

        $viewFile = preg_match('/\(View: (.+?)\)/', $e->getMessage(), $match) ? $match[1] : null;

        while ($e instanceof \Illuminate\View\ViewException && $e->getPrevious()) {
            $e = $e->getPrevious();
        }

        $error = static::locate($e) + [
            'message' => trim(preg_replace('/\(View: .+?\)/', '', $e->getMessage())),
            'file' => $viewFile ? ltrim(Str::after($viewFile, '/template/' . template()), '/') : null,
            'line' => null,
            'excerpt' => [],
        ];
        request()->attributes->set('lz_preview_error', ['message' => $error['message'], 'line' => $error['line'], 'file' => $error['file']]);

        // Dibaca template-save.js untuk menolak penyimpanan. Pesannya dipendekkan supaya header tidak ditolak server web
        $header = rawurlencode(json_encode(['message' => Str::limit($error['message'], 300)] + request()->attributes->get('lz_preview_error'), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        // Content-Type tanpa charset: middleware publik tidak menambahkan SEO dan skrip situs ke halaman ini
        return response(view()->file(dirname(__DIR__) . '/views/backend/layout/template-preview-error.blade.php', $error)->render(), 500)
            ->header('Content-Type', 'text/html')
            ->header('X-Lz-Preview-Error', $header);
    }

    /**
     * Cari baris di draf yang memicu galat, langsung maupun lewat fungsi yang dipanggilnya.
     * Bila pemicunya berkas lain yang disertakan draf, kesalahannya bukan milik draf.
     */
    private static function locate(\Throwable $e): array
    {
        $root = static::directory() . '/template/' . template();
        $frames = array_merge([['file' => $e->getFile(), 'line' => $e->getLine()]], $e->getTrace());

        foreach (File::isDirectory($root) ? File::allFiles($root) : [] as $draft) {
            $compiled = app('blade.compiler')->getCompiledPath($draft->getPathname());

            foreach ($frames as $frame) {
                $file = $frame['file'] ?? '';

                if ($file !== $compiled && dirname($file) === dirname($compiled)) {
                    break;
                }
                if ($file === $compiled) {
                    $lines = explode("\n", File::get($draft->getPathname()));
                    $first = max(0, $frame['line'] - 4);

                    return [
                        'file' => str_replace('\\', '/', $draft->getRelativePathname()),
                        'line' => $frame['line'],
                        'excerpt' => array_combine(range($first + 1, $first + count($part = array_slice($lines, $first, 7))), $part),
                    ];
                }
            }
        }

        return [];
    }

    /* ---- Berkas template ke alamat halaman ---- */

    /** Alamat satu halaman yang benar-benar memakai view ini, atau null bila tidak ada halaman khususnya. */
    private static function pageUrl(string $view, array $visited = []): ?string
    {
        $parts = explode('.', $view, 3);
        $homePage = str_replace('.blade.php', '', (string) get_option('home_page'));

        if ($view === ($homePage === '' || $homePage === 'default' ? 'home' : $homePage)) {
            return '/';
        }

        $url = match (true) {
            $view === '404' => 'halaman-tidak-ditemukan',
            $view === 'search' => static::searchUrl(),
            $view === 'author.index' => 'author',
            $view === 'author.detail' => static::authorUrl(),
            $parts[0] === 'tags' && isset($parts[1]) => static::tagUrl($parts[1]),
            isset($parts[1]) => static::moduleUrl($parts[0], $parts[1], $parts[2] ?? null),
            default => static::sharedUrl($view),
        };

        return $url ?? static::includedUrl($view, $visited);
    }

    private static function posts(string $module)
    {
        return Post::withTenant()->onType($module)->published()->latest('created_at');
    }

    private static function moduleUrl(string $name, string $page, ?string $slug = null): ?string
    {
        $module = get_module($name);

        if (!$module || !($module->public ?? false)) {
            return null;
        }

        switch ($page) {
            case 'index':
                return $module->web->index ? $name : null;
            case 'archive':
                $date = $module->web->archive ? static::posts($name)->value('created_at') : null;

                return $date ? $name . '/archive/' . \Illuminate\Support\Carbon::parse($date)->year : null;
            case 'category':
                if (!$module->form->category) {
                    return null;
                }
                $category = Category::whereType($name)->whereStatus('publish')->whereHas('posts', fn ($q) => $q->published());

                return $category->when($slug, fn ($q) => $q->whereSlug($slug))->value('url');
            case 'post-parent':
                $parentType = $module->form->post_parent[1] ?? null;
                $parents = $parentType ? static::posts($name)->whereNotNull('parent_id')->limit(50)->pluck('parent_id') : collect();
                $parent = $parents->isEmpty() ? null : static::posts($parentType)->whereIn('id', $parents)->value('slug');

                return $parent ? "$name/$parentType/$parent" : null;
            case 'detail':
                // Lewati yang dialihkan, berkata sandi, atau punya berkas tampilan sendiri
                return $module->web->detail
                    ? static::posts($name)->whereNull('redirect_to')->where(fn ($q) => $q->whereNull('password')->orWhereIn('password', ['', '0']))->limit(20)->get(['id', 'slug', 'url', 'type', 'created_at'])
                        ->first(fn ($post) => !View::exists(get_view("$name.{$post->slug}")))?->url
                    : null;
            default:
                return $module->web->detail ? static::posts($name)->where('slug', $page)->value('url') : null;
        }
    }

    /** index, detail, category, dan seterusnya di akar template dipakai modul yang tidak punya berkas sendiri. */
    private static function sharedUrl(string $view): ?string
    {
        if (!in_array($view, ['index', 'detail', 'category', 'archive', 'post-parent'], true)) {
            return null;
        }

        // Modul dengan isi terbanyak paling berguna sebagai contoh
        $total = Post::withTenant()->published()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type');

        foreach (collect(get_module())->sortByDesc(fn ($module) => $total[$module->name] ?? 0) as $module) {
            if (!View::exists(get_view("{$module->name}.$view")) && ($url = static::moduleUrl($module->name, $view))) {
                return $url;
            }
        }

        return null;
    }

    private static function searchUrl(): ?string
    {
        $module = collect(get_module())->first(fn ($m) => ($m->public ?? false) && $m->web->detail && $m->web->index && static::posts($m->name)->exists());
        $word = $module ? collect(explode('-', Str::slug((string) static::posts($module->name)->value('title'))))->sortByDesc(fn ($w) => strlen($w))->first() : null;

        return $word && get_option('disable_search') !== 'Y' ? 'search/' . $word : null;
    }

    private static function authorUrl(): ?string
    {
        $slug = User::whereHas('posts', fn ($q) => $q->published())->value('slug');

        return $slug ? 'author/' . $slug : null;
    }

    private static function tagUrl(string $page): ?string
    {
        $slug = Tag::whereHas('posts', fn ($q) => $q->published())->when($page !== 'index', fn ($q) => $q->whereSlug($page))->value('slug');

        return $slug ? 'tags/' . $slug : null;
    }

    /** Potongan seperti partials/kartu: pakai halaman pertama yang menyertakannya. */
    private static function includedUrl(string $view, array $visited): ?string
    {
        if (count($visited) > 3) {
            return null;
        }

        $root = resource_path('views/template/' . template());

        $files = collect(File::isDirectory($root) ? File::allFiles($root) : [])
            ->sortBy(fn ($file) => match ($file->getRelativePathname()) { 'home.blade.php' => 0, '404.blade.php' => 2, default => 1 });

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            $name = str_replace('/', '.', Str::before($path, '.blade.php'));

            if (!str_ends_with($path, '.blade.php') || $name === $view || $name === 'modules' || in_array($name, $visited, true)) {
                continue;
            }
            if (preg_match('/(?:@(?:include|each|extends|component)\w*|view|blade_path)\s*\([^\n]*?[\'".]' . preg_quote($view, '/') . '[\'"]/', $file->getContents())
                && ($url = static::pageUrl($name, [...$visited, $view]))) {
                return $url;
            }
        }

        return null;
    }
}
