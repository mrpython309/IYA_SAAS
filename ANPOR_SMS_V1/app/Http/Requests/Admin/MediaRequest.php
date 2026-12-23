<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('media.manage') ?? false;
    }

    public function rules(): array
    {
        $maxImage = \App\Support\SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
        $maxVideo = \App\Support\SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
        $max = max($maxImage, $maxVideo);
        $fileRule = ['file', 'max:'.$max];

        if ($this->route('medium')) {
            array_unshift($fileRule, 'nullable');
        } else {
            array_unshift($fileRule, 'required');
        }

        return [
            'name' => ['required', 'string', 'max:150'],
            'file' => $fileRule,
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'start_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'tags' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'trim_start' => ['nullable', 'numeric', 'min:0'],
            'trim_end' => ['nullable', 'numeric', 'min:0'],
            'studio_data' => ['nullable'],
            'composite_image_data' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('name') && $this->hasFile('file')) {
            $this->merge([
                'name' => pathinfo($this->file('file')->getClientOriginalName(), PATHINFO_FILENAME),
            ]);
        }

        if (! $this->filled('status')) {
            $this->merge([
                'status' => 'active',
            ]);
        }
    }

    public function messages(): array
    {
        $maxImage = \App\Support\SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
        $maxVideo = \App\Support\SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
        $max = max($maxImage, $maxVideo);
        $formattedMax = $max >= 1024 ? round($max / 1024, 1) . ' MB' : $max . ' KB';

        return [
            'file.max' => "The uploaded file is larger than the allowed size. Maximum allowed size is {$formattedMax}.",
        ];
    }
}
