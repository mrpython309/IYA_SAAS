<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlaylistRequest;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Schedule;
use App\Models\ScheduleItem;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use App\Support\SettingsStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlaylistController extends Controller
{
    private const EDITOR_MEDIA_COLUMNS = [
        'id', 'uuid', 'name', 'type', 'disk', 'file_path', 'file_size',
        'duration_seconds', 'trim_start', 'trim_end', 'updated_at',
    ];

    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));
        $updatedOrder = $request->query('updated_order') === 'asc' ? 'asc' : 'desc';
        $playlists = Playlist::query()
            ->with([
                'assignments.schedule',
                'scheduleItems.schedule.assignments',
                'defaultSchedules.assignments',
            ])
            ->withCount('items')
            ->when(! $request->boolean('include_direct'), fn ($query) => $query->where('is_direct', false))
            ->when($term, fn ($query) => $query->where('name', 'like', $term))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('updated_at', $updatedOrder)
            ->orderBy('id', $updatedOrder)
            ->paginate(20)
            ->withQueryString();

        $screenIndex = null;
        $screenDetails = [];

        foreach ($playlists as $pl) {
            $screensList = [];
            $schedulesList = [];
            $assignmentPool = collect();
            $schedulesListedFromAssignment = [];

            // A display assignment stores only one playlist id. Playlists that are
            // slots inside that assignment's schedule still play on the display.
            foreach ($pl->assignments as $as) {
                if ($as->isActive()) {
                    $assignmentPool->push($as);
                }

                if ($as->schedule && ! isset($schedulesListedFromAssignment[$as->schedule->id])) {
                    $schedulesList[] = $this->scheduleSummary($as->schedule);
                    $schedulesListedFromAssignment[$as->schedule->id] = true;
                }
            }

            foreach ($pl->scheduleItems as $item) {
                $schedule = $item->schedule;
                if (! $schedule || ! $schedule->isActive()) {
                    continue;
                }

                foreach ($schedule->assignments as $as) {
                    if ($as->isActive()) {
                        $assignmentPool->push($as);
                    }
                }

                if (isset($schedulesListedFromAssignment[$schedule->id])) {
                    continue;
                }

                $schedulesList[] = $this->scheduleItemSummary($item, $schedule);
            }

            $schedulesWithItems = $pl->scheduleItems
                ->filter(fn (ScheduleItem $item) => $item->schedule && $item->schedule->isActive())
                ->pluck('schedule_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            foreach ($pl->defaultSchedules as $schedule) {
                if (! $schedule->isActive()) {
                    continue;
                }

                foreach ($schedule->assignments as $as) {
                    if ($as->isActive()) {
                        $assignmentPool->push($as);
                    }
                }

                if (isset($schedulesListedFromAssignment[$schedule->id]) || in_array((int) $schedule->id, $schedulesWithItems, true)) {
                    continue;
                }

                $schedulesList[] = $this->scheduleSummary($schedule);
            }

            $assignmentPool = $assignmentPool->unique('id');

            if ($assignmentPool->isNotEmpty()) {
                $screenIndex ??= $this->screenLookupIndex();
                foreach ($assignmentPool as $as) {
                    foreach ($this->screensForAssignment($as, $screenIndex) as $scr) {
                        $screensList[$scr->id] = $screenDetails[$scr->id] ??= [
                            'id' => $scr->id,
                            'code' => $scr->screen_code,
                            'name' => $scr->screen_name,
                            'branch' => $scr->branch?->branch_name ?? '—',
                            'status' => $scr->status,
                            'is_online' => ($scr->connection_status === 'online'),
                        ];
                    }
                }
            }

            $pl->display_count = count($screensList);
            $pl->assigned_screens = array_values($screensList);
            $pl->assigned_schedules = $schedulesList;
        }

        $view = view('admin.playlists.index', compact('playlists', 'updatedOrder'));

        if ($request->header('X-Playlist-Results') === '1') {
            return response($view->fragment('playlist-results'))
                ->header('X-Playlist-Results', '1')
                ->header('Cache-Control', 'private, no-store');
        }

        return $view;
    }

    public function create()
    {
        $playlist = new Playlist([
            'name' => $this->nextUntitledName(),
            'status' => 'active',
        ]);
        $takenNames = $this->takenPlaylistNames();

        return $this->editorView($playlist, $takenNames);
    }

    public function store(Request $request)
    {
        $data = $this->validatedPlaylist($request);

        $playlist = DB::transaction(function () use ($request, $data) {
            $playlist = Playlist::query()->create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'active',
                'created_by' => $request->user()?->id,
                'is_direct' => false,
            ]);

            $this->syncPlaylistItems($playlist, $data['items'] ?? []);

            return $playlist;
        });

        ActivityLogger::log('playlist.created', 'Created playlist '.$playlist->name.' with '.$playlist->items()->count().' media items.', $playlist);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Playlist created successfully.',
                'redirect' => route('playlists.index'),
                'playlist' => $playlist->load('items.media'),
            ]);
        }

        return redirect()->route('playlists.index')->with('success', 'Playlist created successfully.');
    }

    public function show(Playlist $playlist)
    {
        return redirect()->route('playlists.edit', $playlist);
    }

    public function edit(Playlist $playlist)
    {
        $playlist->load(['items.media' => fn ($query) => $query->select(self::EDITOR_MEDIA_COLUMNS)]);
        $takenNames = $this->takenPlaylistNames($playlist);

        return $this->editorView($playlist, $takenNames);
    }

    public function media(Playlist $playlist, Request $request)
    {
        $includeStudio = $request->boolean('studio');
        $columns = $includeStudio
            ? array_merge(self::EDITOR_MEDIA_COLUMNS, ['studio_data'])
            : self::EDITOR_MEDIA_COLUMNS;

        $playlist->load(['items.media' => fn ($query) => $query->select($columns)]);

        return response()->json($playlist->items->map(function (PlaylistItem $item) use ($includeStudio) {
            $payload = [
                'name' => $item->media?->name ?? 'Untitled Media',
                'type' => $item->media?->type ?? 'image',
                'url' => $item->media?->playbackUrl() ?? '',
                'duration' => $item->playbackDuration(),
                'size' => $item->media?->formattedSize() ?? '—',
            ];

            if ($includeStudio) {
                $payload['studio'] = $item->media?->studioPayload() ?? ['layers' => []];
            }

            return $payload;
        })->values());
    }

    private function editorView(Playlist $playlist, array $takenNames)
    {
        $mapMediaItem = static function (?Media $media, int $duration): array {
            return [
                'media_id' => $media?->id,
                'name' => $media?->name ?? 'Untitled Media',
                'type' => $media?->type ?? 'image',
                'url' => $media?->playbackUrl() ?? '',
                'duration' => (int) $duration,
                'size_bytes' => $media?->file_size ?? 0,
                'size_str' => $media?->formattedSize() ?? '—',
            ];
        };

        $oldItems = old('items');
        if (is_array($oldItems)) {
            $oldMedia = Media::query()
                ->whereIntegerInRaw('id', collect($oldItems)->pluck('media_id')->map(fn ($id) => (int) $id))
                ->get(self::EDITOR_MEDIA_COLUMNS)
                ->keyBy('id');
            $existingItemsData = collect($oldItems)->map(function ($item) use ($oldMedia, $mapMediaItem) {
                $media = $oldMedia->get((int) ($item['media_id'] ?? 0));
                if (! $media) {
                    return null;
                }

                return $mapMediaItem($media, (int) ($item['duration_seconds'] ?? 10));
            })->filter()->values()->toArray();
        } else {
            $existingItemsData = $playlist->exists ? $playlist->items->map(function ($item) use ($mapMediaItem) {
                return $mapMediaItem($item->media, $item->playbackDuration());
            })->values()->toArray() : [];
        }

        return view('admin.playlists.form', compact('playlist', 'takenNames', 'existingItemsData'));
    }

    public function editorMedia(Request $request)
    {
        $type = $request->query('type');
        $search = mb_strtolower(mb_substr(trim((string) $request->string('q')), 0, 200));
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

        $media = Media::query()
            ->active()
            ->whereIn('type', ['image', 'video'])
            ->when(in_array($type, ['image', 'video'], true), fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($pattern) {
                $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("type LIKE ? ESCAPE '!'", [$pattern]);
            }))
            ->latest()
            ->orderByDesc('id')
            ->simplePaginate(24, self::EDITOR_MEDIA_COLUMNS);

        $imageDuration = SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration', 10));

        return response()->json([
            'items' => $media->getCollection()->map(fn (Media $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'type' => $item->type,
                'url' => $item->playbackUrl(),
                'duration' => $item->isVideo()
                    ? (int) round($item->effectiveDuration() ?? ($item->duration_seconds ?: 10))
                    : $imageDuration,
                'file_size' => $item->file_size,
                'size' => $item->formattedSize(),
            ]),
            'has_more' => $media->hasMorePages(),
        ]);
    }

    public function update(Request $request, Playlist $playlist)
    {
        $data = $this->validatedPlaylist($request, $playlist);

        DB::transaction(function () use ($playlist, $data) {
            $playlist->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? $playlist->description,
                'status' => $data['status'] ?? $playlist->status,
            ]);

            if (isset($data['items'])) {
                $playlist->items()->delete();
                $this->syncPlaylistItems($playlist, $data['items']);
            }
            $playlist->touch();
        });

        ActivityLogger::log('playlist.updated', 'Updated playlist '.$playlist->name.'.', $playlist);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Playlist updated successfully.',
                'redirect' => route('playlists.index'),
                'playlist' => $playlist->load('items.media'),
            ]);
        }

        return redirect()->route('playlists.index')->with('success', 'Playlist updated successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'No playlists selected.');
        }

        $deletedCount = 0;
        $inUseCount = 0;

        foreach (Playlist::whereIn('id', $ids)->get() as $playlist) {
            if ($playlist->assignments()->exists()) {
                $inUseCount++;
                continue;
            }
            ActivityLogger::log('playlist.deleted', 'Deleted playlist '.$playlist->name.'.', $playlist);
            $playlist->delete();
            $deletedCount++;
        }

        $msg = "{$deletedCount} playlist(s) deleted.";
        if ($inUseCount > 0) {
            $msg .= " {$inUseCount} playlist(s) could not be deleted because they are assigned to displays.";
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => $msg]);
        }

        return redirect()->route('playlists.index')->with($deletedCount > 0 ? 'success' : 'error', $msg);
    }

    public function toggle(Playlist $playlist)
    {
        $playlist->update([
            'status' => $playlist->isActive() ? Playlist::INACTIVE : Playlist::ACTIVE,
        ]);
        ActivityLogger::log(
            'playlist.updated',
            ($playlist->isActive() ? 'Activated' : 'Deactivated').' playlist '.$playlist->name.'.',
            $playlist
        );

        return back()->with('success', 'Playlist status updated.');
    }

    public function destroy(Playlist $playlist)
    {
        if ($playlist->assignments()->exists()) {
            return back()->with('error', 'This playlist is used by a screen assignment. Deactivate or remove that assignment first.');
        }

        ActivityLogger::log('playlist.deleted', 'Deleted playlist '.$playlist->name.'.', $playlist);
        $playlist->delete();

        return redirect()->route('playlists.index')->with('success', 'Playlist deleted.');
    }

    public function addItem(Request $request, Playlist $playlist)
    {
        $data = $request->validate([
            'media_id' => ['required', 'integer', Rule::exists('media', 'id')->where('status', Media::ACTIVE)],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
        ]);

        $media = Media::query()->findOrFail($data['media_id']);
        if ($media->isVideo()) {
            $duration = round($media->effectiveDuration() ?? ($media->duration_seconds ?: 10));
        } else {
            $duration = !empty($data['duration_seconds'])
                ? (int) $data['duration_seconds']
                : SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration', 10));
        }

        $order = ((int) $playlist->items()->max('display_order')) + 1;
        $playlist->items()->create([
            'media_id' => $media->id,
            'display_order' => $order,
            'duration_seconds' => $duration,
        ]);
        $playlist->touch();
        ActivityLogger::log('playlist.updated', 'Added '.$media->name.' to '.$playlist->name.'.', $playlist);

        return back()->with('success', 'Media added to the playlist.');
    }

    public function updateItem(Request $request, Playlist $playlist, PlaylistItem $item)
    {
        abort_unless($item->playlist_id === $playlist->id, 404);
        $data = $request->validate([
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
        ]);
        $item->update(['duration_seconds' => $data['duration_seconds'] ?? null]);
        $playlist->touch();

        return back()->with('success', 'Item duration updated.');
    }

    public function removeItem(Playlist $playlist, PlaylistItem $item)
    {
        abort_unless($item->playlist_id === $playlist->id, 404);
        $item->delete();
        $playlist->touch();
        ActivityLogger::log('playlist.updated', 'Removed an item from '.$playlist->name.'.', $playlist);

        return back()->with('success', 'Item removed.');
    }

    public function reorder(Request $request, Playlist $playlist)
    {
        $data = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', Rule::exists('playlist_items', 'id')->where('playlist_id', $playlist->id)],
        ]);

        DB::transaction(function () use ($data, $playlist) {
            $cases = [];
            $ids = [];
            foreach (array_values($data['order']) as $index => $id) {
                $id = (int) $id;
                $ids[] = $id;
                $cases[] = 'WHEN '.$id.' THEN '.($index + 1);
            }

            if ($ids !== []) {
                PlaylistItem::query()
                    ->where('playlist_id', $playlist->id)
                    ->whereIn('id', $ids)
                    ->update([
                        'display_order' => DB::raw('CASE id '.implode(' ', $cases).' END'),
                    ]);
            }

            $playlist->touch();
        });

        ActivityLogger::log('playlist.updated', 'Reordered '.$playlist->name.'.', $playlist);

        return response()->json(['message' => 'Playlist order saved.']);
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function syncPlaylistItems(Playlist $playlist, array $items): void
    {
        if ($items === []) {
            return;
        }

        $mediaById = Media::query()
            ->whereIntegerInRaw('id', collect($items)->pluck('media_id')->map(fn ($id) => (int) $id)->unique()->filter()->all())
            ->get(['id', 'type', 'duration_seconds', 'trim_start', 'trim_end'])
            ->keyBy('id');

        $imageDuration = SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration', 10));
        $rows = [];
        $now = now();

        foreach ($items as $index => $itemData) {
            $media = $mediaById->get((int) ($itemData['media_id'] ?? 0));
            if (! $media) {
                continue;
            }

            if ($media->isVideo()) {
                $duration = round($media->effectiveDuration() ?? ($media->duration_seconds ?: 10));
            } else {
                $duration = ! empty($itemData['duration_seconds'])
                    ? (int) $itemData['duration_seconds']
                    : $imageDuration;
            }

            $rows[] = [
                'playlist_id' => $playlist->id,
                'media_id' => $media->id,
                'display_order' => $itemData['display_order'] ?? ($index + 1),
                'duration_seconds' => $duration,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            PlaylistItem::query()->insert($rows);
        }
    }

    /**
     * @return array{all: \Illuminate\Support\Collection<int, Screen>, by_id: \Illuminate\Support\Collection<int, Screen>, by_branch: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>, by_location: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>, by_zone: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>}
     */
    private function screenLookupIndex(): array
    {
        $screens = Screen::query()
            ->with('branch:id,branch_name,zone_id')
            ->get(['id', 'screen_code', 'screen_name', 'branch_id', 'location_id', 'status', 'last_seen_at']);

        return [
            'all' => $screens,
            'by_id' => $screens->keyBy('id'),
            'by_branch' => $screens->groupBy('branch_id'),
            'by_location' => $screens->groupBy('location_id'),
            'by_zone' => $screens->groupBy(fn (Screen $screen) => $screen->branch?->zone_id),
        ];
    }

    /**
     * @param  array{all: \Illuminate\Support\Collection<int, Screen>, by_id: \Illuminate\Support\Collection<int, Screen>, by_branch: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>, by_location: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>, by_zone: \Illuminate\Support\Collection<int|string, \Illuminate\Support\Collection<int, Screen>>}  $index
     * @return \Illuminate\Support\Collection<int, Screen>
     */
    private function screensForAssignment(ScreenAssignment $assignment, array $index)
    {
        return match ($assignment->scope) {
            'all', 'company', 'global' => $index['all'],
            'screen', 'screens' => collect([$index['by_id']->get((int) $assignment->screen_id)])->filter(),
            'location' => $assignment->screen_id
                ? collect()
                : ($index['by_location']->get((int) $assignment->location_id, collect())),
            'branch' => ($assignment->location_id !== null || $assignment->screen_id !== null)
                ? collect()
                : ($assignment->branch_id === null
                    ? $index['all']
                    : $index['by_branch']->get((int) $assignment->branch_id, collect())),
            'zone' => ($assignment->branch_id !== null || $assignment->location_id !== null || $assignment->screen_id !== null)
                ? collect()
                : ($assignment->zone_id === null
                    ? $index['all']
                    : $index['by_zone']->get((int) $assignment->zone_id, collect())),
            default => collect(),
        };
    }

    private function scheduleSummary(Schedule $schedule): array
    {
        return [
            'id' => $schedule->id,
            'name' => $schedule->name ?: 'Schedule',
            'start_date' => $schedule->start_date?->format('d M Y') ?? 'Immediate',
            'end_date' => $schedule->repeat_forever ? 'Repeat forever' : ($schedule->end_date?->format('d M Y') ?? 'Ongoing'),
            'time_range' => ($schedule->start_time && $schedule->end_time) ? ($schedule->start_time.' - '.$schedule->end_time) : 'All day',
            'repeat' => ucfirst($schedule->repeat ?? 'Daily'),
        ];
    }

    private function scheduleItemSummary(ScheduleItem $item, Schedule $schedule): array
    {
        $start = $item->start_time ? ScheduleItem::to12Hour((string) $item->start_time) : null;
        $end = $item->end_time ? ScheduleItem::to12Hour((string) $item->end_time) : null;
        $forever = $item->repeat_forever || $schedule->repeat_forever;

        return [
            'id' => $schedule->id,
            'name' => $schedule->name ?: ($item->name ?: 'Schedule'),
            'start_date' => $item->start_date?->format('d M Y')
                ?? $schedule->start_date?->format('d M Y')
                ?? 'Immediate',
            'end_date' => $forever
                ? 'Repeat forever'
                : ($item->end_date?->format('d M Y') ?? $schedule->end_date?->format('d M Y') ?? 'Ongoing'),
            'time_range' => ($start && $end) ? ($start.' - '.$end) : 'All day',
            'repeat' => ucfirst((string) ($item->repeat ?: ($schedule->repeat ?: 'Daily'))),
        ];
    }

    private function validatedPlaylist(Request $request, ?Playlist $playlist = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
        ]);

        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail) use ($playlist) {
                    $name = mb_strtolower(trim((string) $value));
                    $taken = Playlist::query()
                        ->where('is_direct', false)
                        ->when($playlist?->exists, fn ($query) => $query->whereKeyNot($playlist->id))
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                        ->exists();

                    if ($taken) {
                        $fail('A playlist with this name already exists.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.media_id' => ['required', 'integer', 'exists:media,id'],
            'items.*.duration_seconds' => ['nullable', 'integer', 'min:1'],
            'items.*.display_order' => ['nullable', 'integer'],
        ]);
    }

    private function nextUntitledName(): string
    {
        $taken = array_flip($this->takenPlaylistNames());
        $number = 1;
        do {
            $candidate = 'Untitled Playlist '.$number;
            $number++;
        } while (isset($taken[mb_strtolower($candidate)]));

        return $candidate;
    }

    public function duplicate(Playlist $playlist)
    {
        DB::beginTransaction();
        try {
            $playlist->loadMissing('items');
            $clone = $playlist->replicate(['id', 'created_at', 'updated_at']);
            $clone->name = $playlist->name . ' (Copy)';
            $clone->save();

            foreach ($playlist->items as $item) {
                $itemClone = $item->replicate(['id', 'playlist_id', 'created_at', 'updated_at']);
                $itemClone->playlist_id = $clone->id;
                $itemClone->save();
            }

            DB::commit();
            ActivityLogger::log('playlist.duplicated', 'Duplicated playlist '.$playlist->name.' as '.$clone->name.'.', $clone);

            return redirect()->route('playlists.index')->with('success', "Playlist cloned as \"{$clone->name}\".");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to clone playlist: ' . $e->getMessage());
        }
    }

    private function takenPlaylistNames(?Playlist $except = null): array
    {
        return Playlist::query()
            ->where('is_direct', false)
            ->when($except?->exists, fn ($query) => $query->whereKeyNot($except->id))
            ->pluck('name')
            ->map(fn ($name) => mb_strtolower(trim((string) $name)))
            ->unique()
            ->values()
            ->all();
    }
}
