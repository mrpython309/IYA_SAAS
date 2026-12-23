@extends('layouts.admin')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/power-schedule.css') }}?v={{ file_exists(public_path('css/power-schedule.css')) ? filemtime(public_path('css/power-schedule.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/studio-playback.css') }}?v={{ file_exists(public_path('css/studio-playback.css')) ? filemtime(public_path('css/studio-playback.css')) : time() }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/power-schedule.js') }}?v={{ file_exists(public_path('js/power-schedule.js')) ? filemtime(public_path('js/power-schedule.js')) : time() }}"></script>
    <script src="{{ asset('js/studio-stage.js') }}?v={{ file_exists(public_path('js/studio-stage.js')) ? filemtime(public_path('js/studio-stage.js')) : time() }}"></script>
@endpush

@section('title', 'Displays')

@section('content')
<div class="zt-compact-split zt-displays-container">
    {{-- Master-Detail Split: TWO DISTINCT SECTIONS (SPLIT LAYOUT) --}}
    <div class="zt-split-panels">
        {{-- Section 1: Left Displays Table List (Standalone Card with independent scroll) --}}
        <section class="zt-master-table-pane">
            {{-- Top Action Bar inside Left Card (Matching Screenshot exactly) --}}
            <div class="zt-top-action-bar">
                <div class="zt-action-bar-left">
                    <form class="zt-search-box" method="GET" id="search-form">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search By Text" autocomplete="off">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;" onclick="document.getElementById('search-form').submit()"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                        @if(request('zone_id'))
                            <input type="hidden" name="zone_id" value="{{ request('zone_id') }}">
                        @endif
                        @if(request('branch_id'))
                            <input type="hidden" name="branch_id" value="{{ request('branch_id') }}">
                        @endif
                        @if(request('connection'))
                            <input type="hidden" name="connection" value="{{ request('connection') }}">
                        @endif
                        @if ($liveOrder !== null)
                            <input type="hidden" name="live_order" value="{{ $liveOrder }}">
                        @endif
                    </form>

                    <button class="zt-btn-filter-clean" type="button" id="toggle-filter-btn">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                        FILTER
                    </button>
                </div>

                <div class="zt-action-buttons">
                    <button class="zt-btn-edit-action" type="button" id="edit-selected-btn" style="display: none;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit
                    </button>
                    @if (auth()->user()->hasPermission('screens.manage'))
                        <button class="zt-btn-delete-action" type="button" id="delete-selected-btn" style="display: none; background: #fff; border: 1px solid #fca5a5; color: #dc2626; border-radius: 6px; padding: 6px 12px; font-size: 13px; font-weight: 600; cursor: pointer; align-items: center; gap: 6px; transition: background 0.15s;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='#fff'">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                            Delete
                        </button>
                        <a class="zt-btn-add-display" href="{{ route('screens.create') }}">
                            + ADD DISPLAY
                        </a>
                    @endif
                    <div class="zt-dots-menu-wrapper" style="position: relative; display: inline-block;">
                        <button class="zt-dots-menu-btn" id="screens-dots-btn" type="button" title="More Options">⋮</button>
                        <div class="zt-dots-dropdown-menu" id="screens-dots-menu" style="display: none;">
                            <button type="button" class="zt-dots-dropdown-item" id="export-screens-btn">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7 10 12 15 17 10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                <span>EXPORT</span>
                            </button>
                            <button type="button" class="zt-dots-dropdown-item" id="open-statistics-modal-btn">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="18" y1="20" x2="18" y2="10"/>
                                    <line x1="12" y1="20" x2="12" y2="4"/>
                                    <line x1="6" y1="20" x2="6" y2="14"/>
                                </svg>
                                <span>Statistics</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Expandable Filters Drawer --}}
            <div id="filter-drawer" class="panel" style="display: {{ (request('zone_id') || request('branch_id') || request('connection')) ? 'block' : 'none' }}; margin: 0 18px 12px; padding: 12px 16px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc;">
                <form method="GET" class="filters" style="margin: 0; display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end;">
                    <input type="hidden" name="q" value="{{ request('q') }}">
                    @if ($liveOrder !== null)
                        <input type="hidden" name="live_order" value="{{ $liveOrder }}">
                    @endif
                    <div>
                        <label style="font-size: 11px; font-weight: 700; color: #475569;">Zone</label>
                        <select name="zone_id" style="font-size: 12px; padding: 5px 8px;">
                            <option value="">All Zones</option>
                            @foreach ($zones as $zone)
                                <option value="{{ $zone->id }}" @selected((string) request('zone_id') === (string) $zone->id)>{{ $zone->zone_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 11px; font-weight: 700; color: #475569;">Branch</label>
                        <select name="branch_id" style="font-size: 12px; padding: 5px 8px;">
                            <option value="">All Branches</option>
                            @foreach ($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->branch_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 11px; font-weight: 700; color: #475569;">Live Connection</label>
                        <select name="connection" style="font-size: 12px; padding: 5px 8px;">
                            <option value="">Any Connection</option>
                            <option value="online" @selected(request('connection') === 'online')>Live (Online)</option>
                            <option value="offline" @selected(request('connection') === 'offline')>Offline</option>
                            <option value="never_connected" @selected(request('connection') === 'never_connected')>Never Connected</option>
                        </select>
                    </div>
                    <button class="btn secondary" type="submit" style="padding: 5px 12px; font-size: 12px;">Apply Filter</button>
                    <a href="{{ route('screens.index') }}" class="btn secondary" style="padding: 5px 12px; font-size: 12px; text-decoration: none;">Reset</a>
                </form>
            </div>

            {{-- Table with Independent Scroll --}}
            <div class="zt-table-scroll-wrap">
                <table class="zt-master-table zt-displays-table">
                    <colgroup>
                        <col style="width: 42px;">
                        <col style="width: 23%;">
                        <col>
                        <col style="width: 120px;">
                        <col style="width: 172px;">
                    </colgroup>
                    <thead>
                        <tr>
                            <th style="text-align: center;">
                                <input type="checkbox" id="select-all-screens" class="zt-screen-cb-main">
                            </th>
                            <th>DISPLAY NAME</th>
                            <th>NOW PLAYING</th>
                            <th>PUBLISH STATUS</th>
                            <th scope="col" aria-sort="{{ match ($liveOrder) { 'live' => 'descending', 'offline' => 'ascending', default => 'none' } }}">
                                <a class="zt-live-sort-control" href="{{ request()->fullUrlWithQuery(['live_order' => $liveOrder === 'live' ? 'offline' : 'live', 'page' => null]) }}"
                                   aria-label="Live Status, show {{ $liveOrder === 'live' ? 'offline' : 'live' }} displays first">
                                    LIVE STATUS <span aria-hidden="true">{{ match ($liveOrder) { 'live' => '↓', 'offline' => '↑', default => '↕' } }}</span>
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($screens as $index => $screen)
                            @php
                                $nowPlaying = $labels[$screen->id]['now_playing'] ?? 'No content';
                                $scheduleName = $labels[$screen->id]['schedule_name'] ?? null;
                                $cutoffSeconds = \App\Support\SettingsStore::int('offline_after_seconds', (int) config('signage.offline_after_seconds', 90));
                                $isOnline = $screen->isOnline();
                                $hasContent = $nowPlaying !== 'No content' && $nowPlaying !== 'Unavailable';
                                $isPublished = $hasContent;
                                $pillClass = match (true) {
                                    str_contains($nowPlaying, 'CHAT') || str_contains($nowPlaying, 'LAN') => 'zt-pill-green',
                                    str_contains($nowPlaying, 'POR') || str_contains($nowPlaying, 'AD') => 'zt-pill-orange',
                                    str_contains($nowPlaying, 'RESTAURANT') || str_contains($nowPlaying, 'NIT.') => 'zt-pill-lime',
                                    str_contains($nowPlaying, 'SWEET') => 'zt-pill-teal',
                                    $nowPlaying === 'Unavailable' || $nowPlaying === 'No content' => 'zt-pill-gray',
                                    default => 'zt-pill-green',
                                };
                                $seenText = $isOnline
                                    ? 'Live'
                                    : 'Offline';
                            @endphp
                            <tr class="zt-display-tr"
                                data-screen-id="{{ $screen->id }}"
                                data-screen-code="{{ $screen->screen_code }}"
                                data-screen-name="{{ $screen->screen_name }}"
                                data-zone-id="{{ $screen->branch?->zone_id }}"
                                data-zone-name="{{ $screen->branch?->zone?->zone_name ?? '—' }}"
                                data-branch-id="{{ $screen->branch_id }}"
                                data-branch-name="{{ $screen->branch?->branch_name ?? '—' }}"
                                data-location-id="{{ $screen->location_id }}"
                                data-location-name="{{ $screen->location?->location_name ?? '—' }}"
                                data-device="{{ $screen->device_type }}"
                                data-orientation="{{ ucfirst($screen->orientation) }}"
                                data-pairing="{{ $screen->pairing_code }}"
                                data-record-status="{{ $screen->isActive() ? 'Active' : 'Inactive' }}"
                                data-connection="{{ $isOnline ? 'Live' : 'Offline' }}"
                                data-last-seen="{{ $screen->last_seen_at ? $screen->last_seen_at->format('d-M-Y h:i A') : 'Never' }}"
                                data-current-content="{{ $nowPlaying }}"
                                data-audio="{{ $screen->audio_enabled ? 'Enabled' : 'Muted' }}"
                                data-audio-enabled="{{ $screen->audio_enabled ? '1' : '0' }}"
                                data-volume="{{ $screen->volume ?? 100 }}"
                                data-is-powered-on="{{ $screen->is_powered_on ? '1' : '0' }}"
                                data-is-operating="{{ $screen->isOperatingNow() ? '1' : '0' }}"
                                data-power-sched="{{ $screen->power_schedule_enabled ? '1' : '0' }}"
                                data-power-on-time="{{ $screen->power_on_time ?? '06:00' }}"
                                data-power-off-time="{{ $screen->power_off_time ?? '23:00' }}"
                                data-controls-url="{{ route('screens.controls', $screen) }}"
                                data-paired="{{ $screen->paired_at ? $screen->paired_at->format('d-M-Y h:i A') : 'Not paired' }}"
                                data-now-playing="{{ $nowPlaying }}"
                                data-now-playing-pill="{{ $pillClass }}"
                                data-live-status="{{ $isOnline ? 'Live' : $seenText }}"
                                data-is-online="{{ $isOnline ? '1' : '0' }}"
                                data-is-published="{{ $isPublished ? '1' : '0' }}"
                                data-tv-url="{{ route('tv.display', $screen->screen_code) }}"
                                data-edit-url="{{ route('screens.edit', $screen) }}"
                                data-toggle-url="{{ route('screens.toggle', $screen) }}"
                                data-pairing-url="{{ route('screens.pairing', $screen) }}"
                                data-orientation-url="{{ route('screens.orientation', $screen) }}"
                                data-delete-url="{{ route('screens.destroy', $screen) }}"
                                data-playback-url="{{ route('screens.playback', $screen) }}"
                                data-replace-url="{{ route('screens.replace-schedule', $screen) }}">
                                <td style="text-align: center;" onclick="event.stopPropagation();">
                                    <input type="checkbox" class="screen-checkbox zt-screen-cb" value="{{ $screen->id }}">
                                </td>
                                <td>
                                    <div class="zt-disp-name" title="{{ $screen->screen_code }}">{{ $screen->screen_code }}</div>
                                </td>
                                <td>
                                    <span class="zt-pill-now-playing {{ $scheduleName ? 'zt-pill-green' : 'zt-pill-gray' }}" title="{{ $scheduleName ?? 'No schedule assigned' }}">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                        <span class="zt-screen-now-playing-name">{{ $scheduleName ?? 'No schedule assigned' }}</span>
                                    </span>
                                </td>
                                <td>
                                    @if ($isPublished)
                                        <span class="zt-status-published">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                                            Published
                                        </span>
                                    @else
                                        <span class="zt-status-not-published">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                                            Not Published
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @if ($isOnline)
                                        <span class="zt-status-live-pill">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                                            Live
                                        </span>
                                    @else
                                        <span class="zt-status-offline-pill" title="Last seen: {{ $screen->last_seen_at ? $screen->last_seen_at->diffForHumans() : 'Never' }}">
                                            <span class="zt-red-dot"></span>
                                            Offline {{ $screen->last_seen_at ? $screen->last_seen_at->diffForHumans() : '' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 60px 20px; color: #64748b;">
                                    <div style="margin-bottom: 12px;">
                                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                    </div>
                                    <div style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 4px;">No Displays Present</div>
                                    <div style="font-size: 13px; color: #64748b;">Add displays to begin assigning playlists and monitoring screens.</div>
                                    @if (auth()->user()->hasPermission('screens.manage'))
                                        <div style="margin-top: 14px;">
                                            <a class="zt-btn-add-display" href="{{ route('screens.create') }}">
                                                + ADD DISPLAY
                                            </a>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($screens->hasPages())
                <div class="zt-table-foot">
                    {{ $screens->links() }}
                </div>
            @endif
        </section>

        {{-- Section 2: Right Master-Detail Inspector Panel (Standalone Card with independent scroll) --}}
        <aside class="zt-detail-panel" id="detail-panel">
            {{-- State 0: No Display Selected (Screenshot 2 replica) --}}
            <div id="panel-state-empty" class="zt-empty-selection">
                <div class="zt-empty-icon-wrap">
                    <svg width="68" height="68" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="3" width="20" height="14" rx="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                </div>
                <h3 class="zt-empty-title">No Display Selected</h3>
                <div class="zt-empty-msg-card">
                    Select a display to view more information.
                </div>
            </div>

            {{-- State 1: Single Display Selected (Image 2 Replica matching client software) --}}
            <div id="panel-state-single" style="display: none; height: 100%; flex-direction: column;">
                <div class="zt-detail-header" style="border-bottom: none; padding-bottom: 8px;">
                    <div>
                        <h3 class="zt-detail-title" id="panel-title" style="font-size: 22px; font-weight: 700; color: #0f172a;">TV001</h3>
                    </div>
                </div>

                <div class="zt-live-mini" id="panel-live-mini">
                    <iframe id="panel-live-frame" title="Now playing on this display" src="about:blank" allow="autoplay"></iframe>
                    <div id="panel-live-offline-overlay" class="zt-live-offline-overlay" style="display: none;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2"><line x1="1" y1="1" x2="23" y2="23"/><path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"/><path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"/><path d="M10.71 5.05A16 16 0 0 1 22.58 9"/><path d="M1.42 9a15.91 15.91 0 0 1 4.7-2.88"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
                        <span>Display is Offline</span>
                    </div>
                    <button type="button" class="zt-live-mini-open" id="panel-live-mini-open" title="Open live view">
                        <span class="zt-live-badge" id="panel-live-mini-badge">LIVE</span>
                    </button>
                </div>

                <div class="zt-detail-body" style="padding-top: 4px;">
                    {{-- Action buttons row matching Image 2 --}}
                    <div class="zt-detail-action-bar">
                        <a id="panel-btn-open-tv" href="#" target="_blank" rel="noopener" class="zt-btn-action-primary">Open TV page</a>
                        <button type="button" id="panel-btn-live-view" class="zt-btn-action-outline"><span class="zt-live-dot"></span> Live View</button>
                        <button type="button" id="panel-btn-assign" class="zt-btn-action-outline">Assign content</button>
                        <a id="panel-btn-edit" href="#" class="zt-btn-action-outline" style="text-decoration: none;">Edit</a>
                        <form id="panel-form-toggle" method="POST" action="" style="display: inline; margin: 0;">
                            @csrf
                            <button type="submit" id="panel-btn-toggle" class="zt-btn-action-outline">Deactivate</button>
                        </form>
                        <form id="panel-form-pairing" method="POST" action="" style="display: inline; margin: 0;">
                            @csrf
                            <button type="submit" id="panel-btn-pairing" class="zt-btn-action-outline">New pairing code</button>
                        </form>
                        @if (auth()->user()->hasPermission('screens.manage'))
                            <form id="panel-form-delete" method="POST" action="" style="display: inline; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this display? This action cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" id="panel-btn-delete" class="zt-btn-action-outline" style="color: #dc2626; border-color: #fca5a5;" onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='transparent'">Delete</button>
                            </form>
                        @endif
                    </div>

                    <div class="zt-now-playing-wrap" id="panel-now-playing">
                        <div class="zt-np-summary">
                            <div class="zt-np-status">
                                <div class="zt-np-kicker">Now Playing</div>
                                <span class="zt-pill-now-playing zt-pill-gray" id="panel-np-pill">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                    <span id="panel-np-pill-text">No content</span>
                                </span>
                            </div>
                            <dl class="zt-np-meta">
                                <dt id="panel-np-schedule-label">Schedule</dt>
                                <dd id="panel-np-schedule">—</dd>
                                <dt>Media</dt>
                                <dd id="panel-np-media">—</dd>
                            </dl>
                        </div>
                        <div class="zt-np-actions">
                            @if (auth()->user()->hasPermission('schedules.manage'))
                                <button type="button" id="panel-btn-replace-schedule" class="zt-btn-action-outline">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
                                    Replace Schedule
                                </button>
                                <a id="panel-btn-edit-schedule" href="#" class="zt-btn-action-outline is-disabled" aria-disabled="true">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                                    Edit Schedule
                                </a>
                            @endif
                            <button type="button" id="panel-btn-media-sequence" class="zt-btn-action-outline">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                Show media sequence
                            </button>
                        </div>
                    </div>

                    {{-- TV address block matching Image 2 --}}
                    <div class="zt-tv-address-section">
                        <span class="zt-muted-label">TV address</span>
                        <div class="zt-tv-url-row">
                            <a id="panel-tv-address-link" href="#" target="_blank" rel="noopener" class="zt-tv-link">—</a>
                            <button type="button" class="zt-copy-btn" id="panel-copy-url-btn" title="Copy TV URL">Copy</button>
                        </div>
                    </div>

                    {{-- Pairing code block matching Image 2 --}}
                    <div class="zt-pairing-code-section">
                        <span class="zt-muted-label">Pairing code</span>
                        <div id="panel-pairing-code-val" class="zt-pairing-code-display">—</div>
                    </div>

                    {{-- Key-value Details Grid matching Image 2 exactly --}}
                    <dl class="zt-details-dl">
                        <dt>Name</dt>
                        <dd id="panel-dl-name">—</dd>

                        <dt>Branch</dt>
                        <dd id="panel-dl-branch">—</dd>

                        <dt>Location</dt>
                        <dd id="panel-dl-location">—</dd>

                        <dt>Device</dt>
                        <dd id="panel-dl-device">Android Smart TV</dd>

                        <dt>Orientation</dt>
                        <dd id="panel-dl-orientation" style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <span id="panel-dl-orient-icon" style="display: inline-flex; align-items: center;"></span>
                                <strong id="panel-dl-orient-text">Landscape</strong>
                            </div>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <select id="panel-quick-orient-select" style="font-size: 11.5px; padding: 2px 6px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; cursor: pointer;" title="Change display orientation">
                                    <option value="landscape">Landscape</option>
                                    <option value="portrait">Portrait</option>
                                </select>
                                <span id="panel-orient-status-badge" style="display: none; font-size: 11px; color: #16a34a; font-weight: 700;">Saved ✓</span>
                            </div>
                        </dd>

                        <dt>Record status</dt>
                        <dd>
                            <span class="badge badge-success" id="panel-dl-record-status" style="font-size: 11.5px; padding: 2px 8px;">Active</span>
                        </dd>

                        <dt>Connection</dt>
                        <dd>
                            <span class="badge" id="panel-dl-connection" style="font-size: 11.5px; padding: 2px 8px; background: #fee2e2; color: #b91c1c;">Offline</span>
                        </dd>

                        <dt>Last seen</dt>
                        <dd id="panel-dl-last-seen">—</dd>

                        <dt>Current content</dt>
                        <dd id="panel-dl-current-content" style="font-weight: 700; color: #059669;">No content</dd>

                        <dt>Display Power</dt>
                        <dd id="panel-dl-power" style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <span id="panel-power-badge" class="badge badge-success" style="font-size: 11.5px; padding: 2px 8px;">● Display ON</span>
                            <button type="button" id="panel-power-toggle-btn" class="btn secondary" style="padding: 2px 8px; font-size: 11px; cursor: pointer;">Turn OFF</button>
                        </dd>

                        <dt class="power-schedule-label">Power Schedule</dt>
                        <dd id="panel-dl-power-schedule" class="power-schedule-container">
                            @include('admin.screens.partials.power-schedule', ['prefix' => 'panel'])
                        </dd>

                        <dt>Volume</dt>
                        <dd id="panel-dl-volume">
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <button type="button" id="panel-audio-mute-btn" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 6px; cursor: pointer; font-size: 12px;" title="Mute/Unmute audio">🔊</button>
                                    <input type="range" id="panel-volume-slider" min="0" max="100" value="100" style="width: 80px; cursor: pointer;">
                                    <span id="panel-volume-pct" style="font-weight: 700; font-size: 11.5px; width: 34px;">100%</span>
                                </div>
                                <span id="panel-volume-status-msg" style="display: none; font-size: 10.5px; color: #16a34a; font-weight: 700;">Saved ✓</span>
                            </div>
                        </dd>

                        <dt>Paired</dt>
                        <dd id="panel-dl-paired">—</dd>
                    </dl>


                </div>
            </div>

            {{-- State 2: Multiple Displays Selected (Screenshot 4 replica) --}}
            <div id="panel-state-multi" style="display: none; height: 100%; flex-direction: column;">
                <div class="zt-multi-header">
                    <h3 class="zt-multi-title" id="multi-title-count">2 Displays Selected</h3>
                    <button type="button" class="zt-multi-dots" title="Bulk Options">⋮</button>
                </div>
                <div class="zt-multi-subhead">
                    <span>DISPLAY NAME</span>
                    <span>NOW PLAYING</span>
                </div>
                <div class="zt-multi-list" id="multi-accordion-list">
                    {{-- Dynamically populated when multiple screens are checked --}}
                </div>
            </div>
        </aside>
    </div>
</div>

<div class="zt-modal-overlay" id="sequence-modal" hidden>
    <div class="zt-seq-modal" role="dialog" aria-modal="true" aria-labelledby="sequence-title">
        <button type="button" class="zt-modal-close zt-seq-close" id="sequence-close" aria-label="Close sequence">✕</button>
        <div class="zt-seq-kicker">DISPLAY NAME</div>
        <h3 class="zt-seq-display" id="sequence-display-name">Display</h3>
        <div class="zt-seq-head">
            <div>
                <div class="zt-seq-title" id="sequence-title">VIEW SEQUENCE</div>
                <div class="zt-seq-when">
                    <span>On</span>
                    <input type="date" id="sequence-date">
                    <input type="time" id="sequence-time" step="1">
                    <button type="button" class="zt-btn-action-outline" id="sequence-view">view</button>
                </div>
            </div>
            <div class="zt-seq-meta">
                <div id="sequence-range">Showing media 1 to 20</div>
                <div id="sequence-timespan">timespan: —</div>
            </div>
        </div>
        <div class="zt-seq-track" id="sequence-track"></div>
        <p class="zt-seq-empty" id="sequence-empty" hidden>No media is assigned to this display.</p>
        <div class="zt-seq-foot">
            <button type="button" class="zt-btn-action-primary" id="sequence-next">NEXT SEQUENCE</button>
        </div>
    </div>
</div>

@if (auth()->user()->hasPermission('schedules.manage'))
<div class="zt-modal-overlay" id="replace-schedule-modal" hidden>
    <div class="zt-modal" role="dialog" aria-modal="true" aria-labelledby="replace-schedule-title">
        <div class="zt-modal-head">
            <h2 id="replace-schedule-title">Replace Schedule</h2>
            <button class="zt-modal-close" type="button" id="replace-schedule-close">✕</button>
        </div>
        <div class="zt-modal-body" style="padding: 18px 22px 22px;">
            <p class="zt-replace-current" id="replace-schedule-current">Choose a schedule for this display.</p>
            <label for="replace-schedule-select" class="zt-muted-label">Schedule</label>
            <select id="replace-schedule-select">
                <option value="">Select a schedule</option>
                @foreach ($scheduleChoices as $choice)
                    <option value="{{ $choice->id }}">{{ $choice->name }}</option>
                @endforeach
            </select>
            <p class="zt-replace-error" id="replace-schedule-error" hidden></p>
            <div class="zt-replace-actions">
                <button type="button" class="zt-btn-action-outline" id="replace-schedule-cancel">Cancel</button>
                <button type="button" class="zt-btn-action-primary" id="replace-schedule-submit">Replace Schedule</button>
            </div>
        </div>
    </div>
</div>
@endif

<div class="zt-modal-overlay" id="live-view-modal" hidden>
    <div class="zt-live-modal" role="dialog" aria-modal="true" aria-labelledby="live-view-title">
        <div class="zt-live-modal-head">
            <div>
                <h3 id="live-view-title">Live View</h3>
                <p id="live-view-subtitle">Now playing</p>
            </div>
            <button type="button" class="zt-modal-close" id="live-view-close" aria-label="Close live view">✕</button>
        </div>
        <div class="zt-live-stage">
            <iframe id="live-view-frame" title="Live TV" src="about:blank" allow="autoplay"></iframe>
        </div>
    </div>
</div>

{{-- Screen Assignment Modal (Full Functionality Retained with Client Layout) --}}
<div class="zt-modal-overlay" id="publish-modal" hidden>
    <div class="zt-modal">
        <div class="zt-modal-head">
            <h2 id="modal-title">Publish Content to Displays</h2>
            <button class="zt-modal-close" type="button" id="close-modal-btn">✕</button>
        </div>
        <form method="POST" action="{{ route('assignments.store') }}" id="publish-form" style="display: flex; flex-direction: column; flex: 1; min-height: 0; overflow: hidden; margin: 0;">
            @csrf
            <div class="zt-modal-body" style="overflow-y: auto; max-height: calc(85vh - 130px); flex: 1; padding: 20px 22px;">
                {{-- Target Scope --}}
                <div class="field" style="margin-bottom: 18px;">
                    <label style="font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 8px;">Apply Target Scope</label>
                    <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                        <label class="check">
                            <input type="radio" name="scope" value="screen" checked data-scope-radio>
                            🖥️ Single Screen
                        </label>
                        <label class="check">
                            <input type="radio" name="scope" value="screens" data-scope-radio>
                            🖥️🖥️ Selected Screens
                        </label>
                        <label class="check">
                            <input type="radio" name="scope" value="branch" data-scope-radio>
                            🏢 Entire Branch
                        </label>
                        <label class="check">
                            <input type="radio" name="scope" value="zone" data-scope-radio>
                            🌐 Entire Zone
                        </label>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field" id="modal-field-zone">
                        <label for="modal_zone_id">Zone <span style="color: #ef4444;">*</span></label>
                        <select id="modal_zone_id" name="zone_id" data-branches-url="{{ route('options.branches') }}">
                            <option value="">Select a zone</option>
                            @foreach ($zones as $zone)
                                <option value="{{ $zone->id }}">{{ $zone->zone_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field" id="modal-field-branch">
                        <label for="modal_branch_id">Branch <span style="color: #ef4444;" id="branch-star">*</span></label>
                        <select id="modal_branch_id" name="branch_id" data-screens-url="{{ route('options.screens') }}">
                            <option value="">Select a zone first</option>
                        </select>
                    </div>

                    <div class="field" id="modal-field-screen">
                        <label for="modal_screen_id">Display / Screen <span style="color: #ef4444;">*</span></label>
                        <select id="modal_screen_id" name="screen_id">
                            <option value="">Select a branch first</option>
                        </select>
                    </div>

                    <div class="field" id="modal-field-screens" hidden style="grid-column: span 2;">
                        <label for="modal_screen_ids">Select Multiple Screens</label>
                        <select id="modal_screen_ids" name="screen_ids[]" multiple size="5" style="max-width: 100%;">
                        </select>
                        <div class="help">Hold Ctrl / Cmd to select multiple screens.</div>
                    </div>
                </div>

                <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 16px 0;">

                {{-- Content Type Selector --}}
                <div class="form-grid">
                    <div class="field">
                        <label for="modal_playlist_id">Choose Playlist</label>
                        <select id="modal_playlist_id" name="playlist_id">
                            <option value="">— Or choose single media below —</option>
                            @foreach ($playlists as $playlist)
                                <option value="{{ $playlist->id }}">{{ $playlist->name }} ({{ $playlist->items_count ?? $playlist->items()->count() }} items)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="modal_media_id">Or Choose Single Media File (Video / Image)</label>
                        <select id="modal_media_id" name="media_id">
                            <option value="">— Select media file —</option>
                            @foreach ($media as $file)
                                <option value="{{ $file->id }}">{{ $file->name }} ({{ strtoupper($file->type) }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Playback Priority Rule (Requirement 3 Implementation) --}}
                <div class="field" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px; margin-top: 6px;">
                    <label for="modal_playback_rule" style="color: #0f172a; font-weight: 700;">
                        Playback Sequence & Default Playlist Rule
                    </label>
                    <select id="modal_playback_rule" name="playback_rule" style="font-size: 13px;">
                        <option value="interleave_with_default" selected>
                            🔄 Play Assigned Media with Default Playlist (Continuous Cycle - Default never stops)
                        </option>
                        <option value="play_once_then_default">
                            ⚡ Play Video with Priority, Then Automatically Return to Default Playlist
                        </option>
                        <option value="override">
                            ⏹️ Override / Replace Default Playlist (Play only this content)
                        </option>
                    </select>
                    <div class="help" style="font-size: 12px; margin-top: 4px;">
                        When a default playlist is playing, assigning new video keeps the default playlist playing while interleaving the new video, or plays the video once and cleanly returns to default!
                    </div>
                </div>

                {{-- Schedule Toggle --}}
                <input type="hidden" name="timing_mode" id="modal_timing_mode" value="always">
                <input type="hidden" name="repeat" id="modal_repeat" value="daily">
                <input type="hidden" name="repeat_forever" id="modal_repeat_forever" value="1">
                <div class="field" style="margin-top: 12px;">
                    <label class="check">
                        <input type="checkbox" id="modal-enable-schedule">
                        <strong>Set Time-Based Schedule Window</strong> (Optional)
                    </label>
                    <div class="help">Leave this off to play the selected playlist now. Turn it on to play only between the start and end time. The assignment is saved in Screen Assignment history.</div>
                </div>

                <div id="modal-schedule-fields" hidden class="form-grid" style="background: #fdf6e7; border: 1px solid #fde68a; border-radius: 8px; padding: 12px 14px; margin-top: 8px;">
                    <div class="field">
                        <label for="modal_schedule_name">Schedule Name</label>
                        <input id="modal_schedule_name" name="schedule_name" placeholder="Breakfast / Lunch Promo">
                    </div>
                    <div class="field">
                        <label for="modal_start_date">Start Date</label>
                        <input id="modal_start_date" name="start_date" type="date">
                    </div>
                    <div class="field">
                        <label for="modal_end_date">End Date</label>
                        <input id="modal_end_date" name="end_date" type="date">
                    </div>
                    <div class="field">
                        <label for="modal_start_time">Start Time</label>
                        <input id="modal_start_time" name="start_time" type="time">
                    </div>
                    <div class="field">
                        <label for="modal_end_time">End Time</label>
                        <input id="modal_end_time" name="end_time" type="time">
                    </div>
                </div>
            </div>

            <div class="zt-modal-foot" style="flex-shrink: 0; padding: 14px 22px; border-top: 1px solid #e2e8f0; background: #f8fafc; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn secondary" id="modal-cancel-btn">Cancel</button>
                <button type="submit" class="btn" style="background: #059669; padding: 8px 22px;">Publish Content</button>
            </div>
        </form>
    </div>
</div>

{{-- ==================================================================== --}}
{{-- MODAL: Display Statistics Modal (Image 2 Exact Replica)             --}}
{{-- ==================================================================== --}}
<div class="zt-stats-modal-backdrop" id="display-statistics-modal" style="display: none;">
    <div class="zt-stats-dialog">
        {{-- Header --}}
        <div class="zt-stats-header">
            <h2 class="zt-stats-title">Display Statistics</h2>
            <button type="button" class="zt-stats-close-btn" id="close-stats-modal-btn" aria-label="Close">✕</button>
        </div>

        {{-- Sub-bar --}}
        <div class="zt-stats-subbar">
            <div class="zt-stats-target-wrap">
                <select id="stats-target-picker" class="zt-stats-picker-select">
                    <option value="org">Organization View</option>
                    @foreach ($screens as $s)
                        <option value="{{ $s->id }}" data-code="{{ $s->screen_code }}" data-name="{{ $s->screen_name }}">{{ $s->screen_code }} ({{ $s->screen_name ?: 'Display' }})</option>
                    @endforeach
                </select>
            </div>

            <div class="zt-stats-meta-wrap">
                {{-- Interactive Timeline Pill with Dropdown Popover --}}
                <div class="zt-stats-meta-pill-container" style="position: relative;">
                    <div class="zt-stats-meta-pill" id="stats-timeline-pill" role="button" tabindex="0" title="Click to change date range">
                        <span class="zt-stats-meta-lbl">Timeline:</span>
                        <span class="zt-stats-meta-val" id="stats-timeline-val">{{ $statisticsData['timeline_formatted'] ?? '10/9/2026 – 10/15/2026' }}</span>
                        <span class="zt-stats-meta-icon">📅</span>
                    </div>

                    {{-- Timeline Popover --}}
                    <div class="zt-stats-popover" id="stats-timeline-popover">
                        <div class="zt-stats-popover-title">Select Timeline Date Range</div>
                        <div class="zt-popover-presets">
                            <button type="button" class="zt-preset-chip" data-preset="today">Today</button>
                            <button type="button" class="zt-preset-chip active" data-preset="7days">Last 7 Days</button>
                            <button type="button" class="zt-preset-chip" data-preset="14days">Last 14 Days</button>
                            <button type="button" class="zt-preset-chip" data-preset="30days">Last 30 Days</button>
                        </div>
                        <div class="zt-popover-inputs">
                            <div class="zt-popover-field">
                                <label for="stats-start-date">Start Date</label>
                                <input type="date" id="stats-start-date" value="{{ $statisticsData['start_date'] ?? date('Y-m-d', strtotime('-6 days')) }}">
                            </div>
                            <div class="zt-popover-field">
                                <label for="stats-end-date">End Date</label>
                                <input type="date" id="stats-end-date" value="{{ $statisticsData['end_date'] ?? date('Y-m-d') }}">
                            </div>
                        </div>
                        <div class="zt-popover-actions">
                            <button type="button" class="zt-popover-cancel-btn" id="stats-timeline-cancel">Cancel</button>
                            <button type="button" class="zt-popover-apply-btn" id="stats-timeline-apply">Apply</button>
                        </div>
                    </div>
                </div>

                {{-- Interactive Working Hours Pill with Dropdown Popover --}}
                <div class="zt-stats-meta-pill-container" style="position: relative;">
                    <div class="zt-stats-meta-pill" id="stats-hours-pill" role="button" tabindex="0" title="Click to change working hours">
                        <span class="zt-stats-meta-lbl">Working Hours:</span>
                        <span class="zt-stats-meta-val" id="stats-hours-val">00:00 - 23:59</span>
                        <span class="zt-stats-meta-icon">🕒</span>
                        <span class="zt-stats-meta-icon" style="color: #6366f1;">📊</span>
                    </div>

                    {{-- Hours Popover --}}
                    <div class="zt-stats-popover" id="stats-hours-popover">
                        <div class="zt-stats-popover-title">Select Working Hours</div>
                        <div class="zt-popover-presets">
                            <button type="button" class="zt-preset-chip active" data-hours="allday">All Day (00:00 - 23:59)</button>
                            <button type="button" class="zt-preset-chip" data-hours="business">Business (09:00 - 18:00)</button>
                            <button type="button" class="zt-preset-chip" data-hours="evening">Evening (18:00 - 23:59)</button>
                        </div>
                        <div class="zt-popover-inputs">
                            <div class="zt-popover-field">
                                <label for="stats-start-time">Start Time</label>
                                <input type="time" id="stats-start-time" value="00:00">
                            </div>
                            <div class="zt-popover-field">
                                <label for="stats-end-time">End Time</label>
                                <input type="time" id="stats-end-time" value="23:59">
                            </div>
                        </div>
                        <div class="zt-popover-actions">
                            <button type="button" class="zt-popover-cancel-btn" id="stats-hours-cancel">Cancel</button>
                            <button type="button" class="zt-popover-apply-btn" id="stats-hours-apply">Apply</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Charts Card --}}
        <div class="zt-stats-card-body">
            <div class="zt-stats-charts-row">
                {{-- Left Chart: Uptime --}}
                <div class="zt-stats-chart-col">
                    <div class="zt-stats-chart-head">
                        <span class="zt-stats-chart-title" id="stats-uptime-title">Uptime [ 2026-10-07 - 2026-10-13 ]</span>
                    </div>
                    <div class="zt-chart-wrap">
                        <div class="zt-y-axis-lbl">% of Uptime</div>
                        <div class="zt-chart-inner">
                            <div class="zt-y-ticks">
                                <span>100</span>
                                <span>80</span>
                                <span>60</span>
                                <span>40</span>
                                <span>20</span>
                                <span>0</span>
                            </div>
                            <div class="zt-chart-plot-area" id="uptime-plot-area">
                                <div class="zt-grid-lines">
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                </div>
                                <div class="zt-bars-flex" id="uptime-bars-flex">
                                    {{-- Dynamically populated --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Vertical Split Divider --}}
                <div class="zt-stats-v-divider"></div>

                {{-- Right Chart: Publish Time --}}
                <div class="zt-stats-chart-col">
                    <div class="zt-stats-chart-head">
                        <span class="zt-stats-chart-title" id="stats-publish-title">Publish Time [ 2026-10-07 - 2026-10-13 ]</span>
                    </div>
                    <div class="zt-chart-wrap">
                        <div class="zt-y-axis-lbl">Secs</div>
                        <div class="zt-chart-inner">
                            <div class="zt-y-ticks">
                                <span>2500</span>
                                <span>2000</span>
                                <span>1500</span>
                                <span>1000</span>
                                <span>500</span>
                                <span>0</span>
                            </div>
                            <div class="zt-chart-plot-area" id="publish-plot-area">
                                <div class="zt-grid-lines">
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                    <div class="zt-grid-line"></div>
                                </div>
                                <div class="zt-bars-flex" id="publish-bars-flex">
                                    {{-- Dynamically populated --}}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.zt-live-sort-control {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    color: inherit;
}
.zt-live-sort-control:hover {
    text-decoration: underline;
}

/* 3-Dots Dropdown Menu */
.zt-dots-dropdown-menu {
    position: absolute;
    right: 0;
    top: calc(100% + 4px);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12), 0 2px 6px rgba(0,0,0,0.06);
    min-width: 150px;
    z-index: 100;
    padding: 6px 0;
    animation: ztFadeDown .15s ease-out;
}
@keyframes ztFadeDown {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
.zt-dots-dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 16px;
    width: 100%;
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 500;
    color: #334155;
    cursor: pointer;
    text-align: left;
    transition: background 0.12s, color 0.12s;
}
.zt-dots-dropdown-item:hover {
    background: #f1f5f9;
    color: #059669;
}

/* Display Statistics Modal */
.zt-stats-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1050;
    padding: 16px;
}
.zt-stats-dialog {
    background: #ffffff;
    border-radius: 16px;
    width: 960px;
    max-width: 96vw;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    padding: 24px 28px 28px 28px;
    display: flex;
    flex-direction: column;
    animation: ztScaleUp .18s ease-out;
}
@keyframes ztScaleUp {
    from { opacity: 0; transform: scale(0.96); }
    to { opacity: 1; transform: scale(1); }
}
.zt-stats-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.zt-stats-title {
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}
.zt-stats-close-btn {
    background: transparent;
    border: none;
    font-size: 20px;
    color: #64748b;
    cursor: pointer;
    padding: 4px;
    border-radius: 6px;
    line-height: 1;
    transition: color 0.12s, background 0.12s;
}
.zt-stats-close-btn:hover {
    color: #0f172a;
    background: #f1f5f9;
}
.zt-stats-subbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 14px;
}
.zt-stats-picker-select {
    padding: 7px 14px;
    font-size: 13.5px;
    font-weight: 500;
    color: #334155;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    outline: none;
    cursor: pointer;
    min-width: 200px;
}
.zt-stats-picker-select:focus {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
}
.zt-stats-meta-wrap {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
}
.zt-stats-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    color: #475569;
    cursor: pointer;
    user-select: none;
    transition: background 0.15s, border-color 0.15s, box-shadow 0.15s;
}
.zt-stats-meta-pill:hover {
    background: #f1f5f9;
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.12);
}
.zt-stats-meta-lbl {
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
}
.zt-stats-meta-val {
    color: #0f172a;
    font-weight: 600;
    white-space: nowrap;
}
.zt-stats-meta-icon {
    font-size: 14px;
    display: inline-flex;
    align-items: center;
}
.zt-stats-popover {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    box-shadow: 0 18px 36px -4px rgba(15, 23, 42, 0.2), 0 4px 12px rgba(0, 0, 0, 0.05);
    padding: 16px;
    z-index: 1250;
    min-width: 290px;
    display: none;
    cursor: default;
    animation: ztFadeDown .15s ease-out;
}
.zt-stats-popover.show {
    display: block;
}
.zt-stats-popover-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 12px;
}
.zt-popover-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 14px;
}
.zt-preset-chip {
    padding: 5px 10px;
    font-size: 11.5px;
    font-weight: 600;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #475569;
    border-radius: 6px;
    cursor: pointer;
    transition: all 0.12s;
}
.zt-preset-chip:hover {
    background: #ecfdf5;
    color: #059669;
    border-color: #7dd3fc;
}
.zt-preset-chip.active {
    background: #059669;
    color: #ffffff;
    border-color: #059669;
}
.zt-popover-inputs {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 16px;
}
.zt-popover-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.zt-popover-field label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin: 0;
}
.zt-popover-field input {
    padding: 7px 10px;
    font-size: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
    outline: none;
    box-sizing: border-box;
    width: 100%;
}
.zt-popover-field input:focus {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
}
.zt-popover-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}
.zt-popover-apply-btn {
    padding: 7px 16px;
    font-size: 12.5px;
    font-weight: 600;
    background: #059669;
    color: #ffffff;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.12s;
}
.zt-popover-apply-btn:hover {
    background: #047857;
}
.zt-popover-cancel-btn {
    padding: 7px 12px;
    font-size: 12.5px;
    font-weight: 600;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    cursor: pointer;
}
.zt-popover-cancel-btn:hover {
    background: #e2e8f0;
}

