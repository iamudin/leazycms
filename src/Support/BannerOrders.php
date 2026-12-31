<?php

namespace Leazycms\Web\Support;

use DomainException;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Notification;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pemesanan ruang iklan. Pengiklan memilih tempat dan tanggal, membayar langsung ke pemilik website, lalu mengirim bukti.
 * Banner baru tampil setelah disetujui, dan berhenti sendiri saat tanggalnya lewat.
 */
class BannerOrders
{
    public const TABEL = 'banner_orders';

    public const MENUNGGU = 'menunggu';
    public const DIPERIKSA = 'diperiksa';
    public const DISETUJUI = 'disetujui';
    public const DITOLAK = 'ditolak';
    public const DIBATALKAN = 'dibatalkan';
    public const DIHENTIKAN = 'dihentikan';

    /** Satuan sewa => [nama, jumlah hari]. */
    public const SATUAN = ['minggu' => ['minggu', 7], 'bulan' => ['bulan', 30]];

    public const RUANG = ['in_article', 'bawah_tulisan', 'in_feed', 'sebelum_footer'];

    /** Ruang di semua website tenant, hanya dijual domain utama. */
    private const JARINGAN = 'jaringan_';

    public const JAM_BAYAR = 24;
    public const MAKS_JUMLAH = 12;
    public const MAKS_HARI_DEPAN = 90;
    public const MAKS_KB = 3072;
    public const MIME = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    /** Pesanan yang belum disetujui untuk satu orang sekaligus, supaya jadwal tidak diborong tanpa membayar. */
    private const MAKS_TERTUNDA = 3;

    private const OPSI = 'sewa_banner';

    /** Keadaan => [tulisan, warna] di panel. */
    public const CAP = [
        'menunggu' => ['Belum dibayar', 'suspended'], 'lewat_bayar' => ['Waktu bayar lewat', 'inactive'], 'diperiksa' => ['Perlu diperiksa', 'maintenance'],
        'nanti' => ['Terjadwal', 'maintenance'], 'tayang' => ['Sedang tampil', 'active'], 'selesai' => ['Selesai', 'kosong'],
        'ditolak' => ['Ditolak', 'inactive'], 'dibatalkan' => ['Dibatalkan', 'kosong'], 'dihentikan' => ['Dihentikan', 'inactive'],
    ];

    /* ---------- Izin dan setelan ---------- */

    /** Tabelnya baru ada setelah migrasi dijalankan. */
    public static function siap(): bool
    {
        return (bool) rescue(function () {
            if (Cache::get('sewa_banner_tabel_ada')) {
                return true;
            }
            $ada = Schema::hasTable(self::TABEL);
            if ($ada) {
                Cache::put('sewa_banner_tabel_ada', true, 86400);
            }

            return $ada;
        }, false, false);
    }

    /** Hanya bila ADS_TOOLS=true di .env. Tenant juga harus diizinkan. */
    public static function boleh(): bool
    {
        return config('modules.ads_tools') && (!config('modules.multisite_enabled') || is_main_domain() || (SiteOption::baca('izin_sewa_banner') === '1' && !DemoMode::aktif()));
    }

    /** @return array{aktif:bool,tautan:bool,harga:array<string,array<string,int>>,rekening:string,qris:string,whatsapp:string,ketentuan:string} */
    public static function setelan(): array
    {
        $isi = json_decode((string) SiteOption::baca(self::OPSI), true);
        $isi = is_array($isi) ? $isi : [];
        $harga = [];
        foreach (array_keys(self::ruang()) as $r) {
            foreach (array_keys(self::SATUAN) as $s) {
                $harga[$r][$s] = max(0, (int) ($isi['harga'][$r][$s] ?? 0));
            }
        }

        return [
            'aktif' => !empty($isi['aktif']),
            'tautan' => (bool) ($isi['tautan'] ?? true),
            'harga' => $harga,
            'rekening' => (string) ($isi['rekening'] ?? ''),
            'qris' => (string) ($isi['qris'] ?? ''),
            'whatsapp' => (string) ($isi['whatsapp'] ?? ''),
            'ketentuan' => (string) ($isi['ketentuan'] ?? ''),
        ];
    }

