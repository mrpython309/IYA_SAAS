<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CameraRequest;
use App\Models\Camera;
use App\Services\RtspPreview;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CameraController extends Controller
{
    public function index(Request $request): View
    {
        $term = SearchTerm::like($request->string('q')->toString());

        $cameras = Camera::query()
            ->with(['slots.assignment.screen:id,screen_name,screen_code'])
            ->when($term, fn ($query) => $query->where('name', 'like', $term))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.cameras.index', compact('cameras'));
    }

    public function create(): View
    {
        return view('admin.cameras.form', [
            'camera' => new Camera(['status' => Camera::ACTIVE]),
        ]);
    }

    public function store(CameraRequest $request)
    {
        $camera = Camera::query()->create([
            'name' => $request->validated('name'),
            'rtsp_url' => $request->validated('rtsp_url'),
            'notes' => $request->validated('notes'),
            'status' => $request->validated('status'),
            'created_by' => $request->user()->id,
        ]);
        ActivityLogger::log('camera.created', 'Added camera '.$camera->name.'.', $camera);

        return redirect()->route('cameras.show', $camera)->with('success', 'Camera added.');
    }

    public function show(Camera $camera, RtspPreview $preview): View
    {
        return view('admin.cameras.show', [
            'camera' => $camera,
            'canPlay' => $preview->ffmpegBinary() !== null,
        ]);
    }

    public function edit(Camera $camera): View
    {
        return view('admin.cameras.form', compact('camera'));
    }

    public function update(CameraRequest $request, Camera $camera)
    {
        $camera->update([
            'name' => $request->validated('name'),
            'rtsp_url' => $request->validated('rtsp_url'),
            'notes' => $request->validated('notes'),
            'status' => $request->validated('status'),
        ]);
        ActivityLogger::log('camera.updated', 'Updated camera '.$camera->name.'.', $camera);

        return redirect()->route('cameras.show', $camera)->with('success', 'Camera saved.');
    }

    public function check(Camera $camera, RtspPreview $preview)
    {
        $result = $preview->probe($camera->rtsp_url);
        if ($result['ok']) {
            $snapshot = $preview->captureSnapshot($camera->rtsp_url, $camera->snapshotPath());
            if (! $snapshot['ok']) {
                $result['message'] = trim($result['message'].' '.$snapshot['message']);
            }
        }

        $camera->update([
            'last_checked_at' => now(),
            'last_check_ok' => $result['ok'],
            'last_check_message' => $result['message'],
        ]);
        ActivityLogger::log(
            'camera.checked',
            ($result['ok'] ? 'Camera stream answered' : 'Camera stream check failed').' for '.$camera->name.'.',
            $camera
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function stream(Camera $camera, RtspPreview $preview): StreamedResponse
    {
        abort_unless($camera->isActive(), 404);

        try {
            return $preview->stream($camera->rtsp_url);
        } catch (RuntimeException $exception) {
            abort(503, $exception->getMessage());
        }
    }

    public function snapshot(Camera $camera)
    {
        abort_unless($camera->hasSnapshot(), 404);

        return response()->file($camera->snapshotPath(), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function destroy(Camera $camera)
    {
        $name = $camera->name;
        @unlink($camera->snapshotPath());
        $camera->delete();
        ActivityLogger::log('camera.deleted', 'Deleted camera '.$name.'.');

        return redirect()->route('cameras.index')->with('success', 'Camera deleted.');
    }
}
