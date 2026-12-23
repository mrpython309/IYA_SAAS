<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\SettingsStore;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Dashboard' => ['dashboard.view' => 'View dashboard'],
            'Branches' => ['branches.view' => 'View branches', 'branches.manage' => 'Manage branches'],
            'Locations' => ['locations.view' => 'View locations', 'locations.manage' => 'Manage locations'],
            'Screens' => ['screens.view' => 'View screens', 'screens.manage' => 'Manage screens'],
            'Media' => ['media.view' => 'View media', 'media.manage' => 'Manage media'],
            'Cameras' => ['cameras.view' => 'View cameras', 'cameras.manage' => 'Manage cameras'],
            'Playlists' => ['playlists.view' => 'View playlists', 'playlists.manage' => 'Manage playlists'],
            'Assignments' => ['assignments.view' => 'View assignments', 'assignments.manage' => 'Publish assignments'],
            'Apps' => ['apps.view' => 'View apps', 'apps.manage' => 'Manage apps'],
            'Schedules' => ['schedules.view' => 'View schedules', 'schedules.manage' => 'Manage schedules'],
            'Monitoring' => ['monitoring.view' => 'View screen monitoring'],
            'Reports' => ['reports.view' => 'View reports'],
            'Activity' => ['activity.view' => 'View activity log'],
            'Users' => ['users.view' => 'View users', 'users.manage' => 'Manage users'],
            'Roles' => ['roles.view' => 'View roles', 'roles.manage' => 'Manage roles'],
            'Settings' => ['settings.manage' => 'Manage settings'],
        ];

        $permissions = collect();
        foreach ($catalog as $group => $items) {
            foreach ($items as $slug => $name) {
                $permissions->push(Permission::query()->updateOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'group' => $group]
                ));
            }
        }

        $super = Role::query()->updateOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin', 'description' => 'Full access to every module.']
        );
        $admin = Role::query()->updateOrCreate(
            ['slug' => 'admin'],
            ['name' => 'Admin', 'description' => 'Manages branches, screens, and content.']
        );
        $viewer = Role::query()->updateOrCreate(
            ['slug' => 'viewer'],
            ['name' => 'Viewer', 'description' => 'Read-only access.']
        );

        $super->permissions()->sync($permissions->pluck('id'));
        $admin->permissions()->sync(
            $permissions->reject(fn (Permission $permission) => $permission->slug === 'roles.manage')->pluck('id')
        );
        $viewer->permissions()->sync(
            $permissions->filter(fn (Permission $permission) => str_ends_with($permission->slug, '.view'))->pluck('id')
        );

        $email = config('signage.admin_email');
        $account = User::query()->firstOrNew(['email' => $email]);
        $account->name = config('signage.admin_name');
        $account->role_id = $super->id;
        $account->status = User::ACTIVE;
        $account->email_verified_at = $account->email_verified_at ?? now();
        if (! $account->exists) {
            $password = config('signage.admin_password');
            if (! is_string($password) || trim($password) === '') {
                throw new \RuntimeException('Set ADMIN_PASSWORD before seeding the first administrator.');
            }

            $account->password = $password;
        }
        $account->save();

        $defaults = [
            'organization_name' => 'Annapoorna',
            'offline_after_seconds' => (string) config('signage.offline_after_seconds'),
            'default_image_duration' => (string) config('signage.default_image_duration'),
            'max_image_kb' => (string) config('signage.max_image_kb'),
            'max_video_kb' => (string) config('signage.max_video_kb'),
        ];

        foreach ($defaults as $key => $value) {
            if (SettingsStore::get($key) === null) {
                SettingsStore::set($key, $value);
            }
        }
    }
}
