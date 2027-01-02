@extends('cms::backend.layout.app', ['title' => 'Akun Saya'])
@section('content')
@include('cms::backend.users.bersama')
<div class="tnt usr">
    <div class="tnt-atas">
        <div class="tnt-kepala"><i class="fa fa-user-circle" aria-hidden="true"></i><div>
            <h1>Akun saya</h1>
            <span class="tnt-redup">{{ Str::headline($user->level) }}@if($user->last_login_at), masuk {{ $user->last_login_at->locale('id')->diffForHumans() }}{{ $user->last_login_ip ? ' dari ' . $user->last_login_ip : '' }}@endif</span>
        </div></div>
    </div>
    @include('cms::backend.layout.error')
    <div class="usr-kolom">
    <form class="tnt-kotak usr-bagian" action="{{ route('user.account') }}" method="post" enctype="multipart/form-data" data-kirim data-lokasi-akun="email,username">
        @csrf
        <input type="hidden" name="bagian" value="profil">
        <h2><i class="fa fa-user" style="color:#2563eb" aria-hidden="true"></i>Profil</h2>
        @include('cms::backend.users.profil')
        <div class="usr-kanan"><button type="submit" class="tnt-tombol tnt-tombol--utama">Simpan profil</button></div>
    </form>

    <div>
    <form class="tnt-kotak usr-bagian" action="{{ route('user.account') }}" method="post" data-kirim data-lokasi-akun>
        @csrf
        <input type="hidden" name="bagian" value="sandi">
        <h2><i class="fa fa-lock" style="color:#7c3aed" aria-hidden="true"></i>Password</h2>
        <input type="text" name="username" value="{{ $user->username }}" autocomplete="username" hidden>
        @unless($tanpaSandi)
            <div class="tnt-kolom"><label for="usr-lama">Password sekarang</label><input class="tnt-isian" id="usr-lama" name="password_lama" type="password" autocomplete="current-password" required></div>
        @endunless
        @include('cms::backend.users.sandi', ['label' => 'Password baru', 'wajib' => true])
        <div class="usr-kanan"><button type="submit" class="tnt-tombol tnt-tombol--utama">Ganti password</button></div>
    </form>

    @if($user->isAdmin() && is_main_domain())
        <form class="tnt-kotak usr-bagian" action="{{ route('user.account') }}" method="post" data-kirim>
            @csrf
            <input type="hidden" name="bagian" value="perangkat">
            <h2><i class="fa fa-laptop" style="color:#0f766e" aria-hidden="true"></i>Perangkat</h2>
            <label class="tnt-pilih mb-3"><input type="checkbox" name="allow_multi_login" value="1" @checked(get_option('allow_multi_login') == '1')><span><b>Boleh masuk di beberapa perangkat</b><span class="tnt-redup">Berlaku untuk semua akun di website ini. Bila mati, masuk di perangkat baru akan mengeluarkan perangkat lama.</span></span></label>
            <div class="usr-kanan"><button type="submit" class="tnt-tombol tnt-tombol--utama">Simpan</button></div>
        </form>
    @endif
    </div></div>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::share.lokasi-akun')
@endpush
@endsection
