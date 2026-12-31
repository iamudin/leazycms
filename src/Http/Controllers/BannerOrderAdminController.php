<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Support\BannerOrders;

/** Pesanan ruang iklan di panel: memeriksa, menyetujui, dan mengatur harga. */
class BannerOrderAdminController extends Controller implements HasMiddleware
{
    /** Tab daftar => status di database. */
    private const TAB = ['periksa' => 'Perlu diperiksa', 'menunggu' => 'Belum dibayar', 'jalan' => 'Disetujui', 'selesai' => 'Selesai', 'batal' => 'Ditolak & batal'];

    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function ($request, $next) {
                admin_only();
                abort_unless(BannerOrders::boleh(), 404);

                return $next($request);
            },
        ];
    }

    private function saring(string $tab)
    {
        $kini = now()->toDateString();
        $q = BannerOrders::kueri();

        return match ($tab) {
            'periksa' => $q->where('status', BannerOrders::DIPERIKSA),
            'menunggu' => $q->where('status', BannerOrders::MENUNGGU),
            'jalan' => $q->where('status', BannerOrders::DISETUJUI)->whereDate('selesai', '>=', $kini),
            'selesai' => $q->where('status', BannerOrders::DISETUJUI)->whereDate('selesai', '<', $kini),
            default => $q->whereIn('status', [BannerOrders::DITOLAK, BannerOrders::DIBATALKAN, BannerOrders::DIHENTIKAN]),
        };
    }

    public function index(Request $request)
    {
        if (!BannerOrders::siap()) {
            return view('cms::backend.sewa.index', ['siap' => false]);
        }
        $jumlah = array_map(fn ($t) => $this->saring($t)->count(), array_combine(array_keys(self::TAB), array_keys(self::TAB)));
        $tab = $request->query('tab');
        $tab = is_string($tab) && isset(self::TAB[$tab]) ? $tab : ($jumlah['periksa'] || !$jumlah['jalan'] ? 'periksa' : 'jalan');

        return view('cms::backend.sewa.index', [
            'siap' => true,
            'tab' => $tab,
            'daftarTab' => self::TAB,
            'jumlah' => $jumlah,
            'pesanan' => $this->saring($tab)->orderBy(in_array($tab, ['periksa', 'jalan'], true) ? 'mulai' : 'id', in_array($tab, ['periksa', 'jalan'], true) ? 'asc' : 'desc')->paginate(20)->withQueryString(),
            'terbuka' => BannerOrders::terbuka(),
            'setelan' => BannerOrders::setelan(),
            'pendapatan' => (int) BannerOrders::kueri()->whereIn('status', [BannerOrders::DISETUJUI, BannerOrders::DIHENTIKAN])->where('diputus_at', '>=', now()->startOfMonth())->sum('harga'),
        ]);
    }

    private function cari(int $id): object
    {
        return BannerOrders::cari($id) ?? abort(404, 'Pesanan tidak ditemukan. Mungkin sudah dihapus.');
    }

    public function lihat(int $id)
    {
        $o = $this->cari($id);

        return view('cms::backend.sewa.lihat', ['o' => $o, 'keadaan' => BannerOrders::keadaan($o), 'maju' => BannerOrders::bisaMaju($o)]);
    }

    public function berkas(int $id, string $jenis)
    {
        return BannerOrders::sajikan($this->cari($id), $jenis);
    }

    public function putuskan(Request $request, int $id)
    {
        $isi = $request->validate([
            'aksi' => ['required', Rule::in(['setujui', 'tolak', 'hentikan', 'majukan', 'hapus'])],
            'alasan' => 'nullable|string|max:300|required_if:aksi,tolak,hentikan',
            'ke' => 'nullable|date_format:Y-m-d|required_if:aksi,majukan',
        ], ['ke.*' => 'Muat ulang halaman lalu coba lagi.', 'alasan.*' => 'Tulis alasannya, supaya pengiklan mengerti. Paling banyak 300 huruf.']);
        $o = $this->cari($id);
        $alasan = trim(strip_tags($isi['alasan'] ?? ''));
        try {
            if ($isi['aksi'] === 'hapus') {
                if (in_array(BannerOrders::keadaan($o), ['tayang', 'nanti', 'diperiksa', 'menunggu'], true)) {
                    throw new DomainException('Pesanan yang masih berjalan tidak bisa dihapus. Tolak atau hentikan dulu.');
                }
                BannerOrders::hapus($o);

                return response()->json(['message' => 'Pesanan dihapus.', 'tujuan' => route('pesanan-banner')]);
            }
            $pesan = match ($isi['aksi']) {
                'setujui' => BannerOrders::setujui($id, $request->user()),
                'tolak' => BannerOrders::tolak($id, $alasan, $request->user()) ?? 'Pesanan ditolak. Tanggalnya kosong lagi.',
                'hentikan' => BannerOrders::hentikan($id, $alasan, $request->user()) ?? 'Iklan dihentikan. Tanggalnya kosong lagi.'
                    . (($a = BannerOrders::antreanMaju($o->ruang)) ? ' Pesanan "' . $a->judul . '" bisa dimajukan.' : ''),
                'majukan' => BannerOrders::majukan($id, $isi['ke']),
            };
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['aksi' => $e->getMessage()]);
        }

        return response()->json(['message' => $pesan, 'tujuan' => route('pesanan-banner.lihat', $id)]);
    }

    public function pengaturan()
    {
        return view('cms::backend.sewa.pengaturan', ['s' => BannerOrders::setelan(), 'ruang' => BannerOrders::ruang(), 'siap' => BannerOrders::siap()]);
    }

    public function simpan(Request $request)
    {
        $request->merge(['harga' => array_map(fn ($h) => is_array($h) ? array_map(fn ($v) => is_scalar($v) ? preg_replace('/\D/', '', (string) $v) : '', $h) : [], (array) $request->input('harga'))]);
        $isi = $request->validate([
            'harga' => 'nullable|array',
            'harga.*.*' => 'nullable|integer|between:0,1000000000',
            'rekening' => 'nullable|string|max:500',
            'whatsapp' => ['nullable', 'string', 'max:25', fn ($a, $v, $gagal) => whatsapp_url($v) ?: $gagal('Tulis nomor WhatsApp yang benar, misalnya 081234567890.')],
            'ketentuan' => 'nullable|string|max:3000',
        ], ['harga.*' => 'Isi harga dengan angka saja.', 'rekening.max' => 'Paling banyak 500 huruf.', 'ketentuan.max' => 'Paling banyak 3000 huruf.']);
        $lama = BannerOrders::setelan();
        $harga = [];
        foreach (array_keys(BannerOrders::ruang()) as $r) {
            foreach (array_keys(BannerOrders::SATUAN) as $s) {
                $harga[$r][$s] = (int) ($isi['harga'][$r][$s] ?? 0);
                if ($harga[$r][$s] && $harga[$r][$s] < 1000) {
                    throw ValidationException::withMessages(["harga.$r.$s" => 'Harga paling sedikit Rp1.000. Kosongkan bila tidak dijual.']);
                }
            }
        }
        $baru = [
            'aktif' => $request->boolean('aktif'),
            'tautan' => $request->boolean('tautan'),
            'harga' => $harga,
            'rekening' => trim(strip_tags($isi['rekening'] ?? '')),
            'qris' => $this->qris($request, $lama['qris']),
            'whatsapp' => trim($isi['whatsapp'] ?? ''),
            'ketentuan' => trim(strip_tags($isi['ketentuan'] ?? '')),
        ];
        if ($baru['aktif'] && ($kurang = BannerOrders::kurang($baru))) {
            throw ValidationException::withMessages(['aktif' => $kurang]);
        }
        if ($baru['aktif'] && !BannerOrders::siap()) {
            throw ValidationException::withMessages(['aktif' => 'Belum bisa dibuka sebelum pembaruan database dijalankan.']);
        }
        BannerOrders::simpanSetelan($baru);

        return response()->json(['message' => $baru['aktif'] ? 'Disimpan. Halaman pemesanan terbuka.' : 'Disimpan. Halaman pemesanan masih tertutup.', 'tujuan' => route('pesanan-banner')]);
    }

    private function qris(Request $request, string $lama): string
    {
        $kiriman = $request->file('qris');
        if ($kiriman instanceof UploadedFile) {
            return (new File())->addFile(['file' => $kiriman, 'purpose' => 'qris-sewa-banner', 'self_upload' => true, 'mime_type' => BannerOrders::MIME])
                ?: throw ValidationException::withMessages(['qris' => 'Gambar tidak bisa disimpan. Pakai berkas JPG, PNG, atau WebP.']);
        }
        $pilihan = $request->input('qris');
        if (is_string($pilihan) && $pilihan !== '') {
            $jalur = (string) parse_url($pilihan, PHP_URL_PATH);

            return preg_match('#^/media/[\w.\-]+$#', $jalur) && in_array(parse_url($pilihan, PHP_URL_HOST), [null, $request->getHost()], true) ? $jalur
                : throw ValidationException::withMessages(['qris' => 'Pilih gambar dari komputer atau pustaka media.']);
        }

        return $request->boolean('qris_hapus') ? '' : $lama;
    }
}
