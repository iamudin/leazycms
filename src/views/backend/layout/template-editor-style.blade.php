{{-- Gaya editor template: kerangka, panel berkas, panel snippet, dan warna sintaks Blade --}}
@if($snippets)
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.65.1/addon/hint/show-hint.min.css">
@endif
<style>
    .lz-editor { border-radius: 10px; overflow: hidden; background: #191a21; border: 1px solid #111; color: #f8f8f2; }
    .lz-editor button { font-family: inherit; }
    .lz-editor [hidden] { display: none !important; }
    .lz-editor__bar { display: flex; align-items: center; gap: .5rem; padding: .4rem .5rem; }
    .lz-editor__path { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; }
    .lz-editor__dirty { margin-left: .6rem; padding: .1rem .45rem; border-radius: 4px; background: #ffb86c; color: #191a21; font-size: 11px; font-weight: 600; }
    .lz-editor__files, .lz-editor__icon { border: 0; border-radius: 6px; padding: .4rem .7rem; background: #343746; color: #f8f8f2; font-size: 13px; cursor: pointer; white-space: nowrap; }
    .lz-editor__files:hover, .lz-editor__icon:hover { background: #44475a; }
    .lz-editor__files[aria-expanded="false"] { background: transparent; box-shadow: inset 0 0 0 1px #44475a; }
    .lz-editor__icon[data-lz-delete]:hover { color: #ff8a8a; }
    .lz-editor__font { display: flex; flex: none; border-radius: 6px; background: #343746; }
    .lz-editor__font button { width: 32px; padding: .4rem 0; border: 0; border-radius: 6px; background: transparent; color: #f8f8f2; font-size: 13px; cursor: pointer; }
    .lz-editor__font button:hover { background: #44475a; }
    .lz-editor__font button:disabled { opacity: .4; cursor: default; }
    .lz-editor__font input { width: 30px; padding: 0; border: 0; background: transparent; color: #f8f8f2; font-size: 13px; text-align: center; appearance: textfield; -moz-appearance: textfield; }
    .lz-editor__font input::-webkit-inner-spin-button { display: none; }
    .lz-editor__font input:focus { outline: 2px solid #8be9fd; outline-offset: -2px; border-radius: 4px; }
    .lz-editor__save { display: none; border: 0; border-radius: 6px; padding: .4rem .8rem; background: #50fa7b; color: #191a21; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .lz-editor__save:hover { background: #86fca4; }
    .lz-editor__save:disabled { opacity: .6; cursor: default; }
    .lz-editor__preview { position: relative; border: 0; border-radius: 6px; padding: .4rem .8rem; background: #343746; color: #f8f8f2; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .lz-editor__preview:hover { background: #44475a; }
    .lz-editor__preview.is-live { box-shadow: inset 0 0 0 1px #50fa7b; }
    .lz-editor__preview.is-live i { color: #50fa7b; }
    .lz-editor__toggle { border: 0; border-radius: 6px; padding: .4rem .8rem; background: #bd93f9; color: #191a21; font-size: 13px; font-weight: 600; cursor: pointer; white-space: nowrap; }
    .lz-editor__toggle:hover { background: #cfb0ff; }
    .lz-editor button:focus-visible, .lz-editor a:focus-visible, .lz-group summary:focus-visible { outline: 2px solid #8be9fd; outline-offset: -2px; }
    .lz-editor__main { position: relative; display: flex; height: 78vh; min-height: 360px; }
    .lz-editor__form { display: flex; flex-direction: column; flex: 1; min-width: 0; margin: 0; }
    .lz-editor .CodeMirror { flex: 1; min-height: 0; height: 100% !important; border: 0 !important; border-radius: 0 !important; }
    /* Layar penuh: di atas header admin (1030), di bawah notifikasi (1031) */
    .lz-editor.is-full { position: fixed; z-index: 1030; top: 0; left: 0; display: flex; flex-direction: column; width: 100%; height: 100vh; height: 100dvh; border: 0; border-radius: 0; }
    .lz-editor.is-full .lz-editor__main { flex: 1; height: auto; min-height: 0; }
    .lz-editor.is-full .lz-editor__save { display: block; }
    body:has(.lz-editor.is-full) { overflow: hidden; }
    .lz-editor__status { display: flex; justify-content: space-between; gap: 1rem; min-height: 26px; padding: .3rem .9rem; color: #c9cdea; font-size: 12px; }
    .lz-editor__status [role="status"] { flex: 0 1 auto; min-width: 0; }
    .lz-editor__live { display: block; max-width: 100%; padding: 0; overflow: hidden; border: 0; background: transparent; color: #c9cdea; font-size: inherit; text-align: right; text-overflow: ellipsis; white-space: nowrap; cursor: default; }
    .lz-editor__live[data-kind="live"] { color: #86fca4; }
    .lz-editor__live[data-kind="wait"] { color: #ffd08a; }
    .lz-editor__live[data-kind="error"] { color: #ffa3a3; }
    .lz-editor__live:not([data-line=""]) { cursor: pointer; text-decoration: underline; text-underline-offset: 2px; }
    .CodeMirror .lz-error-line { background: rgba(255, 85, 85, .22); }
    .lz-editor__context { display: block; flex: 0 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .lz-editor__context::before { content: ""; display: inline-block; width: 8px; height: 8px; margin-right: 8px; border-radius: 50%; background: #8be9fd; }
    .lz-editor[data-context="php"] .lz-editor__context::before { background: #bd93f9; }

    /* Pencarian di kode */
    .lz-find { display: flex; flex: none; align-items: center; gap: .3rem; padding: .4rem .5rem; background: #21222c; border-bottom: 1px solid #111; }
    .lz-find input { flex: 1; min-width: 0; max-width: 420px; height: 32px; padding: 0 .6rem; border: 1px solid #44475a; border-radius: 6px; background: #282a36; color: #f8f8f2; font-size: 13px; }
    .lz-find input::placeholder { color: #a7add0; }
    .lz-find input:focus { outline: 0; border-color: #bd93f9; box-shadow: 0 0 0 2px rgba(189, 147, 249, .3); }
    .lz-find.is-empty input { border-color: #ff8a8a; }
    .lz-find__count { flex: none; min-width: 92px; padding: 0 .3rem; color: #c9cdea; font-size: 12px; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .lz-find.is-empty .lz-find__count { color: #ffa3a3; }
    .lz-find button { flex: none; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 6px; background: transparent; color: #f8f8f2; font-size: 13px; cursor: pointer; }
    .lz-find button:hover { background: #44475a; }
    .lz-find button:disabled { opacity: .4; background: transparent; cursor: default; }
    .lz-find button[aria-pressed="true"] { background: #bd93f9; color: #191a21; font-weight: 600; }
    .CodeMirror .cm-lz-found { background: rgba(241, 250, 140, .25); border-radius: 2px; }
    .CodeMirror .CodeMirror-line span.lz-found-now { background: #f1fa8c; color: #191a21; }

    /* Panel berkas */
    .lz-files { display: flex; flex-direction: column; width: 240px; flex: none; background: #21222c; border-right: 1px solid #111; font-size: 13px; }
    .lz-files__head { padding: .6rem .6rem .5rem; border-bottom: 1px solid #343746; }
    .lz-files__search { position: relative; display: block; margin: 0; }
    .lz-files__search > i { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: #a7add0; font-size: 12px; pointer-events: none; }
    .lz-files__search input { width: 100%; height: 32px; padding: 0 .5rem 0 1.9rem; border: 1px solid #44475a; border-radius: 6px; background: #282a36; color: #f8f8f2; font-size: 13px; }
    .lz-files__search input::placeholder { color: #a7add0; }
    .lz-files__search input::-webkit-search-cancel-button { filter: invert(1); }
    .lz-files__search input:focus, .lz-create input:focus { outline: 0; border-color: #bd93f9; box-shadow: 0 0 0 2px rgba(189, 147, 249, .3); }
    .lz-files__result { margin: .45rem .1rem 0; color: #c9cdea; font-size: 12px; }
    .lz-files__body { flex: 1; min-height: 0; overflow: auto; overscroll-behavior: contain; padding-bottom: 1rem; scrollbar-color: #44475a transparent; }
    .lz-files__title { position: sticky; top: 0; z-index: 2; display: flex; align-items: center; gap: .25rem; min-height: 34px; padding: 0 .35rem 0 .75rem; background: #21222c; }
    .lz-files__title h6 { flex: 1; min-width: 0; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #c9cdea; font-size: 12px; font-weight: 600; }
    .lz-files__section + .lz-files__section { margin-top: .5rem; border-top: 1px solid #343746; }

    .lz-nodes { margin: 0; padding: 0; list-style: none; }
    .lz-nodes .lz-nodes { margin-left: 1.1rem; border-left: 1px solid #343746; }
    .lz-row { display: flex; align-items: center; min-height: 28px; padding-right: .35rem; border-radius: 0; }
    .lz-row:hover, .lz-row:focus-within { background: #2d2f3d; }
    .lz-row.is-active { background: #44475a; box-shadow: inset 2px 0 0 #bd93f9; }
    .lz-row__main, .lz-row__main:hover { display: flex; flex: 1; align-items: center; gap: .45rem; min-width: 0; min-height: 28px; padding: 0 .25rem 0 .75rem; border: 0; background: transparent; color: #e4e6f5; font-size: 13px; text-align: left; text-decoration: none; cursor: pointer; }
    .lz-row.is-active .lz-row__main { color: #fff; font-weight: 600; }
    .lz-row__arrow { flex: none; width: 10px; margin-left: -.15rem; color: #a7add0; font-size: 9px; transition: transform .15s ease; }
    [aria-expanded="true"] > .lz-row__arrow { transform: rotate(90deg); }
    .lz-nodes > [data-lz-file] > .lz-row > .lz-row__main { padding-left: calc(.75rem + 10px + .3rem); }
    .lz-row__icon { flex: none; width: 16px; text-align: center; font-size: 13px; }
    .lz-icon--folder { color: #e9c46a; }
    .lz-icon--blade { color: #ff7a6b; }
    .lz-icon--php { color: #a5b4fc; }
    .lz-icon--css { color: #6cb6ff; }
    .lz-icon--js { color: #f1e05a; }
    .lz-icon--html { color: #ff9e64; }
    .lz-icon--text { color: #a7add0; }
    .lz-row__name { display: flex; min-width: 0; white-space: nowrap; }
    .lz-row__name > [data-lz-name], button > .lz-row__name { flex: 0 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; }
    button > .lz-row__name { display: block; font-weight: 600; }
    /* Saat sempit, akhiran .blade.php yang terpotong lebih dulu, bukan nama berkasnya */
    .lz-row__suffix { flex: 0 9999 auto; min-width: 0; overflow: hidden; color: #a7add0; font-weight: 400; }
    .lz-row__name.is-missing { font-style: italic; opacity: .75; }
    .lz-row__name mark { padding: 0; border-radius: 2px; background: #f1fa8c; color: #191a21; }
    .lz-row__badge { flex: none; padding: 0 .35rem; border-radius: 4px; background: #343746; color: #c9cdea; font-size: 11px; font-weight: 400; }
    .lz-row.is-active .lz-row__badge { background: #21222c; }
    .lz-row__dirty { display: none; flex: none; width: 8px; height: 8px; margin-left: auto; border-radius: 50%; background: #ffb86c; }
    .lz-editor.is-dirty .lz-row.is-active .lz-row__dirty { display: block; }
    .lz-row__actions { display: flex; flex: none; }
    .lz-row__actions button { width: 24px; height: 24px; padding: 0; border: 0; border-radius: 4px; background: transparent; color: #c9cdea; font-size: 12px; cursor: pointer; }
    .lz-row__actions button:hover { background: #44475a; color: #fff; }
    .lz-row__actions [data-lz-delete]:hover { color: #ff8a8a; }
    .lz-create { display: flex; align-items: center; gap: .3rem; padding: .2rem .5rem .2rem .75rem; }
    .lz-create input { flex: 1; min-width: 0; height: 26px; padding: 0 .4rem; border: 1px solid #bd93f9; border-radius: 4px; background: #282a36; color: #f8f8f2; font-size: 13px; }
    .lz-create span { color: #a7add0; font-size: 12px; }

    /* Tombol baris hanya muncul saat dibutuhkan; di layar sentuh selalu tampil */
    @media (hover: hover) {
        .lz-row .lz-row__actions { position: absolute; right: .35rem; opacity: 0; pointer-events: none; background: #2d2f3d; border-radius: 4px; }
        .lz-row { position: relative; }
        .lz-row:hover .lz-row__actions, .lz-row:focus-within .lz-row__actions { opacity: 1; pointer-events: auto; }
        .lz-row.is-active .lz-row__actions { background: #44475a; }
    }

    /* Panel snippet */
    .lz-panel { display: flex; flex-direction: column; width: 300px; flex: none; background: #21222c; border-left: 1px solid #111; color: #f8f8f2; font-size: 13px; }
    .lz-panel[hidden] { display: none; }
    .lz-panel__tools { padding: .7rem; border-bottom: 1px solid #343746; }
    .lz-panel__tools label { display: block; margin: 0 0 .25rem; color: #c9cdea; font-size: 12px; }
    .lz-panel__tools input, .lz-panel__tools select { width: 100%; height: 34px; padding: 0 .6rem; border: 1px solid #44475a; border-radius: 6px; background: #282a36 !important; color: #f8f8f2; font-size: 13px; }
    .lz-panel__tools input { margin-bottom: .6rem; }
    .lz-panel__tools input::placeholder { color: #a7add0; }
    .lz-panel__tools input:focus, .lz-panel__tools select:focus { outline: 0; border-color: #bd93f9; box-shadow: 0 0 0 2px rgba(189, 147, 249, .3); }
    .lz-panel__list { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; padding: .3rem 0; }
    .lz-panel__preview { flex: none; height: 132px; margin: 0; padding: .6rem .7rem; overflow: auto; border-top: 1px solid #343746; background: #191a21; color: #c9cdea; font-size: 11px; line-height: 1.5; white-space: pre; }
    .lz-panel__preview:empty::before { content: "Arahkan kursor ke snippet untuk melihat kodenya."; white-space: normal; font-family: inherit; }

    .lz-group summary { display: flex; align-items: center; gap: .55rem; padding: .5rem .7rem; font-weight: 600; cursor: pointer; list-style: none; user-select: none; }
    .lz-group summary::-webkit-details-marker { display: none; }
    .lz-group summary:hover { background: #282a36; }
    .lz-group summary i { width: 16px; text-align: center; color: #bd93f9; }
    .lz-group summary span { flex: 1; }
    .lz-group summary small { color: #a7add0; }
    .lz-item { display: block; width: 100%; padding: .45rem .7rem .45rem 2.2rem; border: 0; background: transparent; color: #f8f8f2; text-align: left; cursor: pointer; }
    .lz-item:hover, .lz-item:focus { background: #343746; outline: 0; }
    .lz-item__title { display: flex; justify-content: space-between; align-items: baseline; gap: .5rem; }
    .lz-item__title kbd { flex: none; max-width: 45%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; padding: 0 .35rem; border-radius: 4px; background: #44475a; color: #f1fa8c; font-size: 11px; box-shadow: none; }
    .lz-item__note { display: block; margin-top: .1rem; color: #b6bbda; font-size: 12px; line-height: 1.4; }
    .lz-empty { margin: 0; padding: 1rem; color: #c9cdea; }

    /* Sintaks Blade */
    .cm-s-dracula .cm-lz-dir { color: #ffb86c; font-weight: 600; }
    .cm-s-dracula .cm-lz-delim { color: #ffb86c; }
    .CodeMirror .lz-php-line { background: rgba(189, 147, 249, .09); }
    .CodeMirror .lz-stop { background: rgba(80, 250, 123, .2); border-bottom: 1px solid #50fa7b; }

    /* Daftar saran */
    .CodeMirror-hints { z-index: 1100; max-width: min(460px, 92vw); padding: 4px; border: 1px solid #44475a; border-radius: 8px; background: #21222c; box-shadow: 0 10px 30px rgba(0, 0, 0, .45); font-size: 13px; }
    .CodeMirror-hints .CodeMirror-hint { display: flex; align-items: baseline; gap: 1rem; padding: 5px 8px; border-radius: 5px; color: #f8f8f2; max-width: none; }
    .CodeMirror-hint b { font-weight: 500; }
    .CodeMirror-hint span { margin-left: auto; overflow: hidden; text-overflow: ellipsis; color: #b6bbda; font-family: system-ui, sans-serif; font-size: 12px; }
    .CodeMirror-hints li.CodeMirror-hint-active { background: #44475a; color: #fff; }

    @media (prefers-reduced-motion: reduce) {
        .lz-row__arrow { transition: none; }
    }
    @media (max-width: 991px) {
        .lz-panel { position: absolute; z-index: 20; top: 0; right: 0; bottom: 0; width: min(320px, 100%); box-shadow: -12px 0 30px rgba(0, 0, 0, .4); }
        .lz-panel__preview { display: none; }
        .lz-files { position: absolute; z-index: 21; top: 0; left: 0; bottom: 0; width: min(300px, 100%); box-shadow: 12px 0 30px rgba(0, 0, 0, .4); }
        .lz-row, .lz-row__main { min-height: 38px; }
        .lz-row__actions button { width: 34px; height: 34px; }
        .lz-editor__files span, .lz-editor__preview span { display: none; }
        .lz-find input, .lz-files__search input, .lz-create input, .lz-panel__tools input, .lz-panel__tools select, .lz-editor__font input { font-size: 16px; }
        .lz-editor__status { font-size: 11px; }
        /* Nama berkas turun ke baris kedua supaya tidak terpotong */
        .lz-editor__bar { flex-wrap: wrap; }
        .lz-editor__path { order: 1; flex: 1 1 60%; padding: .1rem .3rem; }
        .lz-editor__bar [data-lz-delete], .lz-editor__bar [data-lz-find-open], .lz-editor__bar .badge { order: 2; }
        .lz-editor__font { margin-right: auto; }
    }
    @media (max-width: 575px) {
        .lz-find { flex-wrap: wrap; }
        .lz-find input { flex: 1 1 100%; max-width: none; height: 36px; }
        .lz-find__count { flex: 1; }
        .lz-find button { width: 38px; height: 36px; }
    }
</style>
