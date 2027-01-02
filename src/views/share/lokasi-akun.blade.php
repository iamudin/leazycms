{{-- Formulir bertanda data-lokasi-akun menanyakan lokasi perangkat saat dikirim. Browser selalu meminta izin, dan menolak tidak menghalangi.
     data-lokasi-akun="email,username" berarti hanya bila salah satu isian itu diubah. --}}
<script>
(function () {
    var pasang = function () {
        document.querySelectorAll('form[data-lokasi-akun]').forEach(function (f) {
            var tombol = f.querySelector('[type=submit]');
            if (f.dataset.lokasiSiap || !tombol || !navigator.geolocation) return;
            f.dataset.lokasiSiap = '1';
            var p = document.createElement('p');
            p.setAttribute('role', 'status');
            p.style.cssText = 'margin:0 0 12px;font-size:13px;line-height:1.5;color:#475569';
            p.textContent = f.dataset.lokasiAkun ? 'Bila email, username, password, atau hak akses diubah, browser menanyakan lokasi Anda untuk catatan keamanan. Boleh ditolak.' : 'Browser akan menanyakan lokasi Anda untuk catatan keamanan akun. Boleh ditolak.';
            p.dataset.semula = p.textContent;
            var letak = tombol.parentElement === f ? tombol : tombol.parentElement;
            letak.parentNode.insertBefore(p, letak);
            f.pesanLokasi = p;
        });
    };
    pasang();
    document.addEventListener('DOMContentLoaded', pasang);
    if (window.lokasiAkunSiap) return;
    window.lokasiAkunSiap = true;
    /* Isi halaman bisa diganti tanpa memuat ulang */
    document.addEventListener('focusin', pasang);
    /* Didahulukan dari penangan lain, supaya formulir baru dikirim setelah lokasinya terjawab */
    document.addEventListener('submit', function (e) {
        var f = e.target;
        if (!f.matches || !f.matches('form[data-lokasi-akun]') || !navigator.geolocation) return;
        if (f.lokasiTerjawab) { f.lokasiTerjawab = false; return; }
        if (f.dataset.lokasiAkun && !f.dataset.lokasiAkun.split(',').some(function (n) {
            return Array.prototype.some.call(f.querySelectorAll('[name="' + n + '"]'), function (i) { return i.tagName === 'SELECT' ? !(i.selectedOptions[0] || {}).defaultSelected : (/^(radio|checkbox)$/.test(i.type) ? i.checked !== i.defaultChecked : i.value !== i.defaultValue); });
        })) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        if (f.lokasiDicari) return;
        f.lokasiDicari = true;
        var kirim = e.submitter, isi = f.querySelector('input[name=lokasi_akun]'), p = f.pesanLokasi, batas;
        if (!isi) { isi = document.createElement('input'); isi.type = 'hidden'; isi.name = 'lokasi_akun'; f.appendChild(isi); }
        if (p) p.textContent = 'Menunggu jawaban izin lokasi di browser Anda…';
        var lanjut = function (nilai) {
            if (!f.lokasiDicari) return;
            clearTimeout(batas);
            f.lokasiDicari = false;
            f.lokasiTerjawab = true;
            isi.value = nilai;
            if (p) p.textContent = p.dataset.semula;
            kirim && kirim.form === f ? f.requestSubmit(kirim) : f.requestSubmit();
            f.lokasiTerjawab = false;
        };
        batas = setTimeout(function () { lanjut('gagal'); }, 20000);
        navigator.geolocation.getCurrentPosition(function (l) {
            lanjut([l.coords.latitude.toFixed(5), l.coords.longitude.toFixed(5), Math.round(Math.min(l.coords.accuracy || 0, 9999999))].join(','));
        }, function (g) { lanjut(g.code === 1 ? 'ditolak' : 'gagal'); }, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
    }, true);
})();
</script>
