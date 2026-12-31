@extends('cms::backend.layout.app', ['title' => 'Harga & Pembayaran Iklan'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.setting.gaya')
@include('cms::backend.sewa.gaya')
@php
    use Leazycms\Web\Support\BannerOrders;
    $angka = fn (int $n) => $n ? number_format($n, 0, ',', '.') : '';
@endphp
<div class="tnt pos usr swa">
    <div class="tnt-atas"><div class="pos-kepala swa-kepala"><a wire:navigate href="{{ route('pesanan-banner') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke daftar pesanan" aria-label="Kembali ke daftar pesanan"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa fa-sliders" aria-hidden="true"></i><div><h1>Harga & Pembayaran</h1><div class="tnt-redup">Tempat iklan yang dijual dan ke mana pengiklan membayar</div></div></div></div>
    <form method="post" data-kirim id="swa-form" action="{{ route('pesanan-banner.simpan') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="swa-dua">
            <div>
                <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-tags" style="color:#b4480b" aria-hidden="true"></i> Harga</h2>
                    <p class="tnt-redup">Kosongkan yang tidak dijual. Satu tempat hanya untuk satu pengiklan pada tanggal yang sama.</p>
                    @foreach($ruang as $k => [$nama, $ket, $ukuran])
                        <div class="swa-harga"><div><b>{{ $nama }}</b><span class="tnt-redup">{{ $ket }}</span></div>
                            @foreach(BannerOrders::SATUAN as $sat => [$satuan, $hari])<div><label for="h-{{ $k }}-{{ $sat }}">Per {{ $satuan }} (Rp)</label><input type="text" inputmode="numeric" class="tnt-isian" id="h-{{ $k }}-{{ $sat }}" name="harga[{{ $k }}][{{ $sat }}]" maxlength="13" value="{{ $angka($s['harga'][$k][$sat]) }}" autocomplete="off" data-uang></div>@endforeach</div>
                    @endforeach
                </section>
                <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-file-text-o" style="color:#7c3aed" aria-hidden="true"></i> Ketentuan</h2>
                    <div class="tnt-kolom mb-0"><label for="swa-ketentuan">Yang harus disetujui pengiklan <span class="tnt-redup">(boleh kosong)</span></label><textarea class="tnt-isian" id="swa-ketentuan" name="ketentuan" rows="6" maxlength="3000" placeholder="Contoh: Tidak menerima iklan judi, rokok, dan pinjaman tanpa izin. Uang kembali penuh bila pesanan ditolak.">{{ $s['ketentuan'] }}</textarea></div>
                </section>
            </div>
            <div>
                <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-power-off" style="color:#15803d" aria-hidden="true"></i> Pemesanan</h2>
                    <div class="tnt-kolom mb-0">
                        @include('cms::backend.setting.saklar', ['nama' => 'aktif', 'label' => 'Terima pesanan', 'bantuan' => 'Halaman pemesanan bisa dibuka pengunjung', 'aktif' => $s['aktif'], 'nilai' => '1', 'terkunci' => !$siap])
                        @include('cms::backend.setting.saklar', ['nama' => 'tautan', 'label' => 'Tampilkan tautan', 'bantuan' => 'Tulisan kecil "Pasang Iklan" di bagian bawah website', 'aktif' => $s['tautan'], 'nilai' => '1', 'terkunci' => false])
                    </div>
                    @if(!$siap)<p class="swa-awas mt-3 mb-0">Belum bisa dinyalakan sebelum pembaruan database dijalankan.</p>@endif
                </section>
                <section class="tnt-kotak usr-bagian"><h2><i class="fa fa-credit-card" style="color:#2563eb" aria-hidden="true"></i> Pembayaran</h2>
                    <p class="tnt-redup">Uangnya langsung masuk ke rekening Anda. Isi salah satu atau keduanya.</p>
                    <div class="tnt-kolom"><label for="swa-rekening">Rekening atau dompet digital</label><textarea class="tnt-isian" id="swa-rekening" name="rekening" rows="3" maxlength="500" placeholder="Nama bank, nomor rekening, dan nama pemiliknya">{{ $s['rekening'] }}</textarea></div>
                    <div class="tnt-kolom"><span class="tnt-label">Gambar QRIS</span><div class="swa-bingkai">
                        @if($s['qris'])<div class="media-preview-wrapper"><img class="no-lazy" src="{{ url($s['qris']) }}" alt="QRIS yang dipakai"><a href="#" class="btn-remove-media tnt-redup" data-field="qris"><i class="fa fa-refresh" aria-hidden="true"></i> Ganti atau hapus</a></div>@endif
                        <div class="media-input-wrapper" @if($s['qris']) style="display:none" @endif><input type="file" class="compress-image" name="qris" accept="image/png,image/jpeg,image/webp" aria-label="Gambar QRIS" @if($s['qris']) disabled @endif></div>
                    </div></div>
                    <div class="tnt-kolom mb-0"><label for="swa-wa">WhatsApp untuk pengiklan bertanya <span class="tnt-redup">(boleh kosong)</span></label><input type="tel" class="tnt-isian" id="swa-wa" name="whatsapp" maxlength="25" value="{{ $s['whatsapp'] }}" placeholder="081234567890" autocomplete="off"></div>
                </section>
            </div>
        </div>
        <input type="hidden" name="qris_hapus" value="0">
        <div class="tnt-simpan"><a wire:navigate href="{{ route('pesanan-banner') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
    </form>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    <script>
        $(function () {
            var form = document.getElementById('swa-form');
            if (!form || form.dataset.siap) return;
            form.dataset.siap = '1';
            form.addEventListener('input', function (e) {
                if (!e.target.hasAttribute('data-uang')) return;
                var n = e.target.value.replace(/\D/g, '');
                e.target.value = n ? Number(n).toLocaleString('id-ID') : '';
            });
            // Gambar dilepas tanpa memilih pengganti berarti QRIS tidak dipakai lagi
            $(form).on('click', '.btn-remove-media', function () { form.elements.qris_hapus.value = '1'; });
        });
    </script>
@endpush
@endsection
