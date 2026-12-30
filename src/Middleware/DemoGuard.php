<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leazycms\Web\Support\DemoMode;

/**
 * Penjaga website demo. Di panel berlaku "tolak semua kecuali yang tertulis di sini", jadi halaman atau plugin baru
 * otomatis terkunci sampai sengaja diizinkan.
 */
class DemoGuard
{
    private const LIHAT = [
        'panel.dashboard', 'visitor.data', 'notifications.index', 'comments', 'comments.get', 'global.media.list', 'posts.filter_options', 'panel.search',
        'media-manager.index', 'media-manager.list', 'media-manager.check-usage', 'setting', 'setting.pratinjau_login', 'appearance', 'appearance.preview_image',
        'option', 'profile', 'user.account', 'tag', 'tag.create', 'tag.edit', 'polling', 'polling.create', 'polling.edit', 'login', 'login.latar', 'logout',
    ];
    private const LIHAT_MODUL = ['', '.create', '.edit', '.show', '.category', '.category.create', '.category.edit'];
    private const UNGGAH = ['media.upload', 'media-manager.upload', 'upload_image_summernote'];

    public function handle(Request $request, Closure $next)
    {
        $aktif = DemoMode::aktif();
        $sesi = $request->session();
        if ($sesi->has('demo_panel') && Auth::check() && (!$aktif || $sesi->get('demo_panel') !== tenant()?->id)) {
            // Mode demo sudah dimatikan. Tanpa ini, pengunjung yang masih masuk mendadak menjadi admin sungguhan.
            Auth::logout();
            $sesi->invalidate();
            $sesi->regenerateToken();

            return $request->expectsJson() ? response()->json(['message' => 'Sesi demo sudah berakhir.'], 401) : redirect('/');
        }
        if (!$aktif) {
            return $next($request);
        }

        $nama = (string) $request->route()?->getName();
        $this->bersihkanSesekali();
        if (in_array($nama, ['stream', 'media.stream', 'media.download'], true)) {
            return $this->berkas($request, $next);
        }
        if ($nama === 'pollingsubmit') {
            DemoMode::tolak('Polling di website demo tidak menerima jawaban.');
        }
        $tulis = !in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $unggahan = $tulis ? $this->periksaUnggahan($request) : 0;
        if (!Auth::check()) {
            $balasan = $next($request);
            // Masuk lewat formulir atau tautan sekali pakai: sesinya langsung ditandai sebagai sesi demo
            if (Auth::check()) {
                $sesi->put('demo_panel', tenant()->id);
            }

            return $balasan;
        }

        $sesi->put('demo_panel', tenant()->id);
        $panel = $request->is(admin_path(), admin_path() . '/*');
        if (!$this->boleh($request, $nama, $panel, $tulis)) {
            DemoMode::tolak($tulis ? DemoMode::TERKUNCI : 'Halaman itu tidak dibuka di website demo.');
        }
        if (in_array($nama, ['login', 'logout'], true) || (!$panel && !in_array($nama, self::UNGGAH, true))) {
            return $next($request);
        }

        // Unggahan lewat pustaka media disimpan tanpa peristiwa model, jadi dicatat dari ID terakhir
        $terakhir = $unggahan || $nama === 'media-manager.edit-image' ? (int) DB::table('files')->max('id') : null;
        $balasan = DemoMode::menjaga(fn () => $next($request));
        if ($terakhir !== null) {
            DB::table('files')->where('id', '>', $terakhir)->where('host', tenant()->domain)->where('user_id', Auth::id())
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from(DemoMode::TABEL)->where('jenis', 'file')->whereColumn('item_id', 'files.id'))
                ->pluck('id')->each(fn ($id) => DemoMode::catat('file', $id));
        }
        if ($tulis && $balasan->getStatusCode() < 400 && $this->menyimpan($nama)) {
            DemoMode::perpanjang();
        }
        // Dibaca pita hitung mundur. Dikirim di semua balasan, karena menyimpan sering berakhir dengan pengalihan.
        $balasan->headers->set('X-Demo-Sisa', (string) (DemoMode::sisaDetik() ?? ''));

