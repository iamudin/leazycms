<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Models\User;

/** Modul konten yang boleh dibuka seorang pengguna di panel admin. */
class PanelModules
{
    public static function untuk(User $user): Collection
    {
        $modul = collect(get_module())->where('name', '!=', 'media');
        if (config('modules.multisite_enabled') && app()->has('tenant')) {
            $larangan = tenant()->modules ?? [];
            $larangan = is_string($larangan) ? json_decode($larangan, true) : $larangan;
            $modul = $modul->whereNotIn('name', is_array($larangan) ? $larangan : []);
        }
        if (!$user->isAdmin()) {
            $modul = $modul->whereIn('name', $user->get_modules->pluck('module')->all())->where('public', true);
        }

        return $modul->sortBy('position')->values();
    }

    public static function bisaTambah(User $user): Collection
    {
        return self::untuk($user)->filter(fn ($m) => in_array('create', (array) $m->route)
            && Route::has($m->name . '.create') && self::berhak($user, $m->name, 'create'))->values();
    }

    /** hasRole() dengan $noredirect mengembalikan true bila TIDAK berhak. */
    public static function berhak(User $user, string $modul, string $aksi): bool
    {
        return $user->isAdmin() || !$user->hasRole($modul, $aksi, true);
    }
}
