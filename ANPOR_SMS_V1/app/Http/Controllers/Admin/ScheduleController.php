<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\Schedule;
use App\Models\ScheduleItem;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Support\ActivityLogger;
use App\Support\SchedulePlaylistColors;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index(Request $request)
    {

        $term = SearchTerm::like($request->string('q'));
        $updatedOrder = $request->query('updated_order') === 'asc' ? 'asc' : 'desc';

        $schedules = Schedule::query()
            ->with([
                'items.playlist:id,name',
                'defaultPlaylist:id,name',
                'assignments' => fn ($query) => $query->active()->whereNotNull('screen_id')->with('screen:id,screen_code,screen_name'),
            ])
            ->when($term, fn ($query) => $query->where('name', 'like', $term))
            ->orderBy('updated_at', $updatedOrder)
            ->orderBy('id', $updatedOrder)
            ->paginate(20)
            ->withQueryString();

        $playlists = Playlist::query()->active()->orderBy('name')->get(['id', 'name']);
        $screens = Screen::query()
            ->active()
            ->with(['branch:id,zone_id,branch_name'])
            ->orderBy('screen_code')
            ->get(['id', 'screen_code', 'screen_name', 'branch_id']);
        $zones = \App\Models\Zone::query()->active()->orderBy('zone_name')->get(['id', 'zone_name']);
        $branches = \App\Models\Branch::query()
            ->with('zone:id,zone_name')
            ->orderBy('branch_name')
            ->get(['id', 'branch_name', 'zone_id']);
        $screenSchedules = $this->schedulesByScreen();

        return view('admin.schedules.index', compact('schedules', 'playlists', 'screens', 'zones', 'branches', 'screenSchedules', 'updatedOrder'));
    }

    public function create()
    {
        $playlists = $this->builderPlaylists();
        $defaultPlaylist = Playlist::query()->where('name', 'like', '%Default%')->first() ?: $playlists->first();

        return view('admin.schedules.form', [
            'schedule' => new Schedule(['name' => $this->nextUntitledScheduleName()]),
            'playlists' => $playlists,
            'defaultPlaylist' => $defaultPlaylist,
            'nextDefaultScheduleName' => $this->nextScheduleName('Default Schedule'),
            'takenNames' => $this->takenScheduleNames(),
            'playlistPreview' => (object) [],
            'playlistMediaUrls' => $this->playlistMediaUrls($playlists),
        ]);
    }

    public function edit(Schedule $schedule)
    {
        $schedule->load(['items.playlist:id,name', 'defaultPlaylist:id,name']);
        $playlists = $this->builderPlaylists();

        return view('admin.schedules.form', [
            'schedule' => $schedule,
            'playlists' => $playlists,
            'defaultPlaylist' => $schedule->defaultPlaylist,
            'nextDefaultScheduleName' => $this->nextScheduleName('Default Schedule'),
            'takenNames' => $this->takenScheduleNames($schedule->id),
            'playlistPreview' => (object) [],
            'playlistMediaUrls' => $this->playlistMediaUrls($playlists),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            foreach ($items as $idx => $item) {
                if (isset($item['repeat_forever'])) {
                    $items[$idx]['repeat_forever'] = filter_var($item['repeat_forever'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                }
            }
            $request->merge(['items' => $items]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('schedules', 'name')],
            'display_count' => 'nullable|integer',
            'default_playlist_id' => 'nullable|integer',
            'items' => 'nullable|array',
            'items.*.name' => 'nullable|string',
            'items.*.playlist_id' => 'nullable|integer|exists:playlists,id',
            'items.*.start_time' => 'required',
            'items.*.end_time' => 'required',
            'items.*.start_date' => 'nullable|date',
            'items.*.end_date' => 'nullable|date',
            'items.*.repeat' => 'nullable|string',
            'items.*.repeat_days' => 'nullable|array',
            'items.*.repeat_forever' => 'nullable',
            'items.*.playback_mode' => 'nullable|string',
            'items.*.overlap_count' => 'nullable|integer',
            'items.*.overlap_cycle' => 'nullable|string',
            'items.*.color' => 'nullable|string',
            'items.*.track' => 'nullable|integer',
        ], [
            'name.unique' => 'That schedule name is already used. Pick another name.',
        ]);

        $schedule = Schedule::create([
            'name' => $validated['name'],
            'display_count' => 0,
            'default_playlist_id' => ! empty($validated['default_playlist_id']) ? (int) $validated['default_playlist_id'] : null,
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        if (! empty($validated['items'])) {
            $this->syncScheduleItems($schedule, $validated['items']);
        }

        ActivityLogger::log('schedule.created', 'Created schedule "'.$schedule->name.'".', $schedule);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('schedules.index'),
                'update_url' => route('schedules.update', $schedule),
                'schedule' => $schedule->load('items.playlist'),
                'assigned' => false,
            ]);
        }

        return redirect()->route('schedules.index')->with('success', 'Schedule "'.$schedule->name.'" created. It is not assigned to a TV yet.');
    }

    public function update(Request $request, Schedule $schedule)
    {
        if ($request->has('items') && is_array($request->input('items'))) {
            $items = $request->input('items');
            foreach ($items as $idx => $item) {
                if (isset($item['repeat_forever'])) {
                    $items[$idx]['repeat_forever'] = filter_var($item['repeat_forever'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
                }
            }
            $request->merge(['items' => $items]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('schedules', 'name')->ignore($schedule->id)],
            'display_count' => 'nullable|integer',
            'default_playlist_id' => 'nullable|integer',
            'items' => 'nullable|array',
            'items.*.name' => 'nullable|string',
            'items.*.playlist_id' => 'nullable|integer|exists:playlists,id',
            'items.*.start_time' => 'required',
            'items.*.end_time' => 'required',
            'items.*.start_date' => 'nullable|date',
            'items.*.end_date' => 'nullable|date',
            'items.*.repeat' => 'nullable|string',
            'items.*.repeat_days' => 'nullable|array',
            'items.*.repeat_forever' => 'nullable',
            'items.*.playback_mode' => 'nullable|string',
            'items.*.overlap_count' => 'nullable|integer',
            'items.*.overlap_cycle' => 'nullable|string',
            'items.*.color' => 'nullable|string',
            'items.*.track' => 'nullable|integer',
        ], [
            'name.unique' => 'That schedule name is already used. Pick another name.',
        ]);

        $updates = [
            'name' => $validated['name'],
        ];
        if ($request->exists('default_playlist_id')) {
            $updates['default_playlist_id'] = ! empty($validated['default_playlist_id']) ? (int) $validated['default_playlist_id'] : null;
        }
        $schedule->update($updates);

        if (isset($validated['items'])) {
            $schedule->items()->delete();
            $this->syncScheduleItems($schedule, $validated['items']);
        }

        $this->syncAssignedPlaylist($schedule);

        ActivityLogger::log('schedule.updated', 'Updated schedule "'.$schedule->name.'".', $schedule);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('schedules.index'),
                'update_url' => route('schedules.update', $schedule),
                'schedule' => $schedule->load('items.playlist'),
            ]);
        }

        return redirect()->route('schedules.index')->with('success', 'Schedule "'.$schedule->name.'" updated successfully.');
    }

    public function destroy(Request $request, Schedule $schedule)
    {
        $name = $schedule->name;
        ActivityLogger::log('schedule.deleted', 'Deleted schedule "'.$name.'".', $schedule);
        \App\Models\ScreenAssignment::query()
            ->where('schedule_id', $schedule->id)
            ->orWhere('id', $schedule->screen_assignment_id)
            ->delete();
        $schedule->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('schedules.index')->with('success', 'Schedule "'.$name.'" deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = (array) $request->input('ids', []);
        $ids = array_filter(array_map('intval', $ids));

        if (! empty($ids)) {
            $schedules = Schedule::whereIn('id', $ids)->get();
            foreach ($schedules as $schedule) {
                ActivityLogger::log('schedule.deleted', 'Deleted schedule "'.$schedule->name.'".', $schedule);
                \App\Models\ScreenAssignment::query()
                    ->where('schedule_id', $schedule->id)
                    ->orWhere('id', $schedule->screen_assignment_id)
                    ->delete();
                $schedule->delete();
            }
            return redirect()->route('schedules.index')->with('success', count($ids).' schedule(s) deleted.');
        }

        return redirect()->route('schedules.index')->with('error', 'No schedules selected for deletion.');
    }

    public function assignedScreens(Schedule $schedule)
    {
        $screenIds = \App\Models\ScreenAssignment::query()
            ->where('schedule_id', $schedule->id)
            ->where('status', 'active')
            ->pluck('screen_id')
            ->filter()
            ->unique()
            ->values();

        if ($schedule->screen_assignment_id) {
            $legacy = \App\Models\ScreenAssignment::find($schedule->screen_assignment_id);
            if ($legacy && $legacy->screen_id && ! $screenIds->contains($legacy->screen_id)) {
                $screenIds->push($legacy->screen_id);
            }
        }

        return response()->json([
            'success' => true,
            'schedule_id' => $schedule->id,
            'screen_ids' => $screenIds,
        ]);
    }

    public function assignDisplays(Request $request, Schedule $schedule)
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', \Illuminate\Validation\Rule::in(['screen', 'screens', 'branch', 'zone'])],
            'screen_id' => ['nullable', 'integer', 'exists:screens,id'],
            'screen_ids' => ['nullable', 'array'],
            'screen_ids.*' => ['integer', 'exists:screens,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'zone_id' => ['nullable', 'integer', 'exists:zones,id'],
        ]);

        $scope = $validated['scope'];
        $screens = collect();

        if ($scope === 'screen' && ! empty($validated['screen_id'])) {
            $screens = Screen::where('id', $validated['screen_id'])->get();
        } elseif ($scope === 'screens' && ! empty($validated['screen_ids'])) {
            $screens = Screen::whereIn('id', $validated['screen_ids'])->get();
        } elseif ($scope === 'branch' && ! empty($validated['branch_id'])) {
            $screens = Screen::where('branch_id', $validated['branch_id'])->get();
        } elseif ($scope === 'zone' && ! empty($validated['zone_id'])) {
            $screens = Screen::whereHas('branch', fn ($q) => $q->where('zone_id', $validated['zone_id']))->get();
        }

        if ($screens->isEmpty()) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Please select at least one display.'], 422);
            }
            return back()->with('error', 'Please select at least one display.');
        }

        $playlistId = $schedule->default_playlist_id
            ?? $schedule->items()->whereNotNull('playlist_id')->value('playlist_id')
            ?? Playlist::query()->active()->value('id');

        if (! $playlistId) {
            $playlistId = Playlist::firstOrCreate(
                ['name' => $schedule->name . ' Playlist'],
                ['is_direct' => false, 'status' => 'active', 'created_by' => auth()->id()]
            )->id;
        }

        $selectedScreenIds = $screens->pluck('id')->all();
        $conflicts = $this->otherScheduleConflicts($schedule, $selectedScreenIds);

        if ($conflicts->isNotEmpty()) {
            $listed = $conflicts->take(5)->map(function (array $row) {
                return $row['screen_code'].' ('.implode(', ', $row['schedule_names']).')';
            })->implode(', ');
            $extra = $conflicts->count() - min(5, $conflicts->count());
            $message = 'A display can only have one schedule. These displays already have a different schedule: '.$listed.($extra > 0 ? " and {$extra} more" : '').'.';

            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $blockedScreenIds = ScreenAssignment::query()
            ->active()
            ->whereNotNull('screen_id')
            ->whereNotNull('schedule_id')
            ->where('schedule_id', '!=', $schedule->id)
            ->pluck('screen_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        // 1. Remove previous screen assignments for this schedule that are no longer selected.
        // Displays that already have a different schedule are left alone.
        \App\Models\ScreenAssignment::query()
            ->where('schedule_id', $schedule->id)
            ->whereNotIn('screen_id', $selectedScreenIds)
            ->when($blockedScreenIds !== [], fn ($query) => $query->whereNotIn('screen_id', $blockedScreenIds))
            ->delete();

        // 2. Assign schedule to each selected screen
        foreach ($screens as $sc) {
            \App\Models\ScreenAssignment::query()->updateOrCreate(
                [
                    'scope' => 'screen',
                    'screen_id' => $sc->id,
                    'schedule_id' => $schedule->id,
                ],
                [
                    'branch_id' => $sc->branch_id,
                    'location_id' => $sc->location_id,
                    'playlist_id' => $playlistId,
                    'priority' => 300,
                    'playback_rule' => \App\Models\ScreenAssignment::RULE_INTERLEAVE,
                    'return_to_default' => true,
                    'status' => \App\Models\ScreenAssignment::ACTIVE,
                    'assigned_by' => auth()->id(),
                    'published_at' => now(),
                ]
            );
        }

        $assignedScreens = Screen::query()
            ->whereIn('id', ScreenAssignment::query()
                ->where('schedule_id', $schedule->id)
                ->active()
                ->whereNotNull('screen_id')
                ->pluck('screen_id'))
            ->orderBy('screen_code')
            ->get(['id', 'screen_code', 'screen_name']);

        $assignedCount = $assignedScreens->count();
        $schedule->update(['display_count' => $assignedCount]);

        ActivityLogger::log('schedule.assigned', "Assigned schedule \"{$schedule->name}\" to {$assignedCount} display(s).", $schedule);

        $screenPayload = $assignedScreens->map(fn (Screen $screen) => [
            'id' => $screen->id,
            'code' => $screen->screen_code,
            'name' => $screen->screen_name,
        ])->values();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => $assignedCount === 1
                    ? "Schedule '{$schedule->name}' is now on 1 TV."
                    : "Schedule '{$schedule->name}' is now on {$assignedCount} TVs.",
                'display_count' => $assignedCount,
                'schedule_id' => $schedule->id,
                'screen_ids' => $screenPayload->pluck('id')->all(),
                'screens' => $screenPayload,
            ]);
        }

        return redirect()->route('schedules.index')->with('success', "Schedule '{$schedule->name}' assigned to {$assignedCount} display(s) successfully.");
    }

    /**
     * Active schedules already on each display, so the assign list can lock a TV
     * that belongs to a different schedule.
     *
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, array{id: int, name: string}>>
     */
    private function schedulesByScreen()
    {
        return ScreenAssignment::query()
            ->active()
            ->whereNotNull('screen_id')
            ->whereNotNull('schedule_id')
            ->with('schedule:id,name')
            ->get()
            ->groupBy('screen_id')
            ->map(function ($rows) {
                return $rows
                    ->map(fn (ScreenAssignment $row) => [
                        'id' => (int) $row->schedule_id,
                        'name' => (string) ($row->schedule?->name ?: 'Schedule'),
                    ])
                    ->unique('id')
                    ->values();
            });
    }

    /**
     * Displays in this selection that already play a different schedule.
     *
     * @param  list<int>  $screenIds
     * @return \Illuminate\Support\Collection<int, array{screen_id: int, screen_code: string, schedule_names: list<string>}>
     */
    private function otherScheduleConflicts(Schedule $schedule, array $screenIds)
    {
        if ($screenIds === []) {
            return collect();
        }

        return ScreenAssignment::query()
            ->active()
            ->whereIn('screen_id', $screenIds)
            ->whereNotNull('schedule_id')
            ->where('schedule_id', '!=', $schedule->id)
            ->with(['screen:id,screen_code', 'schedule:id,name'])
            ->get()
            ->groupBy('screen_id')
            ->map(function ($rows) {
                $first = $rows->first();

                return [
                    'screen_id' => (int) $first->screen_id,
                    'screen_code' => $first->screen?->screen_code ?: ('Display '.$first->screen_id),
                    'schedule_names' => $rows->map(fn (ScreenAssignment $row) => $row->schedule?->name)
                        ->filter()
                        ->unique()
                        ->values()
                        ->all(),
                ];
            })
            ->values();
    }

    /**
     * Keep a playlist-derived slot label in sync when its selected playlist changes,
     * while preserving names that are intentionally customized (for example "Lunch").
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, true>|null  $otherPlaylistNames  lowercased playlist names that belong to other playlists
     */
    private function scheduleItemName(array $item, ?Playlist $playlist, ?array $otherPlaylistNames = null): string
    {
        $name = trim((string) ($item['name'] ?? ''));
        if (! $playlist) {
            return $name !== '' ? $name : 'Scheduled Instance';
        }

        if ($name === '') {
            return $playlist->name;
        }

        if ($name !== $playlist->name) {
            $lookup = $otherPlaylistNames;
            if ($lookup === null) {
                $lookup = Playlist::query()
                    ->where('id', '!=', $playlist->id)
                    ->pluck('name')
                    ->mapWithKeys(fn ($n) => [mb_strtolower(trim((string) $n)) => true])
                    ->all();
            }

            if (isset($lookup[mb_strtolower($name)])) {
                return $playlist->name;
            }
        }

        return $name;
    }

    /**
     * The assignment row stores a representative playlist alongside its schedule.
     * Update it when the schedule's default or first slot playlist changes.
     */
    private function syncAssignedPlaylist(Schedule $schedule): void
    {
        $playlistId = $schedule->items()->whereNotNull('playlist_id')->value('playlist_id')
            ?? $schedule->default_playlist_id;

        $assignments = ScreenAssignment::query()->where('schedule_id', $schedule->id);
        if ($schedule->screen_assignment_id) {
            $assignments->orWhere('id', $schedule->screen_assignment_id);
        }

        $assignments->update(['playlist_id' => $playlistId]);
    }

    /**
     * Daily plays every day. Weekly keeps only the checked weekdays.
     *
     * @param  array<string, mixed>  $item
     * @return list<string>|null
     */
    private function storedRepeatDays(array $item): ?array
    {
        if (strtolower((string) ($item['repeat'] ?? 'daily')) !== 'weekly') {
            return null;
        }

        $days = [];
        foreach ((array) ($item['repeat_days'] ?? []) as $day) {
            $day = trim((string) $day);
            if (in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true)) {
                $days[$day] = $day;
            }
        }

        return array_values($days) ?: null;
    }

    private function builderPlaylists()
    {
        return Playlist::query()
            ->active()
            ->where('is_direct', false)
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Playlist>  $playlists
     * @return array<string, string>
     */
    private function playlistMediaUrls($playlists): array
    {
        $urls = [];
        foreach ($playlists as $playlist) {
            $urls[(string) $playlist->id] = route('playlists.media', ['playlist' => $playlist, 'studio' => 1], false);
        }

        return $urls;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function syncScheduleItems(Schedule $schedule, array $items): void
    {
        $colored = SchedulePlaylistColors::apply($items);
        $playlistIds = collect($colored)
            ->pluck('playlist_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $playlists = $playlistIds === []
            ? collect()
            : Playlist::query()->whereIntegerInRaw('id', $playlistIds)->get(['id', 'name'])->keyBy('id');

        $allPlaylistNames = Playlist::query()
            ->pluck('name')
            ->mapWithKeys(fn ($n) => [mb_strtolower(trim((string) $n)) => true])
            ->all();

        $rows = [];
        $now = now();
        foreach ($colored as $item) {
            $playlist = ! empty($item['playlist_id']) ? $playlists->get((int) $item['playlist_id']) : null;
            $namesForItem = $allPlaylistNames;
            if ($playlist) {
                unset($namesForItem[mb_strtolower(trim((string) $playlist->name))]);
            }

            $rows[] = [
                'schedule_id' => $schedule->id,
                'playlist_id' => $playlist?->id,
                'name' => $this->scheduleItemName($item, $playlist, $namesForItem),
                'start_time' => $item['start_time'],
                'end_time' => $item['end_time'],
                'start_date' => ! empty($item['start_date']) ? $item['start_date'] : null,
                'end_date' => ! empty($item['end_date']) ? $item['end_date'] : null,
                'repeat' => $item['repeat'] ?? 'daily',
                'repeat_days' => ($days = $this->storedRepeatDays($item)) !== null ? json_encode($days) : null,
                'repeat_forever' => strtolower((string) ($item['repeat'] ?? 'daily')) === 'never'
                    ? 0
                    : (isset($item['repeat_forever']) ? (int) (bool) filter_var($item['repeat_forever'], FILTER_VALIDATE_BOOLEAN) : 1),
                'playback_mode' => $item['playback_mode'] ?? 'play_items_as_per_count',
                'overlap_count' => $item['overlap_count'] ?? 1,
                'overlap_cycle' => $item['overlap_cycle'] ?? 'cycle',
                'color' => $item['color'],
                'track' => $item['track'] ?? 2,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            ScheduleItem::query()->insert($rows);
        }
    }

    /**
     * Next free "Untitled Schedule N". If 1 exists, the new schedule is 2.
     */
    private function nextUntitledScheduleName(): string
    {
        return $this->nextScheduleName('Untitled Schedule');
    }

    /**
     * Next free "Prefix N", skipping numbers already stored.
     */
    private function nextScheduleName(string $prefix): string
    {
        $used = [];
        $pattern = '/^'.preg_quote($prefix, '/').' (\d+)$/i';
        foreach (Schedule::query()->pluck('name') as $name) {
            if (preg_match($pattern, trim((string) $name), $match)) {
                $used[(int) $match[1]] = true;
            }
        }

        $number = 1;
        while (isset($used[$number])) {
            $number++;
        }

        return $prefix.' '.$number;
    }

    /**
     * @return list<string>
     */
    private function takenScheduleNames(?int $ignoreId = null): array
    {
        return Schedule::query()
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->pluck('name')
            ->map(fn ($name) => mb_strtolower(trim((string) $name)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function duplicate(Schedule $schedule)
    {
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $schedule->loadMissing('items');
            $clone = $schedule->replicate(['id', 'created_at', 'updated_at']);
            $clone->name = $schedule->name . ' (Copy)';
            $clone->save();

            foreach ($schedule->items as $item) {
                $itemClone = $item->replicate(['id', 'schedule_id', 'created_at', 'updated_at']);
                $itemClone->schedule_id = $clone->id;
                $itemClone->save();
            }

            \Illuminate\Support\Facades\DB::commit();
            \App\Support\ActivityLogger::log('schedule.duplicated', 'Duplicated schedule '.$schedule->name.' as '.$clone->name.'.', $clone);

            return redirect()->route('schedules.index')->with('success', "Schedule cloned as \"{$clone->name}\".");
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            return back()->with('error', 'Failed to clone schedule: ' . $e->getMessage());
        }
    }
}
