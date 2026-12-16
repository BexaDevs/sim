<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receiver_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('public_key', 64);
            $table->text('push_endpoint')->nullable();
            $table->string('push_p256dh', 255)->nullable();
            $table->string('push_auth', 255)->nullable();
            $table->timestamp('push_failed_at')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('line_receiver', function (Blueprint $table) {
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->foreignId('receiver_device_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['line_id', 'receiver_device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('line_receiver');
        Schema::dropIfExists('receiver_devices');
    }
};
