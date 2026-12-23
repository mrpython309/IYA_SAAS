<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            if (!Schema::hasColumn('media', 'trim_start')) {
                $table->decimal('trim_start', 8, 2)->nullable()->after('duration_seconds');
            }
            if (!Schema::hasColumn('media', 'trim_end')) {
                $table->decimal('trim_end', 8, 2)->nullable()->after('trim_start');
            }
            if (!Schema::hasColumn('media', 'category')) {
                $table->string('category', 100)->nullable()->after('trim_end');
            }
            if (!Schema::hasColumn('media', 'tags')) {
                $table->string('tags', 255)->nullable()->after('category');
            }
            if (!Schema::hasColumn('media', 'description')) {
                $table->text('description')->nullable()->after('tags');
            }
            if (!Schema::hasColumn('media', 'studio_data')) {
                $table->longText('studio_data')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $cols = [];
            foreach (['trim_start', 'trim_end', 'category', 'description', 'studio_data'] as $col) {
                if (Schema::hasColumn('media', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
