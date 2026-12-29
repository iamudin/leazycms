{{-- Jendela komentar satu tulisan di daftar modul. Dibuka dengan show_comment(id, judul). --}}
@include('cms::backend.comments.gaya')
@push('styles')
<style>
    .kmt--ringkas { grid-template-columns: auto minmax(0, 1fr); }
    .kmd .modal-content { border: 0; border-radius: 14px; overflow: hidden; }
    .kmd .modal-header { align-items: center; gap: 12px; padding: 16px; border-bottom: 0; }
    .kmd .modal-header > div { flex: 1; min-width: 0; }
    .kmd h2 { margin: 0; font-size: 18px; font-weight: 700; }
    .kmd-judul { display: block; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .kmd .modal-body { min-height: 220px; padding: 0; transition: opacity .15s .1s; }
    .kmd.memuat .modal-body { opacity: .5; pointer-events: none; }
    .kmd-massal { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 12px 16px; background: #fff8eb; }
    .kmd-massal ~ .kmt:nth-child(2), .kmd [data-isi] > .kmt:first-child { border-top: 0; }
    .kmd-kabar { display: flex; flex-wrap: wrap; gap: 6px 14px; align-items: center; padding: 12px 16px; background: #0f172a; color: #fff; }
    .kmd-kabar[data-jenis=salah] { background: #8f1d14; }
    .kmd-kabar span { flex: 1; min-width: 0; }
    .kmd-kabar button { padding: 4px 8px; border: 0; background: none; color: #fff; font-weight: 700; text-decoration: underline; cursor: pointer; }
    .kmd [hidden] { display: none !important; }
    .kmd .kmt-tulis textarea { min-height: 84px; resize: vertical; }
    .kmd .kmt-foto { display: flex; }
    @media (max-width: 575px) { .kmd .modal-dialog { margin: 8px; } .kmd .modal-dialog-scrollable { max-height: calc(100% - 16px); } .kmd .modal-dialog-scrollable .modal-content { max-height: calc(100vh - 16px); } .kmd .kmt-foto { display: none; } .kmd .kmt { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="modal fade tnt pos kmd" id="commentModal" tabindex="-1" role="dialog" aria-labelledby="kmd-kepala" aria-hidden="true" data-alamat="{{ route('comments.get', 'ID') }}" data-tindak="{{ route('comments.tindak') }}">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <div><h2 id="kmd-kepala">Komentar</h2><span class="tnt-redup kmd-judul"></span></div>
                <button type="button" class="tnt-tombol tnt-tombol--ikon" data-dismiss="modal" aria-label="Tutup"><i class="fa fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body" aria-live="polite"></div>
            <div class="kmd-kabar" role="status" hidden><span></span><button type="button" data-urung>Urungkan</button></div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.getElementById('commentModal');
    if (!akar || akar.dataset.siap) return;
    akar.dataset.siap = '1';
    var $akar = $(akar), isi = akar.querySelector('.modal-body'), kabar = akar.querySelector('.kmd-kabar'), judul = akar.querySelector('.kmd-judul');
    var alamat = '', urutan = 0, berubah = false, urung = null, waktu = null, draf = {};
    var balik = { publish: 'draft', draft: 'publish', hapus: 'pulihkan', pulihkan: 'hapus' };

    var lapor = function (teks, salah, batal) {
        clearTimeout(waktu);
        urung = batal || null;
        kabar.querySelector('span').textContent = teks;
        kabar.dataset.jenis = salah ? 'salah' : 'baik';
        kabar.querySelector('button').hidden = !urung;
        kabar.hidden = false;
        waktu = setTimeout(function () { kabar.hidden = true; }, salah || urung ? 9000 : 4000);
    };
    var gagal = function (x) {
        var d = x.responseJSON || {}, k = d.errors && Object.keys(d.errors)[0];
        lapor(k ? d.errors[k][0] : (x.status === 0 ? 'Tidak terhubung. Periksa koneksi internet, lalu coba lagi.' : d.message || 'Tidak berhasil. Coba lagi.'), true);
    };
    var muat = function (url, atas) {
        var giliran = ++urutan;
        alamat = url;
        akar.classList.add('memuat');
        return $.ajax({ url: url, dataType: 'html' }).done(function (html) {
            if (giliran !== urutan) return;
            isi.innerHTML = html;
            if (atas) isi.scrollTop = 0;
            // Balasan yang belum dikirim tidak hilang saat daftar dimuat ulang
            isi.querySelectorAll('.kmt-tulis').forEach(function (f) { if (draf[f.action]) { f.elements.content.value = draf[f.action]; buka(f.closest('.kmt'), true, true); } });
            var j = isi.firstElementChild;
            if (j && j.dataset.judul) judul.textContent = j.dataset.judul;
        }).fail(function (x) {
            if (giliran !== urutan) return;
            if (!isi.children.length) isi.innerHTML = '<div class="tnt-kosong"><p>Komentar gagal dimuat.</p><button type="button" class="tnt-tombol" data-buka>Coba lagi</button></div>';
            else gagal(x);
        }).always(function () { if (giliran === urutan) akar.classList.remove('memuat'); });
    };
    var kirim = function (url, data) {
        return $.ajax({ url: url, method: 'POST', data: $.extend({ _token: '{{ csrf_token() }}' }, data), headers: { Accept: 'application/json' } }).done(function () { berubah = true; });
    };
    var tindak = function (aksi, ids, tanpaUrung) {
        akar.classList.add('memuat');
        return kirim(akar.dataset.tindak, { aksi: aksi, ids: ids }).done(function (r) {
            lapor(r.message, false, !tanpaUrung && balik[aksi] ? { aksi: balik[aksi], ids: ids } : null);
            muat(alamat);
        }).fail(function (x) { akar.classList.remove('memuat'); gagal(x); });
    };

    window.show_comment = function (id, nama) {
        isi.innerHTML = '<div class="tnt-kosong"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i><p style="margin-top:10px">Memuat komentar…</p></div>';
        judul.textContent = nama || '';
        kabar.hidden = true;
        berubah = false;
        $akar.modal('show');
        muat(akar.dataset.alamat.replace('ID', id));
    };
    // Jumlah komentar di daftar tulisan diperbarui sesudah jendela ditutup, tanpa pindah halaman
    $akar.on('hidden.bs.modal', function () { if (berubah && $('.datatable').length) $('.datatable').DataTable().ajax.reload(null, false); });

    $akar.on('click', '[data-buka]', function () { muat(this.dataset.buka || alamat, true); });
    $akar.on('click', '.pagination a', function (e) { e.preventDefault(); muat(this.href, true); });
    $akar.on('click', '[data-urung]', function () { var u = urung; if (!u) return; kabar.hidden = true; tindak(u.aksi, u.ids, true); });
    $akar.on('click', '[data-aksi]', function () {
        // Hapus permanen tidak bisa diurungkan, jadi perlu ditekan dua kali
        if (this.dataset.aksi === 'buang' && !this.dataset.yakin) {
            var b = this, awal = b.innerHTML;
            b.dataset.yakin = '1';
            b.textContent = 'Tekan lagi untuk menghapus selamanya';
            setTimeout(function () { delete b.dataset.yakin; b.innerHTML = awal; }, 4000);
            return;
        }
        tindak(this.dataset.aksi, this.dataset.ids ? this.dataset.ids.split(',') : [this.dataset.id]);
    });

    var buka = function (baris, ya, diam) {
        var f = baris.querySelector('.kmt-tulis');
        f.hidden = !ya;
        baris.querySelector('[data-balas]').setAttribute('aria-expanded', ya);
        if (ya && !diam) { f.elements.content.focus(); f.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    };
    $akar.on('click', '[data-balas]', function () { var b = this.closest('.kmt'); buka(b, b.querySelector('.kmt-tulis').hidden); });
    $akar.on('click', '[data-batal]', function () { var f = this.closest('.kmt-tulis'); delete draf[f.action]; f.reset(); buka(this.closest('.kmt'), false); });
    $akar.on('input', '.kmt-tulis textarea', function () { draf[this.form.action] = this.value; });
    $akar.on('keydown', '.kmt-tulis textarea', function (e) { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) $(this.form).trigger('submit'); });
    $akar.on('submit', '.kmt-tulis', function (e) {
        e.preventDefault();
        var t = this.querySelector('[type=submit]'), kotak = this.elements.content;
        if (t.disabled) return;
        if (!kotak.value.trim()) { lapor('Tulis balasannya dulu.', true); return kotak.focus(); }
        t.disabled = true;
        var tujuan = this.action;
        kirim(tujuan, { content: kotak.value }).done(function (r) { delete draf[tujuan]; lapor(r.message); muat(alamat); }).fail(gagal).always(function () { t.disabled = false; });
    });
});
</script>
