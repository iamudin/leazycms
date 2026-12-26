<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Leazycms\Web\Models\User;

/**
 * Daftar nama role. Disimpan di opsi `roles`; pada multisite daftar platform (tenant_id kosong) dipakai semua tenant yang
 * belum membuat daftarnya sendiri. Role "operator" selalu ada.
 */
class RoleList
{
    /** Nama yang punya arti khusus di CMS. */
    public const TERLARANG = ['admin', 'user'];

    /** @return array<int,string> */
    public static function untuk(?int $tenant = null): array
    {
        $isi = null;
        if (config('modules.multisite_enabled')) {
            $isi = $tenant && $tenant !== 1 ? DB::table('options')->where(['name' => 'roles', 'tenant_id' => $tenant])->value('value') : null;
            $isi = $isi ?: DB::table('options')->where('name', 'roles')->whereNull('tenant_id')->value('value');
        } else {
            $isi = DB::table('options')->where('name', 'roles')->value('value');
        }

        return self::urai($isi);
    }

    /** Semua nama role di seluruh platform, untuk daftar pengguna di website utama. */
    public static function semua(): array
    {
        return self::urai(DB::table('options')->where('name', 'roles')->pluck('value')->implode(','));
    }

    /** Nomor tenant yang daftarnya dikelola dari halaman ini. */
    public static function kini(): ?int
    {
        return config('modules.multisite_enabled') && app()->has('tenant') ? (int) tenant()->id : null;
    }

    public static function simpan(array $nama): void
    {
        $id = self::kini();
        $kunci = ['name' => 'roles'];
        if (config('modules.multisite_enabled')) {
            $kunci['tenant_id'] = is_main_domain() ? null : $id;
        }
        DB::table('options')->updateOrInsert($kunci, ['value' => implode(',', self::urai(implode(',', $nama))), 'autoload' => 1]);
        if ($id) {
            Cache::forget('tenant:' . tenant()->domain . ':options');
            is_main_domain() && Cache::forget('tenant:master:' . parse_url(config('app.url'), PHP_URL_HOST) . ':options');
        }
    }

    /** Tenant yang ikut memakai daftar ini harus dihitung juga saat sebuah role mau dihapus. */
    public static function pemakai(string $nama)
    {
        $kueri = User::where('level', $nama);
        if (self::kini() && is_main_domain()) {
            $kueri->where(fn ($q) => $q->whereNull('tenant_id')->orWhereNotIn('tenant_id', self::punyaDaftarSendiri()));
        }

        return $kueri;
    }

    public static function punyaDaftarSendiri(): array
    {
        return DB::table('options')->where('name', 'roles')->whereNotNull('tenant_id')->where('tenant_id', '<>', 1)->where('value', '<>', '')->pluck('tenant_id')->all();
    }

    private static function urai(?string $isi): array
    {
        return collect(explode(',', (string) $isi))->map(fn ($r) => trim($r))->push('operator')->filter()->reject(fn ($r) => in_array(strtolower($r), self::TERLARANG, true))->unique()->values()->all();
    }
}
