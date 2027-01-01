<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\Adsense;
use Leazycms\Web\Support\AdsensePages;
use Leazycms\Web\Support\SiteCategory;

/** Menu Google AdSense. Di domain utama ada tambahan pengaturan iklan untuk website tenant. */
class AdsenseController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('auth')];
    }

    private function pastikan(): void
    {
        admin_only();
        abort_unless(Adsense::boleh(), 404);
    }

    private function mengaturTenant(): bool
    {
        return config('modules.multisite_enabled') && is_main_domain();
    }

    private function modul()
    {
        return collect(get_module())->filter(fn ($m) => $m->public && $m->name !== 'page' && ($m->web->detail || $m->web->index));
    }

    public function index()
    {
        $this->pastikan();
        $tenant = $this->mengaturTenant();
        $domain = Adsense::domain();

        return view('cms::backend.iklan.adsense', [
            'isi' => Adsense::setelan(),
            'modul' => $this->modul(),
            'domain' => $domain,
            'subdomain' => config('modules.multisite_enabled') && !is_main_domain() && Adsense::subdomainUtama($domain),
            'tenant' => $tenant ? Adsense::setelanTenant() : null,
            'jumlah' => $tenant ? $this->jumlahTenant() : [],
            'tautan' => AdsensePages::tautanAktif(),
            'berkasAda' => is_file(public_path('ads.txt')),
        ] + $this->dataWajib());
    }

    private function dataWajib(): array
    {
        $wajib = AdsensePages::daftar();

        return ['wajib' => $wajib, 'pilihan' => AdsensePages::bisaDipilih($wajib), 'mati' => AdsensePages::modulMati(), 'identitas' => AdsensePages::identitasKosong()];
    }

    /** Buat draf, pilih, atau terbitkan halaman wajib. Jawabannya daftar yang sudah diperbarui. */
    public function halaman(Request $request)
    {
        $this->pastikan();
        abort_if(AdsensePages::modulMati(), 422, 'Menu Halaman dimatikan untuk website ini.');
        $kunci = array_keys(AdsensePages::DAFTAR);
        $isi = $request->validate(['aksi' => 'required|in:buat,pilih,terbitkan', 'kunci' => ['nullable', 'required_unless:aksi,buat', Rule::in($kunci)], 'post' => 'required_if:aksi,pilih|integer']);
        $masalah = null;
        if ($isi['aksi'] === 'buat') {
            $jumlah = AdsensePages::buat(filled($isi['kunci'] ?? null) ? [$isi['kunci']] : $kunci, $request->user());
            $pesan = $jumlah ? ($jumlah > 1 ? $jumlah . ' draf' : 'Draf') . ' sudah dibuat. Periksa isinya, lalu terbitkan.' : 'Halamannya sudah ada.';
        } elseif ($isi['aksi'] === 'pilih') {
            abort_unless(AdsensePages::pilih($isi['kunci'], (int) $isi['post']), 422, 'Halaman itu tidak ditemukan.');
            $pesan = 'Halaman dipilih.';
        } else {
            $masalah = AdsensePages::terbitkan($isi['kunci']);
            $pesan = $masalah ?? 'Halaman ' . AdsensePages::DAFTAR[$isi['kunci']][0] . ' sudah terbit.';
        }

        return response()->json(['message' => $pesan, 'gagal' => (bool) $masalah, 'html' => view('cms::backend.iklan.wajib', $this->dataWajib())->render()]);
    }

    /** Banyaknya tenant di subdomain untuk tiap kategori; kunci kosong berarti belum punya kategori. */
    private function jumlahTenant(): array
    {
        $kategori = DB::table('options')->where('name', 'category')->whereNotNull('tenant_id')->pluck('value', 'tenant_id');
        $jumlah = [];
        foreach (Tenant::where('status', 'active')->get(['id', 'domain']) as $t) {
            if (Adsense::subdomainUtama($t->domain)) {
                foreach (SiteCategory::split($kategori[$t->id] ?? '') ?: [''] as $k) {
                    $jumlah[$k] = ($jumlah[$k] ?? 0) + 1;
                }
            }
        }

        return $jumlah;
    }

    public function simpan(Request $request)
    {
        $this->pastikan();
        $isi = $request->validate([
            'id' => 'nullable|string|max:2000',
            'halaman' => 'nullable|array',
            'halaman.*' => [Rule::in(array_keys(Adsense::HALAMAN))],
            'buka' => 'nullable|array',
            'buka.*' => 'string|max:100',
            'kategori' => 'nullable|array',
            'kategori.*' => [Rule::in(array_keys(SiteCategory::all()))],
        ]);
        $id = Adsense::ambilId($isi['id'] ?? '');
        $aktif = $request->boolean('aktif');
        $diTenant = $this->mengaturTenant() && $request->boolean('tenant_aktif');
        if (filled($isi['id'] ?? null) && !$id) {
            throw ValidationException::withMessages(['id' => 'ID penerbit belum benar. Bentuknya pub- diikuti 16 angka.']);
        }
        if (!$id && ($aktif || $diTenant)) {
            throw ValidationException::withMessages(['id' => 'Isi ID penerbit dulu sebelum menampilkan iklan.']);
        }
        if (($aktif || $diTenant) && ($kurang = AdsensePages::kurang())) {
            throw ValidationException::withMessages([$aktif ? 'aktif' : 'tenant_aktif' => 'Iklan belum bisa dinyalakan. Lengkapi dulu halaman ' . collect($kurang)->join(', ', ' dan ') . '.']);
        }
        $halaman = $isi['halaman'] ?? [];
        if ($aktif && !$halaman) {
            throw ValidationException::withMessages(['halaman[]' => 'Pilih minimal satu halaman.']);
        }
        $kategori = $isi['kategori'] ?? [];
        if ($diTenant && !$kategori && !$request->boolean('tanpa_kategori')) {
            throw ValidationException::withMessages(['kategori[]' => 'Pilih minimal satu kategori website.']);
        }
        $tutup = $this->modul()->pluck('name')->diff($isi['buka'] ?? [])->values()->all();
        Adsense::simpan(['id' => $id, 'aktif' => $aktif, 'halaman' => $halaman, 'tutup' => $tutup]);

        AdsensePages::aturTautan($request->boolean('tautan'));

        if ($this->mengaturTenant()) {
            // Pilihan halamannya sama dengan website utama; modul tenant berbeda-beda, jadi tidak ikut disaring
            Adsense::simpanTenant(['id' => $id, 'aktif' => $diTenant, 'halaman' => $halaman ?: null, 'kategori' => $kategori, 'tanpa_kategori' => $request->boolean('tanpa_kategori')]);
        }

        return response()->json(['message' => 'Pengaturan AdSense disimpan.', 'id' => $id, 'aktif' => $aktif]);
    }
}
