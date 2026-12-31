@extends('cms::backend.layout.app', ['title' => 'Iklan Tenant'])
@section('content')
@include('cms::backend.layout.daftar')
@php
    use Leazycms\Web\Support\PlatformAds;
    $cap = ['tayang' => ['Tayang', 'active'], 'nanti' => ['Terjadwal', 'maintenance'], 'mati' => ['Mati', 'inactive'], 'lewat' => ['Sudah berakhir', 'suspended']];
@endphp
@push('styles')
<style>
    .dft-kepala--iklan { --dft-latar: #dff4ef; --dft-warna: #0f766e; }
    .ikl-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr)); gap: 16px; padding: 16px; }
    .ikl { display: flex; flex-direction: column; min-width: 0; border: 1px solid var(--tnt-garis); border-radius: 12px; overflow: hidden; }
    .ikl-gambar { display: flex; align-items: center; justify-content: center; height: 130px; padding: 10px; background: #f1f5f9; } .ikl-gambar img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 6px; }
    .ikl-isi { flex: 1; padding: 14px 16px; } .ikl-isi h2 { margin: 0; font-size: 16px; font-weight: 700; overflow-wrap: anywhere; } .ikl-isi h2 a { color: inherit; }
    .ikl-atas { display: flex; gap: 10px; align-items: flex-start; justify-content: space-between; margin-bottom: 10px; }
    .ikl-isi dl { display: grid; grid-template-columns: 74px minmax(0, 1fr); gap: 5px 10px; margin: 0; font-size: 13px; } .ikl-isi dt { color: var(--tnt-redup); font-weight: 400; } .ikl-isi dd { margin: 0; overflow-wrap: anywhere; }
    .ikl-kaki { display: flex; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 16px; border-top: 1px solid #eef2f6; }
    .ikl-letak { margin-bottom: 16px; padding: 16px; } .ikl-letak form { display: flex; flex-wrap: wrap; gap: 12px 24px; align-items: flex-end; }
    .ikl-letak .tnt-kolom { margin: 0; } .ikl-letak .tnt-gabung { align-items: center; font-size: 14px; } .ikl-letak .tnt-gabung .tnt-isian { flex: 0 0 76px; }
</style>
@endpush
<div class="tnt pos usr dft" data-tindak="{{ route('banner-tenant.tindak') }}">
    <div class="tnt-atas">
        <div class="pos-kepala dft-kepala dft-kepala--iklan"><i class="fa fa-bullhorn" aria-hidden="true"></i><div><h1>Iklan Tenant</h1><div class="tnt-redup">Banner Anda yang tampil otomatis di website tenant, tanpa mengubah templatenya</div></div></div>
        <div class="tnt-aksi">
            @if(\Leazycms\Web\Support\Adsense::boleh())<a wire:navigate href="{{ route('monetisasi') }}" class="tnt-tombol"><i class="fa fa-money" style="color:#c2570c" aria-hidden="true"></i> Google AdSense</a>@endif
            <a wire:navigate href="{{ route('banner-tenant.create') }}" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-plus" aria-hidden="true"></i> Buat iklan</a>
        </div>
    </div>
    <section class="tnt-kotak ikl-letak">
        <form method="post" data-kirim action="{{ route('banner-tenant.letak') }}">
            @csrf
            <div class="tnt-kolom"><label for="ikl-p">Di tengah tulisan</label><div class="tnt-gabung">setelah paragraf ke- <input type="number" class="tnt-isian" id="ikl-p" name="paragraf" min="1" max="10" value="{{ $letak['paragraf'] }}"></div></div>
            <div class="tnt-kolom"><label for="ikl-k">Di antara daftar</label><div class="tnt-gabung">setelah kartu ke- <input type="number" class="tnt-isian" id="ikl-k" name="kartu" min="1" max="20" value="{{ $letak['kartu'] }}"></div></div>
            <button type="submit" class="tnt-tombol">Simpan letak</button>
        </form>
    </section>
    <div class="tnt-kotak">
        <div id="daftar">
            <nav class="tnt-tab" aria-label="Saring menurut tempat">
                <a data-muat href="{{ route('banner-tenant') }}" class="{{ $posisi === '' ? 'kini' : '' }}">Semua<b>{{ $total }}</b></a>
                @foreach(PlatformAds::POSISI as $k => [$nama, $ket])<a data-muat href="{{ route('banner-tenant', ['posisi' => $k]) }}" class="{{ $posisi === $k ? 'kini' : '' }}" data-toggle="tooltip" data-placement="bottom" title="{{ $ket }}">{{ $nama }}<b>{{ $jumlah[$k] }}</b></a>@endforeach
            </nav>
            @if(!$iklan)
                <div class="tnt-kosong"><i class="fa fa-bullhorn dft-kosong-ikon" aria-hidden="true"></i><p>{{ $posisi === '' ? 'Belum ada iklan. Pasang satu gambar, lalu pilih tempat tampilnya.' : 'Belum ada iklan di tempat ini.' }}</p><a wire:navigate href="{{ route('banner-tenant.create', array_filter(['posisi' => $posisi])) }}" class="tnt-tombol tnt-tombol--utama">Buat iklan</a></div>
            @else
                <div class="ikl-kisi">
                    @foreach($iklan as $a)
                        <article class="ikl" data-baris>
                            <div class="ikl-gambar"><img class="no-lazy" loading="lazy" src="{{ PlatformAds::gambar($a) }}" alt=""></div>
                            <div class="ikl-isi">
                                <div class="ikl-atas"><h2><a wire:navigate href="{{ route('banner-tenant.edit', $a['id']) }}">{{ $a['title'] ?: 'Tanpa nama' }}</a></h2><span class="tnt-cap tnt-cap--{{ $cap[$a['keadaan']][1] }}">{{ $cap[$a['keadaan']][0] }}</span></div>
                                <dl>
                                    <dt>Tempat</dt><dd>{{ collect($a['posisi'])->map(fn ($p) => PlatformAds::POSISI[$p][0])->join(', ') ?: 'Belum dipilih' }}</dd>
                                    <dt>Website</dt><dd>{{ match ($a['untuk']) { 'kategori' => 'Kategori ' . implode(', ', $a['kategori']), 'website' => collect($a['website'])->map(fn ($id) => $website[$id] ?? null)->filter()->join(', ') ?: 'Websitenya sudah dihapus', default => 'Semua website tenant' } }}</dd>
                                    <dt>Jadwal</dt><dd>{{ PlatformAds::jadwal($a) }}</dd>
                                    <dt>Tujuan</dt><dd>{{ $a['link'] ? Str::limit($a['link'], 60) : 'Tidak bisa diklik' }}</dd>
                                </dl>
                            </div>
                            <div class="ikl-kaki">
                                <label class="pos-saklar"><input type="checkbox" data-id="{{ $a['id'] }}" @checked($a['status']) aria-label="Nyalakan iklan {{ $a['title'] }}"><span aria-hidden="true"></span><b>{{ $a['status'] ? 'Nyala' : 'Mati' }}</b></label>
                                <span><a wire:navigate href="{{ route('banner-tenant.edit', $a['id']) }}" class="tnt-tombol tnt-tombol--ikon" title="Ubah" aria-label="Ubah iklan {{ $a['title'] }}"><i class="fa fa-pencil" style="color:#2563eb" aria-hidden="true"></i></a>
                                <button type="button" class="tnt-tombol tnt-tombol--ikon" data-aksi="hapus" data-id="{{ $a['id'] }}" data-tanya="Hapus iklan ini?" data-teks="Iklan langsung hilang dari semua website tenant." title="Hapus" aria-label="Hapus iklan {{ $a['title'] }}"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i></button></span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <p class="tnt-redup mt-3">Bila satu tempat punya beberapa iklan, tampilnya bergantian secara acak. Tenant yang diberi izin Bebas iklan tidak menampilkannya.</p>
</div>
@push('scripts') @include('cms::backend.layout.js') @endpush
@endsection
