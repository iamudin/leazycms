@php
    $mod = $mod ?? (isset($module) ? get_module($module) : null);
    if (!$mod || (config('modules.multisite_enabled') && function_exists('disallow_modules') && !empty($module) && disallow_modules($module))) {
        return;
    }
    $form_id = $form_id ?? ('lz-form-' . $module . '-' . uniqid());
    $action = $action ?? post_form_url($module);
    $submit_text = $submit_text ?? 'Kirim';
    $submit_class = $submit_class ?? '';
    $form_class = $form_class ?? '';
    $status = $status ?? 'publish';
    $title_field = $title_field ?? null;
    $title_as_id = $title_as_id ?? ($options['title_as_id'] ?? ($mod->form->title_as_id ?? false));
    $title_as_id_str = is_array($title_as_id) ? json_encode($title_as_id) : ($title_as_id === true ? '1' : (string) ($title_as_id ?: ''));
    $has_captcha = $has_captcha ?? (isset($options['captcha']) ? !empty($options['captcha']) : (!empty($mod->form->captcha)));
    $captcha_label = $captcha_label ?? ($options['captcha_label'] ?? ($options['captcha_title'] ?? (is_array($options['captcha'] ?? null) ? ($options['captcha']['label'] ?? $options['captcha']['title'] ?? null) : null) ?? (is_string($options['captcha'] ?? null) ? $options['captcha'] : null) ?? 'Kode Keamanan'));
    $captcha_placeholder = $captcha_placeholder ?? ($options['captcha_placeholder'] ?? (is_array($options['captcha'] ?? null) ? ($options['captcha']['placeholder'] ?? null) : null) ?? 'Ketik 5 digit kode di atas');
    $captcha_str = $has_captcha ? '1' : '0';
    $redirect = $redirect ?? null;
    $success_message = $success_message ?? 'Data berhasil disimpan.';
    $ajax = $ajax ?? true;
    // Label nomor di alert berhasil, mis. 'Kode Pengaduan'. Dipakai kiriman biasa dan AJAX
    $title_label = rtrim((string) ($mod->datatable->data_title ?? ''), ': ') ?: 'Nomor ID / Registrasi';
    $errors = $errors ?? session('errors', new \Illuminate\Support\ViewErrorBag);
    $has_rich_text = false;
@endphp

