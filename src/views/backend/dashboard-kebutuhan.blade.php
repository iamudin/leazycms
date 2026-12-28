{{-- Himbauan data yang dibutuhkan template, dari add_requirement(). $butuh = TemplateNeeds::periksa(). --}}
@if($butuh['kurang'])
@php $tema = str(basename((string) template()))->headline(); $sudah = $butuh['jumlah'] - count($butuh['kurang']); @endphp
@push('styles')
<style>
    .dsb-butuh summary { display: flex; gap: 12px 16px; align-items: center; padding: 16px 20px; border-radius: 12px; cursor: pointer; list-style: none; }
    .dsb-butuh summary::-webkit-details-marker { display: none; }
    .dsb-butuh summary:focus-visible { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .dsb-butuh summary > .dsb-nama { flex: 1; }
    .dsb-butuh summary h2 { margin: 0; font-size: 16px; font-weight: 700; }
    .dsb-butuh .maju { flex: none; width: 150px; } .dsb-butuh .maju .tnt-meter { margin: 4px 0 0; }
    .dsb-butuh .lipat { flex: none; color: var(--tnt-redup); transition: transform .15s; }
    .dsb-butuh[open] .lipat { transform: rotate(180deg); }
    .dsb-butuh ul { margin: 0; padding: 0 20px 8px; list-style: none; }
    .dsb-butuh li { display: flex; gap: 8px 16px; align-items: center; padding: 12px 0; border-top: 1px solid var(--tnt-garis); }
    .dsb-butuh li > div { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    .dsb-butuh li b { display: block; }
    .dsb-butuh li .tnt-tombol { flex: none; min-width: 122px; }
    @media (prefers-reduced-motion: reduce) { .dsb-butuh .lipat { transition: none; } }
    @media (max-width: 575px) { .dsb-butuh li { flex-wrap: wrap; } .dsb-butuh li > div { flex-basis: 100%; } .dsb-butuh .maju { width: auto; } .dsb-butuh .maju .tnt-meter { display: none; } .dsb-butuh summary { padding: 14px; } .dsb-butuh ul { padding: 0 14px 6px; } }
</style>
@endpush
<details class="tnt-kotak dsb-butuh dsb-w6" data-kebutuhan open>
    <summary>
        <div class="dsb-nama"><i class="fa fa-lightbulb-o" aria-hidden="true"></i><div><h2>Lengkapi website Anda</h2><span class="tnt-redup">Ada {{ count($butuh['kurang']) }} hal yang perlu diisi supaya template {{ $tema }} tampil lengkap.</span></div></div>
        <div class="maju tnt-redup">{{ $sudah }} dari {{ $butuh['jumlah'] }}<span class="dsb-lihat"> sudah terisi</span><div class="tnt-meter"><span style="width:{{ round($sudah / $butuh['jumlah'] * 100) }}%"></span></div></div>
        <i class="fa fa-chevron-down lipat" aria-hidden="true"></i>
    </summary>
    <ul>
        @foreach($butuh['kurang'] as $b)
            <li>
                <div><b>{{ $b['nama'] }}</b><span class="tnt-redup">{{ $b['manfaat'] }}@if($b['kini']) {{ $b['kini'] }}.@endif</span></div>
                @if($b['url'])<a wire:navigate href="{{ $b['url'] }}" class="tnt-tombol" aria-label="{{ $b['tombol'] }}: {{ $b['nama'] }}">{{ $b['tombol'] }}</a>@endif
            </li>
        @endforeach
    </ul>
</details>
<script>
    /* Yang sudah pernah dilipat tetap terlipat di browser ini */
    (function () {
        var k = document.querySelector('[data-kebutuhan]'), nama = 'dsb-butuh-lipat';
        if (!k) return;
        try { if (localStorage.getItem(nama) === '1') k.open = false; } catch (e) {}
        k.addEventListener('toggle', function () { try { k.open ? localStorage.removeItem(nama) : localStorage.setItem(nama, '1'); } catch (e) {} });
    })();
</script>
@endif
