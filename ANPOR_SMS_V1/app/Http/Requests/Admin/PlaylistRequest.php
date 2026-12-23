<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaylistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('playlists.manage') ?? false;
    }

    public function rules(): array
    {
        $playlist = $this->route('playlist');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($playlist) {
                    $name = mb_strtolower(trim((string) $value));
                    $taken = \App\Models\Playlist::query()
                        ->where('is_direct', false)
                        ->when($playlist instanceof \App\Models\Playlist, fn ($query) => $query->whereKeyNot($playlist->id))
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                        ->exists();

                    if ($taken) {
                        $fail('A playlist with this name already exists.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge([
                'name' => trim((string) $this->input('name')),
            ]);
        }
    }
}
