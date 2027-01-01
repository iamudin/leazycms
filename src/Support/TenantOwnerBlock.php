<?php

namespace Leazycms\Web\Support;

use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Models\User;

/**
 * Blokir akun admin sebuah tenant. Websitenya tetap tampil dan akun stafnya tidak berubah; staf diblokir di menu Pengguna.
 *
 * Yang menentukan adalah users.status, karena semua pintu masuk memeriksanya. Alasannya disimpan sebagai pengaturan
 * milik website utama supaya tidak terbaca tenant dan tidak ikut terbawa di backup tenant.
 */
class TenantOwnerBlock
{
    private const AWALAN = 'blokir_admin_';

    private static function utama(): int
    {
        return ContentGuard::tenantUtama() ?: 1;
    }

    private static function admin(Tenant $tenant): Builder
    {
        return User::withoutGlobalScope('tenant')->where('level', 'admin')
            ->where(fn ($q) => $q->where('tenant_id', $tenant->id)->orWhere(fn ($q) => $q->whereNull('tenant_id')->where('host', $tenant->domain)));
    }

    /**
     * @param  iterable<Tenant>  $tenants
     * @return array<int, array{alasan: ?string, sejak: ?string}> hanya tenant yang akun adminnya sedang diblokir
     */
    public static function daftar(iterable $tenants): array
    {
        $tenants = collect($tenants)->keyBy('id');
        if ($tenants->isEmpty()) {
            return [];
        }
        $nomor = User::withoutGlobalScope('tenant')->where('level', 'admin')->where('status', 'blocked')
            ->where(fn ($q) => $q->whereIn('tenant_id', $tenants->keys())->orWhere(fn ($q) => $q->whereNull('tenant_id')->whereIn('host', $tenants->pluck('domain'))))
            ->get(['id', 'tenant_id', 'host'])
            ->map(fn ($u) => (int) ($u->tenant_id ?: $tenants->firstWhere('domain', $u->host)?->id))->unique();
        $catatan = DB::table('options')->where('tenant_id', self::utama())->whereIn('name', $nomor->map(fn ($id) => self::AWALAN . $id))->pluck('value', 'name');

        return $nomor->mapWithKeys(function ($id) use ($catatan) {
            $isi = json_decode((string) $catatan->get(self::AWALAN . $id), true);

            return [$id => ['alasan' => $isi['alasan'] ?? null, 'sejak' => $isi['sejak'] ?? null]];
        })->all();
    }

    public static function untuk(Tenant $tenant): ?array
    {
        return self::daftar([$tenant])[$tenant->id] ?? null;
    }

    /** @return string kalimat hasilnya */
    public static function atur(Tenant $tenant, bool $blokir, ?string $alasan = null): string
    {
        if ((int) $tenant->id === self::utama() || self::admin($tenant)->whereKey(auth()->id())->exists()) {
            throw new DomainException('Akun admin website utama tidak bisa diblokir.');
        }

        DB::transaction(function () use ($tenant, $blokir, $alasan) {
            $akun = self::admin($tenant)->lockForUpdate()->get();
            if ($akun->isEmpty()) {
                throw new DomainException('Website ini belum punya akun admin.');
            }
            $sasaran = $akun->filter(fn ($u) => ($u->status === 'blocked') !== $blokir);
            if ($sasaran->isEmpty()) {
                throw new DomainException('Keadaannya sudah berubah. Muat ulang halaman ini.');
            }
            foreach ($sasaran as $user) {
                // "Ingat saya" dan sesi yang terbuka ikut tidak berlaku, dan tidak hidup lagi setelah blokirnya dibuka
                $user->forceFill($blokir ? ['status' => 'blocked', 'active_session' => null, 'remember_token' => Str::random(60)] : ['status' => 'active'])->save();
            }
            if ($blokir) {
                DB::table('one_time_tokens')->whereIn('user_id', $akun->modelKeys())->delete();
                DB::table('options')->updateOrInsert(['tenant_id' => self::utama(), 'name' => self::AWALAN . $tenant->id],
                    ['value' => json_encode(['alasan' => trim(strip_tags((string) $alasan)) ?: null, 'sejak' => now()->toIso8601String()], JSON_UNESCAPED_UNICODE), 'autoload' => 0]);
            } else {
                self::lupakan((int) $tenant->id);
            }
        });

        return 'Akun admin ' . $tenant->name . ($blokir ? ' diblokir.' : ' bisa masuk lagi.');
    }

    public static function lupakan(int $id): void
    {
        DB::table('options')->where('tenant_id', self::utama())->where('name', self::AWALAN . $id)->delete();
    }
}
