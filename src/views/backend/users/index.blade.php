@extends('cms::backend.layout.app', ['title' => 'Pengguna'])
@section('content')
@include('cms::backend.users.bersama')
@php
    $alamat = fn (array $ganti) => route('user', array_filter(array_merge($saring, $ganti), fn ($v) => $v !== null && $v !== ''));
    $disaring = $saring['cari'] !== '' || $saring['role'] !== '' || $saring['website'] !== '' || $saring['status'] !== '';
@endphp
<div class="tnt usr">
    <div class="tnt-atas">
        <div class="tnt-kepala"><i class="fa fa-users" aria-hidden="true"></i><div><h1>Pengguna</h1><div class="tnt-redup">Akun yang bisa masuk ke panel</div></div></div>
        <a wire:navigate href="{{ route('user.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah pengguna</a>
    </div>
    @include('cms::backend.users.nav', ['kini' => 'user'])

    <div class="tnt-kotak">
        <nav class="tnt-tab" aria-label="Saring menurut status">
            @foreach(['' => ['Semua', $jumlah->sum(), 'fa-users', '#2563eb', 'Semua akun, aktif maupun diblokir'], 'active' => ['Aktif', $jumlah->get('active', 0), 'fa-check-circle', '#15803d', 'Bisa masuk ke panel'], 'blocked' => ['Diblokir', $jumlah->get('blocked', 0), 'fa-ban', '#b42318', 'Tidak bisa masuk ke panel']] as $kunci => [$nama, $n, $ikon, $warna, $maksud])
                <a wire:navigate href="{{ $alamat(['status' => $kunci]) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-trigger="hover" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>
            @endforeach
        </nav>
        <form class="tnt-saring" method="get" action="{{ route('user') }}" id="usr-saring">
            @if($saring['status'] !== '')<input type="hidden" name="status" value="{{ $saring['status'] }}">@endif
            <div class="cari"><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari nama, email, atau username" aria-label="Cari nama, email, atau username" autocomplete="off"></div>
            <select name="role" class="tnt-isian" aria-label="Role">
                <option value="">Semua role</option>
                @foreach(['admin', ...$role] as $r)<option value="{{ $r }}" @selected($saring['role'] === $r)>{{ Str::headline($r) }}</option>@endforeach
            </select>
            @if($website)
                <select name="website" class="tnt-isian" aria-label="Website">
                    <option value="">Semua website</option>
                    @foreach($website as $id => $domain)<option value="{{ $id }}" @selected($saring['website'] === (string) $id)>{{ $domain }}</option>@endforeach
                </select>
            @endif
            <button type="submit" class="tnt-tombol">Cari</button>
        </form>

        @if($users->isEmpty())
            <div class="tnt-kosong">
                <p>{{ $disaring ? 'Tidak ada pengguna yang cocok.' : 'Belum ada pengguna.' }}</p>
                @if($disaring)<a wire:navigate href="{{ route('user') }}" class="tnt-tombol">Hapus saringan</a>@endif
            </div>
        @else
            <table class="tnt-tabel">
                <thead><tr><th>Pengguna</th><th>Role</th>@if($website)<th>Website</th>@endif<th>Konten</th><th>Terakhir masuk</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach($users as $u)
                    @php
                        $saya = $u->id === auth()->id();
                        $kelola = \Leazycms\Web\Http\Controllers\UserController::bisaDikelola($u);
                        $domainRole = get_domain_extension($u->level);
                        $situs = $website && $u->tenant ? (request()->secure() ? 'https://' : 'http://') . $u->tenant->domain : url('/');
                    @endphp
                    <tr>
                        <td><div class="usr-orang">
                            @include('cms::backend.users.foto', ['user' => $u, 'besar' => false])
                            <div>
                                <div class="tnt-nama">@if($saya || $kelola)<a wire:navigate href="{{ $saya ? route('user.account') : route('user.edit', $u->id) }}">{{ $u->name }}</a>@else{{ $u->name }}@endif @if($saya)<span class="tnt-cap">Anda</span>@endif</div>
                                <div class="tnt-redup">{{ $u->email }}</div>
                                <div class="tnt-redup">{{ $u->username }}</div>
                            </div>
                        </div></td>
                        <td data-label="Role"><div>{{ Str::headline($u->level) }}@if($domainRole)<div class="tnt-redup">{{ $domainRole }}/login</div>@endif</div></td>
                        @if($website)<td data-label="Website"><div>{{ $u->tenant->domain ?? $u->host }}</div></td>@endif
                        <td data-label="Konten"><div>{{ number_format($u->posts_count, 0, ',', '.') }}</div></td>
                        <td data-label="Terakhir masuk"><div>@if($u->last_login_at)<span title="{{ $u->last_login_at->translatedFormat('j F Y, H:i') }}">{{ $u->last_login_at->locale('id')->diffForHumans() }}</span><div class="tnt-redup">{{ $u->last_login_ip }}</div>@else<span class="tnt-redup">Belum pernah</span>@endif</div></td>
                        <td data-label="Status"><div>@if($u->status === 'active')<span class="tnt-cap tnt-cap--active">Aktif</span>@else<span class="tnt-cap tnt-cap--inactive">Diblokir</span>@endif</div></td>
                        <td class="aksi"><div class="tnt-aksi">
                            @if($saya)
                                <a wire:navigate href="{{ route('user.account') }}" class="tnt-tombol">Akun saya</a>
                            @elseif($kelola)
                                <a wire:navigate href="{{ route('user.edit', $u->id) }}" class="tnt-tombol">Ubah</a>
                                <div class="dropdown">
                                    <button type="button" class="tnt-tombol tnt-tombol--ikon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Aksi lain untuk {{ $u->name }}"><i class="fa fa-ellipsis-v" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        @if($u->url)<a class="dropdown-item" href="{{ $situs . '/' . ltrim($u->url, '/') }}" target="_blank" rel="noopener"><i class="fa fa-external-link" aria-hidden="true"></i> Lihat halaman penulis</a>@endif
                                        <button type="button" class="dropdown-item" data-status="{{ $u->status === 'active' ? 'blocked' : 'active' }}" data-url="{{ route('user.status', $u->id) }}" data-nama="{{ $u->name }}"><i class="fa {{ $u->status === 'active' ? 'fa-ban' : 'fa-check' }}" aria-hidden="true"></i> {{ $u->status === 'active' ? 'Blokir' : 'Aktifkan' }}</button>
                                        <button type="button" class="dropdown-item bahaya" data-hapus="{{ route('user.destroy', $u->id) }}" data-konten="{{ route('user.konten', $u->id) }}" data-nama="{{ $u->name }}"><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
                                    </div>
                                </div>
                            @elseif($website && $u->tenant_id && $u->tenant_id !== 1)
                                <a wire:navigate href="{{ route('tenant.edit', $u->tenant_id) }}" class="tnt-tombol">Kelola tenant</a>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if($users->hasPages())
                <div class="tnt-kaki"><span class="tnt-redup">{{ $users->firstItem() }}–{{ $users->lastItem() }} dari {{ $users->total() }}</span>{{ $users->onEachSide(1)->links('pagination::bootstrap-4') }}</div>
            @endif
        @endif
    </div>

    <div class="modal fade" id="usr-hapus" tabindex="-1" role="dialog" aria-labelledby="usr-hapus-judul">
        <div class="modal-dialog" role="document"><form class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="usr-hapus-judul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
            <div class="modal-body">
                <p>Akun ini tidak bisa masuk lagi. Bila hanya ingin menghentikan sementara, pilih Blokir.</p>
                <div class="tnt-kolom mb-0" id="usr-pindah" hidden><label for="usr-ke"></label><select class="tnt-isian" id="usr-ke" name="pindah_ke"></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol" style="background:#b42318;border-color:#b42318;color:#fff">Hapus pengguna</button></div>
        </form></div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.usr'), saring = document.getElementById('usr-saring');
    if (!saring || saring.dataset.siap) return;
    saring.dataset.siap = '1';
    var kirim = function (url, isi) { return $.ajax({ url: url, method: 'POST', data: $.extend({ _token: '{{ csrf_token() }}' }, isi), headers: { Accept: 'application/json' } }); };
    var muat = function () { akar.pergi(location.pathname + location.search); };
    var cari = function () { akar.pergi(saring.action + '?' + $(saring).find(':input').filter(function () { return this.value; }).serialize()); };
    saring.addEventListener('submit', function (e) { e.preventDefault(); cari(); });
    saring.querySelectorAll('select').forEach(function (s) { s.addEventListener('change', cari); });

    akar.querySelectorAll('[data-status]').forEach(function (b) {
        b.addEventListener('click', function () {
            var ubah = function () { return kirim(b.dataset.url, { status: b.dataset.status }).done(function (r) { notif(r.message, 'success'); muat(); }).fail(function (x) { notif(akar.pesan(x), 'danger'); }); };
            if (b.dataset.status === 'active') return ubah();
            konfirmasi({ title: 'Blokir ' + b.dataset.nama + '?', text: 'Akun ini langsung keluar dan tidak bisa masuk sampai diaktifkan lagi. Kontennya tetap tampil.', type: 'warning', showCancelButton: true, confirmButtonText: 'Blokir', cancelButtonText: 'Batal' }, function (ya) { if (ya) ubah(); });
        });
    });

    var modal = document.getElementById('usr-hapus'), form = modal.querySelector('form'), url = '';
    akar.querySelectorAll('[data-hapus]').forEach(function (b) {
        b.addEventListener('click', function () {
            $.getJSON(b.dataset.konten).done(function (d) {
                url = b.dataset.hapus;
                document.getElementById('usr-hapus-judul').textContent = 'Hapus ' + b.dataset.nama + '?';
                var pindah = document.getElementById('usr-pindah'), ke = document.getElementById('usr-ke');
                pindah.hidden = !d.jumlah;
                ke.required = !!d.jumlah;
                pindah.querySelector('label').textContent = 'Pindahkan ' + d.jumlah + ' konten miliknya ke';
                ke.replaceChildren(new Option(d.penerima.length ? 'Pilih pengguna' : 'Tidak ada pengguna lain yang aktif', ''));
                d.penerima.forEach(function (p) { ke.add(new Option(p.nama, p.id)); });
                $(modal).modal('show');
            }).fail(function (x) { notif(akar.pesan(x), 'danger'); });
        });
    });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var tombol = form.querySelector('[type=submit]');
        tombol.disabled = true;
        kirim(url, { _method: 'DELETE', pindah_ke: document.getElementById('usr-ke').value }).done(function (r) {
            $(modal).one('hidden.bs.modal', muat).modal('hide');
            notif(r.message, 'success');
        }).fail(function (x) { notif(akar.pesan(x), 'danger'); }).always(function () { tombol.disabled = false; });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
