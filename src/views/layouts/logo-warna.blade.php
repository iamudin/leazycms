{{-- Logo buatan memilih sendiri versi terang atau gelapnya menurut warna di belakangnya: tombol mode gelap, header yang selalu
     gelap, dan header yang berubah saat digulir. Tidak berlaku untuk web_logo(dark: true) dan gambar bertanda data-logo="tetap". --}}
<script>
(function () {
    if (window.LzLogoWarna) return window.LzLogoWarna.mulai();
    var judul = @json($warna), ingat = {}, pantau = null, jeda = 0;
    var kanvas = document.createElement('canvas'), pena;
    kanvas.width = kanvas.height = 1;
    pena = kanvas.getContext('2d', { willReadFrequently: true });
    /* Semua penulisan warna (rgb, oklch, lab) diubah menjadi angka lewat kanvas */
    var baca = function (w) {
        if (ingat[w]) return ingat[w];
        pena.clearRect(0, 0, 1, 1);
        pena.fillStyle = 'rgba(0,0,0,0)';
        pena.fillStyle = w;
        pena.fillRect(0, 0, 1, 1);
        var d = pena.getImageData(0, 0, 1, 1).data;
        return ingat[w] = [d[0], d[1], d[2], d[3] / 255];
    };
    var terang = function (c) {
        var l = [c[0], c[1], c[2]].map(function (v) { v /= 255; return v <= .04045 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); });
        return .2126 * l[0] + .7152 * l[1] + .0722 * l[2];
    };
    var beda = function (a, b) { a = terang(a); b = terang(b); return (Math.max(a, b) + .05) / (Math.min(a, b) + .05); };
    var alamat = function (g) { return [g.getAttribute('data-src'), g.getAttribute('src')].filter(function (u) { return /\/logo\.webp(\?|$)/.test(u || ''); })[0] || ''; };
    /* Lapisan di belakang logo, dari yang paling dekat */
    var lapisan = function (g) {
        var k = g.getBoundingClientRect(), x = k.left + k.width / 2, y = k.top + k.height / 2, hasil = [], e;
        if (k.width && x >= 0 && y >= 0 && x < innerWidth && y < innerHeight) {
            var tumpuk = document.elementsFromPoint(x, y), i = tumpuk.indexOf(g);
            if (i >= 0) return tumpuk.slice(i + 1);
        }
        for (e = g.parentElement; e; e = e.parentElement) hasil.push(e);
        return hasil;
    };
    var latar = function (g) {
        var acc = [0, 0, 0, 0], tambah = function (c) { var s = (1 - acc[3]) * c[3]; for (var i = 0; i < 3; i++) acc[i] += c[i] * s; acc[3] += s; };
        tambah(baca(getComputedStyle(g).backgroundColor));
        var l = lapisan(g);
        for (var i = 0; i < l.length && acc[3] < .95; i++) {
            var c = getComputedStyle(l[i]), b = c.backgroundImage, foto = /^(IMG|VIDEO|CANVAS|PICTURE|IFRAME)$/i.test(l[i].tagName) || b.indexOf('url(') >= 0;
            if (foto && acc[3] < .6) {
                /* Foto tidak bisa dibaca warnanya; warna tulisan di sekitar logo jadi petunjuknya */
                return terang(baca(getComputedStyle(g.parentElement).color)) > .4 ? [20, 20, 20, 1] : [255, 255, 255, 1];
            }
            if (!foto && b !== 'none') {
                var w = (b.match(/(?:rgba?|hsla?|oklch|oklab|lch|lab|color)\([^()]*\)/g) || []).map(baca);
                if (w.length) tambah(w.reduce(function (a, v) { return a.map(function (n, j) { return n + v[j] / w.length; }); }, [0, 0, 0, 0]));
            }
            tambah(baca(c.backgroundColor));
        }
        tambah([255, 255, 255, 1]);
        return acc;
    };
    var periksa = function () {
        document.querySelectorAll('img[src*="/logo.webp"], img[data-src*="/logo.webp"]').forEach(function (g) {
            if (g.dataset.logo === 'tetap') return;
            var u = alamat(g), gelap = /[?&]latar=gelap(&|$)/.test(u);
            if (gelap && !g.lzAsal || !g.parentElement || /invert|brightness/.test(getComputedStyle(g).filter)) return;
            if (!gelap) g.lzAsal = u;
            var b = latar(g), pas = beda(baca(judul), b), perlu = pas < 4.5 && beda([255, 255, 255], b) > pas;
            if (perlu === gelap) return;
            var baru = perlu ? g.lzAsal + (g.lzAsal.indexOf('?') < 0 ? '?' : '&') + 'latar=gelap' : g.lzAsal;
            ['src', 'data-src'].forEach(function (n) { if (/\/logo\.webp(\?|$)/.test(g.getAttribute(n) || '')) g.setAttribute(n, baru); });
        });
    };
    /* Warna sering berganti perlahan, jadi dilihat lagi setelah peralihannya selesai */
    var nanti = function () {
        if (jeda) return;
        jeda = setTimeout(function () { jeda = 0; periksa(); setTimeout(periksa, 400); }, 60);
    };
    var mulai = function () {
        if (pantau) pantau.disconnect();
        pantau = new MutationObserver(nanti);
        var sudah = [];
        document.querySelectorAll('img[src*="/logo.webp"], img[data-src*="/logo.webp"]').forEach(function (g) {
            for (var e = g.parentElement; e && sudah.indexOf(e) < 0; e = e.parentElement) {
                sudah.push(e);
                pantau.observe(e, { attributes: true, attributeFilter: ['class', 'style', 'data-theme', 'data-bs-theme', 'data-mode', 'data-color-scheme'] });
            }
        });
        periksa();
    };
    window.LzLogoWarna = { mulai: mulai };
    addEventListener('load', mulai);
    addEventListener('scroll', nanti, { passive: true });
    addEventListener('resize', nanti);
    document.addEventListener('livewire:navigated', mulai);
    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', nanti);
    mulai();
})();
</script>
