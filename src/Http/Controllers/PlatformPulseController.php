<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\PlatformPulse;

/** Keadaan semua tenant. Memuat IP dan lokasi orang, jadi hanya untuk admin website utama. */
class PlatformPulseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware(function (Request $request, $lanjut) {
                abort_unless(config('modules.multisite_enabled') && is_main_domain(), 404);
                admin_only();

                return $lanjut($request)->header('Cache-Control', 'no-store, private');
            }),
        ];
    }

    public function index(Request $request)
    {
        return response()->view('cms::backend.dashboard-platform', PlatformPulse::data($request->boolean('segar')));
    }

    public function lokasi(int $tenant)
    {
        return response()->view('cms::backend.tenants.lokasi', PlatformPulse::lokasiTenant(Tenant::findOrFail($tenant)));
    }
}
