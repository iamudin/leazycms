<?php

namespace Leazycms\Web\Support;

/**
 * Daftar snippet untuk editor template (admin > Tampilan > Edit Template).
 *
 * Aturan penulisan kode snippet:
 * - ${1:teks}  : bagian yang dipilih otomatis setelah disisipkan (Tab untuk pindah ke berikutnya).
 * - ${0}       : posisi akhir kursor.
 * - ${modul}   : diganti nama modul yang sedang dipilih di panel snippet.
 * - Indentasi ditulis 4 spasi; editor menyesuaikannya dengan gaya berkas yang dibuka.
 *
 * Snippet milik template didaftarkan lewat add_snippet() di modules.blade.php.
 */
class TemplateSnippets
{
    /** Modul yang punya fungsi sendiri (get_menu / get_banner), jadi tidak ditawarkan di pilihan modul. */
    private const MODULES_WITH_OWN_HELPER = ['menu', 'banner'];

    /**
     * Data editor untuk satu berkas, atau null bila berkas itu tidak memakai snippet (css/js).
     *
     * @param string $file path berkas, mis. /home.blade.php
     */
    public static function forFile(string $file): ?array
    {
        $isConfig = basename($file) === 'modules.blade.php' || str_ends_with($file, 'Controller.php');

        if (!$isConfig && !str_ends_with($file, '.blade.php')) {
            return null;
        }

        $groups = $isConfig
            ? [static::customGroups(), static::configGroup(), static::queryGroup()]
            : [
                static::customGroups(),
                static::queryGroup(),
                static::componentGroup(),
                static::siteGroup(),
                static::detailGroup(),
                static::indexGroup(),
                static::bladeGroup(),
                static::htmlGroup(),
            ];

        return [
            'language' => $isConfig ? 'php' : 'blade',
            'modules' => static::modules(),
            'groups' => static::flattenGroups($groups),
            'properties' => static::properties(),
        ];
    }

    /** Modul aktif beserta field-nya, untuk pilihan modul dan snippet field. */
    public static function modules(): array
    {
        $out = [];

        foreach (get_module() ?? [] as $module) {
            if (in_array($module->name, self::MODULES_WITH_OWN_HELPER, true)) {
                continue;
            }

            $out[] = [
                'name' => $module->name,
                'title' => (string) ($module->title ?? $module->name),
                'fields' => static::fieldList($module->form->custom_field ?? []),
                'loop' => static::fieldList($module->form->looping_data ?? []),
            ];
        }

        usort($out, fn ($a, $b) => strcasecmp($a['title'], $b['title']));

        return $out;
    }

    /** [['Link Survei', ...], ...] menjadi [['label' => 'Link Survei', 'key' => 'link_survei'], ...] */
    private static function fieldList($fields): array
    {
        $out = [];

        foreach (is_array($fields) || is_object($fields) ? (array) $fields : [] as $field) {
            $field = array_values((array) $field);
            $label = $field[0] ?? null;
            $meta = $field[1] ?? 'text';
            $type = is_object($meta) ? ($meta->type ?? 'text') : (is_string($meta) ? $meta : 'select');

            if (!is_string($label) || $label === '' || $type === 'break') {
                continue;
            }

            $out[] = ['label' => $label, 'key' => _us($label)];
        }

        return $out;
    }

    /** Snippet yang didaftarkan template/plugin lewat add_snippet(). */
    private static function customGroups(): array
    {
        $groups = [];

        foreach (config('modules.editor_snippets', []) as $title => $items) {
            $list = [];

            foreach (is_array($items) ? $items : [] as $item) {
                $item = array_values((array) $item);

                if (!is_string($item[0] ?? null) || !is_string($item[2] ?? null)) {
                    continue;
                }

                $list[] = static::item($item[0], (string) ($item[1] ?? ''), (string) ($item[3] ?? ''), $item[2]);
            }

            if ($list) {
                $groups[] = ['title' => (string) $title, 'icon' => 'fa fa-star', 'items' => $list];
            }
        }

        return ['groups' => $groups];
    }

    /** Ratakan grup tunggal dan kumpulan grup, buang yang kosong. */
    private static function flattenGroups(array $groups): array
    {
        $out = [];

        foreach ($groups as $group) {
            foreach ($group['groups'] ?? [$group] as $single) {
                if (!empty($single['items'])) {
                    $out[] = $single;
                }
            }
        }

        return $out;
    }

