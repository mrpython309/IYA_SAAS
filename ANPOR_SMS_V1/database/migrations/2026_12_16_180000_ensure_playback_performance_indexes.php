<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $migration = require __DIR__.'/2026_04_16_120000_add_performance_indexes_for_media_playlists_schedules.php';
        $migration->up();
    }

    public function down(): void
    {
        // Existing installations can already have these indexes from the April migration.
        // Preserve them when rolling back this repair alone.
    }
};
