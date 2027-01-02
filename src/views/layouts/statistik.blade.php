{{-- Statistik pengunjung untuk umum. $otomatis: dipasang CMS di bawah footer, dengan warna latar mengikuti footer itu. Tanpa itu: ditaruh template, ikut warna tulisan di sekitarnya. --}}
@php
    use Leazycms\Web\Support\PublicStats;
    $angka = PublicStats::angka();
@endphp
<div class="lz-statistik{{ $otomatis ? ' lz-statistik--bawah' : '' }}" data-lz-statistik role="group" aria-label="Statistik pengunjung"><dl>@foreach(PublicStats::LABEL as $k => $label)<div class="lz-statistik__{{ $k }}"><dt>{{ $label }}</dt><dd data-angka="{{ $k }}">{{ PublicStats::teks($angka[$k]) }}</dd></div>@endforeach</dl></div>
@once
<style>
.lz-statistik{color:inherit;font-size:14px;line-height:1.5}
.lz-statistik dl{display:flex;flex-wrap:wrap;gap:4px 24px;margin:0;padding:0}
.lz-statistik dl>div{display:flex;align-items:center;gap:7px;margin:0;padding:0}
.lz-statistik dt,.lz-statistik dd{margin:0;padding:0;color:inherit;font-size:inherit;font-weight:400}
.lz-statistik dd{font-weight:700;font-variant-numeric:tabular-nums}
.lz-statistik__online::before{content:"";width:8px;height:8px;border-radius:50%;background:#22c55e}
.lz-statistik--bawah{position:relative;box-sizing:border-box;width:100%;padding:14px 20px;background:#111827;color:#fff}
.lz-statistik--bawah::before{content:"";position:absolute;top:0;left:0;right:0;height:1px;background:currentColor;opacity:.16}
.lz-statistik--bawah dl{justify-content:center;max-width:1200px;margin:0 auto}
@media (max-width:640px){.lz-statistik{font-size:13px}.lz-statistik dl{gap:4px 16px}.lz-statistik--bawah{padding-right:80px}.lz-statistik--bawah dl{justify-content:flex-start}}
@media print{.lz-statistik--bawah{display:none}}
</style>
@if($otomatis || get_option('cache_web') === 'Y')
<script>
(function () {
    var semua = document.querySelectorAll('[data-lz-statistik]');
@if($otomatis)
    /* Latar disamakan dengan bagian footer yang paling bawah, supaya terlihat menyatu */
    var cocok = function () {
        document.querySelectorAll('.lz-statistik--bawah').forEach(function (s) {
            var f = s.previousElementSibling, k, el, w;
            if (!f || f.tagName !== 'FOOTER') return;
            k = f.getBoundingClientRect();
            for (el = [].slice.call(f.querySelectorAll('*')).filter(function (e) { var r = e.getBoundingClientRect(), p = getComputedStyle(e).position; return p !== 'absolute' && p !== 'fixed' && r.width >= k.width - 2 && r.height && Math.abs(r.bottom - k.bottom) < 2; }).pop() || f; el; el = el === f ? null : el.parentElement) {
                w = getComputedStyle(el);
                if (w.backgroundImage !== 'none' && !/^rgb\(/.test(w.backgroundColor)) return;
                w = w.backgroundColor;
                if (/^rgb\(/.test(w)) {
                    k = w.match(/[\d.]+/g).map(Number);
                    s.style.background = w;
                    s.style.color = (k[0] * .299 + k[1] * .587 + k[2] * .114) > 140 ? '#111827' : '#fff';
                    return;
                }
                if (w !== 'transparent' && !/[,/] ?0\)$/.test(w)) return;
            }
        });
    };
    /* Menu HP yang menempel di bawah layar jangan sampai menutup barisnya */
    var bebas = function () {
        document.querySelectorAll('.lz-statistik--bawah').forEach(function (s) {
            var tinggi = 0;
            document.elementsFromPoint(innerWidth / 2, innerHeight - 6).forEach(function (el) {
                for (; el && el !== document.body && el.nodeType === 1; el = el.parentElement) {
                    var r = el.getBoundingClientRect();
                    if (getComputedStyle(el).position === 'fixed' && r.width > innerWidth * .8 && r.height < innerHeight * .3) tinggi = Math.max(tinggi, innerHeight - r.top);
                }
            });
            s.style.marginBottom = '';
            var sisa = document.documentElement.scrollHeight - (s.getBoundingClientRect().bottom + scrollY);
            if (tinggi > sisa + 1) s.style.marginBottom = Math.ceil(tinggi - sisa) + 'px';
        });
    };
    var atur = function () { cocok(); bebas(); };
    atur();
    if (document.readyState !== 'complete') addEventListener('load', atur, { once: true });
@endif
@if(get_option('cache_web') === 'Y')
    /* Halamannya bisa berasal dari cache, jadi angkanya diambil lagi */
    fetch(@json(route('stats.angka', [], false)), { credentials: 'omit' }).then(function (r) { return r.ok ? r.json() : {}; }).then(function (a) {
        semua.forEach(function (s) { s.querySelectorAll('[data-angka]').forEach(function (d) { if (a[d.dataset.angka]) d.textContent = a[d.dataset.angka]; }); });
    }).catch(function () {});
@endif
})();
</script>
@endif
@endonce
