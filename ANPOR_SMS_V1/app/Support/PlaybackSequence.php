<?php

namespace App\Support;

use App\Models\Playlist;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Services\ContentResolver;
use Illuminate\Support\Carbon;

class PlaybackSequence
{
    /**
     * Schedule, current media, and a page of the playback loop.
     *
     * @return array<string, mixed>
     */
    public function snapshot(Screen $screen, ContentResolver $resolver, Carbon $at, int $offset = 0, int $limit = 20): array
    {
        $screen->loadMissing('lastMedia');
        $resolved = $resolver->resolve($screen, $at);
        $schedule = $resolved->assignment?->schedule ?? $resolved->assignment?->legacySchedule;
        $cycle = $this->cycle($resolved, $resolver);
        $anchored = false;

        if ($cycle !== [] && $screen->last_media_id && $at->diffInSeconds(now(), true) <= 120) {
            $rotated = $this->rotateToMedia($cycle, (int) $screen->last_media_id);
            if ((int) ($rotated[0]['media_id'] ?? 0) === (int) $screen->last_media_id) {
                $cycle = $rotated;
                $anchored = true;
            }
        }

        $kind = 'none';
        $scheduleName = null;
        $editUrl = null;

        if ($schedule) {
            $kind = 'schedule';
            $scheduleName = $schedule->name;
            $editUrl = route('schedules.edit', $schedule);
        } elseif ($resolved->playback === 'layout' && is_array($resolved->layout)) {
            $kind = 'layout';
            $scheduleName = $resolved->layout['name'] ?? 'Layout';
        } elseif ($resolved->playlist) {
            $kind = 'always';
        }

        $playlistName = null;
        if (count($resolved->overlapPlaylists) > 1) {
            $playlistName = collect($resolved->overlapPlaylists)->pluck('name')->implode(' + ');
        } elseif ($resolved->playlist) {
            $playlistName = $resolved->playlist->name;
        } elseif ($kind === 'layout') {
            $playlistName = $scheduleName;
        }

        $mediaName = $screen->lastMedia?->name;
        if (! $mediaName && isset($cycle[0]['name'])) {
            $mediaName = $cycle[0]['name'];
        }

        $displayName = trim((string) $screen->screen_name);
        if ($displayName === '') {
            $displayName = (string) $screen->screen_code;
        }

        $offset = min(2000, max(0, $offset));
        $limit = max(1, $limit);
        [$items, $cursor] = $this->playPage($screen, $resolver, $at, $resolved->switchAt, $cycle, $offset, $limit);

        return [
            'screen_id' => $screen->id,
            'display_name' => $displayName,
            'schedule_id' => $schedule?->id,
            'schedule_name' => $scheduleName,
            'schedule_kind' => $kind,
            'edit_url' => $editUrl,
            'playlist_name' => $playlistName,
            'pill_label' => $mediaName ?: ($playlistName ?: 'No content'),
            'media_name' => $mediaName,
            'anchored' => $anchored,
            'offset' => $offset,
            'from_index' => $items === [] ? 0 : $offset + 1,
            'to_index' => $items === [] ? 0 : $offset + count($items),
            'timespan' => $items === [] ? null : $items[0]['starts_at'].' - '.$cursor->format('H:i:s'),
            'items' => $items,
        ];
    }

    /**
     * Walk the playback clock. A later schedule slot replaces the loop that
     * was playing when this page started, at the moment that slot opens.
     *
     * @param  list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int, studio?: array<string, mixed>}>  $cycle
     * @return array{0: list<array<string, mixed>>, 1: Carbon}
     */
    private function playPage(Screen $screen, ContentResolver $resolver, Carbon $at, ?string $switchAt, array $cycle, int $offset, int $limit): array
    {
        $items = [];
        $cursor = $at->copy();
        if ($cycle === []) {
            return [$items, $cursor];
        }

        $skipped = 0;
        $guard = 0;
        $ceiling = $offset + $limit + 2;
        $firstWindow = true;

        while (count($items) < $limit && $guard < $ceiling) {
            $guard++;

            if (! $firstWindow) {
                $resolved = $resolver->resolve($screen, $cursor);
                $cycle = $this->cycle($resolved, $resolver);
                $switchAt = $resolved->switchAt;
                if ($cycle === []) {
                    break;
                }
            }
            $firstWindow = false;

            $boundary = $this->boundaryAfter($switchAt, $cursor);
            $count = count($cycle);
            $index = 0;
            $moved = false;

            while (count($items) < $limit) {
                $row = $cycle[$index % $count];
                $duration = max(1, (int) $row['duration']);
                $cut = false;

                if ($boundary) {
                    $remain = $boundary->getTimestamp() - $cursor->getTimestamp();
                    if ($remain <= 0) {
                        break;
                    }
                    if ($duration > $remain) {
                        $duration = $remain;
                        $cut = true;
                    }
                }

                if ($skipped < $offset) {
                    $skipped++;
                } else {
                    $items[] = [
                        'index' => $offset + count($items) + 1,
                        'name' => $row['name'],
                        'playlist' => $row['playlist'],
                        'type' => $row['type'],
                        'preview_url' => $row['preview_url'],
                        'starts_at' => $cursor->format('H:i:s'),
                        'duration' => $duration,
                        'studio' => is_array($row['studio'] ?? null) ? $row['studio'] : [],
                    ];
                }

                $cursor->addSeconds($duration);
                $moved = true;
                $index++;

                if ($cut || ($boundary && $cursor->getTimestamp() >= $boundary->getTimestamp())) {
                    break;
                }
            }

            if (! $moved || $boundary === null) {
                break;
            }
        }

        return [$items, $cursor];
    }

