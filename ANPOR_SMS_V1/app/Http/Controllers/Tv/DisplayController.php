<?php

namespace App\Http\Controllers\Tv;

use App\Http\Controllers\Controller;
use App\Models\Screen;
use Illuminate\Http\Request;

class DisplayController extends Controller
{
    public function show(Request $request, string $screenCode)
    {
        $screen = Screen::query()->where('screen_code', $screenCode)->first();

        $preview = $request->boolean('preview');
        if ($preview) {
            abort_unless($request->user()?->hasPermission('screens.view'), 403);
        }
        $displayToken = null;
        if ($request->bearerToken()) {
            $pairedScreen = Screen::findByToken($request->bearerToken());
            abort_unless($screen && $pairedScreen && $pairedScreen->is($screen), 401);
            $displayToken = $request->bearerToken();
        } elseif ($preview && $screen) {
            $displayToken = $screen->displayToken();
        } elseif ($screen && $screen->paired_at) {
            $displayToken = $screen->displayToken();
        }

        return response()
            ->view('tv.display', [
                'screen' => $screen,
                'boot' => [
                    'screenCode' => $screenCode,
                    'known' => (bool) $screen,
                    'preview' => $preview,
                    'playerSource' => $request->bearerToken() ? 'device' : 'web',
                    'liveStateUrl' => $screen ? url('/api/tv/'.$screen->screen_code.'/live-state') : null,
                    'orientation' => $screen ? ($screen->orientation ?: 'landscape') : 'landscape',
                    'token' => $displayToken,
                    'autoToken' => $displayToken,
                    'registerUrl' => url('/api/tv/register'),
                    'contentUrl' => $screen ? url('/api/tv/'.$screen->screen_code.'/content') : null,
                    'heartbeatUrl' => url('/api/tv/heartbeat'),
                    'acknowledgeUrl' => $screen ? url('/api/tv/'.$screen->screen_code.'/acknowledge') : null,
                    'pollInterval' => (int) config('signage.poll_interval_seconds'),
                    'heartbeatInterval' => (int) config('signage.heartbeat_interval_seconds'),
                    'defaultImageDuration' => (int) config('signage.default_image_duration'),
                    'offlineUrl' => url('/api/tv/offline'),
                ],
            ])
            ->header('Cache-Control', 'no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
