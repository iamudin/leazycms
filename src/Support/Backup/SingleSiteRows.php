<?php

namespace Leazycms\Web\Support\Backup;

use Illuminate\Support\Str;
use PDO;
use RuntimeException;

/**
 * Memindahkan satu tenant dari CMS multisite menjadi isi sebuah CMS single site.
 *
 * Isi website tujuan diganti seluruhnya, jadi nomor data dari backup bisa dipakai apa adanya. Tanda tenant dilepas, domain lama
 * di dalam isi diganti alamat baru, dan yang diatur platform (langganan, izin, demo) ditinggalkan. Semua penyesuaian dikerjakan
 * di tabel bayangan; tabel asli baru berubah di ganti(), dalam satu transaksi.
 */
class SingleSiteRows extends TenantRows
{
    /** Milik platform atau terikat ke perangkat dan domain lama. Tidak ikut keluar, dan dikosongkan di website tujuan. */
    private const DITINGGAL = ['push_subscriptions', 'demo_items', 'content_reviews', 'banner_orders', 'one_time_tokens', 'notifications', 'password_reset_tokens', 'password_resets'];

    /** Terkunci bagi tenant, tetapi isinya buatan tenant sendiri. */
    private const OPSI_MILIK = ['api_kunci', 'api_modul', 'api_pakai', 'adsense', 'sewa_banner', 'max_image_width', 'max_upload_mb'];

    /** Setelan server tujuan; tidak pernah diganti oleh isi backup. */
    private const OPSI_SERVER = '/^(admin_path|app_env|app_debug|database_version|site_maintenance|disabled_plugins|cloud_key|google_drive_.*|allow_edit_modules|can_(edit|upload)_template|filter_request_client|time_limit_.*)$/i';

    /** Setelan server tujuan yang dipakai hanya bila tenant tidak punya sendiri. */
    private const OPSI_CADANGAN = '/^(smtp_.*|post_perpage.*|timezone|roles|allow_file_type)$/i';

    // ── Saat membuat file ──

    /** Syarat untuk SqlDumper: sama seperti backup tenant, tanpa catatan platform. File ini bisa diserahkan ke pemilik website. */
    public function saringPindah(int $id, array $host): array
    {
        $hasil = array_diff_key($this->saring($id, $host), array_flip(self::DITINGGAL));
        $nama = $this->pdo()->query("SELECT a.name FROM options a WHERE {$hasil['options']}")->fetchAll(PDO::FETCH_COLUMN);
        if ($buang = array_filter($nama, self::opsiPlatform(...))) {
            $hasil['options'] .= " AND a.name NOT IN ({$this->daftar($buang)})";
        }

        return $hasil;
    }

    /** Yang selama ini dipinjam tenant dari platform, supaya tetap berjalan setelah berdiri sendiri. */
    public function pinjaman(int $id): array
    {
        $this->bacaBentuk();
        $hasil = ['nama_role' => null, 'role' => []];
        $punya = $this->pdo()->query("SELECT value FROM options WHERE name = 'roles' AND tenant_id = {$id}")->fetchColumn();
        if (!$punya) {
            $hasil['nama_role'] = $this->pdo()->query("SELECT value FROM options WHERE name = 'roles' AND tenant_id IS NULL")->fetchColumn() ?: null;
        }
        if (isset($this->kolom['roles']['tenant_id'])) {
            $hasil['role'] = $this->pdo()->query("SELECT DISTINCT level, module, action FROM roles WHERE tenant_id IS NULL AND level IN (SELECT level FROM users WHERE tenant_id = {$id})")->fetchAll(PDO::FETCH_NUM);
        }

        return $hasil;
    }

    /**
     * Kunci tiap media terenkripsi, dibuka dari ENCRYPTION_KEY server ini. Kunci server sendiri tidak pernah ikut.
     *
     * @return array<int,string> nomor file => kunci
     */
    public function kunciMedia(array $host): array
    {
        $this->bacaBentuk();
        $induk = (string) config('flc.encrypt_key');
        if (!isset($this->kolom['files']['encrypt_key']) || trim($induk) === '' || !function_exists('decryptData')) {
            return [];
        }
        $hasil = [];
        foreach ($this->pdo()->query("SELECT id, encrypt_key FROM files WHERE host IN ({$this->daftar($host)}) AND encrypt_key <> ''")->fetchAll(PDO::FETCH_NUM) as [$id, $isi]) {
            $kunci = decryptData($induk, $isi);
            if (is_string($kunci) && $kunci !== '') {
                $hasil[(int) $id] = base64_encode($kunci);
            }
        }

        return $hasil;
    }

