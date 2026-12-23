<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screen_assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('screen_assignments', 'schedule_id')) {
                $table->foreignId('schedule_id')->nullable()->after('playlist_id')->constrained('schedules')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('screen_assignments', function (Blueprint $table) {
            if (Schema::hasColumn('screen_assignments', 'schedule_id')) {
                $table->dropForeign(['schedule_id']);
                $table->dropColumn('schedule_id');
            }
        });
    }
};
