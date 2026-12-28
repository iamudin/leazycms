{{-- Satu isian halaman option/{nama}. $f dari OptionField::urai(). --}}
@php
    $simpanan = get_option($f['kunci']);
    $kini = $simpanan !== null && $simpanan !== '' ? $simpanan : ($f['bawaan'] ?? '');
    $teks = is_scalar($kini) ? (string) $kini : '';
    $label = $f['label'] . ($f['wajib'] ? ' (wajib)' : '');
@endphp
@if($f['jenis'] === 'array')
    @php
        $baris = is_string($simpanan) ? json_decode($simpanan, true) : json_decode(json_encode($simpanan), true);
        $baris = is_array($baris) && $baris ? array_values(array_filter($baris, 'is_array')) : [];
        $baris = $baris ?: [[]];
        $kolom = $f['kolom'] ?: ['Isi'];
    @endphp
    <div class="tnt-kolom opsi-daftar" data-opsi-daftar style="--kolom:{{ count($kolom) }}">
        <span class="tnt-label">{{ $label }}</span>
        @if($f['bantuan'])<p class="tnt-redup mt-0 mb-2">{{ $f['bantuan'] }}</p>@endif
        <div class="opsi-tabel">
            <div class="opsi-baris opsi-judul" aria-hidden="true">@foreach($kolom as $k)<span>{{ $k }}</span>@endforeach<span></span></div>
            <div data-opsi-isi>
                @foreach($baris as $n => $b)
                    <div class="opsi-baris">@foreach($kolom as $i => $k)<label><span>{{ $k }}</span><input type="text" class="tnt-isian" name="{{ $f['kunci'] }}[{{ $n }}][{{ _us($k) }}]" value="{{ is_scalar($v = $b[_us($k)] ?? $b[$k] ?? $b[$i] ?? '') ? $v : '' }}"></label>@endforeach<button type="button" class="tnt-tombol tnt-tombol--ikon" data-opsi-hapus title="Hapus baris" aria-label="Hapus baris"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i></button></div>
                @endforeach
            </div>
        </div>
        <template><div class="opsi-baris">@foreach($kolom as $k)<label><span>{{ $k }}</span><input type="text" class="tnt-isian" name="{{ $f['kunci'] }}[__N__][{{ _us($k) }}]" value=""></label>@endforeach<button type="button" class="tnt-tombol tnt-tombol--ikon" data-opsi-hapus title="Hapus baris" aria-label="Hapus baris"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i></button></div></template>
        <button type="button" class="tnt-tombol mt-2" data-opsi-tambah><i class="fa fa-plus" style="color:#2563eb" aria-hidden="true"></i> Tambah baris</button>
    </div>
@elseif($f['jenis'] === 'toggle')
    @php $nyala = in_array(mb_strtolower(trim($teks)), ['true', '1', 'on', 'yes', mb_strtolower(trim($f['nyala']))], true); @endphp
    @if(\Leazycms\Web\Support\OptionField::sakelar($f))
        <div class="tnt-kolom"><input type="hidden" name="{{ $f['kunci'] }}" value="false"><div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => $f['kunci'], 'nilai' => 'true', 'label' => $label, 'bantuan' => $f['bantuan'], 'aktif' => $nyala])</div></div>
    @else
        <div class="tnt-kolom" role="radiogroup" aria-label="{{ $f['label'] }}">
            <span class="tnt-label">{{ $label }}</span>
            <div class="opsi-dua">@foreach(['true' => $f['nyala'], 'false' => $f['mati']] as $nilai => $sebut)<label class="tnt-pilih"><input type="radio" name="{{ $f['kunci'] }}" value="{{ $nilai }}" @checked($nyala === ($nilai === 'true'))><b>{{ $sebut }}</b></label>@endforeach</div>
            @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
        </div>
    @endif
