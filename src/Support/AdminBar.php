<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;

/** Bilah tipis di atas website untuk pengguna panel yang sedang masuk. Pengunjung biasa tidak pernah menerimanya. */
class AdminBar
{
    private const STATUS = ['publish' => 'Terbit', 'draft' => 'Draf'];

    public static function pasang(string $html, Response $balasan, Request $request): string
    {
        if (!self::halamanWebsite($balasan, $request)) {
            return $html;
        }
        $user = Auth::user();
        if (!$user instanceof User || (!$user->isAdmin() && PanelModules::untuk($user)->isEmpty())) {
            return get_option('cache_web') === 'Y' ? self::penyegar($html) : $html;
        }
        $bilah = rescue(fn () => view('cms::layouts.bilah-admin', self::isi($user, $request))->render());
        if (!$bilah) {
            return $html;
        }
        $jumlah = 0;
        $html = preg_replace_callback('/<body\b[^>]*>/i', fn ($m) => $m[0] . $bilah, $html, 1, $jumlah) ?? $html;
        if ($jumlah) {
            $request->attributes->set('lz_bilah_admin', true);
        }

        return $html;
    }

    /** Halaman ini memuat nama pengguna dan token, jadi tidak boleh tersimpan di cache mana pun. */
    public static function tampil(Request $request): bool
    {
        return (bool) $request->attributes->get('lz_bilah_admin');
    }

    private static function halamanWebsite(Response $balasan, Request $request): bool
    {
        $pengendali = (string) $request->route()?->getAction('controller');

        return $request->isMethod('GET') && $balasan->getStatusCode() === 200 && !is_custom_web_route_matched()
            && str_ends_with(strtok($pengendali, '@') ?: '', '\WebController')
            && !TemplatePreview::active() && !PostPreview::aktif() && !FastPages::diambilAwal($request);
    }

    private static function isi(User $user, Request $request): array
    {
        $post = config('modules.data');
        $modul = $request->route()->getActionMethod() === 'detail' && $post instanceof Post ? get_module($post->type) : null;
        $ubah = $kelola = null;
        if ($modul) {
            $milik = (int) $post->user_id === (int) $user->id || PanelModules::berhak($user, $modul->name, 'admin');
            $ubah = $milik && PanelModules::berhak($user, $modul->name, 'update') && Route::has($modul->name . '.edit') ? route($modul->name . '.edit', $post->id) : null;
        } elseif (in_array($request->route()->getActionMethod(), ['index', 'category', 'archive'], true) && ($m = get_module(get_post_type())) && PanelModules::untuk($user)->contains('name', $m->name) && Route::has($m->name)) {
            $kelola = ['nama' => $m->title, 'url' => route($m->name)];
        }

        return [
            'user' => $user,
            'status' => $modul ? ['nama' => $modul->title, 'teks' => self::STATUS[$post->status] ?? ucfirst((string) $post->status), 'terbit' => $post->status === 'publish'] : null,
            'ubah' => $ubah,
            'kelola' => $kelola,
            'perbaikan' => get_option('site_maintenance') === 'Y',
            'tambah' => PanelModules::bisaTambah($user)->map(fn ($m) => ['nama' => $m->title, 'url' => route($m->name . '.create')])->all(),
        ];
    }

    /**
     * Saat cache halaman menyala, browser pengguna panel bisa masih menyimpan halaman dari sebelum ia masuk. Panel menandai
     * browsernya dengan cookie; halaman lama lalu diambil ulang sekali. Penandanya tidak memberi hak apa pun.
     */
    private static function penyegar(string $html): string
    {
        $skrip = '<script>(function(){if(!/(^|; )lz_panel=1/.test(document.cookie)||window.top!==window)return;var t=";path=/;SameSite=Lax";document.cookie="lz_panel=;max-age=0"+t;fetch(location.href,{cache:"reload",credentials:"same-origin"}).then(function(r){return r.text()}).then(function(h){if(h.indexOf("lz-bilah-"+"isi")>0){document.cookie="lz_panel=1;max-age=2592000"+t;location.reload()}}).catch(function(){})})()</script>';
        $di = strripos($html, '</body>');

        return $di === false ? $html : substr_replace($html, $skrip, $di, 0);
    }
}
