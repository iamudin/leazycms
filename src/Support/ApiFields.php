<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Arr;
use Leazycms\Web\Models\Post;

/**
 * Data yang bisa dikirim API untuk satu modul. Hanya yang tertulis di sini yang bisa keluar, jadi kolom internal
 * seperti kata sandi tulisan tidak pernah ikut. Titik pada nama kunci berarti bertingkat: data_field.harga.
 */
class ApiFields
{
    /** Isian yang umumnya data pribadi atau rahasia: tidak dikirim sampai pengelola memilihnya sendiri. */
    private const PRIBADI = '/(^|_)(nik|nip|nisn|no_?kk|kk|ktp|npwp|bpjs|passport|paspor|password|sandi|pin|token|secret|api_?key|rekening|tanggal_lahir|tgl_lahir|ibu_kandung)(_|$)/';

    /** @return array<string, array{label: string, kunci: string, grup: string, awal: bool, pribadi: bool}> */
    public static function katalog(object $modul): array
    {
        $form = $modul->form ?? (object) [];
        $daftar = [];
        $tambah = function (string $id, string $label, string $grup, bool $awal = true, ?string $kunci = null, bool $pribadi = false) use (&$daftar) {
            $daftar[$id] = ['label' => $label, 'kunci' => $kunci ?? $id, 'grup' => $grup, 'awal' => $awal && !$pribadi, 'pribadi' => $pribadi];
        };

        $tambah('id', 'Nomor ID', 'Utama');
        $tambah('title', self::teks($modul->datatable->data_title ?? null) ?: 'Judul', 'Utama');
        $tambah('slug', 'Nama di alamat', 'Utama');
        $tambah('link', 'Alamat lengkap', 'Utama');
        $tambah('url', 'Alamat tanpa domain', 'Utama');
        $tambah('description', 'Ringkasan', 'Utama');
        if (!empty($form->editor)) {
            $tambah('short_content', 'Cuplikan isi (20 kata pertama)', 'Utama');
            $tambah('content', 'Isi lengkap', 'Utama');
        }
        $tambah('created_at', 'Waktu dibuat', 'Utama');
        $tambah('updated_at', 'Waktu diubah', 'Utama');

        $tambah('thumbnail', 'Alamat gambar', 'Gambar', !empty($form->thumbnail));
        $tambah('media', 'Alamat gambar tanpa domain', 'Gambar', !empty($form->thumbnail));
        $tambah('media_description', 'Keterangan gambar', 'Gambar', false);

        if (!empty($form->category)) {
            $tambah('category', 'Kategori', 'Pengelompokan');
        }
        if (!empty($form->tag)) {
            $tambah('tags', 'Tag', 'Pengelompokan');
        }
        $induk = is_array($form->post_parent ?? null) ? $form->post_parent : null;
        if ($induk) {
            $tambah('parent', self::teks($induk[0] ?? null) ?: 'Induk', 'Pengelompokan');
        }

        foreach (custom_field_without_break(is_array($form->custom_field ?? null) ? $form->custom_field : []) as $isian) {
            $nama = self::teks($isian[0] ?? null);
            $kunci = _us($nama);
            if ($kunci !== '') {
                $tambah('f:' . $kunci, $nama, 'Isian khusus', true, 'data_field.' . $kunci, preg_match(self::PRIBADI, $kunci) === 1);
            }
        }
        if (!empty($form->looping_data)) {
            $rahasia = collect($form->looping_data)->contains(fn ($k) => preg_match(self::PRIBADI, _us(self::teks($k[0] ?? null))) === 1);
            $tambah('data_loop', self::teks($form->looping_name ?? null) ?: 'Data berulang', 'Isian khusus', true, null, $rahasia);
        }

        $tambah('user', 'Penulis', 'Lainnya');
        $tambah('visited', 'Jumlah dilihat', 'Lainnya', false);
        $tambah('pinned', 'Disematkan', 'Lainnya', false);
        $tambah('sort', 'Nomor urut', 'Lainnya', false);
        if (config('modules.multisite_enabled') && is_main_domain()) {
            $tambah('tenant', 'Website asal', 'Lainnya');
        }

        return $daftar;
    }

    private static function teks($nilai): string
    {
        return is_string($nilai) ? trim(strip_tags($nilai)) : '';
    }

