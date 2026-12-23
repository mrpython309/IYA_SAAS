<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['screen_assignment_id']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->foreign('screen_assignment_id')
                ->references('id')
                ->on('screen_assignments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['screen_assignment_id']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->foreign('screen_assignment_id')
                ->references('id')
                ->on('screen_assignments')
                ->cascadeOnDelete();
        });
    }
};
