@extends('cms::backend.layout.app', ['title' => $iklan ? 'Ubah Iklan' : 'Buat Iklan'])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@php
    use Leazycms\Web\Support\PlatformAds;
    use Leazycms\Web\Support\SiteCategory;
    $a = $iklan ?? ['title' => '', 'link' => '', 'posisi' => array_filter([request()->query('posisi')], 'is_string') ?: ['in_article'], 'status' => 1, 'mulai' => null, 'selesai' => null, 'untuk' => 'semua', 'kategori' => [], 'website' => []];
    /* Baris gambaran halaman: g = garis teks, k = kartu, i = iklan, f = footer, h = kalender */
    $gambaran = ['in_article' => 'ggigg', 'bawah_tulisan' => 'ggggi', 'in_feed' => 'kik', 'sebelum_footer' => 'kgif', 'widget_calendar' => 'hi'];
@endphp
@push('styles')
<style>
    .ikl-kepala > i { background: #dff4ef !important; color: #0f766e !important; }
    .ikl-atur { display: grid; grid-template-columns: minmax(0, 1fr) clamp(280px, 27vw, 380px); gap: 16px; align-items: start; }
    .ikl-atur .usr-bagian h2 i { margin-right: 6px; }
    .ikl-bingkai { padding: 14px; border: 1px dashed #cbd5e1; border-radius: 10px; background: #f8fafc; } .ikl-bingkai .global-file-wrapper { margin: 0 !important; }
    .ikl-bingkai .media-preview-wrapper img { max-width: 100%; max-height: 180px; border-radius: 6px; }
    .ikl-bingkai .media-preview-wrapper a { display: block; margin-top: 8px; }
    .ikl-tempat .tnt-pilih { align-items: center; } .ikl-tempat .tnt-pilih > span:last-child { min-width: 0; }
    .ikl-peta { flex: none; display: grid; gap: 3px; align-content: center; width: 54px; height: 62px; padding: 6px; border: 1px solid #dbe2ea; border-radius: 6px; background: #fff; }
    .ikl-peta i { display: block; border-radius: 2px; background: #dbe2ea; } .ikl-peta .g { height: 4px; } .ikl-peta .f { height: 8px; background: #94a3b8; } .ikl-peta .h { height: 26px; }
    .ikl-peta .k { height: 14px; background: linear-gradient(90deg, #dbe2ea 0 30%, transparent 30% 35%, #dbe2ea 35% 65%, transparent 65% 70%, #dbe2ea 70%); } .ikl-peta .i { height: 11px; background: #0f766e; }
    .ikl-daftar { max-height: 280px; overflow: auto; } .ikl [hidden] { display: none !important; }
    .ikl .tnt-simpan { border: 1px solid var(--tnt-garis); border-radius: 12px; }
    @media (max-width: 991px) { .ikl-atur { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush
<div class="tnt pos usr ikl">
    <div class="tnt-atas"><div class="pos-kepala ikl-kepala"><a wire:navigate href="{{ route('banner-tenant') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke daftar iklan" aria-label="Kembali ke daftar iklan"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa fa-bullhorn" aria-hidden="true"></i><div><h1>{{ $iklan ? 'Ubah Iklan' : 'Buat Iklan' }}</h1><div class="tnt-redup">Tampil otomatis di website tenant</div></div></div></div>
    <form method="post" data-kirim id="ikl-form" action="{{ $iklan ? route('banner-tenant.update', $iklan['id']) : route('banner-tenant.store') }}" enctype="multipart/form-data">
        @csrf
        @if($iklan) @method('PUT') @endif
        <div class="ikl-atur">
            <div>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-picture-o" style="color:#2563eb" aria-hidden="true"></i> Iklan</h2>
                    <div class="tnt-kolom"><label for="ikl-nama">Nama iklan</label><input class="tnt-isian" id="ikl-nama" name="title" maxlength="100" value="{{ $a['title'] }}" placeholder="Contoh: Promo Paket Pro" autocomplete="off"></div>
                    <div class="tnt-kolom"><span class="tnt-label">Gambar</span><div class="ikl-bingkai">
                        @if($iklan)<div class="media-preview-wrapper"><img class="no-lazy" src="{{ PlatformAds::gambar($iklan) }}" alt=""><a href="#" class="btn-remove-media tnt-redup" data-field="image"><i class="fa fa-refresh" aria-hidden="true"></i> Ganti gambar</a></div>@endif
                        <div class="media-input-wrapper" @if($iklan) style="display:none" @endif><input type="file" class="compress-image" name="image" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Gambar iklan" @if($iklan) disabled @endif></div>
                    </div><p class="tnt-redup" id="ikl-ukuran"></p></div>
                    <div class="tnt-kolom mb-0"><label for="ikl-link">Tujuan saat diklik <span class="tnt-redup">(boleh kosong)</span></label><input type="url" class="tnt-isian" id="ikl-link" name="link" maxlength="500" value="{{ $a['link'] }}" placeholder="https://contoh.id/promo" autocomplete="off"></div>
                </section>
                <section class="tnt-kotak usr-bagian ikl-tempat">
                    <h2><i class="fa fa-map-marker" style="color:#0f766e" aria-hidden="true"></i> Tempat tampil</h2>
                    <div class="tnt-kolom mb-0"><div class="tnt-pilihan tnt-pilihan--dua">
                        @foreach(PlatformAds::POSISI as $k => [$nama, $ket, $ukuran])
                            <label class="tnt-pilih"><input type="checkbox" name="posisi[]" value="{{ $k }}" data-ukuran="{{ $ukuran }}" @checked(in_array($k, $a['posisi'], true))><span class="ikl-peta" aria-hidden="true">@foreach(str_split($gambaran[$k]) as $g)<i class="{{ $g }}"></i>@endforeach</span><span><b>{{ $nama }}</b><span class="tnt-redup">{{ $ket }}</span></span></label>
                        @endforeach
                    </div></div>
                </section>
            </div>
            <div>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-calendar" style="color:#7c3aed" aria-hidden="true"></i> Penayangan</h2>
                    <div class="tnt-kolom"><div class="tnt-izin"><label class="tnt-pilih"><input type="checkbox" name="status" value="1" @checked($a['status'])><span><b>Nyalakan iklan</b><span class="tnt-redup">Matikan untuk menyimpannya dulu</span></span></label></div></div>
                    <div class="tnt-dua">
                        <div class="tnt-kolom mb-0"><label for="ikl-mulai">Mulai</label><input type="date" class="tnt-isian" id="ikl-mulai" name="mulai" value="{{ $a['mulai'] }}"></div>
                        <div class="tnt-kolom mb-0"><label for="ikl-selesai">Selesai</label><input type="date" class="tnt-isian" id="ikl-selesai" name="selesai" value="{{ $a['selesai'] }}"></div>
                    </div>
                    <p class="tnt-redup mt-2 mb-0">Kosongkan bila tanpa batas waktu.</p>
                </section>
                <section class="tnt-kotak usr-bagian">
                    <h2><i class="fa fa-globe" style="color:#c2570c" aria-hidden="true"></i> Website tujuan</h2>
                    <div class="tnt-kolom"><div class="tnt-izin">
                        @foreach(['semua' => 'Semua website tenant', 'kategori' => 'Kategori tertentu', 'website' => 'Website tertentu'] as $k => $nama)<label class="tnt-pilih"><input type="radio" name="untuk" value="{{ $k }}" @checked($a['untuk'] === $k)><span><b>{{ $nama }}</b></span></label>@endforeach
                    </div></div>
                    <div class="tnt-kolom" data-untuk="kategori" hidden><span class="tnt-label">Kategori</span><div class="tnt-izin ikl-daftar">
                        @foreach(array_keys(SiteCategory::all()) as $k)<label class="tnt-pilih"><input type="checkbox" name="kategori[]" value="{{ $k }}" @checked(in_array($k, $a['kategori'], true))><span><b>{{ $k }}</b></span></label>@endforeach
                    </div></div>
                    <div class="tnt-kolom" data-untuk="website" hidden><label for="ikl-cari">Website</label><input type="search" class="tnt-isian mb-2" id="ikl-cari" placeholder="Cari nama atau domain" autocomplete="off"><div class="tnt-izin ikl-daftar">
                        @foreach($website as $w)<label class="tnt-pilih"><input type="checkbox" name="website[]" value="{{ $w->id }}" @checked(in_array((int) $w->id, $a['website'], true))><span><b>{{ $w->name }}</b><span class="tnt-redup">{{ $w->domain }}</span></span></label>@endforeach
                    </div></div>
                </section>
            </div>
        </div>
        <div class="tnt-simpan"><a wire:navigate href="{{ route('banner-tenant') }}" class="tnt-tombol">Batal</a><button type="submit" class="tnt-tombol tnt-tombol--utama"><i class="fa fa-check" aria-hidden="true"></i> Simpan iklan</button></div>
    </form>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    <script>
        $(function () {
            var form = document.getElementById('ikl-form');
            if (!form || form.dataset.siap) return;
            form.dataset.siap = '1';
            function atur() {
                var untuk = form.querySelector('[name=untuk]:checked').value, ukuran = [];
                form.querySelectorAll('[data-untuk]').forEach(function (k) { k.hidden = k.dataset.untuk !== untuk; });
                form.querySelectorAll('[data-ukuran]:checked').forEach(function (p) { if (ukuran.indexOf(p.dataset.ukuran) < 0) ukuran.push(p.dataset.ukuran); });
                document.getElementById('ikl-ukuran').textContent = ukuran.length ? 'Ukuran yang pas: ' + ukuran.join(', atau ') + ' piksel. Gambar mengecil sendiri di HP.' : '';
            }
            form.addEventListener('change', atur);
            document.getElementById('ikl-cari').addEventListener('input', function () {
                var cari = this.value.trim().toLowerCase();
                form.querySelectorAll('[data-untuk=website] .tnt-pilih').forEach(function (b) { b.hidden = b.textContent.toLowerCase().indexOf(cari) < 0 && !b.querySelector('input').checked; });
            });
            atur();
        });
    </script>
@endpush
@endsection
