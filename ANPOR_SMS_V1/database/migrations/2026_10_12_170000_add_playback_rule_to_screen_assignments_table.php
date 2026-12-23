<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->string('playback_rule', 40)->default('interleave_with_default')->after('priority');
            $table->boolean('return_to_default')->default(true)->after('playback_rule');
            $table->boolean('is_priority_video')->default(false)->after('return_to_default');
            $table->unsignedInteger('played_count')->default(0)->after('is_priority_video');
            $table->timestamp('completed_at')->nullable()->after('published_at');
        });
    }

    public function down(): void
    {
        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->dropColumn([
                'playback_rule',
                'return_to_default',
                'is_priority_video',
                'played_count',
                'completed_at',
            ]);
        });
    }
};
