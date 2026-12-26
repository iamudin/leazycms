<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Models\Tag;
use Leazycms\Web\Models\Tenant;

class TagController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function ($request, $next) {
                admin_only();

                return $next($request);
            },
        ];
    }

    public function index(Request $request, ?Tag $tag = null)
    {
        $semuaWebsite = config('modules.multisite_enabled') && is_main_domain();
        $teks = fn($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $urutan = ['' => 'Terbaru', 'terpakai' => 'Paling banyak dipakai', 'dilihat' => 'Paling banyak dilihat', 'nama' => 'Nama A–Z'];
        $saring = [
            'cari' => mb_substr(ltrim($teks('cari'), '#'), 0, 100),
            'website' => $semuaWebsite && ctype_digit($teks('website')) ? $teks('website') : '',
            'status' => in_array($teks('status'), ['publish', 'draft', 'kosong'], true) ? $teks('status') : '',
            'urut' => isset($urutan[$teks('urut')]) ? $teks('urut') : '',
        ];
        $dasar = Tag::query()
            ->when($saring['website'] !== '', fn($q) => $q->where('tags.tenant_id', $saring['website']))
            ->when($saring['cari'] !== '', function ($q) use ($saring) {
                $pola = '%' . addcslashes($saring['cari'], '%_\\') . '%';
                $q->where(fn($q) => $q->where('name', 'like', $pola)->orWhere('description', 'like', $pola));
            });
        $jumlah = (clone $dasar)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $jumlah['semua'] = $jumlah->sum();
        $jumlah['kosong'] = (clone $dasar)->whereDoesntHave('posts')->count();

        $tags = (clone $dasar)->withCount('posts')
            ->when(in_array($saring['status'], ['publish', 'draft'], true), fn($q) => $q->where('status', $saring['status']))
            ->when($saring['status'] === 'kosong', fn($q) => $q->whereDoesntHave('posts'))
            ->when($semuaWebsite, fn($q) => $q->with('tenant:id,domain'));
        match ($saring['urut']) {
            'terpakai' => $tags->orderByDesc('posts_count'),
            'dilihat' => $tags->orderByDesc('visited'),
            'nama' => $tags->orderBy('name'),
            default => null,
        };

        return view('cms::backend.tags.index', [
            'tags' => $tags->latest('id')->paginate(20, ['*'], 'page')->withPath(route('tag'))->withQueryString(),
            'jumlah' => $jumlah,
            'saring' => $saring,
            'urutan' => $urutan,
            'website' => $semuaWebsite ? Tenant::orderBy('domain')->pluck('domain', 'id') : null,
            'buka' => $tag,
        ]);
    }

    public function edit(Request $request, Tag $tag)
    {
        return $this->index($request, $tag);
    }

    public function create(Request $request)
    {
        return $this->index($request, new Tag(['status' => 'publish']));
    }

    /** Nama tag hanya huruf dan angka karena menjadi alamat halamannya. */
    private function isian(Request $request, ?Tag $tag = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'status' => 'required|in:draft,publish',
            'description' => 'nullable|string|max:500',
        ], ['name.required' => 'Isi nama tagnya dulu.', 'max' => 'Paling banyak :max karakter.'], ['name' => 'Nama']);
        $nama = preg_replace('/[^a-zA-Z0-9]/', '', $data['name']);
        if ($nama === '') {
            throw ValidationException::withMessages(['name' => 'Nama tag harus mengandung huruf atau angka.']);
        }
        $slug = strtolower($nama);
        // Alamat tag harus unik di seluruh instalasi, termasuk milik website lain
        $kembar = Tag::withoutGlobalScopes()->where('slug', $slug)->when($tag, fn($q) => $q->whereKeyNot($tag->id))->first();
        if ($kembar) {
            throw ValidationException::withMessages(['name' => Tag::whereKey($kembar->id)->exists() ? "Tag #{$kembar->name} sudah ada." : 'Nama ini sudah dipakai website lain di sistem ini. Coba tambahkan nama Anda, misalnya nama sekolah atau desa.']);
        }

        return ['name' => $nama, 'slug' => $slug, 'url' => 'tags/' . $nama, 'status' => $data['status'], 'description' => strip_tags((string) ($data['description'] ?? ''))];
    }

    private function selesai(Request $request, string $pesan)
    {
        return $request->wantsJson() ? response()->json(['message' => $pesan]) : to_route('tag')->with('success', $pesan);
    }

    public function store(Request $request)
    {
        $tag = Tag::create($this->isian($request));

        return $this->selesai($request, "Tag #{$tag->name} ditambahkan.");
    }

    public function update(Request $request, Tag $tag)
    {
        $tag->update($this->isian($request, $tag));

        return $this->selesai($request, "Tag #{$tag->name} disimpan.");
    }

    public function tindak(Request $request)
    {
        $isi = $request->validate(['aksi' => ['required', Rule::in(['publish', 'draft', 'hapus'])], 'ids' => 'required|array|max:100', 'ids.*' => 'integer']);
        $tags = Tag::withCount('posts')->whereIn('id', $isi['ids'])->get();
        abort_if($tags->isEmpty(), 404, 'Tag tidak ditemukan. Mungkin sudah dihapus.');
        if ($isi['aksi'] !== 'hapus') {
            $tags->each(fn($t) => $t->update(['status' => $isi['aksi']]));

            return response()->json(['message' => $tags->count() . ' tag ' . ($isi['aksi'] === 'publish' ? 'ditampilkan.' : 'dijadikan draf.')]);
        }
        $bebas = $tags->where('posts_count', 0);
        abort_if($bebas->isEmpty(), 422, 'Tag yang masih dipakai konten tidak bisa dihapus.');
        $bebas->each(fn($t) => $this->hapus($t));
        $sisa = $tags->count() - $bebas->count();

        return response()->json(['message' => $bebas->count() . ' tag dihapus.' . ($sisa ? " {$sisa} dilewati karena masih dipakai." : '')]);
    }

    private function hapus(Tag $tag): void
    {
        // Konten di Sampah masih bisa menyimpan kaitannya
        DB::table('post_tag')->where('tag_id', $tag->id)->delete();
        $tag->delete();
    }

    public function destroy(Tag $tag)
    {
        abort_if($tag->posts()->exists(), 422, 'Tag yang masih dipakai konten tidak bisa dihapus.');
        $this->hapus($tag);

        return response()->json(['message' => 'Tag dihapus.']);
    }
}
