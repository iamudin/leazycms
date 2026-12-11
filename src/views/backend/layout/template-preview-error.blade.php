{{-- Halaman galat di jendela pratinjau editor template. Data: Support/TemplatePreview.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kesalahan kode</title>
    <style>
        body { margin: 0; padding: clamp(1.25rem, 5vw, 3.5rem); background: #191a21; color: #f8f8f2; font: 16px/1.6 system-ui, sans-serif; }
        main { max-width: 820px; margin: 0 auto; }
        h1 { margin: 0 0 .5rem; font-size: 1.6rem; line-height: 1.25; text-wrap: balance; }
        .where { margin: 0 0 1.25rem; color: #c9cdea; }
        .message { margin: 0 0 1.5rem; padding: .9rem 1.1rem; border-radius: 10px; background: #44222b; color: #ffd9de; overflow-wrap: anywhere; }
        ol { margin: 0 0 1.5rem; padding: .6rem 0; border-radius: 10px; background: #282a36; list-style: none; overflow-x: auto; font: 14px/1.7 ui-monospace, Menlo, Consolas, monospace; }
        li { display: flex; gap: 1rem; width: max-content; min-width: 100%; padding: 0 1rem; box-sizing: border-box; white-space: pre; }
        li span { flex: none; width: 3ch; text-align: right; color: #a7add0; user-select: none; }
        li[aria-current] { background: #5a2b36; }
        .hint { color: #c9cdea; }
    </style>
</head>
<body>
    <main>
        <h1>Halaman belum bisa ditampilkan karena ada kesalahan kode</h1>
        @if($file)
            <p class="where">{{ $file }}{{ $line ? ", baris $line" : '' }}</p>
        @endif
        <p class="message">{{ $message }}</p>
        @if($excerpt)
            <ol>
                @foreach($excerpt as $number => $code)
                    <li @if($number === $line) aria-current="true" @endif><span>{{ $number }}</span><code>{{ $code }}</code></li>
                @endforeach
            </ol>
        @endif
        <p class="hint">Perbaiki kodenya di editor. Halaman ini memuat ulang sendiri.</p>
    </main>
</body>
</html>
