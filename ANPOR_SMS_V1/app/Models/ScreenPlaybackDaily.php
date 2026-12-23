<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreenPlaybackDaily extends Model
{
    protected $table = 'screen_playback_daily';

    protected $fillable = [
        'stat_date',
        'screen_id',
        'playlist_id',
        'media_id',
        'status',
        'hit_count',
        'hours',
    ];

    protected function casts(): array
    {
        return [
            'stat_date' => 'date',
            'hours' => 'array',
            'hit_count' => 'integer',
        ];
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }
}
