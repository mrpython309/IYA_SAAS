<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Schedule extends Model
{
    use HasActiveStatus;

    protected $fillable = [
        'screen_assignment_id',
        'default_playlist_id',
        'name',
        'display_count',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'repeat',
        'repeat_days',
        'repeat_forever',
        'status',
        'color',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'display_count' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'repeat_days' => 'array',
            'repeat_forever' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Schedule $schedule) {
            $schedule->items()->delete();

            // When a schedule is deleted, automatically delete linked screen assignments
            // so they do not continue showing in the "Current Assignments" section!
            ScreenAssignment::query()
                ->where('schedule_id', $schedule->id)
                ->orWhere('id', $schedule->screen_assignment_id)
                ->delete();
        });
    }

    public function items(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScheduleItem::class)->orderBy('track')->orderBy('start_time');
    }

    public function defaultPlaylist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class, 'default_playlist_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ScreenAssignment::class, 'screen_assignment_id');
    }

    public function assignments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ScreenAssignment::class, 'schedule_id');
    }

    public function screenAssignment(): BelongsTo
    {
        return $this->assignment();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Time windows for the assignment list.
     * Slot times live on schedule items; the parent row is often blank.
     *
     * @return list<array{range: string, detail: string}>
     */
    public function timingWindows(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items->sortBy(fn (ScheduleItem $item) => (string) $item->start_time)->values()
            : $this->items()->with('playlist')->orderBy('start_time')->get();

        if ($items->isNotEmpty()) {
            return $items->map(function (ScheduleItem $item) {
                $until = $item->repeat_forever
                    ? 'Forever'
                    : ($item->end_date ? $item->end_date->format('d-M-Y') : 'Ongoing');
                $repeat = ucfirst((string) ($item->repeat ?: 'daily'));
                $name = $item->displayName();

                return [
                    'range' => substr($this->clock($item->start_time ?: '00:00'), 0, 5).' - '.substr($this->clock($item->end_time ?: '23:59'), 0, 5),
                    'detail' => ($name !== '' ? $name.' · ' : '').$repeat.' · '.$until,
                ];
            })->all();
        }

        if ($this->start_time || $this->end_time || $this->start_date || $this->end_date) {
            if ($this->isOnce()) {
                return [[
                    'range' => $this->prettyStamp($this->windowStart()).' - '.$this->prettyStamp($this->windowEnd()),
                    'detail' => strtolower((string) $this->repeat) === 'never' ? 'Never' : 'Once',
                ]];
            }

            $until = $this->repeat_forever
                ? 'Forever'
                : ($this->end_date ? $this->end_date->format('d-M-Y') : 'Ongoing');

            return [[
                'range' => $this->prettyClock($this->start_time ?: '00:00').' - '.$this->prettyClock($this->end_time ?: '23:59'),
                'detail' => ucfirst((string) ($this->repeat ?: 'daily')).' · '.$until,
            ]];
        }

        return [];
    }

    public function isOnce(): bool
    {
        return in_array(strtolower((string) $this->repeat), ['once', 'never'], true);
    }

    /**
     * Absolute start of a one-time window. Null when this row has no start.
     */
    public function windowStart(): ?Carbon
    {
        $date = $this->dateString($this->start_date);
        if (! $date && ! $this->start_time) {
            return null;
        }

        return Carbon::parse(($date ?: now()->toDateString()).' '.$this->clock($this->start_time ?: '00:00:00'));
    }

    /**
     * Absolute end of a one-time window. Falls back to the start date when
     * Repeat Forever previously wiped the stop date.
     */
    public function windowEnd(): ?Carbon
    {
        $date = $this->dateString($this->end_date) ?: $this->dateString($this->start_date);
        if (! $date && ! $this->end_time) {
            return null;
        }

        if (! $this->end_time) {
            return Carbon::parse($date.' 23:59:59');
        }

        return Carbon::parse(($date ?: now()->toDateString()).' '.$this->clock($this->end_time));
    }

    /**
     * A Once window that is invalid or already past its stop time.
     * "Not started yet" is not finished.
     */
    public function hasFinished(Carbon $moment): bool
    {
        if (! $this->isOnce()) {
            return false;
        }

        $start = $this->windowStart();
        $end = $this->windowEnd();

        if ($start && $end && $end->lessThanOrEqualTo($start)) {
            return true;
        }

        return $end ? $moment->greaterThan($end) : false;
    }

    public function isActiveAt(Carbon $moment): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->isOnce()) {
            $start = $this->windowStart();
            $end = $this->windowEnd();

            if (! $start && ! $end) {
                return false;
            }

            if ($start && $end && $end->lessThanOrEqualTo($start)) {
                return false;
            }

            if ($start && $moment->lt($start)) {
                return false;
            }

            if ($end && $moment->gt($end)) {
                return false;
            }

            return true;
        }

        $day = $moment->toDateString();

        if ($this->start_date && $day < $this->start_date->toDateString()) {
            return false;
        }

        if (! $this->repeat_forever && $this->end_date && $day > $this->end_date->toDateString()) {
            return false;
        }

        $repeat = strtolower((string) $this->repeat);
        $days = is_array($this->repeat_days) ? $this->repeat_days : [];
        if ($repeat === 'weekly') {
            if ($days === [] || ! $this->matchesRepeatDay($moment, $days)) {
                return false;
            }
        } elseif ($days !== [] && ! $this->matchesRepeatDay($moment, $days)) {
            return false;
        }

        if ($this->start_time && $this->end_time) {
            $time = $moment->format('H:i:s');
            $start = $this->clock($this->start_time);
            $end = $this->clock($this->end_time);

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
    private function matchesRepeatDay(Carbon $moment, array $days): bool
    {
        $iso = (string) $moment->dayOfWeekIso; // 1 (Mon) to 7 (Sun)
        $letters = ['1' => 'M', '2' => 'T', '3' => 'W', '4' => 'T2', '5' => 'F', '6' => 'S', '7' => 'S2'];
        $letter = $letters[$iso] ?? '';

        return in_array($iso, $days, true)
            || in_array((int) $iso, $days, true)
            || ($letter !== '' && in_array($letter, $days, true));
    }

    private function clock(mixed $value): string
    {
        if ($value instanceof Carbon) {
            return $value->format('H:i:s');
        }

        return strlen((string) $value) === 5 ? $value.':00' : (string) $value;
    }

    private function dateString(mixed $value): ?string
    {
        if ($value instanceof Carbon) {
            return $value->toDateString();
        }

        $raw = trim((string) $value);

        return $raw === '' ? null : substr($raw, 0, 10);
    }

    private function prettyStamp(?Carbon $moment): string
    {
        return $moment ? $moment->format('d-M-Y h:i A') : '—';
    }

    private function prettyClock(mixed $value): string
    {
        try {
            return Carbon::parse($this->clock($value))->format('h:i A');
        } catch (\Throwable) {
            return substr($this->clock($value), 0, 5);
        }
    }
}
