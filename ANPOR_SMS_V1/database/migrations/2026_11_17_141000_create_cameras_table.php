<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cameras', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('rtsp_url');
            $table->text('notes')->nullable();
            $table->string('status')->default('active')->index();
            $table->timestamp('last_checked_at')->nullable();
            $table->boolean('last_check_ok')->nullable();
            $table->text('last_check_message')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('camera_screen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('camera_id')->constrained()->cascadeOnDelete();
            $table->foreignId('screen_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique('screen_id');
        });

        $view = Permission::query()->updateOrCreate(
            ['slug' => 'cameras.view'],
            ['name' => 'View cameras', 'group' => 'Cameras']
        );
        $manage = Permission::query()->updateOrCreate(
            ['slug' => 'cameras.manage'],
            ['name' => 'Manage cameras', 'group' => 'Cameras']
        );

        Role::query()->where('slug', 'super-admin')->first()
            ?->permissions()->syncWithoutDetaching([$view->id, $manage->id]);
        Role::query()->where('slug', 'admin')->first()
            ?->permissions()->syncWithoutDetaching([$view->id, $manage->id]);
        Role::query()->where('slug', 'viewer')->first()
            ?->permissions()->syncWithoutDetaching([$view->id]);
    }

    public function down(): void
    {
        Schema::dropIfExists('camera_screen');
        Schema::dropIfExists('cameras');

        $ids = Permission::query()
            ->whereIn('slug', ['cameras.view', 'cameras.manage'])
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            Role::query()->each(function (Role $role) use ($ids) {
                $role->permissions()->detach($ids);
            });
            Permission::query()->whereIn('id', $ids)->delete();
        }
    }
};
