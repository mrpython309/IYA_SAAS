<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use App\Services\RtspPreview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Camera extends Model
{
    use HasActiveStatus;

    protected $fillable = [
        'name',
        'rtsp_url',
        'notes',
        'status',
        'last_checked_at',
        'last_check_ok',
        'last_check_message',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'rtsp_url' => 'encrypted',
            'last_checked_at' => 'datetime',
            'last_check_ok' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(CameraAssignmentSlot::class);
    }

    public function maskedUrl(): string
    {
        return app(RtspPreview::class)->maskedUrl((string) $this->rtsp_url);
    }

    public function snapshotPath(): string
    {
        return storage_path('app/camera-previews/'.$this->id.'.jpg');
    }

    public function hasSnapshot(): bool
    {
        return is_file($this->snapshotPath());
    }
}
