<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CameraAssignmentRequest;
use App\Models\Camera;
use App\Models\CameraAssignment;
use App\Models\Screen;
use App\Support\ActivityLogger;
use App\Support\CameraLayouts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CameraAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $assignments = CameraAssignment::query()
            ->with(['screen:id,screen_name,screen_code', 'slots.camera:id,name'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.camera-assignments.index', compact('assignments'));
    }

    public function create(): View
    {
        return view('admin.camera-assignments.form', $this->formData(new CameraAssignment([
            'layout_key' => 'single',
            'status' => CameraAssignment::ACTIVE,
        ])));
    }

    public function store(CameraAssignmentRequest $request)
    {
        $assignment = DB::transaction(function () use ($request) {
            $assignment = CameraAssignment::query()->create([
                'screen_id' => $request->validated('screen_id'),
                'layout_key' => $request->validated('layout_key'),
                'status' => $request->validated('status'),
                'created_by' => $request->user()->id,
            ]);
            $this->replaceSlots($assignment, $request->slotRows());

            return $assignment;
        });

        ActivityLogger::log('camera_assignment.created', 'Assigned cameras to '.$assignment->screen->screen_name.'.', $assignment);

        return redirect()
            ->route('camera-assignments.show', $assignment)
            ->with('success', 'Cameras assigned. The preview shows how they will appear on the display.');
    }

    public function show(CameraAssignment $assignment): View
    {
        $assignment->load(['screen', 'slots.camera']);

        return view('admin.camera-assignments.show', [
            'assignment' => $assignment,
            'wall' => $assignment->wall(
                fn (Camera $camera) => route('cameras.stream', $camera),
                fn (Camera $camera) => $camera->hasSnapshot() ? route('cameras.snapshot', $camera) : null,
            ),
        ]);
    }

    public function edit(CameraAssignment $assignment): View
    {
        $assignment->load('slots');

        return view('admin.camera-assignments.form', $this->formData($assignment));
    }

    public function update(CameraAssignmentRequest $request, CameraAssignment $assignment)
    {
        DB::transaction(function () use ($request, $assignment) {
            $assignment->update([
                'screen_id' => $request->validated('screen_id'),
                'layout_key' => $request->validated('layout_key'),
                'status' => $request->validated('status'),
            ]);
            $this->replaceSlots($assignment, $request->slotRows());
        });

        ActivityLogger::log('camera_assignment.updated', 'Updated camera assignment for '.$assignment->screen->screen_name.'.', $assignment);

        return redirect()
            ->route('camera-assignments.show', $assignment)
            ->with('success', 'Camera assignment saved.');
    }

    public function destroy(CameraAssignment $assignment)
    {
        $name = $assignment->screen?->screen_name ?? 'display';
        $assignment->delete();
        ActivityLogger::log('camera_assignment.deleted', 'Removed camera assignment for '.$name.'.');

        return redirect()->route('camera-assignments.index')->with('success', 'Camera assignment removed.');
    }

    /**
     * @param  array<int, array{zone_key: string, camera_id: int, interval_seconds: int, position: int}>  $rows
     */
    private function replaceSlots(CameraAssignment $assignment, array $rows): void
    {
        $assignment->slots()->delete();
        foreach ($rows as $row) {
            $assignment->slots()->create($row);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(CameraAssignment $assignment): array
    {
        $existing = [];
        if ($assignment->exists) {
            foreach ($assignment->slots as $slot) {
                $existing[$slot->zone_key][] = [
                    'camera_id' => $slot->camera_id,
                    'interval_seconds' => $slot->interval_seconds,
                ];
            }
        }

        return [
            'assignment' => $assignment,
            'layouts' => CameraLayouts::all(),
            'screens' => Screen::query()->orderBy('screen_name')->get(['id', 'screen_name', 'screen_code']),
            'cameras' => Camera::query()->orderBy('name')->get(['id', 'name', 'status']),
            'takenScreens' => CameraAssignment::query()
                ->when($assignment->exists, fn ($query) => $query->where('id', '!=', $assignment->id))
                ->pluck('screen_id'),
            'filledSlots' => old('slots', $existing),
        ];
    }
}
