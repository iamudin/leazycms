<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Leazycms\Web\Support\PostPreview;
use Leazycms\Web\Support\TemplatePreview;

/** Menampilkan draf editor template (Support/TemplatePreview.php) dan pratinjau tulisan (Support/PostPreview.php) kepada pembuatnya. */
class PreviewTemplate
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->query->has(PostPreview::PARAM) && !$request->is(admin_path(), admin_path() . '/*')) {
            return PostPreview::layani($request, $next);
        }

        if (!$request->query->has(TemplatePreview::PARAM)) {
            return $next($request);
        }

        if (TemplatePreview::start($request)) {
            try {
                $response = TemplatePreview::decorate($request, $next($request));
            } finally {
                TemplatePreview::stop($request);
            }
        } else {
            $response = $next($request);
        }

        // Juga untuk pengunjung biasa: jangan sampai alamat pratinjau tersimpan di cache CDN
        $response->headers->set('Cache-Control', 'private, no-cache, no-store, must-revalidate');

        return $response;
    }
}
