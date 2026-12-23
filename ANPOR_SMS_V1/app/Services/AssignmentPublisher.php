<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Playlist;
use App\Models\Schedule;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\SettingsStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentPublisher
{
    public function __construct(private ContentResolver $resolver) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, ScreenAssignment>
     */
    public function publish(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data) {
            $playlist = $this->playlist($user, $data);
            $targets = $this->targets($data);
            $scheduled = $this->hasSchedule($data);
            $created = [];
            $changes = [];

            $hasVideo = false;
            $mediaIds = (array) ($data['media_ids'] ?? []);
            if (! empty($data['media_id'])) {
                $mediaIds[] = (int) $data['media_id'];
            }
            if (! empty($mediaIds)) {
                $hasVideo = Media::query()->whereIn('id', $mediaIds)->where('type', 'video')->exists();
            }

            $playbackRule = $data['playback_rule'] ?? null;
            if ($scheduled || ! $playbackRule) {
                // When scheduled or when no explicit rule is selected, always default to RULE_INTERLEAVE
                // so the playlist loops continuously for the entire time window alongside any default content!
                $playbackRule = ($scheduled) ? ScreenAssignment::RULE_INTERLEAVE : ($data['playback_rule'] ?? ScreenAssignment::RULE_INTERLEAVE);
            }

            $returnToDefault = isset($data['return_to_default']) ? (bool) $data['return_to_default'] : true;
            $isPriorityVideo = $hasVideo || ! empty($data['media_id']);

            foreach ($targets as $target) {
                $previous = $this->previousLabel($target);
                if (! $scheduled && $playbackRule === ScreenAssignment::RULE_OVERRIDE) {
                    $this->deactivateAlwaysOn($target);
                }

                $assignment = ScreenAssignment::query()->create([
                    'scope' => $target['scope'],
                    'zone_id' => $target['zone_id'] ?? null,
                    'branch_id' => $target['branch_id'],
                    'location_id' => $target['location_id'],
                    'screen_id' => $target['screen_id'],
                    'playlist_id' => $playlist->id,
                    'schedule_id' => $data['schedule_id'] ?? null,
                    'priority' => config('signage.scope_priority.'.$target['scope'], 50),
                    'playback_rule' => $playbackRule,
                    'return_to_default' => $returnToDefault,
                    'is_priority_video' => $isPriorityVideo,
                    'status' => ScreenAssignment::ACTIVE,
                    'assigned_by' => $user->id,
                    'published_at' => now(),
                ]);

                if ($scheduled) {
                    $repeat = strtolower((string) ($data['repeat'] ?? 'daily'));
                    if (! in_array($repeat, ['once', 'never', 'daily', 'weekly', 'monthly', 'yearly'], true)) {
                        $repeat = 'daily';
                    }
                    $once = in_array($repeat, ['once', 'never'], true);
                    $forever = $once ? false : ! empty($data['repeat_forever']);
                    $endDate = $forever ? null : (($data['end_date'] ?? null) ?: null);
                    if ($once && ! $endDate && ! empty($data['start_date'])) {
                        $endDate = $data['start_date'];
                    }

                    $repeatDays = null;
                    if ($repeat === 'weekly') {
                        $repeatDays = array_values(array_filter(array_map(
                            static fn ($day) => trim((string) $day),
                            (array) ($data['repeat_days'] ?? [])
                        ), static fn ($day) => in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true)));
                        if ($repeatDays === []) {
                            throw ValidationException::withMessages([
                                'repeat_days' => 'Select at least one day for a weekly repeat.',
                            ]);
                        }
                    }

                    $schedule = Schedule::query()->create([
                        'screen_assignment_id' => $assignment->id,
                        'name' => ($data['schedule_name'] ?? '') ?: $playlist->name,
                        'start_date' => ($data['start_date'] ?? null) ?: null,
                        'end_date' => $endDate,
                        'start_time' => ($data['start_time'] ?? null) ?: null,
                        'end_time' => ($data['end_time'] ?? null) ?: null,
                        'repeat' => $repeat,
                        'repeat_days' => $repeatDays,
                        'repeat_forever' => $forever,
                        'status' => Schedule::ACTIVE,
                        'created_by' => $user->id,
                    ]);
                    $assignment->update(['schedule_id' => $schedule->id]);
                    $assignment->setRelation('schedule', $schedule);
                }
                $created[] = $assignment;
                $changes[] = [
                    'target' => $target['label'],
                    'previous' => $previous,
                    'new' => $playlist->name,
                ];
            }

            if (! empty($data['schedule_id'])) {
                $uniqueScreenCount = ScreenAssignment::where('schedule_id', $data['schedule_id'])
                    ->where('status', 'active')
                    ->distinct('screen_id')
                    ->count('screen_id');
                Schedule::where('id', $data['schedule_id'])->update(['display_count' => $uniqueScreenCount]);
            }

            ActivityLogger::log(
                'assignment.published',
                $this->description($changes, $playlist->name),
                $created[0] ?? null,
                ['changes' => $changes, 'playlist_id' => $playlist->id]
            );

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function playlist(User $user, array $data): Playlist
    {
        $playlistIds = (array) ($data['playlist_ids'] ?? []);
        if (empty($playlistIds) && ! empty($data['playlist_id'])) {
            $playlistIds = [(int) $data['playlist_id']];
        }
        $playlistIds = array_values(array_filter(array_unique(array_map('intval', $playlistIds))));

        $mediaIds = (array) ($data['media_ids'] ?? []);
        if (empty($mediaIds) && ! empty($data['media_id'])) {
            $mediaIds = [(int) $data['media_id']];
        }
        $mediaIds = array_values(array_filter(array_unique(array_map('intval', $mediaIds))));

        $playlists = Playlist::query()->active()->whereIn('id', $playlistIds)->get();
        $mediaItems = Media::query()->active()->whereIn('id', $mediaIds)->get();

        if ($playlists->count() === 1 && $mediaItems->isEmpty()) {
            return $playlists->first();
        }

        if (! empty($data['schedule_id'])) {
            $sched = Schedule::find($data['schedule_id']);
            if ($sched) {
                $schedulePlaylist = $sched->defaultPlaylist
                    ?? $sched->items()->whereNotNull('playlist_id')->first()?->playlist
                    ?? Playlist::query()->active()->first();
                if ($schedulePlaylist) {
                    return $schedulePlaylist;
                }
            }
        }

        if ($playlists->isEmpty() && $mediaItems->isEmpty()) {
            throw ValidationException::withMessages([
                'playlist_id' => 'Choose at least one playlist, media file, or schedule.',
            ]);
        }

        $titleParts = [];
        foreach ($playlists as $pl) {
            $titleParts[] = $pl->name;
        }
        foreach ($mediaItems as $med) {
            $titleParts[] = $med->name;
        }
        $title = implode(' + ', $titleParts);
        if (strlen($title) > 120) {
            $title = count($playlists) . ' Playlists, ' . count($mediaItems) . ' Media items';
        }

        $combined = Playlist::query()->create([
            'name' => $title,
            'description' => 'Combined assignment playlist',
            'is_direct' => true,
            'status' => Playlist::ACTIVE,
            'created_by' => $user->id,
        ]);

        $order = 1;
        foreach ($playlists as $pl) {
            foreach ($pl->items()->orderBy('display_order')->get() as $item) {
                $combined->items()->create([
                    'media_id' => $item->media_id,
                    'display_order' => $order++,
                    'duration_seconds' => $item->duration_seconds,
                ]);
            }
        }

        $defaultImgDuration = SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration'));
        $customDuration = $data['image_duration'] ?? null;

        foreach ($mediaItems as $media) {
            $duration = $media->isImage() ? ($customDuration ?: $defaultImgDuration) : null;
            $combined->items()->create([
                'media_id' => $media->id,
                'display_order' => $order++,
                'duration_seconds' => $duration,
            ]);
        }

        return $combined;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array{scope: string, zone_id?: ?int, branch_id: ?int, location_id: ?int, screen_id: ?int, label: string}>
     */
    private function targets(array $data): array
    {
        $scope = $data['scope'];

        if ($scope === 'zone') {
            if (! empty($data['zone_id'])) {
                $zone = \App\Models\Zone::query()->findOrFail((int) $data['zone_id']);

                return [[
                    'scope' => 'zone',
                    'zone_id' => $zone->id,
                    'branch_id' => null,
                    'location_id' => null,
                    'screen_id' => null,
                    'label' => 'Zone: '.$zone->zone_name,
                ]];
            }

            // Entire Zone without specific zone_id => Broadcast across ALL zones!
            $zones = \App\Models\Zone::query()->active()->get();
            if ($zones->isNotEmpty()) {
                return $zones->map(function ($zone) {
                    return [
                        'scope' => 'zone',
                        'zone_id' => $zone->id,
                        'branch_id' => null,
                        'location_id' => null,
                        'screen_id' => null,
                        'label' => 'Zone: '.$zone->zone_name,
                    ];
                })->all();
            }

            return [[
                'scope' => 'zone',
                'zone_id' => null,
                'branch_id' => null,
                'location_id' => null,
                'screen_id' => null,
                'label' => 'All Zones',
            ]];
        }

        if ($scope === 'branch') {
            if (! empty($data['branch_id'])) {
                $branch = \App\Models\Branch::query()->findOrFail((int) $data['branch_id']);

                return [[
                    'scope' => 'branch',
                    'zone_id' => $branch->zone_id,
                    'branch_id' => $branch->id,
                    'location_id' => null,
                    'screen_id' => null,
                    'label' => $branch->branch_name,
                ]];
            }

            // Entire Branch without specific branch_id => Broadcast across ALL branches!
            $branches = \App\Models\Branch::query()->active()->get();
            if ($branches->isNotEmpty()) {
                return $branches->map(function ($branch) {
                    return [
                        'scope' => 'branch',
                        'zone_id' => $branch->zone_id,
                        'branch_id' => $branch->id,
                        'location_id' => null,
                        'screen_id' => null,
                        'label' => $branch->branch_name,
                    ];
                })->all();
            }

            return [[
                'scope' => 'branch',
                'zone_id' => null,
                'branch_id' => null,
                'location_id' => null,
                'screen_id' => null,
                'label' => 'All Branches',
            ]];
        }

        if ($scope === 'screens') {
            $ids = array_map('intval', (array) ($data['screen_ids'] ?? []));
            $ids = array_values(array_filter(array_unique($ids)));
            if ($ids === []) {
                throw ValidationException::withMessages([
                    'screen_ids' => 'Select at least one display.',
                ]);
            }

            $screens = Screen::query()->with(['branch.zone', 'location'])->whereIn('id', $ids)->get();
            if ($screens->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'screen_ids' => 'One or more displays could not be found.',
                ]);
            }

            return $screens->map(function (Screen $screen) {
                return [
                    'scope' => 'screen',
                    'zone_id' => $screen->branch?->zone_id,
                    'branch_id' => $screen->branch_id,
                    'location_id' => $screen->location_id,
                    'screen_id' => $screen->id,
                    'label' => $screen->screen_code,
                ];
            })->all();
        }

        // Single screen
        $screenId = (int) ($data['screen_id'] ?? 0);
        $screen = Screen::query()->with(['branch.zone', 'location'])->findOrFail($screenId);

        return [[
            'scope' => 'screen',
            'zone_id' => $screen->branch?->zone_id,
            'branch_id' => $screen->branch_id,
            'location_id' => $screen->location_id,
            'screen_id' => $screen->id,
            'label' => $screen->screen_code,
        ]];
    }

    private function location(int $locationId, int $branchId): \App\Models\Location
    {
        $location = \App\Models\Location::query()
            ->where('id', $locationId)
            ->where('branch_id', $branchId)
            ->first();

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => 'The location does not belong to the selected branch.',
            ]);
        }

        return $location;
    }

    /**
     * @param  array{scope: string, zone_id?: ?int, branch_id: ?int, location_id: ?int, screen_id: ?int}  $target
     */
    private function deactivateAlwaysOn(array $target): void
    {
        $query = ScreenAssignment::query()
            ->active()
            ->where('scope', $target['scope'])
            ->whereDoesntHave('schedule');

        if (! empty($target['zone_id']) && $target['scope'] === 'zone') {
            $query->where('zone_id', $target['zone_id']);
        } elseif (! empty($target['branch_id'])) {
            $query->where('branch_id', $target['branch_id']);
        }

        foreach (['location_id', 'screen_id'] as $column) {
            if ($target[$column] === null) {
                $query->whereNull($column);
            } else {
                $query->where($column, $target[$column]);
            }
        }

        $query->update(['status' => ScreenAssignment::INACTIVE]);
    }

    /**
     * @param  array{scope: string, screen_id: ?int, location_id: ?int, branch_id: int}  $target
     */
    private function previousLabel(array $target): string
    {
        if ($target['scope'] !== 'screen' || ! $target['screen_id']) {
            return 'Previous assignment';
        }

        $screen = Screen::query()->find($target['screen_id']);
        if (! $screen) {
            return 'No content';
        }

        return $this->resolver->currentLabel($screen);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hasSchedule(array $data): bool
    {
        return ! empty($data['start_date'] ?? null)
            || ! empty($data['end_date'] ?? null)
            || ! empty($data['start_time'] ?? null)
            || ! empty($data['end_time'] ?? null);
    }

    /**
     * @param  array<int, array{target: string, previous: string, new: string}>  $changes
     */
    private function description(array $changes, string $playlist): string
    {
        if (count($changes) === 1) {
            return 'Changed content on '.$changes[0]['target'].' from "'.$changes[0]['previous'].'" to "'.$playlist.'".';
        }

        return 'Published "'.$playlist.'" to '.count($changes).' targets.';
    }
}
