<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaylistItem extends Model
{
    protected $fillable = [
        'playlist_id',
        'media_id',
        'display_order',
        'duration_seconds',
    ];

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function playbackDuration(): int
    {
        if ($this->duration_seconds) {
            return (int) $this->duration_seconds;
        }

        if ($this->media?->isVideo()) {
            return (int) round($this->media->effectiveDuration() ?? ($this->media->duration_seconds ?: 10));
        }

        if ($this->media?->duration_seconds) {
            return (int) $this->media->duration_seconds;
        }

        return (int) config('signage.default_image_duration', 10);
    }
}
