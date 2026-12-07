<?php

namespace Leazycms\Web\Support;

/**
 * Uji coba navigasi SPA panel admin dengan Livewire `wire:navigate`.
 *
 * Aktif hanya jika Livewire terpasang dan `modules.spa_navigate` bernilai true
 * (env CMS_SPA_NAVIGATE). Jika tidak aktif, layout admin berjalan seperti biasa.
 */
class SpaNavigate
{
    public static function enabled(): bool
    {
        return (bool) config('modules.spa_navigate') && class_exists(\Livewire\Livewire::class);
    }

    /** Request yang dikirim oleh `wire:navigate` (fetch HTML halaman berikutnya). */
    public static function isNavigateRequest(): bool
    {
        return request()->hasHeader('X-Livewire-Navigate');
    }

    /**
     * Pada request navigate, ubah setiap <script> JavaScript menjadi inert
     * (type="text/cms-deferred") supaya tidak dijalankan Livewire saat body
     * ditukar. Runner CmsSpa lalu menjalankannya berurutan, menunggu script
     * eksternal selesai dimuat, dan melewati library yang sudah pernah dimuat.
     *
     * Pada load halaman penuh, HTML dikembalikan apa adanya.
     */
    public static function deferScripts(?string $html): string
    {
        $html = (string) $html;

        if ($html === '' || ! static::enabled() || ! static::isNavigateRequest()) {
            return $html;
        }

        // Cocokkan elemen <script> utuh (sampai </script> pertama, sama seperti
        // parser HTML) supaya teks "<script" di dalam string JS tidak tersentuh.
        return preg_replace_callback('#<script(?=[\s>])([^>]*)>(.*?)</script\s*>#is', function ($m) {
            $attrs = $m[1];
            $type = null;

            if (preg_match('#\btype\s*=\s*(["\']?)([^"\'\s>]+)\1#i', $attrs, $t)) {
                $type = strtolower($t[2]);

                if (! in_array($type, ['text/javascript', 'application/javascript', 'module'], true)) {
                    return $m[0]; // JSON, template, dll. biarkan.
                }

                $attrs = preg_replace('#\btype\s*=\s*(["\']?)[^"\'\s>]+\1#i', '', $attrs, 1);
            }

            $typeAttr = $type ? ' data-cms-type="' . $type . '"' : '';

            return '<script type="text/cms-deferred"' . $typeAttr . $attrs . '>' . $m[2] . '</script>';
        }, $html) ?? $html;
    }

    /** Pesan flash sesi untuk ditampilkan oleh CmsSpa setelah halaman siap. */
    public static function flashes(): array
    {
        $out = [];

        foreach (['success', 'warning', 'danger'] as $type) {
            if (session()->has($type)) {
                $out[] = ['type' => $type, 'message' => (string) session($type)];
            }
        }

        return $out;
    }

    /** Versi aset berbasis waktu modifikasi file agar URL stabil antar navigasi. */
    public static function assetVersion(string $relativePath): string
    {
        $file = public_path($relativePath);

        return is_file($file) ? (string) filemtime($file) : '1';
    }
}
