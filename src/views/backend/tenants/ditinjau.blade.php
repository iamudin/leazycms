<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pesan }}</title>
    <style>
        * { box-sizing: border-box; }
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 24px; background: #f4f6f8; color: #1f2937; font: 16px/1.6 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 460px; text-align: center; }
        svg { width: 56px; height: 56px; color: #2563eb; }
        h1 { margin: 16px 0 8px; font-size: 26px; line-height: 1.25; text-wrap: balance; }
        p { margin: 0; color: #4b5563; }
        .alamat { margin-top: 20px; color: #6b7280; font-size: 14px; overflow-wrap: anywhere; }
        button { min-height: 44px; margin-top: 20px; padding: 0 22px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #1f2937; font: inherit; font-weight: 600; cursor: pointer; }
        button:hover { background: #f1f5f9; }
        button:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
    </style>
</head>
<body>
<main>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($ditolak)<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>@else<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@endif</svg>
    <h1>{{ rtrim($pesan, '.') }}</h1>
    <p>{{ $rincian ?? ($ditolak ? 'Periksa lagi alamat yang Anda buka.' : 'Silakan kembali lagi nanti.') }}</p>
    <p class="alamat">{{ request()->getHost() }}</p>
    @isset($pemilik)<form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>@endisset
</main>
</body>
</html>
