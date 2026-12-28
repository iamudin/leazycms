@extends('cms::backend.layout.app', ['title' => 'Pengaturan › Template › Edit'])
@section('content')
    @include('cms::backend.tenants.style')
    @include('cms::backend.posts.style')
    <div class="tnt pos">
        <div class="tnt-atas">
            <div class="pos-kepala"><a wire:navigate href="{{ route('appearance') }}" class="tnt-tombol tnt-tombol--ikon" title="Kembali ke Template" aria-label="Kembali ke Template"><i class="fa fa-arrow-left" aria-hidden="true"></i></a><i class="fa fa-code" style="background:#fff1e0;color:#c2570c" aria-hidden="true"></i><div><h1>Edit kode template</h1><div class="tnt-redup">{{ template() }}</div></div></div>
            <div class="tnt-aksi">
                @if(is_main_domain())
                    <form method="post" action="{{ route('appearance.editor') }}" class="m-0">
                        @csrf
                        <input type="hidden" name="type" value="export_template">
                        <button type="submit" class="tnt-tombol"><i class="fa fa-file-archive-o" style="color:#15803d" aria-hidden="true"></i> Unduh ZIP</button>
                    </form>
                @endif
                <button type="button" onclick="$('.editorForm').trigger('submit')" class="tnt-tombol tnt-tombol--utama" title="Ctrl+S"><i class="fa fa-check" aria-hidden="true"></i> <span class="save-text">Simpan</span></button>
            </div>
        </div>
    </div>
    <div class="row">
        @if(get_option('site_maintenance') == 'N')
            <div class="col-lg-12">
                <div class="alert alert-warning">
                    <i class="fa fa-warning" aria-hidden="true"></i> Website sedang dibuka pengunjung, jadi perubahan kode langsung terlihat setelah disimpan. Untuk perubahan besar, nyalakan dulu <a wire:navigate href="{{ route('setting') }}#sistem">Mode perbaikan</a>.
                </div>
            </div>
        @endif
        @if(isset($templateHasAssets) && $templateHasAssets && empty($templateAssetsLinked))
            <div class="col-lg-12">
                <div class="alert alert-info d-flex align-items-center justify-content-between" style="gap:12px">
                    <div>
                        <i class="fa fa-folder"></i> Template ini memiliki folder <b>assets</b>. Jalankan perintah
                        <code>php artisan cms:link-asset {{ $templateSlug ?? template() }}</code> agar assets ter-link ke folder
                        public.
                    </div>
                    <div class="text-right">
                        <span class="badge {{ !empty($templateAssetsLinked) ? 'badge-success' : 'badge-danger' }}">
                            {{ !empty($templateAssetsLinked) ? 'ASSET LINKED' : 'BELUM LINKED' }}
                        </span>
                        <form method="post" action="{{ route('appearance.editor') }}" style="display:inline">
                            @csrf
                            <input type="hidden" name="type" value="link_asset">
                            <button type="submit"
                                class="btn btn-sm {{ !empty($templateAssetsLinked) ? 'btn-secondary' : 'btn-info' }}" {{ !empty($templateAssetsLinked) ? 'disabled' : '' }}>
                                <i class="fa fa-link"></i> Link Asset
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
        <div class="col-12">
            @php
                $e = dec64(request()->edit) ?: '/home.blade.php';
                $displayEditName = ltrim($e, '/');
                if ($e === '/global:modules.blade.php') {
                    $displayEditName = 'views/template/modules.blade.php (Global / Induk)';
                } elseif ($e === '/modules.blade.php' && config('modules.multisite_enabled') && is_main_domain()) {
                    $displayEditName = 'views/template/' . template() . '/modules.blade.php (Template)';
                }
                // Di halaman detail datanya bernama $detail, di tempat lain biasanya $row
                $snippetVariable = basename($e) === 'detail.blade.php' ? 'detail' : 'row';
                $snippetFolder = explode('/', trim($e, '/'))[0];
            @endphp

            <div class="lz-editor" data-lz-editor data-template="{{ $templateSlug }}" data-file="{{ $e }}" data-url="{{ route('appearance.editor') }}">
                <div class="lz-editor__bar">
                    <button type="button" class="lz-editor__files" data-lz-files-toggle aria-expanded="true"
                        aria-controls="lz-files" title="Tampilkan atau sembunyikan daftar berkas"><i class="fa fa-folder-tree"
                            aria-hidden="true"></i> <span>Berkas</span></button>
                    <span class="lz-editor__path" title="{{ $displayEditName }}">{{ $displayEditName }}<span
                            class="lz-editor__dirty" data-lz-dirty hidden>belum disimpan</span></span>
                    @if(request()->edit && !str(basename($e))->contains(['modules.blade.php', 'home.blade.php', 'header.blade.php', 'footer.blade.php', 'styles.css', 'scripts.js']))
                        <button type="button" class="lz-editor__icon" data-lz-delete="file" data-path="{{ $e }}"
                            title="Hapus berkas ini" aria-label="Hapus berkas ini"><i class="fa fa-trash-alt" aria-hidden="true"></i></button>
                    @endif
                    @if(str($e)->contains('modules'))
                        <span class="pointer badge badge-primary"><i class="fa fa-question-circle"></i> Petunjuk Custom Modul</span>
                    @endif
                    <button type="button" class="lz-editor__icon" data-lz-find-open title="Cari di kode (Ctrl+F)"
                        aria-label="Cari di kode"><i class="fa fa-search" aria-hidden="true"></i></button>
                    <div class="lz-editor__font" role="group" aria-label="Ukuran huruf kode">
                        <button type="button" data-lz-font="-1" title="Perkecil huruf" aria-label="Perkecil huruf">A&minus;</button>
                        <input type="number" data-lz-font-size min="10" max="32" inputmode="numeric" autocomplete="off"
                            title="Ukuran huruf kode, 10 sampai 32" aria-label="Ukuran huruf kode, 10 sampai 32">
                        <button type="button" data-lz-font="1" title="Perbesar huruf" aria-label="Perbesar huruf">A+</button>
                    </div>
                    <button type="button" class="lz-editor__icon" data-lz-full title="Layar penuh"
                        aria-label="Layar penuh"><i class="fa fa-expand" aria-hidden="true"></i></button>
                    <button type="button" class="lz-editor__save" data-lz-save title="Simpan (Ctrl+S)"><i class="fa fa-save"
                            aria-hidden="true"></i> <span class="save-text">Simpan</span></button>
                    <button type="button" class="lz-editor__preview" data-lz-live
                        title="Buka halaman dari berkas ini di jendela lain, termasuk perubahan yang belum disimpan"><i
                            class="fa fa-eye" aria-hidden="true"></i> <span>Pratinjau</span></button>
                    @if($snippets)
                        <button type="button" class="lz-editor__toggle" data-lz-toggle aria-expanded="false"
                            aria-controls="lz-panel"><i class="fa fa-puzzle-piece" aria-hidden="true"></i> Snippet</button>
                    @endif
                </div>
                <div class="lz-editor__main">
                    @include('cms::backend.layout.template-explorer', ['active' => $e])
                    <form action="{{ URL::full() }}" class="editorForm lz-editor__form" method="post"
                        enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="type" value="change_file">
                        <div class="lz-find" data-lz-find role="search" aria-label="Cari di kode" hidden>
                            <input type="text" data-lz-find-input autocomplete="off" autocapitalize="off" spellcheck="false"
                                placeholder="Cari di berkas ini" aria-label="Cari di berkas ini">
                            <span class="lz-find__count" data-lz-find-count role="status"></span>
                            <button type="button" data-lz-find-case aria-pressed="false" title="Bedakan huruf besar dan kecil"
                                aria-label="Bedakan huruf besar dan kecil">Aa</button>
                            <button type="button" data-lz-find-step="-1" title="Sebelumnya (Shift+Enter)"
                                aria-label="Hasil sebelumnya"><i class="fa fa-arrow-up" aria-hidden="true"></i></button>
                            <button type="button" data-lz-find-step="1" title="Berikutnya (Enter)"
                                aria-label="Hasil berikutnya"><i class="fa fa-arrow-down" aria-hidden="true"></i></button>
                            <button type="button" data-lz-find-close title="Tutup (Esc)" aria-label="Tutup pencarian"><i
                                    class="fa fa-times" aria-hidden="true"></i></button>
                        </div>
                        <textarea id="editor" name="file_src" class="custom_html">{{ $view }}</textarea>
                    </form>
                    @if($snippets)
                        <aside class="lz-panel" id="lz-panel" data-lz-panel aria-label="Snippet" hidden>
                            <div class="lz-panel__tools">
                                <label for="lz-search">Cari snippet</label>
                                <input type="search" id="lz-search" data-lz-search autocomplete="off"
                                    placeholder="Contoh: menu, banner, index_limit">
                                <label for="lz-module">Ambil data dari modul</label>
                                <select id="lz-module" data-lz-module></select>
                            </div>
                            <div class="lz-panel__list" data-lz-list></div>
                            <pre class="lz-panel__preview" data-lz-preview></pre>
                        </aside>
                    @endif
                </div>
                <div class="lz-editor__status">
                    @if($snippets)
                        <span class="lz-editor__context" data-lz-context>Ketik @ atau singkatan lalu Tab, atau pilih dari panel Snippet</span>
                    @endif
                    <span role="status"><button type="button" class="lz-editor__live" data-lz-live-status hidden></button></span>
                </div>
            </div>
        </div>
    </div>

    @include('cms::backend.layout.template-editor-style')
    @include('cms::backend.layout.codemirrorjs')
    @if($snippets)
        @include('cms::backend.layout.template-snippets')
    @endif
    <script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/template-explorer.js') !!}</script>
    <script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/template-search.js') !!}</script>
    <script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/template-preview.js') !!}</script>
    <script>{!! \Leazycms\Web\Support\SpaNavigate::packageScript('backend/js/template-save.js') !!}</script>
    @push('scripts')
        @include('cms::backend.layout.js')

    @endpush


@endsection