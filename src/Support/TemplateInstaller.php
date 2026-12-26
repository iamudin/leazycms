<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/** Folder template di server: gambar pratinjau, unduh dari GitHub, dan pencadangan. Pesan galatnya aman ditampilkan. */
class TemplateInstaller
{
    public static function path(string $folder): string
    {
        return resource_path('views/template/' . $folder);
    }

    /** Folder yang dikelola lewat Git atau berupa tautan tidak pernah ditimpa atau dipindahkan. */
    public static function isManual(string $folder): bool
    {
        return file_exists(self::path($folder) . '/.git') || is_link(self::path($folder));
    }

    /** Berkas preview.png, preview.jpg, atau preview.webp di folder template, bila benar-benar gambar. */
    public static function image(string $folder): ?string
    {
        if (!ArchiveGuard::isSafeName($folder)) {
            return null;
        }
        foreach (['webp', 'png', 'jpg', 'jpeg'] as $ext) {
            $berkas = self::path($folder) . '/preview.' . $ext;
            if (is_file($berkas) && !is_link($berkas) && in_array(@getimagesize($berkas)[2] ?? null, [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
                return $berkas;
            }
        }

        return null;
    }

    /**
     * Unduh cabang main atau master, lalu pasang. Folder lama baru dipindahkan ke cadangan setelah unduhan
     * lengkap dan lolos pemeriksaan, jadi website yang memakainya tidak rusak bila unduhannya gagal.
     */
    public static function install(string $folder, string $repo): void
    {
        if (!ArchiveGuard::isSafeName($folder)) {
            throw new RuntimeException('Nama folder tidak valid.');
        }
        if (self::isManual($folder)) {
            throw new RuntimeException('Folder ini dikelola lewat Git di server, jadi tidak ditimpa dari sini.');
        }
        $kerja = storage_path('app/tmp/tema-' . Str::random(12));
        $siap = resource_path('views/template/.pasang-' . Str::random(12));
        File::ensureDirectoryExists($kerja);
        try {
            $zip = $kerja . '/tema.zip';
            $alamat = preg_replace('/\.git$/', '', rtrim($repo, '/')) . '/archive/refs/heads/';
            $berhasil = false;
            foreach (['main', 'master'] as $cabang) {
                try {
                    $berhasil = Http::timeout(120)->connectTimeout(10)->sink($zip)->get($alamat . $cabang . '.zip')->successful();
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    throw new RuntimeException('Tidak bisa terhubung ke alamat Git. Coba lagi nanti.');
                }
                if ($berhasil) {
                    break;
                }
            }
            if (!$berhasil) {
                throw new RuntimeException('Repository tidak bisa diunduh. Pastikan alamatnya benar, terbuka untuk umum, dan punya cabang main atau master.');
            }

            $arsip = new ZipArchive();
            if ($arsip->open($zip) !== true) {
                throw new RuntimeException('Berkas yang diunduh bukan ZIP yang bisa dibuka.');
            }
            try {
                if ($masalah = ArchiveGuard::problem($arsip)) {
                    throw new RuntimeException($masalah);
                }
                if (!$arsip->extractTo($kerja . '/isi')) {
                    throw new RuntimeException('ZIP gagal dibuka di server. Periksa sisa ruang penyimpanan.');
                }
            } finally {
                $arsip->close();
            }
            $sumber = File::directories($kerja . '/isi')[0] ?? null;
            if (!$sumber || !is_file($sumber . '/home.blade.php')) {
                throw new RuntimeException('Repository ini bukan template: berkas home.blade.php tidak ada.');
            }
            ArchiveGuard::cleanAssets($sumber . '/assets');

            // Disalin dulu ke disk yang sama, supaya penggantian foldernya tinggal ganti nama
            File::ensureDirectoryExists(dirname($siap));
            if (!File::copyDirectory($sumber, $siap)) {
                throw new RuntimeException('Berkas tidak bisa disalin. Periksa izin folder dan sisa ruang penyimpanan.');
            }
            $cadangan = File::isDirectory(self::path($folder)) ? self::archive($folder) : null;
            if (!@rename($siap, self::path($folder))) {
                if ($cadangan) {
                    File::moveDirectory($cadangan, self::path($folder));
                }
                throw new RuntimeException('Folder template tidak bisa diganti. Versi lama tetap dipakai.');
            }
        } finally {
            File::deleteDirectory($kerja);
            File::deleteDirectory($siap);
        }
        if (File::isDirectory(self::path($folder) . '/assets')) {
            Artisan::call('cms:link-asset', ['slug' => $folder, '--force' => true]);
        }
    }

    /** Pindahkan folder template ke cadangan di server; mengembalikan lokasinya. */
    public static function archive(string $folder): string
    {
        $tujuan = storage_path('app/backups/template/' . $folder . '/' . now()->format('Ymd_His') . '-' . Str::lower(Str::random(4)));
        File::ensureDirectoryExists(dirname($tujuan));
        if (!File::moveDirectory(self::path($folder), $tujuan)) {
            throw new RuntimeException('Folder template tidak bisa dipindahkan. Periksa izin foldernya.');
        }

        return $tujuan;
    }
}
