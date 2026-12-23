<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('branches.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('branch_code')) {
            $this->merge([
                'branch_code' => strtoupper(trim((string) $this->input('branch_code'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
            'branch_code' => [
                'required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('branches', 'branch_code')->ignore($this->route('branch')),
            ],
            'branch_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'contact_number' => ['nullable', 'digits:10'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_number.digits' => 'Contact number must be exactly 10 digits.',
        ];
    }
}
