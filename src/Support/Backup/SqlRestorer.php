<?php

namespace Leazycms\Web\Support\Backup;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;

/**
 * Memasukkan database.sql dari backup tanpa pernah meninggalkan basis data setengah jadi. Isinya dimuat ke tabel bayangan,
 * lalu semua tabel ditukar dalam satu RENAME TABLE. Tabel asli disimpan sampai pemulihan dinyatakan berhasil.
 *
 * $catatan disimpan pemanggil ke berkas, sehingga tukar() bisa dibatalkan walaupun prosesnya mati di tengah jalan.
 */
class SqlRestorer
{
    private const KONEKSI = 'leazycms_pulih';

    private ?PDO $pdo = null;

    public function pdo(): PDO
    {
        if (!$this->pdo) {
            config(['database.connections.' . self::KONEKSI => config('database.connections.' . config('database.default'))]);
            DB::purge(self::KONEKSI);
            $this->pdo = DB::connection(self::KONEKSI)->getPdo();
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
            $this->pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00', sql_mode = 'NO_AUTO_VALUE_ON_ZERO', FOREIGN_KEY_CHECKS = 0, UNIQUE_CHECKS = 0");
            // Bawaan MySQL menunggu kunci tabel sampai setahun
            $this->pdo->exec('SET SESSION lock_wait_timeout = 30');
        }

        return $this->pdo;
    }

    public function tutup(): void
    {
        $this->pdo = null;
        DB::purge(self::KONEKSI);
    }

    /**
     * Muat berkas ke tabel bayangan; tabel asli belum disentuh.
     *
     * @param  resource  $fh
     * @param  array<string,int>  $baris  jumlah baris yang seharusnya
     * @param  array<int,string>|null  $hanya  tabel yang dimuat; null berarti semua
     */
    public function muat($fh, array $baris, callable $maju, ?array $hanya = null): array
    {
        $this->hapusBayangan();
        $ada = array_flip($this->tabel());
        $peta = $fk = $akhir = [];
        $i = 0;
        $kini = null;
        $dilewati = false;
        $sementara = array_flip(SqlDumper::TANPA_ISI);

        foreach ($this->pernyataan($fh) as $sql) {
            if (preg_match('/^DROP TABLE IF EXISTS (`(?:[^`]|``)+`);$/', $sql, $m)) {
                $kini = str_replace('``', '`', substr($m[1], 1, -1));
                // Sesi, cache, dan antrean yang sedang dipakai dibiarkan
                $dilewati = (isset($sementara[$kini]) && isset($ada[$kini])) || ($hanya !== null && !in_array($kini, $hanya, true));
                if (!$dilewati) {
                    $peta[$kini] = '_pulih_' . ++$i;
                }
                $maju($i / max(1, count($baris)));
            } elseif (preg_match('/^(CREATE TABLE|INSERT INTO) /', $sql, $m)) {
                if ($dilewati) {
                    continue;
                }
                $awal = $m[1] . ' ' . $this->kutip((string) $kini);
                if ($kini === null || !str_starts_with($sql, $awal)) {
                    throw new RuntimeException('Susunan database.sql tidak dikenal.');
                }
                $sisa = substr($sql, strlen($awal));
                if ($m[1] === 'CREATE TABLE') {
                    [$sisa, $fk[$kini]] = $this->pisahkanRelasi($sisa);
                }
                $this->pdo()->exec($m[1] . ' ' . $this->kutip($peta[$kini]) . rtrim($sisa, ";\n"));
            } elseif (preg_match('/^(DROP|CREATE)\b.*?\b(VIEW|TRIGGER)\b/s', $sql)) {
                $akhir[] = rtrim($sql, ";\n");
            } elseif (!preg_match('/^SET \w+/', $sql)) {
                throw new RuntimeException('database.sql berisi perintah yang tidak dikenal.');
            }
        }

        foreach ($peta as $nama => $bayangan) {
            $n = (int) $this->pdo()->query('SELECT COUNT(*) FROM ' . $this->kutip($bayangan))->fetchColumn();
            if (!array_key_exists($nama, $baris) || $n !== (int) $baris[$nama]) {
                throw new RuntimeException("Jumlah data tabel {$nama} tidak cocok dengan catatan backup.");
            }
        }
        $harus = $hanya === null ? $baris : array_intersect_key($baris, array_flip($hanya));
        if (!$peta || array_diff_key($harus, $peta, $sementara)) {
            throw new RuntimeException('Tabel di dalam backup tidak lengkap.');
        }

        return ['peta' => $peta, 'relasi_baru' => array_filter($fk), 'akhir' => $akhir];
    }

