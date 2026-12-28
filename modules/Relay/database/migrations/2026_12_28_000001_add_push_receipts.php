<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The service worker confirms each notification it really showed, so a lost one can be sent again. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_envelopes', fn (Blueprint $t) => $t->timestamp('shown_at')->nullable());
        Schema::table('receiver_devices', fn (Blueprint $t) => $t->timestamp('last_shown_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('event_envelopes', fn (Blueprint $t) => $t->dropColumn('shown_at'));
        Schema::table('receiver_devices', fn (Blueprint $t) => $t->dropColumn('last_shown_at'));
    }
};
