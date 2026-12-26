{{-- Gaya dan skrip bersama halaman Pengguna, Role, dan Akun saya. --}}
@include('cms::backend.tenants.style')
@push('styles')
<style>
    .usr-kolom { display: grid; grid-template-columns: minmax(0, 1fr); gap: 0 20px; align-items: start; }
    @media (min-width: 1200px) { .usr-kolom { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .usr-nav { display: flex; gap: 4px; margin: 0 0 16px; border-bottom: 1px solid #cbd5e1; }
    .usr-nav a { padding: 10px 14px; margin-bottom: -1px; border-bottom: 2px solid transparent; color: var(--tnt-redup); font-weight: 600; text-decoration: none; }
    .usr-nav a:hover { color: var(--tnt-teks); }
    .usr-nav a.kini { color: var(--tnt-teks); border-color: var(--tnt-utama); }
    .usr-orang { display: flex; gap: 12px; align-items: center; min-width: 0; }
    .usr-orang > div { min-width: 0; overflow-wrap: anywhere; }
    .usr-foto { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 50%; background: #e2e8f0; color: #3b475a; font-weight: 700; overflow: hidden; }
    .usr-foto img { width: 100%; height: 100%; object-fit: cover; }
    .usr-foto--besar { width: 84px; height: 84px; font-size: 28px; }
    .usr-ganti { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 22px; }
    .usr-bagian { padding: 24px; margin-bottom: 16px; }
    .usr-bagian h2 { margin: 0 0 18px; font-size: 17px; font-weight: 700; }
    .usr-kanan { display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; }
    .usr-salah { margin: 6px 0 0; color: #b42318; font-size: 13px; }
    .usr-syarat { display: flex; flex-wrap: wrap; gap: 4px 14px; margin: 8px 0 0; padding: 0; list-style: none; color: var(--tnt-redup); font-size: 13px; }
    .usr-syarat li::before { content: "○"; margin-right: 5px; }
    .usr-syarat li.ya { color: #17683a; }
    .usr-syarat li.ya::before { content: "✓"; }
    .usr-peran { display: grid; grid-template-columns: 230px minmax(0, 1fr); gap: 20px; align-items: start; }
    .usr-peran .tnt-nav a { display: flex; justify-content: space-between; gap: 8px; padding: 10px 12px; border-radius: 8px; color: #3b475a; font-weight: 600; text-decoration: none; }
    .usr-nav a i { margin-right: 6px; font-size: 15px; }
    .usr-peran .tnt-nav a i, .usr-bagian h2 i { display: inline-block; width: 20px; margin-right: 8px; text-align: center; }
    .usr-peran .tnt-nav a:hover { background: rgba(15, 23, 42, .06); }
    .usr-peran .tnt-nav a.kini { background: #fff; color: var(--tnt-utama); box-shadow: 0 0 0 1px var(--tnt-garis); }
    .usr-izin th, .usr-izin td { text-align: center; }
    .usr-izin th:first-child, .usr-izin td:first-child { text-align: left; }
    .usr-izin td { padding: 6px 10px; vertical-align: middle; }
    .usr-izin .anak td:first-child { padding-left: 34px; color: var(--tnt-redup); }
    .usr-izin label { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-width: 36px; min-height: 36px; margin: 0; cursor: pointer; }
    .usr-izin input { width: 18px; height: 18px; accent-color: var(--tnt-utama); }
    .usr-izin label span { display: none; }
    .usr-cepat { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 14px 16px; }
    @media (max-width: 991px) { .usr-peran { grid-template-columns: minmax(0, 1fr); gap: 12px; } .usr-peran .tnt-nav a { flex: none; } }
    @media (max-width: 767px) {
        .usr-bagian { padding: 18px 16px; }
        .usr-izin tr { display: grid !important; grid-template-columns: 1fr 1fr; }
        .usr-izin td { padding: 0; text-align: left; }
        .usr-izin td:first-child, .usr-izin .anak td:first-child { grid-column: 1 / -1; padding: 0 0 6px; }
        .usr-izin td:empty { display: none; }
        .usr-izin label { justify-content: flex-start; font-weight: 400; }
        .usr-izin label span { display: inline; }
    }
</style>
@endpush
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.usr');
    if (!akar || akar.dataset.siapBersama) return;
    akar.dataset.siapBersama = '1';
    var pergi = function (url) { window.Livewire && Livewire.navigate ? Livewire.navigate(url) : location.assign(url); };
    var salah = function (form, daftar) {
        form.querySelectorAll('.usr-salah').forEach(function (p) { p.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); i.removeAttribute('aria-describedby'); });
        var pertama = null;
        Object.keys(daftar || {}).forEach(function (nama) {
            var isian = form.elements[nama];
            isian = isian && isian.length && !isian.tagName ? isian[0] : isian;
            var wadah = isian && isian.closest('.tnt-kolom');
            if (!wadah) return;
            var p = document.createElement('p');
            p.className = 'usr-salah';
            p.id = 'salah-' + nama;
            p.textContent = daftar[nama][0];
            wadah.appendChild(p);
            isian.classList.add('is-invalid');
            isian.setAttribute('aria-describedby', p.id);
            pertama = pertama || isian;
        });
        if (pertama) pertama.focus();
        return !!pertama;
    };
    akar.pesan = function (x) { return (x.responseJSON && x.responseJSON.message) || 'Server tidak menjawab. Coba lagi.'; };
    akar.pergi = pergi;

    // Formulir disimpan tanpa memuat ulang halaman; kesalahan ditulis di bawah isiannya
    akar.querySelectorAll('form[data-kirim]').forEach(function (form) {
        var foto = null;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var tombol = form.querySelector('[type=submit]');
            if (tombol.disabled) return;
            var isi = new FormData(form);
            isi.delete('photo');
            if (foto) isi.append('photo', foto, 'foto.jpg');
            tombol.disabled = true;
            $.ajax({ url: form.action, method: 'POST', data: isi, processData: false, contentType: false, headers: { Accept: 'application/json' } }).done(function (r) {
                salah(form, null);
                foto = null;
                form.dispatchEvent(new CustomEvent('tersimpan', { detail: r, cancelable: true })) && notif(r.message, 'success');
                if (r.muat) setTimeout(function () { pergi(location.pathname); }, 700);
                if (r.tujuan && !r.masuk) pergi(r.tujuan);
            }).fail(function (x) {
                var d = x.responseJSON || {};
                if (!salah(form, d.errors)) notif(akar.pesan(x), 'danger');
            }).always(function () { tombol.disabled = false; });
        });

        var pilih = form.querySelector('[data-foto]');
        if (!pilih) return;
        var tampil = form.querySelector('.usr-foto'), hapus = form.querySelector('[data-hapus-foto]'), tanda = form.querySelector('[name=hapus_foto]');
        pilih.addEventListener('change', function () {
            var berkas = pilih.files[0];
            pilih.value = '';
            if (!berkas) return;
            var url = URL.createObjectURL(berkas), gambar = new Image();
            gambar.onerror = function () { URL.revokeObjectURL(url); notif('Berkas ini bukan gambar yang bisa dibaca.', 'danger'); };
            gambar.onload = function () {
                // Dipotong persegi dari tengah dan dikecilkan dulu, supaya unggahannya ringan
                var sisi = Math.min(gambar.width, gambar.height), k = document.createElement('canvas');
                k.width = k.height = Math.min(400, sisi);
                var c = k.getContext('2d');
                c.fillStyle = '#fff';
                c.fillRect(0, 0, k.width, k.height);
                c.drawImage(gambar, (gambar.width - sisi) / 2, (gambar.height - sisi) / 2, sisi, sisi, 0, 0, k.width, k.height);
                URL.revokeObjectURL(url);
                k.toBlob(function (b) {
                    foto = b;
                    tanda.value = '0';
                    var i = document.createElement('img');
                    i.src = k.toDataURL('image/jpeg', .9);
                    i.alt = '';
                    tampil.replaceChildren(i);
                    hapus.hidden = false;
                }, 'image/jpeg', .9);
            };
            gambar.src = url;
        });
        hapus.addEventListener('click', function () {
            foto = null;
            tanda.value = '1';
            tampil.textContent = tampil.dataset.huruf;
            hapus.hidden = true;
        });
    });

    akar.querySelectorAll('[data-sandi]').forEach(function (wadah) {
        var isian = wadah.querySelector('input'), lihat = wadah.querySelector('[data-lihat]'), buat = wadah.querySelector('[data-buat]'), syarat = wadah.querySelectorAll('[data-pola]');
        var tampakkan = function (ya) {
            isian.type = ya ? 'text' : 'password';
            lihat.setAttribute('aria-label', ya ? 'Sembunyikan password' : 'Tampilkan password');
            lihat.firstElementChild.className = 'fa ' + (ya ? 'fa-eye-slash' : 'fa-eye');
        };
        var nilai = function () { syarat.forEach(function (s) { s.classList.toggle('ya', new RegExp(s.dataset.pola, 'u').test(isian.value)); }); };
        lihat.addEventListener('click', function () { tampakkan(isian.type === 'password'); });
        isian.addEventListener('input', nilai);
        if (!buat) return;
        buat.addEventListener('click', function () {
            var acak = function (n) { return crypto.getRandomValues(new Uint32Array(1))[0] % n; };
            var kelompok = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghjkmnpqrstuvwxyz', '23456789', '!@#$%*?'], semua = kelompok.join('');
            var h = kelompok.map(function (k) { return k[acak(k.length)]; });
            while (h.length < 14) h.push(semua[acak(semua.length)]);
            for (var i = h.length - 1; i > 0; i--) { var j = acak(i + 1), t = h[i]; h[i] = h[j]; h[j] = t; }
            isian.value = h.join('');
            tampakkan(true);
            nilai();
        });
    });
});
</script>
