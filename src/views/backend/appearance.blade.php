@extends('cms::backend.layout.app', ['title' => 'Setting › Template'])
@section('content')

    <div class="row">
    <div class="col-lg-12 mb-3">
      <h3 style="font-weight:normal;float: left;"> <i class="fa fa-brush"></i>  Setting › Template </h3>


            <div class="btn-group  pull-right">
              @if(get_option('can_edit_template')=='Y' || is_main_domain())
          <a wire:navigate href="{{ route('appearance.editor') }}" class="btn btn-warning btn-sm btn-md "> <i class="fa fa-code"></i>
            Edit Template</a>
            @endif
                <a href="{{route('panel.dashboard')}}" class="btn btn-danger btn-sm"> <i class="fa fa-undo" aria-hidden></i> Kembali</a>
            </div>

        </div>






    <div class="col-lg-3" style="max-height: 85vh;overflow:auto">
        <style>
            #appearanceTabs {
                border-bottom: 2px solid #e9ecef;
                margin-bottom: 20px !important;
            }
            #appearanceTabs .nav-link {
                border: none;
                border-bottom: 3px solid transparent;
                border-radius: 0;
                color: #6c757d;
                font-weight: 600;
                padding: 12px 15px;
                transition: all 0.2s ease-in-out;
            }
            #appearanceTabs .nav-link:hover {
                color: #495057;
                border-bottom-color: #dee2e6;
            }
            #appearanceTabs .nav-link.active {
                color: #0d6efd;
                border-bottom-color: #0d6efd;
                background-color: transparent;
            }
            #appearanceTabsContent {
                background-color: #ffffff;
                padding: 18px;
                border-radius: 8px;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
                border: 1px solid #e2e8f0;
            }
        </style>

        <ul class="nav nav-tabs nav-justified" id="appearanceTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" id="tentang-tab" data-toggle="tab" href="#tentang" role="tab" aria-controls="tentang" aria-selected="true">
                    <i class="fa fa-info-circle mr-1"></i> Tentang
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" id="konfigurasi-tab" data-toggle="tab" href="#konfigurasi" role="tab" aria-controls="konfigurasi" aria-selected="false">
                    <i class="fa fa-cogs mr-1"></i> Pengaturan
                </a>
            </li>
        </ul>

        <div class="tab-content" id="appearanceTabsContent">
            <!-- Tab Tentang -->
            <div class="tab-pane fade show active" id="tentang" role="tabpanel" aria-labelledby="tentang-tab">
                @if(is_main_domain())
                <h6>Info Template</h6>

                <ul class="list-group mb-3">
                    {{template_info()}}
                    <div class="">
                    </div>
                </ul>
                @endif
                    <label class="font-weight-bold mb-1">Ganti Template ? {!! help('Perhatian : Ganti Template akan menimpa template yang sedang digunakan') !!}</label>
                
                @if(is_main_domain() || get_option('can_upload_template', 'N') === 'Y')
                <form action="{{ URL::full() }}" method="post" enctype="multipart/form-data" id="formUploadTemplate" class="mb-2">
                    @csrf
                    @if(is_main_domain())
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold text-dark mb-1">Pilih Folder Template:</label>
                        <select name="slug" id="selectTemplateManual" class="form-control form-control-sm">
                            <option value="">-- Pilih Folder Template --</option>
                            @php
                                $templatePath = resource_path('views/template');
                                $templateList = $templateFolders ?? (\Illuminate\Support\Facades\File::isDirectory($templatePath)
                                    ? array_map('basename', \Illuminate\Support\Facades\File::directories($templatePath))
                                    : []);
                                sort($templateList);
                                $activeTemplate = template();
                            @endphp
                            @foreach($templateList as $folder)
                                <option value="{{ $folder }}" {{ $activeTemplate === $folder ? 'selected' : '' }}>
                                    {{ $folder }} {{ $activeTemplate === $folder ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="text-align:center;font-weight:bold;font-size:11px;padding:0.25rem 0;" class="text-muted">Atau Upload ZIP</div>
                    @endif
                    <input type="file" accept="application/zip,x-zip-compressed,.zip" class="template mb-2" name="template" id="inputTemplateFile">
                    <button type="submit" id="btnUploadTemplate" class="btn btn-sm btn-danger w-100 mt-2" style="display: none;">
                    <i class="fa fa-exclamation-triangle"></i> Ganti Sekarang !
                    </button>
                </form>
                <div style="text-align:center;font-weight:bold;padding:0.5rem">Atau</div>
                @endif

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                    const form = document.getElementById('formUploadTemplate');
                    const fileInput = document.getElementById('inputTemplateFile');
                    const btnSubmit = document.getElementById('btnUploadTemplate');
                    const selectTemplate = document.getElementById('selectTemplateManual');
                    const activeTemplate = @json(template());
                    
                    if (!form || !btnSubmit) return;

                    function checkTemplateSelected() {
                        const hasHiddenInput = form.querySelector('input.gmedia-hidden[value]') !== null;
                        const hasFileSelected = fileInput && fileInput.files && fileInput.files.length > 0;
                        const hasSelectVal = selectTemplate && selectTemplate.value && selectTemplate.value !== activeTemplate;

                        if (hasHiddenInput || hasFileSelected || hasSelectVal) {
                            btnSubmit.style.display = 'block';
                        } else {
                            btnSubmit.style.display = 'none';
                        }
                    }

                    if (fileInput) {
                        fileInput.addEventListener('change', function () {
                            if (selectTemplate) {
                                selectTemplate.value = activeTemplate;
                                if (window.jQuery && $(selectTemplate).data('select2')) {
                                    $(selectTemplate).trigger('change.select2');
                                }
                            }
                            checkTemplateSelected();
                        });
                    }

                    if (selectTemplate) {
                        selectTemplate.addEventListener('change', function () {
                            if (this.value && this.value !== activeTemplate) {
                                if (fileInput) {
                                    fileInput.value = '';
                                }
                                const gmediaHidden = form.querySelector('input.gmedia-hidden');
                                if (gmediaHidden) {
                                    gmediaHidden.remove();
                                }
                            }
                            checkTemplateSelected();
                        });

                        if (window.jQuery && $.fn.select2) {
                            $(selectTemplate).select2({
                                placeholder: '-- Pilih Folder Template --',
                                width: '100%'
                            }).on('change', function () {
                                if (this.value && this.value !== activeTemplate) {
                                    if (fileInput) {
                                        fileInput.value = '';
                                    }
                                    const gmediaHidden = form.querySelector('input.gmedia-hidden');
                                    if (gmediaHidden) {
                                        gmediaHidden.remove();
                                    }
                                }
                                checkTemplateSelected();
                            });
                        }
                    }

                    const observer = new MutationObserver(function () {
                        checkTemplateSelected();
                    });
                    observer.observe(form, { childList: true, subtree: true });

                    checkTemplateSelected();
                    });
                </script>
                <a wire:navigate href="{{ route('appearance.template_store') }}" class="btn btn-info btn-sm w-100 mb-3">
                    <i class="fa fa-cloud-download-alt"></i> Pilih dari Cloud
                </a>

                <h6>Modul Aktif {!! help('Untuk Melihat contoh preview halaman dari masing-masing module, silahkan klik') !!}</h6>
                <div class="accordion mb-3" id="accordionExample" >
                @php 
                    $module = collect(get_module())->where('public', true)->sortBy('position');
                    if (config('modules.multisite_enabled')) {
                        $disallowedModules = app()->bound('tenant') ? app('tenant')->modules ?? [] : [];
                        if (is_string($disallowedModules)) {
                            $disallowedModules = json_decode($disallowedModules, true) ?? [];
                        }
                        if (is_array($disallowedModules) && count($disallowedModules) > 0) {
                            $module = $module->whereNotIn('name', $disallowedModules);
                        }
                    }
                    $data = query()->selectedColumn()->whereIn('type', $module->pluck('name')->toArray())->with('category')->limit(1)->get();
                @endphp
                    @foreach($module as $row)
                    <div class="card">
                    <div class="card-header" id="heading{{ $row->name }}" style="padding:0">
                        <span class="btn btn-link btn-block text-left" type="button" data-toggle="collapse" data-target="#{{ $row->name }}" aria-expanded="true" aria-controls="{{ $row->name }}">
                        <i class="fa {{ $row->icon }}"></i> {{ $row->title }}
                        </span>
                    </div>

                    <div id="{{ $row->name }}" class="collapse {{ $loop->first ? 'show' : '' }}" aria-labelledby="heading{{ $row->name }}" data-parent="#accordionExample">
                        <div class="card-body py-2 pl-3" >
                            <ul style="margin:0;padding:0;list-style:none">
                        @if($row->web->index)
                        <li>
                            <a href="javascript::void(0)" onclick="$('.preview').attr('src','{{ url($row->name) }}')"> <i class="fa fa-arrow-right"></i> View INDEX</a>
                        </li>
                        @endif
                        @if($row->web->detail)
                        <li>
                        @php
                        $detail= $data->where('type',$row->name)->first();
                        @endphp
                            <a href="javascript::void(0)" onclick="$('.preview').attr('src','{{ url($detail->url ?? '/') }}')"> <i class="fa fa-arrow-right"></i> View DETAIL</a>
                        </li>
                        @endif
                        @if($row->form->category)
                        @php 
                        $category = Leazycms\Web\Models\Category::whereType($row->name)->whereHas('posts')->first();
                        
                        @endphp
                        <li>
                            <a href="javascript::void(0)"  onclick="$('.preview').attr('src','{{ url($category->url ?? '/') }}')"> <i class="fa fa-arrow-right"></i>  View CATEGORY</a>

                        </li>
                        @endif
                    
                        </ul>
                        </div>
                    </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Tab Konfigurasi -->
            <div class="tab-pane fade" id="konfigurasi" role="tabpanel" aria-labelledby="konfigurasi-tab">
                @php $template_asset = config('modules.config.option.template') ?? null;
                @endphp

                <h6> <i class="fa fa-gear"></i> Template Setting</h6>
                <form action="{{ URL::current() }}" class="template-setting mb-4" method="post" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="template_setting" value="true">
                    <div class="row">
                        <div class="col-lg-12">
                            <small>Konten Halaman Utama {!! help('Hanya tersedia jika template menyediakan pilihan halaman utama') !!}</small>
                            <select class="form-control form-control-sm" name="home_page">
                                <option value="default">Default</option>
                                @foreach ($home as $r)
                                    <option value="{{ $r }}"
                                        {{ $r == get_option('home_page') ? 'selected' : '' }}>{{ str(str_replace('.blade.php', '', $r))->upper() }}</option>
                                @endforeach
                            </select>
                        </div>
            
                        @if($template_asset && is_array($template_asset))
                        @foreach ($template_asset as $field)
                            @php
                                $fieldName = $field[0] ?? '';
                                $fieldMeta = $field[1] ?? 'text';
                                $fieldDefault = null;
                                $fieldHelper = null;
                                $fieldRequired = false;
                                
                                if (is_array($fieldMeta) && isset($fieldMeta['type'])) {
                                    $fieldType = $fieldMeta['type'];
                                    $fieldDefault = $fieldMeta['default'] ?? null;
                                    $fieldHelper = $fieldMeta['helper'] ?? null;
                                    $fieldRequired = $fieldMeta['required'] ?? false;
                                    $fieldExtra = $fieldMeta['mime_type'] ?? null;
                                } elseif (is_object($fieldMeta) && isset($fieldMeta->type)) {
                                    $fieldType = $fieldMeta->type;
                                    $fieldDefault = $fieldMeta->default ?? null;
                                    $fieldHelper = $fieldMeta->helper ?? null;
                                    $fieldRequired = $fieldMeta->required ?? false;
                                    $fieldExtra = $fieldMeta->mime_type ?? null;
                                } else {
                                    $fieldType = $fieldMeta;
                                    $fieldDefault = (isset($field[2]) && (is_string($field[2]) || is_numeric($field[2]) || is_bool($field[2])) && $fieldType !== 'file' && $fieldType !== 'break' && !is_array($fieldType)) ? $field[2] : null;
                                    $fieldRequired = isset($field[3]);
                                    $fieldExtra = $field[2] ?? null;
                                }

                                $fieldSlug = _us($fieldName);
                                $savedVal = get_option($fieldSlug);
                                $displayVal = ($savedVal !== null && $savedVal !== '') ? $savedVal : ($fieldDefault ?? '');

                                $colClass = 'col-lg-12';
                                if (in_array($fieldName, ['Logo Title', 'Logo Description'])) {
                                    $colClass = 'col-9 col-lg-9 pr-1';
                                } elseif (in_array($fieldName, ['Logo Title Color', 'Logo Description Color'])) {
                                    $colClass = 'col-3 col-lg-3 pl-1';
                                }
                            @endphp
                        <div class="{{ $colClass }}">

                            @if(is_array($fieldType))
                            <small class="font-weight-bold text-dark">{{ str($fieldName)->headline() }}</small><br>
                            <select name="{{ $fieldSlug }}" class="form-control form-control-sm"  @if (isset($fieldExtra)) required @endif onchange="previewPreload()">
                                <option value="">Tanpa Preload</option>
                                @foreach($fieldType as $row)
                                <option value="{{ $row }}" {{ $displayVal == $row ? 'selected' : '' }}>{{ str($row)->headline() }}</option>
                                @endforeach
                            </select>
                            @if($fieldSlug === 'preload_effect')
                               
                                <script>
                                    function previewPreload() {
                                        var effect = document.querySelector('select[name="preload_effect"]').value;
                                        var color = document.querySelector('input[name="preload_color"]') ? document.querySelector('input[name="preload_color"]').value : '#2563eb';
                                        var iframe = document.querySelector('.preview');
                                        if (iframe) {
                                            var baseUrl = iframe.src.split('?')[0];
                                            iframe.src = baseUrl + '?preview_preload=' + encodeURIComponent(effect) + '&preview_color=' + encodeURIComponent(color);
                                        }
                                    }
                                </script>
                            @endif
                            @elseif ($fieldType === 'file')
                            
                                <small class="font-weight-bold text-dark">{{ str($fieldName)->headline() }}</small><br>
                                <div class="template-file-field" data-field="{{ $fieldSlug }}">
                                    @if (media_exists($savedVal))
                                        <div class="media-preview-wrapper">
                                        <a href="{{ $savedVal }}" target="_blank"
                                            class="btn btn-sm btn-outline-primary mb-2">{{ basename($savedVal) }}</a> <i
                                            title="Hapus File" class="fa fa-trash text-danger pointer btn-remove-media"
                                            data-field="{{ $fieldSlug }}"></i><br>
                                        </div>
                                    @endif
                                        <div class="media-input-wrapper" style="{{ (media_exists($savedVal)) ? 'display:none;' : '' }}">
                                        <input @if (isset($field[3])) required @endif type="file" accept="{{ $fieldExtra ?? 'image/*' }}"
                                            class="compress-image form-control-sm form-control-file mb-2" name="{{ $fieldSlug }}">
                                        </div>
                                </div>
                            @elseif($fieldType === 'break')
                                <div class="sub-section-header mt-4 mb-3 pt-3 border-top w-100">
                                    <div class="d-flex align-items-center">
                                        <div class="badge badge-primary px-3 py-1.5 mr-2 font-weight-bold text-uppercase" style="font-size: 12px; letter-spacing: 0.5px; border-radius: 6px;">
                                            <i class="fa fa-layer-group mr-1.5"></i> {{ str($fieldName)->headline() }}
                                        </div>
                                        <div class="flex-grow-1" style="height: 2px; background: linear-gradient(to right, rgba(0,123,255,0.4), rgba(0,123,255,0.05));"></div>
                                    </div>
                                    @if(!empty($fieldExtra))
                                        <small class="text-muted d-block mt-1 pl-1">{{ $fieldExtra }}</small>
                                    @endif
                                </div>
                              @if($fieldName=='Logo')
                              <small>Preview</small>
                              <img src="{{ url('logo.webp') }}?time={{ time() }}" alt="Logo Preview" class="template-logo-preview" style="height: auto;display: flex;margin: auto;width:100%">
                              @endif
                            @elseif($fieldType === 'color')
                                @php
                                    $colorLabel = in_array($fieldName, ['Logo Title Color', 'Logo Description Color']) ? 'Warna' : str($fieldName)->headline();
                                @endphp
                                <small class="font-weight-bold text-dark">{{ $colorLabel }}</small><br>
                                <input type="color" name="{{ $fieldSlug }}" class="form-control form-control-sm" style="width: 100%; max-width: 80px; height: 31px; padding: 2px;" value="{{ $displayVal ?: '#000000' }}">
                            @elseif($fieldType === 'textarea')
                                <small class="font-weight-bold text-dark">{{ str($fieldName)->headline() }}</small><br>
                                <textarea @if ($fieldRequired) required @endif class="form-control form-control-sm" name="{{ $fieldSlug }}" rows="3" placeholder="Masukkan {{ $fieldName }}">{{ $displayVal }}</textarea>
                            @elseif($fieldType === 'toggle')
                                @php
                                    $onLabel = is_array($fieldMeta ?? null) ? ($fieldMeta['on'] ?? $fieldMeta['data_on'] ?? $fieldMeta['on_label'] ?? 'True') : ($fieldMeta->on ?? $fieldMeta->data_on ?? $fieldMeta->on_label ?? 'True');
                                    $offLabel = is_array($fieldMeta ?? null) ? ($fieldMeta['off'] ?? $fieldMeta['data_off'] ?? $fieldMeta['off_label'] ?? 'False') : ($fieldMeta->off ?? $fieldMeta->data_off ?? $fieldMeta->off_label ?? 'False');
                                    $onLower = strtolower(trim((string)$onLabel));
                                    $valLower = strtolower(trim((string)$displayVal));
                                    $isChecked = in_array($valLower, ['true', '1', 'on', 'yes', $onLower], true) || $displayVal === true;
                                    $onStyle = is_array($fieldMeta ?? null) ? ($fieldMeta['onstyle'] ?? 'outline-success') : ($fieldMeta->onstyle ?? 'outline-success');
                                    $offStyle = is_array($fieldMeta ?? null) ? ($fieldMeta['offstyle'] ?? 'outline-danger') : ($fieldMeta->offstyle ?? 'outline-danger');
                                    $maxLen = max(mb_strlen((string)$onLabel), mb_strlen((string)$offLabel));
                                    $toggleWidth = is_array($fieldMeta ?? null) && !empty($fieldMeta['width']) ? $fieldMeta['width'] : max(80, ($maxLen * 10) + 42);
                                @endphp
                                <small for="{{ $fieldSlug }}">{{ $fieldName }}</small>
                                <div class="mt-1 mb-2">
                                    <input type="hidden" name="{{ $fieldSlug }}" value="false">
                                    <input type="checkbox"
                                        id="toggle_{{ $fieldSlug }}"
                                        name="{{ $fieldSlug }}"
                                        value="true"
                                        data-toggle="toggle"
                                        data-on="{{ $onLabel }}"
                                        data-off="{{ $offLabel }}"
                                        data-onstyle="{{ $onStyle }}"
                                        data-offstyle="{{ $offStyle }}"
                                        data-size="sm"
                                        data-width="{{ $toggleWidth }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        {{ $fieldRequired ? 'required' : '' }}>
                                </div>
                                @if(!empty($fieldHelper))
                                    <small class="form-text text-muted mb-2">{{ $fieldHelper }}</small>
                                @endif
                            @else
                                <small class="font-weight-bold text-dark">{{ str($fieldName)->headline() }}</small><br>
                                <input @if ($fieldRequired) required @endif type="{{ $fieldType }}"
                                    class="form-control form-control-sm mb-2" name="{{ $fieldSlug }}"
                                    placeholder="Masukkan {{ $fieldName }}" value="{{ $displayVal }}">
                            @endif
                        </div>
                        @endforeach
                        @endif
                    </div>
                    <button type="submit" class="submit_form btn w-100 mt-2 btn-sm btn-outline-primary"> <i class="fa fa-save" ></i> Simpan Pengaturan</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-9">

    <iframe  src="{{ url('/') }}?reload={{ time() }}" frameborder="0" class="w-100 preview" style="height: 85vh;border-radius:5px;border:4px solid rgb(48, 48, 48)"></iframe>


    </div>

    </div>


    <!-- Hidden form for installing cloud template -->
    <form id="install-cloud-form" action="{{ route('appearance.install_cloud') }}" method="POST" style="display: none;">
        @csrf
        <input type="hidden" name="url" id="install-cloud-url">
    </form>

  @push('styles')
    <link href="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/css/bootstrap4-toggle.min.css" rel="stylesheet">
    <style>
        .toggle.btn {
            min-height: 30px;
        }
        .toggle.btn-sm {
            min-height: 28px;
        }
        .toggle.btn .toggle-on,
        .toggle.btn .toggle-off {
            font-size: 11.5px !important;
            font-weight: 600 !important;
            line-height: 1.4 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            white-space: nowrap !important;
        }
        .toggle.btn .toggle-on {
            padding: 4px 18px 4px 12px !important;
        }
        .toggle.btn .toggle-off {
            padding: 4px 12px 4px 18px !important;
        }
    </style>
  @endpush

  @push('scripts')
    <script src="https://cdn.jsdelivr.net/gh/gitbrent/bootstrap4-toggle@3.6.1/js/bootstrap4-toggle.min.js"></script>
    <script>
        $(function () {
            function initAppearanceToggles($ctx) {
                if (typeof $.fn.bootstrapToggle === 'function') {
                    $ctx.find('input[data-toggle="toggle"]').each(function () {
                        if (!$(this).parent().hasClass('toggle')) {
                            $(this).bootstrapToggle();
                        }
                        var w = $(this).data('width');
                        if (w) {
                            $(this).parent('.toggle').css('width', w + 'px');
                        }
                    });
                }
            }

            initAppearanceToggles($(document));

            // Pastikan ukuran dihitung ulang saat beralih ke tab Pengaturan
            $('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
                var target = $(e.target).attr('href');
                if (target === '#konfigurasi') {
                    initAppearanceToggles($(target));
                }
            });

            /* Simpan pengaturan template via AJAX */
            function appearanceNotif(message, type) {
                if (typeof notif === 'function') {
                    notif(message, type);
                } else {
                    alert(message);
                }
            }

            function reloadAppearancePreview() {
                var iframe = document.querySelector('.preview');
                if (!iframe) return;
                var stamp = Date.now();
                try {
                    var url = new URL(iframe.contentWindow.location.href);
                    url.searchParams.delete('preview_preload');
                    url.searchParams.delete('preview_color');
                    url.searchParams.set('reload', stamp);
                    iframe.contentWindow.location.replace(url.toString());
                } catch (err) {
                    iframe.src = iframe.src.split('?')[0] + '?reload=' + stamp;
                }
                var logo = document.querySelector('.template-logo-preview');
                if (logo) {
                    var logoSrc = @json(url('logo.webp')) + '?time=' + stamp;
                    logo.setAttribute('data-src', logoSrc);
                    logo.setAttribute('src', logoSrc);
                }
            }

            function renderTemplateFileField($box, value) {
                var name = $box.data('field');
                var $oldInput = $box.find('input[type="file"]').first();
                var $input = $('<input type="file" class="compress-image form-control-sm form-control-file mb-2">')
                    .attr('name', name)
                    .attr('accept', $oldInput.attr('accept') || 'image/*')
                    .prop('required', $oldInput.prop('required'));
                var $inputWrapper = $('<div class="media-input-wrapper"></div>').append($input);

                $box.empty();
                if (value) {
                    var $link = $('<a target="_blank" class="btn btn-sm btn-outline-primary mb-2"></a>')
                        .attr('href', value)
                        .text(value.split('/').pop());
                    var $remove = $('<i title="Hapus File" class="fa fa-trash text-danger pointer btn-remove-media"></i>')
                        .attr('data-field', name);
                    $box.append($('<div class="media-preview-wrapper"></div>').append($link, ' ', $remove, '<br>'));
                    $inputWrapper.css('display', 'none');
                }
                $box.append($inputWrapper);
                if (typeof window.initGlobalFilePickers === 'function') {
                    window.initGlobalFilePickers();
                }
            }

            $('form.template-setting').on('submit', function (e) {
                e.preventDefault();
                var form = this;
                var $form = $(form);
                var $btn = $form.find('button[type="submit"]');
                if ($btn.prop('disabled')) return;

                var btnHtml = $btn.html();
                $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: { 'Accept': 'application/json' }
                }).done(function (res) {
                    $.each((res && res.files) || {}, function (field, value) {
                        var $box = $form.find('.template-file-field').filter(function () {
                            return $(this).data('field') === field;
                        });
                        if ($box.length) {
                            renderTemplateFileField($box, value);
                        }
                    });
                    appearanceNotif((res && res.message) || 'Berhasil diupdate', 'success');
                    reloadAppearancePreview();
                }).fail(function (xhr) {
                    var message = 'Gagal menyimpan pengaturan.';
                    var json = xhr.responseJSON || {};
                    if (xhr.status === 419) {
                        message = 'Sesi telah berakhir, silakan muat ulang halaman.';
                    } else if (json.errors) {
                        var firstKey = Object.keys(json.errors)[0];
                        message = firstKey ? json.errors[firstKey][0] : (json.message || message);
                    } else if (json.message) {
                        message = json.message;
                    }
                    appearanceNotif(message, 'danger');
                }).always(function () {
                    $btn.prop('disabled', false).html(btnHtml);
                });
            });
        });
    </script>
    @include('cms::backend.layout.js')
  @endpush
@endsection
