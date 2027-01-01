<?php

namespace Leazycms\Web\Support;

/**
 * Pohon berkas untuk editor template (admin > Tampilan > Edit Template).
 *
 * Setiap simpul berisi:
 * - type 'dir'  : name, path, children
 * - type 'file' : name, path, edit (nilai parameter ?edit=), icon, deletable,
 *                 serta badge / title / missing bila diperlukan
 */
class TemplateFiles
{
    /** Folder/berkas yang mengandung kata ini tidak ditampilkan. */
    private const HIDDEN = ['assets', 'dummy'];

    /** Hanya berkas teks; berkas lain (gambar, zip) rusak bila disimpan lewat editor. */
    private const EDITABLE = ['php', 'html', 'css', 'js', 'txt', 'md'];

    /** Berkas inti template yang tidak boleh dihapus dari editor. */
    private const PROTECTED = ['/modules.blade.php', '/home.blade.php', '/header.blade.php', '/footer.blade.php'];

    /** Kode template dijalankan server, jadi tenant harus diizinkan dengan jelas. Izin yang kosong berarti tidak. */
    public static function bolehMengedit(): bool
    {
        return is_main_domain() || get_option('can_edit_template') === 'Y';
    }

    public static function bolehModules(): bool
    {
        return is_main_domain() || static::tenantCanEditModules();
    }

    /**
     * Alamat berkas atau folder di dalam $akar, diawali garis miring, atau null bila keluar dari situ.
     * Folder paling atas ditulis sebagai string kosong. Tautan (symlink) yang menuju ke luar juga ditolak.
     */
    public static function jalur(string $akar, mixed $jalur, bool $berkas): ?string
    {
        if (!is_string($jalur) || preg_match('/[\x00-\x1f\\\\]/', $jalur)) {
            return null;
        }
        $bagian = array_values(array_filter(explode('/', $jalur), fn ($b) => $b !== ''));
        foreach ($bagian as $b) {
            if (str_starts_with($b, '.')) {
                return null;
            }
        }
        if ($berkas && (!$bagian || !in_array(strtolower(pathinfo(end($bagian), PATHINFO_EXTENSION)), [...self::EDITABLE, 'json'], true))) {
            return null;
        }
        $hasil = $bagian ? '/' . implode('/', $bagian) : '';

        // Berkasnya mungkin belum ada, jadi yang diperiksa folder terdekat yang sudah ada
        $dasar = realpath($akar);
        $ada = $akar . $hasil;
        while (!file_exists($ada) && !is_link($ada) && strlen($ada) > strlen($akar)) {
            $ada = dirname($ada);
        }
        $nyata = realpath($ada);

        return $dasar && $nyata && ($nyata === $dasar || str_starts_with($nyata, $dasar . '/')) ? $hasil : null;
    }

    /** @return array<int, array{key: string, title: string, writable: bool, nodes: array}> */
    public static function sections(): array
    {
        $sections = [
            [
                'key' => 'template',
                'title' => (string) template(),
                'writable' => true,
                'nodes' => static::templateNodes(),
            ],
            [
                'key' => 'public',
                'title' => 'CSS & JS tambahan',
                'writable' => false,
                'nodes' => [static::file('/styles.css'), static::file('/scripts.js')],
            ],
        ];

        $controllers = config('modules.custom_controllers') ?: [];

        if ($controllers) {
            $sections[] = [
                'key' => 'controllers',
                'title' => 'Controller',
                'writable' => false,
                'nodes' => array_map(fn ($name) => static::file($name, [
                    'missing' => !file_exists(app_path('Http/Controllers/' . $name)),
                ]), array_values($controllers)),
            ];
        }

        return $sections;
    }

    private static function templateNodes(): array
    {
        $nodes = static::scan(resource_path('views/template/' . template()));

        // Domain utama multisite: modules milik template dan modules global selalu bisa dibuka,
        // walau berkasnya belum ada (dibuat saat dibuka).
        if (config('modules.multisite_enabled') && is_main_domain()) {
            $nodes = array_values(array_filter($nodes, fn ($node) => $node['path'] !== '/modules.blade.php'));
            $nodes[] = static::file('/modules.blade.php', [
                'badge' => 'Template',
                'title' => 'views/template/' . template() . '/modules.blade.php',
            ]);
            $nodes[] = static::file('/modules.blade.php', [
                'edit' => '/global:modules.blade.php',
                'badge' => 'Global',
                'title' => 'views/template/modules.blade.php, berlaku untuk semua template',
            ]);
        }

        return $nodes;
    }

    /** Isi satu folder: folder lebih dulu, lalu berkas, masing-masing menurut abjad. */
    private static function scan(string $directory, string $parent = ''): array
    {
        $folders = [];
        $files = [];
        $names = is_dir($directory) ? scandir($directory) : [];
        natcasesort($names);

        foreach ($names as $name) {
            $path = $parent . '/' . $name;

            if (static::isHidden($name, $path)) {
                continue;
            }

            if (is_dir($directory . '/' . $name)) {
                $folders[] = [
                    'type' => 'dir',
                    'name' => $name,
                    'path' => $path,
                    'children' => static::scan($directory . '/' . $name, $path),
                ];
            } elseif (in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EDITABLE, true)) {
                $files[] = static::file($path, ['deletable' => !in_array($path, self::PROTECTED, true)]);
            }
        }

        return array_merge($folders, $files);
    }

    private static function isHidden(string $name, string $path): bool
    {
        if (str_starts_with($name, '.') || str($name)->contains(self::HIDDEN)) {
            return true;
        }

        // Situs tenant hanya melihat modules bila diizinkan
        return !is_main_domain() && str_contains($path, 'modules') && !static::tenantCanEditModules();
    }

    private static function tenantCanEditModules(): bool
    {
        return config('modules.multisite_enabled')
            && in_array(get_option('allow_edit_modules'), ['1', 1, 'true', true, 'Y', 'y'], true);
    }

    private static function file(string $path, array $extra = []): array
    {
        $name = basename($path);

        return $extra + [
            'type' => 'file',
            'name' => $name,
            'path' => $path,
            'edit' => $path,
            'icon' => static::icon($name),
            'deletable' => false,
            'badge' => null,
            'title' => ltrim($path, '/'),
            'missing' => false,
        ];
    }

    private static function icon(string $name): string
    {
        if (str_ends_with($name, '.blade.php')) {
            return 'blade';
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return in_array($extension, ['php', 'css', 'js', 'html'], true) ? $extension : 'text';
    }
}
