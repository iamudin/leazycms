<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pesanan ruang iklan dari pengunjung. Uangnya langsung ke pemilik website; CMS hanya mencatat dan menayangkan. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('banner_orders')) {
            return;
        }
        Schema::create('banner_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('kode', 40)->unique();
            $table->string('ruang', 30);
            $table->string('nama', 80);
            $table->string('whatsapp', 20);
            $table->string('judul', 100);
            $table->string('tautan', 300)->default('');
            $table->string('gambar');
            $table->string('bukti')->nullable();
            $table->string('disk', 40)->nullable();
            $table->unsignedSmallInteger('lebar')->default(0);
            $table->unsignedSmallInteger('tinggi')->default(0);
            $table->date('mulai');
            $table->date('selesai');
            $table->string('satuan', 8);
            $table->unsignedTinyInteger('jumlah');
            $table->unsignedBigInteger('harga');
            $table->string('status', 12);
            $table->timestamp('batas_bayar')->nullable();
            $table->text('peringatan')->nullable();
            $table->string('catatan', 300)->nullable();
            $table->string('sidik', 64)->nullable();
            $table->unsignedBigInteger('diputus_oleh')->nullable();
            $table->timestamp('diputus_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'ruang', 'status', 'selesai'], 'banner_orders_jadwal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_orders');
    }
};
