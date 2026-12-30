{{--
    Cetakan daftar modul. Dipakai halaman siap cetak di browser dan PDF (dompdf, $pdf = true), jadi gayanya sengaja sederhana:
    - Jangan reset margin lewat '*': di dompdf margin @page ikut hilang dan isi terpotong di tepi kertas.
    - Lebar dan letak memakai tabel, bukan flex atau grid.
    - Gambar wajib berkelas no-lazy; tanpa itu Middleware/Web menggantinya dengan gambar sementara dan cetakannya kosong.
--}}
@php
    $nama = get_option('nama_organisasi') ?: (get_option('site_title') ?: config('app.name'));
    $angka = fn ($kunci) => isset($kolom[$kunci]['jumlah']) || $kunci === 'dilihat' || str_starts_with($kunci, 'jumlah:');
    $rapat = count($kolom) > 7;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $judul }} - {{ $nama }}</title>
    <style>
        @include('cms::backend.posts.print-gaya')
        body { font-family: {!! $pdf ? "'DejaVu Sans'" : 'Arial, Helvetica' !!}, sans-serif; font-size: {{ $pdf ? ($rapat ? '7pt' : '8pt') : ($rapat ? '8.5pt' : '9.5pt') }}; line-height: 1.4; color: #111; background: #fff; }
        h1 { font-size: 13pt; line-height: 1.3; text-align: center; }
        .ket { margin: 4px 0 12px; font-size: 8.5pt; text-align: center; color: #333; }
        .data th, .data td { padding: 4px 6px; border: 1px solid #888; word-wrap: break-word; overflow-wrap: anywhere; }
        .data thead { display: table-header-group; }
        .data th { background: #e8ecf1; font-weight: bold; vertical-align: middle; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .data tr { page-break-inside: avoid; }
        .data .no { width: 26px; text-align: center; white-space: nowrap; }
        .data .angka { text-align: right; white-space: nowrap; }
        .data .waktu { white-space: nowrap; }
        .data .gambar { width: 52px; text-align: center; white-space: nowrap; overflow-wrap: normal; }
        .data .gambar img { width: 42px; height: 42px; object-fit: cover; }
        .data .judul { font-weight: bold; }
        .data .jumlah td { font-weight: bold; background: #f3f5f8; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .data .kosong { padding: 24px; text-align: center; color: #555; }
        @unless($pdf) @media screen and (max-width: 600px) { .data { min-width: {{ 260 + 95 * count($kolom) }}px; } } @endunless
    </style>
</head>
<body>
    @if($pdf)
        <div class="kaki"><table><tr><td>Dicetak {{ now()->format('d/m/Y H:i') }}</td><td class="hal"></td></tr></table></div>
    @else
        @include('cms::backend.posts.print-bilah', ['teks' => count($baris) . ' data siap dicetak'])
    @endif
    <div class="lembar">
        @if($kop) @include('cms::backend.posts.print-kop') @endif
        <h1>{{ $judul }}</h1>
        <p class="ket">{{ number_format(count($baris), 0, ',', '.') }} data @foreach($saringan as $label => $isi) &middot; {{ $label }}: {{ $isi }} @endforeach</p>
        <table class="data">
            <thead><tr>
                <th class="no">No</th>
                @if(isset($kolom['gambar']))<th class="gambar">Gambar</th>@endif
                <th>{{ $judulKolom }}</th>
                @foreach($kolom as $kunci => $k)@if($kunci !== 'gambar')<th class="{{ $angka($kunci) ? 'angka' : (in_array($kunci, ['dibuat', 'diubah']) ? 'waktu' : '') }}">{{ $k['nama'] }}</th>@endif @endforeach
            </tr></thead>
            <tbody>
                @forelse($baris as $b)
                    <tr>
                        <td class="no">{{ $loop->iteration }}</td>
                        @if(isset($kolom['gambar']))<td class="gambar">@if($b['gambar'])<img class="no-lazy" src="{{ $b['gambar'] }}{{ str_contains($b['gambar'], '/media/') ? '?size=small' : '' }}" alt="">@endif</td>@endif
                        <td class="judul">{{ $b['judul'] }}</td>
                        @foreach($kolom as $kunci => $k)@if($kunci !== 'gambar')<td class="{{ $angka($kunci) ? 'angka' : (in_array($kunci, ['dibuat', 'diubah']) ? 'waktu' : '') }}">{!! $b[$kunci] === '' ? '-' : nl2br(e($b[$kunci])) !!}</td>@endif @endforeach
                    </tr>
                @empty
                    <tr><td class="kosong" colspan="{{ count($kolom) + 2 }}">Tidak ada data yang cocok.</td></tr>
                @endforelse
                @if($total && $baris)
                    <tr class="jumlah">
                        <td colspan="{{ isset($kolom['gambar']) ? 3 : 2 }}">Jumlah</td>
                        @foreach($kolom as $kunci => $k)@if($kunci !== 'gambar')<td class="angka">{{ isset($total[$kunci]) ? \Leazycms\Web\Support\PostListPrint::angka($total[$kunci], $k['jumlah']) : '' }}</td>@endif @endforeach
                    </tr>
                @endif
            </tbody>
        </table>
        @if($ttd) @include('cms::backend.posts.print-ttd') @endif
    </div>
</body>
</html>
