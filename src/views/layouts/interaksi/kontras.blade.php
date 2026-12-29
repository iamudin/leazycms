<script>
(function () {
    /* Warna teks mengikuti template. Yang sulit dibaca di atas latarnya diganti terang atau gelap; latar bergambar dibiarkan. */
    var kanvas = document.createElement('canvas');
    kanvas.width = kanvas.height = 1;
    var kuas = kanvas.getContext('2d', { willReadFrequently: true });
    var baca = function (warna) { kuas.clearRect(0, 0, 1, 1); kuas.fillStyle = warna; kuas.fillRect(0, 0, 1, 1); return kuas.getImageData(0, 0, 1, 1).data; };
    var terang = function (d) { var k = [0, 1, 2].map(function (i) { var v = d[i] / 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); }); return .2126 * k[0] + .7152 * k[1] + .0722 * k[2]; };
    var periksa = function () {
        if (!kuas) return;
        document.querySelectorAll('.cms-ikut:not([data-warna]), .polling-form:not([data-warna])').forEach(function (el) {
            el.setAttribute('data-warna', '1');
            var latar = [255, 255, 255, 255], induk = el;
            while (induk) { var g = getComputedStyle(induk), d = baca(g.backgroundColor); if (g.backgroundImage !== 'none') return; if (d[3] > 200) { latar = d; break; } induk = induk.parentElement; }
            var a = terang(latar), b = terang(baca(getComputedStyle(el).color));
            if ((Math.max(a, b) + .05) / (Math.min(a, b) + .05) < 4.5) el.style.color = a > .35 ? '#1f2937' : '#f1f5f9';
        });
    };
    window.cmsKontras = periksa;
    if (document.readyState === 'complete') periksa(); else window.addEventListener('load', periksa);
    setTimeout(periksa, 1500);
})();
</script>
