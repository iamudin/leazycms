{{-- Satu pilihan jawaban. $kunci menandai isiannya; urutan mengikuti posisi di formulir. --}}
<div class="pil" data-suara="{{ $o->responses_count ?? 0 }}">
    <span class="pil-geser" title="Geser untuk mengubah urutan"><i class="fa fa-bars" aria-hidden="true"></i></span>
    <div class="pil-isi">
        <input type="hidden" name="opsi[{{ $kunci }}][id]" value="{{ $o->id ?? '' }}">
        <input type="text" class="tnt-isian" name="opsi[{{ $kunci }}][nama]" value="{{ $o->name ?? '' }}" maxlength="255" placeholder="Tulis pilihan jawaban" aria-label="Pilihan jawaban" autocomplete="off">
        <div class="pil-gambar">
            @if($o?->image)
                <div class="media-preview-wrapper"><img src="{{ $o->image }}" alt="" height="44"> <a href="#" class="btn-remove-media tnt-redup" data-field="opsi[{{ $kunci }}][gambar]"><i class="fa fa-times" aria-hidden="true"></i> Lepas gambar</a></div>
            @endif
            <div class="media-input-wrapper" @if($o?->image) style="display:none" @endif><input type="file" class="compress-image" name="opsi[{{ $kunci }}][gambar]" accept="image/png,image/jpeg,image/webp,image/gif"></div>
        </div>
    </div>
    @if($o?->responses_count)<span class="tnt-redup pil-suara">{{ number_format($o->responses_count, 0, ',', '.') }} suara</span>@endif
    <button type="button" class="pos-aksi bahaya" style="border:0;background:none" data-buang title="Hapus pilihan" aria-label="Hapus pilihan"><i class="fa fa-trash" aria-hidden="true"></i></button>
</div>
