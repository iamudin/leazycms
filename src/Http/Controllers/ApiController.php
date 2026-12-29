<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Support\ApiAccess;
use Leazycms\Web\Support\ApiFields;

/** Data modul dalam bentuk JSON untuk aplikasi atau website lain. Izinnya diatur di Pengaturan > Akses API. */
class ApiController extends Controller
{
    public function __invoke(Request $request, ?string $id = null)
    {
        // Jawabannya tergantung kunci pengirim, jadi tidak boleh tersimpan di cache halaman
        config(['modules.no_cache_for_route' => array_merge((array) config('modules.no_cache_for_route', []), [$request->path()])]);

        $nama = (string) $request->segment(1);
        $modul = ApiAccess::modul()[$nama] ?? null;
        if ($tolak = ApiAccess::tolak($request, $nama)) {
            return $this->galat(...$tolak);
        }
        $setelan = $modul ? ApiAccess::setelan($modul) : null;
        if (!$setelan || !$setelan['buka']) {
            return $this->galat(404, 'Data ini tidak dibuka lewat API.');
        }

        $kolom = $setelan[$id !== null ? 'detail' : 'kolom'];
        // Tulisan berkata sandi tidak ikut: isinya memang tidak untuk umum
        $dasar = Post::query()->with(ApiFields::relasi($kolom))->withTenant()->onType($nama)->published()
            ->where(fn ($q) => $q->whereNull('password')->orWhere('password', ''));

        if ($id !== null) {
            $post = (clone $dasar)->where(ctype_digit($id) ? 'id' : 'slug', $id)->first();

            return $post ? $this->hasil(ApiFields::susun($post, $kolom)) : $this->galat(404, 'Data tidak ditemukan.');
        }

        $teks = fn (string $k) => is_string($request->query($k)) ? trim($request->query($k)) : '';
        $jumlah = (int) $teks('limit');
        $daftar = ApiFields::ambilKolom($dasar, $kolom)
            ->when($teks('category') !== '', fn ($q) => $q->whereHas('category', fn ($q) => $q->where('slug', $teks('category'))))
            ->when($teks('q') !== '', fn ($q) => $q->where('title', 'like', '%' . addcslashes(mb_substr($teks('q'), 0, 100), '%_\\') . '%'))
            ->latest('created_at')->latest('id')
            ->paginate($jumlah > 0 ? min($jumlah, ApiAccess::MAKS_JUMLAH) : $setelan['jumlah'])
            ->appends(array_filter(['limit' => $jumlah > 0 ? $jumlah : null, 'category' => $teks('category'), 'q' => $teks('q')]));

        return $this->hasil($daftar->through(fn (Post $p) => ApiFields::susun($p, $kolom)));
    }

    private function hasil($data)
    {
        return response()->json(['code' => 200, 'status' => 'success', 'data' => $data], 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function galat(int $kode, string $pesan)
    {
        return response()->json(['code' => $kode, 'status' => 'error', 'message' => $pesan], $kode, $kode === 429 ? ['Retry-After' => 60] : [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
