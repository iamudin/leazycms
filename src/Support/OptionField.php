<?php

namespace Leazycms\Web\Support;

/** Satu isian dari add_option(), dirapikan ke satu bentuk karena template boleh menulisnya dengan beberapa cara. */
class OptionField
{
    /** Pasangan sebutan yang artinya jelas sebagai sakelar; selain ini ditampilkan sebagai dua pilihan. */
    private const SAKELAR = ['true', 'false', 'ya', 'tidak', 'yes', 'no', 'on', 'off', '1', '0', 'aktif', 'nonaktif', 'non aktif', 'non-aktif', 'tidak aktif', 'hidup', 'nyala', 'mati', 'tampil', 'tampilkan', 'sembunyi', 'sembunyikan'];

    private const LAMBANG = [
        'whatsapp|kontak|telepon|darurat|hubungi' => 'fa-phone', 'media sosial|medsos|sosmed|instagram|tautan|link' => 'fa-share-alt',
        'alamat|lokasi|peta|maps' => 'fa-map-marker', 'jam|jadwal|waktu|agenda' => 'fa-clock-o', 'hero|header|beranda|banner|slider|parallax' => 'fa-home',
        'statistik|angka|capaian|grafik' => 'fa-bar-chart', 'foto|gambar|galeri|video' => 'fa-image', 'warna|tampilan|tema' => 'fa-paint-brush',
        'sambutan|kepala|pimpinan|profil|tentang|identitas|cerita' => 'fa-user-o', 'visi|misi' => 'fa-bullseye', 'harga|biaya|pesan|produk|katalog|toko|belanja' => 'fa-shopping-basket',
        'donasi|rekening|infaq|zakat|hadiah' => 'fa-gift', 'layanan|unggulan|keunggulan|fasilitas' => 'fa-star-o', 'footer|kaki' => 'fa-align-left', 'pengumuman|berita|kabar' => 'fa-bullhorn',
    ];

    /** Nama yang sudah ditulis rapi dibiarkan; hanya nama berbentuk kunci (jam_buka) yang diubah. */
    public static function label(string $nama): string
    {
        $nama = trim($nama);

        return preg_match('/^[a-z0-9_-]+$/', $nama) ? (string) str($nama)->headline() : (string) str($nama)->ucfirst();
    }

    public static function urai(mixed $field): array
    {
        $field = (array) $field;
        $hasil = ['bawaan' => null, 'bantuan' => null, 'wajib' => false, 'berkas' => null, 'kolom' => [], 'pilihan' => null, 'nyala' => 'true', 'mati' => 'false'];
        $meta = $field[1] ?? 'text';
        $meta = is_object($meta) ? (array) $meta : $meta;
        $rinci = is_array($meta) && isset($meta['type']) ? $meta : [];

        if (!isset($field[0])) {
            $nama = (string) array_key_first($field);
            $jenis = 'array';
            $kolom = $field[$nama] ?? [];
        } else {
            $nama = (string) $field[0];
            $jenis = $rinci['type'] ?? $meta;
            $kolom = $rinci['columns'] ?? $rinci['data'] ?? ($meta === 'array' ? ($field[2] ?? []) : []);
            if ($meta === 'table' || (is_array($meta) && !$rinci && !is_string($meta[0] ?? null))) {
                $jenis = 'array';
                $kolom = is_array($meta) ? $meta : ($field[2] ?? []);
            }
        }
        if ($rinci) {
            $hasil = array_merge($hasil, [
                'bawaan' => $rinci['default'] ?? null, 'bantuan' => $rinci['helper'] ?? null, 'wajib' => (bool) ($rinci['required'] ?? false), 'berkas' => $rinci['mime_type'] ?? null,
                'nyala' => (string) ($rinci['on'] ?? $rinci['data_on'] ?? $rinci['on_label'] ?? 'true'), 'mati' => (string) ($rinci['off'] ?? $rinci['data_off'] ?? $rinci['off_label'] ?? 'false'),
            ]);
        } elseif ($jenis === 'break') {
            $hasil['bantuan'] = is_string($field[2] ?? null) ? $field[2] : null;
        } elseif ($jenis !== 'array') {
            $berkas = in_array($jenis, ['file', 'image'], true);
            $hasil['wajib'] = isset($field[3]);
            $hasil['berkas'] = $berkas ? ($field[2] ?? null) : null;
            $hasil['bawaan'] = !$berkas && !is_array($jenis) && is_scalar($field[2] ?? null) ? $field[2] : null;
        }
        if (is_array($jenis) || $jenis === 'select') {
            $hasil['pilihan'] = is_array($jenis) ? $jenis : (array) ($rinci['options'] ?? []);
            $jenis = 'select';
        }
        if ($jenis === 'array') {
            // Kolom boleh dibungkus sekali lagi: [['Hari', 'Jam']]
            $kolom = is_array($kolom[0] ?? null) ? $kolom[0] : (array) $kolom;
            $hasil['kolom'] = array_values(array_map(fn ($k) => (string) (is_array($k) ? ($k[0] ?? 'Kolom') : $k), $kolom));
        }

        return ['nama' => $nama, 'kunci' => _us($nama), 'label' => self::label($nama), 'jenis' => is_string($jenis) ? $jenis : 'text'] + $hasil;
    }

