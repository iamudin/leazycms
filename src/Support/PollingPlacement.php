<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Collection;
use Leazycms\Web\Models\PollingTopic;
use Leazycms\Web\Models\Tenant;

/** Tempat polling tampil di website, disimpan per kata kunci. Polling tanpa pilihan tetap diatur templatenya. */
class PollingPlacement
{
    public const OPSI = 'polling_tampil';

    public const TEMPAT = ['beranda' => 'Beranda', 'tulisan' => 'Di bawah tulisan', 'tautan' => 'Hanya lewat tautan'];

    /** @return array<string, string> kata kunci => tempat */
    private static function peta(?int $tenant = null): array
    {
        $peta = json_decode((string) SiteOption::baca(self::OPSI, $tenant), true);

        return array_filter(is_array($peta) ? $peta : [], fn ($t) => is_string($t) && (isset(self::TEMPAT[$t]) || $t === 'template'));
    }

    private static function tenant(PollingTopic $polling): ?int
    {
        return config('modules.multisite_enabled') && $polling->tenant_id ? (int) $polling->tenant_id : null;
    }

    public static function untuk(PollingTopic $polling): ?string
    {
        $tempat = self::peta(self::tenant($polling))[$polling->keyword] ?? null;

        return isset(self::TEMPAT[$tempat]) ? $tempat : null;
    }

    /**
     * Keterangan untuk pengunjung. Dulu kolom ini catatan pribadi, jadi isinya baru tampil
     * setelah polling disimpan lewat formulir yang menyebutkan bahwa keterangannya terlihat.
     */
    public static function keterangan(PollingTopic $polling): string
    {
        return isset(self::peta(self::tenant($polling))[$polling->keyword]) ? trim((string) $polling->description) : '';
    }

    public static function simpan(PollingTopic $polling, ?string $tempat): void
    {
        $tenant = self::tenant($polling);
        $peta = self::peta($tenant);
        $lama = $peta;
        unset($peta[$polling->keyword]);
        if (isset(self::TEMPAT[$tempat]) || $tempat === 'template') {
            $peta[$polling->keyword] = $tempat;
        }
        if ($peta != $lama) {
            SiteOption::tulis(self::OPSI, (string) json_encode((object) $peta), $tenant);
        }
    }

    /** @return Collection<int, PollingTopic> polling terbit untuk tempat itu di website yang sedang dibuka */
    public static function daftar(string $tempat): Collection
    {
        $kunci = array_map('strval', array_keys(self::peta(), $tempat, true));

        return $kunci ? PollingTopic::milikSitus()->where('status', 'publish')->whereIn('keyword', $kunci)->latest('id')->get() : collect();
    }

    /** Alamat website pemilik polling: dari website utama, polling tenant dibuka di domain tenantnya. */
    private static function situs(PollingTopic $polling): string
    {
        $tenant = self::tenant($polling);
        if ($tenant && app()->has('tenant') && (int) tenant()->id !== $tenant && ($domain = Tenant::whereKey($tenant)->value('domain'))) {
            return request()->getScheme() . '://' . $domain;
        }

        return rtrim(url('/'), '/');
    }

    public static function alamat(PollingTopic $polling): string
    {
        return self::situs($polling) . '/polling/' . $polling->keyword;
    }

    /** Tempat terbaik untuk melihat hasilnya: di beranda bila memang di sana, selain itu halamannya sendiri. */
    public static function lihat(PollingTopic $polling): string
    {
        return self::untuk($polling) === 'beranda' ? self::situs($polling) . '/#polling-' . $polling->keyword : self::alamat($polling);
    }
}
