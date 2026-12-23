<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Location;
use App\Models\Media;
use App\Models\Screen;
use App\Support\SettingsStore;

use App\Models\Playlist;
use App\Models\Schedule;
use App\Services\ContentResolver;

class DashboardController extends Controller
{
    public function __invoke(ContentResolver $resolver)
    {
        $cutoffSeconds = SettingsStore::int('offline_after_seconds', (int) config('signage.offline_after_seconds'));
        $cutoff = now()->subSeconds($cutoffSeconds);

        // Screen list with now-playing labels matching Displays module
        $screens = Screen::query()
            ->with(['branch.zone', 'location'])
            ->orderBy('screen_code')
            ->get();

        $labels = $resolver->labelsFor($screens);

        $totalScreens = $screens->count();
        $onlineScreens = 0;
        $offlineScreens = 0;
        $neverScreens = 0;
        $publishedScreens = 0;
        $notPublishedScreens = 0;

        $displayList = $screens->map(function (Screen $screen) use (
            $labels,
            $cutoff,
            &$onlineScreens,
            &$offlineScreens,
            &$neverScreens,
            &$publishedScreens,
            &$notPublishedScreens
        ) {
            $isOnline = $screen->last_seen_at && $screen->last_seen_at >= $cutoff;
            if ($isOnline) {
                $onlineScreens++;
            } elseif ($screen->last_seen_at) {
                $offlineScreens++;
            } else {
                $neverScreens++;
            }

            $nowPlaying = $labels[$screen->id] ?? 'No content';
            $hasContent = $nowPlaying !== 'Unavailable' && $nowPlaying !== 'No content';
            $isPublished = $hasContent;

            if ($isPublished) {
                $publishedScreens++;
            } else {
                $notPublishedScreens++;
            }

            $liveLabel = $isOnline
                ? 'Live'
                : 'Offline';

            return [
                'id' => $screen->id,
                'screen_code' => $screen->screen_code,
                'screen_name' => $screen->screen_name,
                'zone_name' => $screen->branch?->zone?->zone_name,
                'branch_name' => $screen->branch?->branch_name,
                'location_name' => $screen->location?->location_name,
                'is_online' => $isOnline,
                'live_label' => $liveLabel,
                'now_playing' => $nowPlaying,
                'is_published' => $isPublished,
                'screen' => $screen,
            ];
        });

        $notLiveScreens = $offlineScreens + $neverScreens;
        $livePercentage = $totalScreens > 0 ? round(($onlineScreens / $totalScreens) * 100, 1) : 0;
        $publishPercentage = $totalScreens > 0 ? round(($publishedScreens / $totalScreens) * 100, 1) : 0;

        $displayStats = [
            'total' => $totalScreens,
            'live' => $onlineScreens,
            'not_live' => $notLiveScreens,
            'live_percentage' => $livePercentage,
            'published' => $publishedScreens,
            'not_published' => $notPublishedScreens,
            'publish_percentage' => $publishPercentage,
        ];

        $cards = [
            'zones' => \App\Models\Zone::query()->count(),
            'branches' => Branch::query()->count(),
            'locations' => Location::query()->count(),
            'screens' => $totalScreens,
            'online' => $onlineScreens,
            'offline' => $offlineScreens,
            'never' => $neverScreens,
            'media' => Media::query()->count(),
            'playlists' => Playlist::query()->where('is_direct', false)->count(),
            'schedules' => Schedule::query()->active()->count(),
        ];

        // Playlists for summary card
        $playlists = Playlist::query()
            ->where('is_direct', false)
            ->withCount(['items', 'assignments'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        // Media items for summary card. Skip studio layout JSON — it is large and unused here.
        $mediaItems = Media::query()
            ->select([
                'id', 'uuid', 'name', 'type', 'mime_type', 'disk', 'file_path',
                'file_size', 'status', 'updated_at', 'created_at',
            ])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        // Schedules for summary card
        $schedules = Schedule::query()
            ->active()
            ->with(['screenAssignment.screen:id,screen_code'])
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'cards',
            'displayStats',
            'displayList',
            'playlists',
            'mediaItems',
            'schedules'
        ));
    }
}