    private static function opsiPlatform(string $nama): bool
    {
        return !in_array($nama, self::OPSI_MILIK, true)
            && (in_array($nama, self::opsiTerkunci(), true) || preg_match(self::OPSI_PLATFORM, $nama) || preg_match(self::OPSI_SERVER, $nama));
    }

    // ── Sebelum memasang ──

    /**
     * Media tanpa keterangan penyimpanan memakai bawaan server asal, yang di sini bisa berarti lain.
     *
     * @param  array<string,string>  $disk  path => penyimpanan di server asal
     */
    public function tandaiDisk(string $files, array $disk, ?string $bawaan): void
    {
        $pdo = $this->pdo();
        foreach ($pdo->query("SELECT id, file_path FROM {$this->kutip($files)} WHERE disk IS NULL OR disk = ''")->fetchAll(PDO::FETCH_NUM) as [$id, $path]) {
            if ($pakai = $disk[ltrim((string) $path, '/')] ?? $bawaan) {
                $pdo->exec("UPDATE {$this->kutip($files)} SET disk = {$pdo->quote($pakai)} WHERE id = " . (int) $id);
            }
        }
    }

    /** Penyimpanan yang tidak dikenal di sini membuat halaman galat, walaupun filenya memang tidak ikut. */
    public function gantiDiskAsing(string $files, array $dikenal, string $bawaan): void
    {
        $this->pdo()->exec("UPDATE {$this->kutip($files)} SET disk = {$this->pdo()->quote($bawaan)} WHERE disk IS NOT NULL AND disk NOT IN ({$this->daftar($dikenal)})");
    }

