{{-- Gaya formulir modul, menu, dan halaman lihat. Dasar warnanya sama dengan halaman daftar. --}}
@include('cms::backend.posts.style')
@push('styles')
<style>
    .frm-kepala { position: sticky; top: 50px; z-index: 1010; margin: -14px -20px 14px; padding: 14px 20px; background: #e5e5e5; }
    .frm-kepala.lekat { box-shadow: 0 6px 16px -10px rgba(15, 23, 42, .45); }
    .frm-kepala h1 { font-size: 21px; }
    .frm-info { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: center; margin-top: 4px; }
    .frm-belum { display: inline-flex; gap: 6px; align-items: center; color: #8a4b00; font-size: 13px; font-weight: 600; }
    .frm-belum::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: #d97706; }
    .frm-belum[hidden], .frm-belum:not([hidden]) ~ .frm-diubah { display: none; }
    .frm-kabar { position: fixed; right: 24px; bottom: 24px; z-index: 1040; max-width: min(360px, calc(100vw - 30px)); padding: 10px 14px; border-radius: 10px; background: #0f172a; color: #fff; font-size: 13px; font-weight: 600; opacity: 0; transform: translateY(8px); transition: opacity .2s, transform .2s; pointer-events: none; }
    .frm-kabar.muncul { opacity: 1; transform: none; }
    .frm-tahanan { display: flex; gap: 12px; align-items: flex-start; margin-bottom: 14px; padding: 12px 16px; border-radius: 12px; background: #fdf0d5; color: #7a4a00; overflow-wrap: anywhere; } .frm-tahanan i { margin-top: 3px; } .frm-tahanan--tolak { background: #fdebe9; color: #a92019; }
    .frm-cadangan { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: #fdf0d5; color: #6b4100; font-weight: 600; }
    .frm-cadangan span { flex: 1 1 240px; }
    .frm-badan { display: grid; grid-template-columns: minmax(0, 1fr) minmax(280px, 340px); gap: 16px; align-items: start; }
    .frm-utama, .frm-samping { min-width: 0; }

    .frm .editor-card, .frm .editor-sidebar-card, .frm .title-box-container { margin-bottom: 14px; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; }
    .frm .editor-card, .frm .editor-sidebar-card { padding: 16px; }
    .frm .title-box-container { padding: 14px 18px; }
    .frm .title-box-container:has(.autosize-title:focus) { border-color: var(--tnt-utama); }
    .frm .autosize-title { padding: 0 !important; border: 0 !important; outline: 0 !important; box-shadow: none !important; background: transparent !important; color: var(--tnt-teks) !important; font-size: 21px !important; font-weight: 700 !important; line-height: 1.4 !important; }
    .frm .autosize-title::placeholder { color: #64748b; font-weight: 500; }
    .frm .editor-sidebar-card-header { display: flex; gap: 9px; align-items: center; margin-bottom: 12px; font-size: 15px; font-weight: 700; }
    .frm .editor-sidebar-card-header i { width: 18px; text-align: center; }
    .frm details.editor-sidebar-card > summary { list-style: none; margin: 0; cursor: pointer; }
    .frm details.editor-sidebar-card > summary::-webkit-details-marker { display: none; }
    .frm details.editor-sidebar-card > summary::after { content: "\f107"; margin-left: auto; font-family: "Font Awesome 5 Free", "Font Awesome 6 Free", FontAwesome; font-weight: 900; color: #64748b; transition: transform .15s; }
    .frm details[open].editor-sidebar-card > summary { margin-bottom: 12px; }
    .frm details[open].editor-sidebar-card > summary::after { transform: rotate(180deg); }

    .frm .soft-label, .frm #custom-fields-container small[for], .frm .frm-label { display: block; margin: 0 0 6px; color: var(--tnt-teks); font-size: 14px; font-weight: 600; }
    .frm #custom-fields-container small[for] + br { display: none; }
    .frm #custom-fields-container small[for]:has(+ [required])::after, .frm #custom-fields-container small[for]:has(+ * [required])::after { content: " *"; color: #b42318; }
    .frm #custom-fields-container > .row > [class*=col-] { margin-bottom: 16px; }
    .frm .form-text { margin-top: 5px; color: var(--tnt-redup) !important; font-size: 13px; }
    .frm .form-control:not(.autosize-title) { min-height: 40px; border: 1px solid #cbd5e1; border-radius: 8px; color: var(--tnt-teks); font-size: 14px; }
    .frm .form-control:focus { border-color: var(--tnt-utama); }
    .frm .input-group > .form-control:not(:first-child) { border-top-left-radius: 0; border-bottom-left-radius: 0; }
    .frm .input-group > .form-control:not(:last-child) { border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .frm .custom-control-label { padding-top: 1px; font-size: 14px !important; font-weight: 500 !important; }
    .frm .bootstrap-select { width: 100% !important; margin-bottom: 14px; }
    .frm .bootstrap-select > button { min-height: 40px; border: 1px solid #cbd5e1 !important; border-radius: 8px; background: #fff !important; }
    .frm .select2-container .select2-selection--single { height: 40px !important; padding: 5px 6px !important; border: 1px solid #cbd5e1 !important; border-radius: 8px !important; }
    .frm .select2-container .select2-selection--single .select2-selection__arrow { height: 38px !important; }
    .frm .select2-container .select2-selection--multiple { min-height: 40px !important; padding: 3px 6px !important; border: 1px solid #cbd5e1 !important; border-radius: 8px !important; }
    .frm .select2-container .select2-selection--multiple .select2-selection__choice { padding: 3px 9px !important; border: 0 !important; border-radius: 6px !important; background: #eaf1fe !important; color: #1b4f99 !important; }
    .frm .note-editor.note-frame { overflow: hidden; border: 0 !important; border-radius: 12px !important; }
    .frm #custom-fields-container .note-editor.note-frame { border: 1px solid #cbd5e1 !important; border-radius: 8px !important; }
    .frm .note-editor .note-toolbar { padding: 8px 12px !important; border-bottom: 1px solid var(--tnt-garis) !important; background: #f8fafc !important; }

    .frm .post-url-card { display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: center; margin-bottom: 14px; padding: 10px 14px; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; }
    .frm .post-url-card a { color: var(--tnt-utama); overflow-wrap: anywhere; }
    .frm .post-url-card .pos-tanda { color: #475569; font-weight: 600; }
    .frm-slug { display: flex; flex: 1 1 100%; flex-wrap: wrap; gap: 8px; align-items: center; }
    .frm-slug input { flex: 1 1 200px; width: auto; }

    .frm .thumbnail-box { overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #f8fafc; }
    .frm .thumbnail-box > img { display: block; width: 100%; height: auto; }
    .frm .upload-overlay .global-file-wrapper { margin: 10px 0 0 !important; }
    .frm .upload-overlay .btn { width: 100%; min-height: 38px; margin: 0 !important; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font-size: 14px; font-weight: 600; }
    .frm .upload-overlay .btn:hover { background: #f1f5f9; }
    .frm .upload-overlay .btn-clear-gmedia::after { content: " Batalkan gambar baru"; }
    .frm .upload-overlay .media-preview-area { display: none !important; }

    .frm .form-control.is-invalid, .frm .baris-kurang { border-color: #dc2626 !important; }
    .frm .baris-kurang { outline: 1px solid #dc2626; }
    .frm-salah { margin: 6px 0 0; color: #b42318; font-size: 13px; font-weight: 600; }

    @media (max-width: 991px) { .frm-badan { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 767px) {
        .frm { padding-bottom: 70px; }
        .frm-kabar { right: 15px; bottom: 76px; }
        .frm-kepala { position: static; padding-block: 14px 0; }
        .frm-kepala .pos-kepala > i { display: none; }
        .pos.frm .tnt-atas .tnt-aksi { width: auto; }
        .frm-simpan { position: fixed; right: 0; bottom: 0; left: 0; z-index: 1020; display: flex; gap: 8px; padding: 10px 15px calc(10px + env(safe-area-inset-bottom)); border-top: 1px solid var(--tnt-garis); background: #fff; }
        .frm-simpan .tnt-tombol { flex: 1; }
    }
    @media (min-width: 768px) { .frm-simpan { display: contents; } }
    @media (max-width: 480px) { .frm-kepala { margin-inline: -15px; padding-inline: 15px; } }
</style>
@endpush
