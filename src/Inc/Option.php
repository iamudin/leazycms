<?php
if (!function_exists('tenant')) {
    function tenant($default = null)
    {
        return app()->bound('tenant') ? app('tenant') : $default;
    }
}
if (!function_exists('default_menu')) {
    function default_menu()
    {
        return ['berita','menu','banner','page'];
    }
}
if (!function_exists('per_halaman_modul')) {
    /**
     * Jumlah konten per halaman yang khusus untuk satu modul: pilihan admin, lalu bawaan template (web.post_perpage).
     * Tanpa nama, dipakai modul yang sedang dibuka pengunjung. null berarti modul itu mengikuti Setting.
     */
    function per_halaman_modul(?string $modul = null): ?int
    {
        if ($modul === null) {
            if (!function_exists('get_post_type') || app()->runningInConsole() && !app()->runningUnitTests() || request()->segment(1) === admin_path()) {
                return null;
            }
            $modul = get_post_type();
        }
        if (!is_string($modul) || $modul === '' || !($m = get_module($modul))) {
            return null;
        }
        $n = (int) (get_option('post_perpage_' . $modul) ?: ($m->web->post_perpage ?? 0));

        return $n > 0 ? $n : null;
    }
}
if (!function_exists('per_halaman')) {
    /** Jumlah konten per halaman sebuah modul; bila tidak diatur sendiri, memakai angka umum di Setting. */
    function per_halaman(?string $modul = null): int
    {
        return per_halaman_modul($modul) ?? ((int) get_option('post_perpage:umum') ?: 10);
    }
}
if (!function_exists('get_option')) {
    function get_option($key, $default = null)
    {
        static $options = null;

        // Di halaman sebuah modul, template yang membaca post_perpage otomatis mendapat angka modul itu
        if ($key === 'post_perpage' && ($khusus = per_halaman_modul())) {
            return $khusus;
        }
        if ($key === 'post_perpage:umum') {
            $key = 'post_perpage';
        }
        // Setting › Umum › Logo: template yang membaca 'logo' ikut memakai logo buatan. 'logo:unggah' selalu gambar yang diunggah.
        if ($key === 'logo:unggah') {
            $key = 'logo';
        } elseif ($key === 'logo' && get_option('logo_source') === 'buatan') {
            return web_logo();
        }

        // 1. Ambil dari database / runtime config
        if (!config('modules.multisite_enabled')) {
            $val = config('modules.option.' . $key);
            if ($val !== null && $val !== '') {
                if (is_string($val) && (str_starts_with(trim($val), '[') || str_starts_with(trim($val), '{'))) {
                    $decoded = json_decode($val, true);
                    if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                        return $decoded;
                    }
                }
                return $val;
            }
        } else {
            if ($options === null && app()->bound('tenant.options') && app()->bound('default.options')) {
                $options = array_merge(app('default.options'), app('tenant.options'));
            }
            if ($options !== null && isset($options[$key]) && $options[$key] !== '') {
                $val = $options[$key];
                if (is_string($val) && (str_starts_with(trim($val), '[') || str_starts_with(trim($val), '{'))) {
                    $decoded = json_decode($val, true);
                    if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                        return $decoded;
                    }
                }
                return $val;
            }
        }

        if ($default !== null) {
            return $default;
        }

        // 2. Fallback otomatis ke default yang didefinisikan di add_option()
        $allGroups = config('modules.config.option', []);
        $targetSlug = function_exists('_us') ? _us($key) : strtolower(trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $key), '_'));
        foreach ($allGroups as $group) {
            if (is_array($group)) {
                foreach ($group as $item) {
                    if (is_array($item)) {
                        $itemLabel = isset($item[0]) ? $item[0] : array_key_first($item);
                        $itemSlug = function_exists('_us') ? _us($itemLabel) : strtolower(trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $itemLabel), '_'));
                        if ($itemSlug === $targetSlug) {
                            if (isset($item[1])) {
                                $itemType = is_array($item[1]) ? ($item[1]['type'] ?? null) : (is_object($item[1]) ? ($item[1]->type ?? null) : $item[1]);
                                if (is_array($item[1]) && array_key_exists('default', $item[1])) {
                                    $def = $item[1]['default'];
                                    if ($itemType === 'toggle') {
                                        return (in_array(strtolower(trim((string)$def)), ['true', '1', 'on', 'yes'], true) || $def === true) ? '1' : '0';
                                    }
                                    return $def;
                                } elseif (is_object($item[1]) && isset($item[1]->default)) {
                                    $def = $item[1]->default;
                                    if ($itemType === 'toggle') {
                                        return (in_array(strtolower(trim((string)$def)), ['true', '1', 'on', 'yes'], true) || $def === true) ? '1' : '0';
                                    }
                                    return $def;
                                } elseif (isset($item[2]) && (is_string($item[2]) || is_numeric($item[2]) || is_bool($item[2]))) {
                                    $def = $item[2];
                                    if ($itemType === 'toggle') {
                                        return (in_array(strtolower(trim((string)$def)), ['true', '1', 'on', 'yes'], true) || $def === true) ? '1' : '0';
                                    }
                                    return (string)$def;
                                }

                                if ($itemType === 'toggle') {
                                    return '0';
                                }
                            }
                        }
                    }
                }
            }
        }

        return $default;
    }
}

