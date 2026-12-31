<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\FLC\Support\UploadType;
use Leazycms\Web\Support\BannerOrders;
use Leazycms\Web\Support\MediaQuota;

/** Halaman "Pasang Iklan" untuk pengunjung: memesan, melihat pesanan, dan mengirim bukti bayar. */
class BannerOrderController extends Controller
{
    private function tidakAda()
    {
        return app(NotFoundController::class)->error404();
    }

    public function formulir()
    {
        if (!BannerOrders::terbuka()) {
            return $this->tidakAda();
        }
        $semua = BannerOrders::ruang();
        $ruang = [];
        foreach (BannerOrders::dijual() as $kunci => $harga) {
            $terisi = BannerOrders::terisi($kunci);
            $kosong = BannerOrders::kosongMulai($terisi, min(array_map(fn ($s) => BannerOrders::SATUAN[$s][1], array_keys($harga))));
            $ruang[$kunci] = ['nama' => $semua[$kunci][0], 'ket' => $semua[$kunci][1], 'ukuran' => $semua[$kunci][2], 'harga' => $harga, 'terisi' => $terisi,
                'kosong' => $kosong, 'penuh' => $kosong > now()->addDays(BannerOrders::MAKS_HARI_DEPAN)->toDateString()];
        }
        page_name('Pasang Iklan', 'Pilih tempat, tanggal, dan lama tampilnya. Iklan Anda tampil setelah pembayaran diperiksa.');

        return view('cms::layouts.sewa.formulir', ['ruang' => $ruang, 'setelan' => BannerOrders::setelan()]);
    }

    public function pesan(Request $request)
    {
        if (!BannerOrders::terbuka()) {
            return $this->tidakAda();
        }
        abort_if($request->filled('_lz_hp'), 422, 'Pesanan tidak bisa diproses.');
        $jual = BannerOrders::dijual();
        $isi = $request->validate([
            'ruang' => ['required', 'string', Rule::in(array_keys($jual))],
            'satuan' => ['required', 'string', Rule::in(array_keys(BannerOrders::SATUAN))],
            'jumlah' => 'required|integer|between:1,' . BannerOrders::MAKS_JUMLAH,
            'mulai' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:' . now()->addDays(BannerOrders::MAKS_HARI_DEPAN)->toDateString(),
            'nama' => 'required|string|max:80',
            'whatsapp' => ['required', 'string', 'max:25', fn ($a, $v, $gagal) => whatsapp_url($v) ?: $gagal('Tulis nomor WhatsApp yang benar, misalnya 081234567890.')],
            'judul' => 'required|string|max:100',
            'tautan' => ['nullable', 'string', 'max:300', 'url:http,https', 'not_regex:/["\'<>\s]/'],
            'gambar' => $this->aturanGambar(),
            'setuju' => BannerOrders::setelan()['ketentuan'] !== '' ? 'accepted' : 'nullable',
            'captcha' => 'required|string|max:10',
        ], [
            'ruang.*' => 'Pilih tempat iklannya.',
            'satuan.*' => 'Pilih lama tampilnya.',
            'jumlah.*' => 'Isi 1 sampai ' . BannerOrders::MAKS_JUMLAH . '.',
            'mulai.before_or_equal' => 'Paling lama ' . BannerOrders::MAKS_HARI_DEPAN . ' hari dari sekarang.',
            'mulai.*' => 'Pilih tanggal mulai, paling cepat hari ini.',
            'nama.*' => 'Tulis nama Anda atau nama usaha.',
            'whatsapp.required' => 'Tulis nomor WhatsApp Anda.',
            'judul.*' => 'Tulis nama iklannya, paling banyak 100 huruf.',
            'tautan.*' => 'Alamat harus lengkap, diawali https://',
            'setuju.*' => 'Centang dulu bila Anda setuju.',
            'captcha.*' => 'Tulis kode yang terlihat di gambar.',
        ] + $this->pesanGambar('gambar'));
        $gambar = $this->gambarSah($request, 'gambar', true);
        if (!captcha_check($isi['captcha'])) {
            throw ValidationException::withMessages(['captcha' => 'Kodenya belum cocok. Coba lagi dengan kode yang baru.']);
        }
        $bersih = fn (string $t) => trim(preg_replace('/\s+/u', ' ', strip_tags($t)));
        $isi = ['tautan' => (string) ($isi['tautan'] ?? ''), 'jumlah' => (int) $isi['jumlah'], 'nama' => $bersih($isi['nama']), 'judul' => $bersih($isi['judul']),
            'whatsapp' => substr((string) whatsapp_url($isi['whatsapp']), strlen('https://wa.me/'))] + $isi;
        if ($isi['nama'] === '' || $isi['judul'] === '') {
            throw ValidationException::withMessages([$isi['nama'] === '' ? 'nama' : 'judul' => 'Isi dengan tulisan biasa.']);
        }
        $kode = $this->jalankan(fn () => BannerOrders::pesan($isi, $gambar, (string) get_client_ip()));

        return $this->balas($request, route('sewa.lihat', $kode));
    }

