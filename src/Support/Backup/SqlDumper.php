<?php

namespace Leazycms\Web\Support\Backup;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Menulis seluruh basis data MySQL/MariaDB ke satu berkas .sql tanpa mysqldump, karena banyak hosting mematikan exec().
 * Memakai sambungan sendiri dengan satu transaksi baca, sehingga semua tabel berasal dari saat yang sama.
 */
class SqlDumper
{
    private const KONEKSI = 'leazycms_backup';

    /** Isinya sementara; hanya bentuk tabelnya yang disimpan. */
    public const TANPA_ISI = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'password_resets', 'telescope_entries', 'telescope_entries_tags', 'telescope_monitoring'];

    private ?PDO $pdo = null;

    /**
     * @param  array<string,string>|null  $saring  hanya tabel ini, dengan syarat WHERE masing-masing (alias tabel: a)
     * @return array<string,int> jumlah baris per tabel
     */
    public function dump(string $path, ?callable $maju = null, ?array $saring = null): array
    {
        $config = config('database.connections.' . config('database.default'));
        if (!in_array($config['driver'] ?? '', ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backup penuh hanya mendukung MySQL dan MariaDB.');
        }
        config(['database.connections.' . self::KONEKSI => $config]);
        DB::purge(self::KONEKSI);
        $fh = fopen($path, 'wb') ?: throw new RuntimeException('Berkas SQL tidak bisa dibuat.');

        try {
            $this->pdo = DB::connection(self::KONEKSI)->getPdo();
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            $this->pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);
            $this->pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00', sql_mode = ''");
            $this->pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

            return $this->tulisSemua($fh, $maju, $saring);
        } finally {
            fclose($fh);
            // Transaksi yang tertinggal menahan kunci semua tabel, dan pemulihan sesudahnya akan menunggu selamanya
            rescue(fn () => $this->pdo?->exec('ROLLBACK'), null, false);
            $this->pdo = null;
            DB::purge(self::KONEKSI);
        }
    }

    private function tulisSemua($fh, ?callable $maju, ?array $saring): array
    {
        $this->tulis($fh, "-- LeazyCMS backup penuh\nSET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\n");

        // Tabel bayangan milik proses pemulihan tidak ikut
        $daftar = array_filter($this->pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM), fn ($b) => !preg_match('/^_(pulih|lama)_\d+$/', $b[0]));
        $tabel = array_column(array_values(array_filter($daftar, fn ($b) => $b[1] === 'BASE TABLE')), 0);
        $view = $saring === null ? array_column(array_filter($daftar, fn ($b) => $b[1] === 'VIEW'), 0) : [];
        if ($saring !== null) {
            $tabel = array_values(array_filter($tabel, fn ($t) => isset($saring[$t])));
        }
        $jumlah = [];

        foreach ($tabel as $i => $nama) {
            $buat = $this->pdo->query('SHOW CREATE TABLE ' . $this->kutipNama($nama))->fetch(PDO::FETCH_NUM)[1];
            $this->tulis($fh, "\nDROP TABLE IF EXISTS {$this->kutipNama($nama)};\n{$buat};\n");
            $jumlah[$nama] = in_array($nama, self::TANPA_ISI, true) ? 0 : $this->tulisIsi($fh, $nama, $saring[$nama] ?? null);
            $maju && $maju(($i + 1) / count($tabel));
        }
        $buatView = [];
        foreach ($view as $nama) {
            $buat = $this->pdo->query('SHOW CREATE VIEW ' . $this->kutipNama($nama))->fetch(PDO::FETCH_NUM)[1];
            $buat = preg_replace('/\sDEFINER=(`[^`]*`|\S+?)@(`[^`]*`|\S+)/', '', $buat, 1);
            // Tanpa nama basis data, supaya bisa dipulihkan ke basis data bernama lain
            $buatView[$nama] = str_replace($this->kutipNama((string) $this->pdo->query('SELECT DATABASE()')->fetchColumn()) . '.', '', $buat);
        }
        // View yang memakai view lain ditulis belakangan
        while ($buatView) {
            $siap = array_filter($buatView, fn ($sql, $nama) => !array_filter(array_keys($buatView), fn ($lain) => $lain !== $nama && str_contains($sql, $this->kutipNama($lain))), ARRAY_FILTER_USE_BOTH) ?: $buatView;
            foreach ($siap as $nama => $buat) {
                $this->tulis($fh, "\nDROP VIEW IF EXISTS {$this->kutipNama($nama)};\n{$buat};\n");
            }
            $buatView = array_diff_key($buatView, $siap);
        }
        // Trigger dibuat setelah data masuk supaya tidak ikut berjalan saat memulihkan
        foreach ($saring === null ? $this->pdo->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC) : [] as $t) {
            $this->tulis($fh, "\nDROP TRIGGER IF EXISTS {$this->kutipNama($t['Trigger'])};\nDELIMITER ;;\nCREATE TRIGGER {$this->kutipNama($t['Trigger'])} {$t['Timing']} {$t['Event']} ON {$this->kutipNama($t['Table'])} FOR EACH ROW {$t['Statement']};;\nDELIMITER ;\n");
        }
        $this->tulis($fh, "\nSET UNIQUE_CHECKS = 1;\nSET FOREIGN_KEY_CHECKS = 1;\n-- Selesai\n");

        return $jumlah;
    }

    private function tulisIsi($fh, string $tabel, ?string $syarat): int
    {
        $kolom = [];
        foreach ($this->pdo->query('SHOW FULL COLUMNS FROM ' . $this->kutipNama($tabel))->fetchAll(PDO::FETCH_ASSOC) as $k) {
            // Kolom turunan dihitung sendiri oleh basis data dan menolak diisi
            if (preg_match('/\b(VIRTUAL|STORED|PERSISTENT) GENERATED\b/i', $k['Extra'])) {
                continue;
            }
            $kolom[$k['Field']] = preg_match('/blob|binary|^bit|geometry|point|linestring|polygon|^vector/i', $k['Type']) ? (stripos($k['Type'], 'bit') === 0 ? 'bit' : 'biner') : 'teks';
        }
        if (!$kolom) {
            return 0;
        }

        $pilih = implode(', ', array_map(fn ($n, $j) => match ($j) {
            'biner' => "HEX({$this->kutipNama($n)})",
            'bit' => "{$this->kutipNama($n)} + 0",
            default => $this->kutipNama($n),
        }, array_keys($kolom), $kolom));
        $awal = 'INSERT INTO ' . $this->kutipNama($tabel) . ' (' . implode(', ', array_map($this->kutipNama(...), array_keys($kolom))) . ") VALUES\n";
        $jenis = array_values($kolom);

        // Tanpa penyangga: tabel besar dialirkan baris demi baris, tidak ditampung di memori
        $sangga = \defined('Pdo\Mysql::ATTR_USE_BUFFERED_QUERY') ? \constant('Pdo\Mysql::ATTR_USE_BUFFERED_QUERY') : PDO::MYSQL_ATTR_USE_BUFFERED_QUERY;
        $this->pdo->setAttribute($sangga, false);
        $baris = $this->pdo->query("SELECT {$pilih} FROM {$this->kutipNama($tabel)} a" . ($syarat ? " WHERE {$syarat}" : ''), PDO::FETCH_NUM);
        $n = 0;
        $isi = '';
        try {
            foreach ($baris as $b) {
                foreach ($b as $i => $nilai) {
                    $b[$i] = match (true) {
                        $nilai === null => 'NULL',
                        $jenis[$i] === 'biner' => $nilai === '' ? "''" : '0x' . $nilai,
                        $jenis[$i] === 'bit' => $nilai,
                        default => $this->pdo->quote($nilai),
                    };
                }
                $isi .= ($isi === '' ? $awal : ",\n") . '(' . implode(', ', $b) . ')';
                $n++;
                if (strlen($isi) > 524288) {
                    $this->tulis($fh, $isi . ";\n");
                    $isi = '';
                }
            }
        } finally {
            $baris->closeCursor();
            $this->pdo->setAttribute($sangga, true);
        }
        if ($isi !== '') {
            $this->tulis($fh, $isi . ";\n");
        }

        return $n;
    }

    private function kutipNama(string $nama): string
    {
        return '`' . str_replace('`', '``', $nama) . '`';
    }

    private function tulis($fh, string $teks): void
    {
        if (fwrite($fh, $teks) !== strlen($teks)) {
            throw new RuntimeException('Gagal menulis berkas SQL. Periksa sisa ruang disk.');
        }
    }
}
