@extends('layouts.admin')

@section('title', 'Schedules')

@section('content')
<div class="zt-compact-split">
    {{-- Master-Detail Split: TWO DISTINCT SECTIONS (SPLIT LAYOUT) --}}
    <div class="zt-split-panels zt-schedules-split-wrap">

        {{-- LEFT CARD: Master Schedule Table --}}
        <section class="zt-schedule-master-card">
            {{-- Top Action Bar matching Screenshot 1 & 2 --}}
            <div class="zt-schedule-action-bar">
                <div class="zt-schedule-search-wrap">
                    <form method="GET" action="{{ route('schedules.index') }}" id="search-form" style="margin: 0; display: flex; width: 100%;">
                        <input type="hidden" name="updated_order" value="{{ $updatedOrder }}">
                        <input type="text" name="q" id="schedule-search-input" value="{{ request('q') }}"
                               placeholder="Search By Text" autocomplete="off" class="zt-search-input">
                        <button type="submit" class="zt-search-btn" title="Search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="zt-schedule-action-buttons">
                    {{-- Blue Add Schedule Button --}}
                    @if (auth()->user()->hasPermission('schedules.manage'))
                        <a href="{{ route('schedules.create') }}" class="zt-btn-add-schedule" style="text-decoration: none;">
                            <span style="font-size: 16px; font-weight: 400; line-height: 1;">+</span> ADD SCHEDULE
                        </a>
                    @endif

                    {{-- Red Delete Button (Screenshot 2 Replica: appears when schedule is checked) --}}
                    <form id="bulk-delete-form" method="POST" action="{{ route('schedules.bulk-destroy') }}" style="display: none; margin: 0;" onsubmit="return confirm('Delete selected schedule(s)?');">
                        @csrf
                        <div id="bulk-delete-inputs"></div>
                        <button type="submit" class="zt-btn-delete-selected" id="btn-delete-selected">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            Delete
                        </button>
                    </form>
                </div>
            </div>

            {{-- Table with Independent Scroll --}}
            <div class="zt-schedule-table-wrap">
                <table class="zt-schedule-table">
                    <thead>
                        <tr>
                            <th style="width: 44px; text-align: center;">
                                <input type="checkbox" id="select-all-schedules" class="zt-cb-main" title="Select all">
                            </th>
                            <th>SCHEDULE NAME</th>
                            <th style="text-align: center; width: 168px;">TV</th>
                            @include('admin.partials.updated-sort-heading')
                            <th style="text-align: right; width: 160px; padding-right: 20px;">ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody id="schedule-table-body">
                        @forelse ($schedules as $sched)
                            @php
                                $timeAgo = $sched->updated_at ? $sched->updated_at->diffForHumans(null, true, false).' ago' : '—';
                                $assignedScreens = $sched->assignments
                                    ->filter(fn ($assignment) => $assignment->screen_id && $assignment->screen)
                                    ->unique('screen_id')
                                    ->sortBy(fn ($assignment) => $assignment->screen->screen_code)
                                    ->values();
                                $displayCount = $assignedScreens->count();
                                $screenLabels = $assignedScreens->map(fn ($assignment) => $assignment->screen->screen_code)->values();
                                $tvTitle = $displayCount > 0
                                    ? 'On '.$screenLabels->implode(', ')
                                    : 'Not assigned to a TV';
                                
                                // Map items for client-side rendering
                                $itemsData = $sched->items->map(function ($item) {
                                    return [
                                        'id' => $item->id,
                                        'name' => $item->displayName(),
                                        'playlist_id' => $item->playlist_id,
                                        'playlist_name' => $item->playlist?->name,
                                        'start_time' => substr((string) $item->start_time, 0, 5),
                                        'end_time' => substr((string) $item->end_time, 0, 5),
                                        'repeat' => $item->repeat ?: 'all_days',
                                        'repeat_label' => $item->timeRangeLabel(),
                                        'color' => $item->color,
                                        'track' => (int) ($item->track ?: 1),
                                    ];
                                })->values();

                                // Fallback if no items relation but schedule has own times
                                if ($itemsData->isEmpty() && ($sched->start_time || $sched->end_time)) {
                                    $itemsData = collect([[
                                        'id' => 0,
                                        'name' => $sched->name,
                                        'playlist_id' => $sched->default_playlist_id,
                                        'playlist_name' => $sched->defaultPlaylist?->name,
                                        'start_time' => substr((string) ($sched->start_time ?: '06:00:00'), 0, 5),
                                        'end_time' => substr((string) ($sched->end_time ?: '22:00:00'), 0, 5),
                                        'repeat' => $sched->repeat ?: 'all_days',
                                        'repeat_label' => \App\Models\ScheduleItem::to12Hour($sched->start_time ?: '06:00') . ' - ' . \App\Models\ScheduleItem::to12Hour($sched->end_time ?: '22:00') . ' (All days)',
                                        'color' => $sched->color,
                                        'track' => 1,
                                    ]]);
                                }
                                $itemsData = collect(\App\Support\SchedulePlaylistColors::apply($itemsData->all()))
                                    ->map(fn ($item) => $item + ['text_color' => \App\Support\SchedulePlaylistColors::textColor($item['color'])]);
                            @endphp
                            <tr class="zt-schedule-tr"
                                data-id="{{ $sched->id }}"
                                data-name="{{ $sched->name }}"
                                data-display-count="{{ $displayCount }}"
                                data-screens='@json($screenLabels)'
                                data-default-playlist-id="{{ $sched->default_playlist_id ?? '' }}"
                                data-updated="{{ $timeAgo }}"
                                data-edit-url="{{ route('schedules.edit', $sched) }}"
                                data-destroy-url="{{ route('schedules.destroy', $sched) }}"
                                data-assign-url="{{ route('schedules.assign-displays', $sched) }}"
                                data-assigned-screens-url="{{ route('schedules.assigned-screens', $sched) }}"
                                data-items="{{ json_encode($itemsData) }}">
                                <td style="text-align: center;" onclick="event.stopPropagation();">
                                    <input type="checkbox" class="zt-schedule-cb" value="{{ $sched->id }}">
                                </td>
                                <td>
                                    <span class="zt-schedule-name-txt">{{ $sched->name }}</span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="zt-tv-badge {{ $displayCount > 0 ? 'is-on' : 'is-off' }}" title="{{ $tvTitle }}">
                                        {{ $displayCount > 0 ? 'Assigned · '.$displayCount.' '.($displayCount === 1 ? 'TV' : 'TVs') : 'Not assigned' }}
                                    </span>
                                </td>
                                <td style="text-align: right; color: #475569; font-size: 13.5px; font-weight: 500; white-space: nowrap;">
                                    {{ $timeAgo }}
                                </td>
                                <td style="text-align: right; white-space: nowrap; padding-right: 20px;" onclick="event.stopPropagation();">
                                    <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: flex-end;">
                                        <a href="{{ route('schedules.edit', $sched) }}" class="zt-action-icon-btn zt-action-edit" title="Edit Schedule {{ $sched->name }}" aria-label="Edit Schedule {{ $sched->name }}">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('schedules.duplicate', $sched) }}" style="display: inline; margin: 0;">
                                            @csrf
                                            <button type="submit" class="zt-action-icon-btn zt-action-clone" title="Clone Schedule {{ $sched->name }}" aria-label="Clone Schedule {{ $sched->name }}">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="zt-table-empty">
                                    <div style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 4px;">No Schedules Found</div>
                                    <div style="font-size: 13px; color: #64748b;">Click "+ ADD SCHEDULE" to create your first playback schedule.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($schedules->hasPages())
                <div class="zt-playlist-pagination" style="padding: 12px 16px 4px;">
                    {{ $schedules->links() }}
                </div>
            @endif
        </section>

        {{-- RIGHT CARD: Master-Detail Schedule Report Inspector --}}
        <aside class="zt-schedule-detail-card" id="schedule-detail-card">
            
            {{-- STATE 1: Empty / No Schedule Selected (Screenshot 1 Replica) --}}
            <div id="panel-empty-state" class="zt-empty-view">
                <div class="zt-empty-icon-wrap">
                    {{-- Clean Calendar Outline Icon matching Screenshot 1 --}}
                    <svg width="68" height="68" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                </div>
                <h3 class="zt-empty-heading">No Schedule Selected</h3>
                <div class="zt-empty-subcard">
                    Select a schedule to view more information.
                </div>
            </div>

            {{-- STATE 2: Schedule Selected Inspector & Reports (Screenshots 2, 3, 4 Replicas) --}}
            <div id="panel-selected-state" class="zt-panel-selected" style="display: none;">
                
                {{-- Inspector Header matching Screenshots 2, 3, 4 --}}
                <div class="zt-inspector-header">
                    <div class="zt-schedule-inspector-summary">
                        <div class="zt-schedule-inspector-fields">
                            <h2 class="zt-inspector-title" id="inspector-title">NIT.RESTAURANT</h2>
                            <div class="zt-meta-box">
                                <span class="zt-meta-lbl">LAST UPDATED</span>
                                <span class="zt-meta-val" id="inspector-updated">18 hours ago</span>
                            </div>
                            <div class="zt-meta-box">
                                <span class="zt-meta-lbl">TV</span>
                                <span class="zt-meta-val" id="inspector-tv">Not assigned to a TV</span>
                            </div>
                        </div>

                        {{-- Three Dots Menu --}}
                        <div id="inspector-actions">
                            <button type="button" class="zt-dots-btn" id="inspector-dots-btn" title="More Options">⋮</button>
                            <div class="zt-dots-dropdown" id="inspector-dropdown" style="display: none;">
                                <a href="#" id="dropdown-assign-btn" class="zt-dropdown-item">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                    Assign to Displays
                                </a>
                                <form id="dropdown-delete-form" method="POST" action="" style="margin: 0;" onsubmit="return confirm('Delete this schedule?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="zt-dropdown-item danger">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        Delete Schedule
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div id="inspector-filter-wrap">
                        <select id="inspector-schedule-filter" class="zt-inspector-filter" aria-label="Schedules to show on the calendar"></select>
                    </div>
                    <div id="inspector-color-legend"></div>
                </div>

                {{-- Report View Switcher Tabs: Daily | Week | Month --}}
                <div class="zt-report-tabs">
                    <button type="button" class="zt-rep-tab" data-view="daily">Daily</button>
                    <button type="button" class="zt-rep-tab active" data-view="week">Week</button>
                    <button type="button" class="zt-rep-tab" data-view="month">Month</button>
                </div>

                {{-- ========================================================== --}}
                {{-- TAB 1: MONTH VIEW (Screenshot 2 Replica)                   --}}
                {{-- ========================================================== --}}
                <div id="view-month" class="zt-report-content" style="display: none; flex-direction: column; flex: 1; min-height: 0;">
                    {{-- Navigation Sub-header: < > Month Year | Current --}}
                    <div class="zt-cal-subbar">
                        <div class="zt-cal-nav-left">
                            <button type="button" class="zt-nav-chevron" id="month-prev-btn">&lt;</button>
                            <button type="button" class="zt-nav-chevron" id="month-next-btn">&gt;</button>
                            <span class="zt-cal-title" id="month-title-label">Oct 2026</span>
                        </div>
                        <button type="button" class="zt-btn-cal-action" id="month-current-btn">Current</button>
                    </div>

                    {{-- Month Calendar Grid (Image 1 Replica) --}}
                    <div class="zt-month-grid-wrap">
                        <div class="zt-month-header-row">
                            <div class="zt-month-th sun-th">Sun</div>
                            <div class="zt-month-th">Mon</div>
                            <div class="zt-month-th">Tue</div>
                            <div class="zt-month-th">Wed</div>
                            <div class="zt-month-th">Thu</div>
                            <div class="zt-month-th">Fri</div>
                            <div class="zt-month-th sat-th">Sat</div>
                        </div>
                        <div class="zt-month-body-weeks" id="month-cols-container">
                            {{-- Generated by JS with stacked colored cards for each weekday --}}
                        </div>
                    </div>
                </div>

                {{-- ========================================================== --}}
                {{-- TAB 2: WEEK VIEW (Screenshot 3 / Image 2 Replica)          --}}
                {{-- ========================================================== --}}
                <div id="view-week" class="zt-report-content" style="display: flex; flex-direction: column; flex: 1; min-height: 0;">
                    {{-- Navigation Sub-header: < > Date Range | Current --}}
                    <div class="zt-cal-subbar">
                        <div class="zt-cal-nav-left">
                            <button type="button" class="zt-nav-chevron" id="week-prev-btn">&lt;</button>
                            <button type="button" class="zt-nav-chevron" id="week-next-btn">&gt;</button>
                            <span class="zt-cal-title" id="week-title-label">Oct 11 - Oct 17, 2026</span>
                        </div>
                        <button type="button" class="zt-btn-cal-action" id="week-current-btn">Current</button>
                    </div>

                    {{-- Week Timeline Grid --}}
                    <div class="zt-week-grid-wrap">
                        {{-- Week Header Row --}}
                        <div class="zt-week-header-row" id="week-header-row">
                            <div class="zt-week-tz-cell">
                                <div style="font-weight: 600; color: #475569; font-size: 11px;">GMT</div>
                                <div style="font-size: 11px; font-weight: 700; color: #0f172a;">+05:30</div>
                            </div>
                            {{-- Day Cells (11 SUN, 12 MON, ..., 14 WED) generated by JS --}}
                        </div>

                        {{-- Week Timeline Scrollable Body --}}
                        <div class="zt-week-scroll-body" id="week-scroll-body">
                            {{-- Time labels column on left (12 AM to 11 PM) --}}
                            <div class="zt-week-time-col" id="week-time-col">
                                {{-- 12 AM to 11 PM --}}
                            </div>

                            {{-- 7 Day Columns with Grid and Event Bars --}}
                            <div class="zt-week-cols-wrap" id="week-days-container">
                                {{-- Generated by JS --}}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ========================================================== --}}
                {{-- TAB 3: DAILY VIEW (Screenshot 4 / Image 3 Replica)         --}}
                {{-- ========================================================== --}}
                <div id="view-daily" class="zt-report-content" style="display: none; flex-direction: column; flex: 1; min-height: 0;">
                    {{-- Navigation Sub-header: < > Wednesday, October 14, 2026 | Today --}}
                    <div class="zt-cal-subbar">
                        <div class="zt-cal-nav-left">
                            <button type="button" class="zt-nav-chevron" id="daily-prev-btn">&lt;</button>
                            <button type="button" class="zt-nav-chevron" id="daily-next-btn">&gt;</button>
                            <span class="zt-cal-title" id="daily-title-label">Wednesday, October 14, 2026</span>
                        </div>
                        <button type="button" class="zt-btn-cal-action" id="daily-today-btn">Today</button>
                    </div>

                    {{-- Daily Timeline Grid --}}
                    <div class="zt-daily-grid-wrap">
                        <div class="zt-daily-scroll-body" id="daily-scroll-body">
                            {{-- Time labels column: 4 AM to 11 PM --}}
                            <div class="zt-daily-time-col" id="daily-time-col">
                                {{-- 4 AM to 11 PM --}}
                            </div>

                            {{-- Single Full-Width Lane matching Image 3 --}}
                            <div class="zt-daily-lanes-wrap" id="daily-lanes-area" style="flex: 1; position: relative;">
                                <div class="zt-daily-track" id="daily-track-single" style="width: 100%; position: relative; height: 100%;">
                                    {{-- Full width blocks: NIT-DEFAULT - SWEET & CMN - LAN - MENU --}}
                                </div>
                                {{-- Red horizontal line indicating current time across the day --}}
                                <div class="zt-timeline-now-line" id="daily-now-indicator"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Floating Action Chat Button matching Image 1, 2, 3 --}}
                <div class="zt-floating-chat-wrap">
                    <button type="button" class="zt-floating-chat-btn" title="Chat Assistant">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                    </button>
                </div>

            </div>
        </aside>

    </div>
