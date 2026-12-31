@extends('cms::backend.layout.app', ['title' => 'Pesanan Iklan'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.sewa.gaya')
@php
    use Illuminate\Support\Carbon;
    use Leazycms\Web\Support\BannerOrders;
    $cap = BannerOrders::CAP[$keadaan];
    $bisaDiputus = in_array($o->status, [BannerOrders::MENUNGGU, BannerOrders::DIPERIKSA], true);
    $jalan = in_array($keadaan, ['tayang', 'nanti'], true);
    $waktu = fn ($t) => Carbon::parse($t)->locale('id')->translatedFormat('j M Y, H:i');
    $sapa = 'Halo ' . $o->nama . ', ini tentang pesanan iklan "' . $o->judul . '" di ' . request()->getHost() . '. Status pesanan bisa dilihat di ' . route('sewa.lihat', $o->kode);
@endphp
<div class="tnt pos usr swa">
    <div class="tnt-atas"><div class="pos-kepala swa-kepala"><a wire:navigate href="{{ route('pesanan-banner') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke daftar pesanan" aria-label="Kembali ke daftar pesanan"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa fa-handshake-o" aria-hidden="true"></i><div><h1>{{ $o->judul }}</h1><div class="tnt-redup">Dipesan {{ $waktu($o->created_at) }}</div></div></div></div>
    @if($o->peringatan)<div class="swa-awas"><b>Perlu dicek.</b> {{ $o->peringatan }}</div>@endif
    <div class="swa-dua">
        <div>
            <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-picture-o" style="color:#2563eb" aria-hidden="true"></i> Iklan</h2>
                <div class="swa-bingkai mb-3"><img class="swa-gambar no-lazy" src="{{ route('pesanan-banner.berkas', [$o->id, 'gambar']) }}" alt="Gambar iklan"></div>
                <dl>
                    <dt>Tempat</dt><dd>{{ BannerOrders::namaRuang($o->ruang) }}</dd>
                    <dt>Tanggal</dt><dd>{{ BannerOrders::tanggal($o->mulai) }} – {{ BannerOrders::tanggal($o->selesai) }} ({{ $o->jumlah }} {{ BannerOrders::SATUAN[$o->satuan][0] ?? '' }})</dd>
                    <dt>Tujuan klik</dt><dd>@if($o->tautan)<a href="{{ $o->tautan }}" target="_blank" rel="noopener noreferrer nofollow">{{ $o->tautan }}</a>@else Tidak bisa diklik @endif</dd>
                    <dt>Ukuran gambar</dt><dd>{{ $o->lebar }} × {{ $o->tinggi }} piksel</dd>
                </dl>
            </section>
            <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-file-image-o" style="color:#0f766e" aria-hidden="true"></i> Bukti pembayaran</h2>
                @if($o->bukti)
                    <div class="swa-bingkai"><a href="{{ route('pesanan-banner.berkas', [$o->id, 'bukti']) }}" target="_blank" title="Buka ukuran penuh"><img class="swa-gambar no-lazy" src="{{ route('pesanan-banner.berkas', [$o->id, 'bukti']) }}" alt="Bukti pembayaran"></a></div>
                    <p class="tnt-redup mt-2 mb-0">Cocokkan dengan uang yang benar-benar masuk ke rekening Anda. Gambar bukti bisa dipalsukan.</p>
                @else
                    <p class="tnt-redup m-0">Belum dikirim.@if($keadaan === 'menunggu') Batas bayarnya {{ $waktu($o->batas_bayar) }}.@endif</p>
                @endif
            </section>
        </div>
        <div>
            <section class="tnt-kotak usr-bagian">
                <span class="tnt-cap tnt-cap--{{ $cap[1] }}">{{ $cap[0] }}</span>
                <div class="swa-info d-block mt-2 mb-0"><b class="besar">{{ BannerOrders::rupiah((int) $o->harga) }}</b></div>
                @if($o->catatan)<p class="mt-2 mb-0"><b>Alasan:</b> {{ $o->catatan }}</p>@endif
                @if($bisaDiputus)
                    <form method="post" data-kirim action="{{ route('pesanan-banner.putuskan', $o->id) }}" class="mt-3">@csrf<input type="hidden" name="aksi" value="setujui">
                        <button type="submit" class="tnt-tombol tnt-tombol--utama swa-tombol"><i class="fa fa-check" aria-hidden="true"></i> {{ $o->bukti ? 'Setujui dan tampilkan' : 'Setujui tanpa bukti' }}</button></form>
                @endif
                @if($bisaDiputus || $jalan)
                    <form method="post" data-kirim action="{{ route('pesanan-banner.putuskan', $o->id) }}" class="swa-bagi">@csrf<input type="hidden" name="aksi" value="{{ $jalan ? 'hentikan' : 'tolak' }}">
                        <div class="tnt-kolom"><label for="swa-alasan">{{ $jalan ? 'Alasan dihentikan' : 'Alasan ditolak' }}</label><textarea class="tnt-isian" id="swa-alasan" name="alasan" rows="3" maxlength="300" placeholder="Pengiklan bisa membacanya"></textarea></div>
                        <button type="submit" class="tnt-tombol swa-tombol" style="color:#b42318"><i class="fa fa-ban" aria-hidden="true"></i> {{ $jalan ? 'Hentikan iklan' : 'Tolak pesanan' }}</button></form>
                @else
                    <form method="post" data-kirim action="{{ route('pesanan-banner.putuskan', $o->id) }}" class="swa-bagi">@csrf<input type="hidden" name="aksi" value="hapus"><button type="submit" hidden></button>
                        <button type="button" class="tnt-tombol swa-tombol" data-yakin="Hapus pesanan ini?" data-teks="Data pengiklan dan bukti pembayarannya ikut terhapus dan tidak bisa dikembalikan." data-ya="Ya, hapus" style="color:#b42318"><i class="fa fa-trash" aria-hidden="true"></i> Hapus pesanan</button></form>
                @endif
            </section>
            @if($maju)
                @php $tawar = 'Halo ' . $o->nama . ', tempat iklan yang Anda pesan di ' . request()->getHost() . ' kosong lebih awal. Apakah iklan "' . $o->judul . '" boleh tampil mulai ' . BannerOrders::tanggal($maju) . '? Jumlah harinya tetap sama.'; @endphp
                <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-fast-forward" style="color:#0f766e" aria-hidden="true"></i> Bisa tampil lebih awal</h2>
                    <p class="tnt-redup">Tempat ini kosong mulai {{ BannerOrders::tanggal($maju) }}. Tanyakan dulu ke pengiklan, karena mungkin tanggalnya sengaja dipilih. Jumlah harinya tetap sama.</p>
                    <a href="{{ whatsapp_url($o->whatsapp) }}?text={{ rawurlencode($tawar) }}" target="_blank" rel="noopener noreferrer" class="tnt-tombol swa-tombol mb-2"><i class="fa fa-whatsapp" style="color:#15803d" aria-hidden="true"></i> Tanyakan lewat WhatsApp</a>
                    <form method="post" data-kirim action="{{ route('pesanan-banner.putuskan', $o->id) }}" class="m-0">@csrf<input type="hidden" name="aksi" value="majukan"><input type="hidden" name="ke" value="{{ $maju }}"><button type="submit" hidden></button>
                        <button type="button" class="tnt-tombol tnt-tombol--utama swa-tombol" data-yakin="Majukan jadwal ke {{ BannerOrders::tanggal($maju) }}?" data-teks="Pastikan pengiklan sudah setuju. Tanggal lamanya dibuka untuk orang lain." data-ya="Ya, majukan"><i class="fa fa-fast-forward" aria-hidden="true"></i> Majukan jadwal</button></form>
                </section>
            @endif
            <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-user" style="color:#7c3aed" aria-hidden="true"></i> Pengiklan</h2>
                <dl><dt>Nama</dt><dd>{{ $o->nama }}</dd><dt>WhatsApp</dt><dd>+{{ $o->whatsapp }}</dd></dl>
                <a href="{{ whatsapp_url($o->whatsapp) }}?text={{ rawurlencode($sapa) }}" target="_blank" rel="noopener noreferrer" class="tnt-tombol swa-tombol mt-3"><i class="fa fa-whatsapp" style="color:#15803d" aria-hidden="true"></i> Kabari lewat WhatsApp</a>
            </section>
        </div>
    </div>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    <script>
        $(function () {
            $('.swa [data-yakin]').off('click').on('click', function () {
                var form = this.form;
                konfirmasi({ title: this.dataset.yakin, text: this.dataset.teks, type: 'warning', confirmButtonText: this.dataset.ya }, function (ya) { if (ya) form.requestSubmit(form.querySelector('[type=submit]')); });
            });
        });
    </script>
@endpush
@endsection
