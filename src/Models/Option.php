<?php
namespace Leazycms\Web\Models;
use Illuminate\Support\Facades\Cache;
use Leazycms\Web\Models\BaseModel;


class Option extends BaseModel
{

    public $timestamps = false;
    protected $fillable = ['name','value','autoload'];

    private const DOMAIN_PLUGIN = 'domain-plugin';

    protected static function booted()
    {
        $lupakan = fn ($opsi) => str_ends_with((string) $opsi->name, '-domain') && self::lupakanDomainPlugin();
        static::saved(function ($opsi) use ($lupakan) {
            $lupakan($opsi);
        });
        static::deleted(function ($opsi) use ($lupakan) {
            $lupakan($opsi);
        });
    }

    /**
     * Domain khusus milik plugin di semua situs. Ditanyakan di tiap halaman, jadi diingat semenit; perubahan lewat model
     * langsung berlaku.
     *
     * @return array<int, string>
     */
    public static function domainPlugin(): array
    {
        $isi = Cache::get(self::DOMAIN_PLUGIN);
        if (!is_array($isi)) {
            $isi = self::withoutGlobalScope('tenant')->where('name', 'like', '%-domain')->whereNotNull('value')->where('value', '!=', '')
                ->pluck('value')->map(fn ($v) => strtolower(trim((string) $v)))->unique()->values()->all();
            Cache::put(self::DOMAIN_PLUGIN, $isi, 60);
        }

        return $isi;
    }

    public static function lupakanDomainPlugin(): void
    {
        Cache::forget(self::DOMAIN_PLUGIN);
    }

}
