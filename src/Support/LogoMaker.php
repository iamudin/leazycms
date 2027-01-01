<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Leazycms\FLC\Models\File as Flc;
use Leazycms\Web\Models\Option;

/**
 * Pembuat logo website: lambang (gambar, inisial, atau ikon) dipadukan dengan nama dan slogan.
 * Pratinjau di panel dan /logo.webp sama-sama digambar di sini, jadi hasilnya selalu sama.
 */
class LogoMaker
{
    public const SUSUNAN = ['kiri' => 'Lambang di kiri', 'atas' => 'Lambang di atas', 'teks' => 'Tulisan saja', 'gambar' => 'Lambang saja'];
    public const LAMBANG = ['gambar' => 'Gambar sendiri', 'inisial' => 'Huruf inisial', 'ikon' => 'Ikon'];
    public const BENTUK = ['bulat' => 'Kotak membulat', 'lingkaran' => 'Lingkaran', 'segienam' => 'Segi enam', 'perisai' => 'Perisai', 'kotak' => 'Kotak', 'polos' => 'Tanpa bidang'];

    /** Kode gambar di huruf Font Awesome Free 6 (lisensi SIL OFL). */
    public const IKON = [
        'sekolah' => ['Sekolah', 0xf549], 'toga' => ['Wisuda', 0xf19d], 'buku' => ['Buku', 0xf518], 'masjid' => ['Masjid', 0xf678], 'bulan' => ['Bulan bintang', 0xf699],
        'gedung' => ['Instansi', 0xf19c], 'rumah' => ['Rumah', 0xf015], 'daun' => ['Daun', 0xf06c], 'padi' => ['Padi', 0xe2cd], 'gunung' => ['Gunung', 0xf6fc], 'kapal' => ['Kapal', 0xf21a],
        'hati' => ['Kesehatan', 0xf21e], 'rumahsakit' => ['Rumah sakit', 0xf0f8], 'toko' => ['Toko', 0xf54e], 'keranjang' => ['Belanja', 0xf291], 'kopi' => ['Kopi', 0xf7b6], 'makan' => ['Kuliner', 0xf2e7],
        'koran' => ['Berita', 0xf1ea], 'kamera' => ['Foto', 0xf030], 'musik' => ['Musik', 0xf001], 'kode' => ['Teknologi', 0xf121], 'roda' => ['Bengkel', 0xf013], 'truk' => ['Pengiriman', 0xf0d1],
        'orang' => ['Komunitas', 0xf0c0], 'salam' => ['Kerja sama', 0xf2b5], 'bola' => ['Olahraga', 0xf1e3], 'bintang' => ['Bintang', 0xf005], 'kilat' => ['Kilat', 0xf0e7],
    ];

    /** Gaya huruf: [nama, berkas tebal, berkas biasa]. Yang berkasnya tidak ada di server tidak ditawarkan. */
    private const HURUF = [
        'poppins' => ['Modern', 'Poppins-Bold.ttf', 'Poppins-Regular.ttf'],
        'serif' => ['Resmi', 'dompdf:DejaVuSerif-Bold.ttf', 'dompdf:DejaVuSerif.ttf'],
        'sans' => ['Lebar', 'dompdf:DejaVuSans-Bold.ttf', 'dompdf:DejaVuSans.ttf'],
        'mono' => ['Mesin tik', 'dompdf:DejaVuSansMono-Bold.ttf', 'dompdf:DejaVuSansMono.ttf'],
    ];

    /** Gaya siap pakai. Nama, slogan, dan gambar milik pengguna tidak ikut diubah. */
    public const GAYA = [
        'ringkas' => ['Ringkas', ['logo_layout' => 'kiri', 'logo_mark' => 'inisial', 'logo_shape' => 'bulat', 'logo_mark_color' => '#1d4ed8', 'logo_title_color' => '#0f172a', 'logo_description_color' => '#64748b', 'logo_font' => 'poppins', 'logo_uppercase' => '0']],
        'resmi' => ['Resmi', ['logo_layout' => 'kiri', 'logo_mark' => 'ikon', 'logo_icon' => 'gedung', 'logo_shape' => 'perisai', 'logo_mark_color' => '#7f1d1d', 'logo_title_color' => '#7f1d1d', 'logo_description_color' => '#57534e', 'logo_font' => 'serif', 'logo_uppercase' => '1']],
        'sekolah' => ['Sekolah', ['logo_layout' => 'kiri', 'logo_mark' => 'ikon', 'logo_icon' => 'toga', 'logo_shape' => 'lingkaran', 'logo_mark_color' => '#15803d', 'logo_title_color' => '#14532d', 'logo_description_color' => '#4b5563', 'logo_font' => 'poppins', 'logo_uppercase' => '0']],
        'toko' => ['Toko', ['logo_layout' => 'kiri', 'logo_mark' => 'ikon', 'logo_icon' => 'keranjang', 'logo_shape' => 'polos', 'logo_mark_color' => '#ea580c', 'logo_title_color' => '#1c1917', 'logo_description_color' => '#78716c', 'logo_font' => 'poppins', 'logo_uppercase' => '0']],
        'lencana' => ['Lencana', ['logo_layout' => 'atas', 'logo_mark' => 'inisial', 'logo_shape' => 'segienam', 'logo_mark_color' => '#0f766e', 'logo_title_color' => '#134e4a', 'logo_description_color' => '#64748b', 'logo_font' => 'serif', 'logo_uppercase' => '0']],
        'tulisan' => ['Tulisan saja', ['logo_layout' => 'teks', 'logo_title_color' => '#111827', 'logo_description_color' => '#6b7280', 'logo_font' => 'poppins', 'logo_uppercase' => '1']],
    ];

