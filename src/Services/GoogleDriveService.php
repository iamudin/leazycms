<?php

namespace Leazycms\Web\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Leazycms\Web\Support\Backup\BackupStore;
use Leazycms\Web\Support\Backup\MediaPool;

class GoogleDriveService
{
    protected ?string $clientId;
    protected ?string $clientSecret;
    protected ?string $refreshToken;
    protected ?string $folderId;
    private const BERKAS = 'https://www.googleapis.com/drive/v3/files';
    private const JENIS_FOLDER = 'application/vnd.google-apps.folder';

    /** Folder buatan CMS; null bila belum dicari, false bila tidak bisa dipakai. */
    private string|false|null $folderSendiri = null;

    public function __construct()
    {
        $this->clientId = self::opsi('google_drive_client_id');
        $this->clientSecret = self::opsi('google_drive_client_secret');
        $this->refreshToken = self::opsi('google_drive_refresh_token');
        $this->folderId = self::opsi('google_drive_folder_id');
    }

    /** Pada multisite dibaca langsung dari website utama, karena get_option() kosong saat dijalankan dari cron. */
    public static function opsi(string $nama): ?string
    {
        $nilai = config('modules.multisite_enabled')
            ? \Illuminate\Support\Facades\DB::table('options')->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', 1))->where('name', $nama)->orderByDesc('tenant_id')->value('value')
            : get_option($nama);

        return is_scalar($nilai) && $nilai !== '' ? (string) $nilai : null;
    }

