<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Option;

/** Batas ruang media sebuah tenant. Dipakai semua jalur unggah, bukan hanya Media Manager. */
class MediaQuota
{
    /** Ukuran satu berkas bila domain utama belum mengaturnya di Setting (opsi max_upload_mb). */
    public const BAWAAN_MB = 20;

    /** Batas satu berkas selama website pendaftar baru masih ditinjau. */
    public const TINJAU_MB = 1;

    /**
     * Ukuran terbesar satu berkas, tidak pernah melebihi batas PHP di server. Tenant memakai batasnya sendiri dari
     * menu Tenants; bila tidak diisi, mengikuti batas di Setting website utama.
     */
    public static function maxBytes(): int
    {
        // Bukan get_option(): opsinya hanya boleh ditulis website utama, lihat disallow_option_key()
        $sendiri = config('modules.multisite_enabled') && app()->bound('tenant.options') && !is_main_domain() ? (int) (app('tenant.options')['max_upload_mb'] ?? 0) : 0;
        $mb = $sendiri > 0 ? $sendiri : (int) (config('modules.multisite_enabled') ? (app()->bound('default.options') ? app('default.options')['max_upload_mb'] ?? 0 : 0) : get_option('max_upload_mb'));
        $maks = (int) min(($mb > 0 ? $mb : self::BAWAAN_MB) * 1048576, UploadedFile::getMaxFilesize());

        return DemoMode::aktif() ? min($maks, DemoMode::MAKS_KB * 1024) : $maks;
    }

    /** Alasan penolakan bila satu berkas terlalu besar, atau null bila boleh. */
    public static function terlaluBesar(int $bytes): ?string
    {
        $maks = self::maxBytes();

        return $bytes > $maks ? 'Ukuran berkas ' . size_as_kb($bytes) . ', sedangkan batasnya ' . size_as_kb($maks) . ' per berkas.' : null;
    }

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
