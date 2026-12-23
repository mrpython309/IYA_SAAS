<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('camera_assignment_slots');
        Schema::dropIfExists('camera_assignments');
        Schema::dropIfExists('camera_screen');

        Schema::create('camera_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screen_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('layout_key')->default('single');
            $table->string('status')->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('camera_assignment_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('camera_id')->constrained()->cascadeOnDelete();
            $table->string('zone_key');
            $table->unsignedInteger('interval_seconds')->default(15);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['camera_assignment_id', 'zone_key', 'position'], 'camera_slots_zone_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_assignment_slots');
        Schema::dropIfExists('camera_assignments');

        Schema::create('camera_screen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique('screen_id');
        });
    }
};
