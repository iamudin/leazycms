{{-- Satu gambar. $nama, $label, $bantuan, $terima, dan $kini (alamat gambar sekarang atau null). --}}
<div class="tnt-kolom set-gambar" data-gambar="{{ $nama }}">
    <span class="tnt-label">{{ $label }}</span>
    <div class="set-bingkai">
        @if($kini)
            <div class="media-preview-wrapper"><img src="{{ $kini }}" alt="{{ $label }} sekarang"><button type="button" class="tnt-tombol btn-remove-media" data-field="{{ $nama }}"><i class="fa fa-trash" style="color:#b42318" aria-hidden="true"></i> Ganti atau hapus</button></div>
        @endif
        <div class="media-input-wrapper" @if($kini) style="display:none" @endif><input type="file" class="compress-image" name="{{ $nama }}" accept="{{ $terima ?? 'image/png,image/jpeg,image/gif,image/webp' }}"></div>
    </div>
    <p class="tnt-redup">{{ $bantuan }}</p>
</div>
