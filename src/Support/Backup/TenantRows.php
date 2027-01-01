<?php

namespace Leazycms\Web\Support\Backup;

use Illuminate\Support\Str;
use Leazycms\Web\Models\Post;
use PDO;
use RuntimeException;

/**
 * Menentukan baris mana saja milik satu tenant, dan menggantinya dengan isi backup dalam satu transaksi.
 *
 * Pemilik dikenali dari kolom tenant_id, dari host (files), atau dari induknya: post_tag milik tenant yang punya
 * post-nya, polling_options milik tenant yang punya polling_topics-nya. Tabel tanpa penanda apa pun tidak disentuh.
 */
class TenantRows
{
    /** Catatan milik platform. Tidak pernah ikut mundur saat tenant dipulihkan. */
    protected const TABEL_PLATFORM = '/payment|invoice|billing|subscription|audit|^analytics_|^one_time_tokens$|^content_reviews$|^banner_orders$/i';

    protected const OPSI_PLATFORM = '/^(parked_domain|custom_domain|voucher_|applied_voucher|reg_|register_|wb_|limit_|unlimited_|storage_upgrade|disk_space|_pulih)|payment|billing|expired|expires|licen[sc]e|lisensi|_package$/i';

    protected const TANDA = '_pulih_tanda';

    protected ?array $kolom = null;

    protected array $relasi = [];

    private ?array $aturan = null;

    public function __construct(private SqlRestorer $sql)
    {
    }

    // ── Kepemilikan ──

    /** @return array<string,array> tabel => aturan, induk selalu lebih dulu daripada anaknya */
    public function aturan(): array
    {
        if ($this->aturan !== null) {
            return $this->aturan;
        }
        $this->bacaBentuk();
        $boleh = array_filter($this->kolom, fn ($t) => !in_array($t, SqlDumper::TANPA_ISI, true) && !preg_match(self::TABEL_PLATFORM, $t) && $t !== 'tenants', ARRAY_FILTER_USE_KEY);
        $aturan = array_map(fn () => ['tenant'], array_filter($boleh, fn ($k) => isset($k['tenant_id'])));
        if (isset($aturan['comments'])) {
            // Syaratnya melihat posts, jadi harus dihapus sebelum posts
            unset($aturan['comments']);
            $aturan['comments'] = ['komentar'];
        }
        if (isset($boleh['files']['host'])) {
            $aturan['files'] = ['host'];
        }
        do {
            $baru = [];
            foreach (array_diff_key($boleh, $aturan) as $tabel => $kolom) {
                if ($induk = $this->induk($tabel, $kolom, $aturan)) {
                    $baru[$tabel] = ['induk', $induk];
                }
            }
            $aturan += $baru;
        } while ($baru);

        return $this->aturan = $aturan;
    }

    /** @return array<int,array{0:string,1:string,2:string}> [kolom, tabel induk, kolom induk] */
    private function induk(string $tabel, array $kolom, array $aturan): array
    {
        $hasil = $berelasi = [];
        foreach ($this->relasi as $r) {
            if ($r['tabel'] !== $tabel) {
                continue;
            }
            $berelasi[$r['kolom']] = true;
            // Punya akun tenant belum tentu berarti datanya milik tenant
            if (isset($aturan[$r['induk']]) && !in_array($r['induk'], ['users', $tabel], true)) {
                $hasil[] = [$r['kolom'], $r['induk'], $r['acuan']];
            }
        }
        // Tanpa relasi di basis data, hanya dipercaya bila masih serumpun: polling_options.polling_topic_id
        foreach (array_keys($kolom) as $nama) {
            if (isset($berelasi[$nama]) || !str_ends_with($nama, '_id')) {
                continue;
            }
            $jamak = Str::plural(substr($nama, 0, -3));
            $awalan = Str::before($tabel, '_') . '_';
            foreach (array_keys($aturan) as $calon) {
                if (str_contains($tabel, '_') && str_starts_with($calon, $awalan) && ($calon === $jamak || str_ends_with($calon, '_' . $jamak)) && isset($this->kolom[$calon]['id'])) {
                    $hasil[] = [$nama, $calon, 'id'];
                }
            }
        }

        return $hasil;
    }

