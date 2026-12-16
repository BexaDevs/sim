<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('line_extensions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('months')->nullable();
            $table->unsignedSmallInteger('days')->nullable();
            $table->enum('source', ['manual', 'voucher', 'usdt', 'trial']);
            $table->string('reference', 100)->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_before')->nullable();
            $table->timestamp('expires_after');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->char('code', 12)->unique();
            $table->unsignedTinyInteger('months');
            $table->string('batch', 64)->index();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('line_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('line_extensions');
    }
};
