<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            if (!Schema::hasColumn('screens', 'volume')) {
                $table->unsignedTinyInteger('volume')->default(100)->after('audio_enabled');
            }
            if (!Schema::hasColumn('screens', 'is_powered_on')) {
                $table->boolean('is_powered_on')->default(true)->after('volume');
            }
            if (!Schema::hasColumn('screens', 'power_schedule_enabled')) {
                $table->boolean('power_schedule_enabled')->default(true)->after('is_powered_on');
            }
            if (!Schema::hasColumn('screens', 'power_on_time')) {
                $table->string('power_on_time', 10)->default('06:00')->after('power_schedule_enabled');
            }
            if (!Schema::hasColumn('screens', 'power_off_time')) {
                $table->string('power_off_time', 10)->default('23:00')->after('power_on_time');
            }
        });
    }

    public function down(): void
    {
        Schema::table('screens', function (Blueprint $table) {
            $table->dropColumn([
                'volume',
                'is_powered_on',
                'power_schedule_enabled',
                'power_on_time',
                'power_off_time',
            ]);
        });
    }
};

