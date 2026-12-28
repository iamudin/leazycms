{{-- Alamat dengan ?isi=nama_isian membuka bagian tempat isian itu berada, lalu menyorotnya (dipakai himbauan di Dashboard). --}}
@if(is_string($isi = request('isi')) && preg_match('/^[a-z0-9_]+$/', $isi))
<style>
    .lz-sorot { border-radius: 8px; outline: 2px solid #d08700; outline-offset: 8px; }
    .lz-sorot.usai { outline-color: transparent; transition: outline-color .6s; }
</style>
<script>
    $(function () {
        // Menunggu skrip formulirnya siap dulu
        setTimeout(function () {
            var nama = @json($isi), semua = Array.prototype.slice.call(document.querySelectorAll('[name="' + nama + '"], [name="' + nama + '_gmedia"]'));
            var i = semua.filter(function (e) { return e.type !== 'hidden'; })[0] || semua[0] || document.querySelector('[data-field="' + nama + '"]');
            if (!i) return;
            var bagian = i.closest('.tnt-bagian'), lipat = i.closest('details'), wadah = i.closest('.tnt-kolom, .form-group') || i.parentElement;
            var tombol = bagian && document.querySelector('[data-bagian="' + bagian.id.slice(4) + '"]');
            if (tombol) tombol.click();
            if (lipat) lipat.open = true;
            wadah.classList.add('lz-sorot');
            wadah.scrollIntoView({ block: 'center' });
            if (i.type !== 'hidden' && i.type !== 'file' && i.offsetParent) i.focus({ preventScroll: true });
            setTimeout(function () { wadah.classList.add('usai'); }, 3500);
        }, 80);
    });
</script>
@endif
