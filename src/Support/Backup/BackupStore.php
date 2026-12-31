<?php

namespace Leazycms\Web\Support\Backup;

use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Berkas backup, pengaturan, dan keadaannya. Disimpan di storage/app/leazycms-backup, bukan di basis data,
 * supaya tetap bisa dibaca saat basis datanya yang bermasalah.
 */
class BackupStore
{
    public const POLA = '/^backup-(?<isi>penuh|tenant)-(?<host>[a-z0-9.-]+)-(?<waktu>\d{8}-\d{6})-[a-z0-9]{4}\.zip$/';

    /** Cron memeriksa setiap 30 menit, jadi sesudah ini tidak ada pemeriksaan lagi sampai tanggalnya berganti. */
    public const JAM_TERAKHIR = '23:30';

    private const BAWAAN = ['otomatis' => false, 'jam' => '01:30', 'harian' => 7, 'kode' => true, 'drive' => true, 'kunci' => null, 'kunci_disimpan' => false];

    public function dir(string $sub = ''): string
    {
        $dir = storage_path('app/leazycms-backup' . ($sub ? "/{$sub}" : ''));
        File::ensureDirectoryExists($dir, 0700);

        return $dir;
    }

    public function host(): string
    {
        return strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'));
    }

    /** @param  string|null  $domain  domain tenant, bila hanya berisi satu tenant */
    public function namaBaru(?string $domain = null): string
    {
        return ($domain === null ? 'backup-penuh-' . $this->host() : 'backup-tenant-' . preg_replace('/[^a-z0-9.-]+/', '-', strtolower($domain))) . '-' . now()->format('Ymd-His') . '-' . strtolower(Str::random(4)) . '.zip';
    }

    // ── Pengaturan ──

    public function pengaturan(): array
    {
        return array_merge(self::BAWAAN, $this->baca('pengaturan.json'));
    }

    public function simpanPengaturan(array $ubah): void
    {
        $this->tulis('pengaturan.json', array_merge($this->pengaturan(), $ubah));
    }

    /** Kunci pembuka berkas zip. Dibuat sekali; tidak pernah diganti diam-diam. */
    public function kunci(): string
    {
        $tersimpan = $this->pengaturan()['kunci'];
        if (!$tersimpan) {
            return $this->kunciBaru();
        }
        try {
            return Crypt::decryptString($tersimpan);
        } catch (\Throwable) {
            throw new RuntimeException('Kunci backup tidak bisa dibaca karena APP_KEY berubah. Buat kunci baru di halaman Backup.');
        }
    }

    /** Kunci backup pindahan; berkasnya diserahkan ke orang lain, jadi tidak memakai kunci bersama. Null untuk berkas lain. */
    public function kunciBerkas(string $nama): ?string
    {
        $tersimpan = $this->baca('riwayat.json')[$nama]['kunci_sendiri'] ?? null;
        if (!$tersimpan) {
            return null;
        }
        try {
            return Crypt::decryptString($tersimpan);
        } catch (\Throwable) {
            throw new RuntimeException('Kunci file ini tidak bisa dibaca karena APP_KEY berubah. Masukkan kuncinya.');
        }
    }

    /** Dibuat sebelum media bernama dan berukuran sama ditimpa, jadi memulihkannya harus membandingkan isi. */
    public function teliti(string $nama): bool
    {
        return (bool) ($this->baca('riwayat.json')[$nama]['teliti'] ?? false);
    }

    public static function kunciAcak(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        return implode('-', array_map(fn () => implode('', array_map(fn () => $huruf[random_int(0, 31)], range(1, 5))), range(1, 6)));
    }

    public function kunciBaru(): string
    {
        $kunci = self::kunciAcak();
        $this->simpanPengaturan(['kunci' => Crypt::encryptString($kunci), 'kunci_disimpan' => false]);

        return $kunci;
    }

    /** Tanda pengenal kunci, supaya diketahui berkas mana dibuka dengan kunci yang mana. */
    public static function sidik(string $kunci): string
    {
        return substr(hash('sha256', 'leazycms-backup|' . $kunci), 0, 8);
    }

    // ── Keadaan proses ──

    public function keadaan(): array
    {
        $k = $this->baca('keadaan.json') + ['status' => 'kosong'];
        if ($k['status'] === 'berjalan' && time() - ($k['detak'] ?? 0) > 60 && !$this->sedangBerjalan()) {
            $k = ['status' => 'gagal', 'pesan' => 'Proses terhenti sebelum selesai, kemungkinan dihentikan server. Jalankan lagi; media yang sudah tersalin tidak diulang. Lewat cron biasanya tidak dibatasi waktu.', 'selesai' => $k['detak'] ?? time()] + $k;
            $this->simpanKeadaan($k);
        }

        return $k;
    }

