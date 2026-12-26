@extends('cms::backend.layout.app', ['title' => 'Tags'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $alamat = fn (string $status) => route('tag', array_filter(['status' => $status, 'cari' => $saring['cari'], 'website' => $saring['website'], 'urut' => $saring['urut']], fn ($v) => $v !== ''));
    $bukaIsi = $buka ? ['form' => $buka->exists ? route('tag.update', $buka->id) : '', 'nama' => $buka->name, 'ket' => $buka->description, 'status' => $buka->status] : null;
    $angka = fn ($n) => number_format((int) $n, 0, ',', '.');
    $tab = [
        '' => ['Semua', 'fa-tags', '#475569', 'Semua tag', $jumlah->get('semua', 0)],
        'publish' => ['Tampil', 'fa-check-circle', '#15803d', 'Tag yang aktif di website', $jumlah->get('publish', 0)],
        'draft' => ['Draf', 'fa-pencil', '#b45309', 'Halaman tag ini belum menampilkan kontennya', $jumlah->get('draft', 0)],
        'kosong' => ['Belum dipakai', 'fa-circle-o', '#7c3aed', 'Belum ada konten yang memakainya. Hanya tag ini yang bisa dihapus', $jumlah->get('kosong', 0)],
    ];
@endphp
@push('styles')
<style>
    .dft-kepala--tag { --dft-latar: #f1eafe; --dft-warna: #7c3aed; }
    .tag-nama { font-size: 15px; font-weight: 600; color: #6d28d9; overflow-wrap: anywhere; }
    .tag-angka { white-space: nowrap; font-variant-numeric: tabular-nums; }
    .tag-angka i { margin-right: 5px; color: #64748b; }
    @media (max-width: 767px) { .dft .tnt-tabel td.tag-pilih { float: left; width: auto; margin-right: 10px; } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('tag.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--tag"><i class="fa fa-hashtag" aria-hidden="true"></i><div><h1>Tags</h1><div class="tnt-redup">Penanda topik yang menghubungkan konten sejenis</div></div></div>
        <div class="tnt-aksi"><button type="button" class="tnt-tombol tnt-tombol--utama" data-form><i class="fa fa-plus" aria-hidden="true"></i> Tambah tag</button></div>
    </div>
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('tag') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari nama atau keterangan tag" aria-label="Cari tag" autocomplete="off"></div>
            <select name="urut" class="tnt-isian" aria-label="Urutkan">@foreach($urutan as $k => $n)<option value="{{ $k }}" @selected($saring['urut'] === $k)>{{ $n }}</option>@endforeach</select>
            @if($website)<select name="website" class="tnt-isian" aria-label="Website"><option value="">Semua website</option>@foreach($website as $id => $domain)<option value="{{ $id }}" @selected($saring['website'] === (string) $id)>{{ $domain }}</option>@endforeach</select>@endif
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])
                    <a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>
                @endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($tags->isEmpty())
                <div class="tnt-kosong"><i class="fa fa-hashtag dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '' || $saring['website'] !== '')<p>Tidak ada tag yang cocok.</p><a data-muat data-bersihkan href="{{ route('tag') }}" class="tnt-tombol">Hapus saringan</a>
                    @elseif($saring['status'] !== '')<p>Tidak ada tag di sini.</p>
                    @else<p>Belum ada tag. Tambahkan yang pertama, lalu pilih saat menulis konten.</p>@endif
                </div>
            @else
                <div style="padding-top:14px"><div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih" style="margin-top:0"><b></b>
                    <button type="button" class="tnt-tombol" data-aksi="publish" data-untuk="draft" data-alasan="Semua yang dipilih sudah tampil"><i class="fa fa-eye" style="color:#15803d" aria-hidden="true"></i> Tampilkan</button>
                    <button type="button" class="tnt-tombol" data-aksi="draft" data-untuk="publish" data-alasan="Semua yang dipilih sudah draf"><i class="fa fa-eye-slash" aria-hidden="true"></i> Jadikan draf</button>
                    <button type="button" class="tnt-tombol" style="color:#b42318" data-aksi="hapus" data-untuk="kosong" data-alasan="Tag yang masih dipakai konten tidak bisa dihapus" data-tanya="Hapus :n tag?" data-teks="Tag dihapus permanen. Konten Anda tidak berubah."><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
                </div></div>
                <table class="tnt-tabel">
                    <thead><tr><th style="width:44px"><input type="checkbox" class="dft-pilih" data-pilih-semua aria-label="Pilih semua di halaman ini"></th><th>Tag</th>@if($website)<th>Website</th>@endif<th>Konten</th><th>Dilihat</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                    @foreach($tags as $t)
                        @php $situs = $website && $t->tenant ? (request()->secure() ? 'https://' : 'http://') . $t->tenant->domain . '/' . $t->url : url($t->url); @endphp
                        <tr data-baris>
                            <td class="tag-pilih"><input type="checkbox" class="dft-pilih" value="{{ $t->id }}" data-keadaan="{{ $t->status }}{{ $t->posts_count ? '' : ' kosong' }}" aria-label="Pilih tag {{ $t->name }}"></td>
                            <td><button type="button" class="tnt-tautan tag-nama" data-form="{{ route('tag.update', $t->id) }}" data-nama="{{ $t->name }}" data-ket="{{ $t->description }}" data-status="{{ $t->status }}">#{{ $t->name }}</button><div class="tnt-redup">{{ Str::limit($t->description, 140) }}</div></td>
                            @if($website)<td data-label="Website"><div>{{ $t->tenant->domain ?? 'Website utama' }}</div></td>@endif
                            <td data-label="Konten"><div class="tag-angka"><i class="fa fa-file-text-o" aria-hidden="true"></i>{{ $angka($t->posts_count) }}</div></td>
                            <td data-label="Dilihat"><div class="tag-angka"><i class="fa fa-eye" aria-hidden="true"></i>{{ $angka($t->visited) }}</div></td>
                            <td data-label="Status"><div><label class="pos-saklar" title="Klik untuk mengubah status"><input type="checkbox" data-id="{{ $t->id }}" @checked($t->status === 'publish') aria-label="Tampilkan tag {{ $t->name }}"><span></span><b>{{ $t->status === 'publish' ? 'Tampil' : 'Draf' }}</b></label></div></td>
                            <td class="aksi"><div class="pos-deret">
                                <a class="pos-aksi" href="{{ $situs }}" target="_blank" rel="noopener" title="Lihat halaman tag" aria-label="Lihat halaman tag {{ $t->name }}"><i class="fa fa-external-link" aria-hidden="true"></i></a>
                                <button type="button" class="pos-aksi" style="border:0;background:none" title="Ubah" aria-label="Ubah tag {{ $t->name }}" data-form="{{ route('tag.update', $t->id) }}" data-nama="{{ $t->name }}" data-ket="{{ $t->description }}" data-status="{{ $t->status }}"><i class="fa fa-pencil" aria-hidden="true"></i></button>
                                @if($t->posts_count)
                                    <span class="pos-aksi" style="opacity:.35;cursor:not-allowed" title="Masih dipakai {{ $angka($t->posts_count) }} konten, jadi tidak bisa dihapus"><i class="fa fa-trash" aria-hidden="true"></i></span>
                                @else
                                    <button type="button" class="pos-aksi bahaya" style="border:0;background:none" title="Hapus" aria-label="Hapus tag {{ $t->name }}" data-aksi="hapus" data-id="{{ $t->id }}" data-tanya="Hapus tag #{{ $t->name }}?" data-teks="Tag dihapus permanen. Konten Anda tidak berubah."><i class="fa fa-trash" aria-hidden="true"></i></button>
                                @endif
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @if($tags->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $tags->firstItem() }}–{{ $tags->lastItem() }} dari {{ $tags->total() }}</span>{{ $tags->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>

    <div class="modal fade" id="tag-modal" tabindex="-1" role="dialog" aria-labelledby="tag-judul">
        <div class="modal-dialog" role="document"><form class="modal-content" method="post" data-kirim action="{{ route('tag.store') }}" data-baru="{{ route('tag.store') }}">
            @csrf
            <input type="hidden" name="_method" value="PUT" disabled>
            <div class="modal-header"><h5 class="modal-title" id="tag-judul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="tnt-kolom"><label for="tag-nama">Nama tag</label><input class="tnt-isian" id="tag-nama" name="name" maxlength="60" autocomplete="off" placeholder="Contoh: LombaSekolah"><p class="tnt-redup">Alamat: {{ url('tags') }}/<strong id="tag-alamat">…</strong><br>Hanya huruf dan angka. Spasi dan tanda baca dibuang otomatis.</p></div>
                <div class="tnt-kolom"><label for="tag-ket">Keterangan <span class="tnt-redup">(boleh kosong)</span></label><textarea class="tnt-isian" id="tag-ket" name="description" maxlength="500" placeholder="Tentang apa tag ini?"></textarea></div>
                <div class="tnt-kolom mb-0"><span class="tnt-label">Status</span><div class="tnt-pilihan tnt-pilihan--dua">
                    <label class="tnt-pilih"><input type="radio" name="status" value="publish"><span><b>Tampil</b><span class="tnt-redup">Kontennya bisa dilihat di halaman tag</span></span></label>
                    <label class="tnt-pilih"><input type="radio" name="status" value="draft"><span><b>Draf</b><span class="tnt-redup">Halaman tag belum menampilkan konten</span></span></label>
                </div></div>
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol tnt-tombol--utama">Simpan</button></div>
        </form></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft'), modal = document.getElementById('tag-modal');
    if (!modal || modal.dataset.siap) return;
    modal.dataset.siap = '1';
    var form = modal.querySelector('form'), nama = document.getElementById('tag-nama'), awal = '';
    var alamat = function () { document.getElementById('tag-alamat').textContent = nama.value.replace(/[^a-zA-Z0-9]/g, '') || '…'; };
    var buka = function (d) {
        form.querySelectorAll('.usr-salah').forEach(function (p) { p.remove(); });
        form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
        form.action = d.form || form.dataset.baru;
        form.elements._method.disabled = !d.form;
        nama.value = d.nama || '';
        form.elements.description.value = d.ket || '';
        form.elements.status.value = d.status || 'publish';
        document.getElementById('tag-judul').textContent = d.form ? 'Ubah tag #' + d.nama : 'Tambah tag';
        alamat();
        $(modal).modal('show');
    };
    nama.addEventListener('input', alamat);
    $(modal).on('shown.bs.modal', function () { nama.focus(); });
    $(akar).on('click', '[data-form]', function () { buka(this.dataset); });
    form.addEventListener('tersimpan', function () { $(modal).modal('hide'); akar.muat(); });
    @if($buka)
        buka(@json($bukaIsi));
        history.replaceState(history.state, '', '{{ route('tag') }}');
    @endif
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
