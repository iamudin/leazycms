<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Perangkat yang menerima pemberitahuan panel lewat push. Satu baris untuk satu browser di satu website. */
return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('push_subscriptions')) {
            return;
        }
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('p256dh', 100);
            $table->string('auth', 40);
            $table->char('sandi', 64);
            $table->char('asal', 64)->nullable()->index();
            $table->string('perangkat', 80)->nullable();
            $table->unsignedSmallInteger('gagal')->default(0);
            $table->timestamp('terkirim_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
