<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_instances') && ! Schema::hasColumn('app_instances', 'url')) {
            Schema::table('app_instances', function (Blueprint $table) {
                $table->text('url')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_instances') && Schema::hasColumn('app_instances', 'url')) {
            Schema::table('app_instances', function (Blueprint $table) {
                $table->dropColumn('url');
            });
        }
    }
};