    /**
     * Syarat WHERE untuk baris milik tenant.
     *
     * @param  array<int,string>  $host
     * @param  array<string,string>  $peta  nama tabel pengganti, untuk membaca tabel bayangan
     */
    public function syarat(string $tabel, int $id, array $host, array $peta = [], string $alias = 'a'): string
    {
        $aturan = $this->aturan()[$tabel];
        $dari = fn ($induk, $kolom) => "SELECT {$alias}x.{$this->kutip($kolom)} FROM {$this->kutip($peta[$induk] ?? $induk)} {$alias}x WHERE " . $this->syarat($induk, $id, $host, $peta, $alias . 'x');

        return match ($aturan[0]) {
            'tenant' => "{$alias}.tenant_id = {$id}",
            'host' => "{$alias}.host IN ({$this->daftar($host)})",
            // Komentar lama dibuat sebelum ada tenant_id
            'komentar' => "({$alias}.tenant_id = {$id} OR ({$alias}.tenant_id IS NULL AND {$alias}.commentable_type = {$this->pdo()->quote((new Post())->getMorphClass())} AND {$alias}.commentable_id IN ({$dari('posts', 'id')})))",
            'induk' => '(' . implode(' OR ', array_map(fn ($i) => "{$alias}.{$this->kutip($i[0])} IN ({$dari($i[1], $i[2])})", $aturan[1])) . ')',
        };
    }

    /** @return array<string,string> syarat untuk SqlDumper */
    public function saring(int $id, array $host): array
    {
        $hasil = ['tenants' => "a.id = {$id}"];
        foreach (array_keys($this->aturan()) as $tabel) {
            $hasil[$tabel] = $this->syarat($tabel, $id, $host);
        }

        return $hasil;
    }

    /** Tabel berisi data akun tenant ini, tetapi tidak bertanda tenant sehingga tidak ikut. */
    public function takBertanda(int $id): array
    {
        $aturan = $this->aturan();
        $hasil = [];
        foreach ($this->relasi as $r) {
            if ($r['induk'] !== 'users' || isset($aturan[$r['tabel']]) || preg_match(self::TABEL_PLATFORM, $r['tabel']) || in_array($r['tabel'], ['blocked_ips', ...SqlDumper::TANPA_ISI], true)) {
                continue;
            }
            if ($this->pdo()->query("SELECT 1 FROM {$this->kutip($r['tabel'])} a JOIN users u ON u.{$this->kutip($r['acuan'])} = a.{$this->kutip($r['kolom'])} WHERE u.tenant_id = {$id} LIMIT 1")->fetchColumn()) {
                $hasil[] = $r['tabel'];
            }
        }

        return array_values(array_unique($hasil));
    }

    /**
     * Identitas tenant dari tabel asli atau tabel bayangan.
     *
     * @return array{id:int,name:string,domain:string,parkir:?string,theme:?string,created_at:?string}|null
     */
    public function tenant(int $id, array $peta = []): ?array
    {
        $t = $this->pdo()->query("SELECT * FROM {$this->kutip($peta['tenants'] ?? 'tenants')} WHERE id = {$id}")->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            return null;
        }
        $parkir = $this->pdo()->query("SELECT value FROM {$this->kutip($peta['options'] ?? 'options')} WHERE tenant_id = {$id} AND name = 'parked_domain'")->fetchColumn();