    public function ubahKeadaan(array $ubah): void
    {
        $this->simpanKeadaan(array_merge($this->baca('keadaan.json'), $ubah, ['detak' => time()]));
    }

    /** Hasil per tenant disimpan terpisah, karena keadaan umum segera ditimpa proses berikutnya. */
    private function simpanKeadaan(array $k): void
    {
        $this->tulis('keadaan.json', $k);
        if (!empty($k['tenant']) && in_array($k['status'] ?? '', ['selesai', 'gagal'], true)) {
            $this->tulis('hasil-tenant.json', [$k['tenant'] => array_intersect_key($k, array_flip(['status', 'proses', 'selesai']))] + $this->baca('hasil-tenant.json'));
        }
    }

    /** Hanya yang menyangkut tenant ini; proses milik website lain tidak terlihat. */
    public function keadaanTenant(int $id): array
    {
        $k = $this->keadaan();
        if ($k['status'] === 'berjalan' && ($k['tenant'] ?? null) === $id) {
            return $k;
        }

        return in_array($id, $this->antrean(), true) ? ['status' => 'antre'] : ($this->baca('hasil-tenant.json')[$id] ?? ['status' => 'kosong']);
    }

    // ── Antrean backup mandiri ──

    /** @return array<int,int> nomor tenant */
    public function antrean(): array
    {
        return array_values(array_map('intval', $this->baca('antrean.json')));
    }

    public function antre(int $tenant): void
    {
        $this->ubahAntrean(fn ($a) => in_array($tenant, $a, true) ? $a : [...$a, $tenant]);
    }

    public function keluarAntrean(int $tenant): void
    {
        $this->ubahAntrean(fn ($a) => array_values(array_diff($a, [$tenant])));
    }

    private function ubahAntrean(callable $ubah): void
    {
        $fh = fopen($this->dir() . '/.antrean', 'c');
        flock($fh, LOCK_EX);
        try {
            $this->tulis('antrean.json', $ubah($this->antrean()));
        } finally {
            fclose($fh);
        }
    }

    /** @return resource|null kunci proses; dilepas otomatis saat proses berakhir */
    public function ambilGiliran()
    {
        $fh = fopen($this->dir() . '/.giliran', 'c');

        return $fh && flock($fh, LOCK_EX | LOCK_NB) ? $fh : null;
    }

    public function sedangBerjalan(): bool
    {
        $fh = $this->ambilGiliran();
        if ($fh) {
            fclose($fh);
        }

        return !$fh;
    }

    /** Sudah waktunya backup otomatis hari ini? Yang gagal dicoba lagi, paling banyak tiga kali sehari. */
    public function waktunyaOtomatis(): bool
    {
        $atur = $this->pengaturan();
        $k = $this->keadaan();
        $hari = now()->toDateString();

        return $atur['otomatis']
            && now()->format('H:i') >= min($atur['jam'], self::JAM_TERAKHIR)
            && ($k['otomatis_tanggal'] ?? '') !== $hari
            && (($k['coba_tanggal'] ?? '') !== $hari || ($k['coba'] ?? 0) < 3);
    }

    // ── Berkas ──

    /** @return array<int,array> terbaru lebih dulu */
    public function daftar(): array
    {
        $catatan = $this->baca('riwayat.json');
        $hasil = [];
        foreach (glob($this->dir('berkas') . '/*.zip') ?: [] as $path) {
            $nama = basename($path);
            if ($waktu = self::waktu($nama)) {
                $hasil[] = ['nama' => $nama, 'domain' => self::domainTenant($nama), 'path' => $path, 'ukuran' => filesize($path), 'waktu' => $waktu] + ($catatan[$nama] ?? []) + ['lengkap' => null, 'jenis' => null, 'drive' => null, 'catatan' => []];
            }
        }
        usort($hasil, fn ($a, $b) => $b['waktu'] <=> $a['waktu']);

        return $hasil;
    }

    public function catat(string $nama, array $isi): void
    {
        $semua = $this->baca('riwayat.json');
        $semua[$nama] = array_merge($semua[$nama] ?? [], $isi);
        $ada = array_flip(array_map('basename', glob($this->dir('berkas') . '/*.zip') ?: []));
        $this->tulis('riwayat.json', array_intersect_key($semua, $ada));
    }

    public function path(string $nama): ?string
    {
        $path = $this->dir('berkas') . '/' . $nama;

        return preg_match(self::POLA, $nama) && is_file($path) ? $path : null;
    }

    /** Domain tenant di nama berkas; null bila backup penuh. */
    public static function domainTenant(string $nama): ?string
    {
        return preg_match(self::POLA, $nama, $m) && $m['isi'] === 'tenant' ? $m['host'] : null;
    }

