<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('assignments.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::in(['screen', 'screens', 'location', 'branch', 'zone', 'all', 'company'])],
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'location_id' => ['nullable', 'integer', 'exists:locations,id'],
            'screen_id' => ['nullable', 'integer', 'exists:screens,id'],
            'screen_ids' => ['nullable', 'array'],
            'screen_ids.*' => ['integer', 'exists:screens,id'],
            'playlist_id' => ['nullable', 'integer', 'exists:playlists,id'],
            'playlist_ids' => ['nullable', 'array'],
            'playlist_ids.*' => ['integer', 'exists:playlists,id'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'media_ids' => ['nullable', 'array'],
            'media_ids.*' => ['integer', 'exists:media,id'],
            'schedule_id' => ['nullable', 'integer', 'exists:schedules,id'],
            'image_duration' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'playback_rule' => ['nullable', 'string', Rule::in(['interleave_with_default', 'play_once_then_default', 'override'])],
            'return_to_default' => ['nullable', 'boolean'],
            'schedule_name' => ['nullable', 'string', 'max:150'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'first_start' => ['nullable', 'string'],
            'first_stop' => ['nullable', 'string'],
            'repeat' => ['nullable', 'string'],
            'repeat_days' => ['nullable', 'array'],
            'repeat_forever' => ['nullable'],
            'repeat_until' => ['nullable', 'string'],
            'timing_mode' => ['nullable', 'string', Rule::in(['always', 'scheduled'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        $plIds = array_filter((array) $this->input('playlist_ids', []));
        if (! empty($plIds) && ! $this->filled('playlist_id')) {
            $data['playlist_id'] = (int) reset($plIds);
        }

        $medIds = array_filter((array) $this->input('media_ids', []));
        if (! empty($medIds) && ! $this->filled('media_id')) {
            $data['media_id'] = (int) reset($medIds);
        }

        $timingMode = $this->input('timing_mode');
        if (! in_array($timingMode, ['always', 'scheduled'], true)) {
            $timingMode = ($this->filled('start_date') || $this->filled('end_date') || $this->filled('start_time') || $this->filled('end_time') || $this->filled('first_start') || $this->filled('first_stop'))
                ? 'scheduled'
                : 'always';
        }
        $data['timing_mode'] = $timingMode;

        $repeat = strtolower(trim((string) $this->input('repeat', 'daily')));
        $data['repeat'] = $repeat;

        // A date typed into End Date is the last day of the series.
        // The stop clock on the assignment form is not that date.
        $seriesEnd = (! $this->filled('first_stop') && $this->filled('end_date'))
            ? (string) $this->input('end_date')
            : null;

        if ($timingMode === 'always') {
            $data['start_date'] = null;
            $data['start_time'] = null;
            $data['end_date'] = null;
            $data['end_time'] = null;
            $data['first_start'] = null;
            $data['first_stop'] = null;
        } else {
            if ($this->filled('first_start')) {
                $start = $this->parsePicker((string) $this->input('first_start'));
                if ($start) {
                    $data['start_date'] = $start->toDateString();
                    $data['start_time'] = $start->format('H:i');
                }
            }

            if ($this->filled('first_stop')) {
                $stop = $this->parsePicker((string) $this->input('first_stop'));
                if ($stop) {
                    $data['end_date'] = $stop->toDateString();
                    $data['end_time'] = $stop->format('H:i');
                }
            }

            if (in_array($repeat, ['once', 'never'], true)) {
                // A single window plays from first start to first stop, then stops.
                // Repeat Forever must not erase the stop date or the TV keeps the media on.
                $data['repeat_forever'] = false;
                $data['repeat_days'] = [];
            } else {
                if ($repeat === 'weekly') {
                    $data['repeat_days'] = $this->selectedRepeatDays();
                } elseif ($repeat === 'daily') {
                    $data['repeat_days'] = [];
                }

                $repeatingWindow = in_array($repeat, ['daily', 'weekly'], true);

                if ($this->boolean('repeat_forever')) {
                    $data['repeat_forever'] = true;
                    $data['end_date'] = null;
                } elseif ($this->filled('repeat_until')) {
                    $data['repeat_forever'] = false;
                    try {
                        $raw = trim(str_replace(',', '', (string) $this->input('repeat_until')));
                        $data['end_date'] = \Illuminate\Support\Carbon::parse($raw)->toDateString();
                    } catch (\Throwable $e) {
                        $data['end_date'] = null;
                    }
                } elseif ($seriesEnd) {
                    $data['repeat_forever'] = false;
                    try {
                        $data['end_date'] = \Illuminate\Support\Carbon::parse($seriesEnd)->toDateString();
                    } catch (\Throwable $e) {
                        $data['end_date'] = null;
                    }
                } elseif ($repeatingWindow) {
                    // No end date was chosen, so the playlist keeps its daily or weekly clock.
                    $data['repeat_forever'] = true;
                    $data['end_date'] = null;
                }
            }
        }

        if (! empty($data)) {
            $this->merge($data);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $scope = $this->input('scope');

            // Note: When scope is 'zone' and zone_id is empty, it assigns to ALL ZONES across the entire network.
            // When scope is 'branch' and branch_id is empty, it assigns to ALL BRANCHES across the entire network.

            if ($scope === 'screen') {
                if (! $this->filled('screen_id')) {
                    $validator->errors()->add('screen_id', 'Select a display.');
                }
            }

            if ($scope === 'screens' && count((array) $this->input('screen_ids')) === 0) {
                $validator->errors()->add('screen_ids', 'Select at least one display.');
            }

            $hasPlaylists = $this->filled('playlist_id') || count((array) $this->input('playlist_ids', [])) > 0;
            $hasMedia = $this->filled('media_id') || count((array) $this->input('media_ids', [])) > 0;
            $hasSchedule = $this->filled('schedule_id');

            if (! $hasPlaylists && ! $hasMedia && ! $hasSchedule) {
                $validator->errors()->add('playlist_id', 'Choose at least one playlist, media file, or schedule.');
            }

            $hasWindow = $this->filled('start_date') || $this->filled('end_date') || $this->filled('start_time') || $this->filled('end_time');
            if ($this->boolean('require_schedule') && ! $hasWindow) {
                $validator->errors()->add('start_time', 'Enter a start time or a date for this schedule.');
            }

            if ($this->filled('start_time') xor $this->filled('end_time')) {
                $validator->errors()->add('end_time', 'Enter both a start time and an end time.');
            }

            if ($this->input('timing_mode') !== 'always' && $this->filled('start_date')) {
                try {
                    $startDay = \Illuminate\Support\Carbon::parse($this->input('start_date'))->startOfDay();
                    if ($startDay->lt(now()->startOfDay())) {
                        $validator->errors()->add('start_date', 'First start must be today or a future date.');
                    }
                } catch (\Throwable $e) {
                    $validator->errors()->add('start_date', 'First start must be today or a future date.');
                }
            }

            if ($this->input('timing_mode') !== 'always') {
                $repeat = strtolower((string) $this->input('repeat', 'daily'));

                if ($repeat === 'weekly' && $this->selectedRepeatDays() === []) {
                    $validator->errors()->add('repeat_days', 'Select at least one day for a weekly repeat.');
                }

                if ($this->filled('first_start') && $this->filled('first_stop')) {
                    $windowStart = $this->parsePicker((string) $this->input('first_start'));
                    $windowStop = $this->parsePicker((string) $this->input('first_stop'));
                    if ($windowStart && $windowStop && $windowStop->lessThanOrEqualTo($windowStart)) {
                        $validator->errors()->add('end_time', 'Stop time must be after the start time.');
                    }
                }

                if (in_array($repeat, ['daily', 'weekly'], true) && ! $this->boolean('repeat_forever')) {
                    if (! $this->filled('end_date')) {
                        $validator->errors()->add('repeat_until', 'Choose a Repeat Until date, or check Repeat forever.');
                    } elseif ($this->filled('start_date')) {
                        try {
                            $until = \Illuminate\Support\Carbon::parse((string) $this->input('end_date'))->startOfDay();
                            $startDay = \Illuminate\Support\Carbon::parse((string) $this->input('start_date'))->startOfDay();
                            if ($until->lt($startDay)) {
                                $validator->errors()->add('repeat_until', 'Repeat until must be on or after the first start date.');
                            }
                        } catch (\Throwable $e) {
                            $validator->errors()->add('repeat_until', 'Choose a Repeat Until date, or check Repeat forever.');
                        }
                    }
                }
            }

            if ($this->filled('start_date') && $this->filled('start_time') && $this->filled('end_date') && $this->filled('end_time')) {
                try {
                    $start = \Illuminate\Support\Carbon::parse($this->input('start_date').' '.$this->input('start_time'));
                    $end = \Illuminate\Support\Carbon::parse($this->input('end_date').' '.$this->input('end_time'));
                    if ($end->lessThanOrEqualTo($start)) {
                        $validator->errors()->add('end_time', 'Stop time must be after the start time.');
                    }
                } catch (\Throwable $e) {
                    $validator->errors()->add('end_time', 'Stop time must be after the start time.');
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    private function selectedRepeatDays(): array
    {
        $days = [];
        foreach ((array) $this->input('repeat_days', []) as $day) {
            $day = trim((string) $day);
            if (! in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true)) {
                continue;
            }
            $days[$day] = $day;
        }

        return array_values($days);
    }

    private function parsePicker(string $raw): ?\Illuminate\Support\Carbon
    {
        $raw = trim(str_replace(',', '', $raw));
        if ($raw === '') {
            return null;
        }

        foreach (['!m/d/Y h:i:s A', '!m/d/Y h:i A', '!m/d/Y H:i:s', '!m/d/Y H:i', '!Y-m-d H:i:s', '!Y-m-d H:i'] as $format) {
            try {
                $parsed = \Illuminate\Support\Carbon::createFromFormat($format, $raw);
                $errors = \Illuminate\Support\Carbon::getLastErrors();
                $clean = $errors === false
                    || (((int) ($errors['warning_count'] ?? 0) === 0) && ((int) ($errors['error_count'] ?? 0) === 0));
                if ($parsed !== false && $clean) {
                    return $parsed;
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            return \Illuminate\Support\Carbon::parse($raw);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
