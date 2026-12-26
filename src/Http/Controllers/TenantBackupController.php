<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Leazycms\Web\Services\FullBackupService;
use Leazycms\Web\Services\RestoreService;
use Leazycms\Web\Support\Backup\BackupStore;
use Throwable;

/**
 * Backup mandiri di panel tenant, bila diizinkan dari menu Tenant. Tenant hanya melihat miliknya sendiri. Berkas, kunci, dan
 * rincian kesalahan tidak ditampilkan, karena satu kunci dipakai untuk semua website.
 */
class TenantBackupController extends Controller implements HasMiddleware
{
    private const PULIH_SEHARI = 3;

    public function __construct(private BackupStore $store, private FullBackupService $backup, private RestoreService $pulih)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function (Request $request, Closure $next) {
                admin_only();
                abort_unless(self::boleh(), 403);

                return $next($request);
            },
        ];
    }

    public static function boleh(): bool
    {
        return config('modules.multisite_enabled') && !is_main_domain() && app()->has('tenant')
            && in_array((app('tenant.options') + app('default.options'))['allow_backup'] ?? null, ['1', 1, 'true', true, 'Y', 'y'], true);
    }

    /** Dikenali dari nomor tenant, karena domain yang sama bisa pernah dipakai tenant lain. */
    private function milik(): array
    {
        return array_values(array_filter($this->store->daftar(), fn ($b) => $b['domain'] !== null && ($b['tenant'] ?? null) === (int) tenant()->id));
    }

    private function hariIni(array $berkas, string $jenis): int
    {
        return count(array_filter($berkas, fn ($b) => $b['jenis'] === $jenis && $b['waktu']->isToday()));
    }

    public function index()
    {
        $this->lanjutkan();
        $berkas = $this->milik();

        return view('cms::backend.tenant-backup', [
            'berkas' => $berkas,
            'keadaan' => $this->ringkas(),
            'sudahHariIni' => $this->hariIni($berkas, 'mandiri') > 0,
            'domain' => tenant()->domain,
        ]);
    }

    public function jalankan()
    {
        if (in_array($this->ringkas()['status'], ['antre', 'berjalan'], true)) {
            return response()->json(['message' => 'Proses sebelumnya masih berjalan.'], 409);
        }
        if ($this->hariIni($this->milik(), 'mandiri')) {
            return response()->json(['message' => 'Backup hari ini sudah dibuat. Buat lagi besok.'], 422);
        }
        $this->store->antre((int) tenant()->id);
        FullBackupService::nanti();

        return response()->json(['message' => 'Backup dimulai.']);
    }

    public function pulihkan(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string'], 'domain' => ['required', 'string'], 'password' => ['required', 'string']]);
        $id = (int) tenant()->id;
        $berkas = $this->milik();
        abort_unless(in_array($data['nama'], array_column($berkas, 'nama'), true), 404);
        if (!Hash::check($data['password'], $request->user()->password)) {
            return response()->json(['message' => 'Password salah.'], 422);
        }
        if (strtolower(trim($data['domain'])) !== strtolower(tenant()->domain)) {
            return response()->json(['message' => 'Domain yang diketik tidak cocok.'], 422);
        }
        if ($this->hariIni($berkas, 'pengaman') >= self::PULIH_SEHARI) {
            return response()->json(['message' => 'Pemulihan dibatasi ' . self::PULIH_SEHARI . ' kali sehari. Coba lagi besok.'], 422);
        }
        if ($this->store->sedangBerjalan() || $this->ringkas()['status'] === 'antre') {
            return response()->json(['message' => 'Server sedang mengerjakan backup. Coba lagi beberapa menit lagi.'], 409);
        }
        try {
            $r = $this->pulih->periksa($data['nama']);
        } catch (Throwable $e) {
            report($e);
            $r = null;
        }
        if (!$r || $r['henti'] || !$r['khusus'] || (int) $r['tenant'] !== $id) {
            return response()->json(['message' => 'Backup ini tidak bisa dipulihkan. Hubungi pengelola.'], 422);
        }
        $this->store->ubahKeadaan(['status' => 'berjalan', 'proses' => 'pulih', 'tenant' => $id, 'sasaran' => tenant()->domain, 'tahap' => 'Memeriksa backup', 'persen' => 0, 'mulai' => time(), 'pesan' => null, 'catatan' => []]);
        FullBackupService::nanti(fn () => $this->pulih->jalankan($data['nama'], null, ['media' => true, 'kode' => false]));

        return response()->json(['message' => 'Pemulihan dimulai.']);
    }

    public function keadaan()
    {
        $this->lanjutkan();

        return response()->json($this->ringkas());
    }

    /** Bereskan pemulihan yang terputus, dan kerjakan antrean yang ditinggalkan proses yang mati. */
    private function lanjutkan(): void
    {
        rescue(fn () => $this->pulih->bereskan());
        if ($this->store->antrean() && !$this->store->sedangBerjalan()) {
            FullBackupService::nanti();
        }
    }

    private function ringkas(): array
    {
        $k = $this->store->keadaanTenant((int) tenant()->id);
        $proses = $k['proses'] ?? 'backup';

        return [
            'status' => $k['status'],
            'proses' => $proses,
            'tahap' => $k['status'] === 'antre' ? 'Menunggu giliran' : ($k['tahap'] ?? ''),
            'persen' => $k['persen'] ?? 0,
            'selesai' => $k['selesai'] ?? null,
            // Rincian kesalahan bisa memuat keadaan server
            'pesan' => $k['status'] === 'gagal' ? ($proses === 'pulih' ? 'Pemulihan gagal. Website dikembalikan seperti semula.' : 'Backup gagal dibuat.') . ' Coba lagi, atau hubungi pengelola bila tetap gagal.' : null,
        ];
    }
}
