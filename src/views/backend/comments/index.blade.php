@extends('cms::backend.layout.app', ['title' => 'Komentar'])
@section('content')
@include('cms::backend.layout.daftar')
@include('cms::backend.comments.gaya')
@php
    $alamat = fn (string $status) => route('comments', array_filter(['status' => $status, 'cari' => $saring['cari'], 'website' => $saring['website']], fn ($v) => $v !== ''));
    $sampah = $saring['status'] === 'sampah';
    $jenis = (new \Leazycms\Web\Models\Post())->getMorphClass();
    $tab = [
        '' => ['Semua', 'fa-comments', '#475569', 'Semua komentar pengunjung, kecuali yang di Sampah', $jumlah->get('publish', 0) + $jumlah->get('draft', 0)],
        'draft' => ['Menunggu', 'fa-clock-o', '#b45309', 'Belum tampil di website. Periksa dulu, lalu tampilkan', $jumlah->get('draft', 0)],
        'publish' => ['Tampil', 'fa-check-circle', '#15803d', 'Sudah terlihat oleh pengunjung', $jumlah->get('publish', 0)],
        'sampah' => ['Sampah', 'fa-trash', '#b42318', 'Komentar yang dihapus. Masih bisa dipulihkan', $jumlah->get('sampah', 0)],
    ];
