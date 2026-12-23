<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screen_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $table->foreignId('playlist_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('media_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default('playing');
            $table->timestamp('reported_at')->index();

            $table->index(['screen_id', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screen_heartbeats');
    }
};
