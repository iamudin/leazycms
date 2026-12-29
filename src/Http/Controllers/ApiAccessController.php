<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Support\ApiAccess;
use Leazycms\Web\Support\ApiFields;

/** Pengaturan > Akses API: kunci akses, modul yang dibuka, dan data yang dikirim tiap modul. Hanya admin website. */
class ApiAccessController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    private function pastikan(): void
    {
        admin_only();
        abort_unless(ApiAccess::boleh(), 404);
    }

    public function index()
    {
        $this->pastikan();
        $modul = collect(ApiAccess::modul())->map(fn ($m) => (object) (ApiAccess::setelan($m) + ['judul' => $m->title, 'ikon' => $m->icon, 'nama' => $m->name]));

        return view('cms::backend.api.index', [
            'modul' => $modul->sortBy('judul')->sortByDesc('buka'),
            'kunci' => ApiAccess::kunci(),
            'pakai' => ApiAccess::pemakaian(),
            'terbuka' => ApiAccess::terbuka(),
            'ipBebas' => implode(', ', ApiAccess::ipBebas()),
            'utama' => is_main_domain(),
        ]);
    }

    /** Membuat kunci baru, atau mengubah nama, modul, dan IP kunci yang sudah ada. */
    public function simpanKunci(Request $request)
    {
        $this->pastikan();
        $isi = $request->validate([
            'id' => 'nullable|string|max:20',
            'nama' => 'required|string|max:60',
            'cakupan' => ['required', Rule::in(['semua', 'pilihan'])],
            'modul' => 'nullable|array|required_if:cakupan,pilihan',
            'modul.*' => ['string', Rule::in(array_keys(ApiAccess::modul()))],
            'ip' => 'nullable|string|max:500',
        ], ['nama.required' => 'Tulis nama aplikasi yang memakai kunci ini.', 'modul.*' => 'Pilih minimal satu data.']);
        $ip = $this->daftarIp($isi['ip'] ?? '', 'ip');
        $modul = $isi['cakupan'] === 'pilihan' ? array_values(array_unique($isi['modul'])) : [];
        $nama = trim(strip_tags($isi['nama'])) ?: 'Tanpa nama';

        if (!empty($isi['id'])) {
            abort_unless(ApiAccess::ubah($isi['id'], ['nama' => $nama, 'modul' => $modul, 'ip' => $ip]), 404, 'Kunci tidak ditemukan. Mungkin sudah dihapus.');

            return response()->json(['message' => 'Kunci "' . $nama . '" disimpan.']);
        }
        abort_if(count(ApiAccess::kunci()) >= ApiAccess::MAKS_KUNCI, 422, 'Paling banyak ' . ApiAccess::MAKS_KUNCI . ' kunci. Hapus yang tidak dipakai lagi.');

        return response()->json(['message' => 'Kunci "' . $nama . '" dibuat.', 'kunci' => ApiAccess::buat($nama, $modul, $ip)]);
    }

    /** Sakelar dan tombol hapus di daftar. ID-nya "k:" untuk kunci dan "m:" untuk modul. */
    public function tindak(Request $request)
    {
        $this->pastikan();
        $isi = $request->validate(['aksi' => ['required', Rule::in(['publish', 'draft', 'hapus'])], 'ids' => 'required|array|size:1', 'ids.*' => 'string|max:100']);
        $jenis = Str::before($isi['ids'][0], ':');
        $id = Str::after($isi['ids'][0], ':');
        $nyala = $isi['aksi'] === 'publish';

        if ($jenis === 'k') {
            $ada = $isi['aksi'] === 'hapus' ? ApiAccess::hapus($id) : ApiAccess::ubah($id, ['aktif' => $nyala]);
            abort_unless($ada, 404, 'Kunci tidak ditemukan. Mungkin sudah dihapus.');

            return response()->json(['message' => $isi['aksi'] === 'hapus' ? 'Kunci dihapus.' : ($nyala ? 'Kunci bisa dipakai lagi.' : 'Kunci dimatikan.')]);
        }
        $modul = ApiAccess::modul()[$id] ?? null;
        abort_if($jenis !== 'm' || !$modul || $isi['aksi'] === 'hapus', 404, 'Data tidak ditemukan.');
        ApiAccess::simpanModul($id, ['buka' => $nyala]);

        return response()->json(['message' => $modul->title . ($nyala ? ' bisa diambil lewat API.' : ' ditutup dari API.')]);
    }

    /** IP yang boleh tanpa kunci. Milik website utama dan berlaku untuk semua website, seperti sebelumnya. */
    public function ipBebas(Request $request)
    {
        $this->pastikan();
        abort_unless(is_main_domain(), 404);
        $ip = $this->daftarIp($request->validate(['allow_ip' => 'nullable|string|max:1000'])['allow_ip'] ?? '', 'allow_ip');
        array_map('removeIpFromBlacklist', $ip);
        $multi = app()->has('tenant');
        DB::table('options')->updateOrInsert(['name' => 'allow_ip'] + ($multi ? ['tenant_id' => null] : []), ['value' => implode(',', $ip), 'autoload' => 1]);
        config(['modules.option.allow_ip' => implode(',', $ip)]);
        Cache::forget('tenant:master:' . parse_url(config('app.url'), PHP_URL_HOST) . ':options');

        return response()->json(['message' => $ip ? 'Daftar IP disimpan.' : 'Daftar IP dikosongkan. Sekarang API hanya bisa dibuka dengan kunci.']);
    }

    private function daftarIp(string $teks, string $isian): array
    {
        $daftar = array_values(array_unique(preg_split('/[\s,;]+/', $teks, -1, PREG_SPLIT_NO_EMPTY)));
        foreach ($daftar as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                throw \Illuminate\Validation\ValidationException::withMessages([$isian => 'Alamat IP "' . Str::limit($ip, 45) . '" belum benar. Contoh: 203.0.113.10']);
            }
        }

        return $daftar;
    }

    public function modul(string $modul)
    {
        $this->pastikan();
        $m = ApiAccess::modul()[$modul] ?? null;
        abort_if(!$m, 404);
        $katalog = ApiFields::katalog($m);
        $post = Post::query()->with(ApiFields::relasi($katalog))->withTenant()->onType($modul)->published()
            ->where(fn ($q) => $q->whereNull('password')->orWhere('password', ''))->latest('created_at')->latest('id')->first();

        return view('cms::backend.api.modul', [
            'modul' => $m,
            'katalog' => $katalog,
            'setelan' => ApiAccess::setelan($m),
            'idContoh' => $post?->id,
            'contoh' => $post ? collect($katalog)->map(fn ($i, $id) => $this->ringkas(ApiFields::nilai($post, (string) $id)))->all() : null,
        ]);
    }

    /** Isi panjang dipotong supaya contohnya mudah dibaca. */
    private function ringkas($nilai)
    {
        if (is_array($nilai)) {
            return array_map(fn ($n) => $this->ringkas($n), array_is_list($nilai) ? array_slice($nilai, 0, 2) : $nilai);
        }

        return is_string($nilai) ? Str::limit($nilai, 120, '…') : $nilai;
    }

    public function simpanModul(Request $request, string $modul)
    {
        $this->pastikan();
        $m = ApiAccess::modul()[$modul] ?? null;
        abort_if(!$m, 404);
        $katalog = ApiFields::katalog($m);
        $aturan = ['jumlah' => 'required|integer|min:1|max:' . ApiAccess::MAKS_JUMLAH];
        $pesan = ['jumlah.*' => 'Isi angka 1 sampai ' . ApiAccess::MAKS_JUMLAH . '.'];
        foreach (['daftar', 'detail'] as $b) {
            $aturan += [$b => 'required|array', $b . '.pakai' => 'required|array', $b . '.pakai.*' => 'string', $b . '.nama' => 'array'];
            $pesan += [$b . '.required' => 'Pilih minimal satu data untuk ' . $b . '.', $b . '.pakai.*' => 'Pilih minimal satu data untuk ' . $b . '.'];
        }
        $isi = $request->validate($aturan, $pesan);
        ApiAccess::simpanModul($modul, [
            'jumlah' => (int) $isi['jumlah'],
            'kolom' => $this->kolom($katalog, $isi['daftar'], 'daftar'),
            'kolom_detail' => $this->kolom($katalog, $isi['detail'], 'detail'),
        ]);

        return response()->json(['message' => 'Data API untuk ' . $m->title . ' disimpan.']);
    }

    /** @return array<string, string> isian => nama kunci */
    private function kolom(array $katalog, array $isi, string $bagian): array
    {
        $kolom = [];
        foreach ($katalog as $id => $isian) {
            if (!in_array((string) $id, $isi['pakai'], true)) {
                continue;
            }
            $kunci = $isi['nama'][$id] ?? null;
            $kunci = is_string($kunci) && trim($kunci) !== '' ? trim($kunci) : $isian['kunci'];
            // Nama bawaan dibuat dari isian modul, jadi selalu boleh
            if ($kunci !== $isian['kunci'] && !preg_match(ApiAccess::POLA_KUNCI, $kunci)) {
                abort(422, 'Nama kunci "' . Str::limit($kunci, 40) . '" di ' . $bagian . ' belum benar. Pakai huruf, angka, atau garis bawah tanpa spasi, misalnya nama_produk.');
            }
            foreach ($kolom as $lain => $ada) {
                if ($ada === $kunci || str_starts_with($ada . '.', $kunci . '.') || str_starts_with($kunci . '.', $ada . '.')) {
                    abort(422, 'Di ' . $bagian . ', nama kunci "' . $kunci . '" untuk ' . $isian['label'] . ' bentrok dengan ' . $katalog[$lain]['label'] . '.');
                }
            }
            $kolom[$id] = $kunci;
        }
        abort_if(!$kolom, 422, 'Pilih minimal satu data untuk ' . $bagian . '.');

        return $kolom;
    }
}