    /** Lengkapi catatan dengan semua yang dibutuhkan untuk kembali; harus tersimpan sebelum tukar(). */
    public function siapkanTukar(array $catatan): array
    {
        $pdo = $this->pdo();
        $lama = [];
        $i = 0;
        $relasi = [];
        foreach ($this->tabel() as $nama) {
            if (in_array($nama, SqlDumper::TANPA_ISI, true)) {
                continue;
            }
            $lama[$nama] = '_lama_' . ++$i;
            $relasi[$nama] = $this->pisahkanRelasi($pdo->query('SHOW CREATE TABLE ' . $this->kutip($nama))->fetch(PDO::FETCH_NUM)[1])[1];
        }
        $pemicu = array_map(fn ($t) => [$t['Trigger'], "CREATE TRIGGER {$this->kutip($t['Trigger'])} {$t['Timing']} {$t['Event']} ON {$this->kutip($t['Table'])} FOR EACH ROW {$t['Statement']}"], $pdo->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC));
        $view = [];
        foreach ($this->view() as $nama) {
            $view[$nama] = $pdo->query('SHOW CREATE VIEW ' . $this->kutip($nama))->fetch(PDO::FETCH_NUM)[1];
        }

        return $catatan + ['lama' => $lama, 'relasi_lama' => array_filter($relasi), 'pemicu_lama' => $pemicu, 'view_lama' => $view];
    }

    public function tukar(array $c): void
    {
        $this->lepasRelasi();
        $this->buangPemicuDanView();
        $ganti = [];
        foreach ($c['lama'] as $nama => $simpan) {
            $ganti[] = $this->kutip($nama) . ' TO ' . $this->kutip($simpan);
        }
        foreach ($c['peta'] as $nama => $bayangan) {
            $ganti[] = $this->kutip($bayangan) . ' TO ' . $this->kutip($nama);
        }
        $this->pdo()->exec('RENAME TABLE ' . implode(', ', $ganti));
        $this->pasangRelasi($c['relasi_baru']);
        $this->pasangView(array_values(preg_grep('/^CREATE\b.*?\bVIEW\b/s', $c['akhir'])));
        foreach (preg_grep('/^CREATE TRIGGER\b/', $c['akhir']) as $sql) {
            $this->pdo()->exec($sql);
        }
    }

    /** Kembalikan ke tabel asli. Aman dipanggil dari titik mana pun, juga berulang kali. */
    public function batalkan(array $c): void
    {
        if (!isset($c['lama'])) {
            $this->hapusBayangan();

            return;
        }
        $ada = array_flip($this->tabel(true));
        if (array_intersect_key(array_flip($c['lama']), $ada)) {
            $this->lepasRelasi();
            $this->buangPemicuDanView();
            // Yang sekarang ada di tempatnya (hasil backup, atau dibuat migrasi sesudahnya) disingkirkan lebih dulu
            $ganti = [];
            $n = 0;
            foreach (array_diff($this->tabel(), SqlDumper::TANPA_ISI) as $nama) {
                do {
                    $kosong = '_pulih_' . ++$n;
                } while (isset($ada[$kosong]));
                $ganti[] = $this->kutip($nama) . ' TO ' . $this->kutip($kosong);
            }
            foreach ($c['lama'] as $nama => $simpan) {
                isset($ada[$simpan]) && $ganti[] = $this->kutip($simpan) . ' TO ' . $this->kutip($nama);
            }
            $this->pdo()->exec('RENAME TABLE ' . implode(', ', $ganti));
        }
        $this->hapusBayangan();
        $this->pasangRelasi($c['relasi_lama']);
        $this->buangPemicuDanView();
        foreach ($c['pemicu_lama'] as [, $sql]) {
            $this->pdo()->exec($sql);
        }
        $this->pasangView(array_values($c['view_lama']));
    }

    /** Pemulihan berhasil: tabel asli yang disimpan tidak diperlukan lagi. */
    public function tuntaskan(): void
    {
        $this->hapusBayangan('/^_(pulih|lama)_\d+$/');
    }

    private function hapusBayangan(string $pola = '/^_pulih_\d+$/'): void
    {
        foreach (preg_grep($pola, $this->tabel(true)) as $nama) {
            $this->pdo()->exec('DROP TABLE IF EXISTS ' . $this->kutip($nama));
        }
    }

    /** @return array<int,string> */
    public function tabel(bool $semua = false): array
    {
        $nama = $this->pdo()->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

        return $semua ? $nama : array_values(preg_grep('/^_(pulih|lama)_\d+$/', $nama, PREG_GREP_INVERT));
    }

    private function view(): array
    {
        return $this->pdo()->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function buangPemicuDanView(): void
    {
        foreach ($this->pdo()->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC) as $t) {
            $this->pdo()->exec('DROP TRIGGER IF EXISTS ' . $this->kutip($t['Trigger']));
        }
        foreach ($this->view() as $nama) {
            $this->pdo()->exec('DROP VIEW IF EXISTS ' . $this->kutip($nama));
        }
    }

    private function lepasRelasi(): void
    {
        $semua = $this->pdo()->query("SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'")->fetchAll(PDO::FETCH_NUM);
        foreach ($semua as [$tabel, $nama]) {
            $this->pdo()->exec("ALTER TABLE {$this->kutip($tabel)} DROP FOREIGN KEY {$this->kutip($nama)}");
        }
    }

    /** @param  array<string,array<string,string>>  $relasi */
    private function pasangRelasi(array $relasi): void
    {
        $ada = array_flip($this->pdo()->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'")->fetchAll(PDO::FETCH_COLUMN));
        foreach ($relasi as $tabel => $daftar) {
            $tambah = array_map(fn ($d) => "ADD {$d}", array_diff_key($daftar, $ada));
            if ($tambah) {
                $this->pdo()->exec("ALTER TABLE {$this->kutip($tabel)} " . implode(', ', $tambah));
            }
        }
    }

    /**
     * Relasi dan nama CHECK harus unik di seluruh basis data, jadi tidak bisa dipasang selama tabel aslinya masih ada.
     *
     * @return array{0:string,1:array<string,string>}
     */
    private function pisahkanRelasi(string $sql): array
    {
        $relasi = [];
        $sql = preg_replace_callback('/,\n\s*(CONSTRAINT `((?:[^`]|``)+)` FOREIGN KEY .*?)(?=,?\n)/', function ($m) use (&$relasi) {
            $relasi[$m[2]] = $m[1];

            return '';
        }, $sql);

        return [preg_replace('/\n(\s*)CONSTRAINT `(?:[^`]|``)+` CHECK /', "\n$1CHECK ", $sql), $relasi];
    }

    /** View bisa memakai view lain, jadi dicoba berputar sampai tidak ada lagi yang bisa dibuat. */
    private function pasangView(array $view): void
    {
        while ($view) {
            $gagal = [];
            foreach ($view as $sql) {
                try {
                    $this->pdo()->exec($sql);
                } catch (\PDOException $e) {
                    $gagal[] = preg_replace('/\sDEFINER=(`[^`]*`|\S+?)@(`[^`]*`|\S+)/', '', $sql, 1);
                }
            }
            if ($gagal === $view) {
                throw $e;
            }
            $view = $gagal;
        }
    }

    /** @return \Generator<string> */
    private function pernyataan($fh): \Generator
    {
        $isi = '';
        $batas = ';';
        while (($baris = fgets($fh)) !== false) {
            if ($isi === '' && (trim($baris) === '' || str_starts_with($baris, '--'))) {
                if (trim($baris) === '-- Selesai') {
                    return;
                }
                continue;
            }
            if ($isi === '' && preg_match('/^DELIMITER (\S+)$/', trim($baris), $m)) {
                $batas = $m[1];
                continue;
            }
            $isi .= $baris;
            if (str_ends_with(rtrim($baris, "\n"), $batas)) {
                yield $batas === ';' ? $isi : substr(rtrim($isi, "\n"), 0, -strlen($batas));
                $isi = '';
            }
        }
        throw new RuntimeException('database.sql terpotong.');
    }

    private function kutip(string $nama): string
    {
        return '`' . str_replace('`', '``', $nama) . '`';
    }
}
