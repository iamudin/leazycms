{{-- Dialog "Cetak daftar": pilih data, kolom, dan bentuknya. Pilihan diingat di peramban ini per modul. --}}
@php
    $kolomCetak = \Leazycms\Web\Support\PostListPrint::kolom($module, $saya->isAdmin() || !$saya->hasRole($tipe, 'show', true) || !$saya->hasRole($tipe, 'update', true));
@endphp
<div class="modal fade" id="modal-cetak" tabindex="-1" role="dialog" aria-labelledby="ctk-judul-dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
        <form class="modal-content tnt" method="post" action="{{ route('print.posts') }}" id="ctk-form">
            @csrf
            <input type="hidden" name="type" value="{{ $tipe }}">
            <div class="modal-header"><h5 class="modal-title" id="ctk-judul-dialog"><i class="fa fa-print" style="color:#2563eb" aria-hidden="true"></i> Cetak daftar</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="tnt-kolom">
                    <span class="tnt-label">Data yang dicetak</span>
                    <div class="tnt-izin" role="radiogroup" aria-label="Data yang dicetak">
                        <label class="tnt-pilih"><input type="radio" name="sumber" value="daftar" checked><span><b>Sesuai daftar yang tampil: <span id="ctk-n-daftar">0</span> data</b><span class="tnt-redup" id="ctk-saringan"></span></span></label>
                        <label class="tnt-pilih" id="ctk-pilih-centang"><input type="radio" name="sumber" value="centang"><span><b>Hanya yang dicentang: <span id="ctk-n-centang">0</span> data</b></span></label>
                    </div>
                </div>
                <div class="tnt-kolom">
                    <label for="ctk-judul">Judul cetakan</label>
                    <input type="text" class="tnt-isian" id="ctk-judul" name="judul" maxlength="150" placeholder="Daftar {{ $module->title }}">
                </div>
                <div class="tnt-kolom">
                    <div class="ctk-baris"><span class="tnt-label mb-0">Kolom yang ikut</span><span><button type="button" class="tnt-tautan" data-ctk="semua">Pilih semua</button> &nbsp; <button type="button" class="tnt-tautan" data-ctk="bawaan">Kembalikan ke awal</button></span></div>
                    <div class="ctk-kolom">
                        <label class="tnt-pilih"><input type="checkbox" checked disabled><span>{{ $module->datatable->data_title ?: 'Judul' }}</span></label>
                        @foreach($kolomCetak as $kunci => $k)
                            <label class="tnt-pilih"><input type="checkbox" value="{{ $kunci }}" data-kolom @if($k['bawaan']) data-bawaan checked @endif><span>{{ $k['nama'] }}</span></label>
                        @endforeach
                    </div>
                </div>
                <div class="tnt-dua">
                    <div class="tnt-kolom"><label for="ctk-kertas">Kertas</label><select class="tnt-isian" id="ctk-kertas" name="kertas"><option value="a4">A4</option><option value="f4">F4 (folio)</option></select></div>
                    <div class="tnt-kolom"><label for="ctk-arah">Arah kertas</label><select class="tnt-isian" id="ctk-arah" name="arah"><option value="otomatis">Otomatis, mengikuti jumlah kolom</option><option value="tegak">Tegak</option><option value="mendatar">Mendatar</option></select></div>
                </div>
                <div class="tnt-izin">
                    <input type="hidden" name="kop" value="0">
                    <label class="tnt-pilih"><input type="checkbox" name="kop" value="1" id="ctk-kop" checked><span><b>Kepala surat</b><span class="tnt-redup">Logo, nama, dan alamat dari Identitas Website.</span></span></label>
                    <label class="tnt-pilih"><input type="checkbox" name="ttd" value="1" id="ctk-ttd" aria-controls="ctk-ttd-isi"><span><b>Tempat tanda tangan</b><span class="tnt-redup">Di bagian akhir, lengkap dengan tanggal hari ini.</span></span></label>
                </div>
                <div class="tnt-dua mt-3" id="ctk-ttd-isi" hidden>
                    @foreach(['tempat' => ['Kota', 'Contoh: Bengkalis'], 'jabatan' => ['Jabatan', 'Contoh: Kepala Sekolah'], 'nama' => ['Nama', 'Nama yang menandatangani'], 'nip' => ['NIP', 'Boleh dikosongkan']] as $n => [$l, $c])
                        <div class="tnt-kolom"><label for="ctk-{{ $n }}">{{ $l }}</label><input type="text" class="tnt-isian" id="ctk-{{ $n }}" name="{{ $n }}" maxlength="{{ ['tempat' => 100, 'nip' => 60][$n] ?? 150 }}" placeholder="{{ $c }}" data-ttd></div>
                    @endforeach
                </div>
                <p class="tnt-redup ctk-catatan mb-0" id="ctk-catatan" role="status" hidden></p>
            </div>
            <div class="modal-footer ctk-kaki">
                <button type="button" class="tnt-tombol" data-unduh="excel"><i class="fa fa-file-excel-o" style="color:#15803d" aria-hidden="true"></i> <span>Unduh Excel</span></button>
                <button type="button" class="tnt-tombol" data-unduh="pdf"><i class="fa fa-file-pdf-o" style="color:#b42318" aria-hidden="true"></i> <span>Unduh PDF</span></button>
                <button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-print" aria-hidden="true"></i> <span>Cetak</span></button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
