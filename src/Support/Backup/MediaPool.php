<?php

namespace Leazycms\Web\Support\Backup;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Media yang dipakai bersama oleh semua backup bertahap. Setiap media disimpan sekali, dikumpulkan dalam paket zip terenkripsi.
 * Paket yang sudah jadi tidak pernah diubah, jadi backup yang terputus cukup melanjutkan dari paket terakhir.
 */
class MediaPool
{
    public const POLA = '/^media-(?<host>[a-z0-9.-]+)-\d{8}-\d{6}-[a-z0-9]{8}\.zip$/';

    public const UKURAN_PAKET = 64 * 1048576;

    /** Daftar media di setiap berkas backup. Tidak dienkripsi, supaya tetap terbaca walaupun kuncinya lain; isinya hanya sidik. */
    public const ACUAN = 'media.txt';

    /** @var array<string,array{0:string,1:int,2:int}>|null sidik => [paket, urutan, ukuran] */
    private ?array $letak = null;

    /** @var array{0:string,1:ZipArchive}|null */
    private ?array $terbuka = null;

    public function __construct(private BackupStore $store)
    {
    }

    public function dir(): string
    {
        return $this->store->dir('media');
    }

    /** File yang diganti isinya punya ukuran atau waktu lain, jadi sidiknya juga lain. */
    public static function sidik(string $disk, string $path, int $ukuran, int $waktu, string $kunci): string
    {
        return substr(hash_hmac('sha256', "{$disk}|{$path}|{$ukuran}|{$waktu}", $kunci), 0, 40);
    }

    public function ada(string $sidik, int $ukuran): bool
    {
        return ($this->letak()[$sidik][2] ?? null) === $ukuran;
    }

    public function paket(string $sidik): ?string
    {
        return $this->letak()[$sidik][0] ?? null;
    }

    /** @return array<string,string> nama => lokasi */
    public function daftarPaket(): array
    {
        $semua = glob($this->dir() . '/media-*.zip') ?: [];

        return array_combine(array_map('basename', $semua), $semua);
    }

    public function ukuran(): int
    {
        return array_sum(array_map('filesize', $this->daftarPaket()));
    }

    /** @param  array<string,array{0:string,1:bool}>  $isi  sidik => [lokasi sementara, sudah padat] */
    public function simpan(array $isi, string $kunci): void
    {
        $nama = 'media-' . $this->store->host() . '-' . now()->format('Ymd-His') . '-' . strtolower(Str::random(8)) . '.zip';
        $bagian = $this->dir() . "/{$nama}.bagian";
        $zip = new ZipArchive();
        if ($zip->open($bagian, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Paket media tidak bisa dibuat.');
        }
        $zip->setPassword($kunci);
        $zip->setArchiveComment(BackupStore::sidik($kunci));
        foreach ($isi as $sidik => [$path, $padat]) {
            if (!$zip->addFile($path, $sidik) || !$zip->setEncryptionName($sidik, ZipArchive::EM_AES_256) || ($padat && !$zip->setCompressionName($sidik, ZipArchive::CM_STORE))) {
                throw new RuntimeException('Gagal memasukkan media ke paket.');
            }
        }
        // Detak, supaya paket besar tidak dikira macet
        $zip->registerProgressCallback(0.1, fn () => $this->store->ubahKeadaan([]));
        if (!$zip->close()) {
            throw new RuntimeException('Gagal mengemas media. Periksa sisa ruang disk.');
        }

        // Baru dipakai setelah terbukti bisa dibaca kembali
        if ($zip->open($bagian, ZipArchive::RDONLY) !== true || $zip->numFiles !== count($isi)) {
            throw new RuntimeException('Paket media tidak utuh.');
        }
        $zip->setPassword($kunci);
        $baru = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $info = $zip->statIndex($i);
            if ($info['size'] !== filesize($isi[$info['name']][0]) || !BackupStore::terbaca($zip, $i)) {
                throw new RuntimeException('Paket media rusak saat dikemas.');
            }
            $baru[$info['name']] = [$nama, $i, $info['size']];
        }
        $zip->close();
        chmod($bagian, 0600);
        rename($bagian, $this->dir() . "/{$nama}");
        $this->letak = array_merge($this->letak(), $baru);
    }

    /** @return resource */
    public function buka(string $sidik, string $kunci)
    {
        [$paket, $i] = $this->letak()[$sidik] ?? throw new RuntimeException('Media tidak ada di penyimpanan backup.');

        return $this->zip($paket, $kunci)->getStreamIndex($i) ?: throw new RuntimeException("Isi {$paket} tidak bisa dibuka.");
    }

