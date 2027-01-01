<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Leazycms\Web\Models\Option;

/** Animasi pembuka yang tampil saat halaman website sedang dimuat. Diatur di Pengaturan › Umum › Tampilan dan fitur. */
class Preloader
{
    /** Kunci lama jangan diganti: nilainya sudah tersimpan di website yang memakainya. */
    public const EFEK = [
        'logo_isi' => 'Logo terisi', 'pulse_logo' => 'Logo berdenyut', 'tirai' => 'Tirai terbuka', 'orbit' => 'Mengorbit', 'circular' => 'Lingkaran kemajuan', 'persen' => 'Angka persen',
        'ketik' => 'Nama diketik', 'huruf_ombak' => 'Huruf berombak', 'air' => 'Air mengisi', 'buku' => 'Buku dibuka', 'tak_hingga' => 'Garis tak berujung', 'batang' => 'Batang menari',
        'kotak' => 'Kotak bergiliran', 'cube_morph' => 'Kubus berputar', 'dual_ring' => 'Dua cincin', 'glass_card' => 'Kartu kaca', 'dots_wave' => 'Titik melompat', 'line_shimmer' => 'Garis berkilau',
        'minimal_spinner' => 'Lingkaran sederhana', 'top_bar' => 'Garis di atas layar',
    ];

    public const LATAR = ['terang' => 'Putih', 'gelap' => 'Gelap', 'warna' => 'Ikut warna animasi'];

    private const WARNA = '#2563eb';

    public function __construct(public readonly string $efek, public readonly string $warna, public readonly string $latar)
    {
    }

    /** Nilai yang tidak dikenal dianggap tanpa animasi atau kembali ke bawaan, termasuk yang datang dari alamat pratinjau. */
    public static function dari(mixed $efek, mixed $warna, mixed $latar): self
    {
        return new self(
            is_string($efek) && isset(self::EFEK[$efek]) ? $efek : '',
            is_string($warna) && preg_match('/^#[0-9a-f]{6}$/i', $warna) ? strtolower($warna) : self::WARNA,
            is_string($latar) && isset(self::LATAR[$latar]) ? $latar : 'terang',
        );
    }

    public static function tersimpan(): self
    {
        return self::dari(get_option('preload_effect'), get_option('preload_color'), get_option('preload_background'));
    }

    /** Pengaturan tersimpan, kecuali pratinjau di panel yang meminta tanpa animasi. */
    public static function halaman(Request $request): self
    {
        return $request->query('preview_preload') === 'none' ? self::dari('', null, null) : self::tersimpan();
    }

    public static function simpan(Request $request, Option $option): void
    {
        if (!$request->has('preload_effect')) {
            return;
        }
        $p = self::dari($request->input('preload_effect'), $request->input('preload_color'), $request->input('preload_background'));
        foreach (['preload_effect' => $p->efek, 'preload_color' => $p->warna, 'preload_background' => $p->latar] as $k => $v) {
            if (!config('modules.multisite_enabled') || is_main_domain() || !disallow_option_key($k)) {
                $option->updateOrCreate(['name' => $k], ['value' => $v, 'autoload' => 1]);
            }
        }
    }

    /** Warna untuk CSS: warna animasi, dasar layar, dan tulisan. */
    public function gaya(): string
    {
        $rgb = array_map('hexdec', str_split(substr($this->warna, 1), 2));
        $cerah = ($rgb[0] * 299 + $rgb[1] * 587 + $rgb[2] * 114) / 1000 > 170;
        [$animasi, $dasar, $teks] = match ($this->latar) {
            'gelap' => [$this->warna, '#0b1120', '#f8fafc'],
            'warna' => [$cerah ? '#111827' : '#ffffff', $this->warna, $cerah ? '#111827' : '#ffffff'],
            default => [$this->warna, '#ffffff', '#111827'],
        };

        return "--w:$animasi;--r:" . implode(',', array_map('hexdec', str_split(substr($animasi, 1), 2))) . ";--l:$dasar;--t:$teks";
    }

    public static function nama(): string
    {
        return mb_substr(trim((string) get_option('site_title')) ?: 'Selamat datang', 0, 32);
    }

    /** Lambang kecil untuk di tengah animasi. */
    public static function ikon(): string
    {
        if (is_file(public_path('favicon.ico'))) {
            return url('favicon.ico');
        }

        return get_option('favicon') && media(get_option('favicon'))->isExists() ? url('favicon.icon') : (string) main_domain('favicon.icon');
    }

    /** Logo website untuk animasi yang menampilkan logo utuh. */
    public function logo(): string
    {
        if (get_option('logo_source') !== 'buatan' && ($logo = LogoMaker::unggahan())) {
            return $logo;
        }

        return web_logo(dark: $this->latar === 'gelap' || $this->latar === 'warna' && str_contains($this->gaya(), '--t:#ffffff'));
    }
}
