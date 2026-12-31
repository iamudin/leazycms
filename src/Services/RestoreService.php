<?php

namespace Leazycms\Web\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Leazycms\Web\Models\Tenant;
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
 * Memulihkan backup penuh. Selama memuat, website tetap berjalan; mode perbaikan hanya menyala saat mengamankan keadaan
 * sekarang dan menukar data. Kegagalan di langkah mana pun mengembalikan semuanya seperti semula, termasuk bila prosesnya
 * dimatikan server (lihat bereskan()).
 */
class RestoreService
{
    /** Bagian kode.zip yang boleh ditimpa. Kode aplikasi lain sengaja tidak, karena bisa berbeda versi dengan CMS. */
    private const KODE = ['resources/views/template/', 'resources/plugins/'];

    private const TENANT = 'leazycms-backup-tenant';

    /** @var array<int,string> */
    private array $catatan = [];

    private MediaPool $kolam;

    private string $kunci = '';

    /** @var array<string,true> media backup bertahap yang tidak ada atau rusak di MediaPool */
    private array $takAda = [];

    /** @var array<string,string> disk asal => disk yang dipakai */
    private array $disk = [];

    /** Isi website lain sedang dipasang di sini, jadi penyimpanan dan file yang kebetulan bernama sama tidak bisa dianggap miliknya. */
    private bool $pindahan = false;

    /** Ukuran yang sama belum tentu berarti isinya sama; bandingkan isinya juga. */
    private bool $teliti = false;

    private bool $tertukar = false;

    public function __construct(private BackupStore $store, private FullBackupService $backup, private SqlRestorer $sql)
    {
        $this->kolam = new MediaPool($store);
    }

    /** Ringkasan untuk ditampilkan sebelum memulihkan. Tidak mengubah apa pun. */
    public function periksa(string $nama, ?string $kunci = null, ?int $tenant = null, ?string $alamat = null): array
    {
        [$zip, $m] = $this->buka($nama, $this->kunciUntuk($nama, $kunci));
        $zip->close();
        if ($this->dariTenant($m)) {
            try {
                return $this->periksaPindahan($nama, $m, $this->alamat($alamat));
            } finally {
                $this->sql->tutup();
            }
        }
        $khusus = $m['format'] === self::TENANT;
        $tenant = $khusus ? $m['tenant']['id'] : $tenant;
        $peringatan = [];
        $domain = $this->store->host();
        $henti = $this->jenisBerbeda($m);

        if ($tenant && !$henti) {
            try {
                [$henti, $domain, $peringatan] = $this->periksaTenant($m, $tenant);
            } finally {
                $this->sql->tutup();
            }
        } elseif (!$tenant) {
            if ($m['host'] !== $this->store->host()) {
                $peringatan[] = "Backup ini milik {$m['host']}, bukan {$this->store->host()}. Domain di dalam datanya tidak ikut berubah.";
            }
            $sekarang = array_diff($this->sql->tabel(), SqlDumper::TANPA_ISI);
            if ($hilang = array_diff($sekarang, array_keys($m['basis_data']['baris']))) {
                $peringatan[] = 'Tabel ini dibuat setelah backup, jadi isinya akan hilang: ' . implode(', ', $hilang) . '.';
            }
        }
        if (isset($m['app_key']) && $m['app_key'] !== BackupStore::sidik((string) config('app.key'))) {
            $peringatan[] = 'APP_KEY berbeda dengan saat backup dibuat. Data yang dienkripsi tidak akan terbaca sampai APP_KEY lama dipasang di .env.';
        }
        if ($m['media']['tidak_tersalin'] && (!$tenant || $khusus)) {
            $peringatan[] = count($m['media']['tidak_tersalin']) . ' file media memang tidak ada di backup ini.';
        }
        if ($luput = $this->mediaLuput($m)) {
            $peringatan[] = app(GoogleDriveService::class)->terhubung()
                ? "{$luput} file media backup ini tidak ada di server dan akan diambil dari Google Drive."
                : "{$luput} file media backup ini tidak ada di server. Salin dulu folder storage/app/leazycms-backup/media dari server asalnya, atau lanjutkan tanpa file itu.";
        }
        // Jumlah di backup penuh mencakup semua website, jadi tidak ditampilkan untuk satu tenant
        $hitung = !$tenant || $khusus;

        return [
            'nama' => $nama, 'dibuat' => $m['dibuat'], 'host' => $khusus ? $m['tenant']['domain'] : $m['host'], 'data' => $hitung ? array_sum($m['basis_data']['baris']) : null, 'media' => $hitung ? $m['media']['tersalin'] : null,
            'kode' => $m['kode'], 'peringatan' => $peringatan, 'henti' => $henti, 'domain' => $domain, 'tenant' => $tenant, 'khusus' => $khusus,
            'pindahan' => false, 'pilihan' => $khusus ? [] : array_values(array_filter($m['tenant'] ?? [], fn ($t) => $t['id'] != 1)),
        ];
    }

    private function mediaLuput(array $m): int
    {
        return count(array_filter($m['media']['isi'] ?? [], fn ($i) => !$this->kolam->ada(...$i)));
    }

    /** Backup satu tenant di CMS single site: tenant itu dijadikan isi website ini. */
    private function dariTenant(array $m): bool
    {
        return $m['format'] === self::TENANT && !config('modules.multisite_enabled');
    }

    private function alamat(?string $alamat): string
    {
        $alamat = rtrim($alamat ?: (string) config('app.url'), '/');

        return parse_url($alamat, PHP_URL_HOST) ? $alamat : 'http://' . $this->store->host();
    }

