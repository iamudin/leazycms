{{-- CSS animasi pembuka. $pakai = daftar efek yang dipakai; website hanya memuat satu. Warna dari Preloader::gaya(). --}}
@php
    $ada = fn (...$e) => (bool) array_intersect($e, $pakai);
@endphp
<style>
.pl-layar { --m: 10; display: flex; align-items: center; justify-content: center; overflow: hidden; background: var(--l); color: var(--t); }
.pl-layar > div { position: relative; flex: none; }
.pl-layar img { display: block; max-width: none; margin: 0; border: 0; border-radius: 0; object-fit: contain; animation: none; }
.pl-layar .pl-tengah { position: absolute; inset: 0; width: 42%; height: 42%; margin: auto; }
.pl-layar .pl-kata { font: 700 30px/1.2 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; letter-spacing: -.01em; white-space: nowrap; }
#page-preloader { position: fixed; inset: 0; z-index: 999999; transition: opacity .5s ease, visibility .5s; animation: pl-aman .5s 7s forwards; }
#page-preloader.pl-selesai { opacity: 0; visibility: hidden; pointer-events: none; }
@@keyframes pl-aman { to { opacity: 0; visibility: hidden; } }
@@keyframes pl-putar { to { transform: rotate(360deg); } }
@if($ada('circular'))
.pl-circular { width: 76px; height: 76px; border-radius: 50%; background: radial-gradient(circle closest-side, var(--l) 80%, transparent 82%), conic-gradient(var(--w) calc(var(--m) * 3.6deg), rgba(var(--r), .16) 0); }
@endif
@if($ada('pulse_logo'))
.pl-pulse_logo { width: 90px; height: 90px; }
.pl-pulse_logo i { position: absolute; inset: 0; border: 2px solid var(--w); border-radius: 50%; opacity: 0; animation: pl-denyut 1.8s ease-out infinite; } .pl-pulse_logo i + i { animation-delay: .6s; }
.pl-layar .pl-pulse_logo img { width: 50%; height: 50%; animation: pl-napas 1.6s ease-in-out infinite; }
@@keyframes pl-denyut { from { transform: scale(.4); opacity: .9; } to { transform: scale(1.3); opacity: 0; } }
@@keyframes pl-napas { 50% { transform: scale(1.15); } }
@endif
@if($ada('top_bar'))
#page-preloader.pl-atas { background: none; pointer-events: none; }
.pl-layar > .pl-top_bar { position: absolute; top: 0; left: 0; width: 100%; height: 4px; background: rgba(var(--r), .14); }
.pl-top_bar i { display: block; width: calc(var(--m) * 1%); height: 100%; background: linear-gradient(90deg, var(--w), #38bdf8, var(--w)) 0 0 / 200% 100%; box-shadow: 0 0 12px var(--w); transition: width .3s ease-out; animation: pl-alir 2s linear infinite; }
@@keyframes pl-alir { from { background-position: 100% 0; } to { background-position: -100% 0; } }
@endif
@if($ada('dual_ring'))
.pl-dual_ring { width: 76px; height: 76px; }
.pl-dual_ring i { position: absolute; inset: 0; border: 3px solid transparent; border-block-color: var(--w); border-radius: 50%; animation: pl-putar 1.4s cubic-bezier(.68, -.55, .27, 1.55) infinite; }
.pl-dual_ring i + i { inset: 11px; border-color: transparent; border-inline-color: rgba(var(--r), .6); animation: pl-putar 1s linear infinite reverse; }
.pl-layar .pl-dual_ring img { width: 34%; height: 34%; }
@endif
@if($ada('dots_wave'))
.pl-dots_wave { display: flex; gap: 9px; }
.pl-dots_wave i { width: 13px; height: 13px; border-radius: 50%; background: var(--w); animation: pl-lompat 1.1s ease-in-out infinite; animation-delay: calc(var(--n) * .12s); }
@@keyframes pl-lompat { 0%, 60%, 100% { transform: none; opacity: .4; } 30% { transform: translateY(-18px); opacity: 1; } }
@endif
@if($ada('cube_morph'))
.pl-cube_morph { width: 50px; height: 50px; border-radius: 12px; background: linear-gradient(135deg, var(--w), rgba(var(--r), .6)); box-shadow: 0 8px 24px rgba(var(--r), .3); animation: pl-kubus 1.6s ease-in-out infinite; }
@@keyframes pl-kubus { 0% { transform: perspective(140px); } 50% { transform: perspective(140px) rotateX(-180deg); border-radius: 50%; } 100% { transform: perspective(140px) rotateX(-180deg) rotateY(-180deg); } }
@endif
@if($ada('line_shimmer'))
.pl-line_shimmer { display: grid; gap: 14px; justify-items: center; }
.pl-layar .pl-line_shimmer img { width: 46px; height: 46px; animation: pl-apung 2s ease-in-out infinite; }
.pl-line_shimmer i { position: relative; width: 130px; height: 3px; overflow: hidden; border-radius: 4px; background: rgba(var(--r), .15); }
.pl-line_shimmer i::after { content: ""; position: absolute; inset: 0 auto 0 0; width: 45%; background: linear-gradient(90deg, transparent, var(--w), transparent); animation: pl-kilau 1.4s ease-in-out infinite; }
@@keyframes pl-apung { 50% { transform: translateY(-5px); } }
@@keyframes pl-kilau { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
@endif
@if($ada('glass_card'))
.pl-glass_card { padding: 20px; border: 1px solid rgba(var(--r), .14); border-radius: 22px; background: color-mix(in srgb, var(--l) 92%, var(--w)); box-shadow: 0 20px 40px rgba(0, 0, 0, .12); }
.pl-glass_card b { position: relative; display: block; width: 58px; height: 58px; }
.pl-glass_card i { position: absolute; inset: 0; border: 3px solid rgba(var(--r), .16); border-top-color: var(--w); border-radius: 50%; animation: pl-putar .9s linear infinite; }
@endif
@if($ada('minimal_spinner'))
.pl-minimal_spinner { width: 52px; height: 52px; border: 3px solid rgba(var(--r), .16); border-color: var(--w) var(--w) rgba(var(--r), .16) rgba(var(--r), .16); border-radius: 50%; animation: pl-putar .8s cubic-bezier(.5, .1, .4, .9) infinite; }
@endif
@if($ada('logo_isi'))
.pl-layar .pl-logo_isi img { width: auto; max-width: min(70vw, 300px); height: 76px; }
.pl-layar .pl-logo_isi img:first-child { filter: grayscale(1); opacity: .22; }
.pl-layar .pl-logo_isi img + img { position: absolute; inset: 0; clip-path: inset(0 calc(100% - var(--m) * 1%) 0 0); transition: clip-path .35s ease-out; }
@endif
@if($ada('tirai'))
.pl-layar > .pl-tirai { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; }
.pl-tirai i { position: absolute; top: 0; bottom: 0; left: 0; width: 50.2%; background: linear-gradient(90deg, rgba(var(--r), .14), rgba(var(--r), .03)) , var(--l); transition: transform .75s cubic-bezier(.77, 0, .18, 1); } .pl-tirai i + i { left: auto; right: 0; transform: scaleX(-1); }
.pl-layar .pl-tirai img { position: relative; width: auto; max-width: min(70vw, 300px); height: 76px; transition: opacity .3s, transform .3s; animation: pl-muncul .5s ease-out; }
#page-preloader.pl-buka, .pl-coba.pl-buka { background: none; }
.pl-selesai .pl-tirai i { transform: translateX(-101%); } .pl-selesai .pl-tirai i + i { transform: translateX(101%) scaleX(-1); } .pl-selesai .pl-tirai img { opacity: 0; transform: scale(1.15); }
#page-preloader.pl-buka.pl-selesai { opacity: 1; visibility: visible; }
@@keyframes pl-muncul { from { opacity: 0; transform: translateY(10px); } }
@endif
@if($ada('orbit'))
.pl-orbit { width: 92px; height: 92px; }
.pl-orbit i { position: absolute; inset: 0; border: 1.5px solid rgba(var(--r), .2); border-radius: 50%; animation: pl-putar 1.8s linear infinite; } .pl-orbit i + i { inset: 13px; animation: pl-putar 1.2s linear infinite reverse; }
.pl-orbit i::after { content: ""; position: absolute; top: -6px; left: 50%; width: 11px; height: 11px; margin-left: -5px; border-radius: 50%; background: var(--w); box-shadow: 0 0 12px rgba(var(--r), .7); } .pl-orbit i + i::after { width: 7px; height: 7px; top: -4px; opacity: .7; }
.pl-layar .pl-orbit img { width: 34%; height: 34%; }
@endif
@if($ada('persen'))
.pl-persen { width: 170px; text-align: center; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
.pl-persen b { display: block; font-size: 54px; font-weight: 800; line-height: 1; letter-spacing: -.04em; font-variant-numeric: tabular-nums; } .pl-persen b::after { content: "%"; margin-left: 2px; color: var(--w); font-size: 26px; vertical-align: top; }
.pl-persen i { display: block; height: 4px; margin-top: 14px; border-radius: 4px; background: linear-gradient(var(--w), var(--w)) 0 0 / calc(var(--m) * 1%) 100% no-repeat rgba(var(--r), .16); transition: background-size .3s ease-out; }
@endif
@if($ada('ketik'))
.pl-ketik span { opacity: 0; animation: pl-tampil .01s calc(var(--n) * 55ms) forwards; }
.pl-ketik::after { content: ""; display: inline-block; width: 3px; height: 1em; margin-left: 5px; background: var(--w); vertical-align: -.12em; animation: pl-kedip .8s steps(2) infinite; }
@@keyframes pl-tampil { to { opacity: 1; } }
@@keyframes pl-kedip { 50% { opacity: 0; } }
@endif
@if($ada('huruf_ombak'))
.pl-huruf_ombak span { display: inline-block; animation: pl-ombak 1.3s ease-in-out infinite; animation-delay: calc(var(--n) * 60ms); }
@@keyframes pl-ombak { 0%, 55%, 100% { transform: none; } 25% { transform: translateY(-12px); color: var(--w); } }
@endif
@if($ada('air'))
.pl-air { width: 86px; height: 86px; overflow: hidden; border: 3px solid var(--w); border-radius: 50%; }
.pl-air i { position: absolute; left: -60%; width: 220%; aspect-ratio: 1; top: calc(100% - var(--m) * 1%); border-radius: 42%; background: rgba(var(--r), .45); transition: top .5s ease-out; animation: pl-putar 4s linear infinite; } .pl-air i + i { background: var(--w); opacity: .75; animation-duration: 6s; border-radius: 39%; }
@endif
@if($ada('buku'))
.pl-buku { width: 84px; height: 54px; perspective: 260px; }
.pl-buku::before, .pl-buku::after { content: ""; position: absolute; top: 0; width: 50%; height: 100%; border: 3px solid var(--w); border-radius: 7px 2px 2px 7px; background: var(--l); } .pl-buku::after { right: 0; border-radius: 2px 7px 7px 2px; }
.pl-buku i { position: absolute; z-index: 1; top: 5px; right: 3px; width: calc(50% - 4px); height: calc(100% - 10px); border: 2px solid var(--w); border-left: 0; border-radius: 1px 5px 5px 1px; background: color-mix(in srgb, var(--l) 75%, var(--w)); transform-origin: 0 50%; animation: pl-lembar 1.8s ease-in-out infinite; animation-delay: calc(var(--n) * .3s); }
@@keyframes pl-lembar { 0%, 10% { transform: rotateY(0); opacity: 0; } 20%, 75% { opacity: 1; } 90%, 100% { transform: rotateY(-180deg); opacity: 0; } }
@endif
@if($ada('tak_hingga'))
.pl-tak_hingga svg { display: block; width: 116px; height: 58px; overflow: visible; } .pl-tak_hingga path { fill: none; stroke: rgba(var(--r), .16); stroke-width: 7; stroke-linecap: round; }
.pl-tak_hingga path + path { stroke: var(--w); stroke-dasharray: 26 74; animation: pl-telusur 1.5s linear infinite; }
@@keyframes pl-telusur { to { stroke-dashoffset: -100; } }
@endif
@if($ada('batang'))
.pl-batang { display: flex; gap: 6px; align-items: center; height: 58px; }
.pl-batang i { width: 8px; height: 100%; border-radius: 8px; background: var(--w); animation: pl-tari 1s ease-in-out infinite; animation-delay: calc(var(--n) * -.17s); }
@@keyframes pl-tari { 0%, 100% { transform: scaleY(.28); opacity: .55; } 50% { transform: none; opacity: 1; } }
@endif
@if($ada('kotak'))
.pl-kotak { display: grid; grid-template-columns: repeat(3, 17px); gap: 5px; }
.pl-kotak i { height: 17px; border-radius: 4px; background: var(--w); animation: pl-giliran 1.3s ease-in-out infinite; animation-delay: calc(var(--n) * .1s); }
@@keyframes pl-giliran { 0%, 70%, 100% { transform: none; opacity: 1; } 35% { transform: scale(.2); opacity: .3; } }
@endif
@@media (max-width: 480px) { .pl-layar .pl-kata { font-size: 22px; } }
@@media (prefers-reduced-motion: reduce) { .pl-layar *, .pl-layar *::after { animation: none !important; } .pl-ketik span { opacity: 1; } }
</style>
