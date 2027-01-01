<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Post;
use Symfony\Component\HttpFoundation\Response;

/**
 * Banner milik domain utama yang tampil otomatis di website tenant. Letaknya ditentukan CMS, jadi template tidak perlu diubah.
 * Disimpan di opsi induk "master_ads"; bentuk lamanya (satu kategori, tanpa jadwal) tetap terbaca.
 */
class PlatformAds
{
    /** Kunci => [nama, penjelasan, ukuran yang pas]. Tiga di antaranya nama lama, supaya iklan yang ada tidak berubah. */
    public const POSISI = [
        'in_article' => ['Di tengah tulisan', 'Setelah beberapa paragraf pertama', '728 × 90 atau 970 × 250'],
        'bawah_tulisan' => ['Di bawah tulisan', 'Setelah isi tulisan, sebelum komentar', '728 × 90 atau 970 × 250'],
        'in_feed' => ['Di antara daftar', 'Di sela kartu berita, kategori, dan pencarian', '970 × 250'],
        'sebelum_footer' => ['Di atas footer', 'Di bagian bawah semua halaman, termasuk beranda', '970 × 250'],
        'widget_calendar' => ['Kalender arsip', 'Di bawah widget kalender, bila template memakainya', '300 × 250'],
    ];

    public const MAKS = 50;

    private const TENGAH = '<!--cms:tengah-tulisan-->';

    /* ---------- Penyimpanan ---------- */

    private static function induk(string $nama): mixed
    {
        return app()->bound('default.options') ? (app('default.options')[$nama] ?? null) : null;
    }

    /** @return array<string,array> semua iklan menurut ID */
    public static function semua(): array
    {
        $isi = self::induk('master_ads');
        $isi = is_string($isi) ? json_decode($isi, true) : $isi;
        $hasil = [];
        foreach (is_array($isi) ? array_values($isi) : [] as $n => $a) {
            if (is_array($a) && filled($a['image'] ?? null)) {
                $a = self::rapikan($a, $n);
                $hasil[$a['id']] = $a;
            }
        }

        return $hasil;
    }

    private static function rapikan(array $a, int $n = 0): array
    {
        $lama = $a['category'] ?? 'in_article';
        $posisi = $a['posisi'] ?? ($lama === 'all' ? ['in_article', 'in_feed', 'widget_calendar'] : [$lama]);

        return [
            'id' => (string) ($a['id'] ?? 'l' . substr(md5($n . json_encode($a)), 0, 9)),
            'title' => (string) ($a['title'] ?? ''),
            'image' => (string) $a['image'],
            'lebar' => (int) ($a['lebar'] ?? 0),
            'tinggi' => (int) ($a['tinggi'] ?? 0),
            'link' => self::tautan($a['link'] ?? ''),
            'posisi' => array_values(array_intersect(array_keys(self::POSISI), (array) $posisi)),
            'status' => in_array($a['status'] ?? 0, [1, '1', true, 'true', 'on', 'active'], true) ? 1 : 0,
            'mulai' => $a['mulai'] ?? null,
            'selesai' => $a['selesai'] ?? null,
            'untuk' => in_array($a['untuk'] ?? '', ['kategori', 'website'], true) ? $a['untuk'] : 'semua',
            'kategori' => SiteCategory::chosen((array) ($a['kategori'] ?? [])),
            'website' => array_values(array_map('intval', (array) ($a['website'] ?? []))),
        ];
    }

    /** Hanya alamat web biasa; "#" lama dan "javascript:" dianggap tanpa tujuan. */
    private static function tautan(mixed $alamat): string
    {
        return is_string($alamat) && preg_match('#^https?://[^\s"\'<>]+$#i', $alamat) ? $alamat : '';
    }

    public static function simpanSemua(array $iklan): void
    {
        Adsense::tulisInduk('master_ads', json_encode(array_values($iklan)));
    }

    public static function simpan(array $isi, ?string $id = null): string
    {
        $semua = self::semua();
        $id ??= strtolower(Str::random(10));
        $semua[$id] = self::rapikan(['id' => $id] + $isi + ($semua[$id] ?? []));
        self::simpanSemua($semua);

        return $id;
    }

    /** @return array{paragraf:int,kartu:int} */
    public static function letak(): array
    {
        return ['paragraf' => min(10, max(1, (int) (self::induk('master_ad_paragraph') ?: 2))), 'kartu' => min(20, max(1, (int) (self::induk('master_ad_kartu') ?: 3)))];
    }

