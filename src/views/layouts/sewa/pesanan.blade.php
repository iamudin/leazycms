{{-- Halaman satu pesanan, dibuka pengiklan lewat alamat rahasianya --}}
@extends('cms::layouts.layout')
@section('content')
@include('cms::layouts.sewa.gaya')
@php
    use Illuminate\Support\Carbon;
    use Leazycms\Web\Support\BannerOrders;
    $wa = whatsapp_url($setelan['whatsapp']);
    $batas = $o->batas_bayar ? Carbon::parse($o->batas_bayar)->locale('id')->translatedFormat('j M Y, H:i') : '';
    [$cap, $jenis, $pesan] = match ($keadaan) {
        'menunggu' => ['Menunggu pembayaran', 'tunggu', 'Tempat dan tanggalnya kami simpan sampai ' . $batas . '.'],
        'lewat_bayar' => ['Waktu bayar lewat', 'buruk', 'Tanggalnya sudah dibuka lagi untuk orang lain. Bila Anda sudah membayar, kirim buktinya sekarang.'],
        'diperiksa' => ['Sedang diperiksa', 'tunggu', 'Bukti pembayaran sudah diterima. Iklan tampil setelah pengelola menyetujuinya.'],
        'nanti' => ['Disetujui', 'baik', 'Iklan tampil mulai ' . BannerOrders::tanggal($o->mulai) . '.'],
        'tayang' => ['Sedang tampil', 'baik', 'Iklan tampil sampai ' . BannerOrders::tanggal($o->selesai) . '.'],
        'selesai' => ['Sudah selesai', '', 'Masa tampilnya sudah habis. Terima kasih sudah memasang iklan di sini.'],
        'ditolak' => ['Ditolak', 'buruk', $o->bukti ? 'Hubungi pengelola untuk pengembalian pembayaran Anda.' : 'Anda bisa membuat pesanan baru.'],
        'dihentikan' => ['Dihentikan', 'buruk', 'Pengelola menghentikan iklan ini. Hubungi pengelola bila ada pertanyaan.'],
        default => ['Dibatalkan', '', 'Pesanan ini sudah dibatalkan.'],
    };
    if (in_array($keadaan, ['menunggu', 'diperiksa'], true) && substr($o->mulai, 0, 10) > now()->toDateString()) {
        $pesan .= ' Jadwal tampilnya mulai ' . BannerOrders::tanggal($o->mulai) . ', bukan hari ini.';
    }
    $bisaBayar = in_array($keadaan, ['menunggu', 'lewat_bayar'], true);
@endphp
<main style="display:block;min-height:60vh;padding:clamp(110px,18vh,170px) 0 60px">
<div class="cms-ikut cms-psn not-prose">
    <h1>Pesanan Iklan</h1>
    <div class="cms-form">
        <span class="cms-psn-cap {{ $jenis ? 'cms-psn-cap--' . $jenis : '' }}">{{ $cap }}</span>
        <p>{{ $pesan }}</p>
        @if($o->catatan && in_array($keadaan, ['ditolak', 'dihentikan'], true))<p><b>Alasan:</b> {{ $o->catatan }}</p>@endif
        @if($wa && !$bisaBayar)<p><a href="{{ $wa }}" target="_blank" rel="noopener">Hubungi pengelola lewat WhatsApp</a></p>@endif
        @if(!in_array($keadaan, ['ditolak', 'dibatalkan', 'dihentikan', 'selesai'], true))
            <label for="psn-alamat" style="margin-top:14px">Simpan alamat halaman ini untuk melihat pesanan Anda lagi</label>
            <div class="cms-psn-simpan"><input type="text" id="psn-alamat" readonly value="{{ route('sewa.lihat', $o->kode) }}"><button type="button" class="cms-tombol" id="psn-salin"><span>Salin</span></button></div>
            <div class="cms-psn-info" role="alert"><b>Jangan bagikan alamat ini ke orang lain.</b> Siapa pun yang membukanya bisa melihat pesanan Anda{{ $bisaBayar ? ', mengirim bukti pembayaran, atau membatalkannya' : '' }}. Simpan untuk Anda sendiri.</div>
        @endif
    </div>
    @if($bisaBayar)
        <section class="cms-form">
            <h2>Pembayaran</h2>
            <div class="cms-psn-bayar">
                <div><span class="cms-redup">Jumlah yang dibayar</span><b class="cms-psn-nominal">{{ BannerOrders::rupiah((int) $o->harga) }}</b>
                    @if($setelan['rekening'] !== '')<div class="cms-psn-rek">{{ $setelan['rekening'] }}</div>@endif
                    @if($wa)<p style="margin:12px 0 0"><a href="{{ $wa }}" target="_blank" rel="noopener">Tanya pengelola lewat WhatsApp</a></p>@endif</div>
                @if($setelan['qris'] !== '')<div><img class="no-lazy" src="{{ url($setelan['qris']) }}" alt="Kode QRIS untuk membayar"></div>@endif
            </div>
        </section>
        <form class="cms-form" method="post" action="{{ route('sewa.bukti', $o->kode) }}" enctype="multipart/form-data" data-sewa novalidate>
            @csrf
            <h2>Kirim bukti pembayaran</h2>
            <div data-isian><label for="psn-bukti">Foto atau tangkapan layar</label><input type="file" id="psn-bukti" name="bukti" accept="image/jpeg,image/png,image/webp" required>@error('bukti')<p class="cms-psn-galat" role="alert">{{ $message }}</p>@enderror</div>
            <div class="cms-kirim"><button type="submit" class="cms-tombol"><span>Kirim bukti</span></button>@error('umum')<p class="cms-psn-galat" role="alert">{{ $message }}</p>@enderror</div>
        </form>
    @endif
    <section class="cms-form">
        <h2>Rincian</h2>
        <dl>
            <dt>Nama iklan</dt><dd>{{ $o->judul }}</dd>
            <dt>Tempat</dt><dd>{{ BannerOrders::namaRuang($o->ruang) }}</dd>
            <dt>Tanggal</dt><dd>{{ BannerOrders::tanggal($o->mulai) }} – {{ BannerOrders::tanggal($o->selesai) }}</dd>
            <dt>Harga</dt><dd>{{ BannerOrders::rupiah((int) $o->harga) }}</dd>
            @if($o->tautan)<dt>Tujuan</dt><dd>{{ $o->tautan }}</dd>@endif
        </dl>
        <img class="cms-psn-lihat no-lazy" src="{{ route('sewa.gambar', $o->kode) }}" alt="Gambar iklan Anda">
    </section>
    @if($keadaan === 'menunggu')
        <details class="cms-psn-baris"><summary>Batalkan pesanan</summary>
            <form method="post" action="{{ route('sewa.batal', $o->kode) }}" data-sewa>@csrf<p>Tempat dan tanggalnya akan dibuka lagi untuk orang lain.</p><div class="cms-kirim" style="margin-top:0"><button type="submit" class="cms-tombol"><span>Ya, batalkan</span></button></div></form>
        </details>
    @endif
</div>
</main>
@include('cms::layouts.sewa.skrip')
<script>
(function () {
    var b = document.getElementById('psn-salin'), i = document.getElementById('psn-alamat');
    if (!b) return;
    b.addEventListener('click', function () {
        i.select();
        var beres = function () { b.firstChild.textContent = 'Tersalin'; };
        if (navigator.clipboard) navigator.clipboard.writeText(i.value).then(beres, function () { document.execCommand('copy'); beres(); }); else { document.execCommand('copy'); beres(); }
    });
})();
</script>
@endsection
