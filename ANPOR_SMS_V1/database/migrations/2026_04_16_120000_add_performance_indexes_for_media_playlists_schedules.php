<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->index('category');
            $table->index(['status', 'updated_at']);
            $table->index(['type', 'status', 'updated_at']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index('updated_at');
        });

        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->index(['schedule_id', 'status', 'screen_id']);
            $table->index(['playlist_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['status', 'updated_at']);
            $table->dropIndex(['type', 'status', 'updated_at']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['updated_at']);
        });

        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->dropIndex(['schedule_id', 'status', 'screen_id']);
            $table->dropIndex(['playlist_id', 'status']);
        });
    }
};
