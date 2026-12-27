@extends('cms::backend.layout.app', ['title' => 'Backup'])
@include('cms::backend.tenants.style')
@section('content')
@php
    $sibuk = in_array($keadaan['status'], ['antre', 'berjalan'], true);
    $kapan = fn ($b) => $b['waktu']->locale('id')->translatedFormat('j F Y, H:i');
@endphp
<div class="tnt" id="bks" data-berjalan="{{ $sibuk ? 1 : 0 }}">
    <div class="tnt-atas">
        <div class="tnt-kepala tnt-kepala--backup"><i class="fa fa-database" aria-hidden="true"></i><div>
            <h1>Backup</h1>
            <span class="tnt-redup">{{ $berkas ? 'Terakhir ' . $berkas[0]['waktu']->locale('id')->diffForHumans() : 'Belum pernah dibuat' }}</span>
        </div></div>
        <button type="button" class="tnt-tombol tnt-tombol--utama" id="bks-mulai" @disabled($sibuk || $sudahHariIni)><i class="fa fa-database" aria-hidden="true"></i> {{ $sudahHariIni ? 'Backup hari ini sudah dibuat' : 'Buat backup' }}</button>
    </div>

    <div class="tnt-kotak p-3 mb-3" id="bks-proses" @if(!$sibuk) hidden @endif role="status">
        <b id="bks-tahap">{{ $keadaan['tahap'] }}</b>
        <div class="tnt-meter"><span id="bks-bar" style="width:{{ $keadaan['persen'] }}%"></span></div>
        <span class="tnt-redup">Halaman ini boleh ditinggalkan, prosesnya tetap berjalan.</span>
    </div>
    @if($keadaan['pesan'])
        <div class="alert alert-danger" role="alert">{{ $keadaan['pesan'] }}</div>
    @endif

    <div class="tnt-kotak">
        <h2 class="tnt-kartu"><i class="fa fa-archive" style="background:#dff4ef;color:#0f766e" aria-hidden="true"></i>Daftar backup</h2>
        @if($berkas)
            <table class="tnt-tabel">
                <thead><tr><th>Dibuat</th><th>Isi</th><th>Hasil</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                <tbody>
                @foreach($berkas as $b)
                    <tr>
                        <td><div class="tnt-nama">{{ $kapan($b) }}</div><span class="tnt-redup">{{ ['mandiri' => 'Dibuat sendiri', 'pengaman' => 'Sebelum pemulihan'][$b['jenis']] ?? 'Dibuat pengelola' }}</span></td>
                        <td data-label="Isi"><div>{{ number_format($b['baris'] ?? 0, 0, ',', '.') }} data, {{ number_format($b['media'] ?? 0, 0, ',', '.') }} media</div></td>
                        <td data-label="Hasil"><div>@if($b['media_luput'] ?? 0)<span class="tnt-cap tnt-cap--suspended">{{ number_format($b['media_luput'], 0, ',', '.') }} media tidak ikut</span>@else<span class="tnt-cap tnt-cap--active">Lengkap</span>@endif</div></td>
                        <td class="aksi"><div class="tnt-aksi"><button type="button" class="tnt-tombol" data-pulih="{{ $b['nama'] }}" data-waktu="{{ $kapan($b) }}" @disabled($sibuk)>Pulihkan</button></div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @else
            <div class="tnt-kosong"><p>Belum ada backup. Backup berisi artikel, halaman, menu, pengaturan, dan media website ini.</p></div>
        @endif
        <div class="tnt-kaki"><span class="tnt-redup">Bisa dibuat sekali sehari. Tiga backup terbaru yang Anda buat akan disimpan.</span></div>
    </div>

    <div class="modal fade" id="bks-modal" tabindex="-1" role="dialog" aria-labelledby="bks-judul">
        <div class="modal-dialog" role="document">
            <form class="modal-content" id="bks-pulih" autocomplete="off">
                <div class="modal-header"><h5 class="modal-title" id="bks-judul"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
                <div class="modal-body">
                    <p>Semua yang dibuat atau diubah setelah backup ini akan hilang. Website tidak bisa dibuka sebentar selama pemulihan.</p>
                    <p>Keadaan sekarang disimpan dulu, dan dikembalikan otomatis bila pemulihan gagal. Password akun dan langganan tidak berubah.</p>
                    <div class="tnt-kolom"><label for="bks-domain">Ketik {{ $domain }}</label><input class="tnt-isian" id="bks-domain" name="domain" type="text" autocapitalize="none" spellcheck="false" required></div>
                    <div class="tnt-kolom mb-0"><label for="bks-sandi">Password akun Anda</label><input class="tnt-isian" id="bks-sandi" name="password" type="password" autocomplete="current-password" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="tnt-tombol" data-dismiss="modal">Batal</button><button type="submit" class="tnt-tombol tnt-tombol--utama" id="bks-lanjut">Pulihkan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.getElementById('bks');
    if (!akar || akar.dataset.siap) return;
    akar.dataset.siap = '1';
    var el = function (id) { return document.getElementById(id); };
    var kirim = function (url, isi) {
        return $.ajax({ url: url, method: 'POST', data: isi || {}, headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json' } });
    };
    var pesan = function (x) { return (x.responseJSON && x.responseJSON.message) || 'Server tidak menjawab. Coba lagi.'; };
    var muat = function () { window.Livewire && Livewire.navigate ? Livewire.navigate(location.pathname) : location.reload(); };

    // Sebagian server baru menjawab setelah prosesnya selesai, jadi kemajuan dipantau tanpa menunggu jawabannya
    var terlihat = akar.dataset.berjalan === '1', dijawab = terlihat, berhenti = false, gagal = 0;
    var pantau = function () {
        if (berhenti || !document.body.contains(akar)) return;
        $.getJSON('{{ route('backup-website.keadaan') }}').done(function (k) {
            gagal = 0;
            if (k.status === 'berjalan' || k.status === 'antre') {
                terlihat = true;
                el('bks-tahap').textContent = k.tahap;
                el('bks-bar').style.width = k.persen + '%';
                return setTimeout(pantau, 1500);
            }
            if (!terlihat && !dijawab) return setTimeout(pantau, 1000);
            k.status === 'selesai' ? notif(k.proses === 'pulih' ? 'Website sudah dipulihkan.' : 'Backup selesai.', 'success') : notif(k.pesan || 'Proses gagal.', 'danger');
            setTimeout(muat, 900);
        }).fail(function (x) {
            // Website ini memang dijeda selama pemulihan
            if (x.status === 503) { terlihat = true; el('bks-tahap').textContent = 'Memulihkan website'; return setTimeout(pantau, 2000); }
            if (x.status === 401 || x.status === 419) return location.reload();
            if (++gagal < 20) setTimeout(pantau, 4000);
        });
    };
    if (terlihat) pantau();
    var mulai = function (url, isi, ditolak) {
        terlihat = dijawab = berhenti = false;
        akar.querySelectorAll('[data-pulih], #bks-mulai').forEach(function (b) { b.disabled = true; });
        kirim(url, isi).always(function () { dijawab = true; }).done(function () { $('#bks-modal').modal('hide'); }).fail(function (x) {
            if (terlihat) return;
            berhenti = true;
            el('bks-proses').hidden = true;
            akar.querySelectorAll('[data-pulih]').forEach(function (b) { b.disabled = false; });
            ditolak();
            notif(pesan(x), 'danger');
        });
        el('bks-tahap').textContent = 'Menyiapkan';
        el('bks-bar').style.width = '0%';
        el('bks-proses').hidden = false;
        setTimeout(pantau, 1000);
    };

    el('bks-mulai').addEventListener('click', function () {
        var tombol = this;
        konfirmasi({ title: 'Buat backup sekarang?', text: 'Backup bisa dibuat sekali sehari. Website tetap berjalan selama proses.', type: 'info', showCancelButton: true, confirmButtonText: 'Buat backup', cancelButtonText: 'Batal' }, function (ya) {
            if (ya) mulai('{{ route('backup-website.jalankan') }}', {}, function () { tombol.disabled = false; });
        });
    });
    var berkas = '';
    akar.querySelectorAll('[data-pulih]').forEach(function (b) {
        b.addEventListener('click', function () {
            berkas = b.dataset.pulih;
            el('bks-pulih').reset();
            el('bks-judul').textContent = 'Pulihkan backup ' + b.dataset.waktu;
            $('#bks-modal').modal('show');
        });
    });
    el('bks-pulih').addEventListener('submit', function (e) {
        e.preventDefault();
        var tombol = el('bks-lanjut');
        if (tombol.disabled) return;
        if (el('bks-domain').value.trim().toLowerCase() !== '{{ strtolower($domain) }}') return notif('Domain yang diketik tidak cocok.', 'danger');
        tombol.disabled = true;
        mulai('{{ route('backup-website.pulihkan') }}', $(this).serialize() + '&' + $.param({ nama: berkas }), function () { tombol.disabled = false; el('bks-mulai').disabled = {{ $sudahHariIni ? 'true' : 'false' }}; });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
