<?php

namespace Leazycms\Web\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;
use Leazycms\Web\Models\Tenant;
use Leazycms\Web\Services\FullBackupService;
use Leazycms\Web\Services\RestoreService;
use Leazycms\Web\Support\Backup\BackupStore;
use Throwable;

class RunBackupCommand extends Command
{
    protected $signature = 'cms:backup:run
        {--otomatis : Hanya berjalan bila backup otomatis aktif dan sudah waktunya}
        {--tenant= : Hanya satu tenant, ditulis domain atau nomornya}
        {--satu-file : Masukkan semua media ke file backup, untuk dipindah ke server lain}
        {--pindah : Siapkan tenant itu untuk menjadi website sendiri (single site), dengan kunci terpisah}';

    protected $description = 'Buat backup terenkripsi, penuh atau satu tenant; yang penuh dikirim ke Google Drive bila terhubung';

    public function handle(FullBackupService $service, BackupStore $store, RestoreService $pulih): int
    {
        $otomatis = (bool) $this->option('otomatis');
        rescue(fn () => $pulih->bereskan());
        if ($otomatis) {
            $store->ubahKeadaan(['cron' => time()]);
            rescue(fn () => $service->kerjakanAntrean());
            if ($store->sedangBerjalan() || !$store->waktunyaOtomatis()) {
                $this->info('Belum waktunya.');

                return self::SUCCESS;
            }
        }

        try {
            $tenant = $this->option('tenant');
            $id = $tenant ? (Tenant::where('domain', $tenant)->orWhere('id', ctype_digit($tenant) ? $tenant : 0)->value('id') ?? throw new \RuntimeException('Tenant tidak ditemukan.')) : null;
            $pindah = (bool) $this->option('pindah');
            if ($pindah && !$id) {
                throw new \RuntimeException('Tulis juga tenant yang dipindah, misalnya --tenant=domain.');
            }
            $hasil = $service->jalankan($pindah ? 'pindah' : ($otomatis ? 'otomatis' : 'manual'), $id, (bool) $this->option('satu-file'));
        } catch (Throwable $e) {
            $this->error('Backup gagal: ' . $e->getMessage());
            if ($otomatis) {
                rescue(fn () => Notification::create(['title' => 'Backup otomatis gagal', 'message' => Str::limit($e->getMessage(), 150), 'type' => 'backup', 'url' => admin_url('backup'), 'is_read' => false, 'user_id' => null]), null, false);
            }

            return self::FAILURE;
        }
        $this->info('Backup selesai: ' . $hasil['nama']);
        if ($pindah) {
            $this->line('Kunci file ini: ' . $store->kunciBerkas($hasil['nama']));
        }
        foreach ($hasil['catatan'] as $catatan) {
            $this->warn($catatan);
        }

        return self::SUCCESS;
    }
}
