<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Str;
use Leazycms\Web\Models\Post;

/** Isi daftar modul untuk dicetak, dijadikan PDF, atau Excel. Kolom dan nilainya sama untuk ketiganya. */
class PostListPrint
{
    /** Jumlah data terbanyak sekali jalan. PDF dirakit di server, jadi paling kecil; "pdf_gambar" bila memuat foto. */
    public const BATAS = ['cetak' => 5000, 'pdf' => 500, 'pdf_gambar' => 150, 'excel' => 20000];

    /**
     * Kolom yang bisa dipilih selain nomor dan judul, urut seperti di cetakan. "bawaan" = ikut tanpa dipilih.
     *
     * @param bool $rinci boleh membuka isian lengkap; tanpa itu hanya kolom yang memang tampil di daftar
     * @return array<string, array{nama: string, bawaan: bool, meta: array}>
     */
    public static function kolom(object $modul, bool $rinci): array
    {
        $form = $modul->form;
        $tabel = $modul->datatable;
        $kolom = [];
        $tambah = function (string $kunci, string $nama, bool $bawaan, array $meta = []) use (&$kolom) {
            $kolom[$kunci] ??= ['nama' => $nama, 'bawaan' => $bawaan, 'meta' => $meta];
        };
        if (!empty($form->thumbnail)) {
            $tambah('gambar', 'Gambar', true);
        }
        if (is_string($form->post_parent[0] ?? null)) {
            $tambah('induk', $form->post_parent[0], true);
        }
        if (!empty($form->category)) {
            $tambah('kategori', 'Kategori', true);
        }
        if (!empty($form->tag)) {
            $tambah('tag', 'Tag', false);
        }
        foreach ((array) ($tabel->child_count ?? []) as $anak) {
            $tambah('jumlah:' . Str::lower($anak), Str::headline(str_replace('-', ' ', $anak)), true);
        }

        $isian = [];
        foreach ((array) ($form->custom_field ?? []) as $baris) {
            $baris = array_values((array) $baris);
            $meta = is_string($baris[1] ?? null) ? ['type' => $baris[1]] : json_decode(json_encode($baris[1] ?? []), true);
            if (($meta['type'] ?? '') !== 'break' && ($baris[0] ?? '') !== '') {
                $isian[_us($baris[0])] = [(string) $baris[0], (array) $meta];
            }
        }
        foreach ((array) ($tabel->custom_column ?? []) as $nama) {
            if (is_string($nama) && $nama !== '') {
                $tambah('isi:' . _us($nama), $nama, true, $isian[_us($nama)][1] ?? []);
            }
        }
        if ($rinci) {
            foreach ($isian as $kunci => [$nama, $meta]) {
                $tambah('isi:' . $kunci, $nama, false, $meta);
            }
        }
        foreach (get_module_summary_columns($modul) as $kunci => $atur) {
            if (isset($kolom['isi:' . $kunci])) {
                $uang = ($atur['type'] ?? '') === 'currency' || ($kolom['isi:' . $kunci]['meta']['type'] ?? '') === 'currency';
                $kolom['isi:' . $kunci]['jumlah'] = $atur['prefix'] ?? ($uang ? 'Rp ' : '');
            }
        }

        if (config('modules.multisite_enabled') && is_main_domain()) {
            $tambah('website', 'Website', true);
        }
        $waktu = !isset($tabel->timestamps) || $tabel->timestamps;
        $tambah('penulis', 'Penulis', false);
        $tambah('dibuat', 'Dibuat', $waktu);
        $tambah('diubah', 'Diubah', false);
        if (!empty($modul->web->detail)) {
            $tambah('dilihat', 'Dilihat', false);
        }
        $tambah('status', 'Status', true);

        return $kolom;
    }

