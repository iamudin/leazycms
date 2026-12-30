<?php

namespace Leazycms\Web\Support;

use Leazycms\Web\Models\PollingTopic;
use Leazycms\Web\Models\Post;

/**
 * Komentar dan polling yang dipasang CMS di halaman template, tanpa mengubah berkas templatenya: di bawah isi tulisan,
 * atau sebelum footer bila tempat itu tidak ditemukan. Yang sudah ditampilkan sendiri oleh template tidak dipasang lagi.
 */
class PageExtras
{
    public const PENANDA = '<!--cms:bawah-tulisan-->';

    /** Dipanggil setelah tulisan boleh dilihat (PIN sudah benar). */
    public static function siapkan(Post $post, ?object $modul): void
    {
        // Template yang memeriksa allow_comment ikut pilihan di halaman Komentar. Dianggap nilai asli supaya tidak tersimpan.
        $post->setAttribute('allow_comment', PublicComments::terbuka($post, $modul) ? 'Y' : 'N');
        $post->syncOriginalAttribute('allow_comment');
        config(['modules.tulisan_dibuka' => ['post' => $post, 'komentar' => PublicComments::otomatis($post, $modul), 'polling' => PublicComments::modulTulisan($modul)]]);
    }

    /** Tandai akhir isi tulisan yang sedang dibuka, di luar pembungkusnya supaya gaya isi tulisan tidak ikut terbawa. */
    public static function tandai(Post $post, mixed $isi): mixed
    {
        $buka = config('modules.tulisan_dibuka');

        return is_string($isi) && $isi !== '' && $buka && $buka['post']->is($post) ? PlatformAds::tandai($isi) . self::PENANDA : $isi;
    }

    public static function pollingTampil(string $kunci): void
    {
        config(['modules.polling_terpasang' => array_merge((array) config('modules.polling_terpasang'), [$kunci])]);
    }

    public static function sisipkan(string $html): string
    {
        $blok = str_contains($html, 'error-code') ? '' : rescue(fn () => self::blok($html), '');
        if ($blok !== '') {
            $di = strpos($html, self::PENANDA);
            // Di dalam kolom tulisan lebarnya ikut kolom itu; di luar, isinya diberi lebar dan jarak tepi sendiri
            $blok = view('cms::layouts.interaksi.gaya')->render() . ($di !== false ? str_replace('class="cms-ikut ', 'class="cms-ikut cms-ikut--dalam ', $blok) : $blok);
            $html = substr_replace($html, $blok, $di !== false ? $di : self::sebelumFooter($html), 0);
        }

        return str_replace(self::PENANDA, '', $html);
    }

    private static function blok(string $html): string
    {
        $buka = config('modules.tulisan_dibuka');
        $blok = '';
        if (request()->is('/')) {
            $blok .= self::polling('beranda');
        }
        if ($buka) {
            $blok .= $buka['polling'] ? self::polling('tulisan') : '';
            $blok .= $buka['komentar'] && !PublicComments::formulirTemplate($html) ? PublicComments::tampilkan($buka['post']) : '';
        }

        return $blok;
    }

    private static function polling(string $tempat): string
    {
        $sudah = (array) config('modules.polling_terpasang');
        $isi = PollingPlacement::daftar($tempat)->reject(fn (PollingTopic $p) => in_array($p->keyword, $sudah, true))
            ->map(fn (PollingTopic $p) => ['kunci' => $p->keyword, 'judul' => $p->title, 'isi' => (string) polling_form($p->keyword)])
            ->filter(fn ($p) => trim($p['isi']) !== '');

        return $isi->isEmpty() ? '' : view('cms::layouts.interaksi.polling', ['polling' => $isi])->render();
    }

    public static function sebelumFooter(string $html): int
    {
        foreach (['<footer', '</main>', '</body>'] as $cari) {
            // Kutipan di dalam tulisan juga memakai <footer>, jadi yang dipakai yang terakhir
            if (($di = strripos($html, $cari)) !== false) {
                return $di;
            }
        }

        return strlen($html);
    }
}
