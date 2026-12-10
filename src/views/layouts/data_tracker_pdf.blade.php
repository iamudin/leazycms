<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $post->title }}</title>
    <style>
        @page {
            margin: 1.8cm 1.8cm 1.8cm 1.8cm;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.5;
            color: #1f2937;
            margin: 0;
        }

        .site-name {
            font-size: 14pt;
            font-weight: bold;
            color: #0f172a;
            text-align: center;
        }

        .site-desc {
            font-size: 8.5pt;
            color: #475569;
            text-align: center;
            margin-top: 2px;
        }

        .divider {
            border-top: 2px solid #0f172a;
            margin: 10px 0 16px 0;
        }

        .doc-title {
            font-size: 12pt;
            font-weight: bold;
            text-align: center;
            color: #0f172a;
            margin-bottom: 14px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td {
            padding: 7px 9px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }

        td.label {
            width: 32%;
            background-color: #f8fafc;
            color: #475569;
        }

        td.value {
            color: #0f172a;
            word-wrap: break-word;
        }

        .status {
            font-size: 11pt;
            font-weight: bold;
        }

        .long {
            margin-top: 14px;
        }

        .long .label {
            color: #475569;
            margin-bottom: 4px;
            page-break-after: avoid;
        }

        .long p {
            margin: 0 0 5px 0;
        }

        .note {
            margin-top: 14px;
            font-size: 8pt;
            color: #64748b;
        }
    </style>
</head>

<body>
    @php
        $siteDescription = get_option('site_description');
        // Baris tabel tidak bisa dipecah antarhalaman, jadi teks panjang dicetak di luar tabel supaya isinya utuh
        [$longFields, $shortFields] = collect($fields_data)->filter(fn($v) => $v !== '')
            ->partition(fn($v) => mb_strlen($v) > 500 || substr_count($v, "\n") > 7);
    @endphp
    <div class="site-name">{{ get_option('nama_organisasi') ?: config('app.name') }}</div>
    @if($siteDescription)
        <div class="site-desc">{{ get_option('alamat') . ' | Telp. ' . get_option('telepon') }}</div>
    @endif
    <div class="divider"></div>

    <div class="doc-title">Hasil Cek Status {{ $mod->title }}</div>

    <table>
        <tr>
            <td class="label">Kode / Judul</td>
            <td class="value"><strong>{{ $post->title }}</strong></td>
        </tr>
        <tr>
            <td class="label">Status</td>
            <td class="value status">{{ $status_text }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Masuk</td>
            <td class="value">{{ $post->created_at ? $post->created_at->translatedFormat('d F Y, H:i') : '-' }}</td>
        </tr>
        @if(!empty($post->category))
            <tr>
                <td class="label">Kategori</td>
                <td class="value">{{ is_object($post->category) ? $post->category->name : $post->category }}</td>
            </tr>
        @endif
        @foreach($shortFields as $label => $value)
            <tr>
                <td class="label">{{ $label }}</td>
                <td class="value">{!! nl2br(e($value)) !!}</td>
            </tr>
        @endforeach
    </table>

    @foreach($longFields as $label => $value)
        <div class="long">
            <div class="label">{{ $label }}</div>
            @foreach(array_filter(array_map('trim', explode("\n", $value)), 'strlen') as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    @endforeach

    <div class="note">Diunduh pada {{ now()->translatedFormat('d F Y, H:i') }}. Status dapat berubah setelah tanggal
        ini.</div>
</body>

</html>