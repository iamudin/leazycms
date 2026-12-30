{{-- Dialog "Cetak data": satu data dari daftar, halaman lihat, atau formulir edit. Dibuka oleh tombol [data-cetak-satu]. --}}
@php
    $sendiri = (bool) \Leazycms\Web\Support\PostDetailPrint::tampilanSendiri($module);
    $artikelCetak = \Leazycms\Web\Support\PostPreview::punyaHalaman($module) && !empty($module->form->editor);
@endphp
<div class="modal fade" id="modal-cetak-satu" tabindex="-1" role="dialog" aria-labelledby="cts-judul-dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <form class="modal-content tnt" method="post" id="cts-form">
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="cts-judul-dialog"><i class="fa fa-print" style="color:#2563eb" aria-hidden="true"></i> Cetak {{ $module->title }}</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p class="mb-3" id="cts-nama" style="font-weight:600;overflow-wrap:anywhere"></p>
                <p class="ctk-catatan mt-0 mb-3" id="cts-belum" role="status" hidden>Perubahan yang belum disimpan tidak ikut tercetak.</p>
                @if($sendiri)
                    <p class="tnt-redup mb-0">Bentuk cetakan mengikuti rancangan template website ini.</p>
                @else
                <div class="tnt-kolom">
                    <span class="tnt-label">Yang ikut dicetak</span>
                    <div class="ctk-kolom">
                        @foreach(\Leazycms\Web\Support\PostDetailPrint::bagian($module) as $kunci => $namaBagian)
                            <label class="tnt-pilih"><input type="checkbox" value="{{ $kunci }}" data-bagian-cetak checked><span>{{ $namaBagian }}</span></label>
                        @endforeach
                        @if(!empty($module->form->custom_field))<label class="tnt-pilih"><input type="checkbox" id="cts-kosong" @checked(!$artikelCetak)><span>Isian yang masih kosong</span></label>@endif
                    </div>
                </div>
                <div class="tnt-kolom"><label for="cts-judul">Judul cetakan</label><input type="text" class="tnt-isian" id="cts-judul" name="judul" maxlength="200" placeholder="{{ $artikelCetak ? 'Sama dengan judul tulisannya' : 'Lembar Data ' . $module->title }}"></div>
                <div class="tnt-kolom"><label for="cts-kertas">Kertas</label><select class="tnt-isian" id="cts-kertas" name="kertas"><option value="a4">A4</option><option value="f4">F4 (folio)</option></select></div>
                <div class="tnt-izin">
                    <label class="tnt-pilih"><input type="checkbox" id="cts-kop" checked><span><b>Kepala surat</b><span class="tnt-redup">Logo, nama, dan alamat dari Identitas Website.</span></span></label>
                    <label class="tnt-pilih"><input type="checkbox" id="cts-ttd" aria-controls="cts-ttd-isi" @checked(!$artikelCetak)><span><b>Tempat tanda tangan</b><span class="tnt-redup">Di bagian akhir, lengkap dengan tanggal hari ini.</span></span></label>
                </div>
                <div class="tnt-dua mt-3" id="cts-ttd-isi" hidden>
                    @foreach(['tempat' => ['Kota', 'Contoh: Bengkalis'], 'jabatan' => ['Jabatan', 'Contoh: Kepala Sekolah'], 'nama' => ['Nama', 'Nama yang menandatangani'], 'nip' => ['NIP', 'Boleh dikosongkan']] as $n => [$l, $c])
                        <div class="tnt-kolom"><label for="cts-{{ $n }}">{{ $l }}</label><input type="text" class="tnt-isian" id="cts-{{ $n }}" name="{{ $n }}" maxlength="{{ ['tempat' => 100, 'nip' => 60][$n] ?? 150 }}" placeholder="{{ $c }}" data-ttd></div>
                    @endforeach
                </div>
                @endif
            </div>
            <div class="modal-footer ctk-kaki">
                <button type="button" class="tnt-tombol" data-unduh="pdf"><i class="fa fa-file-pdf-o" style="color:#b42318" aria-hidden="true"></i> <span>Unduh PDF</span></button>
                <button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-print" aria-hidden="true"></i> <span>Cetak</span></button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
$(function () {
    var form = document.getElementById('cts-form');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = 1;
    var sendiri = @json($sendiri), simpanan = 'cetak-satu:{{ $module->name }}', sibuk = false;
    var cari = function (p) { return form.querySelector(p); }, semua = function (p) { return Array.from(form.querySelectorAll(p)); };
    var bagian = function () { return semua('[data-bagian-cetak]:checked').map(function (i) { return i.value; }); };
    var segarkan = function () {
        if (!sendiri) cari('#cts-ttd-isi').hidden = !cari('#cts-ttd').checked;
        semua('[type=submit], [data-unduh]').forEach(function (t) { t.disabled = sibuk; });
    };
    if (!sendiri) {
        var ingat = LzCetak.ingat(simpanan), ttd = Object.assign({ jabatan: 'Petugas', nama: @json(auth()->user()->name) }, LzCetak.ingat('cetak:ttd'));
        if (Array.isArray(ingat.tanpa)) semua('[data-bagian-cetak]').forEach(function (i) { i.checked = ingat.tanpa.indexOf(i.value) < 0; });
        if (ingat.kertas === 'f4') form.kertas.value = 'f4';
        ['kosong', 'kop', 'ttd'].forEach(function (n) { var i = cari('#cts-' + n); if (i && n in ingat) i.checked = ingat[n]; });
        semua('[data-ttd]').forEach(function (i) { i.value = ttd[i.name] || ''; });
    }
    var minta = function (format, teks) {
        if (sibuk) return;
        var isian = {};
        if (!sendiri) {
            var ya = function (id) { var i = cari('#cts-' + id); return i && i.checked ? 1 : 0; };
            isian = { bagian: bagian().join(','), kosong: ya('kosong'), kop: ya('kop'), ttd: ya('ttd') };
            LzCetak.simpan(simpanan, { tanpa: semua('[data-bagian-cetak]:not(:checked)').map(function (i) { return i.value; }), kertas: form.kertas.value, kosong: !!isian.kosong, kop: !!isian.kop, ttd: !!isian.ttd });
            if (isian.ttd) LzCetak.simpanTtd(semua('[data-ttd]'));
        }
        LzCetak.minta({ form: form, isian: isian, format: format, teks: teks, sibuk: function (s) { sibuk = s; segarkan(); } });
    };
    $(document).off('.cetaksatu').on('click.cetaksatu keydown.cetaksatu', '[data-cetak-satu]', function (e) {
        // Tombol di daftar berupa <a> tanpa alamat, jadi Enter dan spasi tidak otomatis menjadi klik
        if (e.type === 'keydown') {
            if (this.tagName === 'BUTTON' || (e.key !== 'Enter' && e.key !== ' ')) return;
            e.preventDefault();
        }
        var belum = document.getElementById('frm-belum');
        form.setAttribute('action', this.dataset.cetakSatu);
        cari('#cts-nama').textContent = this.dataset.nama || 'Tanpa judul';
        cari('#cts-belum').hidden = !belum || belum.hidden;
        if (form.judul) form.judul.value = '';
        segarkan();
        $('#modal-cetak-satu').modal('show');
    });
    form.addEventListener('change', segarkan);
    form.addEventListener('submit', function (e) { e.preventDefault(); minta('cetak', cari('[type=submit] span')); });
    $(form).on('click', '[data-unduh]', function () { minta(this.dataset.unduh, this.querySelector('span')); });
});
</script>
@endpush
