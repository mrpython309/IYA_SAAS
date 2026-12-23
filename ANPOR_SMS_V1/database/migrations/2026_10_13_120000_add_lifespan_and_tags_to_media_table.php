<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            if (! Schema::hasColumn('media', 'start_date')) {
                $table->date('start_date')->nullable()->after('height');
            }
            if (! Schema::hasColumn('media', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('start_date');
            }
            if (! Schema::hasColumn('media', 'tags')) {
                $table->string('tags')->nullable()->after('expiry_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'expiry_date', 'tags']);
        });
    }
};
