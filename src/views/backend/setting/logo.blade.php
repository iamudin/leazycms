{{-- Logo website: logo buatan dari nama website, atau gambar yang diunggah sendiri. --}}
@php $slBuatan = get_option('logo_source') === 'buatan'; @endphp
<div class="set-logo">
    <span class="tnt-label" id="set-logo-sumber">Logo yang dipakai</span>
    <div class="set-sumber" role="radiogroup" aria-labelledby="set-logo-sumber">
        <label><input type="radio" name="logo_source" value="buatan" @checked($slBuatan)><span><i class="fa fa-magic" aria-hidden="true"></i> Logo buatan</span></label>
        <label><input type="radio" name="logo_source" value="unggah" @checked(!$slBuatan)><span><i class="fa fa-upload" aria-hidden="true"></i> Unggah sendiri</span></label>
    </div>
    <div class="set-sumber-isi" data-sumber="buatan">
        @include('cms::backend.setting.logo-buat')
    </div>
    <div class="set-sumber-isi" data-sumber="unggah">
        @include('cms::backend.setting.gambar', ['nama' => 'logo', 'label' => 'Gambar logo', 'bantuan' => 'PNG atau WebP berlatar transparan paling bagus.', 'kini' => $gambar('logo:unggah')])
    </div>
</div>
@include('cms::backend.setting.logo-skrip')
@push('styles')
<style>
    .set-sumber { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; max-width: 420px; margin-bottom: 20px; }
    .set-sumber label { position: relative; margin: 0; cursor: pointer; }
    .set-sumber input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .set-sumber span { display: flex; gap: 7px; align-items: center; justify-content: center; min-height: 40px; padding: 6px; border: 1px solid #cbd5e1; border-radius: 8px; color: #334155; font-size: 13px; }
    .set-sumber input:checked + span { border-color: var(--tnt-utama); background: color-mix(in srgb, var(--tnt-utama) 8%, #fff); color: var(--tnt-utama); font-weight: 600; }
    .set-sumber input:focus-visible + span { outline: 2px solid var(--tnt-utama); outline-offset: 2px; }
    .set-logo:has([value=buatan]:checked) [data-sumber=unggah], .set-logo:has([value=unggah]:checked) [data-sumber=buatan] { display: none; }
    .set-sumber-isi[data-sumber=unggah] { max-width: 420px; }
</style>
@endpush
