<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Models\Option;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\Theme;
use Leazycms\Web\Models\User;
use Leazycms\Web\Services\TenantRemover;
use Leazycms\Web\Support\DemoMode;
use Leazycms\Web\Support\SiteCategory;
use Leazycms\Web\Support\TenantOwnerBlock;
use Leazycms\Web\Support\TenantReview;

class TenantController extends Controller implements HasMiddleware
{
    private const NO_CATEGORY = 'Tanpa Kategori';

    public const STATUSES = ['active' => 'Aktif', 'maintenance' => 'Perbaikan', 'suspended' => 'Ditangguhkan', 'inactive' => 'Nonaktif'];

    /** Tab di daftar tenant. Website demo hanya ada di tab Demo, apa pun statusnya; tab lain berisi tenant sungguhan. */
    public const TAB = ['active' => 'Aktif', 'demo' => 'Demo', 'maintenance' => 'Perbaikan', 'suspended' => 'Ditangguhkan', 'inactive' => 'Nonaktif', 'semua' => 'Semua'];

    /** Alamat daftar pada tab tempat tenant itu berada, supaya kembali dari formulir tidak berpindah tab. */
    public static function alamatTab(Tenant $tenant): string
    {
        $tab = self::idDemo()->where('tenant_id', $tenant->id)->exists() ? 'demo' : $tenant->status;

        return route('tenant.index', $tab === 'active' || !isset(self::TAB[$tab]) ? [] : ['status' => $tab]);
    }

    private static function idDemo(): \Illuminate\Database\Query\Builder
    {
        return DB::table('options')->select('tenant_id')->where('name', 'akun_demo')->where('value', '1')->where('tenant_id', '>', 1);
    }

    /** Status di daftar tenant: akun demo dan semua pilihan "Kapasitas & izin" di formulir. Opsi => [nama, penjelasan]. */
    public const CIRI = [
        'akun_demo' => ['Akun demo', 'Pengunjung bisa mencoba panelnya, data contoh terkunci'],
        'bebas_iklan' => ['Bebas iklan', 'Iklan dari platform tidak tampil di website ini'],
        'allow_api' => ['Akses API', 'Tenant bisa membuat kunci API'],
        'show_master_brand' => ['Bebas merek', 'Tulisan merek platform tidak tampil di footer'],
        'allow_backup' => ['Backup mandiri', 'Tenant bisa membuat dan memulihkan backup sendiri'],
        'izin_adsense' => ['Google AdSense', 'Tenant bisa memasang akun AdSense miliknya'],
        'izin_sewa_banner' => ['Sewa ruang iklan', 'Tenant bisa menerima pesanan iklan di websitenya'],
        'izin_login' => ['Tampilan login sendiri', 'Tenant bisa mengatur halaman loginnya sendiri'],
        'page_cache' => ['Halaman cepat', 'Halaman jadi disimpan di server, jadi lebih ringan saat ramai'],
        'allow_manage_user' => ['Kelola pengguna', 'Menu User tampil di panel tenant'],
        'allow_edit_modules' => ['Edit modul', 'Tenant bisa mengubah berkas modules di editor template'],
    ];

    /** Tidak berlaku selama ADS_TOOLS mati, jadi pilihannya ikut disembunyikan. Nilai yang tersimpan tidak berubah. */
    public const IZIN_IKLAN = ['izin_adsense', 'izin_sewa_banner'];

    /** Menyala atau tidak, dibaca sama seperti di formulir. "Bebas merek" adalah kebalikan dari opsi "Tampilkan merek platform". */
    public static function menyala(string $opsi, $nilai): bool
    {
        return in_array($nilai ?? ($opsi === 'show_master_brand' ? '1' : '0'), ['1', 1, 'true', true, 'Y', 'y'], true) !== ($opsi === 'show_master_brand');
    }



