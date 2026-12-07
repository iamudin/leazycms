<?php

namespace Leazycms\Web\Support;

/**
 * Uji coba navigasi SPA panel admin dengan Livewire `wire:navigate`.
 *
 * Aktif hanya jika Livewire terpasang dan `modules.spa_navigate` bernilai true
 * (env CMS_SPA_NAVIGATE). Jika tidak aktif, layout admin berjalan seperti biasa.
 */
class SpaNavigate
{
    public static function enabled(): bool
    {
        return (bool) config('modules.spa_navigate') && class_exists(\Livewire\Livewire::class);
    }

    /** Request yang dikirim oleh `wire:navigate` (fetch HTML halaman berikutnya). */
    public static function isNavigateRequest(): bool
    {
        return request()->hasHeader('X-Livewire-Navigate');
    }

    /**
     * Pada request navigate, ubah setiap <script> JavaScript menjadi inert
     * (type="text/cms-deferred") supaya tidak dijalankan Livewire saat body
     * ditukar. Runner CmsSpa lalu menjalankannya berurutan, menunggu script
     * eksternal selesai dimuat, dan melewati library yang sudah pernah dimuat.
     *
     * Pada load halaman penuh, HTML dikembalikan apa adanya.
     */
    public static function deferScripts(?string $html): string
    {
        $html = (string) $html;

        if ($html === '' || ! static::enabled() || ! static::isNavigateRequest()) {
            return $html;
        }

        return static::deferScriptTags($html);
    }

    /** Ubah setiap <script> JavaScript di $html menjadi type="text/cms-deferred". */
    protected static function deferScriptTags(string $html): string
    {
        // Cocokkan elemen <script> utuh (sampai </script> pertama, sama seperti
        // parser HTML) supaya teks "<script" di dalam string JS tidak tersentuh.
        return preg_replace_callback('#<script(?=[\s>])([^>]*)>(.*?)</script\s*>#is', function ($m) {
            $attrs = $m[1];
            $type = null;

            if (preg_match('#\btype\s*=\s*(["\']?)([^"\'\s>]+)\1#i', $attrs, $t)) {
                $type = strtolower($t[2]);

                if (! in_array($type, ['text/javascript', 'application/javascript', 'module'], true)) {
                    return $m[0]; // JSON, template, dll. biarkan.
                }

                $attrs = preg_replace('#\btype\s*=\s*(["\']?)[^"\'\s>]+\1#i', '', $attrs, 1);
            }

            $typeAttr = $type ? ' data-cms-type="' . $type . '"' : '';

            return '<script type="text/cms-deferred"' . $typeAttr . $attrs . '>' . $m[2] . '</script>';
        }, $html) ?? $html;
    }

    /** Pesan flash sesi untuk ditampilkan oleh CmsSpa setelah halaman siap. */
    public static function flashes(): array
    {
        $out = [];

        foreach (['success', 'warning', 'danger'] as $type) {
            if (session()->has($type)) {
                $out[] = ['type' => $type, 'message' => (string) session($type)];
            }
        }

        return $out;
    }

    /**
     * Isi script dari folder public milik package (bukan salinan di public/ aplikasi),
     * untuk disisipkan inline. Salinan di public/ bisa tertinggal versi bila aset belum
     * dipublish ulang (mis. aplikasi yang memuat package lewat path). Mengembalikan null
     * jika file tidak ada atau tidak aman disisipkan inline.
     */
    public static function packageScript(string $relativePath): ?string
    {
        $file = dirname(__DIR__) . '/public/' . ltrim($relativePath, '/');

        if (str_contains($relativePath, '..') || ! is_file($file)) {
            return null;
        }

        $js = (string) file_get_contents($file);

        return ($js === '' || stripos($js, '</script') !== false) ? null : $js;
    }

    /** Versi aset berbasis waktu modifikasi file agar URL stabil antar navigasi. */
    public static function assetVersion(string $relativePath): string
    {
        $file = public_path($relativePath);

        return is_file($file) ? (string) filemtime($file) : '1';
    }

    /* ---------------------------------------------------------------------
     | Frontend (template di resources/views/template/{nama})
     |
     | Aktif jika env CMS_SPA_FRONTEND menyala, Livewire terpasang, dan template
     | aktif menyatakan siap dengan "spa": true di theme.json. Template tanpa
     | penanda itu tetap memakai reload penuh seperti biasa.
     * --------------------------------------------------------------------- */

    /** @var array<string, bool> */
    protected static array $templateSpa = [];

    public static function frontendEnabled(): bool
    {
        return (bool) config('modules.spa_navigate_frontend')
            && class_exists(\Livewire\Livewire::class)
            && static::templateSupportsSpa((string) template());
    }

    /**
     * Tandai request yang merender header template aktif. Hanya halaman seperti ini
     * yang diberi SPA: halaman plugin dengan layout sendiri (CSS/head berbeda) tetap
     * reload penuh, karena Livewire tidak membuang CSS halaman sebelumnya.
     */
    public static function registerTemplateMarker(): void
    {
        \Illuminate\Support\Facades\View::composer('template.*.header', function ($view) {
            if ($view->name() === 'template.' . template() . '.header') {
                request()->attributes->set('cms_spa_template_page', true);
            }
        });
    }

