<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Panel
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

        $admin_path = admin_path();
        foreach (get_module() as $modul) {
            if ($request->is($admin_path . '/' . $modul->name)) {
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => $modul->title,
                    ]
                ]);
            }

            if ($request->is($admin_path . '/' . $modul->name . '/*/edit')) {
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Edit ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/*/lihat', $admin_path . '/' . $modul->name . '/*/pratinjau')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Lihat ' . $modul->title,
                    ]
                ]);
            }


            if ($request->is($admin_path . '/' . $modul->name . '/category/*/edit')) {
                $title = 'Edit Kategori ' . $modul->title;
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => $title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/category/create')) {
                $title = 'Tambah Kategori ' . $modul->title;
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => $title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/category')) {
                $title = 'Kategori ' . $modul->title;
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => $title,
                    ]
                ]);
            }

            if ($request->is($admin_path . '/' . $modul->name . '/create')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Tambah ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/bulkaction')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Bulk Action ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/delete-all')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Hapus Semua ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/restore-all')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Pulihkan Semua ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/reorder')) {
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Reorder ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/category/reorder')) {
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Reorder Kategori ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/category/bulk-delete')) {
                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Bulk Delete Kategori ' . $modul->title,
                    ]
                ]);
            }
            if ($request->is($admin_path . '/' . $modul->name . '/sync-dummy')) {

                config([
                    'modules.current' => [
                        'post_type' => $modul->name,
                        'title_crud' => 'Sync ' . $modul->title,
                    ]
                ]);
            }

        }
        if (config('modules.multisite_enabled')) {
            $disallowedModules = app()->bound('tenant') ? app('tenant')->modules ?? [] : [];
            if (is_string($disallowedModules)) {
                $disallowedModules = json_decode($disallowedModules, true) ?? [];
            }
            if (is_array($disallowedModules) && count($disallowedModules) > 0) {
                if (config('modules.current.post_type') && in_array(config('modules.current.post_type'), $disallowedModules)) {
                    abort(404);
                }
            }
        }
        isNotInSession($request);

        $response = $next($request);
        if (str($response->headers->get('Content-Type'))->lower() == 'text/html; charset=utf-8') {

            $content = $response->getContent();
            if (strpos($request->fullUrl(), 'edit') === false) {
                $content = preg_replace_callback('/<img\s+([^>]*?)src=["\']([^"\']*?)["\']([^>]*?)>/', function ($matches) {
                    // Tanda ">" di dalam atribut (mis. onerror) memotong tag di tengah kutip: biarkan apa adanya
                    if (substr_count($matches[0], '"') % 2 !== 0 || strpos($matches[0], 'no-lazy') !== false) {
                        return $matches[0];
                    }
                    $attributes = $matches[1] . 'data-src="' . $matches[2] . '" ' . $matches[3];
                    if (strpos($attributes, 'class="') !== false) {
                        $attributes = preg_replace('/class=["\']([^"\']*?)["\']/', 'class="$1 lazyload" ', $attributes);
                    } else {
                        $attributes .= ' class="lazyload"';
                    }
                    return '<img ' . $attributes . ' src="/shimmer.gif">';
                }, $content);
            }
            if (in_array($request->segment(2), ['docs', 'appearance']) && strpos($content, '<textarea') !== false) {
                $content = isPrePanel($content);
            } else {
                $content = minify_all_one_line($content);
            }
            $isCmsLayout = strpos($content, '/backend/css/main.css') !== false && $request->segment(2) != 'media-manager';
            if ($isCmsLayout && strpos($content, 'globalMediaModal') === false && (preg_match('/<input\b[^>]*type\s*=\s*(["\'])file\1/i', $content) || strpos($content, 'btn-text-gmedia') !== false)) {
                try {
                    $jsSnippet = minify_all_one_line(init_modal_upload());
                    if (stripos($content, '</body>') !== false) {
                        $content = str_ireplace('</body>', $jsSnippet . "</body>", $content);
                    } else {
                        $content .= $jsSnippet;
                    }
                } catch (\Exception $e) {
                    // Ignore view render error if any
                }
            }
            $response->setContent($content);
        }

        return $response;
    }


}
