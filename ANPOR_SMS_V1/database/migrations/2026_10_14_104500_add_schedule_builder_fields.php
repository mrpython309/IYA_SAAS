<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'default_playlist_id')) {
                $table->foreignId('default_playlist_id')->nullable()->after('display_count')->constrained('playlists')->nullOnDelete();
            }
        });

        Schema::table('schedule_items', function (Blueprint $table) {
            if (! Schema::hasColumn('schedule_items', 'start_date')) {
                $table->date('start_date')->nullable()->after('end_time');
            }
            if (! Schema::hasColumn('schedule_items', 'end_date')) {
                $table->date('end_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('schedule_items', 'repeat_forever')) {
                $table->boolean('repeat_forever')->default(true)->after('repeat_days');
            }
            if (! Schema::hasColumn('schedule_items', 'playback_mode')) {
                $table->string('playback_mode')->nullable()->default('play_items_as_per_count')->after('repeat_forever');
            }
            if (! Schema::hasColumn('schedule_items', 'overlap_count')) {
                $table->integer('overlap_count')->default(1)->after('playback_mode');
            }
            if (! Schema::hasColumn('schedule_items', 'overlap_cycle')) {
                $table->string('overlap_cycle')->nullable()->default('cycle')->after('overlap_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schedule_items', function (Blueprint $table) {
            $table->dropColumn([
                'start_date',
                'end_date',
                'repeat_forever',
                'playback_mode',
                'overlap_count',
                'overlap_cycle',
            ]);
        });

        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'default_playlist_id')) {
                $table->dropForeign(['default_playlist_id']);
                $table->dropColumn('default_playlist_id');
            }
        });
    }
};
