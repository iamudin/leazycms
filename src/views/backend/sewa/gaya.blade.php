@push('styles')
<style>
    .swa-kepala > i { background: #ffe9d6 !important; color: #b4480b !important; }
    .swa-info { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 16px; margin-bottom: 16px; } .swa-info > div { padding: 16px; }
    .swa-info b { display: block; font-size: 15px; } .swa-info .besar { font-size: 24px; line-height: 1.3; font-variant-numeric: tabular-nums; }
    .swa-alamat { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 10px; } .swa-alamat .tnt-isian { flex: 1 1 240px; min-width: 0; width: auto; }
    .swa-orang { display: flex; gap: 12px; align-items: center; min-width: 0; } .swa-orang img { flex: none; width: 96px; height: 48px; object-fit: contain; border-radius: 6px; background: #f1f5f9; }
    .swa-orang > div { min-width: 0; overflow-wrap: anywhere; } .swa-orang a { color: inherit; font-weight: 600; }
    .swa-harga { display: grid; grid-template-columns: minmax(0, 1fr) repeat(2, minmax(120px, 170px)); gap: 8px 14px; align-items: center; padding: 14px 0; border-top: 1px solid #eef2f6; }
    .swa-harga:first-of-type { border-top: 0; padding-top: 0; } .swa-harga b { display: block; }
    .swa-harga label { margin: 0; font-size: 13px; font-weight: 400; color: var(--tnt-redup); }
    .swa-dua { display: grid; grid-template-columns: minmax(0, 1fr) clamp(290px, 30vw, 420px); gap: 16px; align-items: start; }
    .swa-dua dl { display: grid; grid-template-columns: 120px minmax(0, 1fr); gap: 10px 16px; margin: 0; } .swa-dua dt { color: var(--tnt-redup); font-weight: 400; } .swa-dua dd { margin: 0; overflow-wrap: anywhere; }
    .swa-gambar { display: block; max-width: 100%; max-height: 420px; margin: 0 auto; border-radius: 8px; } .swa-bingkai { padding: 12px; border-radius: 10px; background: #f1f5f9; }
    .swa-awas { margin: 0 0 16px; padding: 12px 14px; border-radius: 10px; background: #fdf0d5; color: #6b4100; font-size: 14px; }
    .swa-tombol { width: 100%; justify-content: center; } .swa-bagi { margin: 18px 0 0; padding-top: 18px; border-top: 1px solid #eef2f6; }
    .swa-bingkai .global-file-wrapper { margin: 0 !important; } .swa-bingkai .media-preview-wrapper img { max-width: 180px; max-height: 180px; border-radius: 6px; } .swa-bingkai .media-preview-wrapper a { display: block; margin-top: 8px; }
    .swa .set-saklar { padding: 14px 0 !important; } .swa .set-saklar:hover { background: none; }
    .swa .tnt-simpan { border: 1px solid var(--tnt-garis); border-radius: 12px; }
    @media (max-width: 991px) { .swa-dua, .swa-info { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 575px) { .swa-harga { grid-template-columns: 1fr 1fr; } .swa-harga > div:first-child { grid-column: 1 / -1; } .swa-dua dl { grid-template-columns: minmax(0, 1fr); gap: 2px; } .swa-dua dd { margin-bottom: 10px; } }
</style>
@endpush
