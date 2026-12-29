<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\DB;
use Leazycms\Web\Models\Category;
use Leazycms\Web\Models\Post;
use Symfony\Component\Finder\Finder;

/**
 * Posisi menu adalah nama yang dipanggil template lewat get_menu('nama'). Nama itu sama dengan slug menunya,
 * atau nama kategori bila posisinya berbeda dari slug. Kategorinya diurus di sini, tanpa halaman tersendiri.
 */
class MenuPosition
{
    /** Yang boleh dipakai sebagai nama posisi. */
    public const POLA = '/^[a-z0-9][a-z0-9 _-]{0,59}$/';

    private const NAMA = ['header' => 'Header (menu atas)', 'footer' => 'Footer (menu bawah)', 'menu-atas' => 'Menu paling atas', 'top-nav' => 'Menu paling atas'];

    public static function kunci(?string $nama): string
    {
        return strtolower(trim((string) $nama));
    }

    /** Sama dengan recache_menu(): nama kategori, atau slug bila tanpa kategori. */
    public static function milik(Post $menu): string
    {
        return self::kunci($menu->category?->name ?: $menu->slug);
    }

    public static function label(string $posisi): string
    {
        return self::NAMA[$posisi] ?? (string) str($posisi)->replace(['-', '_'], ' ')->ucfirst();
    }

    public static function milikSitusIni(?int $tenant): bool
    {
        return !config('modules.multisite_enabled') || !$tenant || $tenant === (int) tenant()?->id;
    }

    /** Folder template yang dipakai situs ini, atau situs lain bila dibuka dari website utama. */
    public static function folder(?int $tenant): ?string
    {
        $template = self::milikSitusIni($tenant) ? template() : DB::table('options')->where(['tenant_id' => $tenant, 'name' => 'template'])->value('value');
        $folder = $template && !str_contains($template, '..') ? resource_path('views/template/' . $template) : null;

        return $folder && is_dir($folder) ? $folder : null;
    }

    /** Posisi yang dipanggil template situs pemilik menu. @return array<int,string> */
    public static function template(?int $tenant = null): array
    {
        $folder = self::folder($tenant);
        $hasil = self::milikSitusIni($tenant) ? array_map(self::kunci(...), array_filter((array) config('modules.default_category.menu', []), 'is_string')) : [];
        if ($folder) {
            foreach (Finder::create()->files()->in($folder)->name('*.php')->sortByName() as $berkas) {
                preg_match_all('/\bget_menu\(\s*([\'"])([\w -]+)\1/', $berkas->getContents(), $cocok);
                array_push($hasil, ...array_map(self::kunci(...), $cocok[2]));
            }
        }
        $hasil = array_values(array_unique($hasil));
        usort($hasil, fn ($a, $b) => [$a !== 'header', $a !== 'footer', $a] <=> [$b !== 'header', $b !== 'footer', $b]);

        return $hasil;
    }

    /** Menu lain yang sedang tampil, menurut posisinya. @return array<string,string> */
    public static function terisi(Post $menu): array
    {
        return Post::query()->whereType('menu')->whereStatus('publish')->where('id', '!=', $menu->id)
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $menu->tenant_id))
            ->with('category:id,name')->get(['id', 'title', 'slug', 'category_id'])
            ->mapWithKeys(fn ($m) => [self::milik($m) => (string) $m->title])->all();
    }

    /** Nomor kategori untuk menaruh menu di posisi ini; null bila sudah sama dengan slug-nya. */
    public static function kategori(string $posisi, string $slug, Post $menu): ?int
    {
        if ($posisi === self::kunci($slug)) {
            return null;
        }
        $tenant = config('modules.multisite_enabled') ? $menu->tenant_id : null;
        $ada = Category::whereType('menu')->when($tenant, fn ($q) => $q->where('tenant_id', $tenant))->whereRaw('LOWER(name) = ?', [$posisi])->value('id');
        if ($ada) {
            return (int) $ada;
        }
        $baru = (new Category())->forceFill(['type' => 'menu', 'name' => $posisi, 'slug' => str($posisi)->slug()->toString(), 'url' => 'menu/category/' . str($posisi)->slug(), 'status' => 'publish'] + ($tenant ? ['tenant_id' => $tenant] : []));
        $baru->save();

        return $baru->id;
    }
}
