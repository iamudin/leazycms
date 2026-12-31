<?php

namespace Leazycms\Web\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\Backup\BackupBusy;
use Leazycms\Web\Support\Backup\BackupStore;
use Leazycms\Web\Support\Backup\MediaPool;
use Leazycms\Web\Support\Backup\SingleSiteRows;
use Leazycms\Web\Support\Backup\SqlDumper;
use Leazycms\Web\Support\Backup\SqlRestorer;
use Leazycms\Web\Support\Backup\TenantRows;
use Leazycms\Web\Support\CmsVersion;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Backup penuh atau satu tenant. Backup penuh: basis data, semua media (lokal maupun S3/R2), serta template, plugin, dan kode khusus aplikasi,
 * terenkripsi AES-256 dan bisa dibuka 7-Zip dengan kunci backup. Medianya disimpan sekali di MediaPool dan dipakai bersama;
 * pilihan satu file memasukkan semuanya ke dalam zip itu sendiri, untuk dipindah ke server lain.
 */
class FullBackupService
{
    /** Kesalahan beruntun pada satu disk sebelum sisanya dilewati, supaya tidak menunggu ribuan kali. */
    private const BATAS_GAGAL = 5;

    /** Sudah padat, jadi tidak perlu dikompres lagi. */
    private const PADAT = '/\.(jpe?g|png|gif|webp|avif|mp4|webm|mp3|zip|rar|7z|gz|woff2?)$/i';

    private const KODE = ['resources/views/template', 'resources/plugins', 'app', 'routes', 'config', 'database', 'bootstrap/app.php', 'bootstrap/providers.php', 'composer.json', 'composer.lock'];

    /** @var array<int,string> */
    private array $catatan = [];

    /** @var array{0:int,1:int}|null rentang persen bila berjalan sebagai bagian dari pemulihan */
    private ?array $rentang = null;

    private MediaPool $kolam;

    public function __construct(private BackupStore $store, private SqlDumper $dumper)
    {
        $this->kolam = new MediaPool($store);
    }

    /**
     * Jenis "pindah" menyiapkan satu tenant untuk dijadikan website sendiri: satu file, dengan template dan kuncinya sendiri.
     *
     * @return array{nama:string,lengkap:bool,catatan:array}
     */
    public function jalankan(string $jenis = 'manual', ?int $tenant = null, bool $satuFile = false): array
    {
        $giliran = $this->store->ambilGiliran() ?? throw new BackupBusy('Backup lain masih berjalan.');
        if ($jenis === 'mandiri' && !in_array($tenant, $this->store->antrean(), true)) {
            fclose($giliran);
            throw new BackupBusy('Sudah dikerjakan proses lain.');
        }
        $tmp = null;
        try {
            $this->store->ubahKeadaan(['status' => 'berjalan', 'proses' => 'backup', 'jenis' => $jenis, 'tenant' => $tenant, 'sasaran' => null, 'tahap' => 'Menyiapkan', 'persen' => 1, 'mulai' => time(), 'selesai' => null, 'pesan' => null]);
            // Keluar setelah keadaannya tercatat, supaya tenant tidak sempat melihat hasil yang lama
            $jenis === 'mandiri' && $this->store->keluarAntrean($tenant);
            if ($jenis === 'otomatis') {
                $k = $this->store->keadaan();
                $hari = now()->toDateString();
                $this->store->ubahKeadaan(['coba_tanggal' => $hari, 'coba' => ($k['coba_tanggal'] ?? '') === $hari ? ($k['coba'] ?? 0) + 1 : 1]);
            }
            // Sisa proses yang terputus
            File::deleteDirectory($this->store->dir() . '/sementara');
            foreach (array_merge(glob($this->store->dir('berkas') . '/*.bagian*') ?: [], glob($this->kolam->dir() . '/*.bagian*') ?: []) as $sisa) {
                @unlink($sisa);
            }
            foreach (glob($this->store->dir('berkas') . '/*.unggah') ?: [] as $sisa) {
                filemtime($sisa) < time() - 86400 && @unlink($sisa);
            }
            $tmp = $this->store->dir('sementara');

            $hasil = $this->buat($tmp, $jenis, null, $tenant, $satuFile);
            $this->store->ubahKeadaan(['status' => 'selesai', 'persen' => 100, 'tahap' => 'Selesai', 'selesai' => time(), 'nama' => $hasil['nama'], 'pesan' => null]
                + ($jenis === 'otomatis' ? ['otomatis_tanggal' => now()->toDateString()] : []));
            Log::info('Backup selesai', ['berkas' => $hasil['nama'], 'cara' => $jenis] + ($tenant ? ['tenant' => $tenant] : []));

            return $hasil;
        } catch (Throwable $e) {
            Log::error('Backup gagal: ' . $e->getMessage(), ['exception' => $e]);
            $this->store->ubahKeadaan(['status' => 'gagal', 'selesai' => time(), 'pesan' => $e->getMessage()]);
            throw $e;
        } finally {
            $tmp && File::deleteDirectory($tmp);
            fclose($giliran);
        }
    }

