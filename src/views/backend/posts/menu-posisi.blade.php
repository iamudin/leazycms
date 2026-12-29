{{--
    Posisi menu di website. Pilihannya dibaca dari template, jadi tidak perlu halaman kategori tersendiri.
    Posisi buatan sendiri bisa diganti namanya atau dihapus langsung di sini.
--}}
@php
    use Leazycms\Web\Support\MenuPosition;
    $diTemplate = MenuPosition::template($post->tenant_id ? (int) $post->tenant_id : null);
    $buatan = MenuPosition::buatan($post, $diTemplate);
    $terisi = MenuPosition::terisi($post);
    $kini = MenuPosition::milik($post);
    // Menu baru langsung diarahkan ke posisi pertama yang masih kosong
    $dipilih = $kini !== '' ? $kini : (collect($diTemplate)->first(fn($p) => !isset($terisi[$p])) ?? '');
@endphp
<fieldset class="editor-sidebar-card susun-posisi" id="susun-posisi" data-segar data-alamat="{{ route('menu.posisi', $post->id) }}">
    <legend class="editor-sidebar-card-header"><i class="fa fa-map-marker" style="color:#a16207" aria-hidden="true"></i> Posisi menu</legend>
    <p class="tnt-redup">{{ $diTemplate ? 'Tempat menu ini tampil di website, sesuai template yang dipakai.' : 'Template yang dipakai sekarang tampaknya tidak menampilkan menu dari sini, jadi menu ini mungkin belum terlihat di website.' }}</p>
    @foreach ($diTemplate as $p)
        <label class="tnt-pilih">
            <input type="radio" name="posisi_menu" value="{{ $p }}" @checked($p === $dipilih)>
            <span>
                <b>{{ MenuPosition::label($p) }}</b>
                @if (isset($terisi[$p]))
                    <small>Sedang dipakai menu {{ $terisi[$p] }}</small>
                    <small class="awas">Hanya satu menu yang tampil di tiap posisi. Sembunyikan menu {{ $terisi[$p] }} bila ingin memakai yang ini.</small>
                @endif
            </span>
        </label>
    @endforeach
    @foreach ($buatan as $p => $info)
        @php $p = (string) $p; @endphp
        <div class="susun-buatan" data-posisi="{{ $p }}" data-label="{{ MenuPosition::label($p) }}" data-pemakai="{{ collect($info['pemakai'])->join(', ', ' dan ') }}" @if($p === $kini) data-kembali="{{ MenuPosition::label(MenuPosition::kunci($post->slug)) }}" @endif>
            <label class="tnt-pilih">
                <input type="radio" name="posisi_menu" value="{{ $p }}" @checked($p === $dipilih)>
                <span>
                    <b>{{ MenuPosition::label($p) }}</b>
                    <small>{{ $info['tersimpan'] ? 'Buatan sendiri.' : 'Dari nama menu ini. Hilang sendiri setelah Anda memilih posisi lain.' }}{{ $info['pemakai'] ? ' Dipakai menu ' . collect($info['pemakai'])->join(', ', ' dan ') . '.' : '' }}</small>
                    @if ($diTemplate)
                        <small class="awas">Template ini tampaknya tidak memakai posisi ini, jadi menunya mungkin tidak tampil.</small>
                    @endif
                </span>
            </label>
            <div class="susun-buatan-aksi">
                <button type="button" data-posisi-ubah><i class="fa fa-pencil" aria-hidden="true"></i> Ubah nama</button>
                @if ($info['tersimpan'])<button type="button" class="hapus" data-posisi-hapus><i class="fa fa-trash" aria-hidden="true"></i> Hapus</button>@endif
            </div>
        </div>
    @endforeach
    <label class="tnt-pilih">
        <input type="radio" name="posisi_menu" value="__lain" @checked(!$diTemplate && !$buatan)>
        <span><b>Posisi lain</b><small>Untuk pembuat template</small></span>
    </label>
    <div class="susun-lain">
        <label for="posisi-lain">Nama posisi</label>
        <input type="text" class="tnt-isian" id="posisi-lain" name="posisi_lain" maxlength="60" placeholder="Contoh: Menu samping">
        <p class="tnt-redup mb-0" data-nama-dari="posisi-lain" hidden>Disimpan dengan nama <b></b></p>
    </div>
</fieldset>

@push('styles')
<style>
    .susun-posisi { min-width: 0; }
    .susun-posisi legend { float: left; width: 100%; } .susun-posisi legend + * { clear: both; }
    .susun-posisi .tnt-pilih { margin-bottom: 8px; }
    .susun-posisi .tnt-pilih:has(input:checked) { border-color: var(--tnt-utama); background: #eff5ff; }
    .susun-posisi .tnt-pilih input { flex: none; margin-top: 3px; }
    .susun-posisi .tnt-pilih > span { min-width: 0; overflow-wrap: anywhere; }
    .susun-posisi small { display: block; color: #526076; font-size: 13px; }
    .susun-posisi small.awas { display: none; margin-top: 4px; color: #8a4b00; }
    .susun-posisi input:checked + span .awas { display: block; }
    .susun-buatan { margin-bottom: 10px; }
    .susun-buatan .tnt-pilih { margin-bottom: 0; }
    .susun-buatan-aksi { display: flex; flex-wrap: wrap; gap: 4px; padding: 2px 0 0 4px; }
    .susun-buatan-aksi[hidden] { display: none; }
    .susun-buatan-aksi button { min-height: 36px; padding: 6px 10px; border: 0; border-radius: 8px; background: none; color: #1d4ed8; font-size: 13px; font-weight: 600; cursor: pointer; }
    .susun-buatan-aksi button:hover { background: #eff5ff; } .susun-buatan-aksi button:focus-visible { outline: 2px solid #2563eb; outline-offset: 1px; }
    .susun-buatan-aksi .hapus { color: #b42318; } .susun-buatan-aksi .hapus:hover { background: #fef3f2; }
    .susun-buatan-aksi button:disabled { opacity: .5; }
    .susun-ganti-nama { margin-top: 8px; padding: 12px; border: 1px solid #dbe1e9; border-radius: 10px; background: #f8fafc; }
    .susun-ganti-nama label, .susun-lain label { margin: 0 0 6px; font-size: 14px; font-weight: 600; }
    .susun-ganti-nama .salah { margin: 6px 0 0; color: #b42318; font-size: 13px; }
    .susun-ganti-nama .aksi { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .susun-lain { display: none; margin-top: 10px; }
    .susun-lain p { margin-top: 6px; }
    .susun-posisi:has(input[value=__lain]:checked) .susun-lain { display: block; }
</style>
@endpush
