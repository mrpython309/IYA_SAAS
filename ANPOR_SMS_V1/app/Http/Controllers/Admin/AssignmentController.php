<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignmentRequest;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\ScreenAssignment;
use App\Services\AssignmentPublisher;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));

        if (Cache::add('assignments.prune-orphans', 1, now()->addMinutes(10))) {
            ScreenAssignment::query()
                ->whereNotNull('schedule_id')
                ->whereDoesntHave('schedule')
                ->delete();
        }

        app(\App\Services\ContentResolver::class)->retireExpiredOnce(
            ScreenAssignment::query()->active()->with(['schedule', 'legacySchedule'])->get()
        );

        $assignments = ScreenAssignment::query()
            ->with([
                'zone',
                'branch.zone',
                'location',
                'screen.branch.zone',
                'playlist' => fn ($query) => $query->withCount('items'),
                'assigner',
                'schedule.defaultPlaylist' => fn ($query) => $query->withCount('items'),
                'schedule.items.playlist' => fn ($query) => $query->withCount('items'),
                'legacySchedule.defaultPlaylist' => fn ($query) => $query->withCount('items'),
                'legacySchedule.items.playlist' => fn ($query) => $query->withCount('items'),
            ])
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($term, function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->whereHas('playlist', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('schedule.defaultPlaylist', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('legacySchedule.defaultPlaylist', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('schedule.items.playlist', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('legacySchedule.items.playlist', fn ($query) => $query->where('name', 'like', $term))
                        ->orWhereHas('screen', fn ($query) => $query->where('screen_code', 'like', $term));
                });
            })
            ->latest('published_at')
            ->paginate(15)
            ->withQueryString();

        $previewColumns = ['id', 'uuid', 'name', 'type', 'disk', 'file_path', 'file_size', 'status', 'updated_at'];

        return view('admin.assignments.index', [
            'assignments' => $assignments,
            'screens' => \App\Models\Screen::query()->with(['branch.zone', 'location'])->orderBy('screen_code')->get(),
            'zones' => \App\Models\Zone::query()->active()->orderBy('zone_name')->get(),
            'branches' => Branch::query()->when(
                $request->filled('zone_id'),
                fn ($q) => $q->where('zone_id', $request->integer('zone_id'))
            )->orderBy('branch_name')->get(),
            'locations' => \App\Models\Location::query()->when(
                $request->filled('branch_id'),
                fn ($q) => $q->where('branch_id', $request->integer('branch_id'))
            )->orderBy('location_name')->get(),
            'playlists' => Playlist::query()->active()->where('is_direct', false)->with([
                'items' => fn ($query) => $query->orderBy('display_order'),
                'items.media' => fn ($query) => $query->select($previewColumns),
            ])->orderBy('name')->get(),
            'media' => Media::query()->active()->select($previewColumns)->orderBy('name')->get(),
            'selectedSchedule' => $request->filled('schedule_id') ? \App\Models\Schedule::query()->find($request->integer('schedule_id')) : null,
        ]);
    }

    public function create(Request $request)
    {
        return redirect()->route('assignments.index', $request->query());
    }

    public function store(AssignmentRequest $request, AssignmentPublisher $publisher)
    {
        $created = $publisher->publish($request->user(), $request->validated());
        $first = $created[0];

        return redirect()
            ->route('assignments.index', ['tab' => 'list'])
            ->with('success', count($created) === 1
                ? 'Content published. The playlist is on the screen for its scheduled time, and the assignment is in history.'
                : 'Content published to '.count($created).' displays. Each assignment is in history.');
    }

    public function show(ScreenAssignment $assignment)
    {
        $assignment->load(['branch', 'location', 'screen', 'playlist.items.media', 'assigner', 'schedule.items']);

        return view('admin.assignments.show', compact('assignment'));
    }

    public function toggle(Request $request, ScreenAssignment $assignment)
    {
        $data = $request->validate([
            'status' => ['sometimes', 'required', Rule::in([ScreenAssignment::ACTIVE, ScreenAssignment::INACTIVE])],
        ]);

        $newStatus = $data['status'] ?? ($assignment->isActive() ? ScreenAssignment::INACTIVE : ScreenAssignment::ACTIVE);

        if ($newStatus !== $assignment->status) {
            $updates = ['status' => $newStatus];
            if ($newStatus === ScreenAssignment::ACTIVE) {
                $schedule = $assignment->effective_schedule;
                if ($schedule && ! $schedule->isActive()) {
                    throw ValidationException::withMessages(['status' => 'Activate the schedule before resuming this assignment.']);
                }

                $now = now();
                if ($schedule && ($schedule->hasFinished($now) ||
                    (! $schedule->repeat_forever && $schedule->end_date?->lt($now->copy()->startOfDay())))) {
                    throw ValidationException::withMessages(['status' => 'This schedule has ended. Update its timing before resuming.']);
                }

                $updates['completed_at'] = null;
            }

            $assignment->update($updates);

            ActivityLogger::log(
                'assignment.updated',
                ($assignment->isActive() ? 'Activated' : 'Deactivated').' an assignment for playlist '.$assignment->playlist?->name.'.',
                $assignment
            );
        }


        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $assignment->status,
                'is_active' => $assignment->isActive(),
            ]);
        }

        return redirect()->route('assignments.index', ['tab' => 'list'])
            ->with('success', 'Assignment status updated. Affected screens will pick this up on the next check.');
    }

    public function destroy(Request $request, ScreenAssignment $assignment)
    {
        ActivityLogger::log('assignment.deleted', 'Removed an assignment.', $assignment);
        $assignment->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('assignments.index', ['tab' => 'list'])
            ->with('success', 'Assignment removed.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if ($ids === []) {
            return redirect()->route('assignments.index', ['tab' => 'list'])
                ->with('error', 'No assignments selected.');
        }

        $assignments = ScreenAssignment::query()->whereIn('id', $ids)->get();

        foreach ($assignments as $assignment) {
            ActivityLogger::log('assignment.deleted', 'Removed an assignment.', $assignment);
            $assignment->delete();
        }

        $count = $assignments->count();

        return redirect()->route('assignments.index', ['tab' => 'list'])
            ->with('success', $count === 1
                ? 'Assignment removed. The schedule was kept.'
                : $count.' assignments removed. The schedules were kept.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(bool $requireSchedule): array
    {
        return [
            'zones' => \App\Models\Zone::query()->active()->orderBy('zone_name')->get(),
            'branches' => Branch::query()->orderBy('branch_name')->get(),
            'playlists' => Playlist::query()->active()->where('is_direct', false)->orderBy('name')->get(),
            'media' => Media::query()->active()->orderBy('name')->get(),
            'requireSchedule' => $requireSchedule,
        ];
    }
}
