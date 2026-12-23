<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    use HasActiveStatus;

    protected $fillable = [
        'name',
        'description',
        'is_direct',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_direct' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('display_order');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ScreenAssignment::class);
    }

    public function scheduleItems(): HasMany
    {
        return $this->hasMany(ScheduleItem::class);
    }

    public function defaultSchedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'default_playlist_id');
    }
}
