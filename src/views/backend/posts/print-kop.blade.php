{{-- Kepala surat cetakan. Data dari Identitas Website. --}}
@php
    $nama = get_option('nama_organisasi') ?: (get_option('site_title') ?: config('app.name'));
    $logo = !get_option('logo_organisasi') && get_option('logo_source') === 'buatan' ? web_logo() : media(get_option('logo_organisasi') ?: get_option('logo'))->url();
    $kontak = implode('  |  ', array_filter([trim((string) get_option('alamat')), get_option('telepon') ? 'Telp. ' . trim((string) get_option('telepon')) : null]));
@endphp
<table class="kop"><tr>
    @if($logo)<td class="logo"><img src="{{ $logo }}" class="no-lazy" alt=""></td>@endif
    <td><div class="nama">{{ $nama }}</div>@if($kontak)<div class="kontak">{{ $kontak }}</div>@endif</td>
</tr></table>
<div class="garis"></div>
