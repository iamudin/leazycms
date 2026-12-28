@extends('cms::backend.layout.app', ['title' => \Leazycms\Web\Support\OptionField::namaMenu(_us($slug))])
@section('content')
@include('cms::backend.users.bersama')
@include('cms::backend.posts.style')
@include('cms::backend.setting.gaya')
@php
    $utama = _us($slug) === \Leazycms\Web\Support\OptionField::utama();
    $judul = \Leazycms\Web\Support\OptionField::namaMenu(_us($slug));
    $kelompok = \Leazycms\Web\Support\OptionField::kelompok($data);
    $rupa = ['#2563eb', '#15803d', '#c2410c', '#7c3aed', '#be185d', '#0f766e', '#a16207', '#0369a1'];
    $adaEditor = collect($kelompok)->contains(fn ($g) => collect($g['isi'])->contains('jenis', 'rich-text'));
    // Isian yang butuh ruang memakai satu baris penuh
    $panjang = fn ($f) => $f['jenis'] === 'text' && is_string($v = get_option($f['kunci']) ?: $f['bawaan']) && mb_strlen($v) > 26;
    $lebar = fn ($f) => in_array($f['jenis'], ['textarea', 'rich-text', 'array', 'toggle'], true) || preg_match('/embed|alamat|visi|misi/', $f['kunci']) || $panjang($f);
