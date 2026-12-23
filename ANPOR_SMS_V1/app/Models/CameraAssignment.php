<?php

namespace App\Models;

use App\Models\Concerns\HasActiveStatus;
use App\Services\RtspPreview;
use App\Support\CameraLayouts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CameraAssignment extends Model
{
    use HasActiveStatus;

    protected $fillable = [
        'screen_id',
        'layout_key',
        'status',
        'created_by',
    ];

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(CameraAssignmentSlot::class)->orderBy('zone_key')->orderBy('position');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function layoutName(): string
    {
        return CameraLayouts::find((string) $this->layout_key)['name'] ?? 'Full screen';
    }

    /**
     * @param  callable(Camera): ?string  $streamFor
     * @param  callable(Camera): ?string  $snapshotFor
     * @return array{can_play: bool, zones: array<int, array<string, mixed>>}
     */
    public function wall(callable $streamFor, callable $snapshotFor): array
    {
        $layout = CameraLayouts::find((string) $this->layout_key) ?? CameraLayouts::find('single');
        $grouped = $this->slots->groupBy('zone_key');
        $zones = [];

        foreach ($layout['zones'] as $zone) {
            $cameras = [];
            foreach ($grouped->get($zone['key'], collect()) as $slot) {
                $camera = $slot->camera;
                if (! $camera || ! $camera->isActive()) {
                    continue;
                }
                $cameras[] = [
                    'id' => $camera->id,
                    'name' => $camera->name,
                    'interval_seconds' => max(3, (int) $slot->interval_seconds),
                    'stream_url' => $streamFor($camera),
                    'snapshot_url' => $snapshotFor($camera),
                ];
            }
            $zones[] = [
                'key' => $zone['key'],
                'name' => $zone['name'],
                'x' => $zone['x'],
                'y' => $zone['y'],
                'width' => $zone['width'],
                'height' => $zone['height'],
                'cameras' => $cameras,
            ];
        }

        return [
            'can_play' => app(RtspPreview::class)->ffmpegBinary() !== null,
            'zones' => $zones,
        ];
    }
}
