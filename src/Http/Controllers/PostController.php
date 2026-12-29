<?php
namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\BannerPosition;
use Leazycms\Web\Support\MenuPosition;
use Leazycms\Web\Models\User;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use Leazycms\Web\Services\DummyGenerator;

use Yajra\DataTables\Facades\DataTables;

class PostController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            new Middleware('auth')
        ];
    }
    public function index(Request $request)
    {
        $request->user()->hasRole(get_post_type(), __FUNCTION__);
        $module = current_module();
        if ($module->name === 'menu') {
            return $this->daftarMenu($request, $module);
        }
        if ($module->name === 'banner') {
            return $this->daftarBanner($request, $module);
        }

        return view('cms::backend.posts.index', compact('module'));
    }

    /** Di website utama data tenant tidak dibatasi otomatis, jadi dipilih per website. */
    private function pilihWebsite(Request $request, $semua): array
    {
        if (!config('modules.multisite_enabled') || !is_main_domain() || !app()->has('tenant')) {
            return [collect(), null];
        }
        $utama = (int) tenant()->id;
        $websites = Tenant::whereIn('id', (clone $semua)->withTrashed()->select('tenant_id'))->orWhere('id', $utama)
            ->orderByRaw('id = ? desc', [$utama])->orderBy('domain')->get(['id', 'name', 'domain']);
        $website = (int) $request->input('website', $utama);
        $website = $websites->contains('id', $website) ? $website : $utama;
        $semua->where(fn($q) => $q->where('tenant_id', $website)->when($website === $utama, fn($q) => $q->orWhereNull('tenant_id')));

        return [$websites, $website];
    }

    /** Banner dikelompokkan menurut tempat tampilnya, dengan urutan yang sama seperti di website. */
    private function daftarBanner(Request $request, $module)
    {
        $user = $request->user();
        $hanyaMiliknya = !$user->isAdmin() && $user->hasRole('banner', 'admin', true);
        $semua = Post::query()->whereType('banner')->when($hanyaMiliknya, fn($q) => $q->whereBelongsTo($user));
        [$websites, $website] = $this->pilihWebsite($request, $semua);

        $semuaBanner = $semua->withTrashed()->with('category:id,name,slug')->orderBy('sort')->orderBy('id')->get()
            // Formulir baru yang ditinggalkan kosong tidak perlu terlihat
            ->reject(fn($b) => $b->status !== 'publish' && blank($b->title) && blank($b->media));
        [$sampah, $banner] = $semuaBanner->partition(fn($b) => $b->trashed());
        $milik = $banner->toBase()->groupBy(fn($b) => BannerPosition::milik($b));
        $diTemplate = BannerPosition::template($website);

        $kelompok = collect($diTemplate)->map(fn($info, $p) => (object) [
            'posisi' => (string) $p, 'label' => BannerPosition::label((string) $p), 'dipakai' => true, 'jumlah' => $info['jumlah'],
            'keterangan' => BannerPosition::keterangan((string) $p, $info), 'isi' => $milik->get($p, collect()),
        ])->values()->concat($milik->except(array_keys($diTemplate))->map(fn($isi, $p) => (object) [
            'posisi' => (string) $p, 'label' => $p === '' ? 'Belum punya posisi' : BannerPosition::label((string) $p), 'dipakai' => false, 'jumlah' => null,
            'keterangan' => '', 'isi' => $isi,
        ])->values());

        return view('cms::backend.posts.banner', [
            'module' => $module,
            'kelompok' => $kelompok,
            'ada' => $banner->isNotEmpty(),
            'sampah' => $sampah->values(),
            'websites' => $websites,
            'website' => $website,
            'bolehUrut' => !$hanyaMiliknya,
            'boleh' => collect(['create', 'update', 'delete'])->mapWithKeys(fn($a) => [$a => $user->isAdmin() || !$user->hasRole('banner', $a, true)]),
        ]);
    }

    /** Menu bukan konten biasa: ditampilkan sebagai kartu berisi susunan tautannya, bukan tabel. */
    private function daftarMenu(Request $request, $module)
    {
        $user = $request->user();
        $semua = Post::query()->whereType('menu')
            ->when(!$user->isAdmin() && $user->hasRole('menu', 'admin', true), fn($q) => $q->whereBelongsTo($user));

        [$websites, $website] = $this->pilihWebsite($request, $semua);

        $menus = $semua->withTrashed()->with(['category:id,name', 'user:id,name'])->orderBy('title')->get()->map(function ($m) {
            $isi = collect(is_string($m->data_loop) ? json_decode($m->data_loop, true) : $m->data_loop)
                ->map(fn($i) => (array) $i)->filter(fn($i) => isset($i['menu_id']))->values();

            return (object) [
                'id' => $m->id,
                'judul' => trim((string) $m->title),
                'posisi' => MenuPosition::milik($m),
                'terbit' => $m->status === 'publish',
                'dibuang' => $m->trashed(),
                'diubah' => $m->updated_at,
                'penulis' => $m->user?->name,
                'jumlah' => $isi->count(),
                'tautan' => $isi->groupBy(fn($i) => (string) ($i['menu_parent'] ?? '0')),
            ];
        });
        [$sampah, $menus] = $menus->partition('dibuang');

        return view('cms::backend.posts.menu', [
            'module' => $module,
            'menus' => $menus->sortByDesc('terbit')->values(),
            'sampah' => $sampah->values(),
            'websites' => $websites,
            'website' => $website,
            'kembar' => $menus->where('terbit', true)->countBy('posisi')->filter(fn($n) => $n > 1)->keys(),
            'boleh' => collect(['create', 'update', 'delete'])->mapWithKeys(fn($a) => [$a => $user->isAdmin() || !$user->hasRole('menu', $a, true)]),
        ]);
    }

    public function printPosts(Request $request)
    {
        $type = $request->type ?: get_post_type();
        $module = get_module($type);
        if (!$module) {
            abort(404, 'Modul tidak ditemukan.');
        }

        $user = $request->user();
        // hasRole(..., true) mengembalikan true bila TIDAK berhak
        abort_if($user->hasRole($module->name, 'index', true), 403, 'Akses terbatas');
        $canSeeAll = $user->isAdmin() || !$user->hasRole($module->name, 'admin', true);

        $query = Post::query()->whereType($module->name)
            ->withTenant()
            ->when(!$canSeeAll, fn($q) => $q->whereBelongsTo($user));

        if ($status = $request->status) {
            if ($status === 'sampah') {
                $query->onlyTrashed();
            } elseif ($status === 'disematkan') {
                $query->where(fn($q) => $q->where('pinned', 'Y')->orWhere('pinned', 1));
            } else {
                $query->where('status', $status);
            }
        } else {
            $query->whereNull('deleted_at');
        }

        if ($category_id = $request->category_id) {
            $query->where('category_id', $category_id);
        }

        if ($parent_id = $request->parent_id) {
            $query->where('parent_id', $parent_id);
        }

        if ($tenant = $request->tenant_id ?? $request->tenant) {
            if ($tenant === 'main') {
                $query->whereNull('tenant_id');
            } elseif (is_numeric($tenant)) {
                $query->where('tenant_id', $tenant);
            } else {
                $query->whereHas('tenant', function ($q) use ($tenant) {
                    $q->where('domain', $tenant);
                });
            }
        }

        if ($request->from_date && $request->to_date) {
            $from = $request->from_date;
            $to = $request->to_date;
            if (strtotime($from) <= strtotime($to)) {
                $query->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
            } else {
                $query->whereDate('created_at', $from);
            }
        } elseif ($request->from_date) {
            $query->whereDate('created_at', '>=', $request->from_date);
        } elseif ($request->to_date) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->tag_id) {
            $query->whereHas('tags', function ($q) use ($request) {
                $q->where('tags.id', $request->tag_id);
            });
        }

        if ($search = ($request->search ?? $request->q ?? $request->keyword)) {
            $query->where(function ($q) use ($search, $module) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('data_field', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhere('keyword', 'like', '%' . $search . '%');
                if ($module->form->category) {
                    $q->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', '%' . $search . '%');
                    });
                }
                if ($module->form->post_parent) {
                    $q->orWhereHas('parent', function ($q) use ($search) {
                        $q->where('title', 'like', '%' . $search . '%');
                    });
                }
            });
        }

        if ($module->web->sortable ?? false) {
            $query->orderBy('sort', 'ASC')->orderBy('id', 'DESC');
        } else {
            $query->orderBy('id', 'DESC');
        }

        $posts = $query->with('category', 'user', 'tags', 'parent')->get();

        // Ambil daftar custom columns dari modul
        $rawCustom = $module->datatable->custom_column ?? $module->form->custom_column ?? [];
        if ($rawCustom && !is_array($rawCustom)) {
            $customColumns = [$rawCustom];
        } elseif (is_array($rawCustom)) {
            $customColumns = $rawCustom;
        } else {
            $customColumns = [];
        }

        $filters = [
            'status' => $request->status,
            'category_id' => $request->category_id,
            'search' => $search,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'user_id' => $request->user_id,
        ];

        $html = View::make('cms::backend.posts.print', [
            'posts' => $posts,
            'module' => $module,
            'customColumns' => $customColumns,
            'filters' => $filters,
        ])->render();

        $pdf = PDF::loadHTML($this->embedLocalImages($html))
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4', 'landscape');

        return $pdf->download('rekap-' . Str::slug($module->title ?? $module->name) . '-' . date('Ymd-His') . '.pdf');
    }

    /**
     * Pembuat PDF mengambil gambar lewat HTTP tanpa sesi login, jadi foto privat kiriman form publik akan kosong.
     * Sisipkan isi gambar langsung, hanya bila petugas yang mencetak memang boleh membukanya.
     */
    private function embedLocalImages(string $html): string
    {
        $pattern = '/(<img\b[^>]*\bsrc=")([^"]*\/media\/([^"\/?]+)[^"]*)(")/i';
        if (!preg_match_all($pattern, $html, $matches)) {
            return $html;
        }
        $files = File::whereIn('file_name', array_unique($matches[3]))
            ->where(fn($q) => $q->whereNull('file_auth')->orWhereIn('file_auth', [0, Auth::id()]))
            ->whereNull('encrypt_key')
            ->where('file_type', 'like', 'image/%')
            ->get()->groupBy('file_name')
            // Nama yang sama bisa dipakai beberapa situs, jadi utamakan berkas situs yang sedang dibuka
            ->map(fn($group) => $group->count() === 1 ? $group->first() : $group->firstWhere('host', request()->getHost()));

        return preg_replace_callback($pattern, function ($m) use ($files) {
            $file = $files->get($m[3]);
            $content = $file ? Storage::disk($file->disk)->get($file->file_path) : null;

            // Alamat relatif tidak dikenali pembuat PDF, jadi sisanya ditulis lengkap
            return $m[1] . ($content ? 'data:' . $file->file_type . ';base64,' . base64_encode($content) : url($m[2])) . $m[4];
        }, $html);
    }

    /**
     * Cetakan memuat seluruh isian, jadi haknya sama dengan membuka data itu di panel.
     */
    private function canPrintDetail(User $user, string $module): bool
    {
        // hasRole(..., true) mengembalikan true bila TIDAK berhak
        return !$user->hasRole($module, 'show', true) || !$user->hasRole($module, 'update', true);
    }

    public function printDetail(Request $request, $id)
    {
        $post = Post::with('category', 'user', 'tags', 'parent')->withTenant()->findOrFail($id);
        $module = get_module($post->type);
        if (!$module) {
            abort(404, 'Modul tidak ditemukan.');
        }

        $user = $request->user();
        abort_unless($this->canPrintDetail($user, $module->name), 403, 'Akses terbatas');
        // Tanpa hak 'admin' di modul ini, petugas hanya boleh mencetak datanya sendiri
        $canSeeAll = $user->isAdmin() || !$user->hasRole($module->name, 'admin', true);
        abort_if(!$canSeeAll && $post->user_id != $user->id, 403, 'Akses terbatas');

        $theme = template(); // contoh: 'theme-ma-alhuda'
        $printLayout = $module->datatable->print_layout
            ?? $module->form->print_layout
            ?? null;

        $viewData = [
            'post' => $post,
            'module' => $module,
            'data' => $post->data_field ?? [],
            'title' => $post->title,
        ];

        $html = null;

        // 1. Jika print_layout ditentukan pada konfigurasi modul (misal: 'namamodule.print')
        if ($printLayout) {
            $layoutClean = trim($printLayout, '/.');
            $candidates = [
                resource_path("views/template/{$theme}/{$layoutClean}.blade.php"),
                resource_path("views/template/{$theme}/" . str_replace('.', '/', $layoutClean) . ".blade.php"),
                resource_path("views/template/{$theme}/" . str_replace('/', '.', $layoutClean) . ".blade.php"),
            ];

            foreach ($candidates as $filePath) {
                if (\Illuminate\Support\Facades\File::exists($filePath)) {
                    $html = View::file($filePath, $viewData)->render();
                    break;
                }
            }

            if (!$html) {
                $bladeView = 'template.' . $theme . '.' . str_replace('/', '.', $layoutClean);
                if (View::exists($bladeView)) {
                    $html = View::make($bladeView, $viewData)->render();
                }
            }
        }

        // 2. Jika belum ketemu, cari konvensi template di folder tema: template/{theme}/{namamodule}.print.blade.php
        if (!$html) {
            $moduleCandidates = [
                resource_path("views/template/{$theme}/{$module->name}.print.blade.php"),
                resource_path("views/template/{$theme}/{$module->name}/print.blade.php"),
                resource_path("views/template/{$theme}/{$module->name}-print.blade.php"),
            ];

            foreach ($moduleCandidates as $filePath) {
                if (\Illuminate\Support\Facades\File::exists($filePath)) {
                    $html = View::file($filePath, $viewData)->render();
                    break;
                }
            }

            if (!$html && View::exists("template.{$theme}.{$module->name}.print")) {
                $html = View::make("template.{$theme}.{$module->name}.print", $viewData)->render();
            }
        }

        // 3. Fallback: Template default detail print bawaan sistem
        if (!$html) {
            $html = View::make('cms::backend.posts.print-detail', $viewData)->render();
        }

        $pdf = PDF::loadHTML($this->embedLocalImages($html))
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isFontSubsettingEnabled', true)
            ->setPaper('a4', 'portrait');

        $docTitle = !empty($post->data_field['no_pendaftaran'])
            ? $post->data_field['no_pendaftaran']
            : ($post->title ?? 'detail-' . $post->id);

        return $pdf->download('cetak-' . Str::slug($docTitle) . '.pdf');
    }

    public function filterOptions(Request $request)
    {
        $type = $request->type ?: get_post_type();
        $tenantId = $request->tenant_id;

        if (!$tenantId) {
            return response()->json([
                'status' => false,
                'message' => 'Tenant ID required'
            ], 400);
        }

        // 1. Status Counts
        $statusQuery = Post::whereType($type);
        if ($tenantId === 'main') {
            $statusQuery->whereNull('tenant_id');
        } elseif (is_numeric($tenantId)) {
            $statusQuery->where('tenant_id', $tenantId);
        } else {
            $statusQuery->whereHas('tenant', fn($q) => $q->where('domain', $tenantId));
        }

        $counts = (clone $statusQuery)->withTrashed()
            ->selectRaw("
                SUM(deleted_at IS NULL AND status = 'publish') as publish,
                SUM(deleted_at IS NULL AND status = 'draft') as draft,
                SUM(deleted_at IS NOT NULL) as trash,
                SUM(deleted_at IS NULL AND (pinned = 'Y' OR pinned = '1')) as disematkan
            ")->first();

        $statuses = [
            'publish' => (int) ($counts->publish ?? 0),
            'disematkan' => (int) ($counts->disematkan ?? 0),
            'draft' => (int) ($counts->draft ?? 0),
            'sampah' => (int) ($counts->trash ?? 0),
        ];

        // Filter closure for related models
        $tenantFilter = function ($q) use ($tenantId, $type) {
            $q->onType($type);
            if ($tenantId === 'main') {
                $q->whereNull('tenant_id');
            } elseif (is_numeric($tenantId)) {
                $q->where('tenant_id', $tenantId);
            } else {
                $q->whereHas('tenant', fn($t) => $t->where('domain', $tenantId));
            }
        };

        // 2. Categories
        $categories = Category::onType($type)
            ->where(function ($q) use ($tenantId, $tenantFilter) {
                if ($tenantId === 'main') {
                    $q->whereNull('tenant_id')->orWhereHas('posts', $tenantFilter);
                } elseif (is_numeric($tenantId)) {
                    $q->where('tenant_id', $tenantId)->orWhereHas('posts', $tenantFilter);
                } else {
                    $q->whereHas('tenant', fn($t) => $t->where('domain', $tenantId))->orWhereHas('posts', $tenantFilter);
                }
            })
            ->withCount(['posts' => $tenantFilter])
            ->orderBy('sort', 'ASC')
            ->orderBy('name', 'ASC')
            ->get(['id', 'name'])
            ->toArray();

        // 3. Tags
        $tags = Tag::whereHas('posts', $tenantFilter)
            ->withCount(['posts' => $tenantFilter])
            ->orderBy('name', 'ASC')
            ->get(['id', 'name'])
            ->toArray();

        // 4. Parents
        $parents = [];
        $module = get_module($type);
        if ($parentConfig = $module?->form?->post_parent ?? null) {
            $parentType = $parentConfig[1] ?? null;
            if ($parentType) {
                $parentQuery = Post::with('parent.parent.parent')
                    ->onType($parentType)
                    ->published()
                    ->select('title', 'id', 'parent_id', 'category_id');

                if ($tenantId === 'main') {
                    $parentQuery->whereNull('tenant_id');
                } elseif (is_numeric($tenantId)) {
                    $parentQuery->where('tenant_id', $tenantId);
                } else {
                    $parentQuery->whereHas('tenant', fn($t) => $t->where('domain', $tenantId));
                }

                if (isset($parentConfig[2])) {
                    $parentQuery->whereHas('category', function ($q) use ($parentConfig) {
                        $q->whereSlug($parentConfig[2]);
                    });
                }

                $parents = $parentQuery->get()->map(function ($row) {
                    $title = $row->title;
                    if ($row->parent) {
                        $title .= ' - ' . $row->parent->title . ($row->parent->parent ? ' - ' . $row->parent->parent->title : '');
                    }
                    return [
                        'id' => $row->id,
                        'title' => $title
                    ];
                })->toArray();
            }
        }

        // 5. Authors / Users
        $authors = User::whereHas('posts', $tenantFilter)
            ->withCount(['posts' => $tenantFilter])
            ->orderBy('name', 'ASC')
            ->get(['id', 'name'])
            ->toArray();

        return response()->json([
            'status' => true,
            'statuses' => $statuses,
            'categories' => $categories,
            'tags' => $tags,
            'parents' => $parents,
            'authors' => $authors
        ]);
    }

    public function uploadFileSummernote(Request $request)
    {
        $post = Post::findOrFail($request->post);
        if (!($file = $request->file('file'))) {
            return response()->json(['status' => 'error', 'message' => 'Tidak ada berkas yang dipilih.'], 400);
        }
        if ($penuh = \Leazycms\Web\Support\MediaQuota::reject((int) $file->getSize())) {
            return response()->json(['status' => 'error', 'message' => $penuh], 422);
        }
        $result = $post->addFile([
            'file' => $file,
            'purpose' => 'file from summernote',
            'child_id' => Str::random(6),
            'mime_type' => explode(",", allow_mime())
        ]);
        return response()->json(['status' => 'success', 'url' => $result, 'name' => str($request->file('file')->getClientOriginalName())->headline()]);
    }
    public function uploadImageSummernote(Request $request)
    {
        $file = $request->file('file');
        if (!$file) {
            return response()->json(['status' => 'error', 'message' => 'No file uploaded'], 400);
        }
        if ($penuh = \Leazycms\Web\Support\MediaQuota::reject((int) $file->getSize())) {
            return response()->json(['status' => 'error', 'message' => $penuh], 422);
        }

        if ($request->filled('post') && ($post = Post::find($request->post))) {
            $result = $post->addFile([
                'file' => $file,
                'purpose' => 'image from summernote',
                'child_id' => Str::random(6),
                'mime_type' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp']
            ]);
        } else {
            $result = (new \Leazycms\FLC\Models\File)->addFile([
                'file' => $file,
                'purpose' => 'image from summernote',
                'self_upload' => true,
                'mime_type' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp']
            ]);
        }
        return response()->json(['status' => 'success', 'url' => $result]);
    }
    public function restore(Request $request)
    {
        if ($request->user()->isAdmin()) {
            $post = Post::withTrashed()->findOrFail($request->post);
            $post->update(['status' => 'draft']);
            $post->restore();
            $this->recache($post->type, $post->tenant_id);
            return back()->with('success', 'Data Berhasil dipulihkan');

        } else {
            return redirect(admin_path());
        }

    }
    public function create(Request $request)
    {
        $request->user()->hasRole(get_post_type(), __FUNCTION__);
        $type = get_post_type();

        if ($slugParam = $request->string('slug')->toString()) {
            $slug = str($slugParam)->slug()->toString();
            if ($slug !== '') {
                // Website utama melihat konten semua tenant, jadi dibatasi ke miliknya sendiri
                $existing = query()->onType($type)->where('slug', $slug)
                    ->when(config('modules.multisite_enabled') && app()->has('tenant'), fn($q) => $q->where('posts.tenant_id', tenant()->id))->first();
                if ($existing) {
                    return to_route($type . '.edit', $existing->id);
                }

                $title = str($slug)->replace('-', ' ')->title()->toString();

                $newpost = $request->user()->posts()->create([
                    'type' => $type,
                    'title' => $title,
                    'slug' => $slug,
                    'url' => $type . '/' . $slug,
                    'status' => 'draft',
                    'shortcut' => Str::random(6)
                ]);

                return to_route($type . '.edit', $newpost->id);
            }
        }

        if ($blankexists = query()->onType($type)->whereStatus('draft')->whereBelongsTo($request->user())->where('title', null)
            ->when(\Leazycms\Web\Support\DemoMode::aktif(), fn($q) => $q->whereIn('id', \Illuminate\Support\Facades\DB::table('demo_items')->select('item_id')->where('jenis', 'post')))->first()) {
            $newpost = $blankexists;
        } else {
            $newpost = $request->user()->posts()->create([
                'type' => $type,
                'url' => $type . '/' . rand(),
                'status' => 'draft',
                'shortcut' => Str::random(6)
            ]);
        }

        $posisi = $type === 'banner' ? BannerPosition::kunci($request->string('posisi')->toString()) : '';

        return to_route($type . '.edit', [$newpost->id] + ($posisi !== '' ? ['posisi' => $posisi] : []));
    }

    public function edit(Request $request, Post $post, $id)
    {
        abort_if(!is_numeric($id), '403');
        $module = current_module();

        if (Route::is($module->name . '.edit')) {
            $request->user()->hasRole(get_post_type(), 'update');
        } elseif (Route::is($module->name . '.show')) {
            $request->user()->hasRole(get_post_type(), 'show');
        } else {
        }


        $data = $request->user()->isAdmin() || !$request->user()->hasRole(get_post_type(), 'admin', true) ? $post->with('category', 'user', 'tags')->whereType(get_post_type())->find($id) : $post->whereBelongsTo($request->user())->with('category', 'user', 'tags')->whereType(get_post_type())->find($id);
        if (!$data) {
            return redirect(admin_url(get_post_type()))->with('danger', get_module_info('title') . ' Tidak Ditemukan');
        }
        $field = (!empty($data->data_field)) ? collect($data->data_field) : [];
        $looping_data = isset($data->data_loop) && $data->data_loop ? (isset($module->form?->looping_data) ? collect($module->form->looping_data)->where([0], 'Sort')->first() ? collect($data->data_loop)->sortBy('sort') : $data->data_loop : $data->data_loop) : [];
        return view('cms::backend.posts.form', [
            'post' => $data,
            'looping_data' => $looping_data,
            'field' => $field,
            'module' => $module,
            'tags' => Tag::get(),
            'category' => $module->form->category ? Category::whereType(get_post_type())->select(array_merge(['id', 'name'], config('modules.multisite_enabled') ? ['tenant_id'] : []))->orderBy('sort')->get() : null
        ]);
    }
    public function destroy(Request $request)
    {
        // hasRole(..., 'delete') mengembalikan true bila TIDAK berhak (tanpa redirect),
        // sebelumnya nilai ini diabaikan sehingga cek role delete tidak berlaku.
        abort_if($request->user()->hasRole(get_post_type(), 'delete'), 403, 'Akses terbatas');
        $post = Post::withTrashed()->findOrFail($request->post);
        if ($post->trashed() && $request->user()->isAdmin()) {
            $post->forceDelete();
        }
        if ($request->user()->isAdmin() || (!$request->user()->isAdmin() && $post->user_id == $request->user()->id)) {
            if (empty($post->title) && $post->status == 'draft') {
                $post->forceDelete();
            } else {
                $post->delete();
            }
        }
        $this->recache(get_post_type(), $post->tenant_id);
    }
    public function show(Post $post, $id)
    {
        abort_if(!is_numeric($id), '403');

        $data = $post->with('category', 'user', 'tags')->find($id);
        if (!$data || $data->type != get_post_type()) {
            return redirect(admin_url(get_post_type()))->with('danger', get_module_info('title') . ' Tidak Ditemukan');
        }
        return $data;
    }
    public function update(Request $request, Post $post)
    {
        $request->user()->hasRole(get_post_type(), 'update');
        $this->authorizePostWrite($request, $post);

        $module = current_module();
        $custom_field = [];

        if ($module->form->custom_field) {
            foreach (custom_field_without_break($module->form->custom_field) as $row) {
                $custom_f[_us($row[0])] = (isset($row[1]->required) && $row[1]->required ? 'required' : 'nullable');
            }

            foreach (array_keys($custom_f) as $row) {
                $msg[$row . '.required'] = str($row)->headline() . ' tidak boleh kosong';
            }
            foreach (custom_field_filter($module->form->custom_field, 'type', 'file') as $row) {
                $k = _us($row[0]);
                if ($request->hasFile($k)) {
                    $required = isset($row[1]->required) && $row[1]->required ? 'required' : 'nullable';
                    $mime = mime_type_string($row[1]->mime_type ?? null) ?? allow_mime();

                    $request->validate([
                        $k => $required . '|file|mimetypes:' . $mime,
                    ], [$k . '.mimetypes' => 'Format file ' . str($k)->headline() . ' tidak didukung']);
                }
            }
        }
        $uniq = '';

        $isTitlePlaceholder = empty($request->title) || str_contains((string) $request->title, 'Otomatis digenerate');
        if ($isTitlePlaceholder && !empty($module->form->title_as_id)) {
            $request->merge([
                'title' => function_exists('generate_post_title_id')
                    ? generate_post_title_id($module->name, $module->form->title_as_id)
                    : (strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $module->name)) . '-' . now()->format('dmY') . '-' . strtoupper(\Illuminate\Support\Str::random(4)))
            ]);
        }

        if ($module->form->unique_title) {
            $uniq = 'unique:posts,title,' . $post->id . ',id,type,' . $post->type . ',deleted_at,NULL';
            if (config('modules.multisite_enabled')) {
                $uniq = 'unique:posts,title,' . $post->id . ',id,type,' . $post->type . ',deleted_at,NULL,tenant_id,' . $request->user()->tenant_id;
            }
        }
        /*
        |--------------------------------------------------------------------------
        | Ambil module name
        |--------------------------------------------------------------------------
        */


        $optionKeywords = get_option('forbidden_keyword') ?? 'dangerous_keyword';

        $optionKeywords = array_map(
            fn($word) => trim($word),
            explode(',', $optionKeywords)
        );

        $forbiddenWords = array_merge(
            not_allow_adminpath(),
            $optionKeywords
        );


        $forbiddenWords = array_unique(array_filter($forbiddenWords));

        $post_field = [
            'title' => [
                'required',
                'string',
                'regex:/^([0-9a-zA-Z]{5}|[0-9a-zA-Z\s\p{P}\,\(\)]{6,})$/u',
                'min:5',
                'max:200',
                function ($attribute, $value, $fail) use ($forbiddenWords, $post, $module) {
                    $nonSpace = preg_replace('/\s+/u', '', (string) $value);
                    if (mb_strlen($nonSpace) < 5) {
                        $fail(($module->datatable->data_title ?? 'Judul') . ' minimal 5 karakter di luar spasi.');
                        return;
                    }

                    // cek jumlah kata, pastikan angka juga dihitung sebagai kata
                    if (str_word_count($value, 0, '0123456789') === 1 && $post->type == 'page') {

                        $valueLower = strtolower(trim($value));

                        foreach ($forbiddenWords as $word) {
                            if ($valueLower === strtolower(trim($word))) {
                                $fail("Judul tidak boleh menggunakan kata tunggal '{$word}'.");
                            }
                        }

                    }

                },
                $uniq
            ],
            'custom_slug' => [
                'nullable',
                'string',
                'min:5',
                'max:150',
                function ($attribute, $value, $fail) use ($post) {
                    if ($value && strlen($value) > 0) {
                        $query = Post::onType($post->type)
                            ->where('slug', $value)
                            ->whereNotIn('id', [$post->id]);

                        if (config('modules.multisite_enabled')) {
                            $query->where('tenant_id', $post->tenant_id);
                        }

                        if ($query->exists()) {
                            $fail('URL/Slug tersebut sudah dipakai oleh post lain.');
                        }
                    }
                }
            ],
            'media' => $request->hasFile('media') ? 'nullable|file|mimetypes:image/jpeg,image/png,image/webp,image/gif' : 'nullable|string',
            'content' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    if (strpos($value, '<?php') !== false) {
                        $fail("The $attribute field contains invalid content.");
                    }
                }
            ],
            'sort' => 'nullable|numeric',
            'parent_id' => 'nullable|exists:posts,id',
            'keyword' => 'nullable|string|regex:/^[a-zA-Z0-9 ,]+$/u|max:200',
            'description' => 'nullable|string|regex:/^[0-9a-zA-Z\s\p{P}]+$/u|max:200',
            'redirect_to' => 'nullable|url|max:200',
            'category_id' => 'nullable|string',
            'media_description' => 'nullable|string|regex:/^[0-9a-zA-Z\s\p{P}]+$/u|max:200',
            'pinned' => 'nullable|in:N,Y',
            'allow_comment' => 'nullable|in:N,Y',
            'status' => 'required|string|in:draft,publish'
        ];
        if ($post->type === 'banner') {
            $tujuan = $request->input('tujuan_banner');
            $kolomTautan = ['halaman' => 'tautan_halaman', 'lain' => 'tautan_lain'][$tujuan] ?? 'redirect_to';
            if ($tujuan !== null || $request->has('redirect_to')) {
                $isian = $tujuan === 'kosong' ? null : $request->input($kolomTautan);
                $request->merge(['redirect_to' => BannerPosition::tautan(is_string($isian) ? $isian : null)]);
            }
            $post_field['redirect_to'] = 'nullable|string';
        }
        $custommsg = [
            'media_description.regex' => 'Keterangan hanya boleh berisi huruf, angka, dan tanda baca.',
            'title.required' => $module->datatable->data_title . ' Tidak boleh kosong',
            'title.unique' => $module->datatable->data_title . ' Sudah digunakan',
            'title.min' => $module->datatable->data_title . ' minimal 5 karakter',
            'title.max' => $module->datatable->data_title . ' maksimal 200 karakter',
            'title.regex' => 'Jika ' . $module->datatable->data_title . ' hanya 5 karakter, tidak boleh mengandung spasi atau simbol.',
            'custom_slug.min' => 'URL/Slug minimal 5 karakter',
        ];
        try {
            $request->validate(array_merge($custom_f ?? [], $post_field), array_merge($msg ?? [], $custommsg));
            if (strlen($post->slug) == 0 || $post->type == 'docs') {
                $slug = str($request->title)->slug();
            } else {
                if ($post->slug_edited == '1' && !$request->custom_slug) {
                    $slug = $post->slug;
                } elseif (($post->slug_edited == '1' && $request->custom_slug) || ($post->slug_edited == '0' && $request->custom_slug)) {
                    $slug = $request->custom_slug;
                } else {
                    $slug = str($request->title)->slug();
                }
            }

            $data = $request->validate($post_field);
            if ($post->type === 'menu' && $request->filled('posisi_menu')) {
                $posisi = MenuPosition::kunci($request->input($request->input('posisi_menu') === '__lain' ? 'posisi_lain' : 'posisi_menu'));
                if (!preg_match(MenuPosition::POLA, $posisi) && ($posisi === '' || !isset(MenuPosition::buatan($post, [])[$posisi]))) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['posisi_lain' => 'Isi nama posisi dengan huruf atau angka, maksimal 60.']);
                }
            }
            if ($post->type === 'banner') {
                $posisiBanner = $this->periksaBanner($request, $post, $kolomTautan);
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }
        $allowed_tags = '<div><sub><sup><small><h1><h2><h3><h4><h5><h6><p><s><strike><b><i><u><strong><em><ul><ol><li><br><hr><img><a><iframe><figcaption><figure><blockquote><quote><table><tr><td><span>';
        $data['content'] = isset($data['content']) ? ($post->type != 'docs' ? strip_tags($data['content'], $allowed_tags) : $data['content']) : null;
        if ($post->type != 'docs' && !empty($data['content']) && function_exists('clean_summernote_content')) {
            $data['content'] = clean_summernote_content($data['content']);
        }

        if (!config('modules.multisite_enabled') ? Post::onType($post->type)->whereNotIn('id', [$post->id])->whereSlug($slug)->count() > 0 : Post::onType($post->type)->whereNotIn('id', [$post->id])->whereTenantId($post->tenant_id)->whereSlug($slug)->count() > 0) {
            $data['slug'] = $post->slug ?? str($request->title . ' ' . Str::random(4))->slug();
        } else {
            $data['slug'] = $slug;
        }
        if (isset($posisi)) {
            $data['category_id'] = MenuPosition::kategori($posisi, (string) $data['slug'], $post);
        }
        if (!empty($posisiBanner)) {
            $data['category_id'] = BannerPosition::kategori($posisiBanner, $post->tenant_id);
            if ((int) $data['category_id'] !== (int) $post->category_id) {
                $data['sort'] = BannerPosition::urutanAkhir($data['category_id']);
            }
        }
        $data['slug_edited'] = $request->custom_slug && strlen($request->custom_slug) > 0 ? '1' : $post->slug_edited;
        $data['pinned'] = isset($request->pinned) ? 'Y' : 'N';
        if ($module->web->detail && strlen($post->shortcut) < 6) {
            $data['shortcut'] = Str::random(6);
        }
        if ($module->web->detail) {
            $data['custom_page'] = View::exists('template.' . template() . '.' . $post->type . '.' . $post->slug) ? '1' : '0';
        }
        $data['short_content'] = isset($data['content']) && strlen($data['content']) > 0 ? short_content($data['content']) : null;
        $post->tags()->sync($request->tags, true);
        // Sakelarnya tidak selalu ditampilkan, jadi pilihan yang lama dipertahankan
        $data['allow_comment'] = $request->allow_comment === 'Y' ? 'Y' : ($request->has('atur_komentar') ? 'N' : ($post->allow_comment ?: 'N'));

        if ($pp = $module->form->post_parent) {
            if ($pid = $request->parent_id) {
                $custom_field[_us($pp[0])] = $post->parent?->title;
            }
        }
        if ($module->form->custom_field) {
            $customFields = collect($module->form->custom_field)->filter(function ($item) {
                $meta = $item[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return $type !== 'break';
            });
            foreach ($customFields as $key => $value) {
                $fieldname = _us($value[0]);
                $meta = $value[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                switch ($type) {
                    case 'currency':
                        $val = $request->$fieldname;
                        $custom_field[$fieldname] = ($val !== null && $val !== '') ? preg_replace('/[^0-9]/', '', (string) $val) : null;
                        break;
                    case 'coordinate':
                        // Simpan seragam "lat, lng"; teks yang tak terbaca tetap disimpan apa adanya agar tidak hilang.
                        $val = trim(strip_tags((string) $request->$fieldname));
                        $custom_field[$fieldname] = $val === '' ? null : (format_coordinate($val) ?? $val);
                        break;
                    case 'toggle':
                        $val = $request->$fieldname;
                        $onText = is_array($meta) ? ($meta['on'] ?? 'True') : ($meta->on ?? 'True');
                        $onLower = strtolower(trim((string) $onText));
                        $valLower = strtolower(trim((string) $val));
                        $custom_field[$fieldname] = (in_array($valLower, ['true', '1', 'on', 'yes', $onLower], true) || $val === true || $val === 1) ? 'true' : 'false';
                        break;
                    case 'file':
                        $mimeType = mime_type_string(is_array($meta) ? ($meta['mime_type'] ?? null) : (is_object($meta) ? ($meta->mime_type ?? null) : null));
                        $isEncrypt = is_array($meta) ? ($meta['is_encrypt'] ?? false) : (is_object($meta) ? ($meta->is_encrypt ?? false) : false);
                        $uploaded = $request->file($fieldname);
                        $rawVal = $request->$fieldname;
                        if ($uploaded instanceof \Illuminate\Http\UploadedFile) {
                            $custom_field[$fieldname] = $post->addFile([
                                'file' => $uploaded,
                                'purpose' => $fieldname,
                                'mime_type' => explode(',', $mimeType ?? allow_mime()),
                                'is_encrypt' => $isEncrypt,
                            ]);
                        } elseif (is_array($rawVal) || is_array($uploaded)) {
                            // Nama field bentrok dengan kolom looping_data (name="x[]"): pertahankan nilai lama, jangan error.
                            $custom_field[$fieldname] = data_get($post->data_field, $fieldname);
                        } else {
                            $custom_field[$fieldname] = strip_tags((string) $rawVal);
                        }
                        break;
                    case 'rich-text':
                        $cleanRich = isset($request->$fieldname) ? strip_tags($request->$fieldname, $allowed_tags) : null;
                        if (!empty($cleanRich) && function_exists('clean_summernote_content')) {
                            $cleanRich = clean_summernote_content($cleanRich);
                        }
                        $custom_field[$fieldname] = !empty($cleanRich) ? $cleanRich : $cleanRich;
                        break;
                    case 'date-selector':
                        $val = $request->$fieldname;
                        if (is_array($val)) {
                            $cleanVals = [];
                            foreach ($val as $item) {
                                if (is_string($item) || is_numeric($item)) {
                                    $trimmed = trim(strip_tags((string) $item));
                                    if ($trimmed !== '') {
                                        $cleanVals[] = $trimmed;
                                    }
                                }
                            }
                            $custom_field[$fieldname] = array_values(array_unique($cleanVals));
                        } elseif (is_string($val) && strlen(trim($val)) > 0) {
                            $trimmed = trim(strip_tags($val));
                            $custom_field[$fieldname] = $trimmed !== '' ? [$trimmed] : [];
                        } else {
                            $custom_field[$fieldname] = [];
                        }
                        break;
                    default:
                        $rawVal = $request->$fieldname;
                        $custom_field[$fieldname] = is_array($rawVal)
                            ? data_get($post->data_field, $fieldname)
                            : strip_tags((string) $rawVal);
                        break;
                }
            }
        }
        if ($module->form->custom_field || $module->form->post_parent) {
            $data['data_field'] = $custom_field ?? [];
        }
        $data['data_field'] = array_merge(['last_editor' => Auth::user()->name], $custom_field);
        if (!empty($module->form->title_as_id)) {
            foreach (['no_pendaftaran', 'nomor_pendaftaran', 'kode_pendaftaran', 'id_pendaftaran'] as $regCandidate) {
                if (empty($data['data_field'][$regCandidate])) {
                    $data['data_field'][$regCandidate] = $data['title'];
                }
            }
        }
        if ($request->hasFile('media')) {
            $data['media'] = $post->addFile([
                'file' => $request->file('media'),
                'purpose' => 'thumbnail',
                'width' => $module->name == 'banner' ? 1700 : 1200,
                'mime_type' => ['image/png', 'image/jpeg', 'image/webp', 'image/gif'],
            ]);
        }
        if ($request->tanggal_entry) {
            $timedate = $request->tanggal_entry ?? date('Y-m-d H:i:s');
            $data['created_at'] = $timedate;
        }
        $data['url'] = $post->type != 'page' ? $post->type . '/' . $data['slug'] : $data['slug'];

        if (isset($module->form->looping_data) && $module->form->looping_data) {
            $looping_data = $module->form->looping_data;
            $datanya = [];
            $jmlh = 0;
            foreach ($looping_data as $y) {
                $r = _us($y[0]);
                $colCount = 0;
                if ($request->has($r)) {
                    $colCount = is_array($request->$r) ? count($request->$r) : 1;
                } elseif ($request->hasFile($r)) {
                    $colCount = is_array($request->file($r)) ? count($request->file($r)) : 1;
                }
                if ($colCount > $jmlh) {
                    $jmlh = $colCount;
                }
            }

            if ($jmlh > 0) {
                $isMenu = get_post_type() == 'menu';
                $isEmptyVal = function ($v) {
                    return $v === null || $v === 'nofile' || (is_string($v) && trim($v) === '');
                };
                for ($i = 0; $i < $jmlh; $i++) {
                    $h = [];
                    $pendingFiles = [];
                    foreach ($looping_data as $y) {
                        $r = _us($y[0]);
                        // Hanya terima nilai array (name="x[]"); nilai string dari field lain bernama sama diabaikan.
                        $as = is_array($request->$r) ? $request->$r : [];
                        $val = $as[$i] ?? null;
                        $val = is_array($val) ? null : $val;
                        if ($y[1] == 'file') {
                            $files = $request->file($r);
                            if (is_array($files) && isset($files[$i]) && $files[$i] instanceof \Illuminate\Http\UploadedFile) {
                                // Upload ditunda sampai baris dipastikan lengkap, agar tidak ada file yatim.
                                $pendingFiles[$r] = $files[$i];
                                $h[$r] = '__pending__';
                            } else {
                                $h[$r] = $isEmptyVal($val) ? null : strip_tags((string) $val);
                            }
                        } else {
                            $h[$r] = $isEmptyVal($val) ? null : strip_tags((string) $val);
                        }
                    }

                    $filled = array_filter($h, fn ($v) => !$isEmptyVal($v));
                    // Menu: cukup ada satu isian (index harus selaras dengan menu_json).
                    // Selain menu: baris hanya disimpan jika semua kolom terisi.
                    $keep = $isMenu ? count($filled) > 0 : count($filled) === count($h);
                    if (!$keep) {
                        continue;
                    }

                    foreach ($pendingFiles as $r => $file) {
                        $h[$r] = $post->addFile([
                            'file' => $file,
                            'purpose' => $r,
                            'child_id' => $i,
                            'mime_type' => explode(',', allow_mime())
                        ]);
                    }
                    $datanya[] = $h;
                }
            }
            $data['data_loop'] = $datanya;
            if (get_post_type() == 'menu') {
                $fixd = json_decode($request->menu_json, true);
                if (is_array($fixd)) {
                    $mnews = [];
                    processMenu($fixd, $datanya, $mnews);
                    $data['data_loop'] = $mnews;
                } else {
                    // Susunannya tidak terkirim, misalnya skrip halaman gagal dimuat. Menu yang dikosongkan mengirim "[]".
                    unset($data['data_loop']);
                }
            }
        }
        $data['password'] = $request->password ? (!empty($post->password) ? $post->password : rtrim(enc64(rand(0000, 9999)), '=')) : null;

        if (isset($data['category_id']) && !is_numeric($data['category_id']) && $data['category_id'] !== '') {
            $catName = $data['category_id'];
            $newCat = \Leazycms\Web\Models\Category::firstOrCreate([
                'name' => $catName,
                'type' => $post->type,
                'url' => '/' . $post->type . '/' . str($catName)->slug(),
                'tenant_id' => config('modules.multisite_enabled') ? tenant()->id : null
            ], [
                'slug' => str($catName)->slug()
            ]);
            $data['category_id'] = $newCat->id;
        }

        $post->update($data);
        Cache::forget(get_current_host() . ':' . $post->type);
        Cache::forget(get_current_host() . ':' . $post->id);
        $this->recache(get_post_type(), $post->tenant_id);

        return back()->with('success', $module->title . ' Berhasil diperbarui');
    }

    /** Mengganti nama atau menghapus posisi menu buatan sendiri. Posisi dari template tidak bisa diubah di sini. */
    public function posisiMenu(Request $request, Post $post)
    {
        abort_unless($post->type === 'menu', 404);
        $this->authorizePostWrite($request, $post);
        $isi = $request->validate(['aksi' => 'required|in:ubah,hapus', 'posisi' => 'required|string|max:255', 'nama' => 'nullable|string|max:255']);
        $posisi = MenuPosition::kunci($isi['posisi']);
        $diTemplate = MenuPosition::template($post->tenant_id ? (int) $post->tenant_id : null);
        $buatan = MenuPosition::buatan($post, $diTemplate);
        $tolak = fn(string $pesan) => response()->json(['message' => $pesan], 422);
        if (!isset($buatan[$posisi])) {
            return $tolak('Posisi ini sudah tidak ada. Muat ulang halamannya.');
        }
        $lain = MenuPosition::lainnya($post)->get();
        $pemakai = $lain->filter(fn($m) => MenuPosition::milik($m) === $posisi);

        if ($isi['aksi'] === 'hapus') {
            if ($pemakai->isNotEmpty()) {
                return $tolak('Posisi ini masih dipakai menu ' . $pemakai->pluck('title')->join(', ', ' dan ') . '. Pindahkan dulu ke posisi lain.');
            }
            if (!$buatan[$posisi]['tersimpan']) {
                return $tolak('Posisi ini berasal dari nama menu. Pilih posisi lain, lalu simpan.');
            }
            MenuPosition::hapus($post, $posisi);
        } else {
            $nama = MenuPosition::kunci($isi['nama'] ?? '');
            if (!preg_match(MenuPosition::POLA, $nama)) {
                return $tolak('Isi nama posisi dengan huruf atau angka, maksimal 60.');
            }
            if ($nama !== $posisi) {
                if (in_array($nama, $diTemplate, true) || isset($buatan[$nama])) {
                    return $tolak('Posisi "' . $nama . '" sudah ada. Pilih saja di daftar.');
                }
                if ($dipakai = $lain->first(fn($m) => MenuPosition::milik($m) === $nama)) {
                    return $tolak('Nama itu sudah dipakai menu ' . $dipakai->title . '.');
                }
                // Penulis yang hanya boleh mengurus menunya sendiri tidak ikut memindahkan menu orang lain
                $terbatas = !$request->user()->isAdmin() && $request->user()->hasRole('menu', 'admin', true);
                if ($terbatas && $pemakai->contains(fn($m) => (int) $m->user_id !== (int) $request->user()->id)) {
                    return $tolak('Posisi ini juga dipakai menu milik pengguna lain, jadi hanya admin yang bisa mengubahnya.');
                }
                MenuPosition::gantiNama($post, $posisi, $nama);
            }
        }
        $this->recache('menu', $post->tenant_id);

        return response()->json(['html' => view('cms::backend.posts.menu-posisi', ['post' => $post->fresh('category')])->render()]);
    }

    /** Posisi yang dipilih (null bila tidak dikirim). Gambar, posisi, dan tujuannya wajib lengkap hanya saat ditampilkan. */
    private function periksaBanner(Request $request, Post $post, string $kolomTautan): ?string
    {
        $salah = [];
        $tampil = $request->input('status') === 'publish';
        $posisi = null;
        if ($request->filled('posisi_banner')) {
            $lain = $request->input('posisi_banner') === '__lain';
            $posisi = BannerPosition::kunci((string) $request->string($lain ? 'posisi_lain' : 'posisi_banner'));
            if (strlen($posisi) > 60 || !preg_match(BannerPosition::POLA, $posisi)) {
                if ($tampil || !$lain || $request->filled('posisi_lain')) {
                    $salah[$lain ? 'posisi_lain' : 'posisi_banner'] = 'Isi nama posisinya, maksimal 60 huruf atau angka.';
                }
                $posisi = null;
            }
        } elseif ($tampil && BannerPosition::milik($post) === '') {
            $salah['posisi_banner'] = 'Pilih dulu tempat banner ini tampil.';
        }
        $gambar = $request->hasFile('media') || $request->filled('media') || ($post->media && !$request->exists('media'));
        if ($tampil && !$gambar) {
            $salah['media'] = 'Pilih gambarnya dulu. Banner tanpa gambar tidak bisa ditampilkan.';
        }
        $tautan = (string) $request->input('redirect_to');
        if ($tautan !== '' && (strlen($tautan) > 2000 || !BannerPosition::tautanSah($tautan))) {
            $salah[$kolomTautan] = 'Alamat ini tidak dikenali. Contoh yang benar: https://contoh.com';
        } elseif ($tampil && $tautan === '' && $kolomTautan !== 'redirect_to') {
            $salah[$kolomTautan] = $kolomTautan === 'tautan_halaman' ? 'Pilih halamannya, atau ganti ke "Tidak membuka apa-apa".' : 'Isi alamatnya, atau ganti ke "Tidak membuka apa-apa".';
        }
        if ($salah) {
            throw \Illuminate\Validation\ValidationException::withMessages($salah);
        }

        return $posisi;
    }
    public function recache($type, ?int $tenant = null)
    {
        // Menu dan banner disimpan di cache bersama, sedangkan data demo hanya untuk pembuatnya
        if (\Leazycms\Web\Support\DemoMode::aktif()) {
            return;
        }


        if (in_array($type, ['menu', 'banner'], true)) {
            BannerPosition::segarkanSitus($type, $tenant);
        }
        if ($type == 'menu') {
            recache_menu();
        }
        if ($type == 'banner') {
            recache_banner();
        }
    }

    /** Saringan daftar konten. Dipakai tabel dan tindakan massal, supaya yang diproses sama dengan yang terlihat. */
    private function saringDaftar($kueri, Request $req, ?string $status = null)
    {
        $modul = current_module();
        foreach (['parent_id', 'category_id', 'user_id'] as $kolom) {
            if ($req->filled($kolom)) {
                $kueri->where($kolom, $req->input($kolom));
            }
        }
        if ($req->filled('tag_id')) {
            $kueri->whereHas('tags', fn($q) => $q->where('tags.id', $req->tag_id));
        }
        $this->saringWebsite($kueri, $req);

        $cari = $req->input('search');
        if (is_string($cari) && trim($cari) !== '') {
            $cari = trim($cari);
            $kueri->where(function ($q) use ($cari, $modul) {
                foreach (['title', 'data_field', 'description', 'keyword', 'media_description'] as $kolom) {
                    $q->orWhere($kolom, 'like', "%{$cari}%");
                }
                if ($modul->form->post_parent) {
                    $q->orWhereHas('parent', fn($q) => $q->where(fn($q) => $q->where('title', 'like', "%{$cari}%")
                        ->orWhereHas('parent', fn($q) => $q->where(fn($q) => $q->where('title', 'like', "%{$cari}%")
                            ->orWhereHas('parent', fn($q) => $q->where('title', 'like', "%{$cari}%"))))));
                }
                if ($modul->form->category) {
                    $q->orWhereHas('category', fn($q) => $q->where('name', 'like', "{$cari}%"));
                }
                if (config('modules.multisite_enabled') && is_main_domain()) {
                    $q->orWhereHas('tenant', fn($q) => $q->where('domain', 'like', "{$cari}%"));
                }
            });
        }

        match ($status ?? $req->input('status')) {
            'publish' => $kueri->whereNull('deleted_at')->where('status', 'publish'),
            'draft' => $kueri->whereNull('deleted_at')->where('status', 'draft'),
            'disematkan' => $kueri->whereNull('deleted_at')->whereIn('pinned', ['Y', '1']),
            'sampah' => $kueri->onlyTrashed(),
            default => $kueri->whereNull('deleted_at'),
        };

        foreach (['from_date' => '>=', 'to_date' => '<='] as $isian => $banding) {
            if ($req->filled($isian) && strtotime((string) $req->input($isian))) {
                $kueri->whereDate('created_at', $banding, date('Y-m-d', strtotime($req->input($isian))));
            }
        }

        return $kueri;
    }

    private function saringWebsite($kueri, Request $req)
    {
        $tenant = config('modules.multisite_enabled') ? ($req->tenant_id ?? $req->tenant) : null;
        if (!is_scalar($tenant) || (string) $tenant === '') {
            return $kueri;
        }

        return match (true) {
            $tenant === 'main' => $kueri->whereNull('tenant_id'),
            is_numeric($tenant) => $kueri->where('tenant_id', $tenant),
            default => $kueri->whereHas('tenant', fn($q) => $q->where('domain', $tenant)),
        };
    }

    public function datatable(Request $req)
    {
        $maindomain = is_main_domain();
        // Balasan tidak dihitung, sama seperti di jendela komentarnya
        $hitungKomentar = [
            'comments' => fn($q) => $q->whereNull('parent_id'),
            'comments as komentar_menunggu' => fn($q) => $q->whereNull('parent_id')->where('status', 'draft'),
        ];
        $data = $req->user()->isAdmin() || !$req->user()->hasRole(get_post_type(), 'admin', true)
            ? Post::selectedColumn()
                ->with([

                    'user:id,name',
                    'category:id,name',
                    'tags:id,name',
                    'childs:id,parent_id,type' // 🔥 hanya ambil kolom kecil
                ])
                ->with([
                    'parent:id,title,type,parent_id',
                    'parent.parent:id,title,type,parent_id',
                    'parent.parent.parent:id,title,type,parent_id',
                ])
                ->withTenant()
                ->withCount($hitungKomentar)
                ->whereType(get_post_type())
                ->whereIn('status', ['publish', 'draft'])
            : Post::selectedColumn()
                ->with([
                    'user:id,name',
                    'category:id,name',
                    'tags:id,name',
                    'childs:id,parent_id,type'
                ])
                ->with([
                    'parent:id,title,type,parent_id',
                    'parent.parent:id,title,type,parent_id',
                    'parent.parent.parent:id,title,type,parent_id',
                ])
                ->withCount($hitungKomentar)
                ->withTenant()
                ->whereType(get_post_type())
                ->whereIn('status', ['publish', 'draft'])
                ->whereBelongsTo($req->user());

        $current_module = current_module();
        if ($current_module->web->sortable) {
            $data->orderBy('sort', 'ASC');
        }
        if (isset($current_module->datatable?->timestamps)) {
            if (!$current_module->datatable?->timestamps) {
                $data->orderBy('created_at', 'DESC');

            }
        }

        $customColumns = $current_module->datatable->custom_column;
        $childTypes = $current_module->datatable->child_count ?? [];
        $rawCustomFields = is_array($current_module->form->custom_field ?? null) ? $current_module->form->custom_field : [];

        $custom_field = collect($rawCustomFields)
            ->filter(fn($field) => isset($field[1]) && is_array($field[1]))
            ->pluck(0)
            ->map(fn($label) => _us($label)) // konversi di sini
            ->values()
            ->all();

        $badge_fields = collect($rawCustomFields)
            ->filter(function ($field) {
                $meta = $field[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return is_array($type);
            })
            ->pluck(0)
            ->map(fn($label) => _us($label))
            ->values()
            ->all();

        $toggle_fields = collect($rawCustomFields)
            ->filter(function ($field) {
                $meta = $field[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return $type === 'toggle';
            })
            ->pluck(0)
            ->map(fn($label) => _us($label))
            ->values()
            ->all();

        $toggle_meta = [];
        foreach ($rawCustomFields as $cf) {
            $meta = $cf[1] ?? null;
            $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
            if ($type === 'toggle') {
                $on = is_array($meta) ? ($meta['on'] ?? $meta['data_on'] ?? $meta['on_label'] ?? 'True') : ($meta->on ?? $meta->data_on ?? $meta->on_label ?? 'True');
                $off = is_array($meta) ? ($meta['off'] ?? $meta['data_off'] ?? $meta['off_label'] ?? 'False') : ($meta->off ?? $meta->data_off ?? $meta->off_label ?? 'False');
                $onStyle = is_array($meta) ? ($meta['onstyle'] ?? 'outline-success') : (is_object($meta) ? ($meta->onstyle ?? 'outline-success') : 'outline-success');
                $offStyle = is_array($meta) ? ($meta['offstyle'] ?? 'outline-danger') : (is_object($meta) ? ($meta->offstyle ?? 'outline-danger') : 'outline-danger');
                $toggle_meta[_us($cf[0])] = [
                    'on' => $on,
                    'off' => $off,
                    'onstyle' => $onStyle,
                    'offstyle' => $offStyle,
                ];
            }
        }

        $date_selector_fields = collect($rawCustomFields)
            ->filter(function ($field) {
                $meta = $field[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return $type === 'date-selector';
            })
            ->pluck(0)
            ->map(fn($label) => _us($label))
            ->values()
            ->all();

        $date_selector_meta = [];
        foreach ($rawCustomFields as $cf) {
            $meta = $cf[1] ?? null;
            $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
            if ($type === 'date-selector') {
                $fKey = _us($cf[0]);
                $metaArr = is_array($meta) ? $meta : (is_object($meta) ? (array) $meta : []);
                $hasPredefined = !empty($metaArr['dates']) || !empty($metaArr['options']) || !empty($metaArr['data']) || !empty($metaArr['values']) || !empty($metaArr['start_date']) || !empty($metaArr['from']);
                $allowTags = isset($metaArr['tags']) ? (bool) $metaArr['tags'] : (isset($metaArr['allow_custom']) ? (bool) $metaArr['allow_custom'] : !$hasPredefined);
                $placeholder = $metaArr['placeholder'] ?? ('-- Pilih ' . $cf[0] . ' --');

                $date_selector_meta[$fKey] = [
                    'label' => $cf[0],
                    'meta' => $metaArr,
                    'placeholder' => $placeholder,
                    'tags' => $allowTags,
                ];
            }
        }

        $summary_columns = get_module_summary_columns($current_module);
        $currency_fields = collect($rawCustomFields)
            ->filter(function ($field) {
                $meta = $field[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return $type === 'currency';
            })
            ->pluck(0)
            ->map(fn($label) => _us($label))
            ->values()
            ->all();

        $coordinate_fields = collect($rawCustomFields)
            ->filter(function ($field) {
                $meta = $field[1] ?? null;
                $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                return $type === 'coordinate';
            })
            ->pluck(0)
            ->map(fn($label) => _us($label))
            ->values()
            ->all();

        $whatsapp_fields = collect($rawCustomFields)
            ->filter(fn($field) => data_get($field, '1.type') === 'whatsapp')
            ->map(fn($field) => _us($field[0]))
            ->values()
            ->all();

        if ($customColumns && !is_array($customColumns)) {
            $customColumns = [_us($customColumns)];
        } elseif (is_array($customColumns)) {
            $customColumns = array_map('_us', $customColumns);
        } else {
            $customColumns = [];
        }


        $dt = DataTables::of($data)
            ->addIndexColumn()
            ->filter(fn($instance) => $this->saringDaftar($instance, $req))
            ->order(function ($query) use ($req, $current_module) {
                if ($current_module->web->sortable ?? false) {
                    $query->orderBy('sort', 'asc')->orderBy('id', 'desc');
                } elseif ($req->has('order') && !empty($req->order)) {
                    $columns = $req->columns;
                    foreach ((array) $req->order as $order) {
                        $column = is_array($order) && isset($order['column']) && is_array($columns) ? ($columns[$order['column']]['data'] ?? null) : null;
                        $dir = strtolower((string) ($order['dir'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
                        // Hanya nama kolom sederhana / json path (data_field->x) yang boleh dipakai untuk sort.
                        if (is_string($column) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*(->[A-Za-z0-9_]+)*$/', $column) && !in_array($column, ['checkbox', 'drag_handle', 'action', 'password'])) {
                            $query->orderBy($column, $dir);
                        }
                    }
                }
            });


        $pengguna = $req->user();
        $boleh = fn($aksi) => $pengguna->isAdmin() || !$pengguna->hasRole($current_module->name, $aksi, true);
        $bolehUbah = $boleh('update') && Route::has($current_module->name . '.edit');
        $bolehHapus = $boleh('delete') && Route::has($current_module->name . '.destroyer');
        $aman = fn($teks) => e(strip_tags((string) utf8_clean($teks)), false);
        $waktu = fn($tanggal, $oleh) => $tanggal
            ? '<span class="pos-waktu" title="' . $tanggal->locale('id')->translatedFormat('l, j F Y, H:i') . '">' . ($tanggal->gt(now()->subWeek()) ? $tanggal->locale('id')->diffForHumans() : $tanggal->locale('id')->translatedFormat('j M Y')) . '</span>' . ($oleh ? '<span class="tnt-redup d-block">' . $aman($oleh) . '</span>' : '')
            : '<span class="tnt-redup">–</span>';

        $dt->addColumn('title', function ($row) use ($current_module, $maindomain, $aman, $bolehUbah) {
            $judul = trim($aman($row->title)) ?: '<i class="tnt-redup">Tanpa judul</i>';
            $html = '<div class="pos-judul">';
            if (!empty($row->password)) {
                $html .= '<button type="button" class="pos-tanda" data-salin="' . e((string) dec64($row->password)) . '" title="Dibatasi dengan kode akses. Klik untuk menyalin kodenya"><i class="fa fa-lock"></i></button> ';
            }
            if (in_array((string) $row->pinned, ['Y', '1'], true)) {
                $html .= '<i class="fa fa-thumb-tack pos-sematan" title="Disematkan"></i> ';
            }
            $html .= $bolehUbah && !$row->trashed() ? '<a wire:navigate href="' . route($row->type . '.edit', $row->id) . '">' . $judul . '</a></div>' : $judul . '</div>';

            $ket = [];
            if ($current_module->form->category && $row->category) {
                $ket[] = '<span><i class="fa fa-folder-o"></i> ' . $aman($row->category->name) . '</span>';
            }
            if ($row->tags && $row->tags->isNotEmpty()) {
                $ket[] = '<span>' . $row->tags->take(3)->map(fn($t) => '#' . $aman($t->name))->implode(' ') . ($row->tags->count() > 3 ? ' +' . ($row->tags->count() - 3) : '') . '</span>';
            }
            // Tetap muncul selama ada komentar, walaupun kolomnya sudah ditutup. Yang bukan pemilik tulisan tidak bisa membukanya
            if (($row->allow_comment == 'Y' || $row->comments_count) && CommentController::bolehKelola($row, request()->user())) {
                $tunggu = (int) $row->komentar_menunggu;
                $ket[] = '<button type="button" class="pos-tanda' . ($tunggu ? ' pos-tanda--baru' : '') . '" onclick="show_comment(' . (int) $row->id . ')" title="' . ($tunggu ? $tunggu . ' komentar menunggu diperiksa' : 'Lihat dan balas komentar') . '"><i class="fa fa-comment-o" aria-hidden="true"></i> '
                    . ($tunggu ? $tunggu . ' komentar baru' : (int) $row->comments_count . '<span class="sr-only"> komentar</span>') . '</button>';
            }
            if ($current_module->web->detail && $row->shortcut && $row->status == 'publish') {
                $ket[] = '<button type="button" class="pos-tanda" data-salin="' . e(url($row->shortcut)) . '" title="Dibuka lewat tautan pendek. Klik untuk menyalin tautannya"><i class="fa fa-qrcode"></i> ' . (int) $row->shortcut_counter . '</button>';
            }
            if ($maindomain && $row->tenant) {
                $ket[] = '<span><i class="fa fa-globe"></i> ' . $aman($row->tenant->domain) . '</span>';
            }
            if ($row->redirect_to) {
                $ket[] = '<span title="' . e($row->redirect_to) . '"><i class="fa fa-mail-forward"></i> Dialihkan ke ' . e(Str::limit($row->redirect_to, 50)) . '</span>';
            }

            return $html . ($ket ? '<div class="pos-ket">' . implode('', $ket) . '</div>' : '');
        });

        $dt->addColumn('created_at', fn($row) => $waktu($row->created_at, $row->user?->name));
        $dt->addColumn('updated_at', fn($row) => $waktu($row->updated_at, $row->field?->last_editor ?? null));
        $dt->addColumn('visited', fn($row) => '<span class="pos-angka">' . number_format((int) $row->visited, 0, ',', '.') . '</span>');
        $dt->addColumn('thumbnail', function ($row) use ($current_module) {
            $gambar = (string) $row->thumbnail;

            return $gambar === '' || str_contains($gambar, 'noimage')
                ? '<span class="pos-gambar"><i class="fa ' . e($current_module->icon) . '"></i></span>'
                : '<img class="pos-gambar lazyload" src="/shimmer.gif" alt="" data-src="' . e($gambar) . '?size=small">';
        });
        foreach ($customColumns as $field) {
            $dt->addColumn($field, function ($row) use ($field, $custom_field, $badge_fields, $toggle_fields, $toggle_meta, $summary_columns, $currency_fields, $date_selector_fields, $date_selector_meta, $coordinate_fields, $whatsapp_fields) {

                if (in_array($field, $date_selector_fields)) {
                    $rawVal = $row->data_field[$field] ?? [];
                    if (is_string($rawVal) && str_starts_with(trim($rawVal), '[') && str_ends_with(trim($rawVal), ']')) {
                        $decoded = json_decode($rawVal, true);
                        if (is_array($decoded)) {
                            $rawVal = $decoded;
                        }
                    }
                    $selectedValues = is_array($rawVal) ? $rawVal : ($rawVal !== '' && $rawVal !== null ? (array) $rawVal : []);
                    $selectedValues = array_values(array_filter(array_map('trim', array_map('strval', $selectedValues))));
                    sort($selectedValues);

                    $metaItem = $date_selector_meta[$field] ?? [];
                    $meta = $metaItem['meta'] ?? [];
                    $fieldLabel = $metaItem['label'] ?? $field;
                    $withDay = !empty($meta['with_day'] ?? $meta['show_day'] ?? true);

                    $html = '<div class="dt-date-cell d-flex flex-wrap align-items-center" style="min-width: 170px; max-width: 320px; gap: 4px;">';

                    if (!empty($selectedValues)) {
                        $maxBadges = 3;
                        $count = count($selectedValues);
                        $slice = array_slice($selectedValues, 0, $maxBadges);

                        foreach ($slice as $dVal) {
                            $lbl = format_indo_date($dVal, $withDay);
                            $html .= '<span class="badge badge-info py-1 px-2 text-white font-weight-normal dt-date-badge" style="font-size: 11px; border-radius: 4px; display: inline-flex; align-items: center;">'
                                . '<i class="fa fa-calendar-check-o mr-1"></i>' . e($lbl)
                                . '</span>';
                        }

                        if ($count > $maxBadges) {
                            $more = $count - $maxBadges;
                            $allFormatted = array_map(fn($d) => format_indo_date($d, $withDay), $selectedValues);
                            $html .= '<span class="badge badge-secondary py-1 px-2 font-weight-normal dt-date-more-badge pointer" style="font-size: 11px; border-radius: 4px;" title="' . e(implode(', ', $allFormatted)) . '">+' . $more . ' lainnya</span>';
                        }
                    } else {
                        $html .= '<span class="text-muted small font-italic mr-1"><i class="fa fa-calendar-o text-secondary mr-1"></i>Belum ada jadwal</span>';
                    }

                    $btnText = empty($selectedValues) ? 'Pilih Tanggal' : 'Ubah';
                    $btnIcon = empty($selectedValues) ? 'fa-calendar-plus-o' : 'fa-calendar';
                    $btnClass = empty($selectedValues) ? 'btn-outline-primary' : 'btn-outline-secondary';

                    $html .= '<button type="button" class="btn btn-xs ' . $btnClass . ' btn-open-date-picker-modal py-0.5 px-2 ml-auto" '
                        . 'data-id="' . $row->id . '" '
                        . 'data-field="' . e($field) . '" '
                        . 'data-title="' . e($row->title ?? 'Data') . '" '
                        . 'data-field-label="' . e($fieldLabel) . '" '
                        . 'data-dates=\'' . json_encode($selectedValues) . '\' '
                        . 'data-meta=\'' . json_encode($meta) . '\' '
                        . 'title="Kelola ' . e($fieldLabel) . '" '
                        . 'style="font-size: 11px; border-radius: 4px; white-space: nowrap;">'
                        . '<i class="fa ' . $btnIcon . ' mr-1"></i>' . $btnText
                        . '</button>';

                    $html .= '</div>';
                    return $html;
                }

                if (in_array($field, $toggle_fields)) {
                    $rawVal = $row->data_field[$field] ?? 'false';
                    $onText = $toggle_meta[$field]['on'] ?? 'True';
                    $offText = $toggle_meta[$field]['off'] ?? 'False';
                    $onStyle = $toggle_meta[$field]['onstyle'] ?? 'outline-success';
                    $offStyle = $toggle_meta[$field]['offstyle'] ?? 'outline-danger';
                    $onLower = strtolower(trim((string) $onText));
                    $valLower = strtolower(trim((string) $rawVal));
                    $isChecked = in_array($valLower, ['true', '1', 'on', 'yes', $onLower], true) || $rawVal === true;
                    return '<input type="checkbox"
                        class="toggle-custom-field btn btn-primary"
                        data-id="' . $row->id . '"
                        data-field="' . e($field) . '"
                        data-on="' . e($onText) . '"
                        data-off="' . e($offText) . '"
                        data-toggle="toggle"
                        data-onstyle="' . e($onStyle) . '"
                        data-offstyle="' . e($offStyle) . '"
                        data-size="sm"
                        ' . ($isChecked ? 'checked' : '') . '
                    >';
                }

                if (empty($row->data_field) || !isset($row->data_field[$field]) || $row->data_field[$field] === '' || $row->data_field[$field] === null) {
                    return '<span>-</span>';
                }

                $value = $row->data_field[$field];

                if (in_array($field, $coordinate_fields)) {
                    $c = parse_coordinate($value);
                    if (!$c) {
                        return '<span class="text-danger" title="Format koordinat tidak terbaca"><i class="fa fa-exclamation-triangle"></i> ' . e(\Illuminate\Support\Str::limit((string) $value, 30)) . '</span>';
                    }
                    $url = 'https://www.openstreetmap.org/?mlat=' . $c[0] . '&mlon=' . $c[1] . '#map=17/' . $c[0] . '/' . $c[1];
                    return '<a href="' . e($url) . '" target="_blank" rel="noopener" class="text-nowrap" title="Buka di OpenStreetMap"><i class="fa fa-map-marker text-danger"></i> '
                        . number_format($c[0], 5, '.', '') . ', ' . number_format($c[1], 5, '.', '') . '</a>';
                }

                // Bukan nomor WhatsApp yang dikenali: tampil sebagai teks biasa
                if (in_array($field, $whatsapp_fields)) {
                    $nomor = e(is_scalar($value) ? (string) $value : '-');
                    $url = whatsapp_url($value);
                    return $url
                        ? '<a href="' . $url . '" target="_blank" rel="noopener noreferrer" class="text-nowrap" title="Chat WhatsApp ke ' . $nomor . '"><i class="fab fa-whatsapp text-success" aria-hidden="true"></i> ' . $nomor . '</a>'
                        : '<span>' . $nomor . '</span>';
                }

                if (isset($summary_columns[$field]) || in_array($field, $currency_fields)) {
                    $isCurrency = in_array($field, $currency_fields) || (($summary_columns[$field]['type'] ?? '') === 'currency');
                    $prefix = $summary_columns[$field]['prefix'] ?? ($isCurrency ? 'Rp ' : '');
                    $num = parse_currency_number($value);
                    $isNegative = $num < 0;
                    $formatted = number_format(abs($num), 0, ',', '.');
                    $display = ($isNegative ? '-' : '') . $prefix . $formatted;
                    $colorClass = $isNegative ? 'text-danger' : 'text-dark';
                    return '<span class="font-weight-bold ' . $colorClass . ' dt-summary-cell" data-raw="' . $num . '">' . e($display) . '</span>';
                }

                if (is_string($value)) {
                    $value = utf8_clean($value);

                    // 🔗 0️⃣ Jika /media/ + ada nama file & ekstensi
                    if (str_starts_with($value, '/media/')) {

                        $filename = basename($value);

                        // Pastikan ada nama file + ekstensi (misal: file.jpg)
                        if (
                            $filename &&
                            str_contains($filename, '.') &&
                            preg_match('/^[^\/]+\.[a-zA-Z0-9]+$/', $filename)
                        ) {

                            // Cek media exists
                            if (media_exists($value)) {

                                $ext = strtolower(pathinfo($value, PATHINFO_EXTENSION));

                                return '<span
        data-media="' . e(media($value)->url()) . '"
        data-ext="' . e($ext) . '"
        data-tag="' . e(media_tag($value)) . '"
        class="badge badge-pill py-1 btn-view-media text-primary"
        style="border:1px solid green; cursor:pointer;">
        <i class="fa fa-eye "></i> Lihat : ' . str($ext)->upper() . '
    </span>';
                            }
                        }

                        // Tidak valid / tidak ada file
                        return '<span>-</span>';
                    }


                    if (
                        filter_var($value, FILTER_VALIDATE_URL)
                        || Str::startsWith($value, ['http://', 'https://', 'www.'])
                    ) {
                        // pastikan ada skema supaya klik bisa jalan
                        $url = Str::startsWith($value, ['http://', 'https://'])
                            ? $value
                            : 'https://' . $value;

                        return '<span class="badge badge-pill py-1" style="border:1px solid #006347;">
                <a title="' . e($url) . '" href="' . e($url) . '" target="_blank" rel="noopener noreferrer">
                    <i>' . e(Str::limit($value, 40)) . ' </i>
                    <i class="fa fa-link ms-1"></i>
                </a>
            </span>';
                    }

                    if (in_array($field, $badge_fields)) {
                        // Tampilkan sebagai badge jika tipe datanya array (pilihan)
                        $badgeColor = 'badge-primary';
                        $valLower = strtolower(trim($value));

                        if (in_array($valLower, ['selesai', 'sukses', 'aktif', 'active', 'success', 'done'])) {
                            $badgeColor = 'badge-success';
                        } elseif (in_array($valLower, ['diproses', 'pending', 'menunggu', 'waiting', 'progress'])) {
                            $badgeColor = 'badge-warning';
                        } elseif (in_array($valLower, ['batal', 'gagal', 'ditolak', 'cancel', 'failed', 'rejected'])) {
                            $badgeColor = 'badge-danger';
                        } elseif (in_array($valLower, ['baru', 'new', 'info'])) {
                            $badgeColor = 'badge-info';
                        }

                        return '<span class="badge badge-pill ' . $badgeColor . ' py-1 px-2" style="font-weight: 500;">
                                    ' . e($value) . '
                                </span>';
                    }
                    // 1️⃣ ISO 8601: Y-m-dTH:i
                    $dtValue = \DateTime::createFromFormat('Y-m-d\TH:i', $value);
                    if ($dtValue !== false) {
                        return '<small class="badge badge-pill py-1" style="border:1px solid green;">'
                            . $dtValue->format('d F Y H:i')
                            . '</small>';
                    }

                    // 2️⃣ Y-m-d H:i:s
                    $dtValue = \DateTime::createFromFormat('Y-m-d H:i:s', $value);
                    if ($dtValue !== false) {
                        return '<small class="badge badge-pill py-1" style="border:1px solid green;">'
                            . $dtValue->format('d F Y H:i')
                            . '</small>';
                    }

                    // 3️⃣ Y-m-d
                    $dtValue = \DateTime::createFromFormat('Y-m-d', $value);
                    if ($dtValue !== false) {
                        return '<small class="badge badge-pill py-1" style="border:1px solid green;">'
                            . $dtValue->format('d F Y')
                            . '</small>';
                    }
                }

                // Default
                if (is_array($value)) {
                    return '<span>' . e(implode(', ', array_map(fn($v) => is_scalar($v) ? (string) $v : json_encode($v), $value))) . '</span>';
                }
                return '<span>' . e(Str::limit(strip_tags((string) $value), 30)) . '</span>';
            });
        }

        $dt->addColumn('parents', function ($row) use ($current_module) {

            if (!$current_module->form->post_parent) {
                return '-';
            }

            $parents = [];

            if ($row->parent) {
                $parents[] = $row->parent;

                if ($row->parent->parent) {
                    $parents[] = $row->parent->parent;

                    if ($row->parent->parent->parent) {
                        $parents[] = $row->parent->parent->parent;
                    }
                }
            }

            if (empty($parents)) {
                return '-';
            }

            // Ambil parent terakhir (level tertinggi)
            $lastParent = reset($parents);

            $titles = collect($parents)
                ->pluck('title')
                ->map(fn($t) => utf8_clean($t))
                ->implode(' - ');

            return '<a href="' . admin_url($lastParent->type . '/' . $lastParent->id . '/edit') . '">'
                . $titles .
                '</a>';
        });
        $hasPrintLayout = !empty(is_array($current_module->datatable ?? null) ? ($current_module->datatable['print_layout'] ?? null) : ($current_module->datatable->print_layout ?? null));
        $bolehCetak = $hasPrintLayout && $this->canPrintDetail($pengguna, $current_module->name);
        $dt->addColumn('action', function ($row) use ($current_module, $bolehUbah, $bolehHapus, $bolehCetak, $pengguna) {
            $tombol = fn($judul, $ikon, $atribut, $kelas = '') => '<a class="pos-aksi ' . $kelas . '" title="' . $judul . '" aria-label="' . $judul . '" ' . $atribut . '><i class="fa ' . $ikon . '"></i></a>';
            $html = '';
            if ($row->trashed()) {
                if ($pengguna->isAdmin() && Route::has($row->type . '.restore')) {
                    $html .= $tombol('Pulihkan', 'fa-undo', 'href="' . route($row->type . '.restore', $row->id) . '" data-pulihkan');
                }
            } else {
                if ($current_module->web->detail && $row->status == 'publish') {
                    $html .= $tombol('Lihat di website', 'fa-external-link', 'href="' . e($row->link) . '" target="_blank" rel="noopener"');
                }
                if ($bolehCetak) {
                    $html .= $tombol('Cetak', 'fa-print', 'href="' . (Route::has($row->type . '.print_detail') ? route($row->type . '.print_detail', $row->id) : route('post.print_detail', $row->id)) . '" target="_blank"');
                }
                if ($bolehUbah) {
                    $html .= $tombol('Edit', 'fa-pencil', 'wire:navigate href="' . route($row->type . '.edit', $row->id) . '"');
                }
            }
            if ($bolehHapus) {
                $html .= $tombol($row->trashed() ? 'Hapus permanen' : 'Hapus', 'fa-trash-o', 'role="button" tabindex="0" data-hapus="' . route($row->type . '.destroyer', $row->id) . '" data-nama="' . e(Str::limit(strip_tags((string) $row->title), 80)) . '"' . ($row->trashed() ? ' data-permanen' : ''), 'bahaya');
            }

            return '<div class="pos-deret">' . $html . '</div>';
        });
        $dt->addColumn('checkbox', fn($row) => $bolehHapus || $bolehUbah
            ? '<input type="checkbox" name="id[]" value="' . $row->id . '" class="dt-checkbox" data-keadaan="' . ($row->trashed() ? 'sampah' : ($row->status == 'publish' ? 'publish' : 'draft')) . '"' . (strlen((string) $row->title) < 5 ? ' data-tanpa-judul' : '') . ' aria-label="Pilih ' . e(Str::limit(strip_tags((string) $row->title), 60)) . '">' : '');
        $dt->addColumn('status', function ($row) use ($bolehUbah) {
            if ($row->trashed()) {
                return '<span class="tnt-cap tnt-cap--inactive">Sampah</span>';
            }
            $terbit = $row->status == 'publish';
            if (!$bolehUbah) {
                return '<span class="tnt-cap ' . ($terbit ? 'tnt-cap--active' : 'tnt-cap--suspended') . '">' . ($terbit ? 'Terbit' : 'Draf') . '</span>';
            }
            $mati = strlen((string) $row->title) < 5;

            return '<label class="pos-saklar"' . ($mati ? ' title="Isi judulnya dulu sebelum diterbitkan"' : '') . '><input type="checkbox" class="toggle-status" data-id="' . $row->id . '" aria-label="Terbitkan" ' . ($terbit ? 'checked ' : '') . ($mati ? 'disabled' : '') . '><span></span><b>' . ($terbit ? 'Terbit' : 'Draf') . '</b></label>';
        });

        foreach (collect($childTypes ?? []) as $type) {

            $columnName = Str::snake($type) . '_count';

            $dt->addColumn($columnName, function ($row) use ($type) {

                return '<span class="pos-angka">' . $row->childs->where('type', str($type)->lower())->count() . '</span>';

            });

            $customColumns[] = $columnName; // simpan untuk rawColumns
        }
        $rawColumns = array_merge(
            [
                'id',
                'status',
                'checkbox',
                'created_at',
                'updated_at',
                'visited',
                'action',
                'title',
                'parents',
                'thumbnail'
            ],
            $customColumns // sudah bersih snake_case
        );

        if ($current_module->web->sortable ?? false) {
            $dt->addColumn('drag_handle', function ($row) {
                return '<span class="drag-handle text-secondary" style="cursor:move;" title="Tarik &amp; Lepas untuk mengubah urutan"><i class="fa fa-sort"></i></span>';
            });
            $rawColumns[] = 'drag_handle';
            $dt->setRowAttr([
                'data-id' => function ($row) {
                    return $row->id;
                },
                'draggable' => 'true',
                'style' => 'cursor: move;'
            ]);
        }

        $dt->rawColumns($rawColumns);
        $dt->orderColumn('visited', '-visited $1');
        $dt->orderColumn('updated_at', '-updated_at $1');
        $dt->orderColumn('created_at', '-created_at $1');
        $dt->only($rawColumns);

        // Add real-time counts
        $user = $req->user();
        $postType = get_post_type();
        $canSeeAll = $user->isAdmin() || !$user->hasRole($postType, 'admin', true);
        $countsQuery = \Leazycms\Web\Models\Post::whereType($postType)->withTenant()
            ->when(!$canSeeAll, fn($q) => $q->whereBelongsTo($user))
            ->withTrashed();

        $this->saringWebsite($countsQuery, $req);

        $counts = $countsQuery->whereIn('status', ['publish', 'draft'])->toBase()->selectRaw("
                SUM(deleted_at IS NULL) as semua,
                SUM(deleted_at IS NULL AND status = 'publish') as publish,
                SUM(deleted_at IS NULL AND status = 'draft') as draft,
                SUM(deleted_at IS NULL AND pinned IN ('Y', '1')) as disematkan,
                SUM(deleted_at IS NOT NULL) as sampah
            ")->first();
        $dt->with('counts', array_map('intval', (array) $counts));

        if (!empty($summary_columns)) {
            $dt->withQuery('summary', function ($filteredQuery = null) use ($summary_columns, $data) {
                $clone = $filteredQuery ? clone $filteredQuery : clone $data;
                if (method_exists($clone, 'getQuery')) {
                    $clone->getQuery()->offset = null;
                    $clone->getQuery()->limit = null;
                    $clone->getQuery()->orders = null;
                } else {
                    $clone->offset = null;
                    $clone->limit = null;
                    $clone->orders = null;
                }

                $table = (new \Leazycms\Web\Models\Post)->getTable();
                $records = $clone->select(["{$table}.id", "{$table}.data_field"])->get();

                $totals = [];
                foreach ($summary_columns as $f => $cfg) {
                    $totals[$f] = 0.0;
                }

                foreach ($records as $record) {
                    $df = $record->data_field;
                    if (is_string($df)) {
                        $df = json_decode($df, true) ?? [];
                    }
                    if (is_array($df)) {
                        foreach ($summary_columns as $f => $cfg) {
                            if (isset($df[$f])) {
                                $totals[$f] += parse_currency_number($df[$f]);
                            }
                        }
                    }
                }

                return $totals;
            });
        }

        return $dt->toJson(JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /**
     * Pastikan user boleh mengubah post: admin / punya role "admin" modul, atau pemilik post
     * yang memiliki role "update". Sebelumnya endpoint AJAX ini bisa dipakai user login
     * mana pun untuk mengubah post milik orang lain.
     */
    protected function authorizePostWrite(Request $request, Post $post): void
    {
        $user = $request->user();
        if ($user->isAdmin()) {
            return;
        }
        $canManageAll = !$user->hasRole($post->type, 'admin', true);
        $isOwner = (int) $post->user_id === (int) $user->id;
        abort_if(!$canManageAll && !$isOwner, 403, 'Akses terbatas');
        abort_if($user->hasRole($post->type, 'update', true), 403, 'Akses terbatas');
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'status' => 'required|string|max:50|alpha_dash',
        ]);
        $post = Post::findOrFail($request->id);
        $this->authorizePostWrite($request, $post);
        if ($post->type === 'banner' && $request->status === 'publish' && $kurang = BannerPosition::kurang($post)) {
            return response()->json(['message' => $kurang . '.'], 422);
        }

        $post->status = $request->status;
        $post->save();
        $this->recache($post->type, $post->tenant_id);
        return response()->json(['success' => true]);
    }

    public function updateToggleField(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'field' => 'required|string',
            'value' => 'required',
        ]);

        $post = Post::findOrFail($request->id);
        $this->authorizePostWrite($request, $post);

        $fieldKey = _us($request->field);

        $module = get_module($post->type);
        $moduleCustomFields = is_array($module?->form?->custom_field ?? null) ? $module->form->custom_field : [];
        if (!empty($moduleCustomFields)) {
            $allowedToggleFields = collect($moduleCustomFields)
                ->filter(function ($cf) {
                    $meta = $cf[1] ?? null;
                    $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                    return $type === 'toggle';
                })
                ->pluck(0)
                ->map(fn($label) => _us($label))
                ->values()
                ->all();

            if (!in_array($fieldKey, $allowedToggleFields)) {
                return response()->json(['success' => false, 'message' => 'Field bukan bertipe toggle.'], 422);
            }
        }

        $onText = 'True';
        $offText = 'False';
        if (!empty($moduleCustomFields)) {
            foreach ($moduleCustomFields as $cf) {
                if (_us($cf[0] ?? '') === $fieldKey) {
                    $meta = $cf[1] ?? null;
                    $onText = is_array($meta) ? ($meta['on'] ?? 'True') : ($meta->on ?? 'True');
                    $offText = is_array($meta) ? ($meta['off'] ?? 'False') : ($meta->off ?? 'False');
                    break;
                }
            }
        }

        $val = $request->value;
        $valLower = strtolower(trim((string) $val));
        $onLower = strtolower(trim((string) $onText));
        $boolVal = (in_array($valLower, ['true', '1', 'on', 'yes', $onLower], true) || $val === true || $val === 1) ? 'true' : 'false';

        $data_field = $post->data_field ?? [];
        if (!is_array($data_field)) {
            $data_field = (array) $data_field;
        }

        $data_field[$fieldKey] = $boolVal;
        if (Auth::check()) {
            $data_field['last_editor'] = Auth::user()->name;
        }

        $post->data_field = $data_field;
        $post->save();

        $this->recache($post->type);

        return response()->json([
            'success' => true,
            'field' => $fieldKey,
            'value' => $boolVal,
            'label' => $boolVal === 'true' ? $onText : $offText
        ]);
    }

    public function updateDateSelectorField(Request $request)
    {
        $request->validate([
            'id' => 'required',
            'field' => 'required|string',
        ]);

        $post = Post::findOrFail($request->id);
        $this->authorizePostWrite($request, $post);
        $fieldKey = _us($request->field);

        $module = get_module($post->type);
        $moduleCustomFields = is_array($module?->form?->custom_field ?? null) ? $module->form->custom_field : [];

        if (!empty($moduleCustomFields)) {
            $allowedFields = collect($moduleCustomFields)
                ->filter(function ($cf) {
                    $meta = $cf[1] ?? null;
                    $type = is_array($meta) ? ($meta['type'] ?? null) : (is_object($meta) ? ($meta->type ?? null) : null);
                    return $type === 'date-selector';
                })
                ->pluck(0)
                ->map(fn($label) => _us($label))
                ->values()
                ->all();

            if (!in_array($fieldKey, $allowedFields)) {
                return response()->json(['success' => false, 'message' => 'Field bukan bertipe date-selector.'], 422);
            }
        }

        $rawVal = $request->input('value', []);
        if (is_string($rawVal)) {
            if (str_starts_with(trim($rawVal), '[') && str_ends_with(trim($rawVal), ']')) {
                $decoded = json_decode($rawVal, true);
                $rawVal = is_array($decoded) ? $decoded : [$rawVal];
            } elseif (strlen(trim($rawVal)) > 0) {
                $rawVal = [$rawVal];
            } else {
                $rawVal = [];
            }
        } elseif (!is_array($rawVal)) {
            $rawVal = [];
        }

        $val = [];
        foreach ($rawVal as $item) {
            if (is_string($item) || is_numeric($item)) {
                $itemClean = trim(strip_tags((string) $item));
                if ($itemClean !== '') {
                    $val[] = $itemClean;
                }
            }
        }
        $val = array_values(array_unique($val));

        $data_field = $post->data_field ?? [];
        if (!is_array($data_field)) {
            $data_field = (array) $data_field;
        }

        $data_field[$fieldKey] = $val;

        if (Auth::check()) {
            $data_field['last_editor'] = Auth::user()->name;
        }

        $post->data_field = $data_field;
        $post->save();

        $this->recache($post->type);

        return response()->json([
            'success' => true,
            'message' => 'Tanggal berhasil diperbarui!',
            'field' => $fieldKey,
            'value' => $val,
            'count' => count($val)
        ]);
    }
    protected function processBulkActionItems($baseQuery, string $action): array
    {
        $posts = (clone $baseQuery)->get(['id', 'title', 'status', 'deleted_at']);
        $titles = $posts->map(fn($p) => $p->title ?: ('#' . $p->id))->values()->all();

        switch ($action) {
            case 'delete':
                foreach ($posts as $post) {
                    if ($post->trashed() || (empty($post->title) && $post->status == 'draft')) {
                        $post->forceDelete();
                    } else {
                        $post->delete();
                    }
                }
                break;
            case 'draft':
            case 'publish':
                $baseQuery->update(['status' => $action, 'deleted_at' => null]);
                break;
        }

        return $titles;
    }

    function bulkaction(Request $request)
    {
        $ids = $request->id;
        $action = $request->action;
        $step = $request->input('step');
        $postType = get_post_type();

        if ($action === 'delete_all') {
            return $this->deleteAll($request);
        }

        if ($action === 'delete' && $request->user()->hasRole($postType, 'delete')) {
            return response()->json(['message' => 'Akses terbatas.'], 403);
        }

        if (in_array($action, ['publish', 'draft'], true) && !$request->user()->isAdmin() && $request->user()->hasRole($postType, 'update', true)) {
            return response()->json(['message' => 'Akses terbatas.'], 403);
        }

        if ($step === 'finish') {
            $this->recache($postType);
            return response()->json(['success' => true, 'message' => 'Success'], 200);
        }

        if (is_array($ids) && count($ids) > 0) {
            @ini_set('max_execution_time', '300');
            @set_time_limit(300);
            @ini_set('memory_limit', '512M');
            \Illuminate\Support\Facades\DB::disableQueryLog();

            $baseQuery = query()->withTrashed()->onType($postType)->whereIn('id', $ids);
            if (!$request->user()->isAdmin()) {
                $baseQuery->whereBelongsTo($request->user());
            }

            $titles = $this->processBulkActionItems($baseQuery, (string) $action);

            if ($step === 'batch') {
                return response()->json([
                    'success' => true,
                    'processed' => count($titles),
                    'titles' => $titles,
                ], 200);
            }

            $this->recache($postType);
            return response()->json(['message' => 'Success'], 200);
        }

        return response()->json(['message' => 'No files selected.'], 400);
    }

    /**
     * Bangun query dasar untuk operasi massal (deleteAll / restoreAll) berdasarkan hak akses dan filter aktif.
     */
    protected function buildMassActionQuery(Request $request, string $postType, string $scope = 'all', ?string $forcedStatus = null)
    {
        $query = query()->withTrashed()->onType($postType);

        if (!$request->user()->isAdmin()) {
            $query->whereBelongsTo($request->user());
        }

        if ($scope === 'filtered') {
            return $this->saringDaftar($query->withTenant()->whereIn('status', ['publish', 'draft']), $request, $forcedStatus);
        }
        $this->saringWebsite($query, $request);
        if ($forcedStatus === 'sampah') {
            $query->onlyTrashed();
        }

        return $query;
    }

    /**
     * Menjalankan operasi massal per batch (init/batch/finish) atau langsung untuk fallback legacy.
     */
    protected function handleBatchPostOperation(
        Request $request,
        string $postType,
        $targetQuery,
        int $defaultBatchSize,
        callable $itemHandler,
        callable $legacyMessageFormatter
    ) {
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');
        \Illuminate\Support\Facades\DB::disableQueryLog();

        $action = $request->input('action');

        if ($action === 'init') {
            $total = (clone $targetQuery)->count();
            return response()->json([
                'success' => true,
                'total' => $total,
                'batch_size' => $defaultBatchSize,
            ]);
        }

        if ($action === 'batch') {
            $batchSize = max(1, min(200, (int) $request->input('batch_size', $defaultBatchSize)));
            $posts = (clone $targetQuery)->orderBy('id')->limit($batchSize)->get();
            $processed = 0;
            $titles = [];

            foreach ($posts as $post) {
                $titles[] = $post->title ?: ('#' . $post->id);
                $itemHandler($post);
                $processed++;
            }

            $remaining = (clone $targetQuery)->count();

            return response()->json([
                'success' => true,
                'processed' => $processed,
                'remaining' => $remaining,
                'has_more' => $remaining > 0 && $processed > 0,
                'titles' => $titles,
            ]);
        }

        if ($action === 'finish') {
            $this->recache($postType);
            return response()->json([
                'success' => true,
                'message' => 'Cache modul diperbarui.',
            ]);
        }

        $totalProcessed = 0;
        (clone $targetQuery)->chunkById(200, function ($posts) use (&$totalProcessed, $itemHandler) {
            foreach ($posts as $post) {
                $itemHandler($post);
                $totalProcessed++;
            }
        });

        $this->recache($postType);

        return response()->json([
            'success' => true,
            'message' => $legacyMessageFormatter($totalProcessed),
            'total' => $totalProcessed,
        ]);
    }

    public function deleteAll(Request $request)
    {
        $postType = get_post_type();
        if ($request->user()->hasRole($postType, 'delete')) {
            return response()->json(['message' => 'Akses terbatas.'], 403);
        }

        $deleteType = $request->input('delete_type', 'trash'); // 'trash' atau 'permanent'
        $scope = $request->input('scope', 'all'); // 'all' atau 'filtered'

        $targetQuery = $this->buildMassActionQuery($request, $postType, $scope);
        if ($deleteType !== 'permanent') {
            $targetQuery->whereNull('deleted_at');
        }

        $batchSize = $deleteType === 'permanent' ? 20 : 40;
        $actionText = $deleteType === 'permanent' ? 'secara permanen' : 'ke kotak sampah';

        return $this->handleBatchPostOperation(
            $request,
            $postType,
            $targetQuery,
            $batchSize,
            function ($post) use ($deleteType) {
                if ($deleteType === 'permanent') {
                    $post->forceDelete();
                } else {
                    $post->delete();
                }
            },
            fn($total) => "Berhasil menghapus {$total} data {$actionText}."
        );
    }

    public function restoreAll(Request $request)
    {
        $postType = get_post_type();
        if ($request->user()->hasRole($postType, 'delete')) {
            return response()->json(['message' => 'Akses terbatas.'], 403);
        }

        $scope = $request->input('scope', 'all'); // 'all' atau 'filtered'
        $restoreStatus = $request->input('restore_status', 'draft');
        if (!in_array($restoreStatus, ['draft', 'publish', 'keep'], true)) {
            $restoreStatus = 'draft';
        }

        $targetQuery = $this->buildMassActionQuery($request, $postType, $scope, 'sampah')->onlyTrashed();

        return $this->handleBatchPostOperation(
            $request,
            $postType,
            $targetQuery,
            30,
            function ($post) use ($restoreStatus) {
                if ($restoreStatus !== 'keep') {
                    $post->status = $restoreStatus;
                }
                $post->restore();
            },
            fn($total) => "Berhasil memulihkan {$total} data dari kotak sampah."
        );
    }

    public function reorder(Request $request)
    {
        $postType = get_post_type();
        $request->user()->hasRole($postType, 'update');
        $order = $request->input('order');
        $startOffset = (int) $request->input('start_offset', 0);

        if (is_array($order) && count($order) > 0) {
            $milikku = !$request->user()->isAdmin() && $request->user()->hasRole($postType, 'admin', true);
            foreach (array_values($order) as $index => $id) {
                Post::where('id', $id)->whereType($postType)->when($milikku, fn($q) => $q->whereBelongsTo($request->user()))
                    ->update(['sort' => $startOffset + $index + 1]);
            }
            if ($postType) {
                $this->recache($postType, Post::where('id', head($order))->value('tenant_id'));
            }
            return response()->json(['success' => true, 'message' => 'Urutan data berhasil diperbarui']);
        }
        return response()->json(['success' => false, 'message' => 'Data order tidak valid'], 400);
    }

    public function syncDummy(Request $request)
    {
        admin_only();
        @ini_set('max_execution_time', '300');
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');
        \Illuminate\Support\Facades\DB::disableQueryLog();

        $currentType = get_post_type();
        $userId = $request->user()->id ?? 1;
        $module = current_module();
        $dummyFile = DummyGenerator::getDummyFilePath($currentType);

        $action = $request->input('action');

        if ($action === 'init') {
            try {
                $result = DummyGenerator::prepareTasks($currentType, $module, $dummyFile, $userId);
                return response()->json(array_merge(['success' => true], $result));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Dummy sync init error: " . $e->getMessage(), [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menginisialisasi sinkronisasi: ' . $e->getMessage()
                ], 500);
            }
        }

        if ($action === 'batch') {
            try {
                $mode = $request->input('mode');
                $syncId = $request->input('sync_id');
                $batchIndex = $request->input('batch_index');

                if ($mode === 'server' || ($syncId && $batchIndex !== null)) {
                    $items = DummyGenerator::getSyncBatch($syncId, $batchIndex);
                } else {
                    $items = $request->input('items', []);
                }

                $processed = DummyGenerator::processBatch($items, $currentType, $userId);
                $titles = [];
                if (is_array($items)) {
                    foreach ($items as $it) {
                        $titles[] = $it['title'] ?? 'Data dummy';
                    }
                }

                return response()->json([
                    'success' => true,
                    'processed' => $processed,
                    'titles' => $titles,
                    'message' => 'Berhasil memproses ' . $processed . ' data'
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("Dummy sync batch error: " . $e->getMessage(), [
                    'sync_id' => $request->input('sync_id'),
                    'batch_index' => $request->input('batch_index'),
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memproses batch: ' . $e->getMessage()
                ], 500);
            }
        }

        if ($action === 'finish') {
            $syncId = $request->input('sync_id');
            if ($syncId) {
                DummyGenerator::cleanupSyncBatches($syncId);
            }
            if ($currentType) {
                $this->recache($currentType);
            }
            return response()->json([
                'success' => true,
                'message' => 'Data dummy berhasil disinkronisasi'
            ]);
        }

        if ($action === 'cancel') {
            $syncId = $request->input('sync_id');
            if ($syncId) {
                DummyGenerator::cleanupSyncBatches($syncId);
            }
            return response()->json([
                'success' => true,
                'message' => 'Sinkronisasi dibatalkan'
            ]);
        }

        $typesProcessed = DummyGenerator::syncFromJson($dummyFile, $userId, $currentType);

        // Smart Dummy Generator (Fallback)
        if ($currentType && !Post::onType($currentType)->exists()) {
            DummyGenerator::generateFallback($currentType, $module, $userId);
            $typesProcessed[$currentType] = true;
        }

        foreach (array_keys($typesProcessed) as $typeProcessed) {
            $this->recache($typeProcessed);
        }

        return response()->json(['success' => true, 'message' => 'Data dummy berhasil disinkronisasi']);
    }
}
