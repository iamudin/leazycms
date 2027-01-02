<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Leazycms\Web\Support\LogReader;

/** Catatan log memuat kejadian semua website, jadi hanya untuk admin website utama. */
class LogController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            new Middleware(function (Request $request, $lanjut) {
                abort_unless(is_main_domain(), 404);
                admin_only();

                return $lanjut($request);
            }),
        ];
    }

    public function index(Request $request)
    {
        $teks = fn ($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $berkas = LogReader::berkas();
        $hari = $teks('hari');
        $hari = $hari === 'semua' || isset($berkas[$hari]) ? $hari : (string) array_key_first($berkas);
        $saring = [
            'jenis' => isset(LogReader::JENIS[$teks('status')]) ? $teks('status') : '',
            'tingkat' => isset(LogReader::TINGKAT[$teks('tingkat')]) ? $teks('tingkat') : '',
            'cari' => mb_substr($teks('cari'), 0, 100),
        ];
        $hasil = LogReader::baca($hari === 'semua' ? $berkas : array_intersect_key($berkas, [$hari => 1]), $saring, max(1, (int) $teks('page')));

        return view('cms::backend.logs.index', $hasil + ['lokasi' => \Leazycms\Web\Support\IpLocation::banyak(collect($hasil['daftar']->items())->pluck('ip'), 4), 'mesin' => \Leazycms\Web\Support\SearchBot::banyak(collect($hasil['daftar']->items())->map(fn ($b) => [$b['ip'], $b['perangkat']])), 'berkas' => $berkas, 'hari' => $hari, 'saring' => $saring, 'simpan' => LogReader::hari()]);
    }

    public function unduh(string $berkas)
    {
        $b = LogReader::berkas()[$berkas] ?? abort(404);

        return response()->streamDownload(function () use ($b) {
            $fh = fopen('php://output', 'wb');
            LogReader::salin($b['lokasi'], fn ($t) => fwrite($fh, $t));
        }, 'catatan-' . pathinfo($berkas, PATHINFO_FILENAME) . '.txt', ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    public function hapus(Request $request)
    {
        $request->validate(['berkas' => 'required|string|max:200']);
        $ada = LogReader::berkas();
        $semua = $request->input('berkas') === 'semua';
        $pilih = $semua ? $ada : array_intersect_key($ada, [$request->input('berkas') => 1]);
        abort_if(!$pilih, 404, 'Catatan itu sudah tidak ada.');
        $gagal = array_filter($pilih, fn ($b) => !@unlink($b['lokasi']) && is_file($b['lokasi']));
        Log::warning('Catatan log dihapus', ['berkas' => $semua ? 'semua' : $request->input('berkas'), 'user' => ['id' => $request->user()->id, 'name' => $request->user()->name], 'ip' => get_client_ip()]);
        abort_if((bool) $gagal, 422, 'Sebagian catatan tidak bisa dihapus. Periksa izin folder storage/logs di server.');

        return response()->json(['message' => $semua ? 'Semua catatan dihapus.' : 'Catatan dihapus.']);
    }
}
