{{--
    Bilah di atas halaman siap cetak. Tombolnya dijalankan panel (LzCetak), karena halaman ini tampil di bingkai yang tidak
    boleh menjalankan skrip. $skrip = true hanya bila halamannya dibuka langsung.
--}}
<style>
    .bilah { display: none; }
    @media screen {
        body { padding: 84px 16px 32px !important; }
        .bilah { position: fixed; z-index: 99; top: 0; left: 0; right: 0; display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; justify-content: space-between; padding: 12px 18px; background: #fff; border-bottom: 1px solid #d5dbe3; color: #111; font: 14px/1.4 Arial, sans-serif; text-align: left; }
        .bilah small { display: block; color: #526076; font-size: 13px; }
        .bilah button { min-height: 38px; padding: 8px 16px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; font: 600 14px Arial, sans-serif; cursor: pointer; }
        .bilah button:first-child { border-color: #0d6efd; background: #0d6efd; color: #fff; }
        .bilah button:focus-visible { outline: 2px solid #0d6efd; outline-offset: 2px; }
        @media (max-width: 600px) { body { padding: 128px 0 0 !important; } }
    }
</style>
<div class="bilah">
    <div><b>{{ $teks }}</b><small>Untuk menyimpan sebagai PDF, pilih "Simpan sebagai PDF" di jendela cetak.</small></div>
    <div><button type="button" data-cetak>Cetak</button> <button type="button" data-tutup>Tutup</button></div>
</div>
@if($skrip ?? false)
<script>
    document.querySelector('[data-cetak]').onclick = function () { window.print(); };
    document.querySelector('[data-tutup]').onclick = function () { window.close(); };
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
</script>
@endif
