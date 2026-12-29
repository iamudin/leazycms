{{-- Tombol di kotak Posisi menu. Disertakan di dalam push milik form-menu: push dari berkas yang disertakan akan mendahului jquery.nestable. --}}
<script>
(function () {
    var kotak = document.getElementById('susun-posisi');
    if (!kotak || kotak.dataset.siap) return;
    kotak.dataset.siap = '1';

    // Isi kotak diganti dari balasan server; pilihan yang belum disimpan dipertahankan
    window.gambarPosisi = function (halaman, dari, ke) {
        var baru = halaman.getElementById('susun-posisi'), kini = kotak.querySelector('[name=posisi_menu]:checked');
        if (!baru) return;
        var nilai = kini && kini.value !== '__lain' ? (kini.value === dari ? ke : kini.value) : null;
        kotak.innerHTML = baru.innerHTML;
        kotak.querySelectorAll('[name=posisi_menu]').forEach(function (r) { if (r.value === nilai) r.checked = true; });
    };
    function kirim(isi, tombol, gagal) {
        tombol.forEach(function (t) { t.disabled = true; });
        $.ajax({ url: kotak.dataset.alamat, type: 'POST', data: isi, headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' } }).done(function (r) {
            if (!r || !r.html) return kabari('Muat ulang halaman ini, lalu coba lagi.', 'danger');
            gambarPosisi(new DOMParser().parseFromString(r.html, 'text/html'), isi.posisi, isi.aksi === 'ubah' ? namaPosisi(isi.nama) : null);
            kabari(isi.aksi === 'ubah' ? 'Nama posisi diganti.' : 'Posisi dihapus.', 'success');
        }).fail(function (x) {
            tombol.forEach(function (t) { t.disabled = false; });
            gagal((x.status === 422 || x.status === 403) && x.responseJSON && x.responseJSON.message || { 0: 'Tidak ada sambungan. Coba lagi.', 401: 'Sesi Anda berakhir. Masuk lagi, lalu coba lagi.', 403: 'Anda tidak punya izin mengubah menu ini.', 419: 'Sesi Anda berakhir. Muat ulang halaman ini.' }[x.status] || 'Belum berhasil. Coba lagi.');
        });
    }
    function tutup() { var g = kotak.querySelector('.susun-ganti-nama'); if (g) { g.previousElementSibling.hidden = false; g.remove(); } }
    function bukaUbah(b) {
        tutup();
        var g = document.createElement('div');
        g.className = 'susun-ganti-nama';
        g.innerHTML = '<label for="posisi-nama">Nama posisi</label><input type="text" class="tnt-isian" id="posisi-nama" maxlength="60" autocomplete="off">'
            + '<p class="tnt-redup mt-2 mb-0" data-nama-dari="posisi-nama" hidden>Disimpan dengan nama <b></b></p>'
            + '<p class="tnt-redup mt-2 mb-0 ket"></p><p class="salah" role="alert" hidden></p>'
            + '<div class="aksi"><button type="button" class="tnt-tombol tnt-tombol--utama">Simpan nama</button><button type="button" class="tnt-tombol">Batal</button></div>';
        var isian = g.querySelector('input'), salah = g.querySelector('.salah'), tombol = Array.from(g.querySelectorAll('.aksi button'));
        isian.value = b.dataset.posisi;
        g.querySelector('.ket').textContent = (b.dataset.pemakai ? 'Menu ' + b.dataset.pemakai + ' ikut berpindah ke nama baru. ' : '') + 'Bila template memakai nama lama, pembuat template perlu ikut menggantinya.';
        // Isian ini punya tombol simpan sendiri, jadi formulirnya tidak ikut ditandai berubah
        ['input', 'change'].forEach(function (n) { g.addEventListener(n, function (e) { e.stopPropagation(); salah.hidden = true; }); });
        function simpanNama() {
            var nama = isian.value.trim();
            if (namaPosisi(nama) === b.dataset.posisi) return tutup();
            kirim({ aksi: 'ubah', posisi: b.dataset.posisi, nama: nama }, tombol, function (pesan) { salah.textContent = pesan; salah.hidden = false; isian.focus(); });
        }
        isian.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); if (!tombol[0].disabled) simpanNama(); }
            if (e.key === 'Escape') { e.preventDefault(); tutup(); b.querySelector('[data-posisi-ubah]').focus(); }
        });
        tombol[0].addEventListener('click', simpanNama);
        tombol[1].addEventListener('click', function () { tutup(); b.querySelector('[data-posisi-ubah]').focus(); });
        b.querySelector('.susun-buatan-aksi').hidden = true;
        b.appendChild(g);
        isian.dispatchEvent(new Event('input', { bubbles: true }));
        isian.focus(); isian.select();
    }
    kotak.addEventListener('click', function (e) {
        var t = e.target.closest('[data-posisi-ubah], [data-posisi-hapus]'), b = t && t.closest('.susun-buatan');
        if (!b) return;
        if (t.hasAttribute('data-posisi-ubah')) return bukaUbah(b);
        if (b.dataset.pemakai) return kabari('Posisi ini masih dipakai menu ' + b.dataset.pemakai + '. Pindahkan dulu ke posisi lain.', 'warning');
        konfirmasi({ title: 'Hapus posisi "' + b.dataset.label + '"?', text: (b.dataset.kembali ? 'Menu ini kembali ke posisi "' + b.dataset.kembali + '", sesuai namanya. ' : '') + 'Isi menunya tidak ikut terhapus.', confirmButtonText: 'Ya, hapus' }, function (ya) {
            if (ya) kirim({ aksi: 'hapus', posisi: b.dataset.posisi }, [t], function (pesan) { kabari(pesan, 'danger'); });
        });
    });
})();
</script>
