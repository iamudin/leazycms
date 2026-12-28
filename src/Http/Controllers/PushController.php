<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Leazycms\Web\Support\PanelPush;
use Leazycms\Web\Support\WebPush;

/** Pendaftaran perangkat penerima push pemberitahuan panel. */
class PushController extends Controller
{
    /** Pekerja latar browser. Terbuka tanpa login, karena browser memperbaruinya juga saat sesi sudah habis. */
    public function pekerja()
    {
        return response(self::SKRIP, 200, ['Content-Type' => 'application/javascript; charset=utf-8', 'Cache-Control' => 'no-cache, private']);
    }

    /** iPhone dan iPad hanya mengizinkan push untuk panel yang ditambahkan ke Layar Utama. */
    public function manifest()
    {
        $nama = trim('Panel ' . get_option('site_title'));
        $ikon = get_option('pwa_icon_512') ?: (get_option('icon') ?: noimage());

        return response()->json([
            'id' => url(admin_path()), 'name' => $nama, 'short_name' => \Illuminate\Support\Str::limit($nama, 24, ''), 'start_url' => route('panel.dashboard'),
            'scope' => url('/'), 'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#009688',
            'icons' => [['src' => url($ikon), 'sizes' => '512x512', 'purpose' => 'any']],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'no-cache, private'], JSON_UNESCAPED_SLASHES);
    }

    public function simpan(Request $request)
    {
        abort_unless(PanelPush::siap(), 503, 'Fitur ini belum siap. Jalankan migrasi database dulu.');
        $data = $request->validate(['endpoint' => 'required|string|max:1500', 'p256dh' => 'required|string|max:100', 'auth' => 'required|string|max:40', 'contoh' => 'nullable|boolean']);
        abort_unless(WebPush::alamatSah($data['endpoint']) && WebPush::kunciSah($data['p256dh'], $data['auth']), 422, 'Browser ini memakai layanan push yang tidak dikenali.');
        $sidik = PanelPush::simpan($request, $request->user(), $data['endpoint'], $data['p256dh'], $data['auth']);
        if ($request->boolean('contoh') && !PanelPush::kirimContoh($sidik)) {
            return response()->json(['message' => 'Perangkat sudah terdaftar, tetapi contohnya gagal terkirim. Coba lagi sebentar lagi.'], 502);
        }

        return response()->json(['message' => 'Push menyala di perangkat ini.']);
    }

    public function hapus(Request $request)
    {
        PanelPush::lepas($request);

        return response()->json(['message' => 'Push dimatikan di perangkat ini.']);
    }

    private const SKRIP = <<<'JS'
/* Push pemberitahuan panel admin */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('push', function (e) {
    var d = {};
    try { d = e.data ? e.data.json() : {}; } catch (x) { d = {}; }
    var opsi = { body: d.teks || '', tag: d.tanda || undefined, lang: 'id', data: { url: d.url || '' } };
    if (d.ikon) { opsi.icon = d.ikon; }
    e.waitUntil(self.registration.showNotification(d.judul || 'Pemberitahuan baru', opsi));
});
/* Selalu di tab baru: tab panel yang terbuka bisa berisi tulisan yang belum disimpan */
self.addEventListener('notificationclick', function (e) {
    e.notification.close();
    var tujuan = new URL((e.notification.data || {}).url || self.registration.scope, self.location.origin);
    if (tujuan.origin === self.location.origin) { e.waitUntil(self.clients.openWindow(tujuan.href)); }
});
JS;
}