    public function pesanan(string $kode)
    {
        if (!($o = BannerOrders::dariKode($kode))) {
            return $this->tidakAda();
        }
        page_name('Pesanan Iklan', 'Status pesanan iklan Anda.');

        return response()->view('cms::layouts.sewa.pesanan', ['o' => $o, 'keadaan' => BannerOrders::keadaan($o), 'setelan' => BannerOrders::setelan()])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function gambar(string $kode)
    {
        return ($o = BannerOrders::dariKode($kode)) ? BannerOrders::sajikan($o, 'gambar') : $this->tidakAda();
    }

    public function bukti(Request $request, string $kode)
    {
        if (!($o = BannerOrders::dariKode($kode))) {
            return $this->tidakAda();
        }
        $request->validate(['bukti' => $this->aturanGambar()], $this->pesanGambar('bukti'));
        $bukti = $this->gambarSah($request, 'bukti');
        $this->jalankan(fn () => BannerOrders::kirimBukti($o, $bukti));

        return $this->balas($request, route('sewa.lihat', $kode));
    }

    public function batal(Request $request, string $kode)
    {
        if (!($o = BannerOrders::dariKode($kode))) {
            return $this->tidakAda();
        }
        $this->jalankan(fn () => BannerOrders::batalkan($o));

        return $this->balas($request, route('sewa.lihat', $kode));
    }

    private static function maksKb(): int
    {
        return (int) min(BannerOrders::MAKS_KB, MediaQuota::maxBytes() / 1024);
    }

    private function aturanGambar(): array
    {
        return ['required', 'file', 'mimetypes:' . implode(',', BannerOrders::MIME), 'max:' . self::maksKb()];
    }

    private function pesanGambar(string $isian): array
    {
        return [
            $isian . '.required' => $isian === 'bukti' ? 'Pilih foto atau tangkapan layar buktinya.' : 'Pilih gambar iklannya.',
            $isian . '.max' => 'Ukuran gambarnya paling besar ' . round(self::maksKb() / 1024, 1) . ' MB.',
            $isian . '.uploaded' => 'Gambarnya gagal dikirim. Mungkin terlalu besar.',
            $isian . '.*' => 'Pakai gambar JPG, PNG, WebP, atau GIF.',
        ];
    }

    /** Ekstensi, jenis isi, dan ukurannya harus benar-benar gambar biasa sebelum disimpan. */
    private function gambarSah(Request $request, string $isian, bool $iklan = false): UploadedFile
    {
        $berkas = $request->file($isian);
        $ukuran = UploadType::accepts($berkas, BannerOrders::MIME) ? @getimagesize($berkas->getRealPath()) : false;
        $salah = match (true) {
            !$ukuran => 'Pakai gambar JPG, PNG, WebP, atau GIF.',
            max($ukuran[0], $ukuran[1]) > ($iklan ? 4000 : 9000) => 'Gambarnya terlalu besar. Kecilkan dulu sampai di bawah 4000 piksel.',
            $iklan && $ukuran[0] < 300 => 'Gambarnya terlalu kecil. Lebarnya minimal 300 piksel.',
            $iklan && $ukuran[1] > $ukuran[0] => 'Pakai gambar melebar, bukan tegak.',
            default => null,
        };
        if ($salah) {
            throw ValidationException::withMessages([$isian => $salah]);
        }

        return $berkas;
    }

    private function jalankan(callable $kerja): mixed
    {
        try {
            return $kerja();
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['umum' => $e->getMessage()]);
        }
    }

    private function balas(Request $request, string $tujuan)
    {
        return $request->expectsJson() ? response()->json(['tujuan' => $tujuan]) : redirect($tujuan);
    }
}
