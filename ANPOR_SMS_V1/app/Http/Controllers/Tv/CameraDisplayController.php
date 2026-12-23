<?php

namespace App\Http\Controllers\Tv;

use App\Http\Controllers\Controller;
use App\Models\Camera;
use App\Models\CameraAssignment;
use App\Models\Screen;
use App\Services\RtspPreview;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CameraDisplayController extends Controller
{
    public function show(string $screenCode, RtspPreview $preview)
    {
        $screen = Screen::query()->where('screen_code', $screenCode)->first();
        $assignment = $screen ? $this->assignment($screen) : null;

        return view('tv.camera', [
            'screenCode' => $screenCode,
            'screen' => $screen,
            'assignment' => $assignment,
            'wall' => $assignment?->wall(
                fn (Camera $camera) => $preview->ffmpegBinary()
                    ? route('tv.camera.stream', [$screenCode, $camera])
                    : null,
                fn (Camera $camera) => $camera->hasSnapshot()
                    ? route('tv.camera.snapshot', [$screenCode, $camera])
                    : null,
            ),
        ]);
    }

    public function stream(string $screenCode, Camera $camera, RtspPreview $preview): StreamedResponse
    {
        $this->assignedCamera($screenCode, $camera);

        try {
            return $preview->stream($camera->rtsp_url);
        } catch (RuntimeException $exception) {
            abort(503, $exception->getMessage());
        }
    }

    public function snapshot(string $screenCode, Camera $camera)
    {
        $this->assignedCamera($screenCode, $camera);
        abort_unless($camera->hasSnapshot(), 404);

        return response()->file($camera->snapshotPath(), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function assignment(Screen $screen): ?CameraAssignment
    {
        return CameraAssignment::query()
            ->active()
            ->where('screen_id', $screen->id)
            ->with(['slots.camera'])
            ->first();
    }

    private function assignedCamera(string $screenCode, Camera $camera): Camera
    {
        $screen = Screen::query()->where('screen_code', $screenCode)->firstOrFail();
        $assignment = $this->assignment($screen);
        $allowed = $assignment?->slots->contains(fn ($slot) => (int) $slot->camera_id === (int) $camera->id) ?? false;
        abort_unless($allowed && $camera->isActive(), 404);

        return $camera;
    }
}
