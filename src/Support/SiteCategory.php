<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Str;

/**
 * Daftar kategori situs, menurut jenis pemiliknya. Dipakai bersama oleh tenant, tema, dan plugin Template
 * Cloud Host supaya ejaannya selalu sama. Nama tidak boleh memuat koma karena koma memisahkan dua kategori.
 */
class SiteCategory
{
    /** Nama kategori => contoh pemakaiannya. */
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

    /** Nama kategori yang berlaku sekarang. Nama yang tidak dikenal dikembalikan apa adanya. */
    public static function current(?string $name): string
    {
        $name = trim((string) $name);
        foreach (self::OLD + array_combine(array_keys(self::ALL), array_keys(self::ALL)) as $known => $current) {
            if (Str::lower($known) === Str::lower($name)) {
                return $current;
            }
        }

        return $name;
    }

    /** Pecah "Desa, Sekolah" menjadi daftar nama yang berlaku sekarang, tanpa yang kembar. */
    public static function split(?string $names): array
    {
        return array_values(array_unique(array_filter(array_map([self::class, 'current'], explode(',', (string) $names)))));
    }

    /** Pilihan untuk formulir. Nilai tersimpan yang tidak ada di daftar tetap ditawarkan supaya tidak hilang saat disimpan. */
    public static function options(array $selected = []): array
    {
        return self::ALL + array_fill_keys(array_filter($selected), '');
    }

    /** Semua nama tersimpan, lama maupun baru, yang nama sekarangnya memuat kata ini. Untuk pencarian di database. */
    public static function storedNamesMatching(string $keyword): array
    {
        $matches = fn ($current) => Str::contains(Str::lower($current), Str::lower($keyword));

        return array_merge(
            array_values(array_filter(array_keys(self::ALL), $matches)),
            array_keys(array_filter(self::OLD, $matches))
        );
    }
}
