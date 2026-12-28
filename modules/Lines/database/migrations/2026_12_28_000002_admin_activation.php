<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Online payment is gone: lines are activated by the admin. A line can now exist before its phone is linked
 * (the admin adds the number first), so the sender and SIM columns become nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lines', function (Blueprint $table) {
            $table->unsignedBigInteger('sender_device_id')->nullable()->change();
            $table->integer('subscription_id')->nullable()->change();
            $table->unsignedTinyInteger('slot_index')->nullable()->change();
            $table->string('phone_number', 20)->nullable()->index();
        });
        // Was an enum of payment methods; now also 'auto'. Old rows keep their value.
        Schema::table('line_extensions', fn (Blueprint $table) => $table->string('source', 20)->change());

        // Payment tables go only when empty: a table that holds records is left for the owner to decide.
        foreach (['usdt_transfers', 'usdt_invoices', 'vouchers'] as $name) {
            if (Schema::hasTable($name) && DB::table($name)->doesntExist()) {
                Schema::drop($name);
            }
        }
        DB::table('settings')->whereIn('key', ['price_micro_per_month', 'usdt_address', 'trongrid_api_key', 'invoice_minutes', 'trial_days', 'usdt_cursor_ms'])->delete();
        app(Settings::class)->flush();
    }

    public function down(): void
    {
        Schema::table('lines', fn (Blueprint $table) => $table->dropColumn('phone_number'));
    }
};