</div>

{{-- MODAL: Add / Edit Schedule --}}
<div class="zt-modal-backdrop" id="schedule-modal" style="display: none;">
    <div class="zt-modal-dialog">
        <div class="zt-modal-header">
            <h3 class="zt-modal-title" id="modal-heading">Add Schedule</h3>
            <button type="button" class="zt-modal-close-btn" id="btn-close-modal">&times;</button>
        </div>
        <form id="schedule-form" method="POST" action="{{ route('schedules.store') }}">
            @csrf
            <input type="hidden" name="_method" id="schedule-form-method" value="POST">
            <div class="zt-modal-body">
                <div class="zt-form-group">
                    <label class="zt-form-label">Schedule Name <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="name" id="modal-schedule-name" class="zt-input" placeholder="e.g. NIT.RESTAURANT" required>
                </div>
                <div class="zt-form-group">
                    <label class="zt-form-label">Display Count</label>
                    <input type="number" id="modal-display-count" class="zt-input" value="0" min="0" readonly tabindex="-1">
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">Starts at 0. Goes up by one for each display this schedule is assigned to.</div>
                </div>

                <div style="margin-top: 18px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                    <label class="zt-form-label" style="margin: 0; font-weight: 700; color: #1e293b;">Schedule Time Slots / Playlists</label>
                    <button type="button" class="zt-btn-add-slot" id="btn-add-slot">+ Add Time Slot</button>
                </div>

                <div id="modal-slots-container" style="display: flex; flex-direction: column; gap: 10px; max-height: 280px; overflow-y: auto; padding-right: 4px;">
                    {{-- Dynamically generated slots --}}
                </div>
            </div>
            <div class="zt-modal-footer">
                <button type="button" class="zt-btn-cancel" id="btn-cancel-modal">Cancel</button>
                <button type="submit" class="zt-btn-save-schedule">Save Schedule</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: Assign Schedule to Displays --}}
<div class="zt-modal-backdrop" id="assign-displays-modal" style="display: none;">
    <div class="zt-modal-dialog" style="max-width: 620px; width: 100%;">
        <div class="zt-modal-header">
            <div>
                <h3 class="zt-modal-title" id="assign-modal-title">Assign Schedule to Displays</h3>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;" id="assign-modal-subtitle">
                    One schedule can run on many displays. A display can only have one schedule.
                </div>
            </div>
            <button type="button" class="zt-modal-close-btn" id="btn-close-assign-modal">&times;</button>
        </div>
        <form id="assign-displays-form" method="POST" action="">
            @csrf
            <div class="zt-modal-body" style="padding: 16px 20px;">
                
                {{-- Schedule Info Pill Banner --}}
                <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; border-radius: 9px; padding: 10px 14px; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 22px;">📅</span>
                        <div>
                            <div style="font-weight: 700; color: #047857; font-size: 13.5px;" id="assign-schedule-name-tag">NIT.RESTAURANT</div>
                            <div style="font-size: 11.5px; color: #059669;" id="assign-schedule-meta-tag">All playlists & time slots configured in this schedule will broadcast automatically</div>
                        </div>
                    </div>
                    <span style="background: #ecfdf5; color: #047857; font-weight: 700; font-size: 11px; padding: 3px 9px; border-radius: 12px; border: 1px solid #a7f3d0;" id="assign-slot-count-badge">3 Slots</span>
                </div>

                {{-- Scope Pills --}}
                <div style="margin-bottom: 14px;">
                    <label class="zt-form-label" style="margin-bottom: 6px;">Target Scope</label>
                    <div style="display: flex; gap: 8px;">
                        <label class="zt-scope-pill active" id="pill-scope-screens">
                            <input type="radio" name="scope" value="screens" checked onchange="handleAssignScopeChange(this.value)">
                            <span>Select Displays</span>
                        </label>
                        <label class="zt-scope-pill" id="pill-scope-branch">
                            <input type="radio" name="scope" value="branch" onchange="handleAssignScopeChange(this.value)">
                            <span>Entire Branch</span>
                        </label>
                        <label class="zt-scope-pill" id="pill-scope-zone">
                            <input type="radio" name="scope" value="zone" onchange="handleAssignScopeChange(this.value)">
                            <span>Entire Zone</span>
                        </label>
                    </div>
                </div>

                {{-- Cascading Filter Row: fields shown depend on Target Scope --}}
                <div style="display: grid; grid-template-columns: 1fr; gap: 12px; margin-bottom: 14px;" id="assign-cascade-row">
                    <div id="assign-zone-wrap" style="display: none;">
                        <label class="zt-form-label" for="assign-zone-filter">Zone <span id="assign-zone-req" style="color: #ef4444;">*</span></label>
                        <select id="assign-zone-filter" name="zone_id" class="zt-input" onchange="filterAssignScreens()" disabled>
                            <option value="">Select a zone</option>
                            @foreach ($zones as $z)
                                <option value="{{ $z->id }}">{{ $z->zone_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="assign-branch-wrap">
                        <label class="zt-form-label" for="assign-branch-filter">Branch <span id="assign-branch-req" style="color: #ef4444; display: none;">*</span></label>
                        <select id="assign-branch-filter" name="branch_id" class="zt-input" onchange="filterAssignScreens()">
                            <option value="">All Branches</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}" data-zone="{{ $b->zone_id }}">{{ $b->branch_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Displays Checklist Section --}}
                <div id="assign-screens-list-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label class="zt-form-label" style="margin: 0;">
                            Select Target Displays (<span id="assign-selected-count" style="color: #059669; font-weight: 700;">0</span> selected)
                        </label>
                        <div style="display: flex; gap: 8px;">
                            <button type="button" class="zt-btn-text-link" onclick="toggleSelectAllAssignScreens(true)">Select All</button>
                            <span style="color: #cbd5e1;">|</span>
                            <button type="button" class="zt-btn-text-link" onclick="toggleSelectAllAssignScreens(false)">Clear</button>
                        </div>
                    </div>

                    {{-- Search Input for Displays --}}
                    <div style="margin-bottom: 8px; position: relative;">
                        <input type="text" id="assign-screen-search" placeholder="Search displays by code or name..." class="zt-input" style="height: 32px; font-size: 12px; padding-left: 28px;" oninput="filterAssignScreens()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" style="position: absolute; left: 9px; top: 10px;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </div>

                    {{-- Displays Scrollable Container --}}
                    <div id="assign-screens-container" style="max-height: 200px; overflow-y: auto; border: 1px solid #e2e8f0; border-radius: 8px; background: #ffffff;">
                        @foreach ($screens as $sc)
                            @php
                                $isLive = $sc->last_seen_at && $sc->last_seen_at >= now()->subSeconds(60);
                                $taken = $screenSchedules->get($sc->id, collect());
                            @endphp
                            <label class="zt-assign-screen-row" data-screen-id="{{ $sc->id }}" data-branch-id="{{ $sc->branch_id }}" data-zone-id="{{ $sc->branch?->zone_id }}" data-schedule-ids='@json($taken->pluck('id')->values())' data-schedule-names='@json($taken->pluck('name')->values())' data-text="{{ strtolower($sc->screen_code . ' ' . $sc->screen_name . ' ' . ($sc->branch?->branch_name ?? '')) }}" style="display: flex; align-items: center; justify-content: space-between; padding: 7px 12px; border-bottom: 1px solid #f1f5f9; cursor: pointer; user-select: none;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <input type="checkbox" name="screen_ids[]" value="{{ $sc->id }}" class="assign-screen-cb" onchange="updateAssignSelectedCount()">
                                    <div>
                                        <div style="font-weight: 700; color: #0f172a; font-size: 12.5px;">{{ $sc->screen_code }}</div>
                                        <div style="font-size: 11px; color: #64748b;">{{ $sc->screen_name }} · {{ $sc->branch?->branch_name ?? 'No Branch' }}</div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span class="assign-screen-lock" hidden></span>
                                    <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ $isLive ? '#10b981' : '#cbd5e1' }};"></span>
                                    <span style="font-size: 11px; font-weight: 600; color: {{ $isLive ? '#059669' : '#94a3b8' }};">{{ $isLive ? 'Live' : 'Offline' }}</span>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Notice for Branch / Zone scope --}}
                <div id="assign-broad-scope-notice" style="display: none; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 8px; padding: 12px; margin-top: 10px; font-size: 12px; color: #b45309;">
                    This schedule will broadcast to every free display in the selection. A display that already has a different schedule will block the assignment.
                </div>
            </div>

            <div class="zt-modal-footer" style="padding: 12px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                <button type="button" class="zt-btn-cancel" id="btn-cancel-assign-modal">Cancel</button>
                <button type="submit" class="zt-btn-save-schedule" id="btn-submit-assign" style="background: #059669; color: #ffffff; border: none; padding: 8px 20px; border-radius: 6px; font-weight: 700; cursor: pointer;">
                    Assign to Displays
                </button>
            </div>
        </form>
    </div>
</div>

{{-- STYLES: Zeetaminds Pixel-Perfect Aesthetic --}}
<style>
/* Page Layout */
@media (max-width: 1100px) {
    .zt-schedules-split-wrap > .zt-schedule-master-card {
        flex: 1 0 auto;
    }

    .zt-schedules-split-wrap > .zt-schedule-detail-card {
        flex: 0 0 480px;
    }
}

/* Master Table Card (Left) */
.zt-schedule-master-card {
    min-width: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

/* Top Action Bar matching Screenshot 1 & 2 */
.zt-schedule-action-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px;
    border-bottom: 1px solid #f1f5f9;
    gap: 12px;
}

