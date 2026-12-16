<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('line_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_event_id');
            $table->string('type', 16);
            $table->timestamp('received_at');
            $table->timestamp('created_at')->nullable();
            $table->unique(['line_id', 'client_event_id']);
        });

        Schema::create('event_envelopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_event_id')->constrained('line_events')->cascadeOnDelete();
            $table->foreignId('receiver_device_id')->constrained()->cascadeOnDelete();
            $table->mediumText('ciphertext');
            $table->enum('push_status', ['pending', 'sent', 'failed', 'skipped'])->default('pending');
            $table->unsignedTinyInteger('push_attempts')->default(0);
            $table->string('push_error', 255)->nullable();
            $table->timestamp('pushed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['receiver_device_id', 'id']);
            $table->index(['push_status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_envelopes');
        Schema::dropIfExists('line_events');
    }
};