    /**
     * Nilai per baris dengan kunci "judul" dan kunci kolom, diambil bertahap.
     *
     * @param bool $mentah angka dan waktu tidak dijadikan teks (untuk Excel)
     */
    public static function baris($kueri, array $kolom, bool $mentah = false): \Generator
    {
        $anak = array_map(fn ($k) => substr($k, 7), array_values(array_filter(array_keys($kolom), fn ($k) => str_starts_with($k, 'jumlah:'))));
        for ($halaman = 1; ; $halaman++) {
            $data = (clone $kueri)->with(['user:id,name', 'category:id,name', 'tags:id,name', 'parent:id,title'])->forPage($halaman, 500)->get();
            $jumlah = $anak && $data->isNotEmpty()
                ? Post::whereIn('parent_id', $data->modelKeys())->whereIn('type', $anak)->toBase()->selectRaw('parent_id, type, count(*) as n')->groupBy('parent_id', 'type')->get()->groupBy('parent_id')->map(fn ($g) => $g->pluck('n', 'type'))
                : collect();
            foreach ($data as $p) {
                $isi = ['judul' => self::bersih($p->title) ?: ($mentah ? '' : 'Tanpa judul')];
                foreach ($kolom as $kunci => $k) {
                    $isi[$kunci] = match (true) {
                        $kunci === 'gambar' => str_contains((string) $p->thumbnail, 'noimage') ? '' : (string) $p->thumbnail,
                        $kunci === 'induk' => self::bersih($p->parent?->title),
                        $kunci === 'kategori' => self::bersih($p->category?->name),
                        $kunci === 'tag' => self::bersih($p->tags->pluck('name')->implode(', ')),
                        $kunci === 'website' => (string) $p->tenant?->domain,
                        $kunci === 'penulis' => self::bersih($p->user?->name),
                        $kunci === 'dibuat', $kunci === 'diubah' => self::waktu($kunci === 'dibuat' ? $p->created_at : $p->updated_at, $mentah),
                        $kunci === 'dilihat' => $mentah ? (int) $p->visited : number_format((int) $p->visited, 0, ',', '.'),
                        $kunci === 'status' => $p->trashed() ? 'Sampah' : ($p->status === 'publish' ? 'Terbit' : 'Draf'),
                        str_starts_with($kunci, 'jumlah:') => (int) ($jumlah[$p->id][substr($kunci, 7)] ?? 0),
                        default => self::isian(((array) $p->data_field)[substr($kunci, 4)] ?? null, $k, $mentah),
                    };
                }
                yield $isi;
            }
            if ($data->count() < 500) {
                return;
            }
        }
    }

    /** Jumlah seluruh data untuk kolom ringkasan, atau kosong bila modulnya tidak punya. */
    public static function total($kueri, array $kolom): array
    {
        $total = array_map(fn () => 0.0, array_filter($kolom, fn ($k) => isset($k['jumlah'])));
        if ($total) {
            foreach ((clone $kueri)->reorder()->toBase()->select('data_field')->cursor() as $b) {
                $data = json_decode((string) $b->data_field, true) ?: [];
                foreach ($total as $kunci => $_) {
                    $total[$kunci] += parse_currency_number($data[substr($kunci, 4)] ?? null);
                }
            }
        }

        return $total;
    }

    public static function angka(float $nilai, string $awalan): string
    {
        return ($nilai < 0 ? '-' : '') . $awalan . number_format(abs($nilai), 0, ',', '.');
    }

    private static function isian(mixed $nilai, array $k, bool $mentah): string|float
    {
        if (is_string($nilai) && str_starts_with(trim($nilai), '[')) {
            $nilai = json_decode($nilai, true) ?? $nilai;
        }
        if ($nilai === null || $nilai === '' || $nilai === []) {
            return '';
        }
        if (isset($k['jumlah']) && is_scalar($nilai)) {
            $angka = parse_currency_number($nilai);

            return $mentah ? $angka : self::angka($angka, $k['jumlah']);
        }
        if (is_string($nilai) && str_starts_with($nilai, '/media/')) {
            // Nama berkasnya acak, jadi cukup ditandai
            $ext = strtoupper(pathinfo($nilai, PATHINFO_EXTENSION));

            return 'Terlampir' . ($ext ? " ($ext)" : '');
        }
        $teks = self::bersih(custom_field_text($nilai, $k['meta']));

        // Baris tabel tidak bisa dipecah antarhalaman, jadi teks panjang dipendekkan di cetakan
        return $mentah ? $teks : Str::limit($teks, 300);
    }

    private static function waktu($waktu, bool $mentah)
    {
        return $mentah ? $waktu : (string) $waktu?->format('d/m/Y H:i');
    }

    private static function bersih(mixed $teks): string
    {
        return trim(html_entity_decode(strip_tags((string) utf8_clean((string) $teks)), ENT_QUOTES, 'UTF-8'));
    }
}
