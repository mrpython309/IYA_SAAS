<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('repeat')->default('daily')->nullable()->after('end_time');
            $table->json('repeat_days')->nullable()->after('repeat');
            $table->boolean('repeat_forever')->default(false)->after('repeat_days');
        });
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn(['repeat', 'repeat_days', 'repeat_forever']);
        });
    }
};
