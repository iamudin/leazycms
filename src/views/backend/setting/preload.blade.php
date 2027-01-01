{{-- Pilihan animasi pembuka. Contohnya animasi yang sama dengan yang dilihat pengunjung. --}}
@php
    use Leazycms\Web\Support\Preloader;
    $pl = Preloader::tersimpan();
    $plIsi = ['ikon' => Preloader::ikon(), 'nama' => Preloader::nama(), 'logo' => $pl->logo()];
@endphp
<h3 id="set-pembuka"><i class="fa fa-spinner" style="color:#7c3aed" aria-hidden="true"></i>Animasi saat halaman dimuat</h3>
<p class="tnt-redup" style="margin:-4px 0 14px">Tampil sebentar sebelum halaman website terbuka.</p>
<div class="plp" data-muat style="{{ $pl->gaya() }}">
    <div class="plp-atur" @if($pl->efek === '') hidden @endif>
        <label><input type="color" name="preload_color" value="{{ $pl->warna }}"> Warna animasi</label>
        <label>Latar <select class="tnt-isian" name="preload_background">@foreach(Preloader::LATAR as $k => $n)<option value="{{ $k }}" @selected($pl->latar === $k)>{{ $n }}</option>@endforeach</select></label>
        <button type="button" class="tnt-tombol" data-coba><i class="fa fa-play" style="color:#15803d" aria-hidden="true"></i> Coba layar penuh</button>
    </div>
    <div class="plp-kisi" role="radiogroup" aria-labelledby="set-pembuka">
        <label><input type="radio" name="preload_effect" value="" @checked($pl->efek === '')><span><span class="plp-kosong"><i class="fa fa-ban" aria-hidden="true"></i></span>Tanpa animasi</span></label>
        @foreach(Preloader::EFEK as $k => $n)
            <label><input type="radio" name="preload_effect" value="{{ $k }}" @checked($pl->efek === $k)><span><span class="pl-layar">@include('cms::layouts.preload.isi', ['efek' => $k] + $plIsi)</span>{{ $n }}</span></label>
        @endforeach
    </div>
</div>
@include('cms::layouts.preload.gaya', ['pakai' => array_keys(Preloader::EFEK)])
@push('styles')
<style>
    .plp-atur { display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; margin-bottom: 14px; } .plp-atur[hidden] { display: none; }
    .plp-atur label { display: flex; gap: 10px; align-items: center; margin: 0; font-size: 14px; } .plp-atur select { width: auto; }
    .plp-atur input { width: 48px; height: 38px; padding: 3px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; cursor: pointer; }
    .plp-kisi { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .plp-kisi label { position: relative; min-width: 0; margin: 0; cursor: pointer; }
    .plp-kisi input { position: absolute; inset: 0; z-index: 2; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .plp-kisi label > span { display: block; padding-bottom: 8px; border: 1px solid var(--tnt-garis); border-radius: 11px; overflow: hidden; color: #334155; font-size: 13px; text-align: center; }
    .plp-kisi label > span > span:first-child { position: relative; height: 112px; margin-bottom: 8px; border-bottom: 1px solid var(--tnt-garis); }
    .plp-kisi .pl-layar > div { zoom: .72; } .plp-kisi .pl-layar .pl-kata { font-size: 24px; } .plp-kisi .pl-logo_isi img, .plp-kisi .pl-tirai img { max-width: 170px !important; }
    .plp-kisi .plp-kosong { display: flex; align-items: center; justify-content: center; background: #f8fafc; color: #94a3b8; font-size: 26px; }
    .plp-kisi label:hover > span { border-color: #94a3b8; } .plp-kisi input:checked + span { border-color: var(--tnt-utama); box-shadow: 0 0 0 1px var(--tnt-utama); color: var(--tnt-utama); font-weight: 600; }
    .plp-kisi input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .pl-coba { position: fixed; inset: 0; z-index: 100000; transition: opacity .5s; } .pl-coba.pl-selesai:not(.pl-buka) { opacity: 0; }
</style>
@endpush
@push('scripts')
@include('cms::layouts.preload.skrip')
<script>
    window.LzAnimasiPembuka = function (form) {
        var akar = form.querySelector('[data-muat]');
        if (!akar) return;
        var nilai = function (n) { return form.elements[n].value; }, atur = akar.querySelector('.plp-atur');
        var angka = function (h) { return [1, 3, 5].map(function (i) { return parseInt(h.substr(i, 2), 16); }); };
        /* Sama dengan Preloader::gaya() */
        var warna = function () {
            var w = nilai('preload_color'), l = nilai('preload_background'), c = angka(w), cerah = (c[0] * 299 + c[1] * 587 + c[2] * 114) / 1000 > 170, teks = cerah ? '#111827' : '#ffffff';
            var p = l === 'gelap' ? [w, '#0b1120', '#f8fafc'] : (l === 'warna' ? [teks, w, teks] : [w, '#ffffff', '#111827']);
            akar.style.cssText = '--w:' + p[0] + ';--r:' + angka(p[0]).join(',') + ';--l:' + p[1] + ';--t:' + p[2];
            akar.querySelectorAll('img[src*="/logo.webp"]').forEach(function (g) {
                var u = new URL(g.src), putih = l === 'gelap' || (l === 'warna' && !cerah);
                if (putih === u.searchParams.has('latar')) return;
                if (putih) u.searchParams.set('latar', 'gelap'); else u.searchParams.delete('latar');
                g.src = u;
            });
            atur.hidden = !nilai('preload_effect');
        };
        akar.addEventListener('input', warna);
        akar.addEventListener('change', warna);
        warna();
        /* Kemajuan di contoh kecil berjalan berulang */
        var m = 0, kecil = akar.querySelectorAll('.plp-kisi .pl-layar');
        var putar = setInterval(function () {
            if (!document.contains(akar)) return clearInterval(putar);
            if (!akar.offsetParent) return;
            m = m >= 125 ? 0 : m + 2.5;
            kecil.forEach(function (k) { k.style.setProperty('--m', Math.min(100, m)); var a = k.querySelector('[data-angka]'); if (a) a.textContent = Math.round(Math.min(100, m)); });
        }, 90);
        akar.querySelector('[data-coba]').addEventListener('click', function () {
            var i = akar.querySelector('[name=preload_effect]:checked + span .pl-layar');
            if (!i || document.querySelector('.pl-coba')) return;
            var layar = document.createElement('div');
            layar.className = 'pl-layar pl-coba';
            layar.style.cssText = akar.style.cssText;
            layar.innerHTML = i.innerHTML;
            document.body.appendChild(layar);
            setTimeout(LzMuat(layar), 2200);
        });
    };
</script>
@endpush