$(function () {
    var form = document.getElementById('ctk-form');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = 1;
    var batas = @json(\Leazycms\Web\Support\PostListPrint::BATAS), simpanan = 'cetak:{{ $tipe }}', sibuk = false;
    var cari = function (p) { return form.querySelector(p); }, semua = function (p) { return Array.from(form.querySelectorAll(p)); };
    var angka = function (n) { return Number(n).toLocaleString('id-ID'); };
    var jumlah = function () { return form.sumber.value === 'centang' ? window.selectedPostIds.size : $('.datatable').DataTable().page.info().recordsDisplay; };
    var kolom = function () { return semua('[data-kolom]:checked').map(function (i) { return i.value; }); };

    var ingat = LzCetak.ingat(simpanan), ttd = LzCetak.ingat('cetak:ttd');
    if (Array.isArray(ingat.kolom)) semua('[data-kolom]').forEach(function (i) { i.checked = ingat.kolom.indexOf(i.value) >= 0; });
    ['kertas', 'arah'].forEach(function (n) { if (ingat[n]) form[n].value = ingat[n]; if (!form[n].value) form[n].selectedIndex = 0; });
    if ('kop' in ingat) cari('#ctk-kop').checked = ingat.kop;
    cari('#ctk-ttd').checked = !!ingat.ttd;
    semua('[data-ttd]').forEach(function (i) { i.value = ttd[i.name] || ''; });

    var segarkan = function () {
        var n = jumlah(), foto = kolom().indexOf('gambar') >= 0, pdf = foto ? batas.pdf_gambar : batas.pdf, catatan = '';
        cari('#ctk-ttd-isi').hidden = !cari('#ctk-ttd').checked;
        if (!n) catatan = 'Tidak ada data untuk dicetak.';
        else if (n > batas.excel) catatan = 'Datanya terlalu banyak. Pakai saringan supaya paling banyak ' + angka(batas.excel) + ' data.';
        else if (n > batas.cetak) catatan = 'Lebih dari ' + angka(batas.cetak) + ' data hanya bisa diunduh sebagai Excel.';
        else if (n > pdf) catatan = 'Unduh PDF paling banyak ' + angka(pdf) + ' data' + (foto ? ' bila memuat gambar' : '') + '. Untuk data sebanyak ini, pilih Cetak lalu "Simpan sebagai PDF".';
        cari('#ctk-catatan').textContent = catatan;
        cari('#ctk-catatan').hidden = !catatan;
        cari('[type=submit]').disabled = sibuk || !n || n > batas.cetak;
        cari('[data-unduh=pdf]').disabled = sibuk || !n || n > pdf;
        cari('[data-unduh=excel]').disabled = sibuk || !n || n > batas.excel;
    };
    var isian = function () {
        var d = Object.assign({ kolom: kolom().join(',') }, window.LzDaftar.urutan());
        if (form.sumber.value === 'centang') d.ids = Array.from(window.selectedPostIds).join(',');
        else Object.assign(d, window.LzDaftar.saringan());
        LzCetak.simpan(simpanan, { kolom: kolom(), kertas: form.kertas.value, arah: form.arah.value, kop: cari('#ctk-kop').checked, ttd: cari('#ctk-ttd').checked });
        if (cari('#ctk-ttd').checked) LzCetak.simpanTtd(semua('[data-ttd]'));
        return d;
    };

    $('#modal-cetak').on('show.bs.modal', function () {
        var dipilih = window.selectedPostIds.size;
        cari('#ctk-n-daftar').textContent = angka($('.datatable').DataTable().page.info().recordsDisplay);
        cari('#ctk-n-centang').textContent = angka(dipilih);
        cari('#ctk-saringan').textContent = window.LzDaftar.uraian() || 'Semua halaman, tidak hanya yang sedang terbuka.';
        cari('#ctk-pilih-centang').hidden = !dipilih;
        form.sumber.value = dipilih ? 'centang' : 'daftar';
        segarkan();
    });
    form.addEventListener('change', segarkan);
    $(form).on('click', '[data-ctk]', function () {
        var semuanya = this.dataset.ctk === 'semua';
        semua('[data-kolom]').forEach(function (i) { i.checked = semuanya || 'bawaan' in i.dataset; });
        segarkan();
    });
    var minta = function (format, teks) {
        if (!sibuk) LzCetak.minta({ form: form, isian: isian(), format: format, teks: teks, sibuk: function (s) { sibuk = s; segarkan(); } });
    };
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!cari('[type=submit]').disabled) minta('cetak', cari('[type=submit] span'));
    });
    $(form).on('click', '[data-unduh]', function () { minta(this.dataset.unduh, this.querySelector('span')); });
});
</script>
@endpush
