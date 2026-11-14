<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->index('date');
        });

        Schema::table('results', function (Blueprint $table) {
            $table->index(['event_id', 'position']);
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $t) => $t->dropIndex(['date']));
        Schema::table('results', fn (Blueprint $t) => $t->dropIndex(['event_id', 'position']));
        Schema::table('teams', fn (Blueprint $t) => $t->dropIndex(['name']));
    }
};
