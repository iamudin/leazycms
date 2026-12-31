{{-- Cari dan ganti kata di editor. Penandanya digambar browser, jadi isi tulisan tidak pernah disisipi tanda apa pun. --}}
<style>
    ::highlight(sn-cari) { background-color: #fde68a; color: #1f2937; }
    ::highlight(sn-cari-kini) { background-color: #f97316; color: #fff; }
    .sn-cari { flex: 1 1 100%; width: 100%; margin: 8px 0 2px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; }
    .sn-cari[hidden], .sn-cari [hidden] { display: none !important; }
    .sn-cari-baris { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .sn-cari-baris + .sn-cari-baris { margin-top: 6px; }
    .sn-cari-tombol { display: flex; flex: 0 1 auto; align-items: center; gap: 6px; margin-left: auto; }
    .sn-cari input { flex: 1 1 180px; min-width: 0; height: 36px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #1f2937; font-size: 14px; }
    .sn-cari input:focus { outline: 2px solid #2563eb; outline-offset: -1px; }
    .sn-cari button { height: 36px; min-width: 36px; padding: 0 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #1f2937; font-size: 14px; cursor: pointer; }
    .sn-cari button:hover:not(:disabled) { background: #f1f5f9; }
    .sn-cari button:focus-visible { outline: 2px solid #2563eb; }
    .sn-cari button:disabled { opacity: .45; cursor: default; }
    .sn-cari button[aria-pressed=true], .sn-cari button[aria-expanded=true] { border-color: #2563eb; background: #dbeafe; color: #1e40af; }
    .sn-cari-jumlah { min-width: 66px; white-space: nowrap; font-size: 13px; color: #475569; text-align: center; }
    .sn-cari-jumlah.kosong { color: #b91c1c; }
    .sn-cari-kabar { flex: 1 1 100%; font-size: 13px; color: #166534; }
    .sn-cari .sn-cari-urung { height: auto; min-width: 0; padding: 0 4px; border: 0; background: none; color: #1d4ed8; text-decoration: underline; font-size: 13px; }
    /* Di layar kecil kotaknya menempel di atas, supaya tetap terlihat saat berpindah ke hasil yang jauh */
    @media (max-width: 767px) { .sn-cari { position: fixed; top: 54px; left: 8px; right: 8px; z-index: 1015; width: auto; margin: 0; box-shadow: 0 10px 24px -8px rgba(15, 23, 42, .4); } .note-editor.fullscreen .sn-cari { top: 8px; } }
</style>
<script type="text/javascript">
    window.pasangCariEditor = function (ctx) {
        var $kotak = ctx.layoutInfo.editor, $alat = ctx.layoutInfo.toolbar, isi = ctx.layoutInfo.editable[0];
        if (!$kotak || !$alat || !isi || $alat.find('.sn-cari').length) return;
        var mac = /Mac|iPhone|iPad/.test(navigator.platform || '');
        var bar = document.createElement('div');
        bar.className = 'sn-cari';
        bar.hidden = true;
        bar.setAttribute('role', 'search');
        bar.setAttribute('aria-label', 'Cari di tulisan ini');
        bar.innerHTML = '<div class="sn-cari-baris"><input type="text" data-c="kata" placeholder="Cari kata di tulisan ini" aria-label="Cari kata di tulisan ini" autocomplete="off" spellcheck="false">'
            + '<div class="sn-cari-tombol"><span class="sn-cari-jumlah" role="status"></span>'
            + '<button type="button" data-c="mundur" title="Sebelumnya (Shift+Enter)" aria-label="Hasil sebelumnya"><i class="fa fa-chevron-up" aria-hidden="true"></i></button>'
            + '<button type="button" data-c="maju" title="Berikutnya (Enter)" aria-label="Hasil berikutnya"><i class="fa fa-chevron-down" aria-hidden="true"></i></button>'
            + '<button type="button" data-c="persis" title="Bedakan huruf besar dan kecil" aria-label="Bedakan huruf besar dan kecil" aria-pressed="false">Aa</button>'
            + '<button type="button" data-c="buka" aria-expanded="false">Ganti</button>'
            + '<button type="button" data-c="tutup" title="Tutup (Esc)" aria-label="Tutup pencarian"><i class="fa fa-times" aria-hidden="true"></i></button></div></div>'
            + '<div class="sn-cari-baris" data-c="ganti" hidden><input type="text" data-c="baru" placeholder="Ganti dengan" aria-label="Ganti dengan" autocomplete="off">'
            + '<div class="sn-cari-tombol"><button type="button" data-c="satu">Ganti ini</button><button type="button" data-c="semua">Ganti semua</button></div></div>'
            + '<div class="sn-cari-kabar" role="status" hidden><span></span> <button type="button" class="sn-cari-urung" data-c="urung">Batalkan</button></div>';
        $alat[0].appendChild(bar);

        var el = {};
        bar.querySelectorAll('[data-c]').forEach(function (x) { el[x.dataset.c] = x; });
        var jumlah = bar.querySelector('.sn-cari-jumlah'), kabar = bar.querySelector('.sn-cari-kabar');
        var hasil = [], kini = -1, acuan = null, tunda = null, sendiri = false;
        var BLOK = /^(P|DIV|LI|UL|OL|DL|DT|DD|H[1-6]|TABLE|THEAD|TBODY|TFOOT|TR|TD|TH|CAPTION|BLOCKQUOTE|PRE|BR|HR|FIGURE|FIGCAPTION|IMG|IFRAME|VIDEO)$/;
        var bisaTandai = !!(window.CSS && CSS.highlights && window.Highlight);

        /* Teks dirangkai lintas format, jadi kata yang sebagian ditebalkan tetap ketemu. Antarparagraf tidak disambung. */
        function rangkai() {
            var teks = '', simpul = [];
            (function jalan(n) {
                for (var c = n.firstChild; c; c = c.nextSibling) {
                    if (c.nodeType === 3) {
                        simpul.push({ n: c, di: teks.length });
                        teks += c.data.replace(/\s/g, ' ');
                    } else if (c.nodeType === 1 && !/^(STYLE|SCRIPT)$/.test(c.tagName) && !c.classList.contains('sn-image-preloader')) {
                        var blok = BLOK.test(c.tagName);
                        if (blok) teks += '\n';
                        jalan(c);
                        if (blok) teks += '\n';
                    }
                }
            })(isi);
            return { teks: teks, simpul: simpul };
        }
        function cari() {
            hasil = [];
            var kata = el.kata.value.replace(/\s+/g, ' ');
            if (!kata.trim()) return;
            var r = rangkai(), pola = new RegExp(kata.replace(/[.*+?^$()|[\]{}\\]/g, '\\$&').replace(/ /g, ' +'), persis() ? 'g' : 'gi'), m, i = 0;
            while ((m = pola.exec(r.teks))) {
                var dari = m.index, sampai = dari + m[0].length, bagian = [];
                while (i < r.simpul.length - 1 && r.simpul[i].di + r.simpul[i].n.length <= dari) i++;
                for (var j = i; j < r.simpul.length && r.simpul[j].di < sampai; j++) {
                    var s = r.simpul[j], a = Math.max(0, dari - s.di), b = Math.min(s.n.length, sampai - s.di);
                    if (b > a) bagian.push({ n: s.n, a: a, b: b });
                }
                if (!bagian.length) continue;
                var rentang = document.createRange(), akhir = bagian[bagian.length - 1];
                rentang.setStart(bagian[0].n, bagian[0].a);
                rentang.setEnd(akhir.n, akhir.b);
                hasil.push({ bagian: bagian, rentang: rentang, teks: m[0] });
            }
        }
        function persis() { return el.persis.getAttribute('aria-pressed') === 'true'; }
        function tandai() {
            if (bisaTandai) {
                var semua = new Highlight(), satu = new Highlight();
                hasil.forEach(function (h, i) { (i === kini ? satu : semua).add(h.rentang); });
                satu.priority = 1;
                CSS.highlights.set('sn-cari', semua);
                CSS.highlights.set('sn-cari-kini', satu);
            } else if (hasil[kini]) {
                var pilihan = window.getSelection();
                pilihan.removeAllRanges();
                pilihan.addRange(hasil[kini].rentang);
            }
            var ada = hasil.length > 0;
            jumlah.textContent = !el.kata.value.trim() ? '' : ada ? (kini + 1) + ' dari ' + hasil.length : 'Tidak ada';
            jumlah.classList.toggle('kosong', !ada);
            ['mundur', 'maju', 'satu', 'semua'].forEach(function (k) { el[k].disabled = !ada; });
        }
        function gulir() {
            if (!hasil[kini]) return;
            var r = hasil[kini].rentang.getBoundingClientRect(), k = isi.getBoundingClientRect();
            if (r.top < k.top + 10 || r.bottom > k.bottom - 10) isi.scrollTop += r.top - k.top - 90;
            r = hasil[kini].rentang.getBoundingClientRect();
            var kepala = document.getElementById('frm-kepala'), atas = 70, bawah = window.innerHeight - 20;
            if (kepala && getComputedStyle(kepala).position === 'sticky' && !$kotak.hasClass('fullscreen')) atas = Math.min(kepala.offsetHeight + 70, 260);
            var tempel = getComputedStyle(bar).position === 'fixed';
            if (tempel) { atas = bar.getBoundingClientRect().bottom + 12; bawah -= 80; }
            if (r.top >= atas && r.bottom <= bawah) return;
            /* Kotak pencarian diusahakan tetap terlihat bersama hasilnya */
            var geser = tempel ? r.top - atas - 40 : bar.getBoundingClientRect().top - atas;
            if (!tempel && (r.bottom - geser > bawah || r.top - geser < atas)) geser = r.top - window.innerHeight / 2;
            window.scrollBy({ top: geser, behavior: 'instant' });
        }
        /* Hasil pertama di posisi acuan atau sesudahnya, supaya tidak selalu melompat ke awal tulisan */
        function terdekat() {
            if (!hasil.length) return -1;
            if (!acuan || !isi.contains(acuan.startContainer)) return 0;
            for (var i = 0; i < hasil.length; i++) if (hasil[i].rentang.compareBoundaryPoints(Range.START_TO_START, acuan) >= 0) return i;
            return 0;
        }
        function ulang(diam) { cari(); kini = terdekat(); tandai(); if (!diam) gulir(); }
        function pindah(arah) {
            if (!hasil.length) return;
            kini = (kini + arah + hasil.length) % hasil.length;
            acuan = hasil[kini].rentang.cloneRange();
            acuan.collapse(true);
            tandai(); gulir();
        }

        function catat() {
            var riwayat = ctx.modules.editor.history, puncak = riwayat.stack[riwayat.stackOffset];
            if (!puncak || puncak.contents !== isi.innerHTML) riwayat.recordUndo();
        }
        function tukar(h, baru) {
            /* Awal kalimat tetap huruf besar bila pencarian tidak membedakan huruf */
            var a = h.teks.charAt(0);
            if (!persis() && baru && a !== a.toLowerCase()) baru = baru.charAt(0).toUpperCase() + baru.slice(1);
            for (var i = h.bagian.length - 1; i >= 0; i--) {
                var b = h.bagian[i], n = b.n;
                n.replaceData(b.a, b.b - b.a, i === 0 ? baru : '');
                while (n !== isi && n.parentNode && !n.textContent && (n.nodeType === 3 ? n.parentNode !== isi && !BLOK.test(n.parentNode.tagName) : !BLOK.test(n.tagName) && !n.children.length)) {
                    var induk = n.parentNode;
                    induk.removeChild(n);
                    n = induk;
                }
            }
        }
        function ganti(semua) {
            if (!hasil.length || isi.getAttribute('contenteditable') === 'false') return;
            var daftar = semua ? hasil.slice() : [hasil[kini]], baru = el.baru.value;
            catat();
            if (!semua) {
                acuan = document.createRange();
                acuan.setStart(daftar[0].rentang.endContainer, daftar[0].rentang.endOffset);
            }
            for (var i = daftar.length - 1; i >= 0; i--) tukar(daftar[i], baru);
            if (!semua && !isi.contains(acuan.startContainer)) acuan = null;
            catat();
            sendiri = true;
            ctx.triggerEvent('change', isi.innerHTML, ctx.layoutInfo.editable);
            sendiri = false;
            ulang(semua);
            kabar.firstChild.textContent = daftar.length + ' kata diganti.';
            kabar.hidden = false;
            if (!hasil.length) jumlah.textContent = '';
        }
        function urungkan() { kabar.hidden = true; ctx.invoke('editor.undo'); ulang(true); el.kata.focus(); }

        function tinggi() { if (ctx.invoke('fullscreen.isFullscreen')) $(window).trigger('resize'); }
        function bukaGanti(ya) {
            el.ganti.hidden = !ya;
            el.buka.setAttribute('aria-expanded', ya ? 'true' : 'false');
            tinggi();
        }
        function buka(denganGanti) {
            if ($kotak.hasClass('codeview')) return;
            var p = window.getSelection();
            if (p.rangeCount && isi.contains(p.anchorNode)) {
                acuan = p.getRangeAt(0).cloneRange();
                var dipilih = p.toString();
                if (dipilih.trim() && dipilih.length <= 100 && !/\n/.test(dipilih)) el.kata.value = dipilih.trim();
            }
            $alat[0].appendChild(bar); /* tombol lain dipasang belakangan, kotak ini tetap paling bawah */
            bar.hidden = false;
            if (denganGanti) bukaGanti(true);
            tinggi();
            el.kata.focus();
            el.kata.select();
            ulang();
        }
        function tutup(kembali) {
            if (bar.hidden) return;
            bar.hidden = kabar.hidden = true;
            if (bisaTandai) { CSS.highlights.delete('sn-cari'); CSS.highlights.delete('sn-cari-kini'); }
            tinggi();
            if (kembali) {
                isi.focus({ preventScroll: true });
                if (hasil[kini]) { var p = window.getSelection(); p.removeAllRanges(); p.addRange(hasil[kini].rentang.cloneRange()); }
            }
            hasil = []; kini = -1;
        }
        ctx.cariKata = function () { if (bar.hidden) buka(); else tutup(true); };

        /* Yang diketik di kotak pencarian bukan perubahan tulisan */
        ['input', 'change', 'keyup', 'keypress', 'paste'].forEach(function (n) { bar.addEventListener(n, function (e) { e.stopPropagation(); }); });
        el.kata.addEventListener('input', function () { kabar.hidden = true; ulang(); });
        el.maju.addEventListener('click', function () { pindah(1); });
        el.mundur.addEventListener('click', function () { pindah(-1); });
        el.persis.addEventListener('click', function () { el.persis.setAttribute('aria-pressed', persis() ? 'false' : 'true'); ulang(); });
        el.buka.addEventListener('click', function () { bukaGanti(el.ganti.hidden); if (!el.ganti.hidden) el.baru.focus(); });
        el.satu.addEventListener('click', function () { ganti(false); });
        el.semua.addEventListener('click', function () { ganti(true); });
        el.urung.addEventListener('click', urungkan);
        el.tutup.addEventListener('click', function () { tutup(true); });

        $kotak[0].addEventListener('keydown', function (e) {
            var tekan = String(e.key).toLowerCase(), ctrl = (mac ? e.metaKey : e.ctrlKey) && !e.altKey && !e.shiftKey, diBar = bar.contains(e.target);
            if (ctrl && (tekan === 'f' || (tekan === 'h' && !mac)) && !$kotak.hasClass('codeview')) {
                e.preventDefault(); e.stopPropagation();
                buka(tekan === 'h');
            } else if (e.key === 'Escape' && !bar.hidden) {
                e.preventDefault(); e.stopPropagation();
                tutup(true);
            } else if (diBar && e.key === 'Enter' && e.target.tagName === 'INPUT') {
                e.preventDefault(); e.stopPropagation();
                if (e.isComposing) return;
                if (e.target === el.baru) ganti(false); else pindah(e.shiftKey ? -1 : 1);
            } else if (diBar && ctrl && tekan === 'z' && !kabar.hidden) {
                e.preventDefault(); e.stopPropagation();
                urungkan();
            }
        }, true);

        /* Tulisan berubah selagi pencarian terbuka: hasilnya dihitung lagi tanpa menggulir */
        ctx.$note.on('summernote.change', function () {
            if (bar.hidden || sendiri) return;
            clearTimeout(tunda);
            tunda = setTimeout(function () { if (!bar.hidden && isi.isConnected) ulang(true); }, 250);
        }).on('summernote.codeview.toggled', function () { tutup(false); });
    };
</script>
