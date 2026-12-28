<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Leazycms\Web\Http\Controllers\Auth\LoginController;
use Leazycms\Web\Support\DemoMode;

/** Pintu masuk panel website demo, tanpa kata sandi. Hanya ada selama mode demo tenant itu menyala. */
class DemoController extends Controller
{
    public function index()
    {
        abort_unless(DemoMode::aktif() && DemoMode::akun(), 404);
        if (Auth::check()) {
            return to_route('panel.dashboard');
        }

        return response()->view('cms::demo.masuk', ['data' => LoginController::identitas(), 'menit' => DemoMode::menit(), 'daftar' => DemoMode::alamatDaftar()])
            ->header('Cache-Control', 'private, no-store')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function masuk(Request $request)
    {
        abort_unless(DemoMode::aktif() && $akun = DemoMode::akun(), 404);
        // Data yang sudah dibuat di halaman publik (misalnya formulir) tetap miliknya setelah masuk
        DemoMode::sesi(true);
        Auth::login($akun);
        $request->session()->regenerate();
        $request->session()->put('demo_panel', tenant()->id);

        return to_route('panel.dashboard');
    }
}
