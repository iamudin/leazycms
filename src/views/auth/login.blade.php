{{-- Seluruh spasi dan baris baru diringkas saat dikirim (LoginController::loginForm), jadi JavaScript di sini
     harus memakai titik koma dan tidak boleh memakai komentar "//". Isi <script data-acak> diacak otomatis
     oleh LoginController::scrambleScript; ubah kodenya langsung di sini.
     Tata letak dan latar dipilih di Pengaturan (LoginTheme); $contoh berarti pratinjau yang tidak bisa dipakai masuk. --}}
@php
    $siteTitle = $data['title'] ?: config('app.name');
    $flash = session('error') ?: ($errors->any() ? $errors->first() : null);
    $hasLogo = !empty($data['logo']) && $data['logo'] !== noimage();
    $info = session('info') ?: session('success');
    $tema = $tema ?? \Leazycms\Web\Support\LoginTheme::tersimpan();
    $contoh = $contoh ?? false;
    $foto = $tema->gambar();
    $berpanel = in_array($tema->layout, ['kiri', 'kanan', 'bingkai'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk - {{ $siteTitle }}</title>
    <link rel="shortcut icon" href="{{ url('favicon.ico') }}">
    <meta property="og:title" content="Masuk - {{ $siteTitle }}">
    <meta property="og:site_name" content="{{ $siteTitle }}">
    <meta property="og:image" content="{{ url($data['logo'] ?? noimage()) }}">
    <style>
        :root { {!! $tema->gaya() !!} --teks: #1e293b; --redup: #5b6b82; --garis: #cbd5e1; --bahaya: #dc2626; }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 32px 16px; background: var(--latar); color: var(--teks); font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; }
        main { width: 100%; max-width: 380px; }
        .merek { text-align: center; margin-bottom: 24px; }
        .merek img { display: block; height: 64px; max-width: 240px; object-fit: contain; margin: 0 auto 14px; }
        .inisial { display: flex; align-items: center; justify-content: center; width: 60px; height: 60px; margin: 0 auto 14px; border-radius: 14px; background: var(--aksen); color: var(--aksen-tinta); font-size: 27px; font-weight: 700; }
        .inisial[hidden] { display: none; }
        .merek h1 { margin: 0; font-size: 21px; line-height: 1.3; font-weight: 650; color: var(--tinta); overflow-wrap: anywhere; }
        .merek p { margin: 4px 0 0; color: var(--tinta-redup); font-size: 14px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .kartu { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px; box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 8px 24px rgba(15, 23, 42, .06); }
        .pesan { margin: 0 0 16px; padding: 11px 14px; border-radius: 8px; border-left: 4px solid var(--bahaya); background: #fff; box-shadow: 0 1px 3px rgba(15, 23, 42, .12); font-size: 14px; }
        .pesan[hidden] { display: none; }
        .pesan strong { font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pesan--info { border-left-color: var(--aksen); }
        .pesan--awas { border-left-color: #d97706; }
        .isian { margin-bottom: 18px; }
        .isian > label { display: block; margin-bottom: 6px; font-size: 14px; font-weight: 600; }
        input[type=text], input[type=password] { width: 100%; height: 44px; padding: 0 12px; border: 1px solid var(--garis); border-radius: 8px; background: #fff; color: var(--teks); font: inherit; font-size: 16px; transition: border-color .15s, box-shadow .15s; }
        input[type=text]:focus, input[type=password]:focus { outline: none; border-color: var(--aksen); box-shadow: 0 0 0 3px var(--aksen-cincin); }
        input[aria-invalid=true] { border-color: var(--bahaya); }
        .sandi { position: relative; }
        .sandi input { padding-right: 48px; }
        .ikon { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; padding: 0; border: 0; border-radius: 8px; background: none; color: var(--redup); cursor: pointer; }
        .ikon:hover { color: var(--teks); }
        .ikon svg { width: 20px; height: 20px; }
        .sandi .ikon { position: absolute; top: 0; right: 0; }
        .ikon[aria-pressed=true] .buka, .ikon[aria-pressed=false] .tutup { display: none; }
        .kode { display: flex; align-items: center; gap: 4px; }
        .kode img { flex: none; width: 130px; height: 44px; object-fit: fill; border: 1px solid var(--garis); border-radius: 8px; background: #f5f7fa; }
        .kode .ikon { flex: none; width: 40px; }
        .kode input { flex: 1; min-width: 0; }
        .coba { display: block; margin-top: 14px; padding: 13px 18px; border-radius: 10px; background: #fff; color: #1b2a3a; font-weight: 600; text-align: center; text-decoration: none; box-shadow: 0 1px 3px rgba(15, 30, 50, .18); transition: background .15s; } .coba:hover { background: #eef3f9; }
        .kaki { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-top: 24px; }
        .ingat { display: inline-flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; }
        .ingat input { width: 17px; height: 17px; margin: 0; accent-color: var(--aksen); }
        .masuk { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-width: 116px; height: 44px; padding: 0 22px; border: 0; border-radius: 8px; background: var(--aksen); color: var(--aksen-tinta); box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .1); font: inherit; font-weight: 600; cursor: pointer; transition: background .15s, transform .15s; }
        .masuk:hover { background: var(--aksen-gelap); }
        .masuk[disabled] { opacity: .75; cursor: default; }
        .masuk[data-sibuk]::before { content: ""; width: 15px; height: 15px; border: 2px solid currentColor; border-top-color: transparent; border-radius: 50%; animation: putar .7s linear infinite; }
        .ikon:focus-visible, .masuk:focus-visible, a:focus-visible { outline: 2px solid var(--aksen); outline-offset: 2px; }
        .bawah { margin-top: 20px; display: flex; justify-content: space-between; gap: 8px 16px; flex-wrap: wrap; font-size: 13px; color: var(--tinta-redup); }
        .bawah a { color: inherit; text-decoration: none; }
        .bawah span a { font-weight: 600; }
        ::placeholder { color: #94a3b8; opacity: 1; }
        .bawah a:hover { color: var(--tinta); text-decoration: underline; }
        .pesan--goyang { animation: goyang .5s ease-in-out; background: #fef2f2; }
        @keyframes goyang { 0%, 100% { transform: translateX(0); } 15%, 55% { transform: translateX(-9px); } 35%, 75% { transform: translateX(9px); } 90% { transform: translateX(-4px); } }
        @keyframes putar { to { transform: rotate(360deg); } }
        @if(!$tema->sederhana())
        .seni { position: fixed; inset: 0; overflow: hidden; background: linear-gradient(140deg, var(--aksen), var(--kedua)); }
        .seni i, .seni__foto { position: absolute; inset: 0; }
        .seni--polos { background: var(--latar); }
        .seni__foto { width: 100%; height: 100%; object-fit: cover; }
        .seni__foto.buram { inset: -40px; width: calc(100% + 80px); height: calc(100% + 80px); max-width: none; filter: blur(var(--buram)); }
        .seni__warna { background: var(--selubung); opacity: var(--pekat); }
        .seni--pola .seni__motif { background: radial-gradient(circle at 100% 0, transparent 0 180px, rgba(255, 255, 255, .1) 181px 182px, transparent 183px 260px, rgba(255, 255, 255, .08) 261px 262px, transparent 263px 340px, rgba(255, 255, 255, .06) 341px 342px, transparent 343px), radial-gradient(circle at 0 100%, rgba(255, 255, 255, .09) 0 170px, transparent 171px 230px, rgba(255, 255, 255, .06) 231px 232px, transparent 233px), radial-gradient(rgba(255, 255, 255, .16) 1.4px, transparent 1.8px) 0 0 / 24px 24px; }
        .seni--aurora { background: var(--kedua); }
        .seni--aurora .awan { inset: auto; width: 70%; height: 80%; border-radius: 50%; background: radial-gradient(closest-side, var(--aksen), transparent); opacity: .85; animation: hanyut 16s ease-in-out infinite alternate; }
        .seni--aurora .awan:nth-of-type(1) { top: -25%; left: -15%; }
        .seni--aurora .awan:nth-of-type(2) { right: -20%; bottom: -30%; background: radial-gradient(closest-side, var(--tengah), transparent); animation-duration: 21s; animation-direction: alternate-reverse; }
        .seni--aurora .awan:nth-of-type(3) { top: 25%; left: 35%; width: 45%; height: 50%; background: radial-gradient(closest-side, var(--terang), transparent); opacity: .5; animation-duration: 26s; }
        @keyframes hanyut { to { transform: translate(9%, 11%) scale(1.14); } }
        .sapa { position: absolute; right: 0; bottom: 0; left: 0; padding: 110px 48px 48px; color: var(--tinta); }
        .sapa--bayang { background: linear-gradient(transparent, rgba(8, 15, 30, .62) 84px, rgba(8, 15, 30, .8)); }
        .sapa b { display: block; max-width: 15em; font-size: clamp(26px, 3vw, 40px); line-height: 1.18; font-weight: 700; letter-spacing: -.01em; text-wrap: balance; overflow-wrap: anywhere; }
        .sapa span { display: block; max-width: 34em; margin-top: 12px; font-size: 16px; line-height: 1.6; overflow-wrap: anywhere; }
        main { position: relative; --tinta: #1e293b; --tinta-redup: #5b6b82; animation: muncul .45s ease-out both; }
        main .kartu { padding: 0; border: 0; border-radius: 0; background: none; box-shadow: none; }
        main .pesan { background: #f8fafc; box-shadow: none; }
        main .pesan--goyang { background: #fef2f2; }
        @keyframes muncul { from { opacity: 0; transform: translateY(14px); } }
        @endif
        @if(!$tema->sederhana() && in_array($tema->layout, ['tengah', 'kaca', 'spanduk'], true))
        main { max-width: 420px; padding: 32px 30px 24px; border-radius: 18px; background: #fff; box-shadow: 0 24px 60px rgba(8, 15, 30, .28); }
        @endif
        @if($tema->layout === 'kaca')
        main { --tinta: #fff; --tinta-redup: rgba(255, 255, 255, .88); color: #fff; border: 1px solid rgba(255, 255, 255, .28); background: rgba(8, 15, 30, {{ $tema->background === 'polos' || $tema->perluBayangan() ? '.64' : '.36' }}); -webkit-backdrop-filter: blur(18px) saturate(140%); backdrop-filter: blur(18px) saturate(140%); }
        main input[type=text], main input[type=password] { border-color: transparent; background: rgba(255, 255, 255, .95); }
        main .kode .ikon, main .kode .ikon:hover { color: #fff; }
        main .pesan { background: #fff; color: var(--teks); }
        main .masuk { box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .3); }
        main :is(a, .masuk, .kode .ikon):focus-visible { outline-color: #fff; }
        @elseif($tema->layout === 'spanduk')
        body { background: var(--aksen-lembut); }
        .seni { position: absolute; inset: 0 0 auto; height: 46vh; min-height: 300px; border-radius: 0 0 50% 50% / 0 0 56px 56px; }
        main { margin-top: 48px; padding-top: 62px; }
        .merek img, .merek .inisial { position: absolute; top: -44px; left: 50%; width: 88px; height: 88px; max-width: none; margin: 0; border: 5px solid #fff; border-radius: 24px; background-color: #fff; box-shadow: 0 8px 22px rgba(8, 15, 30, .18); transform: translateX(-50%); }
        .merek img { padding: 8px; } .merek .inisial { background-color: var(--aksen); font-size: 34px; }
        @elseif(in_array($tema->layout, ['kiri', 'kanan'], true))
        body { display: grid; grid-template-columns: minmax(0, 1.25fr) minmax(420px, 1fr); align-items: center; justify-items: center; gap: 0; padding: 0; background: #fff; }
        .seni { position: sticky; top: 0; align-self: stretch; justify-self: stretch; height: 100vh; }
        main { max-width: 440px; padding: 40px 30px; }
        .merek { text-align: left; } .merek img, .merek .inisial { margin-left: 0; object-position: left center; }
        @if($tema->layout === 'kanan') body { grid-template-columns: minmax(420px, 1fr) minmax(0, 1.25fr); } .seni { order: 2; } @endif
        @elseif($tema->layout === 'bingkai')
        body { background: radial-gradient(circle at 12% 8%, var(--aksen-lembut), transparent 55%), radial-gradient(circle at 90% 95%, var(--aksen-lembut), transparent 50%), #e9eef5; }
        .bingkai { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); width: 100%; max-width: 980px; min-height: 600px; overflow: hidden; border-radius: 22px; background: #fff; box-shadow: 0 24px 60px rgba(8, 15, 30, .16); animation: muncul .45s ease-out both; }
        .seni { position: relative; inset: auto; } .sapa { padding: 100px 36px 36px; } .sapa b { font-size: 28px; }
        main { align-self: center; max-width: none; padding: 40px 38px; animation: none; }
        .merek { text-align: left; } .merek img, .merek .inisial { margin-left: 0; object-position: left center; }
        @endif
        @if($berpanel)
        @media (max-width: 860px) {
            body { display: flex; flex-direction: column; justify-content: flex-start; padding: 0; background: #fff; }
            .bingkai { display: block; min-height: 0; border-radius: 0; box-shadow: none; }
            .seni { position: relative; top: auto; order: 0; flex: none; width: 100%; height: 210px; }
            .sapa { padding: 60px 22px 42px; } .sapa--bayang { background: linear-gradient(transparent, rgba(8, 15, 30, .64) 50px, rgba(8, 15, 30, .8)); }
            .sapa b { font-size: 24px; } .sapa span { display: none; }
            main { max-width: 460px; margin: -22px auto 0; padding: 26px 20px 30px; border-radius: 22px 22px 0 0; background: #fff; }
            .bingkai main { max-width: none; }
        }
        @endif
        @if($contoh) main { pointer-events: none; } @endif
        @if(!$tema->sederhana()) @media (max-width: 400px) { main { padding-right: 18px !important; padding-left: 18px !important; } main .kode { gap: 0; } main .kode input { padding: 0 8px; } main .kode img { width: 104px !important; } } @endif
        @media (max-width: 400px) { .kartu { padding: 22px 18px; } .kode img { width: 112px; } }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } .pesan--goyang, main, .bingkai, .seni .awan { animation: none !important; } .masuk[data-sibuk]::before { animation-duration: 2s; } }
    </style>
</head>
<body>
@if($tema->layout === 'bingkai')<div class="bingkai">@endif
@if(!$tema->sederhana())
<div class="seni seni--{{ $tema->background }}" @if(!$berpanel) aria-hidden="true" @endif>
    @if($tema->background === 'pola')<i class="seni__motif"></i>@endif
    @if($tema->background === 'aurora')<i class="awan"></i><i class="awan"></i><i class="awan"></i>@endif
    @if($foto)<img class="no-lazy seni__foto {{ $tema->blur ? 'buram' : '' }}" src="{{ $foto }}" alt="" onerror="this.remove()"><i class="seni__warna"></i>@endif
    @if($berpanel)<div class="sapa {{ $tema->perluBayangan() ? 'sapa--bayang' : '' }}"><b>{{ $tema->greeting ?: 'Selamat datang' }}</b><span>{{ $tema->message ?: 'Masuk untuk mengelola ' . $siteTitle . '.' }}</span></div>@endif
</div>
@endif
<main @if($contoh) inert @endif>
    <div class="merek">
        @if($hasLogo)
            <img src="{{ $data['logo'] }}" alt="" onerror="this.style.display='none';this.nextElementSibling.hidden=false;">
        @endif
        <span class="inisial" aria-hidden="true" @if($hasLogo) hidden @endif>{{ mb_strtoupper(mb_substr($siteTitle, 0, 1)) }}</span>
        <h1>{{ $siteTitle }}</h1>
        @if(!empty($data['description']))
            <p>{{ $data['description'] }}</p>
        @endif
    </div>

    @if(get_option('site_maintenance') == 'Y')
        <p class="pesan pesan--awas">Situs sedang dalam mode perbaikan.</p>
    @endif
    @if($info)
        <p class="pesan pesan--info">{{ $info }}</p>
    @endif
    <p class="pesan" id="pesan" role="alert" @if(!$flash) hidden @endif>{{ $flash }}</p>

    <form class="kartu" id="form-masuk" method="POST" action="{{ $data['loginsubmit'] }}">
        @csrf
        <div class="isian">
            <label for="username">Nama pengguna</label>
            <input type="text" id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan nama pengguna" required @if(!$contoh) autofocus @endif
                autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false">
        </div>
        <div class="isian">
            <label for="password">Kata sandi</label>
            <div class="sandi">
                <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                <button type="button" class="ikon" id="lihat-sandi" aria-pressed="false" aria-label="Tampilkan kata sandi">
                    <svg class="buka" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg class="tutup" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.6 5.1A10.700 10.700 0 0 1 12 5c6.400 0 10 7 10 7a17 17 0 0 1-3.200 4M6.600 6.600A16.600 16.600 0 0 0 2 12s3.600 7 10 7a10 10 0 0 0 5.400-1.600M9.900 9.900a3 3 0 0 0 4.200 4.200M3 3l18 18"/></svg>
                </button>
            </div>
        </div>
        <div class="isian">
            <label for="captcha">Kode keamanan</label>
            <div class="kode">
                <img id="gambar-kode" class="no-lazy" src="{{ $contoh ? 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="130" height="44"><text x="65" y="30" text-anchor="middle" font-family="monospace" font-size="24" letter-spacing="5" fill="#c0392b">a7k2m</text></svg>') : captcha_src() }}" width="130" height="44" alt="Gambar kode keamanan">
                <button type="button" class="ikon" id="ganti-kode" aria-label="Ganti gambar kode" title="Ganti gambar kode">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 11a8 8 0 1 0-2.300 6.300M20 4v7h-7"/></svg>
                </button>
                <input type="text" id="captcha" name="captcha" required maxlength="5" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="Ketik kode">
            </div>
        </div>
        <div class="kaki">
            <label class="ingat" title="Tetap masuk di browser ini sampai Anda keluar"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
            <button type="submit" class="masuk" id="tombol-masuk">Masuk</button>
        </div>
    </form>
    @if(!$contoh && \Leazycms\Web\Support\DemoMode::aktif())
        <a href="{{ route('demo.masuk') }}" class="coba">Coba panel admin tanpa kata sandi</a>
    @endif

    <div class="bawah">
        <a href="{{ url('/') }}">&larr; Kembali ke situs</a>
        <span>Dibangun dengan <a href="https://leazycms.web.id" target="_blank" rel="noopener">LeazyCMS</a></span>
    </div>
</main>
@if($tema->layout === 'bingkai')</div>@endif
@if(!$contoh)
<script data-acak>
(function () {
    var ambil = function (id) { return document.getElementById(id); };
    var form = ambil('form-masuk'), pesan = ambil('pesan'), tombol = ambil('tombol-masuk'), gambar = ambil('gambar-kode');
    var nama = ambil('username'), sandi = ambil('password'), kode = ambil('captcha'), lihat = ambil('lihat-sandi');
    var alamat = form.getAttribute('action'), sibuk = false, terakhir = pesan.textContent.replace(/\d+/g, '');

    /* Kesalahan yang sama berturut-turut membuat pesannya bergoyang. Angka diabaikan karena sisa waktu tunggu selalu berubah. */
    function goyangkan() { pesan.classList.remove('pesan--goyang'); void pesan.offsetWidth; pesan.classList.add('pesan--goyang'); }
    function tampilkan(teks) {
        berhentiHitung();
        var jenis = teks.replace(/\d+/g, '');
        pesan.classList.remove('pesan--goyang');
        pesan.textContent = teks;
        pesan.hidden = false;
        if (jenis === terakhir) { goyangkan(); }
        terakhir = jenis;
    }
    /* Hitung mundur memakai jam, bukan jumlah detak, supaya tetap tepat walau tab lama tidak dibuka. */
    var hitungan = null, sampai = 0, untukNama = '';
    function berhentiHitung() { clearInterval(hitungan); hitungan = null; sampai = 0; pesan.classList.remove('pesan--info'); pesan.setAttribute('aria-live', 'assertive'); }
    function sisa() { return Math.max(0, Math.ceil((sampai - Date.now()) / 1000)); }
    function tulisWaktu(detik) {
        if (detik < 60) { return detik + ' detik'; }
        var angka = function (n) { return (n < 10 ? '0' : '') + n; };
        var jam = Math.floor(detik / 3600), menit = Math.floor(detik % 3600 / 60);
        return (jam ? jam + ':' : '') + angka(menit) + ':' + angka(detik % 60);
    }
    function hitungMundur(detik) {
        var bagian = pesan.textContent.split(/\d+ (?:detik|menit)/), waktu = document.createElement('strong');
        sampai = Date.now() + detik * 1000;
        untukNama = nama.value.trim().toLowerCase();
        pesan.setAttribute('aria-live', 'off');
        pesan.textContent = bagian[0];
        pesan.appendChild(waktu);
        pesan.appendChild(document.createTextNode(bagian[1] || ''));
        var detak = function () {
            var tersisa = sisa();
            if (tersisa) { waktu.textContent = tulisWaktu(tersisa); return; }
            terakhir = '';
            tampilkan('Waktu tunggu selesai. Silakan coba masuk lagi.');
            terakhir = '';
            pesan.classList.add('pesan--info');
            if (!kode.value) { segarkan().catch(function () {}); }
        };
        detak();
        hitungan = setInterval(detak, 250);
    }
    function kunci(ya, teks) {
        sibuk = ya; tombol.disabled = ya; tombol.textContent = teks || 'Masuk';
        if (ya) { tombol.setAttribute('data-sibuk', ''); } else { tombol.removeAttribute('data-sibuk'); }
    }
    function perbarui(data) {
        if (data.token) { form.elements._token.value = data.token; }
        if (data.captcha) { gambar.src = data.captcha; kode.value = ''; }
    }
    function minta(opsi) {
        opsi.credentials = 'same-origin';
        opsi.headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        return fetch(alamat, opsi).then(function (jawaban) {
            return jawaban.json().catch(function () { return {}; }).then(function (data) { return { status: jawaban.status, data: data }; });
        });
    }
    function segarkan() {
        return minta({ cache: 'no-store' }).then(function (hasil) {
            if (hasil.data.redirect) { window.location.replace(hasil.data.redirect); return; }
            if (!hasil.data.token) { throw new Error('gagal'); }
            perbarui(hasil.data);
        });
    }
    function gagalTerhubung() { tampilkan('Server belum bisa dihubungi. Periksa koneksi internet, lalu coba lagi.'); }

    nama.addEventListener('input', function () { nama.value = nama.value.replace(/\s+/g, ''); });
    lihat.addEventListener('click', function () {
        var tampil = sandi.type === 'password';
        sandi.type = tampil ? 'text' : 'password';
        lihat.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        lihat.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        sandi.focus();
    });
    ambil('ganti-kode').addEventListener('click', function () { segarkan().then(function () { kode.focus(); }).catch(gagalTerhubung); });

    form.addEventListener('submit', function (kejadian) {
        kejadian.preventDefault();
        if (sibuk) { return; }
        /* Masih harus menunggu untuk akun yang sama: tidak perlu bertanya ke server lagi. */
        if (sisa() && untukNama === nama.value.trim().toLowerCase()) { goyangkan(); return; }
        [nama, sandi, kode].forEach(function (isian) { isian.removeAttribute('aria-invalid'); });
        var isi = new FormData(form);
        kunci(true, 'Memeriksa');
        minta({ method: 'POST', body: isi }).then(function (hasil) {
            var data = hasil.data;
            if (data.redirect) {
                kunci(true, 'Membuka');
                window.location.replace(data.redirect);
                return;
            }
            kunci(false);
            if (hasil.status === 419) {
                return segarkan().then(function () {
                    tampilkan('Halaman ini terlalu lama terbuka. Kode keamanan sudah diganti, silakan ketik kode yang baru.');
                    kode.focus();
                });
            }
            perbarui(data);
            tampilkan(data.message || 'Belum bisa masuk (kode ' + hasil.status + '). Coba lagi beberapa saat.');
            if (data.wait > 0) { hitungMundur(data.wait); }
            var tujuan = data.field === 'captcha' ? kode : (data.field === 'password' ? sandi : null);
            if (tujuan) { tujuan.setAttribute('aria-invalid', 'true'); tujuan.focus(); tujuan.select(); }
        }).catch(function () { kunci(false); gagalTerhubung(); });
    });

    /* Kembali dari halaman lain lewat tombol "mundur": token dan kode yang tersimpan sudah tidak berlaku. */
    window.addEventListener('pageshow', function (kejadian) {
        if (kejadian.persisted) { kunci(false); segarkan().catch(function () {}); }
    });
})();
</script>
@endif
@if(!$contoh && str_contains((string) ($data['logo'] ?? ''), '/logo.webp'))@include('cms::layouts.logo-warna', ['warna' => \Leazycms\Web\Support\LogoMaker::tersimpan()->nilai('logo_title_color')])@endif
</body>
</html>
