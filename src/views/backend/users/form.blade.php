@extends('cms::backend.layout.app', ['title' => $user ? 'Ubah Pengguna' : 'Tambah Pengguna'])
@section('content')
@include('cms::backend.users.bersama')
<div class="tnt usr">
    <div class="tnt-atas">
        <div class="tnt-kepala"><i class="fa {{ $user ? 'fa-user' : 'fa-user-plus' }}" aria-hidden="true"></i><div><h1>{{ $user ? $user->name : 'Tambah pengguna' }}</h1></div></div>
        <a wire:navigate href="{{ route('user') }}" class="tnt-tombol"><i class="fa fa-arrow-left" aria-hidden="true"></i> Daftar pengguna</a>
    </div>
    @include('cms::backend.layout.error')
    <form id="usr-form" action="{{ $user ? route('user.update', $user->id) : route('user.store') }}" method="post" enctype="multipart/form-data" autocomplete="off" data-kirim data-lokasi-akun="email,username,password,level,status">
        @csrf
        @if($user) @method('PUT') @endif
        <div class="usr-kolom"><div>
        <section class="tnt-kotak usr-bagian">
            <h2><i class="fa fa-user" style="color:#2563eb" aria-hidden="true"></i>Data pengguna</h2>
            @include('cms::backend.users.profil')
        </section>

        </div><div>
        <section class="tnt-kotak usr-bagian">
            <h2><i class="fa fa-key" style="color:#b45309" aria-hidden="true"></i>Role</h2>
            <div class="tnt-kolom mb-0">
                <div class="tnt-pilihan tnt-pilihan--dua" role="radiogroup" aria-label="Role">
                    @foreach($roles as $r)
                        <label class="tnt-pilih"><input type="radio" name="level" value="{{ $r }}" required @checked(old('level', $user?->level ?? (count($roles) === 1 ? $r : null)) === $r)><span><b>{{ Str::headline($r) }}</b><span class="tnt-redup">{{ $ringkas[$r] ? Str::limit(implode(', ', $ringkas[$r]), 90) : 'Belum punya hak akses' }}</span></span></label>
                    @endforeach
                </div>
            </div>
            <p class="tnt-redup mt-3 mb-0">Yang boleh dilakukan tiap role diatur di <a wire:navigate href="{{ route('role') }}">Role dan hak akses</a>.</p>
        </section>

        <section class="tnt-kotak usr-bagian">
            <h2><i class="fa fa-lock" style="color:#7c3aed" aria-hidden="true"></i>{{ $user ? 'Ganti password' : 'Password' }}</h2>
            @include('cms::backend.users.sandi', ['label' => $user ? 'Password baru' : 'Password', 'wajib' => !$user])
            @if($user)<p class="tnt-redup mb-0">Kosongkan bila tidak diganti.</p>@endif
        </section>

        @if($user)
            <section class="tnt-kotak usr-bagian">
                <h2><i class="fa fa-toggle-on" style="color:#15803d" aria-hidden="true"></i>Status</h2>
                <div class="tnt-kolom mb-0"><div class="tnt-pilihan tnt-pilihan--dua" role="radiogroup" aria-label="Status">
                    <label class="tnt-pilih"><input type="radio" name="status" value="active" @checked($user->status === 'active')><span><b>Aktif</b><span class="tnt-redup">Bisa masuk ke panel.</span></span></label>
                    <label class="tnt-pilih"><input type="radio" name="status" value="blocked" @checked($user->status !== 'active')><span><b>Diblokir</b><span class="tnt-redup">Langsung keluar dan tidak bisa masuk.</span></span></label>
                </div></div>
            </section>
        @endif
        </div></div>

        <div class="usr-kanan"><a wire:navigate href="{{ route('user') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama">{{ $user ? 'Simpan perubahan' : 'Tambah pengguna' }}</button></div>
    </form>

    <div class="modal fade" id="usr-masuk" tabindex="-1" role="dialog" aria-labelledby="usr-masuk-judul" data-backdrop="static">
        <div class="modal-dialog" role="document"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="usr-masuk-judul">Pengguna ditambahkan</h5></div>
            <div class="modal-body">
                <p>Kirim data ini ke orangnya. Password tidak bisa dilihat lagi setelah jendela ini ditutup.</p>
                <pre class="mb-0 p-3" id="usr-data" style="background:#f1f5f9;border-radius:8px;white-space:pre-wrap;overflow-wrap:anywhere"></pre>
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" id="usr-salin">Salin</button><button type="button" class="tnt-tombol tnt-tombol--utama" id="usr-selesai">Selesai</button></div>
        </div></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('usr-form');
    if (!form || form.dataset.siap) return;
    form.dataset.siap = '1';
    var nama = form.elements.name, username = form.elements.username, akar = form.closest('.usr');
    @if(!$user)
    // Username diusulkan dari nama sampai diubah sendiri
    var sendiri = username.value !== '';
    nama.addEventListener('input', function () {
        if (!sendiri) username.value = nama.value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '.').replace(/^\.|\.$/g, '').slice(0, 50);
    });
    username.addEventListener('input', function () { sendiri = username.value !== ''; });
    @endif
    username.addEventListener('blur', function () { username.value = username.value.replace(/\s+/g, '').toLowerCase(); });

    form.addEventListener('tersimpan', function (e) {
        var r = e.detail, data = document.getElementById('usr-data');
        if (!r.masuk) { form.elements.password.value = ''; form.elements.password.dispatchEvent(new Event('input')); return; }
        e.preventDefault();
        data.textContent = 'Alamat: ' + r.masuk.alamat + '\nUsername: ' + r.masuk.username + '\nPassword: ' + form.elements.password.value;
        document.getElementById('usr-selesai').onclick = function () { $('#usr-masuk').one('hidden.bs.modal', function () { akar.pergi(r.tujuan); }).modal('hide'); };
        document.getElementById('usr-salin').onclick = function () {
            var pilih = function () { getSelection().selectAllChildren(data); notif('Tekan Ctrl+C untuk menyalin.', 'info'); };
            navigator.clipboard ? navigator.clipboard.writeText(data.textContent).then(function () { notif('Data login disalin.', 'success'); }, pilih) : pilih();
        };
        $('#usr-masuk').modal('show');
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::share.lokasi-akun')
@endpush
@endsection
