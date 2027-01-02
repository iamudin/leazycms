{{-- Bilah admin di atas website. Isinya di dalam shadow DOM supaya CSS template tidak mengubahnya, dan sebaliknya. --}}
@php
    $foto = rescue(fn () => $user->photo && media($user->photo)->isExists() ? media($user->photo)->url() : null, null, false);
    $ikon = fn (string $d) => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
@endphp
<style>
html{--lz-bilah:36px;margin-top:var(--lz-bilah)!important;scroll-padding-top:var(--lz-bilah)}
[data-lz-bilah]{all:initial;position:fixed!important;top:0;left:0;right:0;z-index:99970;height:var(--lz-bilah);background:#1d2327}
@media (max-width:640px){html{--lz-bilah:44px}}
@media print{html{margin-top:0!important}[data-lz-bilah]{display:none!important}}
</style>
<div data-lz-bilah data-no-spa></div>
<template id="lz-bilah-isi">
<style>
*{box-sizing:border-box}
nav{display:flex;align-items:stretch;height:100%;padding:0 6px;background:#1d2327;color:#f0f0f1;font:500 13px/1 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
a,summary,button{display:flex;align-items:center;gap:7px;height:100%;padding:0 10px;border:0;background:none;color:inherit;font:inherit;text-decoration:none;white-space:nowrap;cursor:pointer}
a:hover,summary:hover,button:hover,details[open]>summary{background:#2c3338;color:#72aee6}
a:focus-visible,summary:focus-visible,button:focus-visible{outline:2px solid #72aee6;outline-offset:-2px}
svg{flex:none}
.cap{display:flex;align-items:center;gap:6px;padding:0 10px;color:#c3c4c7;white-space:nowrap}
.cap::before{content:"";width:8px;height:8px;border-radius:50%;background:#3fbf6b}
.cap.awas::before{background:#f0b849}
.kanan{display:flex;margin-left:auto;min-width:0}
details{position:relative}
summary{list-style:none}summary::-webkit-details-marker{display:none}
.menu{position:absolute;top:100%;right:0;min-width:190px;max-height:calc(100vh - 60px);overflow-y:auto;padding:6px 0;background:#2c3338;box-shadow:0 8px 24px rgba(0,0,0,.35)}
.menu a,.menu button{width:100%;height:38px;padding:0 14px}
.menu a:hover,.menu button:hover{background:#1d2327}
.menu p{margin:0;padding:8px 14px 10px;border-bottom:1px solid #50575e;color:#c3c4c7;line-height:1.4;overflow-wrap:anywhere}
.nama{max-width:150px;overflow:hidden;text-overflow:ellipsis;line-height:1.3}
.huruf{position:relative;overflow:hidden;flex:none;display:flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#2271b1;color:#fff;font-weight:700;font-size:12px}
.huruf img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;background:#2271b1}
form{margin:0}
@media (max-width:640px){nav{padding:0 2px;font-size:14px}.lebar{display:none}a,summary{min-width:44px;justify-content:center}.menu a,.menu button{height:44px;justify-content:flex-start}.cap{padding:0 6px;min-width:0}.cap span{overflow:hidden;text-overflow:ellipsis}}
</style>
<nav aria-label="Bilah admin">
<a href="{{ admin_url() }}" title="Buka dashboard">{!! $ikon('M4 13h6V4H4zM14 20h6V11h-6zM4 20h6v-3H4zM14 7h6V4h-6z') !!}<span>Dashboard</span></a>
@if($status)<span class="cap {{ $status['terbit'] ? '' : 'awas' }}" title="Status halaman ini"><span><span class="lebar">{{ $status['nama'] }}: </span>{{ $status['teks'] }}</span></span>@endif
@if($ubah)<a href="{{ $ubah }}" title="Edit halaman ini">{!! $ikon('M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z') !!}<span>Edit</span></a>@endif
@if($kelola)<a href="{{ $kelola['url'] }}" title="Kelola {{ $kelola['nama'] }}">{!! $ikon('M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01') !!}<span class="lebar">Kelola {{ $kelola['nama'] }}</span></a>@endif
@if($perbaikan)<span class="cap awas" title="Pengunjung belum bisa membuka website"><span>Mode perbaikan</span></span>@endif
<div class="kanan">
@if($tambah)<details><summary aria-label="Buat konten baru">{!! $ikon('M12 5v14M5 12h14') !!}<span class="lebar">Buat</span></summary><div class="menu">@foreach($tambah as $t)<a href="{{ $t['url'] }}">{{ $t['nama'] }}</a>@endforeach</div></details>@endif
<details><summary aria-label="Akun {{ $user->name }}"><span class="huruf" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $user->name), 0, 1)) ?: '?' }}@if($foto)<img class="no-lazy" src="{{ $foto }}" alt="" width="26" height="26" decoding="async" onerror="this.remove()">@endif</span><span class="nama lebar">{{ $user->name }}</span></summary><div class="menu"><p>Masuk sebagai {{ $user->name }}</p><a href="{{ route('user.account') }}">Akun saya</a><form method="post" action="{{ route('logout') }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button type="submit">Keluar</button></form></div></details>
</div>
</nav>
</template>
<script>
(function () {
    var wadah = document.querySelector('[data-lz-bilah]'), isi = document.getElementById('lz-bilah-isi'), akar = document.documentElement;
    if (window.lzBilah) window.lzBilah.abort();
    var henti = window.lzBilah = new AbortController(), dengar = { passive: true, signal: henti.signal };
    /* Di dalam bingkai (pratinjau di panel) bilahnya tidak perlu */
    if (!wadah || !isi || window.top !== window) { if (wadah) wadah.remove(); akar.style.setProperty('margin-top', '0', 'important'); return; }
    document.cookie = 'lz_panel=1;max-age=2592000;path=/;SameSite=Lax';
    var ruang = wadah.attachShadow({ mode: 'open' });
    ruang.appendChild(isi.content.cloneNode(true));
    var menu = ruang.querySelectorAll('details'), tutup = function (kecuali) { menu.forEach(function (d) { if (d !== kecuali) d.open = false; }); };
    menu.forEach(function (d) { d.addEventListener('toggle', function () { if (d.open) tutup(d); }); });
    document.addEventListener('click', function (e) { if (!wadah.contains(e.target)) tutup(); }, dengar);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutup(); }, dengar);

    /* Header template yang menempel di atas layar digeser turun setinggi bilah ini */
    var geser = new Map(), tunggu = 0, sendiri = '[data-lz-bilah],[data-lz-apung],#lza11y,#lza11y *,dialog,script,style,template';
    var bergulir = function (el) { for (el = el.parentElement; el && el !== document.body && el !== akar; el = el.parentElement) { if (/(auto|scroll|hidden)/.test(getComputedStyle(el).overflowY)) return true; } return false; };
    var atur = function () {
        if (!wadah.isConnected) return henti.abort();
        var tinggi = wadah.offsetHeight;
        geser.forEach(function (lama, el) {
            var posisi = getComputedStyle(el).position;
            if (!el.isConnected || (posisi !== 'fixed' && posisi !== 'sticky' && posisi !== 'absolute')) { el.style.top = lama.top; el.style.height = lama.height; geser.delete(el); }
        });
        document.body.querySelectorAll('*').forEach(function (el) {
            if (geser.has(el)) return;
            var gaya = getComputedStyle(el);
            /* Header absolut dihitung dari tepi layar selama body tidak diposisikan, jadi ikut tertutup bilah */
            var lepas = gaya.position === 'absolute' && el.offsetParent === document.body && getComputedStyle(document.body).position === 'static';
            if (gaya.position !== 'fixed' && gaya.position !== 'sticky' && !lepas) return;
            var atas = parseFloat(gaya.top);
            if (isNaN(atas) || atas < 0 || atas >= tinggi || el.matches(sendiri) || (gaya.position === 'sticky' && bergulir(el))) return;
            geser.set(el, { top: el.style.top, height: el.style.height });
            var penuh = el.offsetHeight >= innerHeight;
            el.style.setProperty('top', atas + tinggi + 'px', 'important');
            if (penuh && el.offsetHeight >= innerHeight) el.style.height = 'calc(100dvh - ' + (atas + tinggi) + 'px)';
        });
    };
    var ulang = function () { if (!tunggu) tunggu = setTimeout(function () { tunggu = 0; atur(); }, 100); };
    var hitungUlang = function () { geser.forEach(function (lama, el) { el.style.top = lama.top; el.style.height = lama.height; }); geser.clear(); atur(); };
    addEventListener('scroll', ulang, dengar);
    addEventListener('load', atur, dengar);
    addEventListener('resize', hitungUlang, dengar);
    document.addEventListener('click', ulang, dengar);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', atur, dengar); else atur();
})();
</script>
