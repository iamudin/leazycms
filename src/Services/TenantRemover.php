<?php

namespace Leazycms\Web\Services;

use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Support\Backup\BackupStore;
use Throwable;

/**
 * Menghapus tenant beserta kontennya. Kecuali admin memilih tanpa backup, hanya berjalan bila backup tenantnya baru saja
 * selesai, sehingga salah hapus masih bisa dikembalikan. Riwayat pembayaran, statistik, dan data plugin tidak disentuh.
 */
class TenantRemover
{
    /** Umur backup paling lama, dalam menit, yang masih dianggap mewakili keadaan sekarang. */
    private const UMUR_BACKUP = 15;

    public function __construct(private BackupStore $store)
    {
    }

    /** @return string pesan untuk admin */
    public function hapus(Tenant $tenant, bool $tanpaBackup = false): string
    {
        $backup = $tanpaBackup ? null : $this->backupBaru($tenant->domain) ?? throw new DomainException('Tenant belum dihapus karena belum ada backup terbarunya. Coba hapus lagi.');
        $id = $tenant->id;
        $parkir = DB::table('options')->where('tenant_id', $id)->where('name', 'parked_domain')->value('value');
        $hosts = array_values(array_filter([$tenant->domain, $parkir]));

        // Data dulu: bila ditolak basis data, semuanya batal dan medianya belum tersentuh
        $akun = DB::transaction(function () use ($tenant, $id) {
            $sisa = $this->hapusData($id);
            $tenant->delete();

            return $sisa;
        });
        foreach ($hosts as $host) {
            Cache::forget("tenant:{$host}");
            Cache::forget("tenant:{$host}:options");
        }
        \Leazycms\Web\Support\TenantReview::lupakan($id);
        \Leazycms\Web\Support\TenantOwnerBlock::lupakan($id);
        foreach (["tenant:{$id}:options", "tenant:{$id}:parked_domain", "tenant_domain_{$id}"] as $kunci) {
            Cache::forget($kunci);
        }
        $berkas = $this->hapusMedia($hosts, $backup['luput'] ?? []);

        return ($backup ? 'Tenant dihapus. Backupnya ada di menu Backup bila perlu dikembalikan.' : 'Tenant dihapus tanpa backup.')
            . ($akun ? " {$akun} akun dipertahankan karena masih dipakai data lain." : '')
            . ($berkas ? " {$berkas} file belum dihapus karena " . ($backup ? 'tidak ada di backup atau ' : '') . 'penyimpanannya bermasalah.' : '');
    }

    private function backupBaru(string $domain): ?array
    {
        foreach ($this->store->daftar() as $b) {
            if ($b['domain'] === strtolower($domain) && $b['jenis'] === 'hapus' && $b['waktu']->gt(now()->subMinutes(self::UMUR_BACKUP))) {
                return $b;
            }
        }

        return null;
    }

    /** @return int jumlah akun yang dipertahankan */
    private function hapusData(int $id): int
    {
        $milik = fn (string $tabel) => DB::table($tabel)->select('id')->where('tenant_id', $id);

        DB::table('comments')->where(function ($q) use ($id, $milik) {
            $q->where(fn ($q) => $q->whereNull('tenant_id')->where('commentable_type', (new Post())->getMorphClass())->whereIn('commentable_id', $milik('posts')))->orWhere('tenant_id', $id);
        })->delete();
        DB::table('post_tag')->whereIn('post_id', $milik('posts'))->delete();
        DB::table('posts')->where('tenant_id', $id)->delete();
        if (\Leazycms\Web\Support\DemoMode::siap()) {
            DB::table(\Leazycms\Web\Support\DemoMode::TABEL)->where('tenant_id', $id)->delete();
        }
        if (\Leazycms\Web\Support\BannerOrders::siap()) {
            $pesanan = DB::table(\Leazycms\Web\Support\BannerOrders::TABEL)->where('tenant_id', $id);
            (clone $pesanan)->get(['gambar', 'bukti', 'disk'])->each(fn ($o) => \Leazycms\Web\Support\BannerOrders::buangBerkas($o));
            $pesanan->delete();
        }
        DB::table('polling_responses')->whereIn('polling_option_id', DB::table('polling_options')->select('id')->whereIn('polling_topic_id', $milik('polling_topics')))->delete();
        DB::table('polling_options')->whereIn('polling_topic_id', $milik('polling_topics'))->delete();
        foreach (['polling_topics', 'categories', 'roles', 'options'] as $tabel) {
            DB::table($tabel)->where('tenant_id', $id)->delete();
        }
        $this->hapusBilaBebas('tags', $id);
        if (\Leazycms\Web\Support\PanelPush::siap()) {
            DB::table(\Leazycms\Web\Support\PanelPush::TABEL)->where(fn ($q) => $q->where('tenant_id', $id)->orWhereIn('user_id', $milik('users')))->delete();
        }
        DB::table('one_time_tokens')->where(fn ($q) => $q->where('tenant_id', $id)->orWhereIn('user_id', $milik('users')))->delete();

        return $this->hapusBilaBebas('users', $id);
    }

    /**
     * Banyak tabel plugin ikut terhapus otomatis bersama akunnya, padahal tidak bertanda tenant sehingga tidak ada di
     * backup. Baris yang masih dirujuk seperti itu dibiarkan.
     */
    private function hapusBilaBebas(string $tabel, int $id): int
    {
        $terpakai = [];
        $kandidat = DB::table($tabel)->where('tenant_id', $id)->pluck('id')->all();
        foreach (array_column(Schema::getTables(schema: DB::connection()->getDriverName() === 'sqlite' ? null : DB::connection()->getDatabaseName()), 'name') as $anak) {
            foreach (Schema::getForeignKeys($anak) as $fk) {
                if ($fk['foreign_table'] !== $tabel || count($fk['columns']) !== 1 || strtolower((string) $fk['on_delete']) === 'set null') {
                    continue;
                }
                foreach (array_chunk($kandidat, 1000) as $potong) {
                    array_push($terpakai, ...DB::table($anak)->whereIn($fk['columns'][0], $potong)->distinct()->pluck($fk['columns'][0])->all());
                }
            }
        }
        $terpakai = array_unique($terpakai);
        foreach (array_chunk(array_diff($kandidat, $terpakai), 1000) as $potong) {
            DB::table($tabel)->whereIn('id', $potong)->delete();
        }

        return count($terpakai);
    }

    /**
     * Yang gagal atau tidak ada di backup tetap tercatat di tabel files.
     *
     * @param  array<int,string>  $luput  "disk:path" yang tidak sempat masuk backup
     */
    private function hapusMedia(array $hosts, array $luput): int
    {
        $luput = array_flip($luput);
        $sisa = 0;
        $gagal = [];
        foreach (File::whereIn('host', $hosts)->get() as $f) {
            // Penyimpanan yang mati tidak ditunggu berulang kali
            if (isset($luput["{$f->disk}:" . ltrim((string) $f->file_path, '/')]) || ($gagal[$f->disk] ?? 0) >= 5) {
                $sisa++;
                continue;
            }
            try {
                $f->deleteFile();
            } catch (Throwable $e) {
                report($e);
                $gagal[$f->disk] = ($gagal[$f->disk] ?? 0) + 1;
                $sisa++;
            }
        }

        return $sisa;
    }
}
