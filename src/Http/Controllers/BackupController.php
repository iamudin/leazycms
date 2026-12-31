<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Services\FullBackupService;
use Leazycms\Web\Services\GoogleDriveService;
use Leazycms\Web\Services\RestoreService;
use Leazycms\Web\Support\Backup\BackupStore;
use Leazycms\Web\Support\Backup\MediaPool;
use Throwable;

/** Backup penuh dan per tenant. Berisi data semua website, jadi hanya untuk admin di domain utama. */
class BackupController extends Controller implements HasMiddleware
{
    public function __construct(private BackupStore $store, private RestoreService $pulih)
    {
    }

    public static function middleware(): array
    {
        return [
            new Middleware('auth'),
            function (Request $request, Closure $next) {
                admin_only();
                abort_if(config('modules.multisite_enabled') && !is_main_domain(), 403);

                return $next($request);
            },
        ];
    }

    /** Tenant yang dipilih; website utama selalu lewat backup penuh. */
    private function tenant(Request $request): ?Tenant
    {
        if (!$request->filled('tenant') || !config('modules.multisite_enabled')) {
            return null;
        }

        return Tenant::where('id', '>', 1)->findOrFail((int) $request->input('tenant'));
    }

    public function index(Request $request, GoogleDriveService $drive)
    {
        rescue(fn () => $this->pulih->bereskan());
        $tenant = $this->tenant($request);
        $semua = $this->store->daftar();
        // Halaman satu tenant: miliknya sendiri dan semua backup penuh, karena keduanya bisa dipakai memulihkannya
        $berkas = $tenant ? array_values(array_filter($semua, fn ($b) => in_array($b['domain'], [null, $tenant->domain], true))) : $semua;
        $penuh = array_values(array_filter($semua, fn ($b) => $b['domain'] === null));
        $atur = $this->store->pengaturan();
        $terakhir = ($tenant ? $berkas : $penuh)[0]['waktu'] ?? null;

        return view('cms::backend.backup', [
            'berkas' => $berkas,
            'tenant' => $tenant,
            'atur' => $atur,
            'keadaan' => $this->store->keadaan(),
            'terakhir' => $terakhir,
            'terlambat' => !$terakhir || $terakhir->lt(now()->subDays(2)),
            'drive' => $drive->terhubung(),
            'driveAtur' => ['id' => GoogleDriveService::opsi('google_drive_client_id'), 'rahasia' => (bool) GoogleDriveService::opsi('google_drive_client_secret'), 'folder' => GoogleDriveService::opsi('google_drive_folder_id')],
            'cron' => '*/30 * * * * cd ' . escapeshellarg(base_path()) . ' && php artisan cms:backup:run --otomatis >/dev/null 2>&1',
            'ukuranMedia' => (new MediaPool($this->store))->ukuran(),
            'jamTerakhir' => BackupStore::JAM_TERAKHIR,
            'namaFolder' => GoogleDriveService::namaFolder(),
            'batasUnggah' => 2 * 1048576,
        ]);
    }

    public function jalankan(Request $request, FullBackupService $service)
    {
        $tenant = $this->tenant($request);
        $untuk = $request->input('untuk');
        $jenis = $tenant && in_array($untuk, ['hapus', 'pindah'], true) ? $untuk : 'manual';
        if ($this->store->sedangBerjalan()) {
            return response()->json(['message' => 'Backup masih berjalan.'], 409);
        }
        $this->store->ubahKeadaan(['status' => 'berjalan', 'jenis' => 'manual', 'tenant' => $tenant?->id, 'tahap' => 'Menyiapkan', 'proses' => 'backup', 'sasaran' => $tenant?->domain, 'persen' => 0, 'mulai' => time(), 'pesan' => null]);
        $satuFile = $jenis === 'manual' && $request->boolean('satu_file');
        FullBackupService::nanti(fn () => $service->jalankan($jenis, $tenant?->id, $satuFile));

        return response()->json(['message' => 'Backup dimulai.']);
    }

