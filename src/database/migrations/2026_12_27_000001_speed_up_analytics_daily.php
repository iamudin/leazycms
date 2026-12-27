<?php

use Illuminate\Database\Migrations\Migration;
use Leazycms\Web\Support\AnalyticsIndex;

/** Statistik pengunjung tetap cepat walau riwayatnya sudah bertahun-tahun. */
return new class extends Migration
{
    public function up(): void
    {
        AnalyticsIndex::pasang();
    }

    public function down(): void
    {
        AnalyticsIndex::lepas();
    }
};