@elseif(in_array($f['jenis'], ['file', 'image'], true))
    @php
        $ada = is_string($simpanan) && $simpanan !== '' && media_exists($simpanan) ? $simpanan : null;
        $terima = is_array($f['berkas']) ? implode(',', $f['berkas']) : ($f['berkas'] ?: ($f['jenis'] === 'image' ? 'image/*' : allow_mime()));
    @endphp
    <div class="tnt-kolom set-gambar" data-gambar="{{ $f['kunci'] }}">
        <span class="tnt-label">{{ $label }}</span>
        <div class="set-bingkai">
            @if($ada)
                <div class="media-preview-wrapper">
                    @if(preg_match('/\.(jpe?g|png|gif|webp|svg)$/i', $ada))<a href="{{ $ada }}" target="_blank" rel="noopener" title="Lihat ukuran penuh"><img src="{{ $ada }}" alt="{{ $f['label'] }} sekarang"></a>@else<a href="{{ $ada }}" target="_blank" rel="noopener" class="opsi-berkas"><i class="fa fa-file-o" aria-hidden="true"></i> {{ basename($ada) }}</a>@endif
                    <button type="button" class="tnt-tombol btn-remove-media" data-field="{{ $f['kunci'] }}"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Ganti atau hapus</button>
                </div>
            @endif
            <div class="media-input-wrapper" @if($ada) style="display:none" @endif><input type="file" class="compress-image" name="{{ $f['kunci'] }}" accept="{{ $terima }}" @if($f['wajib'] && !$ada) required @endif></div>
        </div>
        @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
    </div>
@elseif($f['jenis'] === 'select')
    <div class="tnt-kolom">
        <label for="set-{{ $f['kunci'] }}">{{ $label }}</label>
        <select class="tnt-isian" id="set-{{ $f['kunci'] }}" name="{{ $f['kunci'] }}" @if($f['wajib']) required @endif>
            <option value="">{{ $f['bawaan'] ? 'Ikuti bawaan template' : 'Pilih salah satu' }}</option>
            @foreach($f['pilihan'] as $p)<option value="{{ $p }}" @selected($teks === (string) $p)>{{ \Leazycms\Web\Support\OptionField::label((string) $p) }}</option>@endforeach
        </select>
        @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
    </div>
@elseif($f['jenis'] === 'color')
    <div class="tnt-kolom">
        <label for="set-{{ $f['kunci'] }}">{{ $label }}</label>
        <div class="tnt-gabung" data-opsi-warna><input type="color" class="set-warna" value="{{ preg_match('/^#[0-9a-f]{6}$/i', $teks) ? $teks : '#ffffff' }}" aria-label="Pilih {{ $f['label'] }}"><input type="text" class="tnt-isian" id="set-{{ $f['kunci'] }}" name="{{ $f['kunci'] }}" value="{{ $teks }}" maxlength="7" placeholder="Ikuti bawaan template" @if($f['wajib']) required @endif></div>
        @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
    </div>
@elseif($f['jenis'] === 'currency')
    <div class="tnt-kolom">
        <label for="set-{{ $f['kunci'] }}">{{ $label }}</label>
        <div class="opsi-rupiah"><span>Rp</span><input type="text" inputmode="numeric" class="tnt-isian" id="set-{{ $f['kunci'] }}" name="{{ $f['kunci'] }}" value="{{ $teks }}" placeholder="0" data-opsi-rupiah @if($f['wajib']) required @endif></div>
        @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
    </div>
@elseif($f['jenis'] === 'rich-text')
    <div class="tnt-kolom">
        <label for="editor_{{ $f['kunci'] }}">{{ $label }}</label>
        <textarea id="editor_{{ $f['kunci'] }}" class="custom_summernote" name="{{ $f['kunci'] }}">{{ $teks }}</textarea>
        @if($f['bantuan'])<p class="tnt-redup">{{ $f['bantuan'] }}</p>@endif
    </div>
@else
    @include('cms::backend.setting.isian', [
        'nama' => $f['kunci'], 'label' => $label, 'awal' => $teks, 'min' => 0, 'wajib' => $f['wajib'], 'bantuan' => $f['bantuan'],
        'jenis' => ['textarea' => 'panjang', 'phone' => 'tel', 'number' => 'number', 'email' => 'email', 'url' => 'url', 'date' => 'date', 'time' => 'time', 'datetime-local' => 'datetime-local'][$f['jenis']] ?? 'text',
        'baris' => min(10, max(3, substr_count($teks, "\n") + 1)), 'contoh' => ['phone' => '081234567890', 'url' => 'https://…', 'email' => 'nama@domain.com'][$f['jenis']] ?? '',
    ])
@endif
