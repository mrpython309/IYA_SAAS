<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppInstance;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppController extends Controller
{
    /**
     * Display the Apps Catalog and Split Inspector.
     */
    public function index(Request $request): View|JsonResponse
    {
        $clockInstances = AppInstance::query()
            ->where('app_type', 'clock')
            ->latest()
            ->get();

        $youtubeInstances = AppInstance::query()
            ->where('app_type', 'youtube')
            ->latest()
            ->get();

        $clockCount = $clockInstances->count();
        $youtubeCount = $youtubeInstances->count();

        $catalog = [
            [
                'id' => 'clock',
                'name' => 'CLOCK',
                'description' => 'Add Clock App your screen',
                'icon' => 'clock',
                'count' => $clockCount,
                'available' => true,
            ],
            [
                'id' => 'youtube',
                'name' => 'YOUTUBE',
                'description' => 'Add youtube videos to your screens',
                'icon' => 'youtube',
                'count' => $youtubeCount,
                'available' => true,
            ],
            [
                'id' => 'qr',
                'name' => 'QR',
                'description' => 'Show a QR code on your screens',
                'icon' => 'qr',
                'count' => 0,
                'available' => false,
            ],
            [
                'id' => 'wifi_share',
                'name' => 'Wifi Share',
                'description' => 'Share your wifi with a scan',
                'icon' => 'wifi_share',
                'count' => 0,
                'available' => false,
            ],
            [
                'id' => 'count_down',
                'name' => 'Count Down',
                'description' => 'Count down to a date on your screens',
                'icon' => 'count_down',
                'count' => 0,
                'available' => false,
            ],
        ];

        if ($request->expectsJson() || $request->ajax()) {
            $requestedType = $request->query('app_type', 'clock');
            if ($requestedType === 'youtube') {
                return response()->json([
                    'success' => true,
                    'app_type' => 'youtube',
                    'instances' => $youtubeInstances,
                    'count' => $youtubeCount,
                ]);
            }

            return response()->json([
                'success' => true,
                'app_type' => 'clock',
                'instances' => $clockInstances,
                'count' => $clockCount,
                'clock_count' => $clockCount,
                'youtube_count' => $youtubeCount,
            ]);
        }

        return view('admin.apps.index', [
            'apps' => $catalog,
            'clockInstances' => $clockInstances,
            'clockCount' => $clockCount,
            'youtubeInstances' => $youtubeInstances,
            'youtubeCount' => $youtubeCount,
        ]);
    }

    /**
     * Store a new app instance (Clock or YouTube).
     */
    public function storeInstance(Request $request): JsonResponse
    {
        $appType = strtolower($request->input('app_type', 'clock'));

        if ($appType === 'youtube') {
            $validated = $request->validate([
                'name' => 'required|string|max:100',
                'url' => 'required|string|max:500',
            ]);

            $instance = AppInstance::create([
                'app_type' => 'youtube',
                'name' => $validated['name'],
                'url' => $validated['url'],
                'created_by' => auth()->id(),
            ]);

            ActivityLogger::log('app.instance_created', "Created YouTube App instance \"{$instance->name}\".");

            $youtubeCount = AppInstance::where('app_type', 'youtube')->count();

            return response()->json([
                'success' => true,
                'message' => 'YouTube instance created successfully!',
                'instance' => $instance,
                'app_type' => 'youtube',
                'count' => $youtubeCount,
            ]);
        }

        // Clock instance
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'clock_type' => 'required|string|max:50',
            'timezone' => 'nullable|string|max:100',
            'is_12_hour' => 'nullable|boolean',
            'show_date' => 'nullable|boolean',
            'show_seconds' => 'nullable|boolean',
            'color_theme' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
        ]);

        $instance = AppInstance::create([
            'app_type' => 'clock',
            'name' => $validated['name'],
            'clock_type' => strtolower($validated['clock_type']),
            'timezone' => $validated['timezone'] ?? 'Asia/Calcutta UTC+05:30',
            'is_12_hour' => $request->boolean('is_12_hour', true),
            'show_date' => $request->boolean('show_date', true),
            'show_seconds' => $request->boolean('show_seconds', true),
            'color_theme' => strtolower($validated['color_theme'] ?? 'light'),
            'language' => $validated['language'] ?? 'English',
            'created_by' => auth()->id(),
        ]);

        ActivityLogger::log('app.instance_created', "Created Clock App instance \"{$instance->name}\".");

        $clockCount = AppInstance::where('app_type', 'clock')->count();

        return response()->json([
            'success' => true,
            'message' => 'Clock instance created successfully!',
            'instance' => $instance,
            'app_type' => 'clock',
            'count' => $clockCount,
            'clock_count' => $clockCount,
        ]);
    }

    /**
     * Show a single app instance.
     */
    public function showInstance(AppInstance $instance): JsonResponse
    {
        return response()->json([
            'success' => true,
            'instance' => $instance,
        ]);
    }

    /**
     * Update an existing app instance.
     */
    public function updateInstance(Request $request, AppInstance $instance): JsonResponse
    {
        if ($instance->app_type === 'youtube') {
            $validated = $request->validate([
                'name' => 'required|string|max:100',
                'url' => 'required|string|max:500',
            ]);

            $instance->update([
                'name' => $validated['name'],
                'url' => $validated['url'],
            ]);

            ActivityLogger::log('app.instance_updated', "Updated YouTube App instance \"{$instance->name}\".");

            $youtubeCount = AppInstance::where('app_type', 'youtube')->count();

            return response()->json([
                'success' => true,
                'message' => 'YouTube instance updated successfully!',
                'instance' => $instance,
                'app_type' => 'youtube',
                'count' => $youtubeCount,
            ]);
        }

        // Clock update
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'clock_type' => 'required|string|max:50',
            'timezone' => 'nullable|string|max:100',
            'is_12_hour' => 'nullable|boolean',
            'show_date' => 'nullable|boolean',
            'show_seconds' => 'nullable|boolean',
            'color_theme' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:50',
        ]);

        $instance->update([
            'name' => $validated['name'],
            'clock_type' => strtolower($validated['clock_type']),
            'timezone' => $validated['timezone'] ?? $instance->timezone,
            'is_12_hour' => $request->boolean('is_12_hour', true),
            'show_date' => $request->boolean('show_date', true),
            'show_seconds' => $request->boolean('show_seconds', true),
            'color_theme' => strtolower($validated['color_theme'] ?? $instance->color_theme),
            'language' => $validated['language'] ?? $instance->language,
        ]);

        ActivityLogger::log('app.instance_updated', "Updated Clock App instance \"{$instance->name}\".");

        $clockCount = AppInstance::where('app_type', 'clock')->count();

        return response()->json([
            'success' => true,
            'message' => 'Clock instance updated successfully!',
            'instance' => $instance,
            'app_type' => 'clock',
            'count' => $clockCount,
            'clock_count' => $clockCount,
        ]);
    }

    /**
     * Delete an app instance.
     */
    public function destroyInstance(AppInstance $instance): JsonResponse
    {
        $name = $instance->name;
        $appType = $instance->app_type;
        $instance->delete();

        ActivityLogger::log('app.instance_deleted', "Deleted " . ucfirst($appType) . " App instance \"{$name}\".");

        $count = AppInstance::where('app_type', $appType)->count();

        return response()->json([
            'success' => true,
            'message' => ucfirst($appType) . ' instance deleted successfully.',
            'app_type' => $appType,
            'count' => $count,
            'clock_count' => AppInstance::where('app_type', 'clock')->count(),
            'youtube_count' => AppInstance::where('app_type', 'youtube')->count(),
        ]);
    }
}
