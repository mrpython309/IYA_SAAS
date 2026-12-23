<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Playlist;
use App\Models\Screen;

class HeartbeatRecorder
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Screen $screen, array $data): void
    {
        $playlistId = $this->existingId(Playlist::class, $data['current_playlist'] ?? $data['playlist_id'] ?? null);
        $mediaId = $this->existingId(Media::class, $data['current_media'] ?? $data['media_id'] ?? null);
        $status = substr((string) ($data['status'] ?? 'playing'), 0, 30);

        $screen->forceFill([
            'last_seen_at' => now(),
            'last_playlist_id' => $playlistId ?: $screen->last_playlist_id,
            'last_media_id' => $mediaId ?: $screen->last_media_id,
            'current_playlist_id' => $playlistId ?: $screen->current_playlist_id,
        ])->save();

        app(PlaybackHistory::class)->record(
            $screen->id,
            (int) $playlistId,
            (int) $mediaId,
            $status
        );
    }

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     */
    private function existingId(string $model, mixed $id): ?int
    {
        if (! $id) {
            return null;
        }

        return $model::query()->whereKey($id)->exists() ? (int) $id : null;
    }
}
