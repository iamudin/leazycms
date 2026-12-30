{{-- Gaya bersama cetak daftar dan cetak satu data. Perlu $pdf, $kertas, $mendatar. Disertakan paling atas, supaya gaya tiap cetakan bisa menimpanya. --}}
        @page { @unless($pdf) size: {{ $kertas }}; @endunless margin: 1.3cm 1.2cm 1.6cm; @unless($pdf) @bottom-left { content: "Dicetak {{ now()->format('d/m/Y H:i') }}"; font: 8pt Arial, sans-serif; color: #555; } @bottom-right { content: "Halaman " counter(page) " dari " counter(pages); font: 8pt Arial, sans-serif; color: #555; } @endunless }
        body, body * { margin: 0; padding: 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; vertical-align: top; }
        img { max-width: 100%; }
        .kop td { vertical-align: middle; }
        .kop .logo { width: 68px; }
        .kop .logo img { max-width: 58px; max-height: 58px; }
        .kop .nama { font-size: 14pt; font-weight: bold; line-height: 1.25; text-transform: uppercase; }
        .kop .kontak { margin-top: 3px; font-size: 8.5pt; color: #333; }
        .garis { height: 2px; margin: 9px 0 14px; border-top: 2px solid #111; border-bottom: 1px solid #111; }
        .ttd { margin-top: 26px; page-break-inside: avoid; }
        .ttd .isi { width: 230px; }
        .ttd .ruang { height: 64px; }
        .ttd b { display: inline-block; min-width: 170px; border-bottom: 1px solid #111; }
        @if($pdf)
        .kaki { position: fixed; left: 0; right: 0; bottom: -0.9cm; font-size: 7pt; color: #555; }
        .kaki .hal { text-align: right; }
        .kaki .hal:after { content: "Halaman " counter(page); }
        @else
        @media screen {
            html body { background: #e5e7eb; }
            .lembar { box-sizing: border-box; max-width: {{ $mendatar ? '1120px' : '800px' }}; margin: 0 auto; padding: 44px; background: #fff; box-shadow: 0 6px 24px rgba(15, 23, 42, .14); overflow-x: auto; }
            @media (max-width: 600px) { .lembar { padding: 20px 14px; } }
        }
        @endif
