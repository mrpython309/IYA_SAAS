<?php

namespace App\Services;

use App\Models\Layout;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Schedule;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Support\ResolvedPlayback;
use App\Support\SettingsStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ContentResolver
{
    public function resolve(Screen $screen, ?Carbon $at = null): ResolvedPlayback
    {
        $at ??= now();
        $screen->loadMissing(['branch', 'location']);

        if (! $screen->isActive()) {
            return ResolvedPlayback::disabled($screen, 'screen_inactive');
        }

        if (! $screen->branch || ! $screen->branch->isActive()) {
            return ResolvedPlayback::disabled($screen, 'branch_inactive');
        }

        if (! $screen->location || ! $screen->location->isActive()) {
            return ResolvedPlayback::disabled($screen, 'location_inactive');
        }

        $assignments = $this->assignmentsFor($screen);
        $playback = $this->resolveAssignments($screen, $assignments, $at);
        // Clock-driven assignments must run the resolver, even outside their window.
        $playback->cacheableForUnchangedPoll = $playback->playback === 'playing'
            && $playback->assignment !== null
            && $playback->assignment->playback_rule !== ScreenAssignment::RULE_PLAY_ONCE
            && ! $assignments->contains(fn (ScreenAssignment $assignment) =>
                $assignment->schedule !== null || $assignment->legacySchedule !== null
            );

        return $playback;
    }

    /** @param Collection<int, ScreenAssignment> $assignments */
    private function resolveAssignments(Screen $screen, Collection $assignments, Carbon $at): ResolvedPlayback
    {
        $eligible = $this->eligibleAssignments($assignments, $at);
        $assignment = $this->chosenAssignment($eligible);
        $switchAt = $this->earlierInstant(
            $this->layoutHandoffAt($eligible, $at),
            $this->nextBoundaryAt($assignments, $at)?->toIso8601String()
        );

        if ($assignment && $this->isLayoutAssignment($assignment)) {
            $playback = ResolvedPlayback::layoutPlaying(
                $screen,
                $assignment,
                $this->layoutPlaybackPayload($assignment->layout)
            );
            $playback->switchAt = $switchAt;

            return $playback;
        }

        if (! $assignment || ! $assignment->playlist) {
            $fallback = $this->resolveDefaultPlaylist($screen, $assignment);
            if ($fallback) {
                return ResolvedPlayback::playing($screen, null, $fallback, $switchAt);
            }

            return ResolvedPlayback::empty($screen);
        }

        $together = $this->overlappingPlaylists($eligible, $at);
        if ($together->count() > 1) {
            $base = $this->weaveBase($assignment, $screen);
            if ($base && ! $together->contains(fn (Playlist $playlist) => (int) $playlist->id === (int) $base->id)) {
                $together->prepend($base);
            }

            return ResolvedPlayback::overlapping($screen, $assignment, $together, $switchAt);
        }

        $rule = $assignment->playback_rule ?? ScreenAssignment::RULE_INTERLEAVE;
        $defaultPlaylist = $rule === ScreenAssignment::RULE_OVERRIDE
            ? null
            : $this->weaveBase($assignment, $screen);
        $playingId = (int) ($assignment->playlist?->id ?? $assignment->playlist_id);

        if ($defaultPlaylist && (int) $defaultPlaylist->id !== $playingId) {
            return ResolvedPlayback::composite(
                $screen,
                $assignment,
                $assignment->playlist,
                $defaultPlaylist,
                $rule,
                $switchAt
            );
        }

        return ResolvedPlayback::playing($screen, $assignment, $assignment->playlist, $switchAt);
    }

    public function winningAssignment(Screen $screen): ?ScreenAssignment
    {
        return $this->chosenAssignment($this->eligibleAssignments($this->assignmentsFor($screen)));
    }

    /**
     * Assignments that can reach this screen, including branch and zone rows.
     *
     * @return Collection<int, ScreenAssignment>
     */
    private function assignmentsFor(Screen $screen): Collection
    {
        return ScreenAssignment::query()
            ->active()
            ->with([
                'playlist.items.media',
                'layout',
                'schedule.items.playlist.items.media',
                'schedule.defaultPlaylist.items.media',
                'legacySchedule.items.playlist.items.media',
            ])
            ->where(function ($query) use ($screen) {
                $query->where(function ($query) use ($screen) {
                    $query->where('scope', 'screen')->where('screen_id', $screen->id);
                })->orWhere(function ($query) use ($screen) {
                    $query->where('scope', 'location')
                        ->where('location_id', $screen->location_id)
                        ->whereNull('screen_id');
                })->orWhere(function ($query) use ($screen) {
                    $query->where('scope', 'branch')
                        ->where(function ($b) use ($screen) {
                            $b->where('branch_id', $screen->branch_id)
                                ->orWhereNull('branch_id');
                        })
                        ->whereNull('location_id')
                        ->whereNull('screen_id');
                })->orWhere(function ($query) use ($screen) {
                    $zoneId = $screen->branch?->zone_id;
                    $query->where('scope', 'zone')
                        ->where(function ($z) use ($zoneId) {
                            if ($zoneId) {
                                $z->where('zone_id', $zoneId)->orWhereNull('zone_id');
                            } else {
                                $z->whereNull('zone_id');
                            }
                        })
                        ->whereNull('branch_id')
                        ->whereNull('screen_id');
                })->orWhere(function ($query) {
                    $query->whereIn('scope', ['all', 'company', 'global']);
                });
            })
            ->get();
    }

    /**
     * Now-playing names for a list of screens, loaded in one pass.
     *
     * @param  iterable<int, Screen>  $screens
     * @return array<int, string>
     */
    public function labelsFor(iterable $screens): array
    {
        return array_map(fn (array $labels) => $labels['now_playing'], $this->displayLabelsFor($screens));
    }

    /**
     * @param  iterable<int, Screen>  $screens
     * @return array<int, array{now_playing: string, schedule_name: ?string}>
     */
    public function displayLabelsFor(iterable $screens): array
    {
        if ($screens instanceof \Illuminate\Contracts\Pagination\Paginator) {
            $screens = collect($screens->items());
        }

        $screens = collect($screens)->filter()->values();
        $labels = [];

        if ($screens->isEmpty()) {
            return $labels;
        }

        $pool = $this->labelAssignmentPool();

        foreach ($screens as $screen) {
            $screen->loadMissing(['branch', 'location']);

            $matched = $pool->filter(
                fn (ScreenAssignment $assignment) => $this->assignmentMatchesScreen($assignment, $screen)
            );
            $available = $screen->isActive() && $screen->branch?->isActive() && $screen->location?->isActive();
            $eligible = $available ? $this->eligibleAssignments($matched) : collect();
            $chosen = $this->chosenAssignment($eligible);

            $labels[$screen->id] = [
                'now_playing' => $available ? 'No content' : 'Unavailable',
                'schedule_name' => $this->assignedScheduleName($matched, $chosen),
            ];

            if (! $available) {
                continue;
            }

            if ($chosen && $this->isLayoutAssignment($chosen)) {
                $mediaName = null;
                if ($screen->last_media_id) {
                    $screen->loadMissing('lastMedia');
                    if ($screen->lastMedia && $screen->lastMedia->isActive()) {
                        $mediaName = $screen->lastMedia->name;
                    }
                }
                $labels[$screen->id]['now_playing'] = $mediaName ?: $chosen->layout->name;

                continue;
            }

            if (! $chosen?->playlist) {
                continue;
            }

            $together = $this->overlappingPlaylists($eligible);
            if ($together->count() > 1) {
                $mediaName = null;
                if ($screen->last_media_id) {
                    $screen->loadMissing('lastMedia');
                    if ($screen->lastMedia && $screen->lastMedia->isActive()) {
                        $mediaName = $screen->lastMedia->name;
                    }
                }
                if (! $mediaName) {
                    $mediaName = $together->pluck('name')->implode(' + ');
                }
                $labels[$screen->id]['now_playing'] = $mediaName;

                continue;
            }

            $mediaName = null;
            if ($screen->last_media_id) {
                $screen->loadMissing('lastMedia');
                if ($screen->lastMedia && $screen->lastMedia->isActive()) {
                    $mediaName = $screen->lastMedia->name;
                }
            }

            if (! $mediaName) {
                $items = $this->playableItems($chosen->playlist);
                if ($items->isNotEmpty()) {
                    $totalDuration = (int) $items->sum(fn ($it) => max(1, $it->playbackDuration()));
                    if ($totalDuration > 0) {
                        $offset = now()->timestamp % $totalDuration;
                        foreach ($items as $it) {
                            $dur = max(1, $it->playbackDuration());
                            if ($offset < $dur) {
                                $mediaName = $it->media?->name;
                                break;
                            }
                            $offset -= $dur;
                        }
                    }
                    $mediaName ??= $items->first()->media?->name;
                }
            }

            $labels[$screen->id]['now_playing'] = $mediaName ?: ($chosen->playlist->name ?? 'No content');
        }

        return $labels;
    }

    /**
     * Prefer the schedule currently in effect, then the assigned schedule with
     * the highest existing playback precedence when no schedule window is open.
     */
    private function assignedScheduleName(Collection $assignments, ?ScreenAssignment $chosen): ?string
    {
        $schedule = $chosen?->effective_schedule;
        if ($schedule?->isActive()) {
            return $schedule->name;
        }

        return $this->prefer($assignments->filter(
            fn (ScreenAssignment $assignment) => $assignment->isActive() && $assignment->effective_schedule?->isActive()
        ))?->effective_schedule?->name;
    }


    /**
     * Schedules that are inside their window right now.
     * One screen keeps a single always-on playlist, but every scheduled playlist
     * that is active at this moment plays together.
     *
     * @param  Collection<int, ScreenAssignment>  $assignments
     * @return Collection<int, ScreenAssignment>
     */
    private function eligibleAssignments(Collection $assignments, ?Carbon $at = null): Collection
    {
        $at ??= now();
        // Retirement follows the real clock. A sequence preview must not
        // turn assignments off just because the chosen time is in the past.
        $this->retireExpiredOnce($assignments, now());

        return $assignments->filter(function (ScreenAssignment $assignment) use ($at) {
            if ($this->isLayoutAssignment($assignment)) {
                $assignment->setRelation('playingPlaylists', collect());

                return true;
            }

            $playlists = $this->playlistsActiveAt($assignment, $at);
            if ($playlists->isEmpty()) {
                return false;
            }

            $assignment->setRelation('playlist', $playlists->first());
            $assignment->setRelation('playingPlaylists', $playlists);

            return true;
        })->values();
    }

    /**
     * A playlist that is inside its window keeps playing until its stop time.
     * Assigning a layout does not cut that window short. The layout is the
     * screen's display once no schedule window is open.
     *
     * @param  Collection<int, ScreenAssignment>  $eligible
     */
    private function chosenAssignment(Collection $eligible): ?ScreenAssignment
    {
        $scheduled = $eligible->filter(function (ScreenAssignment $assignment) {
            return ! $this->isLayoutAssignment($assignment)
                && ($assignment->schedule !== null || $assignment->legacySchedule !== null);
        });

        $playing = $this->prefer($scheduled);
        if ($playing) {
            return $playing;
        }

        $layout = $this->prefer($eligible->filter(
            fn (ScreenAssignment $assignment) => $this->isLayoutAssignment($assignment)
        ));

        if ($layout) {
            return $layout;
        }

        return $this->prefer($eligible->filter(function (ScreenAssignment $assignment) {
            return $assignment->schedule === null && $assignment->legacySchedule === null;
        }));
    }

    /**
     * When a layout is waiting behind an open playlist window, hand the screen
     * over at that window's stop time.
     *
     * @param  Collection<int, ScreenAssignment>  $eligible
     */
    private function layoutHandoffAt(Collection $eligible, ?Carbon $at = null): ?string
    {
        $waiting = $eligible->contains(
            fn (ScreenAssignment $assignment) => $this->isLayoutAssignment($assignment)
        );

        if (! $waiting) {
            return null;
        }

        return $this->soonestWindowEnd($eligible, $at ?? now());
    }

    /**
     * Playlists from every schedule window that is open now, earliest start first.
     *
     * @param  Collection<int, ScreenAssignment>  $eligible
     * @return Collection<int, Playlist>
     */
    private function overlappingPlaylists(Collection $eligible, ?Carbon $at = null): Collection
    {
        $at ??= now();
        $scheduled = $eligible->filter(function (ScreenAssignment $assignment) {
            return $assignment->schedule !== null || $assignment->legacySchedule !== null;
        });

        if ($scheduled->isEmpty()) {
            return collect();
        }

        return $scheduled
            ->sortBy(fn (ScreenAssignment $assignment) => $this->overlapSortKey($assignment, $at))
            ->flatMap(function (ScreenAssignment $assignment) {
                $playlists = $assignment->getRelation('playingPlaylists');

                return $playlists instanceof Collection ? $playlists : collect([$assignment->playlist]);
            })
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * The next stop among the windows that are playing, one second after the clock
     * so the screen drops a playlist as soon as its stop time has passed.
     *
     * @param  Collection<int, ScreenAssignment>  $eligible
     */
    private function soonestWindowEnd(Collection $eligible, Carbon $now): ?string
    {
        $soonest = null;

        foreach ($eligible as $assignment) {
            if ($assignment->schedule === null && $assignment->legacySchedule === null) {
                continue;
            }

            $end = $this->windowEndAt($assignment, $now);
            if ($end && ($soonest === null || $end->lt($soonest))) {
                $soonest = $end;
            }
        }

        return $soonest?->toIso8601String();
    }

    private function windowEndAt(ScreenAssignment $assignment, Carbon $now): ?Carbon
    {
        $schedule = $assignment->schedule ?? $assignment->legacySchedule;
        if (! $schedule) {
            return null;
        }

        $soonest = null;
        if ($schedule->items->isNotEmpty()) {
            foreach ($schedule->items as $item) {
                if (! $item->isActiveAt($now) || ! $item->end_time) {
                    continue;
                }

                $end = $this->clockEnd($now, (string) $item->end_time);
                if ($soonest === null || $end->lt($soonest)) {
                    $soonest = $end;
                }
            }

            return $soonest;
        }

        if (! $schedule->end_time) {
            return null;
        }

        return $this->clockEnd($now, (string) $schedule->end_time);
    }

    private function clockEnd(Carbon $now, string $endTime): Carbon
    {
        $endTime = strlen($endTime) === 5 ? $endTime.':00' : $endTime;
        $end = Carbon::parse($now->toDateString().' '.$endTime)->addSecond();
        if ($end->lessThanOrEqualTo($now)) {
            $end->addDay();
        }

        return $end;
    }

    /**
     * The default loop that a scheduled playlist is woven into.
     * While that default filler is already what is on screen, nothing is woven in.
     */
    private function weaveBase(ScreenAssignment $assignment, Screen $screen): ?Playlist
    {
        if (($assignment->playback_rule ?? ScreenAssignment::RULE_INTERLEAVE) === ScreenAssignment::RULE_OVERRIDE) {
            return null;
        }

        $schedule = $assignment->schedule ?? $assignment->legacySchedule;
        $playing = $assignment->getRelation('playingPlaylists');
        $playingIds = $playing instanceof Collection
            ? $playing->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [(int) $assignment->playlist_id];

        if (
            $schedule?->default_playlist_id
            && count($playingIds) === 1
            && (int) $playingIds[0] === (int) $schedule->default_playlist_id
        ) {
            return null;
        }

        if ($schedule?->defaultPlaylist && $schedule->defaultPlaylist->isActive()) {
            $defaultId = (int) $schedule->default_playlist_id;
            if (! in_array($defaultId, $playingIds, true) && $this->playableItems($schedule->defaultPlaylist)->isNotEmpty()) {
                return $schedule->defaultPlaylist;
            }
        }

        $base = $this->resolveDefaultPlaylist($screen, $assignment);
        if ($base && ! in_array((int) $base->id, $playingIds, true) && $this->playableItems($base)->isNotEmpty()) {
            return $base;
        }

        return null;
    }

    /**
     * Next clock time the TV must reload: a window opening, or the open window closing.
     *
     * @param  Collection<int, ScreenAssignment>  $assignments
     */
    private function nextBoundaryAt(Collection $assignments, Carbon $now): ?Carbon
    {
        $soonest = null;

        foreach ($assignments as $assignment) {
            foreach ($this->boundariesFor($assignment, $now) as $moment) {
                if ($moment->greaterThan($now) && ($soonest === null || $moment->lt($soonest))) {
                    $soonest = $moment;
                }
            }
        }

        return $soonest;
    }

    /**
     * @return list<Carbon>
     */
    private function boundariesFor(ScreenAssignment $assignment, Carbon $now): array
    {
        $schedule = $assignment->schedule ?? $assignment->legacySchedule;
        if (! $schedule || ! $assignment->isActive()) {
            return [];
        }

        if ($schedule->isOnce()) {
            if ($schedule->isActiveAt($now)) {
                $end = $schedule->windowEnd();

                return $end && $end->greaterThan($now) ? [$end->copy()->addSecond()] : [];
            }

            $start = $schedule->windowStart();

            return $start && $start->greaterThan($now) ? [$start] : [];
        }

        if ($schedule->items->isNotEmpty()) {
            $moments = [];
            foreach ($schedule->items as $item) {
                $moment = $item->isActiveAt($now)
                    ? ($item->end_time ? $this->clockEnd($now, (string) $item->end_time) : null)
                    : $this->nextMatchingStart($now, (string) $item->start_time, fn (Carbon $at) => $item->isActiveAt($at));
                if ($moment) {
                    $moments[] = $moment;
                }
            }

            return $moments;
        }

        if ($schedule->isActiveAt($now)) {
            return $schedule->end_time ? [$this->clockEnd($now, (string) $schedule->end_time)] : [];
        }

        return array_filter([
            $this->nextMatchingStart($now, (string) $schedule->start_time, fn (Carbon $at) => $schedule->isActiveAt($at)),
        ]);
    }

    private function nextMatchingStart(Carbon $now, string $startTime, callable $activeAt): ?Carbon
    {
        $startTime = trim($startTime);
        if ($startTime === '') {
            return null;
        }

        $clock = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $start = Carbon::parse($now->toDateString().' '.$clock);
        for ($day = 0; $day < 8; $day++) {
            $candidate = $start->copy()->addDays($day);
            if ($candidate->lessThanOrEqualTo($now)) {
                continue;
            }
            if ($activeAt($candidate->copy()->addSecond())) {
                return $candidate;
            }
        }

        return null;
    }

    private function earlierInstant(?string $left, ?string $right): ?string
    {
        if (! $left) {
            return $right;
        }
        if (! $right) {
            return $left;
        }

        return Carbon::parse($left)->lte(Carbon::parse($right)) ? $left : $right;
    }

    private function overlapSortKey(ScreenAssignment $assignment, ?Carbon $at = null): string
    {
        $at ??= now();
        $schedule = $assignment->schedule ?? $assignment->legacySchedule;
        $time = '99:99:99';

        if ($schedule) {
            $activeItem = $schedule->items->first(fn ($item) => $item->isActiveAt($at) && $item->start_time);
            $time = (string) ($activeItem?->start_time ?: $schedule->start_time ?: $time);
        }

        return $time.'-'.sprintf('%010d', $assignment->id);
    }

    /**
     * @return Collection<int, Playlist>
     */
    private function playlistsActiveAt(ScreenAssignment $assignment, Carbon $now): Collection
    {
        $schedule = $assignment->schedule ?? $assignment->legacySchedule;
        $candidates = collect();

        if ($schedule) {
            if (! $schedule->isActiveAt($now)) {
                return collect();
            }

            // Every slot that is open now plays. A later slot does not replace an earlier one.
            if ($schedule->items->isNotEmpty()) {
                $candidates = $schedule->items
                    ->filter(fn ($item) => $item->isActiveAt($now) && $item->playlist && $item->playlist->isActive())
                    ->map(fn ($item) => $item->playlist)
                    ->unique('id')
                    ->values();

                if ($candidates->isEmpty() && $schedule->defaultPlaylist && $schedule->defaultPlaylist->isActive()) {
                    $candidates = collect([$schedule->defaultPlaylist]);
                }
            } elseif ($assignment->playlist && $assignment->playlist->isActive()) {
                $candidates = collect([$assignment->playlist]);
            }
        } elseif ($assignment->playlist && $assignment->playlist->isActive()) {
            $candidates = collect([$assignment->playlist]);
        }

        return $candidates
            ->filter(fn (Playlist $playlist) => $this->playableItems($playlist)->isNotEmpty())
            ->values();
    }

    /**
     * Turn off a Once assignment after its stop time so the previous playlist
     * comes back, including rows saved before the stop date was stored.
     */
    public function retireExpiredOnce(Collection $assignments, ?\Illuminate\Support\Carbon $now = null): void
    {
        $now ??= now();

        foreach ($assignments as $assignment) {
            if (! $assignment->isActive()) {
                continue;
            }

            $schedule = $assignment->schedule ?? $assignment->legacySchedule;
            if (! $schedule || ! $schedule->hasFinished($now)) {
                continue;
            }

            $assignment->forceFill([
                'status' => ScreenAssignment::INACTIVE,
                'completed_at' => $now,
            ])->save();
        }
    }

    private ?Collection $labelPool = null;

    /**
     * Active assignments with playlist names only.
     * Studio layouts and file metadata stay out of this query.
     */
    private function labelAssignmentPool(): Collection
    {
        if ($this->labelPool instanceof Collection) {
            return $this->labelPool;
        }

        $media = fn ($query) => $query->select(['id', 'status', 'name', 'type']);

        $this->labelPool = ScreenAssignment::query()
            ->active()
            ->with([
                'playlist',
                'layout:id,name,status',
                'playlist.items.media' => $media,
                'schedule.items.playlist.items.media' => $media,
                'schedule.defaultPlaylist.items.media' => $media,
                'legacySchedule.items.playlist.items.media' => $media,
            ])
            ->get();

        return $this->labelPool;
    }

    private function assignmentMatchesScreen(ScreenAssignment $assignment, Screen $screen): bool
    {
        return match ($assignment->scope) {
            'screen' => (int) $assignment->screen_id === (int) $screen->id,
            'location' => $assignment->screen_id === null
                && (int) $assignment->location_id === (int) $screen->location_id,
            'branch' => $assignment->screen_id === null
                && $assignment->location_id === null
                && ($assignment->branch_id === null || (int) $assignment->branch_id === (int) $screen->branch_id),
            'zone' => $assignment->screen_id === null
                && $assignment->branch_id === null
                && $this->zoneMatches($assignment, $screen),
            'all', 'company', 'global' => true,
            default => false,
        };
    }

    private function zoneMatches(ScreenAssignment $assignment, Screen $screen): bool
    {
        $zoneId = $screen->branch?->zone_id;

        if ($zoneId) {
            return $assignment->zone_id === null || (int) $assignment->zone_id === (int) $zoneId;
        }

        return $assignment->zone_id === null;
    }

    /**
     * @param  Collection<int, ScreenAssignment>  $assignments
     */
    private function prefer(Collection $assignments): ?ScreenAssignment
    {
        return $assignments
            ->sort(function (ScreenAssignment $left, ScreenAssignment $right) {
                // Play-once priority video has top priority
                $leftIsPlayOnce = ($left->playback_rule === ScreenAssignment::RULE_PLAY_ONCE);
                $rightIsPlayOnce = ($right->playback_rule === ScreenAssignment::RULE_PLAY_ONCE);
                if ($leftIsPlayOnce !== $rightIsPlayOnce) {
                    return $rightIsPlayOnce ? 1 : -1;
                }

                $priority = $right->priority <=> $left->priority;
                if ($priority !== 0) {
                    return $priority;
                }

                $published = $right->published_at <=> $left->published_at;
                if ($published !== 0) {
                    return $published;
                }

                return $right->id <=> $left->id;
            })
            ->first();
    }

    /**
     * @return Collection<int, PlaylistItem>
     */
    public function playableItems(Playlist $playlist): Collection
    {
        $playlist->loadMissing('items.media');

        return $playlist->items
            ->filter(fn (PlaylistItem $item) => $item->media && $item->media->isActive())
            ->sortBy('display_order')
            ->values();
    }

    /**
     * Resolve the fallback / base default playlist for a screen.
     */
    public function resolveDefaultPlaylist(Screen $screen, ?ScreenAssignment $currentAssignment = null): ?Playlist
    {
        // 1. Check for a base always-on assignment on this screen/location/branch that is not the current assignment
        $base = ScreenAssignment::query()
            ->active()
            ->whereNull('completed_at')
            ->whereDoesntHave('schedule')
            ->when($currentAssignment, fn ($q) => $q->where('id', '!=', $currentAssignment->id))
            ->with(['playlist.items.media'])
            ->where(function ($query) use ($screen) {
                $query->where(function ($query) use ($screen) {
                    $query->where('scope', 'screen')->where('screen_id', $screen->id);
                })->orWhere(function ($query) use ($screen) {
                    $query->where('scope', 'location')
                        ->where('location_id', $screen->location_id)
                        ->whereNull('screen_id');
                })->orWhere(function ($query) use ($screen) {
                    $query->where('scope', 'branch')
                        ->where(function ($b) use ($screen) {
                            $b->where('branch_id', $screen->branch_id)
                                ->orWhereNull('branch_id');
                        })
                        ->whereNull('location_id')
                        ->whereNull('screen_id');
                })->orWhere(function ($query) use ($screen) {
                    $zoneId = $screen->branch?->zone_id;
                    $query->where('scope', 'zone')
                        ->where(function ($z) use ($zoneId) {
                            if ($zoneId) {
                                $z->where('zone_id', $zoneId)->orWhereNull('zone_id');
                            } else {
                                $z->whereNull('zone_id');
                            }
                        })
                        ->whereNull('branch_id')
                        ->whereNull('screen_id');
                })->orWhere(function ($query) {
                    $query->whereIn('scope', ['all', 'company', 'global']);
                });
            })
            ->orderByDesc('priority')
            ->orderByDesc('published_at')
            ->first();

        if ($base && $base->playlist && $base->playlist->isActive() && $this->playableItems($base->playlist)->isNotEmpty()) {
            return $base->playlist;
        }

        // 2. Global default playlist
        $defaultId = SettingsStore::get('default_playlist_id');
        if ($defaultId) {
            $playlist = Playlist::query()->with('items.media')->find($defaultId);
            if ($playlist && $playlist->isActive() && $this->playableItems($playlist)->isNotEmpty()) {
                return $playlist;
            }
        }

        return null;
    }

    public function currentLabel(Screen $screen): string
    {
        return $this->labelsFor([$screen])[$screen->id] ?? 'No content';
    }

    private function isLayoutAssignment(ScreenAssignment $assignment): bool
    {
        if ($assignment->layout_id === null) {
            return false;
        }

        $assignment->loadMissing('layout');

        return $assignment->layout !== null && $assignment->layout->isActive();
    }

    /**
     * @return array<string, mixed>
     */
    private function layoutPlaybackPayload(Layout $layout): array
    {
        $zones = is_array($layout->zones) ? $layout->zones : [];
        $mediaIds = [];
        $playlistIds = [];

        foreach ($zones as $zone) {
            foreach ((array) ($zone['items'] ?? []) as $item) {
                if (! empty($item['media_id'])) {
                    $mediaIds[] = (int) $item['media_id'];
                }
            }
            if (! empty($zone['playlist_id'])) {
                $playlistIds[] = (int) $zone['playlist_id'];
            }
        }

        $media = $mediaIds === []
            ? collect()
            : Media::query()->whereIn('id', array_unique($mediaIds))->get()->keyBy('id');
        $playlists = $playlistIds === []
            ? collect()
            : Playlist::query()->with('items.media')->whereIn('id', array_unique($playlistIds))->get()->keyBy('id');

        $landscape = strtolower((string) $layout->orientation) !== 'portrait';
        $built = [];

        foreach ($zones as $index => $zone) {
            $items = [];
            foreach ((array) ($zone['items'] ?? []) as $item) {
                $file = $media->get((int) ($item['media_id'] ?? 0));
                if ($file && $file->isActive()) {
                    $items[] = $this->layoutMediaItem($file, $item);
                }
            }

            if ($items === [] && ! empty($zone['playlist_id'])) {
                $playlist = $playlists->get((int) $zone['playlist_id']);
                if ($playlist && $playlist->isActive()) {
                    foreach ($this->playableItems($playlist) as $playlistItem) {
                        $items[] = $this->layoutMediaItem($playlistItem->media, [
                            'duration' => $playlistItem->playbackDuration(),
                        ]);
                    }
                }
            }

            [$x, $y, $width, $height] = $this->zonePercents($zone, $landscape);
            $fit = $zone['media_fit'] ?? 'cover';
            if (! in_array($fit, ['cover', 'contain', 'fill'], true)) {
                $fit = 'cover';
            }

            $built[] = [
                'id' => $zone['id'] ?? ('zone_'.($index + 1)),
                'name' => $zone['name'] ?? ('Zone '.($index + 1)),
                'x' => $x,
                'y' => $y,
                'width' => $width,
                'height' => $height,
                'media_fit' => $fit,
                'media_align' => $zone['media_align'] ?? 'center',
                'items' => $items,
            ];
        }

        return [
            'id' => $layout->id,
            'name' => $layout->name,
            'orientation' => strtolower((string) $layout->orientation) === 'portrait' ? 'portrait' : 'landscape',
            'resolution' => $layout->resolution,
            'updated_at' => $layout->updated_at?->toIso8601String(),
            'zones' => $built,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    private function layoutMediaItem(Media $media, array $stored): array
    {
        $duration = $stored['duration'] ?? $stored['duration_seconds'] ?? null;
        if ($duration === null || $duration === '') {
            $duration = $media->isVideo() ? ($media->duration_seconds ?: null) : 10;
        }

        return [
            'media_id' => $media->id,
            'name' => $media->name,
            'type' => $media->type,
            'mime_type' => $media->mime_type,
            'url' => $media->playbackUrl(),
            'duration_seconds' => $duration === null ? null : (int) $duration,
            'studio' => $media->studioPayload(),
        ];
    }

    /**
     * @param  array<string, mixed>  $zone
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private function zonePercents(array $zone, bool $landscape): array
    {
        $x = (float) ($zone['x'] ?? 0);
        $y = (float) ($zone['y'] ?? 0);
        $width = (float) ($zone['width'] ?? 100);
        $height = (float) ($zone['height'] ?? 100);

        if ($width > 100 || $height > 100) {
            $baseWidth = $landscape ? 1920 : 1080;
            $baseHeight = $landscape ? 1080 : 1920;
            $x = round(($x / $baseWidth) * 100, 2);
            $y = round(($y / $baseHeight) * 100, 2);
            $width = round(($width / $baseWidth) * 100, 2);
            $height = round(($height / $baseHeight) * 100, 2);
        }

        return [$x, $y, $width, $height];
    }
}