    public function loginToTenant(Tenant $tenant)
    {

        $admin = User::where('host', $tenant->domain)->where('level', 'admin')->first();
        if (!$admin) {
            return back()->with('danger', 'Admin tenant tidak ditemukan.');
        }
        if ($admin->status !== 'active') {
            return to_route('tenant.index', ['cari' => $tenant->domain])->with('danger', 'Akun admin website ini sedang diblokir. Buka blokirnya dulu untuk masuk.');
        }

        $token = Str::random(64);
        DB::table('one_time_tokens')->updateOrInsert(
            ['user_id' => $admin->id],
            [
                'token' => $token,
                'expires_at' => now()->addMinutes(5),
                'created_at' => now(),
                'updated_at' => now(),
                'tenant_id' => $tenant->id // Set manual tenant_id
            ]
        );

        $protocol = request()->secure() ? 'https://' : 'http://';
        $redirectUrl = $protocol . $tenant->domain . '/login-token/' . $token;

        return redirect($redirectUrl);
    }
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function (Request $request, Closure $next) {
                abort_if(!config('modules.multisite_enabled'), 404);
                if (!is_main_domain()) {
                    abort(404);
                }
                if (!$request->user()->isAdmin()) {
                    return redirect()->route('panel.dashboard')->with('danger', 'Akses hanya admin');
                }
                return $next($request);
            },
        ];
    }

    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($request->query($key)) ? trim($request->query($key)) : '';
        $kategori = $text('kategori');
        $cari = $text('cari');
        // Tautan yang langsung mencari nama mencari di semua tab; selain itu yang terbuka adalah tenant aktif
        $status = isset(self::TAB[$text('status')]) ? $text('status') : ($cari . $kategori === '' ? 'active' : 'semua');
        $perTab = fn ($query) => match ($status) {
            'semua' => $query,
            'demo' => $query->whereIn('tenants.id', self::idDemo()),
            default => $query->where('tenants.status', $status)->whereNotIn('tenants.id', self::idDemo()),
        };

        $stats = \Illuminate\Support\Facades\DB::table('tenants')
            ->tap($perTab)
            ->leftJoin('options', function ($join) {
                $join->on('tenants.id', '=', 'options.tenant_id')
                    ->where('options.name', '=', 'category');
            })
            ->select('options.value as category', \Illuminate\Support\Facades\DB::raw('count(tenants.id) as total'))
            ->groupBy('options.value')
            ->get()
            // Nama lama dan nama barunya dihitung sebagai satu kategori
            ->groupBy(fn ($item) => SiteCategory::current($item->category) ?: self::NO_CATEGORY)
            ->map(fn ($items, $category) => (object) ['category' => $category, 'total' => $items->sum('total')])
            ->sortBy(fn ($item) => [$item->category === self::NO_CATEGORY, -$item->total, $item->category])
            ->values();

        $urut = in_array($text('urut'), ['terlama', 'nama'], true) ? $text('urut') : '';

        $tenants = Tenant::query()
            ->with(['options' => fn ($query) => $query->whereIn('name', ['category', 'template', 'parked_domain', 'parked_domain_status', ...array_keys(self::CIRI)])])
            ->tap($perTab)
            ->when($kategori !== '', fn ($query) => $this->whereCategory($query, $kategori))
            ->when($cari !== '', function ($query) use ($cari) {
                $like = '%' . addcslashes($cari, '%_\\') . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('domain', 'like', $like)
                    ->orWhereHas('options', fn ($o) => $o->where('name', 'parked_domain')->where('value', 'like', $like)));
            })
            ->when($urut === 'nama', fn ($query) => $query->orderBy('name'))
            ->when($urut === 'terlama', fn ($query) => $query->oldest()->orderBy('id'))
            ->when($urut === '', fn ($query) => $query->latest()->orderByDesc('id'))
            ->paginate(20)
            ->withQueryString();

        $jumlah = DB::table('tenants')->whereNotIn('id', self::idDemo())->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total);
        $jumlah['demo'] = DB::table('tenants')->whereIn('id', self::idDemo())->count();
        $jumlah['semua'] = $jumlah->sum();

        // Pemakaian penyimpanan semua host diambil sekali, bukan satu query per baris
        $usage = \Leazycms\FLC\Models\File::query()
            ->selectRaw('host, COUNT(*) as total_files, SUM(file_size) as total_size')
            ->groupBy('host')->toBase()->get()->keyBy('host');
        foreach ($tenants as $tenant) {
            $hosts = array_unique(array_filter([$tenant->domain, $tenant->options->firstWhere('name', 'parked_domain')?->value]));
            $tenant->pakai = (int) $usage->only($hosts)->sum('total_size');
            $tenant->berkas = (int) $usage->only($hosts)->sum('total_files');
        }

        return view('cms::backend.tenants.index', compact('stats', 'tenants', 'status', 'kategori', 'cari', 'urut') + [
            'daftarStatus' => self::STATUSES,
            'tinjauan' => TenantReview::daftar(),
            'terblokir' => TenantOwnerBlock::daftar($tenants->items()),
            'daftarCiri' => config('modules.ads_tools') ? self::CIRI : array_diff_key(self::CIRI, array_flip(self::IZIN_IKLAN)),
            'cekCiri' => self::menyala(...),
            'daftarTab' => self::TAB,
            'jumlah' => $jumlah,
            'totalPakai' => (int) $usage->sum('total_size'),
            'ukuran' => function (int $bytes): string {
                $unit = $bytes > 0 ? min(4, (int) floor(log($bytes, 1024))) : 0;

                return rtrim(rtrim(number_format($bytes / 1024 ** $unit, 1, ',', '.'), '0'), ',') . ' ' . ['B', 'KB', 'MB', 'GB', 'TB'][$unit];
            },
        ]);
    }

    private function whereCategory($query, string $category): void
    {
        if ($category === self::NO_CATEGORY) {
            $query->whereDoesntHave('options', fn ($q) => $q->where('name', 'category')->where('value', '!=', ''));

            return;
        }
        $query->whereHas('options', fn ($q) => $q->where('name', 'category')
            ->whereIn('value', array_merge([$category], SiteCategory::storedNamesMatching($category))));
    }

    /** Ubah status langsung dari daftar, tanpa membuka formulir. */
    public function status(Request $request, Tenant $tenant)
    {
        abort_if($tenant->id == 1, 422, 'Status website utama tidak bisa diubah.');
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))]])['status'];
        $tenant->update(['status' => $status]);

        $parked = DB::table('options')->where('tenant_id', $tenant->id)->where('name', 'parked_domain')->value('value');
        foreach (array_filter([$tenant->domain, $parked]) as $host) {
            Cache::forget("tenant:{$host}");
        }

        return response()->json(['message' => $tenant->name . ' sekarang berstatus ' . self::STATUSES[$status] . '.']);
    }

    /** Nyalakan atau selesaikan masa tinjau sebuah website. */
    public function tinjau(Request $request, Tenant $tenant)
    {
        abort_if($tenant->id == 1, 422, 'Website utama tidak bisa ditinjau.');
        $nyala = $request->validate(['ditinjau' => 'required|boolean'])['ditinjau'];
        $kini = TenantReview::untuk($tenant->id);
        if ((bool) $nyala === (bool) $kini) {
            return response()->json(['message' => 'Keadaannya sudah berubah. Muat ulang halaman ini.'], 409);
        }
        if ($nyala) {
            TenantReview::mulai($tenant, null, null);
            $pesan = $tenant->name . ' sekarang ditinjau. Pengunjung belum bisa membukanya.';
        } else {
            $pesan = TenantReview::putuskan($tenant, true);
        }

        return response()->json(['message' => $pesan, 'ditinjau' => (bool) $nyala, 'unggah' => (string) DB::table('options')->where('tenant_id', $tenant->id)->where('name', 'max_upload_mb')->value('value')]);
    }

    /** Blokir atau buka lagi akun admin sebuah tenant. Websitenya tidak berubah. */
    public function blokir(Request $request, Tenant $tenant)
    {
        $data = $request->validate(['blokir' => 'required|boolean', 'alasan' => 'nullable|string|max:500']);
        try {
            $pesan = TenantOwnerBlock::atur($tenant, (bool) $data['blokir'], $data['alasan'] ?? null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        return response()->json(['message' => $pesan, 'diblokir' => (bool) $data['blokir'], 'alasan' => TenantOwnerBlock::untuk($tenant)['alasan'] ?? null]);
    }

    public function create()
    {
        $themes = Theme::where('status', 'active')->get();
        $modules = collect(config('modules.menu', []))->pluck('title', 'name');
        $availablePlugins = $this->getAvailablePlugins();
        return view('cms::backend.tenants.form', ['tenant' => null, 'admin' => null, 'options' => [], 'themes' => $themes, 'modules' => $modules, 'availablePlugins' => $availablePlugins]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'domain' => 'required|string|max:100|unique:tenants,domain',
            'parked_domain' => 'nullable|string|max:100',
            'status' => 'required|in:active,inactive,suspended,maintenance',
            'theme' => 'required_unless:custom_theme,1',
            'admin_name' => 'required|string|max:100',
            'admin_email' => 'required|email|unique:users,email',
            'admin_username' => 'required|string|min:5|unique:users,username',
            'modules' => 'nullable|array',
            'plugins' => 'nullable|array',
            'disk_space' => 'nullable|integer|min:0',
            'options.max_upload_mb' => 'nullable|integer|min:1|max:2048',
            'admin_password' => 'required|string|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/',
        ], [
            'options.max_upload_mb.*' => 'Ukuran berkas maksimal harus angka 1 sampai 2048.',
            'admin_password.regex' => 'Password admin harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.',
        ]);
        $this->periksaDemo($request);

        $domain = normalize_domain($request->domain);
        $parkedDomain = normalize_domain($request->parked_domain);
        if ($parkedDomain === $domain) {
            $parkedDomain = '';
        }

        if (!empty($parkedDomain)) {
            $mainHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?: '');
            if (!empty($mainHost) && ($parkedDomain === $mainHost || str_ends_with($parkedDomain, '.' . $mainHost))) {
                $msg = "Custom domain tidak boleh menggunakan domain utama atau subdomain dari {$mainHost}.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }

            if (!str_contains($parkedDomain, '.') || str_contains($parkedDomain, ' ') || str_contains($parkedDomain, '/')) {
                $msg = "Format custom domain {$parkedDomain} tidak valid.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }

            if ($this->isDomainRegistered($parkedDomain)) {
                $msg = "Custom domain {$parkedDomain} sudah digunakan oleh tenant lain.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }
        }

        // cPanel API Integration
        $cpanelApi = new \Leazycms\Web\Services\CpanelApiService();
        if ($cpanelApi->isActive()) {
            $domainExistsInCpanel = $cpanelApi->checkDomainExists($domain);
            if ($domainExistsInCpanel) {
                // Jika terdaftar pada tenants atau di custom domain plugin, maka tolak
                if ($this->isDomainRegistered($domain)) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'message' => 'Domain sudah digunakan di server cPanel.',
                            'errors' => ['domain' => ['Domain sudah digunakan di server cPanel.']]
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['domain' => 'Domain sudah digunakan di server cPanel.']);
                }
                // Jika tidak terdaftar pada tenants atau di custom domain plugin, maka abaikan
            } else {
                $createDomain = $cpanelApi->createAliasDomain($domain);
                if (isset($createDomain['error'])) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'message' => 'Gagal membuat domain di cPanel: ' . $createDomain['error'],
                            'errors' => ['domain' => ['Gagal membuat domain di cPanel: ' . $createDomain['error']]]
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['domain' => 'Gagal membuat domain di cPanel: ' . $createDomain['error']]);
                }
            }

            // Juga buat alias di cPanel untuk custom domain jika diisi
            if (!empty($parkedDomain)) {
                $parkedExistsInCpanel = $cpanelApi->checkDomainExists($parkedDomain);
                if ($parkedExistsInCpanel) {
                    if ($this->isDomainRegistered($parkedDomain)) {
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json([
                                'message' => 'Custom domain sudah digunakan di server cPanel.',
                                'errors' => ['parked_domain' => ['Custom domain sudah digunakan di server cPanel.']]
                            ], 422);
                        }
                        return back()->withInput()->withErrors(['parked_domain' => 'Custom domain sudah digunakan di server cPanel.']);
                    }
                } else {
                    $createParked = $cpanelApi->createAliasDomain($parkedDomain);
                    if (isset($createParked['error'])) {
                        \Illuminate\Support\Facades\Log::error("Gagal membuat alias cPanel untuk custom domain {$parkedDomain}: " . $createParked['error']);
                    }
                }
            }
        }

        $theme = $request->theme;

        $tenant = Tenant::create([
            'name' => $request->name,
            'domain' => $domain,
            'status' => $request->status,
            'theme' => $theme ?? '',
            'modules' => $request->modules,
            'plugins' => $request->plugins,
            'disk_space' => $request->disk_space,
            'custom_theme' => $request->custom_theme ? 1 : 0,
        ]);

        if ($request->custom_theme && $theme && !Str::endsWith($theme, '-' . $tenant->id)) {
            $sourcePath = resource_path('views/template/' . $theme);
            $targetThemeName = $theme . '-' . $tenant->id;
            $targetPath = resource_path('views/template/' . $targetThemeName);

            if (File::exists($sourcePath)) {
                if (!File::exists($targetPath)) {
                    File::copyDirectory($sourcePath, $targetPath);
                }
                $tenant->update(['theme' => $targetThemeName]);
                $theme = $targetThemeName; // Update local variable for option saving
            }
        }

        // Save theme to options table as 'template'
        if ($theme) {
            DB::table('options')->updateOrInsert(
                [
                    'name' => 'template',
                    'tenant_id' => $tenant->id
                ],
                ['value' => $theme, 'autoload' => 1]
            );
        }

        // Create Admin for Tenant
        DB::table('users')->insert([
            'name' => $request->admin_name,
            'email' => $request->admin_email,
            'username' => $request->admin_username,
            'password' => bcrypt($request->admin_password),
            'host' => $domain,
            'level' => 'admin',
            'status' => 'active',
            'tenant_id' => $tenant->id, // Set manual tenant_id
            'slug' => str($request->admin_name)->slug(),
            'url' => 'author/' . str($request->admin_name)->slug(),
        ]);

        // Save Options
        $this->saveTenantOptions($tenant, $request);

        // Save Custom Domain / Parked Domain jika ada
        if (!empty($parkedDomain)) {
            DB::table('options')->updateOrInsert(
                ['name' => 'parked_domain', 'tenant_id' => $tenant->id],
                ['value' => $parkedDomain, 'autoload' => 1]
            );
            DB::table('options')->updateOrInsert(
                ['name' => 'parked_domain_status', 'tenant_id' => $tenant->id],
                ['value' => 'verified', 'autoload' => 1]
            );
            DB::table('options')->updateOrInsert(
                ['name' => 'parked_domain_verified_at', 'tenant_id' => $tenant->id],
                ['value' => now()->toDateTimeString(), 'autoload' => 1]
            );
            DB::table('options')->updateOrInsert(
                ['name' => 'parked_domain_token', 'tenant_id' => $tenant->id],
                ['value' => Str::random(64), 'autoload' => 0]
            );
            Cache::forget("tenant:{$tenant->id}:parked_domain");
            Cache::forget("tenant:{$parkedDomain}");
            Cache::forget("tenant:{$parkedDomain}:options");
        }

        Cache::forget("tenant:{$domain}:options");

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tenant dan akun admin berhasil ditambah',
                'edit_url' => route('tenant.edit', $tenant->id),
                'action_url' => route('tenant.update', $tenant->id),
                'tenant_id' => $tenant->id,
            ]);
        }

        return redirect(self::alamatTab($tenant))->with('success', 'Tenant dan akun admin berhasil ditambah');
    }

    public function edit(Tenant $tenant)
    {
        $themes = Theme::where('status', 'active')->get();
        $admin = User::where('host', $tenant->domain)->where('level', 'admin')->first();
        $modules = collect(config('modules.menu', []))->pluck('title', 'name');
        $availablePlugins = $this->getAvailablePlugins();
        $options = Option::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->pluck('value', 'name')->toArray();
        if ($tenant->id == 1) {
            $defaultOpts = Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->pluck('value', 'name')->toArray();
            $options = array_merge($defaultOpts, $options);
        }
        return view('cms::backend.tenants.form', compact('tenant', 'admin', 'options', 'themes', 'modules', 'availablePlugins'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $admin = User::where('host', $tenant->domain)->where('level', 'admin')->first();
        $isMainDomain = parse_url(config('app.url'), PHP_URL_HOST) == $tenant->domain;

        $rules = [
            'name' => 'required|string|max:100',
            'domain' => 'required|string|max:100|unique:tenants,domain,' . $tenant->id,
            'parked_domain' => 'nullable|string|max:100',
            'theme' => 'required_unless:custom_theme,1',
            'modules' => 'nullable|array',
            'plugins' => 'nullable|array',
            'disk_space' => 'nullable|integer|min:0',
            'options.max_upload_mb' => 'nullable|integer|min:1|max:2048',
        ];

        if (!$isMainDomain) {
            $rules['status'] = 'required|in:active,inactive,suspended,maintenance';
            $rules['admin_name'] = 'required|string|max:100';
            $rules['admin_email'] = ['required', 'email', Rule::unique('users', 'email')->ignore($admin?->id)];
            $rules['admin_username'] = ['required', 'string', 'min:5', Rule::unique('users', 'username')->ignore($admin?->id)];
            $rules['admin_password'] = 'nullable|string|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/';
        }

        $request->validate($rules, [
            'options.max_upload_mb.*' => 'Ukuran berkas maksimal harus angka 1 sampai 2048.',
            'admin_password.regex' => 'Password admin harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.',
        ]);
        $demoLama = !$isMainDomain && DB::table('options')->where('tenant_id', $tenant->id)->where('name', 'akun_demo')->value('value') === '1';
        $demoMati = $demoLama && $request->has('options.akun_demo') && $request->input('options.akun_demo') !== '1';
        $this->periksaDemo($request, $demoMati);

        $oldDomain = $tenant->domain;
        $domain = normalize_domain($request->domain);

        $oldParkedDomain = DB::table('options')
            ->where('tenant_id', $tenant->id)
            ->where('name', 'parked_domain')
            ->value('value');
        $newParkedDomain = normalize_domain($request->input('parked_domain', ''));
        if ($newParkedDomain === $domain) {
            $newParkedDomain = '';
        }

        if (!empty($newParkedDomain)) {
            $mainHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?: '');
            if (!empty($mainHost) && ($newParkedDomain === $mainHost || str_ends_with($newParkedDomain, '.' . $mainHost))) {
                $msg = "Custom domain tidak boleh menggunakan domain utama atau subdomain dari {$mainHost}.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }

            if (!str_contains($newParkedDomain, '.') || str_contains($newParkedDomain, ' ') || str_contains($newParkedDomain, '/')) {
                $msg = "Format custom domain {$newParkedDomain} tidak valid.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }

            if ($this->isDomainRegistered($newParkedDomain, $tenant->id)) {
                $msg = "Custom domain {$newParkedDomain} sudah digunakan oleh tenant lain.";
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'message' => $msg,
                        'errors' => ['parked_domain' => [$msg]]
                    ], 422);
                }
                return back()->withInput()->withErrors(['parked_domain' => $msg]);
            }
        }

        if ($oldDomain !== $domain) {
            $cpanelApi = new \Leazycms\Web\Services\CpanelApiService();
            if ($cpanelApi->isActive()) {
                $domainExistsInCpanel = $cpanelApi->checkDomainExists($domain);
                if ($domainExistsInCpanel) {
                    // Jika terdaftar pada tenants atau di custom domain plugin, maka tolak
                    if ($this->isDomainRegistered($domain, $tenant->id)) {
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json([
                                'message' => 'Domain baru sudah digunakan di server cPanel.',
                                'errors' => ['domain' => ['Domain baru sudah digunakan di server cPanel.']]
                            ], 422);
                        }
                        return back()->withInput()->withErrors(['domain' => 'Domain baru sudah digunakan di server cPanel.']);
                    }
                    // Jika tidak terdaftar pada tenants atau di custom domain plugin, maka abaikan
                }

                // Delete old domain
                $deleteOld = $cpanelApi->deleteAliasDomain($oldDomain);
                if (isset($deleteOld['error'])) {
                    if ($request->ajax() || $request->wantsJson()) {
                        return response()->json([
                            'message' => 'Gagal menghapus domain lama di cPanel: ' . $deleteOld['error'],
                            'errors' => ['domain' => ['Gagal menghapus domain lama di cPanel: ' . $deleteOld['error']]]
                        ], 422);
                    }
                    return back()->withInput()->withErrors(['domain' => 'Gagal menghapus domain lama di cPanel: ' . $deleteOld['error']]);
                }

                // Create new domain (hanya jika belum ada di cPanel)
                if (!$domainExistsInCpanel) {
                    $createDomain = $cpanelApi->createAliasDomain($domain);
                    if (isset($createDomain['error'])) {
                        if ($request->ajax() || $request->wantsJson()) {
                            return response()->json([
                                'message' => 'Gagal membuat domain baru di cPanel: ' . $createDomain['error'],
                                'errors' => ['domain' => ['Gagal membuat domain baru di cPanel: ' . $createDomain['error']]]
                            ], 422);
                        }
                        return back()->withInput()->withErrors(['domain' => 'Gagal membuat domain baru di cPanel: ' . $createDomain['error']]);
                    }
                }
            }
        }

        $theme = $request->theme;
        $oldTheme = $tenant->theme;

        $tenant->update([
            'name' => $request->name,
            'domain' => $domain,
            'status' => $isMainDomain ? $tenant->status : $request->status,
            'theme' => $theme ?: $oldTheme,
            'modules' => $request->modules,
            'plugins' => $request->plugins,
            'disk_space' => $request->disk_space,
            'custom_theme' => $request->custom_theme ? 1 : 0,
        ]);

        if ($request->custom_theme && $theme && !Str::endsWith($theme, '-' . $tenant->id)) {
            $sourcePath = resource_path('views/template/' . $theme);
            $targetThemeName = $theme . '-' . $tenant->id;
            $targetPath = resource_path('views/template/' . $targetThemeName);

            if (File::exists($sourcePath)) {
                if (!File::exists($targetPath)) {
                    File::copyDirectory($sourcePath, $targetPath);
                }
                $tenant->update(['theme' => $targetThemeName]);
                $theme = $targetThemeName; // Update local variable for option saving
            }
        }

        // Save theme to options table as 'template'
        DB::table('options')->updateOrInsert(
            ['name' => 'template', 'tenant_id' => $tenant->id],
            ['value' => $theme ?: $oldTheme, 'autoload' => 1]
        );

        // Update or Create Admin
        if (!$isMainDomain) {
            $userData = [
                'name' => $request->admin_name,
                'email' => $request->admin_email,
                'username' => $request->admin_username,
                'host' => $domain,
                'level' => 'admin',
                // Menyimpan formulir tidak membuka blokir
                'status' => $admin->status ?? 'active',
                'tenant_id' => $tenant->id,
                'slug' => str($request->admin_name)->slug(),
                'url' => 'author/' . str($request->admin_name)->slug(),
            ];

            if ($request->admin_password) {
                $userData['password'] = bcrypt($request->admin_password);
            }

            if ($admin) {
                $admin->forceFill($userData)->save();
                DB::table('users')->where('id', $admin->id)->update(['tenant_id' => $tenant->id]);
            } else {
                $userData['created_at'] = now();
                $userData['updated_at'] = now();
                DB::table('users')->insert($userData);
            }
        }

        // Jika domain berubah, update semua user dan file yang terkait dengan domain lama
        if ($oldDomain !== $domain) {
            User::where('host', $oldDomain)->update(['host' => $domain]);
            \Leazycms\FLC\Models\File::where('host', $oldDomain)->update(['host' => $domain]);
        }

        // Save Options
        $this->saveTenantOptions($tenant, $request);
        if ($demoMati) {
            // Pengunjung yang masih masuk dikeluarkan oleh DemoGuard; "ingat saya" mereka dibatalkan di sini
            DB::table('users')->where('tenant_id', $tenant->id)->update(['remember_token' => Str::random(60), 'active_session' => null]);
            DemoMode::bersihkan($tenant->id, true, DemoMode::BATAS_TENANT);
        }

        // Handle Custom Domain / Parked Domain jika berubah
        if ($oldParkedDomain !== $newParkedDomain) {
            $cpanelApi = new \Leazycms\Web\Services\CpanelApiService();
            if ($cpanelApi->isActive()) {
                // Hapus alias lama jika ada
                if (!empty($oldParkedDomain) && $oldParkedDomain !== $tenant->domain && $oldParkedDomain !== $domain) {
                    try {
                        $cpanelApi->deleteAliasDomain($oldParkedDomain);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Gagal hapus cPanel alias domain {$oldParkedDomain}: " . $e->getMessage());
                    }
                }

                // Tambahkan alias baru ke cPanel
                if (!empty($newParkedDomain)) {
                    $domainExistsInCpanel = $cpanelApi->checkDomainExists($newParkedDomain);
                    if ($domainExistsInCpanel) {
                        if ($this->isDomainRegistered($newParkedDomain, $tenant->id)) {
                            if ($request->ajax() || $request->wantsJson()) {
                                return response()->json([
                                    'message' => 'Custom domain sudah digunakan di server cPanel.',
                                    'errors' => ['parked_domain' => ['Custom domain sudah digunakan di server cPanel.']]
                                ], 422);
                            }
                            return back()->withInput()->withErrors(['parked_domain' => 'Custom domain sudah digunakan di server cPanel.']);
                        }
                    } else {
                        $createParked = $cpanelApi->createAliasDomain($newParkedDomain);
                        if (isset($createParked['error'])) {
                            \Illuminate\Support\Facades\Log::error("Gagal membuat alias cPanel untuk custom domain {$newParkedDomain}: " . $createParked['error']);
                        }
                    }
                }
            }

            if (!empty($newParkedDomain)) {
                DB::table('options')->updateOrInsert(
                    ['name' => 'parked_domain', 'tenant_id' => $tenant->id],
                    ['value' => $newParkedDomain, 'autoload' => 1]
                );
                DB::table('options')->updateOrInsert(
                    ['name' => 'parked_domain_status', 'tenant_id' => $tenant->id],
                    ['value' => 'verified', 'autoload' => 1]
                );
                DB::table('options')->updateOrInsert(
                    ['name' => 'parked_domain_verified_at', 'tenant_id' => $tenant->id],
                    ['value' => now()->toDateTimeString(), 'autoload' => 1]
                );
                if (!DB::table('options')->where('tenant_id', $tenant->id)->where('name', 'parked_domain_token')->exists()) {
                    DB::table('options')->insert([
                        'name' => 'parked_domain_token',
                        'tenant_id' => $tenant->id,
                        'value' => Str::random(64),
                        'autoload' => 0
                    ]);
                }
            } else {
                DB::table('options')->where('tenant_id', $tenant->id)->whereIn('name', [
                    'parked_domain',
                    'parked_domain_status',
                    'parked_domain_verified_at'
                ])->delete();
            }

            if (!empty($oldParkedDomain) && $oldParkedDomain !== $domain) {
                \Leazycms\FLC\Models\File::where('host', $oldParkedDomain)->update(['host' => $domain]);
            }

            Cache::forget("tenant:{$tenant->id}:parked_domain");
            if (!empty($oldParkedDomain)) {
                Cache::forget("tenant:{$oldParkedDomain}");
                Cache::forget("tenant:{$oldParkedDomain}:options");
            }
            if (!empty($newParkedDomain)) {
                Cache::forget("tenant:{$newParkedDomain}");
                Cache::forget("tenant:{$newParkedDomain}:options");
            }
        }

        $activeParkedDomain = !empty($newParkedDomain) ? $newParkedDomain : $oldParkedDomain;
        if (!empty($activeParkedDomain)) {
            Cache::forget("tenant:{$activeParkedDomain}");
            Cache::forget("tenant:{$activeParkedDomain}:options");
        }
        Cache::forget("tenant:{$tenant->id}:parked_domain");
        Cache::forget("tenant_domain_{$tenant->id}");

        Cache::forget("tenant:{$oldDomain}");
        Cache::forget("tenant:{$domain}");
        Cache::forget("tenant:{$tenant->domain}:options");
        if ($tenant->id == 1 || $tenant->domain == parse_url(config('app.url'), PHP_URL_HOST)) {
            $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
            Cache::forget("tenant:master:{$mainHost}:options");
            Cache::forget("tenant:master:options");
            Cache::forget("default:options");
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Tenant dan akun admin berhasil diupdate',
            ]);
        }

        return redirect(self::alamatTab($tenant))->with('success', 'Tenant dan akun admin berhasil diupdate');
    }

    public static function deleteOptionsDefault()
    {
        DB::table('options')
            ->whereNull('tenant_id')
            ->whereIn('name', [
                'site_title',
                'site_url',
                'logo',
                'favicon',
                'preview',
                'template',
                'site_meta_keyword',
                'site_description',
                'address',
                'phone',
                'email',
                'fax',
                'latitude',
                'longitude',
                'facebook',
                'youtube',
                'instagram',
                'jam_kerja',
                'google_analytics_code',
                'google_verification_code',
                'pwa_name',
                'pwa_short_name',
                'pwa_description',
                'pwa_background_color',
                'pwa_theme_color',
                'pwa_icon_512',
                'pwa_icon_180',
                'pwa_icon_32',
                'pwa_icon_16',
                'preload',
                'cache_web',
                'default_jquery',
                'top_button',
                'accessibility_widget',
                'max_image_width'
            ])
            ->delete();
    }
    private function periksaDemo(Request $request, bool $dimatikan = false): void
    {
        $request->validate(['options.demo_menit' => ['sometimes', Rule::in(DemoMode::MENIT)], 'options.akun_demo' => ['sometimes', 'in:0,1'], 'options.demo_tautan' => ['nullable', 'string', 'max:255', 'url:http,https']], [
            'options.demo_tautan.*' => 'Tautan harus berupa alamat lengkap yang diawali https://',
        ]);
        if ($request->input('options.akun_demo') === '1' && !DemoMode::siap()) {
            throw ValidationException::withMessages(['options.akun_demo' => 'Tabel data demo belum ada. Jalankan "php artisan migrate" dulu.']);
        }
        if ($dimatikan && !$request->filled('admin_password')) {
            throw ValidationException::withMessages(['admin_password' => 'Isi password baru untuk mematikan akun demo, karena password lamanya mungkin sudah diketahui orang lain.']);
        }
    }

    private function saveTenantOptions($tenant, $request)
    {

        if ($tenant->id == 1) {
            self::deleteOptionsDefault();
        }
        $options = $request->input('options', []);
        if ($tenant->domain === parse_url(config('app.url'), PHP_URL_HOST)) {
            // Batas unggahan website utama diatur di Setting
            unset($options['akun_demo'], $options['demo_menit'], $options['demo_tautan'], $options['max_upload_mb'], $options['page_cache']);
        } elseif (($options['akun_demo'] ?? null) === '1') {
            $options['allow_multi_login'] = '1';
        }
        if ($request->has('allow_multi_login') && !isset($options['allow_multi_login'])) {
            $options['allow_multi_login'] = $request->allow_multi_login ? "1" : "0";
        }
        if ($request->has('allow_edit_modules') && !isset($options['allow_edit_modules'])) {
            $options['allow_edit_modules'] = $request->allow_edit_modules ? "1" : "0";
        }
        foreach ($options as $name => $value) {
            if ($name == 'google_verification_code' && !empty($value)) {
                if (preg_match('/content=[\'"]([^\'"]+)[\'"]/i', $value, $matches)) {
                    $value = $matches[1];
                }
            }
            DB::table('options')->updateOrInsert(
                ['name' => $name, 'tenant_id' => $tenant->id],
                ['value' => is_string($value) ? strip_tags($value) : $value, 'autoload' => 1]
            );
            if ($tenant->id == 1) {
                DB::table('options')->updateOrInsert(
                    ['name' => $name, 'tenant_id' => null],
                    ['value' => is_string($value) ? strip_tags($value) : $value, 'autoload' => 1]
                );
            }
        }
    }

    /** Panel membuat backup tenant lebih dulu, kecuali admin memilih tanpa backup. */
    public function destroy(Request $request, Tenant $tenant, TenantRemover $penghapus)
    {
        if ($tenant->id == 1) {
            return response()->json(['message' => 'Website utama tidak bisa dihapus.'], 422);
        }
        try {
            return response()->json(['success' => $penghapus->hapus($tenant, $request->boolean('tanpa_backup'))]);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Tenant belum terhapus dan tidak ada data atau media yang diubah.'], 500);
        }
    }

    private function isDomainRegistered($domain, $excludeTenantId = null)
    {
        $domain = normalize_domain($domain);
        if (empty($domain)) {
            return false;
        }

        $tenantQuery = Tenant::where('domain', $domain);
        if ($excludeTenantId) {
            $tenantQuery->where('id', '!=', $excludeTenantId);
        }
        if ($tenantQuery->exists()) {
            return true;
        }

        $optionQuery = DB::table('options as o')
            ->where('o.value', $domain)
            ->where(function ($q) {
                $q->where('o.name', 'like', '%-domain')
                    ->orWhere('o.name', 'like', '%custom_domain%')
                    ->orWhere(function ($sub) {
                        $sub->where('o.name', 'parked_domain')
                            ->whereNotExists(function ($s) {
                                $s->select(DB::raw(1))
                                    ->from('options as s_opt')
                                    ->whereColumn('s_opt.tenant_id', 'o.tenant_id')
                                    ->where('s_opt.name', 'parked_domain_status')
                                    ->where('s_opt.value', 'released');
                            });
                    });
            });

        if ($excludeTenantId) {
            $optionQuery->where(function ($q) use ($excludeTenantId) {
                if ($excludeTenantId == 1) {
                    $q->whereNotNull('o.tenant_id');
                } else {
                    $q->where('o.tenant_id', '!=', $excludeTenantId)
                        ->orWhereNull('o.tenant_id');
                }
            });
        }

        return $optionQuery->exists();
    }

    private function getAvailablePlugins()
    {
        $availablePlugins = [];
        $pluginsPaths = glob(resource_path('plugins/*'), GLOB_ONLYDIR);
        if ($pluginsPaths) {
            foreach ($pluginsPaths as $path) {
                $availablePlugins[] = basename($path);
            }
        }
        return $availablePlugins;
    }

    public function cpanelApiConfigForm(Request $request)
    {
        $admin = $request->user();
        if (!\Illuminate\Support\Facades\Hash::check($request->password, $admin->password)) {
            return response()->json(['status' => 'error', 'message' => 'Password salah.']);
        }

        $host = config('modules.cpanel_api.host');
        $username = config('modules.cpanel_api.username');
        $token = config('modules.cpanel_api.api_token');
        $default_dir = config('modules.cpanel_api.default_directory');

        try {
            $host = $host ? \Illuminate\Support\Facades\Crypt::decryptString($host) : '';
            $username = $username ? \Illuminate\Support\Facades\Crypt::decryptString($username) : '';
            $token = $token ? \Illuminate\Support\Facades\Crypt::decryptString($token) : '';
        } catch (\Exception $e) {
            $host = '';
            $username = '';
            $token = '';
        }

        $html = '
        <form id="cpanelConfigForm" autocomplete="off">
            <input type="hidden" name="password" value="' . htmlspecialchars($request->password) . '">
            <div class="form-group mb-2">
                <label>cPanel Host (ex: https://cpanel.domain.com:2083)</label>
                <input type="url" name="host" class="form-control" value="' . htmlspecialchars($host) . '" autocomplete="off">
            </div>
            <div class="form-group mb-2">
                <label>cPanel Username</label>
                <input type="text" name="username" class="form-control" value="' . htmlspecialchars($username) . '" autocomplete="off">
            </div>
            <div class="form-group mb-2">
                <label>cPanel API Token</label>
                <input type="password" name="api_token" class="form-control" value="' . htmlspecialchars($token) . '" autocomplete="new-password">
            </div>
            <div class="form-group mb-2">
                <label>Default Directory</label>
                <input type="text" name="default_directory" class="form-control" value="' . htmlspecialchars($default_dir ?: 'public_html') . '" autocomplete="off">
            </div>
        </form>
        ';

        return response()->json(['status' => 'success', 'html' => $html]);
    }

    public function cpanelApiConfigSave(Request $request)
    {
        $admin = $request->user();
        if (!\Illuminate\Support\Facades\Hash::check($request->password, $admin->password)) {
            return response()->json(['status' => 'error', 'message' => 'Otorisasi gagal, password salah.']);
        }

        $request->validate([
            'host' => 'nullable|url',
            'username' => 'nullable|string',
            'api_token' => 'nullable|string',
            'default_directory' => 'nullable|string',
        ]);

        $envData = [
            'CPANEL_HOST' => $request->host ? '"' . \Illuminate\Support\Facades\Crypt::encryptString($request->host) . '"' : 'null',
            'CPANEL_USERNAME' => $request->username ? '"' . \Illuminate\Support\Facades\Crypt::encryptString($request->username) . '"' : 'null',
            'CPANEL_API_TOKEN' => $request->api_token ? '"' . \Illuminate\Support\Facades\Crypt::encryptString($request->api_token) . '"' : 'null',
            'CPANEL_DEFAULT_DIRECTORY' => $request->default_directory ? '"' . $request->default_directory . '"' : 'null',
        ];

        rewrite_env($envData);

        return response()->json(['status' => 'success', 'message' => 'Konfigurasi cPanel API berhasil disimpan!']);
    }

    public function brandConfigForm(Request $request)
    {
        $masterBrandName = Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->where('name', 'brand_name')->value('value') ?: 'WebProfile.ID';
        $masterBrandUrl = Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->where('name', 'brand_url')->value('value') ?: (config('app.url') ?: 'https://webprofile.id');
        $masterBrandLogo = Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->where('name', 'brand_logo')->value('value') ?: (Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->where('name', 'brand_icon')->value('value') ?: null);

        $logoPreviewHtml = '';
        if ($masterBrandLogo) {
            $logoUrl = str_contains($masterBrandLogo, '/') ? $masterBrandLogo : '/media/' . $masterBrandLogo;
            $logoPreviewHtml = '
            <div class="mb-2 p-2 bg-light rounded text-center" id="brandLogoPreviewWrapper" style="border: 1px dashed #ccc;">
                <img src="' . e($logoUrl) . '" alt="Brand Logo" style="max-height: 48px; max-width: 150px; object-fit: contain;">
                <div class="mt-1">
                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="removeBrandLogo()"><i class="fa fa-trash"></i> Hapus Logo</button>
                </div>
            </div>';
        }

        $html = '
        <form id="brandConfigForm" enctype="multipart/form-data">
            <input type="hidden" name="_token" value="' . csrf_token() . '">
            <input type="hidden" name="remove_logo" id="removeBrandLogoInput" value="0">
            <div class="form-group mb-2">
                <label class="font-weight-bold mb-1">Brand Name Master <span class="text-danger">*</span></label>
                <input type="text" name="brand_name" class="form-control form-control-sm" value="' . htmlspecialchars($masterBrandName) . '" placeholder="Contoh: WebProfile.ID" required>
                <small class="text-muted">Nama brand yang akan muncul pada watermark "Powered by : [Logo] [Brand Name]".</small>
            </div>
            <div class="form-group mb-2">
                <label class="font-weight-bold mb-1">Brand URL Master</label>
                <input type="url" name="brand_url" class="form-control form-control-sm" value="' . htmlspecialchars($masterBrandUrl) . '" placeholder="Contoh: https://webprofile.id">
                <small class="text-muted">URL tujuan saat watermark di footer diklik oleh pengunjung.</small>
            </div>
            <div class="form-group mb-2">
                <label class="font-weight-bold mb-1">Brand Logo / Icon Master</label>
                ' . $logoPreviewHtml . '
                <input value="' . e($masterBrandLogo) . '" type="text" name="brand_logo" id="brandLogoFileInput" class="form-control-file form-control-sm" placeholder="URL atau path gambar..." onchange="let v=this.value.trim(); if(v && !v.match(/\.(webp|ico|gif|png)$/i)){ alert(\'Format didukung hanya .webp, .ico, .gif, atau .png!\'); this.value=\'\'; }">
                <small class="text-muted">Format didukung: PNG, GIF, WEBP, ICO (Rasio 1:1 atau proporsional logo).</small>
            </div>
        </form>
        ';

        return response()->json(['status' => 'success', 'html' => $html]);
    }

    public function brandConfigSave(Request $request)
    {
        $request->validate([
            'brand_name' => 'required|string|max:100',
            'brand_url' => 'nullable|url',
        ]);

        $brandName = strip_tags($request->input('brand_name', 'WebProfile.ID'));
        $brandUrl = $request->input('brand_url') ? strip_tags($request->input('brand_url')) : config('app.url');

        // Update Brand Name & Brand URL
        Option::withoutGlobalScope('tenant')->updateOrInsert(
            ['name' => 'brand_name', 'tenant_id' => null],
            ['value' => $brandName, 'autoload' => 1]
        );
        Option::withoutGlobalScope('tenant')->updateOrInsert(
            ['name' => 'brand_url', 'tenant_id' => null],
            ['value' => $brandUrl, 'autoload' => 1]
        );

        // Handle Logo Removal
        if ($request->input('remove_logo') == '1') {
            Option::withoutGlobalScope('tenant')->whereNull('tenant_id')->whereIn('name', ['brand_logo', 'brand_icon'])->delete();
        } elseif ($request->filled('brand_logo') && is_string($request->input('brand_logo'))) {
            // Handle Media Library selection from upload_modal
            $rawVal = $request->input('brand_logo');
            $cleanVal = preg_replace('/^\/?media\//i', '', ltrim($rawVal, '/'));
            if ($cleanVal) {
                Option::withoutGlobalScope('tenant')->updateOrInsert(
                    ['name' => 'brand_logo', 'tenant_id' => null],
                    ['value' => $cleanVal, 'autoload' => 1]
                );

            }
        }

        // Forget cache
        $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
        Cache::forget("tenant:master:{$mainHost}:options");
        Cache::forget("tenant:master:options");
        Cache::forget("default:options");

        return response()->json([
            'status' => 'success',
            'message' => 'Konfigurasi Brand Master berhasil disimpan!',
        ]);
    }

    public function noticeConfigForm()
    {
        $noticeRaw = Option::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('name', 'master_tenant_notice')
            ->value('value');

        $notice = $noticeRaw ? (is_array($noticeRaw) ? $noticeRaw : json_decode($noticeRaw, true)) : [];
        if (!is_array($notice)) {
            $notice = [];
        }

        $defaultNotice = [
            'enabled' => 0,
            'title' => 'Imbauan Penting: Lakukan Backup Data Secara Rutin',
            'type' => 'warning',
            'icon' => 'fa-database',
            'content' => "<p>Yth. Administrator Website Tenant,</p>\n<p>Demi menjaga keamanan, integritas, dan kelangsungan data website Anda, kami mengimbau seluruh pengelola untuk <strong>melakukan backup data secara rutin</strong> (database dan berkas media penting) secara berkala.</p>\n<ul>\n    <li>Simpan salinan berkas cadangan di media penyimpanan yang aman (Google Drive / Komputer lokal).</li>\n    <li>Lakukan pemeriksaan rutin terhadap konten dan akun pengguna pada website Anda.</li>\n    <li>Hubungi Administrator Pusat jika mengalami kendala teknis atau pertanyaan lebih lanjut.</li>\n</ul>\n<p class=\"mb-0 text-muted small\"><i class=\"fa fa-info-circle\"></i> Terima kasih atas perhatian dan kerjasamanya.</p>",
            'action_btn_text' => '',
            'action_btn_url' => '',
            'action_btn_target' => '_blank',
            'close_btn_text' => 'Saya Mengerti',
            'frequency' => 'session',
            'target' => 'all',
            'target_tenants' => [],
        ];

        $notice = array_merge($defaultNotice, $notice);

        $tenants = Tenant::select('id', 'name', 'domain')->orderBy('name')->get();

        return response()->json([
            'status' => 'success',
            'notice' => $notice,
            'tenants' => $tenants,
        ]);
    }

    public function noticeConfigSave(Request $request)
    {
        $enabled = $request->boolean('enabled') ? 1 : 0;
        $title = strip_tags($request->input('title', 'Imbauan'));
        $type = in_array($request->input('type'), ['warning', 'info', 'danger', 'primary', 'success']) ? $request->input('type') : 'warning';
        $icon = strip_tags($request->input('icon', ''));
        $content = $request->input('content', '');
        $actionBtnText = strip_tags($request->input('action_btn_text', ''));
        $actionBtnUrl = filter_var($request->input('action_btn_url', ''), FILTER_SANITIZE_URL) ?: '';
        $actionBtnTarget = in_array($request->input('action_btn_target'), ['_blank', '_self']) ? $request->input('action_btn_target') : '_blank';
        $closeBtnText = strip_tags($request->input('close_btn_text', 'Saya Mengerti')) ?: 'Saya Mengerti';
        $frequency = in_array($request->input('frequency'), ['always', 'session', 'daily']) ? $request->input('frequency') : 'session';
        $target = in_array($request->input('target'), ['all', 'selected']) ? $request->input('target') : 'all';
        $targetTenants = is_array($request->input('target_tenants')) ? array_map('intval', $request->input('target_tenants')) : [];

        $data = [
            'enabled' => $enabled,
            'title' => $title,
            'type' => $type,
            'icon' => $icon,
            'content' => $content,
            'action_btn_text' => $actionBtnText,
            'action_btn_url' => $actionBtnUrl,
            'action_btn_target' => $actionBtnTarget,
            'close_btn_text' => $closeBtnText,
            'frequency' => $frequency,
            'target' => $target,
            'target_tenants' => $targetTenants,
            'updated_at' => time(),
        ];

        Option::withoutGlobalScope('tenant')->updateOrInsert(
            ['name' => 'master_tenant_notice', 'tenant_id' => null],
            ['value' => json_encode($data), 'autoload' => 1]
        );

        $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
        Cache::forget("tenant:master:{$mainHost}:options");
        Cache::forget("tenant:master:options");
        Cache::forget("tenant:master:notice");
        Cache::forget("default:options");

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan popup pengumuman tenant berhasil disimpan!'
        ]);
    }
}

