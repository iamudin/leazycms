{{--
    Dipakai halaman Komentar, Tags, dan Polling: saringan, sakelar, tindakan massal, dan hapus
    tanpa memuat ulang halaman. Halaman memasang .usr[data-tindak] dan satu #daftar.
--}}
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@push('styles')
<style>
    .dft-kepala > i { background: var(--dft-latar, #eaf1fe) !important; color: var(--dft-warna, #2563eb) !important; }
    .dft .tnt-tab a i { margin-right: 5px; font-size: 15px; }
    .dft-pilih { width: 17px; height: 17px; margin: 0; flex: none; accent-color: var(--tnt-utama); cursor: pointer; }
    .dft-massal { display: none; flex-wrap: wrap; gap: 8px; align-items: center; margin: 0 16px 14px; padding: 10px 14px; border-radius: 10px; background: #eaf1fe; }
    .dft-massal.buka { display: flex; }
    .dft-massal b { margin-right: 6px; }
    .dft-massal .tnt-tombol:disabled { opacity: .45; }
    .dft-semua { display: inline-flex; gap: 8px; align-items: center; margin: 0; padding: 0 16px 12px; color: var(--tnt-redup); font-size: 13px; cursor: pointer; }
    .dft .tnt-tabel tbody tr, .dft-baris { transition: background-color .12s; }
    .dft .tnt-tabel tbody tr:hover, .dft-baris:hover { background: #f5f8ff; }
    .dft .tnt-tabel td { vertical-align: middle; }
    .dft .dipilih { background: #eaf1fe !important; }
    .dft-kosong-ikon { display: block; margin-bottom: 12px; font-size: 34px; color: #a9b6c6; }
    .dft.memuat #daftar { opacity: .55; transition: opacity .15s .15s; }
    .dft textarea.tnt-isian { min-height: 84px; resize: vertical; }
</style>
@endpush
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft');
    if (!akar || akar.dataset.siapDaftar) return;
    akar.dataset.siapDaftar = '1';
    var urutan = 0, tunda = null, $akar = $(akar);

    akar.kirim = function (url, isi) { return $.ajax({ url: url, method: 'POST', data: $.extend({ _token: '{{ csrf_token() }}' }, isi), headers: { Accept: 'application/json' } }); };
    akar.gagal = function (x) {
        var d = x.responseJSON || {}, k = d.errors && Object.keys(d.errors)[0];
        notif($('<i>').text(k ? d.errors[k][0] : akar.pesan(x)).html(), 'danger');
    };

    // Daftar diganti di tempat, jadi posisi layar dan isian pencarian tidak hilang
    akar.muat = function (url) {
        var giliran = ++urutan;
        url = url || location.href;
        akar.classList.add('memuat');
        return $.ajax({ url: url, dataType: 'html' }).done(function (html) {
            if (giliran !== urutan) return;
            var baru = new DOMParser().parseFromString(html, 'text/html').getElementById('daftar');
            if (!baru) return location.assign(url);
            document.getElementById('daftar').innerHTML = baru.innerHTML;
            history.replaceState(history.state, '', url);
            $('.tooltip').remove();
            $akar.find('#daftar [data-toggle=tooltip]').tooltip({ boundary: 'window' });
            hitung();
        }).fail(akar.gagal).always(function () { if (giliran === urutan) akar.classList.remove('memuat'); });
    };

    var saring = akar.querySelector('form[data-saring]');
    var cari = function () {
        clearTimeout(tunda);
        var u = new URL(saring.action), kini = new URL(location.href).searchParams;
        if (kini.get('status')) u.searchParams.set('status', kini.get('status'));
        new FormData(saring).forEach(function (v, k) { if (v) u.searchParams.set(k, v); });
        akar.muat(u.href);
    };
    if (saring) {
        saring.addEventListener('submit', function (e) { e.preventDefault(); cari(); });
        saring.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', cari); });
        saring.querySelector('input[type=search]').addEventListener('input', function () { clearTimeout(tunda); tunda = setTimeout(cari, 400); });
    }
    $akar.on('click', '[data-muat]', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        if (this.hasAttribute('data-bersihkan') && saring) { saring.querySelector('input[type=search]').value = ''; saring.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; }); }
        akar.muat(this.href);
    });
    $akar.on('click', '#daftar .pagination a', function (e) { e.preventDefault(); akar.muat(this.href).done(function () { akar.scrollIntoView({ behavior: 'smooth' }); }); });

    // Tombol massal hanya aktif bila ada yang bisa diubah: yang sudah draf tidak bisa dijadikan draf lagi
    var dipilih = function () { return $akar.find('.dft-pilih[value]:checked'); };
    function hitung() {
        var $p = dipilih(), semua = akar.querySelector('[data-pilih-semua]');
        $akar.find('.dft-pilih[value]').each(function () { $(this).closest('[data-baris]').toggleClass('dipilih', this.checked); });
        $akar.find('.dft-massal').toggleClass('buka', $p.length > 0).find('b').text($p.length + ' dipilih');
        $akar.find('.dft-massal [data-aksi]').each(function () {
            var boleh = this.dataset.untuk;
            var n = $p.filter(function () { return !boleh || (' ' + this.dataset.keadaan + ' ').indexOf(' ' + boleh + ' ') > -1; }).length;
            this.disabled = !n;
            this.title = n ? '' : (this.dataset.alasan || '');
        });
        if (semua) { var banyak = $akar.find('.dft-pilih[value]').length; semua.checked = banyak > 0 && $p.length === banyak; semua.indeterminate = $p.length > 0 && $p.length < banyak; }
    }
    $akar.on('change', '.dft-pilih[value]', hitung);
    $akar.on('change', '[data-pilih-semua]', function () { $akar.find('.dft-pilih[value]').prop('checked', this.checked); hitung(); });

    var tindak = function (aksi, ids) {
        return akar.kirim(akar.dataset.tindak, { aksi: aksi, ids: ids }).done(function (r) { notif(r.message, 'success'); akar.muat(); }).fail(function (x) { akar.gagal(x); akar.muat(); });
    };
    $akar.on('click', '[data-aksi]', function () {
        var b = this, massal = !!$(b).closest('.dft-massal').length;
        var ids = massal ? dipilih().filter(function () { return !b.dataset.untuk || (' ' + this.dataset.keadaan + ' ').indexOf(' ' + b.dataset.untuk + ' ') > -1; }).map(function () { return this.value; }).get() : [b.dataset.id];
        if (!ids.length) return;
        if (!b.dataset.tanya) return tindak(b.dataset.aksi, ids);
        konfirmasi({ title: b.dataset.tanya.replace(':n', ids.length), text: b.dataset.teks || '', type: 'warning', showCancelButton: true, confirmButtonText: b.dataset.ya || 'Ya, hapus', cancelButtonText: 'Batal' }, function (ya) { if (ya) tindak(b.dataset.aksi, ids); });
    });
    $akar.on('change', '.pos-saklar input[data-id]', function () { this.disabled = true; tindak(this.checked ? 'publish' : 'draft', [this.dataset.id]); });

    $akar.on('click', '[data-salin]', function () {
        var teks = this.dataset.salin, manual = function () {
            var t = document.createElement('textarea'); t.value = teks; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
        };
        (navigator.clipboard ? navigator.clipboard.writeText(teks).catch(manual) : Promise.resolve(manual())).then(function () { notif('Sudah disalin.', 'success'); });
    });
    $akar.find('[data-toggle=tooltip]').tooltip({ boundary: 'window' });
});
</script>
