{{--
    Skrip formulir besar (Setting, Profile, Template): simpan tanpa memuat ulang, kesalahan di bawah isiannya,
    tanda belum disimpan, dan Ctrl+S. Pemakaian: LzFormulir(form, { pesan, muatan(isi), tersimpan(jawaban), bagian(nama) }).
    Bagian ditandai .tnt-bagian#set-nama dengan tombol [data-bagian=nama]; <details> yang tertutup dibuka bila ada isian salah di dalamnya.
--}}
<script>
    window.LzFormulir = function (form, o) {
        if (!form || form.dataset.siap) return null;
        form.dataset.siap = '1';
        o = o || {};
        var akar = form.closest('.tnt'), tombol = form.querySelector('.tnt-simpan [type=submit]'), belum = form.querySelector('.set-belum');
        var disentuh = false, alat = { ubah: false };
        var aman = function (t) { return $('<i>').text(t).html(); };
        var hidup = function () { return document.contains(form); };
        alat.tandai = function (ya) { alat.ubah = ya; if (belum) belum.hidden = !ya; };
        ['pointerdown', 'keydown'].forEach(function (n) { document.addEventListener(n, function () { disentuh = true; }, true); });
        var berubah = function (e) { if (disentuh && !(e && e.target && e.target.closest && e.target.closest('[data-abaikan]'))) alat.tandai(true); };
        form.addEventListener('input', berubah);
        form.addEventListener('change', berubah);
        $(form).on('click', '.btn-remove-media, .btn-clear-gmedia', berubah);
        new MutationObserver(function (m) { m.forEach(function (r) { r.addedNodes.forEach(function (n) { if (n.classList && n.classList.contains('gmedia-hidden')) berubah(); }); }); }).observe(form, { childList: true, subtree: true });

        /* Bagian terakhir diingat lewat alamat, jadi tetap sama setelah dimuat ulang */
        alat.buka = function (nama) {
            var bagian = nama && form.querySelector('#set-' + CSS.escape(nama));
            if (!bagian || !bagian.classList.contains('tnt-bagian')) return;
            form.querySelectorAll('.tnt-bagian').forEach(function (b) { b.classList.toggle('kini', b === bagian); });
            form.querySelectorAll('[data-bagian]').forEach(function (b) { b.classList.toggle('kini', b.dataset.bagian === nama); if (b.dataset.bagian === nama) b.setAttribute('aria-current', 'true'); else b.removeAttribute('aria-current'); });
            if (o.bagian) o.bagian(nama);
        };
        form.querySelectorAll('[data-bagian]').forEach(function (b) {
            b.addEventListener('click', function () { alat.buka(b.dataset.bagian); history.replaceState(history.state, '', '#' + b.dataset.bagian); if (akar.getBoundingClientRect().top < 0) akar.scrollIntoView(); });
        });
        window.addEventListener('hashchange', function () { if (hidup()) alat.buka(location.hash.slice(1)); });
        setTimeout(function () { alat.buka(location.hash.slice(1)); });

        alat.salah = function (d) {
            form.querySelectorAll('.usr-salah').forEach(function (p) { p.remove(); });
            form.querySelectorAll('.is-invalid').forEach(function (p) { p.classList.remove('is-invalid'); });
            form.querySelectorAll('[data-bagian]').forEach(function (b) { b.classList.remove('salah'); });
            var pertama = null, sisa = [];
            Object.keys(d || {}).forEach(function (n) {
                var i = $(form).find('[name="' + n + '"]').not('[type=hidden]')[0] || $(form).find('[name="' + n + '"]')[0], w = i && i.closest('.tnt-kolom');
                if (!w) return sisa.push(d[n][0]);
                $('<p class="usr-salah" role="alert"></p>').text(d[n][0]).appendTo(w);
                i.classList.add('is-invalid');
                var b = w.closest('.tnt-bagian'), t = b && form.querySelector('[data-bagian="' + b.id.slice(4) + '"]');
                if (t) t.classList.add('salah');
                pertama = pertama || { isian: i, wadah: w, bagian: b };
            });
            if (pertama) {
                if (pertama.bagian) alat.buka(pertama.bagian.id.slice(4));
                var lipat = pertama.wadah.closest('details');
                if (lipat) lipat.open = true;
                pertama.wadah.scrollIntoView({ block: 'center' });
                if (pertama.isian.type !== 'hidden' && pertama.isian.offsetParent) pertama.isian.focus({ preventScroll: true });
            }
            return sisa;
        };
        /* Gambar yang baru disimpan diambil lagi dari server supaya pratinjaunya benar */
        alat.segarkan = function () {
            return $.ajax({ url: form.action, dataType: 'html' }).done(function (html) {
                var baru = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('.set-gambar'), lama = form.querySelectorAll('.set-gambar');
                if (baru.length !== lama.length) return;
                lama.forEach(function (l, n) {
                    baru[n].querySelectorAll('img[data-src]').forEach(function (g) { g.src = g.dataset.src; g.classList.remove('lazyload'); });
                    l.innerHTML = baru[n].innerHTML;
                });
                if (typeof window.initGlobalFilePickers === 'function') window.initGlobalFilePickers();
            });
        };
        form.noValidate = true;
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (tombol.disabled) return;
            var kurang = {};
            Array.prototype.forEach.call(form.elements, function (i) { if (i.name && i.willValidate && !i.checkValidity()) kurang[i.name] = [i.validity.valueMissing ? 'Bagian ini wajib diisi.' : ({ email: 'Alamat email belum benar. Contoh: nama@domain.com', url: 'Alamat harus lengkap, diawali https://', number: 'Isi dengan angka yang benar.' }[i.type] || i.validationMessage)]; });
            if (Object.keys(kurang).length) { alat.salah(kurang); return notif('Belum tersimpan. Periksa isian yang ditandai.', 'danger'); }
            var awal = tombol.innerHTML, isi = new FormData(form);
            if (o.muatan) o.muatan(isi);
            tombol.disabled = true;
            tombol.innerHTML = '<i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Menyimpan…';
            $.ajax({ url: form.action, method: 'POST', data: isi, processData: false, contentType: false, headers: { Accept: 'application/json' } }).done(function (r) {
                alat.salah(null);
                alat.tandai(false);
                notif(aman(o.pesan || r.message || 'Tersimpan.'), 'success');
                if (o.tersimpan) o.tersimpan(r);
            }).fail(function (x) {
                var d = x.responseJSON || {};
                /* Isian lain sudah tersimpan; berkasnya diambil lagi dari server supaya tidak terunggah dua kali */
                if (d.sebagian) {
                    alat.tandai(false);
                    notif(aman(d.message), 'danger');
                    return alat.segarkan().always(function () { alat.salah(d.errors); });
                }
                var sisa = d.errors ? alat.salah(d.errors) : [x.status === 419 ? 'Sesi Anda habis. Muat ulang halaman lalu simpan lagi.' : (x.status === 413 ? 'Berkas terlalu besar untuk server ini.' : (d.message || 'Server tidak menjawab. Coba lagi.'))];
                notif(aman(sisa.length ? sisa.join(' ') : 'Belum tersimpan. Periksa isian yang ditandai.'), 'danger');
            }).always(function () { tombol.disabled = false; tombol.innerHTML = awal; });
        });
        window.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's' && hidup()) { e.preventDefault(); form.requestSubmit(); }
        });
        window.addEventListener('beforeunload', function (e) { if (alat.ubah && hidup()) { e.preventDefault(); e.returnValue = ''; } });
        document.addEventListener('livewire:navigate', function (e) {
            var d = e.detail || {};
            if (d.history || !d.url || !alat.ubah || !hidup()) return;
            e.preventDefault();
            konfirmasi({ title: 'Tinggalkan halaman ini?', text: 'Perubahan yang belum disimpan akan hilang.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, tinggalkan', cancelButtonText: 'Tetap di sini' }, function (ya) { if (ya) { alat.ubah = false; Livewire.navigate(String(d.url)); } });
        });
        return alat;
    };
    /* Salin teks dari tombol [data-salin-teks]; dipasang sekali saja */
    if (!window.LzSalin) {
        window.LzSalin = true;
        document.addEventListener('click', function (e) {
            var b = e.target.closest && e.target.closest('[data-salin-teks]');
            if (!b) return;
            var t = document.createElement('textarea');
            t.value = b.dataset.salinTeks; t.style.cssText = 'position:fixed;top:-999px'; document.body.appendChild(t); t.select();
            var ok = document.execCommand('copy');
            t.remove();
            notif(ok ? 'Sudah disalin.' : 'Gagal menyalin.', ok ? 'success' : 'danger');
        });
    }
</script>