    public static function simpanSetelan(array $isi): void
    {
        SiteOption::tulis(self::OPSI, json_encode($isi, JSON_UNESCAPED_UNICODE));
    }

    /** @return array<string,array{0:string,1:string,2:string}> kunci => [nama, penjelasan, ukuran] */
    public static function ruang(): array
    {
        $hasil = [];
        foreach (self::RUANG as $r) {
            $hasil[$r] = PlatformAds::POSISI[$r];
        }
        if (config('modules.multisite_enabled') && is_main_domain()) {
            foreach (self::RUANG as $r) {
                [$nama, $ket, $ukuran] = PlatformAds::POSISI[$r];
                $hasil[self::JARINGAN . $r] = [$nama . ', di website pengguna', $ket . '. Tampil bergantian di website pengguna kami', $ukuran];
            }
        }

        return $hasil;
    }

    public static function namaRuang(string $ruang): string
    {
        $asli = Str::after($ruang, self::JARINGAN);

        return (PlatformAds::POSISI[$asli][0] ?? 'Tempat lama') . ($asli !== $ruang ? ', di website pengguna' : '');
    }

    /** @return array<string,array<string,int>> hanya ruang dan satuan yang ada harganya */
    public static function dijual(): array
    {
        return array_filter(array_map(fn ($h) => array_filter($h), self::setelan()['harga']));
    }

    /** Yang masih harus diisi sebelum pemesanan bisa dibuka. */
    public static function kurang(array $setelan): ?string
    {
        return match (true) {
            !array_filter(array_map('array_filter', $setelan['harga'])) => 'Isi harga minimal satu tempat iklan.',
            $setelan['rekening'] === '' && $setelan['qris'] === '' => 'Isi rekening atau gambar QRIS, supaya pengiklan tahu ke mana membayar.',
            default => null,
        };
    }

    /** Halaman pemesanan bisa dibuka pengunjung. */
    public static function terbuka(): bool
    {
        if (!self::boleh() || !($s = self::setelan())['aktif'] || self::kurang($s)) {
            return false;
        }

        return self::siap();
    }

    public static function rupiah(int $angka): string
    {
        return 'Rp' . number_format($angka, 0, ',', '.');
    }

    public static function tanggal(string $t): string
    {
        return Carbon::parse($t)->locale('id')->translatedFormat('j M Y');
    }

    /* ---------- Data ---------- */

    private static function situs(): ?int
    {
        return config('modules.multisite_enabled') ? (int) tenant()->id : null;
    }

    /** Pesanan milik website yang sedang dibuka saja. */
    public static function kueri(): Builder
    {
        return DB::table(self::TABEL)->where('tenant_id', self::situs());
    }

    public static function cari(int $id): ?object
    {
        return self::siap() ? self::kueri()->where('id', $id)->first() : null;
    }

    public static function dariKode(string $kode): ?object
    {
        return self::siap() ? self::kueri()->where('kode', $kode)->first() : null;
    }

    /** menunggu | lewat_bayar | diperiksa | nanti | tayang | selesai | ditolak | dibatalkan | dihentikan */
    public static function keadaan(object $o): string
    {
        $kini = now()->toDateString();

        return match ($o->status) {
            self::MENUNGGU => $o->batas_bayar && Carbon::parse($o->batas_bayar)->isPast() ? 'lewat_bayar' : self::MENUNGGU,
            self::DISETUJUI => match (true) {
                substr($o->mulai, 0, 10) > $kini => 'nanti',
                substr($o->selesai, 0, 10) < $kini => 'selesai',
                default => 'tayang',
            },
            default => $o->status,
        };
    }

    public static function jumlahDiperiksa(): int
    {
        return self::siap() ? self::kueri()->where('status', self::DIPERIKSA)->count() : 0;
    }

