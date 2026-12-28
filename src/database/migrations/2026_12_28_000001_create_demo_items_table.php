<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Data sementara buatan pengunjung panel demo. Data aslinya tetap di tabel masing-masing. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('demo_items')) {
            return;
        }
        Schema::create('demo_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('jenis', 20);
            $table->unsignedBigInteger('item_id');
            $table->string('sesi', 40);
            $table->dateTime('expires_at')->index();
            $table->timestamp('created_at')->nullable();
            $table->unique(['jenis', 'item_id']);
            $table->index(['tenant_id', 'sesi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_items');
    }
};
