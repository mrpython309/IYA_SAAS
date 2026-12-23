<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Playlist;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PlaybackHistory
{
    /**
     * Add one playback check-in to the daily history.
     * Playlist and media ids are stored as 0 when the player did not report one.
     */
    public function record(int $screenId, int $playlistId, int $mediaId, string $status, ?CarbonInterface $at = null): void
    {
        $at = $at ?? now();
        $status = substr(trim($status), 0, 30);
        if ($status === '') {
            $status = 'playing';
        }

        $keys = [
            'stat_date' => $at->toDateString(),
            'screen_id' => $screenId,
            'playlist_id' => max(0, $playlistId),
            'media_id' => max(0, $mediaId),
            'status' => $status,
        ];
        $hour = (string) $at->format('G');

        DB::transaction(function () use ($keys, $hour): void {
            $row = DB::table('screen_playback_daily')->where($keys)->lockForUpdate()->first();
            if ($row === null) {
                DB::table('screen_playback_daily')->insert($keys + [
                    'hit_count' => 1,
                    'hours' => json_encode([$hour => 1], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return;
            }

            $hours = json_decode((string) $row->hours, true) ?: [];
            $hours[$hour] = (int) ($hours[$hour] ?? 0) + 1;
            DB::table('screen_playback_daily')->where('id', $row->id)->update([
                'hit_count' => (int) $row->hit_count + 1,
                'hours' => json_encode($hours, JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordFromPlayer(int $screenId, array $data, ?CarbonInterface $at = null): void
    {
        $playlistId = $this->existingId(Playlist::class, $data['current_playlist'] ?? $data['playlist_id'] ?? null);
        $mediaId = $this->existingId(Media::class, $data['current_media'] ?? $data['media_id'] ?? null);
        $this->record($screenId, $playlistId, $mediaId, (string) ($data['status'] ?? 'playing'), $at);
    }

    public function hitsInWindow(object $row, string $startTime, string $endTime): int
    {
        $startHour = (int) substr($startTime, 0, 2);
        $endHour = (int) substr($endTime, 0, 2);
        if ($startHour <= 0 && $endHour >= 23) {
            return (int) $row->hit_count;
        }

        $hours = $row->hours;
        if (is_string($hours)) {
            $hours = json_decode($hours, true) ?: [];
        }

        $total = 0;
        foreach ((array) $hours as $hour => $count) {
            $hourNumber = (int) $hour;
            if ($hourNumber >= $startHour && $hourNumber <= $endHour) {
                $total += (int) $count;
            }
        }

        return $total;
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    private function existingId(string $model, mixed $id): int
    {
        if (! $id) {
            return 0;
        }

        return $model::query()->whereKey($id)->exists() ? (int) $id : 0;
    }
}