@endphp
@push('styles')
@if($adaEditor)<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">@endif
<style>
    .ops .set-kepala > i { background: #e3f4f1 !important; color: #0f766e !important; }
    .set.ops .tnt-atur.satu { grid-template-columns: minmax(0, 1fr); }
    .ops .opsi-lebar { grid-column: 1 / -1; min-width: 0; }
    .opsi-dua { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap: 8px; }
    .opsi-rupiah { display: flex; } .opsi-rupiah span { flex: none; padding: 9px 13px; border: 1px solid #cbd5e1; border-right: 0; border-radius: 8px 0 0 8px; background: #f8fafc; color: #475569; font-weight: 600; }
    .opsi-rupiah .tnt-isian { flex: 1; min-width: 0; border-radius: 0 8px 8px 0; }
    .opsi-berkas { display: inline-flex; gap: 8px; align-items: center; min-width: 0; font-weight: 600; overflow-wrap: anywhere; }
    .opsi-tabel { border: 1px solid var(--tnt-garis); border-radius: 12px; overflow: hidden; }
    .opsi-baris { display: grid; grid-template-columns: repeat(var(--kolom), minmax(0, 1fr)) 40px; gap: 10px; align-items: center; padding: 10px 12px; border-top: 1px solid #eef2f6; }
    .opsi-baris label { margin: 0; min-width: 0; } .opsi-baris label span { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .opsi-judul { border-top: 0; background: #f8fafc; color: #475569; font-size: 13px; font-weight: 600; }
    .ops .note-editor.note-frame { border: 1px solid #cbd5e1; border-radius: 10px; overflow: hidden; } .ops .note-toolbar { background: #f8fafc; }
    @media (max-width: 767px) {
        .opsi-judul { display: none; }
        .opsi-baris { grid-template-columns: minmax(0, 1fr); gap: 8px; padding: 14px; } [data-opsi-isi] .opsi-baris:first-child { border-top: 0; }
        .opsi-baris label span { position: static; display: block; width: auto; height: auto; margin-bottom: 4px; clip-path: none; font-size: 13px; font-weight: 600; }
        .opsi-baris [data-opsi-hapus] { justify-self: end; }
    }
</style>
@endpush
<div class="tnt pos usr set ops">
    <div class="tnt-atas">
        <div class="pos-kepala set-kepala"><i class="fa {{ $utama ? 'fa-desktop' : 'fa-list-alt' }}" aria-hidden="true"></i><div><h1>{{ $judul }}</h1><div class="tnt-redup">Tulisan, foto, dan pilihan yang tampil di website{{ $utama ? ' · ' . str($slug)->headline() : '' }}</div></div></div>
        <a href="{{ url('/') }}" target="_blank" rel="noopener" class="tnt-tombol"><i class="fa fa-external-link" style="color:#2563eb" aria-hidden="true"></i> Lihat website</a>
    </div>
    @include('cms::backend.layout.error')
    <form action="{{ url()->current() }}" method="post" enctype="multipart/form-data" id="form-opsi" class="tnt-atur {{ count($kelompok) < 2 ? 'satu' : '' }}">
        @csrf
        @if(count($kelompok) > 1)
        <nav class="tnt-nav" aria-label="Bagian {{ $judul }}">
            @foreach($kelompok as $k => $g)<button type="button" data-bagian="{{ $k }}" class="{{ $loop->first ? 'kini' : '' }}"><i class="fa {{ $g['lambang'] }}" style="color:{{ $rupa[$loop->index % 8] }}" aria-hidden="true"></i>{{ $g['nama'] }}</button>@endforeach
        </nav>
        @endif
        <div class="tnt-kotak">
            @foreach($kelompok as $k => $g)
                <section class="tnt-bagian {{ $loop->first ? 'kini' : '' }}" id="set-{{ $k }}">
                    <h2 @if(!$g['bantuan']) style="margin-bottom:20px" @endif>{{ $g['nama'] }}</h2>
                    @if($g['bantuan'])<p class="tnt-redup">{{ $g['bantuan'] }}</p>@endif
                    <div class="tnt-dua">@foreach($g['isi'] as $f)<div class="{{ $lebar($f) ? 'opsi-lebar' : '' }}">@include('cms::backend.option.isian')</div>@endforeach</div>
                </section>
            @endforeach
            <div class="tnt-simpan"><span class="set-belum" hidden><i class="fa fa-circle" style="font-size:9px" aria-hidden="true"></i> Ada perubahan yang belum disimpan</span><button type="submit" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> Simpan</button></div>
        </div>
    </form>
</div>
@push('scripts')
    @include('cms::backend.layout.js')
    @include('cms::backend.layout.sorot')
    @include('cms::backend.layout.formulir')
    @if($adaEditor)<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>@endif
    <script>
        $(function () {
            var form = document.getElementById('form-opsi');
            var alat = LzFormulir(form, { tersimpan: function () { if (form.querySelector('.set-gambar')) alat.segarkan(); } });
            if (!alat) return;

            /* Tabel yang barisnya bisa ditambah dan dihapus */
            var nomor = Date.now();
            form.addEventListener('click', function (e) {
                var tambah = e.target.closest('[data-opsi-tambah]'), hapus = e.target.closest('[data-opsi-hapus]');
                if (!tambah && !hapus) return;
                var isi = e.target.closest('[data-opsi-daftar]').querySelector('[data-opsi-isi]');
                if (tambah) {
                    isi.insertAdjacentHTML('beforeend', tambah.parentElement.querySelector('template').innerHTML.replace(/__N__/g, ++nomor));
                    isi.lastElementChild.querySelector('input').focus();
                } else if (isi.children.length > 1) {
                    hapus.closest('.opsi-baris').remove();
                } else {
                    isi.querySelectorAll('input').forEach(function (i) { i.value = ''; });
                }
                form.dispatchEvent(new Event('change'));
            });

            /* Nomor telepon: angka saja, diawali 0 atau 62 */
            form.querySelectorAll('input[type=tel]').forEach(function (i) {
                var periksa = function () { i.setCustomValidity(!i.value || /^(0|62)\d{8,14}$/.test(i.value.replace(/\D/g, '')) ? '' : 'Nomor diawali 0 atau 62. Contoh: 081234567890'); };
                i.addEventListener('input', periksa);
                i.addEventListener('change', function () { i.value = i.value.replace(/\D/g, '').replace(/^8/, '08'); periksa(); });
                periksa();
            });
            form.querySelectorAll('input[type=url]').forEach(function (i) {
                i.addEventListener('change', function () { var v = i.value.trim(); if (v && !/^https?:\/\//i.test(v)) i.value = 'https:/' + '/' + v; });
            });
            form.querySelectorAll('[data-opsi-rupiah]').forEach(function (i) {
                i.addEventListener('input', function () { i.value = i.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.'); });
            });
            /* Warna yang belum dipilih tetap kosong supaya mengikuti bawaan template */
            form.querySelectorAll('[data-opsi-warna]').forEach(function (w) {
                var pilih = w.children[0], teks = w.children[1];
                pilih.addEventListener('input', function () { teks.value = pilih.value; });
                teks.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(teks.value)) pilih.value = teks.value; });
            });

            if (form.querySelector('.custom_summernote')) (function pasang(coba) {
                if (!$.fn.summernote) return coba < 100 && setTimeout(function () { pasang(coba + 1); }, 100);
                $(form).find('.custom_summernote').summernote({
                    height: 220, disableDragAndDrop: true, callbacks: { onChange: function () { form.dispatchEvent(new Event('change')); } },
                    toolbar: [['style', ['bold', 'italic', 'underline', 'clear']], ['font', ['strikethrough']], ['para', ['paragraph', 'ul', 'ol']]]
                });
            })(0);
        });
    </script>
@endpush
@endsection
