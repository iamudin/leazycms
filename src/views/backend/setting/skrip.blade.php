<script>
    $(function () {
        var form = document.querySelector('.settingForm');
        var alat = LzFormulir(form, {
            pesan: 'Pengaturan disimpan.',
            muatan: function (isi) { isi.append('save_setting', 'true'); },
            tersimpan: function (r) {
                if (r.warning) notif($('<i>').text(r.warning).html(), 'warning');
                if (r.tujuan) { notif('Alamat login berubah. Membuka alamat baru…', 'success'); setTimeout(function () { location.href = r.tujuan; }, 900); return; }
                alat.segarkan();
            }
        });
        if (!alat) return;
        if (window.LzPratinjauLogin) window.LzPratinjauLogin(form);
        form.addEventListener('cache-berubah', function () { alat.ubah = false; });
        var isian = function (n) { return form.elements[n]; };
        var contoh = function () {
            document.getElementById('set-contoh-judul').textContent = isian('site_title').value || 'Nama website';
            var k = isian('site_meta_description').value || isian('site_description').value;
            document.getElementById('set-contoh-ket').textContent = k ? (k.length > 160 ? k.slice(0, 157) + '…' : k) : 'Deskripsi website akan tampil di sini.';
        };
        ['site_title', 'site_meta_description', 'site_description'].forEach(function (n) { isian(n).addEventListener('input', contoh); });
        contoh();
        form.querySelectorAll('[data-hitung]').forEach(function (i) {
            var t = document.createElement('span'), batas = +i.dataset.hitung;
            t.className = 'set-hitung';
            i.closest('.tnt-kolom').querySelector('label').appendChild(t);
            var h = function () { t.textContent = i.value.length + ' / ' + batas; t.classList.toggle('lebih', i.value.length > batas); };
            i.addEventListener('input', h);
            h();
        });
        form.querySelectorAll('.set-warna').forEach(function (i) { i.addEventListener('input', function () { i.nextElementSibling.textContent = i.value; }); });
        if (isian('admin_path')) isian('admin_path').addEventListener('input', function () { this.value = this.value.replace(/[^a-z]/g, ''); });
        isian('google_verification_code').addEventListener('input', function () { var m = this.value.match(/content=[\x27\x22]([^\x27\x22]+)[\x27\x22]/i); if (m) this.value = m[1]; });

        /* Sakelar yang memengaruhi semua pengunjung ditanyakan dulu */
        form.querySelectorAll('[data-bahaya] input').forEach(function (i) {
            i.addEventListener('change', function () {
                var tadi = alat.ubah;
                konfirmasi({ title: (i.checked ? 'Nyalakan ' : 'Matikan ') + i.closest('label').querySelector('b').textContent.toLowerCase() + '?', text: i.closest('label').dataset.bahaya + ' Berlaku setelah Anda klik Simpan pengaturan.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, lanjutkan', cancelButtonText: 'Batal' }, function (ya) { if (!ya) { i.checked = !i.checked; alat.tandai(tadi); } });
            });
        });

        var periksa = document.getElementById('btn-verify-domain');
        if (periksa) periksa.addEventListener('click', function () {
            var nilai = isian('parked_domain').value.trim(), teks = periksa.querySelector('span');
            if (!nilai) { notif('Tulis domain Anda dulu.', 'danger'); return isian('parked_domain').focus(); }
            periksa.disabled = true;
            teks.textContent = 'Memeriksa DNS…';
            $.ajax({ url: '{{ route('setting.verify_domain') }}', method: 'POST', data: { _token: '{{ csrf_token() }}', domain: nilai }, headers: { Accept: 'application/json' } }).done(function (r) {
                notif($('<i>').text(r.message || 'Domain sudah terverifikasi.').html(), 'success');
                alat.ubah = false;
                setTimeout(function () { location.reload(); }, 1200);
            }).fail(function (x) { notif($('<i>').text((x.responseJSON || {}).message || 'Server tidak menjawab. Coba lagi.').html(), 'danger'); }).always(function () { periksa.disabled = false; teks.textContent = 'Periksa domain'; });
        });
    });
</script>
