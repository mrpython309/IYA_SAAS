<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AppInstance extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'app_type',
        'name',
        'url',
        'clock_type',
        'timezone',
        'is_12_hour',
        'show_date',
        'show_seconds',
        'color_theme',
        'language',
        'settings',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_12_hour' => 'boolean',
            'show_date' => 'boolean',
            'show_seconds' => 'boolean',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AppInstance $instance) {
            if (empty($instance->uuid)) {
                $instance->uuid = (string) Str::uuid();
            }
            if (empty($instance->app_type)) {
                $instance->app_type = 'clock';
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
