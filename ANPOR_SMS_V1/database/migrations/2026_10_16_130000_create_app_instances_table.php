<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_instances')) {
            Schema::create('app_instances', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('app_type')->default('clock')->index();
                $table->string('name');
                $table->string('clock_type')->default('standard'); // standard, modern, flip, analog
                $table->string('timezone')->default('Asia/Calcutta UTC+05:30');
                $table->boolean('is_12_hour')->default(true);
                $table->boolean('show_date')->default(true);
                $table->boolean('show_seconds')->default(true);
                $table->string('color_theme')->default('light'); // light, dark, contrasting, custom
                $table->string('language')->default('English');
                $table->json('settings')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_instances');
    }
};
