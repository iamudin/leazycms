<?php

namespace Leazycms\Web\Support;

use Composer\InstalledVersions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Versi CMS yang terpasang dan versi stabil terbaru di Packagist.
 *
 * Halaman admin hanya membaca cache. Pengambilan ke Packagist berjalan setelah respons terkirim,
 * jadi jaringan yang lambat atau mati tidak pernah menahan halaman. Hasilnya hanya nomor versi
 * untuk ditampilkan; tidak ada yang diunduh atau dipasang dari sini.
 */
class CmsVersion
{
    public const PACKAGE = 'leazycms/web';

    private const CACHE_KEY = 'cms_versi_terbaru';
    private const REFRESH_AFTER = 43200;     // 12 jam
    private const RETRY_AFTER = 3600;        // 1 jam setelah gagal
    private const MAX_BYTES = 2 * 1024 * 1024;

    private static bool $scheduled = false;

    /** Versi terpasang: catatan Composer lebih dulu, lalu file `version` untuk pemasangan tanpa Composer. */
    public static function current(): ?string
    {
        if (InstalledVersions::isInstalled(self::PACKAGE)) {
            $version = self::clean(InstalledVersions::getPrettyVersion(self::PACKAGE));
            if ($version) {
                return $version;
            }
        }
        $file = json_decode((string) @file_get_contents(__DIR__ . '/../version'), true);

        return self::clean($file['version'] ?? null);
    }

    /** Versi terbaru yang terakhir diketahui, atau null bila belum pernah berhasil diambil. */
    public static function latest(): ?string
    {
        $saved = self::saved();
        if ($saved['next'] <= time()) {
            self::refreshLater();
        }

        return $saved['version'];
    }

    /** Versi yang lebih baru daripada yang terpasang, atau null bila sudah terbaru atau tidak diketahui. */
    public static function available(): ?string
    {
        $current = self::current();
        $latest = self::latest();

        return $current && $latest && self::isNewer($latest, $current) ? $latest : null;
    }

    public static function isNewer(string $version, string $than): bool
    {
        return version_compare(ltrim($version, 'v'), ltrim($than, 'v'), '>');
    }

    /** Ambil sekarang dan simpan. Bila gagal, versi yang sudah diketahui dipertahankan. */
    public static function refresh(): ?string
    {
        $version = self::fetch(self::PACKAGE);
        Cache::forever(self::CACHE_KEY, [
            'version' => $version ?? self::saved()['version'],
            'next' => time() + ($version ? self::REFRESH_AFTER : self::RETRY_AFTER),
        ]);

        return $version;
    }

    /** Versi stabil tertinggi sebuah paket di Packagist, atau null bila gagal. */
    public static function fetch(string $package): ?string
    {
        if (!preg_match('#^[a-z0-9][a-z0-9_.-]*/[a-z0-9][a-z0-9_.-]*$#', $package)) {
            return null;
        }
        try {
            $response = Http::connectTimeout(3)->timeout(5)
                ->withUserAgent('LeazyCMS')
                ->withOptions([
                    'allow_redirects' => false,
                    'progress' => function ($total, $received) {
                        if (max($total, $received) > self::MAX_BYTES) {
                            throw new \RuntimeException('Jawaban Packagist terlalu besar.');
                        }
                    },
                ])
                ->get("https://repo.packagist.org/p2/{$package}.json");
            $list = $response->successful() ? $response->json("packages.{$package}") : null;
        } catch (\Throwable) {
            return null;
        }

        $best = null;
        foreach (is_array($list) ? $list : [] as $item) {
            $version = self::clean(is_array($item) ? ($item['version'] ?? null) : null);
            if ($version && (!$best || self::isNewer($version, $best))) {
                $best = $version;
            }
        }

        return $best;
    }

    private static function refreshLater(): void
    {
        if (self::$scheduled) {
            return;
        }
        self::$scheduled = true;
        app()->terminating(function () {
            self::$scheduled = false;
            // Kunci supaya banyak permintaan bersamaan hanya menghasilkan satu pengambilan
            if (self::saved()['next'] <= time() && Cache::add(self::CACHE_KEY . '_kunci', 1, 30)) {
                self::refresh();
            }
        });
    }

    private static function saved(): array
    {
        $saved = Cache::get(self::CACHE_KEY);

        return [
            'version' => self::clean($saved['version'] ?? null),
            'next' => (int) ($saved['next'] ?? 0),
        ];
    }

    /** Hanya nomor versi stabil (v1.2.3); dev, beta, RC, dan teks lain ditolak. */
    private static function clean(mixed $version): ?string
    {
        return is_string($version) && preg_match('/^v?(\d{1,5}(?:\.\d{1,5}){1,3})$/D', $version, $m) ? 'v' . $m[1] : null;
    }
}