    /**
     * @param string      $label  nama yang tampil di panel
     * @param string      $prefix singkatan untuk Tab / Ctrl+Space
     * @param string      $note   penjelasan singkat
     * @param string      $code   kode untuk area HTML
     * @param string|null $call   pemanggilan fungsinya saja, untuk di dalam blok PHP
     */
    private static function item(string $label, string $prefix, string $note, string $code, ?string $call = null): array
    {
        return [
            'label' => $label,
            'prefix' => $prefix,
            'note' => $note,
            'code' => static::tabs($code),
            'call' => $call,
        ];
    }

    /** Indentasi 4 spasi menjadi tab, supaya tidak hilang saat HTML halaman dipadatkan. */
    private static function tabs(string $code): string
    {
        $code = str_replace("\r\n", "\n", trim($code, "\r\n"));

        return preg_replace_callback('/^(?: {4})+/m', fn ($m) => str_repeat("\t", intdiv(strlen($m[0]), 4)), $code);
    }

    private static function queryGroup(): array
    {
        return ['title' => 'Ambil Data', 'icon' => 'fa fa-database', 'items' => [
            static::item('Data terbaru', 'limit', 'Sejumlah data terbaru dari satu modul.', <<<'BLADE'
@forelse (query()->index_limit('${modul}', ${1:6}) as $row)
    <article>
        <a href="{{ $row->link }}">
            <img src="{{ $row->thumbnail }}" alt="{{ $row->title }}">
            <h3>{{ $row->title }}</h3>
        </a>
        <small>{{ $row->created_at->translatedFormat('d F Y') }}</small>
        <p>{{ str($row->short_content)->limit(120) }}</p>
    </article>
@empty
    <p>Belum ada data.</p>
@endforelse
BLADE, "query()->index_limit('\${modul}', \${1:6})"),

            static::item('Semua data + nomor halaman', 'paginate', 'Daftar lengkap yang dibagi per halaman.', <<<'BLADE'
@php
    $data = query()->index('${modul}', ${1:10});
@endphp

@forelse ($data as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@empty
    <p>Belum ada data.</p>
@endforelse

{{ $data->links() }}
BLADE, "query()->index('\${modul}', \${1:10})"),

            static::item('5 data terkini', 'recent', 'Lima data terbaru. Parameter kedua: id yang tidak ikut ditampilkan.', <<<'BLADE'
@foreach (query()->index_recent('${modul}') as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_recent('\${modul}')"),

            static::item('Paling banyak dilihat', 'popular', 'Diurutkan dari jumlah kunjungan terbanyak.', <<<'BLADE'
@foreach (query()->index_popular('${modul}', ${1:5}) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
    <small>{{ $row->visited }} kali dilihat</small>
@endforeach
BLADE, "query()->index_popular('\${modul}', \${1:5})"),

            static::item('Data yang disematkan', 'pinned', 'Hanya data bertanda sematkan. Jumlah ditulis lebih dulu.', <<<'BLADE'
@foreach (query()->index_pinned(${1:3}, '${modul}') as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_pinned(\${1:3}, '\${modul}')"),

            static::item('Lewati beberapa data awal', 'skip', 'Berguna bila data pertama sudah tampil besar di atasnya.', <<<'BLADE'
@foreach (query()->index_skip('${modul}', ${1:1}, ${2:4}) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_skip('\${modul}', \${1:1}, \${2:4})"),

            static::item('Data sesuai urutan manual', 'sort', 'Mengikuti urutan yang diatur di admin. Batas jumlah boleh dihapus.', <<<'BLADE'
@foreach (query()->index_sort('${modul}', 'asc', ${1:10}) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_sort('\${modul}', 'asc', \${1:10})"),

            static::item('Data dari satu kategori', 'bycategory', 'Isi slug kategori. Parameter ketiga: jumlah per halaman, atau false untuk semua.', <<<'BLADE'
@foreach (query()->index_by_category('${modul}', '${1:slug-kategori}', ${2:false}) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_by_category('\${modul}', '\${1:slug-kategori}', \${2:false})"),

            static::item('Daftar kategori', 'category', 'Kategori yang punya data, lengkap dengan jumlahnya.', <<<'BLADE'
<ul>
    @foreach (query()->index_category('${modul}') as $category)
        <li>
            <a href="{{ $category->link }}">{{ $category->name }}</a>
            <span>{{ $category->posts_count }}</span>
        </li>
    @endforeach
</ul>
BLADE, "query()->index_category('\${modul}')"),

            static::item('Kategori beserta isinya', 'categoryposts', 'Data dikelompokkan per kategori.', <<<'BLADE'
@foreach (query()->index_sort_by_category('${modul}') as $category)
    <h3>{{ $category->name }}</h3>
    <ul>
        @foreach ($category->posts as $row)
            <li><a href="{{ $row->link }}">{{ $row->title }}</a></li>
        @endforeach
    </ul>
@endforeach
BLADE, "query()->index_sort_by_category('\${modul}')"),

            static::item('Data dengan tag tertentu', 'bytag', 'Isi slug tag, lalu jumlah data.', <<<'BLADE'
@foreach (query()->index_by_tag('${modul}', '${1:slug-tag}', ${2:6}) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_by_tag('\${modul}', '\${1:slug-tag}', \${2:6})"),

            static::item('Daftar tag', 'tags', 'Semua tag yang dipakai di modul ini.', <<<'BLADE'
@foreach (query()->index_tags('${modul}') as $tag)
    <a href="{{ url('tags/' . $tag->slug) }}">#{{ $tag->name }}</a>
@endforeach
BLADE, "query()->index_tags('\${modul}')"),

            static::item('Data turunan (anak)', 'child', 'Data yang induknya adalah id tertentu.', <<<'BLADE'
@foreach (query()->index_child('${modul}', $detail->id) as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->index_child('\${modul}', \${1:\$detail->id})"),

            static::item('Satu data berdasarkan slug', 'detail', 'Mengambil satu data, misalnya halaman profil.', <<<'BLADE'
@if ($data = query()->detail('${modul}', '${1:slug-data}'))
    <h2>{{ $data->title }}</h2>
    {!! $data->content !!}
@endif
BLADE, "query()->detail('\${modul}', '\${1:slug-data}')"),

            static::item('Saring menurut isi field', 'filter', 'Hanya data yang nilai field-nya sama persis.', <<<'BLADE'
@foreach (query()->onType('${modul}')->withTenant()->published()->fieldFilter(['${1:nama_field}' => '${2:nilai}'])->latest()->get() as $row)
    <a href="{{ $row->link }}">{{ $row->title }}</a>
@endforeach
BLADE, "query()->onType('\${modul}')->withTenant()->published()->fieldFilter(['\${1:nama_field}' => '\${2:nilai}'])->latest()->get()"),

            static::item('Jumlah data', 'count', 'Menghitung data yang sudah terbit.', <<<'BLADE'
<strong>{{ query()->count('${modul}') }}</strong>
BLADE, "query()->count('\${modul}')"),

            static::item('Arsip per tahun dan bulan', 'archive', 'Daftar arsip siap pakai.', <<<'BLADE'
{{ query()->archive('${modul}') }}
BLADE, "query()->archive('\${modul}')"),
        ]];
    }

    private static function componentGroup(): array
    {
        return ['title' => 'Menu, Banner & Komponen', 'icon' => 'fa fa-cubes', 'items' => [
            static::item('Menu navigasi', 'menu', 'Menu beserta submenu-nya. Isi slug menu, misalnya header.', <<<'BLADE'
<ul>
    @foreach (get_menu('${1:header}') as $menu)
        <li>
            <a href="{{ $menu->url }}">{{ $menu->name }}</a>
            @if (!empty($menu->sub))
                <ul>
                    @foreach ($menu->sub as $sub)
                        <li><a href="{{ $sub->url }}">{{ $sub->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </li>
    @endforeach
</ul>
BLADE, "get_menu('\${1:header}')"),

            static::item('Satu banner', 'banner', 'Banner pertama dari satu posisi. Nama posisinya langsung bisa dipilih di form banner.', <<<'BLADE'
@if ($banner = get_banner('${1:home}'))
    <a href="{{ $banner->link ?: '#' }}">
        <img src="{{ $banner->image }}" alt="{{ $banner->name }}">
    </a>
@endif
BLADE, "get_banner('\${1:home}')"),

            static::item('Beberapa banner / slider', 'slider', 'Angka kedua adalah jumlah banner.', <<<'BLADE'
@foreach (get_banner('${1:home}', ${2:5}) as $banner)
    <a href="{{ $banner->link ?: '#' }}">
        <img src="{{ $banner->image }}" alt="{{ $banner->name }}">
    </a>
@endforeach
BLADE, "get_banner('\${1:home}', \${2:5})"),

            static::item('Kerangka halaman baru', 'page', 'Header dan footer template di halaman baru.', <<<'BLADE'
{{ web_header() }}

<main>
    ${0}
</main>

{{ web_footer() }}
BLADE),

            static::item('Sisipkan potongan berkas', 'include', 'Memuat berkas lain dari template ini.', <<<'BLADE'
@include(get_view('${1:partials.nama-berkas}'))
BLADE, "get_view('\${1:partials.nama-berkas}')"),

            static::item('Alamat berkas assets', 'asset', 'Alamat gambar, CSS, atau JS di folder assets template.', <<<'BLADE'
{{ template_asset('${1:assets/img/gambar.png}') }}
BLADE, "template_asset('\${1:assets/img/gambar.png}')"),

            static::item('Form kirim data', 'form', 'Form publik dari modul yang dipilih.', <<<'BLADE'
{{ post_form('${modul}') }}
BLADE, "post_form('\${modul}')"),

            static::item('Cek status kiriman', 'tracker', 'Pengunjung mencari kiriman dengan nomornya.', <<<'BLADE'
{{ post_tracker('${modul}') }}
BLADE, "post_tracker('\${modul}')"),

            static::item('Polling', 'polling', 'Isi kata kunci polling dari menu Polling.', <<<'BLADE'
{{ polling_form('${1:kata-kunci}') }}
BLADE, "polling_form('\${1:kata-kunci}')"),

            static::item('Tombol bagikan', 'share', 'Tombol bagikan halaman ke media sosial.', <<<'BLADE'
{{ share_button() }}
BLADE, 'share_button()'),

            static::item('Kolom komentar', 'komentar', 'Hanya tampil di halaman detail yang mengizinkan komentar.', <<<'BLADE'
{{ flc_comment_form('${1:Komentar}') }}
BLADE, "flc_comment_form('\${1:Komentar}')"),

            static::item('Form pencarian', 'search', 'Mengarah ke halaman pencarian situs.', <<<'BLADE'
<form action="{{ url('search') }}" method="get" role="search">
    <input type="search" name="keyword" placeholder="${1:Cari informasi}" aria-label="Kata kunci" required>
    <button type="submit">Cari</button>
</form>
BLADE),

            static::item('Jam berjalan', 'clock', 'Hari, tanggal, dan jam yang terus berjalan.', <<<'BLADE'
<span id="jam"></span>
{{ realtime_clock('jam') }}
BLADE),

            static::item('Peta lokasi kantor', 'map', 'Memakai koordinat dari profil organisasi.', <<<'BLADE'
@if ($peta = map_by_coordinate(get_option('longitude'), get_option('latitude'), ${1:15}))
    <iframe src="{{ $peta }}" title="Peta lokasi" width="100%" height="360" style="border:0" loading="lazy"></iframe>
@endif
BLADE, "map_by_coordinate(get_option('longitude'), get_option('latitude'), \${1:15})"),
        ]];
    }

    private static function siteGroup(): array
    {
        $options = [
            'site_title' => 'Nama situs',
            'site_description' => 'Deskripsi situs',
            'logo' => 'Logo situs',
            'nama_organisasi' => 'Nama organisasi',
            'alamat' => 'Alamat',
            'telepon' => 'Telepon',
            'email' => 'Email',
            'whatsapp' => 'WhatsApp',
            'facebook' => 'Facebook',
            'instagram' => 'Instagram',
            'youtube' => 'YouTube',
            'twitter' => 'Twitter / X',
            'jam_kerja_organisasi' => 'Jam kerja',
        ];
        $items = [];

        foreach ($options as $key => $label) {
            $items[$key] = static::option($label, $key, 'Pengaturan situs / profil organisasi');
        }

        // Pengaturan yang didefinisikan template lewat add_option()
        foreach (config('modules.config.option', []) as $slug => $fields) {
            $source = $slug === 'template' ? 'Pengaturan template' : 'Pengaturan ' . str_replace('_', ' ', $slug);

            foreach (static::fieldList($fields) as $field) {
                $items[$field['key']] ??= static::option($field['label'], $field['key'], $source);
            }
        }

        array_unshift($items,
            static::item('Logo website', 'web_logo', 'Gambar logo dari Pengaturan › Umum › Logo.', '<img src="{{ web_logo() }}" alt="{{ get_option(\'site_title\') }}">', 'web_logo()'),
            static::item('Statistik pengunjung', 'visitor_stats', 'Jumlah pengunjung: online, hari ini, kemarin, bulan ini, total. Warna tulisannya ikut template.', '{{ visitor_stats() }}', 'visitor_stats()'),
            static::item('Logo dengan isi sendiri', 'web_logo_isi', 'Nama, slogan, dan gambar diganti di sini; gayanya tetap dari pengaturan. Pakai null untuk mengikuti pengaturan.', '<img src="{{ web_logo(\'${1:Nama}\', \'${2:Slogan}\', ${3:null}) }}" alt="${1:Nama}">', "web_logo('\${1:Nama}', '\${2:Slogan}', \${3:null})"),
        );

        return ['title' => 'Info & Pengaturan Situs', 'icon' => 'fa fa-sliders-h', 'items' => array_values($items)];
    }

    private static function option(string $label, string $key, string $note): array
    {
        return static::item($label, $key, $note, "{{ get_option('{$key}') }}", "get_option('{$key}')");
    }

    private static function detailGroup(): array
    {
        return ['title' => 'Halaman Detail', 'icon' => 'fa fa-file-alt', 'items' => [
            static::item('Isi halaman detail lengkap', 'detailpage', 'Judul, info, gambar, dan isi. Untuk berkas detail.blade.php.', <<<'BLADE'
<article>
    <h1>{{ $detail->title }}</h1>
    <p>
        {{ $detail->created_at->translatedFormat('d F Y') }}
        &middot; {{ $detail->user?->name }}
        &middot; {{ $detail->visited }} kali dilihat
    </p>
    <img src="{{ $detail->thumbnail }}" alt="{{ $detail->thumbnail_description ?: $detail->title }}">
    {!! $detail->content !!}
</article>
BLADE),

            static::item('Judul', 'dtitle', '', '{{ $detail->title }}', '$detail->title'),
            static::item('Isi tulisan', 'dcontent', 'Ditulis dengan {!! !!} karena isinya HTML.', '{!! $detail->content !!}', '$detail->content'),
            static::item('Gambar utama', 'dthumb', '', '<img src="{{ $detail->thumbnail }}" alt="{{ $detail->title }}">', '$detail->thumbnail'),
            static::item('Tanggal terbit', 'ddate', 'Contoh hasil: 17 Agustus 2026', "{{ \$detail->created_at->translatedFormat('d F Y') }}", "\$detail->created_at->translatedFormat('d F Y')"),
            static::item('Penulis', 'dauthor', '', '{{ $detail->user?->name }}', '$detail->user?->name'),

            static::item('Kategori', 'dcategory', '', <<<'BLADE'
@if ($detail->category)
    <a href="{{ $detail->category->link }}">{{ $detail->category->name }}</a>
@endif
BLADE, '$detail->category?->name'),

            static::item('Kata kunci', 'dkeyword', 'Setiap kata kunci mengarah ke hasil pencariannya.', '{!! keyword_search($detail->keyword) !!}', 'keyword_search($detail->keyword)'),

            static::item('Data terkait', 'related', 'Data lain di modul yang sama, tanpa data yang sedang dibuka.', <<<'BLADE'
<h2>Baca juga</h2>
<ul>
    @foreach (query()->index_recent($detail->type, $detail->id) as $row)
        <li><a href="{{ $row->link }}">{{ $row->title }}</a></li>
    @endforeach
</ul>
BLADE, 'query()->index_recent($detail->type, $detail->id)'),

            static::item('Tombol dengarkan', 'dtts', 'Membacakan isi tulisan.', '{{ $detail->tts_button }}', '$detail->tts_button'),
        ]];
    }

    private static function indexGroup(): array
    {
        return ['title' => 'Halaman Daftar', 'icon' => 'fa fa-list', 'items' => [
            static::item('Isi halaman daftar lengkap', 'indexpage', 'Untuk berkas index.blade.php atau category.blade.php.', <<<'BLADE'
<h1>{{ $category->name ?? $module->title }}</h1>

@forelse ($index as $row)
    <article>
        <a href="{{ $row->link }}">
            <img src="{{ $row->thumbnail }}" alt="{{ $row->title }}">
            <h2>{{ $row->title }}</h2>
        </a>
        <small>{{ $row->created_at->translatedFormat('d F Y') }}</small>
    </article>
@empty
    <p>Belum ada data.</p>
@endforelse

{{ $index->links() }}
BLADE),

            static::item('Judul modul', 'mtitle', '', '{{ $module->title }}', '$module->title'),
            static::item('Nomor halaman', 'links', 'Tautan ke halaman berikutnya.', '{{ $index->links() }}', '$index->links()'),
            static::item('Nomor halaman gaya Bootstrap', 'linksbootstrap', '', "{{ \$index->links('pagination::bootstrap-5') }}", "\$index->links('pagination::bootstrap-5')"),
            static::item('Nomor urut lanjutan', 'nomor', 'Nomor tetap berlanjut di halaman kedua dan seterusnya.', '{{ $index->firstItem() + $loop->index }}', '$index->firstItem() + $loop->index'),
        ]];
    }

    private static function bladeGroup(): array
    {
        return ['title' => 'Blade Dasar', 'icon' => 'fa fa-code', 'items' => [
            static::item('Tampilkan nilai', 'echo', 'Aman untuk teks biasa.', '{{ ${1:$row->title} }}'),
            static::item('Tampilkan nilai berisi HTML', 'raw', 'Hanya untuk isi yang dipercaya, seperti isi tulisan.', '{!! ${1:$row->content} !!}'),

            static::item('Jika', 'if', '', <<<'BLADE'
@if (${1:$kondisi})
    ${0}
@endif
BLADE),

            static::item('Jika / selain itu', 'ifelse', '', <<<'BLADE'
@if (${1:$kondisi})
    ${2}
@else
    ${0}
@endif
BLADE),

            static::item('Ulangi setiap data', 'foreach', '', <<<'BLADE'
@foreach (${1:$data} as ${2:$row})
    ${0}
@endforeach
BLADE),

            static::item('Ulangi, dengan pesan saat kosong', 'forelse', '', <<<'BLADE'
@forelse (${1:$data} as ${2:$row})
    ${0}
@empty
    <p>Belum ada data.</p>
@endforelse
BLADE),

            static::item('Blok PHP', 'php', 'Untuk menyiapkan variabel sebelum ditampilkan.', <<<'BLADE'
@php
    ${0}
@endphp
BLADE),

            static::item('Catatan', 'comment', 'Tidak ikut terkirim ke pengunjung.', '{{-- ${1:catatan} --}}'),
        ]];
    }

    private static function htmlGroup(): array
    {
        return ['title' => 'HTML', 'icon' => 'fab fa-html5', 'items' => [
            static::item('Bagian halaman', 'section', 'Judul dan isi.', <<<'HTML'
<section>
    <h2>${1:Judul bagian}</h2>
    <p>${2:Isi singkat.}</p>
</section>
HTML),

            static::item('Susunan kolom otomatis', 'grid', 'Jumlah kolom menyesuaikan lebar layar, termasuk ponsel.', <<<'HTML'
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(${1:240px},1fr));gap:1.25rem">
    <div>${2:Kolom 1}</div>
    <div>${3:Kolom 2}</div>
    <div>${4:Kolom 3}</div>
</div>
HTML),

            static::item('Kartu', 'card', '', <<<'HTML'
<article>
    <img src="${1:alamat-gambar}" alt="${2:Keterangan gambar}">
    <h3>${3:Judul kartu}</h3>
    <p>${4:Keterangan singkat.}</p>
    <a href="${5:#}">Selengkapnya</a>
</article>
HTML),

            static::item('Tautan', 'link', '', '<a href="${1:https://}">${2:Teks tautan}</a>'),
            static::item('Tautan di tab baru', 'linkbaru', '', '<a href="${1:https://}" target="_blank" rel="noopener">${2:Teks tautan}</a>'),
            static::item('Gambar', 'img', 'Isi alt dengan keterangan gambar untuk pembaca layar.', '<img src="${1:alamat-gambar}" alt="${2:Keterangan gambar}">'),

            static::item('Daftar', 'list', '', <<<'HTML'
<ul>
    <li>${1:Butir pertama}</li>
    <li>${2:Butir kedua}</li>
    <li>${3:Butir ketiga}</li>
</ul>
HTML),

            static::item('Tabel', 'table', 'Bisa digeser ke samping di ponsel.', <<<'HTML'
<div style="overflow-x:auto">
    <table>
        <thead>
            <tr>
                <th>${1:No}</th>
                <th>${2:Nama}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>${3:1}</td>
                <td>${4:Isi}</td>
            </tr>
        </tbody>
    </table>
</div>
HTML),

            static::item('Buka-tutup (tanya jawab)', 'accordion', 'Berjalan tanpa JavaScript.', <<<'HTML'
<details>
    <summary>${1:Pertanyaan}</summary>
    <p>${2:Jawaban.}</p>
</details>
HTML),

            static::item('Video YouTube', 'youtube-video', 'Isi dengan kode video, yaitu bagian setelah v= di alamatnya.', <<<'HTML'
<iframe src="https://www.youtube.com/embed/${1:kode-video}" title="${2:Judul video}" style="width:100%;aspect-ratio:16/9;border:0" loading="lazy" allowfullscreen></iframe>
HTML),
        ]];
    }

    /** Khusus modules.blade.php dan Controller: berkas PHP murni. */
    private static function configGroup(): array
    {
        $items = [
            ['Aktifkan modul bawaan', 'use_module', 'Nyalakan modul bawaan, bisa sambil menambah field.', <<<'PHP'
use_module([
    '${1:berita}' => [
        'active' => true,
        'form' => [
            'custom_field' => [
                ['${2:Nama Field}', ['type' => 'text']],
            ],
        ],
    ],
]);
PHP],
            ['Buat modul baru', 'add_module', 'Menu dan form baru di admin.', <<<'PHP'
add_module([
    'position' => 4,
    'name' => '${1:nama-modul}',
    'title' => '${2:Nama Modul}',
    'description' => '${3:Kelola data modul ini}',
    'parent' => false,
    'icon' => 'fa-folder',
    'route' => ['index', 'create', 'show', 'update', 'delete'],
    'datatable' => [
        'custom_column' => false,
        'data_title' => '${4:Judul}',
    ],
    'form' => [
        'unique_title' => true,
        'post_parent' => false,
        'thumbnail' => true,
        'editor' => true,
        'category' => false,
        'tag' => false,
        'looping_name' => false,
        'looping_data' => false,
        'custom_field' => [
            ['${5:Nama Field}', ['type' => 'text']],
        ],
    ],
    'web' => [
        'api' => false,
        'archive' => false,
        'index' => true,
        'detail' => true,
        'history' => false,
        'auto_query' => true,
        'sortable' => false,
    ],
    'public' => true,
    'cache' => false,
    'active' => true,
]);
PHP],
            ['Field teks', 'field_text', 'Ditaruh di dalam custom_field.', <<<'PHP'
['${1:Nama Field}', ['type' => 'text', 'helper' => '${2:Petunjuk pengisian}']],
PHP],
            ['Field pilihan', 'field_select', 'Ditaruh di dalam custom_field.', <<<'PHP'
['${1:Nama Field}', ['type' => 'select', 'options' => ['${2:Pilihan 1}', '${3:Pilihan 2}']]],
PHP],
            ['Pengaturan template', 'add_option', 'Tampil di menu Tampilan. Ambil nilainya dengan get_option().', <<<'PHP'
add_option('template', [
    ['${1:Beranda}', 'break'],
    ['${2:Judul Beranda}', 'text'],
    ['${3:Gambar Beranda}', 'file', 'image/png,image/jpeg,image/webp'],
]);
PHP],
            ['Himbauan: isi pengaturan', 'add_requirement', 'Tampil di Dashboard sampai admin mengisi opsi yang dibutuhkan template.', <<<'PHP'
add_requirement('${1:Nomor WhatsApp}', '${2:whatsapp}', '${3:Supaya tombol pesan muncul di setiap produk.}');
PHP],
            ['Himbauan: tambah konten', 'add_requirement_module', 'Tampil di Dashboard sampai jumlah konten yang terbit cukup.', <<<'PHP'
add_requirement('${1:Berita}', ['module' => '${2:berita}', 'min' => 3], '${3:Supaya bagian berita di beranda terisi penuh.}');
PHP],
            ['Kelompok menu di sidebar', 'add_menu_group', 'Judul kelompok baru di panel admin. Pilih dari modulnya dengan kunci group.', <<<'PHP'
add_menu_group('${1:akademik}', '${2:Akademik}', '${3:fa-graduation-cap}', ${4:2});
PHP],
            ['Pindahkan modul ke kelompok menu', 'module_group', 'Kelompok bawaan: masuk (Dari Pengunjung) dan isi (Isi Website).', <<<'PHP'
use_module([
    '${1:berita}' => ['active' => true, 'group' => '${2:isi}'],
]);
PHP],
            ['Halaman publik dari Controller', 'add_route', 'Alamat baru yang ditangani Controller.', <<<'PHP'
add_route('public', [
    'name' => '${1:nama.route}',
    'path' => '${2:alamat-halaman}',
    'method' => ['get'],
    'function' => '${3:index}',
    'controller' => 'App\Http\Controllers\\${4:NamaController}',
]);
PHP],
            ['Snippet buatan sendiri', 'add_snippet', 'Tampil di panel ini saat mengedit template.', <<<'PHP'
add_snippet('${1:Snippet Saya}', [
    ['${2:Kartu promo}', '${3:promo}', '<div class="promo">${4:Isi kode}</div>', '${5:Keterangan singkat}'],
]);
PHP],
        ];

        return ['title' => 'Modul & Pengaturan', 'icon' => 'fa fa-cogs', 'items' => array_map(
            // Seluruh berkas adalah PHP, jadi bentuk kode dan bentuk panggilannya sama.
            function ($row) {
                $item = static::item(...$row);
                $item['call'] = $item['code'];

                return $item;
            },
            $items
        )];
    }

    /** Saran setelah mengetik "$row->" dan sejenisnya, dikelompokkan menurut nama variabel. */
    private static function properties(): array
    {
        return [
            'menu' => [
                'vars' => ['menu', 'sub'],
                'items' => ['name' => 'Nama menu', 'url' => 'Alamat tautan', 'icon' => 'Kelas ikon', 'description' => 'Keterangan', 'sub' => 'Daftar submenu'],
            ],
            'banner' => [
                'vars' => ['banner', 'slider'],
                'items' => ['image' => 'Alamat gambar', 'name' => 'Nama banner', 'link' => 'Alamat tautan', 'description' => 'Keterangan'],
            ],
            'category' => [
                'vars' => ['category', 'cat', 'kategori'],
                'items' => ['name' => 'Nama kategori', 'link' => 'Alamat halaman', 'slug' => 'Slug', 'thumbnail' => 'Ikon kategori', 'description' => 'Keterangan', 'posts_count' => 'Jumlah data', 'posts' => 'Daftar data'],
            ],
            'module' => [
                'vars' => ['module'],
                'items' => ['title' => 'Nama modul', 'name' => 'Kode modul', 'description' => 'Keterangan'],
            ],
            'index' => [
                'vars' => ['index'],
                'items' => ['links()' => 'Nomor halaman', 'total()' => 'Jumlah seluruh data', 'firstItem()' => 'Nomor data pertama', 'count()' => 'Jumlah data di halaman ini'],
            ],
            'loop' => [
                'vars' => ['loop'],
                'items' => ['iteration' => 'Urutan, mulai dari 1', 'index' => 'Urutan, mulai dari 0', 'first' => 'Benar jika data pertama', 'last' => 'Benar jika data terakhir', 'count' => 'Jumlah data'],
            ],
            // Bawaan untuk variabel data lainnya ($row, $detail, $data, ...)
            'post' => [
                'vars' => [],
                'items' => [
                    'title' => 'Judul',
                    'link' => 'Alamat halaman',
                    'thumbnail' => 'Alamat gambar utama',
                    'short_content' => 'Ringkasan isi',
                    'content' => 'Isi lengkap (halaman detail)',
                    'created' => 'Tanggal dan jam terbit',
                    "created_at->translatedFormat('d F Y')" => 'Tanggal terbit',
                    'visited' => 'Jumlah dilihat',
                    'category?->name' => 'Nama kategori',
                    'user?->name' => 'Nama penulis',
                    'parent?->title' => 'Judul data induk',
                    'childs' => 'Daftar data turunan',
                    'data' => 'Daftar data berulang',
                    "field('nama_field')" => 'Nilai field tambahan',
                    'id' => 'Nomor id',
                    'type' => 'Kode modul',
                ],
            ],
        ];
    }
}
