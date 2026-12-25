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
use Leazycms\Web\Models\Option;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\Theme;
use Leazycms\Web\Models\User;
use Leazycms\Web\Support\SiteCategory;
use Yajra\DataTables\DataTables;

class TenantController extends Controller implements HasMiddleware
{
    private const NO_CATEGORY = 'Tanpa Kategori';



    public function loginToTenant(Tenant $tenant)
    {

        $admin = User::where('host', $tenant->domain)->where('level', 'admin')->first();
        if (!$admin) {
            return back()->with('danger', 'Admin tenant tidak ditemukan.');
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

    public function index()
    {
        $stats = \Illuminate\Support\Facades\DB::table('tenants')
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

        return view('cms::backend.tenants.index', compact('stats'));
    }

    public function datatable(Request $request)
    {
        $data = Tenant::query()->with(['themeSelected', 'admin', 'options'])->latest();
        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('theme', function ($row) {
                if ($row->custom_theme) {
                    $customName = Str::upper(str_replace('-' . $row->id, '', $row->theme ?: ($row->options->where('name', 'template')->first()?->value ?? '')));
                    return '<span class="text-primary">' . ($customName ?: '-') . ' (Custom)</span>';
                }

                $theme = $row->themeSelected?->path ?: ($row->options->where('name', 'template')->first()?->value ?: $row->theme);

                return !empty($theme) ? Str::upper($theme) : '-';
            })
            ->addColumn('admin', function ($row) {
                return $row->admin?->name ?? '-';
            })
            ->addColumn('name', function ($row) {
                $name = $row->name ?: '-';
                $html = '<div class="font-weight-bold text-dark">' . e($name) . '</div>';
                if ($row->created_at) {
                    $createdAt = \Carbon\Carbon::parse($row->created_at);
                    $fullDetail = $createdAt->translatedFormat('l, d F Y H:i:s');
                    $dateStr = $createdAt->translatedFormat('d M Y, H:i');
                    $diff = $createdAt->diffForHumans();
                    $html .= '<div class="text-muted" style="font-size: 11px;" title="Waktu Dibuat: ' . e($fullDetail) . '">';
                    $html .= '<i class="fa fa-clock-o text-secondary mr-1"></i>' . $dateStr . ' <span class="text-secondary">(' . $diff . ')</span>';
                    $html .= '</div>';
                }
                return $html;
            })
            ->filterColumn('name', function ($query, $keyword) {
                $query->where('name', 'like', "%{$keyword}%");
            })
            ->addColumn('category', function ($row) {
                $category = SiteCategory::current($row->options->where('name', 'category')->first()?->value);
                return $category !== '' ? '<span class="badge badge-info">' . e($category) . '</span>' : '-';
            })
            ->filterColumn('category', function ($query, $keyword) {
                if (Str::lower($keyword) === Str::lower(self::NO_CATEGORY)) {
                    return $query->whereDoesntHave('options', fn ($q) => $q->where('name', 'category')->where('value', '!=', ''));
                }
                $query->whereHas('options', function ($q) use ($keyword) {
                    $q->where('name', 'category')->where(fn ($value) => $value
                        ->whereIn('value', SiteCategory::storedNamesMatching($keyword))
                        ->orWhere('value', 'like', "%{$keyword}%"));
                });
            })
            ->filterColumn('theme', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('theme', 'like', "%{$keyword}%")
                        ->orWhereHas('options', function ($opt) use ($keyword) {
                            $opt->where('name', 'template')->where('value', 'like', "%{$keyword}%");
                        });
                });
            })
            ->addColumn('action', function ($row) {
                $btn = '<div class="btn-group">';
                $btn .= '<a wire:navigate target="_blank" href="http://' . $row->domain . '" class="btn btn-info btn-sm" title="Kunjungi Website"><i class="fa fa-globe"></i></a>';
                $btn .= $row->id !== 1 ? '<a target="_blank" href="' . route('tenant.login', $row->id) . '" class="btn btn-primary btn-sm " title="Auto Login ke Admin"> <i class="fa fa-sign-in"></i> </a>' : '';
                $btn .= '<a wire:navigate href="' . route('tenant.edit', $row->id) . '" class="btn btn-warning btn-sm" title="Edit Tenant"><i class="fa fa-edit"></i></a>';
                $btn .= $row->id !== 1 ? '<button  onclick="deleteAlert(\'' . route('tenant.destroy', $row->id) . '\')" class="btn btn-danger btn-sm " title="Hapus Tenant"><i class="fa fa-trash"></i></button>' : '';
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('status', function ($row) {
                $badges = [
                    'active' => '<span class="badge badge-success">Aktif</span>',
                    'inactive' => '<span class="badge badge-danger">Nonaktif</span>',
                    'suspended' => '<span class="badge badge-warning">Suspended</span>',
                    'maintenance' => '<span class="badge badge-danger">Maintenance</span>',
                ];

                return $badges[$row->status] ?? '-';
            })
            ->addColumn('resource', function ($row) {
                $tenantHosts = [$row->domain];
                if (class_exists(\Leazycms\Web\Models\Option::class)) {
                    $parkedDomain = \Illuminate\Support\Facades\Cache::rememberForever("tenant:{$row->id}:parked_domain", function () use ($row) {
                        return \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                            ->where('tenant_id', $row->id)
                            ->where('name', 'parked_domain')
                            ->value('value');
                    });
                    if (!empty($parkedDomain)) {
                        $tenantHosts[] = $parkedDomain;
                    }
                }

                $fileStats = \Leazycms\FLC\Models\File::whereIn('host', array_values(array_unique($tenantHosts)))
                    ->selectRaw('COUNT(id) as total_files, SUM(file_size) as total_size')
                    ->first();
                $totalSize = $fileStats->total_size ?? 0;
                $fileCount = $fileStats->total_files ?? 0;

                $formattedSize = '0 B';
                if ($totalSize > 0) {
                    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
                    $power = floor(log($totalSize, 1024));
                    $formattedSize = number_format($totalSize / pow(1024, $power), 2, '.', ',') . ' ' . $units[$power];
                }

                $html = '<div style="font-size:12px; min-width:120px;">';
                $html .= '<span class="badge badge-info mb-1"><i class="fa fa-hdd-o"></i> ' . $formattedSize . '</span> ';
                $html .= '<span class="badge badge-secondary mb-1"><i class="fa fa-file-o"></i> ' . number_format($fileCount) . ' file</span>';

                $limitMB = $row->disk_space;
                if ($limitMB > 0) {
                    $limitBytes = $limitMB * 1024 * 1024;
                    $percentage = round(($totalSize / $limitBytes) * 100, 1);
                    // Cap percentage at 100 for the progress bar width, but show actual if over 100%
                    $barWidth = min(100, $percentage);
                    $color = $percentage > 90 ? 'danger' : ($percentage > 75 ? 'warning' : 'success');

                    $html .= '<div class="progress mt-1" style="height: 6px; border-radius: 3px;">';
                    $html .= '<div class="progress-bar bg-' . $color . '" role="progressbar" style="width: ' . $barWidth . '%;"></div>';
                    $html .= '</div>';
                    $html .= '<small class="text-muted d-block mt-1">' . $percentage . '% of ' . $limitMB . ' MB</small>';
                }

                $html .= '</div>';

                return $html;
            })
            ->editColumn('domain', function ($row) {
                $html = '<div><a href="http://' . $row->domain . '" target="_blank" class="font-weight-bold text-dark">' . $row->domain . '</a></div>';
                $parked = $row->options->where('name', 'parked_domain')->first()?->value;
                if ($parked) {
                    $status = $row->options->where('name', 'parked_domain_status')->first()?->value ?? 'verified';
                    $badgeClass = $status === 'verified' ? 'badge-success' : ($status === 'pending' ? 'badge-warning' : 'badge-secondary');
                    $html .= '<div class="mt-1"><a href="http://' . $parked . '" target="_blank" class="text-primary small" style="text-decoration:none;"><i class="fa fa-globe"></i> ' . $parked . '</a> <span class="badge ' . $badgeClass . '" style="font-size:10px;">' . ucfirst($status) . '</span></div>';
                }
                return $html;
            })
            ->rawColumns(['action', 'status', 'theme', 'resource', 'category', 'domain', 'name'])
            ->toJson();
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
            'admin_password' => 'required|string|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/',
        ], [
            'admin_password.regex' => 'Password admin harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.',
        ]);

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