    private function boundaryAfter(?string $switchAt, Carbon $cursor): ?Carbon
    {
        if (! $switchAt) {
            return null;
        }

        $boundary = Carbon::parse($switchAt);
        if ($boundary->getTimestamp() <= $cursor->getTimestamp()) {
            return null;
        }

        return $boundary;
    }

    /**
     * @return list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>
     */
    private function cycle(\App\Support\ResolvedPlayback $resolved, ContentResolver $resolver): array
    {
        if ($resolved->playback === 'layout' && is_array($resolved->layout)) {
            $rows = [];
            foreach ($resolved->layout['zones'] ?? [] as $zone) {
                $zoneName = (string) ($zone['name'] ?? ($resolved->layout['name'] ?? 'Layout'));
                foreach ($zone['items'] ?? [] as $item) {
                    $duration = (int) ($item['duration_seconds'] ?? 0);
                    $rows[] = [
                        'media_id' => (int) ($item['media_id'] ?? 0),
                        'name' => (string) ($item['name'] ?? 'Media'),
                        'playlist' => $zoneName,
                        'type' => (string) ($item['type'] ?? 'image'),
                        'preview_url' => (string) ($item['url'] ?? ''),
                        'duration' => $duration > 0 ? $duration : 10,
                        'studio' => is_array($item['studio'] ?? null) ? $item['studio'] : [],
                    ];
                }
            }

            return $rows;
        }

        if (count($resolved->overlapPlaylists) > 1) {
            $lists = [];
            foreach ($resolved->overlapPlaylists as $playlist) {
                $lists[] = $this->rowsFromPlaylist($playlist, $resolver);
            }

            return $this->interleave($lists);
        }

        $rows = $resolved->playlist ? $this->rowsFromPlaylist($resolved->playlist, $resolver) : [];

        if (
            $resolved->defaultPlaylist
            && $resolved->playbackRule !== ScreenAssignment::RULE_OVERRIDE
            && $resolved->defaultPlaylist->id !== $resolved->playlist?->id
        ) {
            $base = $this->rowsFromPlaylist($resolved->defaultPlaylist, $resolver);
            $rows = $resolved->playbackRule === ScreenAssignment::RULE_PLAY_ONCE
                ? array_merge($rows, $base)
                : $this->interleave([$base, $rows]);
        }

        return $rows;
    }

    /**
     * @return list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>
     */
    private function rowsFromPlaylist(Playlist $playlist, ContentResolver $resolver): array
    {
        $rows = [];

        foreach ($resolver->playableItems($playlist) as $item) {
            $media = $item->media;
            if (! $media) {
                continue;
            }

            $duration = $item->playbackDuration();
            $rows[] = [
                'media_id' => $media->id,
                'name' => $media->name,
                'playlist' => $playlist->name,
                'type' => (string) $media->type,
                'preview_url' => $media->playbackUrl(),
                'duration' => $duration > 0 ? $duration : 10,
                'studio' => $media->studioPayload(),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>>  $lists
     * @return list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>
     */
    private function interleave(array $lists): array
    {
        $merged = [];
        $max = 0;
        foreach ($lists as $list) {
            $max = max($max, count($list));
        }

        for ($index = 0; $index < $max; $index++) {
            foreach ($lists as $list) {
                if (isset($list[$index])) {
                    $merged[] = $list[$index];
                }
            }
        }

        return $merged;
    }

    /**
     * @param  list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>  $cycle
     * @return list<array{media_id: int, name: string, playlist: string, type: string, preview_url: string, duration: int}>
     */
    private function rotateToMedia(array $cycle, int $mediaId): array
    {
        foreach ($cycle as $index => $row) {
            if ((int) $row['media_id'] === $mediaId) {
                return array_merge(array_slice($cycle, $index), array_slice($cycle, 0, $index));
            }
        }

        return $cycle;
    }
}
