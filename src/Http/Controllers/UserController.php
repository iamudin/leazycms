<?php

namespace Leazycms\Web\Http\Controllers;

use Closure;
use Illuminate\Http\Request;
use Leazycms\Web\Models\Role;
use Leazycms\Web\Models\User;
use Illuminate\Validation\Rule;
use Yajra\DataTables\DataTables;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Routing\Controllers\HasMiddleware;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function (Request $request, Closure $next) {
                if (!$request->user()->isAdmin() && !Route::is('user.account')) {
                    return redirect()->route('panel.dashboard')->send()->with('danger', 'Akses hanya admin');
                }
                if (!Route::is('user.account') && config('modules.multisite_enabled') && !is_main_domain()) {
                    $allowManageUser = in_array(get_option('allow_manage_user'), ['1', 1, 'true', true, 'Y', 'y'], true);
                    if (!$allowManageUser) {
                        return redirect()->route('panel.dashboard')->send()->with('danger', 'Fitur pengelolaan pengguna dinonaktifkan untuk tenant ini.');
                    }
                }
                return $next($request);
            },
        ];
    }
    public function index()
    {
        return view('cms::backend.users.index');
    }
    public function account(Request $request)
    {
        $user = $request->user();
        if ($request->isMethod('post')) {
            $photoRule = $request->hasFile('photo') ? 'nullable|file|mimetypes:image/jpeg,image/png,image/webp' : 'nullable|string';

            $data = $request->validate([
                'photo' => $photoRule,
                'name' => 'required|string',
                'username' => 'required|string|min:5|regex:/^[0-9a-zA-Z\p{P}]+$/u|' . Rule::unique('users')->ignore($user->id),
                'email' => 'required|string|regex:/^[0-9a-zA-Z\p{P}]+$/u|' . Rule::unique('users')->ignore($user->id),
                'password' => 'nullable|string|confirmed|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/',
            ], [
                'password.regex' => 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol ($@!%*?&).'
            ]);

            // Jika user mengganti email lewat form profil akun, null-kan kembali email_verified_at
            if (strtolower(trim($request->email)) !== strtolower(trim($user->email))) {
                $data['email_verified_at'] = null;
            }

            if ($user->isAdmin() && is_main_domain()) {
                \Leazycms\Web\Models\Option::updateOrCreate([
                    'name' => 'allow_multi_login',
                ], [
                    'value' => $request->has('allow_multi_login') ? "1" : "0",
                ]);
                if (config('modules.multisite_enabled')) {
                    \Cache::forget('tenant:' . tenant()->domain . ':options');
                }
            }
            $data['photo'] = $user->photo;
            $request['media'] = $user->photo;

            if ($request->hasFile('photo')) {
                $data['photo'] = $user->addFile(['file' => $request->file('photo'), 'purpose' => 'author_photo', 'mime_type' => ['image/png', 'image/jpeg', 'image/webp']]);
            } elseif ($request->has('photo') && is_string($request->photo)) {
                $data['photo'] = strip_tags($request->photo);
            }

            if ($pass = $request->password) {
                $data['password'] = bcrypt($pass);
            } else {
                $data['password'] = $user->password;
            }

            User::findOrFail($user->id)->update($data);
            return back()->with('success', 'Berhasil perbarui Akun');
        }
        return view(
            'cms::backend.users.account',
            ['user' => $user]
        );
    }
    public function datatable(Request $request)
    {
        $data = User::withTenant()->withCount('posts')->where('id', '!=', Auth::user()->id)->whereNotNull('host')->whereIn('level', array_merge($this->all_role()->toArray(), ['admin']))->latest();
        if (app()->has('tenant') && !is_main_domain()) {
            $data->where(function ($q) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', tenant()->id);
            });
        }
        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('action', function ($row) {
                $btn = '<div class="btn-group">';
                $btn .= '<a target="_blank" href="' . url($row->url ?? '/') . '"  class="btn btn-info btn-sm"><i class="fa fa-globe"></i></a>';

                $btn .= '<a wire:navigate href="' . route('user.edit', $row->id) . '"  class="btn btn-warning btn-sm"><i class="fa fa-pencil"></i></a>';
                $btn .= $row->posts->count() == 0 ? '<button onclick="deleteAlert(\'' . route('user.destroy', $row->id) . '\')" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>' : '';
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('name', function ($row) {
                return '<span class="text-primary">' . $row->name . '</span><br><small class="text-muted">' . $row->email . '</small>';
            })
            ->addColumn('last_login_data', function ($row) {
                return '<small><code>Waktu :' . $row->last_login_at?->diffForHumans() . '<br>IP : ' . $row?->last_login_ip . '</code></small>';
            })
            ->addColumn('role', function ($row) {
                $dom = get_domain_extension($row->level);
                return str($row->level)->upper() . ($dom ? '<br><span class="badge badge-warning">' . $dom . '/login</span>' : null);
            })
            ->addColumn('username', function ($row) {
                return $row->username;
            })
            ->addColumn('status', function ($row) {
                $active = '<span class="badge bg-success text-white">Aktif</span>';
                $nonactive = '<span class="badge bg-danger text-white">Diblokir</span>';
                return $row->status == 'active' ? $active : $nonactive;
            })
            ->addColumn('photo', function ($row) {
                return '<img src="' . $row->photo_user . '" height="50" class="rounded">';
            })
            ->addColumn('tenant', function ($row) {
                return config('modules.multisite_enabled') ? $row->tenant->domain ?? 'Main Domain' : 'Main Domain';
            })
            ->rawColumns(['action', 'last_login_data', 'name', 'status', 'photo', 'role', 'username', 'tenant'])
            ->toJson();
    }
    public function create()
    {

        return view('cms::backend.users.form', ['roles' => $this->all_role(), 'user' => null]);
    }
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|regex:/^[a-zA-Z\s\p{P}]+$/u|max:100',
            'foto' => 'nullable|mimetypes:image/jpeg,image/png',
            'email' => 'required|email|max:50|' . Rule::unique('users'),
            'username' => 'required|string|min:5|regex:/^[a-zA-Z\p{P}]+$/u|max:20|' . Rule::unique('users'),
            'status' => 'required|string|in:active,blocked',
            'level' => 'required|string|in:' . implode(',', $this->all_role()->toArray()),
            'password' => 'required|string|confirmed|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/',
        ], [
            'password.regex' => 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol ($@!%*?&).'
        ]);
        $data['slug'] = $slug = str($request->name)->slug();
        $data['url'] = 'author/' . $slug;
        $data['level'] = $request->level;
        $data['password'] = bcrypt($request->password);
        $data['host'] = $request->getHost();

        $data = User::create($data);
        if ($request->hasFile('photo')) {
            $data->update(['photo' => $data->addFile(['file' => $request->file('photo'), 'purpose' => 'author_photo', 'mime_type' => ['image/png', 'image/jpeg']])]);
        }
        return to_route('user.edit', $data->id)->with('success', 'User berhasil ditambah');
    }
    function all_role(): object
    {
        $role = collect(explode(",", get_option('roles')))
            ->map(fn($r) => trim($r)) // buang spasi ekstra
            ->filter()                // hapus nilai kosong
            ->values();              // reset index

        if ($role->isEmpty()) {
            $role = collect(['operator']);
        } elseif (!$role->contains('operator')) {
            $role->push('operator');
        }
        return $role;
    }

    public function edit($id)
    {

        $user = User::find($id);
        if (is_null($user)) {
            return to_route('user')->with('danger', 'User tidak ditemukan');
        }

        if (config('modules.multisite_enabled')) {
            if (!is_main_domain()) {
                if (is_null($user->host) || $user->host != tenant()->domain || $user->level == 'admin') {
                    return to_route('user')->with('danger', 'User tidak ditemukan');
                }
            }
        } else {
            if (is_null($user->host) || $user->host != parse_url(main_domain(), PHP_URL_HOST) || $user->level == 'admin') {
                return to_route('user')->with('danger', 'User tidak ditemukan');
            }
        }
        return view('cms::backend.users.form', ['user' => $user, 'roles' => $this->all_role()]);
    }
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => 'required|string|regex:/^[a-zA-Z\s\p{P}]+$/u|max:100',
            'foto' => 'nullable|mimetypes:image/jpeg,image/png,image/webp',
            'email' => 'required|email|max:50|' . Rule::unique('users')->ignore($user->id),
            'username' => 'required|string|min:5|max:20|regex:/^[a-zA-Z\p{P}]+$/u|' . Rule::unique('users')->ignore($user->id),
            'status' => 'required|string|in:active,blocked',
            'level' => 'required|string|in:' . implode(',', $this->all_role()->toArray()),
            'password' => 'nullable|string|confirmed|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[$@$!%*?&])[A-Za-z\d$@$!%*?&]+$/',
        ], [
            'password.regex' => 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol ($@!%*?&).'
        ]);
        $data['slug'] = $slug = str($request->name)->slug();
        $data['url'] = 'author/' . $slug;
        $data['host'] = $request->getHost();
        $data['password'] = $user->password;
        if ($request->password) {
            $data['password'] = bcrypt($request->password);
        }
        $request['media'] = $user->photo;
        if (empty($user->host)) {
            return back()->with('danger', 'User tidak valid');
        }
        $user->update($data);
        if ($request->hasFile('photo')) {
            $user->update(['photo' => $user->addFile(['file' => $request->file('photo'), 'purpose' => 'author_photo', 'mime_type' => ['image/png', 'image/jpeg']])]);
        } elseif ($request->has('photo') && is_string($request->photo)) {
            $user->update(['photo' => strip_tags($request->photo)]);
        }
        return back()->with('success', 'User  berhasil diupdate');
    }
    public function destroy(User $user)
    {
        $user->delete();
    }

    public function roleIndex()
    {
        $role = Role::get();
        $roles = collect(explode(',', get_option('roles')))
            ->filter()
            ->map(fn($r) => trim($r))
            ->values();

        // Jika kosong, isi dengan ['operator']
        if ($roles->isEmpty()) {
            $roles = collect(['operator']);
        }

        // Jika tidak mengandung 'operator', tambahkan
        if (!$roles->contains('operator')) {
            $roles->push('operator');
        }
        return view('cms::backend.users.role', compact('role', 'roles'));
    }
    public function roleUpdate(Request $request)
    {
        $role = array();
        foreach ($request->except('_token') as $key => $r) {
            $data = explode('_', $key);
            foreach ($data as $n => $r) {
                if ($n == 0) {
                    $k['level'] = $r;
                } elseif ($n == 1) {
                    $k['module'] = $r;
                } else {
                    $k['action'] = $r;
                }
            }
            array_push($role, $k);
        }
        Role::whereNotNull('id')->delete();
        foreach ($role as $r) {
            Role::create($r);
        }
        return back()->with('success', 'Hak akses diperbarui');
    }
}