/* Charts Card Container */
.zt-stats-card-body {
    background: #fcfcfd;
    border: 1px solid #f1f5f9;
    border-radius: 12px;
    padding: 22px 18px 18px 18px;
}
.zt-stats-charts-row {
    display: grid;
    grid-template-columns: 1fr 1px 1fr;
    gap: 20px;
    align-items: stretch;
}
.zt-stats-v-divider {
    background: #e2e8f0;
    width: 1px;
    height: 100%;
}
.zt-stats-chart-col {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.zt-stats-chart-head {
    text-align: center;
    margin-bottom: 36px;
    position: relative;
    z-index: 5;
}
.zt-stats-chart-title {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    background: #fcfcfd;
    padding: 2px 10px;
    border-radius: 4px;
}
.zt-chart-wrap {
    display: flex;
    gap: 6px;
    align-items: stretch;
    height: 240px;
}
.zt-y-axis-lbl {
    writing-mode: vertical-rl;
    transform: rotate(180deg);
    text-align: center;
    font-size: 11px;
    color: #64748b;
    padding: 0 4px;
    letter-spacing: .02em;
}
.zt-chart-inner {
    flex: 1;
    display: flex;
    gap: 8px;
    position: relative;
    height: 100%;
}
.zt-y-ticks {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    font-size: 11px;
    color: #64748b;
    padding-bottom: 24px; /* offset for X-axis labels */
    text-align: right;
    min-width: 32px;
}
.zt-chart-plot-area {
    flex: 1;
    position: relative;
    display: flex;
    flex-direction: column;
}
.zt-grid-lines {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    pointer-events: none;
}
.zt-grid-line {
    height: 1px;
    background: #f1f5f9;
    width: 100%;
}
.zt-bars-flex {
    flex: 1;
    display: flex;
    justify-content: space-around;
    align-items: flex-end;
    padding-bottom: 24px; /* match grid lines */
    position: relative;
    z-index: 2;
}
.zt-bar-slot {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    height: 100%;
    position: relative;
    cursor: pointer;
}
.zt-stat-bar {
    width: 24px;
    background: #38bdf8;
    border-radius: 3px 3px 0 0;
    transition: height 0.3s cubic-bezier(0.4, 0, 0.2, 1), background 0.15s;
    position: relative;
}
.zt-stat-bar:hover, .zt-bar-slot:hover .zt-stat-bar {
    background: #059669;
}
.zt-bar-x-lbl {
    position: absolute;
    bottom: -22px;
    font-size: 11px;
    color: #64748b;
    white-space: nowrap;
}

/* Tooltip Popup Bubble matching Image 2 */
.zt-stat-tooltip {
    position: absolute;
    bottom: calc(100% + 8px);
    background: rgba(15, 23, 42, 0.92);
    backdrop-filter: blur(4px);
    color: #ffffff;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 11px;
    line-height: 1.35;
    white-space: nowrap;
    text-align: left;
    pointer-events: none;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.2);
    z-index: 25;
    transform: translateX(-50%);
    left: 50%;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.15s ease, visibility 0.15s ease;
}
.zt-bar-slot:hover .zt-stat-tooltip {
    opacity: 1;
    visibility: visible;
}
.zt-stat-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border-width: 5px;
    border-style: solid;
    border-color: rgba(15, 23, 42, 0.92) transparent transparent transparent;
}
.zt-tooltip-day {
    font-weight: 700;
    display: block;
    margin-bottom: 2px;
}
.zt-tooltip-val {
    display: flex;
    align-items: center;
    gap: 4px;
}
.zt-tooltip-sq {
    display: inline-block;
    width: 8px;
    height: 8px;
    background: #38bdf8;
    border-radius: 1px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Filter Drawer
    var filterBtn = document.getElementById('toggle-filter-btn');
    var filterDrawer = document.getElementById('filter-drawer');
    if (filterBtn && filterDrawer) {
        filterBtn.addEventListener('click', function () {
            filterDrawer.style.display = filterDrawer.style.display === 'none' ? 'block' : 'none';
        });
    }

    // 2. Master Table Row Selection & Right Panel Update
    var rows = document.querySelectorAll('.zt-display-tr');

    // Master-Detail State Views
    var stateEmpty = document.getElementById('panel-state-empty');
    var stateSingle = document.getElementById('panel-state-single');
    var stateMulti = document.getElementById('panel-state-multi');
    var multiTitleCount = document.getElementById('multi-title-count');
    var multiAccordionList = document.getElementById('multi-accordion-list');

    // Image 2 Replica Elements
    var panelTitle = document.getElementById('panel-title');
    var panelBtnOpenTv = document.getElementById('panel-btn-open-tv');
    var panelBtnAssign = document.getElementById('panel-btn-assign');
    var panelBtnEdit = document.getElementById('panel-btn-edit');
    var panelFormToggle = document.getElementById('panel-form-toggle');
    var panelBtnToggle = document.getElementById('panel-btn-toggle');
    var panelFormPairing = document.getElementById('panel-form-pairing');
    var panelFormDelete = document.getElementById('panel-form-delete');
    var panelTvAddressLink = document.getElementById('panel-tv-address-link');
    var panelCopyUrlBtn = document.getElementById('panel-copy-url-btn');
    var panelPairingCodeVal = document.getElementById('panel-pairing-code-val');

    var panelDlName = document.getElementById('panel-dl-name');
    var panelDlBranch = document.getElementById('panel-dl-branch');
    var panelDlLocation = document.getElementById('panel-dl-location');
    var panelDlDevice = document.getElementById('panel-dl-device');
    var panelDlOrientation = document.getElementById('panel-dl-orientation');
    var panelDlRecordStatus = document.getElementById('panel-dl-record-status');
    var panelDlConnection = document.getElementById('panel-dl-connection');
    var panelDlLastSeen = document.getElementById('panel-dl-last-seen');
    var panelDlCurrentContent = document.getElementById('panel-dl-current-content');
    var panelDlAudio = document.getElementById('panel-dl-audio');
    var panelDlPaired = document.getElementById('panel-dl-paired');
    var editSelectedBtn = document.getElementById('edit-selected-btn');
    var liveMini = document.getElementById('panel-live-mini');
    var liveMiniFrame = document.getElementById('panel-live-frame');
    var liveModal = document.getElementById('live-view-modal');
    var liveModalFrame = document.getElementById('live-view-frame');
    var liveViewTitle = document.getElementById('live-view-title');
    var liveViewSubtitle = document.getElementById('live-view-subtitle');
    var currentPreviewUrl = '';

    function previewUrl(tvUrl) {
        if (!tvUrl) return '';
        return tvUrl + (tvUrl.indexOf('?') === -1 ? '?' : '&') + 'preview=1';
    }

    function miniHasRoom() {
        var panel = document.getElementById('detail-panel');
        return !!(panel && panel.clientHeight >= 700);
    }

    function syncMiniSpace() {
        if (!liveMini) return;
        liveMini.classList.toggle('is-hidden', !miniHasRoom());
    }

    function loadMiniPreview() {
        syncMiniSpace();
        if (!liveMiniFrame) return;
        var modalOpen = liveModal && !liveModal.hidden;
        var isOnline = currentActiveRow ? (currentActiveRow.getAttribute('data-is-online') === '1') : false;
        var showMini = currentPreviewUrl && liveMini && !liveMini.classList.contains('is-hidden') && stateSingle && stateSingle.style.display !== 'none' && !modalOpen;
        var nextSrc = showMini ? currentPreviewUrl : 'about:blank';
        if (liveMiniFrame.getAttribute('src') !== nextSrc) {
            liveMiniFrame.src = nextSrc;
        }
    }

    function openLiveView() {
        if (!currentPreviewUrl || !liveModal || !liveModalFrame) return;
        var code = currentActiveRow ? (currentActiveRow.getAttribute('data-screen-code') || '') : '';
        var playing = currentActiveRow ? (currentActiveRow.getAttribute('data-current-content') || 'Now playing') : 'Now playing';
        var isOnline = currentActiveRow ? (currentActiveRow.getAttribute('data-is-online') === '1') : false;
        if (liveViewTitle) liveViewTitle.textContent = code ? ('Live View — ' + code) : 'Live View';
        if (liveViewSubtitle) liveViewSubtitle.textContent = playing + (!isOnline ? ' (Display is offline)' : '');
        if (liveMiniFrame && liveMiniFrame.getAttribute('src') !== 'about:blank') {
            liveMiniFrame.src = 'about:blank';
        }
        if (liveModalFrame.getAttribute('src') !== currentPreviewUrl) {
            liveModalFrame.src = currentPreviewUrl;
        }
        liveModal.hidden = false;
    }

    function closeLiveView() {
        if (!liveModal || liveModal.hidden) {
            loadMiniPreview();
            return;
        }
        liveModal.hidden = true;
        if (liveModalFrame) liveModalFrame.src = 'about:blank';
        loadMiniPreview();
    }

    var liveViewBtn = document.getElementById('panel-btn-live-view');
    var liveMiniOpen = document.getElementById('panel-live-mini-open');
    var liveViewClose = document.getElementById('live-view-close');
    if (liveViewBtn) liveViewBtn.addEventListener('click', openLiveView);
    if (liveMiniOpen) liveMiniOpen.addEventListener('click', openLiveView);
    if (liveViewClose) liveViewClose.addEventListener('click', closeLiveView);
    if (liveModal) {
        liveModal.addEventListener('click', function (event) {
            if (event.target === liveModal) closeLiveView();
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && liveModal && !liveModal.hidden) closeLiveView();
    });
    window.addEventListener('resize', function () {
        loadMiniPreview();
    });

    var selectAll = document.getElementById('select-all-screens');
    var checkboxes = document.querySelectorAll('.screen-checkbox');
    var currentActiveRow = null;

    if (panelCopyUrlBtn) {
        panelCopyUrlBtn.addEventListener('click', function () {
            var url = panelTvAddressLink ? (panelTvAddressLink.getAttribute('href') || panelTvAddressLink.textContent) : '';
            if (url && url !== '—') {
                navigator.clipboard.writeText(url).then(function () {
                    panelCopyUrlBtn.textContent = 'Copied!';
                    setTimeout(function () { panelCopyUrlBtn.textContent = 'Copy'; }, 2000);
                });
            }
        });
    }

    var powerEditor = new window.PowerScheduleEditor(document.getElementById('panel-power-editor'), { csrfToken: '{{ csrf_token() }}' });

    function populateSinglePanel(row, pollStartedAt) {
        if (!row) return;
        currentActiveRow = row;
        var code = row.getAttribute('data-screen-code');
        var name = row.getAttribute('data-screen-name');
        var branch = row.getAttribute('data-branch-name') || '—';
        var loc = row.getAttribute('data-location-name') || '—';
        var device = row.getAttribute('data-device') || 'Android Smart TV';
        var orientation = row.getAttribute('data-orientation') || 'Landscape';
        var pairing = row.getAttribute('data-pairing') || '';
        var recordStatus = row.getAttribute('data-record-status') || 'Active';
        var lastSeen = row.getAttribute('data-last-seen') || 'Never';
        var currentContent = row.getAttribute('data-current-content') || 'No content';
        var audio = row.getAttribute('data-audio') || 'Muted';
        var paired = row.getAttribute('data-paired') || 'Not paired';
        var isOnline = row.getAttribute('data-is-online') === '1';
        var tvUrl = row.getAttribute('data-tv-url');
        var editUrl = row.getAttribute('data-edit-url');
        var toggleUrl = row.getAttribute('data-toggle-url');
        var pairingUrl = row.getAttribute('data-pairing-url');

        if (panelTitle) panelTitle.textContent = code;
        if (panelBtnOpenTv) panelBtnOpenTv.href = tvUrl;
        if (panelBtnEdit) {
            panelBtnEdit.href = editUrl || '#';
            panelBtnEdit.onclick = function (e) {
                if (editUrl) {
                    window.location.href = editUrl;
                }
            };
        }
        if (panelFormToggle && toggleUrl) {
            panelFormToggle.action = toggleUrl;
            if (panelBtnToggle) {
                panelBtnToggle.textContent = (recordStatus === 'Active') ? 'Deactivate' : 'Activate';
            }
        }
        if (panelFormPairing && pairingUrl) {
            panelFormPairing.action = pairingUrl;
        }
        var deleteUrl = row.getAttribute('data-delete-url');
        if (panelFormDelete && deleteUrl) {
            panelFormDelete.action = deleteUrl;
        }
        if (panelBtnAssign) {
            panelBtnAssign.onclick = function () {
                openModalWithScreen(row);
            };
        }
        if (panelTvAddressLink) {
            panelTvAddressLink.href = tvUrl;
            panelTvAddressLink.textContent = tvUrl;
        }
        if (panelPairingCodeVal) {
            panelPairingCodeVal.textContent = pairing ? pairing.split('').join(' ') : '—';
        }

        if (panelDlName) panelDlName.textContent = name || code;
        if (panelDlBranch) panelDlBranch.textContent = branch;
        if (panelDlLocation) panelDlLocation.textContent = loc;
        if (panelDlDevice) panelDlDevice.textContent = device;

        var orientUrl = row.getAttribute('data-orientation-url');
        var orientText = document.getElementById('panel-dl-orient-text');
        var orientIcon = document.getElementById('panel-dl-orient-icon');
        var quickOrientSelect = document.getElementById('panel-quick-orient-select');
        var orientStatusBadge = document.getElementById('panel-orient-status-badge');

        function updateOrientDisplay(orientVal) {
            var isPort = String(orientVal).toLowerCase() === 'portrait';
            if (orientText) orientText.textContent = isPort ? 'Portrait (9:16)' : 'Landscape (16:9)';
            if (orientIcon) {
                orientIcon.innerHTML = isPort
                    ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>'
                    : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>';
            }
            if (quickOrientSelect) quickOrientSelect.value = isPort ? 'portrait' : 'landscape';
        }

        updateOrientDisplay(orientation);

        if (quickOrientSelect && orientUrl) {
            quickOrientSelect.onchange = function () {
                var newOrient = this.value;
                if (orientStatusBadge) {
                    orientStatusBadge.style.display = 'inline';
                    orientStatusBadge.textContent = 'Saving...';
                    orientStatusBadge.style.color = '#059669';
                }
                fetch(orientUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ orientation: newOrient })
                })
                .then(function (res) { return res.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        row.setAttribute('data-orientation', newOrient);
                        updateOrientDisplay(newOrient);
                        if (orientStatusBadge) {
                            orientStatusBadge.textContent = 'Saved ✓';
                            orientStatusBadge.style.color = '#16a34a';
                            setTimeout(function () { orientStatusBadge.style.display = 'none'; }, 2500);
                        }
                    }
                })
                .catch(function () {
                    if (orientStatusBadge) {
                        orientStatusBadge.textContent = 'Failed';
                        orientStatusBadge.style.color = '#dc2626';
                    }
                });
            };
        }
        // Display Power & Operating Schedule Controls
        var controlsUrl = row.getAttribute('data-controls-url');
        var volume = parseInt(row.getAttribute('data-volume') || '100', 10);
        var audioEnabled = row.getAttribute('data-audio-enabled') === '1';
        var isPoweredOn = row.getAttribute('data-is-powered-on') !== '0';
        var powerSched = row.getAttribute('data-power-sched') !== '0';
        var powerOnTime = row.getAttribute('data-power-on-time') || '06:00';
        var powerOffTime = row.getAttribute('data-power-off-time') || '23:00';

        var powerBadge = document.getElementById('panel-power-badge');
        var powerToggleBtn = document.getElementById('panel-power-toggle-btn');

        var audioMuteBtn = document.getElementById('panel-audio-mute-btn');
        var volumeSlider = document.getElementById('panel-volume-slider');
        var volumePct = document.getElementById('panel-volume-pct');
        var volumeStatusMsg = document.getElementById('panel-volume-status-msg');

        function updatePowerDisplay(poweredOn, operating) {
            if (powerBadge) {
                powerBadge.textContent = !poweredOn ? 'Manual standby' : operating === false ? 'Sleeping (schedule)' : 'Playback ON';
                powerBadge.className = 'badge ' + (poweredOn && operating !== false ? 'badge-success' : 'badge-danger');
            }
            if (powerToggleBtn) {
                powerToggleBtn.textContent = poweredOn ? 'Turn OFF' : 'Turn ON';
                powerToggleBtn.style.background = poweredOn ? '#fef2f2' : '#f0fdf4';
                powerToggleBtn.style.color = poweredOn ? '#b91c1c' : '#15803d';
                powerToggleBtn.style.borderColor = poweredOn ? '#fca5a5' : '#86efac';
            }
        }

        updatePowerDisplay(isPoweredOn, row.getAttribute('data-is-operating') !== '0');
        powerEditor.setScreen({
            id: row.getAttribute('data-screen-id'),
            controls_url: controlsUrl,
            power_schedule_enabled: powerSched,
            power_on_time: powerOnTime,
            power_off_time: powerOffTime,
            power_schedule_timezone: row.getAttribute('data-power-timezone'),
            is_powered_on: isPoweredOn,
            is_operating: row.getAttribute('data-is-operating') !== '0',
            onSaved: function (screen, savedAt) {
                row.setAttribute('data-controls-saved-at', savedAt);
                row.setAttribute('data-power-sched', screen.power_schedule_enabled ? '1' : '0');
                row.setAttribute('data-power-on-time', screen.power_on_time);
                row.setAttribute('data-power-off-time', screen.power_off_time);
                row.setAttribute('data-is-operating', screen.is_operating ? '1' : '0');
                if (currentActiveRow === row) updatePowerDisplay(screen.is_powered_on, screen.is_operating);
            }
        }, pollStartedAt);

        if (powerToggleBtn && controlsUrl) {
            powerToggleBtn.onclick = function () {
                var nextPower = !isPoweredOn;
                powerToggleBtn.disabled = true;
                powerToggleBtn.textContent = 'Updating...';
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ is_powered_on: nextPower })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    powerToggleBtn.disabled = false;
                    if (res && res.success) {
                        isPoweredOn = nextPower;
                        row.setAttribute('data-is-powered-on', nextPower ? '1' : '0');
                        row.setAttribute('data-controls-saved-at', Date.now());
                        row.setAttribute('data-is-operating', res.screen.is_operating ? '1' : '0');
                        powerEditor.updateManualPower(row.getAttribute('data-screen-id'), nextPower, res.screen.is_operating);
                        if (currentActiveRow === row) updatePowerDisplay(nextPower, res.screen.is_operating);
                    }
                })
                .catch(function () { powerToggleBtn.disabled = false; updatePowerDisplay(isPoweredOn); });
            };
        }

        function updateVolumeDisplay(vol, isAudioOn) {
            if (volumeSlider) volumeSlider.value = vol;
            if (volumePct) volumePct.textContent = vol + '%';
            if (audioMuteBtn) {
                audioMuteBtn.textContent = (!isAudioOn || vol === 0) ? '🔇' : '🔊';
                audioMuteBtn.title = (!isAudioOn || vol === 0) ? 'Click to Unmute' : 'Click to Mute';
            }
        }

        updateVolumeDisplay(volume, audioEnabled);

        if (volumeSlider && controlsUrl) {
            volumeSlider.oninput = function () {
                if (volumePct) volumePct.textContent = this.value + '%';
            };
            volumeSlider.onchange = function () {
                var newVol = parseInt(this.value, 10);
                var newAudioEnabled = newVol > 0;
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ volume: newVol, audio_enabled: newAudioEnabled })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        volume = newVol;
                        audioEnabled = newAudioEnabled;
                        row.setAttribute('data-volume', newVol);
                        row.setAttribute('data-audio-enabled', newAudioEnabled ? '1' : '0');
                        updateVolumeDisplay(newVol, newAudioEnabled);
                        if (volumeStatusMsg) {
                            volumeStatusMsg.style.display = 'inline';
                            setTimeout(function () { volumeStatusMsg.style.display = 'none'; }, 2000);
                        }
                    }
                });
            };
        }

        if (audioMuteBtn && controlsUrl) {
            audioMuteBtn.onclick = function () {
                var nextAudio = !audioEnabled;
                var sendPayload = { audio_enabled: nextAudio };
                var nextVol = volume;
                if (nextAudio && volume === 0) {
                    nextVol = 100;
                    sendPayload.volume = 100;
                }
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(sendPayload)
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        audioEnabled = nextAudio;
                        volume = nextVol;
                        row.setAttribute('data-audio-enabled', nextAudio ? '1' : '0');
                        row.setAttribute('data-volume', nextVol);
                        updateVolumeDisplay(nextVol, nextAudio);
                        if (volumeStatusMsg) {
                            volumeStatusMsg.style.display = 'inline';
                            setTimeout(function () { volumeStatusMsg.style.display = 'none'; }, 2000);
                        }
                    }
                });
            };
        }

        if (panelDlRecordStatus) {
            panelDlRecordStatus.textContent = recordStatus;
            panelDlRecordStatus.className = 'badge ' + (recordStatus === 'Active' ? 'badge-success' : 'badge-danger');
        }
        if (panelDlConnection) {
            panelDlConnection.textContent = isOnline ? 'Live' : 'Offline';
            panelDlConnection.style.background = isOnline ? '#dcfce7' : '#fee2e2';
            panelDlConnection.style.color = isOnline ? '#15803d' : '#b91c1c';
        }

        var miniBadge = document.getElementById('panel-live-mini-badge');
        var offlineOverlay = document.getElementById('panel-live-offline-overlay');
        var liveViewDot = document.querySelector('#panel-btn-live-view .zt-live-dot');

        if (miniBadge) {
            miniBadge.textContent = isOnline ? 'LIVE' : 'OFFLINE';
            miniBadge.className = isOnline ? 'zt-live-badge' : 'zt-live-badge zt-live-badge--offline';
        }
        if (offlineOverlay) {
            offlineOverlay.style.display = isOnline ? 'none' : 'flex';
        }
        if (liveViewDot) {
            liveViewDot.style.background = isOnline ? '#dc2626' : '#94a3b8';
            liveViewDot.style.boxShadow = isOnline ? '0 0 0 3px rgba(220, 38, 38, 0.15)' : 'none';
        }
        if (panelDlLastSeen) panelDlLastSeen.textContent = lastSeen;
        if (panelDlCurrentContent) panelDlCurrentContent.textContent = currentContent;
        if (panelDlAudio) panelDlAudio.textContent = audio;
        if (panelDlPaired) panelDlPaired.textContent = paired;

        currentPreviewUrl = previewUrl(tvUrl);
        if (liveModal && !liveModal.hidden) {
            openLiveView();
        } else {
            loadMiniPreview();
        }
    }

    var panelNpPill = document.getElementById('panel-np-pill');
    var panelNpPillText = document.getElementById('panel-np-pill-text');
    var panelNpScheduleLabel = document.getElementById('panel-np-schedule-label');
    var panelNpSchedule = document.getElementById('panel-np-schedule');
    var panelNpMedia = document.getElementById('panel-np-media');
    var panelBtnReplace = document.getElementById('panel-btn-replace-schedule');
    var panelBtnEditSchedule = document.getElementById('panel-btn-edit-schedule');
    var panelBtnSequence = document.getElementById('panel-btn-media-sequence');
    var sequenceModal = document.getElementById('sequence-modal');
    var sequenceTrack = document.getElementById('sequence-track');
    var sequenceEmpty = document.getElementById('sequence-empty');
    var sequenceRange = document.getElementById('sequence-range');
    var sequenceTimespan = document.getElementById('sequence-timespan');
    var sequenceDisplayName = document.getElementById('sequence-display-name');
    var sequenceDate = document.getElementById('sequence-date');
    var sequenceTime = document.getElementById('sequence-time');
    var sequenceNext = document.getElementById('sequence-next');
    var replaceModal = document.getElementById('replace-schedule-modal');
    var replaceSelect = document.getElementById('replace-schedule-select');
    var replaceCurrent = document.getElementById('replace-schedule-current');
    var replaceError = document.getElementById('replace-schedule-error');
    var replaceSubmit = document.getElementById('replace-schedule-submit');
    var lastPlayback = null;
    var playbackToken = 0;
    var sequenceOffset = 0;

    function pillClassFor(label) {
        var name = label || '';
        if (name.indexOf('POR') !== -1 || name.indexOf('AD') !== -1) return 'zt-pill-orange';
        if (name.indexOf('RESTAURANT') !== -1 || name.indexOf('NIT.') !== -1) return 'zt-pill-lime';
        if (name.indexOf('SWEET') !== -1) return 'zt-pill-teal';
        if (name === 'Unavailable' || name === 'No content' || name === '') return 'zt-pill-gray';
        return 'zt-pill-green';
    }

    function updateScheduleCell(row, scheduleName) {
        var pill = row.querySelector('.zt-pill-now-playing');
        if (!pill) return;

        var label = scheduleName || 'No schedule assigned';
        pill.className = 'zt-pill-now-playing ' + (scheduleName ? 'zt-pill-green' : 'zt-pill-gray');
        pill.title = label;
        pill.querySelector('.zt-screen-now-playing-name').textContent = label;
    }

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function stampSequenceInputs(date) {
        if (!sequenceDate || !sequenceTime) return;
        sequenceDate.value = date.getFullYear() + '-' + pad2(date.getMonth() + 1) + '-' + pad2(date.getDate());
        sequenceTime.value = pad2(date.getHours()) + ':' + pad2(date.getMinutes()) + ':' + pad2(date.getSeconds());
    }

    function applyNowPlaying(data) {
        if (!data) return;
        lastPlayback = data;
        var label = data.media_name || data.pill_label || 'No content';
        if (panelNpPillText) panelNpPillText.textContent = label;
        if (panelNpPill) panelNpPill.className = 'zt-pill-now-playing ' + pillClassFor(label);
        if (panelNpScheduleLabel) {
            panelNpScheduleLabel.textContent = data.schedule_kind === 'layout' ? 'Layout' : 'Schedule';
        }
        if (panelNpSchedule) {
            if (data.schedule_kind === 'schedule' || data.schedule_kind === 'layout') {
                panelNpSchedule.textContent = data.schedule_name || '—';
            } else if (data.schedule_kind === 'always') {
                panelNpSchedule.textContent = 'Always on';
            } else {
                panelNpSchedule.textContent = 'No schedule';
            }
        }
        if (panelNpMedia) panelNpMedia.textContent = data.media_name || 'No media';
        if (panelDlCurrentContent) panelDlCurrentContent.textContent = label;
        if (panelBtnEditSchedule) {
            if (data.edit_url) {
                panelBtnEditSchedule.href = data.edit_url;
                panelBtnEditSchedule.classList.remove('is-disabled');
                panelBtnEditSchedule.removeAttribute('aria-disabled');
            } else {
                panelBtnEditSchedule.href = '#';
                panelBtnEditSchedule.classList.add('is-disabled');
                panelBtnEditSchedule.setAttribute('aria-disabled', 'true');
            }
        }
    }

    function loadNowPlaying(row) {
        if (!row) return;
        var url = row.getAttribute('data-playback-url');
        if (!url) return;
        var token = ++playbackToken;
        var playing = row.getAttribute('data-now-playing') || 'No content';
        if (panelNpPillText) panelNpPillText.textContent = playing;
        if (panelNpPill) panelNpPill.className = 'zt-pill-now-playing ' + pillClassFor(playing);
        fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'limit=1', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (token !== playbackToken) return;
            applyNowPlaying(data);
        }).catch(function () {
            if (token !== playbackToken) return;
            if (panelNpSchedule) panelNpSchedule.textContent = 'No schedule';
            if (panelNpMedia) panelNpMedia.textContent = 'No media';
        });
    }

    function renderSequence(data) {
        if (!sequenceTrack) return;
        sequenceTrack.innerHTML = '';
        var items = (data && data.items) ? data.items : [];
        if (sequenceDisplayName && data && data.display_name) sequenceDisplayName.textContent = data.display_name;
        if (sequenceRange) {
            sequenceRange.textContent = items.length
                ? ('Showing media ' + data.from_index + ' to ' + data.to_index)
                : 'Showing media 0';
        }
        if (sequenceTimespan) sequenceTimespan.textContent = 'timespan: ' + (data && data.timespan ? data.timespan : '—');
        if (sequenceEmpty) sequenceEmpty.hidden = items.length > 0;
        if (sequenceNext) sequenceNext.hidden = items.length === 0;
        items.forEach(function (item, index) {
            var card = document.createElement('article');
            card.className = 'zt-seq-card' + (data.anchored && sequenceOffset === 0 && index === 0 ? ' is-current' : '');
            var thumb = document.createElement('div');
            thumb.className = 'zt-seq-thumb';
            var mediaEl;
            if (item.type === 'video') {
                mediaEl = document.createElement('video');
                mediaEl.muted = true;
                mediaEl.preload = 'metadata';
                mediaEl.playsInline = true;
                mediaEl.src = item.preview_url || '';
                mediaEl.addEventListener('loadeddata', function () {
                    try { if (mediaEl.currentTime < 0.1) mediaEl.currentTime = 0.1; } catch (e) {}
                });
            } else {
                mediaEl = document.createElement('img');
                mediaEl.alt = '';
                mediaEl.src = item.preview_url || '';
            }
            var time = document.createElement('span');
            time.className = 'zt-seq-time';
            time.textContent = item.starts_at || '';
            thumb.appendChild(mediaEl);
            thumb.appendChild(time);
            var body = document.createElement('div');
            body.className = 'zt-seq-body';
            var name = document.createElement('div');
            name.className = 'zt-seq-name';
            name.textContent = item.name || 'Media';
            var playlist = document.createElement('div');
            playlist.className = 'zt-seq-playlist';
            playlist.textContent = item.playlist || '';
            body.appendChild(name);
            body.appendChild(playlist);
            card.appendChild(thumb);
            card.appendChild(body);
            sequenceTrack.appendChild(card);
            if (window.AnporStudio) {
                AnporStudio.apply(thumb, mediaEl, item.studio || {}, { fitFallback: 'contain' });
            }
        });
    }

    function loadSequence(offset) {
        if (!currentActiveRow || !sequenceTrack) return;
        sequenceOffset = offset;
        var base = currentActiveRow.getAttribute('data-playback-url');
        if (!base) return;
        var clock = sequenceTime && sequenceTime.value ? sequenceTime.value : '00:00:00';
        if (clock.length === 5) clock += ':00';
        var at = (sequenceDate ? sequenceDate.value : '') + ' ' + clock;
        var url = base + (base.indexOf('?') === -1 ? '?' : '&')
            + 'at=' + encodeURIComponent(at.trim())
            + '&offset=' + encodeURIComponent(String(offset))
            + '&limit=20';
        if (sequenceEmpty) {
            sequenceEmpty.hidden = false;
            sequenceEmpty.textContent = 'Loading sequence…';
        }
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (sequenceEmpty) sequenceEmpty.textContent = 'No media is assigned to this display.';
            renderSequence(data);
        }).catch(function () {
            if (sequenceEmpty) {
                sequenceEmpty.hidden = false;
                sequenceEmpty.textContent = 'Could not load the media sequence.';
            }
        });
    }

    function openSequence() {
        if (!sequenceModal || !currentActiveRow) return;
        stampSequenceInputs(new Date());
        if (sequenceDisplayName) {
            sequenceDisplayName.textContent = currentActiveRow.getAttribute('data-screen-name')
                || currentActiveRow.getAttribute('data-screen-code')
                || 'Display';
        }
        sequenceModal.hidden = false;
        loadSequence(0);
    }

    function closeSequence() {
        if (sequenceModal) sequenceModal.hidden = true;
    }

    function openReplaceSchedule() {
        if (!replaceModal || !currentActiveRow) return;
        if (replaceError) replaceError.hidden = true;
        if (replaceSelect) {
            replaceSelect.value = lastPlayback && lastPlayback.schedule_id ? String(lastPlayback.schedule_id) : '';
        }
        if (replaceCurrent) {
            var code = currentActiveRow.getAttribute('data-screen-code') || 'this display';
            var currentName = lastPlayback && lastPlayback.schedule_name ? lastPlayback.schedule_name : 'no schedule';
            replaceCurrent.textContent = code + ' is running ' + currentName + '. Pick the schedule that should replace it.';
        }
        replaceModal.hidden = false;
    }

    function closeReplaceSchedule() {
        if (replaceModal) replaceModal.hidden = true;
    }

    if (panelBtnSequence) panelBtnSequence.addEventListener('click', openSequence);
    if (panelBtnReplace) panelBtnReplace.addEventListener('click', openReplaceSchedule);
    if (panelBtnEditSchedule) {
        panelBtnEditSchedule.addEventListener('click', function (event) {
            if (panelBtnEditSchedule.classList.contains('is-disabled')) event.preventDefault();
        });
    }
    var sequenceClose = document.getElementById('sequence-close');
    var sequenceView = document.getElementById('sequence-view');
    if (sequenceClose) sequenceClose.addEventListener('click', closeSequence);
    if (sequenceView) sequenceView.addEventListener('click', function () { loadSequence(0); });
    if (sequenceNext) sequenceNext.addEventListener('click', function () { loadSequence(sequenceOffset + 20); });
    if (sequenceModal) {
        sequenceModal.addEventListener('click', function (event) {
            if (event.target === sequenceModal) closeSequence();
        });
    }
    var replaceClose = document.getElementById('replace-schedule-close');
    var replaceCancel = document.getElementById('replace-schedule-cancel');
    if (replaceClose) replaceClose.addEventListener('click', closeReplaceSchedule);
    if (replaceCancel) replaceCancel.addEventListener('click', closeReplaceSchedule);
    if (replaceModal) {
        replaceModal.addEventListener('click', function (event) {
            if (event.target === replaceModal) closeReplaceSchedule();
        });
    }
    if (replaceSubmit) {
        replaceSubmit.addEventListener('click', function () {
            if (!currentActiveRow || !replaceSelect || !replaceSelect.value) {
                if (replaceError) {
                    replaceError.hidden = false;
                    replaceError.textContent = 'Select a schedule first.';
                }
                return;
            }
            var url = currentActiveRow.getAttribute('data-replace-url');
            replaceSubmit.disabled = true;
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ schedule_id: Number(replaceSelect.value) })
            }).then(function (res) {
                return res.json().then(function (data) {
                    return { ok: res.ok, data: data };
                });
            }).then(function (result) {
                replaceSubmit.disabled = false;
                if (!result.ok || !result.data || !result.data.success) {
                    if (replaceError) {
                        replaceError.hidden = false;
                        replaceError.textContent = (result.data && (result.data.message || (result.data.errors && result.data.errors.schedule_id && result.data.errors.schedule_id[0]))) || 'Could not replace the schedule.';
                    }
                    return;
                }
                applyNowPlaying(result.data.playback);
                closeReplaceSchedule();
                if (sequenceModal && !sequenceModal.hidden) loadSequence(0);
            }).catch(function () {
                replaceSubmit.disabled = false;
                if (replaceError) {
                    replaceError.hidden = false;
                    replaceError.textContent = 'Could not replace the schedule.';
                }
            });
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        if (sequenceModal && !sequenceModal.hidden) closeSequence();
        if (replaceModal && !replaceModal.hidden) closeReplaceSchedule();
    });

    function buildMultiAccordion(checkedBoxes) {
        if (!multiAccordionList) return;
        multiAccordionList.innerHTML = '';
        checkedBoxes.forEach(function (cb, idx) {
            var row = cb.closest('.zt-display-tr');
            var id = row.getAttribute('data-screen-id');
            var code = row.getAttribute('data-screen-code');
            var name = row.getAttribute('data-screen-name');
            var nowPlaying = row.getAttribute('data-now-playing');
            var pillClass = row.getAttribute('data-now-playing-pill');
            var orientation = row.getAttribute('data-orientation') || 'landscape';
            var tvUrl = row.getAttribute('data-tv-url');
            var pairing = row.getAttribute('data-pairing');
            var device = row.getAttribute('data-device') || 'Android Smart TV';
            var branch = row.getAttribute('data-branch-name');
            var loc = row.getAttribute('data-location-name');
            var liveStatus = row.getAttribute('data-live-status');

            var shortNow = nowPlaying.length > 14 ? (nowPlaying.substring(0, 13) + '..') : nowPlaying;
            var displayName = (name && name.trim() !== '' && name !== '—') ? name : code;

            var item = document.createElement('div');
            item.className = 'zt-multi-accordion-item';
            item.setAttribute('data-screen-id', id);
            item.innerHTML = `
                <div class="zt-multi-accordion-head" data-acc-id="${id}">
                    <div class="zt-multi-accordion-left">
                        <span class="zt-multi-accordion-name">${displayName}</span>
                    </div>
                    <div class="zt-multi-accordion-right">
                        <span class="zt-pill ${pillClass}" style="font-size: 11px; padding: 2px 7px;">${shortNow}</span>
                        <span class="zt-multi-chevron">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="transition: transform .2s ease; display: block;"><polyline points="6 9 12 15 18 9"/></svg>
                        </span>
                    </div>
                </div>
                <div class="zt-multi-accordion-body" id="acc-body-${id}" style="display: none;">
                    <div class="zt-inspector-tabs" style="margin-bottom: 12px;">
                        <button class="zt-tab-btn active" type="button" data-subtab="quick-${id}">QUICK SETTINGS</button>
                        <button class="zt-tab-btn" type="button" data-subtab="field-${id}">FIELD SETTINGS</button>
                        <button class="zt-tab-btn" type="button" data-subtab="device-${id}">DEVICE INFO</button>
                        <button class="zt-tab-btn" type="button" data-subtab="location-${id}">LOCATION</button>
                        <button class="zt-tab-btn" type="button" data-subtab="other-${id}">OTHER SETTINGS</button>
                    </div>

                    <div id="subtab-quick-${id}" class="acc-subtab-pane">
                        <div class="zt-control-group">
                            <label>Orientation</label>
                            <select style="font-size: 13px;">
                                <option value="landscape" ${orientation === 'portrait' ? '' : 'selected'}>Landscape</option>
                                <option value="portrait" ${orientation === 'portrait' ? 'selected' : ''}>Portrait</option>
                            </select>
                        </div>
                        <div class="zt-control-group" style="margin-top: 6px;">
                            <div class="zt-power-actions">
                                <a href="${tvUrl}" target="_blank" rel="noopener" class="btn secondary small">Open TV Page ↗</a>
                            </div>
                        </div>
                    </div>

                    <div id="subtab-field-${id}" class="acc-subtab-pane" style="display: none;">
                        <div class="zt-control-group">
                            <label>Display Alias</label>
                            <input type="text" value="${name}">
                        </div>
                    </div>

                    <div id="subtab-device-${id}" class="acc-subtab-pane" style="display: none; font-size: 12px; display: grid; gap: 6px;">
                        <div><span style="color:#94a3b8;">Pairing:</span> <strong class="mono" style="color: #059669;">${pairing}</strong></div>
                        <div><span style="color:#94a3b8;">Device:</span> <strong>${device}</strong></div>
                    </div>

                    <div id="subtab-location-${id}" class="acc-subtab-pane" style="display: none; font-size: 12px; display: grid; gap: 6px;">
                        <div><span style="color:#94a3b8;">Branch:</span> <strong>${branch}</strong></div>
                        <div><span style="color:#94a3b8;">Location:</span> <strong>${loc}</strong></div>
                    </div>

                    <div id="subtab-other-${id}" class="acc-subtab-pane" style="display: none; font-size: 12px; display: grid; gap: 6px;">
                        <div><span style="color:#94a3b8;">Status:</span> <strong>${liveStatus}</strong></div>
                    </div>
                </div>
            `;

            var head = item.querySelector('.zt-multi-accordion-head');
            var body = item.querySelector('.zt-multi-accordion-body');
            var chevronSvg = item.querySelector('.zt-multi-chevron svg');

            head.addEventListener('click', function () {
                var isOpen = (body.style.display !== 'none');
                if (isOpen) {
                    body.style.display = 'none';
                    head.classList.remove('active');
                    if (chevronSvg) chevronSvg.style.transform = 'rotate(0deg)';
                } else {
                    body.style.display = 'block';
                    head.classList.add('active');
                    if (chevronSvg) chevronSvg.style.transform = 'rotate(180deg)';
                }
            });

            item.querySelectorAll('[data-subtab]').forEach(function (tabBtn) {
                tabBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var targetSub = tabBtn.getAttribute('data-subtab');
                    item.querySelectorAll('[data-subtab]').forEach(function (b) { b.classList.remove('active'); });
                    tabBtn.classList.add('active');
                    item.querySelectorAll('.acc-subtab-pane').forEach(function (p) { p.style.display = 'none'; });
                    var targetPane = item.querySelector('#subtab-' + targetSub);
                    if (targetPane) targetPane.style.display = (targetSub.startsWith('device') || targetSub.startsWith('location') || targetSub.startsWith('other')) ? 'grid' : 'block';
                });
            });

            multiAccordionList.appendChild(item);
        });
    }

    function updateSelectionView() {
        var checkedBoxes = Array.from(document.querySelectorAll('.screen-checkbox:checked'));
        var count = checkedBoxes.length;

        // Select all header state
        if (selectAll) {
            selectAll.checked = (count === checkboxes.length && count > 0);
            selectAll.indeterminate = (count > 0 && count < checkboxes.length);
        }

        // Active row styling
        rows.forEach(function (r) {
            var cb = r.querySelector('.screen-checkbox');
            if (cb && cb.checked) {
                r.classList.add('active-row');
            } else {
                r.classList.remove('active-row');
            }
        });

        // Edit is only for a single display. Multi-select keeps Delete.
        if (editSelectedBtn) {
            if (count === 1) {
                editSelectedBtn.style.display = 'inline-flex';
                editSelectedBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Edit';
            } else {
                editSelectedBtn.style.display = 'none';
            }
        }

        // Delete button in top action bar
        var deleteSelectedBtn = document.getElementById('delete-selected-btn');
        if (deleteSelectedBtn) {
            if (count > 0) {
                deleteSelectedBtn.style.display = 'inline-flex';
                deleteSelectedBtn.innerHTML = count > 1
                    ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg> Delete (' + count + ')'
                    : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg> Delete';
            } else {
                deleteSelectedBtn.style.display = 'none';
            }
        }

        // 3 States
        if (count === 0) {
            if (stateEmpty) stateEmpty.style.display = 'flex';
            if (stateSingle) stateSingle.style.display = 'none';
            if (stateMulti) stateMulti.style.display = 'none';
            currentPreviewUrl = '';
            closeLiveView();
        } else if (count === 1) {
            if (stateEmpty) stateEmpty.style.display = 'none';
            if (stateSingle) stateSingle.style.display = 'flex';
            if (stateMulti) stateMulti.style.display = 'none';
            var row = checkedBoxes[0].closest('.zt-display-tr');
            populateSinglePanel(row);
            loadNowPlaying(row);
        } else {
            if (stateEmpty) stateEmpty.style.display = 'none';
            if (stateSingle) stateSingle.style.display = 'none';
            if (stateMulti) stateMulti.style.display = 'flex';
            if (multiTitleCount) multiTitleCount.textContent = count + ' Displays Selected';
            buildMultiAccordion(checkedBoxes);
            currentPreviewUrl = '';
            closeLiveView();
        }
    }

    // Row click selection
    rows.forEach(function (row) {
        row.addEventListener('click', function (e) {
            if (e.target.matches('input[type="checkbox"]')) return;
            var cb = row.querySelector('.screen-checkbox');
            if (cb) {
                var wasChecked = cb.checked;
                checkboxes.forEach(function (c) { c.checked = false; });
                cb.checked = !wasChecked;
                updateSelectionView();
            }
        });
    });

    checkboxes.forEach(function (cb) {
        cb.addEventListener('change', updateSelectionView);
    });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(function (cb) { cb.checked = selectAll.checked; });
            updateSelectionView();
        });
    }

    // Tab Switching in Single Inspector
    var tabBtns = document.querySelectorAll('.zt-inspector-tabs .zt-tab-btn');
    var tabPanes = document.querySelectorAll('#panel-state-single .zt-tab-pane');
    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            tabBtns.forEach(function (b) { b.classList.remove('active'); });
            tabPanes.forEach(function (p) { p.classList.remove('active'); });
            btn.classList.add('active');
            var targetId = btn.getAttribute('data-tab');
            var pane = document.getElementById(targetId);
            if (pane) pane.classList.add('active');
        });
    });

    // Initialize initial state (0 selected by default)
    updateSelectionView();

    // 5. Modal Dialog Management
    var modal = document.getElementById('publish-modal');
    var openPublishBtn = document.getElementById('open-publish-modal-btn');
    var closeModalBtn = document.getElementById('close-modal-btn');
    var modalCancelBtn = document.getElementById('modal-cancel-btn');

    function openModalWithScreen(row) {
        if (!modal) return;
        modal.hidden = false;
        if (row) {
            var zoneId = row.getAttribute('data-zone-id');
            var branchId = row.getAttribute('data-branch-id');
            var screenId = row.getAttribute('data-screen-id');

            var zoneSelect = document.getElementById('modal_zone_id');
            var branchSelect = document.getElementById('modal_branch_id');
            var screenSelect = document.getElementById('modal_screen_id');

            if (zoneSelect && zoneId) {
                zoneSelect.value = zoneId;
                loadBranchesForZone(zoneId, function () {
                    if (branchSelect && branchId) {
                        branchSelect.value = branchId;
                        loadScreensForBranch(branchId, function () {
                            if (screenSelect && screenId) {
                                screenSelect.value = screenId;
                            }
                        });
                    }
                });
            } else if (branchSelect && branchId) {
                branchSelect.value = branchId;
                loadScreensForBranch(branchId, function () {
                    if (screenSelect && screenId) {
                        screenSelect.value = screenId;
                    }
                });
            }
        }
    }

    if (openPublishBtn) openPublishBtn.addEventListener('click', function () { openModalWithScreen(currentActiveRow); });
    if (closeModalBtn) closeModalBtn.addEventListener('click', function () { modal.hidden = true; });
    if (modalCancelBtn) modalCancelBtn.addEventListener('click', function () { modal.hidden = true; });

    if (editSelectedBtn) {
        editSelectedBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.screen-checkbox:checked');
            if (checked.length === 1) {
                var row = checked[0].closest('.zt-display-tr');
                openModalWithScreen(row);
            } else if (checked.length > 1) {
                var scopeRadio = document.querySelector('input[name="scope"][value="screens"]');
                if (scopeRadio) {
                    scopeRadio.checked = true;
                    scopeRadio.dispatchEvent(new Event('change'));
                }
                modal.hidden = false;
            }
        });
    }

    var topDeleteBtn = document.getElementById('delete-selected-btn');
    if (topDeleteBtn) {
        topDeleteBtn.addEventListener('click', function () {
            var checked = document.querySelectorAll('.screen-checkbox:checked');
            if (checked.length === 0) return;

            var ids = [];
            var codes = [];
            checked.forEach(function (cb) {
                var row = cb.closest('.zt-display-tr');
                var id = cb.value || (row && row.getAttribute('data-screen-id'));
                if (!id) return;
                ids.push(id);
                codes.push((row && row.getAttribute('data-screen-code')) || 'this display');
            });
            if (ids.length === 0) return;

            var confirmMsg = ids.length === 1
                ? 'Are you sure you want to delete display ' + codes[0] + '? This action cannot be undone.'
                : 'Are you sure you want to delete ' + ids.length + ' displays (' + codes.join(', ') + ')? This action cannot be undone.';
            if (!confirm(confirmMsg)) return;

            var form = document.createElement('form');
            form.method = 'POST';
            form.action = @json(route('screens.bulk-destroy'));

            var token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = @json(csrf_token());
            form.appendChild(token);

            ids.forEach(function (id) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        });
    }

    // Quick buttons inside Inspector
    var panelBtnEdit = document.getElementById('panel-btn-edit');
    var panelEditAssignBtn = document.getElementById('panel-edit-assign-btn');
    var panelSwapAssignBtn = document.getElementById('panel-swap-assign-btn');
    var panelSchedAssignBtn = document.getElementById('panel-sched-assign-btn');

    if (panelBtnEdit) {
        panelBtnEdit.addEventListener('click', function (e) {
            e.preventDefault();
            if (currentActiveRow) {
                var editUrl = currentActiveRow.getAttribute('data-edit-url');
                if (editUrl) {
                    window.location.href = editUrl;
                    return;
                }
            }
        });
    }
    if (panelEditAssignBtn) panelEditAssignBtn.addEventListener('click', function () { openModalWithScreen(currentActiveRow); });
    if (panelSwapAssignBtn) panelSwapAssignBtn.addEventListener('click', function () { openModalWithScreen(currentActiveRow); });
    if (panelSchedAssignBtn) {
        panelSchedAssignBtn.addEventListener('click', function () {
            var schedBox = document.getElementById('modal-enable-schedule');
            if (schedBox) {
                schedBox.checked = true;
                schedBox.dispatchEvent(new Event('change'));
            }
            openModalWithScreen(currentActiveRow);
        });
    }

    // 6. Modal Schedule Toggle
    var schedBox = document.getElementById('modal-enable-schedule');
    var schedFields = document.getElementById('modal-schedule-fields');
    function syncPublishTiming() {
        var enabled = schedBox && schedBox.checked;
        var mode = document.getElementById('modal_timing_mode');
        var forever = document.getElementById('modal_repeat_forever');
        var endDate = document.getElementById('modal_end_date');
        if (schedFields) {
            schedFields.hidden = !enabled;
            schedFields.querySelectorAll('input').forEach(function (input) {
                input.disabled = !enabled;
            });
        }
        if (mode) mode.value = enabled ? 'scheduled' : 'always';
        if (forever) {
            forever.value = (enabled && endDate && endDate.value) ? '0' : '1';
        }
    }

    if (schedBox && schedFields) {
        schedBox.addEventListener('change', syncPublishTiming);
        var endDateInput = document.getElementById('modal_end_date');
        if (endDateInput) endDateInput.addEventListener('change', syncPublishTiming);
        var publishForm = document.getElementById('publish-form');
        if (publishForm) publishForm.addEventListener('submit', syncPublishTiming);
        syncPublishTiming();
    }

    // 7. Modal Dynamic Zone / Branch / Screen Loaders
    var modalZone = document.getElementById('modal_zone_id');
    var modalBranch = document.getElementById('modal_branch_id');
    var modalScreen = document.getElementById('modal_screen_id');
    var modalScreens = document.getElementById('modal_screen_ids');

    function fillSelect(select, rows, defaultLabel, valueKey, textFn) {
        if (!select) return;
        select.innerHTML = '<option value="">' + defaultLabel + '</option>';
        rows.forEach(function (r) {
            var opt = document.createElement('option');
            opt.value = r[valueKey || 'id'];
            opt.textContent = textFn ? textFn(r) : (r.name || r.title);
            select.appendChild(opt);
        });
    }

    function loadBranchesForZone(zoneId, cb) {
        if (!modalBranch) return;
        if (!zoneId) {
            fillSelect(modalBranch, [], 'Select a zone first');
            fillSelect(modalScreen, [], 'Select a branch first');
            if (cb) cb([]);
            return;
        }
        var url = (modalZone ? modalZone.getAttribute('data-branches-url') : '{{ route("options.branches") }}') + '?zone_id=' + encodeURIComponent(zoneId);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (rows) {
            fillSelect(modalBranch, rows, 'Select a branch', 'id', function (r) {
                return r.branch_name + ' (' + r.branch_code + ')';
            });
            if (cb) cb(rows);
        }).catch(function () { if (cb) cb([]); });
    }

    function loadScreensForBranch(branchId, cb) {
        if (!modalScreen) return;
        if (!branchId) {
            fillSelect(modalScreen, [], 'Select a branch first');
            if (modalScreens) modalScreens.innerHTML = '';
            if (cb) cb([]);
            return;
        }
        var url = (modalBranch ? modalBranch.getAttribute('data-screens-url') : '{{ route("options.screens") }}') + '?branch_id=' + encodeURIComponent(branchId);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) { return res.json(); }).then(function (rows) {
            fillSelect(modalScreen, rows, 'Select a display / screen', 'id', function (r) {
                return r.screen_code + ' — ' + r.screen_name;
            });
            if (modalScreens) {
                modalScreens.innerHTML = '';
                rows.forEach(function (r) {
                    var opt = document.createElement('option');
                    opt.value = r.id;
                    opt.textContent = r.screen_code + ' — ' + r.screen_name;
                    modalScreens.appendChild(opt);
                });
            }
            if (cb) cb(rows);
        }).catch(function () { if (cb) cb([]); });
    }

    if (modalZone) {
        modalZone.addEventListener('change', function () {
            loadBranchesForZone(modalZone.value);
            fillSelect(modalScreen, [], 'Select a branch first');
        });
    }

    if (modalBranch) {
        modalBranch.addEventListener('change', function () {
            loadScreensForBranch(modalBranch.value);
        });
    }

    // Modal Scope Radios
    document.querySelectorAll('[data-scope-radio]').forEach(function (r) {
        r.addEventListener('change', function () {
            var scope = document.querySelector('[data-scope-radio]:checked').value;
            var branchField = document.getElementById('modal-field-branch');
            var scField = document.getElementById('modal-field-screen');
            var scsField = document.getElementById('modal-field-screens');
            var branchStar = document.getElementById('branch-star');

            if (branchField) {
                branchField.hidden = (scope === 'zone');
            }
            if (branchStar) {
                branchStar.style.display = (scope === 'zone') ? 'none' : 'inline';
            }
            if (scField) scField.hidden = (scope !== 'screen');
            if (scsField) scsField.hidden = (scope !== 'screens');
        });
    });

    // 8. Live Real-time Status Polling
    var statusRows = new Map(Array.from(rows, function (row) {
        return [row.dataset.screenId, row];
    }));
    var statusUrl = new URL('{{ route("screens.status-feed", [], false) }}', window.location.href);
    statusRows.forEach(function (_, id) { statusUrl.searchParams.append('ids[]', id); });
    var statusTimer;
    var statusRequest;

    function scheduleScreenStatus(delay) {
        clearTimeout(statusTimer);
        if (!document.hidden && statusRows.size && !statusRequest) {
            statusTimer = setTimeout(pollScreenStatus, delay);
        }
    }

    function pollScreenStatus() {
        if (document.hidden || statusRequest) return;

        var pollStartedAt = Date.now();
        var retryDelay = 3500;
        statusRequest = new AbortController();
        var timeout = setTimeout(function () { statusRequest.abort(); }, 10000);

        fetch(statusUrl, {
            headers: { Accept: 'application/json' },
            signal: statusRequest.signal
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Display status request failed');
            return res.json();
        })
        .then(function (data) {
            if (!Array.isArray(data)) throw new Error('Invalid display status response');
            data.forEach(function (screen) {
                var row = statusRows.get(String(screen.id));
                if (!row) return;
                var previousPlaying = row.getAttribute('data-now-playing');

                row.setAttribute('data-is-online', screen.is_online ? '1' : '0');
                row.setAttribute('data-is-published', screen.is_published ? '1' : '0');
                row.setAttribute('data-now-playing', screen.now_playing);
                row.setAttribute('data-live-status', screen.seen_text);
                row.setAttribute('data-last-seen', screen.last_seen_formatted);
                row.setAttribute('data-paired', screen.paired_formatted);
                row.setAttribute('data-pairing', screen.pairing_code);
                row.setAttribute('data-current-content', screen.now_playing);
                row.setAttribute('data-audio', screen.audio);
                row.setAttribute('data-audio-enabled', screen.audio_enabled ? '1' : '0');
                row.setAttribute('data-volume', screen.volume);
                if (pollStartedAt >= Number(row.getAttribute('data-controls-saved-at') || 0)) {
                    row.setAttribute('data-is-powered-on', screen.is_powered_on ? '1' : '0');
                    row.setAttribute('data-power-sched', screen.power_schedule_enabled ? '1' : '0');
                    row.setAttribute('data-power-on-time', screen.power_on_time || '06:00');
                    row.setAttribute('data-power-off-time', screen.power_off_time || '23:00');
                    row.setAttribute('data-is-operating', screen.is_operating ? '1' : '0');
                    row.setAttribute('data-power-timezone', screen.power_schedule_timezone || '');
                }
                row.setAttribute('data-record-status', screen.status === 'active' ? 'Active' : 'Inactive');

                if (currentActiveRow === row && stateSingle && stateSingle.style.display !== 'none') {
                    var curVolSlider = document.getElementById('panel-volume-slider');
                    if (curVolSlider && document.activeElement !== curVolSlider) {
                        var curVol = parseInt(screen.volume, 10) || 0;
                        if (curVolSlider) curVolSlider.value = curVol;
                        var curVolPct = document.getElementById('panel-volume-pct');
                        if (curVolPct) curVolPct.textContent = curVol + '%';
                        var curMuteBtn = document.getElementById('panel-audio-mute-btn');
                        if (curMuteBtn) {
                            curMuteBtn.textContent = (!screen.audio_enabled || curVol === 0) ? '🔇' : '🔊';
                            curMuteBtn.title = (!screen.audio_enabled || curVol === 0) ? 'Click to Unmute' : 'Click to Mute';
                        }
                    }
                }

                updateScheduleCell(row, screen.schedule_name);

                // Update table PUBLISH STATUS cell
                var pubCell = row.cells[3];
                if (pubCell) {
                    if (screen.is_published) {
                        pubCell.innerHTML = '<span class="zt-status-published"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg> Published</span>';
                    } else {
                        pubCell.innerHTML = '<span class="zt-status-not-published"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg> Not Published</span>';
                    }
                }

                // Update table LIVE STATUS cell
                var liveCell = row.cells[4];
                if (liveCell) {
                    if (screen.is_online) {
                        liveCell.innerHTML = '<span class="zt-status-live-pill"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg> Live</span>';
                    } else {
                        liveCell.innerHTML = '<span class="zt-status-offline-pill" title="Last seen: ' + (screen.seen_ago || 'Never') + '"><span class="zt-red-dot"></span> Offline ' + (screen.seen_ago || '') + '</span>';
                    }
                }

                // If currently open in single panel inspector, live update it
                if (currentActiveRow && currentActiveRow.getAttribute('data-screen-id') == screen.id) {
                    populateSinglePanel(row, pollStartedAt);
                    if (previousPlaying !== screen.now_playing) {
                        loadNowPlaying(row);
                    }
                }
            });
        })
        .catch(function () { retryDelay = 15000; })
        .finally(function () {
            clearTimeout(timeout);
            statusRequest = null;
            scheduleScreenStatus(retryDelay);
        });
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden && statusRequest) statusRequest.abort();
        scheduleScreenStatus(0);
    });


    // Real-time dynamic media update from live view / TV player
    window.addEventListener('message', function (event) {
        if (!event.data || event.data.type !== 'ANPOR_MEDIA_CHANGE') return;
        var screenCode = event.data.screenCode;
        var mediaName = event.data.mediaName;
        if (!screenCode || !mediaName) return;

        var row = document.querySelector('.zt-display-tr[data-screen-code="' + screenCode + '"]');
        if (row) {
            row.setAttribute('data-now-playing', mediaName);
            row.setAttribute('data-current-content', mediaName);
        }
        if (currentActiveRow && currentActiveRow.getAttribute('data-screen-code') === screenCode) {
            if (panelNpPillText) panelNpPillText.textContent = mediaName;
            if (panelNpMedia) panelNpMedia.textContent = mediaName;
            if (panelDlCurrentContent) panelDlCurrentContent.textContent = mediaName;
        }
        if (liveModal && !liveModal.hidden && currentActiveRow && currentActiveRow.getAttribute('data-screen-code') === screenCode) {
            var isOnline = currentActiveRow.getAttribute('data-is-online') === '1';
            if (liveViewSubtitle) liveViewSubtitle.textContent = mediaName + (!isOnline ? ' (Display is offline)' : '');
        }
    });

    // ------------------------------------------------------------------------
    // 6. Three-Dots Menu (Export & Display Statistics)
    // ------------------------------------------------------------------------
    var dotsBtn = document.getElementById('screens-dots-btn');
    var dotsMenu = document.getElementById('screens-dots-menu');
    var exportBtn = document.getElementById('export-screens-btn');
    var statsBtn = document.getElementById('open-statistics-modal-btn');
    var statsModal = document.getElementById('display-statistics-modal');
    var closeStatsBtn = document.getElementById('close-stats-modal-btn');
    var statsTargetPicker = document.getElementById('stats-target-picker');

    if (dotsBtn && dotsMenu) {
        dotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = dotsMenu.style.display !== 'none';
            dotsMenu.style.display = isOpen ? 'none' : 'block';
        });

        document.addEventListener('click', function (e) {
            if (!dotsMenu.contains(e.target) && e.target !== dotsBtn) {
                dotsMenu.style.display = 'none';
            }
        });
    }

    // CSV Export of Screens Table
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            if (dotsMenu) dotsMenu.style.display = 'none';
            var headers = ['Screen Code', 'Display Name', 'Branch', 'Zone', 'Location', 'Device', 'Live Status', 'Now Playing', 'Last Seen'];
            var csvRows = [headers.join(',')];

            rows.forEach(function (row) {
                var code = '"' + (row.getAttribute('data-screen-code') || '').replace(/"/g, '""') + '"';
                var name = '"' + (row.getAttribute('data-screen-name') || '').replace(/"/g, '""') + '"';
                var branch = '"' + (row.getAttribute('data-branch-name') || '').replace(/"/g, '""') + '"';
                var zone = '"' + (row.getAttribute('data-zone-name') || '').replace(/"/g, '""') + '"';
                var loc = '"' + (row.getAttribute('data-location-name') || '').replace(/"/g, '""') + '"';
                var device = '"' + (row.getAttribute('data-device') || '').replace(/"/g, '""') + '"';
                var live = '"' + (row.getAttribute('data-live-status') || '').replace(/"/g, '""') + '"';
                var now = '"' + (row.getAttribute('data-now-playing') || '').replace(/"/g, '""') + '"';
                var lastSeen = '"' + (row.getAttribute('data-last-seen') || '').replace(/"/g, '""') + '"';

                csvRows.push([code, name, branch, zone, loc, device, live, now, lastSeen].join(','));
            });

            var blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'displays_export_2026-10-14.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });
    }

    // ------------------------------------------------------------------------
    // Display Statistics Modal with Dynamic Date Range & Working Hours
    // ------------------------------------------------------------------------
    var STATS_DB = @json($statisticsData ?? []);
    var timelinePill = document.getElementById('stats-timeline-pill');
    var hoursPill = document.getElementById('stats-hours-pill');
    var timelinePopover = document.getElementById('stats-timeline-popover');
    var hoursPopover = document.getElementById('stats-hours-popover');

    var statsStartDateInput = document.getElementById('stats-start-date');
    var statsEndDateInput = document.getElementById('stats-end-date');
    var statsStartTimeInput = document.getElementById('stats-start-time');
    var statsEndTimeInput = document.getElementById('stats-end-time');

    var statsTimelineApplyBtn = document.getElementById('stats-timeline-apply');
    var statsTimelineCancelBtn = document.getElementById('stats-timeline-cancel');
    var statsHoursApplyBtn = document.getElementById('stats-hours-apply');
    var statsHoursCancelBtn = document.getElementById('stats-hours-cancel');

    function formatYmd(dateObj) {
        var y = dateObj.getFullYear();
        var m = String(dateObj.getMonth() + 1).padStart(2, '0');
        var d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    // Toggle popovers
    if (timelinePill && timelinePopover) {
        timelinePill.addEventListener('click', function (e) {
            e.stopPropagation();
            if (hoursPopover) hoursPopover.classList.remove('show');
            timelinePopover.classList.toggle('show');
        });
        timelinePopover.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    if (hoursPill && hoursPopover) {
        hoursPill.addEventListener('click', function (e) {
            e.stopPropagation();
            if (timelinePopover) timelinePopover.classList.remove('show');
            hoursPopover.classList.toggle('show');
        });
        hoursPopover.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    if (statsTimelineCancelBtn && timelinePopover) {
        statsTimelineCancelBtn.addEventListener('click', function () {
            timelinePopover.classList.remove('show');
        });
    }

    if (statsHoursCancelBtn && hoursPopover) {
        statsHoursCancelBtn.addEventListener('click', function () {
            hoursPopover.classList.remove('show');
        });
    }

    document.addEventListener('click', function () {
        if (timelinePopover) timelinePopover.classList.remove('show');
        if (hoursPopover) hoursPopover.classList.remove('show');
    });

    // Timeline Presets
    if (timelinePopover) {
        timelinePopover.querySelectorAll('.zt-preset-chip').forEach(function (btn) {
            btn.addEventListener('click', function () {
                timelinePopover.querySelectorAll('.zt-preset-chip').forEach(function (c) { c.classList.remove('active'); });
                btn.classList.add('active');
                var preset = btn.getAttribute('data-preset');
                var today = new Date();
                var start = new Date();

                if (preset === 'today') {
                    // Start = Today
                } else if (preset === '7days') {
                    start.setDate(today.getDate() - 6);
                } else if (preset === '14days') {
                    start.setDate(today.getDate() - 13);
                } else if (preset === '30days') {
                    start.setDate(today.getDate() - 29);
                }

                if (statsStartDateInput) statsStartDateInput.value = formatYmd(start);
                if (statsEndDateInput) statsEndDateInput.value = formatYmd(today);
            });
        });
    }

    // Hours Presets
    if (hoursPopover) {
        hoursPopover.querySelectorAll('.zt-preset-chip').forEach(function (btn) {
            btn.addEventListener('click', function () {
                hoursPopover.querySelectorAll('.zt-preset-chip').forEach(function (c) { c.classList.remove('active'); });
                btn.classList.add('active');
                var preset = btn.getAttribute('data-hours');
                if (preset === 'allday') {
                    if (statsStartTimeInput) statsStartTimeInput.value = '00:00';
                    if (statsEndTimeInput) statsEndTimeInput.value = '23:59';
                } else if (preset === 'business') {
                    if (statsStartTimeInput) statsStartTimeInput.value = '09:00';
                    if (statsEndTimeInput) statsEndTimeInput.value = '18:00';
                } else if (preset === 'evening') {
                    if (statsStartTimeInput) statsStartTimeInput.value = '18:00';
                    if (statsEndTimeInput) statsEndTimeInput.value = '23:59';
                }
            });
        });
    }

    function fetchAndRenderStatistics() {
        var targetId = statsTargetPicker ? statsTargetPicker.value : 'org';
        var startDate = statsStartDateInput ? statsStartDateInput.value : '';
        var endDate = statsEndDateInput ? statsEndDateInput.value : '';
        var startTime = statsStartTimeInput ? statsStartTimeInput.value : '00:00';
        var endTime = statsEndTimeInput ? statsEndTimeInput.value : '23:59';

        var query = new URLSearchParams({
            screen_id: targetId,
            start_date: startDate,
            end_date: endDate,
            start_time: startTime,
            end_time: endTime
        });

        if (timelinePopover) timelinePopover.classList.remove('show');
        if (hoursPopover) hoursPopover.classList.remove('show');

        var uptimeTitle = document.getElementById('stats-uptime-title');
        if (uptimeTitle) uptimeTitle.textContent = 'Calculating statistics...';

        fetch('{{ route("screens.statistics-data") }}?' + query.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (json.success && json.data) {
                STATS_DB = json.data;
                var timelineVal = document.getElementById('stats-timeline-val');
                var hoursVal = document.getElementById('stats-hours-val');
                if (timelineVal && json.data.timeline_formatted) {
                    timelineVal.textContent = json.data.timeline_formatted;
                }
                if (hoursVal && json.data.hours_formatted) {
                    hoursVal.textContent = json.data.hours_formatted;
                }
                renderDisplayStatistics(targetId);
            }
        })
        .catch(function (err) {
            console.error('Error calculating statistics:', err);
            renderDisplayStatistics(targetId);
        });
    }

    if (statsTimelineApplyBtn) {
        statsTimelineApplyBtn.addEventListener('click', fetchAndRenderStatistics);
    }
    if (statsHoursApplyBtn) {
        statsHoursApplyBtn.addEventListener('click', fetchAndRenderStatistics);
    }

    function renderDisplayStatistics(targetId) {
        var statDates = (STATS_DB && STATS_DB.day_labels) ? STATS_DB.day_labels : ['Oct 9', 'Oct 10', 'Oct 11', 'Oct 12', 'Oct 13', 'Oct 14', 'Oct 15'];
        var dateRangeStr = '[' + ((STATS_DB && STATS_DB.start_date) || '2026-10-09') + ' - ' + ((STATS_DB && STATS_DB.end_date) || '2026-10-15') + ']';

        var uptimeTitle = document.getElementById('stats-uptime-title');
        var publishTitle = document.getElementById('stats-publish-title');
        var uptimeFlex = document.getElementById('uptime-bars-flex');
        var publishFlex = document.getElementById('publish-bars-flex');
        var timelineVal = document.getElementById('stats-timeline-val');
        var hoursVal = document.getElementById('stats-hours-val');

        if (timelineVal && STATS_DB && STATS_DB.timeline_formatted) {
            timelineVal.textContent = STATS_DB.timeline_formatted;
        }
        if (hoursVal && STATS_DB && STATS_DB.hours_formatted) {
            hoursVal.textContent = STATS_DB.hours_formatted;
        }

        if (!uptimeFlex || !publishFlex) return;

        uptimeFlex.innerHTML = '';
        publishFlex.innerHTML = '';

        var totalDays = statDates.length;
        var uptimeData = new Array(totalDays).fill(0);
        var publishData = new Array(totalDays).fill(0);
        var prefix = '';

        if (STATS_DB && STATS_DB.stats && STATS_DB.stats[targetId]) {
            var targetStats = STATS_DB.stats[targetId];
            uptimeData = targetStats.uptime || uptimeData;
            publishData = targetStats.publish || publishData;
            if (targetId !== 'org') {
                prefix = (targetStats.code || 'Display') + ' ';
            }
        } else if (targetId !== 'org') {
            var selectedRow = document.querySelector('.zt-display-tr[data-screen-id="' + targetId + '"]');
            var code = selectedRow ? selectedRow.getAttribute('data-screen-code') : 'Display';
            prefix = code + ' ';
        }

        if (uptimeTitle) uptimeTitle.textContent = prefix + 'Uptime ' + dateRangeStr;
        if (publishTitle) publishTitle.textContent = prefix + 'Publish Time ' + dateRangeStr;

        // Render Uptime Bars (max = 100%)
        statDates.forEach(function (date, i) {
            var val = (uptimeData && uptimeData[i] !== undefined) ? Number(uptimeData[i]) : 0;
            var slot = document.createElement('div');
            slot.className = 'zt-bar-slot';

            var bar = document.createElement('div');
            bar.className = 'zt-stat-bar';
            bar.style.height = (val === 0 ? '2px' : Math.max(2, val) + '%');
            if (val === 0) bar.style.opacity = '0.35';

            var tooltip = document.createElement('div');
            tooltip.className = 'zt-stat-tooltip';
            tooltip.innerHTML = '<span class="zt-tooltip-day">' + date + '</span>' +
                                '<span class="zt-tooltip-val"><span class="zt-tooltip-sq" style="display:inline-block;width:8px;height:8px;background:#38bdf8;border-radius:2px;margin-right:4px;"></span>% Uptime: ' + val + '%</span>';

            slot.appendChild(tooltip);
            slot.appendChild(bar);

            var xLbl = document.createElement('span');
            xLbl.className = 'zt-bar-x-lbl';
            xLbl.textContent = date;
            slot.appendChild(xLbl);

            uptimeFlex.appendChild(slot);
        });

        // Determine dynamic scale for Publish Time
        var maxObserved = Math.max.apply(null, publishData.concat([500]));
        var maxPub = maxObserved > 2000 ? Math.ceil(maxObserved / 500) * 500 : 2500;

        // Update Y ticks for publish chart
        var pubPlot = document.getElementById('publish-plot-area');
        if (pubPlot && pubPlot.parentElement) {
            var pubTicks = pubPlot.parentElement.querySelector('.zt-y-ticks');
            if (pubTicks) {
                pubTicks.innerHTML = `
                    <span>${maxPub}</span>
                    <span>${Math.round(maxPub * 0.8)}</span>
                    <span>${Math.round(maxPub * 0.6)}</span>
                    <span>${Math.round(maxPub * 0.4)}</span>
                    <span>${Math.round(maxPub * 0.2)}</span>
                    <span>0</span>
                `;
            }
        }

        // Render Publish Time Bars
        statDates.forEach(function (date, i) {
            var val = (publishData && publishData[i] !== undefined) ? Number(publishData[i]) : 0;
            var pct = Math.min(100, (val / maxPub) * 100);

            var slot = document.createElement('div');
            slot.className = 'zt-bar-slot';

            var bar = document.createElement('div');
            bar.className = 'zt-stat-bar';
            bar.style.height = (val === 0 ? '2px' : Math.max(2, pct) + '%');
            if (val === 0) bar.style.opacity = '0.35';

            var tooltip = document.createElement('div');
            tooltip.className = 'zt-stat-tooltip';
            var pubText = (val === 0) ? 'No content was published' : ('Publish Time: ' + val + 's');
            tooltip.innerHTML = '<span class="zt-tooltip-day">' + date + '</span>' +
                                '<span class="zt-tooltip-val"><span class="zt-tooltip-sq" style="display:inline-block;width:8px;height:8px;background:#38bdf8;border-radius:2px;margin-right:4px;"></span>' + pubText + '</span>';

            slot.appendChild(tooltip);
            slot.appendChild(bar);

            var xLbl = document.createElement('span');
            xLbl.className = 'zt-bar-x-lbl';
            xLbl.textContent = date;
            slot.appendChild(xLbl);

            publishFlex.appendChild(slot);
        });
    }

    if (statsBtn && statsModal) {
        statsBtn.addEventListener('click', function () {
            if (dotsMenu) dotsMenu.style.display = 'none';

            var targetToSelect = 'org';
            var checked = document.querySelectorAll('.screen-checkbox:checked');
            if (checked.length === 1) {
                var row = checked[0].closest('.zt-display-tr');
                if (row) targetToSelect = row.getAttribute('data-screen-id') || 'org';
            } else if (currentActiveRow) {
                targetToSelect = currentActiveRow.getAttribute('data-screen-id') || 'org';
            }

            if (statsTargetPicker) {
                statsTargetPicker.value = targetToSelect;
            }

            renderDisplayStatistics(targetToSelect);
            statsModal.style.display = 'flex';
        });
    }

    if (closeStatsBtn && statsModal) {
        closeStatsBtn.addEventListener('click', function () {
            statsModal.style.display = 'none';
        });
    }

    if (statsModal) {
        statsModal.addEventListener('click', function (e) {
            if (e.target === statsModal) {
                statsModal.style.display = 'none';
            }
        });
    }

    if (statsTargetPicker) {
        statsTargetPicker.addEventListener('change', function () {
            renderDisplayStatistics(this.value);
        });
    }

    scheduleScreenStatus(3500);
});
</script>
@endsection
