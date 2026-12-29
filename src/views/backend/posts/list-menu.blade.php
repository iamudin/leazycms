{{-- Susunan menu. Setiap perubahan langsung disimpan; isian tambah dan ubahnya ada di menu-isian. --}}
@php
    $baris = collect(json_decode(json_encode($looping_data ?: [])))->filter(fn($m) => is_object($m) && isset($m->menu_id))->values();
    $nomor = $baris->pluck('menu_id')->map(fn($n) => (string) $n)->flip();
    // Baris yang induknya sudah tidak ada ditaruh di menu utama, supaya tidak hilang saat disimpan
    $semua = $baris->groupBy(fn($m) => isset($nomor[(string) ($m->menu_parent ?? 0)]) && (string) $m->menu_parent !== (string) $m->menu_id ? (string) $m->menu_parent : '0')->all();
@endphp
<input type="hidden" id="nestable3-output" name="menu_json">
<div class="susun-atas">
    <div>
        <b class="susun-judul">Susunan menu</b>
        <p class="tnt-redup mb-0">Seret <i class="fa fa-bars" aria-hidden="true"></i> untuk memindahkan. Geser ke kanan untuk menjadikannya submenu. Perubahan di sini langsung tersimpan.</p>
    </div>
    <div class="tnt-aksi">
        <span id="susun-kabar" class="tnt-redup" role="status"></span>
        <button type="button" class="tnt-tombol" id="susun-lipat" hidden>Tutup semua submenu</button>
        <button type="button" class="tnt-tombol tnt-tombol--utama" data-susun-tambah><i class="fa fa-plus" aria-hidden="true"></i> Tambah menu</button>
    </div>
</div>
<div class="dd" id="nestable3">
    <ol class="dd-list main-list">
        @foreach ($semua['0'] ?? [] as $m)
            @include('cms::backend.posts.menu-baris', ['m' => $m])
        @endforeach
    </ol>
</div>
<div class="tnt-kosong" id="susun-kosong" @if ($baris->isNotEmpty()) hidden @endif>
    <p>Belum ada menu. Mulai dari halaman yang paling sering dicari pengunjung.</p>
    <button type="button" class="tnt-tombol" data-susun-tambah><i class="fa fa-plus" aria-hidden="true"></i> Tambah menu pertama</button>
</div>

@push('styles')
<style>
    .susun-atas { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
    .susun-atas > div:first-child { flex: 1 1 280px; }
    .susun-judul { font-size: 16px; }
    .tnt #judul-menu:focus-visible { outline-offset: -1px; box-shadow: none; }
    #susun-kabar:empty { display: none; }
    .dd, .dd-list { position: relative; display: block; margin: 0; padding: 0; list-style: none; }
    .dd-list .dd-list { padding-left: 34px; }
    .dd-collapsed > .dd-list, .dd-empty { display: none; }
    .dd-item { position: relative; display: block; margin: 0; padding: 0; }
    .dd-placeholder { margin: 8px 0; min-height: 54px; border: 2px dashed #93b4f5; border-radius: 10px; background: #f0f6ff; }
    .dd-dragel { position: absolute; z-index: 9999; pointer-events: none; }
    .dd-dragel .susun-baris { box-shadow: 0 10px 24px rgba(15, 23, 42, .18); }
    .susun-baris { display: flex; align-items: center; min-height: 54px; margin: 8px 0; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; transition: border-color .12s, background-color .12s; }
    .susun-baris:hover, .susun-baris:focus-within { border-color: #93b4f5; background: #f8fbff; }
    /* Pustaka geser mencari li di bawah kursor; isi barisnya dilewati supaya seluruh baris bisa jadi tempat jatuh */
    body:has(> .dd-dragel) .susun-baris { pointer-events: none; }
    .susun-item.baru > .susun-baris { animation: susun-baru 2s; }
    @keyframes susun-baru { from { background: #dcfce7; border-color: #22c55e; } }
    .susun-pegang { display: flex; flex: none; align-items: center; justify-content: center; align-self: stretch; width: 42px; color: #64748b; cursor: grab; touch-action: none; }
    .susun-pegang:hover { color: #0f172a; }
    .susun-item > button[data-action] { position: absolute; top: 12px; left: 40px; z-index: 2; width: 30px; height: 30px; padding: 0; border: 0; border-radius: 7px; background: none; color: #475569; font-size: 0; cursor: pointer; }
    .susun-item > button[data-action]:hover { background: #e2e8f0; }
    .susun-item > button[data-action]::before { content: "\f107"; font: 900 15px/30px "Font Awesome 6 Free", FontAwesome; }
    .susun-item > button[data-action=expand]::before { content: "\f105"; }
    .susun-item > button[data-action] ~ .susun-baris .susun-isi { padding-left: 34px; }
    .susun-isi { display: flex; flex: 1; gap: 10px; align-items: center; min-width: 0; padding: 8px 6px 8px 0; border: 0; background: none; color: #0f172a; text-align: left; cursor: pointer; }
    .susun-ikon { flex: none; width: 20px; color: #2563eb; font-size: 15px; text-align: center; }
    .susun-ikon:empty { display: none; }
    .susun-ikon img, .susun-gambar img { display: block; width: 20px; height: 20px; object-fit: contain; }
    .susun-teks { min-width: 0; }
    .susun-nama, .susun-tujuan { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .susun-nama { font-size: 15px; font-weight: 600; }
    .susun-tujuan { color: #526076; font-size: 13px; }
    .susun-tujuan.kurang { color: #8a4b00; }
    .susun-aksi { display: flex; flex: none; gap: 2px; padding-right: 8px; }
    .susun-aksi .pos-aksi { border: 0; background: none; }
    .susun-aksi .pos-aksi:hover { background: #e2e8f0; } .susun-aksi .pos-aksi.bahaya:hover { background: #fdebe9; }
    .susun-aksi [hidden], #susun-lipat[hidden], #susun-kosong[hidden], #susun-modal [hidden] { display: none !important; }
    @media (max-width: 767px) {
        .dd-list .dd-list { padding-left: 18px; }
        .susun-lebar { display: none !important; }
        .susun-aksi { padding-right: 4px; }
        .susun-aksi .pos-aksi { width: 40px; height: 40px; }
    }
    @media (prefers-reduced-motion: reduce) { .susun-item.baru > .susun-baris { animation: none; } }
</style>
@endpush