    private function periksaPindahan(string $nama, array $m, string $alamat): array
    {
        $baris = $this->barisPindahan();
        $host = strtolower((string) parse_url($alamat, PHP_URL_HOST));
        $isi = $m['basis_data']['baris'];
        $peringatan = [];
        $tema = $m['tenant']['theme'];
        $temaAda = $this->temaAda($tema);
        if (!$henti = $baris->halanganPindah()) {
            $kini = implode(', ', array_map(fn ($n, $apa) => number_format($n, 0, ',', '.') . " {$apa}", $baris->isiKini(), array_keys($baris->isiKini())));
            $peringatan[] = "Semua isi {$host} yang sekarang ({$kini}) dihapus dan diganti.";
            foreach ($baris->ikutHilang($baris->tabelMasuk(array_keys($isi))) as $tabel => $n) {
                $peringatan[] = "{$n} data di tabel {$tabel} bergantung pada isi yang sekarang, jadi ikut terhapus.";
            }
            if ($tanpa = $baris->tanpaTempat($isi)) {
                $peringatan[] = 'Data ini tidak ikut karena pluginnya belum terpasang di sini: ' . implode(', ', array_keys($tanpa)) . '. Pasang dulu pluginnya bila datanya diperlukan.';
            }
            if (!empty($m['cms']) && ($versi = CmsVersion::current()) && version_compare($m['cms'], $versi, '>')) {
                $peringatan[] = "Backup dibuat dengan CMS versi {$m['cms']}, sedangkan di sini {$versi}. Sebaiknya perbarui CMS ini dulu.";
            }
            if (config('modules.template')) {
                $peringatan[] = 'Template website ini dikunci lewat TEMPLATE_PATH di .env. Hapus baris itu supaya template dari backup terpakai.';
            } elseif ($tema && !$temaAda && !$m['kode']) {
                $peringatan[] = "Template {$tema} tidak ada di sini maupun di dalam file, jadi tampilan yang sekarang dipertahankan.";
            }
            if ($m['media']['tidak_tersalin']) {
                $peringatan[] = count($m['media']['tidak_tersalin']) . ' file media memang tidak ada di backup ini.';
            }
            if ($luput = $this->mediaLuput($m)) {
                $peringatan[] = "{$luput} file media tidak ada di dalam file ini. Di website asalnya, buat backup dengan pilihan \"Untuk pindah ke website sendiri\" supaya medianya ikut.";
            }
        }

        return [
            'nama' => $nama, 'dibuat' => $m['dibuat'], 'host' => $m['tenant']['domain'], 'data' => array_sum($isi), 'media' => $m['media']['tersalin'],
            // Template yang belum ada selalu dipasang, jadi yang ditanyakan hanya menimpa yang sudah ada
            'kode' => $m['kode'] && $temaAda, 'peringatan' => $peringatan, 'henti' => $henti, 'domain' => $host, 'tenant' => null, 'khusus' => true,
            'pindahan' => true, 'tema' => $tema, 'pilihan' => [],
        ];
    }

    private function temaAda(?string $tema): bool
    {
        return $tema && preg_match('/^[\w.-]*\w$/', $tema) && glob(base_path("resources/views/template/{$tema}/*.blade.php"));
    }

    private function jenisBerbeda(array $m): ?string
    {
        if ($m['multisite'] === (bool) config('modules.multisite_enabled') || $this->dariTenant($m)) {
            return null;
        }
        if ($m['multisite']) {
            return 'Backup ini berisi semua website dari CMS multisite. Untuk memindahkan satu tenant ke sini, buka halaman backup tenant itu dan buat backup "Untuk pindah ke website sendiri".';
        }

        return 'Backup ini dari CMS single site, sedangkan CMS ini multisite.';
    }

    /** @return array{0:?string,1:string,2:array<int,string>} [penghalang, domain untuk konfirmasi, peringatan] */
    private function periksaTenant(array $m, int $id): array
    {
        $baris = new TenantRows($this->sql);
        $kini = $baris->tenant($id);
        $khusus = $m['format'] === self::TENANT;
        $asal = $khusus ? $m['tenant'] : collect($m['tenant'] ?? [])->firstWhere('id', $id);
        $domain = $kini['domain'] ?? $asal['domain'] ?? '';
        if (!$m['multisite']) {
            return ['Backup ini tidak berisi tenant.', $domain, []];
        }
        if (!$asal) {
            return ['Tenant ini belum ada saat backup dibuat.', $domain, []];
        }
        if ($id === 1) {
            return ['Website utama dipulihkan lewat backup penuh, bukan sendiri.', $domain, []];
        }
        if ($m['host'] !== $this->store->host() && ($m['app_key'] ?? '') !== BackupStore::sidik((string) config('app.key'))) {
            return ["Backup ini dari server lain ({$m['host']}). Satu tenant hanya bisa dipulihkan di CMS asalnya, karena nomor datanya bisa bentrok dengan tenant di sini.", $domain, []];
        }
        // Backup penuh hanya mencatat nama dan domainnya; pemeriksaan lengkap dilakukan lagi setelah datanya dimuat
        $henti = $khusus || !$kini ? $baris->halangan($asal + ['parkir' => null, 'created_at' => null], $kini) : null;
        $peringatan = [];
        if (!$kini) {
            $peringatan[] = 'Tenant ini sudah dihapus dan akan dibuat lagi. Bila domainnya sudah dilepas di cPanel, pasang lagi setelah ini.';
        } elseif ($kini['domain'] !== $asal['domain']) {
            $peringatan[] = "Domainnya dulu {$asal['domain']}. Domain sekarang dipertahankan, tetapi tautan di dalam artikel bisa masih memakai yang lama.";
        }

        return [$henti, $domain, $peringatan];
    }