    /** Dikerjakan setelah jawaban terkirim, jadi tidak perlu queue worker. Antrean backup mandiri dikerjakan sesudahnya. */
    public static function nanti(?\Closure $kerja = null): void
    {
        app()->terminating(function () use ($kerja) {
            ignore_user_abort(true);
            function_exists('set_time_limit') && @set_time_limit(0);
            try {
                $kerja && $kerja();
            } catch (Throwable) {
                // Sudah dicatat dan ditampilkan lewat keadaan
            }
            rescue(fn () => app(self::class)->kerjakanAntrean());
        });
    }

    public function kerjakanAntrean(): void
    {
        while (!$this->store->sedangBerjalan() && ($id = $this->store->antrean()[0] ?? null)) {
            try {
                Tenant::whereKey($id)->exists() && $this->jalankan('mandiri', $id);
            } catch (BackupBusy) {
                // Didahului proses lain, yang akan melanjutkan antrean ini setelah selesai
                return;
            } catch (Throwable) {
                // Satu yang gagal tidak menghentikan antrean berikutnya
            }
            $this->store->keluarAntrean($id);
        }
    }

    /** Salinan keadaan sekarang sebelum dipulihkan. Dipanggil dari dalam proses pemulihan yang sudah memegang giliran. */
    public function pengaman(string $tmp, bool $kode, int $dari, int $sampai, ?int $tenant = null): array
    {
        $this->rentang = [$dari, $sampai];
        try {
            return $this->buat($tmp, 'pengaman', $kode, $tenant);
        } finally {
            $this->rentang = null;
        }
    }

    private function buat(string $tmp, string $jenis, ?bool $kode = null, ?int $tenant = null, bool $satuFile = false): array
    {
        if (!class_exists(ZipArchive::class) || !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)) {
            throw new RuntimeException('Ekstensi zip di server ini tidak mendukung enkripsi AES-256.');
        }
        if ($pindah = $jenis === 'pindah') {
            $tenant && $tenant !== 1 || throw new RuntimeException('Pilih tenant yang akan dipindah.');
            $satuFile = true;
        }
        $this->catatan = $bekal = [];
        $atur = $this->store->pengaturan();
        $atur['kode'] = $kode ?? $atur['kode'];
        $kunciBersama = $this->store->kunci();
        $kunci = $pindah ? BackupStore::kunciAcak() : $kunciBersama;
        $milik = $saring = $host = null;
        $daftarTenant = [];
        $asalKode = self::KODE;
        if ($tenant || config('modules.multisite_enabled')) {
            $sql = new SqlRestorer();
            $baris = $pindah ? new SingleSiteRows($sql) : new TenantRows($sql);
            try {
                if ($tenant) {
                    $milik = $baris->tenant($tenant) ?? throw new RuntimeException('Tenant tidak ditemukan.');
                    $host = TenantRows::host($milik);
                    $saring = $pindah ? $baris->saringPindah($tenant, $host) : $baris->saring($tenant, $host);
                    // Hanya template yang memang disalin khusus untuk tenant ini, kecuali akan dipasang di server lain
                    $templat = 'resources/views/template/' . $milik['theme'];
                    $asalKode = ($pindah ? preg_match('/^[\w.-]*\w$/', (string) $milik['theme']) : TenantRows::templateSendiri($milik)) && is_dir(base_path($templat)) ? [$templat] : [];
                    $atur['kode'] = ($kode ?? true) && $asalKode;
                    if ($pindah) {
                        $bekal = $baris->pinjaman($tenant) + ['kunci_media' => $baris->kunciMedia($host)];
                        $asalKode || $this->catatan[] = 'Template ' . ($milik['theme'] ?: 'tenant ini') . ' tidak ditemukan, jadi tidak ikut.';
                    }
                    if ($luar = $baris->takBertanda($tenant)) {
                        $this->catatan[] = 'Tabel tanpa penanda tenant tidak ikut: ' . implode(', ', $luar) . '.';
                    }
                } else {
                    $daftarTenant = DB::table('tenants')->orderBy('id')->get(['id', 'domain', 'name'])->map(fn ($t) => (array) $t)->all();
                }
            } finally {
                $sql->tutup();
            }
        }
        $this->periksaRuang($atur['kode'] ? $asalKode : [], $host, $satuFile);

