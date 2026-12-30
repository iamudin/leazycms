<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;
use Leazycms\Web\Support\ContentGuard;
use Leazycms\Web\Support\ContentScanner;
use Leazycms\Web\Support\SiteOption;

/** Konten yang ditahan karena tampak mempromosikan judi atau barang ilegal. Hanya admin website utama. */
class ContentReviewController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    private function pastikanAdmin(Request $request): void
    {
        abort_unless(ContentGuard::bolehMemutuskan($request->user()), 404);
    }

    public function index(Request $request)
    {
        $this->pastikanAdmin($request);
        if (!ContentGuard::siap()) {
            return view('cms::backend.security.konten.index', ['siap' => false]);
        }
        $teks = fn ($k) => is_string($request->query($k)) ? mb_substr(trim($request->query($k)), 0, 100) : '';
        $status = in_array($teks('status'), [ContentGuard::TEMUAN, ContentGuard::DICEGAH, 'riwayat'], true) ? $teks('status') : '';
        $cari = $teks('cari');
        $multi = (bool) config('modules.multisite_enabled');
        $kueri = fn (string $keadaan) => ContentGuard::kueri($keadaan)->when($multi, fn ($q) => $q->leftJoin('tenants as t', 't.id', '=', 'r.tenant_id'))
            ->when($cari !== '', function ($q) use ($cari, $multi) {
                $pola = '%' . addcslashes($cari, '%_\\') . '%';
                $q->where(fn ($q) => $q->where('p.title', 'like', $pola)->orWhere('r.alasan', 'like', $pola)->when($multi, fn ($q) => $q->orWhere('t.domain', 'like', $pola)));
            });
        $daftar = $kueri($status ?: ContentGuard::MENUNGGU)->orderByDesc($status === 'riwayat' ? 'r.diputus_at' : 'r.updated_at')->orderByDesc('r.id')
            ->select(['r.*', ...($multi ? ['t.domain'] : [])])->paginate(20)->withQueryString();
        $konten = Post::withoutGlobalScope('tenant')->whereIn('id', $daftar->pluck('post_id'))->get()->keyBy('id');
        $modul = collect(get_module())->keyBy('name');
        $daftar->setCollection($daftar->getCollection()->filter(fn ($r) => $konten->has($r->post_id))->map(function ($r) use ($konten, $modul) {
            $p = $konten[$r->post_id];
            $r->post = $p;
            $r->alasan_isi = ContentGuard::json($r->alasan);
            $r->nilai = $r->id . ':' . ContentGuard::cap($r, $p);
            $r->modul = $modul[$p->type]->title ?? $p->type;
            $r->ikon = $modul[$p->type]->icon ?? 'fa-file-text-o';
            $r->edit = isset($modul[$p->type]) && Route::has($p->type . '.edit') ? route($p->type . '.edit', $p->id) : null;
            $r->ringkasan = str(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', (string) $p->getRawOriginal('content'))))))->trim()->limit(220)->toString();

            return $r;
        })->values());

        return view('cms::backend.security.konten.index', [
            'siap' => true, 'daftar' => $daftar, 'saring' => ['status' => $status, 'cari' => $cari],
            'jumlah' => collect(['' => ContentGuard::MENUNGGU, ContentGuard::TEMUAN => ContentGuard::TEMUAN, ContentGuard::DICEGAH => ContentGuard::DICEGAH, 'riwayat' => 'riwayat'])->map(fn ($k) => $kueri($k)->count())->all(),
            'orang' => User::withoutGlobalScopes()->whereIn('id', $daftar->pluck('user_id')->merge($daftar->pluck('diputus_oleh'))->filter()->unique())->pluck('name', 'id'),
            'opsi' => ContentGuard::opsi(), 'multi' => $multi,
        ]);
    }

    public function tindak(Request $request)
    {
        $this->pastikanAdmin($request);
        $isi = $request->validate(['aksi' => 'required|in:setujui,tolak', 'ids' => 'required|array|max:50', 'ids.*' => ['required', 'string', 'regex:/^\d+:[0-9a-f]{16}$/']]);
        abort_unless(ContentGuard::siap(), 404);
        $gagal = [];
        $jenis = [];
        foreach ($isi['ids'] as $nilai) {
            [$id, $cap] = explode(':', $nilai);
            $post = Post::withoutGlobalScope('tenant')->whereKey(DB::table(ContentGuard::TABEL)->where('id', $id)->value('post_id'))->first(['id', 'type', ...(config('modules.multisite_enabled') ? ['tenant_id'] : [])]);
            if ($pesan = ContentGuard::putuskan((int) $id, $cap, $isi['aksi'] === 'setujui', $request->user())) {
                $gagal[] = $pesan;
            } elseif ($post) {
                $jenis[$post->type . '|' . $post->tenant_id] = [$post->type, $post->tenant_id ? (int) $post->tenant_id : null];
            }
        }
        foreach ($jenis as [$tipe, $tenant]) {
            app(PostController::class)->recache($tipe, $tenant);
        }
        $berhasil = count($isi['ids']) - count($gagal);
        abort_if(!$berhasil, 422, $gagal[0] ?? '');

        return response()->json(['message' => ($berhasil === 1 && !$gagal ? 'Keputusan disimpan.' : $berhasil . ' keputusan disimpan.') . ($gagal ? ' ' . count($gagal) . ' gagal: ' . $gagal[0] : '')]);
    }

    public function pindai(Request $request)
    {
        $this->pastikanAdmin($request);
        abort_unless(ContentGuard::siap(), 404);
        $sesudah = (int) $request->validate(['sesudah' => 'required|integer|min:0'])['sesudah'];

        return response()->json(ContentGuard::pindai($sesudah) + ($sesudah === 0 ? ['jumlah' => ContentGuard::terbit()->count()] : []));
    }

    public function aturan(Request $request)
    {
        $this->pastikanAdmin($request);
        $isi = $request->validate(['konten_situs_aman' => 'nullable|string|max:5000', 'konten_kata' => 'nullable|string|max:5000']);
        $situs = [];
        foreach (ContentGuard::baris((string) ($isi['konten_situs_aman'] ?? '')) as $s) {
            $host = ContentScanner::hostDi($s)[0] ?? null;
            // Akhiran umum seperti "co.id" akan meloloskan semua situs di bawahnya
            if (!$host || preg_match('/^(?:co|or|ac|go|sch|web|my|biz|desa|net|mil|ponpes|com|org)\.[a-z]{2}$/', $host)) {
                return response()->json(['message' => 'Alamat belum benar.', 'errors' => ['konten_situs_aman' => ['“' . $s . '” bukan alamat situs. Contoh: contoh.com']]], 422);
            }
            $situs[] = $host;
        }
        $kata = ContentGuard::baris((string) ($isi['konten_kata'] ?? ''));
        foreach ($kata as $k) {
            if (preg_match_all('/[\pL\pN]/u', $k) < 3) {
                return response()->json(['message' => 'Kata terlalu pendek.', 'errors' => ['konten_kata' => ['“' . $k . '” terlalu pendek. Tulis minimal 3 huruf.']]], 422);
            }
        }
        $tenant = ContentGuard::tenantUtama();
        foreach (['konten_periksa' => $request->boolean('konten_periksa') ? 'Y' : 'N', 'konten_tautan_baru' => $request->boolean('konten_tautan_baru') ? 'Y' : 'N',
            'konten_situs_aman' => implode("\n", array_unique($situs)), 'konten_kata' => implode("\n", $kata)] as $nama => $nilai) {
            SiteOption::tulis($nama, $nilai, $tenant);
        }

        return response()->json(['message' => 'Aturan disimpan.']);
    }
}
