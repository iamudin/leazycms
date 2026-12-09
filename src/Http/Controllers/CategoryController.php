<?php
namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Leazycms\Web\Models\Category;
use Yajra\DataTables\DataTables;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth')
        ];
    }
    public function index(Request $request)
    {
        $request->user()->hasRole('category' . get_post_type(), __FUNCTION__);
        $dothing = !$request->user()->hasRole('category' . get_post_type(), 'create', 'noredirect') ? true : false;
        $categories = Category::whereType(get_post_type())
            ->withCount('posts')
            ->orderBy('sort')
            ->when(config('modules.multisite_enabled'), function ($q) {
                return $q->withTenant();
            })
            ->get();
        return view('cms::backend.categories.index', [
            'category' => null,
            'categories' => $categories,
            'dothing' => $dothing,
        ]);
    }
    public function datatable(Request $request)
    {
        $isMainDomain = is_main_domain();
        $data = Category::whereType(get_post_type())->withCount('posts')->orderBy('sort');
        if (config('modules.multisite_enabled')) {
            $data = $data->withTenant();
        }
        return DataTables::of($data)
            ->addIndexColumn()
            ->filter(function ($instance) use ($request) {

                if ($search = $request->search) {
                    if (config('modules.multisite_enabled')) {
                        $instance->whereHas('tenant', function ($query) use ($search) {
                            $query->where('domain', 'like', "{$search}%");
                        });
                    } else {
                        $instance->whereHas('name', 'like', "%{$search}%");
                    }
                }
            })
            ->addColumn('action', function ($row) {
                $btn = '<div class="btn-group">';
                if ($row->status == 'publish' && $row->posts_count > 0) {
                    $btn .= '<a target="_blank" href="' . url($row->url) . '"  class="btn btn-info btn-sm"><i class="fa fa-globe"></i></a>';
                }
                $btn .= auth()->user()->isAdmin() || !auth()->user()->hasRole('category' . $row->type, 'update', true) ? '<a href="javascript:void(0)" onclick="editCategory(\'' . route(get_post_type() . '.category.edit', $row->id) . '\')" class="btn btn-warning btn-sm"><i class="fa fa-edit"></i></a>' : null;
                $btn .= !$row->posts()->exists() ? '<button onclick="deleteAlert(\'' . route(get_post_type() . '.category.destroy', $row->id) . '\')" class="btn btn-danger btn-sm"> <i class="fa fa-trash"></i> </button>' : '';
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('name', function ($row) {
                return '<span class="text-primary">' . $row->name . '</span>';
            })
            ->addColumn('thumbnail', function ($row) {
                return '<img class="rounded lazyload" src="/shimmer.gif" style="width:100%" data-src="' . $row->thumbnail . '?size=small"/>';
            })
            ->addColumn('status', function ($row) {
                return $row->status == 'publish' ? '<span class="badge badge-success">Publish</span>' : '<span class="badge badge-secondary">Draft</span>';
            })
            ->addColumn('created_at', function ($row) use ($isMainDomain) {
                return "<small>" . $row->created_at->translatedFormat('d F Y H:i') . "</small>" . (config('modules.multisite_enabled') && $isMainDomain ? '<br><small>' . $row->tenant?->domain . '</small>' : '');

            })
            ->rawColumns(['action', 'name', 'thumbnail', 'status', 'created_at'])
            ->toJson();
    }
    public function create(Request $request)
    {
        return to_route(get_post_type() . '.category');
    }
    public function store(Request $request)
    {
        $request->user()->hasRole('category' . get_post_type(), 'create');
        $role = config('modules.multisite_enabled') ? Rule::unique('categories')->where('type', get_post_type())->where('tenant_id', tenant()->id) : Rule::unique('categories')->where('type', get_post_type());
        $data = $request->validate([
            'name' => 'required|max:100|min:3|string|regex:/^[0-9a-zA-Z\s\p{P}]+$/u|' . $role,
            'icon' => 'nullable|string',
            'sort' => 'nullable|numeric',
            'description' => 'nullable|string|regex:/^[a-zA-Z\s\p{P}]+$/u|max:200|',
            'status' => 'required|string|in:publish,draft',
        ],[
           
            'name.unique'=>'Nama Sudah digunakan'
        ]);
        $data['slug'] = $slug = str($request->name)->slug();
        $data['type'] = get_post_type();
        $data['url'] = get_post_type() . '/category/' . $slug;
        $data = Category::create($data);
        if ($request->hasFile('icon')) {
            $fname = $data->addFile([
                'file' => $request->file('icon'),
                'puprose' => 'categoryicon_' . $data->id,
                'mime_type' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif']
            ]);
            $data->update([
                'icon' => $fname

            ]);
        }
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
                'message' => 'Kategori berhasil ditambahkan'
            ]);
        }
        return back()->with('success', 'Kategori ' . current_module()->title . ' berhasil ditambah');
    }
    public function edit(Request $request, Category $category)
    {
        $request->user()->hasRole('category' . get_post_type(), 'update');
        $dothing = !$request->user()->hasRole('category' . get_post_type(), 'update', 'noredirect') ? true : false;
        
        $categories = Category::whereType(get_post_type())
            ->withCount('posts')
            ->orderBy('sort')
            ->when(config('modules.multisite_enabled'), function ($q) {
                return $q->withTenant();
            })
            ->get();

        return view('cms::backend.categories.index', ['category' => $category, 'dothing' => $dothing, 'categories' => $categories]);
    }
    public function update(Request $request, Category $category)
    {
        $request->user()->hasRole('category' . get_post_type(), 'update');
        $role = config('modules.multisite_enabled') ? Rule::unique('categories')->where('type', get_post_type())->where('tenant_id', tenant()->id)->ignore($category->id) : Rule::unique('categories')->where('type', get_post_type())->ignore($category->id);
        $data = $request->validate([
            'name' => 'required|max:100|min:3|string|' . $role,
            'icon' => 'nullable|string',
            'sort' => 'nullable|numeric',
            'description' => 'max:200|nullable|string|regex:/^[a-zA-Z\s\p{P}]+$/u',
            'status' => 'required|string|in:publish,draft',
        ]);
        $data['slug'] = $slug = str($request->name)->slug();
        $data['type'] = get_post_type();
        $data['url'] = get_post_type() . '/category/' . $slug;
        if ($request->hasFile('icon')) {
            $fname = $category->addFile([
                'file' => $request->file('icon'),
                'puprose' => 'categoryicon_' . $category->id,
                'mime_type' => ['image/jpeg', 'image/png','image/webp','image/gif']
            ]);
            $data['icon'] = $fname;
        } elseif ($request->has('icon') && is_string($request->icon)) {
            $data['icon'] = strip_tags($request->icon);
        }
        $category->update($data);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $category->fresh(),
                'message' => 'Kategori berhasil diperbarui'
            ]);
        }

        return to_route(get_post_type() . '.category')->with('success', 'Kategori ' . current_module()->title . ' berhasil diperbarui');
    }
    public function destroy(Request $request, Category $category)
    {
        if (!$request->user()->hasRole('category' . get_post_type(), 'delete')) {
            $category->forceDelete();
        }
    }

    public function bulkDelete(Request $request)
    {
        if ($request->user()->hasRole('category' . get_post_type(), 'delete')) {
            return response()->json([
                'success' => false,
                'message' => 'Akses terbatas.'
            ], 403);
        }

        $ids = $request->input('ids', []);

        if (!is_array($ids) || count($ids) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada kategori yang dipilih.'
            ], 400);
        }

        $categories = Category::whereIn('id', $ids)
            ->whereType(get_post_type())
            ->withCount('posts')
            ->get();

        $deleted = 0;
        $skipped = 0;

        foreach ($categories as $category) {
            if ($category->posts_count == 0 && !$category->posts()->exists()) {
                $category->forceDelete();
                $deleted++;
            } else {
                $skipped++;
            }
        }

        return response()->json([
            'success' => true,
            'deleted' => $deleted,
            'skipped' => $skipped,
            'message' => $deleted . ' kategori berhasil dihapus.' . ($skipped > 0 ? ' ' . $skipped . ' kategori dilewati karena memiliki data terkait.' : '')
        ]);
    }

    public function reorder(Request $request)
    {
        $postType = get_post_type();
        $request->user()->hasRole('category' . $postType, 'update');
        $order = $request->input('order');
        $startOffset = (int) $request->input('start_offset', 0);

        if (is_array($order) && count($order) > 0) {
            foreach ($order as $index => $id) {
                Category::where('id', $id)->update(['sort' => $startOffset + $index + 1]);
            }
            return response()->json([
                'success' => true,
                'message' => 'Urutan kategori berhasil diperbarui'
            ]);
        }
        return response()->json([
            'success' => false,
            'message' => 'Data order tidak valid'
        ], 400);
    }
}

