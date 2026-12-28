{{-- Pintu masuk panel website demo. Spasi diringkas saat dikirim, jadi jangan pakai komentar "//" di skrip. --}}
@php $logo = !empty($data['logo']) && $data['logo'] !== noimage() ? $data['logo'] : null; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Coba panel admin - {{ $data['title'] ?: tenant()->name }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; display: grid; place-items: center; padding: 28px 16px; background: #0f2a43; color: #1b2a3a; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        main { width: 100%; max-width: 520px; padding: 34px 32px 28px; border-radius: 18px; background: #fff; box-shadow: 0 24px 60px rgba(4, 16, 30, .35); }
        .merek { display: flex; align-items: center; gap: 12px; margin-bottom: 22px; font-weight: 600; overflow-wrap: anywhere; }
        .merek img { max-width: 150px; height: 40px; object-fit: contain; }
        h1 { margin: 0 0 8px; font-size: 27px; line-height: 1.2; letter-spacing: -.015em; text-wrap: balance; }
        p { margin: 0; color: #526376; }
        ul { list-style: none; margin: 24px 0 26px; padding: 0; border-top: 1px solid #e3e9f0; }
        li { display: flex; gap: 14px; align-items: flex-start; padding: 13px 0; border-bottom: 1px solid #e3e9f0; font-size: 15px; }
        li svg { flex: none; width: 22px; height: 22px; margin-top: 1px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
        li:nth-child(1) svg { color: #15803d; } li:nth-child(2) svg { color: #b45309; } li:nth-child(3) svg { color: #1d5fa8; }
        button { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 50px; padding: 0 20px; border: 0; border-radius: 11px; background: #1d5fa8; color: #fff; font: inherit; font-weight: 650; cursor: pointer; transition: background .15s; }
        button:hover { background: #164a85; }
        button[disabled] { opacity: .75; cursor: default; }
        :is(a, button):focus-visible { outline: 3px solid #f0a92b; outline-offset: 2px; }
        .bawah { display: flex; flex-wrap: wrap; gap: 8px 20px; justify-content: space-between; margin-top: 18px; font-size: 14.5px; }
        .bawah a { color: #1d5fa8; text-decoration: none; } .bawah a:hover { text-decoration: underline; }
        @media (max-width: 480px) { main { padding: 26px 20px 22px; } h1 { font-size: 23px; } }
    </style>
</head>
<body>
<main>
    <div class="merek">@if($logo)<img class="no-lazy" src="{{ url($logo) }}" alt="">@endif<span>{{ $data['title'] ?: tenant()->name }}</span></div>
    <h1>Coba panel adminnya langsung</h1>
    <p>Lihat bagaimana website ini dikelola. Tidak perlu mendaftar atau mengisi kata sandi.</p>
    <ul>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Anda bisa menambah konten dan gambar, lalu melihat hasilnya di website. Hanya Anda yang melihatnya.</span></li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span>Data baru terhapus sendiri {{ $menit }} menit setelah terakhir disimpan.</span></li>
        <li><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg><span>Data contoh dan pengaturan bisa dilihat, tetapi tidak bisa diubah.</span></li>
    </ul>
    <form method="post" action="{{ route('demo.masuk') }}" onsubmit="this.querySelector('button').disabled=true">
        @csrf
        <button type="submit">Masuk ke panel demo</button>
    </form>
    <div class="bawah"><a href="{{ url('/') }}">Lihat websitenya</a>@if($daftar)<a href="{{ $daftar }}">Buat website saya</a>@endif</div>
</main>
<script>window.addEventListener('pageshow', function () { document.querySelector('button').disabled = false; });</script>
</body>
</html>
