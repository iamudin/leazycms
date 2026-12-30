<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Konten yang ditahan, dicegah, atau ditemukan saat pemindaian, beserta keputusan admin utama. Satu baris untuk satu konten. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('content_reviews')) {
            return;
        }
        Schema::create('content_reviews', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id')->unique();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('keadaan', 12)->index();
            $table->string('tingkat', 8);
            $table->text('alasan');
            $table->text('izin')->nullable();
            $table->unsignedBigInteger('diputus_oleh')->nullable();
            $table->timestamp('diputus_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_reviews');
    }
};
