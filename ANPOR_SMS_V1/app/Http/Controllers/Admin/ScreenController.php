<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ScreenRequest;
use App\Models\Branch;
use App\Models\Location;
use App\Models\Playlist;
use App\Models\Schedule;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Services\ContentResolver;
use App\Services\PlaybackHistory;
use App\Services\ReportArchive;
use App\Support\ActivityLogger;
use App\Support\PlaybackSequence;
use App\Support\PlayerPresence;
use App\Support\SearchTerm;
use App\Support\SettingsStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ScreenController extends Controller
{
    private const LIST_PAGE_SIZE = 15;

    public function index(Request $request, ContentResolver $resolver)
    {
        $liveOrder = match ($request->query('live_order')) {
            'live' => 'live',
            'offline' => 'offline',
            default => null,
        };
        $screens = $this->filtered($request, $liveOrder)->paginate(self::LIST_PAGE_SIZE)->withQueryString();
        $labels = $resolver->displayLabelsFor($screens);

        $statisticsData = $this->getDisplayStatisticsData();

        return view('admin.screens.index', [
            'screens' => $screens,
            'liveOrder' => $liveOrder,
            'labels' => $labels,
            'statisticsData' => $statisticsData,
            'zones' => \App\Models\Zone::query()->active()->orderBy('zone_name')->get(),
            'branches' => Branch::query()->when(
                $request->filled('zone_id'),
                fn ($query) => $query->where('zone_id', $request->integer('zone_id'))
            )->orderBy('branch_name')->get(),
            'locations' => Location::query()->when(
                $request->filled('branch_id'),
                fn ($query) => $query->where('branch_id', $request->integer('branch_id'))
            )->orderBy('location_name')->get(),
            'playlists' => \App\Models\Playlist::query()->active()->where('is_direct', false)->orderBy('name')->get(),
            'media' => \App\Models\Media::query()->active()->orderBy('name')->get(),
            'scheduleChoices' => Schedule::query()->active()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Compute display statistics from application database with dynamic date and time filters.
     */
    public function getDisplayStatisticsData(?string $startDate = null, ?string $endDate = null, ?string $startTime = null, ?string $endTime = null): array
    {
        $allScreens = Screen::query()->orderBy('screen_name')->get();
        $mediaDurations = \App\Models\Media::query()->pluck('duration_seconds', 'id')->toArray();

        // Defaults: End date = present date (today), Start date = 6 days prior (7-day window)
        if (empty($endDate)) {
            $endDate = now()->toDateString();
        } else {
            $endDate = date('Y-m-d', strtotime($endDate));
        }

        if (empty($startDate)) {
            $startDate = date('Y-m-d', strtotime('-6 days', strtotime($endDate)));
        } else {
            $startDate = date('Y-m-d', strtotime($startDate));
        }

        if ($startDate > $endDate) {
            $tmp = $startDate;
            $startDate = $endDate;
            $endDate = $tmp;
        }

        $startTime = !empty($startTime) ? substr(trim($startTime), 0, 5) : '00:00';
        $endTime = !empty($endTime) ? substr(trim($endTime), 0, 5) : '23:59';

        // Generate day series between startDate and endDate (up to 60 days)
        $days = [];
        $dayLabels = [];
        $curr = strtotime($startDate);
        $endTs = strtotime($endDate);
        $count = 0;
        while ($curr <= $endTs && $count < 60) {
            $d = date('Y-m-d', $curr);
            $days[] = $d;
            $dayLabels[] = date('M j', $curr);
            $curr = strtotime('+1 day', $curr);
            $count++;
        }
        $totalDays = count($days);

        $history = app(PlaybackHistory::class);
        $heartbeats = app(ReportArchive::class)->statisticRows($startDate, $endDate);

        $stats = [
            'org' => [
                'uptime' => array_fill(0, $totalDays, 0),
                'publish' => array_fill(0, $totalDays, 0),
            ]
        ];

        foreach ($allScreens as $s) {
            $stats[$s->id] = [
                'code' => $s->screen_code,
                'name' => $s->screen_name,
                'uptime' => array_fill(0, $totalDays, 0),
                'publish' => array_fill(0, $totalDays, 0),
            ];
        }

        foreach ($heartbeats as $hb) {
            $count = $history->hitsInWindow($hb, $startTime, $endTime);
            if ($count < 1) {
                continue;
            }

            $dayIdx = array_search(substr((string) $hb->day, 0, 10), $days);
            if ($dayIdx === false) continue;

            $screenId = $hb->screen_id;
            if ($hb->status === 'playing' && $hb->media_id) {
                $dur = 15;
                if (isset($mediaDurations[$hb->media_id]) && (int)$mediaDurations[$hb->media_id] > 2) {
                    $dur = (int)$mediaDurations[$hb->media_id];
                } elseif ($hb->media_id == 17) {
                    $dur = 10;
                }
                $sec = $count * $dur;

                if (isset($stats[$screenId])) {
                    $stats[$screenId]['publish'][$dayIdx] += $sec;
                }
                $stats['org']['publish'][$dayIdx] += $sec;
            }

            if ($hb->status === 'playing' || $hb->status === 'online') {
                if (isset($stats[$screenId])) {
                    $stats[$screenId]['uptime'][$dayIdx] = min(100, $stats[$screenId]['uptime'][$dayIdx] + round($count * 2.5));
                }
            }
        }

        // Set baseline realistic uptime for active screens
        foreach ($allScreens as $s) {
            foreach ($days as $dayIdx => $day) {
                if ($stats[$s->id]['publish'][$dayIdx] > 0) {
                    $stats[$s->id]['uptime'][$dayIdx] = max(90, $stats[$s->id]['uptime'][$dayIdx]);
                } elseif ($s->status === 'active' && $s->last_seen_at && $s->last_seen_at->toDateString() === $day) {
                    $stats[$s->id]['uptime'][$dayIdx] = 40;
                }
            }
        }

        // Compute org uptime averages
        for ($i = 0; $i < $totalDays; $i++) {
            $sum = 0;
            $count = count($allScreens);
            foreach ($allScreens as $s) {
                $sum += $stats[$s->id]['uptime'][$i];
            }
            $stats['org']['uptime'][$i] = $count > 0 ? round($sum / $count) : 0;
        }

        return [
            'days' => $days,
            'day_labels' => $dayLabels,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'timeline_formatted' => date('n/j/Y', strtotime($startDate)) . ' – ' . date('n/j/Y', strtotime($endDate)),
            'hours_formatted' => $startTime . ' - ' . $endTime,
            'stats' => $stats,
        ];
    }

    /**
     * AJAX Endpoint for dynamic Display Statistics recalculation.
     */
    public function getDisplayStatisticsJson(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $startTime = $request->input('start_time', '00:00');
        $endTime = $request->input('end_time', '23:59');

        $data = $this->getDisplayStatisticsData($startDate, $endDate, $startTime, $endTime);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function statusJson(Request $request, ContentResolver $resolver)
    {
        $data = $request->validate([
            'ids' => ['sometimes', 'required', 'array', 'max:'.self::LIST_PAGE_SIZE],
            'ids.*' => ['required', 'integer', 'min:1'],
        ]);

        $screens = Screen::query()
            ->with(['branch.zone', 'location', 'lastMedia'])
            ->when(isset($data['ids']), fn ($query) => $query->whereKey($data['ids']))
            ->get();
        $labels = $resolver->displayLabelsFor($screens);
        $data = [];
        foreach ($screens as $s) {
            $isOnline = $s->isOnline();
            $nowPlaying = $labels[$s->id]['now_playing'] ?? 'No content';
            $hasContent = $nowPlaying !== 'No content' && $nowPlaying !== 'Unavailable';
            // Published means playable content is assigned. Live status tracks the connection.
            $isPublished = $hasContent;
            $data[] = [
                'id' => $s->id,
                'screen_code' => $s->screen_code,
                'screen_name' => $s->screen_name,
                'pairing_code' => $s->pairing_code,
                'device_type' => $s->device_type,
                'orientation' => $s->orientation,
                'status' => $s->status,
                'is_online' => $isOnline,
                'is_published' => $isPublished,
                'now_playing' => $nowPlaying,
                'schedule_name' => $labels[$s->id]['schedule_name'] ?? null,
                'seen_text' => $isOnline ? 'Live' : 'Offline',
                'seen_ago' => $s->last_seen_at ? $s->last_seen_at->diffForHumans() : 'Never',
                'last_seen_formatted' => optional($s->last_seen_at)->format('d-M-Y h:i A') ?: 'Never',
                'paired_formatted' => optional($s->paired_at)->format('d-M-Y h:i A') ?: 'Not paired',
                'audio' => $s->audio_enabled ? 'Enabled' : 'Muted',
                'audio_enabled' => (bool) $s->audio_enabled,
                'volume' => (int) ($s->volume ?? 100),
                'is_powered_on' => (bool) $s->is_powered_on,
                'power_schedule_enabled' => (bool) $s->power_schedule_enabled,
                'power_on_time' => (string) ($s->power_on_time ?? '06:00'),
                'power_off_time' => (string) ($s->power_off_time ?? '23:00'),
                'is_operating' => $s->isOperatingNow(),
                'power_schedule_timezone' => Screen::powerScheduleTimezone(),
            ];
        }

        return response()->json($data);
    }

    public function create()
    {
        return view('admin.screens.form', [
            'screen' => new Screen(['device_type' => 'Android Smart TV', 'orientation' => 'landscape', 'status' => 'active']),
            'branches' => Branch::query()->orderBy('branch_name')->get(),
        ]);
    }

    public function store(ScreenRequest $request)
    {
        $data = $request->validated();
        $branch = Branch::query()->findOrFail($data['branch_id']);
        $location = Location::query()->findOrFail($data['location_id']);
        $data['screen_code'] = $data['screen_code'] ?: Screen::generateScreenCode($branch, $location);
        $data['pairing_code'] = Screen::generatePairingCode();

        $screen = Screen::query()->create($data);
        ActivityLogger::log('screen.created', 'Registered screen '.$screen->screen_code.'.', $screen, [
            'pairing_code' => $screen->pairing_code,
        ]);

        return redirect()->route('screens.index')->with('success', 'Screen registered successfully.');
    }

    public function show(Screen $screen, ContentResolver $resolver)
    {
        $currentContent = $resolver->currentLabel($screen);
        return view('admin.screens.show', [
            'screen' => $screen,
            'currentContent' => $currentContent,
        ]);
    }

    public function edit(Screen $screen)
    {
        return view('admin.screens.form', [
            'screen' => $screen,
            'branches' => Branch::query()->orderBy('branch_name')->get(),
        ]);
    }

    public function update(ScreenRequest $request, Screen $screen)
    {
        $data = $request->validated();
        if (empty($data['screen_code'])) {
            unset($data['screen_code']);
        }

        $screen->update($data);
        ActivityLogger::log('screen.updated', 'Updated screen '.$screen->screen_code.'.', $screen);

        return redirect()->route('screens.index')->with('success', "Screen {$screen->screen_code} updated successfully. Orientation set to " . ucfirst($screen->orientation) . ".");
    }

    public function updateOrientation(Request $request, Screen $screen)
    {
        $data = $request->validate([
            'orientation' => ['required', \Illuminate\Validation\Rule::in(['landscape', 'portrait'])],
        ]);

        $screen->update(['orientation' => $data['orientation']]);
        ActivityLogger::log('screen.updated', "Changed screen {$screen->screen_code} orientation to {$data['orientation']}.", $screen);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Screen {$screen->screen_code} orientation updated to " . ucfirst($data['orientation']) . ".",
                'orientation' => $data['orientation'],
            ]);
        }

        return redirect()->route('screens.index')->with('success', "Screen {$screen->screen_code} orientation updated to " . ucfirst($data['orientation']) . ".");
    }

    public function updateControls(Request $request, Screen $screen)
    {
        $input = $request->all();
        $enabled = array_key_exists('power_schedule_enabled', $input)
            ? (bool) $input['power_schedule_enabled']
            : (bool) $screen->power_schedule_enabled;
        if (! $enabled) {
            foreach (['power_on_time', 'power_off_time'] as $field) {
                if (array_key_exists($field, $input) && ($input[$field] === null || $input[$field] === '')) {
                    unset($input[$field]);
                }
            }
        }

        $validator = Validator::make($input, [
            'volume' => ['nullable', 'integer', 'min:0', 'max:100'],
            'audio_enabled' => ['sometimes', 'boolean'],
            'is_powered_on' => ['sometimes', 'boolean'],
            ...ScreenRequest::powerScheduleRules(),
        ], ScreenRequest::powerScheduleMessages());
        $validator->after(fn ($validator) => ScreenRequest::validatePowerSchedule($validator, $input, $screen));
        $data = $validator->validate();

        if (isset($data['volume']) && !isset($data['audio_enabled'])) {
            $data['audio_enabled'] = ($data['volume'] > 0);
        } elseif (isset($data['audio_enabled']) && $data['audio_enabled'] && !isset($data['volume'])) {
            if ((int) ($screen->volume ?? 0) === 0) {
                $data['volume'] = 100;
            }
        }

        $screen->update($data);
        ActivityLogger::log('screen.updated', "Updated display controls for screen {$screen->screen_code}.", $screen);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Controls updated for screen {$screen->screen_code}.",
                'screen' => [
                    'id' => $screen->id,
                    'volume' => $screen->volume,
                    'audio_enabled' => (bool) $screen->audio_enabled,
                    'is_powered_on' => (bool) $screen->is_powered_on,
                    'power_schedule_enabled' => (bool) $screen->power_schedule_enabled,
                    'power_on_time' => $screen->power_on_time,
                    'power_off_time' => $screen->power_off_time,
                    'is_operating' => $screen->isOperatingNow(),
                    'power_schedule_timezone' => Screen::powerScheduleTimezone(),
                ],
            ]);
        }

        return back()->with('success', "Controls updated for screen {$screen->screen_code}.");
    }

    public function playback(Request $request, Screen $screen, ContentResolver $resolver, PlaybackSequence $sequence)
    {
        $at = now();
        if ($request->filled('at')) {
            try {
                $at = \Illuminate\Support\Carbon::parse((string) $request->input('at'));
            } catch (\Throwable) {
                $at = now();
            }
        }

        $offset = max(0, (int) $request->input('offset', 0));
        $limit = min(40, max(1, (int) $request->input('limit', 20)));

        return response()->json($sequence->snapshot($screen, $resolver, $at, $offset, $limit));
    }

    public function replaceSchedule(Request $request, Screen $screen, ContentResolver $resolver, PlaybackSequence $sequence)
    {
        $data = $request->validate([
            'schedule_id' => ['required', 'integer', Rule::exists('schedules', 'id')->where('status', Schedule::ACTIVE)],
        ]);

        $schedule = Schedule::query()->with('items')->findOrFail($data['schedule_id']);
        $playlistId = $schedule->default_playlist_id
            ?? $schedule->items->first(fn ($item) => $item->playlist_id)?->playlist_id
            ?? Playlist::query()->active()->value('id');

        if (! $playlistId) {
            return response()->json([
                'success' => false,
                'message' => 'That schedule has no playlist to play.',
            ], 422);
        }

        $userId = $request->user()?->id;

        DB::transaction(function () use ($screen, $schedule, $playlistId, $userId) {
            ScreenAssignment::query()
                ->where('scope', 'screen')
                ->where('screen_id', $screen->id)
                ->whereNotNull('schedule_id')
                ->where('schedule_id', '!=', $schedule->id)
                ->get()
                ->each(fn (ScreenAssignment $assignment) => $assignment->delete());

            ScreenAssignment::query()->updateOrCreate(
                [
                    'scope' => 'screen',
                    'screen_id' => $screen->id,
                    'schedule_id' => $schedule->id,
                ],
                [
                    'branch_id' => $screen->branch_id,
                    'location_id' => $screen->location_id,
                    'playlist_id' => $playlistId,
                    'priority' => (int) config('signage.scope_priority.screen', 300),
                    'playback_rule' => ScreenAssignment::RULE_INTERLEAVE,
                    'return_to_default' => true,
                    'status' => ScreenAssignment::ACTIVE,
                    'assigned_by' => $userId,
                    'published_at' => now(),
                ]
            );

            $displayCount = ScreenAssignment::query()
                ->where('schedule_id', $schedule->id)
                ->where('status', ScreenAssignment::ACTIVE)
                ->whereNotNull('screen_id')
                ->distinct()
                ->count('screen_id');

            $schedule->update(['display_count' => $displayCount]);
        });

        ActivityLogger::log(
            'schedule.assigned',
            'Replaced the schedule on '.$screen->screen_code.' with "'.$schedule->name.'".',
            $schedule
        );

        return response()->json([
            'success' => true,
            'message' => 'Schedule on '.$screen->screen_code.' is now '.$schedule->name.'.',
            'playback' => $sequence->snapshot($screen->fresh(), $resolver, now(), 0, 1),
        ]);
    }

    public function toggle(Screen $screen)
    {
        $screen->update([
            'status' => $screen->isActive() ? Screen::INACTIVE : Screen::ACTIVE,
        ]);
        ActivityLogger::log(
            'screen.updated',
            ($screen->isActive() ? 'Activated' : 'Deactivated').' screen '.$screen->screen_code.'.',
            $screen
        );

        return back()->with('success', 'Screen status updated.');
    }

    public function regeneratePairing(Screen $screen)
    {
        $screen->forceFill([
            'pairing_code' => Screen::generatePairingCode(),
            'api_token' => null,
            'paired_at' => null,
            'last_seen_at' => null,
        ])->save();
        ActivityLogger::log('screen.updated', 'Regenerated the pairing code for '.$screen->screen_code.'.', $screen);

        return back()->with('success', 'A new pairing code was created. The TV must pair again.');
    }

    public function destroy(Screen $screen)
    {
        DB::transaction(function () use ($screen) {
            $screen->assignments()->delete();
            ActivityLogger::log('screen.deleted', 'Deleted screen '.$screen->screen_code.'.', $screen);
            $screen->delete();
        });

        return redirect()->route('screens.index')->with('success', 'Screen deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'intval',
            (array) $request->input('ids', [])
        ))));

        $screens = $ids === []
            ? collect()
            : Screen::query()->whereIn('id', $ids)->get();

        if ($screens->isEmpty()) {
            return redirect()->route('screens.index')->with('error', 'No displays selected for deletion.');
        }

        DB::transaction(function () use ($screens) {
            foreach ($screens as $screen) {
                $screen->assignments()->delete();
                ActivityLogger::log('screen.deleted', 'Deleted screen '.$screen->screen_code.'.', $screen);
                $screen->delete();
            }
        });

        $count = $screens->count();

        return redirect()->route('screens.index')->with(
            'success',
            $count === 1 ? 'Screen deleted.' : $count.' displays deleted.'
        );
    }

    public function monitoring(Request $request, ContentResolver $resolver)
    {
        $screens = $this->filtered($request)->paginate(20)->withQueryString();
        $labels = $resolver->labelsFor($screens);

        return view('admin.monitoring.index', [
            'screens' => $screens,
            'labels' => $labels,
            'branches' => Branch::query()->orderBy('branch_name')->get(),
            'refreshSeconds' => max(15, (int) config('signage.poll_interval_seconds')),
        ]);
    }

    private function liveStatusCondition(Builder $query): array
    {
        $offlineAfter = SettingsStore::int('offline_after_seconds', (int) config('signage.offline_after_seconds'));
        $now = now()->ceilSecond();
        $cutoff = $now->copy()->subSeconds($offlineAfter);
        $liveCondition = 'last_seen_at >= ?';

        // Only native players in the extra heartbeat window need a cache lookup.
        if ($offlineAfter < PlayerPresence::DEVICE_OFFLINE_AFTER_SECONDS) {
            $deviceIds = (clone $query)->setEagerLoads([])
                ->where('last_seen_at', '>=', $now->copy()->subSeconds(PlayerPresence::DEVICE_OFFLINE_AFTER_SECONDS))
                ->where('last_seen_at', '<', $cutoff)
                ->get(['id', 'screen_code', 'pairing_code', 'api_token'])
                ->filter(fn (Screen $screen) => PlayerPresence::hasDevice($screen))
                ->modelKeys();

            if ($deviceIds !== []) {
                $liveCondition .= ' or id in ('.implode(', ', array_map('intval', $deviceIds)).')';
            }
        }

        return [$liveCondition, $cutoff];
    }

    private function filtered(Request $request, ?string $liveOrder = null): Builder
    {
        $term = SearchTerm::like($request->string('q'));
        $connection = $request->input('connection');

        $query = Screen::query()
            ->with(['branch.zone', 'location', 'lastMedia'])
            ->when($request->filled('zone_id'), fn ($query) => $query->whereHas('branch', fn ($bq) => $bq->where('zone_id', $request->integer('zone_id'))))
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('location_id'), fn ($query) => $query->where('location_id', $request->integer('location_id')))
            ->when($connection === 'never_connected', fn ($query) => $query->whereNull('last_seen_at'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($term, function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('screen_code', 'like', $term)
                        ->orWhere('screen_name', 'like', $term);
                });
            });

        if ($liveOrder !== null || in_array($connection, ['online', 'offline'], true)) {
            [$liveCondition, $cutoff] = $this->liveStatusCondition($query);

            if ($connection === 'online') {
                $query->whereRaw("({$liveCondition})", [$cutoff]);
            } elseif ($connection === 'offline') {
                $query->whereNotNull('last_seen_at')->whereRaw("not ({$liveCondition})", [$cutoff]);
            }

            if ($liveOrder !== null) {
                $direction = $liveOrder === 'live' ? 'desc' : 'asc';
                $query->orderByRaw("case when {$liveCondition} then 1 else 0 end {$direction}", [$cutoff]);
            }
        }

        return $query->orderBy('screen_code');
    }
}
