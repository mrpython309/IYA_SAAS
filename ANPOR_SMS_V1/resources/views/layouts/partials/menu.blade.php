@php
    $user = auth()->user();
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19V10"/><path d="M10 19V5"/><path d="M16 19v-7"/><path d="M22 19V8"/></svg>',
        'zone' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>',
        'branches' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V5a1 1 0 0 1 1-1h8a1 1 0 0 1 1 1v16"/><path d="M14 9h5a1 1 0 0 1 1 1v11"/><path d="M3 21h18"/><path d="M8 8h2"/><path d="M8 12h2"/><path d="M8 16h2"/><path d="M17 13h2"/><path d="M17 17h2"/></svg>',
        'locations' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-6.1 7-11a7 7 0 1 0-14 0c0 4.9 7 11 7 11z"/><circle cx="12" cy="10" r="2.25"/></svg>',
        'displays' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/></svg>',
        'apps' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        'media' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.4"/><path d="M21 16l-5.2-4.4L7 19"/></svg>',
        'playlists' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h12"/><path d="M8 12h12"/><path d="M8 18h12"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/></svg>',
        'assignments' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/><path d="M8 10l2.2 2.2L16 7.5"/></svg>',
        'schedules' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/></svg>',
        'layout' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="18" rx="1.5"/><rect x="12" y="3" width="9" height="8" rx="1.5"/><rect x="12" y="13" width="9" height="8" rx="1.5"/></svg>',
        'report' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5"/><path d="M8 17v-3"/><path d="M12 17v-6"/><path d="M16 17v-2"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12h4l2.5-6 4 12 2.5-6H21"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'roles' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 4.8-3.2 7.6-8 9-4.8-1.4-8-4.2-8-9V6l8-3z"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
        'cameras' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>',
        'camera-assign' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/><path d="M8 10h3"/><path d="M13 8v4"/></svg>',
    ];
    $item = function (string $label, string $route, string $permission, string $active, string $icon) use ($user, $icons) {
        if (! $user->hasPermission($permission)) {
            return '';
        }
        $class = request()->routeIs($active) ? ' class="active"' : '';

        return '<a href="'.e(route($route)).'"'.$class.'><span class="menu-ico">'.($icons[$icon] ?? '').'</span><span>'.e($label).'</span></a>';
    };
@endphp

{{-- 1. Dashboard --}}
{!! $item('Dashboard', 'dashboard', 'dashboard.view', 'dashboard', 'dashboard') !!}

{{-- 2. Masters --}}
@if($user->hasPermission('branches.view') || $user->hasPermission('locations.view') || $user->hasPermission('screens.view') || $user->hasPermission('assignments.view'))
    <div class="menu-label">Masters</div>
    {!! $item('Zone', 'zones.index', 'locations.view', 'zones.*', 'zone') !!}
    {!! $item('Branches', 'branches.index', 'branches.view', 'branches.*', 'branches') !!}
    {!! $item('Locations', 'locations.index', 'locations.view', 'locations.*', 'locations') !!}
    {!! $item('Displays', 'screens.index', 'screens.view', 'screens.*', 'displays') !!}
    {!! $item('Apps', 'apps.index', 'assignments.view', 'apps.*', 'apps') !!}
@endif

{{-- 3. Content --}}
@if($user->hasPermission('media.view') || $user->hasPermission('playlists.view'))
    <div class="menu-label">Content</div>
    {!! $item('Media Library', 'media.index', 'media.view', 'media.*', 'media') !!}
    {!! $item('Playlists', 'playlists.index', 'playlists.view', 'playlists.*', 'playlists') !!}
@endif

{{-- CCTV (hidden from menu) --}}
@if(false && $user->hasPermission('cameras.view'))
    <div class="menu-label">CCTV</div>
    {!! $item('Cameras', 'cameras.index', 'cameras.view', 'cameras.*', 'cameras') !!}
    {!! $item('Camera Assignment', 'camera-assignments.index', 'cameras.view', 'camera-assignments.*', 'camera-assign') !!}
@endif

{{-- 4. Screen Management --}}
@if($user->hasPermission('assignments.view') || $user->hasPermission('layouts.view') || $user->hasPermission('schedules.view'))
    <div class="menu-label">Screen Management</div>
    {!! $item('Screen Assignments', 'assignments.index', 'assignments.view', 'assignments.*', 'assignments') !!}
    {!! $item('Scheduling', 'schedules.index', 'schedules.view', 'schedules.*', 'schedules') !!}
    {!! $item('Layout', 'layouts.index', 'layouts.view', 'layouts.*', 'layout') !!}
@endif

{{-- 5. Report --}}
@if($user->hasPermission('reports.view') || $user->hasPermission('activity.view'))
    <div class="menu-label">Report</div>
    {!! $item('Report', 'reports.index', 'reports.view', 'reports.*', 'report') !!}
    {!! $item('Activity Log', 'activity.index', 'activity.view', 'activity.*', 'activity') !!}
@endif

{{-- 6. Users & Access --}}
@if($user->hasPermission('users.view') || $user->hasPermission('roles.view') || $user->hasPermission('settings.manage'))
    <div class="menu-label">Users &amp; Access</div>
    {!! $item('Users', 'users.index', 'users.view', 'users.*', 'users') !!}
    {!! $item('Roles & Permissions', 'roles.index', 'roles.view', 'roles.*', 'roles') !!}
    {!! $item('Settings', 'settings.edit', 'settings.manage', 'settings.*', 'settings') !!}
@endif
