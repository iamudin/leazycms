<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Leazycms\Web\Support\PublicStats;

class VisitorStatsController extends Controller
{
    private const SEBENTAR = ['Cache-Control' => 'private, max-age=300', 'X-Robots-Tag' => 'noindex'];

    /** Logo website untuk pengunjung; ?latar=gelap memberi versi bertulisan putih. Alamat berversi (?v=) boleh disimpan lama, yang polos harus sering diperiksa ulang. */
    public function logoGenerator()
    {
        $logo = \Leazycms\Web\Support\LogoMaker::dariAlamat(request());
        $tetap = request()->query('v') === $logo->kunci();
        $gelap = request()->query('latar') === 'gelap';
        $kepala = ['ETag' => '"' . $logo->kunci() . ($gelap ? '-g' : '') . '"', 'Cache-Control' => $tetap ? 'public, max-age=31536000, immutable' : 'public, max-age=300'];
        if (request()->header('If-None-Match') === $kepala['ETag']) {
            return response('', 304, $kepala);
        }

        return response($logo->webp($gelap), 200, $kepala + ['Content-Type' => 'image/webp']);
    }

    /** Gambar statistik untuk ditempel di template; ?latar=terang memberi versi putih. */
    public function headerImage()
    {
        if (!PublicStats::dariSitusIni(request())) {
            return redirect('/')->header('Cache-Control', 'private, no-store');
        }

        return response(PublicStats::gambar(request()->query('latar') === 'terang'), 200, ['Content-Type' => 'image/webp'] + self::SEBENTAR);
    }

    /** Angka terbaru untuk halaman yang berasal dari cache. */
    public function angka()
    {
        if (!PublicStats::dariSitusIni(request())) {
            return response()->json([], 404, ['Cache-Control' => 'private, no-store']);
        }

        return response()->json(array_map([PublicStats::class, 'teks'], PublicStats::angka()), 200, self::SEBENTAR);
    }
}