    /** Daftar memakai cuplikan karena isi lengkap banyak tulisan sekaligus terlalu berat; detail sebaliknya. */
    public static function awal(string $id, array $isian, bool $detail): bool
    {
        return $isian['awal'] && $id !== ($detail ? 'short_content' : 'content');
    }

    /** @return array<string, string> isian => nama kunci, untuk modul yang belum diatur */
    public static function bawaan(object $modul, bool $detail): array
    {
        return collect(self::katalog($modul))->filter(fn ($i, $id) => self::awal((string) $id, $i, $detail))->map(fn ($i) => $i['kunci'])->all();
    }

    /** Isi lengkap hanya dibaca dari basis data bila dikirim, atau bila cuplikannya belum tersimpan. */
    public static function ambilKolom($query, array $kolom)
    {
        $query->selectedColumn();
        if (isset($kolom['content'])) {
            $query->addSelect('content');
        } elseif (isset($kolom['short_content'])) {
            $query->selectRaw("case when short_content is null or short_content = '' then content end as content");
        }

        return $query;
    }

    /** Relasi yang perlu diambil sekaligus, supaya tidak ditanyakan satu per satu ke basis data. */
    public static function relasi(array $kolom): array
    {
        return array_values(array_intersect_key([
            'category' => 'category', 'tags' => 'tags', 'user' => 'user', 'parent' => 'parent:id,title,url',
        ], $kolom));
    }

    /** @param array<string, string> $kolom isian => nama kunci */
    public static function susun(Post $post, array $kolom): array
    {
        $hasil = [];
        foreach ($kolom as $isian => $kunci) {
            Arr::set($hasil, $kunci, self::nilai($post, (string) $isian));
        }

        return $hasil;
    }

    public static function nilai(Post $post, string $isian)
    {
        if (str_starts_with($isian, 'f:')) {
            $data = is_array($post->data_field) ? $post->data_field : [];

            return self::utuh($data[substr($isian, 2)] ?? null, $post);
        }

        return match ($isian) {
            'id' => (int) $post->id,
            'title', 'slug', 'url', 'description', 'media_description' => $post->getRawOriginal($isian),
            'link' => $post->link,
            // Tulisan lama atau hasil impor belum tentu punya cuplikan tersimpan
            'short_content' => $post->getRawOriginal('short_content') ?: (short_content((string) $post->getRawOriginal('content')) ?: null),
            'content' => self::isi((string) $post->getRawOriginal('content'), $post),
            'created_at', 'updated_at' => $post->$isian?->toJSON(),
            'media' => $post->media ?: null,
            'thumbnail' => $post->media ? self::utuh($post->media, $post) : null,
            'category' => $post->category ? ['id' => (int) $post->category->id, 'name' => $post->category->name, 'url' => $post->category->url, 'slug' => $post->category->slug] : null,
            'tags' => $post->tags->pluck('name')->values()->all(),
            'parent' => $post->parent ? ['id' => (int) $post->parent->id, 'title' => $post->parent->title, 'url' => $post->parent->url] : null,
            'data_loop' => self::utuh(is_array($post->data_loop) ? array_values($post->data_loop) : [], $post),
            'user' => $post->user ? ['id' => (int) $post->user->id, 'name' => $post->user->name, 'url' => $post->user->url] : null,
            'visited', 'sort' => (int) $post->$isian,
            'pinned' => $post->pinned === 'Y',
            'tenant' => $post->tenant ? ['id' => (int) $post->tenant->id, 'domain' => $post->tenant->domain] : null,
            default => null,
        };
    }

    /** Domain website pemilik tulisan, tanpa garis miring di akhir. */
    private static function asal(Post $post): string
    {
        $u = parse_url($post->link);

        return ($u['scheme'] ?? 'https') . '://' . ($u['host'] ?? request()->getHost()) . (isset($u['port']) ? ':' . $u['port'] : '');
    }

    /** Alamat berkas dilengkapi domain, supaya bisa langsung dibuka dari aplikasi lain. */
    private static function utuh($nilai, Post $post)
    {
        if (is_array($nilai)) {
            return array_map(fn ($n) => self::utuh($n, $post), $nilai);
        }

        return is_string($nilai) && preg_match('#^/(media|storage)/#', $nilai) ? self::asal($post) . $nilai : $nilai;
    }

    private static function isi(string $html, Post $post): string
    {
        return (string) preg_replace('#(\s(?:src|href|poster)\s*=\s*["\'])/(?!/)#i', '${1}' . self::asal($post) . '/', $html);
    }
}
