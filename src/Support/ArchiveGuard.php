<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\File;
use ZipArchive;

/** Pemeriksaan ZIP template dan plugin sebelum isinya diekstrak atau dibuka untuk umum. */
class ArchiveGuard
{
    private const MAX_FILES = 20000;
    private const MAX_BYTES = 500 * 1024 * 1024;

    /** Alasan ZIP ditolak, atau null bila aman diekstrak. */
    public static function problem(ZipArchive $zip): ?string
    {
        if ($zip->numFiles > self::MAX_FILES) {
            return 'ZIP berisi terlalu banyak file.';
        }
        $bytes = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = $zip->statIndex($i);
            $name = str_replace('\\', '/', (string) ($entry['name'] ?? ''));
            if ($name === '' || $name[0] === '/' || preg_match('#^[A-Za-z]:|\0|(^|/)\.\.(/|$)#', $name)) {
                return 'ZIP berisi lokasi file yang tidak aman.';
            }
            if ($zip->getExternalAttributesIndex($i, $system, $attributes) && $system === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000) {
                return 'ZIP berisi tautan (symlink) yang tidak diizinkan.';
            }
            $bytes += (int) ($entry['size'] ?? 0);
            if ($bytes > self::MAX_BYTES) {
                return 'Isi ZIP terlalu besar, maksimal 500 MB setelah diekstrak.';
            }
        }

        return null;
    }

    /** Nama folder template atau plugin: satu nama biasa, tanpa pemisah folder. */
    public static function isSafeName(mixed $name): bool
    {
        return is_string($name) && preg_match('/^[A-Za-z0-9][A-Za-z0-9 ._-]*$/D', $name) === 1 && !str_contains($name, '..');
    }

    /**
     * File yang bisa dijalankan atau mengubah pengaturan server bila berada di folder publik.
     * "nama.php.jpg" ikut dilarang karena sebagian server Apache tetap menjalankannya.
     */
    public static function isForbiddenAsset(string $filename): bool
    {
        return preg_match('/^(\.htaccess|\.htpasswd|\.user\.ini|web\.config)$|\.(php\d*|phtml|pht|phps|phar)(\.|$)|\.(cgi|fcgi|pl|asp|aspx|jsp|shtml|zip|rar)$/i', $filename) === 1;
    }

    /** Hapus file terlarang di dalam folder aset; mengembalikan daftar lokasinya. */
    public static function cleanAssets(string $directory): array
    {
        $removed = [];
        if (File::isDirectory($directory)) {
            foreach (File::allFiles($directory, true) as $file) {
                if (self::isForbiddenAsset($file->getFilename())) {
                    File::delete($file->getPathname());
                    $removed[] = $file->getPathname();
                }
            }
        }

        return $removed;
    }
}