        $this->tahap('Menyalin basis data', 3);
        $baris = $this->dumper->dump("{$tmp}/database.sql", fn ($p) => $this->tahap('Menyalin basis data', 3 + (int) ($p * 22)), $saring);

        [$media, $hilang, $jumlahMedia, $mediaBaru] = $satuFile ? $this->kumpulkanMedia($tmp, $host) : $this->simpanMedia($tmp, $host, $kunci, $jenis);
        $berkasKode = $atur['kode'] ? ['kode.zip' => $this->gabungKode("{$tmp}/kode.zip", $asalKode)] : [];

        $nama = $this->store->namaBaru($milik['domain'] ?? null);
        $bagian = $this->store->dir('berkas') . "/{$nama}.bagian";
        $sidikSql = hash_file('sha256', "{$tmp}/database.sql");
        $manifest = [
            'format' => $milik ? 'leazycms-backup-tenant' : 'leazycms-backup',
            'versi' => $satuFile ? 2 : 3,
            'dibuat' => now()->toIso8601String(),
            'host' => $this->store->host(),
            'multisite' => (bool) config('modules.multisite_enabled'),
            'php' => PHP_VERSION,
            'basis_data' => ['sha256' => $sidikSql, 'baris' => $baris],
            'media' => ['jumlah' => $jumlahMedia, 'tersalin' => count($media), 'tidak_tersalin' => $hilang] + ($satuFile ? [] : ['isi' => (object) $media]),
            'kode' => $atur['kode'],
            'tenant' => $milik ?? $daftarTenant,
            'kunci' => BackupStore::sidik($kunci),
            'app_key' => BackupStore::sidik((string) config('app.key')),
            'cms' => CmsVersion::current(),
            'disk' => config('filesystems.default'),
        ] + ($pindah ? ['pindah' => true, 'bekal' => $bekal] : []);
        file_put_contents("{$tmp}/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));

        $zip = new ZipArchive();
        if ($zip->open($bagian, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas backup tidak bisa dibuat.');
        }
        $zip->setPassword($kunci);
        $zip->setArchiveComment('LeazyCMS backup v2, kunci ' . BackupStore::sidik($kunci));
        $isi = ['manifest.json' => "{$tmp}/manifest.json", 'database.sql' => "{$tmp}/database.sql"] + ($satuFile ? $media : []) + $berkasKode;
        foreach ($isi as $entri => $path) {
            $entri = (string) $entri;
            if (!$zip->addFile($path, $entri) || !$zip->setEncryptionName($entri, ZipArchive::EM_AES_256)) {
                throw new RuntimeException("Gagal memasukkan {$entri}.");
            }
            if (preg_match(self::PADAT, $entri)) {
                $zip->setCompressionName($entri, ZipArchive::CM_STORE);
            }
        }
        if (!$satuFile) {
            $zip->addFromString(MediaPool::ACUAN, implode("\n", array_column($media, 0)));
        }
        $zip->registerProgressCallback(0.02, fn ($p) => $this->tahap('Mengemas dan mengenkripsi', 70 + (int) ($p * 10)));
        if (!$zip->close()) {
            throw new RuntimeException('Gagal mengemas backup. Periksa sisa ruang disk.');
        }

        $this->tahap('Memeriksa hasil', 81);
        $this->periksaHasil($bagian, $kunci, count($isi) + ($satuFile ? 0 : 1), $sidikSql);
        chmod($bagian, 0600);
        rename($bagian, $this->store->dir('berkas') . "/{$nama}");

        $lengkap = !$this->catatan;
        $this->store->catat($nama, ['lengkap' => $lengkap, 'jenis' => $jenis, 'tenant' => isset($milik['id']) ? (int) $milik['id'] : null, 'media_luput' => count($hilang), 'drive' => null, 'media' => count($media), 'bertahap' => !$satuFile, 'media_baru' => $mediaBaru, 'baris' => array_sum($baris), 'sidik' => $manifest['kunci'], 'catatan' => $this->catatan]
            + ($pindah ? ['kunci_sendiri' => Crypt::encryptString($kunci)] : [])
            // Media yang masih ada tetapi tidak tersalin tidak boleh ikut dihapus bersama tenantnya
            + ($jenis === 'hapus' ? ['luput' => array_values(array_map(fn ($h) => "{$h['disk']}:{$h['path']}", array_filter($hilang, fn ($h) => $h['sebab'] !== 'berkasnya sudah tidak ada')))] : []));

        // Yang lama tidak dibersihkan di sini: berkas yang sedang dipulihkan bisa termasuk di dalamnya
        if ($jenis === 'pengaman') {
            return ['nama' => $nama, 'lengkap' => $lengkap, 'catatan' => $this->catatan];
        }
        if ($milik) {
            foreach ($this->store->usangTenant($nama) as $lama) {
                @unlink($this->store->dir('berkas') . "/{$lama}");
            }
            rescue(fn () => $this->kolam->bersihkan($kunciBersama));

            return ['nama' => $nama, 'lengkap' => $lengkap, 'catatan' => $this->catatan];
        }
        $drive = $this->keDrive($nama, (bool) $atur['drive'], $satuFile ? [] : $media);
        foreach ($this->store->usang($this->store->daftar()) as $lama) {
            @unlink($this->store->dir('berkas') . "/{$lama}");
        }
        rescue(fn () => $this->kolam->bersihkan($kunci));
        $drive && $this->rapikanDrive($drive);

        return ['nama' => $nama, 'lengkap' => $lengkap, 'catatan' => $this->catatan];
    }

    /**
     * Salin media yang belum pernah disimpan ke MediaPool, sepaket demi sepaket. Paket yang sudah jadi tetap berguna walaupun
     * prosesnya mati, jadi berikutnya tinggal melanjutkan.
     *
     * @return array{0:array<string,array{0:string,1:int}>,1:array<int,array>,2:int,3:int}
     */
    private function simpanMedia(string $tmp, ?array $host, string $kunci, string $jenis): array
    {
        File::ensureDirectoryExists("{$tmp}/media");
        $this->tahap('Memeriksa media', 25);
        $cari = $isi = $hilang = $antre = [];
        foreach (DB::table('files')->when($host, fn ($q) => $q->whereIn('host', $host))->select(['id', 'disk', 'file_path'])->orderBy('id')->lazyById(1000) as $f) {
            $path = ltrim((string) $f->file_path, '/');
            if ($path !== '') {
                $cari[$f->disk ?: config('filesystems.default')][$path] = true;
            }
        }
        $jumlah = array_sum(array_map('count', $cari));
        $baru = $terbesar = 0;
        foreach ($cari as $disk => $paths) {
            $disk = (string) $disk;
            foreach ($this->keterangan($disk, array_map('strval', array_keys($paths))) as $path => $k) {
                $path = (string) $path;
                if (is_string($k)) {
                    $hilang[] = ['disk' => $disk, 'path' => $path, 'sebab' => $k];
                    continue;
                }
                [$ukuran, $waktu] = $k;
                $sidik = MediaPool::sidik($disk, $path, $ukuran, $waktu, $kunci);
                // Satu salinan dipakai banyak backup, jadi sepertujuhnya dibaca ulang setiap hari; yang rusak disalin lagi
                $giliran = $jenis !== 'pengaman' && crc32($sidik) % 7 === now()->dayOfYear % 7;
                if ($this->kolam->ada($sidik, $ukuran) && (!$giliran || $this->kolam->utuh($sidik, $ukuran, $kunci))) {
                    $isi["media/{$disk}/{$path}"] = [$sidik, $ukuran];
                    continue;
                }
                $antre[] = [$disk, $path, $ukuran, $sidik];
                $baru += $ukuran;
                $terbesar = max($terbesar, $ukuran);
            }
        }
        $this->cukupkanRuang($baru + 2 * max($terbesar, $baru ? MediaPool::UKURAN_PAKET : 0));

        $paket = $daftar = $beruntun = [];
        $besar = $tersalin = $n = 0;
        $kemas = function () use (&$paket, &$daftar, &$besar, &$isi, &$tersalin, $kunci) {
            if ($paket) {
                $this->kolam->simpan($paket, $kunci);
                array_map('unlink', array_column($paket, 0));
                $isi += $daftar;
                $tersalin += count($daftar);
                // Ada kemajuan, jadi percobaan otomatis hari ini tidak dianggap habis
                $this->store->ubahKeadaan(['coba' => 0]);
            }
            $paket = $daftar = [];
            $besar = 0;
        };
        foreach ($antre as [$disk, $path, $ukuran, $sidik]) {
            $n++;
            $sebab = 'penyimpanan tidak terjangkau';
            if (($beruntun[$disk] ?? 0) < self::BATAS_GAGAL) {
                try {
                    $sebab = $this->ambil($disk, $path, "{$tmp}/media/{$n}", $ukuran);
                    $beruntun[$disk] = 0;
                } catch (Throwable $e) {
                    $beruntun[$disk] = ($beruntun[$disk] ?? 0) + 1;
                    Log::warning("Backup: media {$disk}:{$path} tidak terbaca. " . $e->getMessage());
                }
            }
            if ($sebab) {
                $hilang[] = ['disk' => $disk, 'path' => $path, 'sebab' => $sebab];
                continue;
            }
            $paket[$sidik] = ["{$tmp}/media/{$n}", (bool) preg_match(self::PADAT, $path)];
            $daftar["media/{$disk}/{$path}"] = [$sidik, $ukuran];
            $besar += $ukuran;
            if ($besar >= MediaPool::UKURAN_PAKET || count($paket) >= 500) {
                $kemas();
            }
            if ($n % 5 === 0) {
                $this->tahap("Menyalin media baru ({$n} dari " . count($antre) . ')', 25 + (int) ($n / count($antre) * 35));
            }
        }
        $kemas();
        $this->ringkasHilang($hilang);

        return [$isi, $hilang, $jumlah, $tersalin];
    }

    /**
     * Ukuran dan waktu setiap media. Penyimpanan awan ditanya lewat daftar isinya, seribu file sekali tanya.
     *
     * @return array<string,array{0:int,1:int}|string> path => [ukuran, waktu], atau sebab tidak bisa disalin
     */
    private function keterangan(string $disk, array $paths): array
    {
        $hasil = [];
        if (count($paths) > 30 && $this->perluDaftar($disk)) {
            $cari = array_flip($paths);
            $n = 0;
            try {
                foreach (array_unique(array_map(fn ($p) => str_contains($p, '/') ? strtok($p, '/') : '', $paths)) as $folder) {
                    foreach (Storage::disk($disk)->getDriver()->listContents($folder, $folder !== '') as $f) {
                        if ($f->isFile() && isset($cari[$f->path()]) && $f->fileSize() !== null && $f->lastModified() !== null) {
                            $hasil[$f->path()] = [$f->fileSize(), $f->lastModified()];
                        }
                        ++$n % 1000 === 0 && $this->tahap('Memeriksa media', 25);
                    }
                }
            } catch (Throwable $e) {
                // Kunci akses bisa saja tidak boleh melihat daftar; tanyakan satu per satu
                Log::warning("Backup: daftar isi {$disk} tidak bisa dibaca. " . $e->getMessage());
            }
        }
        $beruntun = $n = 0;
        foreach ($paths as $path) {
            if (isset($hasil[$path])) {
                continue;
            }
            if (str_contains("/{$path}/", '/../')) {
                $hasil[$path] = 'lokasi tidak wajar';
                continue;
            }
            $hasil[$path] = 'penyimpanan tidak terjangkau';
            if ($beruntun >= self::BATAS_GAGAL) {
                continue;
            }
            try {
                $fs = Storage::disk($disk);
                $hasil[$path] = $fs->exists($path) ? [$fs->size($path), $fs->lastModified($path)] : 'berkasnya sudah tidak ada';
                $beruntun = 0;
            } catch (Throwable $e) {
                $beruntun++;
                Log::warning("Backup: media {$disk}:{$path} tidak terbaca. " . $e->getMessage());
            }
            ++$n % 50 === 0 && $this->tahap('Memeriksa media', 25);
        }

        return $hasil;
    }

    protected function perluDaftar(string $disk): bool
    {
        return config("filesystems.disks.{$disk}.driver") !== 'local';
    }

    /** @return array{0:array<string,string>,1:array<int,array>,2:int,3:int} */
    private function kumpulkanMedia(string $tmp, ?array $host = null): array
    {
        File::ensureDirectoryExists("{$tmp}/media");
        $files = fn () => DB::table('files')->when($host, fn ($q) => $q->whereIn('host', $host));
        $total = max(1, $files()->count());
        $isi = $hilang = $beruntun = $sudah = [];
        $n = 0;
        foreach ($files()->select(['id', 'disk', 'file_path'])->orderBy('id')->lazyById(500) as $f) {
            $n++;
            $disk = $f->disk ?: config('filesystems.default');
            $path = ltrim((string) $f->file_path, '/');
            $entri = "media/{$disk}/{$path}";
            if ($path === '' || isset($sudah[$entri])) {
                continue;
            }
            $sudah[$entri] = true;
            if (str_contains("/{$path}/", '/../')) {
                $hilang[] = ['disk' => $disk, 'path' => $path, 'sebab' => 'lokasi tidak wajar'];
                continue;
            }
            if (($beruntun[$disk] ?? 0) >= self::BATAS_GAGAL) {
                $hilang[] = ['disk' => $disk, 'path' => $path, 'sebab' => 'penyimpanan tidak terjangkau'];
                continue;
            }
            try {
                $tujuan = "{$tmp}/media/{$n}";
                $sebab = $this->ambil($disk, $path, $tujuan);
                $beruntun[$disk] = 0;
            } catch (Throwable $e) {
                $beruntun[$disk] = ($beruntun[$disk] ?? 0) + 1;
                $sebab = 'penyimpanan tidak terjangkau';
                Log::warning("Backup: media {$disk}:{$path} tidak terbaca. " . $e->getMessage());
            }
            if ($sebab) {
                $hilang[] = ['disk' => $disk, 'path' => $path, 'sebab' => $sebab];
            } else {
                $isi[$entri] = $tujuan;
            }
            if ($n % 5 === 0) {
                $this->tahap("Mengambil media ({$n} dari {$total})", 25 + (int) ($n / $total * 35));
            }
        }
        $this->ringkasHilang($hilang);

        return [$isi, $hilang, count($sudah), count($isi)];
    }

    private function ringkasHilang(array $hilang): void
    {
        foreach (collect($hilang)->groupBy(fn ($h) => $h['disk'] . '|' . $h['sebab']) as $kunci => $grup) {
            [$disk, $sebab] = explode('|', $kunci, 2);
            $this->catatan[] = $grup->count() . " file di penyimpanan \"{$disk}\" tidak ikut: {$sebab}.";
        }
    }

    /** @return string|null sebab bila tidak ada; gangguan penyimpanan dilempar sebagai exception */
    private function ambil(string $disk, string $path, string $tujuan, ?int $ukuran = null): ?string
    {
        $fs = Storage::disk($disk);
        if ($ukuran === null && !$fs->exists($path)) {
            return 'berkasnya sudah tidak ada';
        }
        $asal = $fs->readStream($path) ?: throw new RuntimeException('Isi tidak bisa dibaca.');
        $ke = fopen($tujuan, 'wb');
        try {
            $tersalin = stream_copy_to_stream($asal, $ke);
        } finally {
            fclose($ke);
            is_resource($asal) && fclose($asal);
        }
        // Unduhan yang terpotong tidak boleh dianggap berhasil
        if ($tersalin === false || $tersalin !== ($ukuran ?? $fs->size($path))) {
            @unlink($tujuan);
            throw new RuntimeException('Isi yang diterima tidak utuh.');
        }

        return null;
    }

    /** Enkripsi memakan waktu per berkas, sedangkan template berisi ribuan berkas kecil; digabung dulu supaya cukup sekali. */
    private function gabungKode(string $tujuan, array $asal): string
    {
        $daftar = $this->daftarKode($asal);
        $zip = new ZipArchive();
        if ($zip->open($tujuan, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas kode tidak bisa dibuat.');
        }
        foreach ($daftar as $entri => $path) {
            if (!$zip->addFile($path, $entri)) {
                throw new RuntimeException("Gagal memasukkan {$entri}.");
            }
        }
        $zip->registerProgressCallback(0.05, fn ($p) => $this->tahap('Mengumpulkan template dan plugin', 60 + (int) ($p * 10)));
        if (!$zip->close() || $zip->open($tujuan, ZipArchive::RDONLY) !== true || $zip->numFiles !== count($daftar)) {
            throw new RuntimeException('Gagal mengemas template dan plugin.');
        }
        $zip->close();

        return $tujuan;
    }

    /** @return array<string,string> */
    private function daftarKode(array $daftar): array
    {
        $isi = [];
        foreach ($daftar as $asal) {
            $path = base_path($asal);
            if (is_file($path)) {
                $isi[$asal] = $path;
                continue;
            }
            if (!is_dir($path)) {
                continue;
            }
            $saring = new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                fn ($f) => !in_array($f->getFilename(), ['node_modules', '.git', '.DS_Store'], true)
            );
            foreach (new \RecursiveIteratorIterator($saring) as $f) {
                if ($f->isFile() && $f->isReadable()) {
                    $isi["{$asal}/" . str_replace('\\', '/', substr($f->getPathname(), strlen($path) + 1))] = $f->getPathname();
                }
            }
        }

        return $isi;
    }

    private function periksaRuang(array $kode, ?array $host, bool $satuFile): void
    {
        $ukuran = !$satuFile ? 0 : (int) DB::table('files')->when($host, fn ($q) => $q->whereIn('host', $host))->sum('file_size');
        $ukuran += $host ? 0 : (int) (DB::selectOne('SELECT SUM(data_length) AS n FROM information_schema.tables WHERE table_schema = DATABASE()')->n ?? 0) * 2;
        if ($kode) {
            $ukuran += array_sum(array_map(fn ($p) => (int) @filesize($p), $this->daftarKode($kode)));
        }
        // Berkas sementara dan hasil akhirnya ada bersamaan
        $this->cukupkanRuang($ukuran * 2);
    }

    private function cukupkanRuang(int $perlu): void
    {
        $sisa = function_exists('disk_free_space') ? @disk_free_space($this->store->dir()) : false;
        $perlu += 50 * 1048576;
        if ($sisa && $sisa < $perlu) {
            throw new RuntimeException(sprintf('Ruang disk tidak cukup: perlu sekitar %d MB, tersisa %d MB.', ceil($perlu / 1048576), floor($sisa / 1048576)));
        }
    }

    /** Buka lagi hasilnya dan baca setiap isi sampai habis; berkas rusak atau salah kunci ketahuan di sini. */
    private function periksaHasil(string $path, string $kunci, int $jumlah, string $sidikSql): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true || $zip->numFiles !== $jumlah) {
            throw new RuntimeException('Hasil backup tidak utuh.');
        }
        $zip->setPassword($kunci);
        try {
            for ($i = 0; $i < $jumlah; $i++) {
                $info = $zip->statIndex($i);
                $hash = hash_init('sha256');
                if (!BackupStore::terbaca($zip, $i, $hash) || ($info['name'] === 'database.sql' && hash_final($hash) !== $sidikSql)) {
                    throw new RuntimeException("Isi {$info['name']} rusak saat dikemas.");
                }
                if ($i % 50 === 0) {
                    $this->tahap('Memeriksa hasil', 81 + (int) ($i / $jumlah * 7));
                }
            }
        } finally {
            $zip->close();
        }
    }

    /** @param  array<string,array{0:string,1:int}>  $media */
    private function keDrive(string $nama, bool $aktif, array $media): ?GoogleDriveService
    {
        $drive = app(GoogleDriveService::class);
        if (!$aktif || !$drive->terhubung()) {
            return null;
        }
        $this->tahap('Mengirim ke Google Drive', 88);
        // Paket media lebih dulu, supaya backup yang ada di Drive selalu punya medianya
        $kirim = [];
        if ($media) {
            $di = array_column($drive->list(), 'size', 'name');
            foreach (array_unique(array_map(fn ($m) => $this->kolam->paket($m[0]), $media)) as $paket) {
                $path = $this->kolam->dir() . "/{$paket}";
                (int) ($di[$paket] ?? -1) === filesize($path) || $kirim[$paket] = $path;
            }
        }
        $kirim[$nama] = $this->store->dir('berkas') . "/{$nama}";
        $total = max(1, array_sum(array_map('filesize', $kirim)));
        $sudah = 0;
        $terkirim = true;
        foreach ($kirim as $n => $path) {
            $besar = filesize($path);
            if (!$terkirim = $drive->upload($path, $n, fn ($p) => $this->tahap('Mengirim ke Google Drive', 88 + (int) (($sudah + $p * $besar) / $total * 11)))) {
                break;
            }
            $sudah += $besar;
        }
        $this->store->catat($nama, ['drive' => $terkirim]);
        if ($terkirim) {
            $di = array_column($drive->list(), 'id', 'name');
            $lengkap = array_column($this->store->daftar(), 'lengkap', 'nama');
            foreach ($this->store->usang(array_map(fn ($n) => ['nama' => (string) $n, 'lengkap' => $lengkap[$n] ?? null], array_keys($di))) as $lama) {
                $drive->delete($di[$lama]);
            }
        }

        return $terkirim ? $drive : null;
    }

    /** Paket media di Drive yang sudah tidak ada di server. Dilewati bila ada backup di Drive yang isinya tidak diketahui di sini. */
    private function rapikanDrive(GoogleDriveService $drive): void
    {
        $di = $drive->list();
        $milik = fn ($pola, $n) => preg_match($pola, $n, $m) && $m['host'] === $this->store->host();
        foreach ($di as $f) {
            if ($milik(BackupStore::POLA, $f['name']) && !$this->store->path($f['name'])) {
                return;
            }
        }
        $ada = $this->kolam->daftarPaket();
        foreach ($di as $f) {
            if ($milik(MediaPool::POLA, $f['name']) && !isset($ada[$f['name']])) {
                $drive->delete($f['id']);
            }
        }
    }

    private function tahap(string $tahap, int $persen): void
    {
        if ($this->rentang) {
            [$dari, $sampai] = $this->rentang;
            $tahap = 'Mengamankan keadaan sekarang';
            $persen = $dari + (int) (min($persen, 88) / 88 * ($sampai - $dari));
        }
        $this->store->ubahKeadaan(['tahap' => $tahap, 'persen' => $persen]);
    }
}
