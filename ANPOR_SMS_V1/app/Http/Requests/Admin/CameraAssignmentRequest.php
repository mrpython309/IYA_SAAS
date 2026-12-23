<?php

namespace App\Http\Requests\Admin;

use App\Models\CameraAssignment;
use App\Support\CameraLayouts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CameraAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cameras.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach ((array) $this->input('slots', []) as $zone => $rows) {
            if (! is_array($rows)) {
                continue;
            }
            foreach ($rows as $row) {
                if (! is_array($row) || empty($row['camera_id'])) {
                    continue;
                }
                $clean[$zone][] = [
                    'camera_id' => $row['camera_id'],
                    'interval_seconds' => $row['interval_seconds'] ?? 15,
                ];
            }
        }

        $this->merge(['slots' => $clean]);
    }

    public function rules(): array
    {
        /** @var CameraAssignment|null $assignment */
        $assignment = $this->route('assignment');

        return [
            'screen_id' => [
                'required',
                'integer',
                'exists:screens,id',
                Rule::unique('camera_assignments', 'screen_id')->ignore($assignment?->id),
            ],
            'layout_key' => ['required', Rule::in(array_keys(CameraLayouts::all()))],
            'status' => ['required', 'in:active,inactive'],
            'slots' => ['required', 'array'],
            'slots.*' => ['array'],
            'slots.*.*.camera_id' => ['required', 'integer', 'exists:cameras,id'],
            'slots.*.*.interval_seconds' => ['required', 'integer', 'min:3', 'max:3600'],
        ];
    }

    public function messages(): array
    {
        return [
            'slots.required' => 'Add at least one camera.',
            'screen_id.unique' => 'This display already has a camera assignment. Edit that assignment to add more cameras.',
            'slots.*.*.interval_seconds.min' => 'Each camera needs at least 3 seconds on screen.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $slots = (array) $this->input('slots', []);
            if ($slots === []) {
                $validator->errors()->add('slots', 'Add at least one camera.');

                return;
            }

            $layout = CameraLayouts::find((string) $this->input('layout_key'));
            $allowed = collect($layout['zones'] ?? [])->pluck('key')->all();
            $kept = false;
            foreach ($slots as $zone => $rows) {
                if (! in_array($zone, $allowed, true)) {
                    continue;
                }
                $kept = true;
                $ids = array_map(fn ($row) => (int) ($row['camera_id'] ?? 0), $rows);
                if (count($ids) !== count(array_unique($ids))) {
                    $validator->errors()->add('slots', 'Each area should list a camera only once. Use the interval to switch between cameras.');
                }
            }
            if (! $kept) {
                $validator->errors()->add('slots', 'Add at least one camera in the selected layout.');
            }
        });
    }

    /**
     * @return array<int, array{zone_key: string, camera_id: int, interval_seconds: int, position: int}>
     */
    public function slotRows(): array
    {
        $layout = CameraLayouts::find((string) $this->validated('layout_key'));
        $allowed = collect($layout['zones'] ?? [])->pluck('key')->all();
        $rows = [];

        foreach ($this->validated('slots') as $zone => $items) {
            if (! in_array($zone, $allowed, true)) {
                continue;
            }
            $position = 0;
            foreach ($items as $item) {
                $rows[] = [
                    'zone_key' => $zone,
                    'camera_id' => (int) $item['camera_id'],
                    'interval_seconds' => (int) $item['interval_seconds'],
                    'position' => $position,
                ];
                $position++;
            }
        }

        return $rows;
    }
}
