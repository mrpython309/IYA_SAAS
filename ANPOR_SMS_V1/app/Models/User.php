<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasActiveStatus, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->slug === 'super-admin';
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        // Map zones permission to locations permission
        if (str_starts_with($slug, 'zones.')) {
            $altSlug = 'locations.' . substr($slug, 6);
            if ($this->hasPermission($altSlug)) {
                return true;
            }
        }

        // Map apps permission to assignments permission
        if (str_starts_with($slug, 'apps.')) {
            $altSlug = 'assignments.' . substr($slug, 5);
            if ($this->hasPermission($altSlug)) {
                return true;
            }
        }

        $this->loadMissing('role.permissions');

        return (bool) $this->role?->permissions->contains(
            fn (Permission $permission) => $permission->slug === $slug
        );
    }
}
