{{--
    Cetakan satu data: halaman siap cetak di browser, dan PDF (dompdf, $pdf = true). Wajib: $post, $module.
    Template bisa memakai desain sendiri lewat berkas {modul}.print.blade.php.

    Batasan dompdf yang perlu diingat saat menyunting:
    - Jangan reset margin lewat '*': margin @page ikut hilang dan isi terpotong di tepi kertas.
    - Baris tabel tidak bisa dipecah antarhalaman: teks panjang harus di luar tabel, kalau tidak sebagian isinya hilang.
    - Gambar wajib berkelas no-lazy, kalau tidak yang tercetak hanya gambar sementara.
--}}
@php
    use Leazycms\Web\Support\PostDetailPrint;
    use Leazycms\Web\Support\PostPreview;

    $pdf ??= true;
    $kertas ??= 'A4 portrait';
    $mendatar = false;
    $kop ??= true;
    $ttd ??= null;
    $kosong ??= true;
    $bagian ??= array_keys(PostDetailPrint::bagian($module));
    $ada = fn ($k) => in_array($k, $bagian, true);

    $data = (array) ($post->data_field ?? []);
    $rapi = fn ($t) => trim(html_entity_decode(strip_tags((string) $t), ENT_QUOTES, 'UTF-8'));
    $judulData = $rapi($post->title) ?: 'Tanpa judul';
    $naskah = $ada('naskah') ? PostDetailPrint::naskah($post) : '';
    // Tulisan (berita, halaman) dicetak seperti artikel; data formulir seperti lembar isian
    $artikel = PostPreview::punyaHalaman($module) && !empty($module->form->editor);
    $judul = trim((string) ($judul ?? '')) ?: ($artikel ? $judulData : 'Lembar Data ' . ($module->title ?? $module->name));

    $foto = $ada('gambar') && !empty($post->media) ? $post->thumbnail : null;
    $foto = $foto === noimage() ? null : $foto;
    $labelJudul = $module->datatable->data_title ?? 'Judul';
    $nomor = $data['no_pendaftaran'] ?? $data['nomor_pendaftaran'] ?? $data['kode_pendaftaran'] ?? null;
    $nomor = is_scalar($nomor) && trim((string) $nomor) !== '' ? trim((string) $nomor) : null;

    // Isian: judul bagian, baris label dan nilai, atau teks panjang di luar tabel
    $isian = PostPreview::isian($post, $module);
    if (!$isian && empty($module->form->custom_field)) {
        $lain = collect($data)->except(['no_pendaftaran', 'nomor_pendaftaran', 'kode_pendaftaran', 'id_pendaftaran', 'last_editor', 'captcha', '_captcha']);
        $isian = [['judul' => null, 'isi' => $lain->map(fn ($v, $k) => ['label' => \Illuminate\Support\Str::headline($k), 'jenis' => ($t = custom_field_text($v)) === '' ? 'kosong' : (str_starts_with($t, '/media/') ? 'berkas' : 'teks'), 'nilai' => str_starts_with($t, '/media/') ? strtoupper(pathinfo($t, PATHINFO_EXTENSION)) : $t, 'url' => null])->values()->all()]];
    }

    // Status yang diisi petugas (mis. 'Status Laporan') lebih berarti daripada status terbit
    $kolomStatus = collect((array) ($module->form->custom_field ?? []))->map(fn ($b) => array_values((array) $b))
        ->first(fn ($b) => str_starts_with(_us((string) ($b[0] ?? '')), 'status') && !empty(((array) ($b[1] ?? []))['admin_only']));
    $status = ['Status', $post->status === 'publish' ? 'Terbit' : 'Draf'];
    if ($kolomStatus) {
        $meta = (array) $kolomStatus[1];
        $pilihan = array_values((array) (is_array($meta['type'] ?? null) ? $meta['type'] : ($meta['options'] ?? [])));
        $status = [$kolomStatus[0], custom_field_text($data[_us($kolomStatus[0])] ?? null, $meta) ?: ($pilihan[0] ?? 'Belum diisi')];
    }

    $potongan = [];
    foreach ($ada('isian') ? $isian : [] as $b) {
        $isi = [];
        foreach ($b['isi'] as $n) {
            if (($kolomStatus && $n['label'] === $kolomStatus[0] && $ada('keterangan')) || ($n['jenis'] === 'kosong' && !$kosong)) {
                continue;
            }
            $panjang = $n['jenis'] === 'teks' && (mb_strlen($n['nilai']) > 500 || substr_count($n['nilai'], "\n") > 7);
            $akhir = array_key_last($isi);
            if ($panjang) {
                $isi[] = ['panjang', $n['label'], array_filter(array_map('trim', explode("\n", $n['nilai'])), 'strlen')];
            } elseif ($akhir !== null && $isi[$akhir][0] === 'baris') {
                $isi[$akhir][1][] = $n;
            } else {
                $isi[] = ['baris', [$n]];
            }
        }
        if ($isi) {
            $potongan[] = [$b['judul'] ?: 'Rincian data', $isi];
        }
    }
    $berulang = $ada('berulang') ? PostPreview::berulang($post, $module) : ['kolom' => [], 'baris' => []];

    $keterangan = array_filter($ada('keterangan') ? [
        $labelJudul => !$artikel && $nomor && $nomor !== $judulData ? $judulData : null,
        is_string($module->form->post_parent[0] ?? null) ? $module->form->post_parent[0] : 'Induk' => $rapi($post->parent?->title),
        'Kategori' => $rapi($post->category?->name),
        'Tag' => $rapi($post->tags?->pluck('name')->implode(', ')),
        'Penulis' => $artikel ? $rapi($post->user?->name) : null,
        'Tanggal' => $post->created_at?->locale('id')->translatedFormat('j F Y, H:i'),
        $status[0] => $status[1],
        'Alamat' => $artikel && $post->status === 'publish' ? $post->link : null,
    ] : [], fn ($v) => filled($v));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $artikel || $judulData === 'Tanpa judul' ? $judul : $judul . ' - ' . $judulData }}</title>
    <style>
        @include('cms::backend.posts.print-gaya')
        body { font-family: {!! $pdf ? "'DejaVu Sans'" : 'Arial, Helvetica' !!}, sans-serif; font-size: {{ $pdf ? '9pt' : '10.5pt' }}; line-height: 1.5; color: #111; background: #fff; }
        .lembar h1 { margin-bottom: 14px; font-size: 14pt; line-height: 1.35; text-align: center; }
        .lembar.artikel h1 { font-size: 17pt; text-align: left; }
        .lembar h2 { margin: 18px 0 6px; font-size: 11pt; page-break-after: avoid; }
        .label-nomor { font-size: 9pt; color: #555; }
        .nomor { margin-bottom: 8px; font-size: 14pt; font-weight: bold; line-height: 1.35; overflow-wrap: anywhere; }
        .pasangan td { padding: 2px 0; } .pasangan .label { width: 26%; padding-right: 10px; color: #555; } .pasangan .nilai { overflow-wrap: anywhere; }
        .photo { width: 125px; text-align: right; } .photo img { max-width: 113px; max-height: 151px; border: 1px solid #aaa; }
        .sampul { margin: 12px 0; text-align: center; } .sampul img { max-width: 100%; max-height: 330px; }
        .baris td, .baris th { padding: 5px 9px; border: 1px solid #999; word-wrap: break-word; overflow-wrap: anywhere; }
        .baris th { background: #e8ecf1; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .baris thead { display: table-header-group; }
        .baris .label { width: 32%; background: #f3f5f8; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .baris tr { page-break-inside: avoid; }
        .baris img { max-width: 260px; max-height: 190px; }
        .panjang { margin: 10px 0; } .panjang .label { margin-bottom: 4px; font-weight: bold; page-break-after: avoid; } .panjang p { margin-bottom: 5px; }
        .naskah { margin-top: 12px; overflow-wrap: anywhere; }
        .naskah p, .naskah ul, .naskah ol, .naskah blockquote, .naskah table, .naskah figure { margin-bottom: 9px; }
        .naskah ul, .naskah ol { padding-left: 24px; } .naskah li { margin-bottom: 3px; }
        .naskah h3 { margin: 14px 0 6px; font-size: 12pt; page-break-after: avoid; } .naskah h4 { margin: 12px 0 5px; font-size: 11pt; page-break-after: avoid; }
        .naskah blockquote { padding-left: 12px; border-left: 3px solid #999; }
        .naskah img { max-width: 100%; max-height: 640px; page-break-inside: avoid; } .naskah figcaption { font-size: 9pt; color: #555; }
        .naskah td, .naskah th { padding: 4px 7px; border: 1px solid #999; }
        .naskah pre { white-space: pre-wrap; } .naskah .video { color: #555; }
        .catatan-gambar { font-size: 8.5pt; color: #555; }
        .kaki-artikel { margin-top: 20px; padding-top: 10px; border-top: 1px solid #999; font-size: 9pt; }
    </style>
</head>
<body>
    @if($pdf)
        <div class="kaki"><table><tr><td>Dicetak {{ now()->format('d/m/Y H:i') }}</td><td class="hal"></td></tr></table></div>
    @else
        @include('cms::backend.posts.print-bilah', ['teks' => 'Siap dicetak'])
    @endif
    <div class="lembar {{ $artikel ? 'artikel' : '' }}">
        @if($kop) @include('cms::backend.posts.print-kop') @endif
        <h1>{{ $judul }}</h1>
        @if($artikel)
            @if($foto)<div class="sampul"><img src="{{ $foto }}" class="no-lazy" alt=""></div>@endif
        @else
            <table class="identitas"><tr>
                <td>
                    <div class="label-nomor">{{ $nomor ? 'Nomor pendaftaran' : $labelJudul }}</div>
                    <div class="nomor">{{ $nomor ?: $judulData }}</div>
                    @if($keterangan)<table class="pasangan">@foreach($keterangan as $l => $v)<tr><td class="label">{{ $l }}</td><td class="nilai">{{ $v }}</td></tr>@endforeach</table>@endif
                </td>
                @if($foto)<td class="photo"><img src="{{ $foto }}" class="no-lazy" alt=""></td>@endif
            </tr></table>
        @endif

        @if($naskah !== '' && $artikel)<div class="naskah">{!! $naskah !!}</div>@endif

        @foreach($potongan as [$nama, $isi])
            <h2>{{ $nama }}</h2>
            @foreach($isi as $p)
                @if($p[0] === 'panjang')
                    <div class="panjang"><div class="label">{{ $p[1] }}</div>@foreach($p[2] as $alinea)<p>{{ $alinea }}</p>@endforeach</div>
                @else
                    <table class="baris">@foreach($p[1] as $n)<tr><td class="label">{{ $n['label'] }}</td><td>@include('cms::backend.posts.print-nilai')</td></tr>@endforeach</table>
                @endif
            @endforeach
        @endforeach

        @if($berulang['baris'])
            <h2>{{ PostDetailPrint::bagian($module)['berulang'] ?? 'Data tambahan' }}</h2>
            <table class="baris">
                <thead><tr>@foreach($berulang['kolom'] as $k)<th>{{ $k }}</th>@endforeach</tr></thead>
                <tbody>@foreach($berulang['baris'] as $r)<tr>@foreach($r as $n)<td>@include('cms::backend.posts.print-nilai')</td>@endforeach</tr>@endforeach</tbody>
            </table>
        @endif

        @if($naskah !== '' && !$artikel)<h2>Keterangan</h2><div class="naskah">{!! $naskah !!}</div>@endif
        @if($artikel && $keterangan)<div class="kaki-artikel"><table class="pasangan">@foreach($keterangan as $l => $v)<tr><td class="label">{{ $l }}</td><td class="nilai">{{ $v }}</td></tr>@endforeach</table></div>@endif
        @if($ttd) @include('cms::backend.posts.print-ttd') @endif
    </div>
</body>
</html>