    public static function simpanLetak(int $paragraf, int $kartu): void
    {
        Adsense::tulisInduk('master_ad_paragraph', (string) $paragraf);
        Adsense::tulisInduk('master_ad_kartu', (string) $kartu);
    }

    /** tayang | mati | nanti | lewat */
    public static function keadaan(array $a): string
    {
        $kini = now()->toDateString();

        return match (true) {
            !$a['status'] => 'mati',
            $a['mulai'] && $a['mulai'] > $kini => 'nanti',
            $a['selesai'] && $a['selesai'] < $kini => 'lewat',
            default => 'tayang',
        };
    }

    public static function jadwal(array $a): string
    {
        $tulis = fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('j M Y');

        return match (true) {
            $a['mulai'] && $a['selesai'] => $tulis($a['mulai']) . ' – ' . $tulis($a['selesai']),
            (bool) $a['mulai'] => 'Mulai ' . $tulis($a['mulai']),
            (bool) $a['selesai'] => 'Sampai ' . $tulis($a['selesai']),
            default => 'Tanpa batas waktu',
        };
    }

    /** Berkas pustaka media milik domain utama, jadi dari website tenant harus dipanggil dengan alamat lengkapnya. */
    public static function gambar(array $a): string
    {
        return str_starts_with($a['image'], '/') && !str_starts_with($a['image'], '//') ? main_domain($a['image']) : $a['image'];
    }

    /* ---------- Yang tampil di website tenant ---------- */

    public static function bebas(): bool
    {
        return in_array(SiteOption::baca('bebas_iklan'), ['1', 'true', 'Y', 'y'], true);
    }

    private static function berlaku(): bool
    {
        return config('modules.multisite_enabled') && app()->has('tenant') && !is_main_domain() && !self::bebas();
    }

    /** Iklan platform hanya di tenant, iklan pesanan di website mana pun. */
    private static function adaIklan(): bool
    {
        return self::berlaku() || BannerOrders::adaTampil();
    }

    /** Satu iklan untuk posisi ini. Diacak, dan selama masih ada pilihan lain tidak mengulang yang sudah tampil di halaman yang sama. */
    public static function pilih(string $posisi): ?array
    {
        if (request()->is('pasang-banner*')) {
            return null;
        }
        // Iklan yang dipesan di website ini sendiri selalu didahulukan
        if ($sendiri = BannerOrders::milikSitus($posisi)) {
            return $sendiri;
        }
        if (!self::berlaku()) {
            return null;
        }
        $kategori = SiteCategory::split(SiteOption::baca('category'));
        $cocok = array_filter(self::semua(), fn ($a) => self::keadaan($a) === 'tayang'
            && ($posisi === 'all' || in_array($posisi, $a['posisi'], true))
            && match ($a['untuk']) {
                'kategori' => (bool) array_intersect($kategori, $a['kategori']),
                'website' => in_array((int) tenant()->id, $a['website'], true),
                default => true,
            }) + BannerOrders::jaringan($posisi);
        if (!$cocok) {
            return null;
        }
        $sudah = (array) request()->attributes->get('cms_sela', []);
        $a = $cocok[array_rand(array_diff_key($cocok, $sudah) ?: $cocok)];
        request()->attributes->set('cms_sela', $sudah + [$a['id'] => true]);

        return $a;
    }

    /** Dipakai juga oleh template lewat render_master_ad(). Posisi yang dipasang template tidak dipasang lagi oleh CMS. */
    public static function html(string $posisi, string $kelas = ''): string
    {
        if (!($a = self::pilih($posisi))) {
            return '';
        }
        request()->attributes->set('cms_sela_' . $posisi, true);

        return view('cms::layouts.sela.banner', ['a' => $a, 'posisi' => $posisi, 'kelas' => $kelas, 'gambar' => self::gambar($a)])->render();
    }

    private static function sudah(string $posisi): bool
    {
        return (bool) request()->attributes->get('cms_sela_' . $posisi);
    }

    /** Tandai tempat iklan di tengah tulisan yang sedang dibuka. Iklannya sendiri baru dipasang di halaman jadi, jadi ringkasan tetap bersih. */
    public static function tandai(string $isi): string
    {
        return self::adaIklan() && ($di = self::setelahParagraf($isi, self::letak()['paragraf'])) ? substr_replace($isi, self::TENGAH, $di, 0) : $isi;
    }

