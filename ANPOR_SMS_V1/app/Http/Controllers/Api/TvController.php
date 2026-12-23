<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use App\Services\ContentResolver;
use App\Services\PlaybackHistory;
use App\Services\ScreenPlaybackState;
use App\Support\ActivityLogger;
use App\Support\ContentPollCache;
use App\Support\PlayerPresence;
use Illuminate\Http\Request;

class TvController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'screen_code' => ['nullable', 'string', 'max:40'],
            'pairing_code' => ['required', 'string', 'max:12'],
        ]);

        $pairing = strtoupper(trim($data['pairing_code']));
        $screen = null;

        if (! empty($data['screen_code'])) {
            $screen = Screen::query()->where('screen_code', trim($data['screen_code']))->first();
        }

        if (! $screen) {
            $screen = Screen::query()->where('pairing_code', $pairing)->first();
        }

        $valid = $screen
            && strlen($pairing) === strlen($screen->pairing_code)
            && hash_equals($screen->pairing_code, $pairing);

        if (! $valid) {
            return response()->json(['message' => 'Passcode is invalid or not found.'], 422);
        }

        $token = $screen->issueToken();
        $vol = $screen->volume !== null ? max(0, min(100, (int) $screen->volume)) : 100;
        $aud = $screen->audio_enabled !== null ? (bool) $screen->audio_enabled : true;
        $screen->forceFill([
            'paired_at' => now(),
            'last_seen_at' => now(),
            'audio_enabled' => $aud,
            'volume' => $vol,
        ])->save();
        ActivityLogger::log('screen.paired', 'Screen '.$screen->screen_code.' paired.', $screen);

        return response()->json([
            'token' => $token,
            'screen' => [
                'code' => $screen->screen_code,
                'name' => $screen->screen_name,
                'orientation' => $screen->orientation,
                'audio_enabled' => $aud,
                'volume' => $vol,
                'is_operating' => $screen->isOperatingNow(),
            ],
        ]);
    }

    public function offline(Request $request)
    {
        /** @var Screen $screen */
        $screen = $request->attributes->get('screen');
        if ($request->filled('screen_code') && $request->input('screen_code') !== $screen->screen_code) {
            return response()->json(['message' => 'Screen code does not match this token.'], 403);
        }
        $cutoffSeconds = \App\Support\SettingsStore::int('offline_after_seconds', (int) config('signage.offline_after_seconds', 15));
        $screen->forceFill(['last_seen_at' => now()->subSeconds($cutoffSeconds + 2)])->save();

        return response()->json(['ok' => true]);
    }

    public function pollByCode(string $pairingCode)
    {
        $pairing = strtoupper(trim($pairingCode));
        $screen = Screen::query()->where('pairing_code', $pairing)->first();
        if (! $screen) {
            return response()->json(['found' => false, 'paired' => false], 404);
        }

        $isPaired = ! empty($screen->paired_at);
        // A code lookup reports status only; credentials require a rate-limited registration.
        $token = null;

        return response()->json([
            'found' => true,
            'paired' => $isPaired,
            'token' => $token,
            'screen' => [
                'code' => $screen->screen_code,
                'name' => $screen->screen_name,
                'orientation' => $screen->orientation ?: 'landscape',
            ],
        ]);
    }

    public function pairByCode(Request $request)
    {
        $data = $request->validate([
            'pairing_code' => ['required', 'string', 'max:12'],
        ]);

        $pairing = strtoupper(trim($data['pairing_code']));
        $screen = Screen::query()->where('pairing_code', $pairing)->first();

        if (! $screen) {
            return response()->json(['message' => 'Passcode not found.'], 404);
        }

        $token = $screen->issueToken();
        $screen->forceFill([
            'paired_at' => now(),
            'last_seen_at' => now(),
        ])->save();

        ActivityLogger::log('screen.paired', 'Screen '.$screen->screen_code.' paired via 4-digit passcode.', $screen);

        return response()->json([
            'ok' => true,
            'token' => $token,
            'screen' => [
                'code' => $screen->screen_code,
                'name' => $screen->screen_name,
                'orientation' => $screen->orientation ?: 'landscape',
            ],
        ]);
    }

    public function heartbeat(Request $request, ScreenPlaybackState $playbackState)
    {
        /** @var Screen $screen */
        $screen = $request->attributes->get('screen');
        $data = $request->validate([
            'screen_code' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'string', 'max:30'],
            'current_playlist' => ['nullable', 'integer'],
            'current_media' => ['nullable', 'integer'],
            'timestamp' => ['nullable', 'date'],
        ]);

        if (! empty($data['screen_code']) && $data['screen_code'] !== $screen->screen_code) {
            return response()->json(['message' => 'Screen code does not match this token.'], 403);
        }

        $playbackState->update($screen, $data, PlayerPresence::updatesLastSeen($request, $screen));
        if ($request->header('X-Player-Source') !== 'preview') {
            app(PlaybackHistory::class)->recordFromPlayer($screen->id, $data);
        }

        return response()->json([
            'ok' => true,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function liveState(Request $request, Screen $screen, ContentResolver $resolver, ScreenPlaybackState $playbackState)
    {
        $this->assertTokenMatches($request, $screen);
        $generation = hash('sha256', $screen->displayToken());
        $key = 'tv-live:'.$screen->id.':'.$generation;
        $deviceSourceKey = 'tv-live-device-source:'.$screen->id;
        if ($request->isMethod('post')) {
            $updatesLastSeen = $this->touchScreen($request, $screen);
            $data = $request->validate([
                'source' => ['required', 'in:device,web'],
                'version' => ['required', 'string', 'max:200'],
                'status' => ['required', 'in:playing,idle,standby'],
                'tracks' => ['required', 'array', 'max:50'],
                'tracks.*.index' => ['required', 'integer', 'min:0', 'max:10000'],
                'tracks.*.position' => ['required', 'numeric', 'min:0', 'max:86400'],
                'tracks.*.paused' => ['required', 'boolean'],
            ]);
            if ($data['source'] === 'device' || $data['source'] === 'web') {
                $resolved = $resolver->resolve($screen);
                $track = $data['tracks'][0] ?? null;
                $playlist = $resolved->playlistPayload($resolver);
                $item = $track ? ($playlist['items'][$track['index']] ?? null) : null;
                if ($item && hash_equals($resolved->version, $data['version'])) {
                    $playbackState->update($screen, [
                        'current_media' => $item['media_id'],
                        'current_playlist' => $playlist['id'] ?? null,
                    ], $updatesLastSeen);
                }
            }
            if ($data['source'] === 'device') {
                \Illuminate\Support\Facades\Cache::forever($deviceSourceKey, $generation);
            }
            $data['reported_at'] = microtime(true);
            \Illuminate\Support\Facades\Cache::put($key.':'.$data['source'], $data, 12);
            return response()->json(['ok' => true]);
        }
        $state = \Illuminate\Support\Facades\Cache::get($key.':device');
        if ($state === null && \Illuminate\Support\Facades\Cache::get($deviceSourceKey) !== $generation) {
            $state = \Illuminate\Support\Facades\Cache::get($key.':web');
        }
        if ($state) $state['age_seconds'] = max(0, microtime(true) - $state['reported_at']);
        return response()->json(['state' => $state])->header('Cache-Control', 'no-store');
    }

    public function content(Request $request, Screen $screen, ContentResolver $resolver, ContentPollCache $pollCache)
    {
        $this->assertTokenMatches($request, $screen);
        $this->touchScreen($request, $screen);

        $given = (string) $request->query('version', '');
        $key = $pollCache->key($screen, $given);
        [$generation, $cached] = $pollCache->read($key, $given);
        if ($cached !== null && (! $screen->power_schedule_enabled || $key === $pollCache->key($screen, $given))) {
            return $this->unchangedContent($screen, $given, $cached['playback'], $cached['reason']);
        }

        $resolved = $resolver->resolve($screen);
        if ($given !== '' && hash_equals($resolved->version, $given)) {
            if ($key !== null && (! $screen->power_schedule_enabled || $key === $pollCache->key($screen, $given))) {
                $pollCache->remember($key, $generation, $resolved);
            }
            return $this->unchangedContent($screen, $resolved->version, $resolved->playback, $resolved->reason, $resolved->activeUntil());
        }

        return response()->json($resolved->toContentArray($screen, $resolver))
            ->header('Cache-Control', 'no-store');
    }

    private function unchangedContent(Screen $screen, string $version, string $playback, ?string $reason, ?string $activeUntil = null)
    {
        $vol = $screen->volume !== null ? max(0, min(100, (int) $screen->volume)) : 100;
        $aud = $screen->audio_enabled !== null ? (bool) $screen->audio_enabled : true;

        $isOperating = $screen->isOperatingNow();
        return response()->json([
            'changed' => false,
            'version' => $version,
            'playback' => $isOperating ? $playback : 'standby',
            'reason' => $isOperating ? $reason : 'Display is scheduled in sleep/standby mode',
            'orientation' => $screen->orientation,
            'server_time' => now()->toIso8601String(),
            'poll_interval_seconds' => (int) config('signage.poll_interval_seconds'),
            'heartbeat_interval_seconds' => (int) config('signage.heartbeat_interval_seconds'),
            'active_until' => $activeUntil,
            'screen' => [
                'code' => $screen->screen_code,
                'name' => $screen->screen_name,
                'orientation' => $screen->orientation,
                'audio_enabled' => $aud,
                'volume' => $vol,
                'is_powered_on' => (bool) $screen->is_powered_on,
                'power_schedule_enabled' => (bool) $screen->power_schedule_enabled,
                'power_on_time' => (string) ($screen->power_on_time ?? '06:00'),
                'power_off_time' => (string) ($screen->power_off_time ?? '23:00'),
                'is_operating' => $isOperating,
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function playlist(Request $request, Screen $screen, ContentResolver $resolver)
    {
        $this->assertTokenMatches($request, $screen);
        $this->touchScreen($request, $screen);
        $resolved = $resolver->resolve($screen);

        return response()->json([
            'playback' => $resolved->playback,
            'reason' => $resolved->reason,
            'version' => $resolved->version,
            'playlist' => $resolved->playlistPayload($resolver),
        ])->header('Cache-Control', 'no-store');
    }

    public function acknowledge(Request $request, Screen $screen, ScreenPlaybackState $playbackState)
    {
        $this->assertTokenMatches($request, $screen);
        $updatesLastSeen = $this->touchScreen($request, $screen);
        $data = $request->validate([
            'playlist_id' => ['nullable', 'integer'],
            'media_id' => ['nullable', 'integer'],
            'assignment_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        if (! empty($data['assignment_id'])) {
            $assignment = \App\Models\ScreenAssignment::query()->find($data['assignment_id']);
            if ($assignment && $assignment->appliesTo($screen)) {
                $assignment->increment('played_count');

                if ($data['status'] === 'completed'
                    && $assignment->playback_rule === \App\Models\ScreenAssignment::RULE_PLAY_ONCE
                    && $assignment->schedule === null) {
                    $assignment->update([
                        'completed_at' => now(),
                        'status' => \App\Models\ScreenAssignment::INACTIVE,
                    ]);

                    ActivityLogger::log(
                        'assignment.completed',
                        'Priority video playback completed on screen '.$screen->screen_code.'. Returned to default playlist.',
                        $assignment
                    );
                }
            }
        }

        $playbackState->update($screen, [
            'current_playlist' => $data['playlist_id'] ?? null,
            'current_media' => $data['media_id'] ?? null,
        ], $updatesLastSeen);
        if ($request->header('X-Player-Source') !== 'preview') {
            app(PlaybackHistory::class)->recordFromPlayer($screen->id, $data);
        }

        return response()->json(['ok' => true]);
    }

    private function touchScreen(Request $request, Screen $screen): bool
    {
        if (! PlayerPresence::updatesLastSeen($request, $screen)) {
            return false;
        }

        if (! $screen->last_seen_at || $screen->last_seen_at->lt(now()->subSeconds(2))) {
            $screen->forceFill(['last_seen_at' => now()])->save();
        }

        return true;
    }

    private function assertTokenMatches(Request $request, Screen $screen): void
    {
        /** @var Screen|null $authenticated */
        $authenticated = $request->attributes->get('screen');
        abort_unless($authenticated && $authenticated->id === $screen->id, 403, 'This token does not belong to the requested screen.');
    }
}
