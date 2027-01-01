<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Str;

/**
 * Daftar kategori situs, menurut jenis pemiliknya. Dipakai bersama oleh tenant, tema, dan plugin Template
 * Cloud Host supaya ejaannya selalu sama. Nama tidak boleh memuat koma karena koma memisahkan dua kategori.
 */
class SiteCategory
{
    /** Daftar bawaan: nama kategori => contoh pemakaiannya. Yang berlaku sekarang ada di all(). */
    public const ALL = [
        'Pemerintahan' => 'Dinas, kecamatan, layanan publik, portal daerah',
        'Desa' => 'Desa, kelurahan, BUMDes',
        'Sekolah' => 'PAUD sampai SMA/SMK, madrasah, kampus, kursus',
        'Kesehatan' => 'Puskesmas, klinik, rumah sakit',
        'Keagamaan' => 'Masjid, pesantren, gereja, lembaga zakat',
        'Organisasi' => 'Komunitas, yayasan, ormas, organisasi profesi',
        'Perusahaan' => 'Profil perusahaan, jasa, properti, industri',
        'Toko & Katalog' => 'UMKM, toko online, katalog produk, affiliate',
        'Berita' => 'Portal berita, media lokal, majalah',
        'Wisata & Kuliner' => 'Destinasi, hotel, homestay, restoran, kafe',
        'Personal' => 'Portofolio, blog, personal branding, kreator',
    ];

    /** Nama lama => nama sekarang. Data lama tetap terbaca benar tanpa mengubah isi database. */
    private const OLD = [
        'Perguruan Tinggi' => 'Sekolah', 'Pesantren & Madrasah' => 'Sekolah', 'Kursus & Bimbingan Belajar' => 'Sekolah', 'Pendidikan Lainnya' => 'Sekolah',
        'Desa & Kelurahan' => 'Desa', 'BUMDes' => 'Desa',
        'Kecamatan' => 'Pemerintahan', 'Dinas & Instansi' => 'Pemerintahan', 'Instansi' => 'Pemerintahan', 'Layanan Publik' => 'Pemerintahan',
        'UMKM' => 'Toko & Katalog', 'Toko & E-Commerce' => 'Toko & Katalog',
        'Jasa' => 'Perusahaan', 'Properti' => 'Perusahaan', 'Industri' => 'Perusahaan', 'Bisnis Lainnya' => 'Perusahaan',
        'Kuliner' => 'Wisata & Kuliner', 'Pariwisata' => 'Wisata & Kuliner',
        'Yayasan' => 'Organisasi', 'Komunitas' => 'Organisasi', 'Organisasi Profesi' => 'Organisasi', 'Organisasi Sosial' => 'Organisasi',
        'Organisasi Pemuda' => 'Organisasi', 'Organisasi Lainnya' => 'Organisasi', 'Sosial & Kemanusiaan' => 'Organisasi',
        'Puskesmas' => 'Kesehatan', 'Rumah Sakit' => 'Kesehatan', 'Masjid' => 'Keagamaan', 'Media & Informasi' => 'Berita',
        'Portfolio' => 'Personal', 'Personal Branding' => 'Personal', 'Blog' => 'Personal', 'Profesional' => 'Personal', 'Kreator' => 'Personal',
    ];

    /** Daftar yang diatur admin website utama, tersimpan di opsi induk. Selama belum diatur, dipakai daftar ALL. */
    public const OPTION = 'theme_categories';

    private static ?string $read = null;

    private static array $list = [];

    /**
     * Semua kategori. `dulu` berisi nama sebelum diganti, `gabung` berisi nama kategori terhapus yang dipindahkan ke
     * sini, sehingga tema dan website lama tetap terbaca tanpa diubah. Kunci lain milik pemakainya dan tidak disentuh.
     *
     * @return array<int, array{kunci: string, nama: string, ket: string, dulu: array, gabung: array}>
     */
    public static function data(): array
    {
        $raw = app()->bound('default.options') ? (app('default.options')[self::OPTION] ?? null) : config('modules.option.' . self::OPTION);
        $raw = is_string($raw) ? $raw : '';
        if (self::$read !== $raw) {
            $list = json_decode($raw, true);
            $list = is_array($list) ? array_filter($list, fn ($c) => is_array($c) && is_string($c['nama'] ?? null) && $c['nama'] !== '' && is_string($c['kunci'] ?? null)) : [];
            $list = $list ?: array_map(fn ($name, $about) => ['kunci' => Str::slug($name), 'nama' => $name, 'ket' => $about], array_keys(self::ALL), self::ALL);
            self::$list = array_map(fn ($c) => $c + ['ket' => '', 'dulu' => [], 'gabung' => []], array_values($list));
            self::$read = $raw;
        }

        return self::$list;
    }

    public static function save(array $list): void
    {
        Adsense::tulisInduk(self::OPTION, json_encode(array_values($list), JSON_UNESCAPED_UNICODE));
    }

    /** Nama kategori => contoh pemakaiannya, sesuai yang berlaku sekarang. */
    public static function all(): array
    {
        return array_column(self::data(), 'ket', 'nama');
    }

    /** Kategori yang dimaksud nama ini, termasuk lewat nama lamanya. */
    public static function find(?string $name): ?array
    {
        $name = Str::lower(trim((string) $name));
        if ($name === '') {
            return null;
        }
        $old = array_change_key_case(self::OLD);
        foreach (array_unique([$name, Str::lower($old[$name] ?? $name)]) as $wanted) {
            foreach (['nama', 'dulu', 'gabung'] as $part) {
                foreach (self::data() as $category) {
                    if (in_array($wanted, array_map([Str::class, 'lower'], (array) $category[$part]), true)) {
                        return $category;
                    }
                }
            }
        }

        return null;
    }

    /** Nama kategori yang berlaku sekarang. Nama yang tidak dikenal dikembalikan apa adanya. */
    public static function current(?string $name): string
    {
        return self::find($name)['nama'] ?? trim((string) $name);
    }

    /**
     * Pilihan kategori yang tersimpan, misalnya untuk iklan, dengan nama sekarang. Kategori yang sudah dihapus tidak
     * ikut, supaya izinnya tidak menular ke kategori tujuan pemindahan.
     */
    public static function chosen(array $names): array
    {
        $result = [];
        foreach (self::data() as $category) {
            if (array_intersect([$category['nama'], ...$category['dulu']], $names)) {
                $result[] = $category['nama'];
            }
        }

        return $result;
    }

    /** Pecah "Desa, Sekolah" menjadi daftar nama yang berlaku sekarang, tanpa yang kembar. */
    public static function split(?string $names): array
    {
        return array_values(array_unique(array_filter(array_map([self::class, 'current'], explode(',', (string) $names)))));
    }

    /** Pilihan untuk formulir. Nilai tersimpan yang tidak ada di daftar tetap ditawarkan supaya tidak hilang saat disimpan. */
    public static function options(array $selected = []): array
    {
        return self::all() + array_fill_keys(array_filter($selected), '');
    }

    /** Semua nama tersimpan, lama maupun baru, yang nama sekarangnya memuat kata ini. Untuk pencarian di database. */
    public static function storedNamesMatching(string $keyword): array
    {
        $names = [...array_keys(self::ALL), ...array_keys(self::OLD)];
        foreach (self::data() as $category) {
            array_push($names, $category['nama'], ...$category['dulu'], ...$category['gabung']);
        }

        return array_values(array_filter(array_unique($names), fn ($name) => Str::contains(Str::lower(self::current($name)), Str::lower($keyword))));
    }
}
