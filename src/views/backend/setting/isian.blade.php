{{-- Satu isian teks. $nama, $label, dan bila perlu $bantuan, $contoh, $jenis, $akhiran, $awal, $lambang, $tinta, $baris, $wajib, $min (0 = bebas). --}}
@php $jenis = $jenis ?? 'text'; $nilai = $awal ?? get_option($nama); @endphp
<div class="tnt-kolom">
    <label for="set-{{ $nama }}">@if(!empty($lambang))<i class="{{ $lambang }}" style="width:20px;color:{{ $tinta ?? '#64748b' }}" aria-hidden="true"></i>@endif{{ $label }}</label>
    @if($jenis === 'panjang')
        <textarea class="tnt-isian" id="set-{{ $nama }}" name="{{ $nama }}" rows="{{ $baris ?? 3 }}" @if(!empty($wajib)) required @endif placeholder="{{ $contoh ?? '' }}" @if(!empty($hitung)) data-hitung="{{ $hitung }}" @endif>{{ $nilai }}</textarea>
    @elseif($jenis === 'warna')
        <div class="tnt-gabung"><input type="color" class="set-warna" id="set-{{ $nama }}" name="{{ $nama }}" value="{{ $nilai ?: '#ffffff' }}"><output class="tnt-redup" style="align-self:center">{{ $nilai ?: '#ffffff' }}</output></div>
    @elseif($jenis === 'rahasia')
        <div class="tnt-gabung" data-sandi><input type="password" class="tnt-isian" id="set-{{ $nama }}" name="{{ $nama }}" value="{{ $nilai }}" placeholder="{{ $contoh ?? '' }}" autocomplete="new-password"><button type="button" class="tnt-tombol tnt-tombol--ikon" data-lihat aria-label="Tampilkan"><i class="fa fa-eye" aria-hidden="true"></i></button></div>
    @else
        <div class="{{ !empty($akhiran) ? 'set-akhiran' : '' }}"><input type="{{ $jenis }}" @if($jenis === 'number') @if($min ?? 1) min="{{ $min ?? 1 }}" @else step="any" @endif inputmode="numeric" @endif class="tnt-isian" id="set-{{ $nama }}" name="{{ $nama }}" value="{{ $nilai }}" placeholder="{{ $contoh ?? '' }}" @if(!empty($wajib)) required @endif @if(!empty($hitung)) data-hitung="{{ $hitung }}" @endif>@if(!empty($akhiran))<span>{{ $akhiran }}</span>@endif</div>
    @endif
    @if(!empty($bantuan))<p class="tnt-redup">{{ $bantuan }}</p>@endif
</div>
