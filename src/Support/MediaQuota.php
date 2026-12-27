<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Option;

/** Batas ruang media sebuah tenant. Dipakai semua jalur unggah, bukan hanya Media Manager. */
class MediaQuota
{
    /** Pemakaian tiap disk penyimpanan, untuk pengelola website utama. Nama bucket dan kunci tidak ikut. */
    public static function disks($files): array
    {
        $rows = $files->toBase()->selectRaw("COALESCE(disk, '') as nama, COUNT(*) as jumlah, SUM(file_size + 0) as ukuran")
            ->groupByRaw("COALESCE(disk, '')")->get();
        $utama = config('filesystems.default');
        $total = (float) $rows->sum('ukuran');

        return $rows->sortByDesc('ukuran')->map(function ($r) use ($utama, $total) {
            $nama = $r->nama ?: $utama;
            $lokal = config("filesystems.disks.{$nama}.driver") === 'local';
            $sisa = $lokal && function_exists('disk_free_space') ? @disk_free_space((string) config("filesystems.disks.{$nama}.root")) : false;

            return [
                'name' => $nama,
                'label' => self::diskLabel($nama),
                'local' => $lokal,
                'default' => $nama === $utama,
                'files' => (int) $r->jumlah,
                'size' => size_as_kb((int) $r->ukuran),
                'percent' => $total > 0 ? round($r->ukuran / $total * 100, 1) : 0,
                'free' => $sisa ? size_as_kb((int) $sisa) : null,
            ];
        })->values()->all();
    }

    public static function diskLabel(?string $disk): string
    {
        $disk = $disk ?: config('filesystems.default');

        return match (config("filesystems.disks.{$disk}.driver")) {
            'local' => 'Server',
            's3' => 'Cloud',
            default => ucfirst($disk),
        };
    }

    /** Alasan penolakan bila berkas sebesar $bytes tidak muat, atau null bila boleh. */
    public static function reject(int $bytes): ?string
    {
        if (!config('modules.multisite_enabled') || is_main_domain() || !app()->has('tenant') || !($tenant = tenant())) {
            return null;
        }
        $limit = (int) ($tenant->disk_space ?? 0) * 1024 * 1024;
        if ($limit <= 0) {
            return null;
        }
        $parked = Cache::rememberForever("tenant:{$tenant->id}:parked_domain", fn() => Option::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)->where('name', 'parked_domain')->value('value') ?: '');
        $hosts = array_values(array_unique(array_filter([$tenant->domain, $parked, $tenant->getAttribute('matched_parked_domain'), request()->getHost()])));
        $sisa = $limit - (int) File::whereIn('host', $hosts)->sum('file_size');
        if ($bytes <= $sisa) {
            return null;
        }

        return 'Ruang penyimpanan tidak cukup. Sisa ' . size_as_kb(max(0, $sisa)) . ' dari ' . $tenant->disk_space . ' MB. Hapus berkas lama terlebih dahulu.';
    }
}
