{{-- Kirim tanpa memuat ulang, supaya gambar yang sudah dipilih tidak hilang saat ada isian yang salah. Middleware merapatkan skrip menjadi satu baris: pakai titik koma dan komentar blok. --}}
<script>
(function () {
    document.querySelectorAll('form[data-sewa]').forEach(function (form) {
        if (form.dataset.siap || !window.fetch) return;
        form.dataset.siap = '1';
        var tombol = form.querySelector('[type=submit]'), teks = tombol.querySelector('span'), awal = teks.textContent;
        var hapus = function () { form.querySelectorAll('.cms-psn-galat').forEach(function (p) { p.remove(); }); };
        var tulis = function (nama, pesan) {
            var isian = nama && form.querySelector('[name="' + nama + '"]'), wadah = (isian && isian.closest('[data-isian]')) || form.querySelector('.cms-kirim');
            var p = document.createElement('p');
            p.className = 'cms-psn-galat';
            p.setAttribute('role', 'alert');
            p.textContent = pesan;
            wadah.appendChild(p);
            return isian || p;
        };
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (tombol.disabled) return;
            hapus();
            if (form.dataset.tahan) { var letak = tulis('mulai', form.dataset.tahan); letak.scrollIntoView({ block: 'center' }); return; }
            tombol.disabled = true;
            teks.textContent = 'Mengirim…';
            var selesai = function () { tombol.disabled = false; teks.textContent = awal; };
            /* CMS memeriksa berkas yang dipilih dan mengunci isiannya sebentar; dikirim setelah isiannya terbuka lagi. */
            var tunggu = function (sisa) { return sisa && form.querySelector('input[type=file]:disabled') ? new Promise(function (r) { setTimeout(r, 200); }).then(function () { return tunggu(sisa - 1); }) : Promise.resolve(); };
            tunggu(50).then(function () { return fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }); }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (d) {
                    if (r.ok && d.tujuan) { location.assign(d.tujuan); return; }
                    selesai();
                    var salah = d.errors || {}, nama = Object.keys(salah), pertama = null;
                    nama.forEach(function (n) { var el = tulis(n, salah[n][0]); pertama = pertama || el; });
                    if (!nama.length) pertama = tulis('', r.status === 429 ? 'Terlalu sering mencoba. Tunggu beberapa menit.' : (r.status === 419 ? 'Halaman ini sudah terlalu lama terbuka. Muat ulang lalu isi kembali.' : (r.status === 413 ? 'Gambarnya terlalu besar.' : 'Belum bisa dikirim. Coba lagi sebentar lagi.')));
                    if (salah.captcha || salah.umum) {
                        var kode = form.querySelector('.captcha-form-wrapper img'), ketik = form.querySelector('[name=captcha]');
                        if (kode) kode.click();
                        if (ketik) ketik.value = '';
                    }
                    if (pertama) { pertama.scrollIntoView({ block: 'center' }); if (pertama.focus) pertama.focus({ preventScroll: true }); }
                });
            }).catch(function () { selesai(); tulis('', 'Tidak tersambung. Periksa internet Anda lalu coba lagi.'); });
        });
    });
})();
</script>
