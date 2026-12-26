@php
    $namaWa = _us($r[0]);
    $nilaiWa = old($namaWa) ?: ($field[$namaWa] ?? null);
@endphp
<small for="{{ $namaWa }}">{{ $r[0] }}</small>
<div class="input-group">
    <div class="input-group-prepend">
        <span class="input-group-text"><i class="fab fa-whatsapp text-success"></i></span>
    </div>
    <input {{ isset($r[1]->required) ? 'required' : '' }}
        type="tel"
        value="{{ $nilaiWa }}"
        class="form-control"
        pattern="(08|628)[0-9]{7,12}"
        title="Nomor WhatsApp diawali 08 atau 628, contoh: 081234567890 atau 6281234567890"
        oninput="this.value = this.value.replace(/[^0-9]/g, '');"
        name="{{ $namaWa }}"
        placeholder="Contoh: 081234567890">
</div>
@if (!empty($r[1]->helper))
<small class="form-text text-muted">{{ $r[1]->helper }}</small>
@endif