    /**
     * @param  array{media?:bool,kode?:bool}  $pilihan
     * @param  int|null  $tenant  pulihkan satu tenant ini saja dari backup penuh; backup tenant selalu untuk tenant pemiliknya
     * @param  string|null  $alamat  alamat website ini, dipakai menggantikan domain tenant yang dipindah ke sini
     * @return array{catatan:array<int,string>,pengaman:?string}
     */
    public function jalankan(string $nama, ?string $kunci = null, array $pilihan = [], ?int $pengguna = null, ?int $tenant = null, ?string $alamat = null): array
    {
        $this->bereskan();
        $giliran = $this->store->ambilGiliran() ?? throw new RuntimeException('Proses backup atau pemulihan lain masih berjalan.');
        $this->catatan = $this->disk = $this->takAda = [];
        $this->pindahan = $this->tertukar = false;
        $tmp = $this->store->dir() . '/pemulihan';
        try {
            $this->store->ubahKeadaan(['status' => 'berjalan', 'proses' => 'pulih', 'tenant' => $tenant, 'sasaran' => null, 'dari' => null, 'pengaman' => null, 'nama' => $nama, 'tahap' => 'Memeriksa backup', 'persen' => 1, 'mulai' => time(), 'selesai' => null, 'pesan' => null, 'catatan' => []]);
            [$zip, $m] = $this->buka($nama, $this->kunciUntuk($nama, $kunci));
            if ($alasan = $this->jenisBerbeda($m)) {
                throw new RuntimeException($alasan);
            }
            File::deleteDirectory($tmp);
            $this->pindahan = $this->dariTenant($m);
            $this->teliti = $this->pindahan || $this->store->teliti($nama);
            $tenant = match (true) {
                $this->pindahan => null,
                $m['format'] === self::TENANT => (int) $m['tenant']['id'],
                default => $tenant,
            };
            $this->store->ubahKeadaan(['tenant' => $tenant]);
            $catatan = match (true) {
                $this->pindahan => $this->pindahkan($zip, $m, $nama, $tmp, $pilihan, $pengguna, $this->alamat($alamat)),
                (bool) $tenant => $this->satuTenant($zip, $m, $nama, $tmp, $pilihan, $tenant),
                default => $this->semua($zip, $m, $nama, $tmp, $pilihan, $pengguna),
            };

            // Berhasil; sejak catatan ini tersimpan, tidak ada lagi jalan mundur
            $catatan['tahap'] = 'tuntas';
            $this->store->pemulihan($catatan);
            $this->bersihkan($catatan);
            if ($tenant && $catatan['pengaman']) {
                foreach ($this->store->usangTenant($catatan['pengaman']) as $lama) {
                    @unlink($this->store->dir('berkas') . "/{$lama}");
                }
            }
            $this->store->ubahKeadaan(['status' => 'selesai', 'persen' => 100, 'tahap' => 'Selesai', 'selesai' => time(), 'pesan' => null, 'catatan' => $this->catatan, 'pengaman' => $catatan['pengaman']]);

            Log::warning('Pemulihan selesai', array_filter(['berkas' => $nama, 'tenant' => $tenant, 'pengaman' => $catatan['pengaman'], 'user' => $pengguna]));

            return ['catatan' => $this->catatan, 'pengaman' => $catatan['pengaman']];
        } catch (Throwable $e) {
            Log::error('Pemulihan gagal: ' . $e->getMessage(), ['exception' => $e]);
            $pesan = $e->getMessage();
            try {
                $mulai = (bool) $this->store->pemulihan();
                $this->kembalikan();
                $pesan .= $mulai ? ' Data dan file sudah dikembalikan seperti semula.' : ' Tidak ada data yang diubah.';
            } catch (Throwable $e2) {
                Log::critical('Pengembalian setelah pemulihan gagal: ' . $e2->getMessage(), ['exception' => $e2]);
                $pesan .= ' Pengembalian otomatis juga gagal dan akan dicoba lagi: ' . $e2->getMessage();
            }
            $this->store->ubahKeadaan(['status' => 'gagal', 'selesai' => time(), 'pesan' => $pesan]);
            throw new RuntimeException($pesan, 0, $e);
        } finally {
            $this->sql->tutup();
            fclose($giliran);
        }
    }

