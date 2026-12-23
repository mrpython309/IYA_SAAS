<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CameraAssignmentSlot extends Model
{
    protected $fillable = [
        'camera_assignment_id',
        'camera_id',
        'zone_key',
        'interval_seconds',
        'position',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CameraAssignment::class, 'camera_assignment_id');
    }

    public function camera(): BelongsTo
    {
        return $this->belongsTo(Camera::class);
    }
}