@endphp
@push('styles')
<style>
    .dft-kepala--komentar { --dft-latar: #e6f6f4; --dft-warna: #0f766e; }
    .kmt-tempat { margin-bottom: 16px; padding: 16px; }
    .kmt-tempat h2 { margin: 0 0 12px; font-size: 15px; font-weight: 700; }
    .kmt-tempat [role=radiogroup] { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .kmt-tempat .tnt-pilih { margin: 0; }
    .kmt-tempat .kmt-baru { margin-top: 18px; }
    .kmt-tempat .kmt-baru [role=radiogroup] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (max-width: 767px) { .kmt-tempat [role=radiogroup], .kmt-tempat .kmt-baru [role=radiogroup] { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('comments.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--komentar"><i class="fa fa-comments" aria-hidden="true"></i><div><h1>Komentar</h1><div class="tnt-redup">Periksa, balas, dan atur komentar pengunjung</div></div></div>
    </div>
    @if($tempat && \Leazycms\Web\Support\TenantReview::kunci() === 'terbuka')
        @php $nama = $tulisan ? collect($tulisan)->join(', ', ' dan ') : ''; @endphp
        <form class="tnt-kotak kmt-tempat" action="{{ route('comments.tempat') }}" data-tempat="{{ $tempat }}">
            <h2 id="kmt-tempat">Pengunjung boleh berkomentar di{{ $website ? ' ' . tenant()->domain : '' }}</h2>
            <div role="radiogroup" aria-labelledby="kmt-tempat">
                @foreach([
                    'tidak' => ['Tidak ada', 'Kolom komentar tidak ditampilkan'],
                    'pilihan' => ['Tulisan yang saya pilih', 'Nyalakan "Izinkan Komentar" saat menulis'],
                    'semua' => ['Semua tulisan', $nama ? 'Semua isi menu ' . $nama : 'Template ini belum punya menu tulisan seperti Berita'],
                ] as $kunci => [$judul, $ket])
                    <label class="tnt-pilih"><input type="radio" name="tempat" value="{{ $kunci }}" @checked($tempat === $kunci) @disabled($kunci === 'semua' && !$nama && $tempat !== 'semua')><span><b>{{ $judul }}</b><span class="tnt-redup">{{ $ket }}</span></span></label>
                @endforeach
            </div>
            <div class="kmt-baru" data-baru="{{ $baru }}" @if($tempat === 'tidak') hidden @endif>
                <h2 id="kmt-baru">Komentar yang baru masuk</h2>
                <div role="radiogroup" aria-labelledby="kmt-baru">
                    @foreach([
                        'periksa' => ['Saya periksa dulu', 'Baru terlihat setelah Anda menekan Tampilkan'],
                        'tampil' => ['Langsung tampil', 'Kecuali yang memuat tautan, data tambahan, atau lampiran'],
                    ] as $kunci => [$judul, $ket])
                        <label class="tnt-pilih"><input type="radio" name="baru" value="{{ $kunci }}" @checked($baru === $kunci)><span><b>{{ $judul }}</b><span class="tnt-redup">{{ $ket }}</span></span></label>
                    @endforeach
                </div>
            </div>
        </form>
    @endif
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('comments') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari nama, email, atau isi komentar" aria-label="Cari komentar" autocomplete="off"></div>
            @if($website)
                <select name="website" class="tnt-isian" aria-label="Website"><option value="">Semua website</option>@foreach($website as $id => $domain)<option value="{{ $id }}" @selected($saring['website'] === (string) $id)>{{ $domain }}</option>@endforeach</select>
            @endif
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])
                    <a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>
                @endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($komentar->isEmpty())
                <div class="tnt-kosong"><i class="fa {{ $tab[$saring['status']][1] }} dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '' || $saring['website'] !== '')<p>Tidak ada komentar yang cocok.</p><a data-muat data-bersihkan href="{{ route('comments') }}" class="tnt-tombol">Hapus saringan</a>
                    @else<p>{{ ['' => 'Belum ada komentar.', 'draft' => 'Tidak ada komentar yang menunggu diperiksa.', 'publish' => 'Belum ada komentar yang tampil.', 'sampah' => 'Sampah kosong.'][$saring['status']] }}</p>@endif
                </div>
            @else
                <label class="dft-semua" style="padding-top:12px"><input type="checkbox" class="dft-pilih" data-pilih-semua> Pilih semua di halaman ini</label>
                <div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih"><b></b>
                    @if($sampah)
                        <button type="button" class="tnt-tombol" data-aksi="pulihkan"><i class="fa fa-undo" aria-hidden="true"></i> Pulihkan</button>
                        <button type="button" class="tnt-tombol kmt-hapus" data-aksi="buang" data-tanya="Hapus permanen :n komentar?" data-teks="Balasannya ikut terhapus dan tidak bisa dikembalikan."><i class="fa fa-trash" aria-hidden="true"></i> Hapus permanen</button>
                    @else
                        <button type="button" class="tnt-tombol" data-aksi="publish" data-untuk="draft" data-alasan="Semua yang dipilih sudah tampil"><i class="fa fa-eye kmt-tampil" aria-hidden="true"></i> Tampilkan</button>
                        <button type="button" class="tnt-tombol" data-aksi="draft" data-untuk="publish" data-alasan="Semua yang dipilih sudah disembunyikan"><i class="fa fa-eye-slash" aria-hidden="true"></i> Sembunyikan</button>
                        <button type="button" class="tnt-tombol kmt-hapus" data-aksi="hapus" data-tanya="Pindahkan :n komentar ke Sampah?" data-teks="Balasannya ikut dipindahkan. Masih bisa dipulihkan dari tab Sampah."><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>
                    @endif
                </div>
                @foreach($komentar as $k)
                    @include('cms::backend.comments.baris', ['post' => $k->commentable_type === $jenis ? $konten->get($k->commentable_id) : null])
                @endforeach
                @if($komentar->hasPages())<div class="tnt-kaki"><span class="tnt-redup">{{ $komentar->firstItem() }}–{{ $komentar->lastItem() }} dari {{ $komentar->total() }}</span>{{ $komentar->onEachSide(1)->links('pagination::bootstrap-4') }}</div>@endif
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft');
    if (!akar || akar.dataset.siapKomentar) return;
    akar.dataset.siapKomentar = '1';
    var buka = function (baris, ya) {
        var f = baris.querySelector('.kmt-tulis');
        f.hidden = !ya;
        baris.querySelector('[data-balas]').setAttribute('aria-expanded', ya);
        if (ya) f.elements.content.focus();
    };
    // Pilihan langsung tersimpan; bila gagal, tandanya kembali ke pilihan sebelumnya
    $(akar).on('change', '.kmt-tempat input', function () {
        var f = this.form, nama = this.name, pilih = this.value, bagian = f.querySelector('.kmt-baru'), simpan = nama === 'baru' ? bagian : f, isi = {};
        isi[nama] = pilih;
        akar.kirim(f.action, isi).done(function (r) {
            simpan.dataset[nama] = pilih;
            if (nama === 'tempat') bagian.hidden = pilih === 'tidak';
            notif(r.message, 'success');
        }).fail(function (x) { f.querySelector('[name=' + nama + '][value="' + simpan.dataset[nama] + '"]').checked = true; akar.gagal(x); });
    });
    $(akar).on('click', '[data-balas]', function () { var b = this.closest('.kmt'); buka(b, b.querySelector('.kmt-tulis').hidden); });
    $(akar).on('click', '[data-batal]', function () { buka(this.closest('.kmt'), false); });
    $(akar).on('submit', '.kmt-tulis', function (e) {
        e.preventDefault();
        var f = this, t = f.querySelector('[type=submit]');
        if (t.disabled) return;
        t.disabled = true;
        akar.kirim(f.action, { content: f.elements.content.value }).done(function (r) { notif(r.message, 'success'); akar.muat(); }).fail(akar.gagal).always(function () { t.disabled = false; });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
