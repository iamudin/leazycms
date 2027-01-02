{{-- Gaya halaman daftar modul dan daftar menu. --}}
@include('cms::backend.tenants.style')
@push('styles')
<style>
    .pos-kepala { display: flex; gap: 14px; align-items: center; min-width: 0; }
    .pos-kepala > i { flex: none; display: flex; align-items: center; justify-content: center; width: 46px; height: 46px; border-radius: 12px; background: #eaf1fe; color: #2563eb; font-size: 20px; }
    .pos .tnt-tab button { flex: none; padding: 13px 12px 11px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--tnt-redup); font-weight: 600; cursor: pointer; white-space: nowrap; }
    .pos .tnt-tab button:hover { color: var(--tnt-teks); }
    .pos .tnt-tab button[aria-pressed=true] { color: var(--tnt-teks); border-bottom-color: var(--tnt-utama); }
    .pos .tnt-tab button i { margin-right: 4px; font-size: 15px; }
    .pos-maksud { display: none; margin: 0; padding: 12px 16px 0; }
    @media (hover: none), (max-width: 767px) { .pos-maksud { display: block; } }
    .pos-massal .tnt-tombol:disabled { opacity: .45; cursor: not-allowed; }
    .pos-saring .cari { position: relative; flex: 1 1 260px; }
    .pos-saring .cari i { position: absolute; left: 13px; top: 13px; color: #64748b; }
    .pos-saring .cari input { padding-left: 36px; }
    .pos-lanjut { display: none; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; padding: 0 16px 16px; }
    .pos-lanjut.buka { display: grid; }
    .pos-lanjut label { margin: 0; font-size: 13px; font-weight: 600; min-width: 0; }
    .pos-lanjut label > .tnt-isian, .pos-lanjut label > .bootstrap-select { margin-top: 5px; font-weight: 400; }
    .pos-lanjut .bootstrap-select { display: block; width: 100% !important; }
    .pos-lanjut .bootstrap-select > button { min-height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff !important; box-shadow: none; }
    .pos-lencana { display: inline-block; min-width: 20px; padding: 1px 6px; border-radius: 99px; background: var(--tnt-utama); color: #fff; font-size: 12px; text-align: center; }
    .pos-massal { display: none; margin: 0 16px 14px; padding: 10px 14px; border-radius: 10px; background: #eaf1fe; }
    .pos-massal > div { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .pos-massal b { margin-right: 6px; }

    .pos .dataTables_wrapper { padding: 0; }
    .pos table.pos-tabel { width: 100% !important; margin: 0 !important; border-collapse: collapse !important; border: 0; }
    .pos-tabel thead th { padding: 11px 14px !important; border: 0 !important; border-block: 1px solid var(--tnt-garis) !important; background-color: #f8fafc !important; color: var(--tnt-redup); font-size: 13px; font-weight: 600; text-transform: none; white-space: nowrap; vertical-align: middle !important; }
    .pos-tabel tbody td { padding: 12px 14px !important; border: 0 !important; border-bottom: 1px solid #eef2f6 !important; background: transparent !important; vertical-align: middle !important; }
    .pos-tabel tbody tr { background: #fff !important; transition: background-color .12s; }
    .pos-tabel tbody tr:hover, .pos-tabel tbody tr:focus-within { background: #f5f8ff !important; }
    .pos-tabel tbody tr.dipilih { background: #eaf1fe !important; }
    .pos-tabel tbody tr.child ul.dtr-details { width: 100%; }
    .pos-tabel tfoot th { padding: 12px 14px !important; border: 0 !important; background: #f8fafc; font-weight: 600; }
    .pos-tabel input[type=checkbox].dt-checkbox, #select-all { width: 17px; height: 17px; margin: 0; vertical-align: middle; accent-color: var(--tnt-utama); cursor: pointer; }
    .pos-tabel td.dataTables_empty { padding: 48px 16px !important; color: var(--tnt-redup); text-align: center; }
    .pos-tabel.collapsed tbody td.dtr-control { white-space: nowrap; }
    .pos-tabel.collapsed tbody td.dtr-control::before { display: inline-block !important; position: static !important; margin: 0 6px 0 0 !important; vertical-align: middle; transform: none !important; }
    .pos-tabel thead th.sorting, .pos-tabel thead th.sorting_asc, .pos-tabel thead th.sorting_desc { padding-right: 30px !important; }
    .pos-gambar { display: flex; align-items: center; justify-content: center; width: 52px !important; height: 40px; border-radius: 8px; object-fit: cover; background: #eef2f6; color: #64748b; font-size: 16px; }
    .pos-judul { min-width: 200px; font-size: 15px; font-weight: 600; line-height: 1.4; overflow-wrap: anywhere; }
    .pos-judul a { color: var(--tnt-teks); }
    .pos-tabel tr:hover .pos-judul a { color: var(--tnt-utama); }
    .pos-ket { display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 3px; color: var(--tnt-redup); font-size: 13px; overflow-wrap: anywhere; }
    .pos-sematan { color: #c2410c; font-size: 13px; }
    .pos-tanda { padding: 0; border: 0; background: none; color: inherit; cursor: pointer; }
    .pos-tanda:hover { color: var(--tnt-utama); }
    .pos-tanda--baru { padding: 1px 9px; border-radius: 99px; background: #fdf0d5; color: #7a4a00; font-weight: 600; }
    .pos-tanda--baru:hover { background: #fbe3b3; color: #7a4a00; }
    .pos-waktu, .pos-angka { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pos-deret { display: flex; gap: 4px; justify-content: flex-end; }
    .pos-aksi { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; color: #475569 !important; font-size: 15px; cursor: pointer; text-decoration: none !important; }
    .pos-deret--menu .pos-aksi:not(.pos-aksi--pokok) { display: none; }
    .pos-lagi { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; padding: 0; border: 0; border-radius: 8px; background: none; color: #334155; font-size: 18px; }
    .pos-lagi:hover, .pos-lagi:active, .pos-lagi[aria-expanded=true] { background: #e2e8f0; } .pos-lagi:focus-visible { outline: 2px solid var(--tnt-utama); outline-offset: -2px; }
    .pos-menu { width: 100%; max-width: 560px; max-height: 80vh; margin: auto auto 0; padding: 8px 8px calc(8px + env(safe-area-inset-bottom)); overflow: auto; border: 0; border-radius: 16px 16px 0 0; background: #fff; color: #0f172a; box-shadow: 0 -12px 40px rgba(15, 23, 42, .25); animation: pos-naik .16s ease-out; }
    .pos-menu:focus { outline: none; }
    .pos-menu::backdrop { background: rgba(15, 23, 42, .5); }
    .pos-menu h2 { display: -webkit-box; margin: 6px 12px 8px; overflow: hidden; font-size: 15px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
    .pos-menu button { display: flex; gap: 12px; align-items: center; width: 100%; min-height: 48px; padding: 10px 12px; border: 0; border-radius: 10px; background: none; color: inherit; font-size: 15px; text-align: left; }
    .pos-menu button i { width: 22px; color: #475569; font-size: 16px; text-align: center; }
    .pos-menu button:active, .pos-menu button:hover { background: #f1f5f9; } .pos-menu button:focus-visible { outline: 2px solid #2563eb; outline-offset: -2px; }
    .pos-menu .bahaya, .pos-menu .bahaya i { color: #b42318; } .pos-menu .pos-menu-batal { justify-content: center; margin-top: 6px; border-radius: 0 0 10px 10px; border-top: 1px solid #e2e8f0; font-weight: 600; }
    /* Layar lebar: menunya kecil dan menempel di tombolnya */
    .pos-menu--dekat { position: fixed; width: max-content; min-width: 200px; max-width: 300px; margin: 0; padding: 6px; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 12px 32px rgba(15, 23, 42, .18); animation: none; }
    .pos-menu--dekat::backdrop { background: transparent; }
    .pos-menu--dekat h2 { position: absolute; width: 1px; height: 1px; margin: 0; overflow: hidden; clip-path: inset(50%); }
    .pos-menu--dekat button { min-height: 38px; padding: 7px 10px; border-radius: 8px; font-size: 14px; }
    .pos-menu--dekat .bahaya:not(:first-of-type) { margin-top: 6px; } .pos-menu--dekat .bahaya:not(:first-of-type)::before { content: ""; position: absolute; left: 6px; right: 6px; margin-top: -45px; border-top: 1px solid #e2e8f0; }
    .pos-menu--dekat .bahaya:hover { background: #fdebe9; }
    @media (min-width: 768px) and (pointer: coarse) { .pos-deret--menu :is(.pos-aksi, .pos-lagi) { width: 44px; height: 44px; } .pos-menu--dekat button { min-height: 44px; } }
    @keyframes pos-naik { from { transform: translateY(24px); opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .pos-menu { animation: none; } }
    .pos-aksi:hover { background: #e2e8f0; color: #0f172a !important; }
    .pos-aksi.bahaya:hover { background: #fdebe9; color: #a92019 !important; }
    .pos .page-item.active .page-link { background: var(--tnt-utama); border-color: var(--tnt-utama); color: #fff; }
    .pos .page-link { color: #475569; }
    .pos .pagination { margin: 0; flex-wrap: wrap; }
    .pos-tabel td .pos-saklar { display: flex; }
    .pos-saklar { display: inline-flex; align-items: center; gap: 8px; margin: 0; cursor: pointer; font-size: 13px; white-space: nowrap; }
    .pos-saklar input { position: absolute; opacity: 0; width: 0; height: 0; }
    .pos-saklar span { position: relative; flex: none; width: 36px; height: 20px; border-radius: 99px; background: #b6c1cf; transition: background-color .15s; }
    .pos-saklar span::after { content: ""; position: absolute; top: 2px; left: 2px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s; }
    .pos-saklar input:checked + span { background: #15803d; }
    .pos-saklar input:checked + span::after { transform: translateX(16px); }
    .pos-saklar input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .pos-saklar input:disabled ~ * { opacity: .5; }
    .pos-saklar b { font-weight: 600; }
    .pos .tnt-kaki > div { display: flex; flex-wrap: wrap; gap: 6px 18px; align-items: center; }
    .pos .dataTables_info, .pos .dataTables_length, .pos .dataTables_paginate { float: none; margin: 0; padding: 0 !important; color: var(--tnt-redup); font-size: 13px; }
    .pos .dataTables_length label { margin: 0; }
    .pos .dataTables_length select { width: auto; min-height: 34px; margin: 0 4px; border: 1px solid #cbd5e1; border-radius: 8px; }
    /* Harus lebih kuat dari aturan bawaan DataTables. Pada daftar panjang tetap di bagian yang terlihat. */
    .pos div.dataTables_wrapper { position: relative; }
    .pos div.dataTables_wrapper div.dataTables_processing { z-index: 5; top: min(50%, 26vh); left: 50%; width: max-content; height: auto; margin: 0; padding: 10px 18px; transform: translate(-50%, -50%); border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; box-shadow: 0 8px 24px rgba(15, 23, 42, .12); }
    @media (max-width: 767px) {
        .pos-tabel tbody td, .pos-tabel thead th { padding: 11px 8px !important; }
        .pos-saklar b { display: none; }
        .pos-deret { gap: 0; }
        .pos-deret .pos-aksi[target=_blank] { display: none; }
        .pos-deret--menu .pos-aksi.pos-aksi--pokok { display: none; }
        .pos-deret--menu .pos-lagi { width: 44px; height: 44px; margin: -6px -4px; border-radius: 10px; }
        .pos-tabel thead th:last-child { width: 44px !important; }
        .pos-tabel .pos-aksi { width: 32px; }
        .pos-judul { min-width: 130px; }
        .pos .tnt-kaki { justify-content: center; }
        .pos .tnt-atas .tnt-aksi { width: 100%; }
        .pos .tnt-atas .tnt-aksi .tnt-tombol--utama { flex: 1; }
    }
</style>
@endpush
