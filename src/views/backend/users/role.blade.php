@extends('cms::backend.layout.app', ['title' => 'Role dan Hak Akses'])
@section('content')
@include('cms::backend.users.bersama')
@php
    $aksi = \Leazycms\Web\Http\Controllers\UserController::AKSI;
@endphp
<div class="tnt usr">
    <div class="tnt-atas">
        <div class="tnt-kepala tnt-kepala--role"><i class="fa fa-key" aria-hidden="true"></i><div><h1>Role dan hak akses</h1><div class="tnt-redup">Apa saja yang boleh dibuka tiap role</div></div></div>
        <button type="button" class="tnt-tombol tnt-tombol--utama" data-toggle="modal" data-target="#usr-tambah"><i class="fa fa-plus" aria-hidden="true"></i> Tambah role</button>
    </div>
    @include('cms::backend.users.nav', ['kini' => 'role'])

    <div class="usr-peran">
        <nav class="tnt-nav" aria-label="Pilih role">
            @foreach($daftar as $r)
                <a wire:navigate href="{{ route('role', ['role' => $r]) }}" class="{{ $r === $pilih ? 'kini' : '' }}" @if($r === $pilih) aria-current="true" @endif><span><i class="fa {{ $r === 'admin' ? 'fa-shield' : 'fa-user' }}" style="color:{{ ['#2563eb', '#0f766e', '#b45309', '#7c3aed', '#be185d', '#475569'][crc32($r) % 6] }}" aria-hidden="true"></i>{{ Str::headline($r) }}</span> <span class="tnt-redup">{{ $jumlah->get($r, 0) }} orang</span></a>
            @endforeach
        </nav>

        <form class="tnt-kotak" id="usr-izin" action="{{ route('role.update') }}" method="post" data-kirim data-lokasi-akun>
            @csrf
            <input type="hidden" name="level" value="{{ $pilih }}">
            <div class="usr-cepat">
                <span class="tnt-redup">Isi cepat:</span>
                <button type="button" class="tnt-tombol" data-paket="index show">Hanya lihat</button>
                <button type="button" class="tnt-tombol" data-paket="index show create update">Penulis</button>
                <button type="button" class="tnt-tombol" data-paket="index show create update delete admin">Semua hak</button>
                <button type="button" class="tnt-tombol" data-paket="">Kosongkan</button>
            </div>
            <table class="tnt-tabel usr-izin">
                <thead><tr><th>Menu</th>@foreach($aksi as $nama)<th>{{ $nama }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($baris as $modul => $b)
                    <tr class="{{ $b['induk'] ? 'anak' : '' }}">
                        <td>@if($b['induk']){{ $b['judul'] }}@else<b><i class="fa {{ $b['ikon'] }} fa-fw" aria-hidden="true"></i> {{ $b['judul'] }}</b>@endif</td>
                        @foreach($aksi as $a => $nama)
                            <td>@if(in_array($a, $b['aksi'], true))<label><input type="checkbox" name="izin[{{ $modul }}][]" value="{{ $a }}" aria-label="{{ $nama }}, {{ $b['judul'] }}" @checked(in_array($a, $izin[$modul] ?? [], true))><span>{{ $nama }}</span></label>@endif</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
            <div class="tnt-kaki"><span class="tnt-redup">Tanpa "Milik orang lain", pengguna hanya melihat dan mengubah konten buatannya sendiri.</span></div>
            <div class="tnt-simpan">
                @if($pilih !== 'operator')<button type="button" class="tnt-tombol mr-auto" id="usr-buang" style="color:#b42318">Hapus role</button>@endif
                <span class="tnt-redup" id="usr-belum" hidden>Belum disimpan</span>
                <button type="submit" class="tnt-tombol tnt-tombol--utama">Simpan</button>
            </div>
        </form>
    </div>

    <div class="modal fade" id="usr-tambah" tabindex="-1" role="dialog" aria-labelledby="usr-tambah-judul">
        <div class="modal-dialog" role="document"><form class="modal-content" action="{{ route('role.tambah') }}" method="post" id="usr-baru" data-kirim>
            @csrf
            <div class="modal-header"><h5 class="modal-title" id="usr-tambah-judul">Tambah role</h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <div class="tnt-kolom"><label for="usr-nama-role">Nama role</label><input class="tnt-isian" id="usr-nama-role" name="nama" type="text" maxlength="30" placeholder="Editor berita" autocomplete="off" required></div>
                <div class="tnt-kolom mb-0"><label for="usr-salin-role">Samakan hak akses dengan</label><select class="tnt-isian" id="usr-salin-role" name="salin"><option value="">Mulai dari kosong</option>@foreach($daftar as $r)<option value="{{ $r }}">{{ Str::headline($r) }}</option>@endforeach</select></div>
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol tnt-tombol--utama">Tambah role</button></div>
        </form></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('usr-izin');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = '1';
    var akar = form.closest('.usr'), belum = document.getElementById('usr-belum');
    form.addEventListener('change', function (e) {
        var k = e.target, baris = k.closest('tr');
        belum.hidden = false;
        if (!baris) return;
        // Hak lain tidak berguna tanpa bisa melihat daftarnya
        if (k.value === 'index' && !k.checked) baris.querySelectorAll('input').forEach(function (i) { i.checked = false; });
        if (k.value !== 'index' && k.checked) baris.querySelector('[value=index]').checked = true;
    });
    form.querySelectorAll('[data-paket]').forEach(function (b) {
        b.addEventListener('click', function () {
            var isi = b.dataset.paket.split(' ');
            form.querySelectorAll('tbody input').forEach(function (i) { i.checked = isi.includes(i.value); });
            belum.hidden = false;
        });
    });
    form.addEventListener('tersimpan', function () { belum.hidden = true; });
    document.getElementById('usr-baru').addEventListener('tersimpan', function () { $('#usr-tambah').modal('hide'); });
    var buang = document.getElementById('usr-buang');
    if (buang) buang.addEventListener('click', function () {
        konfirmasi({ title: {{ Js::from('Hapus role ' . Str::headline($pilih) . '?') }}, text: 'Role yang masih dipakai pengguna tidak bisa dihapus.', type: 'warning', showCancelButton: true, confirmButtonText: 'Hapus role', cancelButtonText: 'Batal' }, function (ya) {
            if (ya) $.ajax({ url: '{{ route('role.hapus') }}', method: 'POST', data: { _token: '{{ csrf_token() }}', _method: 'DELETE', level: {{ Js::from($pilih) }} }, headers: { Accept: 'application/json' } }).done(function (r) { notif(r.message, 'success'); akar.pergi(r.tujuan); }).fail(function (x) { notif(akar.pesan(x), 'danger'); });
        });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::share.lokasi-akun')
@endpush
@endsection
