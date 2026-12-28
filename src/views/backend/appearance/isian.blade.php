{{-- Satu pengaturan yang ditentukan template. $field = [nama, jenis atau rincian, bawaan/keterangan, wajib]. --}}
@php
    $meta = $field[1] ?? 'text';
    $rinci = is_object($meta) ? (array) $meta : (is_array($meta) && isset($meta['type']) ? $meta : null);
    $jenisIsi = $rinci ? $rinci['type'] : $meta;
    $tambahan = $rinci ? ($rinci['mime_type'] ?? null) : ($field[2] ?? null);
    $bawaan = $rinci ? ($rinci['default'] ?? '') : (is_scalar($field[2] ?? null) && !in_array($jenisIsi, ['file', 'image'], true) && !is_array($jenisIsi) ? $field[2] : '');
    $wajibIsi = $rinci ? (bool) ($rinci['required'] ?? false) : isset($field[3]);
    $pilihan = is_array($jenisIsi) ? $jenisIsi : ($jenisIsi === 'select' ? (array) ($rinci['options'] ?? []) : null);
    $kunci = _us($field[0] ?? '');
    $simpanan = get_option($kunci);
    $isiKini = $simpanan !== null && $simpanan !== '' ? $simpanan : $bawaan;
    $isiKini = is_scalar($isiKini) ? $isiKini : '';
    $sebut = \Leazycms\Web\Support\OptionField::label((string) ($field[0] ?? ''));
    $tolong = $rinci['helper'] ?? null;
@endphp
@if($jenisIsi === 'toggle')
    @php
        $nyala = in_array(strtolower(trim((string) $isiKini)), ['true', '1', 'on', 'yes', strtolower((string) ($rinci['on'] ?? $rinci['data_on'] ?? $rinci['on_label'] ?? 'true'))], true);
    @endphp
    <div class="tnt-kolom"><input type="hidden" name="{{ $kunci }}" value="false"><div class="set-daftar">@include('cms::backend.setting.saklar', ['nama' => $kunci, 'nilai' => 'true', 'label' => $sebut, 'bantuan' => $tolong, 'aktif' => $nyala])</div></div>
@elseif(in_array($jenisIsi, ['file', 'image'], true))
    @php $jenisBerkas = is_array($tambahan) ? implode(',', $tambahan) : ($tambahan ?: 'image/*'); @endphp
    @php $adaBerkas = is_string($simpanan) && $simpanan !== '' && media_exists($simpanan) ? $simpanan : null; @endphp
    @if(str_contains($jenisBerkas, 'image'))
        @include('cms::backend.setting.gambar', ['nama' => $kunci, 'label' => $sebut, 'bantuan' => $tolong ?? '', 'terima' => $jenisBerkas, 'kini' => $adaBerkas])
    @else
        <div class="tnt-kolom set-gambar"><span class="tnt-label">{{ $sebut }}</span><div class="set-bingkai">@if($adaBerkas)<div class="media-preview-wrapper"><a href="{{ $adaBerkas }}" target="_blank" rel="noopener">{{ basename($adaBerkas) }}</a><button type="button" class="tnt-tombol btn-remove-media" data-field="{{ $kunci }}"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Ganti atau hapus</button></div>@endif<div class="media-input-wrapper" @if($adaBerkas) style="display:none" @endif><input type="file" name="{{ $kunci }}" accept="{{ $jenisBerkas }}"></div></div>@if($tolong)<p class="tnt-redup">{{ $tolong }}</p>@endif</div>
    @endif
@elseif($pilihan !== null)
    <div class="tnt-kolom"><label for="set-{{ $kunci }}">{{ $sebut }}</label><select class="tnt-isian" id="set-{{ $kunci }}" name="{{ $kunci }}" @if($wajibIsi) required @endif><option value="">{{ $kunci === 'preload_effect' ? 'Tanpa efek' : 'Ikuti bawaan template' }}</option>@foreach($pilihan as $p)<option value="{{ $p }}" @selected((string) $isiKini === (string) $p)>{{ str($p)->headline() }}</option>@endforeach</select>@if($tolong)<p class="tnt-redup">{{ $tolong }}</p>@endif</div>
@elseif($jenisIsi === 'color')
    @include('cms::backend.setting.isian', ['nama' => $kunci, 'label' => $sebut, 'jenis' => 'warna', 'awal' => $isiKini ?: '#000000', 'bantuan' => $tolong])
@else
    @include('cms::backend.setting.isian', ['nama' => $kunci, 'label' => $sebut, 'jenis' => $jenisIsi === 'textarea' ? 'panjang' : (['phone' => 'tel', 'number' => 'number', 'email' => 'email', 'url' => 'url', 'date' => 'date', 'time' => 'time'][is_string($jenisIsi) ? $jenisIsi : ''] ?? 'text'), 'awal' => (string) $isiKini, 'min' => 0, 'wajib' => $wajibIsi, 'bantuan' => $tolong])
@endif
