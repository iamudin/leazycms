<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;
use Leazycms\Web\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pratinjau tulisan: halaman website yang sebenarnya, dengan isi yang belum terbit atau belum disimpan.
 *
 * Isinya disimpan sebentar di cache dengan kunci acak, lalu halaman publik dibuka memakai kunci itu. Selama halaman
 * dibuat, semua penulisan ke database dibatalkan di akhir, jadi pratinjau tidak pernah mengubah data.
 */
class PostPreview
{
    public const PARAM = 'lz-pratinjau';

    private const MENIT = 30;

    /** Modul yang tulisannya punya halaman sendiri di website. */
    public static function punyaHalaman(?object $modul): bool
    {
        return $modul && !empty($modul->web->detail) && !empty($modul->public) && !empty($modul->active) && !in_array($modul->name, ['menu', 'banner'], true);
    }

    /**
     * @param  array|null  $isi  kolom yang belum disimpan (nilai mentah), ditambah _tag dan _kategori; null untuk isi yang tersimpan
     * @return string alamat halaman pratinjau
     */
    public static function buat(Post $post, ?array $isi, User $oleh): string
    {
        $slug = trim((string) ($isi['slug'] ?? $post->slug)) ?: 'pratinjau';
        $alamat = (clone $post)->setRawAttributes(['tenant_id' => $post->tenant_id, 'url' => $post->type === 'page' ? $slug : $post->type . '/' . $slug])->link;
        $kunci = Str::random(40);
        Cache::put(self::kunci($kunci), [
            'post' => $post->id, 'tipe' => $post->type, 'user' => $oleh->id, 'isi' => $isi === null ? null : self::polos($isi), 'asal' => request()->getSchemeAndHttpHost(),
            // Admin utama yang melihat tulisan tenant tidak masuk di website tenant itu, jadi kuncinya yang menjadi izin
            'lintas' => strcasecmp((string) parse_url($alamat, PHP_URL_HOST), request()->getHost()) !== 0,
        ], now()->addMinutes(self::MENIT));

        return $alamat . '?' . self::PARAM . '=' . $kunci;
    }

    /** Cache Laravel 13 tidak mengembalikan objek, sedangkan kolom seperti slug bisa berupa Stringable. */
    private static function polos(array $isi): array
    {
        return array_map(fn ($n) => match (true) {
            is_array($n) => self::polos($n),
            $n instanceof \DateTimeInterface => $n->format('Y-m-d H:i:s'),
            $n instanceof \BackedEnum => $n->value,
            is_object($n) => $n instanceof \Stringable ? (string) $n : json_encode($n),
            default => $n,
        }, $isi);
    }

    private static function kunci(string $acak): string
    {
        return 'pratinjau-tulisan:' . hash('sha256', $acak);
    }

    /** Dipanggil middleware untuk alamat yang memakai PARAM. */
    public static function layani(Request $request, \Closure $next): Response
    {
        $acak = $request->query(self::PARAM);
        $data = is_string($acak) && preg_match('/^[A-Za-z0-9]{40}$/D', $acak) ? Cache::get(self::kunci($acak)) : null;
        if (!is_array($data) || (!$data['lintas'] && (int) Auth::id() !== (int) $data['user'])) {
            return self::amankan(response(view('cms::layouts.pratinjau-habis')->render(), 410)->header('Content-Type', 'text/html'), null);
        }
        if (!$request->isMethod('GET')) {
            return self::amankan(response()->json(['message' => 'Tidak aktif di pratinjau.'], 403), $data);
        }

        $request->attributes->set('lz_pratinjau', $data);
        $request->query->set('preview_preload', 'none');
        DB::beginTransaction();
        try {
            $balasan = $next($request);
        } finally {
            DB::rollBack();
        }

        return self::amankan(self::hias($balasan), $data);
    }

    public static function aktif(): bool
    {
        return request()->attributes->has('lz_pratinjau');
    }

    /** Tulisan yang ditampilkan di halaman ini, atau null bila bukan permintaan pratinjau. */
    public static function tulisan(string $tipe): ?Post
    {
        if (!($data = request()->attributes->get('lz_pratinjau')) || $data['tipe'] !== $tipe) {
            return null;
        }
        $post = Post::withoutGlobalScope('tenant')->whereType($tipe)->find($data['post']);
        abort_if(!$post || (config('modules.multisite_enabled') && (int) $post->tenant_id !== (int) tenant()->id), 404);

        $isi = $data['isi'] ?? [];
        $post->setRawAttributes(array_merge($post->getAttributes(), array_diff_key($isi, ['_tag' => 1, '_kategori' => 1]), ['status' => 'publish']), true);
        if (blank($post->title)) {
            $post->setRawAttributes(['title' => 'Tanpa judul'] + $post->getAttributes(), true);
        }
        if (array_key_exists('_tag', $isi)) {
            $post->setRelation('tags', Tag::whereIn('id', $isi['_tag'])->get());
        }
        // Kategori yang baru diketik belum ada di database
        if (!empty($isi['_kategori'])) {
            $post->setRelation('category', (new Category())->setRawAttributes($isi['_kategori'], true));
        }

        return $post->loadMissing(['user', 'category']);
    }

