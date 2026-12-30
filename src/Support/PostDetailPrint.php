<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\View;
use Leazycms\Web\Models\Post;

/** Isi cetakan satu data: bagian yang bisa dipilih, tampilan milik template, dan naskah yang aman dicetak. */
class PostDetailPrint
{
    private const TAG = ['p', 'div', 'br', 'hr', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'blockquote', 'pre', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'figure', 'figcaption'];

    private const BUANG = ['script', 'style', 'noscript', 'template', 'object', 'embed', 'svg', 'math', 'form', 'button', 'input', 'select', 'textarea', 'head', 'title', 'canvas', 'audio'];

    /** @return array<string, string> kunci dan nama bagian yang dimiliki modul ini */
    public static function bagian(object $modul): array
    {
        $form = $modul->form;

        return array_filter([
            'gambar' => !empty($form->thumbnail) ? 'Gambar' : null,
            'naskah' => !empty($form->editor) ? 'Isi tulisan' : null,
            'isian' => !empty($form->custom_field) ? 'Isian data' : null,
            'berulang' => !empty($form->looping_data) ? (is_string($form->looping_name ?? null) && $form->looping_name !== '' ? $form->looping_name : 'Data tambahan') : null,
            'keterangan' => 'Tanggal, kategori, dan status',
        ]);
    }

    /** Nama tampilan cetak buatan template ({modul}.print.blade.php atau print_layout), atau null bila memakai bawaan. */
    public static function tampilanSendiri(object $modul): ?string
    {
        $dasar = 'template.' . template() . '.';
        $folder = resource_path('views/template/' . template() . '/');
        $atur = $modul->datatable->print_layout ?? $modul->form->print_layout ?? null;
        $nama = is_string($atur) && !str_contains($atur, '..') ? [trim($atur, '/.')] : [];
        foreach ([...$nama, $modul->name . '.print', $modul->name . '-print'] as $n) {
            foreach (array_unique([$n, str_replace('.', '/', $n), str_replace('/', '.', $n)]) as $berkas) {
                if ($n !== '' && is_file($folder . $berkas . '.blade.php')) {
                    return $folder . $berkas . '.blade.php';
                }
            }
            if ($n !== '' && View::exists($dasar . str_replace('/', '.', $n))) {
                return View::getFinder()->find($dasar . str_replace('/', '.', $n));
            }
        }

        return null;
    }

    /**
     * Naskah dari editor, disusun ulang dari tag dan atribut yang diizinkan saja. Isinya bisa berasal dari formulir publik,
     * dan gaya tempelan (lebar tetap, latar, huruf) merusak cetakan.
     */
    public static function naskah(Post $post): string
    {
        $html = (string) utf8_clean((string) $post->content);
        if (trim(strip_tags($html, '<img><iframe>')) === '') {
            return '';
        }
        $dok = new \DOMDocument();
        $lama = libxml_use_internal_errors(true);
        $dok->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);
        $badan = $dok->getElementsByTagName('body')->item(0);
        $asal = config('modules.multisite_enabled') && $post->tenant_domain ? 'https://' . $post->tenant_domain : '';

        return $badan ? trim(self::susun($badan, is_main_domain() ? $asal : '')) : '';
    }

    private static function susun(\DOMNode $induk, string $asal): string
    {
        $hasil = '';
        foreach ($induk->childNodes as $n) {
            if ($n instanceof \DOMText) {
                $hasil .= e($n->nodeValue);
                continue;
            }
            if (!$n instanceof \DOMElement || in_array($tag = strtolower($n->nodeName), self::BUANG, true)) {
                continue;
            }
            if ($tag === 'img') {
                $hasil .= self::gambar($n, $asal);
                continue;
            }
            if (in_array($tag, ['iframe', 'video'], true)) {
                $url = $n->getAttribute('src');
                $url = str_starts_with($url, '//') ? 'https:' . $url : $url;
                $hasil .= preg_match('~^https?://\S+$~iD', $url) ? '<p class="video">Video: ' . e($url) . '</p>' : '';
                continue;
            }
            $isi = self::susun($n, $asal);
            if (preg_match('/^h[1-6]$/', $tag)) {
                $tag = $tag <= 'h2' ? 'h3' : 'h4';
            } elseif (!in_array($tag, self::TAG, true)) {
                $hasil .= $isi;
                continue;
            }
            if (in_array($tag, ['br', 'hr'], true)) {
                $hasil .= "<$tag>";
                continue;
            }
            $atribut = preg_match('/text-align\s*:\s*(center|right|justify)/i', $n->getAttribute('style'), $m) ? ' style="text-align:' . strtolower($m[1]) . '"' : '';
            foreach (in_array($tag, ['td', 'th'], true) ? ['colspan', 'rowspan'] : [] as $a) {
                $atribut .= ($v = min(50, (int) $n->getAttribute($a))) > 1 ? " $a=\"$v\"" : '';
            }
            $hasil .= "<$tag$atribut>$isi</$tag>";
        }

        return $hasil;
    }

    private static function gambar(\DOMElement $n, string $asal): string
    {
        $url = trim($n->getAttribute('data-src') ?: $n->getAttribute('src'));
        if (!preg_match('~^(https?://|/)[^\s"\'<>\\\\]+$~iD', $url) && !preg_match('~^data:image/(png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$~iD', $url)) {
            return '';
        }

        return '<img src="' . e(str_starts_with($url, '/media/') ? $asal . $url : $url) . '" class="no-lazy" alt="' . e($n->getAttribute('alt')) . '">';
    }
}
