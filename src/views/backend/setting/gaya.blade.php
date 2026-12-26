{{-- Gaya bersama halaman Setting, Profile, dan Template. --}}
@push('styles')
<style>
    .set-kepala > i { background: #e8edf3 !important; color: #334155 !important; }
    .set .tnt-atur { grid-template-columns: 240px minmax(0, 1fr); gap: 20px; }
    .set .tnt-nav button { display: flex; gap: 10px; align-items: center; }
    .set .tnt-nav button i { width: 18px; font-size: 16px; text-align: center; }
    .set .tnt-bagian h2 { margin-bottom: 2px; }
    .set .tnt-bagian h2 + p { margin: 0 0 20px; }
    .set .tnt-bagian h3 i { margin-right: 6px; }
    .set textarea.tnt-isian { resize: vertical; }
    .set-akhiran { position: relative; } .set-akhiran input { padding-right: 90px; }
    .set-akhiran span { position: absolute; right: 14px; top: 10px; color: var(--tnt-redup); font-size: 13px; pointer-events: none; }
    .set-warna { width: 64px; height: 40px; padding: 4px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; cursor: pointer; }
    .set-daftar { border: 1px solid var(--tnt-garis); border-radius: 12px; overflow: hidden; }
    .set-daftar--dua { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 300px), 1fr)); gap: 1px; background: var(--tnt-garis); }
    .set-saklar.pos-saklar { display: flex; gap: 18px; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid #eef2f6; background: #fff; font-size: 14px; white-space: normal; transition: background-color .12s; }
    .set-saklar.pos-saklar:last-child { border-bottom: 0; } .set-daftar--dua .set-saklar { border-bottom: 0 !important; }
    .set-saklar:hover { background: #f5f8ff; }
    .set-saklar .set-teks { flex: 1; min-width: 0; width: auto; height: auto; border-radius: 0; background: none; }
    .set-saklar .set-teks::after { content: none; }
    .set-saklar .set-teks b, .set-saklar .set-teks small { display: block; }
    .set-saklar .set-teks small { margin-top: 2px; font-size: 13px; line-height: 1.45; }
    .set-gambar .set-bingkai { padding: 14px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; }
    .set-gambar .global-file-wrapper { margin: 0 !important; }
    .set-gambar .media-preview-wrapper { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
    .set-gambar .media-preview-wrapper img { max-width: 160px; height: 60px; object-fit: contain; border-radius: 6px; }
    .set-tiga { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 0 16px; }
    .set-hasil { max-width: 620px; margin-bottom: 20px; padding: 16px; border: 1px solid var(--tnt-garis); border-radius: 12px; font-family: Arial, sans-serif; }
    .set-hasil div { overflow-wrap: anywhere; }
    .set-hasil .j { margin: 3px 0; color: #1a0dab; font-size: 19px; line-height: 1.3; }
    .set-hasil .a { color: #4d5156; font-size: 13px; } .set-hasil .k { color: #4d5156; font-size: 14px; line-height: 1.5; }
    .set-hitung { float: right; color: var(--tnt-redup); font-size: 12px; font-weight: 400; } .set-hitung.lebih { color: #b45309; }
    .set-peringatan { margin: 0 0 18px; padding: 12px 14px; border-radius: 10px; background: #fdf0d5; color: #6b4100; font-size: 13px; }
    .set-dns { width: 100%; font-size: 13px; } .set-dns th, .set-dns td { padding: 9px 12px; border: 1px solid var(--tnt-garis); text-align: left; vertical-align: top; overflow-wrap: anywhere; } .set-dns th { background: #f8fafc; } .set-dns td:nth-child(-n+2) { white-space: nowrap; }
    .set .tnt-simpan [hidden] { display: none; }
    .set-belum { margin-right: auto; color: #b45309; font-size: 13px; font-weight: 600; }
    @media (max-width: 991px) { .set .tnt-atur { grid-template-columns: minmax(0, 1fr); gap: 12px; } }
</style>
@endpush
