<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScreenAssignment extends Model
{
    use HasActiveStatus;

    public const RULE_INTERLEAVE = 'interleave_with_default';
    public const RULE_PLAY_ONCE = 'play_once_then_default';
    public const RULE_OVERRIDE = 'override';

    protected $fillable = [
        'scope',
        'zone_id',
        'branch_id',
        'location_id',
        'screen_id',
        'playlist_id',
        'layout_id',
        'schedule_id',
        'priority',
        'playback_rule',
        'return_to_default',
        'is_priority_video',
        'played_count',
        'status',
        'assigned_by',
        'published_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'completed_at' => 'datetime',
            'return_to_default' => 'boolean',
            'is_priority_video' => 'boolean',
            'played_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (ScreenAssignment $assignment): void {
            // Drop the legacy link first. The schedules.screen_assignment_id
            // foreign key used to cascade, which deleted the schedule itself.
            Schedule::query()
                ->where('screen_assignment_id', $assignment->id)
                ->update(['screen_assignment_id' => null]);
        });

        static::deleted(function (ScreenAssignment $assignment): void {
            if (! $assignment->schedule_id) {
                return;
            }

            $displayCount = static::query()
                ->where('schedule_id', $assignment->schedule_id)
                ->where('status', self::ACTIVE)
                ->whereNotNull('screen_id')
                ->distinct()
                ->count('screen_id');

            Schedule::query()
                ->whereKey($assignment->schedule_id)
                ->update(['display_count' => $displayCount]);
        });
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function layout(): BelongsTo
    {
        return $this->belongsTo(Layout::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function legacySchedule(): HasOne
    {
        return $this->hasOne(Schedule::class, 'screen_assignment_id');
    }

    public function getEffectiveScheduleAttribute(): ?Schedule
    {
        return $this->schedule ?? $this->legacySchedule;
    }

    public function appliesTo(Screen $screen): bool
    {
        return match ($this->scope) {
            'all', 'company', 'global' => true,
            'screen', 'screens' => (int) $this->screen_id === (int) $screen->id,
            'location' => (int) $this->location_id === (int) $screen->location_id && $this->screen_id === null,
            'branch' => ($this->branch_id === null || (int) $this->branch_id === (int) $screen->branch_id)
                && $this->location_id === null
                && $this->screen_id === null,
            'zone' => ($this->zone_id === null || (int) $this->zone_id === (int) ($screen->branch?->zone_id ?? 0))
                && $this->branch_id === null
                && $this->location_id === null
                && $this->screen_id === null,
            default => false,
        };
    }
}