.zt-schedule-search-wrap {
    position: relative;
    width: 260px;
}

.zt-search-input {
    width: 100%;
    height: 38px;
    padding: 6px 36px 6px 14px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    color: #1e293b;
    outline: none;
    box-sizing: border-box;
    transition: border-color 0.15s, background-color 0.15s;
}

.zt-search-input:focus {
    border-color: #059669;
    background: #ffffff;
}

.zt-search-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4px;
}

.zt-schedule-action-buttons {
    display: flex;
    align-items: center;
    gap: 10px;
}

.zt-btn-add-schedule {
    background: #059669;
    color: #ffffff;
    border: none;
    border-radius: 6px;
    padding: 9px 20px;
    font-size: 13px;
    font-weight: 550;
    letter-spacing: 0.5px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 1px 3px rgba(5, 150, 105, 0.25);
    transition: background-color 0.15s;
}

.zt-btn-add-schedule:hover {
    background: #047857;
}

.zt-btn-delete-selected {
    background: #ffffff;
    color: #dc2626;
    border: 1.5px solid #fca5a5;
    border-radius: 6px;
    padding: 8px 16px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background-color 0.15s;
}

.zt-btn-delete-selected:hover {
    background: #fee2e2;
    border-color: #f87171;
    color: #b91c1c;
}

/* Master Table Styles */
.zt-schedule-table-wrap {
    flex: 1;
    overflow: auto;
}

.zt-schedule-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}

.zt-schedule-table thead th {
    background: #f8fafc;
    color: #475569;
    font-weight: 600;
    font-size: 11px;
    letter-spacing: 0.05em;
    padding: 14px 18px;
    border-bottom: 0;
    position: sticky;
    top: 0;
    z-index: 2;
}

.zt-schedule-table tbody tr {
    cursor: pointer;
    transition: background-color 0.1s;
}

.zt-schedule-table tbody tr:hover {
    background: #f8fafc;
}

.zt-schedule-table tbody tr.active-row {
    background: #ecfdf5 !important;
}

.zt-schedule-table td {
    padding: 16px 18px;
    border-bottom: 0;
    color: #0f172a;
    font-size: 17.5px;
    font-weight: 400;
    vertical-align: middle;
}

.zt-schedule-name-txt {
    font-weight: 550;
    color: #0f172a;
    font-size: 13.5px;
}

.zt-btn-row-action {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    font-size: 14px;
    font-weight: 500;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    border: 1.5px solid transparent;
    transition: all 0.15s;
}
.zt-btn-row-action.zt-btn-edit {
    color: #047857;
    background: transparent;
    border: none;
}
.zt-btn-row-action.zt-btn-edit:hover {
    background: #d1fae5;
    border-color: #6ee7b7;
    color: #065f46;
}
.zt-btn-row-action.zt-btn-clone {
    color: #059669;
    background: transparent;
    border: none;
}
.zt-btn-row-action.zt-btn-clone:hover {
    background: #dcfce7;
    border-color: #4ade80;
    color: #166534;
}

.zt-count-num {
    font-weight: 550;
    color: #047857;
    font-size: 13px;
}

.zt-tv-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 114px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 13.5px;
    font-weight: 550;
    white-space: nowrap;
    line-height: 1.4;
}

.zt-tv-badge.is-on {
    background: #dcfce7;
    color: #166534;
}

.zt-tv-badge.is-off {
    background: #f1f5f9;
    color: #64748b;
}

.zt-assign-screen-row.is-locked {
    background: #f8fafc;
    cursor: not-allowed;
}

.assign-screen-lock {
    font-size: 10.5px;
    font-weight: 700;
    color: #b45309;
    background: #fffbeb;
    border: 1px solid #fde68a;
    border-radius: 999px;
    padding: 2px 8px;
    white-space: nowrap;
}

.assign-screen-lock.is-own {
    color: #166534;
    background: transparent;
    border-color: #bbf7d0;
}

.zt-table-empty {
    text-align: center;
    padding: 60px 20px;
}

/* Custom Checkbox */
.zt-cb-main, .zt-schedule-cb {
    width: 18px;
    height: 18px;
    cursor: pointer;
    accent-color: #059669;
}

/* Right Detail Card (Inspector) */
.zt-schedule-detail-card {
    min-width: 0;
    min-height: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

.zt-panel-selected {
    height: 100%;
    min-height: 0;
    flex: 1;
    flex-direction: column;
    overflow: hidden;
}

/* Empty State (Screenshot 1 Replica) */
.zt-empty-view {
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    text-align: center;
}

.zt-empty-icon-wrap {
    margin-bottom: 16px;
    opacity: 0.85;
}

.zt-empty-heading {
    font-size: 15px;
    font-weight: 600;
    color: #334155;
    margin: 0 0 10px 0;
}

.zt-empty-subcard {
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    border-radius: 8px;
    padding: 16px 28px;
    color: #64748b;
    font-size: 13px;
    max-width: 340px;
}

/* Inspector Header — keep compact so the calendar always retains space */
.zt-inspector-header {
    padding: 10px 16px;
    border-bottom: 1px solid #f1f5f9;
    flex-shrink: 0;
    min-width: 0;
}

.zt-schedule-inspector-summary {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    min-width: 0;
}

.zt-schedule-inspector-fields {
    display: grid;
    flex: 1;
    min-width: 0;
    grid-template-columns: max-content minmax(0, 1fr);
    align-items: start;
    gap: 4px 16px;
}

.zt-inspector-title {
    grid-column: 1 / -1;
    justify-self: start;
    min-width: 0;
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: -0.2px;
    overflow-wrap: anywhere;
}

#inspector-actions {
    position: relative;
    flex-shrink: 0;
}

#inspector-filter-wrap {
    display: none;
    margin-top: 8px;
}

.zt-inspector-filter {
    width: 100%;
    height: 34px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 0 8px;
    font-size: 14px;
    font-weight: 700;
    color: #0f172a;
    background: #fff;
}

#inspector-color-legend {
    display: none;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}

.zt-legend-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 999px;
    padding: 2px 8px 2px 4px;
    max-width: 100%;
}

.zt-legend-swatch {
    width: 12px;
    height: 12px;
    border-radius: 3px;
    flex-shrink: 0;
}

.zt-meta-box {
    display: flex;
    flex-direction: column;
    min-width: 0;
    gap: 2px;
    overflow-wrap: anywhere;
}

.zt-meta-lbl {
    font-size: 10px;
    font-weight: 700;
    color: #64748b;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.zt-meta-val {
    font-size: 13px;
    color: #334155;
    font-weight: 500;
}

/* Long assigned-TV lists must not push the week/daily calendar off-screen */
#inspector-tv {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    overflow: hidden;
    max-height: 4.2em;
    line-height: 1.35;
    overflow-wrap: anywhere;
    word-break: break-word;
}

.zt-dots-btn {
    background: none;
    border: none;
    font-size: calc(20px * var(--admin-dots-scale));
    color: #64748b;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 4px;
}

.zt-dots-btn:hover {
    background: #f1f5f9;
}

.zt-dots-dropdown {
    position: absolute;
    right: 0;
    top: 30px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    width: 170px;
    z-index: 50;
    overflow: hidden;
}

.zt-dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 10px 14px;
    border: 0;
    background: transparent;
    text-align: left;
    cursor: pointer;
    font-size: 13px;
    color: #334155;
    text-decoration: none;
}

.zt-dropdown-item:hover {
    background: #f8fafc;
}

.zt-dropdown-item.danger {
    color: #ef4444;
}

/* Report View Switcher Tabs: Daily | Week | Month */
.zt-report-tabs {
    display: flex;
    flex-shrink: 0;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}

.zt-rep-tab {
    flex: 1;
    padding: 11px 16px;
    background: none;
    border: none;
    border-bottom: 2px solid transparent;
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    text-align: center;
    transition: all 0.15s;
}

.zt-rep-tab:hover {
    color: #059669;
}

.zt-rep-tab.active {
    color: #059669;
    border-bottom-color: #059669;
}

/* Calendar Subbar (Navigation < > Label | Current/Today) */
.zt-cal-subbar {
    display: flex;
    flex-shrink: 0;
    justify-content: space-between;
    align-items: center;
    padding: 10px 16px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}

.zt-cal-nav-left {
    display: flex;
    align-items: center;
    gap: 8px;
}

.zt-nav-chevron {
    background: none;
    border: none;
    color: #64748b;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
}

.zt-nav-chevron:hover {
    background: #f1f5f9;
    color: #059669;
}

.zt-cal-title {
    font-size: 13px;
    font-weight: 700;
    color: #047857;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 4px;
    padding: 4px 12px;
    margin-left: 4px;
    display: inline-block;
}

.zt-btn-cal-action {
    background: #ffffff;
    border: 1.5px solid #059669;
    color: #059669;
    padding: 4px 14px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s;
}
.zt-btn-cal-action:hover {
    background: #ecfdf5;
}

/* Report Views Shared Styles */
.zt-report-content {
    flex: 1;
    min-height: 0;
    overflow: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
}

.zt-month-body-weeks::-webkit-scrollbar,
.zt-week-scroll-body::-webkit-scrollbar,
.zt-daily-scroll-body::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.zt-month-body-weeks::-webkit-scrollbar-track,
.zt-week-scroll-body::-webkit-scrollbar-track,
.zt-daily-scroll-body::-webkit-scrollbar-track {
    background: #f8fafc;
}
.zt-month-body-weeks::-webkit-scrollbar-thumb,
.zt-week-scroll-body::-webkit-scrollbar-thumb,
.zt-daily-scroll-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.zt-month-body-weeks::-webkit-scrollbar-thumb:hover,
.zt-week-scroll-body::-webkit-scrollbar-thumb:hover,
.zt-daily-scroll-body::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

/* ========================================================= */
/* MONTH VIEW STYLES (Image 1 Replica)                       */
/* ========================================================= */
.zt-month-grid-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: relative;
    min-height: 0;
}

.zt-month-header-row {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
}

.zt-month-th {
    padding: 8px 4px;
    text-align: center;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    border-right: 1px solid #f1f5f9;
}

.zt-month-th.sun-th, .zt-month-th.sat-th {
    color: #ef4444;
}

.zt-month-th:last-child {
    border-right: none;
}

.zt-month-body-weeks {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow-y: auto;
    min-height: 0;
}

.zt-month-week-row {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    border-bottom: 1px solid #e2e8f0;
    min-height: 135px;
    flex-shrink: 0;
}

.zt-month-day-cell {
    border-right: 1px solid #e2e8f0;
    padding: 6px 4px 8px 4px;
    display: flex;
    flex-direction: column;
    gap: 4px;
    background: #ffffff;
    box-sizing: border-box;
}

.zt-month-day-cell:last-child {
    border-right: none;
}

.zt-month-day-cell.today-cell {
    background: #e8f8e8 !important;
}

.zt-month-day-cell.other-month {
    opacity: 0.4;
    background: #fafafa;
}

.zt-day-cell-header {
    display: flex;
    justify-content: center;
    align-items: center;
    padding-bottom: 4px;
    min-height: 24px;
}

.zt-day-num {
    font-size: 13.5px;
    font-weight: 500;
    color: #64748b;
}

.zt-day-num.weekend-num {
    color: #ef4444;
    font-weight: 500;
}

.zt-day-num-badge {
    background: #059669;
    color: #ffffff;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 700;
    line-height: 1;
}

.zt-day-cell-cards {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
}

.zt-month-card {
    border-radius: 3px;
    padding: 6px 5px;
    text-align: center;
    font-size: 10.5px;
    line-height: 1.25;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    word-break: break-word;
}

.zt-month-card .zt-card-title {
    font-weight: 600;
    font-size: 10px;
    margin-bottom: 2px;
    line-height: 1.2;
}

.zt-month-card .zt-card-sub {
    font-size: 9px;
    opacity: 0.9;
    line-height: 1.2;
}

/* ========================================================= */
/* WEEK VIEW STYLES (Image 2 Replica)                        */
/* ========================================================= */
.zt-week-grid-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    position: relative;
    min-height: 0;
}

.zt-week-header-row {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
}

.zt-week-tz-cell {
    width: 62px;
    padding: 6px 4px;
    text-align: center;
    border-right: 1px solid #e2e8f0;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.zt-week-day-cell {
    flex: 1;
    padding: 8px 2px;
    text-align: center;
    border-right: 1px solid #e2e8f0;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #ffffff;
}

.zt-week-day-cell:last-child {
    border-right: none;
}

.zt-week-day-cell.today-cell {
    background: #cde7f9 !important;
}

.zt-week-day-num {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.1;
    margin-bottom: 2px;
}

.zt-week-day-name {
    font-size: 11px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
}

.zt-week-day-cell.today-cell .zt-week-day-name {
    color: #059669;
}

