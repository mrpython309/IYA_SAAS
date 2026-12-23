<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('layouts')) {
            Schema::create('layouts', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('name');
                $table->string('type')->default('LANDSCAPE')->index(); // LANDSCAPE, PORTRAIT, CUSTOM
                $table->string('orientation')->default('landscape'); // landscape, portrait
                $table->string('resolution')->default('1920x1080');
                $table->string('template_key')->nullable()->index();
                $table->json('zones')->nullable();
                $table->string('status')->default('active')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // Add optional layout_id to screen_assignments if screen_assignments exists
        if (Schema::hasTable('screen_assignments') && ! Schema::hasColumn('screen_assignments', 'layout_id')) {
            Schema::table('screen_assignments', function (Blueprint $table) {
                $table->foreignId('layout_id')->nullable()->after('playlist_id')->constrained('layouts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('screen_assignments') && Schema::hasColumn('screen_assignments', 'layout_id')) {
            Schema::table('screen_assignments', function (Blueprint $table) {
                $table->dropForeign(['layout_id']);
                $table->dropColumn('layout_id');
            });
        }

        Schema::dropIfExists('layouts');
    }
};