    /** Akhir paragraf ke-n yang berdiri sendiri (bukan di tabel, kutipan, atau daftar) dan masih ada paragraf sesudahnya. */
    private static function setelahParagraf(string $isi, int $n): ?int
    {
        preg_match_all('#<(/?)(p|table|blockquote|ul|ol|figure|pre|details)\b[^>]*>#i', $isi, $tag, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        [$dalam, $buka, $urut, $hasil] = [0, null, 0, null];
        foreach ($tag as $t) {
            $tutup = $t[1][0] === '/';
            if (strtolower($t[2][0]) !== 'p') {
                $dalam = max(0, $dalam + ($tutup ? -1 : 1));
            } elseif (!$tutup) {
                $buka = $dalam ? null : $t[0][1];
            } elseif ($buka !== null && !$dalam) {
                $teks = substr($isi, $buka, $t[0][1] - $buka);
                $buka = null;
                if (trim(html_entity_decode(strip_tags($teks)), " \t\n\r\0\x0B\u{A0}") === '' && !preg_match('/<(img|iframe|video)\b/i', $teks)) {
                    continue;
                }
                if (++$urut > $n) {
                    return $hasil;
                }
                $hasil = $urut === $n ? $t[0][1] + strlen($t[0][0]) : $hasil;
            }
        }

        return null;
    }

    /** Pasang semua iklan ke halaman jadi. */
    public static function pasang(string $html, Response $balasan): string
    {
        if (!self::adaIklan()) {
            return $html;
        }
        if ($balasan->getStatusCode() === 200 && !str_contains($html, 'error-code')) {
            $html = rescue(fn () => self::sisipkan($html, $balasan), $html);
        }

        return str_replace(self::TENGAH, '', $html);
    }

    private static function sisipkan(string $html, Response $balasan): string
    {
        $badan = stripos($html, '<body') ?: 0;
        if (config('modules.tulisan_dibuka')) {
            $tengah = strpos($html, self::TENGAH, $badan);
            if ($tengah !== false && !self::sudah('in_article')) {
                $html = substr_replace($html, self::html('in_article'), $tengah, 0);
            }
            // Tulisan pendek tidak punya tempat di tengah, jadi iklannya pindah ke bawah tulisan
            $bawah = (self::sudah('bawah_tulisan') ? '' : self::html('bawah_tulisan')) ?: ($tengah === false && !self::sudah('in_article') ? self::html('in_article') : '');
            if ($bawah !== '') {
                $akhir = strpos($html, PageExtras::PENANDA, $badan);
                $html = substr_replace($html, $akhir !== false ? $bawah : self::selebar($bawah), $akhir !== false ? $akhir : PageExtras::sebelumFooter($html), 0);
            }
        } elseif (!request()->is('/') && !self::sudah('in_feed') && ($alamat = self::daftar($balasan)) && ($iklan = self::html('in_feed'))) {
            $html = substr_replace($html, view('cms::layouts.sela.daftar', ['iklan' => $iklan, 'alamat' => $alamat, 'kartu' => self::letak()['kartu']])->render(), PageExtras::sebelumFooter($html), 0);
        }
        if (!self::sudah('sebelum_footer') && ($iklan = self::html('sebelum_footer'))) {
            $html = substr_replace($html, self::selebar($iklan), PageExtras::sebelumFooter($html), 0);
        }

        return $html;
    }

    private static function selebar(string $iklan): string
    {
        return '<div style="box-sizing:border-box;width:100%;max-width:1100px;margin:0 auto;padding:8px 16px 24px;clear:both">' . $iklan . '</div>';
    }

    /** Alamat tulisan di daftar yang sedang dibuka, dipakai untuk menemukan kartunya di template apa pun. */
    private static function daftar(Response $balasan): array
    {
        $tampilan = $balasan->original ?? null;
        $daftar = $tampilan instanceof \Illuminate\Contracts\View\View && Adsense::halamanKini()[0] === 'daftar' ? ($tampilan->getData()['index'] ?? []) : [];

        return collect($daftar instanceof \Illuminate\Contracts\Pagination\Paginator ? $daftar->items() : $daftar)
            ->filter(fn ($p) => $p instanceof Post && filled($p->url))
            ->map(fn (Post $p) => rtrim((string) parse_url(url($p->url), PHP_URL_PATH), '/'))->filter()->unique()->values()->all();
    }
}