    /** Pesanan yang memegang tanggal: disetujui, sedang diperiksa, atau masih dalam waktu bayar. */
    private static function memegang(string $ruang, ?int $kecuali = null): Builder
    {
        return self::kueri()->where('ruang', $ruang)->when($kecuali, fn ($q) => $q->where('id', '!=', $kecuali))
            ->where(fn ($q) => $q->whereIn('status', [self::DISETUJUI, self::DIPERIKSA])
                ->orWhere(fn ($q) => $q->where('status', self::MENUNGGU)->where('batas_bayar', '>', now())));
    }

    private static function bentrok(string $ruang, string $mulai, string $selesai, ?int $kecuali = null): bool
    {
        return self::memegang($ruang, $kecuali)->whereDate('mulai', '<=', $selesai)->whereDate('selesai', '>=', $mulai)->exists();
    }

    /** @return array<int,array{0:string,1:string}> tanggal yang sudah dipesan, dari hari ini */
    public static function terisi(string $ruang, ?int $kecuali = null): array
    {
        return self::memegang($ruang, $kecuali)->whereDate('selesai', '>=', now()->toDateString())->orderBy('mulai')->get(['mulai', 'selesai'])
            ->map(fn ($o) => [substr($o->mulai, 0, 10), substr($o->selesai, 0, 10)])->all();
    }

    /** Hari pertama yang cukup untuk masa sewa sepanjang $hari. */
    public static function kosongMulai(array $terisi, int $hari): string
    {
        $mulai = now()->startOfDay();
        foreach ($terisi as [$dari, $sampai]) {
            if ($mulai->copy()->addDays($hari - 1)->toDateString() < $dari) {
                break;
            }
            $mulai = max($mulai, Carbon::parse($sampai)->addDay());
        }

        return $mulai->toDateString();
    }

    /** Pemesanan dan persetujuan berjalan satu per satu, supaya dua orang tidak mendapat tanggal yang sama. */
    private static function bergiliran(callable $kerja): mixed
    {
        return Cache::lock('sewa-banner:' . (self::situs() ?? 0), 20)->block(10, $kerja);
    }

    /* ---------- Pengiklan ---------- */

    /**
     * @param array{ruang:string,satuan:string,jumlah:int,mulai:string,nama:string,whatsapp:string,judul:string,tautan:string} $isi
     * @throws DomainException bila tidak bisa diterima
     */
    public static function pesan(array $isi, UploadedFile $gambar, string $ip): string
    {
        $harga = self::dijual()[$isi['ruang']][$isi['satuan']] ?? throw new DomainException('Pilihan ini sudah tidak tersedia. Muat ulang halaman lalu pilih lagi.');
        $peringatan = self::periksaIsi($isi['judul'], $isi['nama'], $isi['tautan']);
        $selesai = Carbon::parse($isi['mulai'])->addDays(self::SATUAN[$isi['satuan']][1] * $isi['jumlah'] - 1)->toDateString();
        $sidik = hash_hmac('sha256', $ip, (string) config('app.key'));
        $ukuran = getimagesize($gambar->getRealPath());

        return self::bergiliran(function () use ($isi, $gambar, $harga, $peringatan, $selesai, $sidik, $ukuran) {
            self::bersihkan();
            $tertunda = self::kueri()->where(fn ($q) => $q->where('status', self::DIPERIKSA)->orWhere(fn ($q) => $q->where('status', self::MENUNGGU)->where('batas_bayar', '>', now())))
                ->where(fn ($q) => $q->where('sidik', $sidik)->orWhere('whatsapp', $isi['whatsapp']))->count();
            if ($tertunda >= self::MAKS_TERTUNDA) {
                throw new DomainException('Anda masih punya ' . self::MAKS_TERTUNDA . ' pesanan yang belum selesai. Tunggu disetujui, atau batalkan yang belum dibayar.');
            }
            if (self::bentrok($isi['ruang'], $isi['mulai'], $selesai)) {
                $kosong = self::kosongMulai(self::terisi($isi['ruang']), self::SATUAN[$isi['satuan']][1] * $isi['jumlah']);
                throw new DomainException('Tanggal itu sudah dipesan orang lain. Tempat ini baru kosong mulai ' . self::tanggal($kosong) . '. Ganti tanggalnya, atau pilih tempat lain.');
            }
            $kode = Str::lower(Str::random(32));
            DB::table(self::TABEL)->insert([
                'tenant_id' => self::situs(), 'kode' => $kode, 'ruang' => $isi['ruang'], 'nama' => $isi['nama'], 'whatsapp' => $isi['whatsapp'],
                'judul' => $isi['judul'], 'tautan' => $isi['tautan'], 'gambar' => self::titip($gambar), 'disk' => config('filesystems.default'),
                'lebar' => $ukuran[0], 'tinggi' => $ukuran[1], 'mulai' => $isi['mulai'], 'selesai' => $selesai, 'satuan' => $isi['satuan'], 'jumlah' => $isi['jumlah'],
                'harga' => $harga * $isi['jumlah'], 'status' => self::MENUNGGU, 'batas_bayar' => now()->addHours(self::JAM_BAYAR),
                'peringatan' => $peringatan, 'sidik' => $sidik, 'created_at' => now(), 'updated_at' => now(),
            ]);

            return $kode;
        });
    }

