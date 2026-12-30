<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Leazycms\Web\Models\Option;
use Leazycms\Web\Models\Tenant;

/** Opsi milik satu website, dibaca dan ditulis langsung supaya perubahannya terlihat di permintaan yang sama. */
class SiteOption
{
    public static function baca(string $nama, ?int $tenant = null): ?string
    {
        if (!config('modules.multisite_enabled')) {
            $nilai = config('modules.option.' . $nama);
        } elseif ($tenant && (!app()->has('tenant') || (int) tenant()->id !== $tenant)) {
            $nilai = DB::table('options')->where('tenant_id', $tenant)->where('name', $nama)->value('value');
        } else {
            $nilai = app()->bound('tenant.options') ? (app('tenant.options')[$nama] ?? null) : null;
        }

        return is_scalar($nilai) && (string) $nilai !== '' ? (string) $nilai : null;
    }

    public static function tulis(string $nama, string $nilai, ?int $tenant = null): void
    {
        if (!config('modules.multisite_enabled')) {
            Option::updateOrCreate(['name' => $nama], ['value' => $nilai]);
            config(['modules.option.' . $nama => $nilai]);

            return;
        }
        $tenant ??= (int) tenant()->id;
        DB::table('options')->updateOrInsert(['tenant_id' => $tenant, 'name' => $nama], ['value' => $nilai, 'autoload' => 1]);
        $domain = Tenant::whereKey($tenant)->value('domain');
        Cache::forget("tenant:{$domain}:options");
        if (app()->has('tenant') && (int) tenant()->id === $tenant) {
            // Diperbarui, bukan dibuang: daftar opsi bisa berasal dari boot, dan setelah dibuang tidak dimuat lagi di permintaan ini
            app()->instance('tenant.options', [$nama => $nilai] + (app()->bound('tenant.options') ? (array) app('tenant.options') : []));
        }
    }
}
