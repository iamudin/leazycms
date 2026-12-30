{{-- Satu sakelar. $nama, $label, $bantuan, $aktif, dan bila perlu $nilai, $tanya (konfirmasi saat diubah), $terkunci. --}}
<label class="set-saklar pos-saklar" @if(!empty($bahaya)) data-bahaya="{{ $bahaya }}" @endif>
    <span class="set-teks"><b>{{ $label }}</b><small class="tnt-redup">{{ $bantuan }}</small></span>
    <input type="checkbox" name="{{ $nama }}" value="{{ $nilai ?? 'on' }}" @checked($aktif) @disabled(!empty($terkunci))><span class="set-geser" aria-hidden="true"></span>
</label>
