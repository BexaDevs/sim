<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usdt_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('months');
            $table->unsignedBigInteger('amount_micro');
            $table->enum('status', ['pending', 'paid', 'expired'])->default('pending');
            $table->timestamp('expires_at');
            $table->timestamp('paid_at')->nullable();
            $table->string('txid', 80)->nullable();
            $table->timestamps();
            $table->index(['status', 'amount_micro']);
        });

        Schema::create('usdt_transfers', function (Blueprint $table) {
            $table->string('txid', 80)->primary();
            $table->string('from_address', 64);
            $table->unsignedBigInteger('amount_micro');
            $table->dateTime('block_timestamp');
            $table->foreignId('invoice_id')->nullable()->constrained('usdt_invoices')->nullOnDelete();
            $table->enum('status', ['matched', 'review', 'resolved']);
            $table->string('review_reason', 32)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usdt_transfers');
        Schema::dropIfExists('usdt_invoices');
    }
};
