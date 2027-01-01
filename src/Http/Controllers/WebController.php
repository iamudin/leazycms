<?php
namespace Leazycms\Web\Http\Controllers;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\PollingResponse;
use Leazycms\Web\Models\PollingTopic;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;
use Leazycms\Web\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class WebController extends Controller
{

    public function pollingsubmit(Request $request)
    {
        $request->validate([
            'topic' => 'required|integer',
            'answer' => 'required|integer',
        ]);

        $polling = PollingTopic::milikSitus()->where('status', 'publish')->select('id', 'keyword', 'duration')->find((int) $request->topic);
        // Cookie dicek berdasarkan keyword polling dari DB (sebelumnya memakai input user,
        // sehingga cek "sudah memilih" bisa dilewati), dan opsi harus milik topik tsb.
        $optionValid = $polling && \Leazycms\Web\Models\PollingOption::where('id', (int) $request->answer)
            ->where('polling_topic_id', $polling->id)
            ->exists();
        if (!$polling || !$optionValid) {
            return response('', 404);
        }

        $cookieName = 'polling_' . $polling->keyword;
        $kunciSesi = 'polling_suara.' . $polling->id;
        $sudah = filled($request->cookie($cookieName));
        // Ganti jawaban: hanya suara yang dikirim dari sesi ini, dan hanya selama masa memilihnya belum lewat
        $suara = $sudah && $request->session()->has($kunciSesi)
            ? PollingResponse::whereKey($request->session()->get($kunciSesi))
                ->whereIn('polling_option_id', \Leazycms\Web\Models\PollingOption::where('polling_topic_id', $polling->id)->select('id'))->first()
            : null;
        if ($sudah && !$suara) {
            return response((string) polling_form($polling->keyword));
        }

        if ($suara) {
            $suara->update(['polling_option_id' => (int) $request->answer]);
        } else {
            $suara = PollingResponse::create([
                'polling_option_id' => (int) $request->answer,
                'ip' => $request->ip(),
                'reference' => mb_substr(strip_tags((string) $request->headers->get('referer')), 0, 255),
            ]);
            $request->session()->put($kunciSesi, $suara->id);
        }
        $cookieValue = (string) (int) $request->answer;
        // Set cookie in request so polling_form can read it
        $request->cookies->set($cookieName, $cookieValue);

        return response((string) polling_form($polling->keyword))
            ->cookie($cookieName, $cookieValue, (int) ($polling->duration ?: 1440));
    }

    /** Halaman satu polling. Dibuka lewat tautan yang disalin dari panel, menu, atau WhatsApp. */
    public function polling(string $keyword)
    {
        $polling = PollingTopic::milikSitus()->where('keyword', $keyword)->where('status', 'publish')->first();
        $isi = $polling ? trim((string) polling_form($keyword)) : '';
        if ($isi === '') {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }
        page_name($polling->title, Str::limit(\Leazycms\Web\Support\PollingPlacement::keterangan($polling), 155) ?: 'Pilih jawaban Anda dan lihat hasilnya.');

        return view('cms::layouts.polling', compact('polling', 'isi'));
    }

    public function formSubmit(Request $request, $module)
    {
        $mod = get_module($module);
        if (!$mod) {
            abort(404, 'Modul tidak ditemukan.');
        }

        if (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)) {
            abort(404, 'Modul tidak ditemukan.');
        }

        // 1. Anti-Spam Honeypot check
        if ($request->filled('_lz_hp')) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Data berhasil dikirim.'
                ]);
            }
            return back()->with('success', 'Data berhasil dikirim.');
        }

        // 1b. Fast submission bot check (human takes at least 1 second)
        if ($request->filled('_lz_ts')) {
            $ts = (int) $request->input('_lz_ts');
            if ($ts > 0 && (time() - $ts) < 1) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Data berhasil dikirim.'
                    ]);
                }
                return back()->with('success', 'Data berhasil dikirim.');
            }
        }

        // 1c. Hanya form yang dirender template (post_form / post_form_open) yang diterima.
        // Tanpa pemeriksaan ini siapa pun bisa menerbitkan post ke modul aktif mana pun.
        $signedInput = fn(string $key) => is_string($value = $request->input($key)) ? $value : '';
        $formConfig = [
            'status' => $signedInput('_status'),
            'title_field' => $signedInput('_title_field'),
            'redirect' => $signedInput('_redirect'),
            'except' => $signedInput('_except'),
            'title_as_id' => $signedInput('_title_as_id'),
            'captcha' => $signedInput('_captcha') === '1' ? '1' : '0',
        ];
        if (!hash_equals(public_form_signature('form', $mod->name, $formConfig), $signedInput('_lz_sig'))) {
            $message = 'Formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu kirim kembali.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], 403);
            }
            return back()->withErrors(['form' => $message])->withInput();
        }

        // 2. Dangerous file extensions blacklist & upload safety check
        $dangerousExts = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'cgi', 'pl', 'exe', 'sh', 'bash', 'bat', 'cmd', 'py', 'svg', 'html', 'htm', 'js', 'jar', 'vbs', 'asp', 'aspx', 'jsp', 'shtml', 'htaccess', 'htpasswd', 'env'];
        // Alasan berkas ditolak, atau null bila aman disimpan
        $fileProblem = function ($file) use ($dangerousExts) {
            if (!$file instanceof \Illuminate\Http\UploadedFile) {
                return 'tidak valid.';
            }
            if (!$file->isValid()) {
                return 'gagal diunggah. Pastikan ukurannya tidak melebihi 10MB lalu coba lagi.';
            }
            $ext = strtolower($file->getClientOriginalExtension());
            $guessedExt = strtolower($file->guessExtension() ?? '');
            if (
                in_array($ext, $dangerousExts) || in_array($guessedExt, $dangerousExts)
                || (function_exists('flc_ext') && !in_array($ext, flc_ext()))
            ) {
                return 'memakai format yang tidak diizinkan.';
            }
            if (!\Leazycms\FLC\Support\UploadType::accepts($file)) {
                return 'isinya tidak sesuai dengan format berkasnya.';
            }
            if ($file->getSize() > 10 * 1024 * 1024) { // 10MB limit
                return 'terlalu besar, maksimal 10MB.';
            }
            return null;
        };
        $checkFileSafety = fn($file) => $file && $fileProblem($file) === null;
        $mediaMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

        // 3. Dynamic Validation
        $rules = [];
        $messages = [];

        $isTitleAsIdActive = !empty($mod->form->title_as_id) || $formConfig['title_as_id'] !== '';

        // Captcha validation if required
        $isCaptchaRequired = !empty($mod->form->captcha) || $formConfig['captcha'] === '1' || $request->has('captcha');
        if ($isCaptchaRequired) {
            $rules['captcha'] = [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (!function_exists('captcha_check') || !captcha_check($value)) {
                        $fail('Kode captcha tidak valid atau sudah kedaluwarsa.');
                    }
                }
            ];
            $messages['captcha.required'] = 'Kode captcha wajib diisi.';
        }

        // Title validation if present in request and title_as_id is NOT active
        if ($request->has('title') && !$isTitleAsIdActive) {
            $rules['title'] = 'required|string|max:255';
            $messages['title.required'] = ($mod->datatable->data_title ?? 'Judul') . ' wajib diisi.';
        }

        // Module custom_field validation
        $adminOnlyFields = [];
        $richTextFields = [];
        if (!empty($mod->form->custom_field)) {
            foreach (custom_field_without_break($mod->form->custom_field) as $row) {
                $label = $row[0];
                $meta = $row[1] ?? null;
                $k = _us($label);

                $isAdminOnly = (is_array($meta) && isset($meta['public']) && $meta['public'] === false)
                    || (is_object($meta) && isset($meta->public) && $meta->public === false)
                    || (is_array($meta) && (!empty($meta['admin_only']) || !empty($meta['hide_public'])))
                    || (is_object($meta) && (!empty($meta->admin_only) || !empty($meta->hide_public)));

                if ($isAdminOnly) {
                    $adminOnlyFields[] = $k;
                    continue; // Skip validation for admin-only fields in public submission
                }

                $isRequired = is_array($meta) ? (!empty($meta['required'])) : (is_object($meta) ? (!empty($meta->required)) : false);
                $type = is_array($meta) ? ($meta['type'] ?? 'text') : (is_object($meta) ? ($meta->type ?? 'text') : 'text');

                if ($type === 'rich-text' || $type === 'editor') {
                    $richTextFields[] = $k;
                }

                $fieldInputKey = $request->has("field.{$k}") || $request->hasFile("field.{$k}") ? "field.{$k}" : $k;

                if ($isRequired) {
                    if (!$request->hasFile($fieldInputKey) && !$request->hasFile("field.{$k}") && !$request->hasFile($k)) {
                        $rules[$fieldInputKey] = 'required';
                        $messages["{$fieldInputKey}.required"] = $label . ' wajib diisi.';
                    }
                }

                if ($type === 'email' && ($request->filled($fieldInputKey) || $request->filled("field.{$k}"))) {
                    $keyToValidate = $request->filled("field.{$k}") ? "field.{$k}" : $fieldInputKey;
                    $rules[$keyToValidate] = ($rules[$keyToValidate] ?? 'nullable') . '|email|max:255';
                    $messages["{$keyToValidate}.email"] = 'Format ' . $label . ' tidak valid.';
                }

                if ($type === 'file') {
                    $mime = mime_type_string(is_array($meta) ? ($meta['mime_type'] ?? null) : (is_object($meta) ? ($meta->mime_type ?? null) : null));
                    $fileRules = ($isRequired ? 'required|' : 'nullable|') . 'file|max:10240';
                    if ($mime) {
                        $fileRules .= '|mimetypes:' . $mime;
                    }
                    if ($request->hasFile("field.{$k}")) {
                        $rules["field.{$k}"] = $fileRules;
                        $messages["field.{$k}.mimetypes"] = 'Format berkas ' . $label . ' tidak didukung.';
                        $messages["field.{$k}.max"] = 'Ukuran berkas ' . $label . ' maksimal 10MB.';
                    } elseif ($request->hasFile($k)) {
                        $rules[$k] = $fileRules;
                        $messages["{$k}.mimetypes"] = 'Format berkas ' . $label . ' tidak didukung.';
                        $messages["{$k}.max"] = 'Ukuran berkas ' . $label . ' maksimal 10MB.';
                    }
                }
            }
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        // Berkas yang tidak bisa disimpan harus menggagalkan kiriman. Bila hanya dilewati, pengirim
        // menerima pesan berhasil padahal lampirannya hilang.
        $validator->after(function ($validator) use ($request, $mod, $fileProblem, $mediaMimes) {
            $files = ['media' => $request->file('media')];
            foreach (['field', 'data_field'] as $group) {
                foreach ((array) $request->file($group) as $key => $file) {
                    $files["{$group}.{$key}"] = $file;
                }
            }
            foreach (custom_field_without_break($mod->form->custom_field ?: []) as $row) {
                $files[_us($row[0])] ??= $request->file(_us($row[0]));
            }

            foreach (array_filter($files) as $key => $file) {
                if ($validator->errors()->has($key)) {
                    continue;
                }
                $problem = $fileProblem($file);
                if (!$problem && $key === 'media' && !in_array($file->getMimeType(), $mediaMimes, true)) {
                    $problem = 'harus berupa gambar JPG, PNG, WEBP, atau GIF.';
                }
                if ($problem) {
                    $label = $key === 'media' ? 'foto' : Str::headline(Str::after($key, '.'));
                    $validator->errors()->add($key, "Berkas {$label} {$problem}");
                }
            }
        });

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        // 4. Sanitization closure for XSS prevention
        $sanitizeValue = function ($val, $isRich = false) use (&$sanitizeValue) {
            if (is_array($val)) {
                return array_map(fn($item) => $sanitizeValue($item, $isRich), $val);
            }
            if (!is_string($val)) {
                return $val;
            }
            // Hapus null byte
            $val = str_replace("\0", '', $val);
            if ($isRich) {
                $clean = function_exists('clean_summernote_content') ? clean_summernote_content($val) : $val;
                $allowed = '<div><sub><sup><small><h1><h2><h3><h4><h5><h6><p><s><strike><b><i><u><strong><em><ul><ol><li><br><hr><img><a><iframe><figcaption><figure><blockquote><quote><table><thead><tbody><tfoot><tr><th><td><span>';
                $clean = strip_tags($clean, $allowed);
                $clean = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/is', '', $clean);
                $clean = preg_replace('/\s+(href|src)\s*=\s*["\']\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"\']*["\']/is', ' $1="#"', $clean);
                return $clean;
            }
            // Bersihkan seluruh tag HTML dan karakter kontrol ASCII
            $val = strip_tags($val);
            $val = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $val);
            return trim($val);
        };

        // 5. Konfigurasi form, sudah diverifikasi lewat tanda tangan di langkah 1c
        $status = in_array($formConfig['status'], ['publish', 'draft', 'unpublish'], true) ? $formConfig['status'] : 'draft';
        $redirectUrl = $formConfig['redirect'] ?: null;
        $titleField = $formConfig['title_field'] ?: null;
        $titleAsId = null;
        if ($formConfig['title_as_id'] !== '') {
            $decoded = json_decode($formConfig['title_as_id'], true);
            $titleAsId = (json_last_error() === JSON_ERROR_NONE) ? $decoded : $formConfig['title_as_id'];
        }
        $signedExceptKeys = array_filter(array_map(fn($k) => _us($k), explode(',', $formConfig['except'])));

        // Module config title_as_id fallback
        if (empty($titleAsId) && !empty($mod->form->title_as_id)) {
            $titleAsId = $mod->form->title_as_id;
        }

        // Open Redirect Prevention: hanya izinkan redirect jika host sama atau relative path
        // Skema selain http(s) (mis. 'javascript:') dan garis miring terbalik ('/\situs-lain') juga ditolak.
        if ($redirectUrl) {
            $parsed = parse_url($redirectUrl);
            $appHost = parse_url(url('/'), PHP_URL_HOST);
            if (
                $parsed === false
                || preg_match('/[\\\\\x00-\x1F]/', $redirectUrl)
                || !in_array(strtolower($parsed['scheme'] ?? 'https'), ['http', 'https'], true)
                || (!empty($parsed['host']) && $parsed['host'] !== $appHost)
            ) {
                $redirectUrl = null;
            }
        }

        // 6. Determine Title & Slug with strict XSS sanitization
        $title = null;

        if (!empty($titleAsId)) {
            // Generate title otomatis sebagai ID unik (no pendaftaran): [KODE MODUL]-ddmmyyyy-[4 karakter acak]
            $title = function_exists('generate_post_title_id')
                ? generate_post_title_id($module, $titleAsId)
                : (strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $module)) . '-' . now()->format('dmY') . '-' . strtoupper(Str::random(4)));
        } else {
            $title = $request->input('title');

            if (empty($title) && !empty($titleField)) {
                $cleanTitleKey = _us($titleField);
                $title = $request->input("field.{$cleanTitleKey}")
                    ?? $request->input("data_field.{$cleanTitleKey}")
                    ?? $request->input($cleanTitleKey);
            }

            if (empty($title)) {
                $fieldInputs = array_merge($request->input('field', []), $request->input('data_field', []));
                foreach (['nama_lengkap', 'nama', 'name', 'full_name', 'judul', 'title', 'subject', 'instansi', 'lembaga'] as $candidate) {
                    if (!empty($fieldInputs[$candidate])) {
                        $title = $fieldInputs[$candidate];
                        break;
                    }
                }
            }

            $title = strip_tags(trim((string) $title));
            $title = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $title);
            $title = mb_substr($title, 0, 200);

            if (empty($title)) {
                $title = ($mod->title ?? ucfirst($module)) . ' - ' . now()->format('d/m/Y H:i');
            }
        }

        $baseSlug = Str::slug($title);
        if (empty($baseSlug)) {
            $baseSlug = Str::slug($module . '-' . Str::random(5));
        }
        $slug = $baseSlug;
        if (Post::onType($module)->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . strtolower(Str::random(5));
        }

        $tenantId = null;
        if (config('modules.multisite_enabled') && function_exists('tenant') && app()->has('tenant')) {
            $t = tenant();
            $tenantId = $t?->id ?? (is_array($t) ? ($t['id'] ?? null) : null);
            if ($tenantId !== null) {
                $tenantId = (int) $tenantId;
            }
        }
        $userId = Auth::id() ?? (User::where('level', 'admin')->value('id') ?? 1);

        $categoryId = $request->filled('category_id') && is_numeric($request->input('category_id')) ? (int) $request->input('category_id') : null;
        $parentId = $request->filled('parent_id') && is_numeric($request->input('parent_id')) ? (int) $request->input('parent_id') : null;

        // 7. Create Post Record
        $post = new Post();
        $post->type = $module;
        $post->title = $title;
        $post->slug = $slug;
        $post->url = $module != 'page' ? $module . '/' . $slug : $slug;
        $post->status = $status;
        $post->user_id = $userId;
        $post->category_id = $categoryId;
        $post->parent_id = $parentId;
        $post->description = $request->input('description') ? mb_substr(strip_tags((string) $request->input('description')), 0, 500) : null;

        // Sanitasi konten
        $rawContent = (string) $request->input('content');
        $post->content = !empty($rawContent) ? $sanitizeValue($rawContent, true) : null;

        $post->shortcut = Str::random(6);
        $post->allow_comment = 'N';
        $post->pinned = 'N';
        if ($tenantId) {
            $post->tenant_id = $tenantId;
        }
        $post->save();

        // Berkas kiriman pengunjung (KK, akta, pas foto) hanya bisa dibuka setelah login, bernama acak, dan tidak
        // dicocokkan dengan berkas lain: hasil pindai dokumen saling mirip sehingga bisa tertukar antar pengirim.
        // Modul yang memang menampilkan kiriman ke publik memakai 'form' => ['public_upload' => true].
        $uploadOptions = [
            'auth' => !empty($mod->form->public_upload) ? null : 0,
            'random_name' => true,
            'no_duplicate' => true,
        ];

        // 8. Handle Thumbnail / Media with File Security
        if ($request->hasFile('media')) {
            $mediaFile = $request->file('media');
            if ($checkFileSafety($mediaFile)) {
                $post->media = $post->addFile($uploadOptions + [
                    'file' => $mediaFile,
                    'purpose' => 'thumbnail',
                    'width' => 1200,
                    'mime_type' => $mediaMimes,
                ]);
                $post->save();
            }
        }

        // 9. Collect and Sanitize Key-Value data_field
        $dataField = [];

        // A. Dari field[...] atau data_field[...]
        $fieldInputs = array_merge(
            $request->input('field', []),
            $request->input('data_field', [])
        );
        foreach ($fieldInputs as $k => $v) {
            $cleanKey = _us($k);
            if (empty($cleanKey))
                continue;
            $isRich = in_array($cleanKey, $richTextFields);
            $dataField[$cleanKey] = $sanitizeValue($v, $isRich);
        }

        // B. Dari upload file di field[...] atau data_field[...]
        $fileFields = array_merge(
            $request->file('field', []),
            $request->file('data_field', [])
        );
        foreach ($fileFields as $k => $file) {
            $cleanKey = _us($k);
            if ($file && $checkFileSafety($file)) {
                $dataField[$cleanKey] = $post->addFile($uploadOptions + [
                    'file' => $file,
                    'purpose' => $cleanKey,
                    'mime_type' => explode(',', allow_mime()),
                ]);
            }
        }

        // C. Dari flat inputs yang cocok dengan custom_field modul
        if (!empty($mod->form->custom_field)) {
            foreach (custom_field_without_break($mod->form->custom_field) as $row) {
                $cleanKey = _us($row[0]);
                $meta = $row[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? 'text') : (is_object($meta) ? ($meta->type ?? 'text') : 'text');

                if ($type === 'file') {
                    if ($request->hasFile($cleanKey)) {
                        $file = $request->file($cleanKey);
                        if ($file && $checkFileSafety($file)) {
                            $mime = mime_type_string(is_array($meta) ? ($meta['mime_type'] ?? null) : (is_object($meta) ? ($meta->mime_type ?? null) : null));
                            $dataField[$cleanKey] = $post->addFile($uploadOptions + [
                                'file' => $file,
                                'purpose' => $cleanKey,
                                'mime_type' => explode(',', $mime ?? allow_mime()),
                            ]);
                        }
                    }
                } else {
                    if ($type === 'toggle') {
                        $val = $request->input("field.{$cleanKey}", $request->input($cleanKey));
                        $dataField[$cleanKey] = (in_array(strtolower((string)$val), ['true', '1', 'on', 'yes'], true) || $val === true || $val === 1) ? 'true' : 'false';
                    } elseif ($request->has($cleanKey) && !isset($dataField[$cleanKey])) {
                        $val = $request->input($cleanKey);
                        $isRich = ($type === 'rich-text' || $type === 'editor');
                        $dataField[$cleanKey] = $sanitizeValue($val, $isRich);
                    }
                }
            }
        }

        // Hapus field yang dikhususkan untuk admin atau dikecualikan di form agar tidak dapat diinjeksi oleh publik
        $allExcludedKeys = array_unique(array_merge($adminOnlyFields, $signedExceptKeys));
        foreach ($allExcludedKeys as $exKey) {
            unset($dataField[$exKey]);
        }
        unset($dataField['captcha'], $dataField['_captcha']);

        // Jika title_as_id aktif dan ada field no_pendaftaran pada modul atau form, sinkronkan
        if (!empty($titleAsId)) {
            foreach (['no_pendaftaran', 'nomor_pendaftaran', 'kode_pendaftaran', 'id_pendaftaran'] as $regCandidate) {
                if (empty($dataField[$regCandidate])) {
                    $dataField[$regCandidate] = $title;
                }
            }
        }

        $post->data_field = $dataField;
        $post->save();

        // 10. Internal Notification for Admin
        try {
            if (class_exists(\Leazycms\Web\Models\Notification::class)) {
                \Leazycms\Web\Models\Notification::create([
                    'title' => 'Entri Form Baru: ' . ($mod->title ?? ucfirst($module)),
                    'message' => 'Data "' . Str::limit($post->title, 40) . '" berhasil dikirim via formulir publik.',
                    'type' => $module,
                    'url' => admin_url($module . '/' . $post->id . '/edit'),
                    'is_read' => false,
                    'user_id' => null,
                ]);
            }
        } catch (\Throwable $e) {
        }

        // 11. Safe Response
        $rawSuccessMsg = (string) $request->input('_success_message', 'Data berhasil disimpan.');
        $rawSuccessMsg = str_replace(
            ['{title}', '{id}', '{no_pendaftaran}', '{nomor_pendaftaran}'],
            $post->title,
            $rawSuccessMsg
        );
        $successMsg = strip_tags(trim($rawSuccessMsg));

        if ($request->ajax() || $request->wantsJson()) {
            // Halaman tujuan redirect tetap bisa menampilkan pesan yang sama seperti kiriman biasa
            if ($redirectUrl) {
                $request->session()->flash('success', $successMsg);
                $request->session()->flash('post_title', $post->title);
                $request->session()->flash('post_id', $post->id);
            }

            // Isian (data_field) sengaja tidak dikirim balik: memuat data pribadi dan alamat berkas privat
            return response()->json([
                'status' => 'success',
                'message' => $successMsg,
                'redirect' => $redirectUrl,
                'data' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'slug' => $post->slug,
                ]
            ]);
        }

        if ($redirectUrl) {
            return redirect($redirectUrl)
                ->with('success', $successMsg)
                ->with('post_title', $post->title)
                ->with('post_id', $post->id);
        }

        return back()
            ->with('success', $successMsg)
            ->with('post_title', $post->title)
            ->with('post_id', $post->id);
    }

    public function track(Request $request, $module)
    {
        $mod = get_module($module);
        if (!$mod) {
            abort(404, 'Modul tidak ditemukan.');
        }

        if (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)) {
            abort(404, 'Modul tidak ditemukan.');
        }

        $keyword = trim((string) ($request->input('q') ?? $request->input('keyword') ?? $request->input('nik') ?? $request->input('nip') ?? ''));
        // SQLi & DoS Hardening: filter null bytes dan batasi panjang karakter
        $keyword = str_replace("\0", '', $keyword);
        $keyword = mb_substr(strip_tags($keyword), 0, 100);

        // Kolom yang dicari dan ditampilkan ditentukan template (post_tracker), bukan pengunjung:
        // tanpa tanda tangan, orang bisa menyisir data pendaftar lewat kolom apa pun.
        $signedInput = fn(string $key) => is_string($value = $request->input($key)) ? $value : '';
        $byParam = $signedInput('by');
        $showParam = $signedInput('show');
        $statusField = $signedInput('status_field');
        $includeDraft = $signedInput('include_draft');
        $printable = $signedInput('print');
        if (!hash_equals(public_form_signature('track', $mod->name, [$byParam, $showParam, $statusField, $includeDraft, $printable]), $signedInput('_lz_sig'))) {
            $message = 'Form pengecekan tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'found' => false, 'message' => $message], 403);
            }
            return back()->with('track_error', $message);
        }

        if (empty($keyword)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'found' => false,
                    'message' => 'Silakan masukkan kata kunci pencarian.'
                ], 422);
            }
            return back()->with('track_error', 'Silakan masukkan kata kunci pencarian.');
        }

        // Tentukan field-field untuk dicari dengan whitelist sanitasi [a-zA-Z0-9_]
        if ($byParam !== '') {
            $searchFields = explode(',', $byParam);
        } else {
            $searchFields = ['nik', 'nip', 'nomor_nip_nuptk', 'nisn', 'nomor_pendaftaran', 'no_pendaftaran', 'kode_pendaftaran', 'no_wa', 'no_kontak_whatsapp', 'email'];
            if (!empty($mod->form->custom_field)) {
                // Hanya nomor identitas. Kolom seperti 'status_pendaftaran' atau 'kewarganegaraan' tidak boleh
                // ikut, karena isinya mudah ditebak dan akan menampilkan data orang lain.
                $identityPattern = '/(^|_)(nik|nip|nis|nisn|nuptk)(_|$)|^(no|nomor|kode|id)_(pendaftaran|registrasi|peserta|induk|identitas|ktp|kk|wa|whatsapp|kontak)/';
                foreach (custom_field_without_break($mod->form->custom_field) as $cf) {
                    $k = _us($cf[0]);
                    if (preg_match($identityPattern, $k)) {
                        $searchFields[] = $k;
                    }
                }
            }
        }

        // SQLi Prevention: Hanya izinkan karakter alfanumerik dan underscore untuk key JSON
        $searchFields = array_unique(array_filter(array_map(function ($f) {
            return preg_replace('/[^a-zA-Z0-9_]/', '', (string) $f);
        }, $searchFields)));

        // Query ke tabel posts menggunakan parameter binding
        $query = $this->trackerQuery($module, $includeDraft === '1');
        $query->where(function ($q) use ($searchFields, $keyword) {
            foreach ($searchFields as $sf) {
                if (!empty($sf)) {
                    $q->orWhere('data_field->' . $sf, $keyword);
                }
            }
            // Sertakan juga pencarian pada judul post
            $q->orWhere('title', $keyword);
        });

        $post = $query->latest()->first();

        if (!$post) {
            $msg = 'Kata kunci "' . $keyword . '" tidak ditemukan. Pastikan data yang dimasukkan sudah sesuai.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'found' => false,
                    'message' => $msg
                ]);
            }
            return back()->with('track_error', $msg)->withInput();
        }

        [$statusText, $visibleData, $fieldsData] = $this->trackerResult($post, $mod, $statusField, $showParam);

        // Tautan PDF hanya berlaku untuk data ini, dengan kolom yang sama, dan kedaluwarsa dalam 30 menit
        $printUrl = $printable === '1' ? url(URL::temporarySignedRoute('post.track.pdf', now()->addMinutes(30), [
            'module' => $module,
            'post' => $post->id,
            'show' => $showParam,
            'status_field' => $statusField,
            'include_draft' => $includeDraft,
        ], false)) : null;

        $html = view('cms::layouts.data_tracker_result', [
            'post' => $post,
            'module' => $module,
            'mod' => $mod,
            'status_text' => $statusText,
            'fields_data' => $fieldsData,
            'print_url' => $printUrl,
        ])->render();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'found' => true,
                'html' => $html,
                'data' => [
                    'id' => $post->id,
                    'title' => $post->title,
                    'status' => $statusText,
                    'created_at' => $post->created_at?->toIso8601String(),
                    'data_field' => $visibleData,
                ]
            ]);
        }

        return back()->with('track_result', $html)->withInput();
    }

    /**
     * Unduh hasil pelacak sebagai PDF. Alamatnya ditandatangani oleh track(), isinya sama dengan yang tampil di layar.
     */
    public function trackPdf(Request $request, $module, $post)
    {
        abort_unless($request->hasValidSignature(false), 403, 'Tautan unduhan sudah kedaluwarsa. Silakan cek status kembali.');

        $mod = get_module($module);
        abort_if(!$mod || (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)), 404);

        $post = $this->trackerQuery($module, $request->query('include_draft') === '1')->findOrFail((int) $post);
        [$statusText, , $fieldsData] = $this->trackerResult($post, $mod, (string) $request->query('status_field'), (string) $request->query('show'));

        return Pdf::loadView('cms::layouts.data_tracker_pdf', [
            'post' => $post,
            'mod' => $mod,
            'status_text' => $statusText,
            'fields_data' => $fieldsData,
        ])
            ->setOption(['isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->setPaper('a4', 'portrait')
            ->download('hasil-' . (Str::slug($post->title) ?: $post->id) . '.pdf');
    }

    /**
     * Data modul yang boleh dilacak publik, dibatasi pada tenant yang sedang dibuka.
     */
    private function trackerQuery(string $module, bool $includeDraft)
    {
        $query = Post::onType($module)->whereIn('status', $includeDraft ? ['publish', 'draft'] : ['publish']);
        if (config('modules.multisite_enabled') && function_exists('tenant') && tenant()) {
            $t = tenant();
            $tId = $t?->id ?? (is_array($t) ? ($t['id'] ?? null) : null);
            if ($tId) {
                $query->where('tenant_id', (int) $tId);
            }
        }

        return $query;
    }

    /**
     * Susun hasil pelacak: [teks status, isian asli yang boleh tampil, isian siap tampil per label].
     */
    private function trackerResult(Post $post, $mod, string $statusField, string $showParam): array
    {
        $labelMap = [];
        $fieldMeta = [];
        if (!empty($mod->form->custom_field)) {
            foreach (custom_field_without_break($mod->form->custom_field) as $cf) {
                $labelMap[_us($cf[0])] = $cf[0];
                $fieldMeta[_us($cf[0])] = (array) ($cf[1] ?? []);
            }
        }

        // Tentukan status text dari data_field atau status post. Hanya field yang didefinisikan modul yang
        // dipercaya: kunci lain di data_field hanya mungkin berasal dari kiriman pengunjung.
        $statusText = null;
        if ($statusField !== '') {
            // Field status pilihan template (opsi status_field). Selama petugas belum mengisinya, tampilkan
            // pilihan pertama field itu, misalnya 'Baru', bukan status terbit post.
            $statusValue = isset($labelMap[$statusField]) ? ($post->data_field[$statusField] ?? null) : null;
            $meta = $fieldMeta[$statusField] ?? [];
            $choices = array_values((array) (is_array($meta['type'] ?? null) ? $meta['type'] : ($meta['options'] ?? [])));
            $statusText = implode(', ', array_filter((array) $statusValue, 'is_scalar')) ?: (string) ($choices[0] ?? 'Menunggu diproses');
        } elseif (!empty($post->data_field)) {
            foreach (['status_pendaftaran', 'status_seleksi', 'status_kepegawaian', 'status', 'keterangan_status', 'hasil_seleksi'] as $stCandidate) {
                if (isset($labelMap[$stCandidate]) && !empty($post->data_field[$stCandidate])) {
                    $statusText = $post->data_field[$stCandidate];
                    break;
                }
            }
        }
        if (empty($statusText)) {
            $statusText = ucfirst($post->status ?? 'Publish');
        }

        // Isian hanya ditampilkan bila disebut di opsi show_fields; tanpa itu cukup judul, status, dan tanggal
        $allowedShowKeys = array_filter(array_map(fn($s) => _us($s), explode(',', $showParam)));
        $postData = (array) ($post->data_field ?? []);

        // Urutan tampil mengikuti urutan di show_fields
        $visibleData = [];
        $fieldsData = [];
        foreach ($allowedShowKeys as $dfKey) {
            if (!array_key_exists($dfKey, $postData)) {
                continue;
            }
            $visibleData[$dfKey] = $postData[$dfKey];
            $fieldLabel = $labelMap[$dfKey] ?? str($dfKey)->replace('_', ' ')->title()->toString();
            $fieldsData[$fieldLabel] = $this->trackerDisplayValue($post, $postData[$dfKey], $fieldMeta[$dfKey] ?? []);
        }

        return [$statusText, $visibleData, $fieldsData];
    }

    /**
     * Ubah isi custom_field menjadi teks yang enak dibaca di hasil pelacak, sesuai jenis fieldnya.
     */
    private function trackerDisplayValue(Post $post, $value, array $meta): string
    {
        if (in_array($meta['type'] ?? null, ['file', 'image'], true)) {
            $path = is_string($value) ? trim($value) : '';
            // Berkas privat tidak bisa dibuka pengunjung, jadi cukup ditandai ada
            $file = $path !== '' ? $post->files->firstWhere('file_name', basename($path)) : null;

            return $path === '' ? '' : ($file && $file->file_auth === null ? url($path) : 'Terlampir');
        }

        return custom_field_text($value, $meta);
    }

    public function home(Request $request)
    {
        if ($request->isMethod('post') && $request->has('_validate_file')) {
            $referer = $request->headers->get('referer');
            if ($referer && str_starts_with($referer, url('/'))) {
                return app(\Leazycms\Web\Http\Controllers\ExtController::class)->validate_file($request);
            }
        }

        $hp = \Leazycms\Web\Support\TemplatePreview::susunan($request) ?? get_option('home_page');
        if ($hp != 'default' && View::exists('template.' . template() . '.' . str_replace('.blade.php', '', $hp))) {
            return view('template.' . template() . '.' . str_replace('.blade.php', '', $hp));
        }
        return view('cms::layouts.master');
    }

    public function index(Post $post)
    {
        $modul = current_module();
        config(['modules.page_name' => $modul->title]);
        $perPage = per_halaman($modul->name);
        $data = array(
            'index' => $modul->web->auto_query ? $post->index($modul->name, $perPage) : [],
            'module' => $modul,
        );

        return view('cms::layouts.master', $data);
    }
    public function tags($slug)
    {
        $tag = Tag::select('name', 'visited', 'id', 'slug', 'url')->whereSlug(str($slug)->lower())->first();
        if (empty($tag)) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }

        if ($tag->name != $slug) {
            return redirect($tag->url);
        }
        config(['modules.page_name' => $tag->name]);

        $tag->timestamps = false;
        \Leazycms\Web\Support\FastPages::diambilAwal() || $tag->increment('visited');

        $post = Post::selectedColumn()->with(['user', 'category'])->whereHas('tags', function ($query) use ($slug) {
            $query->where('slug', $slug)->whereStatus('publish');
        })->whereIn('type', $this->typesWithDetail())->published()->latest('created_at')->paginate(per_halaman());

        $data = array(
            'index' => $post,
            'tag' => $tag
        );
        if (View::exists('template.' . template() . '.tags.' . $tag->slug)) {
            return view('template.' . template() . '.tags.' . $tag->slug, $data);
        }
        return view('cms::layouts.master', $data);
    }
    /**
     * Tipe post yang boleh muncul di daftar umum (author, tag): modulnya publik dan punya halaman detail.
     */
    private function typesWithDetail(): array
    {
        return collect(get_module())->where('public', true)->where('web.detail', true)->pluck('name')->all();
    }
    public function author(Request $request, $u = null)
    {
        if ($u) {
            $user = User::select('id', 'name', 'url', 'photo', 'slug')->whereSlug($u)->first();
            if (empty($user)) {
                return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
            }
            config(['modules.page_name' => 'Author: ' . $user->name]);
            $data = [
                // Hanya post yang terbit (sebelumnya draft ikut tampil di halaman publik author) dan punya halaman
                // sendiri: judul kiriman form tertutup adalah nomor pelacakannya, jadi tidak boleh terdaftar di sini.
                'index' => $user->posts()->whereIn('type', $this->typesWithDetail())->published()->with(['user', 'category'])->latest('created_at')->paginate(10)
            ];
            return view('cms::layouts.master', $data);
        } else {
            $author = User::select('id', 'name', 'url', 'photo', 'slug')
                ->whereHas('posts')
                ->where('status', 'active')
                ->whereNotIn('level', ['admin'])
                ->get();
            config(['modules.page_name' => 'Author']);
            $data = [
                'author' => $author
            ];
            return view('cms::layouts.master', $data);
        }

    }
    public function detail(Request $request, Post $post, $name = null)
    {

        $postType = get_post_type() ?? 'page';
        $modul = get_module($postType);
        if (\Leazycms\Web\Support\PostPreview::aktif()) {
            $detail = \Leazycms\Web\Support\PostPreview::tulisan($postType);
            abort_unless($detail, 404);

            return $this->halamanTulisan($detail, $modul);
        }
        $slug = Str::of($name)
            ->replaceMatches('/[^\p{L}\p{N}-]/u', '')
            ->toString();
        if (strlen($slug) < 5) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }
        $detail = $post->detail($postType, $slug);
        if (empty($detail)) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }

        if ($request->ajax() && $request->isMethod('post')) {
            if (!\Leazycms\Web\Support\PublicComments::terbuka($detail, $modul)) {
                return response()->json(['error' => 'Closed', 'message' => 'Komentar ditutup.'], 403);
            }
            $request->validate([
                'name' => 'required|string',
                'email' => 'nullable|string',
                'comment_content' => 'nullable|string|required_without:comment_meta',
                'captcha' => 'required|string|min:5|max:5'
            ], [
                'name.*' => 'Isi nama Anda.',
                'comment_content.*' => 'Tulis komentarnya dulu.',
                'captcha.*' => 'Ketik 5 huruf dan angka pada gambar.',
            ]);
            if ($request->captcha && !captcha_check($request->captcha)) {
                $request->session()->regenerateToken();
                return response()->json(['error' => 'Captcha'], 200);
            }
            // Nama isian ikut tampil di panel admin, jadi hanya huruf, angka, spasi, titik, dan garis yang diterima
            $metaName = fn($key) => preg_match('/^[\pL\pN][\pL\pN _.\-]{0,59}$/uD', (string) $key) === 1;
            $meta = [];
            foreach (array_slice((array) $request->input('comment_meta'), 0, 30, true) as $key => $val) {
                if (is_string($val) && $metaName($key)) {
                    $meta[$key] = mb_substr(strip_tags($val), 0, 1000);
                }
            }
            $commentFiles = array_filter((array) $request->file('comment_meta'));
            foreach ($commentFiles as $key => $file) {
                if (
                    count($commentFiles) > 5 || !$metaName($key) || !$file instanceof \Illuminate\Http\UploadedFile
                    || !$file->isValid() || $file->getSize() > 10 * 1024 * 1024
                    || !\Leazycms\FLC\Support\UploadType::accepts($file, ['image/webp', 'application/pdf'])
                ) {
                    return response()->json(['error' => 'File', 'message' => 'Lampiran harus berupa gambar atau PDF, maksimal 5 berkas dan 10MB per berkas.'], 422);
                }
            }

            $comment = $detail->addComment([
                'name' => strip_tags(mb_substr($request->name, 0, 50)),
                'email' => strip_tags(mb_substr((string) $request->email, 0, 50)),
                'ip' => get_client_ip(),
                'content' => nl2br(strip_tags(mb_substr((string) $request->comment_content, 0, 500))),
                'link' => $this->safeCommentLink($request->link),
                'comment_meta' => $meta,
            ]);

            if ($commentFiles) {
                foreach ($commentFiles as $key => $file) {
                    $meta[$key] = $comment->addFile([
                        'file' => $file,
                        'purpose' => (string) $key,
                        'mime_type' => ['image/webp', 'application/pdf'],
                        'random_name' => true
                    ]);
                }
                $comment->update(['comment_meta' => $meta]);
            }
            $status = \Leazycms\Web\Support\PublicComments::statusBaru($comment->name . ' ' . $request->comment_content, $request->link, array_filter($meta) || $commentFiles);
            $comment->update(['status' => $status]);
            $tampil = $status === 'publish';
            rescue(fn() => \Leazycms\Web\Models\Notification::create([
                'title' => $tampil ? 'Komentar baru' : 'Komentar baru menunggu diperiksa',
                'message' => $comment->name . ' berkomentar pada "' . Str::limit($detail->title, 60) . '".',
                'type' => 'komentar',
                'url' => route('comments', ['status' => $status]),
                'is_read' => false,
                'user_id' => null,
            ]));
            $request->session()->regenerateToken();
            return response()->json(['error' => 'None', 'tampil' => $tampil], 200);

        }
        if ($detail->slug != $name) {
            if ($detail->shortcut == $slug && !\Leazycms\Web\Support\FastPages::diambilAwal()) {
                $detail->increment('shortcut_counter');
            }
            return redirect($detail->url);
        }
        if (config('modules.multisite_enabled') && is_main_domain() && $detail->tenant_id) {
            if ($detail->tenant_id != tenant()->id) {
                return redirect('http://' . $detail->tenant->domain . '/' . $detail->url);
            }
        }

        config(['modules.data' => $detail]);
        if ($detail->redirect_to) {
            return redirect($detail->redirect_to);
        }

        if (!empty($detail->password)) {

            $sessionKey = "post_access_{$detail->id}";

            // Kalau belum submit
            if (!$request->isMethod('post')) {
                if (Session::has($sessionKey)) {
                    $expiredAt = Session::get($sessionKey);
                    if (Carbon::now()->lt($expiredAt)) {

                    } else {

                        Session::forget($sessionKey);
                        return redirect()->to($request->url());
                    }
                } else {
                    return response(protectedContentView($slug));
                }
            } else {


                // Validasi input
                $request->validate([
                    'secret_key' => 'required|digits:4'
                ]);

                // Batasi percobaan PIN (4 digit mudah di-brute force).
                $pinLimiterKey = 'post_pin:' . $detail->id . ':' . get_client_ip();
                if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($pinLimiterKey, 5)) {
                    $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($pinLimiterKey);
                    return response(protectedContentView(
                        $slug,
                        null,
                        'Terlalu banyak percobaan. Coba lagi dalam ' . $seconds . ' detik.'
                    ), 429);
                }

                // Cek password
                if (!hash_equals((string) dec64($detail->password), (string) $request->secret_key)) {
                    \Illuminate\Support\Facades\RateLimiter::hit($pinLimiterKey, 300);
                    return response(protectedContentView(
                        $slug,
                        null,
                        'Kode salah, coba lagi.'
                    ));
                }
                \Illuminate\Support\Facades\RateLimiter::clear($pinLimiterKey);

                session([
                    $sessionKey => Carbon::now()->addMinutes(1)
                ]);
                return redirect()->to($request->url());
            }
        }

        return $this->halamanTulisan($detail, $modul);
    }

    /** Halaman satu tulisan. Pemeriksaan PIN dan pengalihan sudah selesai di detail(). */
    private function halamanTulisan(Post $detail, $modul)
    {
        config(['modules.data' => $detail]);
        $data = array(
            'module' => $modul,
            'category' => $detail->category ?? null,
            'detail' => $detail,
            'history' => $detail->history
        );
        \Leazycms\Web\Support\PageExtras::siapkan($detail, $modul);
        if (View::exists('template.' . template() . '.' . $detail->type . '.' . $detail->slug)) {
            return view('template.' . template() . '.' . $detail->type . '.' . $detail->slug, $data);
        }
        return view('cms::layouts.master', $data);
    }
    public function category($slug = null)
    {
        $modul = get_module(get_post_type());
        $category = Category::where('slug', 'like', $slug . '%')
            ->whereType($modul->name)
            ->whereStatus('publish')
            ->whereHas('posts')
            ->first();

        if (!$category) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }
        if ($category->slug != $slug) {
            return redirect($category->url);
        }
        config(['modules.page_name' => $modul->title . ' di kategori ' . $category->name]);
        $category->timestamps = false;
        \Leazycms\Web\Support\FastPages::diambilAwal() || $category->increment('visited');
        $perPage = per_halaman($modul->name);
        $data = array(
            'index' => query()->index_by_category($modul->name, $slug, $perPage),
            'category' => $category,
            'module' => $modul
        );
        if (View::exists('template.' . template() . '.' . $category->type . '.category.' . $category->slug)) {
            return view('template.' . template() . '.' . $category->type . '.category.' . $category->slug, $data);
        }
        return view('cms::layouts.master', $data);
    }
    public function search(Request $request, $slug = null)
    {
        if (get_option('disable_search') === 'Y') {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }

        if ($request->isMethod('post') && $request->keyword) {
            return redirect('search/' . str($request->keyword)->slug());
        }
        if (empty($slug) && $request->filled('keyword')) {
            return redirect('search/' . str($request->keyword)->slug());
        }
        if (empty($slug)) {
            return to_route('home');
        }
        $query = str_replace('-', ' ', str($slug)->slug());
        $modules = get_module();
        $type = collect($modules)
            ->where('public', true)
            ->where('web.detail', true)
            ->where('web.index', true)
            ->pluck('name')->toArray();

        $index = Post::selectedColumn()
            ->with(['user', 'category'])
            ->whereIn('type', $type)
            ->where('type', '!=', 'page')
            ->published()
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                    ->orWhere('keyword', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->latest()
            ->paginate(per_halaman());

        $data = array(
            'keyword' => ucwords($query),
            'index' => $index
        );
        return view('cms::layouts.master', $data);
    }

    public function post_parent(Request $request, $slug = null)
    {
        $modul = get_module(get_post_type());
        if (empty($slug)) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }
        $post_parent = query()->onType($modul->form->post_parent[1])->where('slug', 'like', $slug . '%')
            ->select('id', 'title', 'slug')->published()->first();
        if (empty($post_parent)) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }
        if ($post_parent->slug != $slug) {
            return redirect($modul->name . '/' . $request->segment(2) . '/' . $post_parent->slug);
        }
        $title = $post_parent->title;
        $post_name = $modul->title;
        config(['modules.page_name' => $modul->title . ' di ' . $modul->form->post_parent[0] . ' ' . $title]);
        $index = query()->index_child($modul->name, $post_parent->id, true);
        $data = array(
            'index' => $index,
            'title' => $post_name . ' ' . $title,
            'icon' => $modul->icon,
            'module' => $modul
        );
        return view('cms::layouts.master', $data);
    }
    public function archive(Request $request, Post $post, $year = null, $month = null, $date = null)
    {
        $type = get_post_type();
        $module = get_module($type);
        if ($year > date('Y')) {
            return app(\Leazycms\Web\Http\Controllers\NotFoundController::class)->error404();
        }

        $perPage = per_halaman($module->name);

        if ($year && !$month && !$date) {
            $periode = $year;
            $data = $post->onType($type)->published()->with(['user', 'category'])->whereYear('created_at', $year)->latest('created_at')->paginate($perPage);
        } elseif ($year && $month && !$date) {

            $periode = blnindo($month) . ' ' . $year;
            $data = $post->onType($type)
                ->published()
                ->with(['user', 'category'])
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->latest('created_at')
                ->paginate($perPage);

        } elseif ($year && $month && $date) {


            $periode = ((substr($date, 0, 1) == '0') ? substr($date, 1, 2) : $date) . ' ' . blnindo($month) . ' ' . $year;
            $data = $post->onType($type)
                ->published()
                ->with(['user', 'category'])
                ->whereDate('created_at', $year . '-' . $month . '-' . $date)
                ->latest('created_at')
                ->paginate($perPage);

        }

        $data = array(
            'title' => 'Arsip ' . $module->title . ' ' . $periode,
            'icon' => 'fa-archive',
            'index' => $data
        );
        config(['modules.page_name' => $data['title']]);
        return view('cms::layouts.master', $data);
    }

    /**
     * Link komentar hanya boleh URL http(s) agar tidak bisa disisipi "javascript:".
     */
    protected function safeCommentLink($link): ?string
    {
        $link = trim(strip_tags((string) $link));
        if ($link === '') {
            return null;
        }
        $link = mb_substr($link, 0, 255);
        $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || !filter_var($link, FILTER_VALIDATE_URL)) {
            return null;
        }
        return $link;
    }
}
