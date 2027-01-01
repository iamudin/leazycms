{{-- Jalannya animasi pembuka, dipakai website dan contoh di Pengaturan. LzMuat(elemen) mengembalikan selesai(). --}}
<script>
window.LzMuat = function (el, beres) {
    var maju = 10, usai = false, angka = el.querySelector('[data-angka]');
    var tampil = function (n) { maju = Math.max(maju, Math.min(100, n)); el.style.setProperty('--m', maju); if (angka) angka.textContent = Math.round(maju); };
    /* Merayap pelan mendekati 90 selama berkas halaman belum selesai dimuat */
    var jalan = setInterval(function () { tampil(maju + (90 - maju) * .09); }, 90);
    tampil(10);
    return function () {
        if (usai) return;
        usai = true;
        clearInterval(jalan);
        tampil(100);
        var tirai = !!el.querySelector('.pl-tirai');
        setTimeout(function () {
            if (tirai) el.classList.add('pl-buka');
            el.classList.add('pl-selesai');
            setTimeout(function () { el.remove(); if (beres) beres(); }, tirai ? 800 : 550);
        }, 320);
    };
};
</script>
