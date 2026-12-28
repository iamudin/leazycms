{{-- Pita website demo. Hitung mundurnya memakai sisa detik dari server, jadi tidak bergantung pada jam komputer pengunjung. --}}
@php $sisaDemo = \Leazycms\Web\Support\DemoMode::sisaDetik(); $daftarDemo = \Leazycms\Web\Support\DemoMode::alamatDaftar(); $menitDemo = \Leazycms\Web\Support\DemoMode::menit(); @endphp
<div class="dmo" id="dmo" role="status" data-sisa="{{ $sisaDemo }}">
    <i class="fa fa-flask" aria-hidden="true"></i>
    <p><b>Panel demo.</b> <span data-kosong @if($sisaDemo !== null) hidden @endif>Silakan tambah data baru. Data contoh hanya bisa dilihat.</span><span data-hitung @if($sisaDemo === null) hidden @endif>Data buatan Anda terhapus dalam <b data-jam aria-live="off"></b>. Waktunya diulang tiap kali Anda menyimpan.</span></p>
    @if($daftarDemo)<a class="dmo-buat" href="{{ $daftarDemo }}" target="_blank" rel="noopener">Buat website saya</a>@endif
</div>
<style>
    .dmo { display: flex; flex-wrap: wrap; gap: 8px 12px; align-items: center; margin: 0 0 18px; padding: 10px 14px; border: 1px solid #f0d9a4; border-radius: 10px; background: #fff8e6; color: #5c4306; font-size: 14px; }
    .dmo > i { color: #b7791f; font-size: 17px; }
    .dmo p { flex: 1 1 260px; margin: 0; } .dmo [hidden] { display: none; }
    .dmo [data-jam] { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dmo-buat { padding: 6px 13px; border-radius: 8px; background: #9a5b09; color: #fff; font-weight: 600; text-decoration: none; transition: background .15s; } .dmo-buat:hover { background: #7c4806; color: #fff; }
</style>
<script>
(function () {
    var akhir = null;
    function atur(sisa) {
        akhir = sisa === '' || sisa === null || isNaN(sisa) ? null : Date.now() + Number(sisa) * 1000;
        tampil();
    }
    function tampil() {
        var el = document.getElementById('dmo');
        if (!el) return;
        var sisa = akhir === null ? null : Math.max(0, Math.round((akhir - Date.now()) / 1000));
        if (sisa === 0) akhir = sisa = null;
        el.querySelector('[data-kosong]').hidden = sisa !== null;
        el.querySelector('[data-hitung]').hidden = sisa === null;
        if (sisa !== null) el.querySelector('[data-jam]').textContent = Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0');
    }
    /* Satu penghitung untuk seluruh sesi SPA; halaman berikutnya hanya memberi sisa waktu yang baru */
    if (window.aturDemo) window.aturDemo(document.getElementById('dmo').dataset.sisa);
    else {
        window.aturDemo = atur;
        atur(document.getElementById('dmo').dataset.sisa);
        setInterval(tampil, 1000);
        document.addEventListener('livewire:navigated', function () { var el = document.getElementById('dmo'); if (el) atur(el.dataset.sisa); });
        /* jQuery dimuat setelah pita ini, jadi pemantau simpanannya dipasang begitu jQuery ada */
        var pasang = setInterval(function () {
            if (!window.jQuery) return;
            clearInterval(pasang);
            jQuery(document).ajaxComplete(function (e, x) {
                var el = document.getElementById('dmo'), s = x.getResponseHeader('X-Demo-Sisa');
                if (s !== null && el) { el.dataset.sisa = s; atur(s); }
            });
        }, 200);
    }
})();
</script>
