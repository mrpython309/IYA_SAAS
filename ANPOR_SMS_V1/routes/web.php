<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AppController;
use App\Http\Controllers\Admin\AssignmentController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CameraAssignmentController;
use App\Http\Controllers\Admin\CameraController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LayoutController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OptionController;
use App\Http\Controllers\Admin\PlaylistController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ScreenController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ZoneController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Tv\CameraDisplayController;
use App\Http\Controllers\Tv\DisplayController;
use App\Models\Screen;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/tv/{screenCode}', [DisplayController::class, 'show'])
    ->where('screenCode', Screen::CODE_PATTERN)
    ->name('tv.display');

Route::get('/tv/{screenCode}/camera', [CameraDisplayController::class, 'show'])
    ->where('screenCode', Screen::CODE_PATTERN)
    ->name('tv.camera');

Route::get('/tv/{screenCode}/camera/stream/{camera}', [CameraDisplayController::class, 'stream'])
    ->where('screenCode', Screen::CODE_PATTERN)
    ->whereNumber('camera')
    ->name('tv.camera.stream');

Route::get('/tv/{screenCode}/camera/snapshot/{camera}', [CameraDisplayController::class, 'snapshot'])
    ->where('screenCode', Screen::CODE_PATTERN)
    ->whereNumber('camera')
    ->name('tv.camera.snapshot');