    private const BAWAAN = [
        'logo_image' => '', 'logo_title' => '', 'logo_description' => '', 'logo_accent' => '', 'logo_layout' => '', 'logo_mark' => '', 'logo_initials' => '', 'logo_icon' => 'bintang', 'logo_shape' => 'bulat', 'logo_font' => 'poppins',
        'logo_title_color' => '#000000', 'logo_description_color' => '#6c757d', 'logo_accent_color' => '#dc2626', 'logo_mark_color' => '#1d4ed8',
        'logo_size' => 100, 'logo_gap' => 12, 'logo_uppercase' => false, 'logo_trim' => false, 'logo_clean' => false,
    ];

    /** Dinaikkan bila cara menggambarnya berubah, supaya logo lama tidak terpakai lagi. */
    private const VERSI = 1;

    /** @var array<string, mixed> */
    private array $a;

    private ?string $berkas = null;

    private string $tanda = '';

    private bool $gagalBaca = false;

    private \GdImage|false|null $terbaca = null;

    private function __construct(array $isi)
    {
        $a = self::BAWAAN;
        foreach ($a as $k => $bawaan) {
            $v = $isi[$k] ?? null;
            if (!is_scalar($v) || $v === '') {
                continue;
            }
            $v = is_bool($v) ? $v : trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $v) ?? '');
            $a[$k] = match (true) {
                is_bool($bawaan) => in_array($v, [true, '1', 'true', 'on', 'yes'], true),
                str_ends_with($k, '_color') => preg_match('/^#[0-9a-f]{6}$/i', $v) ? $v : $bawaan,
                $k === 'logo_size' => min(140, max(60, (int) $v)),
                $k === 'logo_gap' => min(50, max(0, (int) $v)),
                $k === 'logo_layout' => isset(self::SUSUNAN[$v]) ? $v : $bawaan,
                $k === 'logo_mark' => isset(self::LAMBANG[$v]) ? $v : $bawaan,
                $k === 'logo_icon' => isset(self::IKON[$v]) ? $v : $bawaan,
                $k === 'logo_shape' => isset(self::BENTUK[$v]) ? $v : $bawaan,
                $k === 'logo_font' => isset(self::huruf()[$v]) ? $v : $bawaan,
                $k === 'logo_initials' => mb_substr($v, 0, 3),
                $k === 'logo_image' => $v,
                default => mb_substr($v, 0, $k === 'logo_description' ? 90 : 60),
            };
        }
        // Logo yang dibuat sebelum ada pembuat logo ini: ukurannya dijaga tetap sama
        $a['lama'] = $a['logo_layout'] === '' && $a['logo_title'] !== '' && $a['logo_image'] !== '';
        $a['logo_layout'] = $a['logo_layout'] ?: 'kiri';
        $a['logo_mark'] = $a['logo_mark'] ?: ($a['logo_image'] !== '' ? 'gambar' : 'inisial');
        if ($a['logo_title'] === '') {
            $a['logo_title'] = mb_substr(trim((string) get_option('site_title')), 0, 60) ?: 'Nama Website';
        }
        $this->a = $a;
    }

    public static function dari(array $isi): self
    {
        return new self($isi);
    }

    public static function tersimpan(): self
    {
        $isi = [];
        foreach (array_keys(self::BAWAAN) as $k) {
            $isi[$k] = get_option($k);
        }

        return new self($isi);
    }

    /**
     * Nama, slogan, atau gambar diganti dari template; gaya (susunan, warna, huruf) tetap dari pengaturan.
     * null = ikuti pengaturan, '' = dikosongkan.
     */
    public static function khusus(?string $judul, ?string $slogan, ?string $gambar): self
    {
        $isi = [];
        foreach (array_keys(self::BAWAAN) as $k) {
            $isi[$k] = get_option($k);
        }
        $isi['logo_layout'] = $isi['logo_layout'] ?: 'kiri';
        if ($judul !== null) {
            $isi['logo_title'] = $judul;
            $isi['logo_initials'] = '';
        }
        if ($slogan !== null) {
            $isi['logo_description'] = $slogan;
        }
        if ($gambar !== null) {
            $isi['logo_image'] = $gambar;
            $isi['logo_mark'] = $gambar !== '' ? 'gambar' : ($isi['logo_mark'] === 'gambar' ? 'inisial' : $isi['logo_mark']);
        }

        return new self($isi);
    }

    /**
     * Alamat gambar logo untuk web_logo(). Isian dari template ditandatangani, jadi pengunjung
     * tidak bisa membuat logo dengan tulisan atau gambar karangannya sendiri.
     */
    public static function alamatKhusus(?string $judul, ?string $slogan, ?string $gambar, bool $gelap = false): string
    {
        if ($judul === null && $slogan === null && $gambar === null) {
            return self::alamat($gelap);
        }
        $rapi = fn (?string $v, int $n) => $v === null ? null : mb_substr(trim(preg_replace('/\s+/u', ' ', mb_scrub($v, 'UTF-8')) ?? ''), 0, $n);
        [$judul, $slogan, $gambar] = [$rapi($judul, 60), $rapi($slogan, 90), $rapi($gambar, 300)];

        return url('logo.webp') . '?' . http_build_query(array_filter(['latar' => $gelap ? 'gelap' : null, 'judul' => $judul, 'slogan' => $slogan, 'gambar' => $gambar], fn ($v) => $v !== null) + [
            'tanda' => self::tandaTangan($judul, $slogan, $gambar),
            'v' => self::khusus($judul, $slogan, $gambar)->kunci(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** Logo yang diminta lewat alamatnya. Alamat yang isinya diubah orang tidak dilayani. */
    public static function dariAlamat(Request $request): self
    {
        $isi = array_map(fn ($k) => $request->query->has($k) ? ($request->query->all()[$k] ?? '') : null, ['judul', 'slogan', 'gambar']);
        if ($isi === [null, null, null]) {
            return self::tersimpan();
        }
        $tanda = $request->query->all()['tanda'] ?? '';
        abort_unless(is_string($tanda) && !array_filter($isi, 'is_array') && hash_equals(self::tandaTangan(...$isi), $tanda), 404);

        return self::khusus(...$isi);
    }

    private static function tandaTangan(?string $judul, ?string $slogan, ?string $gambar): string
    {
        return substr(hash_hmac('sha256', 'logo:' . json_encode([get_current_host(), $judul, $slogan, $gambar], JSON_INVALID_UTF8_SUBSTITUTE), (string) config('app.key')), 0, 24);
    }

    /** Pengguna sudah membuat logonya di sini, jadi logo itu yang ditampilkan di panel dan halaman masuk. */
    public static function siap(): bool
    {
        return (bool) get_option('logo_layout') || (get_option('logo_title') && get_option('logo_image'));
    }

    /** Skrip yang mencocokkan logo buatan dengan warna latarnya, dipasang hanya di halaman yang menampilkannya. */
    public static function pasangWarna(string $html): string
    {
        $tutup = strripos($html, '</body>');
        if ($tutup === false || !preg_match('~<img\b[^>]*/logo\.webp~i', $html)) {
            return $html;
        }

        return substr_replace($html, view('cms::layouts.logo-warna', ['warna' => self::tersimpan()->nilai('logo_title_color')])->render(), $tutup, 0);
    }

    /** Logo unggahan di Setting › Umum, atau null bila tidak ada atau berkasnya hilang. */
    public static function unggahan(): ?string
    {
        $logo = get_option('logo:unggah');

        return is_string($logo) && $logo !== '' && media($logo)->isExists() ? $logo : null;
    }

    /** Alamat logo yang berubah setiap kali logonya berubah. */
    public static function alamat(bool $gelap = false): string
    {
        return url('logo.webp') . '?' . ($gelap ? 'latar=gelap&' : '') . 'v=' . self::tersimpan()->kunci();
    }

    /** @return array<string, string> */
    public static function huruf(): array
    {
        static $ada;

        return $ada ??= array_map(fn ($h) => $h[0], array_filter(self::HURUF, fn ($h) => is_file(self::berkasHuruf($h[1])) && is_file(self::berkasHuruf($h[2]))));
    }

    private static function berkasHuruf(string $nama): string
    {
        return str_starts_with($nama, 'dompdf:') ? base_path('vendor/dompdf/dompdf/lib/fonts/' . substr($nama, 7)) : __DIR__ . '/../public/fonts/' . $nama;
    }

    /** Aturan isian logo di Pengaturan › Umum. */
    public static function aturan(Request $request): array
    {
        return ['logo_image' => $request->hasFile('logo_image') ? 'file|max:5120|mimes:png,jpg,jpeg,gif,webp' : 'nullable|string|max:500', 'logo_source' => 'nullable|string'];
    }

    /** Simpan isian logo dari formulir Pengaturan. Formulir tanpa bagian logo tidak mengubah apa pun. */
    public static function simpan(Request $request, Option $option): void
    {
        $isi = [];
        if (in_array($request->input('logo_source'), ['buatan', 'unggah'], true)) {
            $isi['logo_source'] = $request->input('logo_source');
        }
        if ($request->has('logo_layout')) {
            foreach (self::BAWAAN as $k => $bawaan) {
                $v = $request->input($k);
                if ($k === 'logo_image') {
                    if ($request->hasFile($k)) {
                        $isi[$k] = (new Flc)->addFile(['file' => $request->file($k), 'purpose' => $k, 'width' => 1700, 'mime_type' => ['image/gif', 'image/jpeg', 'image/png', 'image/webp'], 'self_upload' => true]);
                    } elseif ($request->request->has($k)) {
                        // Alamat dari media, atau kosong saat gambarnya dihapus
                        $isi[$k] = is_string($v) && trim($v) !== '' ? strip_tags(trim($v)) : null;
                    }
                } elseif (is_bool($bawaan)) {
                    $isi[$k] = $request->boolean($k) ? '1' : '0';
                } elseif ($request->has($k)) {
                    $isi[$k] = is_scalar($v) ? mb_substr(strip_tags(trim((string) $v)), 0, 120) : null;
                }
            }
        }
        foreach ($isi as $k => $v) {
            if (!config('modules.multisite_enabled') || is_main_domain() || !disallow_option_key($k)) {
                $option->updateOrCreate(['name' => $k], ['value' => $v, 'autoload' => 1]);
            }
        }
    }

    public function nilai(string $k): mixed
    {
        return $this->a[$k];
    }

    /** Gambar yang baru dipilih dan belum disimpan, untuk pratinjau. */
    public function denganBerkas(string $isi): self
    {
        $this->berkas = $isi;
        $this->tanda = md5($isi);

        return $this;
    }

    public function kunci(): string
    {
        return substr(md5(json_encode([self::VERSI, $this->a, $this->tanda, get_current_host()])), 0, 12);
    }

    /**
     * Logo jadi yang disimpan sementara, supaya server tidak menggambar ulang untuk setiap pengunjung.
     *
     * @param bool $gelap tulisan dibuat putih, untuk dipasang di latar gelap
     */
    public function webp(bool $gelap = false): string
    {
        $kunci = 'logo:' . $this->kunci() . ($gelap ? ':gelap' : '');
        $ada = Cache::get($kunci);
        if (is_string($ada) && ($isi = base64_decode($ada, true))) {
            return $isi;
        }
        $isi = $this->gambar($this->a['lama'] ? 1 : 2, $gelap);
        // Saat penyimpanan gambar sedang gangguan, logo tanpa lambang jangan sampai tersimpan lama
        Cache::put($kunci, base64_encode($isi), $this->gagalBaca ? 60 : 604800);

        return $isi;
    }

    public function gambar(float $skala = 1, bool $gelap = false): string
    {
        $k = $this->susun($skala, $gelap);
        imagesavealpha($k, true);
        ob_start();
        imagewebp($k, null, 92);

        return (string) ob_get_clean();
    }

    private function susun(float $s, bool $gelap): \GdImage
    {
        $a = $this->a;
        $susun = $a['logo_layout'];
        $tulis = $susun === 'gambar' ? null : $this->tulisan($s, $gelap);
        $tinggi = (int) round(($susun === 'gambar' ? 104 : 100) * $s);
        $lambang = $susun === 'teks' ? null : $this->lambang($tinggi, (int) round(($a['lama'] ? 100 : ($susun === 'kiri' ? 320 : 600)) * $s));
        // Gambar belum dipilih atau tidak terbaca: cukup tulisannya, jangan gambar kosong
        if (!$lambang && !$tulis) {
            $tulis = $this->tulisan($s, $gelap);
        }
        $tepi = (int) round(5 * $s);
        $jarak = $lambang && $tulis ? (int) round($a['logo_gap'] * $s) : 0;
        $lw = $lambang ? imagesx($lambang) : 0;
        $lh = $lambang ? imagesy($lambang) : 0;
        [$tw, $th] = $tulis ? [$tulis['lebar'], $tulis['tinggi']] : [0, 0];
        if ($susun === 'atas' && $lambang && $tulis) {
            $w = max($lw, $tw) + 2 * $tepi;
            $h = $lh + $jarak + $th + 2 * $tepi;
            [$lx, $ly, $tx, $ty] = [intdiv($w - $lw, 2), $tepi, intdiv($w - $tw, 2), $tepi + $lh + $jarak];
        } else {
            $w = $lw + $jarak + $tw + 2 * $tepi;
            $h = max((int) round(($susun === 'teks' ? 0 : 110) * $s), max($lh, $th) + 2 * $tepi);
            [$lx, $ly, $tx, $ty] = [$tepi, intdiv($h - $lh, 2), $tepi + $lw + $jarak, intdiv($h - $th, 2)];
        }
        $kanvas = self::kosong($w, $h);
        if ($lambang) {
            imagecopy($kanvas, $lambang, $lx, $ly, 0, 0, $lw, $lh);
        }
        foreach ($tulis['bagian'] ?? [] as [$teks, $font, $ukuran, $warna, $x, $y]) {
            imagettftext($kanvas, $ukuran, 0, $tx + $x, $ty + $y, self::warna($kanvas, $warna), $font, $teks);
        }

        return $kanvas;
    }

    /** Ukur dan pecah tulisan menjadi potongan siap gambar. */
    private function tulisan(float $s, bool $gelap): array
    {
        $a = $this->a;
        [, $tebal, $biasa] = self::HURUF[$a['logo_font']];
        [$tebal, $biasa] = [self::berkasHuruf($tebal), self::berkasHuruf($biasa)];
        $ut = 41.25 * $s * $a['logo_size'] / 100;
        $ud = 22.5 * $s * (0.5 + $a['logo_size'] / 200);
        $besar = fn (string $t) => $a['logo_uppercase'] ? mb_strtoupper($t) : $t;
        $judul = $besar($a['logo_title']);
        $slogan = $a['logo_description'];

        $potong = [[$judul, $gelap ? '#ffffff' : $a['logo_title_color']]];
        $tonjol = $besar($a['logo_accent']);
        if ($tonjol !== '' && ($di = mb_stripos($judul, $tonjol)) !== false) {
            $n = mb_strlen($tonjol);
            $potong = array_values(array_filter([[mb_substr($judul, 0, $di), $potong[0][1]], [mb_substr($judul, $di, $n), $a['logo_accent_color']], [mb_substr($judul, $di + $n), $potong[0][1]]], fn ($p) => $p[0] !== ''));
        }
        $atasJudul = $this->kepala($ut, $tebal);
        $kaki = (int) round($ut * 0.32);
        $lebarJudul = $this->maju($ut, $tebal, $judul);
        $lebarSlogan = $slogan === '' ? 0 : $this->maju($ud, $biasa, $slogan);
        $lebar = max($lebarJudul, $lebarSlogan);
        $tengah = $a['logo_layout'] === 'atas';

        $bagian = [];
        $x0 = $tengah ? intdiv($lebar - $lebarJudul, 2) : 0;
        $sebelum = '';
        foreach ($potong as [$teks, $warna]) {
            $bagian[] = [$teks, $tebal, $ut, $warna, $x0 + ($sebelum === '' ? 0 : $this->maju($ut, $tebal, $sebelum)), $atasJudul];
            $sebelum .= $teks;
        }
        $tinggi = $atasJudul + (preg_match('/[gjpqy,;()]/u', $judul) ? $kaki : 0);
        if ($slogan !== '') {
            $y = $atasJudul + (int) round($ut * 0.34) + $this->kepala($ud, $biasa);
            $bagian[] = [$slogan, $biasa, $ud, $gelap ? '#e5e7eb' : $a['logo_description_color'], $tengah ? intdiv($lebar - $lebarSlogan, 2) : 0, $y];
            $tinggi = $y + (int) round($ud * 0.32);
        }

        return ['bagian' => $bagian, 'lebar' => $lebar, 'tinggi' => $tinggi];
    }

    /** Jarak maju tulisan, termasuk spasi di ujungnya. */
    private function maju(float $ukuran, string $font, string $teks): int
    {
        return (int) ceil(imagettfbbox($ukuran, 0, $font, $teks . '.')[2] - imagettfbbox($ukuran, 0, $font, '.')[2]) + 1;
    }

    private function kepala(float $ukuran, string $font): int
    {
        return (int) ceil(abs(imagettfbbox($ukuran, 0, $font, 'HlÉ')[7] * 0.3 + imagettfbbox($ukuran, 0, $font, 'Hl')[7] * 0.7));
    }

    private function lambang(int $tinggi, int $lebarMaks): ?\GdImage
    {
        if ($this->a['logo_mark'] !== 'gambar') {
            return $this->lencana($tinggi);
        }
        $asal = $this->bacaGambar();
        if (!$asal) {
            return null;
        }
        $w = imagesx($asal);
        $h = imagesy($asal);
        $skala = min($tinggi / $h, $lebarMaks / $w, $this->a['lama'] ? 1 : 4);
        $hasil = self::kosong($lw = max(1, (int) round($w * $skala)), $lh = max(1, (int) round($h * $skala)));
        imagealphablending($hasil, false);
        imagecopyresampled($hasil, $asal, 0, 0, 0, 0, $lw, $lh, $w, $h);
        imagealphablending($hasil, true);

        return $hasil;
    }

    /** Bidang berwarna berisi inisial atau ikon. Digambar empat kali lebih besar lalu dikecilkan supaya tepinya halus. */
    private function lencana(int $sisi): \GdImage
    {
        $a = $this->a;
        $n = min(1600, $sisi * 4);
        $polos = $a['logo_shape'] === 'polos';
        $b = self::kosong($n, $n, $a['logo_mark_color']);
        $isi = self::warna($b, $a['logo_mark_color']);
        $titik = fn (array $p) => array_map(fn ($v) => (int) round($v * ($n - 1)), $p);
        switch ($a['logo_shape']) {
            case 'lingkaran':
                imagefilledellipse($b, intdiv($n, 2), intdiv($n, 2), $n - 1, $n - 1, $isi);
                break;
            case 'kotak':
                imagefilledrectangle($b, 0, 0, $n - 1, $n - 1, $isi);
                break;
            case 'bulat':
                $r = (int) round($n * 0.24);
                imagefilledrectangle($b, $r, 0, $n - 1 - $r, $n - 1, $isi);
                imagefilledrectangle($b, 0, $r, $n - 1, $n - 1 - $r, $isi);
                foreach ([[$r, $r], [$n - 1 - $r, $r], [$r, $n - 1 - $r], [$n - 1 - $r, $n - 1 - $r]] as [$x, $y]) {
                    imagefilledellipse($b, $x, $y, 2 * $r, 2 * $r, $isi);
                }
                break;
            case 'segienam':
                imagefilledpolygon($b, $titik([.5, 0, .94, .25, .94, .75, .5, 1, .06, .75, .06, .25]), $isi);
                break;
            case 'perisai':
                $p = [.5, 0, .93, .14];
                for ($i = 0; $i <= 20; $i++) {
                    $t = $i / 20;
                    $p[] = (1 - $t) ** 2 * .93 + 2 * $t * (1 - $t) * .95 + $t ** 2 * .5;
                    $p[] = (1 - $t) ** 2 * .5 + 2 * $t * (1 - $t) * .82 + $t ** 2;
                }
                for ($i = 19; $i >= 0; $i--) {
                    $p[] = 1 - $p[4 + 2 * $i];
                    $p[] = $p[5 + 2 * $i];
                }
                array_push($p, .07, .14);
                imagefilledpolygon($b, $titik($p), $isi);
                break;
        }
        if ($a['logo_mark'] === 'ikon') {
            [$teks, $font] = [mb_chr(self::IKON[$a['logo_icon']][1], 'UTF-8'), self::berkasHuruf('FontAwesome-Solid.ttf')];
        } else {
            [$teks, $font] = [$this->inisial(), self::berkasHuruf(self::HURUF[$a['logo_font']][1])];
        }
        $ruang = $n * ($polos ? 0.98 : ($a['logo_mark'] === 'ikon' ? 0.54 : 0.62));
        $k = imagettfbbox(100, 0, $font, $teks);
        $ukuran = 100 * min($ruang / max(1, $k[2] - $k[0]), ($polos ? $ruang : $n * 0.52) / max(1, $k[1] - $k[7]));
        $k = imagettfbbox($ukuran, 0, $font, $teks);
        imagettftext($b, $ukuran, 0, (int) round(($n - ($k[2] - $k[0])) / 2 - $k[0]), (int) round(($n - ($k[1] - $k[7])) / 2 - $k[7]), $polos ? $isi : self::warna($b, self::terang($a['logo_mark_color']) > 0.45 ? '#111827' : '#ffffff'), $font, $teks);

        $hasil = self::kosong($sisi, $sisi, $a['logo_mark_color']);
        imagealphablending($hasil, false);
        imagecopyresampled($hasil, $b, 0, 0, 0, 0, $sisi, $sisi, $n, $n);
        imagealphablending($hasil, true);

        return $hasil;
    }

    private function inisial(): string
    {
        if ($this->a['logo_initials'] !== '') {
            return mb_strtoupper($this->a['logo_initials']);
        }
        $kata = preg_split('/[^\p{L}\p{N}]+/u', $this->a['logo_title'], -1, PREG_SPLIT_NO_EMPTY) ?: ['W'];

        return mb_strtoupper(implode('', array_map(fn ($k) => mb_substr($k, 0, 1), array_slice($kata, 0, 2))));
    }

    private function bacaGambar(): ?\GdImage
    {
        return ($this->terbaca ??= $this->muatGambar() ?? false) ?: null;
    }

    private function muatGambar(): ?\GdImage
    {
        $isi = $this->berkas;
        if ($isi === null && $this->a['logo_image'] !== '') {
            // Dibaca lewat penyimpanannya, karena media bisa berada di luar server ini
            $b = media($this->a['logo_image'])->getData();
            if ($b && (isset($b->file_auth) || !empty($b->encrypt_key) || !str_starts_with((string) ($b->file_type ?? ''), 'image/'))) {
                return null;
            }
            $isi = $b ? rescue(fn () => Storage::disk($b->file_disk)->get($b->file_path), null, false) : $this->berkasTemplate($this->a['logo_image']);
        }
        $ukuran = is_string($isi) && $isi !== '' ? @getimagesizefromstring($isi) : false;
        if (!$ukuran || $ukuran[0] * $ukuran[1] > 25_000_000 || !($g = @imagecreatefromstring($isi))) {
            $this->gagalBaca = $this->a['logo_image'] !== '';

            return null;
        }
        // Cukup untuk ukuran terbesar, dan membuat pembersihan latar tetap cepat
        $skala = min(1, 900 / max($ukuran[0], $ukuran[1]));
        $hasil = self::kosong($w = max(1, (int) round(imagesx($g) * $skala)), $h = max(1, (int) round(imagesy($g) * $skala)));
        imagealphablending($hasil, false);
        imagecopyresampled($hasil, $g, 0, 0, 0, 0, $w, $h, imagesx($g), imagesy($g));
        if ($this->a['logo_clean']) {
            $this->bersihkan($hasil, $w, $h);
        }

        return $this->a['logo_trim'] ? $this->pangkas($hasil, $w, $h) : $hasil;
    }

    /** Gambar bawaan template di folder publik, misalnya template_asset('logo.png'). Alamat website lain tidak diambil. */
    private function berkasTemplate(string $alamat): ?string
    {
        $host = parse_url($alamat, PHP_URL_HOST);
        $jalur = rawurldecode((string) parse_url($alamat, PHP_URL_PATH));
        if (($host && $host !== request()->getHost()) || !preg_match('/\.(png|jpe?g|gif|webp)$/i', $jalur) || preg_match('/\.\.|\0/', $jalur)) {
            return null;
        }
        $berkas = realpath(public_path(ltrim($jalur, '/')));
        // Aset template adalah tautan ke folder template
        $boleh = array_filter([realpath(public_path()), realpath(resource_path('views/template'))]);

        return $berkas && is_file($berkas) && preg_match('/\.(png|jpe?g|gif|webp)$/i', $berkas) && filesize($berkas) < 8_000_000 && array_filter($boleh, fn ($b) => str_starts_with($berkas, $b . DIRECTORY_SEPARATOR))
            ? (string) file_get_contents($berkas) : null;
    }

    /** Warna utama gambar lambang, untuk disarankan sebagai warna tulisan. @return list<string> */
    public function warnaGambar(): array
    {
        $g = $this->a['logo_mark'] === 'gambar' ? $this->bacaGambar() : null;
        if (!$g) {
            return [];
        }
        $kecil = self::kosong(48, 48);
        imagealphablending($kecil, false);
        imagecopyresized($kecil, $g, 0, 0, 0, 0, 48, 48, imagesx($g), imagesy($g));
        $kumpul = [];
        for ($i = 0; $i < 2304; $i++) {
            $c = imagecolorat($kecil, $i % 48, intdiv($i, 48));
            [$r, $v, $b] = [($c >> 16) & 255, ($c >> 8) & 255, $c & 255];
            // Terlalu tembus atau terlalu terang untuk dijadikan warna tulisan
            if ((($c >> 24) & 127) > 40 || self::terang(sprintf('#%02x%02x%02x', $r, $v, $b)) > 0.4) {
                continue;
            }
            $k = ($r >> 5) . '-' . ($v >> 5) . '-' . ($b >> 5);
            $kumpul[$k] ??= [0, 0, 0, 0, 0];
            $kumpul[$k][0]++;
            $kumpul[$k][1] += $r;
            $kumpul[$k][2] += $v;
            $kumpul[$k][3] += $b;
            // Warna yang hidup didahulukan dari abu-abu dan hitam
            $kumpul[$k][4] += 1 + (max($r, $v, $b) - min($r, $v, $b)) / 64;
        }
        usort($kumpul, fn ($x, $y) => $y[4] <=> $x[4]);
        $hasil = [];
        $sedikit = array_sum(array_column($kumpul, 0)) * 0.02;
        foreach ($kumpul as $x) {
            // Campuran di tepi gambar bukan warna yang sebenarnya
            if ($x[0] < $sedikit) {
                continue;
            }
            $w = [intdiv($x[1], $x[0]), intdiv($x[2], $x[0]), intdiv($x[3], $x[0])];
            foreach ($hasil as $h) {
                if (abs($h[0] - $w[0]) + abs($h[1] - $w[1]) + abs($h[2] - $w[2]) < 90) {
                    continue 2;
                }
            }
            $hasil[] = $w;
            if (count($hasil) === 4) {
                break;
            }
        }

        return array_map(fn ($w) => sprintf('#%02x%02x%02x', ...$w), $hasil);
    }

    /** Hapus latar putih dari tepi ke dalam. Putih di bagian dalam gambar yang tertutup tidak ikut hilang. */
    private function bersihkan(\GdImage $g, int $w, int $h): void
    {
        $antre = [];
        $pernah = str_repeat("\0", $w * $h);
        $cek = function (int $x, int $y) use ($g, $w, &$antre, &$pernah) {
            $i = $y * $w + $x;
            if ($pernah[$i] !== "\0") {
                return;
            }
            $pernah[$i] = "\1";
            $c = imagecolorat($g, $x, $y);
            $alfa = ($c >> 24) & 127;
            $gelap = 255 - min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255);
            if ($alfa > 110 || $gelap <= 22) {
                imagesetpixel($g, $x, $y, 127 << 24 | ($c & 0xFFFFFF));
                $antre[] = $i;
            } elseif ($gelap < 90) {
                // Tepi yang setengah putih dibuat setengah tembus supaya tidak meninggalkan garis putih
                $tebal = ($gelap - 22) / 68;
                $w3 = array_map(fn ($v) => (int) max(0, min(255, round(255 - (255 - $v) / max($tebal, .15)))), [($c >> 16) & 255, ($c >> 8) & 255, $c & 255]);
                imagesetpixel($g, $x, $y, (int) round(127 - (127 - $alfa) * $tebal) << 24 | $w3[0] << 16 | $w3[1] << 8 | $w3[2]);
            }
        };
        for ($x = 0; $x < $w; $x++) {
            $cek($x, 0);
            $cek($x, $h - 1);
        }
        for ($y = 0; $y < $h; $y++) {
            $cek(0, $y);
            $cek($w - 1, $y);
        }
        while ($antre) {
            $i = array_pop($antre);
            $x = $i % $w;
            $y = intdiv($i, $w);
            $x > 0 && $cek($x - 1, $y);
            $x < $w - 1 && $cek($x + 1, $y);
            $y > 0 && $cek($x, $y - 1);
            $y < $h - 1 && $cek($x, $y + 1);
        }
    }

    /** Buang tepi kosong (tembus pandang atau sewarna sudutnya). */
    private function pangkas(\GdImage $g, int $w, int $h): \GdImage
    {
        $sudut = imagecolorat($g, 0, 0);
        $kosong = function (int $x, int $y) use ($g, $sudut) {
            $c = imagecolorat($g, $x, $y);
            if ((($c >> 24) & 127) > 115) {
                return true;
            }

            return (($sudut >> 24) & 127) <= 115 && abs((($c >> 16) & 255) - (($sudut >> 16) & 255)) + abs((($c >> 8) & 255) - (($sudut >> 8) & 255)) + abs(($c & 255) - ($sudut & 255)) < 30;
        };
        [$x1, $y1, $x2, $y2] = [$w, $h, -1, -1];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (!$kosong($x, $y)) {
                    [$x1, $y1, $x2, $y2] = [min($x1, $x), min($y1, $y), max($x2, $x), max($y2, $y)];
                }
            }
        }

        return $x2 < $x1 ? $g : (imagecrop($g, ['x' => $x1, 'y' => $y1, 'width' => $x2 - $x1 + 1, 'height' => $y2 - $y1 + 1]) ?: $g);
    }

    private static function kosong(int $w, int $h, string $dasar = '#ffffff'): \GdImage
    {
        $g = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagealphablending($g, false);
        [$r, $v, $b] = self::rgb($dasar);
        imagefill($g, 0, 0, imagecolorallocatealpha($g, $r, $v, $b, 127));
        imagealphablending($g, true);

        return $g;
    }

    private static function rgb(string $w): array
    {
        return array_map('hexdec', str_split(ltrim($w, '#'), 2));
    }

    private static function warna(\GdImage $g, string $w): int
    {
        return imagecolorallocate($g, ...self::rgb($w));
    }

    private static function terang(string $w): float
    {
        [$r, $g, $b] = array_map(fn ($v) => ($v /= 255) <= .04045 ? $v / 12.92 : (($v + .055) / 1.055) ** 2.4, self::rgb($w));

        return .2126 * $r + .7152 * $g + .0722 * $b;
    }
}
