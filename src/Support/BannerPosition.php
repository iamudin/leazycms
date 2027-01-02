<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\Post;
use Symfony\Component\Finder\Finder;

/**
 * Posisi banner adalah nama yang dipanggil template lewat get_banner('nama'), dan disimpan sebagai slug kategori banner.
 * Pilihannya dibaca dari template, jadi kategorinya diurus di sini tanpa halaman tersendiri.
 * Posisi "popup" dipasang CMS di halaman depan semua template.
 */
class BannerPosition
{
    public const POLA = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    private const NAMA = [
        'home' => 'Halaman depan', 'slider' => 'Slider', 'home-slider' => 'Slider halaman depan', 'slider-home' => 'Slider halaman depan',
        'hero-slider' => 'Slider utama', 'hero-banner' => 'Gambar utama', 'header' => 'Bagian atas website', 'sidebar' => 'Kolom samping',
        'samping' => 'Kolom samping', 'sidebar-banner' => 'Kolom samping', 'banner-sidebar' => 'Kolom samping', 'sidebar-slider' => 'Slider kolom samping',
        'popup' => 'Popup halaman depan', 'banner-tengah' => 'Bagian tengah',
    ];

    public static function kunci(?string $nama): string
    {
        return str((string) $nama)->slug()->toString();
    }

    /** Sama dengan recache_banner(): slug kategorinya. Kosong berarti belum tampil di mana pun. */
    public static function milik(Post $banner): string
    {
        return self::kunci($banner->category?->slug);
    }

    public static function label(string $posisi): string
    {
        return self::NAMA[$posisi] ?? (string) str($posisi)->replace(['-', '_'], ' ')->ucfirst();
    }

    /**
     * Posisi yang dipanggil template situs pemilik banner, beserta tempat dan jumlah terbanyak yang ditampilkan.
     *
     * @return array<string,array{jumlah:?int,tempat:array<int,string>}>
     */
    public static function template(?int $tenant = null): array
    {
        $hasil = [];
        $tidakTentu = false;
        $folder = MenuPosition::folder($tenant);
        if ($folder) {
            foreach (Finder::create()->files()->in($folder)->name('*.php')->contains('get_banner')->sortByName() as $berkas) {
                $isi = preg_replace('/\{\{--.*?--\}\}/s', '', $berkas->getContents());
                $tidakTentu = $tidakTentu || preg_match('/\bget_banner\(\s*[^\s\'")]/', $isi);
                preg_match_all('/\bget_banner\(\s*([\'"])([\w -]+)\1\s*(?:,\s*([^\s)]+))?/', $isi, $cocok, PREG_SET_ORDER);
                foreach ($cocok as $c) {
                    $c[2] = self::kunci($c[2]);
                    $lama = $hasil[$c[2]] ?? ['jumlah' => 1, 'tempat' => []];
                    $batas = !isset($c[3]) ? 1 : (ctype_digit($c[3]) ? max(1, (int) $c[3]) : null);
                    $hasil[$c[2]] = [
                        'jumlah' => $lama['jumlah'] === null || $batas === null ? null : max($lama['jumlah'], $batas),
                        'tempat' => array_values(array_unique(array_filter([...$lama['tempat'], self::tempat($berkas->getRelativePathname())]))),
                    ];
                }
            }
        }
        // Nama yang didaftarkan template hanya dipakai bila posisinya dipanggil lewat variabel, sebab selain itu belum tentu tampil
        if ($tidakTentu && MenuPosition::milikSitusIni($tenant)) {
            foreach (array_filter((array) config('modules.default_category.banner', []), 'is_string') as $nama) {
                $hasil[self::kunci($nama)] ??= ['jumlah' => null, 'tempat' => []];
            }
        }
        unset($hasil['popup'], $hasil['']);
        uksort($hasil, fn ($a, $b) => [self::disamping($a), $a] <=> [self::disamping($b), $b]);

        return $hasil + ['popup' => ['jumlah' => 5, 'tempat' => []]];
    }

    private static function disamping(string $posisi): bool
    {
        return (bool) preg_match('/side|samping/', $posisi);
    }

    private static function tempat(string $berkas): ?string
    {
        $berkas = strtolower($berkas);

        return match (true) {
            (bool) preg_match('/(^|[\/_-])(sidebar|sb)\b/', $berkas), str_contains($berkas, 'sidebar') => 'kolom samping',
            (bool) preg_match('/^(home|index)\b|^home[\/_]/', $berkas) => 'halaman depan',
            (bool) preg_match('/(^|\/)header\b/', $berkas) => 'bagian atas semua halaman',
            (bool) preg_match('/(^|\/)footer\b/', $berkas) => 'bagian bawah semua halaman',
            default => null,
        };
    }

    /** Kalimat singkat: di mana banner tampil dan berapa banyak. */
    public static function keterangan(string $posisi, ?array $info): string
    {
        if ($posisi === 'popup') {
            return 'Muncul di tengah layar saat halaman depan dibuka. Sampai 5 banner bergantian.';
        }
        $tempat = $info['tempat'] ?? [];
        $jumlah = $info['jumlah'] ?? null;

        return trim(($tempat ? 'Tampil di ' . implode(' dan ', $tempat) . '.' : '') . ($jumlah ? ($jumlah > 1 ? " Sampai $jumlah banner." : ' Hanya 1 banner.') : ''));
    }

