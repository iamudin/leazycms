{{-- Dipakai dialog "Cetak daftar" dan "Cetak satu data": membuka halaman siap cetak, mengunduh berkas, dan mengingat pilihan. --}}
@push('styles')
<style>
    .ctk-baris { display: flex; flex-wrap: wrap; gap: 4px 12px; justify-content: space-between; margin-bottom: 8px; }
    .ctk-kolom { display: grid; grid-template-columns: repeat(auto-fill, minmax(175px, 1fr)); gap: 8px; }
    .ctk-kolom .tnt-pilih { padding: 9px 11px; overflow-wrap: anywhere; }
    .ctk-catatan { margin-top: 14px; padding: 10px 13px; border-radius: 10px; background: #fdf0d5; color: #7a4a00; }
    .ctk-layar { position: fixed; z-index: 10000; top: 0; left: 0; width: 100%; height: 100%; border: 0; background: #e5e7eb; }
    #modal-cetak [hidden], #modal-cetak-satu [hidden] { display: none !important; }
    @media (max-width: 575px) { .ctk-kolom { grid-template-columns: 1fr 1fr; } .ctk-kaki { flex-wrap: wrap; } .ctk-kaki > * { flex: 1 1 40%; } .ctk-kaki [type=submit] { flex-basis: 100%; } }
</style>
@endpush
@push('scripts')
<script>
window.LzCetak = (function () {
    var ingat = function (kunci) { try { return JSON.parse(localStorage.getItem(kunci)) || {}; } catch (e) { return {}; } };
    var simpan = function (kunci, isi) { try { localStorage.setItem(kunci, JSON.stringify(isi)); } catch (e) { } };
    // Halaman siap cetak ditampilkan di atas panel, bukan di tab baru: sebagian peramban membuka tab baru tanpa membawa isian formulirnya.
    // Bingkainya tidak boleh menjalankan skrip, jadi tombolnya dijalankan dari sini.
    var tampilkan = function (html) {
        var layar = document.createElement('iframe'), judulLama = document.title, pemicu = document.activeElement;
        var cetak = function () { layar.contentWindow.focus(); layar.contentWindow.print(); };
        var tutup = function () {
            document.removeEventListener('keydown', esc);
            document.removeEventListener('livewire:navigating', tutup);
            layar.remove();
            document.documentElement.style.overflow = '';
            document.title = judulLama;
            if (pemicu && pemicu.isConnected) pemicu.focus();
        };
        var esc = function (e) { if (e.key === 'Escape') tutup(); };
        layar.className = 'ctk-layar';
        layar.title = 'Halaman siap cetak';
        layar.setAttribute('sandbox', 'allow-same-origin allow-modals');
        layar.addEventListener('load', function () {
            var isi = layar.contentDocument, tombol = isi && isi.querySelector('[data-tutup]');
            if (!tombol) return;
            tombol.addEventListener('click', tutup);
            isi.querySelector('[data-cetak]').addEventListener('click', cetak);
            isi.addEventListener('keydown', esc);
            document.title = isi.title; // dipakai peramban sebagai nama berkas saat disimpan jadi PDF
            setTimeout(function () { if (layar.isConnected) cetak(); }, 300);
        });
        layar.srcdoc = html;
        document.addEventListener('keydown', esc);
        document.addEventListener('livewire:navigating', tutup);
        document.documentElement.style.overflow = 'hidden';
        document.body.appendChild(layar);
    };
    /** a: { form, isian, format, teks (tempat tulisan tombol), sibuk(true|false) } */
    var minta = function (a) {
        var asli = a.teks.textContent, kirim = new FormData(a.form), modal = $(a.form).closest('.modal');
        Object.keys(a.isian).forEach(function (k) { kirim.set(k, a.isian[k] == null ? '' : a.isian[k]); });
        kirim.set('format', a.format);
        a.sibuk(true);
        a.teks.textContent = 'Menyiapkan…';
        fetch(a.form.getAttribute('action'), { method: 'POST', body: kirim, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) {
            var cocok = (a.format === 'cetak' ? /html/ : /pdf|spreadsheet/).test(r.headers.get('Content-Type') || '');
            if (!r.ok || r.redirected || !cocok) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.errors ? Object.values(j.errors)[0][0] : (r.status < 500 && j.message) || 'Cetakan gagal disiapkan. Muat ulang halaman, lalu coba lagi.'); });
            if (a.format === 'cetak') return r.text().then(function (html) {
                modal.one('hidden.bs.modal', function () { tampilkan(html); }).modal('hide');
            });
            var nama = /filename="?([^";]+)/.exec(r.headers.get('Content-Disposition') || '');
            return r.blob().then(function (b) {
                var t = document.createElement('a'), url = URL.createObjectURL(b);
                t.href = url; t.download = nama ? nama[1] : 'cetakan';
                document.body.appendChild(t); t.click(); t.remove();
                setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
                modal.modal('hide');
            });
        }).catch(function (g) { kabari(g instanceof TypeError ? 'Server tidak menjawab. Coba lagi.' : g.message, 'danger'); }).finally(function () { a.teks.textContent = asli; a.sibuk(false); });
    };
    var simpanTtd = function (isian) { simpan('cetak:ttd', isian.reduce(function (o, i) { o[i.name] = i.value; return o; }, {})); };
    return { ingat: ingat, simpan: simpan, minta: minta, simpanTtd: simpanTtd };
})();
</script>
@endpush
