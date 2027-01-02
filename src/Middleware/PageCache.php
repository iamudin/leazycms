<?php

namespace Leazycms\Web\Middleware;

use Closure;
use Illuminate\Http\Request;
use Leazycms\Web\Support\PageCache as Simpanan;

/** Paling akhir di grup web: semua pengaman sudah berjalan, template belum disusun. */
class PageCache
{
    public function handle(Request $request, Closure $next)
    {
        $kunci = rescue(fn () => Simpanan::kunci($request));
        if ($kunci && ($jadi = rescue(fn () => Simpanan::ambil($kunci, $request)))) {
            $jadi->headers->set('X-Halaman', 'simpanan');

            return $jadi;
        }
        $balasan = $next($request);
        if ($kunci) {
            rescue(fn () => Simpanan::simpan($kunci, $request, $balasan));
        } else {
            rescue(fn () => Simpanan::setelahDisimpan($request, $balasan));
        }

        return $balasan;
    }
}
