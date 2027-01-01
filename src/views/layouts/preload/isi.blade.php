{{-- Isi satu animasi pembuka. $efek, $ikon, $logo, $nama. --}}
@php
    $butir = fn (int $n) => implode('', array_map(fn ($i) => '<i style="--n:' . $i . '"></i>', range(0, $n - 1)));
    $jumlah = ['pulse_logo' => 2, 'top_bar' => 1, 'dual_ring' => 2, 'dots_wave' => 5, 'line_shimmer' => 1, 'orbit' => 2, 'air' => 2, 'buku' => 3, 'batang' => 7, 'kotak' => 9][$efek] ?? 0;
@endphp
<div class="pl-{{ $efek }} {{ in_array($efek, ['ketik', 'huruf_ombak'], true) ? 'pl-kata' : '' }}" aria-hidden="true">
@if(in_array($efek, ['ketik', 'huruf_ombak'], true))
@foreach(mb_str_split($nama) as $n => $h)<span style="--n:{{ $n }}">{!! $h === ' ' ? '&nbsp;' : e($h) !!}</span>@endforeach
@elseif($efek === 'logo_isi')
<img class="no-lazy" src="{{ $logo }}" alt="" data-logo="tetap"><img class="no-lazy" src="{{ $logo }}" alt="" data-logo="tetap">
@elseif($efek === 'tirai')
<i></i><i></i><img class="no-lazy" src="{{ $logo }}" alt="" data-logo="tetap">
@elseif($efek === 'glass_card')
<b><i></i><img class="no-lazy pl-tengah" src="{{ $ikon }}" alt="" onerror="this.remove()"></b>
@elseif($efek === 'persen')
<b data-angka>10</b><i></i>
@elseif($efek === 'tak_hingga')
@php $jalur = 'M60 30C48 12 38 6 27 6a24 24 0 0 0 0 48c11 0 21-6 33-24S82 6 93 6a24 24 0 0 1 0 48c-11 0-21-6-33-24Z'; @endphp
<svg viewBox="0 0 120 60"><path d="{{ $jalur }}"/><path d="{{ $jalur }}" pathLength="100"/></svg>
@else
{!! $jumlah ? $butir($jumlah) : '' !!}
@if(in_array($efek, ['circular', 'pulse_logo', 'dual_ring', 'orbit'], true))<img class="no-lazy pl-tengah" src="{{ $ikon }}" alt="" onerror="this.remove()">@elseif($efek === 'line_shimmer')<img class="no-lazy" src="{{ $ikon }}" alt="" onerror="this.remove()" style="order:-1">@endif
@endif
</div>
