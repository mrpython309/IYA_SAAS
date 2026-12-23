<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Support\ActivityLogger;
use App\Support\SettingsStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'settings' => [
                'organization_name' => SettingsStore::get('organization_name', 'Annapoorna'),
                'offline_after_seconds' => SettingsStore::get('offline_after_seconds', config('signage.offline_after_seconds')),
                'default_image_duration' => SettingsStore::get('default_image_duration', config('signage.default_image_duration')),
                'max_image_mb' => SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb')) / 1024,
                'max_video_mb' => SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb')) / 1024,
                'default_playlist_id' => SettingsStore::get('default_playlist_id'),
                'default_playback_rule' => SettingsStore::get('default_playback_rule', 'interleave_with_default'),
            ],
            'playlists' => Playlist::query()->active()->where('is_direct', false)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'organization_name' => ['required', 'string', 'max:120'],
            'offline_after_seconds' => ['required', 'integer', 'min:5', 'max:3600'],
            'default_image_duration' => ['required', 'integer', 'min:1', 'max:600'],
            'max_image_mb' => ['required', 'numeric', 'min:'.(100 / 1024), 'max:100'],
            'max_video_mb' => ['required', 'numeric', 'min:'.(1000 / 1024), 'max:2048'],
            'default_playlist_id' => ['nullable', 'integer', Rule::exists('playlists', 'id')],
            'default_playback_rule' => ['nullable', 'string', Rule::in(['interleave_with_default', 'play_once_then_default', 'override'])],
        ], [], [
            'max_image_mb' => 'max image size (MB)',
            'max_video_mb' => 'max video size (MB)',
        ]);

        // Upload validators and existing settings use KB internally.
        $data['max_image_kb'] = (int) round((float) $data['max_image_mb'] * 1024);
        $data['max_video_kb'] = (int) round((float) $data['max_video_mb'] * 1024);
        unset($data['max_image_mb'], $data['max_video_mb']);

        foreach ($data as $key => $value) {
            SettingsStore::set($key, $value ?? '');
        }

        ActivityLogger::log('settings.updated', 'Updated system settings.');

        return back()->with('success', 'Settings saved.');
    }
}