    /**
     * Pemeriksaan yang sama dengan konten lain. Yang jelas terlarang selalu ditolak. Yang mencurigakan ditolak di website
     * tenant, sedangkan pengelola utama boleh menilainya sendiri.
     *
     * @return string|null peringatan untuk pengelola utama
     */
    private static function periksaIsi(string $judul, string $nama, string $tautan): ?string
    {
        $opsi = ContentGuard::opsi();
        if (!$opsi['periksa']) {
            return null;
        }
        $post = (new Post())->forceFill(['title' => $judul, 'description' => $nama, 'redirect_to' => $tautan]);
        $alasan = ContentScanner::nilai($post, [...$opsi['situs'], request()->getHost()], $opsi['kata']);
        if (!$alasan) {
            return null;
        }
        $jelas = in_array(ContentScanner::TOLAK, array_column($alasan, 'tingkat'), true);
        if ($jelas || (config('modules.multisite_enabled') && !is_main_domain())) {
            throw new DomainException('Iklan ini tidak bisa diterima. ' . ContentGuard::ringkas($alasan));
        }

        return ContentGuard::ringkas($alasan);
    }

    /** Gambar dan bukti disimpan di luar pustaka media, jadi tidak bisa dibuka lewat alamat umum. */
    private static function titip(UploadedFile $berkas): string
    {
        $ujung = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$berkas->getMimeType()] ?? throw new DomainException('Pakai gambar JPG, PNG, WebP, atau GIF.');
        $jalur = $berkas->storeAs('banner-orders/' . (self::situs() ?? 0), Str::random(40) . '.' . $ujung, ['disk' => config('filesystems.default')]);

