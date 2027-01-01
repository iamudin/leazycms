<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Leazycms\Web\Support\TenantReview;

/** Website yang masih ditinjau belum bisa dibuka pengunjung. Dijalankan setelah sesi, supaya pemiliknya dikenali. */
class TenantReviewGate
{
    public function handle(Request $request, Closure $next)
    {
        $id = is_main_domain() ? null : tenant()?->id;
        $tinjau = $id ? TenantReview::untuk((int) $id) : null;
        if (!$tinjau) {
            return $next($request);
        }
        if (Auth::check() && !TenantReview::panelBoleh($request, $kunci = TenantReview::kunci())) {
            return $this->tolakPanel($request, $kunci, $tinjau);
        }
        if (TenantReview::boleh($request)) {
            return $next($request);
        }
        $ditolak = $tinjau['status'] === TenantReview::DITOLAK;
        $kode = $ditolak ? 404 : 503;
        $pesan = $ditolak ? 'Website ini tidak tersedia.' : 'Website ini sedang disiapkan.';
        $balasan = $request->expectsJson() ? response()->json(['message' => $pesan], $kode)
            : response()->view('cms::backend.tenants.ditinjau', ['ditolak' => $ditolak, 'pesan' => $pesan], $kode);

        return $balasan->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store'] + ($ditolak ? [] : ['Retry-After' => '86400']));
    }

    private function tolakPanel(Request $request, string $kunci, array $tinjau)
    {
        $ditolak = $tinjau['status'] === TenantReview::DITOLAK;
        $penuh = $kunci === TenantReview::TERKUNCI;
        $pesan = $ditolak ? 'Website ini belum disetujui, jadi panelnya dikunci.'
            : ($penuh ? 'Website ini sedang ditinjau. Panelnya terbuka setelah disetujui.' : 'Pengaturan terbuka setelah website ini disetujui.');
        if ($request->expectsJson() || ($request->ajax() && !$request->isMethod('GET'))) {
            // 422 dengan "errors" ditampilkan semua formulir panel sebagai pesan
            return response()->json(['status' => 'error', 'success' => false, 'message' => $pesan, 'errors' => ['tinjau' => [$pesan]]], 422);
        }
        if (!$penuh) {
            return to_route('panel.dashboard')->with('danger', $pesan)->with('error', $pesan);
        }

        return response()->view('cms::backend.tenants.ditinjau', ['ditolak' => $ditolak, 'pesan' => $ditolak ? 'Website ini belum disetujui' : 'Website Anda sedang ditinjau', 'pemilik' => true,
            'rincian' => $ditolak ? ($tinjau['alasan'] ? 'Alasannya: ' . $tinjau['alasan'] : 'Hubungi pengelola untuk mengetahui alasannya.') : 'Panel admin terbuka setelah disetujui pengelola.'], 403)
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'no-store']);
    }
}
