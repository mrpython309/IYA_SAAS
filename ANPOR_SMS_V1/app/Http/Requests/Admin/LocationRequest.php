<?php

namespace App\Http\Requests\Admin;

use App\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('locations.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('location_code')) {
            $this->merge([
                'location_code' => strtoupper(trim((string) $this->input('location_code'))),
            ]);
        }
    }

    public function rules(): array
    {
        $location = $this->route('location');

        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'location_code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('locations', 'location_code')
                    ->where('branch_id', (int) $this->input('branch_id'))
                    ->ignore($location),
            ],
            'location_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $location = $this->route('location');
            $branch = Branch::query()->find($this->input('branch_id'));
            $unchanged = $location && (int) $location->branch_id === (int) $this->input('branch_id');

            if ($branch && ! $branch->isActive() && ! $unchanged) {
                $validator->errors()->add('branch_id', 'Choose an active branch.');
            }
        });
    }
}