<div class="lz-form-wrapper" id="{{ $form_id }}-wrapper">
    <style>
        .lz-form-container {
            width: 100%;
            margin: 0 auto;
            font-family: inherit;
        }
        .lz-form-card {
            background-color: var(--lz-form-bg, #ffffff);
            border: 1px solid var(--lz-form-border, #e2e8f0);
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            transition: all 0.3s ease;
        }
        .dark .lz-form-card, [data-theme="dark"] .lz-form-card {
            background-color: var(--lz-form-bg-dark, #1e293b);
            border-color: var(--lz-form-border-dark, #334155);
            color: #f8fafc;
        }
        .lz-form-group {
            margin-bottom: 1.25rem;
        }
        .lz-form-label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.375rem;
            color: var(--lz-form-text, #334155);
        }
        .dark .lz-form-label, [data-theme="dark"] .lz-form-label {
            color: #cbd5e1;
        }
        .lz-form-required {
            color: #ef4444;
            margin-left: 0.25rem;
        }
        .lz-form-control {
            width: 100%;
            padding: 0.625rem 0.875rem;
            font-size: 0.875rem;
            line-height: 1.5;
            color: #1e293b;
            background-color: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            box-sizing: border-box;
            outline: none;
        }
        .dark .lz-form-control, [data-theme="dark"] .lz-form-control {
            background-color: #0f172a;
            border-color: #334155;
            color: #f1f5f9;
        }
        .lz-form-control:focus {
            border-color: #0d9488;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
        }
        .lz-form-control.is-invalid {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
        }
        .lz-form-helper {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 0.25rem;
        }
        .dark .lz-form-helper, [data-theme="dark"] .lz-form-helper {
            color: #94a3b8;
        }
        .lz-form-error {
            font-size: 0.75rem;
            color: #ef4444;
            margin-top: 0.25rem;
            font-weight: 500;
        }
        .lz-form-break {
            margin: 1.75rem 0 1rem 0;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        .dark .lz-form-break, [data-theme="dark"] .lz-form-break {
            border-bottom-color: #334155;
        }
        .lz-form-break-title {
            font-size: 1rem;
            font-weight: 700;
            color: #0d9488;
            margin: 0;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .lz-form-btn-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.75rem;
            font-size: 0.875rem;
            font-weight: 700;
            color: #ffffff;
            background-color: #0d9488;
            border: none;
            border-radius: 0.625rem;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 4px 10px rgba(13, 148, 136, 0.25);
            width: 100%;
        }
        .lz-form-btn-submit:hover {
            background-color: #0f766e;
            box-shadow: 0 6px 14px rgba(13, 148, 136, 0.35);
            transform: translateY(-1px);
        }
        .lz-form-btn-submit:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        /* Animasi tombol, diatur lewat data-state: idle | loading | success | error */
        .lz-form-btn-submit {
            position: relative;
            overflow: hidden;
        }
        .lz-btn-icon {
            display: none;
            box-sizing: border-box;
            flex-shrink: 0;
        }
        .lz-form-btn-submit[data-state="loading"] {
            opacity: 0.9;
            cursor: progress;
        }
        .lz-form-btn-submit[data-state="loading"] .lz-btn-icon {
            display: inline-block;
            width: 1.125rem;
            height: 1.125rem;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 50%;
            animation: lz-spin 0.7s linear infinite;
        }
        .lz-form-btn-submit[data-state="loading"]::after {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            width: 40%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
            animation: lz-sweep 1.2s ease-in-out infinite;
            pointer-events: none;
        }
        .lz-form-btn-submit[data-state="success"] {
            opacity: 1;
            background-color: #15803d;
            box-shadow: 0 4px 10px rgba(21, 128, 61, 0.25);
        }
        .lz-form-btn-submit[data-state="success"] .lz-btn-icon {
            display: inline-block;
            width: 0.4375rem;
            height: 0.8125rem;
            margin: -0.1875rem 0.25rem 0 0.25rem;
            border: solid currentColor;
            border-width: 0 2.5px 2.5px 0;
            transform: rotate(45deg);
            animation: lz-check 0.3s ease-out;
        }
        .lz-form-btn-submit[data-state="error"] {
            animation: lz-shake 0.4s ease;
        }
        .lz-form-fields {
            transition: opacity 0.2s ease;
        }
        form[aria-busy="true"] .lz-form-fields,
        form[aria-busy="true"] .lz-form-group-captcha {
            opacity: 0.6;
            pointer-events: none;
        }
        @keyframes lz-spin { to { transform: rotate(360deg); } }
        @keyframes lz-sweep { from { transform: translateX(-100%); } to { transform: translateX(250%); } }
        @keyframes lz-check { from { opacity: 0; transform: rotate(45deg) scale(0.3); } to { opacity: 1; transform: rotate(45deg) scale(1); } }
        @keyframes lz-shake { 0%, 100% { transform: translateX(0); } 20%, 60% { transform: translateX(-5px); } 40%, 80% { transform: translateX(5px); } }
        @keyframes lz-enter { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: none; } }
        @media (prefers-reduced-motion: reduce) {
            .lz-form-btn-submit[data-state="loading"] .lz-btn-icon { animation-duration: 2s; }
            .lz-form-btn-submit[data-state="loading"]::after { display: none; }
            .lz-form-btn-submit[data-state="success"] .lz-btn-icon,
            .lz-form-btn-submit[data-state="error"],
            .lz-alert-enter { animation: none; }
        }
        .lz-alert {
            padding: 0.875rem 1rem;
            border-radius: 0.625rem;
            font-size: 0.875rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .lz-alert-enter {
            animation: lz-enter 0.25s ease-out;
        }
        .lz-alert-icon {
            width: 1.25rem;
            height: 1.25rem;
            flex-shrink: 0;
        }
        .lz-alert-code {
            margin-top: 0.35rem;
            font-size: 0.8125rem;
        }
        .lz-alert-code span {
            background: rgba(0, 0, 0, 0.08);
            padding: 2px 7px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 0.875rem;
            font-weight: 700;
            overflow-wrap: anywhere;
        }
        .lz-alert-list {
            margin: 0.25rem 0 0 1rem;
            padding: 0;
            list-style: disc;
            font-size: 0.8125rem;
        }
        .lz-alert-success {
            background-color: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }
        .dark .lz-alert-success, [data-theme="dark"] .lz-alert-success {
            background-color: rgba(6, 95, 70, 0.3);
            border-color: #065f46;
            color: #a7f3d0;
        }
        .lz-alert-danger {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }
        .dark .lz-alert-danger, [data-theme="dark"] .lz-alert-danger {
            background-color: rgba(153, 27, 27, 0.3);
            border-color: #991b1b;
            color: #fecaca;
        }
        .lz-form-group-captcha .captcha-form-wrapper {
            margin: 0.375rem 0 0.25rem 0 !important;
        }
        .lz-form-group-captcha .captcha-img-field {
            height: 40px !important;
            border-radius: 0.5rem !important;
            border: 1px solid #cbd5e1 !important;
            cursor: pointer !important;
            transition: opacity 0.2s ease;
        }
        .lz-form-group-captcha .captcha-img-field:hover {
            opacity: 0.85;
        }
        .lz-form-group-captcha .captcha-form-wrapper span {
            height: 40px !important;
            min-height: 40px !important;
            width: 40px !important;
            min-width: 40px !important;
            border-radius: 0.5rem !important;
            border-color: #cbd5e1 !important;
            background: #f8fafc !important;
            color: #475569 !important;
            transition: all 0.2s ease !important;
        }
        .lz-form-group-captcha .captcha-form-wrapper span:hover {
            background: #e2e8f0 !important;
            color: #0d9488 !important;
        }
        .lz-form-group-captcha .captcha-form-wrapper input {
            height: 40px !important;
            min-height: 40px !important;
            border-radius: 0.5rem !important;
            border-color: #cbd5e1 !important;
            color: #1e293b !important;
            background-color: #ffffff !important;
            font-size: 0.875rem !important;
            font-weight: 600 !important;
            letter-spacing: 0.1em !important;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out !important;
        }
        .lz-form-group-captcha .captcha-form-wrapper input:focus {
            border-color: #0d9488 !important;
            box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15) !important;
        }
        .lz-form-group-captcha .captcha-form-wrapper input.is-invalid {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
        }
        .dark .lz-form-group-captcha .captcha-form-wrapper span,
        [data-theme="dark"] .lz-form-group-captcha .captcha-form-wrapper span {
            background: #1e293b !important;
            border-color: #334155 !important;
            color: #94a3b8 !important;
        }
        .dark .lz-form-group-captcha .captcha-form-wrapper span:hover,
        [data-theme="dark"] .lz-form-group-captcha .captcha-form-wrapper span:hover {
            background: #334155 !important;
            color: #2dd4bf !important;
        }
        .dark .lz-form-group-captcha .captcha-form-wrapper input,
        [data-theme="dark"] .lz-form-group-captcha .captcha-form-wrapper input {
            background-color: #0f172a !important;
            border-color: #334155 !important;
            color: #f1f5f9 !important;
        }
    </style>

    <div class="lz-form-container">
        <div class="lz-form-card">
            @if(!empty($options['title']))
                <div style="margin-bottom: 1.25rem; padding-bottom: 0.75rem; border-bottom: 1px solid rgba(226, 232, 240, 0.6);">
                    <h3 style="font-size: 1.25rem; font-weight: 800; margin: 0; color: inherit;">
                        {{ $options['title'] }}
                    </h3>
                    @if(!empty($options['description']))
                        <p style="font-size: 0.875rem; color: #64748b; margin: 0.25rem 0 0 0;">
                            {{ $options['description'] }}
                        </p>
                    @endif
                </div>
            @endif

            <!-- Success Alert -->
            @if(session('success'))
                <div class="lz-alert lz-alert-success lz-alert-static">
                    <svg style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <div>
                        <span>{{ session('success') }}</span>
                        @if(session('post_title') && !str_contains(session('success'), session('post_title')))
                            <div style="margin-top: 0.35rem; font-size: 0.8125rem;">
                                <strong>{{ $title_label }}:</strong> <span style="background: rgba(0,0,0,0.08); padding: 2px 7px; border-radius: 4px; font-family: monospace; font-size: 0.875rem; font-weight: 700;">{{ session('post_title') }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- Errors Alert -->
            @if($errors->any())
                <div class="lz-alert lz-alert-danger lz-alert-static">
                    <svg style="width: 1.25rem; height: 1.25rem; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <div style="font-weight: 600;">Harap periksa kembali isian formulir:</div>
                        <ul style="margin: 0.25rem 0 0 1rem; padding: 0; font-size: 0.8125rem;">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- AJAX Message Box -->
            <div id="{{ $form_id }}-alert" class="lz-alert" style="display: none;"></div>

            <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="{{ $form_class }}" id="{{ $form_id }}" data-ajax="{{ $ajax ? 'true' : 'false' }}" data-max-file="10485760">
                @csrf
                <!-- Honeypot for Anti-Spam -->
                <div style="display: none !important; opacity: 0; position: absolute; left: -9999px;" aria-hidden="true">
                    <input type="text" name="_lz_hp" value="" tabindex="-1" autocomplete="off">
                </div>

                <!-- Hidden Controls -->
                @php
                    $exceptList = (array) ($options['except'] ?? $options['exclude'] ?? []);
                    $exceptKeys = array_map(fn($k) => _us($k), $exceptList);
                    // Ikut sertakan kunci field modul yang tersembunyi karena cocok sebagian (mis. except 'status'
                    // menyembunyikan 'status_pendaftaran'), supaya server juga menolaknya bila disisipkan.
                    $hiddenKeys = collect(custom_field_without_break($mod->form->custom_field ?: []))
                        ->map(fn($cf) => _us($cf[0] ?? ''))
                        ->filter(fn($key) => collect($exceptKeys)->filter()->contains(fn($ex) => \Illuminate\Support\Str::contains($key, $ex)))
                        ->all();
                    $exceptString = implode(',', array_unique(array_merge($exceptKeys, $hiddenKeys)));
                    $formSignature = public_form_signature('form', $module, [$status, $title_field, $redirect, $exceptString, $title_as_id_str, $captcha_str]);
                @endphp
                <input type="hidden" name="_lz_sig" value="{{ $formSignature }}">
                <input type="hidden" name="_lz_ts" value="{{ time() }}">
                <input type="hidden" name="_status" value="{{ $status }}">
                @if($exceptString)
                    <input type="hidden" name="_except" value="{{ $exceptString }}">
                @endif
                @if($redirect)
                    <input type="hidden" name="_redirect" value="{{ $redirect }}">
                @endif
                @if($title_field)
                    <input type="hidden" name="_title_field" value="{{ $title_field }}">
                @endif
                @if(!empty($title_as_id_str))
                    <input type="hidden" name="_title_as_id" value="{{ $title_as_id_str }}">
                @endif
                @if($has_captcha)
                    <input type="hidden" name="_captcha" value="1">
                @endif
                <input type="hidden" name="_success_message" value="{{ $success_message }}">

                <!-- Form Fields -->
                <div class="lz-form-fields">
                    @foreach($fields as $field)
                        @php
                            $label = $field[0] ?? '';
                            $meta = $field[1] ?? [];
                            if (is_string($meta)) {
                                $meta = ['type' => $meta];
                            } elseif (is_object($meta)) {
                                $meta = (array) $meta;
                            }

                            // Sembunyikan field title sepenuhnya dari formulir jika title_as_id aktif
                            if (!empty($title_as_id) && (($meta['type'] ?? '') === 'title' || ($meta['name'] ?? '') === 'title')) {
                                continue;
                            }

                            // 1. Pengecualian field bertanda admin only / public => false
                            if (isset($meta['public']) && $meta['public'] === false) {
                                continue;
                            }
                            if (!empty($meta['admin_only']) || !empty($meta['hide_public'])) {
                                continue;
                            }

                            $checkKey = _us($meta['key'] ?? $meta['name'] ?? $label);

                            // 2. Pengecualian field yang ada di daftar except / exclude
                            $isExcluded = false;
                            foreach ($exceptKeys as $ex) {
                                if ($checkKey === $ex || \Illuminate\Support\Str::is($ex, $checkKey) || \Illuminate\Support\Str::contains($checkKey, $ex)) {
                                    $isExcluded = true;
                                    break;
                                }
                            }
                            if ($isExcluded) {
                                continue;
                            }

                            $type = $meta['type'] ?? 'text';
                            $required = !empty($meta['required']);
                            $helper = $meta['helper'] ?? '';
                            $placeholder = $meta['placeholder'] ?? ($meta['helper'] ?? '');
                            $optionsList = $meta['options'] ?? [];
                            $accept = mime_type_string($meta['accept'] ?? ($meta['mime_type'] ?? null));

                            // Tentukan apakah standard column post atau custom data_field
                            $isStandard = in_array($type, ['title', 'content', 'description', 'media', 'category', 'category_id', 'parent', 'parent_id']) 
                                          || in_array(($meta['name'] ?? ''), ['title', 'content', 'description', 'media', 'category_id', 'parent_id']);
                            
                            if ($isStandard) {
                                if ($type === 'title' || ($meta['name'] ?? '') === 'title') {
                                    $inputName = 'title';
                                    $errorKey = 'title';
                                } elseif ($type === 'content' || ($meta['name'] ?? '') === 'content') {
                                    $inputName = 'content';
                                    $errorKey = 'content';
                                } elseif ($type === 'description' || ($meta['name'] ?? '') === 'description') {
                                    $inputName = 'description';
                                    $errorKey = 'description';
                                } elseif ($type === 'media' || ($meta['name'] ?? '') === 'media') {
                                    $inputName = 'media';
                                    $errorKey = 'media';
                                } elseif ($type === 'category' || $type === 'category_id' || ($meta['name'] ?? '') === 'category_id') {
                                    $inputName = 'category_id';
                                    $errorKey = 'category_id';
                                } elseif ($type === 'parent' || $type === 'parent_id' || ($meta['name'] ?? '') === 'parent_id') {
                                    $inputName = 'parent_id';
                                    $errorKey = 'parent_id';
                                } else {
                                    $inputName = $meta['name'] ?? 'title';
                                    $errorKey = $inputName;
                                }
                                $fieldKey = $inputName;
                            } else {
                                $fieldKey = _us($meta['key'] ?? $label);
                                $inputName = "field[{$fieldKey}]";
                                $errorKey = "field.{$fieldKey}";
                            }

                            $inputId = "lz_{$form_id}_{$fieldKey}";
                            $oldVal = old($isStandard ? $inputName : "field.{$fieldKey}", $meta['default'] ?? '');
                        @endphp

                        @if($type === 'break')
                            <div class="lz-form-break">
                                <h4 class="lz-form-break-title">{{ $label }}</h4>
                                @if($helper)
                                    <p class="lz-form-helper">{{ $helper }}</p>
                                @endif
                            </div>
                        @elseif($type === 'hidden')
                            <input type="hidden" name="{{ $inputName }}" value="{{ $oldVal }}">
                        @else
                            <div class="lz-form-group">
                                <label for="{{ $inputId }}" class="lz-form-label">
                                    {{ $label }}
                                    @if($required)
                                        <span class="lz-form-required">*</span>
                                    @endif
                                </label>

                                @if($type === 'textarea' || $type === 'description')
                                    <textarea 
                                        name="{{ $inputName }}" 
                                        id="{{ $inputId }}" 
                                        rows="{{ $meta['rows'] ?? 4 }}" 
                                        placeholder="{{ $placeholder }}"
                                        class="lz-form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
                                        {{ $required ? 'required' : '' }}
                                    >{{ $oldVal }}</textarea>

                                @elseif($type === 'rich-text')
                                    @php
                                        $has_rich_text = true;
                                        $richVal = function_exists('strip_summernote_wrap') ? strip_summernote_wrap($oldVal) : $oldVal;
                                        $richPlaceholder = $placeholder ?: ('Ketik ' . $label . ' di sini...');
                                        $richHeight = $meta['height'] ?? 240;
                                    @endphp
                                    <textarea 
                                        name="{{ $inputName }}" 
                                        id="{{ $inputId }}" 
                                        rows="{{ $meta['rows'] ?? 6 }}" 
                                        placeholder="{{ $richPlaceholder }}"
                                        data-lz-richtext="1"
                                        data-placeholder="{{ $richPlaceholder }}"
                                        data-height="{{ $richHeight }}"
                                        data-required="{{ $required ? '1' : '0' }}"
                                        class="lz-form-control lz-rich-text {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
                                        {{ $required ? 'required' : '' }}
                                    >{{ $richVal }}</textarea>

                                @elseif($type === 'select' || $type === 'option' || $type === 'category' || $type === 'category_id')
                                    <select 
                                        name="{{ $inputName }}" 
                                        id="{{ $inputId }}" 
                                        class="lz-form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
                                        {{ $required ? 'required' : '' }}
                                    >
                                        <option value="">-- {{ $placeholder ?: 'Pilih ' . $label }} --</option>
                                        @foreach($optionsList as $optKey => $optVal)
                                            @php
                                                $optValue = is_numeric($optKey) && is_array($optionsList) && \Illuminate\Support\Arr::isList($optionsList) ? $optVal : $optKey;
                                                $optLabel = $optVal;
                                            @endphp
                                            <option value="{{ $optValue }}" {{ (string)$oldVal === (string)$optValue ? 'selected' : '' }}>
                                                {{ $optLabel }}
                                            </option>
                                        @endforeach
                                    </select>

                                @elseif($type === 'file' || $type === 'media')
                                    <input 
                                        type="file" 
                                        name="{{ $inputName }}" 
                                        id="{{ $inputId }}" 
                                        @if($accept) accept="{{ $accept }}" @endif
                                        class="lz-form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
                                        {{ $required ? 'required' : '' }}
                                    >

                                @elseif($type === 'radio')
                                    <div style="display: flex; flex-wrap: wrap; gap: 1rem; padding: 0.25rem 0;">
                                        @foreach($optionsList as $optKey => $optVal)
                                            @php
                                                $optValue = is_numeric($optKey) && is_array($optionsList) && \Illuminate\Support\Arr::isList($optionsList) ? $optVal : $optKey;
                                                $optLabel = $optVal;
                                            @endphp
                                            <label style="display: inline-flex; align-items: center; gap: 0.375rem; font-size: 0.875rem; cursor: pointer;">
                                                <input type="radio" name="{{ $inputName }}" value="{{ $optValue }}" {{ (string)$oldVal === (string)$optValue ? 'checked' : '' }} {{ $required ? 'required' : '' }}>
                                                <span>{{ $optLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>

                                @elseif($type === 'checkbox')
                                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                        <input type="checkbox" name="{{ $inputName }}" value="1" {{ !empty($oldVal) ? 'checked' : '' }} {{ $required ? 'required' : '' }}>
                                        <span>{{ $placeholder ?: $label }}</span>
                                    </label>

                                @elseif($type === 'toggle')
                                    @php
                                        $onLabel = is_array($meta) ? ($meta['on'] ?? 'True') : ($meta->on ?? 'True');
                                        $offLabel = is_array($meta) ? ($meta['off'] ?? 'False') : ($meta->off ?? 'False');
                                        $onLower = strtolower(trim((string)$onLabel));
                                        $valLower = strtolower(trim((string)$oldVal));
                                        $isToggleChecked = in_array($valLower, ['true', '1', 'on', 'yes', $onLower], true) || $oldVal === true;
                                    @endphp
                                    <input type="hidden" name="{{ $inputName }}" value="false">
                                    <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; cursor: pointer;">
                                        <input type="checkbox" name="{{ $inputName }}" value="true" {{ $isToggleChecked ? 'checked' : '' }} {{ $required ? 'required' : '' }} onchange="this.nextElementSibling.textContent = this.checked ? '{{ addslashes($onLabel) }}' : '{{ addslashes($offLabel) }}'">
                                        <span>{{ $isToggleChecked ? $onLabel : $offLabel }}</span>
                                    </label>

                                @else
                                    @php
                                        $inputType = 'text';
                                        if (in_array($type, ['email', 'phone', 'whatsapp', 'tel', 'number', 'date', 'time', 'datetime', 'url', 'color', 'password'])) {
                                            if (in_array($type, ['phone', 'whatsapp'])) $inputType = 'tel';
                                            elseif ($type === 'datetime') $inputType = 'datetime-local';
                                            else $inputType = $type;
                                        }
                                    @endphp
                                    <input 
                                        type="{{ $inputType }}" 
                                        name="{{ $inputName }}" 
                                        id="{{ $inputId }}" 
                                        value="{{ $oldVal }}" 
                                        placeholder="{{ $placeholder }}"
                                        class="lz-form-control {{ $errors->has($errorKey) ? 'is-invalid' : '' }}"
                                        {{ $required ? 'required' : '' }}
                                    >
                                @endif

                                @if($helper && $type !== 'break')
                                    <div class="lz-form-helper">{{ $helper }}</div>
                                @endif

                                @if($errors->has($errorKey))
                                    <div class="lz-form-error">{{ $errors->first($errorKey) }}</div>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Captcha Field (Optional) -->
                @if($has_captcha)
                    <div class="lz-form-group lz-form-group-captcha" style="margin-top: 1.25rem;">
                        <label class="lz-form-label" for="{{ $form_id }}-captcha">
                            {{ $captcha_label }}
                            <span class="lz-form-required">*</span>
                        </label>
                        {!! captcha_field('captcha', $captcha_placeholder) !!}
                        <div class="lz-form-helper">Ketik 5 digit kode di atas. Klik gambar atau ikon putar jika kode kurang jelas.</div>
                        @if($errors->has('captcha'))
                            <div class="lz-form-error">{{ $errors->first('captcha') }}</div>
                        @endif
                    </div>
                @endif

                <!-- Submit Button -->
                <div style="margin-top: 1.5rem;">
                    <button type="submit" class="lz-form-btn-submit {{ $submit_class }}" id="{{ $form_id }}-btn" data-state="idle"
                        data-loading-text="{{ $options['submit_loading_text'] ?? 'Mengirim...' }}"
                        data-success-text="{{ $options['submit_success_text'] ?? 'Terkirim' }}">
                        <span class="lz-btn-icon" aria-hidden="true"></span>
                        <span class="lz-btn-text" aria-live="polite">{{ $submit_text }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if($has_rich_text)
        <style>
            .lz-form-wrapper .note-editor.note-frame {
                border: 1px solid #cbd5e1;
                border-radius: 0.5rem;
                overflow: hidden;
                background-color: #ffffff;
                transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
            }
            .lz-form-wrapper .note-editor.note-frame:focus-within {
                border-color: #0d9488;
                box-shadow: 0 0 0 3px rgba(13, 148, 136, 0.15);
            }
            .lz-form-wrapper .lz-rich-text.is-invalid + .note-editor.note-frame {
                border-color: #ef4444;
                box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
            }
            .lz-form-wrapper .note-editor .note-toolbar {
                background-color: #f8fafc;
                border-bottom: 1px solid #e2e8f0;
                padding: 0.375rem 0.5rem;
            }
            .lz-form-wrapper .note-editor .note-editing-area .note-editable {
                background-color: #ffffff;
                color: #1e293b;
                font-size: 0.875rem;
                line-height: 1.6;
                padding: 0.75rem 0.875rem;
            }
            .lz-form-wrapper .note-editor .note-editable p { margin: 0 0 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable h1 { font-size: 1.5rem; font-weight: 700; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable h2 { font-size: 1.25rem; font-weight: 700; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable h3 { font-size: 1.125rem; font-weight: 600; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable h4,
            .lz-form-wrapper .note-editor .note-editable h5,
            .lz-form-wrapper .note-editor .note-editable h6 { font-size: 1rem; font-weight: 600; margin: 0.5rem 0; }
            .lz-form-wrapper .note-editor .note-editable blockquote { border-left: 3px solid #cbd5e1; padding-left: 0.75rem; margin: 0.5rem 0; color: #475569; }
            .lz-form-wrapper .note-editor .note-statusbar {
                background-color: #f8fafc;
                border-top: 1px solid #e2e8f0;
            }
            .dark .lz-form-wrapper .note-editor.note-frame,
            [data-theme="dark"] .lz-form-wrapper .note-editor.note-frame {
                border-color: #334155;
                background-color: #0f172a;
            }
            .dark .lz-form-wrapper .note-editor .note-toolbar,
            [data-theme="dark"] .lz-form-wrapper .note-editor .note-toolbar,
            .dark .lz-form-wrapper .note-editor .note-statusbar,
            [data-theme="dark"] .lz-form-wrapper .note-editor .note-statusbar {
                background-color: #1e293b;
                border-color: #334155;
            }
            .dark .lz-form-wrapper .note-editor .note-editing-area .note-editable,
            [data-theme="dark"] .lz-form-wrapper .note-editor .note-editing-area .note-editable {
                background-color: #0f172a;
                color: #f1f5f9;
            }
            .dark .lz-form-wrapper .note-editor .note-btn,
            [data-theme="dark"] .lz-form-wrapper .note-editor .note-btn {
                background-color: #334155;
                border-color: #475569;
                color: #f1f5f9;
            }
        </style>
        <script>
            (function() {
                var form = document.getElementById('{{ $form_id }}');
                if (!form) return;

                function ensureCss(href) {
                    if (document.querySelector('link[href="' + href + '"]')) return;
                    var link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.href = href;
                    document.head.appendChild(link);
                }

                function loadScript(src) {
                    return new Promise(function(resolve, reject) {
                        var existing = document.querySelector('script[src="' + src + '"]');
                        if (existing) {
                            if (existing.dataset.lzLoaded === '1') return resolve();
                            existing.addEventListener('load', resolve);
                            existing.addEventListener('error', reject);
                            return;
                        }
                        var s = document.createElement('script');
                        s.src = src;
                        s.onload = function() {
                            s.dataset.lzLoaded = '1';
                            resolve();
                        };
                        s.onerror = reject;
                        document.head.appendChild(s);
                    });
                }

                function ensureSummernote() {
                    if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.summernote === 'function') {
                        return Promise.resolve(window.jQuery);
                    }
                    if (!window.__lzSummernotePromise) {
                        ensureCss('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css');
                        var jqPromise = (window.jQuery)
                            ? Promise.resolve()
                            : loadScript('https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js');
                        window.__lzSummernotePromise = jqPromise.then(function() {
                            if (window.jQuery && window.jQuery.fn && typeof window.jQuery.fn.summernote === 'function') {
                                return window.jQuery;
                            }
                            return loadScript('https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js').then(function() {
                                return window.jQuery;
                            });
                        });
                    }
                    return window.__lzSummernotePromise;
                }

                function sanitizePastedHtml(html) {
                    var clean = html
                        .replace(/<!--[\s\S]*?-->/gi, '')
                        .replace(/<xml[\s\S]*?<\/xml>/gi, '')
                        .replace(/<style[\s\S]*?<\/style>/gi, '')
                        .replace(/<script[\s\S]*?<\/script>/gi, '')
                        .replace(/<meta[^>]*>/gi, '')
                        .replace(/<link[^>]*>/gi, '')
                        .replace(/<\/?\w+:[^>]*>/gi, '')
                        .replace(/<img[^>]*\/?>/gi, '');

                    var container = document.createElement('div');
                    container.innerHTML = clean;

                    function sanitizeNode(node) {
                        if (!node) return;
                        if (node.nodeType === 1) {
                            var tagName = node.tagName.toLowerCase();

                            if (tagName === 'img' || tagName === 'font' || tagName === 'center' || tagName === 'o:p' || tagName === 'w:sdt') {
                                var parent = node.parentNode;
                                if (parent) {
                                    while (node.firstChild) {
                                        parent.insertBefore(node.firstChild, node);
                                    }
                                    parent.removeChild(node);
                                }
                                return;
                            }

                            var attrs = Array.from(node.attributes);
                            for (var i = 0; i < attrs.length; i++) {
                                var attrName = attrs[i].name.toLowerCase();
                                if (tagName === 'a') {
                                    if (attrName !== 'href' && attrName !== 'target') {
                                        node.removeAttribute(attrs[i].name);
                                    } else if (attrName === 'href' && /^\s*(javascript|vbscript|data\s*:\s*text\/html):/i.test(attrs[i].value || '')) {
                                        node.setAttribute('href', '#');
                                    }
                                } else {
                                    node.removeAttribute(attrs[i].name);
                                }
                            }

                            if (tagName === 'div') {
                                var p = document.createElement('p');
                                while (node.firstChild) {
                                    p.appendChild(node.firstChild);
                                }
                                if (node.parentNode) {
                                    node.parentNode.replaceChild(p, node);
                                    node = p;
                                }
                            }

                            var children = Array.from(node.childNodes);
                            for (var j = 0; j < children.length; j++) {
                                sanitizeNode(children[j]);
                            }
                        }
                    }

                    var rootNodes = Array.from(container.childNodes);
                    for (var k = 0; k < rootNodes.length; k++) {
                        sanitizeNode(rootNodes[k]);
                    }

                    return container.innerHTML;
                }

                function initEditors($) {
                    var textareas = form.querySelectorAll('textarea[data-lz-richtext="1"]');
                    textareas.forEach(function(el) {
                        var $el = $(el);
                        if ($el.data('summernote')) return;

                        var placeholder = el.getAttribute('data-placeholder') || '';
                        var height = parseInt(el.getAttribute('data-height') || '240', 10) || 240;

                        // Hindari error native HTML5 "not focusable" pada textarea tersembunyi
                        el.removeAttribute('required');

                        $el.summernote({
                            height: height,
                            placeholder: placeholder,
                            disableDragAndDrop: true,
                            toolbar: [
                                ['style', ['bold', 'italic', 'underline']],
                                ['para', [ 'ul', 'ol']]
                            ],
                            callbacks: {
                                onChange: function(contents) {
                                    el.value = $el.summernote('isEmpty') ? '' : contents;
                                    if (el.value.trim() !== '') {
                                        el.classList.remove('is-invalid');
                                        var grp = el.closest('.lz-form-group');
                                        if (grp) {
                                            var errEl = grp.querySelector('.lz-form-error[data-lz-rt-err="1"]');
                                            if (errEl) errEl.remove();
                                        }
                                    }
                                },
                                onPaste: function(e) {
                                    var event = e.originalEvent || e;
                                    var clipboardData = event.clipboardData || window.clipboardData;
                                    if (!clipboardData) return;
                                    var html = clipboardData.getData('text/html');
                                    if (html && html.trim().length > 0) {
                                        e.preventDefault();
                                        $el.summernote('pasteHTML', sanitizePastedHtml(html));
                                    }
                                }
                            }
                        });
                    });
                }

                form.addEventListener('submit', function(e) {
                    var $ = window.jQuery;
                    var textareas = form.querySelectorAll('textarea[data-lz-richtext="1"]');
                    var firstInvalid = null;

                    textareas.forEach(function(el) {
                        var grp = el.closest('.lz-form-group');
                        if (grp) {
                            var oldErr = grp.querySelector('.lz-form-error[data-lz-rt-err="1"]');
                            if (oldErr) oldErr.remove();
                        }

                        if ($ && $(el).data('summernote')) {
                            var $el = $(el);
                            el.value = $el.summernote('isEmpty') ? '' : $el.summernote('code');
                        }

                        if (el.getAttribute('data-required') === '1' && el.value.trim() === '') {
                            el.classList.add('is-invalid');
                            if (grp) {
                                var errDiv = document.createElement('div');
                                errDiv.className = 'lz-form-error';
                                errDiv.setAttribute('data-lz-rt-err', '1');
                                errDiv.textContent = 'Isian ini wajib diisi.';
                                grp.appendChild(errDiv);
                            }
                            if (!firstInvalid) firstInvalid = el;
                        }
                    });

                    if (firstInvalid) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        if ($ && $(firstInvalid).data('summernote')) {
                            $(firstInvalid).summernote('focus');
                        } else {
                            firstInvalid.focus();
                        }
                    }
                });

                form.addEventListener('reset', function() {
                    var $ = window.jQuery;
                    if (!$) return;
                    setTimeout(function() {
                        form.querySelectorAll('textarea[data-lz-richtext="1"]').forEach(function(el) {
                            var $el = $(el);
                            if ($el.data('summernote')) {
                                $el.summernote('code', '');
                            }
                            el.value = '';
                        });
                    }, 0);
                });

                function start() {
                    ensureSummernote().then(initEditors).catch(function() {
                        // Fallback ke textarea biasa jika gagal memuat library
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', start);
                } else {
                    start();
                }
            })();
        </script>
    @endif

    {{-- Kirim form tanpa memuat ulang halaman + animasi tombol. Handler dipasang di elemen form (bukan document)
         karena mode SPA membersihkan listener document setiap pindah halaman. Middleware merapatkan skrip menjadi
         satu baris, jadi pakai titik koma dan komentar blok. --}}
    <script>
        (function () {
            var formId = @json($form_id);
            var form = document.getElementById(formId);
            if (!form || form.dataset.lzBound) return;
            form.dataset.lzBound = '1';

            var ajax = form.getAttribute('data-ajax') === 'true' && !!(window.fetch && window.FormData && window.Promise);
            var refreshUrl = @json(url('captcha/refresh'));
            var titleLabel = @json($title_label);
            var btn = document.getElementById(formId + '-btn');
            var btnText = btn ? btn.querySelector('.lz-btn-text') : null;
            var idleText = btnText ? btnText.textContent : '';
            var alertBox = document.getElementById(formId + '-alert');
            var wrapper = document.getElementById(formId + '-wrapper') || form;
            var maxFile = parseInt(form.getAttribute('data-max-file'), 10) || 0;
            var calm = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            var busy = false;
            var tokenFromCookie = false;
            var buttonTimer = null;

            function setButton(state, revertAfter) {
                if (!btn) return;
                clearTimeout(buttonTimer);
                btn.setAttribute('data-state', state);
                btn.disabled = state === 'loading';
                if (btnText) {
                    btnText.textContent = state === 'loading' ? btn.getAttribute('data-loading-text')
                        : (state === 'success' ? btn.getAttribute('data-success-text') : idleText);
                }
                if (revertAfter) {
                    buttonTimer = setTimeout(function () { setButton('idle'); }, revertAfter);
                }
            }

            /* Semua teks dari server ditulis lewat textContent, tidak pernah sebagai HTML. */
            function el(tag, className, text) {
                var node = document.createElement(tag);
                if (className) node.className = className;
                if (text) node.textContent = text;
                return node;
            }

            function showAlert(ok, message, code, list) {
                if (!alertBox) return;
                var ns = 'http://www.w3.org/2000/svg';
                var svg = document.createElementNS(ns, 'svg');
                var path = document.createElementNS(ns, 'path');
                svg.setAttribute('viewBox', '0 0 24 24');
                svg.setAttribute('fill', 'none');
                svg.setAttribute('stroke', 'currentColor');
                svg.setAttribute('aria-hidden', 'true');
                svg.setAttribute('class', 'lz-alert-icon');
                path.setAttribute('stroke-linecap', 'round');
                path.setAttribute('stroke-linejoin', 'round');
                path.setAttribute('stroke-width', '2');
                path.setAttribute('d', ok ? 'M5 13l4 4L19 7' : 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z');
                svg.appendChild(path);

                var body = el('div');
                body.appendChild(el('div', '', message));
                if (code) {
                    var row = el('div', 'lz-alert-code');
                    row.appendChild(el('strong', '', titleLabel + ': '));
                    row.appendChild(el('span', '', code));
                    body.appendChild(row);
                }
                if (list && list.length) {
                    var ul = el('ul', 'lz-alert-list');
                    list.forEach(function (text) { ul.appendChild(el('li', '', text)); });
                    body.appendChild(ul);
                }

                alertBox.textContent = '';
                alertBox.className = 'lz-alert lz-alert-enter ' + (ok ? 'lz-alert-success' : 'lz-alert-danger');
                alertBox.setAttribute('role', ok ? 'status' : 'alert');
                alertBox.appendChild(svg);
                alertBox.appendChild(body);
                alertBox.style.display = 'flex';
            }

            function reveal(node) {
                if (node && node.scrollIntoView) {
                    node.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
                }
            }

            function clearMessages() {
                wrapper.querySelectorAll('.lz-alert-static').forEach(function (node) { node.remove(); });
                if (alertBox) alertBox.style.display = 'none';
                form.querySelectorAll('.is-invalid').forEach(function (node) {
                    node.classList.remove('is-invalid');
                    node.removeAttribute('aria-invalid');
                });
                form.querySelectorAll('.lz-form-error').forEach(function (node) { node.remove(); });
            }

            /* 'field.alamat' menjadi 'field[alamat]'. Dicocokkan per nama, bukan lewat selector dari teks server. */
            function findInput(key) {
                var parts = String(key).split('.');
                var name = parts[0] + parts.slice(1).map(function (p) { return '[' + p + ']'; }).join('');
                var names = [name, name + '[]', 'field[' + key + ']'];
                return Array.prototype.filter.call(form.querySelectorAll('input, select, textarea'), function (node) {
                    return node.type !== 'hidden' && names.indexOf(node.name) !== -1;
                })[0] || null;
            }

            /* Tandai isian yang salah. Pesan yang isiannya tidak ada di form tetap tampil di kotak atas. */
            function showErrors(errors, message) {
                var first = null;
                var orphans = [];
                Object.keys(errors).forEach(function (key) {
                    var text = [].concat(errors[key])[0];
                    if (typeof text !== 'string' || !text) return;
                    var input = findInput(key);
                    if (!input) {
                        orphans.push(text);
                        return;
                    }
                    input.classList.add('is-invalid');
                    input.setAttribute('aria-invalid', 'true');
                    (input.closest('.lz-form-group') || input.parentNode).appendChild(el('div', 'lz-form-error', text));
                    first = first || input;
                });

                showAlert(false, message, null, orphans);
                setButton('error', 600);
                if (!first) {
                    reveal(alertBox);
                    return;
                }
                reveal(first.closest('.lz-form-group') || first);
                var $ = window.jQuery;
                if ($ && first.hasAttribute('data-lz-richtext') && $(first).data('summernote')) {
                    $(first).summernote('focus');
                } else {
                    first.focus({ preventScroll: true });
                }
            }

            function getJson(url) {
                return fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store'
                }).then(function (r) { return r.json(); });
            }

            /* Kode captcha hanya berlaku sekali, jadi gambar diganti setelah setiap pemeriksaan. */
            function refreshCaptcha() {
                var input = form.querySelector('[name="captcha"]');
                if (!form.querySelector('.captcha-img-field')) return;
                if (input) input.value = '';
                getJson(refreshUrl).then(function (d) {
                    if (!d || typeof d.url !== 'string') return;
                    document.querySelectorAll('.captcha-img-field').forEach(function (img) {
                        img.setAttribute('data-src', d.url);
                        img.src = d.url;
                    });
                }).catch(function () {});
            }

            /* Hanya kirim ke situs sendiri supaya isian dan token tidak bocor ke domain lain. */
            function sameSite(value) {
                try {
                    var u = new URL(value, window.location.href);
                    if (u.host !== window.location.host || !/^https?:$/.test(u.protocol)) return null;
                    u.protocol = window.location.protocol;
                    return u.href;
                } catch (err) {
                    return null;
                }
            }

            function readCookie(name) {
                var found = document.cookie.split('; ').filter(function (c) { return c.indexOf(name + '=') === 0; })[0];
                return found ? decodeURIComponent(found.slice(name.length + 1)) : '';
            }

            function send(url) {
                var data = new FormData(form);
                var headers = { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };
                var token = tokenFromCookie ? readCookie('XSRF-TOKEN') : '';
                if (token) {
                    data.delete('_token');
                    headers['X-XSRF-TOKEN'] = token;
                }
                return fetch(url, { method: 'POST', body: data, headers: headers, credentials: 'same-origin', mode: 'same-origin', cache: 'no-store' });
            }

            /* 419: token di halaman sudah basi (sesi habis atau halaman dari cache). Ambil token baru milik
               sesi ini lalu ulangi sekali saja. Aman karena kiriman pertama ditolak sebelum diproses. */
            function sendWithFreshToken(url) {
                return send(url).then(function (res) {
                    if (res.status !== 419 || tokenFromCookie) return res;
                    return getJson(refreshUrl).then(function () {
                        tokenFromCookie = true;
                        return send(url);
                    }, function () { return res; });
                });
            }

            function readBody(res) {
                if ((res.headers.get('content-type') || '').indexOf('application/json') === -1) return Promise.resolve(null);
                return res.json().catch(function () { return null; });
            }

            function failureMessage(res, data) {
                if (!res) return 'Koneksi terputus. Periksa internet Anda, lalu kirim lagi.';
                if (data && data.status === 'error' && typeof data.message === 'string') return data.message;
                if (res.status === 403) return 'Kiriman ditolak pemeriksaan keamanan. Hapus potongan kode dari isian atau ganti berkasnya, lalu kirim lagi.';
                if (res.status === 413) return 'Ukuran berkas terlalu besar. Kecilkan berkas, lalu kirim lagi.';
                if (res.status === 419) return 'Sesi halaman sudah berakhir. Muat ulang halaman, lalu isi kembali formulir.';
                if (res.status === 429) {
                    var wait = parseInt(res.headers.get('retry-after'), 10);
                    return 'Terlalu banyak percobaan. Coba lagi ' + (wait > 0 ? 'dalam ' + wait + ' detik.' : 'sebentar lagi.');
                }
                return 'Data belum terkirim karena gangguan di server. Coba lagi beberapa saat lagi.';
            }

            function succeed(data) {
                var message = typeof data.message === 'string' && data.message ? data.message : 'Data berhasil dikirim.';
                var title = data.data && data.data.title ? String(data.data.title) : '';
                var code = title && form.querySelector('[name="_title_as_id"]') && message.indexOf(title) === -1 ? title : '';
                var next = data.redirect ? sameSite(data.redirect) : null;

                HTMLFormElement.prototype.reset.call(form);
                form.querySelectorAll('input[type="checkbox"][onchange]').forEach(function (node) {
                    node.dispatchEvent(new Event('change'));
                });
                showAlert(true, message, code);
                reveal(alertBox);

                if (next) {
                    /* Captcha sengaja tidak disegarkan: permintaan tambahan menghabiskan pesan untuk halaman tujuan. */
                    setButton('success');
                    if (btn) btn.disabled = true;
                    setTimeout(function () { window.location.assign(next); }, 1200);
                    return;
                }
                busy = false;
                setButton('success', 2500);
                refreshCaptcha();
            }

            function fail(res, data) {
                busy = false;
                showErrors(data && data.status === 'error' && data.errors ? data.errors : {}, failureMessage(res, data));
                if (!res || [413, 429].indexOf(res.status) === -1) refreshCaptcha();
            }

            form.addEventListener('submit', function (e) {
                if (e.defaultPrevented) return;
                if (busy) {
                    e.preventDefault();
                    return;
                }
                clearMessages();

                var tooBig = {};
                form.querySelectorAll('input[type="file"]').forEach(function (input) {
                    var file = input.files && input.files[0];
                    if (maxFile && file && file.size > maxFile) {
                        tooBig[input.name.replace(/\[/g, '.').replace(/\]/g, '')] = 'Ukuran berkas maksimal ' + Math.round(maxFile / 1048576) + 'MB.';
                    }
                });
                if (Object.keys(tooBig).length) {
                    e.preventDefault();
                    showErrors(tooBig, 'Ukuran berkas terlalu besar. Pilih berkas lain, lalu kirim lagi.');
                    return;
                }

                var url = ajax ? sameSite(form.getAttribute('action')) : null;
                var started = Date.now();
                busy = true;
                setButton('loading');
                form.setAttribute('aria-busy', 'true');
                if (!url) return;
                e.preventDefault();

                sendWithFreshToken(url).then(function (res) {
                    return readBody(res).then(function (data) { return { res: res, data: data }; });
                }).catch(function () {
                    return { res: null, data: null };
                }).then(function (result) {
                    /* Respons kilat tetap menampilkan animasi sebentar supaya tombol tidak berkedip. */
                    setTimeout(function () {
                        form.removeAttribute('aria-busy');
                        if (result.res && result.res.ok && result.data && result.data.status === 'success') succeed(result.data);
                        else fail(result.res, result.data);
                    }, Math.max(0, 450 - (Date.now() - started)));
                });
            });

            /* Kembali lewat tombol Back: halaman dipulihkan browser beserta tombol yang masih berputar. */
            window.addEventListener('pageshow', function (e) {
                if (!e.persisted) return;
                busy = false;
                form.removeAttribute('aria-busy');
                setButton('idle');
            });
        })();
    </script>
</div>
