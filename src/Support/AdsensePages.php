<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Halaman yang harus ada sebelum iklan Google AdSense boleh dinyalakan. Halamannya dikenali dari alamat atau judulnya,
 * atau dipilih sendiri di panel. Draf buatan CMS diisi dari Identitas Website; yang kosong ditandai supaya diisi dulu.
 */
class AdsensePages
{
    /** Pilihan pengguna: {"kontak": 12, "tautan": false} */
    private const OPSI = 'adsense_wajib';

    /** Bagian draf yang belum diisi; selama masih ada, halamannya belum dianggap siap. */
    private const KOSONG = '[Isi ';

    /** Halaman kontak wajar bila hanya berisi alamat dan nomor. */
    private const HURUF_MINIMAL = 150;
    private const HURUF_KONTAK = 30;

    /** [judul, keterangan, wajib, alamat yang dikenali; yang pertama dipakai untuk draf baru] */
    public const DAFTAR = [
        'tentang' => ['Tentang Kami', 'Siapa pemilik website ini dan apa isinya', true, ['tentang-kami', 'tentang', 'about-us', 'about', 'profil', 'profil-kami', 'tentang-saya', 'tentang-website']],
        'kontak' => ['Kontak', 'Cara pengunjung menghubungi Anda', true, ['kontak', 'hubungi-kami', 'kontak-kami', 'contact', 'contact-us']],
        'privasi' => ['Kebijakan Privasi', 'Data pengunjung yang dikumpulkan, termasuk oleh iklan Google', true, ['kebijakan-privasi', 'privacy-policy', 'privasi', 'kebijakan-privasi-website']],
        'disclaimer' => ['Disclaimer', 'Batas tanggung jawab atas isi website', true, ['disclaimer', 'penafian', 'sanggahan']],
        'syarat' => ['Syarat dan Ketentuan', 'Aturan memakai website', false, ['syarat-dan-ketentuan', 'syarat-ketentuan', 'terms-and-conditions', 'terms-of-service', 'ketentuan-layanan']],
    ];

    /* ---------- Keadaan ---------- */

    /** @return array<string, array{judul:string,ket:string,wajib:bool,post:?Post,keadaan:string}> */
    public static function daftar(): array
    {
        $post = self::cari();
        $hasil = [];
        foreach (self::DAFTAR as $kunci => [$judul, $ket, $wajib]) {
            $hasil[$kunci] = ['judul' => $judul, 'ket' => $ket, 'wajib' => $wajib, 'post' => $post[$kunci] ?? null, 'keadaan' => self::keadaan($post[$kunci] ?? null, $kunci === 'kontak' ? self::HURUF_KONTAK : self::HURUF_MINIMAL)];
        }

        return $hasil;
    }

    /** Judul halaman wajib yang belum siap. Kosong berarti iklan boleh dinyalakan. */
    public static function kurang(?array $daftar = null): array
    {
        return array_column(array_filter($daftar ?? self::daftar(), fn ($h) => $h['wajib'] && $h['keadaan'] !== 'siap'), 'judul');
    }

    private static function keadaan(?Post $post, int $minimal): string
    {
        return match (true) {
            !$post => 'belum',
            str_contains((string) $post->content, self::KOSONG) => 'isian',
            !self::tampilanTemplate($post) && mb_strlen(self::teks($post)) < $minimal => 'pendek',
            filled($post->password) || filled($post->redirect_to) => 'tertutup',
            $post->status !== 'publish' => 'draf',
            default => 'siap',
        };
    }

