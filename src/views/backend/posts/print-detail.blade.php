{{--
    Cetakan PDF satu data (dompdf). Tersedia: $post, $module, $data, $title.
    Template bisa memakai desain sendiri lewat berkas {modul}.print.blade.php.

    Batasan dompdf yang perlu diingat saat menyunting:
    - Jangan reset margin lewat '*': margin @page ikut hilang dan isi terpotong di tepi kertas.
    - Baris tabel tidak bisa dipecah antarhalaman: teks panjang harus di luar tabel, kalau tidak sebagian isinya hilang.
--}}
@php
    $clean = fn($text) => trim((string) $text);

    // Kop
    $siteName = get_option('nama_organisasi') ?: config('app.name');
    $logo = get_option('logo_organisasi') ? media(get_option('logo_organisasi'))->url() : media(get_option('logo'))->url();
    $contact = implode('  |  ', array_filter([$clean(get_option('alamat')), get_option('telepon') ? 'Telp. ' . $clean(get_option('telepon')) : null]));

    // Identitas
    $dataField = (array) ($post->data_field ?? []);
    $noReg = $dataField['no_pendaftaran'] ?? $dataField['nomor_pendaftaran'] ?? $dataField['kode_pendaftaran'] ?? null;
    $titleLabel = $module->datatable->data_title ?? 'Judul';
    $photo = !empty($post->media) ? $post->thumbnail : null;
    $photo = $photo === noimage() ? null : $photo;

    // Field modul dalam bentuk seragam: [label, kunci, meta]
    $fields = collect($module->form->custom_field ?? [])->map(function ($row) {
        $row = (array) $row;
        $meta = $row[1] ?? [];
        return [$row[0] ?? '', _us($row[0] ?? ''), is_string($meta) ? ['type' => $meta] : (array) $meta];
    });
    if ($fields->isEmpty()) {
        $fields = collect($dataField)
            ->except(['no_pendaftaran', 'nomor_pendaftaran', 'kode_pendaftaran', 'id_pendaftaran', 'last_editor', 'captcha', '_captcha'])
            ->map(fn($value, $key) => [\Illuminate\Support\Str::headline($key), $key, []])->values();
    }

    // Status yang diisi petugas (mis. 'Status Laporan') lebih berarti daripada status terbit
    $statusField = $fields->first(fn($f) => !empty($f[2]['admin_only']) && str_starts_with($f[1], 'status'));
    if ($statusField) {
        $choices = array_values((array) (is_array($statusField[2]['type'] ?? null) ? $statusField[2]['type'] : ($statusField[2]['options'] ?? [])));
        $statusLabel = $statusField[0];
        $statusText = custom_field_text($dataField[$statusField[1]] ?? null, $statusField[2]) ?: ($choices[0] ?? 'Belum diisi');
    } else {
        $statusLabel = 'Status Data';
        $statusText = $post->status === 'publish' ? 'Dipublikasi' : 'Draft';
    }

    $identity = array_filter([
        $titleLabel => $noReg && $clean($post->title) !== $clean($noReg) ? $post->title : null,
        'Kategori' => $post->category?->name,
        is_string($module->form->post_parent[0] ?? null) ? $module->form->post_parent[0] : 'Induk' => $post->parent?->title,
        'Dibuat pada' => $post->created_at?->translatedFormat('d F Y, H:i'),
        $statusLabel => $statusText,
    ]);

    // Berkas: gambar ditampilkan, selain itu cukup ditandai karena nama berkasnya acak
    $fileCell = function ($path) {
        $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])
            ? ['image', media($path)->url() ?: null]
            : ['text', 'Terlampir' . ($ext ? ' (' . strtoupper($ext) . ')' : '')];
    };

    // Susun isian menjadi potongan: judul bagian, tabel, atau teks panjang di luar tabel
    $blocks = [];
    foreach ($fields as [$label, $key, $meta]) {
        $type = $meta['type'] ?? 'text';
        if ($type === 'break') {
            $blocks[] = ['heading', $label];
            continue;
        }
        if ($statusField && $key === $statusField[1]) {
            continue;
        }
        $value = $dataField[$key] ?? $dataField[$label] ?? null;
        if (in_array($type, ['file', 'image'], true) || (is_string($value) && str_starts_with($value, '/media/'))) {
            $cell = is_string($value) && $value !== '' ? $fileCell($value) : ['text', ''];
        } else {
            $cell = ['text', custom_field_text($value, $meta)];
            if (mb_strlen($cell[1]) > 500 || substr_count($cell[1], "\n") > 7) {
                $blocks[] = ['long', $label, array_filter(array_map('trim', explode("\n", $cell[1])), 'strlen')];
                continue;
            }
        }
        $last = array_key_last($blocks);
        if ($last === null || $blocks[$last][0] !== 'rows') {
            $blocks[] = ['rows', []];
            $last = array_key_last($blocks);
        }
        $blocks[$last][1][] = [$label, ...$cell];
    }
    if ($blocks && $blocks[0][0] !== 'heading') {
        array_unshift($blocks, ['heading', 'Rincian Data']);
    }

    // Data berulang, mis. riwayat prestasi
    $loopColumns = collect($module->form->looping_data ?? [])->map(fn($c) => (array) $c)->reject(fn($c) => ($c[0] ?? 'Sort') === 'Sort')->values();
    $loopRows = $loopColumns->isEmpty() ? collect() : collect($post->data_loop ?? [])->map(fn($r) => (array) $r);

    // Atribut dibuang supaya gaya tempelan dari editor tidak merusak cetakan
    $content = preg_replace('/<(\w+)[^>]*>/', '<$1>', strip_tags((string) $post->content, '<p><br><ul><ol><li><strong><em><b><i>'));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>{{ $post->title ?? 'Detail Data' }}</title>
    <style>
        @page { margin: 1.5cm 1.8cm 2cm 1.8cm; }

        body, body * { margin: 0; padding: 0; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9pt; line-height: 1.45; color: #1f2937; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }

        .footer { position: fixed; left: 0; right: 0; bottom: -1.1cm; border-top: 1px solid #d1d5db; padding-top: 5px; font-size: 7pt; color: #6b7280; }
        .footer .page { text-align: right; }
        .footer .page:after { content: "Halaman " counter(page); }

        .kop td { vertical-align: middle; }
        .kop .logo { width: 70px; }
        .kop .logo img { max-width: 60px; max-height: 60px; }
        .kop .name { font-size: 14pt; font-weight: bold; line-height: 1.25; color: #111827; text-transform: uppercase; }
        .kop .contact { font-size: 8pt; color: #4b5563; margin-top: 3px; }
        .kop-line { border-top: 2px solid #111827; border-bottom: 1px solid #111827; height: 2px; margin: 10px 0 18px; }

        .doc-title { font-size: 12pt; font-weight: bold; text-align: center; text-transform: uppercase; color: #111827; margin-bottom: 16px; }

        .identity { margin-bottom: 6px; }
        .identity .number-label { font-size: 8pt; color: #6b7280; }
        .identity .number { font-size: 14pt; font-weight: bold; color: #0f766e; margin-bottom: 8px; }
        .identity .pairs td { padding: 2px 0; }
        .identity .pairs .label { width: 34%; color: #6b7280; }
        .identity .pairs .value { font-weight: bold; color: #111827; }
        .identity .photo { width: 125px; text-align: right; }
        .identity .photo img { max-width: 113px; max-height: 151px; border: 1px solid #d1d5db; }

        .heading { font-size: 9.5pt; font-weight: bold; color: #0f766e; margin: 16px 0 6px; page-break-after: avoid; }

        .rows td, .rows th { border: 1px solid #d1d5db; padding: 4px 9px 7px; word-wrap: break-word; }
        .rows th { background-color: #f3f4f6; font-size: 8.5pt; color: #374151; }
        .rows .label { width: 34%; background-color: #f9fafb; color: #4b5563; }
        .rows tr { page-break-inside: avoid; }
        .rows img { max-width: 260px; max-height: 190px; margin-top: 4px; }

        .long { border-left: 2px solid #d1d5db; padding: 2px 0 4px 10px; margin: 10px 0; }
        .long .label { color: #4b5563; margin-bottom: 4px; page-break-after: avoid; }
        .long p, .content p { margin-bottom: 5px; }
        .content ul, .content ol { margin: 0 0 5px 18px; }

        .sign { margin-top: 28px; page-break-inside: avoid; }
        .sign .box { width: 210px; text-align: center; }
        .sign .space { height: 62px; }
        .sign .name { font-weight: bold; color: #111827; border-top: 1px solid #374151; padding-top: 4px; }
    </style>
</head>

<body>
    <div class="footer">
        <table>
            <tr>
                <td>Dicetak dari {{ $siteName }} pada {{ now()->translatedFormat('d F Y, H:i') }}</td>
                <td class="page"></td>
            </tr>
        </table>
    </div>

    {{-- Kop --}}
    <table class="kop">
        <tr>
            @if($logo)
                <td class="logo"><img src="{{ $logo }}" alt=""></td>
            @endif
            <td>
                <div class="name">{{ $siteName }}</div>
                @if($contact)
                    <div class="contact">{{ $contact }}</div>
                @endif
            </td>
        </tr>
    </table>
    <div class="kop-line"></div>

    <div class="doc-title">Lembar Data {{ $module->title ?? $module->name }}</div>

    {{-- Identitas dan foto --}}
    <table class="identity">
        <tr>
            <td>
                <div class="number-label">{{ $noReg ? 'Nomor Registrasi' : $titleLabel }}</div>
                <div class="number">{{ $noReg ?: ($post->title ?? '-') }}</div>
                <table class="pairs">
                    @foreach($identity as $label => $value)
                        <tr>
                            <td class="label">{{ $label }}</td>
                            <td class="value">{{ $value }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            @if($photo)
                <td class="photo"><img src="{{ $photo }}" alt=""></td>
            @endif
        </tr>
    </table>

    {{-- Isian formulir --}}
    @foreach($blocks as $block)
        @if($block[0] === 'heading')
            <div class="heading">{{ $block[1] }}</div>
        @elseif($block[0] === 'long')
            <div class="long">
                <div class="label">{{ $block[1] }}</div>
                @foreach($block[2] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        @else
            <table class="rows">
                @foreach($block[1] as [$label, $kind, $value])
                    <tr>
                        <td class="label">{{ $label }}</td>
                        <td>
                            @if($kind === 'image' && $value)
                                <img src="{{ $value }}" alt="">
                            @else
                                {!! nl2br(e($value ?: '-')) !!}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    @endforeach

    {{-- Data berulang --}}
    @if($loopRows->isNotEmpty())
        <div class="heading">{{ $module->form->looping_name ?: 'Data Tambahan' }}</div>
        <table class="rows">
            <thead>
                <tr>
                    @foreach($loopColumns as $column)
                        <th>{{ $column[0] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($loopRows as $row)
                    <tr>
                        @foreach($loopColumns as $column)
                            @php $cell = $row[_us($column[0])] ?? null; @endphp
                            <td>{{ (is_string($cell) && str_starts_with($cell, '/media/') ? 'Terlampir' : custom_field_text($cell, ['type' => $column[1] ?? 'text'])) ?: '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(trim(strip_tags($content)) !== '')
        <div class="heading">Keterangan</div>
        <div class="content">{!! $content !!}</div>
    @endif

    {{-- Tanda tangan petugas yang mencetak --}}
    <table class="sign">
        <tr>
            <td></td>
            <td class="box">
                <div>{{ now()->translatedFormat('d F Y') }}</div>
                <div>Petugas,</div>
                <div class="space"></div>
                <div class="name">{{ auth()->user()?->name ?? 'Administrator' }}</div>
            </td>
        </tr>
    </table>
</body>

</html>
