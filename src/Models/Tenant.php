<?php
namespace Leazycms\Web\Models;
use Illuminate\Database\Eloquent\Model;
use Leazycms\FLC\Traits\Fileable;

class Tenant extends Model
{
    use Fileable;

   protected $casts = [
        'modules' => 'array',
        'plugins' => 'array',
   ];
    protected $fillable = ['name', 'domain', 'status','theme','modules','plugins','custom_theme', 'disk_space'];
    function themeSelected(){
        return $this->belongsTo(Theme::class,'theme','path');
    }
    function admin(){
        return $this->hasOne(User::class,'id','tenant_id');
    }
    public function options()
    {
        return $this->hasMany(Option::class, 'tenant_id')->withoutGlobalScope('tenant');
    }
    public function posts()
    {
        return $this->hasMany(Post::class, 'tenant_id');
    }

    /**
     * Parked domain tenant yang aktif (status verified, atau tanpa status untuk data lama).
     * Memakai cache yang sama dengan IdentifyTenant; cache dibersihkan saat parked domain diubah.
     */
    public static function parkedDomainOf($tenantId): ?string
    {
        if (empty($tenantId)) {
            return null;
        }

        $domain = \Illuminate\Support\Facades\Cache::rememberForever(
            "tenant:{$tenantId}:parked_domain",
            function () use ($tenantId) {
                $status = Option::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where('name', 'parked_domain_status')
                    ->value('value');

                if ($status !== 'verified' && !is_null($status)) {
                    return '';
                }

                return Option::withoutGlobalScope('tenant')
                    ->where('tenant_id', $tenantId)
                    ->where('name', 'parked_domain')
                    ->value('value') ?: '';
            }
        );

        return $domain ?: null;
    }

    /**
     * Domain publik aktif tenant: parked domain jika ada, selain itu domain tenant.
     * Disimpan per request agar pemanggilan berulang (mis. $post->link di foreach) tidak
     * membaca cache berkali-kali.
     */
    public static function activeDomainOf($tenantId): ?string
    {
        if (empty($tenantId)) {
            return null;
        }

        static $resolved = [];
        if (array_key_exists($tenantId, $resolved)) {
            return $resolved[$tenantId];
        }

        $domain = self::parkedDomainOf($tenantId);

        if (!$domain) {
            $current = app()->has('tenant') && function_exists('tenant') ? tenant() : null;
            if ($current && $current->id == $tenantId) {
                $domain = $current->domain;
            } else {
                $domain = \Illuminate\Support\Facades\Cache::rememberForever("tenant_domain_{$tenantId}", function () use ($tenantId) {
                    return self::whereKey($tenantId)->value('domain') ?: '';
                }) ?: null;
            }
        }

        return $resolved[$tenantId] = $domain ?: null;
    }

    /**
     * Hentikan sementara website tenant selama datanya dipulihkan. Ditandai di cache yang memang dibaca setiap permintaan,
     * dan berakhir sendiri bila prosesnya mati.
     */
    public static function jeda(array $hosts, bool $aktif = true): void
    {
        \Leazycms\Web\Support\PageCache::segarkan();
        foreach ($hosts as $host) {
            \Illuminate\Support\Facades\Cache::forget("tenant:{$host}");
            if ($aktif && ($tenant = self::resolveByHost($host))) {
                \Illuminate\Support\Facades\Cache::put("tenant:{$host}", ['sedang_dipulihkan' => true] + $tenant->getAttributes(), 1800);
            }
        }
    }

    public static function resolveByHost(?string $host): ?self
    {
        if (empty($host)) {
            return null;
        }

        $tenantData = \Illuminate\Support\Facades\Cache::rememberForever(
            "tenant:{$host}",
            function () use ($host) {
                $t = self::whereDomain($host)->whereIn('status', ['active', 'suspended', 'maintenance'])->first();
                if ($t) {
                    return $t->getRawOriginal();
                }

                if (class_exists(Option::class)) {
                    // 1. Cek apakah host adalah parked_domain milik tenant
                    $parkedOption = Option::withoutGlobalScope('tenant')
                        ->where('name', 'parked_domain')
                        ->where('value', $host)
                        ->whereNotNull('tenant_id')
                        ->first();

                    if ($parkedOption) {
                        $status = Option::withoutGlobalScope('tenant')
                            ->where('tenant_id', $parkedOption->tenant_id)
                            ->where('name', 'parked_domain_status')
                            ->value('value');

                        if ($status === 'verified' || is_null($status)) {
                            $t = self::where('id', $parkedOption->tenant_id)
                                ->whereIn('status', ['active', 'suspended', 'maintenance'])
                                ->first();
                            if ($t) {
                                $data = $t->getRawOriginal();
                                $data['is_parked_domain'] = true;
                                $data['matched_parked_domain'] = $host;
                                return $data;
                            }
                        }
                    }

                    // 2. Fallback: Cek custom domain plugin
                    $option = Option::withoutGlobalScope('tenant')
                        ->where('value', $host)
                        ->where('name', 'like', '%-domain')
                        ->whereNotNull('tenant_id')
                        ->first();

                    if ($option) {
                        $t = self::where('id', $option->tenant_id)
                            ->whereIn('status', ['active', 'suspended', 'maintenance'])
                            ->first();
                        if ($t) {
                            $data = $t->getRawOriginal();
                            $data['is_plugin_custom_domain'] = true;
                            return $data;
                        }
                    }
                }

                return null;
            }
        );

        if (!$tenantData) {
            return null;
        }

        if (isset($tenantData['modules']) && is_array($tenantData['modules'])) {
            $tenantData['modules'] = json_encode($tenantData['modules']);
        }
        if (isset($tenantData['plugins']) && is_array($tenantData['plugins'])) {
            $tenantData['plugins'] = json_encode($tenantData['plugins']);
        }

        $tenant = new self();
        $tenant->setRawAttributes($tenantData, true);
        $tenant->exists = true;

        return $tenant;
    }
}
