<?php

namespace App\Http\Requests\Admin;

use App\Models\Location;
use App\Models\Screen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScreenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('screens.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $screenCode = $this->input('screen_code');
        if (is_string($screenCode) && $screenCode !== $this->route('screen')?->screen_code) {
            $this->merge([
                'screen_code' => strtoupper(trim($screenCode)),
            ]);
        }

        $merges = [];

        if ($this->has('audio_enabled')) {
            $merges['audio_enabled'] = $this->boolean('audio_enabled');
        } elseif (! $this->route('screen')) {
            $merges['audio_enabled'] = true;
        }

        if ($this->has('volume')) {
            $merges['volume'] = max(0, min(100, (int) $this->input('volume')));
        } elseif (! $this->route('screen')) {
            $merges['volume'] = 100;
        }

        // Metadata edits must not reset an existing display's power controls.
        foreach (['is_powered_on', 'power_schedule_enabled'] as $field) {
            if ($this->has($field)) {
                $merges[$field] = $this->boolean($field);
            } elseif (! $this->route('screen')) {
                $merges[$field] = true;
            }
        }

        $enabled = $merges['power_schedule_enabled'] ?? $this->route('screen')?->power_schedule_enabled ?? true;
        if (! $enabled) {
            $input = $this->all();
            foreach (['power_on_time', 'power_off_time'] as $field) {
                if (array_key_exists($field, $input) && ($input[$field] === null || $input[$field] === '')) {
                    unset($input[$field]);
                }
            }
            $this->replace($input);
        }

        $this->merge($merges);
    }

    public function rules(): array
    {
        return [
            'screen_code' => [
                'nullable', 'string', 'max:40', 'regex:/\A'.Screen::CODE_PATTERN.'\z/',
                Rule::unique('screens', 'screen_code')->ignore($this->route('screen')),
            ],
            'screen_name' => ['required', 'string', 'max:150'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'device_type' => ['required', 'string', 'max:80'],
            'orientation' => ['required', Rule::in(['landscape', 'portrait'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'audio_enabled' => ['boolean'],
            'volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'is_powered_on' => ['sometimes', 'boolean'],
            ...self::powerScheduleRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $belongs = Location::query()
                ->whereKey($this->input('location_id'))
                ->where('branch_id', $this->input('branch_id'))
                ->exists();

            if (! $belongs) {
                $validator->errors()->add('location_id', 'The location does not belong to the selected branch.');
            }

            self::validatePowerSchedule($validator, $this->all(), $this->route('screen'));
        });
    }

    public static function powerScheduleRules(): array
    {
        return [
            'power_schedule_enabled' => ['sometimes', 'boolean'],
            'power_on_time' => ['sometimes', 'nullable', 'date_format:H:i'],
            'power_off_time' => ['sometimes', 'nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'screen_code.regex' => 'Use only letters, numbers, spaces, hyphens, and underscores in the screen code.',
            ...self::powerScheduleMessages(),
        ];
    }

    public static function powerScheduleMessages(): array
    {
        return [
            'power_on_time.date_format' => 'Choose a valid wake time in 24-hour format (HH:MM).',
            'power_off_time.date_format' => 'Choose a valid sleep time in 24-hour format (HH:MM).',
        ];
    }

    public static function validatePowerSchedule(Validator $validator, array $input, ?Screen $screen = null): void
    {
        if ($validator->errors()->isNotEmpty()
            || array_intersect(['power_schedule_enabled', 'power_on_time', 'power_off_time'], array_keys($input)) === []) {
            return;
        }

        $enabled = array_key_exists('power_schedule_enabled', $input)
            ? (bool) $input['power_schedule_enabled']
            : ($screen?->power_schedule_enabled ?? true);
        if (! $enabled) {
            return;
        }

        $onTime = array_key_exists('power_on_time', $input) ? $input['power_on_time'] : ($screen?->power_on_time ?? '06:00');
        $offTime = array_key_exists('power_off_time', $input) ? $input['power_off_time'] : ($screen?->power_off_time ?? '23:00');
        if ($onTime === null || $onTime === '') {
            $validator->errors()->add('power_on_time', 'Choose a wake time before enabling the daily schedule.');
        }
        if ($offTime === null || $offTime === '') {
            $validator->errors()->add('power_off_time', 'Choose a sleep time before enabling the daily schedule.');
        }
        if ($validator->errors()->isEmpty() && $onTime === $offTime) {
            $validator->errors()->add('power_off_time', 'Wake and sleep times must be different. Turn off daily scheduling to keep the display awake all day.');
        }
    }
}
