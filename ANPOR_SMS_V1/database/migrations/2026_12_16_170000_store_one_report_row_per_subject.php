<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('reports');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_type', 20);
            $table->unsignedBigInteger('subject_id')->default(0);
            $table->date('starts_on');
            $table->json('days');
            $table->unsignedBigInteger('hits')->default(0);
            $table->unsignedBigInteger('duration_seconds')->default(0);
            $table->unsignedInteger('display_count')->default(0);
            $table->timestamps();

            $table->unique(['report_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->date('stat_date')->unique();
            $table->json('entries');
            $table->timestamps();
        });
    }
};
