{{--
    Widget aksesibilitas frontend. Disuntikkan middleware Web sebelum </body> jika
    opsi "Widget Aksesibilitas" (accessibility_widget) aktif di Pengaturan admin.

    Catatan:
    - <style> diletakkan sebelum markup, dan panel/backdrop memakai atribut hidden
      (display:none) selama tertutup. Dengan begitu panel tidak bisa "berkedip"
      terbuka lalu tertutup saat halaman dimuat atau saat navigasi SPA.
    - Aman untuk navigasi SPA: script ini dijalankan ulang di setiap halaman.
      Listener document/window dibersihkan oleh runtime CmsSpa, dan instance lama
      dihentikan lewat window.__lza11y.stop(). Kelas fitur di <html> dipertahankan
      runtime SPA dan diterapkan ulang dari localStorage.
    - HTML frontend diminify jadi satu baris: setiap statement JS wajib diakhiri
      titik koma, dan jangan memakai komentar // di dalam script.
--}}
@if(get_option('accessibility_widget') && get_option('accessibility_widget') == 'Y')
<style>
#lza11y, #lza11y *, #lza11y *::before, #lza11y *::after { box-sizing: border-box; }
#lza11y { font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; font-size: 14px; line-height: 1.45; color: #0f172a; -webkit-font-smoothing: antialiased; text-align: left; }
#lza11y [hidden] { display: none !important; }
#lza11y button { font: inherit; color: inherit; margin: 0; padding: 0; border: 0; background: none; box-shadow: none; text-transform: none; letter-spacing: normal; line-height: inherit; cursor: pointer; -webkit-appearance: none; appearance: none; -webkit-tap-highlight-color: transparent; }
#lza11y h2, #lza11y h3, #lza11y p { margin: 0; padding: 0; border: 0; background: none; font: inherit; color: inherit; letter-spacing: normal; text-transform: none; }
#lza11y svg { display: block; flex: none; width: 20px; height: 20px; }
#lza11y button:focus-visible, #lza11y input:focus-visible + .lza11y-switch { outline: 3px solid #f59e0b; outline-offset: 2px; }
#lza11y .lza11y-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

/* Tombol pembuka */
#lza11y .lza11y-fab { position: fixed; left: 0; top: 50%; transform: translateY(-50%); z-index: 99990; display: flex; align-items: center; gap: 0; height: 48px; padding: 0 12px 0 10px; border-radius: 0 999px 999px 0; background: linear-gradient(135deg, #2563eb, #4f46e5); color: #fff; box-shadow: 0 8px 24px rgba(37, 99, 235, .35), 0 2px 6px rgba(15, 23, 42, .15); transition: padding .25s ease, box-shadow .25s ease, gap .25s ease; }
#lza11y .lza11y-fab svg { width: 26px; height: 26px; }
#lza11y .lza11y-fab-label { max-width: 0; overflow: hidden; white-space: nowrap; font-weight: 600; font-size: 13px; transition: max-width .25s ease; }
#lza11y .lza11y-fab:hover, #lza11y .lza11y-fab:focus-visible { gap: 8px; padding-right: 16px; box-shadow: 0 10px 28px rgba(37, 99, 235, .45), 0 2px 6px rgba(15, 23, 42, .15); }
#lza11y .lza11y-fab:hover .lza11y-fab-label, #lza11y .lza11y-fab:focus-visible .lza11y-fab-label { max-width: 120px; }
#lza11y .lza11y-badge { position: absolute; top: -6px; right: -6px; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 999px; background: #f97316; color: #fff; border: 2px solid #fff; font-size: 11px; font-weight: 700; line-height: 16px; text-align: center; }

/* Backdrop & panel */
#lza11y .lza11y-backdrop { position: fixed; inset: 0; z-index: 99994; background: rgba(15, 23, 42, .45); opacity: 0; transition: opacity .25s ease; }
#lza11y .lza11y-panel { position: fixed; z-index: 99995; top: 12px; bottom: 12px; left: 12px; width: 400px; max-width: calc(100vw - 24px); display: flex; flex-direction: column; background: #fff; border-radius: 20px; box-shadow: 0 24px 60px rgba(15, 23, 42, .3); overflow: hidden; opacity: 0; transform: translateX(calc(-100% - 24px)); transition: transform .3s cubic-bezier(.2, .8, .2, 1), opacity .2s ease; }
#lza11y.is-open .lza11y-backdrop { opacity: 1; }
#lza11y.is-open .lza11y-panel { opacity: 1; transform: none; }

#lza11y .lza11y-head { display: flex; align-items: center; gap: 12px; padding: 16px 16px 16px 18px; background: linear-gradient(135deg, #2563eb, #4f46e5); color: #fff; }
#lza11y .lza11y-head-icon { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 12px; background: rgba(255, 255, 255, .18); }
#lza11y .lza11y-head-icon svg { width: 24px; height: 24px; }
#lza11y .lza11y-head-text { flex: 1; min-width: 0; }
#lza11y .lza11y-title { font-size: 17px; font-weight: 700; line-height: 1.2; }
#lza11y .lza11y-subtitle { font-size: 12.5px; opacity: .85; margin-top: 2px; }
#lza11y .lza11y-close { display: flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; background: rgba(255, 255, 255, .16); color: #fff; transition: background .2s; }
#lza11y .lza11y-close:hover { background: rgba(255, 255, 255, .28); }

#lza11y .lza11y-scroll { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 4px 16px 16px; background: #f8fafc; }
#lza11y .lza11y-section { margin-top: 16px; }
#lza11y .lza11y-section-title { display: flex; align-items: center; justify-content: space-between; margin: 0 2px 8px; font-size: 11.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #64748b; }

/* Profil cepat */
#lza11y .lza11y-profiles { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
#lza11y .lza11y-profile { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 14px; background: #fff; border: 1.5px solid #e2e8f0; text-align: left; transition: border-color .2s, background .2s, box-shadow .2s; }
#lza11y .lza11y-profile:hover { border-color: #93c5fd; box-shadow: 0 4px 12px rgba(37, 99, 235, .08); }
#lza11y .lza11y-profile-icon { display: flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 10px; background: #eff6ff; color: #2563eb; }
#lza11y .lza11y-profile-name { display: block; font-weight: 650; font-size: 13px; color: #0f172a; }
#lza11y .lza11y-profile-desc { display: block; font-size: 11.5px; color: #64748b; line-height: 1.3; }
#lza11y .lza11y-profile.is-on { border-color: #2563eb; background: #eff6ff; }
#lza11y .lza11y-profile.is-on .lza11y-profile-icon { background: #2563eb; color: #fff; }