Route::get('/tv-media/{medium}', [MediaController::class, 'file'])
    ->where('medium', '[A-Za-z0-9-]+')
    ->withoutMiddleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    ])
    ->name('tv.media');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::get('/options/locations', [OptionController::class, 'locations'])->name('options.locations');
    Route::get('/options/screens', [OptionController::class, 'screens'])->name('options.screens');
    Route::get('/options/branches', [OptionController::class, 'branches'])->name('options.branches');

    foreach ([
        'branches' => BranchController::class,
        'locations' => LocationController::class,
        'zones' => ZoneController::class,
        'screens' => ScreenController::class,
        'media' => MediaController::class,
        'playlists' => PlaylistController::class,
        'layouts' => LayoutController::class,
        'assignments' => AssignmentController::class,
    ] as $uri => $controller) {
        $permission = match ($uri) {
            'media' => 'media',
            'zones' => 'locations',
            default => $uri,
        };
        $key = match ($uri) {
            'media' => 'medium',
            default => \Illuminate\Support\Str::singular($uri),
        };

        $except = $uri === 'assignments'
            ? ['index', 'show', 'edit', 'update']
            : ['index', 'show'];

        Route::middleware('permission:'.$permission.'.manage')->group(function () use ($uri, $controller, $key, $except) {
            Route::resource($uri, $controller)->except($except);
            Route::post($uri.'/{'.$key.'}/toggle', [$controller, 'toggle'])->name($uri.'.toggle');
        });

        Route::middleware('permission:'.$permission.'.view')->group(function () use ($uri, $controller) {
            Route::resource($uri, $controller)->only(['index', 'show']);
        });
    }

    Route::get('/playlists/{playlist}/media', [PlaylistController::class, 'media'])
        ->middleware('permission:playlists.view')
        ->name('playlists.media');

    Route::get('/playlist-editor/media', [PlaylistController::class, 'editorMedia'])
        ->middleware('permission:playlists.manage')
        ->name('playlists.editor-media');

    Route::get('/layout', function () {
        return redirect()->route('layouts.index');
    });

    Route::get('/layout/-1/create', [LayoutController::class, 'create'])->name('layouts.create.alias');

    Route::get('/media/{medium}/studio-data', [MediaController::class, 'studioData'])
        ->middleware('permission:media.view')
        ->name('media.studio-data');

    Route::get('/media/{medium}/preview', [MediaController::class, 'preview'])
        ->middleware('permission:media.view')
        ->name('media.preview');

    Route::get('/media/{medium}/thumbnail', [MediaController::class, 'thumbnail'])
        ->middleware('permission:media.view')
        ->name('media.thumbnail');

    Route::post('/media/bulk-destroy', [MediaController::class, 'bulkDestroy'])
        ->middleware('permission:media.manage')
        ->name('media.bulk-destroy');

    Route::post('/zones/{zone}/duplicate', [ZoneController::class, 'duplicate'])
        ->middleware('permission:locations.manage')
        ->name('zones.duplicate');

    Route::post('/branches/{branch}/duplicate', [BranchController::class, 'duplicate'])
        ->middleware('permission:branches.manage')
        ->name('branches.duplicate');

    Route::post('/locations/{location}/duplicate', [LocationController::class, 'duplicate'])
        ->middleware('permission:locations.manage')
        ->name('locations.duplicate');

    Route::post('/playlists/{playlist}/duplicate', [PlaylistController::class, 'duplicate'])
        ->middleware('permission:playlists.manage')
        ->name('playlists.duplicate');

    Route::post('/schedules/{schedule}/duplicate', [ScheduleController::class, 'duplicate'])
        ->middleware('permission:schedules.manage')
        ->name('schedules.duplicate');

    Route::post('/media/move-folder', [MediaController::class, 'moveToFolder'])
        ->middleware('permission:media.manage')
        ->name('media.move-folder');

    Route::post('/media/add-to-playlist', [MediaController::class, 'addToPlaylist'])
        ->middleware('permission:media.manage')
        ->name('media.add-to-playlist');

    Route::post('/media/add-to-layout', [MediaController::class, 'addToLayout'])
        ->middleware('permission:media.manage')
        ->name('media.add-to-layout');

    Route::post('/layouts/bulk-destroy', [LayoutController::class, 'bulkDestroy'])
        ->middleware('permission:layouts.manage')
        ->name('layouts.bulk-destroy');

    Route::post('/layouts/{layout}/duplicate', [LayoutController::class, 'duplicate'])
        ->middleware('permission:layouts.manage')
        ->name('layouts.duplicate');

    Route::get('/layouts/{layout}/assigned-screens', [LayoutController::class, 'assignedScreens'])
        ->middleware('permission:layouts.view')
        ->name('layouts.assigned-screens');

    Route::post('/layouts/{layout}/assign-screens', [LayoutController::class, 'assignScreens'])
        ->middleware('permission:layouts.manage')
        ->name('layouts.assign-screens');

    Route::get('/screens-status-feed', [ScreenController::class, 'statusJson'])
        ->middleware('permission:screens.view')
        ->name('screens.status-feed');

    Route::get('/screens-statistics-data', [ScreenController::class, 'getDisplayStatisticsJson'])
        ->middleware('permission:screens.view')
        ->name('screens.statistics-data');

    Route::post('/screens/bulk-destroy', [ScreenController::class, 'bulkDestroy'])
        ->middleware('permission:screens.manage')
        ->name('screens.bulk-destroy');

    Route::post('/screens/{screen}/pairing', [ScreenController::class, 'regeneratePairing'])
        ->middleware('permission:screens.manage')
        ->name('screens.pairing');

    Route::post('/screens/{screen}/orientation', [ScreenController::class, 'updateOrientation'])
        ->middleware('permission:screens.manage')
        ->name('screens.orientation');

    Route::post('/screens/{screen}/controls', [ScreenController::class, 'updateControls'])
        ->middleware('permission:screens.manage')
        ->name('screens.controls');

    Route::get('/screens/{screen}/playback', [ScreenController::class, 'playback'])
        ->middleware('permission:screens.view')
        ->name('screens.playback');

    Route::post('/screens/{screen}/replace-schedule', [ScreenController::class, 'replaceSchedule'])
        ->middleware('permission:schedules.manage')
        ->name('screens.replace-schedule');

    Route::post('/playlists/{playlist}/items', [PlaylistController::class, 'addItem'])
        ->middleware('permission:playlists.manage')->name('playlists.items.store');
    Route::patch('/playlists/{playlist}/items/{item}', [PlaylistController::class, 'updateItem'])
        ->middleware('permission:playlists.manage')->name('playlists.items.update');
    Route::delete('/playlists/{playlist}/items/{item}', [PlaylistController::class, 'removeItem'])
        ->middleware('permission:playlists.manage')->name('playlists.items.destroy');
    Route::post('/playlists/{playlist}/reorder', [PlaylistController::class, 'reorder'])
        ->middleware('permission:playlists.manage')->name('playlists.reorder');
    Route::post('/playlists/bulk-destroy', [PlaylistController::class, 'bulkDestroy'])
        ->middleware('permission:playlists.manage')->name('playlists.bulk-destroy');

    Route::get('/monitoring', [ScreenController::class, 'monitoring'])
        ->middleware('permission:monitoring.view')->name('monitoring.index');

    Route::get('/schedules', [ScheduleController::class, 'index'])
        ->middleware('permission:schedules.view')->name('schedules.index');
    Route::post('/schedules', [ScheduleController::class, 'store'])
        ->middleware('permission:schedules.manage')->name('schedules.store');
    Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])
        ->middleware('permission:schedules.manage')->name('schedules.update');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])
        ->middleware('permission:schedules.manage')->name('schedules.destroy');
    Route::post('/schedules/bulk-destroy', [ScheduleController::class, 'bulkDestroy'])
        ->middleware('permission:schedules.manage')->name('schedules.bulk-destroy');
    Route::post('/assignments/bulk-destroy', [AssignmentController::class, 'bulkDestroy'])
        ->middleware('permission:assignments.manage')->name('assignments.bulk-destroy');
    Route::get('/schedules/create', [ScheduleController::class, 'create'])
        ->middleware('permission:schedules.manage')->name('schedules.create');
    Route::get('/schedules/{schedule}/edit', [ScheduleController::class, 'edit'])
        ->middleware('permission:schedules.manage')->name('schedules.edit');
    Route::post('/schedules/{schedule}/assign-displays', [ScheduleController::class, 'assignDisplays'])
        ->middleware('permission:schedules.manage')->name('schedules.assign-displays');
    Route::get('/schedules/{schedule}/assigned-screens', [ScheduleController::class, 'assignedScreens'])
        ->middleware('permission:schedules.view')->name('schedules.assigned-screens');

    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
        Route::get('/reports/export-html', [ReportController::class, 'exportHtml'])->name('reports.export.html');

        // Redirect legacy report routes to single unified report module
        Route::get('/reports/screens', fn() => redirect()->route('reports.index'))->name('reports.screens');
        Route::get('/reports/screens.csv', [ReportController::class, 'exportCsv'])->name('reports.screens.csv');
        Route::get('/reports/assignments', fn() => redirect()->route('reports.index'))->name('reports.assignments');
        Route::get('/reports/assignments.csv', [ReportController::class, 'exportCsv'])->name('reports.assignments.csv');
        Route::get('/reports/media', fn() => redirect()->route('reports.index'))->name('reports.media');
        Route::get('/reports/media.csv', [ReportController::class, 'exportCsv'])->name('reports.media.csv');
    });

    Route::get('/activity', [ActivityLogController::class, 'index'])
        ->middleware('permission:activity.view')->name('activity.index');

    Route::middleware('permission:users.view')->group(function () {
        Route::resource('users', UserController::class)->only(['index']);
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except(['index', 'show']);
    });

    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage')->name('roles.update');

    Route::get('/settings', [SettingController::class, 'edit'])->middleware('permission:settings.manage')->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

    Route::middleware('permission:cameras.view')->group(function () {
        Route::get('/cameras', [CameraController::class, 'index'])->name('cameras.index');
        Route::get('/cameras/{camera}', [CameraController::class, 'show'])->whereNumber('camera')->name('cameras.show');
        Route::get('/cameras/{camera}/stream', [CameraController::class, 'stream'])->whereNumber('camera')->name('cameras.stream');
        Route::get('/cameras/{camera}/snapshot', [CameraController::class, 'snapshot'])->whereNumber('camera')->name('cameras.snapshot');
    });
    Route::middleware('permission:cameras.manage')->group(function () {
        Route::get('/cameras/create', [CameraController::class, 'create'])->name('cameras.create');
        Route::post('/cameras', [CameraController::class, 'store'])->name('cameras.store');
        Route::get('/cameras/{camera}/edit', [CameraController::class, 'edit'])->whereNumber('camera')->name('cameras.edit');
        Route::put('/cameras/{camera}', [CameraController::class, 'update'])->whereNumber('camera')->name('cameras.update');
        Route::delete('/cameras/{camera}', [CameraController::class, 'destroy'])->whereNumber('camera')->name('cameras.destroy');
        Route::post('/cameras/{camera}/check', [CameraController::class, 'check'])->whereNumber('camera')->name('cameras.check');
    });

    Route::middleware('permission:cameras.view')->group(function () {
        Route::get('/camera-assignments', [CameraAssignmentController::class, 'index'])->name('camera-assignments.index');
        Route::get('/camera-assignments/{assignment}', [CameraAssignmentController::class, 'show'])->whereNumber('assignment')->name('camera-assignments.show');
    });
    Route::middleware('permission:cameras.manage')->group(function () {
        Route::get('/camera-assignments/create', [CameraAssignmentController::class, 'create'])->name('camera-assignments.create');
        Route::post('/camera-assignments', [CameraAssignmentController::class, 'store'])->name('camera-assignments.store');
        Route::get('/camera-assignments/{assignment}/edit', [CameraAssignmentController::class, 'edit'])->whereNumber('assignment')->name('camera-assignments.edit');
        Route::put('/camera-assignments/{assignment}', [CameraAssignmentController::class, 'update'])->whereNumber('assignment')->name('camera-assignments.update');
        Route::delete('/camera-assignments/{assignment}', [CameraAssignmentController::class, 'destroy'])->whereNumber('assignment')->name('camera-assignments.destroy');
    });

    // Apps Module (Screen Management)
    Route::get('/apps', [AppController::class, 'index'])->middleware('permission:apps.view')->name('apps.index');
    Route::post('/apps/instances', [AppController::class, 'storeInstance'])->middleware('permission:apps.manage')->name('apps.instances.store');
    Route::get('/apps/instances/{instance}', [AppController::class, 'showInstance'])->middleware('permission:apps.view')->name('apps.instances.show');
    Route::put('/apps/instances/{instance}', [AppController::class, 'updateInstance'])->middleware('permission:apps.manage')->name('apps.instances.update');
    Route::delete('/apps/instances/{instance}', [AppController::class, 'destroyInstance'])->middleware('permission:apps.manage')->name('apps.instances.destroy');
});
