{{-- Iklan di sela daftar. Kartunya dicari dari tautan tulisan yang memang ada di daftar ini, jadi cocok untuk susunan template apa pun. Bila tidak ketemu, iklan tetap di atas footer. --}}
<div id="cms-sela-daftar" style="box-sizing:border-box;width:100%;max-width:1100px;margin:16px auto;padding:0 16px;clear:both">{!! $iklan !!}</div>
<script data-cms-rerun>
(function () {
    var sela = document.getElementById('cms-sela-daftar'), alamat = @json($alamat, JSON_HEX_TAG | JSON_HEX_AMP), ke = {{ $kartu }};
    if (!sela) return;
    var induk = new Map(), rapi = function (p) { return p.replace(/\/+$/, ''); };
    document.querySelectorAll('a[href]').forEach(function (a) {
        if (a.origin !== location.origin || a.closest('header,footer,nav,aside')) return;
        var n = alamat.indexOf(rapi(a.pathname));
        if (n < 0) return;
        for (var anak = a; anak.parentElement && anak !== document.body; anak = anak.parentElement) {
            var i = induk.get(anak.parentElement) || { anak: new Set(), tulisan: new Set() };
            i.anak.add(anak); i.tulisan.add(n); induk.set(anak.parentElement, i);
        }
    });
    var wadah = null, nilai = 1;
    induk.forEach(function (i, el) {
        var n = Math.min(i.anak.size, i.tulisan.size);
        if (n > nilai || (n === nilai && wadah && wadah.contains(el))) { nilai = n; wadah = el; }
    });
    if (!wadah) return;
    var kartu = Array.from(wadah.children).filter(function (el) { return induk.get(wadah).anak.has(el); });
    var urut = Math.min(ke, kartu.length) - 1, gaya = getComputedStyle(wadah), atas = function (el) { return el.getBoundingClientRect().top; };
    var bebas = kartu.some(function (k) { return getComputedStyle(k).position === 'absolute'; });
    var geser = /flex/.test(gaya.display) && /^row/.test(gaya.flexDirection) && gaya.flexWrap === 'nowrap';
    sela.style.maxWidth = '100%'; sela.style.padding = '0';
    if (bebas || geser || (gaya.columnCount !== 'auto' && gaya.columnCount !== '1')) return wadah.insertAdjacentElement('afterend', sela);
    /* Tunggu sampai barisnya penuh, supaya tidak ada lubang di susunan kolom */
    while (kartu[urut + 1] && Math.abs(atas(kartu[urut + 1]) - atas(kartu[urut])) < 5) urut++;
    var pasang = sela;
    if (kartu[urut].tagName === 'TR') {
        pasang = document.createElement('tr');
        pasang.innerHTML = '<td colspan="100" style="padding:12px 0"></td>';
        pasang.firstChild.appendChild(sela);
        sela.style.margin = '0';
    } else {
        if (kartu[urut].tagName === 'LI') { pasang = document.createElement('li'); pasang.style.listStyle = 'none'; pasang.appendChild(sela); }
        pasang.style.gridColumn = '1 / -1';
        pasang.style.flex = '0 0 100%';
        if (/grid/.test(gaya.display) || parseFloat(gaya.rowGap) > 0) sela.style.margin = '0';
    }
    kartu[urut].insertAdjacentElement('afterend', pasang);
})();
</script>
