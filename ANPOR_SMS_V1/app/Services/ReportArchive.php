<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Models\Screen;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportArchive
{
    /**
     * True while finished days are being copied off the daily table.
     * Those days are then marked closed so a later refresh does not wipe them.
     */
    private bool $closing = false;

    /**
     * One stored report row for a media, playlist, display, or the All choice.
     * subject id 0 is All. Days run from the day it was created through today.
     *
     * @return array{hits: int, duration_seconds: int, displays: int, rows: list<array<string, mixed>>}
     */
    public function forRange(string $type, int $subjectId, string $from, string $to): array
    {
        $type = $this->type($type);
        $subjectId = max(0, $subjectId);
        $this->refreshSubject($type, $subjectId);

        $row = DB::table('reports')
            ->where('report_type', $type)
            ->where('subject_id', $subjectId)
            ->first();
        $days = $row ? (json_decode((string) $row->days, true) ?: []) : [];

        $hits = 0;
        $duration = 0;
        $screens = [];
        $lines = [];
        foreach ($days as $date => $day) {
            if ($date < $from || $date > $to || (int) ($day['hits'] ?? 0) < 1) {
                continue;
            }
            $hits += (int) $day['hits'];
            $duration += (int) $day['duration_seconds'];
            foreach ($day['lines'] ?? [] as $line) {
                $screens[(int) $line['screen_id']] = true;
                $lines[] = [
                    'day' => $date,
                    'display' => $line['display'],
                    'screen_id' => (int) $line['screen_id'],
                    'count' => (int) $line['count'],
                    'duration_seconds' => (int) $line['duration_seconds'],
                ];
            }
        }

        usort($lines, function (array $left, array $right): int {
            return strcmp($right['day'], $left['day']) ?: ($left['screen_id'] <=> $right['screen_id']);
        });

        return [
            'hits' => $hits,
            'duration_seconds' => $duration,
            'displays' => count($screens),
            'rows' => $lines,
        ];
    }

    /**
     * Copy every finished day onto the report rows, then delete those days
     * from the daily playback table. Today stays, because it is still changing.
     */
    public function closeCompletedDays(): int
    {
        $this->closing = true;
        try {
            $this->refreshAll();
        } finally {
            $this->closing = false;
        }

        return DB::table('screen_playback_daily')
            ->where('stat_date', '<', now()->toDateString())
            ->delete();
    }

    public function refreshAll(): void
    {
        $context = $this->context();
        $daily = $this->dailyRows();
        $playing = $this->playingRows($daily);

        $this->store('media', 0, $playing, $context, $this->earliest($context['mediaCreated']));
        foreach ($context['mediaCreated'] as $id => $created) {
            $this->store('media', (int) $id, $playing->where('media_id', (int) $id)->values(), $context, $created);
        }

        $playlistRows = $playing->where('playlist_id', '>', 0)->values();
        $this->store('playlist', 0, $playlistRows, $context, $this->earliest($context['playlistCreated']));
        foreach ($context['playlistCreated'] as $id => $created) {
            $this->store('playlist', (int) $id, $playing->where('playlist_id', (int) $id)->values(), $context, $created);
        }

        $this->store('display', 0, $playing, $context, $this->earliest($context['screenCreated']));
        foreach ($context['screenCreated'] as $id => $created) {
            $this->store(
                'display',
                (int) $id,
                $playing->where('screen_id', (int) $id)->values(),
                $context,
                $created,
                $daily->where('screen_id', (int) $id)->values()
            );
        }
    }

    public function refreshSubject(string $type, int $subjectId): void
    {
        $type = $this->type($type);
        $subjectId = max(0, $subjectId);
        $context = $this->context();
        $daily = $this->dailyRows();
        $playing = $this->playingRows($daily);
        $playback = null;

        if ($type === 'media' && $subjectId > 0) {
            $playing = $playing->where('media_id', $subjectId)->values();
            $created = $context['mediaCreated'][$subjectId] ?? null;
        } elseif ($type === 'playlist' && $subjectId > 0) {
            $playing = $playing->where('playlist_id', $subjectId)->values();
            $created = $context['playlistCreated'][$subjectId] ?? null;
        } elseif ($type === 'playlist') {
            $playing = $playing->where('playlist_id', '>', 0)->values();
            $created = $this->earliest($context['playlistCreated']);
        } elseif ($type === 'display' && $subjectId > 0) {
            $playing = $playing->where('screen_id', $subjectId)->values();
            $playback = $daily->where('screen_id', $subjectId)->values();
            $created = $context['screenCreated'][$subjectId] ?? null;
        } elseif ($type === 'display') {
            $created = $this->earliest($context['screenCreated']);
        } else {
            $created = $this->earliest($context['mediaCreated']);
        }

        $this->store($type, $subjectId, $playing, $context, $created, $playback);
    }

    /**
     * Rows the display statistics chart can still read after a finished day
     * has been removed from the daily table.
     *
     * @return Collection<int, object>
     */
    public function statisticRows(string $startDate, string $endDate): Collection
    {
        $today = now()->toDateString();
        $dailyByScreenDate = [];
        $daily = DB::table('screen_playback_daily')
            ->whereBetween('stat_date', [$startDate, $endDate])
            ->get(['stat_date', 'screen_id', 'media_id', 'status', 'hit_count', 'hours']);
        foreach ($daily as $row) {
            $day = substr((string) $row->stat_date, 0, 10);
            $dailyByScreenDate[$day][(int) $row->screen_id][] = $row;
        }

        $archived = [];
        if (Schema::hasTable('reports')) {
            $stored = DB::table('reports')
                ->where('report_type', 'display')
                ->where('subject_id', '>', 0)
                ->get(['subject_id', 'days']);
            foreach ($stored as $report) {
                foreach (json_decode((string) $report->days, true) ?: [] as $date => $day) {
                    if ($date < $startDate || $date > $endDate || $date >= $today) {
                        continue;
                    }
                    if (! array_key_exists('playback', $day) && empty($day['closed'])) {
                        continue;
                    }
                    $archived[$date][(int) $report->subject_id] = $day['playback'] ?? [];
                }
            }
        }

        $rows = collect();
        $cursor = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            $screens = array_unique(array_merge(
                array_keys($dailyByScreenDate[$date] ?? []),
                array_keys($archived[$date] ?? [])
            ));
            foreach ($screens as $screenId) {
                $screenId = (int) $screenId;
                if ($date < $today && isset($archived[$date][$screenId])) {
                    foreach ($archived[$date][$screenId] as $bucket) {
                        $rows->push($this->statisticRow(
                            $date,
                            $screenId,
                            (int) ($bucket['media_id'] ?? 0),
                            (string) ($bucket['status'] ?? ''),
                            (int) ($bucket['hit_count'] ?? 0),
                            (array) ($bucket['hours'] ?? [])
                        ));
                    }
                    continue;
                }
                foreach ($dailyByScreenDate[$date][$screenId] ?? [] as $row) {
                    $rows->push($this->statisticRow(
                        $date,
                        $screenId,
                        (int) $row->media_id,
                        (string) $row->status,
                        (int) $row->hit_count,
                        $this->hoursOf($row->hours)
                    ));
                }
            }
            $cursor->addDay();
        }

        return $rows;
    }

    /**
     * @param  Collection<int, object>  $rows
     * @param  array{screens: array<int, string>, durations: array<string, int>, mediaCreated: array<int, string>, playlistCreated: array<int, string>, screenCreated: array<int, string>}  $context
     * @param  Collection<int, object>|null  $playbackRows
     */
    private function store(string $type, int $subjectId, Collection $rows, array $context, ?string $createdOn, ?Collection $playbackRows = null): void
    {
        $today = now()->toDateString();
        $existing = DB::table('reports')->where('report_type', $type)->where('subject_id', $subjectId)->first();
        $existingDays = $existing ? (json_decode((string) $existing->days, true) ?: []) : [];
        $frozen = [];
        foreach ($existingDays as $date => $day) {
            if ($date < $today && ! empty($day['closed'])) {
                $frozen[$date] = $day;
            }
        }

        $built = [];
        foreach ($rows as $row) {
            $day = (string) $row->stat_date;
            $count = (int) $row->hit_count;
            if ($count < 1 || isset($frozen[$day])) {
                continue;
            }
            $screenId = (int) $row->screen_id;
            $seconds = $count * $this->seconds((int) $row->playlist_id, (int) $row->media_id, $context['durations']);
            if (! isset($built[$day][$screenId])) {
                $built[$day][$screenId] = [
                    'screen_id' => $screenId,
                    'display' => $context['screens'][$screenId] ?? ('Display #'.$screenId),
                    'count' => 0,
                    'duration_seconds' => 0,
                ];
            }
            $built[$day][$screenId]['count'] += $count;
            $built[$day][$screenId]['duration_seconds'] += $seconds;
        }

        $playbackByDay = [];
        if ($playbackRows !== null) {
            foreach ($playbackRows as $row) {
                $day = (string) $row->stat_date;
                if ((int) $row->hit_count < 1 || isset($frozen[$day])) {
                    continue;
                }
                $buckets = $playbackByDay[$day] ?? [];
                $this->addBucket($buckets, $row);
                $playbackByDay[$day] = $buckets;
            }
        }

        $start = $createdOn ?: $today;
        if ($existing) {
            $existingStart = substr((string) $existing->starts_on, 0, 10);
            if ($existingStart !== '' && $existingStart < $start) {
                $start = $existingStart;
            }
        }
        foreach ([$rows, $playbackRows ?? collect()] as $source) {
            foreach ($source as $row) {
                if ((string) $row->stat_date < $start) {
                    $start = (string) $row->stat_date;
                }
            }
        }
        foreach (array_keys($frozen) as $date) {
            if ($date < $start) {
                $start = $date;
            }
        }
        if ($start > $today) {
            $start = $today;
        }

        $days = $frozen;
        $dates = [$today => true];
        foreach (array_keys($built) as $date) {
            $dates[$date] = true;
        }
        foreach (array_keys($playbackByDay) as $date) {
            $dates[$date] = true;
        }
        foreach (array_keys($dates) as $date) {
            if (isset($frozen[$date])) {
                continue;
            }
            $includePlayback = $playbackRows !== null && $this->closing && $date < $today;
            $days[$date] = $this->dayPayload(
                array_values($built[$date] ?? []),
                $includePlayback ? array_values($playbackByDay[$date] ?? []) : null,
                $this->closing && $date < $today
            );
        }

        $cursor = Carbon::parse($start);
        $end = Carbon::parse($today);
        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            if (! isset($days[$date])) {
                $includePlayback = $playbackRows !== null && $this->closing && $date < $today;
                $days[$date] = $this->dayPayload([], $includePlayback ? [] : null, $this->closing && $date < $today);
            }
            $cursor->addDay();
        }
        ksort($days);

        $hits = 0;
        $duration = 0;
        $screenIds = [];
        foreach ($days as $day) {
            $hits += (int) ($day['hits'] ?? 0);
            $duration += (int) ($day['duration_seconds'] ?? 0);
            foreach ($day['lines'] ?? [] as $line) {
                $screenIds[(int) $line['screen_id']] = true;
            }
        }

        $saved = [
            'starts_on' => $start,
            'days' => json_encode($days, JSON_THROW_ON_ERROR),
            'hits' => $hits,
            'duration_seconds' => $duration,
            'display_count' => count($screenIds),
            'updated_at' => now(),
        ];
        if ($existing) {
            DB::table('reports')->where('id', $existing->id)->update($saved);

            return;
        }

        DB::table('reports')->insert($saved + [
            'report_type' => $type,
            'subject_id' => $subjectId,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>|null  $playback
     * @return array<string, mixed>
     */
    private function dayPayload(array $lines, ?array $playback, bool $closed): array
    {
        $hits = 0;
        $duration = 0;
        foreach ($lines as $line) {
            $hits += (int) $line['count'];
            $duration += (int) $line['duration_seconds'];
        }
        $day = [
            'hits' => $hits,
            'duration_seconds' => $duration,
            'displays' => count($lines),
            'lines' => $lines,
        ];
        if ($closed) {
            $day['closed'] = true;
        }
        if ($playback !== null) {
            $day['playback'] = $playback;
        }

        return $day;
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     */
    private function addBucket(array &$buckets, object $row): void
    {
        $key = ((int) $row->media_id).'|'.$row->status;
        if (! isset($buckets[$key])) {
            $buckets[$key] = [
                'media_id' => (int) $row->media_id,
                'status' => (string) $row->status,
                'hit_count' => 0,
                'hours' => [],
            ];
        }
        $buckets[$key]['hit_count'] += (int) $row->hit_count;
        foreach ($this->hoursOf($row->hours) as $hour => $count) {
            $hour = (string) (int) $hour;
            $buckets[$key]['hours'][$hour] = (int) ($buckets[$key]['hours'][$hour] ?? 0) + (int) $count;
        }
    }

    /**
     * @return array<string, int>
     */
    private function hoursOf(mixed $hours): array
    {
        if (is_string($hours)) {
            $hours = json_decode($hours, true) ?: [];
        }

        return is_array($hours) ? $hours : [];
    }

    /**
     * @return object{day: string, screen_id: int, media_id: int, status: string, hit_count: int, hours: array<string, int>}
     */
    private function statisticRow(string $day, int $screenId, int $mediaId, string $status, int $hitCount, array $hours): object
    {
        return (object) [
            'day' => $day,
            'screen_id' => $screenId,
            'media_id' => $mediaId,
            'status' => $status,
            'hit_count' => $hitCount,
            'hours' => $hours,
        ];
    }

    /**
     * @return Collection<int, object>
     */
    private function dailyRows(): Collection
    {
        return DB::table('screen_playback_daily')
            ->get(['stat_date', 'screen_id', 'playlist_id', 'media_id', 'status', 'hit_count', 'hours'])
            ->map(function (object $row): object {
                $row->stat_date = substr((string) $row->stat_date, 0, 10);
                $row->hours = $this->hoursOf($row->hours);

                return $row;
            });
    }

    /**
     * @param  Collection<int, object>  $rows
     * @return Collection<int, object>
     */
    private function playingRows(Collection $rows): Collection
    {
        return $rows
            ->filter(fn (object $row): bool => $row->status === 'playing' && (int) $row->media_id > 0)
            ->values();
    }

    /**
     * @return array{screens: array<int, string>, durations: array<string, int>, mediaCreated: array<int, string>, playlistCreated: array<int, string>, screenCreated: array<int, string>}
     */
    private function context(): array
    {
        $durations = [];
        foreach (PlaylistItem::query()->with('media')->get() as $item) {
            $durations[$item->playlist_id.'_'.$item->media_id] = $item->playbackDuration();
        }

        $screens = [];
        $screenCreated = [];
        foreach (Screen::query()->get(['id', 'screen_name', 'screen_code', 'created_at']) as $screen) {
            $screens[(int) $screen->id] = $screen->screen_name.' ('.$screen->screen_code.')';
            $screenCreated[(int) $screen->id] = $screen->created_at?->toDateString() ?: now()->toDateString();
        }

        $mediaCreated = [];
        foreach (Media::query()->get(['id', 'created_at', 'duration_seconds']) as $media) {
            $mediaCreated[(int) $media->id] = $media->created_at?->toDateString() ?: now()->toDateString();
            if (! isset($durations['0_'.$media->id]) && (int) $media->duration_seconds > 0) {
                $durations['0_'.$media->id] = (int) $media->duration_seconds;
            }
        }

        $playlistCreated = [];
        foreach (Playlist::query()->get(['id', 'created_at']) as $playlist) {
            $playlistCreated[(int) $playlist->id] = $playlist->created_at?->toDateString() ?: now()->toDateString();
        }

        return [
            'screens' => $screens,
            'durations' => $durations,
            'mediaCreated' => $mediaCreated,
            'playlistCreated' => $playlistCreated,
            'screenCreated' => $screenCreated,
        ];
    }

    /**
     * @param  array<string, int>  $durations
     */
    private function seconds(int $playlistId, int $mediaId, array $durations): int
    {
        $chosen = $durations[$playlistId.'_'.$mediaId] ?? $durations['0_'.$mediaId] ?? 0;

        return $chosen > 0 ? $chosen : (int) config('signage.default_image_duration', 10);
    }

    /**
     * @param  array<int, string>  $createdDates
     */
    private function earliest(array $createdDates): string
    {
        if ($createdDates === []) {
            return now()->toDateString();
        }

        $earliest = now()->toDateString();
        foreach ($createdDates as $date) {
            if ($date < $earliest) {
                $earliest = $date;
            }
        }

        return $earliest;
    }

    private function type(string $type): string
    {
        return in_array($type, ['media', 'playlist', 'display'], true) ? $type : 'media';
    }
}
