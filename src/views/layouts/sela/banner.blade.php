{{-- Satu banner platform di website tenant. Gayanya ditulis di sini supaya sama di semua template. --}}
@php
    $luar = match ($posisi) {
        'widget_calendar' => 'margin:12px 0 0;padding-top:10px;border-top:1px solid var(--cal-border,#e2e8f0)',
        'in_feed', 'sebelum_footer' => 'margin:0 auto',
        default => 'margin:24px auto',
    };
@endphp
<div class="cms-sela {{ $kelas }}" style="{{ $luar }};max-width:100%;text-align:center;text-indent:0;clear:both">
<{{ $a['link'] ? 'a' : 'span' }} @if($a['link']) href="{{ $a['link'] }}" target="_blank" rel="noopener noreferrer nofollow sponsored" @endif style="position:relative;display:inline-block;max-width:100%;line-height:0;text-decoration:none;border:0">
<img class="no-lazy" src="{{ $gambar }}" alt="{{ $a['title'] ?: 'Iklan' }}" loading="lazy" decoding="async" @if($a['lebar'] && $a['tinggi']) width="{{ $a['lebar'] }}" height="{{ $a['tinggi'] }}" @endif style="display:block;max-width:100%;height:auto;margin:0 auto;border-radius:8px">
<span style="position:absolute;top:6px;right:6px;padding:4px 7px;border-radius:4px;background:rgba(15,23,42,.72);color:#fff;font:600 11px/1 system-ui,-apple-system,sans-serif;pointer-events:none">Iklan</span>
</{{ $a['link'] ? 'a' : 'span' }}>
</div>