    /**
     * Isian dikelompokkan menurut pemisah (break); tiap kelompok menjadi satu bagian di menu kiri.
     *
     * @return array<string, array{nama: string, bantuan: ?string, lambang: string, isi: array<int, array>}>
     */
    public static function kelompok(iterable $data): array
    {
        $hasil = [];
        $kini = null;
        foreach ($data as $field) {
            $f = self::urai($field);
            if ($f['jenis'] === 'break' || $kini === null) {
                $judul = $f['jenis'] === 'break' ? $f['label'] : 'Umum';
                $kini = $dasar = 'bagian-' . (str($judul)->slug() ?: 'umum');
                for ($n = 2; isset($hasil[$kini]); $n++) {
                    $kini = $dasar . '-' . $n;
                }
                $hasil[$kini] = ['nama' => $judul, 'bantuan' => $f['jenis'] === 'break' ? $f['bantuan'] : null, 'lambang' => self::lambang($judul), 'isi' => []];
            }
            if ($f['jenis'] !== 'break' && !self::terkunci($f['kunci'])) {
                $hasil[$kini]['isi'][] = $f;
            }
        }

        return array_filter($hasil, fn ($g) => $g['isi']);
    }

    /** Kelompok opsi utama milik template ("Tema Buatan Sini", "Option Template"), yang di menu bernama Tampilan Website. */
    public static function utama(): ?string
    {
        foreach (array_keys((array) config('modules.config.option', [])) as $k) {
            if ($k !== 'template' && preg_match('/^((option|opsi|pengaturan)_)?(tema|template)(_|$)/', (string) $k)) {
                return (string) $k;
            }
        }

        return null;
    }

    public static function namaMenu(string $k): string
    {
        return $k === self::utama() ? 'Tampilan Website' : (string) str($k)->headline();
    }

    public static function sakelar(array $f): bool
    {
        return in_array(mb_strtolower(trim($f['nyala'])), self::SAKELAR, true) && in_array(mb_strtolower(trim($f['mati'])), self::SAKELAR, true);
    }

    /** Kunci yang memang tidak akan disimpan untuk website pelanggan, sama dengan aturan di PanelController::option(). */
    private static function terkunci(string $kunci): bool
    {
        return config('modules.multisite_enabled') && !is_main_domain() && function_exists('disallow_option_key') && disallow_option_key($kunci);
    }

    private static function lambang(string $judul): string
    {
        foreach (self::LAMBANG as $kata => $ikon) {
            if (preg_match('/\b(' . $kata . ')\b/iu', $judul)) {
                return $ikon;
            }
        }

        return 'fa-sliders';
    }
}
