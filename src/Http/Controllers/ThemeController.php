<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Leazycms\Web\Models\Theme;
use Leazycms\Web\Support\SiteCategory;
use Leazycms\Web\Support\TemplateInstaller;
use RuntimeException;

/** Tema yang ditawarkan saat membuat atau mengelola tenant. Hanya admin website utama. */
class ThemeController extends Controller implements HasMiddleware
{
    private const NAMA_FOLDER = '/^[A-Za-z0-9][A-Za-z0-9._-]*$/D';

    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function (Request $request, Closure $next) {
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
        $teks = fn($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $saring = [
            'cari' => mb_substr($teks('cari'), 0, 100),
            'kategori' => $teks('kategori'),
            'status' => in_array($teks('status'), ['active', 'inactive'], true) ? $teks('status') : '',
        ];
        $semua = Theme::latest('id')->get()->each(fn($t) => $t->kategori = SiteCategory::current($t->category) ?: 'Universal');
        $cocok = $semua
            ->when($saring['kategori'] !== '', fn($s) => $s->where('kategori', $saring['kategori']))
            ->when($saring['cari'] !== '', fn($s) => $s->filter(fn($t) => Str::contains(Str::lower($t->name . ' ' . $t->path . ' ' . $t->kategori . ' ' . $t->description), Str::lower($saring['cari']))));

        return view('cms::backend.themes.index', [
            'tema' => $cocok->when($saring['status'] !== '', fn($s) => $s->where('status', $saring['status']))->values(),
            'jumlah' => ['' => $cocok->count(), 'active' => $cocok->where('status', 'active')->count(), 'inactive' => $cocok->where('status', '!=', 'active')->count()],
            'kategori' => $semua->countBy('kategori')->sortKeys(),
            'saring' => $saring,
            'pakai' => $this->pemakai(),
        ]);
    }

    /** Website yang memakai tiap folder template: [folder => [domain, ...]]. */
    private function pemakai(): Collection
    {
        return DB::table('tenants')
            ->leftJoin('options', fn($j) => $j->on('options.tenant_id', '=', 'tenants.id')->where('options.name', 'template'))
            ->orderBy('tenants.domain')->get(['tenants.domain', 'tenants.theme', 'options.value'])
            // Yang tampil di website adalah pilihan di options; kolom theme dipakai bila belum ada
            ->flatMap(fn($t) => array_map(fn($f) => ['folder' => $f, 'domain' => $t->domain], array_unique(array_filter([$t->value, $t->theme]))))
            ->groupBy('folder')->map(fn($s) => $s->pluck('domain')->unique()->values()->all());
    }

    public function tindak(Request $request)
    {
        $isi = $request->validate(['aksi' => ['required', Rule::in(['publish', 'draft', 'hapus'])], 'ids' => 'required|array|max:100', 'ids.*' => 'integer']);
        $daftar = Theme::whereIn('id', $isi['ids'])->get();
        abort_if($daftar->isEmpty(), 404, 'Tema tidak ditemukan. Mungkin sudah dihapus.');
        $sebut = fn(Collection $s) => $s->count() === 1 ? 'Tema ' . $s->first()->name : $s->count() . ' tema';

        if ($isi['aksi'] !== 'hapus') {
            $aktif = $isi['aksi'] === 'publish';
            $daftar->each->update(['status' => $aktif ? 'active' : 'inactive']);

            return response()->json(['message' => $sebut($daftar) . ($aktif ? ' bisa dipilih untuk tenant.' : ' tidak ditawarkan lagi. Tenant yang memakainya tidak terpengaruh.')]);
        }

        $pakai = $this->pemakai();
        $boleh = $daftar->reject(fn($t) => $pakai->has($t->path))->values();
        abort_if($boleh->isEmpty(), 422, 'Tema ini masih dipakai website, jadi tidak bisa dihapus.');
        $dipindah = 0;
        foreach ($boleh as $tema) {
            // Folder yang sudah ada sebelum didaftarkan (tanpa alamat Git) tidak ikut dipindahkan
            if ($tema->git && preg_match(self::NAMA_FOLDER, $tema->path) && !TemplateInstaller::isManual($tema->path) && File::isDirectory(TemplateInstaller::path($tema->path))) {
                try {
                    TemplateInstaller::archive($tema->path);
                } catch (RuntimeException $e) {
                    abort(422, $e->getMessage());
                }
                $tautan = public_path('template/' . $tema->path . '/assets');
                if (is_link($tautan)) {
                    @unlink($tautan);
                }
                $dipindah++;
            }
            $tema->delete();
        }

        return response()->json(['message' => $sebut($boleh) . ' dihapus dari daftar.' . ($dipindah ? ' Berkasnya dipindahkan ke cadangan di server.' : ' Folder templatenya tetap ada di server.')]);
    }

    public function create()
    {
        return view('cms::backend.themes.form', ['theme' => null, 'folder' => $this->folderBebas(), 'pakai' => []]);
    }

    public function edit(Theme $theme)
    {
        return view('cms::backend.themes.form', ['theme' => $theme, 'folder' => [], 'pakai' => $this->pemakai()->get($theme->path, [])]);
    }

    /** Folder template di server yang belum terdaftar: [folder => keterangan dari theme.json]. */
    private function folderBebas(): array
    {
        $akar = resource_path('views/template');
        $terdaftar = Theme::pluck('path')->all();

        return collect(File::isDirectory($akar) ? File::directories($akar) : [])->map(fn($f) => basename($f))
            ->filter(fn($f) => preg_match(self::NAMA_FOLDER, $f) && !in_array($f, $terdaftar, true) && is_file($akar . '/' . $f . '/home.blade.php'))
            ->mapWithKeys(function ($f) use ($akar) {
                $isi = is_file($akar . '/' . $f . '/theme.json') ? json_decode((string) file_get_contents($akar . '/' . $f . '/theme.json'), true) : null;
                $ambil = fn($k) => is_array($isi) && is_string($isi[$k] ?? null) ? trim($isi[$k]) : '';
                $kategori = SiteCategory::current($ambil('category'));

                return [$f => ['nama' => $ambil('name') ?: Str::headline($f), 'keterangan' => $ambil('description'), 'kategori' => isset(SiteCategory::all()[$kategori]) ? $kategori : 'Universal']];
            })->sortKeys()->all();
    }

    private function periksa(Request $request, array $tambahan = []): array
    {
        return $request->validate($tambahan + [
            'name' => 'required|string|max:100',
            'git' => 'nullable|url:http,https|max:255',
            'status' => 'required|in:active,inactive',
            'preview' => ['nullable', 'string', 'max:255', 'regex:~^(https?://|/(?!/))~i'],
            'demo_url' => 'nullable|url:http,https|max:255',
            'category' => ['required', 'string', 'max:100'],
            'description' => 'nullable|string|max:1000',
        ], [
            'name.required' => 'Tulis nama temanya.',
            'git.required_if' => 'Tulis alamat repository GitHub-nya.',
            'git.url' => 'Alamat belum benar. Contoh: https://github.com/nama/repo',
            'path.required' => 'Nama folder belum diisi.',
            'path.regex' => 'Nama folder hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung.',
            'path.not_regex' => 'Nama folder tidak boleh memuat dua titik berurutan.',
            'path.unique' => 'Folder ini sudah terdaftar sebagai tema.',
            'preview.regex' => 'Pilih gambar dari Media atau tulis alamat yang diawali https://',
            'demo_url.url' => 'Alamat demo harus diawali https://',
        ]);
    }

    public function store(Request $request)
    {
        $isi = $this->periksa($request, [
            'sumber' => 'required|in:git,folder',
            'path' => ['required', 'string', 'max:100', 'regex:' . self::NAMA_FOLDER, 'not_regex:/\.\./', 'unique:themes,path'],
            'git' => 'nullable|required_if:sumber,git|url:http,https|max:255',
        ]);
        $tolak = fn(string $kolom, string $pesan) => response()->json(['message' => $pesan, 'errors' => [$kolom => [$pesan]]], 422);
        $ada = file_exists(TemplateInstaller::path($isi['path']));

        if ($isi['sumber'] === 'folder') {
            if (!isset($this->folderBebas()[$isi['path']])) {
                return $tolak('path', 'Folder ini tidak ada di server atau bukan template.');
            }
            $isi['git'] = null;
        } else {
            if ($ada) {
                return $tolak('path', 'Folder ini sudah ada di server. Pakai nama lain, atau pilih "Sudah ada di server".');
            }
            try {
                TemplateInstaller::install($isi['path'], $isi['git']);
            } catch (RuntimeException $e) {
                return $tolak('git', $e->getMessage());
            }
        }
        unset($isi['sumber']);
        Theme::create($isi);

        return response()->json(['message' => 'Tema ' . $isi['name'] . ' ditambahkan.', 'tujuan' => route('theme.index')]);
    }

    public function update(Request $request, Theme $theme)
    {
        // Nama folder tidak bisa diganti karena tenant mencari templatenya lewat nama itu
        $theme->update($this->periksa($request));

        return response()->json(['message' => 'Tema ' . $theme->name . ' disimpan.', 'tujuan' => route('theme.index')]);
    }

    public function updateFromGit(Theme $theme)
    {
        abort_unless($theme->git && preg_match(self::NAMA_FOLDER, $theme->path), 422, 'Tema ini belum punya alamat GitHub.');
        try {
            TemplateInstaller::install($theme->path, $theme->git);
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }
        $theme->touch();

        return response()->json(['message' => 'Tema ' . $theme->name . ' diperbarui. Versi lama disimpan di cadangan server.']);
    }
}
