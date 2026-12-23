<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasActiveStatus;

    protected $fillable = [
        'zone_id',
        'branch_code',
        'branch_name',
        'address',
        'city',
        'state',
        'contact_number',
        'status',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    public function screens(): HasMany
    {
        return $this->hasMany(Screen::class);
    }
}
