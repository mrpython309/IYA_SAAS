<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // MySQL treats the first TIMESTAMP column as ON UPDATE CURRENT_TIMESTAMP.
        // played_count increments were rewriting published_at, so the TV thought
        // the playlist changed and restarted before later media could play.
        DB::statement('ALTER TABLE screen_assignments MODIFY published_at TIMESTAMP NULL DEFAULT NULL');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE screen_assignments MODIFY published_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
    }
};