/* Kartu umum */
#lza11y .lza11y-card { padding: 12px; border-radius: 14px; background: #fff; border: 1.5px solid #e2e8f0; }

/* Pembaca suara */
#lza11y .lza11y-tts-row { display: flex; gap: 8px; }
#lza11y .lza11y-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 42px; padding: 0 14px; border-radius: 12px; font-weight: 600; font-size: 13.5px; transition: background .2s, color .2s; }
#lza11y .lza11y-btn svg { width: 18px; height: 18px; }
#lza11y .lza11y-btn-primary { flex: 1; background: #2563eb; color: #fff; }
#lza11y .lza11y-btn-primary:hover { background: #1d4ed8; }
#lza11y .lza11y-btn-soft { flex: 1; background: #eff6ff; color: #1d4ed8; }
#lza11y .lza11y-btn-soft:hover { background: #dbeafe; }
#lza11y .lza11y-btn-danger { background: #fef2f2; color: #dc2626; }
#lza11y .lza11y-btn-danger:hover { background: #fee2e2; }
#lza11y .lza11y-tts-status { display: flex; align-items: center; gap: 8px; margin-top: 10px; font-size: 12.5px; color: #1d4ed8; }
#lza11y .lza11y-wave { display: flex; align-items: flex-end; gap: 2px; height: 14px; }
#lza11y .lza11y-wave i { display: block; width: 3px; height: 4px; border-radius: 2px; background: #2563eb; animation: lza11y-wave 1s ease-in-out infinite; }
#lza11y .lza11y-wave i:nth-child(2) { animation-delay: .15s; }
#lza11y .lza11y-wave i:nth-child(3) { animation-delay: .3s; }
#lza11y .lza11y-wave i:nth-child(4) { animation-delay: .45s; }
#lza11y.is-paused .lza11y-wave i { animation-play-state: paused; }
@keyframes lza11y-wave { 0%, 100% { height: 4px; } 50% { height: 14px; } }
#lza11y .lza11y-speed { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; font-size: 12.5px; color: #475569; }
#lza11y .lza11y-chips { display: flex; gap: 4px; padding: 3px; border-radius: 10px; background: #f1f5f9; }
#lza11y .lza11y-chip { min-width: 44px; height: 28px; padding: 0 8px; border-radius: 8px; font-size: 12px; font-weight: 600; color: #475569; }
#lza11y .lza11y-chip.is-on { background: #fff; color: #1d4ed8; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
#lza11y .lza11y-toggle { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; padding-top: 12px; border-top: 1px dashed #e2e8f0; cursor: pointer; }
#lza11y .lza11y-toggle-title { display: block; font-weight: 600; font-size: 13px; }
#lza11y .lza11y-toggle-desc { display: block; font-size: 11.5px; color: #64748b; }
#lza11y .lza11y-toggle input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
#lza11y .lza11y-switch { position: relative; flex: none; width: 42px; height: 24px; border-radius: 999px; background: #cbd5e1; transition: background .2s; }
#lza11y .lza11y-switch::after { content: ""; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(15, 23, 42, .25); transition: transform .2s; }
#lza11y .lza11y-toggle input:checked + .lza11y-switch { background: #2563eb; }
#lza11y .lza11y-toggle input:checked + .lza11y-switch::after { transform: translateX(18px); }

/* Ukuran teks */
#lza11y .lza11y-size { display: flex; align-items: center; gap: 10px; }
#lza11y .lza11y-size-btn { display: flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 12px; background: #eff6ff; color: #1d4ed8; font-weight: 700; transition: background .2s; }
#lza11y .lza11y-size-btn:hover:not(:disabled) { background: #dbeafe; }
#lza11y .lza11y-size-btn:disabled { opacity: .4; cursor: not-allowed; }
#lza11y .lza11y-size-mid { flex: 1; text-align: center; }
#lza11y .lza11y-size-value { display: block; font-weight: 700; font-size: 15px; }
#lza11y .lza11y-size-dots { display: flex; justify-content: center; gap: 4px; margin-top: 4px; }
#lza11y .lza11y-size-dots i { display: block; width: 18px; height: 4px; border-radius: 2px; background: #e2e8f0; }
#lza11y .lza11y-size-dots i.is-on { background: #2563eb; }

/* Petak fitur */
#lza11y .lza11y-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
#lza11y .lza11y-grid + .lza11y-grid, #lza11y .lza11y-card + .lza11y-grid { margin-top: 8px; }
#lza11y .lza11y-tile { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 84px; padding: 10px 6px; border-radius: 14px; background: #fff; border: 1.5px solid #e2e8f0; font-size: 12px; font-weight: 600; line-height: 1.25; color: #334155; text-align: center; transition: border-color .2s, background .2s, color .2s, box-shadow .2s; }
#lza11y .lza11y-tile svg { width: 22px; height: 22px; color: #2563eb; }
#lza11y .lza11y-tile:hover { border-color: #93c5fd; box-shadow: 0 4px 12px rgba(37, 99, 235, .08); }
#lza11y .lza11y-tile.is-on { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }
#lza11y .lza11y-tile.is-on::after { content: ""; position: absolute; top: 6px; right: 6px; width: 16px; height: 16px; border-radius: 50%; background: #2563eb url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center / 10px no-repeat; }

/* Daftar judul */
#lza11y .lza11y-back { display: inline-flex; align-items: center; gap: 6px; margin-top: 14px; padding: 6px 10px 6px 6px; border-radius: 10px; font-weight: 600; color: #1d4ed8; }
#lza11y .lza11y-back:hover { background: #eff6ff; }
#lza11y .lza11y-hlist { display: flex; flex-direction: column; gap: 6px; margin-top: 10px; }
#lza11y .lza11y-hitem { display: flex; align-items: flex-start; gap: 8px; width: 100%; padding: 10px 12px; border-radius: 12px; background: #fff; border: 1.5px solid #e2e8f0; text-align: left; font-size: 13px; color: #0f172a; transition: border-color .2s, background .2s; }
#lza11y .lza11y-hitem:hover { border-color: #93c5fd; background: #f8fbff; }
#lza11y .lza11y-hitem.lza11y-h3 { margin-left: 14px; }
#lza11y .lza11y-hitem.lza11y-h4 { margin-left: 28px; }
#lza11y .lza11y-htag { flex: none; padding: 1px 6px; border-radius: 6px; background: #eff6ff; color: #1d4ed8; font-size: 11px; font-weight: 700; }
#lza11y .lza11y-empty { padding: 16px; text-align: center; color: #64748b; }

