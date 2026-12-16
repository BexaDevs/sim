<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sender_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->char('token_hash', 64)->unique();
            $table->string('app_version', 32)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('last_status')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_device_id')->constrained()->cascadeOnDelete();
            $table->integer('subscription_id');
            $table->unsignedTinyInteger('slot_index');
            $table->string('carrier')->nullable();
            $table->string('label');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->unsignedTinyInteger('max_receivers')->nullable();
            $table->timestamp('offline_alerted_at')->nullable();
            $table->timestamp('battery_alerted_at')->nullable();
            $table->timestamp('permission_alerted_at')->nullable();
            $table->timestamp('sim_alerted_at')->nullable();
            $table->timestamp('expiry_reminded_at')->nullable();
            $table->timestamp('detached_at')->nullable();
            $table->timestamps();
            $table->unique(['sender_device_id', 'subscription_id']);
        });

        Schema::create('pairing_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('code', 8)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pairing_codes');
        Schema::dropIfExists('lines');
        Schema::dropIfExists('sender_devices');
    }
};