        return to_route('tenant.index')->with('success', 'Tenant dan akun admin berhasil ditambah');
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
        ];

        if (!$isMainDomain) {
            $rules['status'] = 'required|in:active,inactive,suspended,maintenance';
            $rules['admin_name'] = 'required|string|max:100';
            $rules['admin_email'] = ['required', 'email', Rule::unique('users', 'email')->ignore($admin?->id)];
            $rules['admin_username'] = ['required', 'string', 'min:5', Rule::unique('users', 'username')->ignore($admin?->id)];
            $rules['admin_password'] = 'nullable|string|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/';
        }

        $request->validate($rules, [
            'admin_password.regex' => 'Password admin harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.',
        ]);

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
                'status' => 'active',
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

        return to_route('tenant.index')->with('success', 'Tenant dan akun admin berhasil diupdate');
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
    private function saveTenantOptions($tenant, $request)
    {

        if ($tenant->id == 1) {
            self::deleteOptionsDefault();
        }
        $options = $request->input('options', []);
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

    public function destroy(Tenant $tenant)
    {
        if ($tenant->id == 1) {
            return response()->json(['success' => 'Tenant utama tidak dapat dihapus']);
        }
        $domain = $tenant->domain;
        $tenantId = $tenant->id;

        $parkedDomain = null;
        if (class_exists(\Leazycms\Web\Models\Option::class)) {
            $parkedDomain = \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                ->where('tenant_id', $tenantId)
                ->where('name', 'parked_domain')
                ->value('value');
        }

        // Hapus fisik dan database seluruh file milik tenant
        $tenantFiles = \Leazycms\FLC\Models\File::whereIn('host', array_values(array_filter([$domain, $parkedDomain])))->get();
        foreach ($tenantFiles as $f) {
            $f->deleteFile();
        }

        query()->where('tenant_id', $tenantId)->forceDelete();
        Cache::forget("tenant:{$domain}");
        Cache::forget("tenant:{$tenantId}:options");
        if (!empty($parkedDomain)) {
            Cache::forget("tenant:{$parkedDomain}");
            Cache::forget("tenant:{$parkedDomain}:options");
        }
        $tenant->delete();
        return response()->json(['success' => 'Tenant berhasil dihapus']);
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
            $logoUrl = $masterBrandLogo;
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
                <input value="' . $logoUrl . '" type="text" name="brand_logo" id="brandLogoFileInput" class="form-control-file form-control-sm" placeholder="URL atau path gambar..." onchange="let v=this.value.trim(); if(v && !v.match(/\.(webp|ico|gif|png)$/i)){ alert(\'Format didukung hanya .webp, .ico, .gif, atau .png!\'); this.value=\'\'; }">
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

    public function adsConfigForm()
    {
        $adsJson = Option::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('name', 'master_ads')
            ->value('value');

        $adsList = $adsJson ? json_decode($adsJson, true) : [];
        if (!is_array($adsList)) {
            $adsList = [];
        }

        $paragraphPos = (int) (Option::withoutGlobalScope('tenant')
            ->whereNull('tenant_id')
            ->where('name', 'master_ad_paragraph')
            ->value('value') ?? 2);

        return response()->json([
            'status' => 'success',
            'ads' => $adsList,
            'paragraph' => $paragraphPos
        ]);
    }

    public function adsConfigSave(Request $request)
    {
        $ads = $request->input('ads', []);
        $cleanAds = [];

        if (is_array($ads)) {
            foreach ($ads as $ad) {
                if (!empty($ad['image'])) {
                    $cleanAds[] = [
                        'title' => strip_tags($ad['title'] ?? ''),
                        'link' => filter_var($ad['link'] ?? '', FILTER_SANITIZE_URL) ?: '#',
                        'image' => strip_tags($ad['image'] ?? ''),
                        'category' => in_array($ad['category'] ?? '', ['in_article', 'in_feed', 'widget_calendar', 'all']) ? $ad['category'] : 'in_article',
                        'status' => isset($ad['status']) && in_array($ad['status'], [1, '1', true, 'true', 'on', 'active'], true) ? 1 : 0,
                    ];
                }
            }
        }

        // Simpan list iklan ke options induk (tenant_id = null)
        Option::withoutGlobalScope('tenant')->updateOrInsert(
            ['name' => 'master_ads', 'tenant_id' => null],
            ['value' => json_encode($cleanAds), 'autoload' => 1]
        );

        // Simpan posisi target paragraf
        $paragraphPos = (int) $request->input('paragraph', 2);
        Option::withoutGlobalScope('tenant')->updateOrInsert(
            ['name' => 'master_ad_paragraph', 'tenant_id' => null],
            ['value' => $paragraphPos, 'autoload' => 1]
        );

        // Flush cache opsi
        $mainHost = parse_url(config('app.url'), PHP_URL_HOST);
        Cache::forget("tenant:master:{$mainHost}:options");
        Cache::forget("tenant:master:options");
        Cache::forget("default:options");

        return response()->json([
            'status' => 'success',
            'message' => 'Daftar Iklan Induk berhasil disimpan!'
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