    private function semua(ZipArchive $zip, array $m, string $nama, string $tmp, array $pilihan, ?int $pengguna): array
    {
        $this->periksaIsi($zip, $m['basis_data']['sha256']);
        $denganMedia = $pilihan['media'] ?? true;
        $denganMedia && $this->siapkanMedia($m);

        // 1. Muat ke tabel bayangan; website masih memakai data asli
        $catatan = ['tahap' => 'muat', 'nama' => $nama];
        $this->store->pemulihan($catatan);
        $fh = $zip->getStream('database.sql');
        $catatan += $this->sql->muat($fh, $m['basis_data']['baris'], fn ($p) => $this->tahap('Memuat database', 10 + (int) (min(1, $p) * 25)));
        fclose($fh);

        // 2. Mulai dari sini tidak ada perubahan baru yang masuk
        $catatan = $this->tutupWebsite($catatan);
        File::ensureDirectoryExists("{$tmp}/pengaman", 0700);
        $denganKode = ($pilihan['kode'] ?? false) && $m['kode'];
        $catatan['pengaman'] = $this->backup->pengaman("{$tmp}/pengaman", $denganKode, 36, 60)['nama'];
        $this->store->pemulihan($catatan);

        // 3. Berkas. Setiap yang ditimpa disimpan dulu isi lamanya
        File::ensureDirectoryExists("{$tmp}/lama", 0700);
        if ($denganMedia) {
            $this->pulihkanMedia($zip, $m, $tmp, $catatan['peta']);
        }
        if ($denganKode) {
            $this->pulihkanKode($zip, $tmp, self::KODE);
        }
        $zip->close();

        // 4. Tukar
        $this->tahap('Menukar data', 90);
        $sudahMigrasi = $this->migrasi();
        $sesi = $pengguna ? DB::table('users')->find($pengguna) : null;
        $catatan = $this->sql->siapkanTukar(['tahap' => 'tukar'] + $catatan);
        $this->store->pemulihan($catatan);
        $this->sql->tukar($catatan);
        DB::purge();
        $this->susulkanMigrasi($sudahMigrasi);
        if ($sesi) {
            // Orang yang memulihkan tidak perlu login ulang bila akunnya memang ada di backup
            DB::table('users')->where('id', $sesi->id)->where('email', $sesi->email)->update(['active_session' => $sesi->active_session]);
        }

        return $catatan;
    }

    private function tutupWebsite(array $catatan): array
    {
        $catatan['perbaikan'] = !app()->maintenanceMode()->active();
        $this->store->pemulihan($catatan);
        if ($catatan['perbaikan']) {
            app()->maintenanceMode()->activate(['except' => [], 'redirect' => null, 'retry' => 60, 'refresh' => null, 'secret' => null, 'status' => 503, 'template' => null]);
        }

        return $catatan;
    }

    /** Jadikan satu tenant isi website ini. Isi yang sekarang diganti seluruhnya, dalam satu transaksi. */
    private function pindahkan(ZipArchive $zip, array $m, string $nama, string $tmp, array $pilihan, ?int $pengguna, string $alamat): array
    {
        $baris = $this->barisPindahan();
        if ($henti = $baris->halanganPindah()) {
            throw new RuntimeException($henti);
        }
        $this->store->ubahKeadaan(['sasaran' => strtolower((string) parse_url($alamat, PHP_URL_HOST)), 'dari' => $m['tenant']['domain']]);
        $this->periksaIsi($zip, $m['basis_data']['sha256']);
        $denganMedia = $pilihan['media'] ?? true;
        $denganMedia && $this->siapkanMedia($m);

        // 1. Muat ke tabel bayangan dan sesuaikan di sana; website masih memakai data asli
        $catatan = ['tahap' => 'muat', 'nama' => $nama, 'tanda' => bin2hex(random_bytes(8)), 'pengaman' => null];
        $this->store->pemulihan($catatan);
        $masuk = $baris->tabelMasuk(array_keys($m['basis_data']['baris']));
        $fh = $zip->getStream('database.sql');
        $peta = $this->sql->muat($fh, $m['basis_data']['baris'], fn ($p) => $this->tahap('Memuat database', 10 + (int) (min(1, $p) * 15)), $masuk)['peta'];
        fclose($fh);
        $disk = [];
        foreach (array_keys($this->daftarMedia($zip, $m)) as $entri) {
            if (preg_match('#^media/([^/]+)/(.+)$#s', (string) $entri, $e)) {
                $disk[$e[2]] ??= $e[1];
            }
        }
        $baris->tandaiDisk($peta['files'], $disk, $m['disk'] ?? null);
        array_push($this->catatan, ...$baris->sesuaikan($peta, $masuk, $m['tenant'], $alamat, $m['bekal'] ?? [], fn ($p) => $this->tahap('Menyesuaikan alamat', 25 + (int) ($p * 10))));

        // 2. Mulai dari sini tidak ada perubahan baru yang masuk
        $catatan = $this->tutupWebsite($catatan);
        $tema = $m['tenant']['theme'];
        $pasangTema = $m['kode'] && $tema && (!$this->temaAda($tema) || ($pilihan['kode'] ?? false));
        File::ensureDirectoryExists("{$tmp}/pengaman", 0700);
        $catatan['pengaman'] = $this->backup->pengaman("{$tmp}/pengaman", $pasangTema, 36, 60)['nama'];
        $this->store->pemulihan($catatan);

        // 3. Berkas
        File::ensureDirectoryExists("{$tmp}/lama", 0700);
        if ($denganMedia) {
            $this->pulihkanMedia($zip, $m, $tmp, $peta);
            // Supaya file lama yang tertimpa ikut kembali bila backup pengaman ini dipulihkan
            $this->tertukar && $this->store->catat($catatan['pengaman'], ['teliti' => true]);
        }
        $baris->gantiDiskAsing($peta['files'], array_map('strval', array_keys((array) config('filesystems.disks'))), (string) config('filesystems.default'));
        if ($pasangTema) {
            $this->pulihkanKode($zip, $tmp, ["resources/views/template/{$tema}/"]);
        }
        $zip->close();
        if (!$temaAda = $this->temaAda($tema)) {
            $this->catatan[] = 'Template ' . ($tema ?: 'tenant ini') . ' tidak ada di server ini, jadi tampilan yang sekarang dipertahankan.';
        }

        // 4. Ganti
        $this->tahap('Menukar data', 90);
        $akun = $pengguna ? DB::table('users')->find($pengguna) : null;
        $catatan += ['pindahan' => true, 'akun' => $akun ? [$akun->id, $akun->email] : null, 'tautkan' => $temaAda ? $tema : null];
        // Berbeda dari "akun" di atas, ID sesi hanya ada bila dijalankan dari panel
        $catatan['sesi'] = $akun && app()->bound('session.store') ? session()->getId() : null;
        $this->store->pemulihan($catatan);
        array_push($this->catatan, ...$baris->gantiSemua($peta, $masuk, $temaAda ? $tema : null, $catatan['tanda'], $pengguna));
        if (!$pengguna) {
            $this->catatan[] = "Akun lama di website ini sudah diganti. Masuk dengan akun admin dari {$m['tenant']['domain']}.";
        }

        return $catatan;
    }

