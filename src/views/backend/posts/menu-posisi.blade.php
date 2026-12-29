{{-- Posisi menu di website. Pilihannya dibaca dari template, jadi tidak perlu halaman kategori tersendiri. --}}
@php
    use Leazycms\Web\Support\MenuPosition;
    $diTemplate = MenuPosition::template($post->tenant_id ? (int) $post->tenant_id : null);
    $terisi = MenuPosition::terisi($post);
    $kini = MenuPosition::milik($post);
    // Menu baru langsung diarahkan ke posisi pertama yang masih kosong
    $dipilih = $kini !== '' ? $kini : (collect($diTemplate)->first(fn($p) => !isset($terisi[$p])) ?? '');
    $posisi = $kini !== '' && !in_array($kini, $diTemplate, true) ? [...$diTemplate, $kini] : $diTemplate;
@endphp
<fieldset class="editor-sidebar-card susun-posisi">
    <legend class="editor-sidebar-card-header"><i class="fa fa-map-marker" style="color:#a16207" aria-hidden="true"></i> Posisi menu</legend>
    <p class="tnt-redup">Tempat menu ini tampil di website, sesuai template yang dipakai.</p>
    @foreach ($posisi as $p)
        <label class="tnt-pilih">
            <input type="radio" name="posisi_menu" value="{{ $p }}" @checked($p === $dipilih)>
            <span>
                <b>{{ MenuPosition::label($p) }}</b>
                @if (isset($terisi[$p]))
                    <small>Sedang dipakai menu {{ $terisi[$p] }}</small>
                    <small class="awas">Hanya satu menu yang tampil di tiap posisi. Sembunyikan menu {{ $terisi[$p] }} bila ingin memakai yang ini.</small>
                @elseif ($diTemplate && !in_array($p, $diTemplate, true))
                    <small class="awas">Template ini tampaknya tidak memakai posisi "{{ $p }}", jadi menunya mungkin tidak tampil.</small>
                @endif
            </span>
        </label>
    @endforeach
    <label class="tnt-pilih">
        <input type="radio" name="posisi_menu" value="__lain" @checked(!$posisi)>
        <span><b>Posisi lain</b><small>Untuk pembuat template</small></span>
    </label>
    <div class="susun-lain">
        <label for="posisi-lain">Nama posisi</label>
        <input type="text" class="tnt-isian" id="posisi-lain" name="posisi_lain" maxlength="60" placeholder="Contoh: menu-samping">
        <p class="tnt-redup mb-0">Sama dengan nama yang ditulis di template: <code>get_menu('menu-samping')</code></p>
    </div>
</fieldset>

@push('styles')
<style>
    .susun-posisi { min-width: 0; }
    .susun-posisi legend { float: left; width: 100%; } .susun-posisi legend + * { clear: both; }
    .susun-posisi .tnt-pilih { margin-bottom: 8px; }
    .susun-posisi .tnt-pilih:has(input:checked) { border-color: var(--tnt-utama); background: #eff5ff; }
    .susun-posisi .tnt-pilih input { flex: none; margin-top: 3px; }
    .susun-posisi small { display: block; color: #526076; font-size: 13px; }
    .susun-posisi small.awas { display: none; margin-top: 4px; color: #8a4b00; }
    .susun-posisi input:checked + span .awas { display: block; }
    .susun-lain { display: none; margin-top: 10px; }
    .susun-lain label { margin: 0 0 6px; font-size: 14px; font-weight: 600; }
    .susun-lain p { margin-top: 6px; }
    .susun-posisi:has(input[value=__lain]:checked) .susun-lain { display: block; }
</style>
@endpush
