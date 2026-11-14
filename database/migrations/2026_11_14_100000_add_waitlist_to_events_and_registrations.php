<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('waitlist_enabled')->default(false);
        });

        Schema::table('registrations', function (Blueprint $table) {
            // confirmed = zapsaný na událost, waitlist = čeká na schválení administrátorem
            $table->string('status', 20)->default('confirmed');
            $table->index(['event_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['event_id', 'status']);
            $table->dropColumn('status');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('waitlist_enabled');
        });
    }
};