    /** Yang disimpan per tenant: tiga buatan tenant sendiri, tiga pengaman sebelum pemulihan, dan lima lainnya. Jatahnya terpisah supaya tidak saling menggeser. */
    public function usangTenant(string $nama): array
    {
        $terpakai = $buang = [];
        foreach ($this->daftar() as $b) {
            if ($b['domain'] !== self::domainTenant($nama)) {
                continue;
            }
            $jenis = in_array($b['jenis'], ['mandiri', 'pengaman'], true) ? $b['jenis'] : 'lain';
            $terpakai[$jenis] = ($terpakai[$jenis] ?? 0) + 1;
            if ($terpakai[$jenis] > ($jenis === 'lain' ? 5 : 3)) {
                $buang[] = $b['nama'];
            }
        }

        return $buang;
    }

    public static function waktu(string $nama): ?Carbon
    {
        return preg_match(self::POLA, $nama, $m) ? Carbon::createFromFormat('Ymd-His', $m['waktu'], config('app.timezone')) : null;
    }

    /**
     * Berkas yang boleh dihapus: di luar 2 hari terakhir, N harian, 4 mingguan, dan 3 bulanan. Dihitung dari hari yang
     * memang punya backup, jadi berkas lama tidak habis hanya karena backup lama tidak berjalan. Hanya berkas milik
     * website ini yang dinilai, dan backup lengkap terbaru selalu dipertahankan.
     *
     * @param  array<int,array{nama:string,lengkap?:?bool}>  $berkas
     * @return array<int,string>
     */
    public function usang(array $berkas): array
    {
        $berkas = array_filter($berkas, fn ($b) => preg_match(self::POLA, $b['nama'], $m) && $m['isi'] === 'penuh' && $m['host'] === $this->host());
        usort($berkas, fn ($a, $b) => self::waktu($b['nama']) <=> self::waktu($a['nama']));

        $batas = ['Y-m-d' => max(1, (int) $this->pengaturan()['harian']), 'o-W' => 4, 'Y-m' => 3];
        $terpakai = ['Y-m-d' => [], 'o-W' => [], 'Y-m' => []];
        $lengkapAda = false;
        $buang = [];
        foreach ($berkas as $b) {
            $waktu = self::waktu($b['nama']);
            $simpan = $waktu->gt(now()->subDays(2));
            foreach ($batas as $format => $maks) {
                $kelompok = $waktu->format($format);
                if (!isset($terpakai[$format][$kelompok]) && count($terpakai[$format]) < $maks) {
                    $terpakai[$format][$kelompok] = $simpan = true;
                }
            }
            if (!$lengkapAda && ($b['lengkap'] ?? null) === true) {
                $lengkapAda = $simpan = true;
            }
            if (!$simpan) {
                $buang[] = $b['nama'];
            }
        }

        return $buang;
    }

    /**
     * Baca satu isi zip sampai habis dan cocokkan CRC-nya. PHP menganggap isi selesai sebelum libzip sempat melaporkan
     * kerusakan, jadi CRC dihitung sendiri. Isi di bawah 20 bita tidak punya CRC bila dienkripsi dan dibaca sekaligus.
     */
    public static function terbaca(\ZipArchive $zip, int $i, ?\HashContext $hash = null): bool
    {
        $info = $zip->statIndex($i);
        if (!$info['crc'] || $info['size'] < 20) {
            $isi = @$zip->getFromIndex($i);
            $hash && hash_update($hash, (string) $isi);

            return $isi !== false && strlen($isi) === $info['size'];
        }
        $fh = @$zip->getStreamIndex($i);
        if (!$fh) {
            return false;
        }
        $crc = hash_init('crc32b');
        $besar = 0;
        while (!feof($fh) && ($potong = @fread($fh, 1048576)) !== false) {
            $besar += strlen($potong);
            hash_update($crc, $potong);
            $hash && hash_update($hash, $potong);
        }
        fclose($fh);

        return $besar === $info['size'] && hash_final($crc) === sprintf('%08x', $info['crc'] & 0xFFFFFFFF);
    }

    /** Catatan pemulihan yang sedang berjalan; masih ada berarti prosesnya belum tuntas. */
    public function pemulihan(?array $isi = null): array
    {
        if ($isi !== null) {
            $isi === [] ? @unlink($this->dir() . '/pemulihan.json') : $this->tulis('pemulihan.json', $isi);
        }

        return $isi ?? $this->baca('pemulihan.json');
    }

    private function baca(string $nama): array
    {
        $path = $this->dir() . '/' . $nama;
        $isi = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        return is_array($isi) ? $isi : [];
    }

    private function tulis(string $nama, array $isi): void
    {
        $path = $this->dir() . '/' . $nama;
        $sementara = $path . '.' . Str::random(6);
        if (file_put_contents($sementara, json_encode($isi, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Folder backup tidak bisa ditulis: ' . $this->dir());
        }
        chmod($sementara, 0600);
        rename($sementara, $path);
    }
}
