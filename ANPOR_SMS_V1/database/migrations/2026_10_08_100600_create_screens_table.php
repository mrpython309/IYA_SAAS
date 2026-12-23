<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screens', function (Blueprint $table) {
            $table->id();
            $table->string('screen_code')->unique();
            $table->string('screen_name');
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->string('device_type')->default('Android Smart TV');
            $table->string('orientation')->default('landscape');
            $table->string('status')->default('active')->index();
            $table->string('pairing_code', 12)->unique();
            $table->timestamp('paired_at')->nullable();
            $table->string('api_token', 64)->nullable()->unique();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->foreignId('current_playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
            $table->foreignId('last_playlist_id')->nullable()->constrained('playlists')->nullOnDelete();
            $table->foreignId('last_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('audio_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screens');
    }
};