#lza11y .lza11y-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 16px; border-top: 1px solid #e2e8f0; background: #fff; }
#lza11y .lza11y-reset { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 12px; border-radius: 10px; background: #f1f5f9; color: #334155; font-weight: 600; font-size: 13px; transition: background .2s; }
#lza11y .lza11y-reset svg { width: 16px; height: 16px; }
#lza11y .lza11y-reset:hover { background: #e2e8f0; }
#lza11y .lza11y-hint { font-size: 11.5px; color: #94a3b8; }
#lza11y kbd { display: inline-block; padding: 1px 5px; border-radius: 5px; border: 1px solid #cbd5e1; background: #f8fafc; font-family: inherit; font-size: 11px; font-weight: 600; line-height: 1.4; color: #475569; }

/* Garis & masker bantu baca */
#lza11y .lza11y-ruler { position: fixed; left: 0; right: 0; top: 0; z-index: 99980; height: 10px; margin-top: -5px; background: rgba(250, 204, 21, .35); border-top: 2px solid #eab308; border-bottom: 2px solid #eab308; pointer-events: none; will-change: transform; }
#lza11y .lza11y-mask { position: fixed; left: 0; right: 0; z-index: 99980; background: rgba(15, 23, 42, .6); pointer-events: none; }
#lza11y .lza11y-mask-top { top: 0; height: 40vh; }
#lza11y .lza11y-mask-bottom { bottom: 0; top: 60vh; }

