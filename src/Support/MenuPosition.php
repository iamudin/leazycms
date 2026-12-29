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
    /** Bentuk baku nama posisi, sama untuk menu dan banner. */
    public const POLA = '/^(?=.{1,60}$)[a-z0-9]+(-[a-z0-9]+)*$/D';

    private const NAMA = ['header' => 'Header (menu atas)', 'footer' => 'Footer (menu bawah)', 'menu-atas' => 'Menu paling atas', 'top-nav' => 'Menu paling atas'];

    /** "Menu Samping", "menu_samping", dan "menu-samping" adalah posisi yang sama: menu-samping. */
    public static function kunci(?string $nama): string
    {
        return str((string) $nama)->slug()->toString() ?: strtolower(trim((string) $nama));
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

    /**
     * Posisi yang tidak ada di template: dibuat sendiri lewat "Posisi lain", atau berasal dari nama menu ini.
     *
     * @param array<int,string> $diTemplate
     * @return array<string,array{tersimpan:bool,pemakai:array<int,string>}>
     */
    public static function buatan(Post $menu, array $diTemplate): array
    {
        $dariNama = $menu->category_id && $menu->category ? '' : self::kunci($menu->slug);
        $hasil = self::kumpulan($menu)->orderBy('name')->pluck('name')->map(self::kunci(...))->filter()->unique()
            ->reject(fn ($p) => in_array($p, $diTemplate, true))
            ->mapWithKeys(fn ($p) => [$p => ['tersimpan' => $p !== $dariNama, 'pemakai' => []]])->all();
        if ($dariNama !== '' && !in_array($dariNama, $diTemplate, true)) {
            $hasil[$dariNama] ??= ['tersimpan' => false, 'pemakai' => []];
        }
        foreach (self::lainnya($menu)->get() as $m) {
            if (isset($hasil[$p = self::milik($m)])) {
                $hasil[$p]['pemakai'][] = (string) ($m->title ?: 'Tanpa nama');
            }
        }

        return $hasil;
    }

    /** Menu lain di situs yang sama, termasuk yang disembunyikan. */
    public static function lainnya(Post $menu)
    {
        return Post::query()->whereType('menu')->where('id', '!=', $menu->id)
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $menu->tenant_id))
            ->with('category:id,name')->select(['id', 'title', 'slug', 'category_id', 'user_id']);
    }

    /** Kategori menu milik situs pemilik menu ini. */
    private static function kumpulan(Post $menu)
    {
        return Category::query()->whereType('menu')->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $menu->tenant_id));
    }

    /** Mengganti nama posisi. Menu lain yang memakainya ikut pindah. */
    public static function gantiNama(Post $menu, string $lama, string $baru): void
    {
        $isi = ['name' => $baru, 'slug' => str($baru)->slug()->toString(), 'url' => 'menu/category/' . str($baru)->slug()];
        $berubah = self::kumpulan($menu)->get()->filter(fn ($k) => self::kunci($k->name) === $lama)->each(fn ($k) => $k->forceFill($isi)->save())->count();
        // Posisi yang berasal dari nama menunya belum punya kategori
        if (!$berubah || self::milik($menu->load('category')) === $lama) {
            Post::query()->whereKey($menu->id)->update(['category_id' => self::kategori($baru, (string) $menu->slug, $menu)]);
        }
    }

    /** Menu yang tadinya di posisi ini kembali memakai posisi dari namanya sendiri. */
    public static function hapus(Post $menu, string $posisi): void
    {
        $kategori = self::kumpulan($menu)->get()->filter(fn ($k) => self::kunci($k->name) === $posisi);
        Post::withTrashed()->whereType('menu')->whereIn('category_id', $kategori->modelKeys())->update(['category_id' => null]);
        $kategori->each->delete();
    }

    /** Nomor kategori untuk menaruh menu di posisi ini; null bila sudah sama dengan slug-nya. */
    public static function kategori(string $posisi, string $slug, Post $menu): ?int
    {
        if ($posisi === self::kunci($slug)) {
            return null;
        }
        $tenant = config('modules.multisite_enabled') ? $menu->tenant_id : null;
        if ($ada = self::kumpulan($menu)->orderBy('id')->get(['id', 'name'])->first(fn ($k) => self::kunci($k->name) === $posisi)) {
            return (int) $ada->id;
        }
        $baru = (new Category())->forceFill(['type' => 'menu', 'name' => $posisi, 'slug' => str($posisi)->slug()->toString(), 'url' => 'menu/category/' . str($posisi)->slug(), 'status' => 'publish'] + ($tenant ? ['tenant_id' => $tenant] : []));
        $baru->save();

        return $baru->id;
    }
}