if (!function_exists('disallow_option_key')) {
    /**
     * Daftarkan atau cek key opsi sensitif yang dilarang didaftarkan, dimodifikasi, atau diekspos oleh tenant jika multisite aktif.
     *
     * Cara Penggunaan di template/modules.blade.php:
     * disallow_option_key([
     *     'selected_package',
     *     'payment_status',
     *     'limit_publish',
     *     'disk_space',
     *     ...
     * ]);
     *
     * @param array|string|null $keys Array key untuk mendaftarkan, string key untuk mengecek, atau null untuk mengambil semua.
     * @return array|bool
     */
    function disallow_option_key($keys = null)
    {
        static $cachedKeys = null;

        // Default internal core disallowed keys
        $coreDisallowed = [
            'tenant_id',
            'database_version',
            'admin_path',
            'site_maintenance',
            'app_env',
            'app_debug',
            'allow_manage_user',
            'can_edit_template',
            'can_upload_template',
            'allow_edit_modules',
            'allow_park_domain',
            'parked_domain',
            'parked_domain_status',
            'parked_domain_verified_at',
            'parked_domain_token',
            'allow_backup',
            'allow_api',
            'allow_ip',
            'api_kunci',
            'api_modul',
            'api_pakai',
            'max_image_width',
            'max_upload_mb',
            'bebas_iklan',
            'master_ads',
            'master_ad_paragraph',
            'master_ad_kartu',
            'izin_adsense',
            'adsense',
            'adsense_tenant',
            'theme_categories',
            'adsense_wajib',
            'izin_sewa_banner',
            'izin_login',
            'reg_ip_address',
            'reg_lokasi_ip',
            'reg_lokasi_gps',
            'sewa_banner',
            'master_tenant_notice',
            'allow_multi_login',
            'akun_demo',
            'demo_menit',
            'demo_tautan'
        ];

        // 1. Jika parameter adalah ARRAY: Daftarkan/tambahkan key secara dinamis
        if (is_array($keys)) {
            $current = config('modules.disallow_option_keys', []);
            $formatted = array_map(function ($k) {
                return function_exists('_us') ? _us($k) : strtolower(trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $k), '_'));
            }, $keys);

            $merged = array_values(array_unique(array_merge($current, $formatted)));
            config(['modules.disallow_option_keys' => $merged]);
            $cachedKeys = array_values(array_unique(array_merge($coreDisallowed, $merged)));
            return $cachedKeys;
        }

        // Ambil list lengkap key yang terdaftar
        if ($cachedKeys === null) {
            $dynamic = config('modules.disallow_option_keys', []);
            $cachedKeys = array_values(array_unique(array_merge($coreDisallowed, $dynamic)));
        }

        // 2. Jika parameter NULL: Kembalikan seluruh list array key terlarang
        if ($keys === null) {
            return $cachedKeys;
        }

        // 3. Jika parameter adalah STRING: Cek apakah key tersebut termasuk yang dilarang
        $slugKey = function_exists('_us') ? _us($keys) : strtolower(trim(preg_replace('/[^A-Za-z0-9_]+/', '_', $keys), '_'));
        return in_array($slugKey, $cachedKeys, true);
    }
}

if (!function_exists('disallow_modules')) {
    /**
     * Dapatkan daftar modul yang dinonaktifkan atau cek apakah modul dilarang (disallow) pada multisite.
     *
     * @param string|array|null $module Nama modul untuk dicek, array untuk mendaftarkan modul terlarang, atau null untuk mengambil semua list.
     * @return array|bool
     */
    function disallow_modules($module = null)
    {
        $disallowed = [];

        if (config('modules.multisite_enabled')) {
            $tenant = app()->bound('tenant') ? app('tenant') : (function_exists('tenant') ? tenant() : null);
            $tenantModules = $tenant ? ($tenant->modules ?? []) : [];

            if (is_string($tenantModules)) {
                $tenantModules = json_decode($tenantModules, true) ?? [];
            }
            if (is_array($tenantModules)) {
                $disallowed = array_merge($disallowed, $tenantModules);
            }

            $configDisallowed = config('modules.disallow_modules', []);
            if (is_string($configDisallowed)) {
                $configDisallowed = json_decode($configDisallowed, true) ?? [];
            }
            if (is_array($configDisallowed)) {
                $disallowed = array_merge($disallowed, $configDisallowed);
            }
        }

        // Jika parameter array: daftarkan/tambahkan modul yang dilarang secara dinamis
        if (is_array($module)) {
            $currentConfig = config('modules.disallow_modules', []);
            if (is_string($currentConfig)) {
                $currentConfig = json_decode($currentConfig, true) ?? [];
            }
            $merged = array_values(array_unique(array_merge((array) $currentConfig, $module)));
            config(['modules.disallow_modules' => $merged]);
            return array_values(array_unique(array_merge($disallowed, $merged)));
        }

        $disallowed = array_values(array_unique(array_filter($disallowed)));

        // Jika parameter null: kembalikan seluruh array modul yang dilarang
        if ($module === null) {
            return $disallowed;
        }

        // Jika parameter string: cek apakah modul tersebut dilarang
        $targetModule = strtolower(trim((string) $module));
        $normalizedDisallowed = array_map(fn($m) => strtolower(trim((string) $m)), $disallowed);

        return in_array($targetModule, $normalizedDisallowed, true);
    }
}

