<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screen_playback_daily', function (Blueprint $table) {
            $table->id();
            $table->date('stat_date');
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('playlist_id')->default(0);
            $table->unsignedBigInteger('media_id')->default(0);
            $table->string('status', 30);
            $table->unsignedInteger('hit_count')->default(0);
            $table->json('hours');
            $table->timestamps();

            $table->unique(
                ['stat_date', 'screen_id', 'playlist_id', 'media_id', 'status'],
                'screen_playback_daily_unique'
            );
            $table->index(['stat_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screen_playback_daily');
    }
};
