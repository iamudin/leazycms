<?php

namespace Leazycms\Web\Commands;

use Illuminate\Console\Command;
use Leazycms\Web\Services\RestoreService;
use Throwable;

class RestoreBackupCommand extends Command
{
    protected $signature = 'cms:backup:restore {berkas? : Nama file di storage/app/leazycms-backup/berkas}
        {--tenant= : Pulihkan hanya tenant bernomor ini dari backup penuh}
        {--kunci-lain : Tanyakan kunci, bila backup dibuat di server lain}
        {--tanpa-media : Jangan sentuh file media}
        {--template : Pulihkan juga template dan plugin}
        {--bereskan : Hanya batalkan pemulihan yang terhenti}
        {--force : Tanpa konfirmasi}';

    protected $description = 'Pulihkan backup penuh; bila gagal, keadaan semula dikembalikan';

    public function handle(RestoreService $service): int
    {
        try {
            if ($this->option('bereskan')) {
                $this->info($service->bereskan() ? 'Pemulihan yang terhenti sudah dibereskan.' : 'Tidak ada yang perlu dibereskan.');

                return self::SUCCESS;
            }
            $nama = basename((string) $this->argument('berkas'));
            $kunci = $this->option('kunci-lain') ? (string) $this->secret('Kunci backup') : null;
            $r = $service->periksa($nama, $kunci, ((int) $this->option('tenant')) ?: null);
            $this->line("Dibuat {$r['dibuat']} dari {$r['host']}" . ($r['data'] === null ? '.' : ": {$r['data']} data, {$r['media']} media."));
            array_map($this->warn(...), $r['peringatan']);
            if ($r['henti']) {
                throw new \RuntimeException($r['henti']);
            }
            if (!$this->option('force') && !$this->confirm('Ganti ' . ($r['tenant'] ? "data {$r['domain']}" : ($r['pindahan'] ? "seluruh isi {$r['domain']}" : 'seluruh data')) . ' sekarang dengan isi backup ini?')) {
                return self::SUCCESS;
            }
            $hasil = $service->jalankan($nama, $kunci, ['media' => !$this->option('tanpa-media'), 'kode' => (bool) $this->option('template')], null, $r['tenant']);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        array_map($this->warn(...), $hasil['catatan']);
        $this->info('Pemulihan selesai.' . ($hasil['pengaman'] ? " Keadaan sebelumnya disimpan sebagai {$hasil['pengaman']}." : ''));

        return self::SUCCESS;
    }
}