    /** Baca sampai habis; isi yang rusak ketahuan dari tanda pengaman enkripsinya. */
    public function utuh(string $sidik, int $ukuran, string $kunci): bool
    {
        try {
            return $this->ada($sidik, $ukuran) && BackupStore::terbaca($this->zip($this->letak()[$sidik][0], $kunci), $this->letak()[$sidik][1]);
        } catch (RuntimeException) {
            return false;
        }
    }

    /** Terima paket yang diunduh dari luar. */
    public function terima(string $bagian, string $nama): void
    {
        $zip = new ZipArchive();
        if ($zip->open($bagian, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("Paket {$nama} tidak utuh.");
        }
        $zip->close();
        chmod($bagian, 0600);
        rename($bagian, $this->dir() . "/{$nama}");
        $this->letak = $this->terbuka = null;
    }

    /**
     * Hapus media yang tidak dipakai backup mana pun. Paket yang sebagian besar isinya sudah tidak dipakai dikemas ulang bila
     * kuncinya diberikan. Hanya dipanggil oleh proses yang memegang giliran.
     */
    public function bersihkan(?string $kunci = null): void
    {
        $dipakai = [];
        foreach (glob($this->store->dir('berkas') . '/*.zip') ?: [] as $path) {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                // Tidak diketahui media mana yang dibutuhkannya, jadi jangan hapus apa pun
                return;
            }
            $dipakai += array_flip(preg_split('/\n/', (string) $zip->getFromName(self::ACUAN), -1, PREG_SPLIT_NO_EMPTY));
            $zip->close();
        }
        $this->terbuka = null;
        foreach ($this->daftarPaket() as $nama => $path) {
            // Yang baru bisa berasal dari backup yang sedang dilanjutkan atau baru disalin dari server lain
            $zip = new ZipArchive();
            if (filemtime($path) > time() - 86400 || $zip->open($path, ZipArchive::RDONLY) !== true) {
                continue;
            }
            $hidup = [];
            $besar = $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $info = $zip->statIndex($i);
                $total += $info['size'];
                // Salinan ganda cukup dipertahankan di paket yang dipakai membaca
                if (isset($dipakai[$info['name']]) && $this->paket($info['name']) === $nama) {
                    $hidup[$info['name']] = $info['comp_method'] === ZipArchive::CM_STORE;
                    $besar += $info['size'];
                }
            }
            $kemas = $hidup && $kunci && $besar < $total / 2 && $zip->getArchiveComment() === BackupStore::sidik($kunci);
            $zip->close();
            if ($hidup && !$kemas) {
                continue;
            }
            if ($hidup) {
                $this->kemasUlang($hidup, $kunci);
                $this->terbuka = null;
            }
            unlink($path);
        }
        $this->letak = null;
    }

    /** @param  array<string,bool>  $hidup */
    private function kemasUlang(array $hidup, string $kunci): void
    {
        $tmp = $this->store->dir('sementara') . '/kemas';
        File::ensureDirectoryExists($tmp, 0700);
        $isi = [];
        foreach ($hidup as $sidik => $padat) {
            // Yang rusak dilepas, supaya backup berikutnya menyalinnya lagi
            if (!$this->utuh($sidik, $this->letak()[$sidik][2], $kunci)) {
                continue;
            }
            $asal = $this->buka($sidik, $kunci);
            $ke = fopen("{$tmp}/{$sidik}", 'wb');
            $tersalin = stream_copy_to_stream($asal, $ke);
            fclose($asal);
            fclose($ke);
            if ($tersalin !== $this->letak()[$sidik][2]) {
                throw new RuntimeException('Media lama tidak terbaca saat dikemas ulang.');
            }
            $isi[$sidik] = ["{$tmp}/{$sidik}", $padat];
        }
        $isi && $this->simpan($isi, $kunci);
        File::deleteDirectory($tmp);
    }

    private function zip(string $paket, string $kunci): ZipArchive
    {
        if (($this->terbuka[0] ?? null) !== $paket) {
            $zip = new ZipArchive();
            if ($zip->open($this->dir() . "/{$paket}", ZipArchive::RDONLY) !== true) {
                throw new RuntimeException("Paket {$paket} tidak bisa dibuka.");
            }
            $this->terbuka = [$paket, $zip];
        }
        $this->terbuka[1]->setPassword($kunci);

        return $this->terbuka[1];
    }

    private function letak(): array
    {
        if ($this->letak === null) {
            $this->letak = [];
            foreach ($this->daftarPaket() as $nama => $path) {
                $zip = new ZipArchive();
                if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                    continue;
                }
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $info = $zip->statIndex($i);
                    $this->letak[$info['name']] = [$nama, $i, $info['size']];
                }
                $zip->close();
            }
        }

        return $this->letak;
    }
}