    private static function teks(Post $post): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $post->content))));
    }

    /** Halaman yang isinya ditulis di template, jadi isi tulisannya memang boleh kosong. */
    private static function tampilanTemplate(Post $post): bool
    {
        return filled($post->slug) && View::exists('template.' . template() . '.page.' . $post->slug);
    }

    private static function kueri()
    {
        return Post::query()->where('posts.type', 'page')->whereNotNull('posts.title')
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('posts.tenant_id', tenant()->id));
    }

    /** @return array<string, Post> */
    private static function cari(): array
    {
        $pilihan = self::pilihan();
        $alamat = array_merge(...array_column(self::DAFTAR, 3));
        $judul = array_map(fn ($a) => str_replace('-', ' ', $a), $alamat);
        $semua = self::kueri()->where(fn ($q) => $q->whereIn('posts.id', array_filter($pilihan, 'is_int'))->orWhereIn('posts.slug', $alamat)->orWhereIn('posts.title', $judul))
            ->get(['id', 'title', 'slug', 'url', 'type', 'status', 'content', 'password', 'redirect_to', 'user_id', 'updated_at'] + (config('modules.multisite_enabled') ? [99 => 'tenant_id'] : []));
        $hasil = [];
        foreach (self::DAFTAR as $kunci => [, , , $dikenali]) {
            $cocok = $semua->filter(fn ($p) => in_array($p->slug, $dikenali, true) || in_array(Str::slug($p->title), $dikenali, true));
            $post = $semua->firstWhere('id', $pilihan[$kunci] ?? 0)
                ?? $cocok->sortBy(fn ($p) => [$p->status === 'publish' ? 0 : 1, array_search($p->slug, $dikenali, true) === false ? 99 : array_search($p->slug, $dikenali, true)])->first();
            if ($post) {
                $hasil[$kunci] = $post;
            }
        }

        return $hasil;
    }

    private static function pilihan(): array
    {
        $isi = json_decode((string) SiteOption::baca(self::OPSI), true);

        return is_array($isi) ? $isi : [];
    }

    private static function simpanPilihan(array $isi): void
    {
        SiteOption::tulis(self::OPSI, json_encode($isi + self::pilihan()));
        self::lupakan(config('modules.multisite_enabled') ? (int) tenant()->id : null);
    }

    /** Halaman lain milik website ini yang bisa dipilih, selain yang sudah terpakai di daftar. */
    public static function bisaDipilih(array $daftar)
    {
        return self::kueri()->whereNotIn('posts.id', array_filter(array_map(fn ($h) => $h['post']?->id, array_values($daftar))))->where('posts.title', '!=', '')->orderBy('posts.title')->limit(300)->get(['id', 'title', 'status', 'type'] + (config('modules.multisite_enabled') ? [99 => 'tenant_id'] : []));
    }

    /** Menu Halaman bisa dimatikan oleh admin utama untuk satu tenant. */
    public static function modulMati(): bool
    {
        $mati = config('modules.multisite_enabled') && app()->has('tenant') ? tenant()->modules : [];
        $mati = is_string($mati) ? json_decode($mati, true) : $mati;

        return !get_module('page') || in_array('page', (array) $mati, true);
    }

    /* ---------- Tindakan di panel ---------- */

    public static function pilih(string $kunci, int $id): bool
    {
        if (!self::kueri()->whereKey($id)->exists()) {
            return false;
        }
        self::simpanPilihan([$kunci => $id]);

        return true;
    }

    /** Buat draf untuk halaman yang belum ada. Tidak pernah menimpa halaman yang sudah dibuat. */
    public static function buat(array $kunci, User $oleh): int
    {
        $jumlah = 0;
        foreach (array_diff_key(array_intersect_key(self::DAFTAR, array_flip($kunci)), self::cari()) as $k => [$judul, , , $alamat]) {
            $slug = self::alamatBebas($alamat);
            $post = $oleh->posts()->create([
                'type' => 'page', 'title' => $judul, 'slug' => $slug, 'url' => $slug, 'status' => 'draft', 'shortcut' => Str::random(6),
                'content' => self::naskah($k), 'description' => $judul . ' ' . self::nama() . '.',
            ]);
            self::simpanPilihan([$k => (int) $post->id]);
            $jumlah++;
        }

        return $jumlah;
    }

    /** Alamat yang belum dipakai halaman, modul, atau rute lain, supaya halamannya benar-benar bisa dibuka. */
    private static function alamatBebas(array $alamat): string
    {
        foreach ($alamat as $slug) {
            $rute = strlen($slug) >= 5 ? rescue(fn () => app('router')->getRoutes()->match(Request::create(url($slug))), null, false) : null;
            if ($rute && $rute->uri() === '{slug}' && !self::kueri()->withTrashed()->where('posts.slug', $slug)->exists()) {
                return $slug;
            }
        }

        return $alamat[0] . '-' . Str::lower(Str::random(4));
    }

    /** @return ?string pesan bila belum bisa diterbitkan */
    public static function terbitkan(string $kunci): ?string
    {
        $isi = self::daftar()[$kunci];
        if ($isi['keadaan'] !== 'draf') {
            return $isi['keadaan'] === 'siap' ? null : 'Lengkapi dulu isi halaman ' . $isi['judul'] . '.';
        }
        $post = Post::findOrFail($isi['post']->id);
        $post->status = 'publish';
        if ($larangan = ContentGuard::cegah(clone $post)) {
            return $larangan;
        }
        $post->save();

        return ContentGuard::pesanTahan($post);
    }

    /* ---------- Tautan di bagian bawah website ---------- */

    public static function tautanAktif(): bool
    {
        return self::pilihan()['tautan'] ?? true;
    }

    public static function aturTautan(bool $aktif): void
    {
        if ($aktif !== self::tautanAktif()) {
            self::simpanPilihan(['tautan' => $aktif]);
        }
    }

    private static function kunciSimpanan(?int $tenant): string
    {
        return 'halaman_wajib_iklan:' . ($tenant ?: 0);
    }

    public static function lupakan(?int $tenant): void
    {
        Cache::forget(self::kunciSimpanan($tenant));
    }

    /** Tautan ke halaman yang belum ditautkan oleh template atau menunya. Google dan pengunjung harus bisa menemukannya. */
    public static function pasang(string $html, Response $balasan): string
    {
        if ($balasan->getStatusCode() !== 200 || str_contains($html, 'error-code') || !Adsense::punyaSendiri() || !Adsense::setelan()['id'] || !self::tautanAktif()) {
            return $html;
        }
        $tautan = Cache::remember(self::kunciSimpanan(config('modules.multisite_enabled') ? (int) tenant()->id : null), 600, fn () => array_values(array_map(
            fn ($h) => [$h['post']->title, $h['post']->slug],
            array_filter(self::daftar(), fn ($h) => $h['keadaan'] === 'siap')
        )));
        $belum = array_filter($tautan, fn ($t) => !preg_match('~href=["\']?(?:https?://' . preg_quote(request()->getHttpHost(), '~') . ')?/?' . preg_quote($t[1], '~') . '/?["\'?#\s>]~i', $html));
        if (!$belum) {
            return $html;
        }
        $di = strripos($html, '</footer>');
        $di = $di === false ? strripos($html, '</body>') : $di;

        return $di === false ? $html : substr_replace($html, view('cms::layouts.tautan_wajib', ['tautan' => $belum])->render(), $di, 0);
    }

    /* ---------- Naskah draf ---------- */

    /** Identitas Website yang sebaiknya diisi dulu, supaya draf yang dibuat langsung lengkap. */
    public static function identitasKosong(): array
    {
        return array_keys(array_filter(['nama organisasi' => 'nama_organisasi', 'email' => 'email', 'keterangan' => 'keterangan_organisasi'], fn ($n) => blank(SiteOption::baca($n))));
    }

    private static function nama(): string
    {
        return trim((string) (SiteOption::baca('nama_organisasi') ?: SiteOption::baca('site_title'))) ?: Adsense::domain();
    }

    private static function naskah(string $kunci): string
    {
        // Isian yang disimpan sebagai daftar tidak bisa ditulis apa adanya
        $baca = fn (string $n) => preg_match('/^\s*[\[{]/', $isi = strip_tags((string) SiteOption::baca($n))) ? '' : trim($isi);
        $email = $baca('email');
        $kontak = array_filter([
            'Email' => $email, 'Telepon' => $baca('telepon'), 'WhatsApp' => $baca('whatsapp'), 'Alamat' => $baca('alamat'), 'Jam kerja' => $baca('jam_kerja_organisasi'),
        ]);

        return view('cms::backend.iklan.naskah', [
            'kunci' => $kunci, 'nama' => self::nama(), 'domain' => Adsense::domain(), 'email' => $email, 'kontak' => $kontak,
            'tentang' => $baca('keterangan_organisasi'), 'tanggal' => now()->locale('id')->translatedFormat('j F Y'),
        ])->render();
    }
}
