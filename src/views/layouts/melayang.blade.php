{{-- Tombol melayang bawaan: kembali ke atas dan WhatsApp, bertumpuk di satu wadah. $atas dan $wa menentukan yang tampil. --}}
@php
    $nomor = '';
    if ($wa && get_option('float_btn_whatsapp', 'N') === 'Y') {
        $nomor = preg_replace('/\D/', '', (string) get_option('whatsapp'));
        $nomor = preg_match('/^0|^8/', $nomor) ? '62' . ltrim($nomor, '0') : $nomor;
    }
@endphp
@if($atas || $nomor !== '')
<div class="lz-apung" data-lz-apung>
@if($atas)<button type="button" id="goUpBtn" class="lz-apung__atas go-up-btn" aria-label="Kembali ke atas" title="Kembali ke atas"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg></button>@endif
@if($nomor !== '')<a href="https://wa.me/{{ $nomor }}?text={{ rawurlencode('Halo, saya ingin bertanya.') }}" target="_blank" rel="noopener noreferrer" class="lz-apung__wa wa-float" aria-label="Chat lewat WhatsApp"><span class="lz-apung__teks" aria-hidden="true">Chat WhatsApp</span><svg viewBox="0 0 16 16" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.364 2.76 1.057 3.96L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/></svg></a>@endif
</div>
<style>
.lz-apung{position:fixed;right:calc(18px + env(safe-area-inset-right));bottom:calc(18px + env(safe-area-inset-bottom) + var(--lz-apung-naik,0px));z-index:49;display:flex;flex-direction:column;align-items:flex-end;gap:12px;pointer-events:none;transition:bottom .2s}
.lz-apung .lz-apung__atas,.lz-apung .lz-apung__wa{position:static!important;box-sizing:border-box;display:flex!important;align-items:center;justify-content:center;width:52px;min-width:52px;height:52px;margin:0;padding:0;border:0;border-radius:26px;font:600 15px/1 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;text-decoration:none!important;cursor:pointer;pointer-events:auto;box-shadow:0 4px 14px rgba(15,23,42,.22);transition:background-color .15s,opacity .2s,visibility .2s,transform .2s}
.lz-apung .lz-apung__atas{background:#fff;color:#1f2937;box-shadow:0 4px 14px rgba(15,23,42,.18),0 0 0 1px rgba(15,23,42,.08);opacity:0;visibility:hidden;transform:translateY(10px)}
.lz-apung .lz-apung__atas.tampil{opacity:1;visibility:visible;transform:none}
.lz-apung .lz-apung__atas:hover{background:#f1f5f9;color:#0f172a}
.lz-apung .lz-apung__wa{width:auto;background:#25d366;color:#fff!important}
.lz-apung .lz-apung__wa svg{flex:none;width:26px;height:26px;margin:0 13px;fill:currentColor}
.lz-apung .lz-apung__teks{max-width:0;overflow:hidden;color:#fff;white-space:nowrap;transition:max-width .2s,margin .2s}
.lz-apung [hidden]{display:none!important}
.lz-apung .lz-apung__atas:focus-visible,.lz-apung .lz-apung__wa:focus-visible{outline:3px solid #2563eb;outline-offset:3px}
@media (hover:hover){.lz-apung .lz-apung__wa:hover,.lz-apung .lz-apung__wa:focus-visible{background:#128c4b}.lz-apung .lz-apung__wa:hover .lz-apung__teks,.lz-apung .lz-apung__wa:focus-visible .lz-apung__teks{max-width:140px;margin-left:18px}.lz-apung .lz-apung__wa:hover svg,.lz-apung .lz-apung__wa:focus-visible svg{margin-left:10px}}
@media (max-width:640px){.lz-apung{right:calc(14px + env(safe-area-inset-right));bottom:calc(14px + env(safe-area-inset-bottom) + var(--lz-apung-naik,0px));gap:10px}.lz-apung .lz-apung__atas,.lz-apung .lz-apung__wa{min-width:48px;height:48px;border-radius:24px}.lz-apung .lz-apung__atas{width:48px}.lz-apung .lz-apung__wa svg{margin:0 11px}}
@media (prefers-reduced-motion:reduce){.lz-apung,.lz-apung *{transition:none!important}}
@media print{.lz-apung{display:none!important}}
</style>
<script>
(function () {
    /* Navigasi SPA mengganti isi halaman, jadi pendengar halaman sebelumnya dilepas dulu */
    if (window.lzApung) window.lzApung.abort();
    var henti = window.lzApung = new AbortController(), wadah = document.querySelector('[data-lz-apung]'), tunggu = 0;
    if (!wadah) return;
    var atas = wadah.querySelector('.lz-apung__atas'), wa = wadah.querySelector('.lz-apung__wa'), dengar = { passive: true, signal: henti.signal };
    var melayang = function (el) {
        for (; el && el !== document.body && el.nodeType === 1; el = el.parentElement) { if (getComputedStyle(el).position === 'fixed') return el; }
        return null;
    };
    var tampak = function (el) { var k = el.getBoundingClientRect(); return k.width > 0 && k.height > 0 && k.top < innerHeight && k.bottom > 0 && k.right > 0 && k.left < innerWidth && getComputedStyle(el).visibility !== 'hidden'; };
    var punyaTemplate = function (pemilih) {
        return [].some.call(document.querySelectorAll(pemilih), function (el) {
            var f = !wadah.contains(el) && melayang(el);
            return f && tampak(el) && f.getBoundingClientRect().height < innerHeight * .6 && f.getBoundingClientRect().top > innerHeight * .3;
        });
    };
    var atur = function () {
        if (!wadah.isConnected) return henti.abort();
        /* Template yang punya tombol serupa dipakai punyanya, supaya tidak dobel */
        if (wa) wa.hidden = punyaTemplate('a[href*="wa.me/"],a[href*="api.whatsapp.com"],a[href^="whatsapp:"]');
        if (atas) atas.hidden = punyaTemplate('.back-to-top,.backtotop,.back-top,.scroll-top,.scrolltop,.scroll-to-top,.scrollup,.go-top,#back-to-top,#backToTop,#scrollTop,#scroll-top,#toTop,[aria-label*="ke atas" i],[title*="ke atas" i],[aria-label*="back to top" i]');
        /* Naik bila pojoknya sudah ditempati template, misalnya menu HP atau tombol chat miliknya */
        var naik = 0, x = innerWidth - 40, batas = innerHeight;
        for (var i = 0; i < 4; i++) {
            var ada = [6, 30, 56].reduce(function (f, y) {
                return f || document.elementsFromPoint(x, batas - y).map(function (el) { return wadah.contains(el) ? null : melayang(el); }).find(function (f) {
                    if (!f) return false;
                    var k = f.getBoundingClientRect(), g = getComputedStyle(f);
                    return k.height > 0 && k.height < innerHeight * .4 && k.top > innerHeight * .4 && k.bottom >= batas - 60 && g.opacity !== '0';
                });
            }, null);
            if (!ada) break;
            batas = ada.getBoundingClientRect().top;
            naik = innerHeight - batas;
        }
        wadah.style.setProperty('--lz-apung-naik', Math.min(naik, innerHeight * .4) + 'px');
    };
    var gulir = function () {
        if (atas) atas.classList.toggle('tampil', scrollY > 300);
        clearTimeout(tunggu);
        tunggu = setTimeout(atur, 120);
    };
    addEventListener('scroll', gulir, dengar);
    addEventListener('resize', gulir, dengar);
    addEventListener('load', atur, dengar);
    document.addEventListener('click', function () { setTimeout(atur, 350); }, dengar);
    if (atas) atas.addEventListener('click', function () { scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion:reduce)').matches ? 'auto' : 'smooth' }); });
    gulir();
})();
</script>
@endif