    public function periksa(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string'], 'kunci' => ['nullable', 'string', 'max:60'], 'tenant' => ['nullable', 'integer', 'min:2']]);
        try {
            return response()->json($this->pulih->periksa($data['nama'], $data['kunci'] ?? null, $this->nomor($data), $request->getSchemeAndHttpHost()));
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function nomor(array $data): ?int
    {
        return isset($data['tenant']) ? (int) $data['tenant'] : null;
    }

    public function pulihkan(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string'], 'kunci' => ['nullable', 'string', 'max:60'], 'tenant' => ['nullable', 'integer', 'min:2'], 'domain' => ['required', 'string'], 'password' => ['required', 'string']]);
        if (!Hash::check($data['password'], $request->user()->password)) {
            return response()->json(['message' => 'Password salah.'], 422);
        }
        if ($this->store->sedangBerjalan()) {
            return response()->json(['message' => 'Proses lain masih berjalan.'], 409);
        }
        try {
            $r = $this->pulih->periksa($data['nama'], $data['kunci'] ?? null, $this->nomor($data), $alamat = $request->getSchemeAndHttpHost());
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        if ($r['henti']) {
            return response()->json(['message' => $r['henti']], 422);
        }
        // Yang diketik harus cocok dengan yang benar-benar akan diganti
        if (strtolower(trim($data['domain'])) !== strtolower($r['domain'])) {
            return response()->json(['message' => 'Domain yang diketik tidak cocok.'], 422);
        }
        $this->store->ubahKeadaan(['status' => 'berjalan', 'proses' => 'pulih', 'tenant' => $r['tenant'], 'sasaran' => $r['tenant'] ? $r['domain'] : null, 'tahap' => 'Memeriksa backup', 'persen' => 0, 'mulai' => time(), 'pesan' => null, 'catatan' => []]);
        $id = $request->user()->id;
        $pilihan = ['media' => $r['pindahan'] || $request->boolean('media'), 'kode' => $request->boolean('kode')];
        FullBackupService::nanti(fn () => $this->pulih->jalankan($data['nama'], $data['kunci'] ?? null, $pilihan, $id, $r['tenant'], $alamat));

        return response()->json(['message' => 'Pemulihan dimulai.']);
    }

    /** Berkas dikirim sepotong demi sepotong supaya tidak terbentur batas unggah PHP. */
    public function unggah(Request $request)
    {
        $data = $request->validate(['nama' => ['required', 'string'], 'posisi' => ['required', 'integer', 'min:0'], 'ukuran' => ['required', 'integer', 'min:1'], 'potongan' => ['required', 'file']]);
        if (!preg_match(BackupStore::POLA, $data['nama'])) {
            return response()->json(['message' => 'Nama file harus seperti saat diunduh, misalnya backup-penuh-domain-20261226-013000-abcd.zip.'], 422);
        }
        if ($this->store->path($data['nama'])) {
            return response()->json(['message' => 'Backup ini sudah ada di server.'], 422);
        }
        $tujuan = $this->store->dir('berkas') . '/' . $data['nama'] . '.unggah';
        $posisi = (int) $data['posisi'];
        if ($posisi === 0) {
            @unlink($tujuan);
        }
        clearstatcache();
        if ($posisi !== (is_file($tujuan) ? filesize($tujuan) : 0)) {
            return response()->json(['message' => 'Urutan kiriman terputus. Unggah ulang.'], 409);
        }
        file_put_contents($tujuan, $request->file('potongan')->getContent(), FILE_APPEND);
        clearstatcache();
        $diterima = filesize($tujuan);
        if ($diterima >= $data['ukuran']) {
            $zip = new \ZipArchive();
            if ($diterima !== (int) $data['ukuran'] || $zip->open($tujuan, \ZipArchive::RDONLY) !== true) {
                unlink($tujuan);

                return response()->json(['message' => 'File rusak atau bukan zip.'], 422);
            }
            $bertahap = $zip->locateName(MediaPool::ACUAN) !== false;
            $zip->close();
            chmod($tujuan, 0600);
            rename($tujuan, substr($tujuan, 0, -7));
            $this->store->catat($data['nama'], ['bertahap' => $bertahap]);
        }

        return response()->json(['diterima' => $diterima]);
    }

    public function keadaan()
    {
        rescue(fn () => $this->pulih->bereskan());
        $k = $this->store->keadaan();

        return response()->json(['proses' => $k['proses'] ?? 'backup', 'status' => $k['status'], 'tahap' => $k['tahap'] ?? '', 'persen' => $k['persen'] ?? 0, 'pesan' => $k['pesan'] ?? null]);
    }

    public function pengaturan(Request $request)
    {
        $data = $request->validate(['jam' => ['required', 'date_format:H:i', 'before_or_equal:' . BackupStore::JAM_TERAKHIR], 'harian' => ['required', 'integer', 'in:3,7,14']], ['jam.before_or_equal' => 'Jam mulai paling lambat ' . BackupStore::JAM_TERAKHIR . '.']);
        $this->store->simpanPengaturan(['jam' => $data['jam'], 'harian' => (int) $data['harian'], 'otomatis' => $request->boolean('otomatis'), 'kode' => $request->boolean('kode'), 'drive' => $request->boolean('drive')]);

        return response()->json(['message' => 'Pengaturan backup disimpan.']);
    }

    public function simpanDrive(Request $request)
    {
        $data = $request->validate([
            'client_id' => ['nullable', 'string', 'max:200', 'regex:/^\s*[\w.-]+\.apps\.googleusercontent\.com\s*$/'],
            'client_secret' => ['nullable', 'string', 'max:200'],
            'folder' => ['nullable', 'string', 'max:300'],
        ], ['client_id.regex' => 'Client ID harus berakhiran .apps.googleusercontent.com.']);
        $id = trim($data['client_id'] ?? '');
        if ($id === '') {
            GoogleDriveService::simpan(array_fill_keys(['google_drive_client_id', 'google_drive_client_secret', 'google_drive_folder_id', 'google_drive_refresh_token'], null));

            return response()->json(['message' => 'Pengaturan Google Drive dikosongkan.']);
        }
        $lamaId = (string) GoogleDriveService::opsi('google_drive_client_id');
        $lamaRahasia = (string) GoogleDriveService::opsi('google_drive_client_secret');
        // Yang tersimpan tidak pernah ditampilkan, jadi kosong berarti tidak diganti
        $rahasia = trim($data['client_secret'] ?? '') ?: ($id === $lamaId ? $lamaRahasia : '');
        if ($rahasia === '') {
            return response()->json(['message' => 'Client Secret belum diisi.'], 422);
        }
        $folder = trim($data['folder'] ?? '');
        if (preg_match('#/folders/([\w-]+)#', $folder, $m)) {
            $folder = $m[1];
        }
        if ($folder !== '' && !preg_match('/^[\w-]+$/', $folder)) {
            return response()->json(['message' => 'ID folder tidak dikenal.'], 422);
        }
        $ganti = $id !== $lamaId || $rahasia !== $lamaRahasia;
        // Izin dari Google hanya berlaku untuk Client ID yang memintanya
        GoogleDriveService::simpan(['google_drive_client_id' => $id, 'google_drive_client_secret' => $rahasia, 'google_drive_folder_id' => $folder] + ($ganti ? ['google_drive_refresh_token' => null] : []));

        return response()->json(['message' => $ganti ? 'Tersimpan. Sekarang tekan Hubungkan.' : 'Tersimpan.']);
    }

    public function hubungkanDrive(Request $request)
    {
        $id = GoogleDriveService::opsi('google_drive_client_id');
        if (!$id || !GoogleDriveService::opsi('google_drive_client_secret')) {
            return redirect()->route('backup')->with('danger', 'Isi dan simpan Client ID dan Client Secret lebih dulu.');
        }
        $request->session()->put('drive_state', $state = Str::random(40));

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $id,
            'redirect_uri' => route('setting.gdrive.callback'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/drive.file',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ]));
    }

    public function terimaDrive(Request $request)
    {
        $state = $request->session()->pull('drive_state');
        $kembali = redirect()->route('backup');
        if (!$request->filled('code')) {
            return $kembali->with('danger', 'Google Drive tidak jadi dihubungkan.');
        }
        // Tanpa ini, orang lain bisa mengarahkan admin untuk menghubungkan Drive miliknya
        if (!$state || !hash_equals($state, (string) $request->query('state'))) {
            return $kembali->with('danger', 'Permintaan ini tidak dimulai dari halaman Backup. Tekan Hubungkan lagi.');
        }
        try {
            $jawab = Http::asForm()->timeout(30)->post('https://oauth2.googleapis.com/token', [
                'client_id' => GoogleDriveService::opsi('google_drive_client_id'),
                'client_secret' => GoogleDriveService::opsi('google_drive_client_secret'),
                'code' => $request->query('code'),
                'redirect_uri' => route('setting.gdrive.callback'),
                'grant_type' => 'authorization_code',
            ]);
        } catch (Throwable $e) {
            Log::error('Google Drive gagal dihubungkan: ' . $e->getMessage());

            return $kembali->with('danger', 'Google tidak menjawab. Coba lagi.');
        }
        if (!$token = $jawab->json('refresh_token')) {
            Log::error('Google Drive gagal dihubungkan: ' . $jawab->json('error') . ' ' . $jawab->json('error_description'));

            return $kembali->with('danger', $jawab->json('error') === 'invalid_client' ? 'Client ID atau Client Secret salah.' : 'Google tidak memberi izin tetap. Hapus akses aplikasi ini di akun Google, lalu hubungkan lagi.');
        }
        GoogleDriveService::simpan(['google_drive_refresh_token' => $token]);

        return $kembali->with('success', 'Google Drive terhubung.');
    }

    public function putuskanDrive()
    {
        GoogleDriveService::simpan(['google_drive_refresh_token' => null]);

        return redirect()->route('backup')->with('success', 'Google Drive diputus.');
    }

    public function kunci(Request $request)
    {
        $data = $request->validate(['aksi' => ['required', 'in:lihat,disimpan,baru'], 'nama' => ['nullable', 'string']]);
        $aksi = $data['aksi'];
        if ($aksi === 'disimpan') {
            $this->store->simpanPengaturan(['kunci_disimpan' => true]);

            return response()->json(['message' => 'Dicatat.']);
        }
        if (!Hash::check((string) $request->input('password'), $request->user()->password)) {
            return response()->json(['message' => 'Password salah.'], 422);
        }
        if (isset($data['nama'])) {
            // Kunci satu file pindahan; kunci bersama tidak pernah ditampilkan di sini
            try {
                $kunci = $this->store->kunciBerkas($data['nama']);
            } catch (Throwable $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return $kunci ? response()->json(['kunci' => $kunci]) : response()->json(['message' => 'File ini memakai kunci backup biasa.'], 422);
        }
        try {
            return response()->json(['kunci' => $this->store->kunci()]);
        } catch (Throwable $e) {
            // Kunci hanya diganti bila yang lama memang tidak terbaca; berkas lama tetap butuh kunci lamanya
            if ($aksi === 'baru') {
                return response()->json(['kunci' => $this->store->kunciBaru()]);
            }

            return response()->json(['message' => $e->getMessage(), 'rusak' => true], 422);
        }
    }

    public function unduh(string $nama)
    {
        return response()->download($this->store->path($nama) ?? abort(404));
    }

    public function hapus(string $nama)
    {
        unlink($this->store->path($nama) ?? abort(404));
        if ($giliran = $this->store->ambilGiliran()) {
            rescue(fn () => (new MediaPool($this->store))->bersihkan());
            fclose($giliran);
        }

        return response()->json(['message' => 'Backup dihapus.']);
    }
}