    /** Alasan website ini tidak bisa menerima isi tenant, atau null. */
    public function halanganPindah(): ?string
    {
        $this->bacaBentuk();
        if ($kurang = array_diff(['users', 'options', 'posts', 'files'], array_keys($this->kolom))) {
            return 'CMS ini belum terpasang lengkap, tabel ' . implode(', ', $kurang) . ' belum ada.';
        }
        $tenant = [];
        foreach (['posts', 'users'] as $tabel) {
            if (isset($this->kolom[$tabel]['tenant_id'])) {
                $tenant = array_merge($tenant, $this->pdo()->query("SELECT DISTINCT tenant_id FROM {$tabel} WHERE tenant_id IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN));
            }
        }

        return count(array_unique($tenant)) > 1 ? 'Basis data ini masih berisi beberapa website, jadi isinya tidak boleh diganti. Pakai CMS yang basis datanya terpisah.' : null;
    }

    /**
     * @param  array<int,string>  $diBackup
     * @return array<int,string> tabel yang isinya diganti
     */
    public function tabelMasuk(array $diBackup): array
    {
        $this->bacaBentuk();

        return array_values(array_filter(array_intersect($diBackup, array_keys($this->kolom)), fn ($t) => !in_array($t, ['tenants', ...self::DITINGGAL, ...SqlDumper::TANPA_ISI], true) && !preg_match(self::TABEL_PLATFORM, $t)));
    }

    /** @return array<string,int> tabel plugin yang ada isinya di backup, tetapi pluginnya tidak ada di sini */
    public function tanpaTempat(array $baris): array
    {
        $this->bacaBentuk();

        return array_filter($baris, fn ($n, $t) => $n && !isset($this->kolom[$t]) && !in_array($t, ['tenants', ...self::DITINGGAL], true), ARRAY_FILTER_USE_BOTH);
    }

    /** @return array<string,int> isi website ini yang akan hilang */
    public function isiKini(): array
    {
        $this->bacaBentuk();
        $hasil = [];
        foreach (['posts' => 'konten', 'files' => 'media', 'users' => 'akun'] as $tabel => $sebut) {
            $hasil[$sebut] = (int) $this->pdo()->query("SELECT COUNT(*) FROM {$tabel}")->fetchColumn();
        }

        return $hasil;
    }

    /** @return array<string,int> data tabel lain yang bergantung pada isi lama, jadi ikut terhapus */
    public function ikutHilang(array $masuk): array
    {
        $hasil = [];
        foreach ($this->pemakaiLuar($masuk) as [$r, $kosongkan]) {
            if (!$kosongkan && ($n = (int) $this->pdo()->query("SELECT COUNT(*) FROM {$this->kutip($r['tabel'])} WHERE {$this->kutip($r['kolom'])} IS NOT NULL")->fetchColumn())) {
                $hasil[$r['tabel']] = max($n, $hasil[$r['tabel']] ?? 0);
            }
        }

        return $hasil;
    }

    /**
     * Relasi dari tabel yang tidak diganti. Setelah isi diganti, nomor yang sama sudah berarti data lain, jadi rujukannya dilepas
     * atau barisnya dihapus, berantai sampai ke anaknya.
     *
     * @return array<int,array{0:array,1:bool}> [relasi, cukup dikosongkan]
     */
    private function pemakaiLuar(array $masuk): array
    {
        $hasil = [];
        $antre = $masuk;
        $selesai = [];
        while (($induk = array_shift($antre)) !== null) {
            if (isset($selesai[$induk])) {
                continue;
            }
            $selesai[$induk] = true;
            foreach ($this->relasi as $r) {
                if ($r['induk'] !== $induk || in_array($r['tabel'], [...$masuk, ...self::DITINGGAL], true)) {
                    continue;
                }
                $kosongkan = $this->kolom[$r['tabel']][$r['kolom']]['kosong'] && $r['hapus'] !== 'CASCADE';
                $hasil[] = [$r, $kosongkan];
                $kosongkan || $antre[] = $r['tabel'];
            }
        }

        return $hasil;
    }

    // ── Menyesuaikan tabel bayangan ──

    /**
     * @param  array<string,string>  $peta
     * @param  array<int,string>  $masuk
     * @param  string  $alamat  alamat website tujuan, misalnya https://sekolah.id
     * @param  array  $pinjaman  hasil pinjaman() dari server asal, bila ada
     * @return array<int,string> catatan
     */
    public function sesuaikan(array $peta, array $masuk, array $asal, string $alamat, array $pinjaman, ?callable $maju = null): array
    {
        $pdo = $this->pdo();
        $catatan = [];
        foreach (['users', 'options', 'posts', 'files'] as $wajib) {
            if (!in_array($wajib, $masuk, true) || !isset($peta[$wajib])) {
                throw new RuntimeException("Tabel {$wajib} tidak ada di backup ini.");
            }
        }
        $host = $this->hostDari($alamat);
        $opsi = $this->kutip($peta['options']);
        $nama = $pdo->query("SELECT name FROM {$opsi}")->fetchAll(PDO::FETCH_COLUMN);
        if ($buang = array_filter($nama, self::opsiPlatform(...))) {
            $pdo->exec("DELETE FROM {$opsi} WHERE name IN ({$this->daftar($buang)})");
        }

        // Sesi, penanda "Ingat saya", dan perangkat dari server lama tidak berlaku di sini
        $kolomUser = $this->kolomDari($peta['users']);
        $kosong = array_intersect(['remember_token', 'active_session', 'last_login_ip'], array_keys($kolomUser));
        $pdo->exec("UPDATE {$this->kutip($peta['users'])} SET host = {$pdo->quote($host)}" . implode('', array_map(fn ($k) => ", {$this->kutip($k)} = NULL", $kosong)));
        $pdo->exec("UPDATE {$this->kutip($peta['files'])} SET host = {$pdo->quote($host)}");

        $this->pasangRole($peta, $masuk, $pinjaman, $catatan);
        $this->pasangKunciMedia($peta['files'], $pinjaman['kunci_media'] ?? [], $catatan);
        [$n, $panjang] = $this->gantiAlamat($peta, $masuk, array_diff(self::host($asal), [$host]), $alamat, $maju);
        if ($n) {
            $catatan[] = "Alamat lama di {$n} data diganti menjadi {$host}.";
        }
        if ($panjang) {
            $catatan[] = "{$panjang} alamat lama tidak diganti karena hasilnya terlalu panjang.";
        }

        return $catatan;
    }

    private function pasangRole(array $peta, array $masuk, array $pinjaman, array &$catatan): void
    {
        $pdo = $this->pdo();
        $opsi = $this->kutip($peta['options']);
        if (!empty($pinjaman['nama_role']) && !$pdo->query("SELECT 1 FROM {$opsi} WHERE name = 'roles' AND value <> ''")->fetchColumn()) {
            $pdo->exec("DELETE FROM {$opsi} WHERE name = 'roles'");
            $pdo->exec("INSERT INTO {$opsi} (name, value, autoload) VALUES ('roles', {$pdo->quote($pinjaman['nama_role'])}, 1)");
        }
        if (!in_array('roles', $masuk, true) || !isset($peta['roles'])) {
            return;
        }
        $role = $this->kutip($peta['roles']);
        foreach ($pinjaman['role'] ?? [] as $r) {
            [$level, $modul, $aksi] = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r);
            $pdo->exec("INSERT INTO {$role} (level, module, action) SELECT {$level}, {$modul}, {$aksi} FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM (SELECT level, module, action FROM {$role}) r WHERE r.level <=> {$level} AND r.module <=> {$modul} AND r.action <=> {$aksi})");
        }
        $tanpa = $pdo->query("SELECT DISTINCT u.level FROM {$this->kutip($peta['users'])} u WHERE u.level <> 'admin' AND u.level <> '' AND NOT EXISTS (SELECT 1 FROM {$role} r WHERE r.level = u.level)")->fetchAll(PDO::FETCH_COLUMN);
        if ($tanpa) {
            $catatan[] = 'Hak akses role ' . implode(', ', $tanpa) . ' belum ada, atur lagi di menu Pengguna.';
        }
    }

    private function pasangKunciMedia(string $files, array $kunci, array &$catatan): void
    {
        if (!isset($this->kolomDari($files)['encrypt_key'])) {
            return;
        }
        $pdo = $this->pdo();
        $induk = (string) config('flc.encrypt_key');
        $luput = 0;
        foreach ($pdo->query("SELECT id FROM {$this->kutip($files)} WHERE encrypt_key <> ''")->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if (!isset($kunci[$id]) || trim($induk) === '' || !function_exists('encryptData')) {
                $luput++;
                continue;
            }
            $pdo->exec("UPDATE {$this->kutip($files)} SET encrypt_key = {$pdo->quote(encryptData($induk, base64_decode($kunci[$id])))} WHERE id = " . (int) $id);
        }
        if ($luput) {
            $catatan[] = "{$luput} media terenkripsi tidak bisa dibuka di sini. Pasang ENCRYPTION_KEY di .env, lalu ulangi pemindahan.";
        }
    }

    /**
     * Hanya alamat web (//domain-lama) yang diganti; email dan nama domain di dalam kalimat dibiarkan.
     *
     * @return array{0:int,1:int} [data yang berubah, yang hasilnya tidak muat]
     */
    private function gantiAlamat(array $peta, array $masuk, array $lama, string $alamat, ?callable $maju): array
    {
        $pdo = $this->pdo();
        $ubah = $panjang = 0;
        $host = $this->hostDari($alamat);
        // Ditulis tanpa //, jadi tidak ikut tertangkap di bawah
        $pdo->exec("UPDATE {$this->kutip($peta['options'])} SET value = {$pdo->quote($host)} WHERE name = 'site_url'");
        if (!$lama) {
            return [0, 0];
        }
        foreach ($masuk as $i => $tabel) {
            $maju && $maju($i / count($masuk));
            $bayangan = $peta[$tabel];
            $kolom = [];
            foreach ($pdo->query("SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = {$pdo->quote($bayangan)} AND EXTRA NOT LIKE '%GENERATED%'")->fetchAll(PDO::FETCH_NUM) as [$k, $maks, $jenis]) {
                if (in_array($jenis, ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json'], true) && !($tabel === 'files' && in_array($k, ['host', 'file_path', 'file_name'], true))) {
                    // Batas teks dihitung dalam bita, batas varchar dalam huruf
                    $kolom[$k] = [$jenis === 'json' ? PHP_INT_MAX : (int) $maks, str_ends_with($jenis, 'char') ? 'mb_strlen' : 'strlen'];
                }
            }
            $berId = isset($this->kolomDari($bayangan)['id']);
            foreach ($kolom as $k => [$maks, $ukur]) {
                $q = $this->kutip($k);
                $cari = implode(' OR ', array_map(fn ($h) => "{$q} LIKE " . $pdo->quote('%' . addcslashes($h, '%_\\') . '%'), $lama));
                $kunci = $berId ? 'id' : $q;
                // Nomornya diambil dulu, isinya dibaca satu per satu supaya artikel panjang tidak memenuhi memori
                foreach ($pdo->query("SELECT DISTINCT {$kunci} FROM {$this->kutip($bayangan)} WHERE {$cari}")->fetchAll(PDO::FETCH_COLUMN) as $nilai) {
                    $di = $berId ? "id = {$pdo->quote((string) $nilai)}" : "BINARY {$q} = BINARY {$pdo->quote((string) $nilai)}";
                    $isi = $berId ? (string) $pdo->query("SELECT {$q} FROM {$this->kutip($bayangan)} WHERE {$di}")->fetchColumn() : (string) $nilai;
                    $baru = self::tukarAlamat($isi, $lama, $alamat);
                    if ($baru === $isi) {
                        continue;
                    }
                    if ($ukur($baru) > $maks) {
                        $panjang++;
                        continue;
                    }
                    $pdo->exec("UPDATE {$this->kutip($bayangan)} SET {$q} = {$pdo->quote($baru)} WHERE {$di}");
                    $ubah++;
                }
            }
        }

        return [$ubah, $panjang];
    }

    /** Mengenali juga garis miring yang dilepas (JSON) dan yang disandikan di dalam alamat lain. */
    public static function tukarAlamat(string $isi, array $lama, string $alamat): string
    {
        [$skema, $tujuan] = explode('://', rtrim($alamat, '/'), 2);
        $host = implode('|', array_map(fn ($h) => preg_quote($h, '~'), $lama));
        $hasil = preg_replace_callback(
            '~(?:(https?)(:|%3A))?(\\\\?/\\\\?/|%2F%2F)(?:www\.)?(?:' . $host . ')(?::\d{1,5})?(?![\w-]|\.\w)~i',
            fn ($m) => ($m[1] !== '' ? $skema . $m[2] : '') . $m[3] . (strcasecmp($m[3], '%2F%2F') ? $tujuan : rawurlencode($tujuan)),
            $isi
        );

        return $hasil ?? $isi;
    }

    // ── Mengganti ──

    /**
     * @param  array<string,string>  $peta
     * @param  array<int,string>  $masuk
     * @param  string|null  $tema  template yang dipasang, null bila tampilan sekarang dipertahankan
     * @param  int|null  $pengguna  akun yang menjalankan; tetap bisa masuk setelahnya
     * @return array<int,string> catatan
     */
    public function gantiSemua(array $peta, array $masuk, ?string $tema, string $tanda, ?int $pengguna): array
    {
        $pdo = $this->pdo();
        if ($alasan = $this->halanganPindah()) {
            throw new RuntimeException($alasan);
        }
        $catatan = [];
        $buang = array_values(array_filter(self::DITINGGAL, fn ($t) => isset($this->kolom[$t])));
        $luar = $this->pemakaiLuar($masuk);
        $this->pastikanTransaksi(array_values(array_unique([...$masuk, ...$buang, ...array_map(fn ($l) => $l[0]['tabel'], $luar)])));

        $opsiBaru = $pdo->query("SELECT name FROM {$this->kutip($peta['options'])}")->fetchAll(PDO::FETCH_COLUMN);
        $tetap = array_values(array_filter($pdo->query('SELECT name FROM options')->fetchAll(PDO::FETCH_COLUMN), fn ($n) => preg_match(self::OPSI_SERVER, $n)
            || (preg_match(self::OPSI_CADANGAN, $n) && !in_array($n, $opsiBaru, true))
            || ($tema === null && $n === 'template')));
        if ($tema === null) {
            $pdo->exec("DELETE FROM {$this->kutip($peta['options'])} WHERE name = 'template'");
        }
        $saya = $pengguna ? $pdo->query("SELECT * FROM users WHERE id = {$pengguna}")->fetch(PDO::FETCH_ASSOC) : null;
        $sayaBaru = $saya ? $this->siapkanAkun($peta['users'], $saya, $catatan) : null;

        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            foreach ($luar as [$r, $kosongkan]) {
                $k = $this->kutip($r['kolom']);
                $n = $pdo->exec($kosongkan ? "UPDATE {$this->kutip($r['tabel'])} SET {$k} = NULL WHERE {$k} IS NOT NULL" : "DELETE FROM {$this->kutip($r['tabel'])} WHERE {$k} IS NOT NULL");
                if ($n) {
                    $catatan[] = $kosongkan ? "{$n} data {$r['tabel']} dilepas dari isi lama." : "{$n} data {$r['tabel']} milik isi lama ikut dihapus.";
                }
            }
            foreach ([...$buang, ...$masuk] as $tabel) {
                $pdo->exec("DELETE FROM {$this->kutip($tabel)}" . ($tabel === 'options' && $tetap ? " WHERE name NOT IN ({$this->daftar($tetap)})" : ''));
            }
            foreach ($masuk as $tabel) {
                $this->masukkan($tabel, $peta[$tabel]);
            }
            // Nomor akun ini di server lama bisa milik orang lain, jadi baru ditambahkan setelah rujukan lama dirapikan
            $adaAkun = (bool) $pdo->query('SELECT 1 FROM users LIMIT 1')->fetchColumn();
            if ($sayaBaru && !$adaAkun) {
                $this->sisipkan('users', $sayaBaru);
            }
            $this->rapikanPemilik($masuk);
            if ($sayaBaru && $adaAkun) {
                $this->sisipkan('users', $sayaBaru);
            }
            if ($tema !== null) {
                $pdo->exec("DELETE FROM options WHERE name = 'template'");
                $this->sisipkan('options', ['name' => 'template', 'value' => $tema, 'autoload' => 1]);
            }
            $this->sisipkan('options', ['name' => self::TANDA, 'value' => $tanda, 'autoload' => 0]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('Ada data kembar di backup ini. ' . Str::after($e->getMessage(), '1062 '), 0, $e);
            }
            throw $e;
        }

        return $catatan;
    }

    private function masukkan(string $tabel, string $bayangan): void
    {
        $kolom = array_keys(array_filter(array_intersect_key($this->kolom[$tabel], $this->kolomDari($bayangan)), fn ($k) => !$k['turunan']));
        // Nomor opsi bisa bentrok dengan opsi server yang dipertahankan, dan tidak dirujuk siapa pun
        $kolom = array_values(array_diff($kolom, ['tenant_id', ...($tabel === 'options' ? ['id'] : [])]));
        $daftar = implode(', ', array_map($this->kutip(...), $kolom));
        $harus = (int) $this->pdo()->query("SELECT COUNT(*) FROM {$this->kutip($bayangan)}")->fetchColumn();
        if ($this->pdo()->exec("INSERT INTO {$this->kutip($tabel)} ({$daftar}) SELECT {$daftar} FROM {$this->kutip($bayangan)}") !== $harus) {
            throw new RuntimeException("Data {$tabel} tidak masuk semuanya.");
        }
        // Mode SQL di sini longgar, jadi isi yang terpotong hanya terlihat sebagai peringatan
        foreach ($this->pdo()->query('SHOW WARNINGS')->fetchAll(PDO::FETCH_NUM) as [, $nomor, $pesan]) {
            if (in_array((int) $nomor, [1264, 1265, 1406], true)) {
                throw new RuntimeException("Isi tabel {$tabel} tidak muat di CMS ini. Samakan dulu versi CMS-nya. {$pesan}");
            }
        }
    }

    private function sisipkan(string $tabel, array $isi): void
    {
        $isi = array_intersect_key($isi, array_filter($this->kolom[$tabel], fn ($k) => !$k['turunan']));
        $this->pdo()->exec("INSERT INTO {$this->kutip($tabel)} (" . implode(', ', array_map($this->kutip(...), array_keys($isi))) . ') VALUES (' . implode(', ', array_map(fn ($v) => $v === null ? 'NULL' : $this->pdo()->quote((string) $v), $isi)) . ')');
    }

    /**
     * Akun yang menjalankan pemindahan tidak boleh kehilangan jalan masuk ke servernya sendiri. Bila emailnya juga ada di
     * backup, akun itu yang dipakai; selain itu akunnya ditambahkan.
     *
     * @return array|null baris yang harus ditambahkan
     */
    private function siapkanAkun(string $bayangan, array $saya, array &$catatan): ?array
    {
        $pdo = $this->pdo();
        $users = $this->kutip($bayangan);
        $sesi = array_intersect_key($saya, array_flip(['remember_token', 'active_session']));
        $sama = $saya['email'] ? $pdo->query("SELECT id FROM {$users} WHERE email = {$pdo->quote($saya['email'])} LIMIT 1")->fetch(PDO::FETCH_ASSOC) : null;
        if ($sama) {
            $nama = $this->namaBebas($users, $saya['username'], (int) $sama['id']);
            $isi = ['username' => $nama, 'password' => $saya['password'], 'level' => $saya['level'], 'status' => 'active'] + ((int) $sama['id'] === (int) $saya['id'] ? $sesi : []);
            $ada = $this->kolomDari($bayangan);
            if (isset($ada['deleted_at'])) {
                $isi['deleted_at'] = null;
            }
            $pdo->exec("UPDATE {$users} SET " . implode(', ', array_map(fn ($k, $v) => $this->kutip($k) . ' = ' . ($v === null ? 'NULL' : $pdo->quote((string) $v)), array_keys(array_intersect_key($isi, $ada)), array_intersect_key($isi, $ada))) . ' WHERE id = ' . (int) $sama['id']);
            $catatan[] = "Akun Anda tetap bisa dipakai, username {$nama} dengan password yang sekarang.";

            return null;
        }
        $nama = $this->namaBebas($users, $saya['username']);
        if ($pdo->query("SELECT 1 FROM {$users} WHERE id = " . (int) $saya['id'])->fetchColumn()) {
            // Sesi lama menunjuk nomor yang kini dipakai orang lain, jadi tidak boleh dilanjutkan
            $sesi = array_fill_keys(array_keys($sesi), null);
            $saya['id'] = 1 + (int) $pdo->query("SELECT GREATEST((SELECT MAX(id) FROM {$users}), (SELECT MAX(id) FROM users))")->fetchColumn();
        }
        $catatan[] = "Akun Anda tetap bisa dipakai, username {$nama} dengan password yang sekarang.";

        return ['username' => $nama] + $sesi + array_diff_key($saya, ['tenant_id' => 1]);
    }

    private function namaBebas(string $users, string $nama, int $kecuali = 0): string
    {
        $calon = $nama;
        for ($i = 2; $this->pdo()->query("SELECT 1 FROM {$users} WHERE username = {$this->pdo()->quote($calon)} AND id <> {$kecuali}")->fetchColumn(); $i++) {
            $calon = "{$nama}-{$i}";
        }

        return $calon;
    }

    /** Rujukan ke data yang tertinggal di server lama, misalnya artikel yang ditulis admin platform. */
    private function rapikanPemilik(array $masuk): void
    {
        $pdo = $this->pdo();
        $admin = $pdo->query('SELECT id FROM users ORDER BY ' . (isset($this->kolom['users']['deleted_at']) ? 'deleted_at IS NULL DESC, ' : '') . "status = 'active' DESC, level = 'admin' DESC, id LIMIT 1")->fetchColumn();
        foreach (['posts', 'files'] as $tabel) {
            if ($admin && isset($this->kolom[$tabel]['user_id'])) {
                $pdo->exec("UPDATE {$tabel} a LEFT JOIN users u ON u.id = a.user_id SET a.user_id = " . (int) $admin . ' WHERE a.user_id IS NOT NULL AND u.id IS NULL');
            }
        }
        foreach ($this->relasi as $r) {
            if (in_array($r['tabel'], $masuk, true)) {
                $kolom = 'a.' . $this->kutip($r['kolom']);
                $gabung = "{$this->kutip($r['tabel'])} a LEFT JOIN {$this->kutip($r['induk'])} i ON i.{$this->kutip($r['acuan'])} = {$kolom}";
                $syarat = "{$kolom} IS NOT NULL AND i.{$this->kutip($r['acuan'])} IS NULL";
                $pdo->exec($this->kolom[$r['tabel']][$r['kolom']]['kosong'] ? "UPDATE {$gabung} SET {$kolom} = NULL WHERE {$syarat}" : "DELETE a FROM {$gabung} WHERE {$syarat}");
            }
        }
    }

    private function hostDari(string $alamat): string
    {
        return strtolower((string) parse_url($alamat, PHP_URL_HOST));
    }
}
