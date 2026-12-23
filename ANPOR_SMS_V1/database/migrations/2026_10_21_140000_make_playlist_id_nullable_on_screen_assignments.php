<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('screen_assignments') || ! Schema::hasColumn('screen_assignments', 'playlist_id')) {
            return;
        }

        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('playlist_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('screen_assignments') || ! Schema::hasColumn('screen_assignments', 'playlist_id')) {
            return;
        }

        Schema::table('screen_assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('playlist_id')->nullable(false)->change();
        });
    }
};
