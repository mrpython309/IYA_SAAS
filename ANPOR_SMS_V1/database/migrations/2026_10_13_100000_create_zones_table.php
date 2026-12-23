<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zones')) {
            Schema::create('zones', function (Blueprint $table) {
                $table->id();
                $table->string('zone_code')->unique();
                $table->string('zone_name');
                $table->text('description')->nullable();
                $table->string('status')->default('active')->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('branches') && ! Schema::hasColumn('branches', 'zone_id')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->foreignId('zone_id')->nullable()->after('id')->constrained('zones')->nullOnDelete();
            });
        }

        if (Schema::hasTable('screen_assignments') && ! Schema::hasColumn('screen_assignments', 'zone_id')) {
            Schema::table('screen_assignments', function (Blueprint $table) {
                $table->foreignId('zone_id')->nullable()->after('scope')->constrained('zones')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('screen_assignments') && Schema::hasColumn('screen_assignments', 'zone_id')) {
            Schema::table('screen_assignments', function (Blueprint $table) {
                $table->dropForeign(['zone_id']);
                $table->dropColumn('zone_id');
            });
        }

        if (Schema::hasTable('branches') && Schema::hasColumn('branches', 'zone_id')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropForeign(['zone_id']);
                $table->dropColumn('zone_id');
            });
        }

        Schema::dropIfExists('zones');
    }
};