    /** Sesi lama menunjuk nomor akun, dan nomor itu sekarang bisa berarti orang lain. */
    private function akhiriSesi(array $c): void
    {
        $tetap = ($c['akun'] ?? null) && DB::table('users')->where(['id' => $c['akun'][0], 'email' => $c['akun'][1]])->exists() ? ($c['sesi'] ?? null) : null;
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))->when($tetap, fn ($q) => $q->where('id', '<>', $tetap))->delete();
        } elseif (config('session.driver') === 'file') {
            foreach (glob(rtrim((string) config('session.files'), '/') . '/*') ?: [] as $path) {
                if (preg_match('/^[A-Za-z0-9]{40}$/', $n = basename($path)) && $n !== $tetap) {
                    @unlink($path);
                }
            }
        }
    }

    /** Tenant lain tetap berjalan; hanya barisnya sendiri yang diganti, dalam satu transaksi. */
    private function satuTenant(ZipArchive $zip, array $m, string $nama, string $tmp, array $pilihan, int $id): array
    {
        $baris = $this->baris();
        [$henti, $domain] = $this->periksaTenant($m, $id);
        if ($henti) {
            throw new RuntimeException($henti);
        }
        $this->store->ubahKeadaan(['sasaran' => $domain]);
        $this->periksaIsi($zip, $m['basis_data']['sha256'], fn ($entri) => $entri === 'database.sql');

        // 1. Muat ke tabel bayangan
        $catatan = ['tahap' => 'muat', 'nama' => $nama, 'tenant' => $id, 'tanda' => bin2hex(random_bytes(8)), 'pengaman' => null];
        $this->store->pemulihan($catatan);
        $fh = $zip->getStream('database.sql');
        $peta = $this->sql->muat($fh, $m['basis_data']['baris'], fn ($p) => $this->tahap('Memuat data tenant', 5 + (int) (min(1, $p) * 25)), ['tenants', ...array_keys($baris->aturan())])['peta'];
        fclose($fh);
        $asal = $baris->tenant($id, $peta) ?? throw new RuntimeException('Tenant ini tidak ada di dalam backup.');
        $kini = $baris->tenant($id);
        if ($alasan = $baris->halangan($asal, $kini)) {
            throw new RuntimeException($alasan);
        }
        $entri = [];
        foreach ($this->sql->pdo()->query("SELECT a.disk, a.file_path FROM `{$peta['files']}` a WHERE " . $baris->syarat('files', $id, TenantRows::host($asal), $peta))->fetchAll(\PDO::FETCH_NUM) as [$disk, $path]) {
            $entri['media/' . ($disk ?: config('filesystems.default')) . '/' . ltrim((string) $path, '/')] = true;
        }
        $milikTenant = fn ($n) => isset($entri[$n]);
        $templat = TenantRows::templateSendiri($asal) ? "resources/views/template/{$asal['theme']}/" : null;
        $denganKode = ($pilihan['kode'] ?? false) && $m['kode'] && $templat;
        $this->periksaIsi($zip, '', fn ($n) => $milikTenant($n) || ($denganKode && $n === 'kode.zip'));
        $denganMedia = $pilihan['media'] ?? true;
        $denganMedia && $this->siapkanMedia($m, $milikTenant);

        // 2. Hentikan website tenant ini saja, lalu amankan keadaannya
        $catatan['jeda'] = TenantRows::host($kini ?? $asal);
        $this->store->pemulihan($catatan);
        Tenant::jeda($catatan['jeda']);
        File::ensureDirectoryExists("{$tmp}/pengaman", 0700);
        if ($kini) {
            $catatan['pengaman'] = $this->backup->pengaman("{$tmp}/pengaman", $denganKode, 36, 55, $id)['nama'];
            $this->store->pemulihan($catatan);
        }

        // 3. Berkas
        File::ensureDirectoryExists("{$tmp}/lama", 0700);
        if ($denganMedia) {
            $this->pulihkanMedia($zip, $m, $tmp, $peta, $milikTenant);
        }
        if ($denganKode) {
            $this->pulihkanKode($zip, $tmp, [$templat]);
        }
        $zip->close();
        $temaAda = !$asal['theme'] || is_dir(base_path("resources/views/template/{$asal['theme']}"));
        if (!$temaAda) {
            $this->catatan[] = "Template {$asal['theme']} tidak ada di server, jadi " . ($kini ? 'template yang sekarang dipertahankan.' : 'pilih template lain untuk tenant ini.');
        }

        // 4. Ganti
        $this->tahap('Menukar data', 90);
        array_push($this->catatan, ...$baris->ganti($peta, $asal, $kini, $temaAda, $catatan['tanda']));

        return $catatan;
    }

    /** Selesaikan atau batalkan pemulihan yang prosesnya mati di tengah jalan. */
    public function bereskan(): bool
    {
        if (!$this->store->pemulihan() || !($giliran = $this->store->ambilGiliran())) {
            return false;
        }
        try {
            $tuntas = $this->tuntas($this->store->pemulihan());
            $this->kembalikan();
            $this->store->ubahKeadaan($tuntas
                ? ['status' => 'selesai', 'persen' => 100, 'selesai' => time(), 'pesan' => null]
                : ['status' => 'gagal', 'selesai' => time(), 'pesan' => 'Pemulihan terhenti sebelum selesai, kemungkinan dihentikan server. Data dan file sudah dikembalikan seperti semula.']);

            return true;
        } finally {
            $this->sql->tutup();
            fclose($giliran);
        }
    }

    protected function baris(): TenantRows
    {
        return new TenantRows($this->sql);
    }

    protected function barisPindahan(): SingleSiteRows
    {
        return new SingleSiteRows($this->sql);
    }

    private function tuntas(array $c): bool
    {
        // Prosesnya bisa mati tepat setelah transaksi tersimpan, sebelum sempat dicatat
        return $c['tahap'] === 'tuntas' || (isset($c['tanda']) && $this->baris()->tersimpan($c['tanda']));
    }

    private function kembalikan(): void
    {
        $c = $this->store->pemulihan();
        if (!$c) {
            return;
        }
        if (!$this->tuntas($c)) {
            $this->sql->batalkan($c);
            $this->kembalikanBerkas();
            unset($c['pindahan']);
        } else {
            // Tandanya segera dihapus dari basis data, jadi hasilnya dicatat dulu di sini
            $this->store->pemulihan($c = ['tahap' => 'tuntas'] + $c);
        }
        $this->bersihkan($c);
    }

    private function bersihkan(array $c): void
    {
        $this->sql->tuntaskan();
        if (isset($c['tanda'])) {
            $this->baris()->hapusTanda();
        }
        DB::purge();
        if ($c['pindahan'] ?? false) {
            rescue(fn () => $this->akhiriSesi($c));
            ($c['tautkan'] ?? null) && rescue(fn () => Artisan::call('cms:link-asset', ['slug' => $c['tautkan'], '--force' => true]));
        }
        rescue(fn () => Cache::flush());
        // Pengaturan website ikut tersimpan di berkas cache itu
        if (app()->configurationIsCached() && !config('modules.multisite_enabled')) {
            rescue(fn () => Artisan::call('config:cache'));
        }
        rescue(fn () => Tenant::jeda($c['jeda'] ?? [], false));
        rescue(fn () => Artisan::call('view:clear'));
        File::deleteDirectory($this->store->dir() . '/pemulihan');
        if ($c['perbaikan'] ?? false) {
            app()->maintenanceMode()->deactivate();
        }
        $this->store->pemulihan([]);
    }

    // ── Isi backup ──

    public function kunciUntuk(string $nama, ?string $kunci): string
    {
        return $kunci ? strtoupper(trim($kunci)) : ($this->store->kunciBerkas($nama) ?? $this->store->kunci());
    }

    /** @return array{0:ZipArchive,1:array} */
    private function buka(string $nama, string $kunci): array
    {
        $path = $this->store->path($nama) ?? throw new RuntimeException('Berkas backup tidak ditemukan.');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Berkas backup rusak atau belum terkirim utuh.');
        }
        $zip->setPassword($this->kunci = $kunci);
        $isi = @$zip->getFromName('manifest.json');
        if ($isi === false) {
            throw new RuntimeException('Kunci tidak cocok dengan berkas ini.');
        }
        $m = json_decode($isi, true);
        if (!in_array($m['format'] ?? '', ['leazycms-backup', self::TENANT], true) || !in_array($m['versi'] ?? 0, [2, 3], true)) {
            throw new RuntimeException('Berkas ini bukan backup LeazyCMS yang dikenal.');
        }

        return [$zip, $m];
    }

    /** Baca semua isi sampai habis sebelum mengubah apa pun. */
    private function periksaIsi(ZipArchive $zip, string $sidikSql, ?callable $perlu = null): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            if ($perlu && !$perlu($info['name'])) {
                continue;
            }
            $hash = hash_init('sha256');
            if (!BackupStore::terbaca($zip, $i, $hash) || ($info['name'] === 'database.sql' && hash_final($hash) !== $sidikSql)) {
                throw new RuntimeException("Isi backup rusak: {$info['name']}.");
            }
            if ($i % 50 === 0) {
                $perlu || $this->tahap('Memeriksa backup', 1 + (int) ($i / $zip->numFiles * 9));
            }
        }
        if ($zip->locateName('database.sql') === false) {
            throw new RuntimeException('database.sql tidak ada di dalam backup.');
        }
    }

    // ── Media, template, plugin ──

    /** Baca dulu media backup bertahap sampai habis. Yang tidak ada atau rusak di server dicari di Google Drive. */
    private function siapkanMedia(array $m, ?callable $perlu = null): void
    {
        $isi = array_filter($m['media']['isi'] ?? [], fn ($entri) => !$perlu || $perlu($entri), ARRAY_FILTER_USE_KEY);
        $n = 0;
        $luput = array_filter($isi, function ($i) use (&$n, $isi) {
            ++$n % 50 === 0 && $this->tahap('Memeriksa media', 5 + (int) ($n / count($isi) * 5));

            return !$this->kolam->utuh($i[0], $i[1], $this->kunci);
        });
        $drive = app(GoogleDriveService::class);
        if ($luput && $drive->terhubung()) {
            $ganti = array_flip(array_filter(array_map(fn ($i) => $this->kolam->paket($i[0]), $luput)));
            $ada = $this->kolam->daftarPaket();
            foreach ($drive->list() as $f) {
                if (!$luput) {
                    break;
                }
                if (!preg_match(MediaPool::POLA, $f['name'], $p) || $p['host'] !== $m['host'] || (isset($ada[$f['name']]) && !isset($ganti[$f['name']]))) {
                    continue;
                }
                $this->tahap('Mengambil media dari Google Drive', 10);
                $bagian = $this->kolam->dir() . "/{$f['name']}.bagian";
                if (!$drive->unduh($f['id'], $bagian, (int) $f['size'])) {
                    @unlink($bagian);
                    throw new RuntimeException('Media tidak bisa diambil dari Google Drive. Coba lagi; yang sudah terambil tidak diulang.');
                }
                $this->kolam->terima($bagian, $f['name']);
                $luput = array_filter($luput, fn ($i) => !$this->kolam->utuh($i[0], $i[1], $this->kunci));
            }
        }
        $this->takAda = array_fill_keys(array_keys($luput), true);
    }

    /** @return array<string,array{0:int,1:callable}> entri => [ukuran, pembuka] */
    private function daftarMedia(ZipArchive $zip, array $m): array
    {
        if (isset($m['media']['isi'])) {
            return array_map(fn ($i) => [$i[1], fn () => $this->kolam->buka($i[0], $this->kunci)], $m['media']['isi']);
        }
        $daftar = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            $daftar[$info['name']] = [$info['size'], fn () => $zip->getStreamIndex($i)];
        }

        return $daftar;
    }

    private function pulihkanMedia(ZipArchive $zip, array $manifest, string $tmp, array $peta, ?callable $perlu = null): void
    {
        $gagal = $lewat = $i = 0;
        $daftar = $this->daftarMedia($zip, $manifest);
        foreach ($daftar as $entri => [$ukuran, $buka]) {
            $i++;
            if (!preg_match('#^media/([^/]+)/(.+)$#s', $entri, $m) || str_contains("/{$m[2]}/", '/../') || ($perlu && !$perlu($entri))) {
                continue;
            }
            $disk = $this->diskTujuan($m[1], $peta);
            $fs = Storage::disk($disk);
            try {
                // Media tidak pernah ditimpa isinya dengan ukuran yang sama persis, jadi ukuran cukup sebagai pembanding
                $ada = $fs->exists($m[2]);
                if ($ada && $fs->size($m[2]) === $ukuran) {
                    if (!$this->teliti || isset($this->takAda[$entri]) || $this->samaIsi($fs->readStream($m[2]), $buka())) {
                        continue;
                    }
                    $this->tertukar = true;
                }
                if (isset($this->takAda[$entri])) {
                    $lewat++;
                    continue;
                }
                $this->simpanLama(['disk' => $disk, 'path' => $m[2]], $ada ? $fs->readStream($m[2]) : null, $tmp);
                $fh = $buka();
                $ok = $fs->writeStream($m[2], $fh);
                is_resource($fh) && fclose($fh);
                $gagal += $ok ? 0 : 1;
            } catch (Throwable $e) {
                Log::warning("Pemulihan: media {$disk}:{$m[2]} gagal ditulis. " . $e->getMessage());
                $gagal++;
            }
            if ($i % 5 === 0) {
                $this->tahap('Memulihkan media', 60 + (int) ($i / count($daftar) * 20));
            }
        }
        if ($gagal) {
            throw new RuntimeException("{$gagal} file media gagal ditulis.");
        }
        if ($lewat) {
            $this->catatan[] = "{$lewat} file media tidak ada di server maupun Google Drive, jadi tidak ikut dipulihkan.";
        }
    }

    private function samaIsi($a, $b): bool
    {
        $sidik = function ($fh) {
            $h = hash_init('sha256');
            $n = is_resource($fh) ? hash_update_stream($h, $fh) : -1;
            is_resource($fh) && fclose($fh);

            return $n . hash_final($h);
        };

        return $sidik($a) === $sidik($b);
    }

    /** Penyimpanan asal tidak bisa ditulisi (akun mati, server baru)? Medianya dipindah ke penyimpanan server. */
    private function diskTujuan(string $disk, array $peta): string
    {
        if (isset($this->disk[$disk])) {
            return $this->disk[$disk];
        }
        if ($this->bisaDitulis($disk)) {
            return $this->disk[$disk] = $disk;
        }
        $ganti = 'local';
        if ($this->pindahan && ($bawaan = (string) config('filesystems.default')) !== $disk && $this->bisaDitulis($bawaan)) {
            $ganti = $bawaan;
        }
        if ($disk === $ganti) {
            throw new RuntimeException('Penyimpanan media di server tidak bisa ditulis.');
        }
        $asal = $disk === config('filesystems.default') ? [$disk, null] : [$disk];
        $this->sql->pdo()->exec("UPDATE `{$peta['files']}` SET `disk` = " . $this->sql->pdo()->quote($ganti) . ' WHERE `disk` = ' . $this->sql->pdo()->quote($disk) . (in_array(null, $asal, true) ? ' OR `disk` IS NULL' : ''));
        $this->catatan[] = $ganti === 'local'
            ? "Penyimpanan \"{$disk}\" tidak bisa dipakai, jadi medianya dipindah ke penyimpanan server."
            : "Penyimpanan \"{$disk}\" tidak ada di sini, jadi medianya disimpan di \"{$ganti}\".";

        return $this->disk[$disk] = $ganti;
    }

    private function bisaDitulis(string $disk): bool
    {
        try {
            $uji = 'uji-tulis-' . bin2hex(random_bytes(6)) . '.txt';
            $bisa = Storage::disk($disk)->put($uji, 'uji') && Storage::disk($disk)->get($uji) === 'uji';
            Storage::disk($disk)->delete($uji);

            return $bisa;
        } catch (Throwable) {
            return false;
        }
    }

    private function pulihkanKode(ZipArchive $zip, string $tmp, array $boleh): void
    {
        $this->tahap('Memulihkan template dan plugin', 81);
        $ke = fopen("{$tmp}/kode.zip", 'wb');
        $fh = $zip->getStream('kode.zip') ?: throw new RuntimeException('Template tidak ada di dalam backup.');
        stream_copy_to_stream($fh, $ke);
        fclose($fh);
        fclose($ke);

        $kode = new ZipArchive();
        if ($kode->open("{$tmp}/kode.zip", ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Template di dalam backup rusak.');
        }
        for ($i = 0; $i < $kode->numFiles; $i++) {
            $info = $kode->statIndex($i);
            $nama = $info['name'];
            if (str_ends_with($nama, '/') || str_contains("/{$nama}/", '/../') || !array_filter($boleh, fn ($a) => str_starts_with($nama, $a))) {
                continue;
            }
            $path = base_path($nama);
            $ada = is_file($path);
            if ($ada && filesize($path) === $info['size'] && hash_file('crc32b', $path) === sprintf('%08x', $info['crc'] & 0xFFFFFFFF)) {
                continue;
            }
            $this->simpanLama(['berkas' => $nama], $ada ? fopen($path, 'rb') : null, $tmp);
            File::ensureDirectoryExists(dirname($path));
            $isi = $kode->getFromIndex($i);
            if ($isi === false || file_put_contents($path, $isi) !== $info['size']) {
                throw new RuntimeException("Tidak bisa menulis {$nama}.");
            }
            if ($i % 200 === 0) {
                $this->tahap('Memulihkan template dan plugin', 81 + (int) ($i / $kode->numFiles * 8));
            }
        }
        $kode->close();
    }

    /** Dicatat baris demi baris, supaya tetap terbaca bila prosesnya mati. */
    private function simpanLama(array $tujuan, $isi, string $tmp): void
    {
        static $n = 0;
        $simpan = null;
        if ($isi) {
            $simpan = 'lama/' . ++$n . '-' . bin2hex(random_bytes(4));
            $ke = fopen("{$tmp}/{$simpan}", 'wb');
            $tersalin = stream_copy_to_stream($isi, $ke);
            fclose($ke);
            fclose($isi);
            if ($tersalin === false) {
                throw new RuntimeException('Isi lama tidak bisa diamankan. Periksa sisa ruang disk.');
            }
        }
        file_put_contents("{$tmp}/berkas.jsonl", json_encode($tujuan + ['simpan' => $simpan], JSON_INVALID_UTF8_SUBSTITUTE) . "\n", FILE_APPEND);
    }

    private function kembalikanBerkas(): void
    {
        $tmp = $this->store->dir() . '/pemulihan';
        $gagal = 0;
        foreach (is_file("{$tmp}/berkas.jsonl") ? array_reverse(file("{$tmp}/berkas.jsonl")) : [] as $baris) {
            if (!is_array($b = json_decode($baris, true))) {
                continue;
            }
            try {
                $fh = $b['simpan'] ? fopen("{$tmp}/{$b['simpan']}", 'rb') : null;
                if (isset($b['berkas'])) {
                    $fh ? file_put_contents(base_path($b['berkas']), $fh) : $this->buangBerkas($b['berkas']);
                } else {
                    $fh ? Storage::disk($b['disk'])->writeStream($b['path'], $fh) : Storage::disk($b['disk'])->delete($b['path']);
                }
                is_resource($fh) && fclose($fh);
            } catch (Throwable $e) {
                Log::error('Berkas tidak bisa dikembalikan: ' . $baris . $e->getMessage());
                $gagal++;
            }
        }
        if ($gagal) {
            throw new RuntimeException("{$gagal} file belum bisa dikembalikan.");
        }
    }

    /** Folder yang ikut dibuat juga dibuang; folder yang masih berisi menolak dihapus. */
    private function buangBerkas(string $nama): void
    {
        File::delete(base_path($nama));
        while (substr_count($nama = dirname($nama), '/') > 1 && @rmdir(base_path($nama))) {
            continue;
        }
    }

    // ── Migrasi ──

    /** @return array<int,string> */
    private function migrasi(): array
    {
        return in_array('migrations', $this->sql->tabel(), true) ? DB::table('migrations')->pluck('migration')->all() : [];
    }

    /** Backup dari sebelum pembaruan CMS: jalankan migrasi yang sudah pernah jalan di sini tetapi belum ada di backup. */
    private function susulkanMigrasi(array $sebelumnya): void
    {
        $migrator = app('migrator');
        $berkas = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));
        $susulan = array_intersect_key($berkas, array_flip(array_diff($sebelumnya, $this->migrasi())));
        foreach ($susulan as $nama => $path) {
            $this->tahap('Menyesuaikan dengan versi CMS', 95);
            if (Artisan::call('migrate', ['--path' => $path, '--realpath' => true, '--force' => true]) !== 0) {
                throw new RuntimeException("Penyesuaian {$nama} gagal.");
            }
        }
        if ($susulan) {
            $this->catatan[] = count($susulan) . ' perubahan struktur database disusulkan agar cocok dengan versi CMS ini.';
        }
    }

    private function tahap(string $tahap, int $persen): void
    {
        $this->store->ubahKeadaan(['tahap' => $tahap, 'persen' => $persen]);
    }
}
