<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('location_code');
            $table->string('location_name');
            $table->text('description')->nullable();
            $table->string('status')->default('active')->index();
            $table->timestamps();

            $table->unique(['branch_id', 'location_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