        return $jalur ?: throw new DomainException('Gambar tidak bisa disimpan. Coba lagi sebentar lagi.');
    }

    /** @throws DomainException */
    public static function kirimBukti(object $o, UploadedFile $bukti): void
    {
        self::bergiliran(function () use ($o, $bukti) {
            $o = self::cari((int) $o->id);
            if (!$o || !in_array($o->status, [self::MENUNGGU, self::DIPERIKSA], true)) {
                throw new DomainException('Pesanan ini sudah tidak menunggu pembayaran.');
            }
            if ($o->status === self::MENUNGGU && self::bentrok($o->ruang, substr($o->mulai, 0, 10), substr($o->selesai, 0, 10), (int) $o->id)) {
                throw new DomainException('Waktu bayarnya sudah lewat dan tanggalnya sudah dipesan orang lain. Hubungi pengelola website bila Anda sudah membayar.');
            }
            $baru = self::titip($bukti);
            self::buang($o->bukti, $o->disk);
            self::kueri()->where('id', $o->id)->update(['bukti' => $baru, 'status' => self::DIPERIKSA, 'updated_at' => now()]);
            if ($o->status === self::MENUNGGU) {
                rescue(fn () => Notification::create(['title' => 'Pesanan iklan baru', 'message' => Str::limit($o->nama . ' memesan ' . self::namaRuang($o->ruang), 90) . '. Periksa pembayarannya.',
                    'type' => 'banner', 'url' => route('pesanan-banner.lihat', $o->id), 'is_read' => false, 'user_id' => null]), null, false);
            }
        });
    }

    /** @throws DomainException */
    public static function batalkan(object $o): void
    {
        if (!self::kueri()->where('id', $o->id)->where('status', self::MENUNGGU)->update(['status' => self::DIBATALKAN, 'updated_at' => now()])) {
            throw new DomainException('Pesanan ini sudah tidak bisa dibatalkan. Hubungi pengelola website.');
        }
    }

    /** Pesanan yang tidak pernah dibayar dan sudah lewat seminggu tidak perlu disimpan. */
    private static function bersihkan(): void
    {
        $lama = self::kueri()->whereIn('status', [self::MENUNGGU, self::DIBATALKAN])->whereNull('bukti')->where('batas_bayar', '<', now()->subDays(7))->limit(50)->get();
        foreach ($lama as $o) {
            self::hapus($o);
        }
    }

    /* ---------- Pengelola ---------- */

    /** @throws DomainException */
    public static function setujui(int $id, User $oleh): string
    {
        return self::bergiliran(function () use ($id, $oleh) {
            $o = self::cari($id);
            if (!$o || !in_array($o->status, [self::MENUNGGU, self::DIPERIKSA], true)) {
                throw new DomainException('Pesanan ini sudah diputuskan.');
            }
            self::periksaIsi($o->judul, $o->nama, $o->tautan);
            [$mulai, $selesai, $kini] = [substr($o->mulai, 0, 10), substr($o->selesai, 0, 10), now()->toDateString()];
            $digeser = false;
            if ($mulai < $kini) {
                // Baru disetujui setelah tanggal mulainya: digeser supaya pengiklan tetap mendapat hari yang dibayarnya
                $akhir = Carbon::parse($selesai)->addDays((int) Carbon::parse($mulai)->diffInDays($kini))->toDateString();
                if ($digeser = !self::bentrok($o->ruang, $kini, $akhir, $id)) {
                    [$mulai, $selesai] = [$kini, $akhir];
                } elseif ($selesai < $kini) {
                    throw new DomainException('Tanggal pesanan ini sudah lewat dan tempatnya sudah dipesan orang lain.');
                }
            }
            if (!$digeser && self::bentrok($o->ruang, $mulai, $selesai, $id)) {
                throw new DomainException('Tanggalnya sudah dipesan orang lain, karena waktu bayar pesanan ini sempat lewat.');
            }
            $alamat = str_starts_with($o->gambar, '/media/') ? $o->gambar : self::terbitkanGambar($o);
            self::kueri()->where('id', $id)->update(['status' => self::DISETUJUI, 'gambar' => $alamat, 'mulai' => $mulai, 'selesai' => $selesai,
                'diputus_oleh' => $oleh->id, 'diputus_at' => now(), 'updated_at' => now()]);
            if ($alamat !== $o->gambar) {
                self::buang($o->gambar, $o->disk);
            }
            self::segarkan();

            return ($mulai > $kini ? 'Disetujui. Iklan tampil mulai ' . self::tanggal($mulai) . '.' : 'Disetujui. Iklan sudah tampil.')
                . ($digeser ? ' Tanggalnya digeser sampai ' . self::tanggal($selesai) . ' supaya harinya tetap penuh.' : '');
        });
    }

    /** @throws DomainException */
    public static function tolak(int $id, string $alasan, User $oleh): void
    {
        self::putuskan($id, [self::MENUNGGU, self::DIPERIKSA], self::DITOLAK, $alasan, $oleh);
    }

    /** @throws DomainException */
    public static function hentikan(int $id, string $alasan, User $oleh): void
    {
        self::putuskan($id, [self::DISETUJUI], self::DIHENTIKAN, $alasan, $oleh);
    }

    private static function putuskan(int $id, array $dari, string $ke, string $alasan, User $oleh): void
    {
        $ubah = self::kueri()->where('id', $id)->whereIn('status', $dari)
            ->update(['status' => $ke, 'catatan' => $alasan ?: null, 'diputus_oleh' => $oleh->id, 'diputus_at' => now(), 'updated_at' => now()]);
        if (!$ubah) {
            throw new DomainException('Pesanan ini sudah diputuskan.');
        }
        self::segarkan();
    }

    /** Tanggal lebih awal yang bisa dipakai pesanan yang masih menunggu gilirannya, dengan jumlah hari yang sama. */
    public static function bisaMaju(object $o): ?string
    {
        if (self::keadaan($o) !== 'nanti') {
            return null;
        }
        $hari = (int) Carbon::parse($o->mulai)->diffInDays(Carbon::parse($o->selesai)) + 1;
        $kosong = self::kosongMulai(self::terisi($o->ruang, (int) $o->id), $hari);

        return $kosong < substr($o->mulai, 0, 10) ? $kosong : null;
    }

    /**
     * @param string $ke tanggal yang dilihat admin saat menekan tombol; ditolak bila sementara itu sudah berubah
     * @throws DomainException
     */
    public static function majukan(int $id, string $ke): string
    {
        return self::bergiliran(function () use ($id, $ke) {
            $o = self::cari($id);
            $kosong = $o ? self::bisaMaju($o) : null;
            if (!$kosong || $kosong !== $ke) {
                throw new DomainException('Tanggal kosongnya sudah berubah. Muat ulang halaman lalu periksa lagi.');
            }
            $selesai = Carbon::parse($o->selesai)->subDays((int) Carbon::parse($kosong)->diffInDays(Carbon::parse($o->mulai)))->toDateString();
            self::kueri()->where('id', $id)->update(['mulai' => $kosong, 'selesai' => $selesai, 'updated_at' => now()]);
            self::segarkan();

            return 'Jadwal dimajukan. Iklan tampil ' . self::tanggal($kosong) . ' sampai ' . self::tanggal($selesai) . '.';
        });
    }

    /** Pesanan terdekat di tempat ini yang bisa dimajukan, misalnya setelah iklan di depannya dihentikan. */
    public static function antreanMaju(string $ruang): ?object
    {
        return self::kueri()->where('ruang', $ruang)->where('status', self::DISETUJUI)->whereDate('mulai', '>', now()->toDateString())->orderBy('mulai')->get()
            ->first(fn ($o) => self::bisaMaju($o) !== null);
    }

    /** Pindah ke pustaka media dengan jalur unggah biasa: diperiksa, diperkecil, dan dihitung ke ruang penyimpanan. */
    private static function terbitkanGambar(object $o): string
    {
        $isi = rescue(fn () => Storage::disk($o->disk)->get($o->gambar), null) ?? throw new DomainException('Gambar iklannya tidak ditemukan di penyimpanan.');
        if ($penuh = MediaQuota::reject(strlen($isi))) {
            throw new DomainException($penuh);
        }
        $sementara = tempnam(sys_get_temp_dir(), 'bnr');
        try {
            file_put_contents($sementara, $isi);
            $berkas = new UploadedFile($sementara, Str::slug($o->judul) . '.' . pathinfo($o->gambar, PATHINFO_EXTENSION), null, null, true);

            return (new File())->addFile(['file' => $berkas, 'purpose' => 'banner-sewa', 'self_upload' => true, 'mime_type' => self::MIME])
                ?: throw new DomainException('Gambar iklannya tidak bisa disimpan ke pustaka media.');
        } finally {
            @unlink($sementara);
        }
    }

    public static function hapus(object $o): void
    {
        self::kueri()->where('id', $o->id)->delete();
        self::buangBerkas($o);
        self::segarkan();
    }

    /** Bukti dan gambar yang belum terbit. Gambar di pustaka media dibiarkan. */
    public static function buangBerkas(object $o): void
    {
        self::buang($o->bukti, $o->disk);
        self::buang($o->gambar, $o->disk);
    }

    private static function buang(?string $jalur, ?string $disk): void
    {
        if ($jalur && str_starts_with($jalur, 'banner-orders/')) {
            rescue(fn () => Storage::disk($disk)->delete($jalur), null, false);
        }
    }

    /** Menyajikan gambar atau bukti yang belum terbit. Pemanggil sudah memastikan yang membuka memang berhak. */
    public static function sajikan(object $o, string $jenis): Response
    {
        $jalur = $jenis === 'bukti' ? $o->bukti : $o->gambar;
        if ($jalur && str_starts_with($jalur, '/media/')) {
            return redirect($jalur);
        }
        $isi = $jalur ? rescue(fn () => Storage::disk($o->disk)->get($jalur), null, false) : null;
        abort_if($isi === null, 404);
        $jenisIsi = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'][pathinfo($jalur, PATHINFO_EXTENSION)] ?? 'application/octet-stream';

        return response($isi, 200, ['Content-Type' => $jenisIsi, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex']);
    }

    /* ---------- Yang tampil ---------- */

    private static function kunciSimpanan(?int $situs): string
    {
        return 'sewa_banner_tampil:' . ($situs ?? 0);
    }

    private static function segarkan(): void
    {
        Cache::forget(self::kunciSimpanan(self::situs()));
    }

    /** Iklan yang tayang hari ini. Tanggalnya diperiksa saat dibaca, jadi berhenti tepat waktu walau daftarnya tersimpan. */
    private static function tampil(?int $situs): array
    {
        $daftar = Cache::remember(self::kunciSimpanan($situs), 1800, fn () => !self::siap() ? [] : DB::table(self::TABEL)->where('tenant_id', $situs)->where('status', self::DISETUJUI)
            ->whereDate('selesai', '>=', now()->toDateString())->get(['id', 'ruang', 'judul', 'gambar', 'lebar', 'tinggi', 'tautan', 'mulai', 'selesai'])
            ->map(fn ($o) => ['id' => 'p' . $o->id, 'ruang' => $o->ruang, 'title' => $o->judul, 'image' => $o->gambar, 'lebar' => (int) $o->lebar, 'tinggi' => (int) $o->tinggi,
                'link' => $o->tautan, 'mulai' => substr($o->mulai, 0, 10), 'selesai' => substr($o->selesai, 0, 10)])->all());
        $kini = now()->toDateString();

        return array_filter($daftar, fn ($a) => $a['mulai'] <= $kini && $a['selesai'] >= $kini);
    }

    /** Iklan pesanan milik website ini sendiri untuk satu tempat. */
    public static function milikSitus(string $posisi): ?array
    {
        foreach (rescue(fn () => self::tampil(self::situs()), [], false) as $a) {
            if ($a['ruang'] === $posisi) {
                return ['image' => url($a['image'])] + $a;
            }
        }

        return null;
    }

    public static function adaTampil(): bool
    {
        return (bool) array_filter(rescue(fn () => self::tampil(self::situs()), [], false), fn ($a) => in_array($a['ruang'], self::RUANG, true));
    }

    /** @return array<string,array> iklan yang dipesan di domain utama untuk semua website tenant */
    public static function jaringan(string $posisi): array
    {
        $utama = Cache::remember('sewa_banner_utama:' . parse_url(config('app.url'), PHP_URL_HOST), 86400, fn () => (int) ContentGuard::tenantUtama());
        $cocok = array_filter(rescue(fn () => self::tampil($utama), [], false), fn ($a) => $a['ruang'] === self::JARINGAN . $posisi);

        return array_column($cocok, null, 'id');
    }

    /** Tautan kecil "Pasang Iklan" di bagian bawah halaman, bila dinyalakan dan belum dipasang sendiri oleh pengelola. */
    public static function tautan(string $html, Response $balasan): string
    {
        if ($balasan->getStatusCode() !== 200 || str_contains($html, 'error-code') || request()->is('pasang-banner*') || !self::terbuka() || !self::setelan()['tautan']
            || preg_match('~href=["\']?[^"\'\s>]*/pasang-banner["\'?#\s>]~i', $html)) {
            return $html;
        }
        $di = strripos($html, '</footer>');
        $di = $di === false ? strripos($html, '</body>') : $di;

        return $di === false ? $html : substr_replace($html, view('cms::layouts.tautan_wajib', ['tautan' => [['Pasang Iklan', 'pasang-banner']]])->render(), $di, 0);
    }
}
