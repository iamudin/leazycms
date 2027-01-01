@extends('cms::backend.layout.app', ['title' => 'Tema'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    $alamat = fn (string $status) => route('theme.index', array_filter(['status' => $status, 'cari' => $saring['cari'], 'kategori' => $saring['kategori']], fn ($v) => $v !== ''));
    $tab = [
        '' => ['Semua', 'fa-th-large', '#7c3aed', 'Semua tema yang terdaftar', $jumlah['']],
        'active' => ['Aktif', 'fa-check-circle', '#15803d', 'Bisa dipilih saat membuat atau mengelola tenant', $jumlah['active']],
        'inactive' => ['Nonaktif', 'fa-pause-circle', '#b45309', 'Tidak ditawarkan lagi. Tenant yang sudah memakainya tetap jalan', $jumlah['inactive']],
    ];
    $web = fn ($url) => preg_match('#^(https?://|/(?!/))#i', (string) $url) ? $url : null;
@endphp
@push('styles')
<style>
    .dft-kepala--tema { --dft-latar: #f1ebfe; --dft-warna: #7c3aed; }
    .tma-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 16px; padding: 4px 16px 18px; }
    .tma { display: flex; flex-direction: column; overflow: hidden; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .tma:hover { border-color: #94a3b8; box-shadow: 0 8px 22px rgba(15, 23, 42, .08); } .tma.dipilih { border-color: var(--tnt-utama); }
    .tma-gambar { position: relative; aspect-ratio: 16 / 10; overflow: hidden; background: #f1ebfe; } .tma-gambar img { width: 100%; height: 100%; object-fit: cover; object-position: top; transition: transform .25s; } .tma:hover .tma-gambar img { transform: scale(1.03); }
    .tma-kosong { display: flex; align-items: center; justify-content: center; height: 100%; color: #7c3aed; font-size: 38px; opacity: .55; }
    .tma.mati .tma-gambar img { filter: grayscale(.8); opacity: .7; }
    .tma-gambar .dft-pilih { position: absolute; top: 12px; left: 12px; z-index: 1; width: 20px; height: 20px; }
    .tma-gambar .tnt-cap { position: absolute; top: 10px; right: 10px; z-index: 1; }
    .tma-isi { display: flex; flex: 1; flex-direction: column; gap: 10px; padding: 14px 16px 16px; }
    .tma h2 { margin: 0; font-size: 16px; font-weight: 700; overflow-wrap: anywhere; } .tma h2 a { color: inherit; }
    .tma-ket { display: flex; flex-wrap: wrap; gap: 4px 14px; color: var(--tnt-redup); font-size: 13px; } .tma-ket i { margin-right: 4px; } .tma-ket .perlu { color: #b42318; }
    .tma p { flex: 1; margin: 0; overflow-wrap: anywhere; }
    .tma footer { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; } .tma footer .pos-saklar { margin-right: auto; }
    .tma .pos-saklar b { display: inline; }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('theme.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--tema"><i class="fa fa-paint-brush" aria-hidden="true"></i><div><h1>Tema</h1><div class="tnt-redup">Tampilan yang bisa dipilih untuk website tenant</div></div></div>
        <div class="tnt-aksi">@if(Route::has('wb.categories'))<a wire:navigate href="{{ route('wb.categories') }}" class="tnt-tombol"><i class="fa fa-tags" aria-hidden="true"></i> Kategori</a>@endif<a wire:navigate href="{{ route('theme.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah tema</a></div>
    </div>
    @include('cms::backend.layout.error')
    <div class="tnt-kotak">
        <form class="tnt-saring pos-saring" data-saring method="get" action="{{ route('theme.index') }}">
            <div class="cari"><i class="fa fa-search" aria-hidden="true"></i><input type="search" name="cari" value="{{ $saring['cari'] }}" class="tnt-isian" placeholder="Cari nama, folder, atau keterangan" aria-label="Cari tema" autocomplete="off"></div>
            <select name="kategori" class="tnt-isian" aria-label="Kategori"><option value="">Semua kategori</option>@foreach($kategori as $nama => $n)<option value="{{ $nama }}" @selected($saring['kategori'] === $nama)>{{ $nama }} ({{ $n }})</option>@endforeach</select>
        </form>
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut status">
                @foreach($tab as $kunci => [$nama, $ikon, $warna, $maksud, $n])<a data-muat href="{{ $alamat($kunci) }}" class="{{ $saring['status'] === $kunci ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $maksud }}"><i class="fa {{ $ikon }}" style="color:{{ $warna }}" aria-hidden="true"></i>{{ $nama }}<b>{{ $n }}</b></a>@endforeach
            </nav>
            <p class="pos-maksud tnt-redup">{{ $tab[$saring['status']][3] }}.</p>
            @if($tema->isEmpty())
                <div class="tnt-kosong"><i class="fa fa-paint-brush dft-kosong-ikon" aria-hidden="true"></i>
                    @if($saring['cari'] !== '' || $saring['kategori'] !== '')<p>Tidak ada tema yang cocok.</p><a data-muat data-bersihkan href="{{ route('theme.index') }}" class="tnt-tombol">Hapus saringan</a>
                    @elseif($saring['status'] !== '')<p class="m-0">{{ $saring['status'] === 'active' ? 'Belum ada tema yang aktif.' : 'Tidak ada tema yang dinonaktifkan.' }}</p>
                    @else<p>Belum ada tema. Ambil dari GitHub, atau daftarkan folder template yang sudah ada di server.</p><a wire:navigate href="{{ route('theme.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Tambah tema</a>@endif
                </div>
            @else
                <label class="dft-semua" style="padding-top:12px"><input type="checkbox" class="dft-pilih" data-pilih-semua> Pilih semua</label>
                <div class="dft-massal" role="region" aria-label="Tindakan untuk yang dipilih"><b></b>
                    <button type="button" class="tnt-tombol" data-aksi="publish" data-untuk="inactive" data-alasan="Semua yang dipilih sudah aktif"><i class="fa fa-check-circle" style="color:#15803d" aria-hidden="true"></i> Aktifkan</button>
                    <button type="button" class="tnt-tombol" data-aksi="draft" data-untuk="active" data-alasan="Semua yang dipilih sudah nonaktif"><i class="fa fa-pause-circle" style="color:#b45309" aria-hidden="true"></i> Nonaktifkan</button>
                    <button type="button" class="tnt-tombol" data-aksi="hapus" data-untuk="bebas" data-alasan="Semua yang dipilih masih dipakai website" data-tanya="Hapus :n tema?" data-teks="Tema yang masih dipakai website dilewati. Berkas yang berasal dari GitHub dipindahkan ke cadangan di server."><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Hapus</button>
                </div>
                <div class="tma-kisi">
                @foreach($tema as $t)
                    @php
                        $aktif = $t->status === 'active';
                        $situs = $pakai->get($t->path, []);
                        $ada = is_dir(\Leazycms\Web\Support\TemplateInstaller::path($t->path));
                        $manual = $ada && \Leazycms\Web\Support\TemplateInstaller::isManual($t->path);
                        $berkas = \Leazycms\Web\Support\TemplateInstaller::image($t->path);
                        $gambar = $web($t->preview) ?: ($berkas ? route('appearance.preview_image', ['folder' => $t->path, 'v' => filemtime($berkas)]) : null);
                    @endphp
                    <article class="tma {{ $aktif ? '' : 'mati' }}" data-baris>
                        <div class="tma-gambar">
                            <input type="checkbox" class="dft-pilih" value="{{ $t->id }}" data-keadaan="{{ $aktif ? 'active' : 'inactive' }} {{ $situs ? '' : 'bebas' }}" aria-label="Pilih {{ $t->name }}">
                            <span class="tnt-cap tnt-cap--maintenance">{{ $t->kategori }}</span>
                            @if($gambar)<img src="{{ $gambar }}" alt="Tampilan {{ $t->name }}" loading="lazy" onerror="this.outerHTML='<span class=tma-kosong><i class=\'fa fa-picture-o\'></i></span>'">@else<span class="tma-kosong"><i class="fa fa-picture-o" aria-hidden="true"></i></span>@endif
                        </div>
                        <div class="tma-isi">
                            <h2><a wire:navigate href="{{ route('theme.edit', $t->id) }}">{{ $t->name ?: $t->path }}</a></h2>
                            <div class="tma-ket">
                                <span title="Nama folder template"><i class="fa fa-folder-o" aria-hidden="true"></i>{{ $t->path }}</span>
                                <span @if($situs) data-toggle="tooltip" title="{{ Str::limit(implode(', ', $situs), 180) }}" @endif><i class="fa fa-globe" aria-hidden="true"></i>{{ $situs ? 'Dipakai ' . count($situs) . ' website' : 'Belum dipakai' }}</span>
                                @if(!$ada)<span class="perlu"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i>Folder tidak ada di server</span>@endif
                            </div>
                            <p class="tnt-redup">{{ Str::limit($t->description ?: 'Belum ada keterangan.', 120) }}</p>
                            <footer>
                                <label class="pos-saklar" title="{{ $aktif ? 'Matikan supaya tidak ditawarkan ke tenant' : 'Nyalakan supaya bisa dipilih untuk tenant' }}"><input type="checkbox" data-id="{{ $t->id }}" @checked($aktif) aria-label="Aktifkan {{ $t->name }}"><span></span><b>{{ $aktif ? 'Aktif' : 'Nonaktif' }}</b></label>
                                @if($web($t->demo_url))<a href="{{ $t->demo_url }}" target="_blank" rel="noopener noreferrer" class="tnt-tombol tnt-tombol--ikon" data-toggle="tooltip" title="Buka demo" aria-label="Buka demo {{ $t->name }}"><i class="fa fa-external-link" style="color:#2563eb" aria-hidden="true"></i></a>@endif
                                @if($t->git && !$manual)<button type="button" class="tnt-tombol tnt-tombol--ikon" data-perbarui="{{ route('theme.update_git', $t->id) }}" data-nama="{{ $t->name }}" data-pakai="{{ count($situs) }}" data-toggle="tooltip" data-trigger="hover" title="{{ $ada ? 'Ambil versi terbaru dari GitHub' : 'Unduh berkasnya dari GitHub' }}" aria-label="Perbarui {{ $t->name }}"><i class="fa fa-refresh" style="color:#0f766e" aria-hidden="true"></i></button>@endif
                                <a wire:navigate href="{{ route('theme.edit', $t->id) }}" class="tnt-tombol tnt-tombol--ikon" data-toggle="tooltip" title="Ubah" aria-label="Ubah {{ $t->name }}"><i class="fa fa-pencil" style="color:#b45309" aria-hidden="true"></i></a>
                                <span class="d-inline-block" data-toggle="tooltip" title="{{ $situs ? 'Masih dipakai website, jadi tidak bisa dihapus' : 'Hapus' }}"><button type="button" class="tnt-tombol tnt-tombol--ikon" data-aksi="hapus" data-id="{{ $t->id }}" data-tanya="Hapus tema {{ $t->name }}?" data-teks="{{ $t->git && !$manual && $ada ? 'Folder templatenya dipindahkan ke cadangan di server.' : 'Hanya dihapus dari daftar ini. Folder di server tidak disentuh.' }}" aria-label="Hapus {{ $t->name }}" @disabled((bool) $situs) @if($situs) style="opacity:.45;pointer-events:none" @endif><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i></button></span>
                            </footer>
                        </div>
                    </article>
                @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var akar = document.querySelector('.dft');
    if (!akar || akar.dataset.siapTema) return;
    akar.dataset.siapTema = '1';
    $(akar).on('click', '[data-perbarui]', function () {
        var b = this, n = +b.dataset.pakai;
        konfirmasi({ title: 'Perbarui ' + b.dataset.nama + '?', text: 'Berkasnya diganti dengan versi terbaru dari GitHub.' + (n ? ' ' + n + ' website yang memakainya langsung ikut berubah.' : '') + ' Perubahan yang dibuat langsung di server hilang dari template, tetapi versi lamanya disimpan di cadangan.', type: 'warning', showCancelButton: true, confirmButtonText: 'Ya, perbarui', cancelButtonText: 'Batal' }, function (ya) {
            if (!ya) return;
            var i = b.querySelector('i');
            b.disabled = true;
            i.classList.add('fa-spin');
            akar.kirim(b.dataset.perbarui).done(function (r) { notif($('<i>').text(r.message).html(), 'success'); akar.muat(); }).fail(akar.gagal).always(function () { b.disabled = false; i.classList.remove('fa-spin'); });
        });
    });
});
</script>
@push('scripts')
    @include('cms::backend.layout.js')
@endpush
@endsection
