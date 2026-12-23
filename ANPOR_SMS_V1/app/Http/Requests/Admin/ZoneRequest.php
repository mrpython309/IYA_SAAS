<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('locations.manage') ?? false;
    }

    public function rules(): array
    {
        $zoneId = $this->route('zone')?->id;

        return [
            'zone_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('zones', 'zone_code')->ignore($zoneId),
            ],
            'zone_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
        ];
    }
}
