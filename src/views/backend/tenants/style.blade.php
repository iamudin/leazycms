{{-- Gaya bersama halaman daftar dan formulir tenant. --}}
@once
@push('styles')
<style>
    .tnt { --tnt-teks: #0f172a; --tnt-redup: #526076; --tnt-garis: #e2e8f0; --tnt-utama: var(--theme-primary, #0d6efd); color: var(--tnt-teks); font-size: 14px; }
    .tnt *, .tnt *::before, .tnt *::after { box-sizing: border-box; }
    .tnt h1 { font-size: 24px; font-weight: 700; letter-spacing: -.01em; margin: 0; overflow-wrap: anywhere; }
    .tnt-atas { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 20px; }
    .tnt-aksi { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .tnt-redup { color: var(--tnt-redup); font-size: 13px; }
    .tnt-kotak { background: #fff; border: 1px solid var(--tnt-garis); border-radius: 12px; }

    .tnt-tombol { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 38px; padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font-size: 14px; font-weight: 600; line-height: 1.2; white-space: nowrap; cursor: pointer; text-decoration: none !important; }
    .tnt-tombol:hover { background: #f1f5f9; color: #0f172a; }
    .tnt-tombol--utama { background: var(--tnt-utama); border-color: var(--tnt-utama); color: #fff; }
    .tnt-tombol--utama:hover { background: var(--tnt-utama); color: #fff; filter: brightness(.92); }
    .tnt-tombol--ikon { width: 38px; padding: 0; }
    .tnt-tombol:disabled { opacity: .55; cursor: not-allowed; }
    .tnt :is(a, button, input, select):focus-visible { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .tnt .dropdown-menu { border: 1px solid var(--tnt-garis); border-radius: 10px; box-shadow: 0 12px 28px rgba(15, 23, 42, .12); padding: 6px; font-size: 14px; min-width: 210px; }
    .tnt .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 9px 10px; border: 0; border-radius: 7px; background: none; color: #0f172a; cursor: pointer; }
    .tnt .dropdown-item:hover, .tnt .dropdown-item:focus { background: #f1f5f9; color: #0f172a; }
    .tnt .dropdown-item i { width: 16px; text-align: center; color: #64748b; }
    .tnt .dropdown-item.bahaya, .tnt .dropdown-item.bahaya i { color: #b42318; }
    .tnt .dropdown-header { padding: 8px 10px 4px; font-size: 12px; color: var(--tnt-redup); }

    .tnt-kepala { display: flex; gap: 14px; align-items: center; min-width: 0; }
    .tnt-kepala > i { flex: none; display: flex; align-items: center; justify-content: center; width: 46px; height: 46px; border-radius: 12px; background: #eaf1fe; color: #2563eb; font-size: 20px; }
    .tnt-kartu { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; }
    .tnt-kartu > i { flex: none; display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; font-size: 16px; }
    .tnt-kotak > .tnt-kartu { margin: 0; padding: 16px; border-bottom: 1px solid var(--tnt-garis); font-size: 17px; font-weight: 700; }
    .tnt-kepala > div { min-width: 0; } .tnt-kepala--role > i { background: #fdf0d5; color: #b45309; } .tnt-kepala--backup > i { background: #dff4ef; color: #0f766e; }
    .tnt-tab { display: flex; gap: 4px; overflow-x: auto; padding: 0 12px; border-bottom: 1px solid var(--tnt-garis); }
    .tnt-tab a { flex: none; padding: 13px 12px 11px; border-bottom: 2px solid transparent; color: var(--tnt-redup); font-weight: 600; text-decoration: none; }
    .tnt-tab a i { margin-right: 5px; font-size: 15px; }
    .tnt-tab a:hover { color: var(--tnt-teks); }
    .tnt-tab a.kini { color: var(--tnt-teks); border-bottom-color: var(--tnt-utama); }
    .tnt-tab b { margin-left: 5px; padding: 1px 7px; border-radius: 99px; background: #eef2f6; font-size: 12px; }
    .tnt-saring { display: flex; flex-wrap: wrap; gap: 10px; padding: 14px 16px; margin: 0; }
    .tnt-saring .cari { flex: 1 1 260px; }
    .tnt-isian { display: block; width: 100%; min-height: 40px; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font-size: 14px; }
    .tnt-isian.is-invalid { border-color: #dc2626; }
    .tnt-saring select.tnt-isian { width: auto; max-width: 100%; }

    .tnt-tabel { width: 100%; border-collapse: collapse; }
    .tnt-tabel th { padding: 10px 16px; border-block: 1px solid var(--tnt-garis); background: #f8fafc; color: var(--tnt-redup); font-size: 13px; font-weight: 600; text-align: left; white-space: nowrap; }
    .tnt-tabel td { padding: 14px 16px; border-bottom: 1px solid #eef2f6; vertical-align: top; }
    .tnt-tabel tr:last-child > td { border-bottom: 0; }
    .tnt-tabel .tnt-aksi { flex-wrap: nowrap; justify-content: flex-end; }
    .tnt-nama { font-size: 15px; font-weight: 600; overflow-wrap: anywhere; }
    .tnt-nama a { color: inherit; }
    .tnt-alamat { color: var(--tnt-utama); font-size: 13px; overflow-wrap: anywhere; }
    .tnt-cap { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 99px; background: #eef2f6; color: #3b475a; font-size: 12px; font-weight: 600; white-space: nowrap; }
    .tnt-cap--active { background: #e7f6ec; color: #17683a; }
    .tnt-cap--maintenance { background: #e8f1fd; color: #1b4f99; }
    .tnt-cap--suspended { background: #fdf0d5; color: #7a4a00; }
    .tnt-cap--inactive { background: #fdebe9; color: #a92019; }
    .tnt-tabel tr.berciri > td { border-bottom: 0; padding-bottom: 8px; }
    .tnt-ciri > td { padding-top: 0 !important; }
    /* Satu tenant memakai dua baris (data dan status izinnya), jadi keduanya menyala bersama */
    #tnt-daftar tbody td { transition: background-color .15s, box-shadow .15s; }
    @media (hover: hover) and (min-width: 768px) {
        #tnt-daftar tbody tr:is(:hover, :has(+ .tnt-ciri:hover)) > td, #tnt-daftar tbody tr:hover + .tnt-ciri > td { background: color-mix(in srgb, var(--tnt-utama) 5%, #fff); }
        #tnt-daftar tbody tr:is(:hover, :has(+ .tnt-ciri:hover)) > td:first-child, #tnt-daftar tbody tr:hover + .tnt-ciri > td:first-child { box-shadow: inset 3px 0 var(--tnt-utama); }
    }
    @media (prefers-reduced-motion: reduce) { #tnt-daftar tbody td { transition: none; } }
    .tnt-ciri ul { display: flex; flex-wrap: wrap; gap: 6px; margin: 0; padding: 0; list-style: none; }
    .tnt-ciri li { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border: 1px solid var(--tnt-garis); border-radius: 99px; color: #64748b; font-size: 12px; white-space: nowrap; }
    .tnt-ciri li.nyala { border-color: #bfe5cc; background: #e7f6ec; color: #17683a; font-weight: 600; }
    .tnt-ruang { min-width: 130px; }
    .tnt-meter { height: 6px; margin: 6px 0 4px; border-radius: 99px; background: #e8edf3; overflow: hidden; }
    .tnt-meter span { display: block; height: 100%; border-radius: 99px; background: #22946a; }
    .tnt-meter .hampir { background: #d08700; } .tnt-meter .penuh { background: #d92d20; }
    .tnt-kaki { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 12px 16px; border-top: 1px solid var(--tnt-garis); }
    .tnt-kaki .pagination { margin: 0; flex-wrap: wrap; }
    .tnt-kosong { padding: 48px 16px; text-align: center; color: var(--tnt-redup); }
    .tnt-kosong p { margin: 0 0 14px; }

    .tnt-atur { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 24px; align-items: start; }
    .tnt-nav { position: sticky; top: 70px; display: flex; flex-direction: column; gap: 2px; }
    .tnt-nav button { padding: 10px 12px; border: 0; border-radius: 8px; background: none; color: #3b475a; font-size: 14px; font-weight: 600; text-align: left; cursor: pointer; }
    .tnt-nav button i, .tnt-bagian h2 i { display: inline-block; width: 20px; margin-right: 8px; text-align: center; }
    .tnt-nav button i { font-size: 15px; }
    .tnt-nav button:hover { background: rgba(15, 23, 42, .06); }
    .tnt-nav button.kini { background: #fff; color: var(--tnt-utama); box-shadow: 0 0 0 1px var(--tnt-garis); }
    .tnt-nav button.salah::after { content: "perlu dicek"; margin-left: 8px; color: #b42318; font-size: 12px; }
    .tnt-bagian { display: none; padding: 24px; }
    .tnt-bagian.kini { display: block; }
    .tnt-bagian h2 { font-size: 18px; font-weight: 700; margin: 0 0 20px; }
    .tnt-bagian h3 { font-size: 15px; font-weight: 700; margin: 26px 0 12px; padding-top: 22px; border-top: 1px solid #eef2f6; }
    .tnt-kolom { margin-bottom: 18px; min-width: 0; }
    .tnt-kolom > label, .tnt-label { display: block; margin: 0 0 6px; font-size: 14px; font-weight: 600; }
    .tnt-kolom .tnt-redup { margin: 6px 0 0; }
    .tnt-dua { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 16px; }
    .tnt-gabung { display: flex; gap: 8px; }
    .tnt-gabung .tnt-isian { flex: 1; min-width: 0; }
    .tnt-tautan { padding: 0; border: 0; background: none; color: var(--tnt-utama); font-size: 13px; font-weight: 600; cursor: pointer; }
    .tnt-pilihan { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; }
    .tnt-pilihan--dua { grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); }
    .tnt-pilih { display: flex; gap: 10px; align-items: flex-start; margin: 0; padding: 11px 13px; border: 1px solid #dbe2ea; border-radius: 10px; font-weight: 400; cursor: pointer; }
    .tnt-pilih:hover { border-color: #94a3b8; }
    .tnt-pilih:has(input:checked) { border-color: var(--tnt-utama); background: color-mix(in srgb, var(--tnt-utama) 5%, #fff); }
    .tnt-pilih input { flex: none; width: 16px; height: 16px; margin: 2px 0 0; accent-color: var(--tnt-utama); }
    .tnt-pilih b { display: block; font-weight: 600; }
    .tnt-izin { display: grid; gap: 8px; }
    .tnt-simpan { position: sticky; bottom: 0; z-index: 5; display: flex; gap: 12px; align-items: center; justify-content: flex-end; padding: 14px 24px; border-top: 1px solid var(--tnt-garis); border-radius: 0 0 12px 12px; background: #fff; }

    @media (min-width: 768px) and (max-width: 1279px) {
        #tnt-daftar .tnt-tabel :is(th, td) { padding-inline: 10px; }
        #tnt-daftar .tnt-tabel .tnt-aksi { flex-wrap: wrap; }
    }
    @media (max-width: 991px) {
        .tnt-atur { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .tnt-nav { position: static; flex-direction: row; overflow-x: auto; padding: 2px; }
        .tnt-nav button { flex: none; }
    }
    @media (max-width: 767px) {
        .tnt-tabel thead { display: none; }
        .tnt-tabel, .tnt-tabel tbody, .tnt-tabel tr, .tnt-tabel td { display: block; width: 100%; }
        .tnt-tabel tr { padding: 14px 16px; border-top: 1px solid var(--tnt-garis); }
        .tnt-tabel td { padding: 5px 0; border: 0; }
        .tnt-tabel td[data-label] { display: flex; gap: 16px; justify-content: space-between; }
        .tnt-tabel td[data-label]::before { content: attr(data-label); flex: none; color: var(--tnt-redup); font-size: 13px; }
        .tnt-tabel td[data-label] > div { text-align: right; }
        .tnt-tabel tr.berciri { padding-bottom: 0; }
        .tnt-tabel tr.tnt-ciri { padding-top: 6px; border-top: 0; }
        .tnt-tabel td.aksi { padding-top: 10px; }
        .tnt-tabel td.aksi .tnt-tombol:not(.tnt-tombol--ikon) { flex: 1; }
        .tnt-saring select.tnt-isian { flex: 1 1 140px; }
        .tnt-dua { grid-template-columns: minmax(0, 1fr); }
        .tnt-bagian { padding: 18px 16px; }
        .tnt-simpan { padding: 12px 16px; }
    }
</style>
@endpush
@endonce
