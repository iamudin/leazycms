<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Leazycms\FLC\Models\Comment;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\User;

/** Komentar pengunjung. Admin mengelola semuanya, pengguna lain hanya komentar pada kontennya sendiri. */
class CommentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    public static function bolehKelola($konten, User $user): bool
    {
        return $user->isAdmin() || ($konten instanceof Post && (int) $konten->user_id === (int) $user->id);
    }

    private function milik(User $user)
    {
        return Comment::query()->when(!$user->isAdmin(), fn($q) => $q
            ->where('commentable_type', (new Post())->getMorphClass())
            ->whereIn('commentable_id', Post::query()->select('id')->where('user_id', $user->id)));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $semuaWebsite = config('modules.multisite_enabled') && is_main_domain();
        $teks = fn($k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $saring = [
            'cari' => mb_substr($teks('cari'), 0, 100),
            'website' => $semuaWebsite && ctype_digit($teks('website')) ? $teks('website') : '',
            'status' => in_array($teks('status'), ['draft', 'publish', 'sampah'], true) ? $teks('status') : '',
        ];
        $dasar = $this->milik($user)->whereNull('parent_id')
            ->when($saring['website'] !== '', fn($q) => $q->where('comments.tenant_id', $saring['website']))
            ->when($saring['cari'] !== '', function ($q) use ($saring) {
                $pola = '%' . addcslashes($saring['cari'], '%_\\') . '%';
                $q->where(fn($q) => $q->where('name', 'like', $pola)->orWhere('email', 'like', $pola)->orWhere('content', 'like', $pola)->orWhere('ip', 'like', $pola));
            });
        $jumlah = (clone $dasar)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $jumlah['sampah'] = (clone $dasar)->onlyTrashed()->count();

        $komentar = (clone $dasar)
            ->when($saring['status'] === 'sampah', fn($q) => $q->onlyTrashed())
            ->when(in_array($saring['status'], ['draft', 'publish'], true), fn($q) => $q->where('status', $saring['status']))
            ->with(['childs' => fn($q) => $q->oldest('id')] + ($semuaWebsite ? ['tenant:id,domain'] : []))
            ->latest('id')->paginate(15)->withQueryString();

        // Kontennya diambil sendiri: komentar bisa menempel pada jenis data dari plugin yang sudah dilepas
        $konten = Post::withTrashed()->whereIn('id', $komentar->where('commentable_type', (new Post())->getMorphClass())->pluck('commentable_id'))
            ->get(['id', 'title', 'type', 'url', 'deleted_at'])->keyBy('id');

        return view('cms::backend.comments.index', [
            'komentar' => $komentar,
            'konten' => $konten,
            'jumlah' => $jumlah,
            'saring' => $saring,
            'website' => $semuaWebsite ? Tenant::orderBy('domain')->pluck('domain', 'id') : null,
        ]);
    }

    public function tindak(Request $request)
    {
        $isi = $request->validate([
            'aksi' => ['required', Rule::in(['publish', 'draft', 'hapus', 'pulihkan', 'buang'])],
            'ids' => 'required|array|max:100',
            'ids.*' => 'integer',
        ]);
        $terhapus = in_array($isi['aksi'], ['pulihkan', 'buang'], true);
        $daftar = $this->milik($request->user())->when($terhapus, fn($q) => $q->onlyTrashed())->whereIn('id', $isi['ids'])->get();
        abort_if($daftar->isEmpty(), 404, 'Komentar tidak ditemukan. Mungkin sudah dihapus.');

        $n = $daftar->count();
        match ($isi['aksi']) {
            'publish', 'draft' => $daftar->each(fn($c) => $c->update(['status' => $isi['aksi']])),
            'hapus' => $this->hapus($daftar),
            'pulihkan' => $daftar->each(function ($c) {
                $c->childs()->onlyTrashed()->where('deleted_at', '>=', $c->deleted_at)->get()->each->restore();
                $c->restore();
            }),
            'buang' => $daftar->each(function ($c) {
                $c->childs()->withTrashed()->get()->each->forceDelete();
                $c->forceDelete();
            }),
        };

        return response()->json(['message' => $n . ' komentar ' . [
            'publish' => 'ditampilkan di website', 'draft' => 'disembunyikan', 'hapus' => 'dipindahkan ke Sampah',
            'pulihkan' => 'dipulihkan', 'buang' => 'dihapus permanen',
        ][$isi['aksi']] . '.']);
    }

    private function hapus(Collection $daftar): void
    {
        $daftar->each(function ($c) {
            $c->delete();
            $c->childs()->get()->each->delete();
        });
    }

    public function balas(Request $request, Comment $comment)
    {
        $isi = $request->validate(['content' => 'required|string|max:1000'], ['content.required' => 'Tulis balasannya dulu.', 'content.max' => 'Balasan paling banyak 1.000 karakter.']);
        abort_unless($this->milik($request->user())->whereKey($comment->id)->exists(), 403, 'Akses terbatas');
        $induk = $comment->parent_id ? Comment::findOrFail($comment->parent_id) : $comment;
        // Balasan ikut website komentarnya, juga saat dibalas dari website utama
        $balasan = $induk->childs()->make([
            'user_id' => $request->user()->id,
            // Tanpa HTML, sama seperti komentar pengunjung, karena halaman publik menampilkannya apa adanya
            'content' => nl2br(strip_tags($isi['content'])),
            'name' => $request->user()->name,
            'email' => $request->user()->email,
            'reference' => $induk->reference,
            'status' => 'publish',
            'ip' => $request->ip(),
        ]);
        $balasan->forceFill(['commentable_type' => $induk->commentable_type, 'commentable_id' => $induk->commentable_id] + (config('modules.multisite_enabled') ? ['tenant_id' => $induk->tenant_id] : []))->save();

        $tampil = $induk->status !== 'publish';
        if ($tampil) {
            $induk->update(['status' => 'publish']);
        }

        return response()->json(['message' => $tampil ? 'Balasan terkirim dan komentarnya ditampilkan.' : 'Balasan terkirim.']);
    }
}
