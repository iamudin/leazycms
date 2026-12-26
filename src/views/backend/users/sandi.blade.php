<div class="tnt-kolom" data-sandi>
    <label for="usr-sandi">{{ $label }}</label>
    <div class="tnt-gabung">
        <input class="tnt-isian" id="usr-sandi" name="password" type="password" autocomplete="new-password" autocapitalize="none" spellcheck="false" @required($wajib)>
        <button type="button" class="tnt-tombol tnt-tombol--ikon" data-lihat aria-label="Tampilkan password"><i class="fa fa-eye" aria-hidden="true"></i></button>
        <button type="button" class="tnt-tombol" data-buat>Buatkan</button>
    </div>
    <ul class="usr-syarat"><li data-pola="^.{8,}$">8 karakter</li><li data-pola="\p{Lu}">Huruf besar</li><li data-pola="\p{Ll}">Huruf kecil</li><li data-pola="\p{N}">Angka</li><li data-pola="[\p{P}\p{S}\p{Z}]">Simbol</li></ul>
</div>