    /** Saran ukuran gambar. Hanya perkiraan, karena bingkainya ditentukan template. @return array{lebar:int,teks:string} */
    public static function ukuran(string $posisi): array
    {
        return match (true) {
            $posisi === 'popup' => ['lebar' => 800, 'teks' => 'Untuk popup, cocok gambar kotak atau sedikit melebar, misalnya 1000 × 800 piksel.'],
            self::disamping($posisi) => ['lebar' => 500, 'teks' => 'Untuk kolom samping, cocok gambar kotak atau tegak, misalnya 600 × 600 piksel.'],
            (bool) preg_match('/home|slide|hero|header|beranda/', $posisi) => ['lebar' => 1200, 'teks' => 'Untuk posisi ini, cocok gambar melebar, misalnya 1600 × 600 piksel.'],
            default => ['lebar' => 800, 'teks' => 'Pakai gambar yang lebarnya minimal 800 piksel supaya tidak buram.'],
        };
    }

    /** Jumlah banner lain yang sedang tampil di tiap posisi. @return array<string,int> */
    public static function terisi(Post $banner): array
    {
        return Post::query()->whereType('banner')->whereStatus('publish')->where('id', '!=', $banner->id)
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $banner->tenant_id))
            ->with('category:id,slug')->get(['id', 'category_id'])->countBy(fn ($b) => self::milik($b))->all();
    }

    /** Nomor kategori untuk posisi ini, dibuat bila belum ada. */
    public static function kategori(string $posisi, ?int $tenant = null): int
    {
        $tenant = config('modules.multisite_enabled') ? $tenant : null;
        $ada = Category::whereType('banner')->when($tenant, fn ($q) => $q->where('tenant_id', $tenant))->orderBy('id')->get(['id', 'slug'])->first(fn ($k) => self::kunci($k->slug) === $posisi);
        if ($ada) {
            return (int) $ada->id;
        }
        $baru = (new Category())->forceFill(['type' => 'banner', 'name' => (string) str($posisi)->replace('-', ' ')->title(), 'slug' => $posisi, 'url' => 'banner/category/' . $posisi, 'status' => 'publish'] + ($tenant ? ['tenant_id' => $tenant] : []));
        $baru->save();

        return $baru->id;
    }

    /** Banner baru di suatu posisi ditaruh paling akhir. */
    public static function urutanAkhir(int $kategori): int
    {
        return min(127, 1 + (int) Post::query()->whereType('banner')->where('category_id', $kategori)->max('sort'));
    }

    /** Merapikan tujuan banner: "/kontak", alamat situs, atau null bila tidak membuka apa-apa. */
    public static function tautan(?string $isi): ?string
    {
        $isi = trim((string) $isi);
        if ($isi === '' || $isi === '#') {
            return null;
        }

        return preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+([\/?#:].*)?$/i', $isi) ? 'https://' . $isi : $isi;
    }

    public static function tautanSah(string $isi): bool
    {
        return (bool) preg_match('#^/(?![/\\\\])[^\s<>"\'\\\\]*$#', $isi)
            || (preg_match('#^https?://[^\s<>"\'\\\\]+$#i', $isi) && filter_var(preg_replace('/[^\x20-\x7e]/', 'x', $isi), FILTER_VALIDATE_URL));
    }

    /** Alasan banner belum bisa ditampilkan, atau null bila sudah lengkap. */
    public static function kurang(Post $banner): ?string
    {
        return match (true) {
            blank($banner->title) => 'Beri nama dulu',
            blank($banner->media) => 'Pilih gambarnya dulu',
            self::milik($banner) === '' => 'Pilih posisinya dulu',
            default => null,
        };
    }

    /**
     * Posisi yang dipanggil template tetapi belum ada bannernya. Diingat 5 menit supaya tidak ditanyakan ke database di tiap
     * halaman, dan dibuang begitu ada banner yang disimpan atau dihapus di situs itu.
     */
    public static function kosong(string $posisi, \Closure $ada): bool
    {
        // Data demo hanya terlihat oleh pembuatnya, jadi jawabannya tidak boleh dipakai pengunjung lain
        if (DemoMode::aktif()) {
            return !$ada();
        }
        $kunci = self::kunciKosong(config('modules.multisite_enabled') ? tenant()?->id : null);
        $daftar = Cache::get($kunci);
        $daftar = is_array($daftar) ? $daftar : [];
        if (isset($daftar[$posisi])) {
            return true;
        }
        if ($ada()) {
            return false;
        }
        if (count($daftar) < 50) {
            Cache::put($kunci, $daftar + [$posisi => 1], 300);
        }

        return true;
    }

    public static function lupakanKosong(?int $tenant): void
    {
        Cache::forget(self::kunciKosong(config('modules.multisite_enabled') ? $tenant : null));
    }

    private static function kunciKosong(?int $tenant): string
    {
        return 'banner-kosong:' . ($tenant ?: 'situs');
    }

    /** Situs lain menyimpan menu dan bannernya sendiri di cache; dibuang supaya perubahan dari website utama ikut terlihat. */
    public static function segarkanSitus(string $jenis, ?int $tenant): void
    {
        if ($tenant && !MenuPosition::milikSitusIni($tenant) && $domain = \Illuminate\Support\Facades\DB::table('tenants')->where('id', $tenant)->value('domain')) {
            Cache::forget($domain . ':' . $jenis);
        }
    }
}
