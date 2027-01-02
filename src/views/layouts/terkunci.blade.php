{{-- Halaman kode akses. Berdiri sendiri: isi, ringkasan, dan gambar tulisannya tidak ikut dikirim. --}}
@php
    $situs = get_option('site_title') ?: request()->getHost();
    $unggahan = \Leazycms\Web\Support\LogoMaker::unggahan();
    $buatan = \Leazycms\Web\Support\LogoMaker::siap() && (get_option('logo_source') !== 'unggah' || !$unggahan);
    $logo = $buatan ? \Leazycms\Web\Support\LogoMaker::alamat() : $unggahan;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $judul }} - {{ $situs }}</title>
<link rel="icon" href="{{ url(get_option('favicon') ? 'favicon.icon' : 'favicon.ico') }}">
<style>
*{box-sizing:border-box}
body{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;min-height:100dvh;margin:0;padding:32px 20px;background:#f4f6f8;color:#111827;font:16px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}
.situs{display:block;margin-bottom:24px;color:#111827;font-size:18px;font-weight:700;text-align:center;text-decoration:none}
.situs img{display:block;max-width:220px;max-height:52px;width:auto;height:auto}
main{width:100%;max-width:400px;padding:32px;border-radius:14px;background:#fff;box-shadow:0 1px 2px rgba(17,24,39,.06),0 8px 28px rgba(17,24,39,.07)}
h1{margin:0 0 8px;font-size:21px;line-height:1.35;overflow-wrap:anywhere;text-wrap:balance}
p{margin:0;color:#4b5563}
label{display:block;margin:24px 0 6px;font-size:14px;font-weight:600}
input{display:block;width:100%;height:56px;padding:0 0 0 .5em;border:1px solid #9ca3af;border-radius:10px;background:#fff;color:#111827;font:600 26px/1 ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;letter-spacing:.5em;text-align:center}
input:focus{border-color:#111827;outline:3px solid rgba(17,24,39,.16)}
input[aria-invalid]{border-color:#b91c1c}
.galat{margin-top:8px;color:#b91c1c;font-size:14px}
button{width:100%;height:48px;margin-top:16px;border:0;border-radius:10px;background:#111827;color:#fff;font:inherit;font-weight:600;cursor:pointer}
button:hover{background:#374151}
button:focus-visible,a:focus-visible{outline:3px solid #2563eb;outline-offset:3px}
input:disabled,button:disabled{opacity:.5;cursor:not-allowed}
.bantuan{margin-top:20px;font-size:14px}
.pulang{margin-top:24px;color:#4b5563;font-size:14px;text-underline-offset:3px}
@media (max-width:480px){main{padding:24px 20px}}
</style>
</head>
<body>
<a class="situs" href="{{ url('/') }}">@if($logo)<img src="{{ $logo }}" alt="{{ $situs }}">@else{{ $situs }}@endif</a>
<main>
<h1>{{ $judul }}</h1>
<p>Halaman ini dibatasi. Masukkan kode akses untuk membukanya.</p>
<form method="post" action="{{ url()->current() }}">
@csrf
<label for="kode">Kode akses (4 angka)</label>
<input id="kode" name="secret_key" type="text" inputmode="numeric" maxlength="4" autocomplete="off" required @if($ditahan) disabled @else autofocus @endif @if($galat) aria-invalid="true" aria-describedby="galat" @endif oninput="this.value=this.value.replace(/\D/g,'')">
@if($galat)<p class="galat" id="galat" role="alert">{{ $galat }}</p>@endif
<button type="submit" @disabled($ditahan)>Buka halaman</button>
</form>
<p class="bantuan">Belum punya kode? Minta ke pengelola website ini.</p>
</main>
<a class="pulang" href="{{ url('/') }}">Kembali ke beranda</a>
</body>
</html>
