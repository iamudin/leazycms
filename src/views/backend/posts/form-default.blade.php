@extends('cms::backend.layout.app', ['title' => get_post_type('title_crud')])

@include('cms::backend.posts.form-gaya')
@section('content')

<form class="editorForm tnt pos frm" action="{{ route(get_post_type() . '.update', $post->id) }}" method="POST" enctype="multipart/form-data">
    @include('cms::backend.posts.form-kepala')
            @php
                $showUrl = !empty($post && $module->web->detail && $post->title && $post->status == 'publish') && $module->public;
                $postUrl = config('modules.multisite_enabled') && $post->tenant ? 'https://' . $post->tenant->domain . '/' . $post->url : url($post->url ??'/');
            @endphp

            @if($module->web->detail && $module->public)
                @php $slugAwal = Str::endsWith($postUrl, (string) $post->slug) ? Str::beforeLast($postUrl, (string) $post->slug) : $postUrl; @endphp
                <div id="post-url-bar" class="post-url-card" data-segar style="{{ $showUrl ? '' : 'display:none' }}">
                    <span class="tnt-redup">Alamat:</span>
                    <a href="{{ $postUrl }}" target="_blank" rel="noopener">{{ $showUrl ? str($postUrl)->limit(150, ' ...') : '' }}</a>
                    <button type="button" class="pos-tanda" id="frm-ubah-slug" data-awal="{{ $slugAwal }}" data-slug="{{ $post->slug }}"><i class="fa fa-pencil" aria-hidden="true"></i> Ubah</button>
                    <button type="button" class="pos-tanda copy" data-copy="{{ $postUrl }}"><i class="fa fa-copy" aria-hidden="true"></i> Salin</button>
                </div>
            @endif

            @include('cms::backend.layout.error')

    <div class="frm-badan">
        {{-- Left Column: Content, Title, Custom Fields --}}
        <div class="frm-utama">
            {{-- Title Input Card --}}
            <div class="title-box-container" id="title-box-container">
                @if((isset($module->form?->editable_title) && $module->form?->editable_title == true || !isset($module->form?->editable_title)) && empty($module->form?->title_as_id))
                    <textarea minlength="5" maxlength="200" aria-label="{{ $module->datatable->data_title }}" required name="title"
                        placeholder="Masukkan {{ $module->datatable->data_title }}..." rows="1"
                        class="form-control autosize-title"
                        style="resize: none; overflow: hidden; min-height: 38px;">{{ !empty(old('title')) ? old('title') : ($post->title ?? null) }}</textarea>
                    
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <small class="text-muted title-info-text" style="font-size: 13px;">
                            Minimal 5 karakter, maksimal 200
                        </small>
                        <small id="title-char-counter" class="text-muted font-weight-bold" style="font-size: 13px;">
                            <span id="title-char-count">0</span>/200
                        </small>
                    </div>
                @else
                    <input type="hidden" name="title" id="post-title-input" value="{{ $post->title ?? null }}">
                    <small class="text-muted">{{ $module->datatable->data_title }}</small>
                    <h3 class="font-weight-bold text-dark mt-1" id="post-title-heading" data-segar>{{ $post->title ?? '(ID Otomatis digenerate sistem saat disimpan)' }}</h3>
                @endif
            </div>

            {{-- Main Editor Card --}}
            @if (isset($module->form->editor) && $module->form->editor)
                    @if (isset($module->form->ai_generator) && $module->form->ai_generator)
                        <button type="button" class="tnt-tombol mb-3" data-toggle="modal" data-target="#promptGeneratorModal" onclick="$('#prompt_topic').val($('[name=title]').val())">
                            <i class="fa fa-magic mr-1"></i> AI Prompt Generator
                        </button>
                    @endif
                <div class="editor-card p-0">

                    @php
                        $isTenantOnMainDomain = config('modules.multisite_enabled') && !empty($post) && !empty($post->tenant_id) && is_main_domain() && $post->tenant;
                    @endphp
                    @if($post->type == 'docs')
                        @php 
                            $type = "application/x-httpd-php"; 
                            $content = $post->content ?? '';
                            if ($isTenantOnMainDomain) {
                                $content = preg_replace('/src="\/media\//i', 'src="https://' . $post->tenant->domain . '/media/', $content);
                            }
                        @endphp
                        <textarea name="content" placeholder="Dokumentasi..." id="editor" class="custom_html">{{ $content }}</textarea>
                        @include('cms::backend.layout.codemirrorjs')
                    @else
                        @php
                            $content = !empty(old('content')) ? old('content') : ($post->content ?? '');
                            if ($isTenantOnMainDomain) {
                                $content = preg_replace('/src="\/media\//i', 'src="https://' . $post->tenant->domain . '/media/', $content);
                            }
                            $content = function_exists('strip_summernote_wrap') ? strip_summernote_wrap($content) : $content;
                        @endphp
                        <textarea name="content" placeholder="Keterangan lengkap..." id="editor">{{ $content }}</textarea>
                    @endif
                </div>
            @endif

            {{-- Post Parent Card --}}
            @if (isset($module->form->post_parent) && $module->form->post_parent)
                <?php
                $pp = $module->form->post_parent;
                if (isset($pp[1])) {
                    if (isset($pp[2]) && $pp[2] != 'all') {
                        $par = query()->withwherehas('category', function ($q) use ($pp) {
                            $q->where('slug', $pp[2]);
                        })
                            ->whereType($pp[1])
                            ->with('parent.parent.parent')
                            ->published()
                            ->select('id', 'title', 'parent_id')
                            ->whereNotIn('id', [$post->id])
                            ->get();
                    } else {
                        $par = query()->whereType($pp[1])
                            ->with('parent.parent.parent')
                            ->published()
                            ->select('id', 'title', 'parent_id')
                            ->whereNotIn('id', [$post->id])
                            ->get();
                    }
                }
                ?>
                <div class="editor-card">
                    <label class="soft-label">{{ $pp[0] }}</label>
                    <select @if (isset($pp[3]) && $pp[3] == 'required') required @endif data-live-search="true"
                        class="selectpicker form-control soft-control" name="parent_id">
                        <option value="">-- Pilih --</option>
                        @foreach ($par as $row)
                            <option @if ($post && $post->parent_id == $row->id) selected @endif value="{{ $row->id }}">
                                {{ $row->title }}
                                {{ $row->parent ? ' - ' . $row->parent->title . ($row->parent->parent ? ' - ' . $row->parent->parent->title : '') : ''}}
                            </option>
                        @endforeach
                    </select>
                </div>
                @push('styles')
                    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/css/bootstrap-select.min.css">
                @endpush
                @push('scripts')
                    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/bootstrap-select.min.js"></script>
                    <script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.13.14/dist/js/i18n/defaults-id_ID.min.js"></script>
                @endpush
            @endif

            {{-- Custom Fields Container --}}
            @if (isset($module->form?->custom_field) && $module->form->custom_field)
                <div id="custom-fields-container" class="editor-card">
                    @include('cms::backend.posts.custom_field.form')
                </div>
            @endif

            {{-- Looping Data Container --}}
            @if (isset($module->form->looping_data) && $module->form->looping_data)
                <div class="editor-card" id="looping-data-container">
                    @include('cms::backend.posts.looping_data.form')
                </div>
            @endif
        </div>

        {{-- Right Column: Sticky Sidebar --}}
        <div class="frm-samping">
            <div>
                {{-- Thumbnail Card --}}
                @if ($module->form->thumbnail)
                    <div class="editor-sidebar-card">
                        <div class="editor-sidebar-card-header">
                            <i class="fa fa-image" style="color:#7c3aed"></i> Gambar {{ $module->title }}
                        </div>
                        
                        <div class="thumbnail-box">
                            <img id="thumb" alt="Gambar {{ $module->title }}" src="{{$post->thumbnail ?? noimage() }}" />
                        </div>
                            <div class="upload-overlay">
                                <input accept="image/png,image/jpeg,image/webp,image/gif" type="file"
                                    class="compress-image form-control-file form-control-sm" name="media" value="" style="display: none;">
                            </div>

                        <script>
                            document.addEventListener("DOMContentLoaded", function() {
                                $('#thumb').data('original-src', $('#thumb').attr('src'));
                                
                                $('.upload-overlay').on('change', 'input[type="file"]', function() {
                                    if (this.files && this.files.length > 0) {
                                        let file = this.files[0];
                                        if (file.type.startsWith('image/')) {
                                            $('#thumb').attr('src', URL.createObjectURL(file));
                                        }
                                    }
                                });
                                
                                $('.upload-overlay').on('click', '.btn-clear-gmedia', function() {
                                    $('#thumb').attr('src', $('#thumb').data('original-src'));
                                });
                                
                                let observer = new MutationObserver(function(mutations) {
                                    mutations.forEach(function(mutation) {
                                        if (mutation.addedNodes) {
                                            mutation.addedNodes.forEach(function(node) {
                                                if (node.tagName === 'INPUT' && node.classList.contains('gmedia-hidden')) {
                                                    let val = node.value;
                                                    let ext = val.split('.').pop().toLowerCase();
                                                    if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'].includes(ext)) {
                                                        $('#thumb').attr('src', val);
                                                    }
                                                }
                                            });
                                        }
                                    });
                                });
                                
                                let overlayNode = document.querySelector('.upload-overlay');
                                if (overlayNode) {
                                    observer.observe(overlayNode, { childList: true, subtree: true });
                                }
                            });
                        </script>

                        @if ($module->web->detail || $module->name == 'banner')
                            <div class="mt-2">
                                <textarea maxlength="200" aria-label="Keterangan gambar" placeholder="Keterangan gambar..." rows="2" class="form-control soft-control"
                                    name="media_description">{{ !empty(old('media_description')) ? old('media_description') : ($post->media_description ?? '') }}</textarea>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Category Card --}}
                @if ($module->form->category)
                    <div class="editor-sidebar-card">
                        <div class="editor-sidebar-card-header">
                            <i class="fa fa-folder" style="color:#a16207"></i> Kategori
                        </div>
                        @php
                            $dbCategories = config('modules.multisite_enabled') ? (is_main_domain() ? $category->load('tenant') : $category->where('tenant_id', tenant()->id)) : $category;
                            $defaultCategories = config('modules.default_category.' . $post->type, []);
                            $dbCategoryNames = $dbCategories->pluck('name')->map(fn($n) => strtolower($n))->toArray();
                            $unregisteredDefaults = array_filter($defaultCategories, fn($name) => !in_array(strtolower($name), $dbCategoryNames));
                        @endphp

                        <div class="form-group mb-2">
                            <select class="form-control select2-category" name="category_id" id="category_select2" style="width: 100%;">
                                <option value="">-- Pilih Kategori --</option>
                                @if($dbCategories->count() > 0)
                                    @foreach ($dbCategories as $row)
                                        <option value="{{ $row->id }}" 
                                            {{ $row->id == $post->category_id ? 'selected' : '' }}
                                            {{ config('modules.multisite_enabled') && is_main_domain() && $row->tenant_id !== $post->tenant_id ? 'disabled' : '' }}>
                                            {{ $row->name }}
                                            @if(config('modules.multisite_enabled') && is_main_domain() && $row->tenant_id)
                                                - [{{ $row->tenant->domain ?? 'Unknown Domain' }}]
                                            @endif
                                        </option>
                                    @endforeach
                                @endif

                                @if(count($unregisteredDefaults) > 0)
                                    @foreach ($unregisteredDefaults as $defCatName)
                                        <option value="{{ $defCatName }}" {{ (old('category_id') == $defCatName || (isset($post->category_id) && !is_numeric($post->category_id) && $post->category_id == $defCatName)) ? 'selected' : '' }}>
                                            {{ $defCatName }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div class="d-flex align-items-center justify-content-between pt-1">
                            <a href="javascript:void(0)" data-toggle="modal" data-target="#addCategoryModal" class="text-primary font-weight-bold" style="text-decoration: none; font-size: 13px;">
                                <i class="fa fa-plus-circle mr-1"></i> Tambah Baru
                            </a>
                            <a wire:navigate href="{{ route($post->type.'.category') }}" class="text-muted" style="text-decoration: none; font-size: 13px;">
                                <i class="fa fa-cog mr-1"></i> Kelola Kategori
                            </a>
                        </div>
                    </div>
                @endif

                @if (($module->web->detail || $module->name == 'banner') && $module->form->tag)
                        <div class="editor-sidebar-card">
                            <div class="editor-sidebar-card-header"><i class="fa fa-hashtag" style="color:#0f766e"></i> Tag {!! help('Penanda untuk memudahkan pencarian topik') !!}</div>
                            <select name="tags[]" id="select2" class="form-control form-control-select" multiple>
                                @foreach($tags as $row)
                                    <option {{ in_array($row->id, $post->tags->pluck('id')->toArray()) ? 'selected' : '' }}
                                        value="{{ $row->id }}">{{ $row->name }}</option>
                                @endforeach
                            </select>
                        </div>
                @endif

                {{-- Sort & Switches Card --}}
                <div class="editor-sidebar-card">
                    <div class="editor-sidebar-card-header"><i class="fa fa-sliders" style="color:#2563eb"></i> Pengaturan</div>
                    @if ($module->web->sortable)
                        <div class="form-group mb-3">
                            <label class="soft-label">Urutan {!! help('Urutan konten yang akan ditampilkan') !!}</label>
                            <select class="form-control soft-control" name="sort">
                                @php $count = query()->onType(get_post_type())->count();@endphp
                                @for ($i = 1; $i <= $count; $i++)
                                    <option value="{{ $i }}" {{ $post->sort == $i ? 'selected=selected' : '' }}>{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                    @endif

                    @if ($module->web->detail)
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="switch-password" name="password" value="Y" {{ $post && !empty($post->password) ? 'checked=checked' : '' }}>
                            <label class="custom-control-label font-weight-600" for="switch-password">
                                Batasi Akses (PIN) {!! help('Jika dicentang, Pengunjung wajib memasukkan kode PIN utk melihat. Klik icon merah disamping untuk menyalin kode rahasia') !!}
                            </label>
                            @if(!empty($post->password))
                                <i class="fa fa-copy copy text-danger pointer ml-1" title="Klik untuk menyalin kode" data-copy="{{ dec64($post->password) }}" style="cursor:pointer;"></i>
                            @endif
                        </div>
                        {{-- Hanya berpengaruh bila di halaman Komentar dipilih "Tulisan yang saya pilih" --}}
                        @if(\Leazycms\Web\Support\PublicComments::pilihan() === 'pilihan')
                        <div class="custom-control custom-switch mb-2">
                            <input type="hidden" name="atur_komentar" value="1">
                            <input type="checkbox" class="custom-control-input" id="switch-comment" name="allow_comment" value="Y"
                                {{ $post && $post->allow_comment == 'Y' ? 'checked=checked' : '' }}>
                            <label class="custom-control-label font-weight-600" for="switch-comment">
                                Izinkan Komentar {!! help('Pengunjung bisa berkomentar di bawah tulisan ini. Komentar tampil setelah Anda periksa di menu Komentar') !!}
                            </label>
                        </div>
                        @endif
                    @endif

                    <div class="custom-control custom-switch mb-1">
                        <input type="checkbox" class="custom-control-input" id="switch-pinned" name="pinned" value="Y" {{ $post && $post->pinned == 'Y' ? 'checked=checked' : '' }}>
                        <label class="custom-control-label font-weight-600" for="switch-pinned">
                            Sematkan {!! help('Jika dicentang, maka postingan ini akan menjadi prioritas dihalaman jika dikondisikan pada template') !!}
                        </label>
                    </div>
                </div>

                {{-- Pengalihan dan mesin pencari: jarang diisi, jadi dilipat --}}
                @if ($module->web->detail || $module->name == 'banner')
                    <details class="editor-sidebar-card" @if($post->redirect_to || $post->description || $post->keyword) open @endif>
                        <summary class="editor-sidebar-card-header"><i class="fa fa-search" style="color:#0369a1"></i> {{ $module->web->detail ? 'SEO dan pengalihan' : 'Tautan' }}</summary>
                        @if($module->web->detail)
                            <div class="form-group">
                                <label class="soft-label">Deskripsi {!! help('Opsi deskripsi singkat tentang konten yang dapat ditelusuri oleh mesin pencarian') !!}</label>
                                <textarea maxlength="200" placeholder="Tulis deskripsi ringkas..." rows="2" class="form-control soft-control"
                                    name="description">{{ !empty(old('description')) ? old('description') : ($post->description ?? '') }}</textarea>
                            </div>
                            <div class="form-group">
                                <label class="soft-label">Kata Kunci {!! help('Kata kunci tentang konten yang dapat ditelusuri oleh mesin pencarian') !!}</label>
                                <input placeholder="Keyword1, Keyword2..." type="text" class="form-control soft-control"
                                    name="keyword" value="{{ !empty(old('keyword')) ? old('keyword') : ($post->keyword ?? '') }}"
                                    oninput="var clean = this.value.replace(/[^a-zA-Z0-9, ]/g, ''); if (this.value !== clean) { var pos = this.selectionStart - (this.value.length - clean.length); this.value = clean; if (pos >= 0) this.setSelectionRange(pos, pos); }">
                            </div>
                        @endif
                        <div class="form-group mb-0">
                            <label class="soft-label">
                                Pengalihan URL {!! help('Opsi Jika Ingin Mengalihkan Konten Ini ke suatu halaman web atau url') !!}
                            </label>
                            <input type="url" id="redirect_to" class="form-control soft-control" name="redirect_to"
                                placeholder="https://"
                                value="{{ !empty(old('redirect_to')) ? old('redirect_to') : ($post->redirect_to ?? '') }}"
                                oninput="validateRedirectUrl(this)" pattern="https?://.+">
                            <small class="text-danger mt-1" id="redirect_error" style="display:none;">Wajib diawali http:// atau https://</small>
                        </div>
                    </details>
                    <script>
                        function validateRedirectUrl(input) {
                            let val = input.value.trim();
                            if (val === '') {
                                $('#redirect_error').hide();
                                $(input).removeClass('is-invalid');
                                return;
                            }
                            if (val.length > 0 && !val.toLowerCase().startsWith('h')) {
                                input.value = 'http://' + val;
                                val = input.value;
                            }
                            const regex = /^https?:\/\/[^\s/$.?#].[^\s]*$/i;
                            if (regex.test(val)) {
                                $('#redirect_error').hide();
                                $(input).removeClass('is-invalid');
                            } else {
                                $('#redirect_error').show();
                                $(input).addClass('is-invalid');
                            }
                        }
                    </script>
                @endif

            </div>
        </div>
    </div>
</form>

@if ($post->mime != 'html' && $post->type != 'docs' && isset($module->form->editor) && $module->form->editor)
    @push('styles')
        <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
    @endpush
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    @endpush
    @include('cms::backend.layout.summernote')
@endif

@push('scripts')
    <script>
        function updateTitleInfo() {
            let el = document.querySelector('textarea[name="title"]');
            if (!el) return;

            // Auto resize
            el.style.height = 'auto';
            let borderOffset = el.offsetHeight - el.clientHeight;
            el.style.height = (el.scrollHeight + borderOffset) + 'px';

            // Character count & validation info
            let val = el.value || '';
            let totalLen = val.length;
            let nonSpaceLen = val.replace(/\s+/g, '').length;

            let counterEl = document.getElementById('title-char-count');
            let helperEl = document.querySelector('.title-info-text');

            if (counterEl) {
                counterEl.textContent = totalLen;
                if (totalLen >= 200) {
                    $('#title-char-counter').removeClass('text-muted text-success').addClass('text-danger font-weight-bold');
                } else {
                    $('#title-char-counter').removeClass('text-danger font-weight-bold').addClass('text-muted');
                }
            }

            if (helperEl) {
                if (totalLen === 0) {
                    helperEl.className = 'text-muted title-info-text';
                    helperEl.innerHTML = 'Minimal 5 karakter, maksimal 200';
                } else if (nonSpaceLen < 5) {
                    helperEl.className = 'text-danger title-info-text';
                    helperEl.innerHTML = '<i class="fa fa-exclamation-circle"></i> Minimal 5 karakter diluar spasi (saat ini: ' + nonSpaceLen + ' karakter)';
                } else if (totalLen >= 200) {
                    helperEl.className = 'text-warning title-info-text';
                    helperEl.innerHTML = '<i class="fa fa-exclamation-triangle"></i> Mencapai batas maksimal 200 karakter';
                } else {
                    helperEl.className = 'text-muted title-info-text';
                    helperEl.innerHTML = 'Minimal 5 karakter, maksimal 200';
                }
            }
        }

        $(document).ready(function() {
            updateTitleInfo();

            $(document).on('input', 'textarea[name="title"]', function() {
                updateTitleInfo();
            });

            $(window).on('resize', function() {
                updateTitleInfo();
            });

            $(document).on('keydown', 'textarea[name="title"]', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if ($('#editor').length && $.fn.summernote) {
                        $('#editor').summernote('focus');
                    }
                }
            });

            if ($.fn.select2) {
                $('.select2-category').select2({
                    placeholder: "-- Pilih Kategori --",
                    width: '100%',
                    allowClear: true
                });
            }
        });

    </script>
    @include('cms::backend.layout.js')
    @include('cms::backend.posts.form-simpan')
@endpush

@if (isset($module->form->editor) && $module->form->editor && isset($module->form->ai_generator) && $module->form->ai_generator)
    <!-- AI Prompt Generator Modal -->
    <div class="modal fade" id="promptGeneratorModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <div class="modal-header bg-primary text-white p-3">
                    <h5 class="modal-title font-weight-bold" style="font-size: 16px;"><i class="fa fa-magic mr-1.5"></i> AI Content Prompt Generator</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info small" style="border-radius: 8px;">
                        Gunakan asisten ini untuk menyusun instruksi (prompt) ke AI. Anda bisa menggunakannya untuk berbagai jenis tulisan: artikel blog, berita, opini, cerita, hingga materi promosi.
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label class="soft-label">Topik / Judul Tulisan</label>
                            <input type="text" id="prompt_topic" class="form-control soft-control" placeholder="Contoh: Manfaat AI untuk Produktivitas...">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="soft-label">Konteks / Latar Belakang (Opsional)</label>
                            <input type="text" id="prompt_context" class="form-control soft-control" placeholder="Contoh: Tahun 2024 di Indonesia, atau situasi spesifik...">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="soft-label">Target Pembaca / Audiens (Opsional)</label>
                            <input type="text" id="prompt_audience" class="form-control soft-control" placeholder="Contoh: Masyarakat umum, Anak muda, Profesional...">
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="soft-label">Poin Utama / Pesan yang Ingin Disampaikan</label>
                            <textarea id="prompt_what" class="form-control soft-control" rows="3" placeholder="Contoh: Menjelaskan apa itu AI, contoh penggunaannya sehari-hari, dan dampaknya bagi efisiensi kerja..."></textarea>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="soft-label">Gaya Bahasa (Tone of Voice)</label>
                            <select id="prompt_style" class="form-control soft-control">
                                <option value="Informatif dan edukatif">Edukasi / Informatif</option>
                                <option value="Santai, ramah, dan komunikatif layaknya blogger">Santai & Komunikatif</option>
                                <option value="Jurnalistik formal layaknya reporter berita">Berita Formal</option>
                                <option value="Kreatif, imajinatif, dan bercerita">Kreatif / Storytelling</option>
                                <option value="Persuasif dan menarik untuk promosi (Copywriting)">Promosi / Persuasif</option>
                                <option value="Resmi dan kaku layaknya dokumen formal/akademik">Resmi / Akademik</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="soft-label">Call to Action / Penutup (Opsional)</label>
                            <input type="text" id="prompt_cta" class="form-control soft-control" placeholder="Contoh: Ajak pembaca untuk berkomentar atau mencoba produk...">
                        </div>
                    </div>
                    <hr>
                    <button type="button" class="btn btn-primary btn-block mb-3" style="border-radius: 8px; font-weight: 600; padding: 10px;" onclick="generatePromptText()">
                        <i class="fa fa-cogs mr-1"></i> Generate Prompt
                    </button>
                    <div class="form-group mb-0">
                        <label class="soft-label">Hasil Prompt (Salin teks ini ke ChatGPT / AI Anda)</label>
                        <textarea id="prompt_result" class="form-control soft-control" rows="8" style="background:#f8fafc;" readonly></textarea>
                        <div class="mt-3">
                            <button type="button" class="btn btn-success btn-sm" style="border-radius: 6px; font-weight: 600;" onclick="copyPrompt()">
                                <i class="fa fa-copy mr-1"></i> Salin ke Clipboard
                            </button>
                            <button type="button" class="btn btn-info btn-sm ml-2" style="border-radius: 6px; font-weight: 600;" onclick="generateDirectToEditor()">
                                <i class="fa fa-magic mr-1"></i> Generate Langsung ke Editor
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function generatePromptText() {
            let topic = $('#prompt_topic').val() || '[Topik Belum Diisi]';
            let context = $('#prompt_context').val();
            let audience = $('#prompt_audience').val();
            let what = $('#prompt_what').val() || '[Poin Utama Belum Diisi]';
            let style = $('#prompt_style').val();
            let cta = $('#prompt_cta').val();
            
            let prompt = "Bertindaklah sebagai penulis profesional. Tolong buatkan sebuah konten/artikel dengan detail instruksi berikut:\n\n";
            prompt += "- Topik Utama / Judul: " + topic + "\n";
            if(context) prompt += "- Konteks / Latar Belakang: " + context + "\n";
            if(audience) prompt += "- Target Pembaca: " + audience + "\n";
            prompt += "- Poin-Poin Penting yang Wajib Disampaikan:\n  " + what.replace(/\n/g, "\n  ") + "\n\n";
            prompt += "- Gaya Bahasa Tulisan: " + style + "\n";
            if(cta) prompt += "- Penutup / Call-to-Action: " + cta + "\n\n";
            prompt += "Tulis konten tersebut dengan struktur paragraf yang rapi, transisi antar ide yang mengalir dengan baik, dan panjang teks yang memadai agar pesan tersampaikan secara utuh.";
            
            $('#prompt_result').val(prompt);
        }
        
        function copyPrompt() {
            let copyText = document.getElementById("prompt_result");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            document.execCommand("copy");
            
            let btn = $(event.currentTarget);
            let oldHtml = btn.html();
            btn.html('<i class="fa fa-check"></i> Tersalin!');
            btn.removeClass('btn-success').addClass('btn-info');
            setTimeout(function(){
                btn.html(oldHtml);
                btn.removeClass('btn-info').addClass('btn-success');
            }, 2000);
        }

        function generateDirectToEditor() {
            let promptText = $('#prompt_result').val();
            if(!promptText) {
                kabari("Silakan klik 'Generate Prompt' terlebih dahulu.", 'warning');
                return;
            }
            
            $('#aiPrompt').val(promptText);
            $('#promptGeneratorModal').modal('hide');
            setTimeout(function() {
                $('#btnGenerateAI').click();
            }, 300);
        }
    </script>
@endif

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
      <form id="formAddCategory">
      <div class="modal-header bg-primary text-white p-3">
        <h5 class="modal-title font-weight-bold" style="font-size: 16px;" id="addCategoryModalLabel">
            <i class="fa fa-plus-circle mr-1.5"></i> Tambah Kategori Baru
        </h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4">
          <div class="form-group mb-0">
            <label for="categoryName" class="soft-label">Nama Kategori</label>
            <input type="text" class="form-control soft-control" id="categoryName" name="name" required placeholder="Masukkan nama kategori baru...">
            <input type="hidden" name="status" value="publish">
          </div>
      </div>
      <div class="modal-footer p-3 bg-light">
        <button type="button" class="btn btn-secondary btn-sm px-3" data-dismiss="modal" style="border-radius: 6px;">Batal</button>
        <button type="submit" class="btn btn-primary btn-sm px-4 font-weight-bold" id="btnSaveCategory" style="border-radius: 6px;">Simpan Kategori</button>
      </div>
      </form>
    </div>
  </div>
</div>

@if(current_module()->form->category)
@push('scripts')
<script>
    $('#formAddCategory').on('submit', function(e) {
        e.preventDefault();
        let btn = $('#btnSaveCategory');
        
        btn.attr('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');
        
        $.ajax({
            url: "{{ route($post->type . '.category.store') }}",
            type: "POST",
            data: $(this).serialize() + "&_token={{ csrf_token() }}",
            success: function(res) {
                if(res.success) {
                    $('#addCategoryModal').modal('hide');
                    $('#categoryName').val('');
                    
                    let newOption = new Option(res.data.name, res.data.id, true, true);
                    $('#category_select2').append(newOption).trigger('change');
                    
                    btn.attr('disabled', false).html('Simpan Kategori');
                } else {
                    notif('Gagal menambahkan kategori', 'danger');
                    btn.attr('disabled', false).html('Simpan Kategori');
                }
            },
            error: function(err) {
                let msg = 'Terjadi kesalahan.';
                if(err.responseJSON && err.responseJSON.message) {
                    msg = err.responseJSON.message;
                }
                notif(msg, 'danger');
                btn.attr('disabled', false).html('Simpan Kategori');
            }
        });
    });
</script>
@endpush
@endif

@endsection