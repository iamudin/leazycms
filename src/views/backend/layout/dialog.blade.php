{{--
    Dialog konfirmasi dan notifikasi panel admin.
    konfirmasi({ title, text, confirmButtonText, cancelButtonText, type: 'warning'|'info', bahaya: true|false }, function (ya) { ... });
    kabari('Teks', 'success'|'danger'|'warning'|'info');
--}}
<style>
    .dlg { width: min(420px, calc(100vw - 32px)); max-height: calc(100vh - 32px); margin: auto; padding: 24px; overflow: auto; border: 0; border-radius: 14px; background: #fff; color: #0f172a; box-shadow: 0 24px 60px rgba(15, 23, 42, .28); text-align: center; animation: dlg-muncul .14s ease-out; }
    .dlg::backdrop { background: rgba(15, 23, 42, .5); animation: dlg-latar .14s ease-out; }
    .dlg-ikon { display: inline-flex; align-items: center; justify-content: center; width: 48px; height: 48px; margin-bottom: 14px; border-radius: 50%; background: #eaf1fe; color: #2563eb; font-size: 20px; }
    .dlg--bahaya .dlg-ikon { background: #fdebe9; color: #b42318; }
    .dlg h2 { margin: 0; font-size: 17px; font-weight: 700; line-height: 1.4; overflow-wrap: anywhere; }
    .dlg p { margin: 8px 0 0; color: #526077; font-size: 14px; line-height: 1.55; overflow-wrap: anywhere; white-space: pre-line; }
    .dlg-aksi { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 22px; }
    .dlg button { min-height: 42px; padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 9px; background: #fff; color: #0f172a; font-size: 14px; font-weight: 600; cursor: pointer; transition: background-color .12s; }
    .dlg button:hover { background: #f1f5f9; } .dlg button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    .dlg .dlg-ya { border-color: #2563eb; background: #2563eb; color: #fff; } .dlg .dlg-ya:hover { background: #1d4ed8; }
    .dlg--bahaya .dlg-ya { border-color: #b42318; background: #b42318; } .dlg--bahaya .dlg-ya:hover { background: #911c13; }
    @keyframes dlg-muncul { from { opacity: 0; transform: translateY(8px) scale(.98); } }
    @keyframes dlg-latar { from { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .dlg, .dlg::backdrop { animation: none; } }
</style>
<script>
(function ($) {
    if (window.konfirmasi) return;
    var tutup = null;

    window.konfirmasi = function (opsi, lanjut) {
        if (tutup) tutup(false);
        var judul = opsi.title || 'Lanjutkan?', ya = opsi.confirmButtonText || 'Ya, lanjutkan';
        var bahaya = opsi.bahaya !== undefined ? opsi.bahaya : /hapus|permanen|putuskan|^blokir/i.test(judul + ' ' + ya) && opsi.type !== 'info';
        var d = document.createElement('dialog');
        d.className = 'dlg' + (bahaya ? ' dlg--bahaya' : '');
        d.setAttribute('role', 'alertdialog');
        d.setAttribute('aria-labelledby', 'dlg-judul');
        d.setAttribute('aria-describedby', 'dlg-teks');
        d.innerHTML = '<span class="dlg-ikon" aria-hidden="true"><i class="fa"></i></span><h2 id="dlg-judul"></h2><p id="dlg-teks"></p><div class="dlg-aksi"><button type="button" class="dlg-batal"></button><button type="button" class="dlg-ya"></button></div>';
        d.querySelector('.fa').classList.add(/hapus/i.test(judul) ? 'fa-trash' : (bahaya ? 'fa-exclamation-triangle' : 'fa-question'));
        d.querySelector('h2').textContent = judul;
        var teks = d.querySelector('p');
        teks.textContent = opsi.text || '';
        teks.hidden = !opsi.text;
        var tombolYa = d.querySelector('.dlg-ya'), tombolBatal = d.querySelector('.dlg-batal');
        tombolYa.textContent = ya;
        tombolBatal.textContent = opsi.cancelButtonText || 'Batal';
        var selesai = function (jawab) {
            if (tutup !== selesai) return;
            tutup = null;
            d.close();
            d.remove();
            if (lanjut) lanjut(jawab);
        };
        tutup = selesai;
        tombolYa.addEventListener('click', function () { selesai(true); });
        tombolBatal.addEventListener('click', function () { selesai(false); });
        d.addEventListener('cancel', function (e) { e.preventDefault(); selesai(false); });
        d.addEventListener('mousedown', function (e) {
            if (e.target !== d) return;
            var k = d.getBoundingClientRect();
            if (e.clientX < k.left || e.clientX > k.right || e.clientY < k.top || e.clientY > k.bottom) selesai(false);
        });
        d.addEventListener('keydown', function (e) { e.stopPropagation(); });
        document.body.appendChild(d);
        d.showModal();
        (bahaya ? tombolBatal : tombolYa).focus();
    };
    // Halaman berganti saat dialog terbuka: dialognya ikut hilang, jadi dianggap batal
    document.addEventListener('livewire:navigated', function () { if (tutup && !document.querySelector('.dlg')) tutup = null; });

    if ($.notifyDefaults) $.notifyDefaults({ z_index: 2000 });
    window.kabari = function (teks, jenis) {
        jenis = jenis === 'error' ? 'danger' : (jenis || 'info');
        if (!$.notify) return window.alert(teks);
        $.notify({ title: $('<i>').text(teks == null ? '' : String(teks)).html(), message: '', icon: 'fa ' + ({ success: 'fa-check', danger: 'fa-warning', warning: 'fa-warning' }[jenis] || 'fa-info') }, { type: jenis });
    };

    // Plugin yang masih memanggil swal() ikut memakai dialog ini
    window.swal = function (opsi, teks, jenis) {
        var lanjut = typeof teks === 'function' ? teks : null;
        if (typeof opsi === 'object' && opsi && opsi.showCancelButton) return window.konfirmasi(opsi, lanjut);
        if (typeof opsi === 'object' && opsi) { jenis = opsi.type; teks = opsi.text; opsi = opsi.title; }
        window.kabari(typeof teks === 'string' && teks ? teks : opsi, jenis);
        if (lanjut) lanjut(true);
    };
    window.swal.close = function () { if (tutup) tutup(false); };

    // onclick/onsubmit="return confirm('...')" di halaman lama dan plugin memakai dialog yang sama
    var pola = /^\s*return\s+(?:window\.)?confirm\(\s*(['"`])((?:\\.|(?!\1)[^\\])*)\1\s*\)\s*;?\s*$/;
    var cegat = function (e, el, atribut, ulangi) {
        var m = el && pola.exec(el.getAttribute(atribut) || '');
        if (!m || el.dataset.dlgSetuju) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        window.konfirmasi({ title: m[2].replace(/\\n/g, '\n').replace(/\\(.)/g, '$1') }, function (ya) {
            if (!ya) return;
            var asli = window.confirm;
            window.confirm = function () { return true; };
            el.dataset.dlgSetuju = '1';
            try { ulangi(); } finally { window.confirm = asli; delete el.dataset.dlgSetuju; }
        });
    };
    document.addEventListener('click', function (e) {
        var el = e.target.closest && e.target.closest('[onclick*="confirm("]');
        cegat(e, el, 'onclick', function () { el.click(); });
    }, true);
    document.addEventListener('submit', function (e) {
        var f = e.target, tombol = e.submitter;
        cegat(e, f, 'onsubmit', function () { tombol && tombol.form === f ? f.requestSubmit(tombol) : f.requestSubmit(); });
    }, true);
})(window.jQuery);
</script>
