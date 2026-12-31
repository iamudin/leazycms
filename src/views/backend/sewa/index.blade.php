@extends('cms::backend.layout.app', ['title' => 'Pesanan Iklan'])
@section('content')
@include('cms::backend.layout.daftar')
@include('cms::backend.sewa.gaya')
@php
    use Leazycms\Web\Support\BannerOrders;
    $cap = BannerOrders::CAP;
@endphp
<div class="tnt pos usr dft swa">
    <div class="tnt-atas">
        <div class="pos-kepala swa-kepala"><i class="fa fa-handshake-o" aria-hidden="true"></i><div><h1>Pesanan Iklan</h1><div class="tnt-redup">Pengunjung memesan ruang iklan dan membayar langsung kepada Anda</div></div></div>
        <div class="tnt-aksi"><a wire:navigate href="{{ route('pesanan-banner.pengaturan') }}" class="tnt-tombol"><i class="fa fa-sliders" style="color:#6d28d9" aria-hidden="true"></i> Harga & pembayaran</a></div>
    </div>
    @if(!$siap)
        <div class="tnt-kotak"><div class="tnt-kosong"><i class="fa fa-database dft-kosong-ikon" aria-hidden="true"></i><p class="m-0">Fitur ini belum bisa dipakai sebelum pembaruan database dijalankan.</p></div></div>
    @else
        <div class="swa-info">
            <div class="tnt-kotak">
                @if($terbuka)
                    <b>Halaman pemesanan terbuka</b><span class="tnt-redup">Bagikan alamat ini, atau pasang di menu website.</span>
                    <div class="swa-alamat"><input type="text" class="tnt-isian" readonly value="{{ url('pasang-banner') }}" aria-label="Alamat halaman pemesanan"><button type="button" class="tnt-tombol" data-salin="{{ url('pasang-banner') }}"><i class="fa fa-copy" style="color:#2563eb" aria-hidden="true"></i> Salin</button><a href="{{ url('pasang-banner') }}" target="_blank" rel="noopener" class="tnt-tombol"><i class="fa fa-external-link" aria-hidden="true"></i> Buka</a></div>
                @else
                    <b>Halaman pemesanan masih tertutup</b><span class="tnt-redup">{{ BannerOrders::kurang($setelan) ?? 'Nyalakan di Harga & pembayaran bila sudah siap menerima pesanan.' }}</span>
                    <div class="swa-alamat"><a wire:navigate href="{{ route('pesanan-banner.pengaturan') }}" class="tnt-tombol tnt-tombol--utama">Atur sekarang</a></div>
                @endif
            </div>
            <div class="tnt-kotak"><span class="tnt-redup">Disetujui bulan ini</span><b class="besar">{{ BannerOrders::rupiah($pendapatan) }}</b></div>
        </div>
        <div class="tnt-kotak"><div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($daftarTab as $k => $nama)<a data-muat href="{{ route('pesanan-banner', ['tab' => $k]) }}" class="{{ $tab === $k ? 'kini' : '' }}">{{ $nama }}<b>{{ $jumlah[$k] }}</b></a>@endforeach
            </nav>
            @if($pesanan->isEmpty())
                <div class="tnt-kosong"><i class="fa fa-handshake-o dft-kosong-ikon" aria-hidden="true"></i><p class="m-0">{{ $tab === 'periksa' ? 'Tidak ada pesanan yang perlu diperiksa.' : 'Belum ada pesanan di sini.' }}</p></div>
            @else
                <table class="tnt-tabel">
                    <thead><tr><th>Iklan</th><th>Tempat</th><th>Tanggal</th><th>Harga</th><th>Status</th><th><span class="sr-only">Aksi</span></th></tr></thead>
                    <tbody>
                        @foreach($pesanan as $o)
                            @php $k = BannerOrders::keadaan($o); @endphp
                            <tr data-baris>
                                <td><div class="swa-orang"><img class="no-lazy" loading="lazy" src="{{ route('pesanan-banner.berkas', [$o->id, 'gambar']) }}" alt=""><div><a wire:navigate href="{{ route('pesanan-banner.lihat', $o->id) }}">{{ $o->judul }}</a><div class="tnt-redup">{{ $o->nama }}</div></div></div></td>
                                <td data-label="Tempat"><div>{{ BannerOrders::namaRuang($o->ruang) }}</div></td>
                                <td data-label="Tanggal"><div>{{ BannerOrders::tanggal($o->mulai) }} – {{ BannerOrders::tanggal($o->selesai) }}</div></td>
                                <td data-label="Harga"><div class="pos-angka">{{ BannerOrders::rupiah((int) $o->harga) }}</div></td>
                                <td data-label="Status"><div><span class="tnt-cap tnt-cap--{{ $cap[$k][1] }}">{{ $cap[$k][0] }}</span>@if(BannerOrders::bisaMaju($o))<div class="tnt-redup">Bisa dimajukan</div>@endif</div></td>
                                <td class="aksi"><div class="tnt-aksi"><a wire:navigate href="{{ route('pesanan-banner.lihat', $o->id) }}" class="tnt-tombol">{{ $k === 'diperiksa' ? 'Periksa' : 'Lihat' }}</a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($pesanan->hasPages())<div class="tnt-kaki">{{ $pesanan->links() }}</div>@endif
            @endif
        </div></div>
    @endif
</div>
@push('scripts') @include('cms::backend.layout.js') @endpush
@endsection
