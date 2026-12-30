{{-- Saringan daftar yang dipakai bersama (LzDaftar), lalu Hapus semua dan Pulihkan semua. --}}
@push('styles')
<style>
    .msl-web { margin: 0 0 16px; padding: 10px 13px; border-radius: 10px; background: #fdf0d5; color: #7a4a00; }
    .msl-bahaya:has(input:checked) { border-color: #b42318; background: #fdf3f2; } .msl-bahaya input { accent-color: #b42318; }
    .msl-hapus, .msl-hapus:hover { border-color: #b42318; background: #b42318; color: #fff; } .msl-hapus:hover:enabled { background: #911c13; }
    .msl-angka { display: flex; gap: 12px; justify-content: space-between; } .msl-angka span { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .tnt-meter .msl-isi { background: var(--tnt-utama); transition: width .2s; }
    .msl-judul { min-height: 20px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>
@endpush
@push('scripts')
<script>
window.LzDaftar = {
    isian: ['tenant_id', 'category_id', 'tag_id', 'parent_id', 'user_id', 'from_date', 'to_date'],
    saringan: function () {
        var d = { status: $('#status').val() || '', search: $('#pos-cari').val() || '' };
        this.isian.forEach(function (id) { if ($('#' + id).val()) d[id] = $('#' + id).val(); });
        return d;
    },
    website: function () { return $('#tenant_id').length ? { id: $('#tenant_id').val(), nama: $('#tenant_id').val() ? $('#tenant_id option:selected').text() : '' } : null; },
    // Saringan aktif dalam kata-kata, tanpa website karena disebut tersendiri
    uraian: function () {
        var u = [], tab = $('#status').val();
        if (tab) u.push('Tab ' + ({ publish: 'Terbit', draft: 'Draf', disematkan: 'Disematkan', sampah: 'Sampah' }[tab]));
        this.isian.forEach(function (id) {
            var $el = $('#' + id);
            if (id === 'tenant_id' || !$el.val()) return;
            var label = $el.closest('label').contents().filter(function () { return this.nodeType === 3; }).text().trim();
            u.push(label + ': ' + ($el.is('select') ? $el.find('option:selected').text().replace(/ \(\d+\)$/, '') : $el.val().split('-').reverse().join('/')));
        });
        if ($('#pos-cari').val()) u.push('Pencarian: "' + $('#pos-cari').val() + '"');
        return u.join(' · ');
    },
    urutan: function () {
        var t = $('.datatable').DataTable(), o = t.order()[0], kolom = o && t.settings()[0].aoColumns[o[0]];
        return kolom && kolom.bSortable ? { urut: kolom.data, urut_arah: o[1] } : {};
    }
};
$(function () {
    var angka = function (n) { return Number(n).toLocaleString('id-ID'); };

    /* cfg: { modal, url, hapus: bool } */
    var pasang = function (cfg) {
        var modal = document.getElementById(cfg.modal);
        if (!modal || !cfg.url || modal.dataset.siap) return;
        modal.dataset.siap = 1;
        var form = modal.querySelector('form'), el = function (n) { return modal.querySelector('[data-m="' + n + '"]'); };
        var hitung = null, jalan = false, henti = false, minta = 0;

        var kirim = function (data) {
            return $.ajax({ url: cfg.url, type: 'POST', timeout: 90000, headers: { Accept: 'application/json' }, data: Object.assign({ _token: '{{ csrf_token() }}' }, data) });
        };
        var permanen = function () { return cfg.hapus && form.pilihan.value === 'permanent'; };
        var kena = function (cakupan) {
            if (!hitung) return 0;
            if (cakupan === 'filtered') return hitung.tampil;
            return cfg.hapus ? hitung.aktif + (permanen() ? hitung.sampah : 0) : hitung.sampah;
        };
        // Menghapus permanen, atau di semua website sekaligus, harus mengetik kata kuncinya
        var perluKetik = function () { var w = window.LzDaftar.website(); return cfg.hapus && (permanen() || !!(w && !w.id)); };
        var segarkan = function () {
            var n = kena(form.scope.value);
            ['filtered', 'all'].forEach(function (c) { modal.querySelector('[data-n=' + c + ']').textContent = hitung ? angka(kena(c)) : '…'; });
            if (cfg.hapus) {
                el('ikut-sampah').textContent = !hitung || !hitung.sampah ? '' : (permanen() ? 'Termasuk ' + angka(hitung.sampah) + ' data di Sampah.' : angka(hitung.sampah) + ' data yang sudah di Sampah tidak berubah.');
                el('ketik').hidden = !perluKetik();
            }
            el('jalan').textContent = !hitung ? 'Menghitung…' : (!n ? 'Tidak ada data' : (cfg.hapus ? (permanen() ? 'Hapus permanen ' : 'Pindahkan ') + angka(n) + ' data' + (permanen() ? '' : ' ke Sampah') : 'Pulihkan ' + angka(n) + ' data'));
            el('jalan').disabled = !n || (perluKetik() && el('kata').value.trim().toUpperCase() !== 'HAPUS');
        };
        var tampilan = function (berjalan) {
            jalan = berjalan;
            el('isian').hidden = berjalan; el('kemajuan').hidden = !berjalan;
            el('batal').hidden = el('jalan').hidden = berjalan;
            el('henti').hidden = !berjalan; el('henti').disabled = false; el('henti').textContent = 'Hentikan';
            modal.querySelector('.close').hidden = berjalan;
        };
        var jaga = function (e) { e.preventDefault(); e.returnValue = ''; };

        $(modal).on('show.bs.modal', function (e) {
            if (e.target !== modal || jalan) return;
            var uraian = window.LzDaftar.uraian(), web = window.LzDaftar.website(), diSampah = $('#status').val() === 'sampah', ini = ++minta;
            form.reset(); hitung = null; tampilan(false);
            el('website').hidden = !web;
            if (web) el('website').textContent = web.id ? 'Berlaku untuk website ' + web.nama.replace(/ \(\d+\)$/, '') + '.' : 'Belum ada website yang dipilih, jadi berlaku untuk semua website.';
            // Yang tampil lebih aman dijadikan pilihan awal; tanpa saringan, keduanya sama saja
            if (diSampah) uraian = uraian.replace(/^Tab Sampah( · )?/, '') || (cfg.hapus ? 'Semua yang ada di Sampah.' : '');
            el('cakupan').querySelector('label').hidden = !uraian;
            el('uraian').textContent = uraian;
            form.scope.value = uraian ? 'filtered' : 'all';
            if (cfg.hapus) {
                if (diSampah) form.pilihan.value = 'permanent';
                el('cara').hidden = diSampah;
                el('judul').textContent = diSampah ? 'Kosongkan Sampah' : @json('Hapus semua ' . $module->title);
                // Di tab Sampah, "semua" bisa keliru ikut menghapus data yang masih aktif
                el('cakupan').querySelectorAll('label')[1].hidden = diSampah;
            }
            segarkan();
            kirim(Object.assign({ action: 'hitung' }, window.LzDaftar.saringan())).done(function (r) {
                if (ini === minta) { hitung = r; segarkan(); }
            }).fail(function (x) {
                if (ini !== minta) return;
                kabari((x.status < 500 && x.responseJSON && x.responseJSON.message) || 'Jumlah data gagal dihitung. Coba lagi.', 'danger');
                $(modal).modal('hide');
            });
        }).on('hide.bs.modal', function (e) { if (e.target === modal && jalan) e.preventDefault(); });
        form.addEventListener('input', segarkan);
        form.addEventListener('change', segarkan);

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            segarkan();
            if (jalan || el('jalan').disabled) return;
            var data = { scope: form.scope.value, sampai: hitung.sampai };
            data[cfg.hapus ? 'delete_type' : 'restore_status'] = form.pilihan.value;
            if (data.scope === 'filtered') Object.assign(data, window.LzDaftar.saringan());
            else if ($('#tenant_id').val()) data.tenant_id = $('#tenant_id').val();

            var total = kena(data.scope), beres = 0, gagal = 0, sesudah = 0, ulang = 0, tetap = permanen();
            var kata = cfg.hapus ? (tetap ? 'dihapus permanen' : 'dipindahkan ke Sampah') : 'dipulihkan';
            var gambar = function (terakhir) {
                var p = Math.min(100, Math.round((beres + gagal) / Math.max(1, total) * 100)), meter = modal.querySelector('.tnt-meter');
                meter.setAttribute('aria-valuenow', p); meter.firstElementChild.style.width = p + '%';
                el('hitung').textContent = angka(beres) + ' dari ' + angka(total);
                el('terakhir').textContent = terakhir || '';
            };
            var tutup = function (pesan, jenis) {
                window.removeEventListener('beforeunload', jaga);
                kirim({ action: 'finish', scope: data.scope, tenant_id: data.tenant_id || '' }).always(function () {
                    tampilan(false);
                    if (!document.body.contains(modal)) return;
                    $(modal).modal('hide');
                    if (window.selectedPostIds) window.selectedPostIds.clear();
                    $('.datatable').DataTable().ajax.reload();
                    kabari(pesan, jenis);
                });
            };
            var lanjut = function () {
                if (!document.body.contains(modal)) return window.removeEventListener('beforeunload', jaga);
                if (henti) return tutup('Dihentikan. ' + angka(beres) + ' dari ' + angka(total) + ' data sudah ' + kata + '.', 'warning');
                kirim(Object.assign({}, data, { action: 'batch', batch_size: tetap ? 20 : 40, sesudah: sesudah })).done(function (r) {
                    ulang = 0;
                    beres += r.processed; gagal += r.gagal; sesudah = r.terakhir || sesudah;
                    gambar((r.titles || []).slice(-1)[0]);
                    if (r.has_more) return lanjut();
                    if (gagal) return tutup(angka(beres) + ' data ' + kata + ', ' + angka(gagal) + ' data gagal.', 'warning');
                    tutup(angka(beres) + ' data ' + kata + '.' + (cfg.hapus && !tetap ? ' Masih bisa dipulihkan dari tab Sampah.' : ''), 'success');
                }).fail(function (x) {
                    if (x.status !== 403 && x.status !== 419 && ++ulang <= 3 && !henti) {
                        el('terakhir').textContent = 'Koneksi terganggu, mencoba lagi…';
                        return setTimeout(lanjut, 1500);
                    }
                    tutup('Terhenti. ' + angka(beres) + ' dari ' + angka(total) + ' data sudah ' + kata + '. Coba lagi untuk sisanya.', 'danger');
                });
            };
            henti = false;
            tampilan(true);
            el('tahap').textContent = cfg.hapus ? (tetap ? 'Menghapus permanen…' : 'Memindahkan ke Sampah…') : 'Memulihkan…';
            gambar('');
            window.addEventListener('beforeunload', jaga);
            lanjut();
        });
        el('henti').addEventListener('click', function () { henti = true; this.disabled = true; this.textContent = 'Menghentikan…'; });
    };
    pasang({ modal: 'modal-delete-all', hapus: true, url: "{{ Route::has($tipe . '.delete_all') ? route($tipe . '.delete_all') : '' }}" });
    pasang({ modal: 'modal-restore-all', hapus: false, url: "{{ Route::has($tipe . '.restore_all') ? route($tipe . '.restore_all') : '' }}" });
});
</script>
@endpush
