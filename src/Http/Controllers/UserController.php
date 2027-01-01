<?php

namespace Leazycms\Web\Http\Controllers;

use Closure;
use Leazycms\Web\Support\RoleList;
use Illuminate\Http\Request;
use Leazycms\Web\Models\Role;
use Leazycms\Web\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Http\Controllers\Controller;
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
                    deny_access('Akses hanya admin');
                }
                if (!Route::is('user.account') && config('modules.multisite_enabled') && !is_main_domain()) {
                    $allowManageUser = in_array(get_option('allow_manage_user'), ['1', 1, 'true', true, 'Y', 'y'], true);
                    if (!$allowManageUser) {
                        deny_access('Pengelolaan pengguna tidak diaktifkan untuk website ini.');
                    }
                }
                return $next($request);
            },
        ];
    }
    // ── Daftar pengguna ──

    public function index(Request $request)
    {
        $utama = config('modules.multisite_enabled') && is_main_domain();
        $saring = [
            'cari' => trim($request->string('cari')->toString()),
            'role' => $request->string('role')->toString(),
            'status' => $request->string('status')->toString(),
            'website' => $utama ? $request->string('website')->toString() : '',
        ];
        $role = $utama ? RoleList::semua() : RoleList::untuk(RoleList::kini());

        $dasar = User::withTenant()->whereNotNull('host')->whereIn('level', [...$role, 'admin'])
            ->when($saring['role'] !== '', fn ($q) => $q->where('level', $saring['role']))
            ->when(ctype_digit($saring['website']), fn ($q) => $q->where('tenant_id', $saring['website']))
            ->when($saring['cari'] !== '', function ($q) use ($saring) {
                $cari = '%' . addcslashes($saring['cari'], '%_\\') . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $cari)->orWhere('email', 'like', $cari)->orWhere('username', 'like', $cari));
            });
        $jumlah = (clone $dasar)->toBase()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('cms::backend.users.index', [
            'users' => $dasar->when($saring['status'] !== '', fn ($q) => $q->where('status', $saring['status']))
                ->withCount('posts')->latest()->orderByDesc('id')->paginate(20)->withQueryString(),
            'jumlah' => $jumlah,
            'saring' => $saring,
            'role' => $role,
            'website' => $utama ? DB::table('tenants')->orderBy('domain')->pluck('domain', 'id') : null,
        ]);
    }

    /** Akun admin dan akun sendiri tidak dikelola dari sini. Admin tenant ada di menu Tenant. */
    public static function bisaDikelola(User $user): bool
    {
        return $user->id !== auth()->id() && $user->level !== 'admin' && !empty($user->host);
    }

    private function cari($id): User
    {
        $user = User::find($id);
        if (!$user || !self::bisaDikelola($user)) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(request()->expectsJson()
                ? response()->json(['message' => 'Pengguna tidak ditemukan.'], 404)
                : to_route('user')->with('danger', 'Pengguna tidak ditemukan.'));
        }

        return $user;
    }

    private function jawab(Request $request, string $pesan, ?string $tujuan = null, array $isi = [])
    {
        return $request->expectsJson()
            ? response()->json(['message' => $pesan] + $isi)
            : ($tujuan ? redirect($tujuan) : back())->with('success', $pesan);
    }

    // ── Isian ──

    private function aturan(?User $user = null): array
    {
        return [
            'photo' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'name' => ['required', 'string', 'max:100', 'not_regex:/[<>]/'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users')->ignore($user?->id)],
            'username' => ['required', 'string', 'min:5', 'max:50', 'regex:/^[0-9a-zA-Z\p{P}]+$/u', 'not_regex:/[<>"\']/', Rule::unique('users')->ignore($user?->id)],
        ];
    }

    private function sandi(): Password
    {
        return Password::min(8)->mixedCase()->numbers()->symbols();
    }

    private function periksa(Request $request, array $aturan): array
    {
        return $request->validate($aturan, [
            'required' => ':attribute wajib diisi.',
            'min' => ':attribute minimal :min karakter.',
            'max' => ':attribute maksimal :max karakter.',
            'email' => 'Alamat email belum benar.',
            'unique' => ':attribute sudah dipakai akun lain.',
            'in' => 'Pilih :attribute dari daftar.',
            'username.regex' => 'Username hanya boleh huruf, angka, titik, garis bawah, atau strip.',
            'not_regex' => ':attribute berisi karakter yang tidak diizinkan.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
            'photo.mimetypes' => 'Foto harus JPG, PNG, atau WebP.',
            'password.mixed' => 'Password perlu huruf besar dan huruf kecil.',
            'password.numbers' => 'Password perlu angka.',
            'password.symbols' => 'Password perlu simbol, misalnya ! atau #.',
        ], ['name' => 'Nama', 'email' => 'Email', 'username' => 'Username', 'level' => 'Role', 'status' => 'Status', 'password' => 'Password', 'password_lama' => 'Password sekarang', 'photo' => 'Foto']);
    }

    private function simpanFoto(Request $request, User $user): void
    {
        if ($request->hasFile('photo')) {
            $request['media'] = $user->photo;
            $foto = $user->addFile(['file' => $request->file('photo'), 'purpose' => 'author_photo', 'mime_type' => ['image/png', 'image/jpeg', 'image/webp']]);
            // Unggahan gagal tidak boleh mengosongkan foto yang sudah ada
            $foto && $user->update(['photo' => $foto]);
        } elseif ($request->boolean('hapus_foto')) {
            $user->update(['photo' => null]);
        }
    }

    /** Alamat halaman penulis. Dua orang bernama sama tidak boleh berbagi alamat. */
    private function alamatPenulis(string $nama, ?User $user = null): array
    {
        $dasar = $slug = str($nama)->slug()->toString() ?: 'penulis';
        for ($n = 2; User::where('slug', $slug)->where('id', '<>', $user?->id ?? 0)->exists(); $n++) {
            $slug = "{$dasar}-{$n}";
        }

        return ['slug' => $slug, 'url' => 'author/' . $slug];
    }

    // ── Tambah dan ubah ──

    public function create()
    {
        return view('cms::backend.users.form', ['user' => null] + $this->pilihanRole(RoleList::kini()));
    }

    public function store(Request $request)
    {
        $data = $this->periksa($request, $this->aturan() + [
            'level' => ['required', 'string', Rule::in(RoleList::untuk(RoleList::kini()))],
            'password' => ['required', 'string', $this->sandi()],
        ]);
        unset($data['photo']);
        $user = User::create(['password' => Hash::make($data['password']), 'status' => 'active', 'host' => $request->getHost()] + $data + $this->alamatPenulis($data['name']));
        $this->simpanFoto($request, $user);

        return $this->jawab($request, 'Pengguna ditambahkan.', route('user'), ['tujuan' => route('user'), 'masuk' => ['alamat' => url(admin_path()), 'username' => $user->username]]);
    }

    public function edit($id)
    {
        if ((int) $id === auth()->id()) {
            return to_route('user.account');
        }
        $user = $this->cari($id);

        return view('cms::backend.users.form', ['user' => $user] + $this->pilihanRole($user->tenant_id ? (int) $user->tenant_id : null));
    }

    /** Role yang bisa dipilih beserta ringkasan haknya. */
    private function pilihanRole(?int $tenant): array
    {
        $daftar = RoleList::untuk($tenant);
        $modul = collect(get_module())->pluck('title', 'name');
        $izin = $this->izinRole($tenant)->whereIn('level', $daftar)->where('action', 'index')->get()->groupBy('level');

        return ['roles' => $daftar, 'ringkas' => collect($daftar)->mapWithKeys(fn ($r) => [$r => $izin->get($r, collect())->map(fn ($i) => $modul->get($i->module))->filter()->unique()->values()->all()])->all()];
    }

    private function izinRole(?int $tenant)
    {
        $kueri = Role::query();
        if (config('modules.multisite_enabled') && $tenant) {
            $kueri->where(fn ($q) => $q->where('tenant_id', $tenant)->when($tenant === 1, fn ($q) => $q->orWhereNull('tenant_id')));
        }

        return $kueri;
    }

    public function update(Request $request, $user)
    {
        $user = $this->cari($user);
        $data = $this->periksa($request, $this->aturan($user) + [
            'level' => ['required', 'string', Rule::in(RoleList::untuk($user->tenant_id ? (int) $user->tenant_id : null))],
            'status' => ['required', 'in:active,blocked'],
            'password' => ['nullable', 'string', $this->sandi()],
        ]);
        unset($data['photo']);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        if ($data['name'] !== $user->name) {
            $data += $this->alamatPenulis($data['name'], $user);
        }
        if (strtolower($data['email']) !== strtolower((string) $user->email)) {
            $data['email_verified_at'] = null;
        }
        // Pada multisite akun tetap di websitenya, walaupun diubah dari website utama
        if (!config('modules.multisite_enabled')) {
            $data['host'] = $request->getHost();
        }
        $user->update($data);
        if ($user->id === $request->user()->id) {
            \Leazycms\Web\Support\SingleDevice::catatSandi($user);
        }
        $this->simpanFoto($request, $user);

        return $this->jawab($request, 'Perubahan disimpan.');
    }

    public function status(Request $request, $user)
    {
        $user = $this->cari($user);
        $status = $request->validate(['status' => ['required', 'in:active,blocked']])['status'];
        $user->update(['status' => $status]);

        return $this->jawab($request, $status === 'active' ? "{$user->name} bisa masuk lagi." : "{$user->name} diblokir.");
    }

    // ── Hapus ──

    /** Penerima konten harus dari website yang sama. */
    private function penerima(User $user)
    {
        return User::where('id', '<>', $user->id)->where('status', 'active')->where('level', '<>', 'user')
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $user->tenant_id));
    }

    public function konten($user)
    {
        $user = $this->cari($user);

        return response()->json([
            'jumlah' => DB::table('posts')->where('user_id', $user->id)->count(),
            'penerima' => $this->penerima($user)->orderBy('name')->limit(200)->get(['id', 'name'])->map(fn ($u) => ['id' => $u->id, 'nama' => $u->name]),
        ]);
    }

    public function destroy(Request $request, $user)
    {
        $user = $this->cari($user);
        $pindah = $request->integer('pindah_ke');
        if (DB::table('posts')->where('user_id', $user->id)->exists() && !($pindah && $this->penerima($user)->whereKey($pindah)->exists())) {
            return response()->json(['message' => 'Pilih siapa yang menerima konten milik pengguna ini.'], 422);
        }
        DB::transaction(function () use ($user, $pindah) {
            $pindah && DB::table('posts')->where('user_id', $user->id)->update(['user_id' => $pindah]);
            // Email dan username dilepas supaya bisa dipakai lagi oleh akun baru
            $user->update(['status' => 'blocked', 'active_session' => null, 'email' => "hapus{$user->id}-{$user->email}", 'username' => "hapus{$user->id}-{$user->username}"]);
            $user->delete();
        });

        return response()->json(['message' => "{$user->name} dihapus."]);
    }

    // ── Akun sendiri ──

    public function account(Request $request)
    {
        $user = $request->user();
        if (!$request->isMethod('post')) {
            return view('cms::backend.users.account', ['user' => $user, 'tanpaSandi' => $this->tanpaSandi($request)]);
        }

        return match ($request->input('bagian')) {
            'sandi' => $this->gantiSandi($request, $user),
            'perangkat' => $this->aturPerangkat($request, $user),
            default => $this->simpanProfil($request, $user),
        };
    }

    /** Masuk lewat tautan dari dasbor: password akun ini mungkin memang tidak pernah diketahui pemiliknya. */
    private function tanpaSandi(Request $request): bool
    {
        return (int) $request->session()->get('masuk_lewat_tautan') === (int) $request->user()->id;
    }

    private function simpanProfil(Request $request, User $user)
    {
        $data = $this->periksa($request, $this->aturan($user));
        unset($data['photo']);
        if (strtolower($data['email']) !== strtolower((string) $user->email)) {
            $data['email_verified_at'] = null;
        }
        $user->update($data);
        $this->simpanFoto($request, $user);

        return $this->jawab($request, 'Profil disimpan.');
    }

    private function gantiSandi(Request $request, User $user)
    {
        $data = $this->periksa($request, ['password_lama' => $this->tanpaSandi($request) ? ['nullable'] : ['required', 'string'], 'password' => ['required', 'string', $this->sandi()]]);
        if (!$this->tanpaSandi($request) && !Hash::check($data['password_lama'], $user->password)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['password_lama' => 'Password sekarang salah.']);
        }
        // Sesi ini yang tercatat, jadi perangkat lain perlu masuk lagi
        $user->update(['password' => Hash::make($data['password']), 'active_session' => md5(md5($request->session()->id()))]);
        \Leazycms\Web\Support\SingleDevice::catatSandi($user);
        $request->session()->forget('masuk_lewat_tautan');

        return $this->jawab($request, 'Password diganti.', null, ['muat' => true]);
    }

    private function aturPerangkat(Request $request, User $user)
    {
        abort_unless($user->isAdmin() && is_main_domain(), 403);
        \Leazycms\Web\Models\Option::updateOrCreate(['name' => 'allow_multi_login'], ['value' => $request->boolean('allow_multi_login') ? '1' : '0']);
        if (config('modules.multisite_enabled')) {
            \Cache::forget('tenant:' . tenant()->domain . ':options');
        }

        return $this->jawab($request, 'Pengaturan disimpan.');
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

    // ── Role dan hak akses ──

    public const AKSI = ['index' => 'Lihat daftar', 'show' => 'Buka isi', 'create' => 'Tambah', 'update' => 'Ubah', 'delete' => 'Hapus', 'admin' => 'Milik orang lain'];
    public const AKSI_KATEGORI = ['index', 'create', 'update', 'delete'];

    /** Baris hak akses yang bisa diatur: tiap modul, ditambah kategorinya bila ada. */
    private function barisIzin(): array
    {
        $baris = [];
        foreach (collect(get_module())->whereNotIn('name', ['media', 'menu', 'sites', ...(array) disallow_modules()]) as $m) {
            $baris[$m->name] = ['judul' => $m->title, 'ikon' => $m->icon ?? '', 'aksi' => array_keys(self::AKSI), 'induk' => null];
            if (!empty($m->form->category)) {
                $baris['category' . $m->name] = ['judul' => 'Kategori ' . $m->title, 'ikon' => '', 'aksi' => self::AKSI_KATEGORI, 'induk' => $m->name];
            }
        }

        return $baris;
    }

    public function roleIndex(Request $request)
    {
        $daftar = RoleList::untuk(RoleList::kini());
        $pilih = in_array($request->query('role'), $daftar, true) ? $request->query('role') : $daftar[0];
        $milik = fn ($q) => RoleList::kini() ? $q->where('tenant_id', RoleList::kini()) : $q;

        return view('cms::backend.users.role', [
            'daftar' => $daftar,
            'pilih' => $pilih,
            'baris' => $this->barisIzin(),
            'izin' => $this->izinRole(RoleList::kini())->where('level', $pilih)->get()->groupBy('module')->map(fn ($r) => $r->pluck('action')->all())->all(),
            'jumlah' => $milik(User::whereIn('level', $daftar))->toBase()->selectRaw('level, count(*) as n')->groupBy('level')->pluck('n', 'level'),
        ]);
    }

    public function roleUpdate(Request $request)
    {
        $level = $request->input('level');
        abort_unless(in_array($level, RoleList::untuk(RoleList::kini()), true), 404);
        $baris = $this->barisIzin();
        $baru = [];
        foreach ($baris as $modul => $b) {
            $aksi = array_values(array_intersect($b['aksi'], (array) $request->input("izin.{$modul}", [])));
            // Tanpa hak melihat daftar, menunya tidak muncul dan hak lain tidak berguna
            if ($aksi && !in_array('index', $aksi, true)) {
                $aksi[] = 'index';
            }
            foreach ($aksi as $a) {
                $baru[] = ['level' => $level, 'module' => (string) $modul, 'action' => $a];
            }
        }
        DB::transaction(function () use ($level, $baris, $baru) {
            // Modul yang sedang tidak aktif tidak tampil di halaman, jadi haknya dibiarkan
            $this->izinRole(RoleList::kini())->where('level', $level)->whereIn('module', array_map('strval', array_keys($baris)))->delete();
            foreach ($baru as $r) {
                Role::create($r);
            }
        });

        return $this->jawab($request, 'Hak akses ' . str($level)->headline() . ' disimpan.');
    }

    public function roleTambah(Request $request)
    {
        $nama = str($request->input('nama'))->slug()->limit(30, '')->trim('-')->toString();
        $daftar = RoleList::untuk(RoleList::kini());
        $salah = match (true) {
            $nama === '' => 'Nama role wajib diisi.',
            in_array($nama, RoleList::TERLARANG, true) => 'Nama ini dipakai sistem. Pilih nama lain.',
            in_array($nama, array_map(fn ($r) => str($r)->slug()->toString(), $daftar), true) => 'Role ini sudah ada.',
            default => null,
        };
        if ($salah) {
            throw \Illuminate\Validation\ValidationException::withMessages(['nama' => $salah]);
        }
        $salin = in_array($request->input('salin'), $daftar, true) ? $this->izinRole(RoleList::kini())->where('level', $request->input('salin'))->get() : [];
        DB::transaction(function () use ($nama, $daftar, $salin) {
            RoleList::simpan([...$daftar, $nama]);
            // Sisa hak dari role lama bernama sama tidak boleh ikut hidup lagi
            $this->izinRole(RoleList::kini())->where('level', $nama)->delete();
            foreach ($salin as $r) {
                Role::create(['level' => $nama, 'module' => $r->module, 'action' => $r->action]);
            }
        });

        return $this->jawab($request, 'Role ditambahkan. Sekarang atur hak aksesnya.', route('role', ['role' => $nama]), ['tujuan' => route('role', ['role' => $nama])]);
    }

    public function roleHapus(Request $request)
    {
        $level = $request->input('level');
        $daftar = RoleList::untuk(RoleList::kini());
        abort_unless(in_array($level, $daftar, true) && $level !== 'operator', 404);
        if ($n = RoleList::pemakai($level)->count()) {
            return response()->json(['message' => "Role ini masih dipakai {$n} pengguna. Pindahkan dulu ke role lain."], 422);
        }
        DB::transaction(function () use ($level, $daftar) {
            RoleList::simpan(array_diff($daftar, [$level]));
            $this->izinRole(RoleList::kini())->where('level', $level)->delete();
        });

        return $this->jawab($request, 'Role dihapus.', route('role'), ['tujuan' => route('role')]);
    }
}
