<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->foreignId('screen_assignment_id')->nullable()->change();
            if (! Schema::hasColumn('schedules', 'display_count')) {
                $table->integer('display_count')->default(0)->after('name');
            }
            if (! Schema::hasColumn('schedules', 'color')) {
                $table->string('color', 30)->nullable()->after('status');
            }
        });

        if (! Schema::hasTable('schedule_items')) {
            Schema::create('schedule_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
                $table->foreignId('playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
                $table->string('name');
                $table->time('start_time')->default('06:00:00');
                $table->time('end_time')->default('22:00:00');
                $table->string('repeat')->default('all_days');
                $table->json('repeat_days')->nullable();
                $table->string('color', 40)->default('#7dd3fc');
                $table->integer('track')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_items');

        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'display_count')) {
                $table->dropColumn('display_count');
            }
            if (Schema::hasColumn('schedules', 'color')) {
                $table->dropColumn('color');
            }
        });
    }
};
