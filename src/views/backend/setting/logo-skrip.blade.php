{{-- Gaya dan skrip pembuat logo. --}}
@push('styles')
<style>
    .lgo [hidden] { display: none !important; }
    .lgo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 400px); gap: 0 32px; align-items: start; }
    .lgo-isi { grid-column: 1; grid-row: 1; min-width: 0; }
    .lgo-lihat { grid-column: 2; grid-row: 1; position: sticky; top: 66px; z-index: 3; }
    .lgo-latar { display: flex; align-items: center; justify-content: center; height: 130px; padding: 18px; border: 1px solid var(--tnt-garis); border-radius: 10px 10px 0 0; background: #fff; }
    .lgo-latar.gelap { height: 130px; border-color: #0f172a; border-radius: 0 0 10px 10px; background: #0f172a; }
    .lgo-latar img { max-width: 100%; max-height: 100%; object-fit: contain; transition: opacity .15s; }
    .lgo.proses .lgo-latar img { opacity: .55; }
    .lgo-gaya { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 8px; }
    .lgo-gaya button { padding: 0 0 7px; border: 1px solid var(--tnt-garis); border-radius: 10px; background: #fff; color: #334155; font-size: 13px; cursor: pointer; overflow: hidden; }
    .lgo-gaya button:hover { border-color: var(--tnt-utama); }
    .lgo-gaya span { display: flex; align-items: center; justify-content: center; height: 58px; margin-bottom: 6px; padding: 8px; background: #f8fafc; }
    .lgo-gaya img { max-width: 100%; max-height: 100%; object-fit: contain; } .lgo-gaya img:not([src]) { visibility: hidden; }
    .lgo-pilih { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; } .lgo-pilih.dua { grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); }
    .lgo-pilih label, .lgo-ikon label { position: relative; margin: 0; cursor: pointer; }
    .lgo-pilih input, .lgo-ikon input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .lgo-pilih span { display: flex; align-items: center; justify-content: center; min-height: 40px; padding: 6px; border: 1px solid #cbd5e1; border-radius: 8px; color: #334155; font-size: 13px; line-height: 1.25; text-align: center; }
    .lgo-ikon { display: grid; grid-template-columns: repeat(auto-fill, minmax(42px, 1fr)); gap: 6px; }
    .lgo-ikon span { display: flex; align-items: center; justify-content: center; height: 42px; border: 1px solid var(--tnt-garis); border-radius: 8px; color: #334155; font: 900 17px "Font Awesome 6 Free"; }
    .lgo-pilih input:checked + span, .lgo-ikon input:checked + span { border-color: var(--tnt-utama); background: color-mix(in srgb, var(--tnt-utama) 8%, #fff); color: var(--tnt-utama); font-weight: 600; } .lgo-ikon input:checked + span { font-weight: 900; }
    .lgo-pilih input:focus-visible + span, .lgo-ikon input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .lgo-warna { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 8px; }
    .lgo-warna label { display: flex; gap: 10px; align-items: center; margin: 0; font-size: 14px; cursor: pointer; }
    .lgo-warna input { flex: none; width: 48px; height: 38px; padding: 3px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; cursor: pointer; }
    .lgo-saran { margin-top: 12px; } .lgo-saran div { display: flex; gap: 8px; margin-top: 6px; }
    .lgo-saran button { width: 36px; height: 36px; border: 2px solid #fff; border-radius: 50%; box-shadow: 0 0 0 1px #cbd5e1; cursor: pointer; }
    .lgo input[type=range] { width: 100%; height: 30px; accent-color: var(--tnt-utama); }
    @media (max-width: 1199px) { .lgo { grid-template-columns: minmax(0, 1fr); } .lgo-lihat { grid-column: 1; top: 50px; margin-bottom: 16px; padding: 8px 0 12px; border-bottom: 1px solid var(--tnt-garis); background: #fff; } .lgo-lihat .tnt-label { display: none; } .lgo-isi { grid-row: 2; } .lgo-latar { height: 74px; padding: 10px; } .lgo-latar.gelap { height: 60px; } }
    .lgo-alamat { margin-bottom: 8px; } .lgo-alamat small { display: block; margin-bottom: 3px; color: var(--tnt-redup); font-size: 13px; }
</style>
@endpush
@push('scripts')
<script>
    window.LzLogo = function (form) {
        var akar = form.querySelector('.lgo');
        if (!akar) return null;
        var gaya = JSON.parse(akar.dataset.gaya), susunan = form.elements.logo_layout, galat = akar.querySelector('.lgo-lihat .usr-salah');
        var nilai = function (n) { var i = form.elements[n]; return i ? i.value : ''; };
        /* Gambar lambang: yang tersimpan, yang dipilih dari media, atau berkas baru */
        var adaGambar = function () {
            var w = akar.querySelector('.set-gambar'), i = form.elements.logo_image, l = w.querySelector('.media-input-wrapper');
            i = i && !i.tagName ? i[i.length - 1] : i;
            return l.style.display === 'none' || !!(i && ((i.files && i.files.length) || (i.type !== 'file' && i.value)));
        };
        var atur = function () {
            var s = nilai('logo_susunan'), m = nilai('logo_mark'), lambang = s !== 'teks';
            var ada = { lambang: lambang, gambar: m === 'gambar', inisial: m === 'inisial', ikon: m === 'ikon', bidang: lambang && m !== 'gambar', tulisan: s !== 'gambar', tonjol: s !== 'gambar' && nilai('logo_accent').trim() !== '' };
            akar.querySelectorAll('[data-bila]').forEach(function (e) { e.hidden = !ada[e.dataset.bila]; });
            akar.querySelector('.lgo-saran').hidden = !(ada.gambar && lambang && akar.querySelector('.lgo-saran button'));
        };
        /* Hanya isian logo yang dikirim; gambar yang tidak diganti dibaca server dari yang tersimpan */
        var data = function (tambah) {
            var f = new FormData();
            new FormData(form).forEach(function (v, k) { if ((k.indexOf('logo_') === 0 && !(v instanceof File && !v.size)) || k === '_token') f.append(k, v); });
            f.set('logo_layout', nilai('logo_susunan'));
            Object.keys(tambah || {}).forEach(function (k) { f.set(k, tambah[k]); });
            return f;
        };
        var ambil = function (tambah, batal) { return fetch(akar.dataset.logo, { method: 'POST', body: data(tambah), headers: { Accept: 'application/json' }, signal: batal }); };
        var pasang = function (img, blob) { var u = URL.createObjectURL(blob); img.onload = function () { URL.revokeObjectURL(u); }; img.src = u; };
        var jeda, jedaGaya, kini, tampilGaya = false;
        var gambar = function () {
            if (kini) kini.abort();
            var c = kini = new AbortController();
            akar.classList.add('proses');
            Promise.all([{}, { gelap: 1 }].map(function (t) {
                return ambil(t, c.signal).then(function (r) {
                    if (!r.ok) return r.json().catch(function () { return {}; }).then(function (d) { throw new Error(r.status === 419 ? 'Sesi Anda habis. Muat ulang halaman.' : ((d.errors && d.errors.logo_image && d.errors.logo_image[0]) || 'Pratinjau belum bisa dibuat. Coba lagi.')); });
                    if (!t.gelap) saran((r.headers.get('X-Warna') || '').split(',').filter(Boolean));
                    return r.blob();
                });
            })).then(function (b) {
                pasang(akar.querySelector('[data-terang]'), b[0]);
                pasang(akar.querySelector('[data-gelap]'), b[1]);
                galat.hidden = true;
            }).catch(function (e) {
                if (e.name === 'AbortError') return;
                galat.textContent = e.message;
                galat.hidden = false;
            }).then(function () { if (c === kini) akar.classList.remove('proses'); });
        };
        var gambarGaya = function () {
            tampilGaya = true;
            akar.querySelectorAll('[data-pakai]').forEach(function (b) { ambil(nilai('logo_mark') === 'gambar' && !adaGambar() ? { gaya: b.dataset.pakai, logo_mark: '' } : { gaya: b.dataset.pakai }).then(function (r) { return r.ok ? r.blob() : null; }).then(function (x) { if (x) pasang(b.querySelector('img'), x); }).catch(function () {}); });
        };
        var saran = function (w) {
            var d = akar.querySelector('.lgo-saran div');
            d.innerHTML = '';
            w.forEach(function (x) {
                var b = document.createElement('button');
                b.type = 'button'; b.style.background = x; b.title = x; b.setAttribute('aria-label', 'Pakai warna ' + x);
                b.addEventListener('click', function () { form.elements.logo_title_color.value = x; form.elements.logo_title_color.dispatchEvent(new Event('input', { bubbles: true })); });
                d.appendChild(b);
            });
            atur();
        };
        var berubah = function (nama) {
            susunan.value = nilai('logo_susunan');
            atur();
            clearTimeout(jeda);
            jeda = setTimeout(gambar, 300);
            if (!nama || /title$|description$|image|mark$|initials/.test(nama)) { clearTimeout(jedaGaya); jedaGaya = setTimeout(gambarGaya, 1200); }
        };
        akar.addEventListener('input', function (e) { if (!e.target.closest('[data-abaikan]')) berubah(e.target.name); });
        akar.addEventListener('change', function (e) { if (e.target.type === 'file' || e.target.name === 'logo_image') berubah('logo_image'); });
        $(akar).on('click', '.btn-remove-media, .btn-clear-gmedia', function () { setTimeout(function () { berubah('logo_image'); }); });
        new MutationObserver(function (m) { m.forEach(function (r) { r.addedNodes.forEach(function (n) { if (n.classList && n.classList.contains('gmedia-hidden') && n.value) berubah('logo_image'); }); }); }).observe(akar.querySelector('.set-gambar'), { childList: true, subtree: true });
        akar.querySelectorAll('[data-pakai]').forEach(function (b) {
            b.addEventListener('click', function () {
                var g = Object.assign({}, gaya[b.dataset.pakai]);
                if (nilai('logo_mark') === 'gambar' && adaGambar()) { delete g.logo_mark; delete g.logo_icon; }
                g.logo_susunan = g.logo_layout;
                delete g.logo_layout;
                Object.keys(g).forEach(function (k) {
                    var i = form.elements[k];
                    if (k === 'logo_uppercase') i.checked = g[k] === '1'; else if (i) i.value = g[k];
                });
                berubah('gaya');
                form.dispatchEvent(new Event('change'));
            });
        });
        atur();
        /* Contoh gaya baru digambar saat bagian Logo dibuka */
        new IntersectionObserver(function (m, p) { if (m.some(function (x) { return x.isIntersecting; })) { p.disconnect(); if (!tampilGaya) gambarGaya(); } }).observe(akar);
    };
</script>
@endpush
