<?php

namespace Leazycms\Web\Commands;

use Illuminate\Console\Command;
use Leazycms\Web\Support\DemoMode;

class CleanDemoCommand extends Command
{
    protected $signature = 'cms:demo:bersihkan';
    protected $description = 'Hapus data sementara buatan pengunjung website demo yang waktunya sudah habis';

    public function handle(): int
    {
        if (DemoMode::siap()) {
            $this->info(DemoMode::bersihkan() . ' data demo dihapus.');
        }

        return self::SUCCESS;
    }
}
