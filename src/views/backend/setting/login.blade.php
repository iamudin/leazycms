{{-- Pilihan tampilan halaman login, dengan pratinjau yang ikut berubah sebelum disimpan. --}}
@php
    $tema = \Leazycms\Web\Support\LoginTheme::tersimpan();
    $fotoLogin = $gambar('login_image');
@endphp
@push('styles')
<style>
    .lgn { display: grid; grid-template-columns: minmax(0, 1fr) minmax(300px, 42%); gap: 24px; align-items: start; }
    .lgn h3:first-child { margin-top: 0; }
    .lgn-pilih { display: grid; grid-template-columns: repeat(auto-fill, minmax(132px, 1fr)); gap: 10px; margin-bottom: 22px; }
    .lgn-pilih label { position: relative; display: block; margin: 0; padding: 8px 8px 10px; border: 1px solid var(--tnt-garis); border-radius: 12px; background: #fff; cursor: pointer; transition: border-color .15s, box-shadow .15s, transform .15s; }
    .lgn-pilih label:hover { border-color: #94a3b8; box-shadow: 0 6px 16px rgba(15, 23, 42, .1); transform: translateY(-2px); }
    .lgn-pilih input { position: absolute; opacity: 0; }
    .lgn-pilih label:has(:checked) { border-color: var(--tnt-utama); box-shadow: 0 0 0 2px var(--tnt-utama); }
    .lgn-pilih label:has(:focus-visible) { outline: 2px solid var(--tnt-utama); outline-offset: 4px; }
    .lgn-pilih label:has(:checked)::after { content: "\f00c"; position: absolute; top: 14px; right: 14px; width: 20px; height: 20px; border-radius: 50%; background: var(--tnt-utama); color: #fff; font: 900 10px/20px "Font Awesome 5 Free", FontAwesome; text-align: center; }
    .lgn-pilih b, .lgn-pilih small { display: block; padding: 0 2px; } .lgn-pilih b { margin-top: 8px; font-size: 13px; } .lgn-pilih small { color: var(--tnt-redup); font-size: 12px; line-height: 1.35; }
    .lgn-mini { position: relative; display: block; height: 76px; overflow: hidden; border-radius: 7px; background: #eef2f7; --a: {{ $tema->accent }}; --b: {{ $tema->accent2 }}; --l: {{ $tema->bg_color }}; }
    .lgn-mini i { position: absolute; display: block; } .lgn-mini .s { background: linear-gradient(140deg, var(--a), var(--b)); }
    .lgn-mini .f { border-radius: 4px; background: linear-gradient(var(--a), var(--a)) 50% 82% / 62% 6px no-repeat, linear-gradient(#cbd5e1, #cbd5e1) 50% 55% / 62% 5px no-repeat, linear-gradient(#cbd5e1, #cbd5e1) 50% 32% / 62% 5px no-repeat, #fff; box-shadow: 0 2px 6px rgba(15, 23, 42, .2); }
    .lgn-mini--tengah .f, .lgn-mini--kaca .f { inset: 13px 32%; } .lgn-mini--kaca .s, .lgn-mini--latar .s { inset: 0; }
    .lgn-mini--kaca .f { border: 1px solid rgba(255, 255, 255, .55); background-color: rgba(255, 255, 255, .24); background-image: linear-gradient(#fff, #fff), linear-gradient(#fff, #fff), linear-gradient(#fff, #fff); }
    .lgn-mini--kiri .s { inset: 0 45% 0 0; } .lgn-mini--kiri .f { inset: 13px 7% 13px 62%; box-shadow: none; background-color: transparent; }
    .lgn-mini--kanan .s { inset: 0 0 0 45%; } .lgn-mini--kanan .f { inset: 13px 62% 13px 7%; box-shadow: none; background-color: transparent; }
    .lgn-mini--bingkai .f { inset: 12px 12% 12px 48%; border-radius: 0 5px 5px 0; } .lgn-mini--bingkai .s { inset: 12px 52% 12px 12%; border-radius: 5px 0 0 5px; }
    .lgn-mini--spanduk .s { inset: 0 0 46%; border-radius: 0 0 50% 50% / 0 0 9px 9px; } .lgn-mini--spanduk .f { inset: 20px 32% 8px; }
    .lgn-mini--polos .s { background: var(--l); box-shadow: inset 0 0 0 1px #dbe2ea; }
    .lgn-mini--pola .s { background: radial-gradient(rgba(255, 255, 255, .35) 1px, transparent 1.4px) 0 0 / 9px 9px, radial-gradient(circle at 100% 0, rgba(255, 255, 255, .2) 0 34px, transparent 35px), linear-gradient(140deg, var(--a), var(--b)); }
    .lgn-mini--aurora .s { background: radial-gradient(circle at 15% 15%, var(--a), transparent 55%), radial-gradient(circle at 60% 60%, rgba(255, 255, 255, .35), transparent 35%), radial-gradient(circle at 90% 90%, var(--a), transparent 50%), var(--b); }
    .lgn-mini--gambar .s { background: linear-gradient(transparent 52%, rgba(8, 15, 30, .55)), radial-gradient(circle at 74% 28%, #fff7d6 0 8px, transparent 9px), linear-gradient(155deg, transparent 55%, var(--b) 56%), linear-gradient(205deg, transparent 50%, var(--a) 51%), #a9cbe8; }
    .lgn-paduan { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
    .lgn-paduan button { display: inline-flex; gap: 8px; align-items: center; padding: 6px 12px 6px 6px; border: 1px solid var(--tnt-garis); border-radius: 999px; background: #fff; font-size: 13px; transition: border-color .15s, background-color .15s; }
    .lgn-paduan button:hover { border-color: #94a3b8; background: #f5f8ff; } .lgn-paduan button[aria-pressed=true] { border-color: var(--tnt-utama); box-shadow: 0 0 0 1px var(--tnt-utama); }
    .lgn-paduan i { width: 22px; height: 22px; border-radius: 50%; box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .12); }
    .lgn-warna { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0 16px; }
    .lgn-geser { width: 100%; height: 40px; margin: 0; accent-color: var(--tnt-utama); cursor: pointer; } .lgn label output { float: right; color: var(--tnt-redup); font-weight: 400; }
    .lgn-lihat { position: sticky; top: 66px; padding: 14px; border: 1px solid var(--tnt-garis); border-radius: 14px; background: #f8fafc; }
    .lgn-lihat__atas { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; font-weight: 700; }
    .lgn-lihat__atas span { display: inline-flex; padding: 3px; border-radius: 9px; background: #e6ebf2; }
    .lgn-lihat__atas button { min-width: 40px; height: 30px; padding: 0 10px; border: 0; border-radius: 7px; background: none; color: #475569; } .lgn-lihat__atas button[aria-pressed=true] { background: #fff; color: var(--tnt-teks); box-shadow: 0 1px 3px rgba(15, 23, 42, .18); }
    .lgn-layar { position: relative; overflow: hidden; margin: 0 auto; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; box-shadow: 0 8px 22px rgba(15, 23, 42, .12); }
    .lgn-layar iframe { position: absolute; top: 0; left: 0; border: 0; transform-origin: 0 0; pointer-events: none; }
    @media (max-width: 1199px) { .lgn { grid-template-columns: minmax(0, 1fr); } .lgn-lihat { position: static; order: -1; } }
    @media (max-width: 420px) { .lgn-pilih { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (prefers-reduced-motion: reduce) { .lgn-pilih label { transition: none; } .lgn-pilih label:hover { transform: none; } }
</style>
@endpush
<div class="lgn" id="lgn" data-url="{{ route('setting.pratinjau_login') }}">
    <div>
        <h3><i class="fa fa-columns" style="color:#be185d" aria-hidden="true"></i>Tata letak</h3>
        <div class="lgn-pilih" role="radiogroup" aria-label="Tata letak">
            @foreach(\Leazycms\Web\Support\LoginTheme::TATA as $k => [$n, $ket])
                <label><input type="radio" name="login_layout" value="{{ $k }}" @checked($tema->layout === $k)><span class="lgn-mini lgn-mini--{{ $k }}" aria-hidden="true"><i class="s"></i><i class="f"></i></span><b>{{ $n }}</b><small>{{ $ket }}</small></label>
            @endforeach
        </div>
        <h3><i class="fa fa-picture-o" style="color:#0f766e" aria-hidden="true"></i>Latar</h3>
        <div class="lgn-pilih" role="radiogroup" aria-label="Latar">
            @foreach(\Leazycms\Web\Support\LoginTheme::LATAR as $k => [$n, $ket])
                <label><input type="radio" name="login_background" value="{{ $k }}" @checked($tema->background === $k)><span class="lgn-mini lgn-mini--latar lgn-mini--{{ $k }}" aria-hidden="true"><i class="s"></i></span><b>{{ $n }}</b><small>{{ $ket }}</small></label>
            @endforeach
        </div>
        <div data-latar="gambar" @if($tema->background !== 'gambar') hidden @endif>
            @include('cms::backend.setting.gambar', ['nama' => 'login_image', 'label' => 'Gambar latar', 'bantuan' => 'Foto mendatar, lebar sekitar 1500 piksel. Selama belum ada gambar, latarnya memakai gradasi.', 'kini' => $fotoLogin])
            <div class="lgn-warna">
                @include('cms::backend.setting.isian', ['nama' => 'login_overlay_color', 'label' => 'Warna lapisan', 'jenis' => 'warna', 'awal' => $tema->overlay_color])
                <div class="tnt-kolom"><label for="set-login_overlay">Ketebalan lapisan <output>{{ $tema->overlay }}%</output></label><input type="range" class="lgn-geser" id="set-login_overlay" name="login_overlay" min="0" max="95" step="5" value="{{ $tema->overlay }}" data-satuan="%"><p class="tnt-redup">Makin tebal, foto makin samar.</p></div>
                <div class="tnt-kolom"><label for="set-login_blur">Keburaman <output>{{ $tema->blur }} px</output></label><input type="range" class="lgn-geser" id="set-login_blur" name="login_blur" min="0" max="20" value="{{ $tema->blur }}" data-satuan=" px"><p class="tnt-redup">0 berarti foto tetap tajam.</p></div>
            </div>
        </div>
        <h3><i class="fa fa-paint-brush" style="color:#7c3aed" aria-hidden="true"></i>Warna</h3>
        <div class="lgn-paduan">
            @foreach(\Leazycms\Web\Support\LoginTheme::PADUAN as $n => [$a, $b])<button type="button" data-paduan="{{ $a }},{{ $b }}" aria-pressed="false"><i style="background:linear-gradient(140deg,{{ $a }},{{ $b }})" aria-hidden="true"></i>{{ $n }}</button>@endforeach
        </div>
        <div class="lgn-warna">
            @include('cms::backend.setting.isian', ['nama' => 'login_accent', 'label' => 'Warna utama', 'jenis' => 'warna', 'awal' => $tema->accent, 'bantuan' => 'Tombol Masuk dan gradasi.'])
            @include('cms::backend.setting.isian', ['nama' => 'login_accent2', 'label' => 'Warna kedua', 'jenis' => 'warna', 'awal' => $tema->accent2, 'bantuan' => 'Pasangan pada gradasi.'])
            <div data-latar="polos" @if($tema->background !== 'polos') hidden @endif>@include('cms::backend.setting.isian', ['nama' => 'login_bg_color', 'label' => 'Warna latar polos', 'jenis' => 'warna', 'awal' => $tema->bg_color, 'bantuan' => 'Warna tulisan menyesuaikan.'])</div>
        </div>
        <div data-tata="kiri kanan bingkai" @if(!in_array($tema->layout, ['kiri', 'kanan', 'bingkai'], true)) hidden @endif>
            <h3><i class="fa fa-commenting-o" style="color:#b45309" aria-hidden="true"></i>Kata sambutan</h3>
            @include('cms::backend.setting.isian', ['nama' => 'login_greeting', 'label' => 'Judul', 'awal' => $tema->greeting, 'contoh' => 'Selamat datang', 'hitung' => 80])
            @include('cms::backend.setting.isian', ['nama' => 'login_message', 'label' => 'Kalimat', 'jenis' => 'panjang', 'baris' => 2, 'awal' => $tema->message, 'contoh' => 'Masuk untuk mengelola ' . (get_option('site_title') ?: 'website') . '.', 'hitung' => 200])
        </div>
    </div>
    <div class="lgn-lihat">
        <div class="lgn-lihat__atas">Pratinjau<span><button type="button" data-layar="1280x800" aria-pressed="true" aria-label="Tampilan komputer" title="Komputer"><i class="fa fa-desktop" aria-hidden="true"></i></button><button type="button" data-layar="390x760" aria-pressed="false" aria-label="Tampilan HP" title="HP"><i class="fa fa-mobile" aria-hidden="true"></i></button></span></div>
        <div class="lgn-layar"><iframe title="Pratinjau halaman login" tabindex="-1"></iframe></div>
        <p class="tnt-redup mt-2 mb-0">Contoh saja. Halaman login baru berubah setelah disimpan.</p>
    </div>
</div>
@push('scripts')
<script>
    /* Dipasang ulang di setiap navigasi SPA, jadi jangan diberi penjaga "sekali saja". */
    window.LzPratinjauLogin = function (form) {
        var akar = document.getElementById('lgn');
        if (!akar) return;
        var layar = akar.querySelector('.lgn-layar'), bingkai = layar.querySelector('iframe'), ukuran = [1280, 800], tunggu = null, tadi = '';
        var isi = function (n) { return form.elements[n] ? form.elements[n].value : ''; };
        var foto = function () {
            var w = akar.querySelector('[data-gambar=login_image]');
            var pilih = w.querySelector('.gmedia-hidden'), lama = w.querySelector('.media-preview-wrapper');
            if (pilih) return pilih.value;
            if (w.querySelector('.removed-media-hidden') || !lama || lama.style.display.indexOf('none') > -1) return '';
            var g = lama.querySelector('img');
            return g ? new URL(g.dataset.src || g.src, location.href).pathname : '';
        };
        var atur = function () {
            var hp = ukuran[0] < 600, lebar = Math.min(layar.parentNode.clientWidth - 30, hp ? 250 : 9999);
            if (lebar <= 0) return;
            var skala = lebar / ukuran[0];
            layar.style.width = lebar + 'px'; layar.style.height = Math.round(ukuran[1] * skala) + 'px';
            bingkai.style.width = ukuran[0] + 'px'; bingkai.style.height = ukuran[1] + 'px'; bingkai.style.transform = 'scale(' + skala + ')';
            muat();
        };
        var muat = function () {
            if (!layar.offsetParent) return;
            var q = new URLSearchParams();
            ['login_layout', 'login_background', 'login_accent', 'login_accent2', 'login_bg_color', 'login_overlay_color', 'login_overlay', 'login_blur', 'login_greeting', 'login_message'].forEach(function (n) { q.set(n, isi(n)); });
            q.set('login_image', foto());
            var alamat = akar.dataset.url + '?' + q;
            if (alamat === tadi) return;
            tadi = alamat;
            bingkai.contentWindow.location.replace(alamat);
        };
        var segar = function () {
            var latar = isi('login_background'), tata = isi('login_layout');
            akar.querySelectorAll('[data-latar]').forEach(function (b) { b.hidden = b.dataset.latar !== latar; });
            akar.querySelectorAll('[data-tata]').forEach(function (b) { b.hidden = b.dataset.tata.split(' ').indexOf(tata) < 0; });
            akar.querySelectorAll('.lgn-mini').forEach(function (m) { m.style.setProperty('--a', isi('login_accent')); m.style.setProperty('--b', isi('login_accent2')); m.style.setProperty('--l', isi('login_bg_color')); });
            akar.querySelectorAll('[data-paduan]').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.paduan === isi('login_accent') + ',' + isi('login_accent2')); });
            akar.querySelectorAll('.lgn-geser').forEach(function (g) { g.closest('.tnt-kolom').querySelector('output').textContent = g.value + g.dataset.satuan; });
            clearTimeout(tunggu);
            tunggu = setTimeout(muat, 250);
        };
        akar.addEventListener('input', segar);
        akar.addEventListener('change', segar);
        akar.querySelectorAll('[data-paduan]').forEach(function (b) {
            b.addEventListener('click', function () {
                var w = b.dataset.paduan.split(',');
                [['login_accent', w[0]], ['login_accent2', w[1]], ['login_overlay_color', w[1]]].forEach(function (p) { form.elements[p[0]].value = p[1]; form.elements[p[0]].dispatchEvent(new Event('input', { bubbles: true })); });
            });
        });
        akar.querySelectorAll('[data-layar]').forEach(function (b) {
            b.addEventListener('click', function () {
                akar.querySelectorAll('[data-layar]').forEach(function (l) { l.setAttribute('aria-pressed', l === b); });
                ukuran = b.dataset.layar.split('x').map(Number);
                atur();
            });
        });
        /* Gambar dipilih atau dihapus lewat jendela media, tanpa peristiwa input */
        new MutationObserver(segar).observe(akar.querySelector('[data-gambar=login_image]'), { childList: true, subtree: true, attributes: true, attributeFilter: ['style', 'disabled'] });
        new ResizeObserver(atur).observe(layar.parentNode);
        segar();
    };
</script>
@endpush
