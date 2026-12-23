<?php

namespace App\Support;

use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Services\ContentResolver;
use Illuminate\Support\Collection;

class ResolvedPlayback
{
    public function __construct(
        public string $playback,
        public ?string $reason,
        public ?ScreenAssignment $assignment,
        public ?Playlist $playlist,
        public string $version,
        public ?Playlist $defaultPlaylist = null,
        public ?string $playbackRule = null,
    ) {}

    /**
     * Every playlist that shares this moment on the screen.
     *
     * @var list<Playlist>
     */
    public array $overlapPlaylists = [];

    public ?string $switchAt = null;

    public bool $cacheableForUnchangedPoll = false;

    /**
     * Multi-zone layout currently assigned to the screen.
     *
     * @var array<string, mixed>|null
     */
    public ?array $layout = null;

    public static function disabled(Screen $screen, string $reason): self
    {
        return new self('disabled', $reason, null, null, self::hash($screen, 'disabled', $reason, null, null));
    }

    public static function empty(Screen $screen): self
    {
        return new self('empty', null, null, null, self::hash($screen, 'empty', null, null, null));
    }

    /**
     * @param  array<string, mixed>  $layout
     */
    public static function layoutPlaying(Screen $screen, ScreenAssignment $assignment, array $layout): self
    {
        $playback = new self('layout', null, $assignment, null, 'pending');
        $playback->layout = $layout;
        $playback->version = self::hash($screen, 'layout', null, $assignment, null, null, null, [], null, $layout);

        return $playback;
    }

    public static function playing(Screen $screen, ?ScreenAssignment $assignment, Playlist $playlist, ?string $switchAt = null): self
    {
        $playback = new self(
            'playing',
            null,
            $assignment,
            $playlist,
            self::hash($screen, 'playing', null, $assignment, $playlist, null, null, [], $switchAt)
        );
        $playback->switchAt = $switchAt;

        return $playback;
    }

    public static function composite(
        Screen $screen,
        ScreenAssignment $assignment,
        Playlist $assignedPlaylist,
        Playlist $defaultPlaylist,
        string $playbackRule,
        ?string $switchAt = null,
    ): self {
        $playback = new self(
            'playing',
            null,
            $assignment,
            $assignedPlaylist,
            self::hash($screen, 'playing', null, $assignment, $assignedPlaylist, $defaultPlaylist, $playbackRule, [], $switchAt),
            $defaultPlaylist,
            $playbackRule
        );
        $playback->switchAt = $switchAt;

        return $playback;
    }

    /**
     * Two or more schedule windows are open, so their media plays in turn.
     *
     * @param  Collection<int, Playlist>  $playlists
     */
    public static function overlapping(Screen $screen, ScreenAssignment $assignment, Collection $playlists, ?string $switchAt = null): self
    {
        $primary = $playlists->first();
        $playback = new self(
            'playing',
            null,
            $assignment,
            $primary,
            'pending',
            null,
            ScreenAssignment::RULE_INTERLEAVE,
        );
        $playback->overlapPlaylists = $playlists->values()->all();
        $playback->switchAt = $switchAt;
        $playback->version = self::hash(
            $screen,
            'playing',
            null,
            $assignment,
            $primary,
            null,
            ScreenAssignment::RULE_INTERLEAVE,
            $playback->overlapPlaylists,
            $switchAt
        );

        return $playback;
    }

