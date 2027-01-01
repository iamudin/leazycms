{{-- Pembuat logo di Pengaturan › Umum. Isiannya ikut tersimpan bersama formulir pengaturan; aturannya ada di Support/LogoMaker. --}}
@php
    use Leazycms\Web\Support\LogoMaker;
    $lg = LogoMaker::tersimpan();
    $lgIsi = fn ($k) => (string) get_option($k);
    $lgGambar = $lgIsi('logo_image') !== '' && media_exists($lgIsi('logo_image')) ? $lgIsi('logo_image') : null;
    // Gambar lama yang berkasnya sudah tidak ada dianggap belum dipilih
    $lgMark = $lgIsi('logo_mark') === '' && !$lgGambar ? 'inisial' : $lg->nilai('logo_mark');
@endphp
<div class="lgo" data-logo="{{ route('appearance.logo') }}" data-gaya="{{ json_encode(array_map(fn ($g) => $g[1], LogoMaker::GAYA)) }}">
    {{-- Kosong sampai pembuat logo ini benar-benar dipakai, supaya logo dari menu Umum tidak tergeser --}}
    <input type="hidden" name="logo_layout" value="{{ $lgIsi('logo_layout') }}">

    <div class="lgo-lihat"><span class="tnt-label">Pratinjau</span>
        <div class="lgo-latar"><img src="{{ LogoMaker::alamat() }}" alt="Logo di latar terang" data-terang></div>
        <div class="lgo-latar gelap"><img src="{{ LogoMaker::alamat(true) }}" alt="Logo di latar gelap" data-gelap></div>
        <p class="usr-salah" role="alert" hidden></p>
    </div>

    <div class="lgo-isi">
    <div class="tnt-kolom">
        <span class="tnt-label">Mulai dari gaya</span>
        <div class="lgo-gaya">@foreach(LogoMaker::GAYA as $k => [$n])<button type="button" data-pakai="{{ $k }}"><span><img alt=""></span>{{ $n }}</button>@endforeach</div>
    </div>

    <div class="tnt-dua">
    @include('cms::backend.setting.isian', ['nama' => 'logo_title', 'label' => 'Nama', 'awal' => $lgIsi('logo_title'), 'contoh' => $lg->nilai('logo_title')])
    @include('cms::backend.setting.isian', ['nama' => 'logo_description', 'label' => 'Slogan', 'awal' => $lgIsi('logo_description'), 'contoh' => 'Boleh dikosongkan'])
    </div>

    <div class="tnt-kolom"><span class="tnt-label" id="lgo-susunan">Susunan</span>
        <div class="lgo-pilih dua" role="radiogroup" aria-labelledby="lgo-susunan">@foreach(LogoMaker::SUSUNAN as $k => $n)<label><input type="radio" name="logo_susunan" value="{{ $k }}" @checked($lg->nilai('logo_layout') === $k)><span>{{ $n }}</span></label>@endforeach</div>
    </div>

    <div data-bila="lambang">
        <div class="tnt-kolom"><span class="tnt-label" id="lgo-lambang">Lambang</span>
            <div class="lgo-pilih" role="radiogroup" aria-labelledby="lgo-lambang">@foreach(LogoMaker::LAMBANG as $k => $n)<label><input type="radio" name="logo_mark" value="{{ $k }}" @checked($lgMark === $k)><span>{{ $n }}</span></label>@endforeach</div>
        </div>
        <div data-bila="gambar">
            @include('cms::backend.setting.gambar', ['nama' => 'logo_image', 'label' => 'Gambar lambang', 'bantuan' => 'PNG, JPG, GIF, atau WebP.', 'terima' => 'image/png,image/jpeg,image/gif,image/webp', 'kini' => $lgGambar])
            <div class="tnt-kolom"><div class="set-daftar">
                @include('cms::backend.setting.saklar', ['nama' => 'logo_clean', 'nilai' => '1', 'label' => 'Hapus latar putih', 'bantuan' => 'Untuk gambar yang belum tembus pandang.', 'aktif' => $lg->nilai('logo_clean')])
                @include('cms::backend.setting.saklar', ['nama' => 'logo_trim', 'nilai' => '1', 'label' => 'Potong tepi kosong', 'bantuan' => 'Lambang jadi lebih besar dan rapat.', 'aktif' => $lg->nilai('logo_trim')])
            </div></div>
        </div>
        <div data-bila="inisial">@include('cms::backend.setting.isian', ['nama' => 'logo_initials', 'label' => 'Huruf', 'awal' => $lgIsi('logo_initials'), 'contoh' => 'Otomatis dari nama', 'bantuan' => 'Paling banyak 3 huruf.'])</div>
        <div class="tnt-kolom" data-bila="ikon"><span class="tnt-label" id="lgo-ikon">Ikon</span>
            <div class="lgo-ikon" role="radiogroup" aria-labelledby="lgo-ikon">@foreach(LogoMaker::IKON as $k => [$n, $kode])<label title="{{ $n }}"><input type="radio" name="logo_icon" value="{{ $k }}" aria-label="{{ $n }}" @checked($lg->nilai('logo_icon') === $k)><span aria-hidden="true">&#{{ $kode }};</span></label>@endforeach</div>
        </div>
        <div data-bila="bidang">
            <div class="tnt-kolom"><label for="set-logo_shape">Bentuk bidang</label><select class="tnt-isian" id="set-logo_shape" name="logo_shape">@foreach(LogoMaker::BENTUK as $k => $n)<option value="{{ $k }}" @selected($lg->nilai('logo_shape') === $k)>{{ $n }}</option>@endforeach</select></div>
        </div>
    </div>

    <div class="tnt-kolom"><span class="tnt-label">Warna</span>
        <div class="lgo-warna">
            @foreach(['logo_title_color' => ['Nama', 'tulisan'], 'logo_description_color' => ['Slogan', 'tulisan'], 'logo_mark_color' => ['Lambang', 'bidang'], 'logo_accent_color' => ['Penonjolan', 'tonjol']] as $k => [$n, $bila])<label data-bila="{{ $bila }}"><input type="color" name="{{ $k }}" value="{{ $lg->nilai($k) }}">{{ $n }}</label>@endforeach
        </div>
        <div class="lgo-saran" hidden><span class="tnt-redup">Warna dari gambar, tekan untuk dipakai pada nama:</span><div></div></div>
    </div>

    <div data-bila="tulisan">
        @include('cms::backend.setting.isian', ['nama' => 'logo_accent', 'label' => 'Tonjolkan sebagian nama', 'awal' => $lgIsi('logo_accent'), 'contoh' => 'Misal: satu kata dari nama', 'bantuan' => 'Bagian ini diberi warna Penonjolan.'])
        <div class="tnt-kolom"><label for="set-logo_font">Gaya huruf</label><select class="tnt-isian" id="set-logo_font" name="logo_font">@foreach(LogoMaker::huruf() as $k => $n)<option value="{{ $k }}" @selected($lg->nilai('logo_font') === $k)>{{ $n }}</option>@endforeach</select></div>
        <div class="tnt-kolom"><label for="set-logo_size">Ukuran tulisan</label><input type="range" id="set-logo_size" name="logo_size" min="60" max="140" step="5" value="{{ $lg->nilai('logo_size') }}"></div>
        <div class="tnt-kolom" data-bila="lambang"><label for="set-logo_gap">Jarak lambang dan tulisan</label><input type="range" id="set-logo_gap" name="logo_gap" min="0" max="50" step="2" value="{{ $lg->nilai('logo_gap') }}"></div>
        <div class="tnt-kolom"><div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => 'logo_uppercase', 'nilai' => '1', 'label' => 'Huruf besar semua', 'bantuan' => 'Hanya untuk nama.', 'aktif' => $lg->nilai('logo_uppercase')])</div></div>
    </div>

    <div class="tnt-kolom">
        <span class="tnt-label">Alamat gambar logo</span>
        @foreach(['Latar terang' => url('logo.webp'), 'Latar gelap' => url('logo.webp') . '?latar=gelap'] as $n => $u)
            <div class="lgo-alamat"><small>{{ $n }}</small><div class="tnt-gabung"><input type="text" class="tnt-isian" value="{{ $u }}" readonly data-abaikan aria-label="Alamat logo {{ strtolower($n) }}"><button type="button" class="tnt-tombol tnt-tombol--ikon" data-salin-teks="{{ $u }}" title="Salin alamat" aria-label="Salin alamat logo {{ strtolower($n) }}"><i class="fa fa-copy" aria-hidden="true"></i></button></div></div>
        @endforeach
        <p class="tnt-redup">Bisa langsung dipasang di mana saja. Alamatnya tetap, gambarnya ikut berganti paling lama 5 menit setelah logo disimpan.</p>
    </div>
    </div>
</div>