    public static function templatePageRendered(): bool
    {
        return (bool) request()->attributes->get('cms_spa_template_page');
    }

    public static function templateSupportsSpa(string $template): bool
    {
        if ($template === '' || str_contains($template, '..')) {
            return false;
        }

        if (! array_key_exists($template, static::$templateSpa)) {
            $path = resource_path('views/template/' . $template . '/theme.json');
            $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
            static::$templateSpa[$template] = is_array($json) && ! empty($json['spa']);
        }

        return static::$templateSpa[$template];
    }

    /**
     * Path (tanpa slash depan) yang selalu dibuka dengan reload penuh: panel admin,
     * auth, endpoint non-HTML, dan halaman plugin (custom web route) yang tidak
     * memakai layout template.
     */
    public static function frontendExcludedPaths(): array
    {
        $paths = [
            admin_path(), 'login', 'logout', 'register', 'password', 'forgot-password',
            'reset-password', 'livewire', 'api', 'lz-track', 'lz-tts', 'captcha',
            'captcha-image', 'favicon',
        ];

        foreach ((array) config('modules.custom_web_route', []) as $route) {
            $paths[] = explode('{', (string) ($route['path'] ?? ''))[0];
        }

        $paths = array_map(fn ($p) => strtolower(trim((string) $p, "/ \t")), $paths);
        $paths = array_unique(array_filter($paths, fn ($p) => $p !== '' && ! str_contains($p, ',')));
        sort($paths);

        // Buang path yang sudah tercakup prefix lain (mis. "e-office/login" oleh "e-office").
        $out = [];
        foreach ($paths as $p) {
            $covered = false;
            foreach ($out as $prefix) {
                if (str_starts_with($p, $prefix . '/')) {
                    $covered = true;
                    break;
                }
            }
            if (! $covered) {
                $out[] = $p;
            }
        }

        return $out;
    }

    /**
     * Pasang SPA pada HTML halaman frontend:
     * - runtime CmsSpa tepat setelah <head> (sebelum script template, agar atribut
     *   <html> asli dari server bisa dicatat);
     * - JS milik template (/template/{nama}/..., bukan .min.js) diberi data-cms-rerun
     *   agar dijalankan ulang di setiap halaman;
     * - pada request navigate, script di <body> di-defer untuk dijalankan CmsSpa;
     * - CmsSpa.pageEnd() dan script Livewire sebelum </body>.
     */
    public static function injectFrontend(string $html): string
    {
        if (! preg_match('#<head\b[^>]*>#i', $html, $head, PREG_OFFSET_CAPTURE)
            || ! preg_match('#<body\b[^>]*>#i', $html, $body, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $bodyEnd = strripos($html, '</body>');
        $bodyStart = $body[0][1] + strlen($body[0][0]);

        if ($bodyEnd === false || $bodyEnd < $bodyStart) {
            return $html;
        }

        $tail = '<script>window.CmsSpa && window.CmsSpa.pageEnd();</script>'
            . \Livewire\Mechanisms\FrontendAssets\FrontendAssets::scripts();

        $bodyHtml = static::markTemplateScripts(substr($html, $bodyStart, $bodyEnd - $bodyStart));
        if (static::isNavigateRequest()) {
            $bodyHtml = static::deferScriptTags($bodyHtml);
        }

        $html = substr($html, 0, $bodyStart) . $bodyHtml . $tail . substr($html, $bodyEnd);

        $runtime = view('cms::backend.layout.spa', [
            'spaMode' => 'front',
            'spaExclude' => implode(',', static::frontendExcludedPaths()),
        ])->render();

        $headEnd = $head[0][1] + strlen($head[0][0]);

        return substr($html, 0, $headEnd) . $runtime . substr($html, $headEnd);
    }

    /** Tandai <script src> milik template aktif agar dijalankan ulang setiap navigasi. */
    protected static function markTemplateScripts(string $html): string
    {
        $host = request()->getHost();

        return preg_replace_callback('#<script\b[^>]*\bsrc\s*=\s*(["\'])([^"\']+)\1[^>]*>#i', function ($m) use ($host) {
            $tag = $m[0];

            if (stripos($tag, 'data-cms-rerun') !== false || stripos($tag, 'data-navigate-once') !== false) {
                return $tag;
            }

            $parts = parse_url(html_entity_decode($m[2]));
            if ($parts === false || (isset($parts['host']) && strcasecmp($parts['host'], $host) !== 0)) {
                return $tag;
            }

            $path = $parts['path'] ?? '';
            if (! preg_match('#^/template/[^/]+/#i', $path) || preg_match('#\.min\.js$#i', $path)) {
                return $tag;
            }

            return substr($tag, 0, -1) . ' data-cms-rerun>';
        }, $html) ?? $html;
    }
}
