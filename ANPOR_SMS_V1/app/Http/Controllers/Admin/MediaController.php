<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MediaRequest;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\PlaylistItem;
use App\Services\MediaStorage;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    private const INDEX_COLUMNS = [
        'id', 'uuid', 'name', 'type', 'disk', 'file_path', 'file_size',
        'duration_seconds', 'width', 'height', 'trim_start', 'trim_end',
        'category', 'tags', 'description', 'status', 'start_date', 'expiry_date',
        'created_at', 'updated_at',
    ];

    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));
        $type = $request->string('type')->toString();
        $media = Media::query()
            ->select(self::INDEX_COLUMNS)
            ->selectRaw("(studio_data IS NOT NULL AND studio_data != '' AND studio_data != '[]' AND studio_data != '{}') as has_studio")
            ->with([
                'playlistItems' => fn ($query) => $query->select(['id', 'playlist_id', 'media_id']),
                'playlistItems.playlist' => fn ($query) => $query->select(['id', 'name', 'is_direct']),
            ])
            ->when($term, fn ($query) => $query->where('name', 'like', $term))
            ->when($type && in_array(strtolower($type), ['video', 'image'], true), fn ($query) => $query->where('type', strtolower($type)))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('updated_at')
            ->orderByDesc('id')
            ->get();

        $playlists = Playlist::query()->active()->orderBy('name')->get(['id', 'name']);
        $layouts = \App\Models\Layout::query()->active()->orderBy('name')->get(['id', 'name']);
        $existingFolders = Cache::remember('media.library.folders', 120, function () {
            return Media::query()
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->values()
                ->all();
        });

        return view('admin.media.index', compact('media', 'playlists', 'layouts', 'existingFolders'));
    }

    public function create()
    {
        return view('admin.media.form', ['medium' => new Media(['status' => 'active'])]);
    }

    public function store(MediaRequest $request, MediaStorage $storage)
    {
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        $medium = $storage->store($request->file('file'), $request->validated('name'), $request->user());

        $studioData = $request->input('studio_data');
        if (is_string($studioData) && trim($studioData) !== '') {
            $studioData = json_decode($studioData, true);
        }

        $trimStart = $request->filled('trim_start') ? (float) $request->input('trim_start') : null;
        $trimEnd = $request->filled('trim_end') ? (float) $request->input('trim_end') : null;

        $medium->update([
            'status' => $request->validated('status', 'active'),
            'start_date' => $request->validated('start_date'),
            'expiry_date' => $request->validated('expiry_date'),
            'tags' => $request->validated('tags'),
            'category' => $request->validated('category'),
            'description' => $request->validated('description'),
            'trim_start' => $trimStart,
            'trim_end' => $trimEnd,
            'studio_data' => $studioData,
        ]);

        if ($request->filled('category')) {
            Cache::forget('media.library.folders');
        }

        if ($request->filled('composite_image_data')) {
            $base64 = $request->input('composite_image_data');
            if (preg_match('/^data:image\/(\w+);base64,/', $base64, $typeMatch)) {
                $raw = base64_decode(substr($base64, strpos($base64, ',') + 1));
                if ($raw !== false) {
                    Storage::disk($medium->disk)->put($medium->file_path, $raw);
                    $size = strlen($raw);
                    $imgInfo = @getimagesizefromstring($raw);
                    $medium->update([
                        'file_size' => $size,
                        'width' => $imgInfo ? (int) $imgInfo[0] : $medium->width,
                        'height' => $imgInfo ? (int) $imgInfo[1] : $medium->height,
                    ]);
                    $medium->ensureImageThumb();
                }
            }
        }

        ActivityLogger::log('media.uploaded', 'Uploaded '.$medium->name.' with Media Customizations.', $medium, [
            'type' => $medium->type,
            'size' => $medium->file_size,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Media file uploaded successfully.',
                'media' => [
                    'id' => $medium->id,
                    'name' => $medium->name,
                    'type' => $medium->type,
                    'file_size' => $medium->file_size,
                    'size' => $medium->formattedSize(),
                    'duration' => $medium->duration_seconds ?: ($medium->isImage() ? 10 : 20),
                    'duration_seconds' => $medium->duration_seconds ?: ($medium->isImage() ? 10 : 20),
                    'url' => $medium->playbackUrl(),
                    'thumb_url' => $medium->isVideo()
                        ? route('media.thumbnail', ['medium' => $medium], false).'?v='.($medium->updated_at?->timestamp ?? 0)
                        : $medium->previewUrl(),
                    'thumb_ready' => ! $medium->isVideo(),
                ],
                'redirect' => route('media.index'),
                'studio_url' => route('media.index', ['studio' => $medium->id]),
            ]);
        }

        return redirect()->route('media.index')->with('success', 'Media file uploaded successfully.');
    }

    public function show(Media $medium)
    {
        $medium->load('uploader');

        return view('admin.media.show', compact('medium'));
    }

    public function edit(Media $medium)
    {
        return view('admin.media.form', compact('medium'));
    }

    public function update(MediaRequest $request, Media $medium, MediaStorage $storage)
    {
        @set_time_limit(300);
        @ini_set('max_execution_time', '300');

        DB::transaction(function () use ($request, $medium, $storage) {
            $data = [
                'name' => $request->validated('name'),
                'status' => $request->validated('status', 'active'),
            ];

            if ($request->has('start_date')) {
                $data['start_date'] = $request->validated('start_date');
            }
            if ($request->has('expiry_date')) {
                $data['expiry_date'] = $request->validated('expiry_date');
            }
            if ($request->has('tags')) {
                $data['tags'] = $request->validated('tags');
            }
            if ($request->has('category')) {
                $data['category'] = $request->validated('category');
                Cache::forget('media.library.folders');
            }
            if ($request->has('description')) {
                $data['description'] = $request->validated('description');
            }

            if ($request->exists('studio_data')) {
                $studioData = $request->input('studio_data');
                if (is_string($studioData) && trim($studioData) !== '') {
                    $studioData = json_decode($studioData, true);
                }
                $data['studio_data'] = $studioData;
            }

            if ($request->exists('trim_start')) {
                $data['trim_start'] = $request->filled('trim_start') ? (float) $request->input('trim_start') : null;
            }
            if ($request->exists('trim_end')) {
                $data['trim_end'] = $request->filled('trim_end') ? (float) $request->input('trim_end') : null;
            }

            $medium->update($data);

            if ($request->hasFile('file')) {
                $storage->replace($medium, $request->file('file'));
            }

            if ($request->filled('composite_image_data')) {
                $base64 = $request->input('composite_image_data');
                if (preg_match('/^data:image\/(\w+);base64,/', $base64, $typeMatch)) {
                    $raw = base64_decode(substr($base64, strpos($base64, ',') + 1));
                    if ($raw !== false) {
                        Storage::disk($medium->disk)->put($medium->file_path, $raw);
                        $size = strlen($raw);
                        $imgInfo = @getimagesizefromstring($raw);
                        $medium->update([
                            'file_size' => $size,
                            'width' => $imgInfo ? (int) $imgInfo[0] : $medium->width,
                            'height' => $imgInfo ? (int) $imgInfo[1] : $medium->height,
                        ]);
                        $medium->ensureImageThumb();
                    }
                }
            }
        });

        ActivityLogger::log('media.updated', 'Updated media '.$medium->name.'.', $medium);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Media updated successfully.']);
        }

        return redirect()->route('media.index')->with('success', 'Media updated successfully.');
    }

    public function toggle(Media $medium)
    {
        $medium->update([
            'status' => $medium->isActive() ? Media::INACTIVE : Media::ACTIVE,
        ]);
        ActivityLogger::log(
            'media.updated',
            ($medium->isActive() ? 'Activated' : 'Deactivated').' media '.$medium->name.'.',
            $medium
        );

        return back()->with('success', 'Media status updated.');
    }

    public function destroy(Media $medium, MediaStorage $storage)
    {
        $this->deleteMedium($medium, $storage);

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Media deleted successfully.',
            ]);
        }

        return redirect()->route('media.index')->with('success', 'Media deleted.');
    }

    public function studioData(Media $medium)
    {
        return response()->json($medium->studio_data ?? ['layers' => []]);
    }

    public function preview(Media $medium): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($medium->isVideo(), 404);

        $filePath = Storage::disk($medium->disk ?: 'public')->path($medium->file_path);
        abort_unless(is_file($filePath), 404);

        return response()->file($filePath, [
            'Content-Type' => $medium->mime_type ?: 'video/mp4',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function thumbnail(Media $medium): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        @set_time_limit(40);

        abort_unless($medium->isVideo(), 404);
        $relative = $medium->ensureVideoPoster();
        abort_unless(is_string($relative) && $relative !== '', 404);

        $path = Storage::disk('public')->path($relative);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function file(string $medium): \Symfony\Component\HttpFoundation\Response
    {
        $columns = ['id', 'type', 'status', 'disk', 'file_path', 'mime_type'];
        $record = Media::query()->where('uuid', $medium)->first($columns)
            ?? Media::query()->find($medium, $columns);
        abort_unless($record && $record->isActive(), 404);

        $diskName = $record->disk ?: 'public';
        $disk = Storage::disk($diskName);
        $filePath = $disk->path($record->file_path);

        if (is_file($filePath)) {
            return response()->file($filePath, [
                'Content-Type' => $record->mime_type ?: ($record->isVideo() ? 'video/mp4' : 'image/jpeg'),
                'Cache-Control' => 'public, max-age=86400',
                'Accept-Ranges' => 'bytes',
            ]);
        }

        if ($record->isImage() && file_exists(public_path('images/annapoorna-logo.png'))) {
            return response()->file(public_path('images/annapoorna-logo.png'), [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404);
    }


    public function bulkDestroy(Request $request, MediaStorage $storage)
    {
        $ids = (array) $request->input('media_ids', []);
        if (empty($ids)) {
            return back()->with('error', 'No media items selected.');
        }

        $items = Media::query()->whereIn('id', $ids)->get();
        if ($items->isEmpty()) {
            return back()->with('error', 'No media items selected.');
        }

        $deleted = 0;
        DB::transaction(function () use ($items, $storage, &$deleted) {
            foreach ($items as $item) {
                $this->detachFromPlaylists($item);
                $storage->deleteFile($item);
                $item->delete();
                $deleted++;
            }
        });

        ActivityLogger::log('media.deleted', 'Deleted '.$deleted.' media files in bulk.');

        return redirect()->route('media.index')->with('success', $deleted.' media items deleted successfully.');
    }

    /**
     * Delete a media file and its direct-playlist copies.
     */
    private function deleteMedium(Media $medium, MediaStorage $storage, bool $logActivity = true): void
    {
        $items = $medium->playlistItems()->with('playlist')->get();

        DB::transaction(function () use ($medium, $storage, $items, $logActivity) {
            $this->detachFromPlaylists($medium, $items);

            if ($logActivity) {
                ActivityLogger::log('media.deleted', 'Deleted media '.$medium->name.'.', $medium);
            }

            $storage->deleteFile($medium);
            $medium->delete();
        });
    }

    /**
     * Remove playlist rows that reference this file, and drop empty direct playlists.
     */
    private function detachFromPlaylists(Media $medium, $items = null): void
    {
        $items = $items ?? $medium->playlistItems()->with('playlist')->get();
        $playlistIds = $items->pluck('playlist_id')->unique()->filter();

        if ($items->isNotEmpty()) {
            PlaylistItem::query()->whereKey($items->modelKeys())->delete();
        }

        Playlist::query()
            ->whereIn('id', $playlistIds)
            ->where('is_direct', true)
            ->whereDoesntHave('items')
            ->each(function (Playlist $playlist) {
                $playlist->assignments()->delete();
                $playlist->delete();
            });
    }

    public function moveToFolder(Request $request)
    {
        $data = $request->validate([
            'media_ids' => ['required', 'array'],
            'media_ids.*' => ['integer', 'exists:media,id'],
            'folder' => ['required', 'string', 'max:100'],
        ]);

        $folder = trim($data['folder']);
        Media::whereIn('id', $data['media_ids'])->update(['category' => $folder]);
        Cache::forget('media.library.folders');

        ActivityLogger::log('media.moved', "Moved ".count($data['media_ids'])." media item(s) to folder \"{$folder}\".");

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Media moved to folder '{$folder}' successfully.",
                'folder' => $folder,
                'media_ids' => $data['media_ids'],
            ]);
        }

        return redirect()->route('media.index')->with('success', "Media moved to folder '{$folder}' successfully.");
    }

    public function addToPlaylist(Request $request)
    {
        $data = $request->validate([
            'media_ids' => ['required', 'array'],
            'media_ids.*' => ['integer', 'exists:media,id'],
            'playlist_id' => ['required', 'integer', 'exists:playlists,id'],
        ]);

        $playlist = Playlist::findOrFail($data['playlist_id']);
        $mediaItems = Media::whereIn('id', $data['media_ids'])->get();

        $maxOrder = (int) $playlist->items()->max('display_order');
        $addedCount = 0;

        $rows = [];
        $imageDuration = \App\Support\SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration', 10));
        foreach ($mediaItems as $media) {
            $maxOrder++;
            $duration = $media->isVideo()
                ? round($media->effectiveDuration() ?? ($media->duration_seconds ?: 10))
                : $imageDuration;

            $rows[] = [
                'playlist_id' => $playlist->id,
                'media_id' => $media->id,
                'display_order' => $maxOrder,
                'duration_seconds' => $duration,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $addedCount++;
        }

        if ($rows !== []) {
            PlaylistItem::query()->insert($rows);
            $playlist->touch();
        }

        ActivityLogger::log('playlist.media_added', "Added {$addedCount} media items to playlist \"{$playlist->name}\".", $playlist);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Successfully added {$addedCount} media item(s) to playlist '{$playlist->name}'.",
                'playlist_name' => $playlist->name,
                'playlist_id' => $playlist->id,
            ]);
        }

        return redirect()->route('media.index')->with('success', "Successfully added {$addedCount} media item(s) to playlist '{$playlist->name}'.");
    }

    public function addToLayout(Request $request)
    {
        $data = $request->validate([
            'media_ids' => ['required', 'array'],
            'media_ids.*' => ['integer', 'exists:media,id'],
            'layout_id' => ['required', 'integer', 'exists:layouts,id'],
        ]);

        $layout = \App\Models\Layout::findOrFail($data['layout_id']);
        $mediaItems = Media::whereIn('id', $data['media_ids'])->get();

        $zones = $layout->zones ?: [];
        $playlistId = $zones[0]['playlist_id'] ?? null;

        if ($playlistId) {
            $playlist = Playlist::find($playlistId);
        } else {
            $playlist = null;
        }

        if (! $playlist) {
            $playlist = Playlist::create([
                'name' => $layout->name . ' - Zone 1 Content',
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);
            if (!empty($zones)) {
                $zones[0]['playlist_id'] = $playlist->id;
                $layout->update(['zones' => $zones]);
            }
        }

        $maxOrder = (int) $playlist->items()->max('display_order');
        $addedCount = 0;

        $rows = [];
        $imageDuration = \App\Support\SettingsStore::int('default_image_duration', (int) config('signage.default_image_duration', 10));
        foreach ($mediaItems as $media) {
            $maxOrder++;
            $duration = $media->isVideo()
                ? round($media->effectiveDuration() ?? ($media->duration_seconds ?: 10))
                : $imageDuration;

            $rows[] = [
                'playlist_id' => $playlist->id,
                'media_id' => $media->id,
                'display_order' => $maxOrder,
                'duration_seconds' => $duration,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $addedCount++;
        }

        if ($rows !== []) {
            PlaylistItem::query()->insert($rows);
            $playlist->touch();
        }

        ActivityLogger::log('layout.media_added', "Added {$addedCount} media items to layout \"{$layout->name}\".", $layout);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Successfully added {$addedCount} media item(s) to layout '{$layout->name}'.",
                'layout_name' => $layout->name,
                'layout_id' => $layout->id,
            ]);
        }

        return redirect()->route('media.index')->with('success', "Successfully added {$addedCount} media item(s) to layout '{$layout->name}'.");
    }
}
