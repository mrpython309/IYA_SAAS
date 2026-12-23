<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Zone extends Model
{
    use HasActiveStatus, HasFactory;

    protected $fillable = [
        'zone_code',
        'zone_name',
        'description',
        'status',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function screens(): HasManyThrough
    {
        return $this->hasManyThrough(Screen::class, Branch::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScreenAssignment::class);
    }
}