        return $balasan;
    }

    private function modul(string $nama): ?string
    {
        $modul = Str::before($nama, '.');

        return get_module($modul) ? $modul : null;
    }

    private function menyimpan(string $nama): bool
    {
        return in_array($nama, [...self::UNGGAH, 'media-manager.edit-image', 'post.status', 'post.toggle_field', 'post.date_selector_field'], true) || Str::endsWith($nama, '.update');
    }

    private function boleh(Request $request, string $nama, bool $panel, bool $tulis): bool
    {
        if (!$panel) {
            if ($nama === 'media.destroy' || $request->is('log-viewer', 'log-viewer/*')) {
                return false;
            }

            // Halaman publik (formulir, komentar, pencarian) sama seperti untuk pengunjung biasa
            return !$tulis || in_array($nama, self::UNGGAH, true) || in_array('public', $request->route()->gatherMiddleware(), true);
        }
        $modul = $this->modul($nama);
        $ekor = $modul ? Str::after($nama, $modul) : null;
        if (!$tulis) {
            return in_array($nama, self::LIHAT, true) || ($modul && in_array($ekor, self::LIHAT_MODUL, true));
        }

        return in_array($nama, ['login', 'logout', 'visitor.data', ...self::UNGGAH], true)
            || ($modul && in_array($ekor, ['.datatable', '.category.datatable', '.pratinjau'], true))
            || ($modul && in_array($ekor, ['.update', '.destroyer'], true) && DemoMode::milikSaya('post', $this->kunci($request->route('post'))))
            || (in_array($nama, ['post.status', 'post.toggle_field', 'post.date_selector_field'], true) && DemoMode::milikSaya('post', $request->input('id')))
            || (in_array($nama, ['media-manager.destroy', 'media-manager.edit-image'], true) && DemoMode::milikSaya('file', $request->route('id')));
    }

    private function kunci($nilai)
    {
        return is_object($nilai) && method_exists($nilai, 'getKey') ? $nilai->getKey() : $nilai;
    }

    /** @return int jumlah berkas yang dikirim */
    private function periksaUnggahan(Request $request): int
    {
        $berkas = array_filter(\Illuminate\Support\Arr::flatten($request->allFiles()), fn ($b) => $b instanceof UploadedFile);
        foreach ($berkas as $b) {
            if (!$b->isValid() || $b->getSize() > DemoMode::MAKS_KB * 1024) {
                DemoMode::tolak('Di website demo, ukuran berkas paling besar ' . (DemoMode::MAKS_KB / 1024) . ' MB.');
            }
            if (Auth::check() && !in_array($b->getMimeType(), ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                DemoMode::tolak('Di website demo, berkas yang bisa diunggah hanya gambar JPG, PNG, WebP, atau GIF.');
            }
        }
        if (strlen((string) (is_string($request->input('image_data')) ? $request->input('image_data') : '')) > DemoMode::MAKS_KB * 1400) {
            DemoMode::tolak('Di website demo, ukuran berkas paling besar ' . (DemoMode::MAKS_KB / 1024) . ' MB.');
        }
        if ($berkas) {
            DemoMode::periksaJatah('file', count($berkas));
        }

        return count($berkas);
    }

    /** Berkas sementara hanya terbuka untuk pembuatnya dan tidak boleh tersimpan di CDN. */
    private function berkas(Request $request, Closure $next)
    {
        $file = DB::table(DemoMode::TABEL)->join('files', 'files.id', '=', 'item_id')->where('jenis', 'file')->where('files.file_name', (string) $request->route('slug'))->value('files.id');
        if (!$file) {
            return $next($request);
        }
        abort_unless(DemoMode::milikSaya('file', $file), 404);
        $balasan = $next($request);
        $balasan->headers->set('Cache-Control', 'private, no-store');
        $balasan->headers->remove('Expires');
        $balasan->headers->remove('Pragma');

        return $balasan;
    }

    /** Tidak semua server menjalankan penjadwal, jadi kunjungan ke website demo ikut membersihkan paling sering tiap menit. */
    private function bersihkanSesekali(): void
    {
        $tenant = (int) tenant()->id;
        if (Cache::add("demo-bersih:$tenant", 1, 60)) {
            app()->terminating(fn () => rescue(fn () => DemoMode::bersihkan($tenant, false, 40)));
        }
    }
}
