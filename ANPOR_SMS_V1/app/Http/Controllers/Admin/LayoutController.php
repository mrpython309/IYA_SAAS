<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Layout;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Screen;
use App\Models\ScreenAssignment;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LayoutController extends Controller
{
    public function create(Request $request): View
    {
        $templateKey = $request->input('template');
        $isCustom = $request->boolean('custom') || $templateKey === 'custom';
        $templates = Layout::getTemplateDefinitions();

        $template = null;
        if ($templateKey && isset($templates[$templateKey])) {
            $template = $templates[$templateKey];
        }

        $media = Media::query()->where('status', 'active')
            ->select(['id', 'uuid', 'name', 'type', 'mime_type', 'disk', 'file_path', 'file_size', 'duration_seconds', 'width', 'height', 'updated_at'])
            ->latest()
            ->get();

        $mediaItems = $this->editorMediaPayload($media);

        return view('admin.layouts.create', compact('templateKey', 'template', 'isCustom', 'templates', 'media', 'mediaItems'));
    }

    public function edit(Layout $layout): View
    {
        $templates = Layout::getTemplateDefinitions();
        $media = Media::query()->where('status', 'active')
            ->select(['id', 'uuid', 'name', 'type', 'mime_type', 'disk', 'file_path', 'file_size', 'duration_seconds', 'width', 'height', 'updated_at'])
            ->latest()
            ->get();

        $mediaItems = $this->editorMediaPayload($media);

        return view('admin.layouts.create', [
            'layout' => $layout,
            'templateKey' => $layout->template_key,
            'template' => $layout->template_key ? ($templates[$layout->template_key] ?? null) : null,
            'isCustom' => $layout->template_key === 'custom' || empty($layout->template_key),
            'templates' => $templates,
            'media' => $media,
            'mediaItems' => $mediaItems,
        ]);
    }
    public function index(Request $request): View|JsonResponse
    {
        $query = Layout::query()->with('creator');

        if ($search = $request->input('q')) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($type = $request->input('type')) {
            if (in_array(strtoupper($type), ['LANDSCAPE', 'PORTRAIT'])) {
                $query->where('type', strtoupper($type));
            }
        }

        $sort = $request->input('sort', 'updated_at');
        $direction = $request->input('direction', 'desc');
        if (in_array($sort, ['name', 'type', 'created_at', 'updated_at'])) {
            $query->orderBy($sort, strtolower($direction) === 'asc' ? 'asc' : 'desc');
        } else {
            $query->latest('updated_at');
        }

        $layouts = $query->paginate(30)->withQueryString();
        $templates = Layout::getTemplateDefinitions();
        $playlists = Playlist::query()->where('status', 'active')->orderBy('name')->get();
        $screens = Screen::query()->with('branch')->orderBy('screen_code')->get();
        $branches = Branch::query()->orderBy('branch_name')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'layouts' => $layouts,
                'templates' => $templates,
            ]);
        }

        return view('admin.layouts.index', compact('layouts', 'templates', 'playlists', 'screens', 'branches'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'template_key' => ['nullable', 'string'],
            'type' => ['nullable', 'string', 'in:LANDSCAPE,PORTRAIT,CUSTOM'],
            'orientation' => ['nullable', 'string', 'in:landscape,portrait'],
            'resolution' => ['nullable', 'string', 'max:50'],
            'zones' => ['nullable'],
        ]);

        $templateKey = $validated['template_key'] ?? null;
        $templates = Layout::getTemplateDefinitions();

        $type = $validated['type'] ?? 'LANDSCAPE';
        $orientation = $validated['orientation'] ?? 'landscape';
        $resolution = $validated['resolution'] ?? '1920x1080';
        $zones = [];

        if (! empty($validated['zones'])) {
            $zones = is_string($validated['zones']) ? json_decode($validated['zones'], true) : $validated['zones'];
        } elseif ($templateKey && isset($templates[$templateKey])) {
            $tpl = $templates[$templateKey];
            $type = $tpl['type'];
            $orientation = $tpl['orientation'];
            $resolution = $tpl['resolution'];
            $zones = $tpl['zones'];
        } else {
            // Default single zone
            $zones = [
                ['id' => 'zone_1', 'name' => 'Main Zone', 'x' => 0, 'y' => 0, 'width' => 100, 'height' => 100, 'playlist_id' => null, 'items' => []],
            ];
        }

        $layout = Layout::create([
            'uuid' => (string) Str::uuid(),
            'name' => $validated['name'],
            'type' => strtoupper($type),
            'orientation' => strtolower($orientation),
            'resolution' => $resolution,
            'template_key' => $templateKey,
            'zones' => $zones,
            'status' => 'active',
            'created_by' => auth()->id(),
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Layout created successfully.',
                'layout' => $layout,
                'redirect_url' => route('layouts.index', ['selected' => $layout->id]),
            ]);
        }

        return redirect()->route('layouts.index', ['selected' => $layout->id])
            ->with('status', 'Layout created successfully.');
    }

    public function show(Layout $layout, Request $request): View|JsonResponse
    {
        $layout->load('creator');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'layout' => $layout,
                'zone_count' => $layout->zoneCount(),
                'formatted_updated' => optional($layout->updated_at)->diffForHumans(),
            ]);
        }

        $playlists = Playlist::query()->where('status', 'active')->orderBy('name')->get();
        return view('admin.layouts.show', compact('layout', 'playlists'));
    }

    public function update(Request $request, Layout $layout): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'orientation' => ['nullable', 'string', 'in:landscape,portrait'],
            'resolution' => ['nullable', 'string', 'max:50'],
            'zones' => ['nullable'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
        ]);

        if (isset($validated['name'])) {
            $layout->name = $validated['name'];
        }
        if (isset($validated['orientation'])) {
            $layout->orientation = strtolower($validated['orientation']);
            $layout->type = strtoupper($validated['orientation']);
        }
        if (isset($validated['resolution'])) {
            $layout->resolution = $validated['resolution'];
        }
        if (isset($validated['status'])) {
            $layout->status = $validated['status'];
        }
        if (isset($validated['zones'])) {
            $layout->zones = is_string($validated['zones']) ? json_decode($validated['zones'], true) : $validated['zones'];
        }

        $layout->save();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Layout updated successfully.',
                'layout' => $layout,
            ]);
        }

        return redirect()->route('layouts.index', ['selected' => $layout->id])
            ->with('status', 'Layout updated successfully.');
    }

    public function destroy(Layout $layout, Request $request): RedirectResponse|JsonResponse
    {
        $layout->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Layout deleted successfully.',
            ]);
        }

        return redirect()->route('layouts.index')
            ->with('status', 'Layout deleted successfully.');
    }

    public function bulkDestroy(Request $request): RedirectResponse|JsonResponse
    {
        $ids = $request->input('ids', []);
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        $count = Layout::query()->whereIn('id', $ids)->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "{$count} layout(s) deleted successfully.",
            ]);
        }

        return redirect()->route('layouts.index')
            ->with('status', "{$count} layout(s) deleted successfully.");
    }

    public function duplicate(Layout $layout): RedirectResponse|JsonResponse
    {
        $clone = $layout->replicate(['uuid']);
        $clone->uuid = (string) Str::uuid();
        $clone->name = 'Copy of ' . $layout->name;
        $clone->created_by = auth()->id();
        $clone->save();

        return redirect()->route('layouts.index', ['selected' => $clone->id])
            ->with('status', "Layout duplicated as \"{$clone->name}\".");
    }

    public function assignedScreens(Layout $layout): JsonResponse
    {
        $screenIds = ScreenAssignment::query()
            ->active()
            ->where('layout_id', $layout->id)
            ->where('scope', 'screen')
            ->whereNotNull('screen_id')
            ->pluck('screen_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return response()->json([
            'layout_id' => $layout->id,
            'screen_ids' => $screenIds,
        ]);
    }

    public function assignScreens(Request $request, Layout $layout): JsonResponse
    {
        $validated = $request->validate([
            'screen_ids' => ['present', 'array'],
            'screen_ids.*' => ['integer', 'exists:screens,id'],
        ]);

        $screenIds = collect($validated['screen_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($layout, $screenIds, $request) {
            ScreenAssignment::query()
                ->active()
                ->where('layout_id', $layout->id)
                ->where('scope', 'screen')
                ->when(
                    $screenIds->isNotEmpty(),
                    fn ($query) => $query->whereNotIn('screen_id', $screenIds->all()),
                    fn ($query) => $query
                )
                ->update(['status' => ScreenAssignment::INACTIVE]);

            if ($screenIds->isEmpty()) {
                return;
            }

            ScreenAssignment::query()
                ->active()
                ->where('scope', 'screen')
                ->whereIn('screen_id', $screenIds->all())
                ->whereNotNull('layout_id')
                ->where('layout_id', '!=', $layout->id)
                ->update(['status' => ScreenAssignment::INACTIVE]);

            $screens = Screen::query()->whereIn('id', $screenIds->all())->get()->keyBy('id');

            foreach ($screenIds as $screenId) {
                $screen = $screens->get($screenId);
                if (! $screen) {
                    continue;
                }

                $existing = ScreenAssignment::query()
                    ->where('layout_id', $layout->id)
                    ->where('scope', 'screen')
                    ->where('screen_id', $screenId)
                    ->latest('id')
                    ->first();

                $payload = [
                    'scope' => 'screen',
                    'branch_id' => $screen->branch_id,
                    'location_id' => $screen->location_id,
                    'screen_id' => $screen->id,
                    'layout_id' => $layout->id,
                    'playlist_id' => null,
                    'schedule_id' => null,
                    'priority' => 350,
                    'playback_rule' => ScreenAssignment::RULE_OVERRIDE,
                    'return_to_default' => true,
                    'is_priority_video' => false,
                    'status' => ScreenAssignment::ACTIVE,
                    'assigned_by' => $request->user()?->id,
                    'published_at' => now(),
                ];

                if ($existing) {
                    $existing->update($payload);
                } else {
                    ScreenAssignment::query()->create($payload);
                }
            }
        });

        $count = $screenIds->count();
        $message = $count === 0
            ? "Removed \"{$layout->name}\" from all screens."
            : ($count === 1
                ? "Assigned \"{$layout->name}\" to 1 screen."
                : "Assigned \"{$layout->name}\" to {$count} screens.");

        ActivityLogger::log('layout.assigned', $message, $layout, [
            'screen_ids' => $screenIds->all(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'count' => $count,
        ]);
    }

    /**
     * Media rows for the layout editor, including a still image for each video.
     *
     * @param  \Illuminate\Support\Collection<int, Media>  $media
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function editorMediaPayload($media)
    {
        return $media->map(function (Media $m) {
            $isVideo = $m->isVideo();
            $poster = $isVideo ? $m->videoPosterUrl() : null;

            return [
                'id' => $m->id,
                'name' => $m->name,
                'type' => $m->type,
                'duration_seconds' => $m->duration_seconds ?? ($isVideo ? 15 : 10),
                'file_size' => $m->file_size ?? 0,
                'url' => $m->playbackUrl(),
                'thumb_url' => $isVideo
                    ? ($poster ?: route('media.thumbnail', ['medium' => $m], false).'?v='.($m->updated_at?->timestamp ?? 0))
                    : $m->previewUrl(),
                'thumb_ready' => ! $isVideo || $poster !== null,
            ];
        })->values();
    }
}