        return ['id' => $id, 'name' => (string) $t['name'], 'domain' => (string) $t['domain'], 'parkir' => $parkir ?: null, 'theme' => $t['theme'] ?: null, 'created_at' => $t['created_at']];
    }

    /** @return array<int,string> */
    public static function host(array $tenant): array
    {
        return array_values(array_unique(array_filter([$tenant['domain'], $tenant['parkir'] ?? null])));
    }

    /** Template dipakai bersama banyak tenant, kecuali salinan khusus yang namanya berakhir nomor tenant. */
    public static function templateSendiri(array $tenant): bool
    {
        return (bool) preg_match('/^[\w.-]+-' . $tenant['id'] . '$/', (string) $tenant['theme']);
    }

    /** Alasan backup tenant ini tidak bisa dipasang di sini, atau null. */
    public function halangan(array $asal, ?array $kini): ?string
    {
        if ($asal['id'] === 1) {
            return 'Website utama dipulihkan lewat backup penuh, bukan sendiri.';
        }
        if ($kini) {
            return $kini['created_at'] !== $asal['created_at'] ? "Nomor tenant ini sekarang dipakai website lain, yaitu {$kini['domain']}." : null;
        }
        foreach (self::host($asal) as $host) {
            $h = $this->pdo()->quote($host);
            if ($this->pdo()->query("SELECT 1 FROM tenants WHERE domain = {$h} UNION SELECT 1 FROM options WHERE name = 'parked_domain' AND value = {$h} AND tenant_id IS NOT NULL AND tenant_id <> {$asal['id']} LIMIT 1")->fetchColumn()) {
                return "Domain {$host} sekarang dipakai tenant lain.";
            }
        }

        return null;
    }

    // ── Mengganti ──

    /**
     * Ganti semua baris milik tenant dengan isi tabel bayangan, dalam satu transaksi. Bila prosesnya mati di tengah jalan,
     * basis data membatalkannya sendiri. Baris tenant lain tidak pernah masuk syarat.
     *
     * @param  array<string,string>  $peta  tabel => tabel bayangan
     * @param  bool  $temaAda  template milik backup tersedia di server
     * @return array<int,string> catatan
     */
    public function ganti(array $peta, array $asal, ?array $kini, bool $temaAda, string $tanda): array
    {
        $pdo = $this->pdo();
        $id = $asal['id'];
        $catatan = [];
        if ($alasan = $this->halangan($asal, $kini)) {
            throw new RuntimeException($alasan);
        }
        $hostAsal = self::host($asal);
        $hostKini = self::host($kini ?? $asal);

        $pakai = $tertinggal = [];
        foreach ($this->aturan() as $tabel => $aturan) {
            $butuh = match ($aturan[0]) {
                'host' => ['host'],
                'induk' => array_column($aturan[1], 0),
                default => ['tenant_id'],
            };
            $indukAda = $aturan[0] !== 'induk' || !array_diff(array_column($aturan[1], 1), array_keys($pakai));
            if (!isset($peta[$tabel]) || !$indukAda || array_diff($butuh, array_keys($this->kolomDari($peta[$tabel])))) {
                $tertinggal[] = $tabel;
                continue;
            }
            $pakai[$tabel] = [$this->syarat($tabel, $id, $hostKini), $this->syarat($tabel, $id, $hostAsal, $peta)];
        }
        foreach (['users', 'options', 'posts'] as $wajib) {
            if (!isset($pakai[$wajib])) {
                throw new RuntimeException("Tabel {$wajib} di backup ini tidak bertanda tenant.");
            }
        }
        if ($tertinggal) {
            $catatan[] = 'Tidak ada di backup, jadi dibiarkan seperti sekarang: ' . implode(', ', $tertinggal) . '.';
        }
        $this->pastikanTransaksi(array_keys($pakai));
        $this->pastikanNomorBebas($pakai, $peta);

        // Akun yang masih ada tetap memakai password dan sesi yang sekarang
        $tetap = array_intersect(['password', 'remember_token', 'active_session', 'last_login_at', 'last_login_ip'], array_keys($this->kolom['users']), array_keys($this->kolomDari($peta['users'])));
        $pdo->exec("UPDATE {$this->kutip($peta['users'])} s JOIN users u ON u.id = s.id AND u.email = s.email SET " . implode(', ', array_map(fn ($k) => "s.{$this->kutip($k)} = u.{$this->kutip($k)}", $tetap)));

        // Blokir akun mengikuti keadaan sekarang, juga bila emailnya sudah berganti: backup lama tidak boleh membukanya
        if (isset($this->kolom['users']['status'], $this->kolomDari($peta['users'])['status'])) {
            $pdo->exec("UPDATE {$this->kutip($peta['users'])} s JOIN users u ON u.id = s.id SET s.status = u.status" . (isset($this->kolom['users']['deleted_at']) ? ' WHERE u.deleted_at IS NULL' : ''));
        }

        $opsi = $this->opsiTetap($id, $pakai['options'], $peta['options'], $temaAda);
        $pakai['options'] = array_map(fn ($s) => $s . ($opsi ? " AND a.name NOT IN ({$this->daftar($opsi)})" : ''), $pakai['options']);

        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED');
        $pdo->beginTransaction();
        try {
            $this->lepaskanPemakaiLuar($pakai, $peta, $id, $hostKini);
            foreach ($pakai as $tabel => [, $asalnya]) {
                if (isset($this->kolom[$tabel]['id']) && ($yatim = $this->yatim($tabel)) !== '0') {
                    $pdo->exec("DELETE a FROM {$this->kutip($tabel)} a WHERE {$yatim} AND a.id IN (SELECT a.id FROM {$this->kutip($peta[$tabel])} a WHERE {$asalnya})");
                }
            }
            foreach (array_reverse($pakai) as $tabel => [$syarat]) {
                $pdo->exec("DELETE a FROM {$this->kutip($tabel)} a WHERE {$syarat}");
            }
            foreach ($pakai as $tabel => [, $syarat]) {
                $this->salin($tabel, $peta[$tabel], $syarat, $hostAsal, $hostKini);
            }
            $this->salinTenant($peta['tenants'], $id, (bool) $kini, $temaAda);
            if ($n = $this->rapikanInduk($pakai, $id, $hostKini)) {
                $catatan[] = "{$n} data merujuk ke data yang sudah tidak ada, jadi rujukannya dilepas.";
            }
            $pdo->exec("INSERT INTO options (name, value, autoload, tenant_id) VALUES ('" . self::TANDA . "', {$pdo->quote($tanda)}, 0, {$id})");
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->inTransaction() && $pdo->rollBack();
            if ($e instanceof \PDOException && ($e->errorInfo[1] ?? 0) === 1062) {
                throw new RuntimeException('Ada data di backup, misalnya email atau username, yang sekarang dipakai website lain. ' . Str::after($e->getMessage(), '1062 '), 0, $e);
            }
            throw $e;
        }

        return $catatan;
    }

    /** Transaksinya sempat tersimpan? Dipakai saat membereskan proses yang mati. */
    public function tersimpan(string $tanda): bool
    {
        return (bool) $this->pdo()->query("SELECT 1 FROM options WHERE name = '" . self::TANDA . "' AND value = {$this->pdo()->quote($tanda)}")->fetchColumn();
    }

    public function hapusTanda(): void
    {
        $this->pdo()->exec("DELETE FROM options WHERE name = '" . self::TANDA . "'");
    }

    private function salin(string $tabel, string $bayangan, string $syarat, array $hostAsal, array $hostKini): void
    {
        // Kolom yang ditambah atau dibuang sejak backup dibuat dilewati
        $kolom = array_keys(array_filter(array_intersect_key($this->kolom[$tabel], $this->kolomDari($bayangan)), fn ($k) => !$k['turunan']));
        $pilih = array_map(fn ($k) => $k === 'host' && in_array($tabel, ['files', 'users'], true)
            ? "CASE WHEN a.host IN ({$this->daftar($hostAsal)}) AND a.host NOT IN ({$this->daftar($hostKini)}) THEN {$this->pdo()->quote($hostKini[0])} ELSE a.host END"
            : 'a.' . $this->kutip($k), $kolom);
        $harus = (int) $this->pdo()->query("SELECT COUNT(*) FROM {$this->kutip($bayangan)} a WHERE {$syarat}")->fetchColumn();
        $masuk = $this->pdo()->exec("INSERT INTO {$this->kutip($tabel)} (" . implode(', ', array_map($this->kutip(...), $kolom)) . ') SELECT ' . implode(', ', $pilih) . " FROM {$this->kutip($bayangan)} a WHERE {$syarat}");
        if ($masuk !== $harus) {
            throw new RuntimeException("Data {$tabel} tidak masuk semuanya.");
        }
    }

    /** @return array<int,string> opsi yang tidak boleh diubah tenant */
    protected static function opsiTerkunci(): array
    {
        return array_merge(config('modules.disallow_option_keys', []), function_exists('disallow_option_key') ? (array) disallow_option_key() : []);
    }

    /** Status, domain, kuota, modul, dan plugin diatur platform, jadi yang sekarang dipertahankan. */
    private function salinTenant(string $bayangan, int $id, bool $ada, bool $temaAda): void
    {
        if ($ada) {
            $isi = ['name', ...($temaAda ? ['theme', 'custom_theme'] : [])];
            $this->pdo()->exec("UPDATE tenants t JOIN {$this->kutip($bayangan)} s ON s.id = t.id SET " . implode(', ', array_map(fn ($k) => "t.{$k} = s.{$k}", $isi)) . " WHERE t.id = {$id}");

            return;
        }
        $this->salin('tenants', $bayangan, "a.id = {$id}", [], []);
    }

    /** @return array<int,string> nama opsi yang nilainya sekarang dipertahankan */
    private function opsiTetap(int $id, array $syarat, string $bayangan, bool $temaAda): array
    {
        $kini = $this->pdo()->query("SELECT a.name FROM options a WHERE {$syarat[0]}")->fetchAll(PDO::FETCH_COLUMN);
        $tetap = $temaAda ? [] : ['template'];
        if (!$kini) {
            return $tetap;
        }
        $platform = self::opsiTerkunci();
        $semua = array_unique(array_merge($kini, $this->pdo()->query("SELECT a.name FROM {$this->kutip($bayangan)} a WHERE {$syarat[1]}")->fetchAll(PDO::FETCH_COLUMN)));

        return array_values(array_unique(array_merge($tetap, array_filter($semua, fn ($n) => in_array($n, $platform, true) || preg_match(self::OPSI_PLATFORM, (string) $n)))));
    }

    protected function pastikanTransaksi(array $tabel): void
    {
        $bukan = $this->pdo()->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE <> 'InnoDB' AND TABLE_NAME IN ({$this->daftar(['tenants', ...$tabel])})")->fetchAll(PDO::FETCH_COLUMN);
        if ($bukan) {
            throw new RuntimeException('Tabel ini tidak mendukung pembatalan otomatis, ubah dulu ke InnoDB: ' . implode(', ', $bukan) . '.');
        }
    }

    /** Sisa tenant yang sudah dihapus: pemiliknya hanya dikenali lewat induk, dan induknya sudah tidak ada. */
    private function yatim(string $tabel): string
    {
        $aturan = $this->aturan()[$tabel];

        return match ($aturan[0]) {
            'komentar' => "(a.tenant_id IS NULL AND a.commentable_type = {$this->pdo()->quote((new Post())->getMorphClass())} AND NOT EXISTS (SELECT 1 FROM posts y WHERE y.id = a.commentable_id))",
            'induk' => '(' . implode(' AND ', array_map(fn ($i) => "NOT EXISTS (SELECT 1 FROM {$this->kutip($i[1])} y WHERE y.{$this->kutip($i[2])} = a.{$this->kutip($i[0])})", $aturan[1])) . ')',
            default => '0',
        };
    }

    /** Nomor data di backup tidak boleh sudah dipakai website lain. */
    private function pastikanNomorBebas(array $pakai, array $peta): void
    {
        foreach ($pakai as $tabel => [$kini, $asal]) {
            if (!isset($this->kolom[$tabel]['id'])) {
                continue;
            }
            // IS NOT TRUE, karena syarat bernilai NULL untuk baris tanpa pemilik
            $n = (int) $this->pdo()->query("SELECT COUNT(*) FROM {$this->kutip($tabel)} a WHERE ({$kini}) IS NOT TRUE AND NOT ({$this->yatim($tabel)}) AND a.id IN (SELECT a.id FROM {$this->kutip($peta[$tabel])} a WHERE {$asal})")->fetchColumn();
            if ($n) {
                throw new RuntimeException("{$n} data {$tabel} di backup memakai nomor yang sekarang dipakai website lain.");
            }
        }
    }

    /** Data di luar tenant yang masih memakai baris yang akan hilang, yaitu yang dibuat setelah backup. */
    private function lepaskanPemakaiLuar(array $pakai, array $peta, int $id, array $hostKini): void
    {
        foreach ($this->relasi as $r) {
            if (!isset($pakai[$r['induk']])) {
                continue;
            }
            [$kini, $asal] = $pakai[$r['induk']];
            $acuan = $this->kutip($r['acuan']);
            $kolom = 'c.' . $this->kutip($r['kolom']);
            $gabung = "{$this->kutip($r['tabel'])} c JOIN {$this->kutip($r['induk'])} a ON a.{$acuan} = {$kolom}";
            $syarat = "{$kini} AND a.{$acuan} NOT IN (SELECT a.{$acuan} FROM {$this->kutip($peta[$r['induk']])} a WHERE {$asal})";
            if (isset($pakai[$r['tabel']])) {
                // Baris milik tenant sendiri ikut diganti
                $syarat .= " AND ({$this->syarat($r['tabel'], $id, $hostKini, [], 'c')}) IS NOT TRUE";
            }
            if (!$this->pdo()->query("SELECT COUNT(*) FROM {$gabung} WHERE {$syarat}")->fetchColumn()) {
                continue;
            }
            if ($r['hapus'] === 'SET NULL') {
                $this->pdo()->exec("UPDATE {$gabung} SET {$kolom} = NULL WHERE {$syarat}");
            } elseif ($r['tabel'] === 'one_time_tokens') {
                $this->pdo()->exec("DELETE c FROM {$gabung} WHERE {$syarat}");
            } else {
                throw new RuntimeException("Tabel {$r['tabel']} masih memakai data {$r['induk']} yang dibuat setelah backup. Pindahkan atau hapus dulu data itu.");
            }
        }
    }

    /** Baris yang baru dimasukkan, tetapi induknya di luar tenant sudah dihapus sejak backup dibuat. */
    private function rapikanInduk(array $pakai, int $id, array $hostKini): int
    {
        $n = 0;
        foreach ($this->relasi as $r) {
            if (!isset($pakai[$r['tabel']])) {
                continue;
            }
            $kolom = 'a.' . $this->kutip($r['kolom']);
            $gabung = "{$this->kutip($r['tabel'])} a LEFT JOIN {$this->kutip($r['induk'])} i ON i.{$this->kutip($r['acuan'])} = {$kolom}";
            $syarat = "{$this->syarat($r['tabel'], $id, $hostKini)} AND {$kolom} IS NOT NULL AND i.{$this->kutip($r['acuan'])} IS NULL";
            $n += $this->pdo()->exec($this->kolom[$r['tabel']][$r['kolom']]['kosong'] ? "UPDATE {$gabung} SET {$kolom} = NULL WHERE {$syarat}" : "DELETE a FROM {$gabung} WHERE {$syarat}");
        }

        return $n;
    }

    // ── Bentuk basis data ──

    protected function bacaBentuk(): void
    {
        $this->kolom = [];
        foreach ($this->sql->tabel() as $tabel) {
            $this->kolom[$tabel] = $this->kolomDari($tabel);
        }
        $this->relasi = array_values(array_filter($this->pdo()->query("SELECT k.TABLE_NAME AS tabel, k.COLUMN_NAME AS kolom, k.REFERENCED_TABLE_NAME AS induk, k.REFERENCED_COLUMN_NAME AS acuan, r.DELETE_RULE AS hapus
            FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME
            WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_ASSOC), fn ($r) => isset($this->kolom[$r['tabel']], $this->kolom[$r['induk']])));
    }

    /** @return array<string,array{kosong:bool,turunan:bool}> */
    protected function kolomDari(string $tabel): array
    {
        $hasil = [];
        foreach ($this->pdo()->query('SHOW COLUMNS FROM ' . $this->kutip($tabel))->fetchAll(PDO::FETCH_ASSOC) as $k) {
            $hasil[$k['Field']] = ['kosong' => $k['Null'] === 'YES', 'turunan' => (bool) preg_match('/\b(VIRTUAL|STORED|PERSISTENT) GENERATED\b/i', $k['Extra'])];
        }

        return $hasil;
    }

    protected function daftar(array $isi): string
    {
        return $isi ? implode(', ', array_map(fn ($i) => $this->pdo()->quote((string) $i), $isi)) : 'NULL';
    }

    protected function pdo(): PDO
    {
        return $this->sql->pdo();
    }

    protected function kutip(string $nama): string
    {
        return '`' . str_replace('`', '``', $nama) . '`';
    }
}
