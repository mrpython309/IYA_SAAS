<?php

namespace App\Http\Requests\Admin;

use App\Services\RtspPreview;
use Illuminate\Foundation\Http\FormRequest;

class CameraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('cameras.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'rtsp_url' => trim((string) $this->input('rtsp_url')),
            'notes' => trim((string) $this->input('notes', '')) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'rtsp_url' => [
                'required',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (app(RtspPreview::class)->parse((string) $value) === null) {
                        $fail('Enter an RTSP URL from the NVR, such as rtsp://user:password@192.168.1.50:554/Streaming/Channels/102.');
                    }
                },
            ],
            'notes' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:active,inactive'],
        ];
    }
}
