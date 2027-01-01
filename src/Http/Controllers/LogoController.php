<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Leazycms\Web\Support\LogoMaker;

/** Pratinjau pembuat logo di Pengaturan › Umum. Tidak menyimpan apa pun. */
class LogoController extends Controller
{
    public function contoh(Request $request)
    {
        admin_only();
        $request->validate(LogoMaker::aturan($request));

        // Gambar yang tidak diganti tidak ikut dikirim formulir, jadi dipakai yang tersimpan
        $gambar = $request->hasFile('logo_image') ? 'baru' : (string) ($request->request->has('logo_image') ? $request->input('logo_image') : get_option('logo_image'));
        $isi = ['logo_image' => $gambar] + array_filter($request->input(), 'is_scalar');
        $gaya = $request->input('gaya');
        if (is_string($gaya) && isset(LogoMaker::GAYA[$gaya])) {
            $pakai = LogoMaker::GAYA[$gaya][1];
            if (($isi['logo_mark'] ?? '') === 'gambar') {
                unset($pakai['logo_mark'], $pakai['logo_icon']);
            }
            $isi = $pakai + $isi;
        }
        $logo = LogoMaker::dari($isi);
        if ($request->hasFile('logo_image')) {
            $logo->denganBerkas((string) $request->file('logo_image')->get());
        }

        return response($logo->gambar(2, $request->boolean('gelap')), 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Warna' => $gaya || $request->boolean('gelap') ? '' : implode(',', $logo->warnaGambar())]);
    }
}
