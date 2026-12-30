{{-- Tombol Pratinjau di formulir: isian sekarang ditampilkan di halaman website tanpa disimpan. --}}
@include('cms::backend.posts.pratinjau', ['penuh' => true])
@push('scripts')
<script>
    $(function () {
        var jendela = document.getElementById('prv-jendela'), tombol = document.getElementById('frm-pratinjau');
        if (!jendela || !tombol || jendela.dataset.siap) return;
        jendela.dataset.siap = '1';
        var layar = LzPratinjau(jendela), minta = null, gulir = '';
        function tutup() {
            if (jendela.hidden) return;
            if (minta) minta.abort();
            jendela.hidden = true;
            document.body.style.overflow = gulir;
            tombol.focus();
        }
        tombol.addEventListener('click', function () {
            var isi = window.isianPratinjau ? window.isianPratinjau() : { data: new FormData(), berkas: 0 };
            gulir = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            jendela.hidden = false;
            jendela.focus();
            layar.tunggu();
            minta = $.ajax({
                url: tombol.dataset.url, method: 'POST', data: isi.data, processData: false, contentType: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), Accept: 'application/json' }
            }).done(function (r) {
                layar.buka(r.url, r.catatan.concat(isi.berkas ? ['Berkas yang baru dipilih baru terlihat setelah disimpan.'] : []));
            }).fail(function (x, sebab) {
                if (sebab === 'abort') return;
                var r = x.responseJSON || {};
                if (x.status === 422 && r.errors && isi.salah) { tutup(); isi.salah(r.errors, 'Pratinjau belum bisa dibuka. Periksa isian yang ditandai merah.'); return; }
                layar.gagal({ 0: 'Tidak ada sambungan internet.', 401: 'Sesi Anda berakhir. Masuk lagi di tab lain, lalu coba lagi.', 403: 'Anda tidak punya izin membuka pratinjau ini.', 419: 'Sesi Anda berakhir. Masuk lagi di tab lain, lalu coba lagi.', 429: 'Terlalu sering. Tunggu sebentar, lalu coba lagi.' }[x.status] || 'Pratinjau gagal disiapkan. Coba lagi.');
            }).always(function () { minta = null; });
        });
        jendela.querySelector('[data-tutup]').addEventListener('click', tutup);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && document.contains(jendela) && !jendela.hidden) { e.preventDefault(); tutup(); } });
        // Tombol Tab tidak keluar ke formulir di belakangnya
        jendela.addEventListener('focusout', function (e) { if (!jendela.hidden && e.relatedTarget && !jendela.contains(e.relatedTarget)) jendela.focus(); });
        document.addEventListener('livewire:navigating', function () { if (!jendela.hidden) document.body.style.overflow = gulir; }, { once: true });
    });
</script>
@endpush
