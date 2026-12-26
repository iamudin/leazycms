<?php
namespace Leazycms\Web\Models;

use Illuminate\Support\Facades\Schema;
use Leazycms\Web\Models\BaseModel;



class PollingTopic extends BaseModel
{
   
    protected $fillable = ['title','description','duration','status','keyword'];

    public function options()
    {
        return $this->hasMany(PollingOption::class)->orderBy('sort')->orderBy('id');
    }

    /** Hanya milik website yang sedang dibuka; website utama biasanya melihat milik semua tenant. */
    public function scopeMilikSitus($query)
    {
        return $query->when(config('modules.multisite_enabled') && app()->has('tenant'), fn($q) => $q
            ->where(fn($q) => $q->where('polling_topics.tenant_id', tenant()->id)->when(is_main_domain(), fn($q) => $q->orWhereNull('polling_topics.tenant_id'))));
    }

    /** Apakah kata kunci sudah dipakai. Sebagian database masih mengunci kata kunci untuk semua website. */
    public static function kunciDipakai(string $kunci): bool
    {
        return static::milikSitus()->where('keyword', $kunci)->exists()
            || (Schema::hasIndex('polling_topics', 'polling_topics_keyword_unique') && static::withoutGlobalScopes()->where('keyword', $kunci)->exists());
    }

    /** Pilihan beserta jumlah suara dan waktu suara terakhirnya. */
    public function scopeDenganHasil($query)
    {
        return $query->with(['options' => fn($q) => $q->withCount('responses')->withMax('responses', 'created_at')]);
    }
}
