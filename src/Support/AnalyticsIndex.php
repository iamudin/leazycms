<?php

namespace Leazycms\Web\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indeks tabel statistik harian. Semua kolom yang dihitung ada di dalam indeks laporan, jadi database tidak
 * perlu membuka baris tabelnya satu per satu. Indeks lama yang sudah terwakili dihapus: yang `key` bahkan
 * membuat MySQL membaca seluruh riwayat.
 */
class AnalyticsIndex
{
    private const TABEL = 'analytics_daily';
    private const LAPORAN = 'analytics_daily_laporan_index';
    private const TENANT = 'analytics_daily_tenant_domain_index';

    /** Aman dijalankan berulang, termasuk setelah multisite diaktifkan. */
    public static function pasang(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }
        $multi = Schema::hasColumn(self::TABEL, 'tenant_id');
        self::buat(self::LAPORAN, array_merge(['domain', 'type', 'date', 'key', 'count'], $multi ? ['tenant_id'] : []));
        if ($multi) {
            self::buat(self::TENANT, ['tenant_id', 'domain']);
        }
        foreach (array_merge([['domain', 'type', 'date'], ['key']], $multi ? [['tenant_id']] : []) as $kolom) {
            self::hapus($kolom);
        }
    }

    public static function lepas(): void
    {
        if (!Schema::hasTable(self::TABEL)) {
            return;
        }
        $multi = Schema::hasColumn(self::TABEL, 'tenant_id');
        foreach (array_merge([['domain', 'type', 'date'], ['key']], $multi ? [['tenant_id']] : []) as $kolom) {
            if (!Schema::hasIndex(self::TABEL, $kolom)) {
                Schema::table(self::TABEL, fn (Blueprint $t) => $t->index($kolom));
            }
        }
        foreach ([self::LAPORAN, self::TENANT] as $nama) {
            if (Schema::hasIndex(self::TABEL, $nama)) {
                Schema::table(self::TABEL, fn (Blueprint $t) => $t->dropIndex($nama));
            }
        }
    }

    private static function buat(string $nama, array $kolom): void
    {
        if (Schema::hasIndex(self::TABEL, $kolom)) {
            return;
        }
        // Susunannya berbeda bila multisite baru diaktifkan belakangan
        if (Schema::hasIndex(self::TABEL, $nama)) {
            Schema::table(self::TABEL, fn (Blueprint $t) => $t->dropIndex($nama));
        }
        Schema::table(self::TABEL, fn (Blueprint $t) => $t->index($kolom, $nama));
    }

    private static function hapus(array $kolom): void
    {
        foreach (Schema::getIndexes(self::TABEL) as $i) {
            if ($i['columns'] === $kolom && !$i['unique'] && !$i['primary']) {
                Schema::table(self::TABEL, fn (Blueprint $t) => $t->dropIndex($i['name']));
            }
        }
    }
}
