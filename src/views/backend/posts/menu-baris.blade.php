{{-- Satu baris menu beserta submenunya. Juga dipakai sebagai cetakan baris baru. $m: baris, $semua: baris per induk. --}}
<li class="dd-item susun-item" data-id="{{ $m->menu_id }}">
    @foreach (['menu_id', 'menu_parent', 'menu_name', 'menu_description', 'menu_link', 'menu_icon'] as $k)
        <input type="hidden" name="{{ $k }}[]" value="{{ $m->$k ?? '' }}">
    @endforeach
    <div class="susun-baris">
        <span class="dd-handle susun-pegang" title="Seret untuk memindahkan"><i class="fa fa-bars" aria-hidden="true"></i></span>
        <button type="button" class="susun-isi" data-mnu="ubah" title="Ubah menu">
            <span class="susun-ikon" aria-hidden="true"></span>
            <span class="susun-teks"><b class="susun-nama">{{ $m->menu_name ?? '' }}</b><small class="susun-tujuan">{{ $m->menu_link ?? '' }}</small></span>
        </button>
        <span class="susun-aksi">
            <a class="pos-aksi susun-lebar" data-mnu="buka" target="_blank" rel="noopener" title="Buka tautan" aria-label="Buka tautan" hidden><i class="fa fa-external-link" aria-hidden="true"></i></a>
            <a class="pos-aksi susun-lebar" data-mnu="konten" target="_blank" title="Ubah isi halamannya" aria-label="Ubah isi halamannya" hidden><i class="fa fa-file-text-o" aria-hidden="true"></i></a>
            <button type="button" class="pos-aksi" data-mnu="sub" title="Tambah submenu" aria-label="Tambah submenu"><i class="fa fa-plus" aria-hidden="true"></i></button>
            <button type="button" class="pos-aksi susun-lebar" data-mnu="ubah" title="Ubah menu" aria-label="Ubah menu"><i class="fa fa-pencil" aria-hidden="true"></i></button>
            <button type="button" class="pos-aksi bahaya" data-mnu="hapus" title="Hapus menu" aria-label="Hapus menu"><i class="fa fa-trash-o" aria-hidden="true"></i></button>
        </span>
    </div>
    @if (!empty($semua[(string) $m->menu_id]))
        <ol class="dd-list">
            @foreach ($semua[(string) $m->menu_id] as $anak)
                @include('cms::backend.posts.menu-baris', ['m' => $anak])
            @endforeach
        </ol>
    @endif
</li>
