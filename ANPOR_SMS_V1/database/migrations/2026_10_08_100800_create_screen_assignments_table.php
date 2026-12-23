<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('screen_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 20)->index();
            $table->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('screen_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('playlist_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('priority')->default(0)->index();
            $table->string('status')->default('active')->index();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->index();
            $table->timestamps();

            $table->index(['scope', 'screen_id']);
            $table->index(['scope', 'location_id']);
            $table->index(['scope', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('screen_assignments');
    }
};
