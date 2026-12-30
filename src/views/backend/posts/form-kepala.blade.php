{{--
    Kepala formulir: judul, keadaan simpan, dan semua tombolnya.
    $lihat = true untuk halaman lihat saja (tanpa tombol simpan).
--}}
@php
    $lihat = $lihat ?? false;
    $terkunci = \Leazycms\Web\Support\DemoMode::aktif() && !\Leazycms\Web\Support\DemoMode::milikSaya('post', $post->id);
    $menuNav = in_array($post->type, ['menu', 'banner']);
    $kata = $menuNav
        ? ['terbit' => 'Tampil', 'draf' => 'Disembunyikan', 'terbitkan' => 'Tampilkan', 'keDraf' => 'Sembunyikan', 'simpanDraf' => 'Simpan saja']
        : ['terbit' => 'Terbit', 'draf' => 'Draf', 'terbitkan' => 'Terbitkan', 'keDraf' => 'Jadikan draf', 'simpanDraf' => 'Simpan draf'];
    $terbit = $post->status === 'publish';
    $adaPratinjau = $adaPratinjau ?? \Leazycms\Web\Support\PostPreview::punyaHalaman($module);
    $baru = !$terbit && blank($post->title);
    $saya = auth()->user();
    $bolehHapus = !$lihat && !$terkunci && Route::has($post->type . '.destroyer') && ($saya->isAdmin() || !$saya->hasRole($post->type, 'delete', true));
    $alamatWeb = $module->web->detail && $module->public && $terbit && filled($post->title)
        ? (config('modules.multisite_enabled') && $post->tenant ? 'https://' . $post->tenant->domain . '/' . $post->url : url($post->url ?? '/')) : null;
    $bolehCetak = !$menuNav && !$baru && !\Leazycms\Web\Support\DemoMode::aktif() && Route::has($post->type . '.print_detail') && ($saya->isAdmin() || !$saya->hasRole($post->type, 'show', true) || !$saya->hasRole($post->type, 'update', true));
    $tombolCetak = 'data-cetak-satu="' . e($bolehCetak ? route($post->type . '.print_detail', $post->id) : '') . '" data-nama="' . e(\Illuminate\Support\Str::limit(strip_tags((string) $post->title), 120)) . '"';
    $berkasTampilan = View::exists('template.' . template() . '.' . $post->type . '.' . $post->slug);