    /** Milik website utama. @param  array<string,?string>  $nilai  null berarti dihapus */
    public static function simpan(array $nilai): void
    {
        $multi = config('modules.multisite_enabled');
        $utama = $multi ? 1 : null;
        \Illuminate\Support\Facades\DB::transaction(function () use ($nilai, $multi, $utama) {
            foreach ($nilai as $nama => $isi) {
                \Illuminate\Support\Facades\DB::table('options')->where('name', $nama)->when($multi, fn ($q) => $q->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $utama)))->delete();
                if ($isi !== null && $isi !== '') {
                    \Illuminate\Support\Facades\DB::table('options')->insert(['name' => $nama, 'value' => $isi, 'autoload' => 1] + ($multi ? ['tenant_id' => $utama] : []));
                }
            }
        });
        if ($multi) {
            \Illuminate\Support\Facades\Cache::forget('tenant:master:' . parse_url(config('app.url'), PHP_URL_HOST) . ':options');
            \Illuminate\Support\Facades\Cache::forget('tenant:' . tenant()->domain . ':options');
        }
    }

    /**
     * Dapatkan Access Token baru menggunakan Refresh Token
     */
    public function getAccessToken(): ?string
    {
        if (!$this->clientId || !$this->clientSecret || !$this->refreshToken) {
            return null;
        }

        try {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
                'refresh_token' => $this->refreshToken,
                'grant_type' => 'refresh_token',
            ]);

            if ($response->successful()) {
                return $response->json('access_token');
            }
            
            Log::error('Google Drive getAccessToken gagal: ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Google Drive getAccessToken error: ' . $e->getMessage());
        }

        return null;
    }

    public function terhubung(): bool
    {
        return $this->clientId && $this->clientSecret && $this->refreshToken;
    }

    /**
     * Kirim file bertahap (resumable), 8 MB sekali kirim, supaya backup besar tidak ditampung di memori.
     */
    public function upload(string $filePath, string $fileName, ?callable $maju = null): bool
    {
        $token = $this->getAccessToken();
        if (!$token || !is_file($filePath)) {
            return false;
        }
        $folder = $this->folderId ?: $this->folderSendiri($token);
        $ukuran = filesize($filePath);
        $fh = fopen($filePath, 'rb');

        try {
            $mulai = Http::withToken($token)
                ->withHeaders(['X-Upload-Content-Type' => 'application/zip', 'X-Upload-Content-Length' => (string) $ukuran])
                ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,size', ['name' => $fileName] + ($folder ? ['parents' => [$folder]] : []));
            $alamat = $mulai->header('Location');
            if (!$mulai->successful() || !$alamat) {
                Log::error('Google Drive upload ditolak: ' . $mulai->body());

                return false;
            }

            $posisi = 0;
            $gagal = 0;
            while ($posisi < $ukuran) {
                fseek($fh, $posisi);
                $potong = fread($fh, 8 * 1048576);
                $akhir = $posisi + strlen($potong) - 1;
                try {
                    $jawab = Http::timeout(300)->withOptions(['allow_redirects' => false])
                        ->withHeaders(['Content-Range' => "bytes {$posisi}-{$akhir}/{$ukuran}"])
                        ->withBody($potong, 'application/zip')->put($alamat);
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    $jawab = null;
                }
                if ($jawab?->successful()) {
                    $maju && $maju(1);

                    return (int) $jawab->json('size', $ukuran) === $ukuran;
                }
                if ($jawab?->status() === 308) {
                    // Google memberi tahu sampai bita mana yang sudah diterima
                    $posisi = preg_match('/bytes=0-(\d+)/', $jawab->header('Range'), $m) ? (int) $m[1] + 1 : 0;
                    $gagal = 0;
                    $maju && $maju($posisi / $ukuran);
                    continue;
                }
                if (++$gagal > 3 || ($jawab && $jawab->status() < 500)) {
                    Log::error('Google Drive upload terputus: ' . ($jawab ? $jawab->status() . ' ' . $jawab->body() : 'tidak ada sambungan'));

                    return false;
                }
                sleep($gagal);
            }
        } catch (\Throwable $e) {
            Log::error('Google Drive upload error: ' . $e->getMessage());
        } finally {
            fclose($fh);
        }

        return false;
    }

    public static function namaFolder(): string
    {
        return 'LeazyCMS Backup - ' . app(BackupStore::class)->host();
    }

    /**
     * Folder khusus website ini, dibuat bila belum ada. Dikenali dari penandanya, jadi boleh diganti nama atau dipindahkan.
     * Bila Google menolak, backup tetap dikirim tanpa folder karena yang terpenting salinannya sampai.
     */
    private function folderSendiri(string $token): ?string
    {
        if ($this->folderSendiri !== null) {
            return $this->folderSendiri ?: null;
        }
        $this->folderSendiri = false;
        $host = app(BackupStore::class)->host();
        try {
            $cari = Http::withToken($token)->get(self::BERKAS, [
                'q' => "mimeType = '" . self::JENIS_FOLDER . "' and trashed = false and appProperties has { key='leazycms_backup' and value='{$host}' }",
                'fields' => 'files(id)', 'spaces' => 'drive', 'orderBy' => 'createdTime', 'pageSize' => 1,
            ]);
            // Pencarian yang gagal tidak sama dengan belum ada; jangan sampai foldernya dibuat dobel
            if (!$cari->successful()) {
                Log::error('Google Drive folder tidak bisa dicari: ' . $cari->body());

                return null;
            }
            if (!$id = $cari->json('files.0.id')) {
                $buat = Http::withToken($token)->post(self::BERKAS . '?fields=id', ['name' => self::namaFolder(), 'mimeType' => self::JENIS_FOLDER, 'appProperties' => ['leazycms_backup' => $host]]);
                if (!$id = $buat->successful() ? $buat->json('id') : null) {
                    Log::error('Google Drive folder tidak bisa dibuat: ' . $buat->body());

                    return null;
                }
            }
            $this->folderSendiri = (string) $id;
            $this->pindahkanLama($token, $this->folderSendiri, $host);
        } catch (\Throwable $e) {
            Log::error('Google Drive folder error: ' . $e->getMessage());
        }

        return $this->folderSendiri ?: null;
    }

    /** Backup yang dulu dikirim ke halaman utama Drive ikut masuk folder. Yang sudah dipindahkan pemiliknya ke tempat lain dibiarkan. */
    private function pindahkanLama(string $token, string $folder, string $host): void
    {
        $lama = Http::withToken($token)->get(self::BERKAS, ['q' => "name contains '.zip' and trashed = false and 'root' in parents", 'fields' => 'files(id, name)', 'spaces' => 'drive', 'pageSize' => 1000]);
        foreach ($lama->json('files') ?? [] as $f) {
            if ((preg_match(BackupStore::POLA, $f['name'], $m) || preg_match(MediaPool::POLA, $f['name'], $m)) && $m['host'] === $host) {
                Http::withToken($token)->patch(self::BERKAS . "/{$f['id']}?" . http_build_query(['addParents' => $folder, 'removeParents' => 'root', 'fields' => 'id']));
            }
        }
    }

    /**
     * Ambil list file ZIP di folder / root 
     */
    public function list(): array
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return [];
        }

        // Cari file dengan nama berakhiran .zip
        $query = "name contains '.zip' and mimeType != 'application/vnd.google-apps.folder' and trashed = false";
        if ($this->folderId) {
            $query .= " and '" . $this->folderId . "' in parents";
        }

        try {
            $files = [];
            $lanjut = null;
            do {
                $response = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
                    'q' => $query,
                    'fields' => 'nextPageToken, files(id, name, size, modifiedTime)',
                    'spaces' => 'drive',
                    'orderBy' => 'modifiedTime desc',
                    'pageSize' => 1000,
                ] + ($lanjut ? ['pageToken' => $lanjut] : []));
                $files = array_merge($files, $response->json('files') ?? []);
            } while ($response->successful() && ($lanjut = $response->json('nextPageToken')));

            if ($response->successful()) {
                return array_map(function($file) {
                    return [
                        'id' => $file['id'],
                        'name' => $file['name'],
                        'size' => $file['size'] ?? 0,
                        'time' => isset($file['modifiedTime']) ? strtotime($file['modifiedTime']) : time(),
                    ];
                }, $files);
            }
            
            Log::error('Google Drive list gagal: ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Google Drive list error: ' . $e->getMessage());
        }

        return [];
    }

    /** Unduh langsung ke berkas, tanpa ditampung di memori. */
    public function unduh(string $id, string $tujuan, int $ukuran): bool
    {
        try {
            $token = $this->getAccessToken();

            return $token
                && Http::withToken($token)->timeout(1800)->sink($tujuan)->get('https://www.googleapis.com/drive/v3/files/' . $id, ['alt' => 'media'])->successful()
                && filesize($tujuan) === $ukuran;
        } catch (\Throwable $e) {
            Log::error('Google Drive unduh gagal: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Hapus file berdasarkan ID
     */
    public function delete(string $fileId): bool
    {
        $token = $this->getAccessToken();
        if (!$token) {
            return false;
        }

        try {
            $response = Http::withToken($token)->delete('https://www.googleapis.com/drive/v3/files/' . $fileId);
            
            if ($response->successful() || $response->status() === 204) {
                return true;
            }
            
            Log::error('Google Drive delete gagal: ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Google Drive delete error: ' . $e->getMessage());
        }

        return false;
    }
}