    /** @return array<int, string> hal yang tidak terlihat dari tampilan halamannya */
    public static function catatan(Post $post): array
    {
        return array_values(array_filter([
            $post->redirect_to ? 'Pengunjung langsung dialihkan ke ' . Str::limit($post->redirect_to, 80) . ', jadi halaman ini tidak mereka lihat.' : null,
            $post->password ? 'Pengunjung harus memasukkan kode akses sebelum membaca.' : null,
        ]));
    }

    private static function hias(Response $balasan): Response
    {
        $isi = $balasan->getContent();
        if (is_string($isi) && str_contains((string) $balasan->headers->get('Content-Type'), 'text/html') && ($di = strripos($isi, '</body>')) !== false) {
            $balasan->setContent(substr_replace($isi, view('cms::layouts.pratinjau-tulisan')->render(), $di, 0));
        }

        return $balasan;
    }

    /** Alamat pratinjau tidak boleh tersimpan di cache atau mesin pencari, dan hanya bisa dibingkai panel yang membuatnya. */
    private static function amankan(Response $balasan, ?array $data): Response
    {
        $asal = "'self'" . ($data ? ' ' . $data['asal'] : '');
        $csp = array_filter(array_map('trim', explode(';', (string) $balasan->headers->get('Content-Security-Policy'))), fn ($r) => $r !== '' && !str_starts_with($r, 'frame-ancestors'));
        $balasan->headers->remove('X-Frame-Options');
        $balasan->headers->set('Content-Security-Policy', implode('; ', [...$csp, 'frame-ancestors ' . $asal]));
        $balasan->headers->set('Cache-Control', 'private, no-cache, no-store, must-revalidate');
        $balasan->headers->set('X-Robots-Tag', 'noindex, nofollow');
        // Kuncinya tidak ikut terkirim ke situs lain lewat gambar atau sematan
        $balasan->headers->set('Referrer-Policy', 'same-origin');

        return $balasan;
    }

    /* ---- Halaman lihat di panel ---- */

    /**
     * Isian modul dalam bentuk siap baca.
     *
     * @return array<int, array{judul: ?string, isi: array<int, array{label: string, jenis: string, nilai: string, url: ?string}>}>
     */
    public static function isian(Post $post, object $modul): array
    {
        $data = (array) ($post->data_field ?? []);
        $bagian = [['judul' => null, 'isi' => []]];
        foreach ((array) ($modul->form->custom_field ?? []) as $baris) {
            $baris = array_values((array) $baris);
            $label = (string) ($baris[0] ?? '');
            $meta = is_string($baris[1] ?? null) ? ['type' => $baris[1]] : (array) ($baris[1] ?? []);
            if (($meta['type'] ?? '') === 'break') {
                $bagian[] = ['judul' => $label, 'isi' => []];
                continue;
            }
            $bagian[array_key_last($bagian)]['isi'][] = ['label' => $label] + self::nilai($data[_us($label)] ?? null, $meta, $post);
        }

        return array_values(array_filter($bagian, fn ($b) => $b['isi']));
    }

    /** @return array{kolom: array<int, string>, baris: array<int, array<int, array{jenis: string, nilai: string, url: ?string}>>} */
    public static function berulang(Post $post, object $modul): array
    {
        $kolom = collect((array) ($modul->form->looping_data ?? []))->map(fn ($k) => array_values((array) $k))->reject(fn ($k) => ($k[0] ?? 'Sort') === 'Sort')->values();
        $baris = $kolom->isEmpty() ? collect() : collect((array) ($post->data_loop ?? []))->map(fn ($b) => (array) $b)->sortBy(fn ($b) => (int) ($b['sort'] ?? 0))->values();

        return ['kolom' => $kolom->pluck(0)->all(), 'baris' => $baris->map(fn ($b) => $kolom->map(fn ($k) => self::nilai($b[_us($k[0])] ?? null, is_string($k[1] ?? null) ? ['type' => $k[1]] : [], $post))->all())->all()];
    }

    private static function nilai(mixed $nilai, array $meta, Post $post): array
    {
        $tipe = is_string($meta['type'] ?? null) ? $meta['type'] : 'text';
        $teks = custom_field_text($nilai, $meta);
        $hasil = fn (string $jenis, string $isi, ?string $url = null) => ['jenis' => $jenis, 'nilai' => $isi, 'url' => $url];
        if ($teks === '') {
            return $hasil('kosong', '');
        }
        if ($tipe === 'file' || (is_string($nilai) && str_starts_with($nilai, '/media/'))) {
            $url = str_starts_with($teks, 'http') ? $teks : media($teks, config('modules.multisite_enabled') ? $post->tenant_domain : null)->url();
            $ext = strtolower(pathinfo((string) parse_url($teks, PHP_URL_PATH), PATHINFO_EXTENSION));

            return $url ? $hasil(in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? 'gambar' : 'berkas', $ext ? strtoupper($ext) : 'Berkas', $url) : $hasil('teks', 'Berkas tidak ditemukan');
        }
        $url = match (true) {
            $tipe === 'coordinate' && preg_match('/^-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?$/D', $teks) === 1 => 'https://www.google.com/maps?q=' . rawurlencode($teks),
            $tipe === 'email' && filter_var($teks, FILTER_VALIDATE_EMAIL) !== false => 'mailto:' . $teks,
            preg_match('~^https?://\S+$~iD', $teks) === 1 => $teks,
            in_array($tipe, ['whatsapp', 'phone'], true) => whatsapp_url($teks),
            default => null,
        };

        return $hasil($url ? 'tautan' : 'teks', $teks, $url);
    }
}
