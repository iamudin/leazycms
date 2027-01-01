<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\PlatformAds;
use Leazycms\Web\Support\SiteCategory;

/** Iklan banner platform yang tampil otomatis di website tenant. Hanya admin domain utama. */
class PlatformAdsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function ($request, $next) {
                admin_only();
                abort_unless(config('modules.multisite_enabled') && is_main_domain(), 404);

                return $next($request);
            },
        ];
    }

    private function cari(string $id): array
    {
        return PlatformAds::semua()[$id] ?? abort(404, 'Iklan tidak ditemukan. Mungkin sudah dihapus.');
    }

    public function index(Request $request)
    {
        $semua = collect(PlatformAds::semua())->map(fn ($a) => $a + ['keadaan' => PlatformAds::keadaan($a)]);
        $posisi = $request->query('posisi');
        $posisi = is_string($posisi) && isset(PlatformAds::POSISI[$posisi]) ? $posisi : '';

        return view('cms::backend.iklan.index', [
            'iklan' => $semua->when($posisi !== '', fn ($s) => $s->filter(fn ($a) => in_array($posisi, $a['posisi'], true)))
                ->sortBy(fn ($a) => array_search($a['keadaan'], ['tayang', 'nanti', 'mati', 'lewat'], true))->all(),
            'total' => $semua->count(),
            'jumlah' => collect(PlatformAds::POSISI)->map(fn ($p, $k) => $semua->filter(fn ($a) => in_array($k, $a['posisi'], true))->count()),
            'posisi' => $posisi,
            'letak' => PlatformAds::letak(),
            'website' => Tenant::pluck('name', 'id'),
        ]);
    }

    public function create()
    {
        return $this->formulir(null);
    }

    public function edit(string $id)
    {
        return $this->formulir($this->cari($id));
    }

    private function formulir(?array $iklan)
    {
        return view('cms::backend.iklan.form', [
            'iklan' => $iklan,
            'website' => Tenant::where('id', '!=', 1)->orderBy('name')->get(['id', 'name', 'domain']),
        ]);
    }

    public function store(Request $request)
    {
        abort_if(count(PlatformAds::semua()) >= PlatformAds::MAKS, 422, 'Paling banyak ' . PlatformAds::MAKS . ' iklan. Hapus yang sudah tidak dipakai.');
        PlatformAds::simpan($this->isian($request));

        return response()->json(['message' => 'Iklan disimpan.', 'tujuan' => route('banner-tenant')]);
    }

    public function update(Request $request, string $id)
    {
        PlatformAds::simpan($this->isian($request, $this->cari($id)), $id);

        return response()->json(['message' => 'Iklan disimpan.', 'tujuan' => route('banner-tenant')]);
    }

    private function isian(Request $request, ?array $lama = null): array
    {
        $isi = $request->validate([
            'title' => 'required|string|max:100',
            'link' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'posisi' => 'required|array|min:1',
            'posisi.*' => [Rule::in(array_keys(PlatformAds::POSISI))],
            'mulai' => 'nullable|date_format:Y-m-d',
            'selesai' => 'nullable|date_format:Y-m-d' . ($request->filled('mulai') ? '|after_or_equal:mulai' : ''),
            'untuk' => ['required', Rule::in(['semua', 'kategori', 'website'])],
            'kategori' => 'nullable|array|required_if:untuk,kategori',
            'kategori.*' => [Rule::in(array_keys(SiteCategory::all()))],
            'website' => 'nullable|array|required_if:untuk,website',
            'website.*' => 'integer|exists:tenants,id',
        ], [
            'title.required' => 'Tulis nama iklannya.',
            'link.*' => 'Alamat harus lengkap, diawali https://',
            'posisi.*' => 'Pilih minimal satu tempat tampil.',
            'selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            '*.date_format' => 'Tanggal belum benar.',
            'kategori.*' => 'Pilih minimal satu kategori.',
            'website.*' => 'Pilih minimal satu website.',
        ]);

        return [
            'title' => trim(strip_tags($isi['title'])) ?: 'Iklan',
            'link' => $isi['link'] ?? '',
            'posisi' => $isi['posisi'],
            'status' => $request->boolean('status') ? 1 : 0,
            'mulai' => $isi['mulai'] ?? null,
            'selesai' => $isi['selesai'] ?? null,
            'untuk' => $isi['untuk'],
            'kategori' => $isi['untuk'] === 'kategori' ? $isi['kategori'] : [],
            'website' => $isi['untuk'] === 'website' ? $isi['website'] : [],
        ] + $this->gambar($request, $lama);
    }

    /** Unggahan baru, pilihan dari pustaka media, atau gambar yang sudah ada. */
    private function gambar(Request $request, ?array $lama): array
    {
        $kiriman = $request->file('image');
        if ($kiriman instanceof UploadedFile) {
            $ukuran = @getimagesize($kiriman->getRealPath()) ?: [0, 0];
            $alamat = (new File())->addFile(['file' => $kiriman, 'purpose' => 'iklan-tenant', 'self_upload' => true, 'mime_type' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif']]);
            if (!$alamat) {
                throw ValidationException::withMessages(['image' => 'Gambar tidak bisa disimpan. Pakai berkas JPG, PNG, WebP, atau GIF.']);
            }

            return ['image' => $alamat, 'lebar' => (int) $ukuran[0], 'tinggi' => (int) $ukuran[1]];
        }
        $pilihan = $request->input('image');
        if (is_string($pilihan) && preg_match('#^(/media/[\w.\-]+|https?://[^\s"\'<>]+)$#i', $pilihan)) {
            // Ukuran gambar pustaka tidak diketahui; browser menghitungnya sendiri
            return ['image' => str_starts_with($pilihan, url('/media/')) ? (string) parse_url($pilihan, PHP_URL_PATH) : $pilihan, 'lebar' => 0, 'tinggi' => 0];
        }
        if ($lama && !$request->has('image')) {
            return \Illuminate\Support\Arr::only($lama, ['image', 'lebar', 'tinggi']);
        }
        throw ValidationException::withMessages(['image' => 'Pilih gambar iklannya.']);
    }

    public function tindak(Request $request)
    {
        $isi = $request->validate(['aksi' => ['required', Rule::in(['publish', 'draft', 'hapus'])], 'ids' => 'required|array|size:1', 'ids.*' => 'string|max:20']);
        $iklan = $this->cari($isi['ids'][0]);
        if ($isi['aksi'] === 'hapus') {
            PlatformAds::simpanSemua(array_diff_key(PlatformAds::semua(), [$iklan['id'] => 1]));

            return response()->json(['message' => 'Iklan dihapus. Gambarnya tetap ada di pustaka media.']);
        }
        PlatformAds::simpan(['status' => $isi['aksi'] === 'publish' ? 1 : 0], $iklan['id']);

        return response()->json(['message' => $isi['aksi'] === 'publish' ? 'Iklan dinyalakan.' : 'Iklan dimatikan.']);
    }

    public function letak(Request $request)
    {
        $isi = $request->validate(['paragraf' => 'required|integer|between:1,10', 'kartu' => 'required|integer|between:1,20'], ['paragraf.*' => 'Isi 1 sampai 10.', 'kartu.*' => 'Isi 1 sampai 20.']);
        PlatformAds::simpanLetak((int) $isi['paragraf'], (int) $isi['kartu']);

        return response()->json(['message' => 'Letak iklan disimpan.']);
    }
}