.zt-week-scroll-body {
    flex: 1;
    display: flex;
    overflow-y: auto;
    position: relative;
    min-height: 0;
}

.zt-week-time-col {
    width: 62px;
    flex-shrink: 0;
    border-right: 1px solid #e2e8f0;
    background: #ffffff;
}

.zt-week-hour-slot {
    height: 35px;
    border-bottom: 1px solid #f1f5f9;
    box-sizing: border-box;
    font-size: 10px;
    color: #64748b;
    text-align: right;
    padding-right: 8px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.zt-week-cols-wrap {
    flex: 1;
    display: flex;
    position: relative;
}

.zt-week-day-column {
    flex: 1;
    border-right: 1px solid #f1f5f9;
    position: relative;
    height: calc(35px * 24); /* 12 AM to 11 PM (24 hours) */
    background-image: repeating-linear-gradient(0deg, #f1f5f9, #f1f5f9 1px, transparent 1px, transparent 35px);
}

.zt-week-day-column:last-child {
    border-right: none;
}

.zt-week-day-column.today-col {
    background-color: #f0f9ff22;
}

/* Event Bar inside Week View (Image 2 Replica) */
.zt-week-event-bar {
    position: absolute;
    border-radius: 0;
    padding: 3px 5px;
    font-size: 10px;
    font-weight: 500;
    line-height: 1.2;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    box-sizing: border-box;
    z-index: 2;
    cursor: default;
}

.zt-week-event-bar:hover {
    z-index: 5;
    opacity: 1 !important;
}

/* Red Now Indicator Line on Wednesday Column (Image 2) */
.zt-week-now-line {
    position: absolute;
    height: 2px;
    background: #ef4444;
    left: 0;
    right: 0;
    z-index: 10;
    pointer-events: none;
}

/* ========================================================= */
/* DAILY VIEW STYLES (Image 3 Replica)                       */
/* ========================================================= */
.zt-daily-grid-wrap {
    flex: 1;
    display: flex;
    overflow: hidden;
    position: relative;
    min-height: 0;
}

.zt-daily-scroll-body {
    flex: 1;
    display: flex;
    overflow-y: auto;
    position: relative;
    min-height: 0;
}

.zt-daily-time-col {
    width: 60px;
    flex-shrink: 0;
    border-right: 1px solid #e2e8f0;
    background: #ffffff;
}

.zt-daily-hour-slot {
    height: 35px;
    border-bottom: 1px solid #f1f5f9;
    box-sizing: border-box;
    font-size: 10px;
    color: #64748b;
    text-align: right;
    padding-right: 8px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
}

.zt-daily-lanes-area, .zt-daily-lanes-wrap {
    flex: 1;
    display: flex;
    position: relative;
    height: calc(35px * 24); /* 12 AM to 11 PM (24 hours) */
    background-image: repeating-linear-gradient(0deg, #f1f5f9, #f1f5f9 1px, transparent 1px, transparent 35px);
}

.zt-daily-track {
    flex: 1;
    position: relative;
    height: 100%;
}

/* Event Block in Daily View */
.zt-daily-event-block {
    position: absolute;
    left: 4px;
    right: 4px;
    border-radius: 0;
    padding: 6px 8px;
    font-size: 11px;
    font-weight: 500;
    box-sizing: border-box;
    overflow: hidden;
    z-index: 2;
    line-height: 1.3;
}

/* Full Width Red Now Line across Daily View (Image 3) */
.zt-timeline-now-line {
    position: absolute;
    height: 2px;
    background: #ef4444;
    left: 0;
    right: 0;
    z-index: 10;
    pointer-events: none;
}

/* Floating Action Chat Button matching Image 1, 2, 3 */
.zt-floating-chat-wrap {
    position: absolute;
    bottom: 16px;
    right: 18px;
    z-index: 40;
}
.zt-floating-chat-btn {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #059669;
    color: #ffffff;
    border: none;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: transform .15s ease, background-color .15s ease;
}
.zt-floating-chat-btn:hover {
    background: #047857;
    transform: scale(1.05);
}

/* Modal Styles */
.zt-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.zt-modal-dialog {
    background: #ffffff;
    border-radius: 12px;
    width: 680px;
    max-width: 95vw;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zt-modal-header {
    padding: 16px 20px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-modal-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
}

.zt-modal-close-btn {
    background: none;
    border: none;
    font-size: 22px;
    color: #64748b;
    cursor: pointer;
}

.zt-modal-body {
    padding: 18px 20px;
}

.zt-modal-footer {
    padding: 14px 20px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    background: #f8fafc;
}

.zt-form-group {
    margin-bottom: 14px;
}

.zt-form-label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    margin-bottom: 5px;
}

.zt-input {
    width: 100%;
    height: 38px;
    padding: 6px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    outline: none;
    box-sizing: border-box;
}

.zt-input:focus {
    border-color: #059669;
}

.zt-btn-add-slot {
    background: #ecfdf5;
    color: #047857;
    border: 1px dashed #059669;
    border-radius: 4px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.zt-btn-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #475569;
    padding: 8px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.zt-btn-save-schedule {
    background: #059669;
    color: #ffffff;
    border: none;
    padding: 8px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

/* Assign Displays Modal Styles */
.zt-scope-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    background: #ffffff;
    cursor: pointer;
    transition: all 0.15s;
    user-select: none;
}
.zt-scope-pill.active {
    background: #059669;
    border-color: #059669;
    color: #ffffff;
}
.zt-scope-pill input {
    display: none;
}
.zt-btn-text-link {
    background: none;
    border: none;
    color: #059669;
    font-size: 11.5px;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
}
.zt-btn-text-link:hover {
    text-decoration: underline;
}
.zt-assign-screen-row:hover {
    background: #f8fafc;
}

/* Floating Toast Notification */
.zt-toast {
    position: fixed;
    top: 24px;
    right: 24px;
    background: #0f172a;
    color: #ffffff;
    padding: 12px 20px;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.25);
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 9999;
    animation: ztSlideIn 0.25s ease-out;
}
.zt-toast.success {
    background: #065f46;
    border: 1px solid #10b981;
}
@keyframes ztSlideIn {
    from { transform: translateY(-20px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
</style>

{{-- JAVASCRIPT: Complete Master-Detail & Month/Week/Daily Scheduling Logic --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    function formatClock12(value) {
        const raw = String(value || '').trim();
        const match = raw.match(/^(\d{1,2}):(\d{2})/);
        if (!match) return raw;
        let hour = parseInt(match[1], 10);
        const minute = match[2];
        if (Number.isNaN(hour)) return raw;
        const period = hour < 12 ? 'AM' : 'PM';
        hour = hour % 12 || 12;
        return `${String(hour).padStart(2, '0')}:${minute} ${period}`;
    }

    // Current Active Date
    const baseDate = new Date();
    let activeDate = new Date(baseDate);

    let activeTab = 'week'; // 'daily', 'week', 'month'
    let currentSelectedSchedule = null;
    let selectedScheduleRows = [];
    let inspectorFilter = 'all';
    let lastSelectionKey = '';
    const availablePlaylists = @json($playlists->map(fn($p) => ['id' => $p->id, 'name' => $p->name]));

    // DOM Elements
    const searchInput = document.getElementById('schedule-search-input');
    const tableBody = document.getElementById('schedule-table-body');
    const rows = document.querySelectorAll('.zt-schedule-tr');
    const selectAllCb = document.getElementById('select-all-schedules');
    const bulkDeleteForm = document.getElementById('bulk-delete-form');
    const bulkDeleteInputs = document.getElementById('bulk-delete-inputs');

    const panelEmpty = document.getElementById('panel-empty-state');
    const panelSelected = document.getElementById('panel-selected-state');
    const inspectorTitle = document.getElementById('inspector-title');
    const inspectorUpdated = document.getElementById('inspector-updated');
    const inspectorTv = document.getElementById('inspector-tv');
    const filterWrap = document.getElementById('inspector-filter-wrap');
    const filterSelect = document.getElementById('inspector-schedule-filter');
    const colorLegend = document.getElementById('inspector-color-legend');
    const inspectorActions = document.getElementById('inspector-actions');
    const dotsBtn = document.getElementById('inspector-dots-btn');
    const dropdown = document.getElementById('inspector-dropdown');
    const dropdownDeleteForm = document.getElementById('dropdown-delete-form');
    const dropdownAssignBtn = document.getElementById('dropdown-assign-btn');

    const repTabs = document.querySelectorAll('.zt-rep-tab');
    const viewMonth = document.getElementById('view-month');
    const viewWeek = document.getElementById('view-week');
    const viewDaily = document.getElementById('view-daily');

    // Month View Elements
    const monthTitleLabel = document.getElementById('month-title-label');
    const monthPrevBtn = document.getElementById('month-prev-btn');
    const monthNextBtn = document.getElementById('month-next-btn');
    const monthCurrentBtn = document.getElementById('month-current-btn');
    const monthColsContainer = document.getElementById('month-cols-container');

    // Week View Elements
    const weekTitleLabel = document.getElementById('week-title-label');
    const weekPrevBtn = document.getElementById('week-prev-btn');
    const weekNextBtn = document.getElementById('week-next-btn');
    const weekCurrentBtn = document.getElementById('week-current-btn');
    const weekHeaderRow = document.getElementById('week-header-row');
    const weekTimeCol = document.getElementById('week-time-col');
    const weekDaysContainer = document.getElementById('week-days-container');

    // Daily View Elements
    const dailyTitleLabel = document.getElementById('daily-title-label');
    const dailyPrevBtn = document.getElementById('daily-prev-btn');
    const dailyNextBtn = document.getElementById('daily-next-btn');
    const dailyTodayBtn = document.getElementById('daily-today-btn');
    const dailyTimeCol = document.getElementById('daily-time-col');
    const dailyTrackSingle = document.getElementById('daily-track-single');
    const dailyNowIndicator = document.getElementById('daily-now-indicator');

    // Modal Elements
    const scheduleModal = document.getElementById('schedule-modal');
    const btnOpenAddModal = document.getElementById('btn-open-add-modal');
    const btnCloseModal = document.getElementById('btn-close-modal');
    const btnCancelModal = document.getElementById('btn-cancel-modal');
    const btnAddSlot = document.getElementById('btn-add-slot');
    const slotsContainer = document.getElementById('modal-slots-container');
    const scheduleForm = document.getElementById('schedule-form');
    const formMethod = document.getElementById('schedule-form-method');
    const modalHeading = document.getElementById('modal-heading');
    const modalName = document.getElementById('modal-schedule-name');
    const modalDisplayCount = document.getElementById('modal-display-count');

    // Palettes matching Screenshots & User-Friendly Multiple Playlists differentiation
    const colorStyles = {
        '#fef08a': { bg: '#fef08a', border: '#fde047', text: '#713f12' }, // Warm Yellow (CMN - LAN - MENU)
        '#b4a08c': { bg: '#b4a08c', border: '#9e8975', text: '#262626' }, // Warm Taupe (NIT-DEFAULT - SWEET)
        '#bfa084': { bg: '#bfa084', border: '#a88d73', text: '#ffffff' }, // Brown/Taupe (Breakfast)
        '#d6c7b2': { bg: '#d6c7b2', border: '#c4b39b', text: '#3e2723' }, // Taupe
        '#7dd3fc': { bg: '#7dd3fc', border: '#38bdf8', text: '#047857' }, // Sky/Cyan (Lunch)
        '#fca5a5': { bg: '#fca5a5', border: '#f87171', text: '#991b1b' }, // Coral/Pink (Dinner)
        '#a7f3d0': { bg: '#a7f3d0', border: '#6ee7b7', text: '#065f46' }, // Mint Green
        '#e9d5ff': { bg: '#e9d5ff', border: '#d8b4fe', text: '#6b21a8' }, // Purple
        '#fed7aa': { bg: '#fed7aa', border: '#fdba74', text: '#9a3412' }, // Orange
        '#bfdbfe': { bg: '#bfdbfe', border: '#93c5fd', text: '#1e40af' }, // Blue
    };

    const FRIENDLY_PALETTES = [
        { bg: '#fef08a', border: '#fde047', text: '#713f12' }, // Warm Yellow
        { bg: '#b4a08c', border: '#9e8975', text: '#262626' }, // Taupe
        { bg: '#bae6fd', border: '#7dd3fc', text: '#047857' }, // Sky blue
        { bg: '#d9f99d', border: '#bef264', text: '#365314' }, // Fresh lime
        { bg: '#fed7aa', border: '#fdba74', text: '#7c2d12' }, // Peach orange
        { bg: '#e9d5ff', border: '#d8b4fe', text: '#581c87' }, // Lavender
        { bg: '#fbcfe8', border: '#f472b6', text: '#831843' }, // Rose pink
        { bg: '#a7f3d0', border: '#6ee7b7', text: '#065f46' }, // Mint
    ];

    function getColorStyle(hex) {
        if (!hex) return colorStyles['#7dd3fc'];
        return colorStyles[hex] || { bg: hex, border: hex, text: '#1e293b' };
    }

    function getItemColor(item, idx = 0) {
        if (item && item.color && colorStyles[item.color]) {
            return { ...colorStyles[item.color], text: item.text_color || colorStyles[item.color].text };
        }
        if (item && item.color) {
            return { bg: item.color, border: item.color, text: item.text_color || '#262626' };
        }
        return FRIENDLY_PALETTES[idx % FRIENDLY_PALETTES.length];
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function itemStyle(item, idx) {
        if (currentSelectedSchedule && currentSelectedSchedule.multi && item && item.schedule_color_index !== undefined && item.schedule_color_index !== null) {
            return FRIENDLY_PALETTES[item.schedule_color_index % FRIENDLY_PALETTES.length];
        }
        return getItemColor(item, idx);
    }

    function itemLane(item) {
        if (!currentSelectedSchedule || !currentSelectedSchedule.multi) {
            return { index: 0, count: 1 };
        }
        return {
            index: Number(item.lane_index) || 0,
            count: Math.max(1, Number(item.lane_count) || 1),
        };
    }

    function itemCalendarLabel(item) {
        if (currentSelectedSchedule && currentSelectedSchedule.multi) {
            return item.schedule_name || item.name || 'Schedule';
        }
        return item.name || '';
    }

    function itemCalendarTitle(item) {
        const time = `${formatClock12(item.start_time)} - ${formatClock12(item.end_time)}`;
        if (currentSelectedSchedule && currentSelectedSchedule.multi) {
            return `${item.schedule_name || 'Schedule'} · ${item.name || 'Slot'} (${time})`;
        }
        return `${item.name || 'Slot'} (${time})`;
    }

    // ------------------------------------------------------------------------
    // Search Filtering
    // ------------------------------------------------------------------------
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            rows.forEach(row => {
                const name = (row.dataset.name || '').toLowerCase();
                if (name.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }

    // ------------------------------------------------------------------------
    // Selection & Checkbox Logic
    // ------------------------------------------------------------------------
    function getCheckedRows() {
        return Array.from(document.querySelectorAll('.zt-schedule-cb:checked')).map(cb => cb.closest('.zt-schedule-tr'));
    }

    function updateDeleteButtonAndInspector() {
        const checked = getCheckedRows();
        
        // Show/hide Delete button in action bar (Screenshot 2 Replica)
        if (checked.length > 0) {
            bulkDeleteForm.style.display = 'block';
            bulkDeleteInputs.innerHTML = '';
            checked.forEach(r => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = r.dataset.id;
                bulkDeleteInputs.appendChild(input);
            });
        } else {
            bulkDeleteForm.style.display = 'none';
        }

        // Master-Detail Inspector Panel
        const key = checked.map(r => r.dataset.id).join(',');
        if (key !== lastSelectionKey) {
            inspectorFilter = 'all';
            lastSelectionKey = key;
        }

        if (checked.length === 0) {
            showEmptyInspector();
        } else {
            selectedScheduleRows = checked.map(rowToSchedule);
            panelEmpty.style.display = 'none';
            panelSelected.style.display = 'flex';
            syncFilterOptions();
            paintInspector();
        }

        // Highlight active row
        rows.forEach(r => {
            const cb = r.querySelector('.zt-schedule-cb');
            if (cb && cb.checked) {
                r.classList.add('active-row');
            } else {
                r.classList.remove('active-row');
            }
        });
    }

    // Row Click Handler: clicking a row checks it and highlights it
    rows.forEach(row => {
        row.addEventListener('click', function (e) {
            const cb = this.querySelector('.zt-schedule-cb');
            if (e.target !== cb) {
                // If not clicking checkbox directly, make this the single checked item
                rows.forEach(r => {
                    const otherCb = r.querySelector('.zt-schedule-cb');
                    if (otherCb) otherCb.checked = false;
                });
                cb.checked = true;
            }
            updateDeleteButtonAndInspector();
        });

        const cb = row.querySelector('.zt-schedule-cb');
        if (cb) {
            cb.addEventListener('change', function () {
                updateDeleteButtonAndInspector();
            });
        }
    });

    if (selectAllCb) {
        selectAllCb.addEventListener('change', function () {
            const isChecked = this.checked;
            document.querySelectorAll('.zt-schedule-cb').forEach(cb => {
                cb.checked = isChecked;
            });
            updateDeleteButtonAndInspector();
        });
    }

    // ------------------------------------------------------------------------
    // Inspector Display Logic
    // ------------------------------------------------------------------------
    function showEmptyInspector() {
        currentSelectedSchedule = null;
        selectedScheduleRows = [];
        panelEmpty.style.display = 'flex';
        panelSelected.style.display = 'none';
        if (filterWrap) filterWrap.style.display = 'none';
        if (colorLegend) {
            colorLegend.style.display = 'none';
            colorLegend.innerHTML = '';
        }
    }

    function rowToSchedule(row) {
        let items = [];
        try {
            items = JSON.parse(row.dataset.items || '[]');
        } catch (e) {
            items = [];
        }

        let screens = [];
        try {
            screens = JSON.parse(row.dataset.screens || '[]');
        } catch (e) {
            screens = [];
        }

        return {
            id: row.dataset.id,
            name: row.dataset.name,
            displayCount: row.dataset.displayCount,
            screens: screens,
            defaultPlaylistId: row.dataset.defaultPlaylistId,
            updated: row.dataset.updated,
            destroyUrl: row.dataset.destroyUrl,
            assignUrl: row.dataset.assignUrl,
            assignedScreensUrl: row.dataset.assignedScreensUrl,
            items: items,
        };
    }

    function syncFilterOptions() {
        if (!filterWrap || !filterSelect) return;
        if (selectedScheduleRows.length < 2) {
            filterWrap.style.display = 'none';
            return;
        }

        filterWrap.style.display = 'block';
        const previous = inspectorFilter;
        filterSelect.innerHTML = '';
        const allOpt = document.createElement('option');
        allOpt.value = 'all';
        allOpt.textContent = 'All';
        filterSelect.appendChild(allOpt);
        selectedScheduleRows.forEach(sched => {
            const opt = document.createElement('option');
            opt.value = String(sched.id);
            opt.textContent = sched.name;
            filterSelect.appendChild(opt);
        });
        filterSelect.value = previous;
        if (filterSelect.value !== previous) {
            inspectorFilter = 'all';
            filterSelect.value = 'all';
        }
    }

    function renderColorLegend() {
        if (!colorLegend) return;
        colorLegend.innerHTML = '';
        colorLegend.style.display = 'flex';
        selectedScheduleRows.forEach((sched, idx) => {
            const style = FRIENDLY_PALETTES[idx % FRIENDLY_PALETTES.length];
            const chip = document.createElement('span');
            chip.className = 'zt-legend-chip';
            const swatch = document.createElement('span');
            swatch.className = 'zt-legend-swatch';
            swatch.style.background = style.bg;
            swatch.style.border = '1px solid ' + style.border;
            const text = document.createElement('span');
            text.textContent = sched.name;
            chip.appendChild(swatch);
            chip.appendChild(text);
            colorLegend.appendChild(chip);
        });
    }

    function paintInspector() {
        const many = selectedScheduleRows.length > 1;
        const showAll = many && inspectorFilter === 'all';

        if (showAll) {
            const laneCount = selectedScheduleRows.length;
            const items = [];
            selectedScheduleRows.forEach((sched, idx) => {
                (sched.items || []).forEach(item => {
                    items.push(Object.assign({}, item, {
                        schedule_name: sched.name,
                        schedule_color_index: idx,
                        lane_index: idx,
                        lane_count: laneCount,
                    }));
                });
            });
            currentSelectedSchedule = {
                id: 'all',
                name: 'All',
                multi: true,
                items: items,
                updated: selectedScheduleRows.length + ' schedules',
            };
            inspectorTitle.textContent = 'All';
            inspectorUpdated.textContent = currentSelectedSchedule.updated;
            paintInspectorTv(null);
            if (inspectorActions) inspectorActions.style.display = 'none';
            renderColorLegend();
        } else {
            const active = selectedScheduleRows.find(sched => String(sched.id) === String(inspectorFilter)) || selectedScheduleRows[selectedScheduleRows.length - 1];
            currentSelectedSchedule = Object.assign({}, active, { multi: false });
            inspectorTitle.textContent = active.name;
            inspectorUpdated.textContent = active.updated;
            paintInspectorTv(active);
            if (dropdownDeleteForm) dropdownDeleteForm.action = active.destroyUrl;
            if (dropdownAssignBtn) dropdownAssignBtn.href = 'javascript:void(0);';
            if (inspectorActions) inspectorActions.style.display = '';
            if (colorLegend) {
                colorLegend.style.display = 'none';
                colorLegend.innerHTML = '';
            }
        }

        renderCurrentView();
    }

    // Three dots menu toggle
    if (dotsBtn && dropdown) {
        dotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
        });

        document.addEventListener('click', function () {
            dropdown.style.display = 'none';
        });
    }

    if (filterSelect) {
        filterSelect.addEventListener('change', function () {
            inspectorFilter = this.value || 'all';
            if (selectedScheduleRows.length) paintInspector();
        });
    }

    // ------------------------------------------------------------------------
    // Tab Switching: Daily | Week | Month
    // ------------------------------------------------------------------------
    repTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            repTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            activeTab = this.dataset.view;

            viewMonth.style.display = activeTab === 'month' ? 'flex' : 'none';
            viewWeek.style.display = activeTab === 'week' ? 'flex' : 'none';
            viewDaily.style.display = activeTab === 'daily' ? 'flex' : 'none';

            renderCurrentView();
        });
    });

    function renderCurrentView() {
        if (!currentSelectedSchedule) return;

        if (activeTab === 'month') {
            renderMonthView();
        } else if (activeTab === 'week') {
            renderWeekView();
        } else if (activeTab === 'daily') {
            renderDailyView();
        }
    }

    // ------------------------------------------------------------------------
    // MONTH VIEW (Image 1 Replica: Calendar Month Grid with Weeks Rows)
    // ------------------------------------------------------------------------
    function renderMonthView() {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        monthTitleLabel.textContent = `${monthNames[activeDate.getMonth()]} ${activeDate.getFullYear()}`;

        monthColsContainer.innerHTML = '';

        const year = activeDate.getFullYear();
        const month = activeDate.getMonth();

        // Calculate grid start from Sunday of the week containing day 1
        const firstDayOfMonth = new Date(year, month, 1);
        const startCal = new Date(year, month, 1 - firstDayOfMonth.getDay());

        // Calculate grid end on Saturday of the week containing the last day
        const lastDayOfMonth = new Date(year, month + 1, 0);
        const endCal = new Date(year, month + 1, (6 - lastDayOfMonth.getDay()));

        let curDate = new Date(startCal);
        const rawItems = currentSelectedSchedule ? (currentSelectedSchedule.items || []) : [];
        // In Image 1, CMN - LAN - MENU (15:00) is first, NIT-DEFAULT - SWEET (09:00) is second
        const items = [...rawItems].sort((a, b) => (b.start_time || '').localeCompare(a.start_time || ''));

        while (curDate <= endCal) {
            const weekRow = document.createElement('div');
            weekRow.className = 'zt-month-week-row';

            for (let d = 0; d < 7; d++) {
                const cellDate = new Date(curDate);
                const dayOfWeek = cellDate.getDay();
                const isWeekend = (dayOfWeek === 0 || dayOfWeek === 6);
                const isToday = cellDate.toDateString() === baseDate.toDateString();
                const isCurrentMonth = cellDate.getMonth() === month;

                const dayCell = document.createElement('div');
                dayCell.className = `zt-month-day-cell ${isToday ? 'today-cell' : ''} ${!isCurrentMonth ? 'other-month' : ''}`;

                // Header for Day Number (red for Sunday/Saturday, blue circle badge for Today)
                const cellHeader = document.createElement('div');
                cellHeader.className = 'zt-day-cell-header';

                if (isToday) {
                    cellHeader.innerHTML = `<span class="zt-day-num-badge">${cellDate.getDate()}</span>`;
                } else {
                    cellHeader.innerHTML = `<span class="zt-day-num ${isWeekend ? 'weekend-num' : ''}">${cellDate.getDate()}</span>`;
                }
                dayCell.appendChild(cellHeader);

                // Container for Event Cards (Image 1 stacked playlist blocks)
                const cardsWrap = document.createElement('div');
                cardsWrap.className = 'zt-day-cell-cards';

                items.forEach((item, idx) => {
                    const style = itemStyle(item, idx);
                    const card = document.createElement('div');
                    card.className = 'zt-month-card';
                    card.style.backgroundColor = style.bg;
                    card.style.border = `1px solid ${style.border}`;
                    card.style.color = style.text;
                    card.title = itemCalendarTitle(item);

                    const repeatText = item.repeat_label || (item.repeat === 'weekdays' ? 'Weekdays' : 'All days');
                    const detail = currentSelectedSchedule && currentSelectedSchedule.multi
                        ? `${item.name || 'Slot'} · ${formatClock12(item.start_time)} - ${formatClock12(item.end_time)}`
                        : `${formatClock12(item.start_time)} - ${formatClock12(item.end_time)} (${repeatText})`;

                    card.innerHTML = `
                        <div class="zt-card-title">${escapeHtml(itemCalendarLabel(item))}</div>
                        <div class="zt-card-sub">${escapeHtml(detail)}</div>
                    `;
                    cardsWrap.appendChild(card);
                });

                dayCell.appendChild(cardsWrap);
                weekRow.appendChild(dayCell);

                curDate.setDate(curDate.getDate() + 1);
            }

            monthColsContainer.appendChild(weekRow);
        }

        // Allow scrolling through the whole month
        setTimeout(() => {
            if (monthColsContainer) monthColsContainer.scrollTop = 0;
        }, 10);
    }

    monthPrevBtn.addEventListener('click', function () {
        activeDate.setMonth(activeDate.getMonth() - 1);
        renderMonthView();
    });

    monthNextBtn.addEventListener('click', function () {
        activeDate.setMonth(activeDate.getMonth() + 1);
        renderMonthView();
    });

    monthCurrentBtn.addEventListener('click', function () {
        activeDate = new Date(baseDate);
        renderMonthView();
    });

    // ------------------------------------------------------------------------
    // WEEK VIEW (12 AM to 11 PM, Timings Marked with Colors, Red Now Line on Wednesday)
    // ------------------------------------------------------------------------
    function getWeekRange(date) {
        const d = new Date(date);
        const day = d.getDay(); // 0 is Sunday
        const diff = d.getDate() - day; // Sunday of this week
        const start = new Date(d.setDate(diff));
        const end = new Date(start);
        end.setDate(start.getDate() + 6);
        return { start, end };
    }

    function renderWeekView() {
        const { start, end } = getWeekRange(activeDate);
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        weekTitleLabel.textContent = `${monthNames[start.getMonth()]} ${start.getDate()} - ${monthNames[end.getMonth()]} ${end.getDate()}, ${end.getFullYear()}`;

        // Build Header Row (Sunday to Saturday, 14 WED highlighted with light blue #cde7f9)
        weekHeaderRow.querySelectorAll('.zt-week-day-cell').forEach(el => el.remove());
        const dayAbbrs = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];

        for (let i = 0; i < 7; i++) {
            const curDay = new Date(start);
            curDay.setDate(start.getDate() + i);

            const isToday = curDay.toDateString() === baseDate.toDateString();

            const cell = document.createElement('div');
            cell.className = `zt-week-day-cell ${isToday ? 'today-cell' : ''}`;
            cell.innerHTML = `
                <div class="zt-week-day-num">${curDay.getDate()}</div>
                <div class="zt-week-day-name">${dayAbbrs[i]}</div>
            `;
            weekHeaderRow.appendChild(cell);
        }

        // Build Time Column: 12 AM to 11 PM (24 hours)
        weekTimeCol.innerHTML = '';
        const startHour = 0;
        const totalHours = 24;
        const hourHeight = 35; // 35px per hour (compact blocks)

        for (let h = startHour; h < startHour + totalHours; h++) {
            const slot = document.createElement('div');
            slot.className = 'zt-week-hour-slot';
            const suffix = h < 12 ? 'AM' : 'PM';
            const displayH = h === 0 ? 12 : (h > 12 ? h - 12 : h);
            slot.textContent = `${displayH} ${suffix}`;
            weekTimeCol.appendChild(slot);
        }

        // Build 7 Day Columns
        weekDaysContainer.innerHTML = '';

        for (let i = 0; i < 7; i++) {
            const curDay = new Date(start);
            curDay.setDate(start.getDate() + i);
            const isToday = curDay.toDateString() === baseDate.toDateString();

            const dayCol = document.createElement('div');
            dayCol.className = `zt-week-day-column ${isToday ? 'today-col' : ''}`;

            const items = currentSelectedSchedule ? (currentSelectedSchedule.items || []) : [];
            items.forEach((item, idx) => {
                const [sH, sM] = item.start_time.split(':').map(Number);
                const [eH, eM] = item.end_time.split(':').map(Number);

                const top = Math.max(0, (sH + sM / 60 - startHour) * hourHeight);
                const height = Math.max(20, (eH + eM / 60 - (sH + sM / 60)) * hourHeight);

                const style = itemStyle(item, idx);
                const lane = itemLane(item);

                const bar = document.createElement('div');
                bar.className = 'zt-week-event-bar';
                bar.style.top = `${top}px`;
                bar.style.height = `${height}px`;
                bar.style.left = `calc(${(100 / lane.count) * lane.index}% + 1px)`;
                bar.style.width = `calc(${100 / lane.count}% - 2px)`;
                bar.style.backgroundColor = style.bg;
                bar.style.border = 'none';
                bar.style.borderRadius = '0';
                bar.style.color = style.text;

                const label = document.createElement('div');
                label.style.fontWeight = '500';
                label.style.fontSize = '10px';
                label.style.color = style.text;
                label.style.overflow = 'hidden';
                label.style.textOverflow = 'ellipsis';
                label.style.whiteSpace = 'nowrap';
                label.textContent = itemCalendarLabel(item);
                bar.appendChild(label);
                bar.title = itemCalendarTitle(item);
                dayCol.appendChild(bar);
            });

            // Red Line Indicator for Current Time on Today
            if (isToday) {
                const nowLine = document.createElement('div');
                nowLine.className = 'zt-week-now-line';
                const now = new Date();
                const curH = now.getHours();
                const curM = now.getMinutes();
                const curS = now.getSeconds();
                const nowTop = (curH + curM / 60 + curS / 3600 - startHour) * hourHeight;
                nowLine.style.top = `${nowTop}px`;
                nowLine.style.height = '2px';
                nowLine.style.backgroundColor = '#ef4444';
                nowLine.style.left = '0';
                nowLine.style.right = '0';
                nowLine.style.position = 'absolute';
                nowLine.style.zIndex = '15';
                dayCol.appendChild(nowLine);
            }

            weekDaysContainer.appendChild(dayCol);
        }

        // Align scroll position to 12 AM so user can scroll 12 AM to 11 PM
        setTimeout(() => {
            const scrollBody = document.getElementById('week-scroll-body');
            if (scrollBody) scrollBody.scrollTop = 0;
        }, 10);
    }

    weekPrevBtn.addEventListener('click', function () {
        activeDate.setDate(activeDate.getDate() - 7);
        renderWeekView();
    });

    weekNextBtn.addEventListener('click', function () {
        activeDate.setDate(activeDate.getDate() + 7);
        renderWeekView();
    });

    weekCurrentBtn.addEventListener('click', function () {
        activeDate = new Date(baseDate);
        renderWeekView();
    });

    // ------------------------------------------------------------------------
    // DAILY VIEW (12 AM to 11 PM, Full Width Time Blocks, Red Now Line)
    // ------------------------------------------------------------------------
    function renderDailyView() {
        const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        dailyTitleLabel.textContent = activeDate.toLocaleDateString('en-US', options);

        // Build Daily Time Column: 12 AM to 11 PM (24 hours)
        dailyTimeCol.innerHTML = '';
        const startHour = 0;
        const totalHours = 24;
        const hourHeight = 35; // 35px per hour (compact blocks)

        for (let h = startHour; h < startHour + totalHours; h++) {
            const slot = document.createElement('div');
            slot.className = 'zt-daily-hour-slot';
            const suffix = h < 12 ? 'AM' : 'PM';
            const displayH = h === 0 ? 12 : (h > 12 ? h - 12 : h);
            slot.textContent = `${displayH} ${suffix}`;
            dailyTimeCol.appendChild(slot);
        }

        // Single full-width lane matching Image 3
        if (dailyTrackSingle) {
            dailyTrackSingle.innerHTML = '';

            const items = currentSelectedSchedule ? (currentSelectedSchedule.items || []) : [];
            items.forEach((item, idx) => {
                const [sH, sM] = item.start_time.split(':').map(Number);
                const [eH, eM] = item.end_time.split(':').map(Number);

                const top = Math.max(0, (sH + sM / 60 - startHour) * hourHeight);
                const height = Math.max(22, (eH + eM / 60 - (sH + sM / 60)) * hourHeight);

                const style = itemStyle(item, idx);
                const lane = itemLane(item);

                const block = document.createElement('div');
                block.className = 'zt-daily-event-block';
                block.style.top = `${top}px`;
                block.style.height = `${height}px`;
                block.style.backgroundColor = style.bg;
                block.style.border = 'none';
                block.style.borderRadius = '0';
                block.style.color = style.text;
                block.style.left = `calc(${(100 / lane.count) * lane.index}% + 2px)`;
                block.style.width = `calc(${100 / lane.count}% - 4px)`;
                block.style.right = 'auto';

                const label = document.createElement('div');
                label.style.fontWeight = '500';
                label.style.fontSize = '11px';
                label.style.color = style.text;
                label.style.padding = '2px 4px';
                label.textContent = itemCalendarLabel(item);
                block.appendChild(label);
                block.title = itemCalendarTitle(item);
                dailyTrackSingle.appendChild(block);
            });
        }

        // Red Now Line Indicator spanning full width across Daily View (updates with real time)
        const now = new Date();
        const curH = now.getHours();
        const curM = now.getMinutes();
        const curS = now.getSeconds();
        if (curH >= startHour && curH < startHour + totalHours) {
            dailyNowIndicator.style.display = 'block';
            const nowTop = (curH + curM / 60 + curS / 3600 - startHour) * hourHeight;
            dailyNowIndicator.style.top = `${nowTop}px`;
            dailyNowIndicator.style.height = '2px';
            dailyNowIndicator.style.backgroundColor = '#ef4444';
            dailyNowIndicator.style.zIndex = '15';
        } else {
            dailyNowIndicator.style.display = 'none';
        }

        // Scroll to 12 AM (top) so full 12 AM to 11 PM is scrollable
        setTimeout(() => {
            const scrollBody = document.getElementById('daily-scroll-body');
            if (scrollBody) scrollBody.scrollTop = 0;
        }, 10);
    }

    dailyPrevBtn.addEventListener('click', function () {
        activeDate.setDate(activeDate.getDate() - 1);
        renderDailyView();
    });

    dailyNextBtn.addEventListener('click', function () {
        activeDate.setDate(activeDate.getDate() + 1);
        renderDailyView();
    });

    dailyTodayBtn.addEventListener('click', function () {
        activeDate = new Date(baseDate);
        renderDailyView();
    });

    // ------------------------------------------------------------------------
    // Modal: Add / Edit Schedule
    // ------------------------------------------------------------------------
    function openModal(schedule = null) {
        slotsContainer.innerHTML = '';
        const modalDefaultPlaylist = document.getElementById('modal-default-playlist');
        if (schedule) {
            modalHeading.textContent = 'Edit Schedule';
            scheduleForm.action = `/schedules/${schedule.id}`;
            formMethod.value = 'PUT';
            modalName.value = schedule.name;
            const assignedCount = parseInt(schedule.displayCount, 10);
            modalDisplayCount.value = Number.isFinite(assignedCount) ? assignedCount : 0;
            if (modalDefaultPlaylist) modalDefaultPlaylist.value = schedule.defaultPlaylistId || '';

            if (schedule.items && schedule.items.length > 0) {
                schedule.items.forEach(it => addSlotRow(it));
            } else {
                addSlotRow();
            }
        } else {
            modalHeading.textContent = 'Add Schedule';
            scheduleForm.action = '{{ route("schedules.store") }}';
            formMethod.value = 'POST';
            modalName.value = '';
            modalDisplayCount.value = 0;
            if (modalDefaultPlaylist) modalDefaultPlaylist.value = '';

            const firstPl = availablePlaylists.length > 0 ? availablePlaylists[0].id : '';
            const secondPl = availablePlaylists.length > 1 ? availablePlaylists[1].id : firstPl;
            addSlotRow({ name: 'Default Playback', start_time: '06:00', end_time: '22:00', color: '#fef08a', track: 1, playlist_id: firstPl });
            addSlotRow({ name: 'Special Menu Slot', start_time: '12:00', end_time: '15:00', color: '#7dd3fc', track: 2, playlist_id: secondPl });
        }
        scheduleModal.style.display = 'flex';
    }

    function closeModal() {
        scheduleModal.style.display = 'none';
    }

    if (btnOpenAddModal) btnOpenAddModal.addEventListener('click', () => openModal(null));
    if (btnCloseModal) btnCloseModal.addEventListener('click', closeModal);
    if (btnCancelModal) btnCancelModal.addEventListener('click', closeModal);

    // ------------------------------------------------------------------------
    // Assign Displays Modal Logic
    // ------------------------------------------------------------------------
    const assignModal = document.getElementById('assign-displays-modal');
    const assignForm = document.getElementById('assign-displays-form');
    const btnCloseAssignModal = document.getElementById('btn-close-assign-modal');
    const btnCancelAssignModal = document.getElementById('btn-cancel-assign-modal');
    const assignScheduleNameTag = document.getElementById('assign-schedule-name-tag');
    const assignSlotCountBadge = document.getElementById('assign-slot-count-badge');
    const assignZoneFilter = document.getElementById('assign-zone-filter');
    const assignBranchFilter = document.getElementById('assign-branch-filter');
    const assignScreenSearch = document.getElementById('assign-screen-search');
    const assignSelectedCount = document.getElementById('assign-selected-count');
    const assignScreensListSection = document.getElementById('assign-screens-list-section');
    const assignBroadScopeNotice = document.getElementById('assign-broad-scope-notice');
    const assignModalBody = assignForm?.querySelector('.zt-modal-body');
    const assignSubmitButton = document.getElementById('btn-submit-assign');
    let assignedScreensRequest;

    function closeAssignDisplaysModal() {
        assignedScreensRequest?.abort();
        if (assignModal) assignModal.style.display = 'none';
    }

    if (btnCloseAssignModal) btnCloseAssignModal.addEventListener('click', closeAssignDisplaysModal);
    if (btnCancelAssignModal) btnCancelAssignModal.addEventListener('click', closeAssignDisplaysModal);

    window.closeAssignDisplaysModal = closeAssignDisplaysModal;

    const assignZoneWrap = document.getElementById('assign-zone-wrap');
    const assignBranchWrap = document.getElementById('assign-branch-wrap');
    const assignCascadeRow = document.getElementById('assign-cascade-row');
    const assignZoneReq = document.getElementById('assign-zone-req');
    const assignBranchReq = document.getElementById('assign-branch-req');

    window.handleAssignScopeChange = function (scope) {
        document.querySelectorAll('#assign-displays-modal .zt-scope-pill').forEach(pill => pill.classList.remove('active'));
        const activePill = document.getElementById(`pill-scope-${scope}`);
        if (activePill) activePill.classList.add('active');

        // Select Displays: branch + that branch's displays.
        // Entire Branch: branch only. Entire Zone: zone only.
        const showZone = scope === 'zone';
        const showBranch = scope === 'branch' || scope === 'screens';
        const showScreens = scope === 'screens';

        if (assignZoneWrap) assignZoneWrap.style.display = showZone ? 'block' : 'none';
        if (assignBranchWrap) assignBranchWrap.style.display = showBranch ? 'block' : 'none';
        if (assignCascadeRow) {
            assignCascadeRow.style.display = (showZone || showBranch) ? 'grid' : 'none';
            assignCascadeRow.style.gridTemplateColumns = '1fr';
        }

        if (assignZoneFilter) {
            assignZoneFilter.disabled = !showZone;
            assignZoneFilter.required = showZone;
            if (!showZone) assignZoneFilter.value = '';
            const zonePlaceholder = assignZoneFilter.querySelector('option[value=""]');
            if (zonePlaceholder) zonePlaceholder.textContent = 'Select a zone';
        }
        if (assignBranchFilter) {
            assignBranchFilter.disabled = !showBranch;
            assignBranchFilter.required = scope === 'branch';
            if (!showBranch) assignBranchFilter.value = '';
            const branchPlaceholder = assignBranchFilter.querySelector('option[value=""]');
            if (branchPlaceholder) {
                branchPlaceholder.textContent = scope === 'branch' ? 'Select a branch' : 'All Branches';
            }
        }

        if (assignZoneReq) assignZoneReq.style.display = showZone ? 'inline' : 'none';
        if (assignBranchReq) assignBranchReq.style.display = scope === 'branch' ? 'inline' : 'none';

        if (assignScreensListSection) assignScreensListSection.style.display = showScreens ? 'block' : 'none';

        document.querySelectorAll('.assign-screen-cb').forEach(cb => {
            cb.disabled = !showScreens;
        });
        if (showScreens) {
            applyScheduleLocks(assignModal ? assignModal.dataset.scheduleId : '');
        }

        if (assignBroadScopeNotice) {
            if (scope === 'branch') {
                assignBroadScopeNotice.style.display = 'block';
                assignBroadScopeNotice.textContent = 'Every display in this branch must be free, or already on this schedule. A display with a different schedule blocks the assignment.';
            } else if (scope === 'zone') {
                assignBroadScopeNotice.style.display = 'block';
                assignBroadScopeNotice.textContent = 'Every display in this zone must be free, or already on this schedule. A display with a different schedule blocks the assignment.';
            } else {
                assignBroadScopeNotice.style.display = 'none';
            }
        }

        if (typeof window.filterAssignScreens === 'function') {
            window.filterAssignScreens();
        }
    };

    window.filterAssignScreens = function () {
        const zoneVal = assignZoneFilter ? assignZoneFilter.value : '';
        const branchVal = assignBranchFilter ? assignBranchFilter.value : '';
        const searchTxt = (assignScreenSearch ? assignScreenSearch.value : '').toLowerCase().trim();

        // Cascade branch options based on zone
        if (assignBranchFilter) {
            Array.from(assignBranchFilter.options).forEach(opt => {
                if (!opt.value) return;
                const optZone = opt.getAttribute('data-zone');
                if (!zoneVal || optZone === zoneVal) {
                    opt.style.display = '';
                } else {
                    opt.style.display = 'none';
                    if (opt.selected) assignBranchFilter.value = '';
                }
            });
        }

        const screenRows = document.querySelectorAll('.zt-assign-screen-row');
        screenRows.forEach(r => {
            const rZone = r.getAttribute('data-zone-id') || '';
            const rBranch = r.getAttribute('data-branch-id') || '';
            const rText = r.getAttribute('data-text') || '';

            const matchesZone = !zoneVal || rZone === zoneVal;
            const matchesBranch = !branchVal || rBranch === branchVal;
            const matchesText = !searchTxt || rText.includes(searchTxt);
            r.style.display = matchesZone && matchesBranch && matchesText ? 'flex' : 'none';
        });
        window.updateAssignSelectedCount();
    };

    window.toggleSelectAllAssignScreens = function (select) {
        const screenRows = document.querySelectorAll('.zt-assign-screen-row');
        screenRows.forEach(r => {
            if (r.style.display !== 'none') {
                const cb = r.querySelector('.assign-screen-cb');
                if (cb && !cb.disabled) cb.checked = select;
            }
        });
        window.updateAssignSelectedCount();
    };

    window.updateAssignSelectedCount = function () {
        if (assignForm && assignSelectedCount) {
            assignSelectedCount.textContent = assignForm.querySelectorAll('.assign-screen-cb:enabled:checked').length;
        }
    };

    function showScheduleToast(message, isSuccess = true) {
        const toast = document.createElement('div');
        toast.className = `zt-toast ${isSuccess ? 'success' : ''}`;
        toast.innerHTML = `
            <span style="font-size: 16px;">${isSuccess ? '✓' : 'ℹ'}</span>
            <span>${message}</span>
        `;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    function scheduleIdsOnRow(row) {
        try {
            return JSON.parse(row.dataset.scheduleIds || '[]').map(id => String(id));
        } catch (e) {
            return [];
        }
    }

    function scheduleNamesOnRow(row) {
        try {
            return JSON.parse(row.dataset.scheduleNames || '[]');
        } catch (e) {
            return [];
        }
    }

    function applyScheduleLocks(scheduleId) {
        document.querySelectorAll('.zt-assign-screen-row').forEach(row => {
            const ids = scheduleIdsOnRow(row);
            const names = scheduleNamesOnRow(row);
            const others = [];
            ids.forEach((id, index) => {
                if (id !== String(scheduleId)) others.push(names[index] || 'another schedule');
            });
            const locked = others.length > 0;
            const own = ids.includes(String(scheduleId));
            const cb = row.querySelector('.assign-screen-cb');
            const lock = row.querySelector('.assign-screen-lock');
            row.classList.toggle('is-locked', locked);
            if (cb) {
                cb.disabled = locked;
                if (locked) cb.checked = false;
            }
            if (lock) {
                lock.classList.toggle('is-own', !locked && own);
                if (locked) {
                    lock.hidden = false;
                    lock.textContent = 'On ' + others[0];
                } else if (own) {
                    lock.hidden = false;
                    lock.textContent = 'This schedule';
                } else {
                    lock.hidden = true;
                    lock.textContent = '';
                }
            }
        });
    }

    function tvBadgeText(count) {
        count = parseInt(count, 10) || 0;
        if (!count) return 'Not assigned';
        return 'Assigned · ' + count + (count === 1 ? ' TV' : ' TVs');
    }

    function tvStatusText(schedule) {
        const count = parseInt(schedule && schedule.displayCount, 10) || 0;
        const screens = Array.isArray(schedule && schedule.screens) ? schedule.screens : [];
        if (!count) return 'Not assigned to a TV';
        if (!screens.length) {
            return count === 1 ? 'Assigned to 1 TV' : 'Assigned to ' + count + ' TVs';
        }
        // Keep inspector header short so the calendar stays fully scrollable.
        if (screens.length > 6) {
            return 'Assigned · ' + screens.length + ' TVs — ' + screens.slice(0, 4).join(', ') + ', …';
        }
        return 'On ' + screens.join(', ');
    }

    function tvStatusTitle(schedule) {
        const count = parseInt(schedule && schedule.displayCount, 10) || 0;
        const screens = Array.isArray(schedule && schedule.screens) ? schedule.screens : [];
        if (!count) return 'Not assigned to a TV';
        if (screens.length) return 'On ' + screens.join(', ');
        return count === 1 ? 'Assigned to 1 TV' : 'Assigned to ' + count + ' TVs';
    }

    function paintInspectorTv(schedule) {
        if (!inspectorTv) return;
        if (!schedule) {
            inspectorTv.textContent = '—';
            inspectorTv.removeAttribute('title');
            return;
        }
        inspectorTv.textContent = tvStatusText(schedule);
        inspectorTv.title = tvStatusTitle(schedule);
    }

    function paintTvBadge(tr, count, screens) {
        if (!tr) return;
        tr.dataset.displayCount = String(count);
        tr.dataset.screens = JSON.stringify(screens || []);
        const badge = tr.querySelector('.zt-tv-badge');
        if (!badge) return;
        badge.textContent = tvBadgeText(count);
        badge.classList.toggle('is-on', count > 0);
        badge.classList.toggle('is-off', count < 1);
        badge.title = count > 0 ? ('On ' + (screens || []).join(', ')) : 'Not assigned to a TV';
    }

    function syncScreenOwnership(scheduleId, scheduleName, selectedIds) {
        const selected = new Set((selectedIds || []).map(id => String(id)));
        document.querySelectorAll('.zt-assign-screen-row').forEach(row => {
            const ids = scheduleIdsOnRow(row);
            const names = scheduleNamesOnRow(row);
            const keepIds = [];
            const keepNames = [];
            ids.forEach((id, index) => {
                if (id === String(scheduleId)) return;
                keepIds.push(Number(id));
                keepNames.push(names[index] || 'Schedule');
            });
            if (selected.has(String(row.dataset.screenId))) {
                keepIds.push(Number(scheduleId));
                keepNames.push(scheduleName || 'Schedule');
            }
            row.dataset.scheduleIds = JSON.stringify(keepIds);
            row.dataset.scheduleNames = JSON.stringify(keepNames);
        });
    }

    function openAssignDisplaysModal(schedule) {
        if (!schedule) return;

        if (assignModal) assignModal.dataset.scheduleId = schedule.id;

        if (assignForm) {
            assignForm.action = schedule.assignUrl || `/schedules/${schedule.id}/assign-displays`;
        }

        if (assignScheduleNameTag) {
            assignScheduleNameTag.textContent = schedule.name || 'Schedule';
        }

        const slotCount = (schedule.items && schedule.items.length) ? schedule.items.length : 0;
        if (assignSlotCountBadge) {
            assignSlotCountBadge.textContent = `${slotCount} Slot${slotCount === 1 ? '' : 's'}`;
        }

        // Reset scope to 'screens'
        const screensRadio = document.querySelector('input[name="scope"][value="screens"]');
        if (screensRadio) screensRadio.checked = true;
        window.handleAssignScopeChange('screens');

        // Reset filters
        if (assignZoneFilter) assignZoneFilter.value = '';
        if (assignBranchFilter) assignBranchFilter.value = '';
        if (assignScreenSearch) assignScreenSearch.value = '';
        window.filterAssignScreens();

        // Clear all checkboxes first, then lock displays that already have another schedule
        document.querySelectorAll('.assign-screen-cb').forEach(cb => cb.checked = false);
        applyScheduleLocks(schedule.id);
        window.updateAssignSelectedCount();

        // Fetch currently assigned screens for this schedule
        const fetchUrl = schedule.assignedScreensUrl || `/schedules/${schedule.id}/assigned-screens`;
        assignedScreensRequest?.abort();
        assignedScreensRequest = new AbortController();
        const { signal } = assignedScreensRequest;
        if (assignModalBody) assignModalBody.inert = true;
        if (assignSubmitButton) assignSubmitButton.disabled = true;
        fetch(fetchUrl, {
            signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Could not load assigned displays.');
            return res.json();
        })
        .then(data => {
            if (signal.aborted) return;
            if (!Array.isArray(data?.screen_ids)) {
                throw new Error('Could not read assigned displays.');
            }
            data.screen_ids.forEach(id => {
                const cb = document.querySelector(`.assign-screen-cb[value="${id}"]`);
                if (cb && !cb.disabled) cb.checked = true;
            });
            window.updateAssignSelectedCount();
            if (assignModalBody) assignModalBody.inert = false;
            if (assignSubmitButton) assignSubmitButton.disabled = false;
        })
        .catch(err => {
            if (!signal.aborted) showScheduleToast('Could not load assigned displays. Close and reopen the dialog to retry.', false);
        });

        if (assignModal) assignModal.style.display = 'flex';
    }

    if (dropdownAssignBtn) {
        dropdownAssignBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (dropdown) dropdown.style.display = 'none';
            if (currentSelectedSchedule) {
                openAssignDisplaysModal(currentSelectedSchedule);
            }
        });
    }

    if (assignForm) {
        assignForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (assignSubmitButton?.disabled) return;

            const scopeRadio = document.querySelector('input[name="scope"]:checked');
            const scope = scopeRadio ? scopeRadio.value : 'screens';

            if (scope === 'screens') {
                const checked = assignForm.querySelectorAll('.assign-screen-cb:enabled:checked');
                if (checked.length === 0) {
                    alert('Please select at least one display to assign this schedule.');
                    return;
                }
            } else if (scope === 'branch') {
                if (!assignBranchFilter || !assignBranchFilter.value) {
                    alert('Please select a branch to broadcast this schedule to.');
                    return;
                }
            } else if (scope === 'zone') {
                if (!assignZoneFilter || !assignZoneFilter.value) {
                    alert('Please select a zone to broadcast this schedule to.');
                    return;
                }
            }

            const submitBtn = assignSubmitButton;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Assigning...';
            }

            const formData = new FormData(assignForm);

            fetch(assignForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(res => res.json().then(data => ({ ok: res.ok, data })).catch(() => ({ ok: res.ok, data: {} })))
            .then(({ ok, data }) => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Assign to Displays';
                }

                if (ok && (data.status === 'success' || data.success)) {
                    closeAssignDisplaysModal();
                    showScheduleToast(data.message || 'Schedule assigned to displays successfully!', true);

                    const labels = (data.screens || []).map(screen => screen.code || screen.name).filter(Boolean);
                    if (currentSelectedSchedule) {
                        currentSelectedSchedule.displayCount = data.display_count;
                        currentSelectedSchedule.screens = labels;
                        const tr = document.querySelector(`.zt-schedule-tr[data-id="${currentSelectedSchedule.id}"]`);
                        paintTvBadge(tr, parseInt(data.display_count, 10) || 0, labels);
                        if (String(currentSelectedSchedule.id) !== 'all') {
                            paintInspectorTv(currentSelectedSchedule);
                        }
                        syncScreenOwnership(currentSelectedSchedule.id, currentSelectedSchedule.name, data.screen_ids || []);
                    }
                } else {
                    alert(data.message || 'Could not assign schedule to displays.');
                }
            })
            .catch(err => {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = 'Assign to Displays';
                }
                console.error('Assign display error:', err);
                alert('An error occurred while assigning displays. Please try again.');
            });
        });
    }


    function parseFlexibleTime(value) {
        const raw = String(value || '').trim().toUpperCase().replace(/\./g, ':').replace(/\s+/g, ' ');
        let match = raw.match(/^(\d{1,2})(?::(\d{2}))?\s*(AM|PM)$/);
        if (match) {
            let hour = parseInt(match[1], 10);
            const minute = match[2] === undefined ? 0 : parseInt(match[2], 10);
            if (hour < 1 || hour > 12 || minute > 59) return null;
            const period = match[3];
            let hour24 = hour % 12;
            if (period === 'PM') hour24 += 12;
            return {
                storage: `${String(hour24).padStart(2, '0')}:${String(minute).padStart(2, '0')}`,
                display: `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')} ${period}`,
            };
        }
        match = raw.match(/^(\d{1,2}):(\d{2})(?::\d{2})?$/);
        if (match) {
            const hour24 = parseInt(match[1], 10);
            const minute = parseInt(match[2], 10);
            if (hour24 > 23 || minute > 59) return null;
            const period = hour24 < 12 ? 'AM' : 'PM';
            let hour12 = hour24 % 12;
            if (hour12 === 0) hour12 = 12;
            return {
                storage: `${String(hour24).padStart(2, '0')}:${String(minute).padStart(2, '0')}`,
                display: `${String(hour12).padStart(2, '0')}:${String(minute).padStart(2, '0')} ${period}`,
            };
        }
        return null;
    }

    function bindSlotTime(input, hidden) {
        input.addEventListener('input', function () {
            const parsed = parseFlexibleTime(input.value);
            if (parsed) {
                input.style.borderColor = '';
                hidden.value = parsed.storage;
            }
        });
        input.addEventListener('blur', function () {
            const parsed = parseFlexibleTime(input.value);
            if (!parsed) {
                input.style.borderColor = '#ef4444';
                return;
            }
            input.style.borderColor = '';
            input.value = parsed.display;
            hidden.value = parsed.storage;
        });
    }

    let slotCounter = 0;
    function addSlotRow(data = {}) {
        const id = slotCounter++;
        const row = document.createElement('div');
        row.className = 'zt-slot-row';
        row.style.cssText = 'background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px; display: flex; flex-direction: column; gap: 8px;';

        const playlistVal = data.playlist_id || '';
        const existingName = String(data.name || '').trim();
        const selectedPlaylist = availablePlaylists.find(p => String(p.id) === String(playlistVal));
        const existingNameIsPlaylist = availablePlaylists.some(p => p.name === existingName);
        // Older saved slots can still carry the previous playlist's name. If a
        // slot name matches a playlist name, keep it aligned with its selected playlist.
        const nameVal = selectedPlaylist && (!existingName || (existingNameIsPlaylist && existingName !== selectedPlaylist.name))
            ? selectedPlaylist.name
            : (existingName || 'New Time Slot');
        const startParsed = parseFlexibleTime(data.start_time || '06:00') || parseFlexibleTime('06:00 AM');
        const endParsed = parseFlexibleTime(data.end_time || '22:00') || parseFlexibleTime('10:00 PM');
        const colorVal = data.color || '#7dd3fc';
        const trackVal = data.track || 1;

        row.innerHTML = `
            <div style="display: flex; gap: 8px; align-items: center;">
                <input type="text" name="items[${id}][name]" value="${escapeHtml(nameVal)}" placeholder="Slot Name (e.g. Breakfast 6-10 AM)" class="zt-input" style="flex: 1;" required>
                <select name="items[${id}][color]" class="zt-input" style="width: 110px;">
                    <option value="#fef08a" ${colorVal === '#fef08a' ? 'selected' : ''}>🟡 Yellow</option>
                    <option value="#bfa084" ${colorVal === '#bfa084' ? 'selected' : ''}>🟤 Brown</option>
                    <option value="#7dd3fc" ${colorVal === '#7dd3fc' ? 'selected' : ''}>🔵 Cyan</option>
                    <option value="#fca5a5" ${colorVal === '#fca5a5' ? 'selected' : ''}>🔴 Coral</option>
                    <option value="#a7f3d0" ${colorVal === '#a7f3d0' ? 'selected' : ''}>🟢 Green</option>
                    <option value="#e9d5ff" ${colorVal === '#e9d5ff' ? 'selected' : ''}>🟣 Purple</option>
                </select>
                <button type="button" class="zt-remove-slot-btn" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;">&times;</button>
            </div>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 170px; display: flex; align-items: center; gap: 6px; font-size: 12px; color: #475569;">
                    <span style="font-weight: 600;">Playlist:</span>
                    <select name="items[${id}][playlist_id]" class="zt-input" style="flex: 1; height: 32px; font-size: 12px;">
                        <option value="">-- Choose Playlist --</option>
                        ${availablePlaylists.map(p => `<option value="${p.id}" ${playlistVal == p.id ? 'selected' : ''}>${escapeHtml(p.name)}</option>`).join('')}
                    </select>
                </div>
                <div style="display: flex; align-items: center; gap: 4px; font-size: 12px; color: #64748b;">
                    <span>Start:</span>
                    <input type="text" class="zt-input zt-slot-time-text" value="${startParsed.display}" placeholder="hh:mm AM" autocomplete="off" title="Type a 12-hour time, for example 09:30 AM" style="width: 112px; height: 32px;" required>
                    <input type="hidden" name="items[${id}][start_time]" value="${startParsed.storage}">
                </div>
                <div style="display: flex; align-items: center; gap: 4px; font-size: 12px; color: #64748b;">
                    <span>End:</span>
                    <input type="text" class="zt-input zt-slot-time-text" value="${endParsed.display}" placeholder="hh:mm AM" autocomplete="off" title="Type a 12-hour time, for example 06:00 PM" style="width: 112px; height: 32px;" required>
                    <input type="hidden" name="items[${id}][end_time]" value="${endParsed.storage}">
                </div>
                <input type="hidden" name="items[${id}][track]" value="${trackVal || 1}">
            </div>
        `;

        const timeInputs = row.querySelectorAll('.zt-slot-time-text');
        timeInputs.forEach(input => {
            bindSlotTime(input, input.nextElementSibling);
        });

        const playlistSelect = row.querySelector(`select[name="items[${id}][playlist_id]"]`);
        const nameInput = row.querySelector(`input[name="items[${id}][name]"]`);
        playlistSelect?.addEventListener('change', function () {
            const selectedName = this.selectedOptions[0]?.textContent?.trim();
            if (this.value && selectedName) {
                nameInput.value = selectedName;
            }
        });

        row.querySelector('.zt-remove-slot-btn').addEventListener('click', function () {
            row.remove();
        });

        slotsContainer.appendChild(row);
    }

    if (btnAddSlot) {
        btnAddSlot.addEventListener('click', function () {
            addSlotRow();
        });
    }

    if (scheduleForm) {
        scheduleForm.addEventListener('submit', function (e) {
            let valid = true;
            scheduleForm.querySelectorAll('.zt-slot-time-text').forEach(input => {
                const parsed = parseFlexibleTime(input.value);
                const hidden = input.nextElementSibling;
                if (!parsed) {
                    valid = false;
                    input.style.borderColor = '#ef4444';
                    return;
                }
                input.style.borderColor = '';
                input.value = parsed.display;
                if (hidden) hidden.value = parsed.storage;
            });
            if (!valid) {
                e.preventDefault();
                alert('Enter start and end times in 12-hour format, for example 09:30 AM.');
            }
        });
    }

    // ------------------------------------------------------------------------
    // Show empty inspector initially - checkboxes unselected by default
    // ------------------------------------------------------------------------
    showEmptyInspector();
    if (bulkDeleteForm) bulkDeleteForm.style.display = 'none';

    // Dynamic Live Interval: updates red line position as time moves (every 10s)
    function updateScheduleLiveNowLines() {
        const now = new Date();
        const curH = now.getHours();
        const curM = now.getMinutes();
        const curS = now.getSeconds();
        const startHour = 0;
        const hourHeight = 35;
        const nowTop = (curH + curM / 60 + curS / 3600 - startHour) * hourHeight;

        const weekLine = document.querySelector('.zt-week-now-line');
        if (weekLine) {
            weekLine.style.top = `${nowTop}px`;
        }
        if (dailyNowIndicator) {
            dailyNowIndicator.style.top = `${nowTop}px`;
        }
    }
    setInterval(updateScheduleLiveNowLines, 10000);
});
</script>
@endsection
