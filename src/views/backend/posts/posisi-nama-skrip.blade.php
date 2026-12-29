{{-- Nama posisi dirapikan selagi diketik, misalnya "Menu Samping" menjadi menu-samping. Dipakai form menu dan banner. --}}
<script>
(function () {
    // Sama dengan MenuPosition::kunci() di server
    window.namaPosisi = function (teks) {
        return teks.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/_+/g, '-').replace(/@/g, '-at-').replace(/[^a-z0-9\s-]+/g, '').replace(/[-\s]+/g, '-').replace(/^-|-$/g, '');
    };
    if (window.namaPosisiSiap) return;
    window.namaPosisiSiap = true;
    // Ditangkap lebih awal, karena isian ganti nama menahan peristiwanya supaya formulir tidak ditandai berubah
    document.addEventListener('input', function (e) {
        var p = e.target.id && document.querySelector('[data-nama-dari="' + CSS.escape(e.target.id) + '"]');
        if (!p) return;
        var nama = namaPosisi(e.target.value);
        p.querySelector('b').textContent = nama;
        p.hidden = !nama || nama === e.target.value.trim();
    }, true);
})();
</script>
