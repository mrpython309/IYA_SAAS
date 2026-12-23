<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleItem extends Model
{
    protected $fillable = [
        'schedule_id',
        'playlist_id',
        'name',
        'start_time',
        'end_time',
        'start_date',
        'end_date',
        'repeat',
        'repeat_days',
        'repeat_forever',
        'playback_mode',
        'overlap_count',
        'overlap_cycle',
        'color',
        'track',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'repeat_days' => 'array',
            'repeat_forever' => 'boolean',
            'overlap_count' => 'integer',
            'track' => 'integer',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    /**
     * Prefer the stored slot label; fall back to the linked playlist name.
     * Avoids an extra playlist lookup per row on schedule list pages.
     */
    public function displayName(): string
    {
        $name = trim((string) $this->name);
        if ($name !== '') {
            return $name;
        }

        return (string) ($this->playlist?->name ?? '');
    }

    /**
     * Get human-friendly time string, e.g. "06:00 AM - 10:00 PM (All days)"
     */
    public function timeRangeLabel(): string
    {
        $start = self::to12Hour($this->start_time);
        $end = self::to12Hour($this->end_time);
        $rep = match ($this->repeat) {
            'weekdays' => 'Weekdays',
            'weekends' => 'Weekends',
            default => 'All days',
        };

        return "{$start} - {$end} ({$rep})";
    }

    public static function to12Hour(?string $time): string
    {
        $raw = trim((string) $time);
        if ($raw === '') {
            return '';
        }

        try {
            return \Illuminate\Support\Carbon::parse($raw)->format('h:i A');
        } catch (\Throwable) {
            return strlen($raw) >= 5 ? substr($raw, 0, 5) : $raw;
        }
    }

    public function isActiveAt(\Illuminate\Support\Carbon $moment): bool
    {
        $day = $moment->toDateString();

        if ($this->start_date && $day < $this->start_date->toDateString()) {
            return false;
        }

        if (! $this->repeat_forever && $this->end_date && $day > $this->end_date->toDateString()) {
            return false;
        }

        if ($this->repeat === 'never') {
            $startDay = $this->start_date ? $this->start_date->toDateString() : $day;
            $endDay = $this->end_date ? $this->end_date->toDateString() : $startDay;
            $startClock = strlen((string) $this->start_time) === 5 ? $this->start_time.':00' : ((string) ($this->start_time ?: '00:00:00'));
            $endClock = strlen((string) $this->end_time) === 5 ? $this->end_time.':00' : ((string) ($this->end_time ?: '23:59:59'));

            try {
                $startAt = \Illuminate\Support\Carbon::parse($startDay.' '.$startClock);
                $endAt = \Illuminate\Support\Carbon::parse($endDay.' '.$endClock);
            } catch (\Throwable) {
                return false;
            }

            if ($endAt->lessThanOrEqualTo($startAt)) {
                if ($endDay === $startDay) {
                    $endAt->addDay();
                } else {
                    return false;
                }
            }

            return $moment->greaterThanOrEqualTo($startAt) && $moment->lessThanOrEqualTo($endAt);
        } else {
            $repeat = strtolower((string) $this->repeat);

            if ($repeat === 'weekdays' && $moment->isWeekend()) {
                return false;
            }

            if ($repeat === 'weekends' && ! $moment->isWeekend()) {
                return false;
            }

            if ($repeat === 'weekly') {
                $days = is_array($this->repeat_days) ? $this->repeat_days : [];
                if ($days === [] || ! $this->matchesRepeatDay($moment, $days)) {
                    return false;
                }
            } elseif ($repeat !== 'daily' && ! empty($this->repeat_days) && is_array($this->repeat_days)) {
                if (! $this->matchesRepeatDay($moment, $this->repeat_days)) {
                    return false;
                }
            }
        }

        if ($this->start_time && $this->end_time) {
            $time = $moment->format('H:i:s');
            $start = strlen((string) $this->start_time) === 5 ? $this->start_time . ':00' : (string) $this->start_time;
            $end = strlen((string) $this->end_time) === 5 ? $this->end_time . ':00' : (string) $this->end_time;

            if ($start <= $end) {
                return $time >= $start && $time <= $end;
            }

            return $time >= $start || $time <= $end;
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $days
     */
    private function matchesRepeatDay(\Illuminate\Support\Carbon $moment, array $days): bool
    {
        $iso = (string) $moment->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
        $letters = ['1' => 'M', '2' => 'T', '3' => 'W', '4' => 'T2', '5' => 'F', '6' => 'S', '7' => 'S2'];
        $letter = $letters[$iso] ?? '';

        return in_array($iso, $days, true)
            || in_array((int) $iso, $days, true)
            || ($letter !== '' && in_array($letter, $days, true));
    }
}