    /**
     * @return array<string, mixed>
     */
    public function toContentArray(Screen $screen, ContentResolver $resolver): array
    {
        $isOperating = $screen->isOperatingNow();
        $playbackState = $isOperating ? $this->playback : 'standby';
        $reason = $isOperating ? $this->reason : 'Display is scheduled in sleep/standby mode';

        $screenVol = $screen->volume !== null ? max(0, min(100, (int) $screen->volume)) : 100;
        $screenAudio = $screen->audio_enabled !== null ? (bool) $screen->audio_enabled : true;

        return [
            'changed' => true,
            'playback' => $playbackState,
            'reason' => $reason,
            'version' => $this->version,
            'server_time' => now()->toIso8601String(),
            'poll_interval_seconds' => (int) config('signage.poll_interval_seconds'),
            'heartbeat_interval_seconds' => (int) config('signage.heartbeat_interval_seconds'),
            'active_until' => $this->activeUntil(),
            'screen' => [
                'code' => $screen->screen_code,
                'name' => $screen->screen_name,
                'orientation' => $screen->orientation,
                'audio_enabled' => $screenAudio,
                'volume' => $screenVol,
                'is_powered_on' => (bool) $screen->is_powered_on,
                'power_schedule_enabled' => (bool) $screen->power_schedule_enabled,
                'power_on_time' => (string) ($screen->power_on_time ?? '06:00'),
                'power_off_time' => (string) ($screen->power_off_time ?? '23:00'),
                'is_operating' => $isOperating,
            ],
            'assignment_id' => $this->assignment?->id,
            'playlist' => $this->playback === 'layout' ? null : $this->playlistPayload($resolver),
            'layout' => $this->layout,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function playlistPayload(ContentResolver $resolver): ?array
    {
        if (! $this->playlist) {
            return null;
        }

        if (count($this->overlapPlaylists) > 1) {
            $lists = array_map(
                fn (Playlist $playlist) => $this->itemPayloads($resolver, $playlist),
                $this->overlapPlaylists
            );

            return [
                'id' => $this->playlist->id,
                'name' => collect($this->overlapPlaylists)->pluck('name')->implode(' + '),
                'is_composite' => true,
                'has_default_playlist' => false,
                'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
                'updated_at' => $this->playlist->updated_at?->toIso8601String(),
                'items' => $this->interleave($lists),
            ];
        }

        $assignedItems = $resolver->playableItems($this->playlist)->map(function (PlaylistItem $item) {
            $isAssigned = $this->defaultPlaylist !== null;

            return [
                'id' => $item->id,
                'media_id' => $item->media_id,
                'name' => $item->media->name,
                'type' => $item->media->type,
                'mime_type' => $item->media->mime_type,
                'url' => $item->media->playbackUrl(),
                'duration_seconds' => $item->media->isVideo() && ! $item->duration_seconds
                    ? ($item->media->duration_seconds ?: null)
                    : $item->playbackDuration(),
                'studio' => $item->media->studioPayload(),
                'is_assigned_video' => $isAssigned,
                'assignment_id' => $this->assignment?->id,
                'playback_rule' => $this->playbackRule ?? $this->assignment?->playback_rule,
                'play_once' => ($this->assignment?->schedule === null)
                    && ($this->playbackRule ?? $this->assignment?->playback_rule) === ScreenAssignment::RULE_PLAY_ONCE,
            ];
        })->values()->all();

        if ($this->defaultPlaylist) {
            $defaultItems = $resolver->playableItems($this->defaultPlaylist)->map(function (PlaylistItem $item) {
                return [
                    'id' => $item->id,
                    'media_id' => $item->media_id,
                    'name' => $item->media->name,
                    'type' => $item->media->type,
                    'mime_type' => $item->media->mime_type,
                    'url' => $item->media->playbackUrl(),
                    'duration_seconds' => $item->media->isVideo() && ! $item->duration_seconds
                        ? ($item->media->duration_seconds ?: null)
                        : $item->playbackDuration(),
                    'studio' => $item->media->studioPayload(),
                    'is_default_playlist' => true,
                    'default_playlist_id' => $this->defaultPlaylist->id,
                    'play_once' => false,
                ];
            })->values()->all();

            // Default keeps its order. Each scheduled clip is inserted after the
            // matching default clip: a, x, b, y, then the rest of the default loop.
            // A play-once video still leads, then the default loop continues.
            $allItems = $this->playbackRule === ScreenAssignment::RULE_PLAY_ONCE
                ? array_merge($assignedItems, $defaultItems)
                : $this->interleave([$defaultItems, $assignedItems]);

            return [
                'id' => $this->playlist->id,
                'name' => $this->playlist->name,
                'is_composite' => true,
                'has_default_playlist' => true,
                'default_playlist_name' => $this->defaultPlaylist->name,
                'playback_rule' => $this->playbackRule,
                'updated_at' => $this->playlist->updated_at?->toIso8601String(),
                'items' => $allItems,
            ];
        }

        return [
            'id' => $this->playlist->id,
            'name' => $this->playlist->name,
            'is_composite' => false,
            'has_default_playlist' => false,
            'updated_at' => $this->playlist->updated_at?->toIso8601String(),
            'items' => $assignedItems,
        ];
    }

    public function activeUntil(): ?string
    {
        if ($this->switchAt) {
            return $this->switchAt;
        }

        $schedule = $this->assignment?->schedule ?? $this->assignment?->legacySchedule;
        $end = $schedule?->windowEnd();

        return $end?->toIso8601String();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function itemPayloads(ContentResolver $resolver, Playlist $playlist): array
    {
        return $resolver->playableItems($playlist)->map(function (PlaylistItem $item) {
            return [
                'id' => $item->id,
                'media_id' => $item->media_id,
                'name' => $item->media->name,
                'type' => $item->media->type,
                'mime_type' => $item->media->mime_type,
                'url' => $item->media->playbackUrl(),
                'duration_seconds' => $item->media->isVideo() && ! $item->duration_seconds
                    ? ($item->media->duration_seconds ?: null)
                    : $item->playbackDuration(),
                'studio' => $item->media->studioPayload(),
                'is_assigned_video' => false,
                'assignment_id' => $this->assignment?->id,
                'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
                'play_once' => false,
            ];
        })->values()->all();
    }

    /**
     * Take one item from each playlist in turn so both stay on screen
     * for the whole overlap, then repeat.
     *
     * @param  list<list<array<string, mixed>>>  $lists
     * @return list<array<string, mixed>>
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

    private static function hash(
        Screen $screen,
        string $playback,
        ?string $reason,
        ?ScreenAssignment $assignment,
        ?Playlist $playlist,
        ?Playlist $defaultPlaylist = null,
        ?string $playbackRule = null,
        array $overlapPlaylists = [],
        ?string $switchAt = null,
        ?array $layout = null,
    ): string {
        $items = [];
        if ($playlist) {
            $playlist->loadMissing('items.media');
            $items = $playlist->items->map(fn (PlaylistItem $item) => [
                $item->id,
                $item->media_id,
                $item->display_order,
                $item->duration_seconds,
                $item->media?->updated_at?->timestamp,
                $item->media?->status,
            ])->all();
        }

        $defaultItems = [];
        if ($defaultPlaylist) {
            $defaultPlaylist->loadMissing('items.media');
            $defaultItems = $defaultPlaylist->items->map(fn (PlaylistItem $item) => [
                $item->id,
                $item->media_id,
                $item->display_order,
                $item->duration_seconds,
                $item->media?->updated_at?->timestamp,
                $item->media?->status,
            ])->all();
        }

        $overlap = [];
        foreach ($overlapPlaylists as $overlapPlaylist) {
            $overlapPlaylist->loadMissing('items.media');
            $overlap[] = [
                $overlapPlaylist->id,
                $overlapPlaylist->updated_at?->timestamp,
                $overlapPlaylist->items->map(fn (PlaylistItem $item) => [
                    $item->id,
                    $item->media_id,
                    $item->display_order,
                    $item->duration_seconds,
                    $item->media?->updated_at?->timestamp,
                    $item->media?->status,
                ])->all(),
            ];
        }

        return hash('sha256', json_encode([
            'screen' => $screen->id,
            'playback' => $playback,
            'reason' => $reason,
            'assignment' => $assignment?->id,
            'published' => $assignment?->published_at?->timestamp,
            'playlist' => $playlist?->id,
            'playlist_updated' => $playlist?->updated_at?->timestamp,
            'default_playlist' => $defaultPlaylist?->id,
            'playback_rule' => $playbackRule,
            'active_until' => $assignment ? ($assignment->schedule ?? $assignment->legacySchedule)?->windowEnd()?->timestamp : null,
            'audio' => $screen->audio_enabled !== null ? (bool) $screen->audio_enabled : true,
            'volume' => $screen->volume !== null ? max(0, min(100, (int) $screen->volume)) : 100,
            'is_operating' => $screen->isOperatingNow(),
            'is_powered_on' => (bool) $screen->is_powered_on,
            'power_schedule_enabled' => (bool) $screen->power_schedule_enabled,
            'power_on_time' => (string) ($screen->power_on_time ?? '06:00'),
            'power_off_time' => (string) ($screen->power_off_time ?? '23:00'),
            'orientation' => $screen->orientation,
            'items' => $items,
            'default_items' => $defaultItems,
            'overlap' => $overlap,
            'switch_at' => $switchAt,
            'layout' => $layout,
        ]));
    }
}
