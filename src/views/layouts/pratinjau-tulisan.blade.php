{{-- Dipasang di halaman pratinjau: tautan dan formulir tidak dijalankan, dan tab terpisah diberi tanda. --}}
<div id="lz-pratinjau-tanda" role="status" hidden style="position:fixed;z-index:2147483647;left:50%;bottom:18px;transform:translateX(-50%);max-width:calc(100vw - 32px);padding:9px 18px;border-radius:99px;background:#0f172a;color:#fff;font:600 14px/1.4 system-ui,sans-serif;text-align:center;box-shadow:0 6px 24px rgba(15,23,42,.35)"></div>
<script>
(function () {
    var tanda = document.getElementById('lz-pratinjau-tanda'), jeda, sendiri = window.top === window, tetap = 'Pratinjau. Halaman ini hanya bisa Anda lihat.';
    function tampil(teks, lama) { tanda.textContent = teks; tanda.hidden = false; clearTimeout(jeda); if (lama) jeda = setTimeout(function () { if (sendiri) tampil(tetap); else tanda.hidden = true; }, lama); }
    if (sendiri) tampil(tetap);
    function tahan(e) {
        var t = e.target.closest ? e.target.closest('a[href], area[href], form button:not([type=button]), form [type=submit], form [type=image]') : null;
        if (e.type === 'submit') t = e.target;
        if (!t || (e.type === 'keydown' && e.key !== 'Enter')) return;
        var tujuan = t.getAttribute('href');
        // Tautan di halaman yang sama tetap jalan: menu buka-tutup, daftar isi, tab
        if (tujuan !== null && (/^(#|javascript:)/i.test(tujuan.trim()) || tujuan.trim() === '' || (t.hash && t.href.split('#')[0] === location.href.split('#')[0]))) return;
        e.preventDefault(); e.stopImmediatePropagation();
        if (e.type === 'click' || e.type === 'submit') tampil(tujuan !== null ? 'Tautan tidak dibuka di pratinjau.' : 'Formulir tidak dikirim di pratinjau.', 2200);
    }
    ['click', 'auxclick', 'mousedown', 'mouseup', 'keydown', 'submit'].forEach(function (n) { window.addEventListener(n, tahan, true); });
})();
</script>