@endphp
<div class="tnt-atas frm-kepala" id="frm-kepala">
    <div class="pos-kepala">
        <a wire:navigate href="{{ route($post->type) }}" id="frm-kembali" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke daftar" aria-label="Kembali ke daftar {{ $module->title }}"><i class="fa fa-arrow-left" aria-hidden="true"></i></a>
        <i class="fa {{ $module->icon }}" aria-hidden="true"></i>
        <div>
            <h1 id="frm-judul" data-segar>{{ $lihat ? ($adaPratinjau ? 'Pratinjau' : 'Lihat') : ($baru ? 'Tambah' : 'Edit') }} {{ $module->title }}</h1>
            <div class="frm-info">
                <span id="frm-status" data-segar><span class="tnt-cap {{ $terbit ? 'tnt-cap--active' : 'tnt-cap--suspended' }}">{{ $terbit ? $kata['terbit'] : $kata['draf'] }}</span></span>
                @unless($lihat)<span class="frm-belum" id="frm-belum" hidden>Ada perubahan yang belum disimpan</span>@endunless
                <span class="tnt-redup frm-diubah" id="frm-diubah" data-segar>@if($baru)Belum pernah disimpan
                    @else Diubah {{ $post->updated_at?->locale('id')->diffForHumans() }}{{ data_get($post->data_field, 'last_editor') ? ' oleh ' . data_get($post->data_field, 'last_editor') : '' }}
                    @endif</span>
            </div>
        </div>
    </div>
    <div class="tnt-aksi">
        <span id="frm-web" data-segar>@if($alamatWeb)<a href="{{ $alamatWeb }}" target="_blank" rel="noopener" class="tnt-tombol"><i class="fa fa-external-link" aria-hidden="true"></i> Lihat di web</a>@endif</span>
        @if(!$lihat && $adaPratinjau && Route::has($post->type . '.pratinjau'))<button type="button" class="tnt-tombol" id="frm-pratinjau" data-url="{{ route($post->type . '.pratinjau', $post->id) }}" title="Lihat hasilnya tanpa menyimpan"><i class="fa fa-eye" style="color:#7c3aed" aria-hidden="true"></i> Pratinjau</button>@endif
        @if($lihat && $bolehCetak)<button type="button" class="tnt-tombol" {!! $tombolCetak !!}><i class="fa fa-print" style="color:#2563eb" aria-hidden="true"></i> Cetak</button>@endif
        @if($bolehHapus || $berkasTampilan || (!$lihat && $bolehCetak))
            <div class="dropdown">
                <button type="button" class="tnt-tombol tnt-tombol--ikon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Tindakan lain"><i class="fa fa-ellipsis-h" aria-hidden="true"></i></button>
                <div class="dropdown-menu dropdown-menu-right">
                    @if(!$lihat && $bolehCetak)<button type="button" class="dropdown-item" {!! $tombolCetak !!}><i class="fa fa-print" aria-hidden="true"></i> Cetak atau unduh PDF</button>@endif
                    @if($berkasTampilan)<a class="dropdown-item" href="{{ route('appearance.editor') . '?edit=' . enc64('/' . $post->type . '/' . $post->slug . '.blade.php') }}"><i class="fa fa-code" aria-hidden="true"></i> Edit berkas tampilan</a>@endif
                    @if($bolehHapus)<button type="button" class="dropdown-item bahaya" id="frm-hapus" data-url="{{ route($post->type . '.destroyer', $post->id) }}"><i class="fa fa-trash-o" aria-hidden="true"></i> Hapus…</button>@endif
                </div>
            </div>
        @endif
        @if($lihat)
            @if(Route::has($post->type . '.edit') && ($saya->isAdmin() || !$saya->hasRole($post->type, 'update', true)))
                <a wire:navigate href="{{ route($post->type . '.edit', $post->id) }}" class="tnt-tombol {{ $adaPratinjau && !$terbit && !$terkunci ? '' : 'tnt-tombol--utama' }}"><i class="fa fa-pencil" aria-hidden="true"></i> Edit</a>
                @if($adaPratinjau && !$terbit && !$terkunci && mb_strlen((string) $post->title) >= 5)<button type="button" class="tnt-tombol tnt-tombol--utama" id="lht-terbit" data-id="{{ $post->id }}" data-url="{{ route('post.status') }}"><i class="fa fa-check" aria-hidden="true"></i> {{ $kata['terbitkan'] }}</button>@endif
            @endif
        @else
            <input type="hidden" name="status" id="frm-nilai-status" value="{{ $terbit ? 'publish' : 'draft' }}">
            @if($terkunci)<span class="tnt-tombol" aria-disabled="true" style="cursor:default"><i class="fa fa-lock" aria-hidden="true"></i> Data contoh, hanya bisa dilihat</span>@else
            <div class="frm-simpan">
                <button type="button" class="tnt-tombol" data-simpan="draft" data-saat-draf="{{ $kata['simpanDraf'] }}" data-saat-terbit="{{ $kata['keDraf'] }}"><i class="fa fa-pencil-square-o" aria-hidden="true"></i> <span>{{ $terbit ? $kata['keDraf'] : $kata['simpanDraf'] }}</span></button>
                <button type="button" class="tnt-tombol tnt-tombol--utama" data-simpan="publish" data-saat-draf="{{ $kata['terbitkan'] }}" data-saat-terbit="Simpan perubahan"><i class="fa fa-check" aria-hidden="true"></i> <span>{{ $terbit ? 'Simpan perubahan' : $kata['terbitkan'] }}</span></button>
            </div>
            @endif
        @endif
    </div>
</div>
@php $tahanan = \Leazycms\Web\Support\ContentGuard::keterangan($post); @endphp
<div id="frm-tahan" data-segar>@if($tahanan)<div class="frm-tahanan {{ $tahanan['ditolak'] ? 'frm-tahanan--tolak' : '' }}" role="status"><i class="fa {{ $tahanan['ditolak'] ? 'fa-ban' : 'fa-hourglass-half' }}" aria-hidden="true"></i><span>{{ $tahanan['teks'] }}</span></div>@endif</div>
@unless($lihat)<div id="frm-kabar" class="frm-kabar" role="status" aria-live="polite"></div>@endunless