@media (max-width: 640px) {
    #lza11y .lza11y-fab { height: 44px; padding: 0 10px 0 8px; }
    #lza11y .lza11y-fab svg { width: 24px; height: 24px; }
    #lza11y .lza11y-panel { top: auto; left: 0; right: 0; bottom: 0; width: auto; max-width: none; max-height: 88vh; max-height: 88dvh; border-radius: 20px 20px 0 0; transform: translateY(100%); }
    #lza11y .lza11y-hint { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    #lza11y *, #lza11y *::before, #lza11y *::after { transition: none !important; animation: none !important; }
}
@media print { #lza11y { display: none !important; } }

/* ==== Fitur yang diterapkan ke halaman (kelas di elemen <html>) ==== */
html.lza11y-spacing body :not(#lza11y):not(#lza11y *) { letter-spacing: .12em !important; word-spacing: .16em !important; line-height: 1.8 !important; }
html.lza11y-font body :not(#lza11y):not(#lza11y *):not(i):not(svg):not(svg *):not([class*="fa-"]):not([class^="fa"]):not([class*=" fa"]):not([class*="icon"]):not([class*="Icon"]):not([class^="bi"]):not([class*=" bi"]):not(.material-icons):not(.material-symbols-outlined) { font-family: "Lexend", Verdana, Tahoma, sans-serif !important; }
html.lza11y-links body a:not(#lza11y *) { text-decoration: underline !important; text-underline-offset: 3px; outline: 2px solid #f59e0b !important; outline-offset: 2px; background-color: #fef3c7 !important; color: #111827 !important; border-radius: 2px; }
html.lza11y-cursor, html.lza11y-cursor * { cursor: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='44' height='44' viewBox='0 0 24 24'%3E%3Cpath d='M4 2.5l15 7.2-6.6 1.9-2.6 6.4z' fill='%23111827' stroke='%23ffffff' stroke-width='1.4' stroke-linejoin='round'/%3E%3C/svg%3E") 7 5, auto !important; }
html.lza11y-cursor a, html.lza11y-cursor a *, html.lza11y-cursor button, html.lza11y-cursor button *, html.lza11y-cursor [role="button"], html.lza11y-cursor label, html.lza11y-cursor select { cursor: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='44' height='44' viewBox='0 0 24 24'%3E%3Cpath d='M9 11V4.5a1.5 1.5 0 0 1 3 0V10m0-1.5a1.5 1.5 0 0 1 3 0V10m0-.5a1.5 1.5 0 0 1 3 0V11m0-.5a1.5 1.5 0 0 1 3 0V15a7 7 0 0 1-7 7h-1.2a7 7 0 0 1-5.6-2.8L3.6 15.6a1.6 1.6 0 0 1 2.4-2.1L9 16' fill='%23111827' stroke='%23ffffff' stroke-width='1.3' stroke-linejoin='round'/%3E%3C/svg%3E") 19 5, pointer !important; }
html.lza11y-noanim body *:not(#lza11y *), html.lza11y-noanim body *:not(#lza11y *)::before, html.lza11y-noanim body *:not(#lza11y *)::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
html.lza11y-noanim { scroll-behavior: auto !important; }
html.lza11y-noimg body img:not(#lza11y *), html.lza11y-noimg body picture, html.lza11y-noimg body video, html.lza11y-noimg body canvas { visibility: hidden !important; }
html.lza11y-noimg body [style*="background-image"] { background-image: none !important; }

html.lza11y-dark body, html.lza11y-dark body :not(#lza11y):not(#lza11y *) { background-color: #000 !important; color: #fff !important; border-color: #6b7280 !important; box-shadow: none !important; text-shadow: none !important; }
html.lza11y-dark body a:not(#lza11y *), html.lza11y-dark body a:not(#lza11y *) * { color: #fde047 !important; }
html.lza11y-dark body :is(input, textarea, select):not(#lza11y *) { border: 1px solid #fff !important; }
html.lza11y-light body, html.lza11y-light body :not(#lza11y):not(#lza11y *) { background-color: #fff !important; color: #000 !important; border-color: #111 !important; box-shadow: none !important; text-shadow: none !important; }
html.lza11y-light body a:not(#lza11y *), html.lza11y-light body a:not(#lza11y *) * { color: #0033cc !important; text-decoration: underline !important; }
html.lza11y-mono { filter: grayscale(1) !important; }
html.lza11y-lowsat { filter: saturate(.35) !important; }
html.lza11y-invert { filter: invert(1) hue-rotate(180deg) !important; }
html.lza11y-invert body img, html.lza11y-invert body picture, html.lza11y-invert body video, html.lza11y-invert body iframe, html.lza11y-invert body [style*="background-image"], html.lza11y-invert #lza11y > * { filter: invert(1) hue-rotate(180deg) !important; }

.lza11y-reading { background-color: #fef08a !important; color: #111827 !important; outline: 2px solid #eab308 !important; outline-offset: 2px; border-radius: 4px; }
.lza11y-flash { outline: 3px solid #2563eb !important; outline-offset: 4px; border-radius: 4px; }
</style>
<div id="lza11y">
    <button type="button" class="lza11y-fab" aria-haspopup="dialog" aria-expanded="false" aria-controls="lza11yPanel" title="Aksesibilitas (Alt + A)" data-act="toggle">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="6.9" r="1.5" fill="currentColor" stroke="none"/><path d="M7 9.7c1.6.5 3.3.8 5 .8s3.4-.3 5-.8"/><path d="M12 10.5v3.4"/><path d="m9.5 18.3 2.5-4.4 2.5 4.4"/></svg>
        <span class="lza11y-fab-label">Aksesibilitas</span>
        <span class="lza11y-badge" hidden></span>
    </button>

    <div class="lza11y-backdrop" data-act="close" hidden></div>

    <div class="lza11y-panel" id="lza11yPanel" role="dialog" aria-modal="true" aria-labelledby="lza11yTitle" hidden>
        <div class="lza11y-head">
            <div class="lza11y-head-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="6.9" r="1.5" fill="currentColor" stroke="none"/><path d="M7 9.7c1.6.5 3.3.8 5 .8s3.4-.3 5-.8"/><path d="M12 10.5v3.4"/><path d="m9.5 18.3 2.5-4.4 2.5 4.4"/></svg>
            </div>
            <div class="lza11y-head-text">
                <h2 class="lza11y-title" id="lza11yTitle">Aksesibilitas</h2>
                <p class="lza11y-subtitle">Sesuaikan tampilan sesuai kebutuhan Anda</p>
            </div>
            <button type="button" class="lza11y-close" data-act="close" aria-label="Tutup menu aksesibilitas">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="lza11y-scroll">
            <div data-view="main">
                <div class="lza11y-section">
                    <h3 class="lza11y-section-title">Profil Cepat</h3>
                    <div class="lza11y-profiles">
                        <button type="button" class="lza11y-profile" data-profile="lowvision" aria-pressed="false">
                            <span class="lza11y-profile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></span>
                            <span><span class="lza11y-profile-name">Low Vision</span><span class="lza11y-profile-desc">Teks besar, tautan jelas</span></span>
                        </button>
                        <button type="button" class="lza11y-profile" data-profile="disleksia" aria-pressed="false">
                            <span class="lza11y-profile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2Z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7Z"/></svg></span>
                            <span><span class="lza11y-profile-name">Disleksia</span><span class="lza11y-profile-desc">Font &amp; jarak mudah dibaca</span></span>
                        </button>
                        <button type="button" class="lza11y-profile" data-profile="fokus" aria-pressed="false">
                            <span class="lza11y-profile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg></span>
                            <span><span class="lza11y-profile-name">Fokus</span><span class="lza11y-profile-desc">Kurangi gangguan visual</span></span>
                        </button>
                        <button type="button" class="lza11y-profile" data-profile="lansia" aria-pressed="false">
                            <span class="lza11y-profile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/></svg></span>
                            <span><span class="lza11y-profile-name">Lansia</span><span class="lza11y-profile-desc">Teks &amp; kursor besar</span></span>
                        </button>
                    </div>
                </div>

                <div class="lza11y-section">
                    <h3 class="lza11y-section-title">Pembaca Suara</h3>
                    <div class="lza11y-card">
                        <div class="lza11y-tts-row">
                            <button type="button" class="lza11y-btn lza11y-btn-primary" data-act="tts-play">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15a1 1 0 0 0 1.5.86l12-7.5a1 1 0 0 0 0-1.72l-12-7.5A1 1 0 0 0 7 4.5Z"/></svg>
                                <span>Bacakan Halaman</span>
                            </button>
                            <button type="button" class="lza11y-btn lza11y-btn-soft" data-act="tts-pause" hidden>
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4.5" width="4" height="15" rx="1"/><rect x="14" y="4.5" width="4" height="15" rx="1"/></svg>
                                <span data-pause-label>Jeda</span>
                            </button>
                            <button type="button" class="lza11y-btn lza11y-btn-danger" data-act="tts-stop" aria-label="Hentikan suara" hidden>
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="5" y="5" width="14" height="14" rx="2"/></svg>
                                <span>Stop</span>
                            </button>
                        </div>
                        <div class="lza11y-tts-status" hidden>
                            <span class="lza11y-wave" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                            <span data-tts-text>Sedang membacakan…</span>
                        </div>
                        <div class="lza11y-speed">
                            <span>Kecepatan</span>
                            <div class="lza11y-chips" role="group" aria-label="Kecepatan suara">
                                <button type="button" class="lza11y-chip" data-speed="0.75">0.75x</button>
                                <button type="button" class="lza11y-chip" data-speed="1">1x</button>
                                <button type="button" class="lza11y-chip" data-speed="1.25">1.25x</button>
                                <button type="button" class="lza11y-chip" data-speed="1.5">1.5x</button>
                            </div>
                        </div>
                        <label class="lza11y-toggle">
                            <span>
                                <span class="lza11y-toggle-title">Bacakan teks yang diblok</span>
                                <span class="lza11y-toggle-desc">Sorot kalimat apa saja untuk mendengarkannya</span>
                            </span>
                            <input type="checkbox" data-act="read-selection">
                            <span class="lza11y-switch" aria-hidden="true"></span>
                        </label>
                    </div>
                </div>

                <div class="lza11y-section">
                    <h3 class="lza11y-section-title">Teks</h3>
                    <div class="lza11y-card">
                        <div class="lza11y-size">
                            <button type="button" class="lza11y-size-btn" data-act="font-dec" aria-label="Perkecil teks">A-</button>
                            <div class="lza11y-size-mid">
                                <span class="lza11y-size-value" data-size-label>100%</span>
                                <span class="lza11y-size-dots" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
                            </div>
                            <button type="button" class="lza11y-size-btn" data-act="font-inc" aria-label="Perbesar teks">A+</button>
                        </div>
                    </div>
                    <div class="lza11y-grid">
                        <button type="button" class="lza11y-tile" data-feat="spacing" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 6H3M21 12H3M21 18H3"/><path d="m6 9-3 3 3 3M18 9l3 3-3 3"/></svg>
                            <span>Jarak Teks</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="font" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20 9.5 5h1L16 20"/><path d="M6.2 14h7.6"/><path d="M17 11.5c.6-.9 1.6-1.4 2.6-1.2 1 .2 1.4.9 1.4 2V20"/><path d="M21 15.5c-2.5-.3-4.5.4-4.5 2.3 0 1.4 1.2 2.4 2.6 2.1 1.1-.2 1.9-1.1 1.9-2.3"/></svg>
                            <span>Font Mudah Dibaca</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="links" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/></svg>
                            <span>Sorot Tautan</span>
                        </button>
                    </div>
                </div>

                <div class="lza11y-section">
                    <h3 class="lza11y-section-title">Warna &amp; Kontras</h3>
                    <div class="lza11y-grid">
                        <button type="button" class="lza11y-tile" data-color="dark" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a10 10 0 0 1 0 20Z" fill="currentColor"/></svg>
                            <span>Kontras Gelap</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-color="light" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                            <span>Kontras Terang</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-color="mono" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.7 6.3 8.4a8 8 0 1 0 11.4 0Z"/><path d="M12 2.7V21"/></svg>
                            <span>Monokrom</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-color="lowsat" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.7 6.3 8.4a8 8 0 1 0 11.4 0Z"/></svg>
                            <span>Warna Lembut</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-color="invert" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M3 21 21 3"/><path d="M21 7v10a4 4 0 0 1-4 4H7Z" fill="currentColor"/></svg>
                            <span>Balik Warna</span>
                        </button>
                    </div>
                </div>

                <div class="lza11y-section">
                    <h3 class="lza11y-section-title">Navigasi &amp; Fokus</h3>
                    <div class="lza11y-grid">
                        <button type="button" class="lza11y-tile" data-feat="cursor" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 3 7 17 2.5-7.4L21 10Z"/></svg>
                            <span>Kursor Besar</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="ruler" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12h20"/><path d="M6 8v8M18 8v8"/></svg>
                            <span>Garis Baca</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="mask" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M3 9h18M3 15h18"/></svg>
                            <span>Masker Baca</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="noanim" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M10 15V9M14 15V9"/></svg>
                            <span>Hentikan Animasi</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-feat="noimg" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 2 20 20"/><path d="M9 3h10a2 2 0 0 1 2 2v10"/><path d="M21 21H5a2 2 0 0 1-2-2V5"/><path d="m3 16 5-5 4 4"/></svg>
                            <span>Sembunyikan Gambar</span>
                        </button>
                        <button type="button" class="lza11y-tile" data-act="headings">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6h12M9 12h12M9 18h12"/><path d="M4 6h.01M4 12h.01M4 18h.01"/></svg>
                            <span>Struktur Halaman</span>
                        </button>
                    </div>
                </div>
            </div>

            <div data-view="headings" hidden>
                <button type="button" class="lza11y-back" data-act="back">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span>Kembali</span>
                </button>
                <div class="lza11y-hlist"></div>
            </div>
        </div>

        <div class="lza11y-foot">
            <button type="button" class="lza11y-reset" data-act="reset">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                <span>Reset Semua</span>
            </button>
            <span class="lza11y-hint">Buka cepat: <kbd>Alt</kbd> + <kbd>A</kbd></span>
        </div>
    </div>

    <div class="lza11y-ruler" hidden></div>
    <div class="lza11y-mask lza11y-mask-top" hidden></div>
    <div class="lza11y-mask lza11y-mask-bottom" hidden></div>
    <div class="lza11y-sr" aria-live="polite"></div>
</div>
<script>
(function () {
    var root = document.getElementById('lza11y');
    if (!root) return;

    /* Hentikan instance halaman sebelumnya (navigasi SPA), mis. suara yang masih berjalan. */
    if (window.__lza11y && typeof window.__lza11y.stop === 'function') {
        try { window.__lza11y.stop(); } catch (e) {}
    }

    var html = document.documentElement;
    var KEY = 'lza11y:v2';
    var TTS_URL = '{{ url('lz-tts') }}';
    var FEATS = ['spacing', 'font', 'links', 'cursor', 'ruler', 'mask', 'noanim', 'noimg'];
    var COLORS = ['dark', 'light', 'mono', 'lowsat', 'invert'];
    var LEVELS = [-1, 0, 1, 2, 3];
    var SCALES = { '-1': 0.9, '0': 1, '1': 1.15, '2': 1.3, '3': 1.5 };
    var PROFILES = {
        lowvision: { name: 'Low Vision', font: 2, feats: ['links', 'cursor'] },
        disleksia: { name: 'Disleksia', font: 1, feats: ['font', 'spacing', 'ruler'] },
        fokus: { name: 'Fokus', font: 0, feats: ['noanim', 'mask'] },
        lansia: { name: 'Lansia', font: 2, feats: ['cursor', 'spacing', 'links'] }
    };
    var NAMES = {
        spacing: 'Jarak teks', font: 'Font mudah dibaca', links: 'Sorot tautan', cursor: 'Kursor besar',
        ruler: 'Garis baca', mask: 'Masker baca', noanim: 'Hentikan animasi', noimg: 'Sembunyikan gambar',
        dark: 'Kontras gelap', light: 'Kontras terang', mono: 'Monokrom', lowsat: 'Warna lembut', invert: 'Balik warna'
    };

    function defaults() {
        return { font: 0, feats: {}, color: '', speed: 1, readSel: false, profile: '' };
    }

    var state = defaults();
    try {
        var saved = JSON.parse(localStorage.getItem(KEY) || 'null');
        if (saved && typeof saved === 'object') {
            state = Object.assign(defaults(), saved);
            if (!state.feats || typeof state.feats !== 'object') state.feats = {};
            if (LEVELS.indexOf(state.font) < 0) state.font = 0;
            if (COLORS.indexOf(state.color) < 0) state.color = '';
            state.speed = Number(state.speed) || 1;
        }
    } catch (e) {}

    function q(sel) { return root.querySelector(sel); }
    function qa(sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

    var fab = q('.lza11y-fab');
    var panel = q('.lza11y-panel');
    var backdrop = q('.lza11y-backdrop');
    var badge = q('.lza11y-badge');
    var live = q('.lza11y-sr');
    var ruler = q('.lza11y-ruler');
    var maskTop = q('.lza11y-mask-top');
    var maskBottom = q('.lza11y-mask-bottom');
    var readSelInput = q('[data-act="read-selection"]');
    var ttsStatus = q('.lza11y-tts-status');
    var ttsText = q('[data-tts-text]');
    var pauseLabel = q('[data-pause-label]');

    function announce(msg) {
        live.textContent = '';
        setTimeout(function () { live.textContent = msg; }, 30);
    }

    function save() {
        try { localStorage.setItem(KEY, JSON.stringify(state)); } catch (e) {}
    }

    /* ---------- Terapkan pengaturan ke halaman ---------- */
    function applyFont() {
        html.style.removeProperty('font-size');
        if (state.font !== 0) {
            var base = parseFloat(window.getComputedStyle(html).fontSize) || 16;
            html.style.setProperty('font-size', (base * (SCALES[state.font] || 1)) + 'px');
        }
        if (html.getAttribute('style') === '') html.removeAttribute('style');
    }

    var fontLoaded = false;
    function loadFont() {
        if (fontLoaded || document.getElementById('lza11y-font')) { fontLoaded = true; return; }
        var link = document.createElement('link');
        link.id = 'lza11y-font';
        link.rel = 'stylesheet';
        link.href = 'https://fonts.googleapis.com/css2?family=Lexend:wght@400;600;700&display=swap';
        document.head.appendChild(link);
        fontLoaded = true;
    }

    function applyPage() {
        applyFont();
        FEATS.forEach(function (f) { html.classList.toggle('lza11y-' + f, !!state.feats[f]); });
        COLORS.forEach(function (c) { html.classList.toggle('lza11y-' + c, state.color === c); });
        if (state.feats.font) loadFont();
        ruler.hidden = !state.feats.ruler;
        maskTop.hidden = maskBottom.hidden = !state.feats.mask;
    }

    function syncUI() {
        qa('[data-feat]').forEach(function (b) { setOn(b, !!state.feats[b.getAttribute('data-feat')]); });
        qa('[data-color]').forEach(function (b) { setOn(b, state.color === b.getAttribute('data-color')); });
        qa('[data-profile]').forEach(function (b) { setOn(b, state.profile === b.getAttribute('data-profile')); });
        qa('[data-speed]').forEach(function (b) { setOn(b, Number(b.getAttribute('data-speed')) === state.speed); });
        readSelInput.checked = !!state.readSel;

        var idx = LEVELS.indexOf(state.font);
        q('[data-size-label]').textContent = Math.round((SCALES[state.font] || 1) * 100) + '%';
        qa('.lza11y-size-dots i').forEach(function (d, i) { d.classList.toggle('is-on', i <= idx); });
        q('[data-act="font-dec"]').disabled = idx <= 0;
        q('[data-act="font-inc"]').disabled = idx >= LEVELS.length - 1;

        var count = (state.font !== 0 ? 1 : 0) + (state.color ? 1 : 0) + (state.readSel ? 1 : 0);
        FEATS.forEach(function (f) { if (state.feats[f]) count++; });
        badge.hidden = count === 0;
        badge.textContent = count;
    }

    function setOn(el, on) {
        el.classList.toggle('is-on', on);
        if (el.hasAttribute('aria-pressed')) el.setAttribute('aria-pressed', on ? 'true' : 'false');
    }

    function commit() {
        save();
        applyPage();
        syncUI();
    }

    /* ---------- Buka / tutup panel ---------- */
    var closeTimer = null;
    var lastFocus = null;

    function isOpen() { return root.classList.contains('is-open'); }

    function openPanel() {
        clearTimeout(closeTimer);
        lastFocus = document.activeElement;
        panel.hidden = false;
        backdrop.hidden = false;
        void panel.offsetWidth;
        root.classList.add('is-open');
        fab.setAttribute('aria-expanded', 'true');
        try { q('.lza11y-close').focus({ preventScroll: true }); } catch (e) {}
    }

    function closePanel(restoreFocus) {
        if (!isOpen()) return;
        root.classList.remove('is-open');
        fab.setAttribute('aria-expanded', 'false');
        clearTimeout(closeTimer);
        closeTimer = setTimeout(function () {
            if (isOpen()) return;
            panel.hidden = true;
            backdrop.hidden = true;
            showView('main');
        }, 320);
        if (restoreFocus !== false && lastFocus && typeof lastFocus.focus === 'function') {
            try { lastFocus.focus({ preventScroll: true }); } catch (e) {}
        }
    }

    function showView(name) {
        qa('[data-view]').forEach(function (v) { v.hidden = v.getAttribute('data-view') !== name; });
        var sc = q('.lza11y-scroll');
        if (sc) sc.scrollTop = 0;
    }

    function focusables() {
        return Array.prototype.filter.call(
            panel.querySelectorAll('button:not([disabled]), input:not([disabled]), a[href]'),
            function (el) { return el.offsetParent !== null || el.type === 'checkbox'; }
        );
    }

    /* ---------- Struktur halaman (daftar judul) ---------- */
    function buildHeadings() {
        var list = q('.lza11y-hlist');
        list.innerHTML = '';
        var hs = Array.prototype.filter.call(document.querySelectorAll('h1, h2, h3, h4'), function (h) {
            return !root.contains(h) && h.offsetParent !== null && h.textContent.trim() !== '';
        });
        if (!hs.length) {
            list.innerHTML = '<p class="lza11y-empty">Tidak ada judul di halaman ini.</p>';
            return;
        }
        hs.forEach(function (h) {
            var lvl = Number(h.tagName.charAt(1));
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'lza11y-hitem lza11y-h' + lvl;
            var tag = document.createElement('span');
            tag.className = 'lza11y-htag';
            tag.textContent = 'H' + lvl;
            var txt = document.createElement('span');
            txt.textContent = h.textContent.trim().replace(/\s+/g, ' ');
            b.appendChild(tag);
            b.appendChild(txt);
            b.addEventListener('click', function () { goToHeading(h); });
            list.appendChild(b);
        });
    }

    function goToHeading(h) {
        closePanel(false);
        setTimeout(function () {
            try { h.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) { h.scrollIntoView(); }
            if (!h.hasAttribute('tabindex')) h.setAttribute('tabindex', '-1');
            try { h.focus({ preventScroll: true }); } catch (e) {}
            h.classList.add('lza11y-flash');
            setTimeout(function () { h.classList.remove('lza11y-flash'); }, 2200);
        }, 60);
    }

    /* ---------- Pembaca suara (suara Indonesia bawaan browser, atau audio /lz-tts) ---------- */
    var synth = window.speechSynthesis || null;
    var tts = { on: false, paused: false, queue: [], sub: [], audio: null, el: null };

    function indonesianVoice() {
        if (!synth || /firefox/i.test(navigator.userAgent)) return null;
        var voices = synth.getVoices() || [];
        for (var i = 0; i < voices.length; i++) {
            var lang = (voices[i].lang || '').toLowerCase().replace('_', '-');
            var name = (voices[i].name || '').toLowerCase();
            if (lang === 'id-id' || lang === 'id' || name.indexOf('indonesia') > -1) return voices[i];
        }
        return null;
    }
    if (synth) { try { synth.getVoices(); } catch (e) {} }

    function splitText(text) {
        var out = [];
        text.replace(/([.!?;:,\n])\s+/g, '$1\u0001').split('\u0001').forEach(function (s) {
            s = s.trim();
            if (!s) return;
            if (s.length <= 160) { out.push(s); return; }
            var buf = '';
            s.split(' ').forEach(function (w) {
                if ((buf + ' ' + w).length <= 160) { buf = buf ? buf + ' ' + w : w; }
                else { if (buf) out.push(buf); buf = w; }
            });
            if (buf) out.push(buf);
        });
        return out;
    }

    function once(fn) {
        var done = false;
        return function () { if (done) return; done = true; fn(); };
    }

    function speakWithSynth(text, voice, next) {
        var u = new SpeechSynthesisUtterance(text);
        u.lang = 'id-ID';
        if (voice) u.voice = voice;
        u.rate = state.speed;
        u.onend = next;
        u.onerror = next;
        synth.speak(u);
    }

    function speakChunk(text, done) {
        var next = once(done);
        var voice = indonesianVoice();
        if (voice) { speakWithSynth(text, voice, next); return; }

        var audio = new Audio(TTS_URL + '?text=' + encodeURIComponent(text));
        audio.playbackRate = state.speed;
        tts.audio = audio;
        var fail = once(function () {
            if (tts.audio === audio) tts.audio = null;
            if (!tts.on) return;
            if (synth) speakWithSynth(text, null, next); else next();
        });
        audio.onended = function () { if (tts.audio === audio) tts.audio = null; next(); };
        audio.onerror = fail;
        var p = audio.play();
        if (p && typeof p.catch === 'function') p.catch(fail);
    }

    function clearHighlight() {
        if (tts.el) { tts.el.classList.remove('lza11y-reading'); tts.el = null; }
    }

    function nextSub() {
        if (!tts.on || tts.paused) return;
        if (!tts.sub.length) { nextPara(); return; }
        speakChunk(tts.sub.shift(), function () { if (tts.on && !tts.paused) nextSub(); });
    }

    function nextPara() {
        clearHighlight();
        if (!tts.queue.length) { stopSpeech(); return; }
        var item = tts.queue.shift();
        if (item.el) {
            tts.el = item.el;
            item.el.classList.add('lza11y-reading');
            try { item.el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } catch (e) {}
        }
        tts.sub = splitText(item.text);
        nextSub();
    }

    function syncTts(msg) {
        root.classList.toggle('is-speaking', tts.on);
        root.classList.toggle('is-paused', tts.on && tts.paused);
        q('[data-act="tts-play"]').hidden = tts.on;
        q('[data-act="tts-pause"]').hidden = !tts.on;
        q('[data-act="tts-stop"]').hidden = !tts.on;
        ttsStatus.hidden = !tts.on;
        pauseLabel.textContent = tts.paused ? 'Lanjutkan' : 'Jeda';
        if (msg) ttsText.textContent = msg;
    }

    function stopSpeech() {
        tts.on = false;
        tts.paused = false;
        tts.queue = [];
        tts.sub = [];
        if (synth) { try { synth.cancel(); } catch (e) {} }
        if (tts.audio) { try { tts.audio.pause(); } catch (e) {} tts.audio = null; }
        clearHighlight();
        syncTts();
    }

    function collectChunks() {
        var sel = 'h1, h2, h3, h4, h5, p, li, blockquote, figcaption';
        var box = document.querySelector('article, [role="main"], main, .post-content, .entry-content, .news-content, .detail-content') || document.body;
        var chunks = [];
        var h1 = document.querySelector('h1');
        if (h1 && !box.contains(h1) && !root.contains(h1) && h1.textContent.trim()) {
            chunks.push({ text: h1.textContent.trim(), el: h1 });
        }
        Array.prototype.forEach.call(box.querySelectorAll(sel), function (el) {
            if (root.contains(el) || el.closest('nav, header, footer, aside, script, style, noscript, [aria-hidden="true"]')) return;
            if (el.offsetParent === null) return;
            if (el.querySelector('p, li, h1, h2, h3, h4, h5, blockquote')) return;
            var text = (el.innerText || el.textContent || '').trim();
            if (text.length > 2) chunks.push({ text: text, el: el });
        });
        return chunks;
    }

    function startReading(chunks, msg) {
        stopSpeech();
        if (!chunks.length) {
            syncTts();
            announce('Tidak ada teks yang dapat dibacakan di halaman ini.');
            ttsStatus.hidden = false;
            ttsText.textContent = 'Tidak ada teks yang dapat dibacakan.';
            return;
        }
        tts.on = true;
        tts.queue = chunks;
        syncTts(msg);
        nextPara();
    }

    function togglePause() {
        if (!tts.on) return;
        if (tts.paused) {
            tts.paused = false;
            syncTts('Sedang membacakan…');
            if (tts.audio) { var pp = tts.audio.play(); if (pp && typeof pp.catch === 'function') pp.catch(function () {}); }
            else if (synth && synth.speaking) { synth.resume(); }
            else { nextSub(); }
        } else {
            tts.paused = true;
            syncTts('Dijeda');
            if (tts.audio) { tts.audio.pause(); }
            else if (synth) { synth.pause(); }
        }
    }

    function readSelection(target) {
        if (!state.readSel) return;
        if (target && target.closest && target.closest('#lza11y')) return;
        var s = window.getSelection ? String(window.getSelection()).trim() : '';
        if (s.length < 2) return;
        startReading([{ text: s, el: null }], 'Membacakan teks terpilih…');
    }

    /* ---------- Garis & masker baca ---------- */
    var MASK_GAP = 70;
    function moveGuides(y) {
        if (state.feats.ruler) ruler.style.transform = 'translateY(' + y + 'px)';
        if (state.feats.mask) {
            maskTop.style.height = Math.max(0, y - MASK_GAP) + 'px';
            maskBottom.style.top = (y + MASK_GAP) + 'px';
        }
    }

    /* ---------- Aksi ---------- */
    function toggleFeat(f) {
        state.feats[f] = !state.feats[f];
        state.profile = '';
        commit();
        if ((f === 'ruler' || f === 'mask') && state.feats[f]) moveGuides(window.innerHeight / 2);
        announce(NAMES[f] + (state.feats[f] ? ' aktif' : ' nonaktif'));
    }

    function setColor(c) {
        state.color = state.color === c ? '' : c;
        state.profile = '';
        commit();
        announce(NAMES[c] + (state.color === c ? ' aktif' : ' nonaktif'));
    }

    function setFont(delta) {
        var idx = LEVELS.indexOf(state.font) + delta;
        if (idx < 0 || idx >= LEVELS.length) return;
        state.font = LEVELS[idx];
        state.profile = '';
        commit();
        announce('Ukuran teks ' + Math.round(SCALES[state.font] * 100) + '%');
    }

    function applyProfile(name) {
        var p = PROFILES[name];
        if (!p) return;
        var keep = { speed: state.speed, readSel: state.readSel };
        var turningOff = state.profile === name;
        state = defaults();
        state.speed = keep.speed;
        state.readSel = keep.readSel;
        if (!turningOff) {
            state.font = p.font;
            p.feats.forEach(function (f) { state.feats[f] = true; });
            state.profile = name;
        }
        commit();
        if (state.feats.ruler || state.feats.mask) moveGuides(window.innerHeight / 2);
        announce('Profil ' + p.name + (turningOff ? ' nonaktif' : ' aktif'));
    }

    function resetAll() {
        stopSpeech();
        state = defaults();
        commit();
        announce('Semua pengaturan aksesibilitas dikembalikan');
    }

    root.addEventListener('click', function (e) {
        var t = e.target.closest('[data-act], [data-feat], [data-color], [data-profile], [data-speed]');
        if (!t || !root.contains(t)) return;
        if (t.hasAttribute('data-feat')) { toggleFeat(t.getAttribute('data-feat')); return; }
        if (t.hasAttribute('data-color')) { setColor(t.getAttribute('data-color')); return; }
        if (t.hasAttribute('data-profile')) { applyProfile(t.getAttribute('data-profile')); return; }
        if (t.hasAttribute('data-speed')) {
            state.speed = Number(t.getAttribute('data-speed')) || 1;
            if (tts.audio) tts.audio.playbackRate = state.speed;
            commit();
            return;
        }
        switch (t.getAttribute('data-act')) {
            case 'toggle': if (isOpen()) closePanel(); else openPanel(); break;
            case 'close': closePanel(); break;
            case 'font-inc': setFont(1); break;
            case 'font-dec': setFont(-1); break;
            case 'reset': resetAll(); break;
            case 'headings': buildHeadings(); showView('headings'); break;
            case 'back': showView('main'); break;
            case 'tts-play': startReading(collectChunks(), 'Sedang membacakan halaman…'); break;
            case 'tts-pause': togglePause(); break;
            case 'tts-stop': stopSpeech(); break;
        }
    });

    readSelInput.addEventListener('change', function () {
        state.readSel = readSelInput.checked;
        commit();
        announce('Bacakan teks yang diblok ' + (state.readSel ? 'aktif' : 'nonaktif'));
    });

    document.addEventListener('keydown', function (e) {
        if (e.altKey && !e.ctrlKey && !e.metaKey && e.code === 'KeyA') {
            e.preventDefault();
            if (isOpen()) closePanel(); else openPanel();
            return;
        }
        if (!isOpen()) return;
        if (e.key === 'Escape') { closePanel(); return; }
        if (e.key === 'Tab') {
            var f = focusables();
            if (!f.length) return;
            var first = f[0], last = f[f.length - 1];
            if (e.shiftKey && (document.activeElement === first || !panel.contains(document.activeElement))) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && (document.activeElement === last || !panel.contains(document.activeElement))) { e.preventDefault(); first.focus(); }
        }
    });

    document.addEventListener('mousemove', function (e) {
        if (state.feats.ruler || state.feats.mask) moveGuides(e.clientY);
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
        if ((state.feats.ruler || state.feats.mask) && e.touches && e.touches[0]) moveGuides(e.touches[0].clientY);
    }, { passive: true });

    document.addEventListener('mouseup', function (e) {
        if (!state.readSel) return;
        var target = e.target;
        setTimeout(function () { readSelection(target); }, 60);
    });

    document.addEventListener('keyup', function (e) {
        if (!state.readSel || !e.shiftKey) return;
        if (e.key && (e.key.indexOf('Arrow') === 0 || e.key === 'Shift' || e.key === 'End' || e.key === 'Home')) {
            setTimeout(function () { readSelection(document.activeElement); }, 100);
        }
    });

    window.__lza11y = { stop: stopSpeech, open: openPanel, close: closePanel };

    applyPage();
    syncUI();
    syncTts();
    if (state.feats.ruler || state.feats.mask) moveGuides(window.innerHeight / 2);
})();
</script>
@endif
