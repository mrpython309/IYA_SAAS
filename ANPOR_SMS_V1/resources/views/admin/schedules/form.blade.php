@extends('layouts.admin')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/studio-playback.css') }}?v={{ file_exists(public_path('css/studio-playback.css')) ? filemtime(public_path('css/studio-playback.css')) : time() }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/studio-stage.js') }}?v={{ file_exists(public_path('js/studio-stage.js')) ? filemtime(public_path('js/studio-stage.js')) : time() }}"></script>
@endpush

@section('title', $schedule->exists ? 'Edit Schedule' : 'Add Schedule')

@section('content')
<div class="zt-builder-container">
    @if ($errors->any())
        <div class="zt-form-error">{{ $errors->first() }}</div>
    @endif
    {{-- Form for Saving Schedule --}}
    <form id="schedule-builder-form" method="POST" action="{{ $schedule->exists ? route('schedules.update', $schedule) : route('schedules.store') }}">
        @csrf
        @if ($schedule->exists)
            @method('PUT')
        @endif

        {{-- Hidden Inputs for Form Submission --}}
        <input type="hidden" name="name" id="hidden-schedule-name" value="{{ old('name', $schedule->name ?: 'Untitled Schedule 1') }}">
        <input type="hidden" name="default_playlist_id" id="hidden-default-playlist-id" value="{{ old('default_playlist_id', $schedule->default_playlist_id) }}">
        <div id="hidden-items-container"></div>

        {{-- Split Two-Section Layout matching Screenshot 1 --}}
        <div class="zt-builder-split-wrap">

            {{-- ========================================================== --}}
            {{-- LEFT SECTION: Interactive Schedule Calendar Canvas (~70%)   --}}
            {{-- ========================================================== --}}
            <section class="zt-builder-left-card">

                {{-- Top Header Row: Back arrow, Schedule Name & Edit Pencil --}}
                <div class="zt-builder-top-bar">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <a href="{{ route('schedules.index') }}" class="zt-builder-back-btn" title="Back to Schedules">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="15 18 9 12 15 6"/>
                            </svg>
                        </a>
                        <div class="zt-name-editor-wrap">
                            <div class="zt-name-label">SCHEDULE NAME</div>
                            <div class="zt-name-display-row" id="title-display-mode">
                                <h1 class="zt-builder-title" id="display-schedule-title">{{ old('name', $schedule->name ?: 'Untitled Schedule 1') }}</h1>
                                <button type="button" class="zt-pencil-btn" id="btn-edit-title" title="Rename schedule">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                    </svg>
                                </button>
                            </div>
                            <div class="zt-name-edit-row" id="title-edit-mode" style="display: none;">
                                <input type="text" id="input-schedule-title" class="zt-inline-name-input" value="{{ old('name', $schedule->name ?: 'Untitled Schedule 1') }}">
                                <button type="button" class="zt-btn-ok-title" id="btn-save-title">OK</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- View Tabs: Daily | Week | Month (Week is active as shown in Screenshot 1) --}}
                <div class="zt-builder-tabs-bar">
                    <button type="button" class="zt-b-tab" data-view="daily">Daily</button>
                    <button type="button" class="zt-b-tab active" data-view="week">Week</button>
                    <button type="button" class="zt-b-tab" data-view="month">Month</button>
                </div>

                {{-- Navigation Subbar matching Screenshot 1 --}}
                <div class="zt-builder-subbar">
                    <div class="zt-b-nav-left">
                        <button type="button" class="zt-b-chevron" id="nav-prev-btn">&lt;</button>
                        <button type="button" class="zt-b-chevron" id="nav-next-btn">&gt;</button>
                        <span class="zt-b-date-pill" id="b-date-range-label">Oct 11 - Oct 17, 2026</span>
                    </div>
                    <button type="button" class="zt-b-btn-current" id="nav-current-btn">Current Week</button>
                </div>

                {{-- ====================================================== --}}
                {{-- CALENDAR CANVAS GRID AREA                              --}}
                {{-- ====================================================== --}}
                <div class="zt-builder-canvas-wrap">

                    {{-- 1. WEEK VIEW (Default view shown in Screenshot 1) --}}
                    <div id="canvas-week-view" class="zt-canvas-view" style="display: flex; flex-direction: column; flex: 1;">
                        {{-- Week Header Row --}}
                        <div class="zt-cw-header-row" id="cw-header-row">
                            <div class="zt-cw-tz-cell">
                                <div style="font-weight: 700; color: #1e293b; font-size: 11px;">GMT</div>
                                <div style="font-size: 10px; color: #64748b;">+05:30</div>
                            </div>
                            {{-- Day Cells: 11 SUN, 12 MON, ..., 14 WED (highlighted) generated by JS --}}
                        </div>

                        {{-- Week Scrollable Time Grid --}}
                        <div class="zt-cw-scroll-body" id="cw-scroll-body">
                            {{-- Time column on left: 12 AM to 11 PM --}}
                            <div class="zt-cw-time-col" id="cw-time-col"></div>

                            {{-- 7 Day Columns --}}
                            <div class="zt-cw-cols-wrap" id="cw-cols-wrap">
                                {{-- 7 Interactive columns where clicking any hour cell triggers modal --}}
                            </div>
                        </div>
                    </div>

                    {{-- 2. DAILY VIEW --}}
                    <div id="canvas-daily-view" class="zt-canvas-view" style="display: none; flex-direction: column; flex: 1;">
                        <div class="zt-cd-scroll-body" id="cd-scroll-body">
                            <div class="zt-cd-time-col" id="cd-time-col"></div>
                            <div class="zt-cd-lane-wrap" id="cd-lane-wrap"></div>
                        </div>
                    </div>

                    {{-- 3. MONTH VIEW --}}
                    <div id="canvas-month-view" class="zt-canvas-view" style="display: none; flex-direction: column; flex: 1;">
                        <div class="zt-cm-header-row">
                            <div>Sun</div><div>Mon</div><div>Tue</div><div>Wed</div><div>Thu</div><div>Fri</div><div>Sat</div>
                        </div>
                        <div class="zt-cm-body-grid" id="cm-body-grid"></div>
                    </div>

                </div>

                {{-- Bottom Canvas Footer with Action Buttons --}}
                <div class="zt-builder-footer-bar">
                    <button type="button" class="zt-btn-save-preview" id="btn-preview">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        Preview
                    </button>
                    <button type="submit" class="zt-btn-save" id="btn-save-schedule">
                        Save
                    </button>
                </div>

            </section>

            <aside class="zt-builder-right-card" aria-label="Items in schedule">
                <div class="zt-drawer-header">
                    <span class="zt-drawer-title">Items in schedule</span>
                    <button type="button" class="zt-btn-add-default" id="btn-open-default-modal">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>ADD DEFAULT PLAYLIST</span>
                    </button>
                </div>
                <div class="zt-default-banner-wrap" id="default-banner-wrap">
                    <button type="button" class="zt-default-banner-inner" id="default-playlist-banner">
                        <span id="default-banner-text">Click to add Default Playlist</span>
                    </button>
                </div>
                <p id="schedule-color-status" class="zt-schedule-color-status" role="status" hidden></p>
                <div class="zt-drawer-items-list" id="drawer-items-list">
                    <div id="drawer-empty-msg" hidden></div>
                </div>
            </aside>

        </div>
    </form>
</div>

{{-- ==================================================================== --}}
{{-- MODAL 1: "Edit Schedule Instance" Pop-up (Screenshot 2 Exact Replica)--}}
{{-- ==================================================================== --}}
<div class="zt-modal-backdrop" id="instance-modal" style="display: none;">
    <div class="zt-instance-dialog">

        {{-- Modal Title --}}
        <div class="zt-instance-header">
            <h3 class="zt-instance-title" id="instance-modal-heading">Edit Schedule Instance</h3>
        </div>

        <div class="zt-instance-body">

            {{-- 1. Select Playlist Input / Picker Card --}}
            <div class="zt-inst-field-wrap">
                <label class="zt-inst-lbl zt-inst-lbl-block" for="btn-choose-instance-playlist">Select Playlist</label>
                <div class="zt-playlist-select-box" id="btn-choose-instance-playlist">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                        <span id="selected-playlist-name" style="font-size: 13.5px; color: #1e293b; font-weight: 500;">Select Playlist</span>
                    </div>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2">
                        <polyline points="6 9 12 15 18 9"/>
                    </svg>
                </div>
                {{-- Hidden input for selected playlist id --}}
                <input type="hidden" id="modal-inst-playlist-id" value="">
                <input type="hidden" id="modal-inst-item-id" value="">
            </div>

            {{-- 2. First Start & First Stop Rows matching Image 1 --}}
            <div class="zt-inst-row">
                <label class="zt-inst-lbl">First Start :</label>
                <div class="zt-datetime-input-wrap">
                    <span class="zt-input-tiny-hint">Choose a date</span>
                    <div class="zt-datetime-box" onclick="openInstCalendar('start', this)">
                        <input type="text" id="modal-inst-start" class="zt-datetime-text-input" value="{{ now()->format('m/d/Y, h:i:00 A') }}" readonly>
                        <button type="button" class="zt-cal-icon-btn" aria-label="Open Calendar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="zt-inst-row">
                <label class="zt-inst-lbl">First Stop :</label>
                <div class="zt-datetime-input-wrap">
                    <span class="zt-input-tiny-hint">Choose a date</span>
                    <div class="zt-datetime-box" onclick="openInstCalendar('stop', this)">
                        <input type="text" id="modal-inst-stop" class="zt-datetime-text-input" value="{{ now()->addHour()->format('m/d/Y, h:i:00 A') }}" readonly>
                        <button type="button" class="zt-cal-icon-btn" aria-label="Open Calendar">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            {{-- 3. Repeat & Days Checkboxes (M T W T F S S) matching Image 1 --}}
            <div class="zt-inst-row" style="align-items: center; margin-top: 14px;">
                <label class="zt-inst-lbl">Repeat</label>
                <div style="flex: 1;">
                    <select id="modal-inst-repeat" class="zt-inst-select" style="width: 120px;">
                        <option value="never">Never</option>
                        <option value="daily" selected>Daily</option>
                        <option value="weekly">Weekly</option>
                    </select>
                </div>
            </div>

            {{-- Weekday checks. Shown only when Repeat is Weekly. --}}
            <div class="zt-days-selector-row" id="modal-inst-days-row" style="display: none;">
                @php
                    $weekDayLetters = ['M', 'T', 'W', 'T', 'F', 'S', 'S'];
                @endphp
                @foreach ($weekDayLetters as $idx => $letter)
                    <div class="zt-day-toggle-col">
                        <span class="zt-day-letter">{{ $letter }}</span>
                        <input type="checkbox" class="zt-inst-day-cb" value="{{ $idx + 1 }}" checked>
                    </div>
                @endforeach
            </div>

            {{-- Repeat Until stays hidden while Repeat forever is checked. Both hide when Repeat is Never. --}}
            <div id="modal-inst-repeat-end">
                <div class="zt-inst-row" id="modal-inst-until-row" style="margin-top: 14px; align-items: center; display: none;">
                    <label class="zt-inst-lbl">Repeat Until:</label>
                    <div class="zt-datetime-input-wrap">
                        <div class="zt-datetime-box" id="modal-inst-until-box" onclick="handleInstUntilClick(this)">
                            <input type="text" id="modal-inst-until" class="zt-datetime-text-input" placeholder="Repeat Until:" disabled readonly>
                            <button type="button" class="zt-cal-icon-btn" aria-label="Open Calendar">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div id="modal-inst-forever-row" style="display: flex; justify-content: flex-end; align-items: center; gap: 8px; margin-top: 6px;">
                    <label for="modal-inst-forever" style="font-size: 13px; color: #475569; cursor: pointer;">Repeat forever</label>
                    <input type="checkbox" id="modal-inst-forever" class="zt-inst-cb" checked>
                </div>
            </div>


        </div>

        {{-- Modal Actions: Cancel & Done --}}
        <div class="zt-instance-footer">
            <button type="button" class="zt-btn-inst-cancel" id="btn-cancel-instance">Cancel</button>
            <button type="button" class="zt-btn-inst-done" id="btn-done-instance">Done</button>
        </div>

    </div>
</div>

{{-- FLOATING INTERACTIVE CALENDAR & TIME PICKER (IMAGE 1 EXACT REPLICA) --}}
<div id="inst-calendar-picker-popup" class="zt-cal-popup" style="display: none;">
    <div class="zt-cal-pop-header">
        <div class="zt-cal-pop-month-wrap">
            <span id="inst-cal-pop-month-name" class="zt-cal-pop-month-title">OCT 2026</span>
            <span class="zt-cal-pop-arrow">▾</span>
        </div>
        <div class="zt-cal-pop-nav">
            <button type="button" class="zt-cal-pop-nav-btn" onclick="navInstCalMonth(-1)" title="Previous Month">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button type="button" class="zt-cal-pop-nav-btn" onclick="navInstCalMonth(1)" title="Next Month">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

    {{-- Weekdays Header S M T W T F S --}}
    <div class="zt-cal-pop-weekdays">
        <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
    </div>

    {{-- Calendar Grid (Populated via JS) --}}
    <div class="zt-cal-pop-grid" id="inst-cal-pop-grid"></div>

    {{-- Time Dropdowns (Select Option) & Save Button (12-hour clock with AM/PM) --}}
    <div class="zt-cal-pop-time-section">
        <div class="zt-time-dropdowns-wrap">
            <select id="inst-time-hour" class="zt-time-select" aria-label="Hour">
                @for ($h = 1; $h <= 12; $h++)
                    <option value="{{ sprintf('%02d', $h) }}">{{ sprintf('%02d', $h) }}</option>
                @endfor
            </select>
            <span class="zt-time-colon">:</span>
            <select id="inst-time-min" class="zt-time-select" aria-label="Minute">
                @for ($m = 0; $m < 60; $m++)
                    <option value="{{ sprintf('%02d', $m) }}">{{ sprintf('%02d', $m) }}</option>
                @endfor
            </select>
            <select id="inst-time-period" class="zt-time-select zt-time-period-select" aria-label="AM or PM">
                <option value="AM">AM</option>
                <option value="PM">PM</option>
            </select>
        </div>
        <button type="button" class="zt-cal-pop-save-btn" onclick="saveInstCalendar()">Save</button>
    </div>
</div>

{{-- ==================================================================== --}}
{{-- MODAL 2: Select Playlist Dropdown / Drawer Modal                     --}}
{{-- ==================================================================== --}}
<div class="zt-modal-backdrop" id="playlist-picker-modal" style="display: none; z-index: 1050;">
    <div class="zt-picker-dialog">
        <div class="zt-picker-header">
            <h4 style="margin: 0; font-size: 16px; font-weight: 700; color: #0f172a;" id="picker-modal-title">Select Playlist</h4>
            <button type="button" class="zt-modal-close-btn" id="btn-close-picker">&times;</button>
        </div>
        <div style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9;">
            <input type="text" id="picker-search-input" placeholder="Search playlist..." class="zt-input" style="height: 36px;">
        </div>
        <div class="zt-picker-list" id="picker-playlists-list">
            @forelse ($playlists as $pl)
                <div class="zt-picker-item" data-id="{{ $pl->id }}" data-name="{{ $pl->name }}">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div class="zt-picker-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2">
                                <polygon points="5 3 19 12 5 21 5 3"/>
                            </svg>
                        </div>
                        <div>
                            <div style="font-weight: 600; color: #1e293b; font-size: 13.5px;">{{ $pl->name }}</div>
                            <div style="font-size: 11px; color: #64748b;">{{ $pl->items->count() }} media items</div>
                        </div>
                    </div>
                    <button type="button" class="zt-btn-select-pl">Select</button>
                </div>
            @empty
                <div style="padding: 30px; text-align: center; color: #64748b;">No playlists found.</div>
            @endforelse
        </div>
    </div>
</div>

{{-- ==================================================================== --}}
{{-- MODAL 3: TV Screen Playback Preview Modal                            --}}
{{-- ==================================================================== --}}
<div class="zt-modal-backdrop" id="preview-modal" style="display: none; z-index: 1100;">
    <div class="zt-preview-dialog">
        <div class="zt-preview-header">
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="zt-preview-badge">LIVE SCHEDULE SIMULATOR</span>
                <span style="font-weight: 600; color: #ffffff;" id="preview-schedule-name">Untitled Schedule 1</span>
            </div>
            <button type="button" class="zt-modal-close-btn" style="color: #ffffff;" id="btn-close-preview">&times;</button>
        </div>
        <div class="zt-preview-stage">
            <div class="zt-tv-bezel">
                <div class="zt-tv-screen" id="tv-screen-content">
                    <img id="preview-media-img" alt="">
                    <video id="preview-media-video" autoplay playsinline></video>
                    <div id="preview-media-fallback">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="2" y="7" width="20" height="15" rx="2" ry="2"/>
                            <polyline points="17 2 12 7 7 2"/>
                        </svg>
                        <div style="margin-top: 12px; font-size: 14px; font-weight: 600;" id="preview-active-track">Playing Active Scheduled Instance</div>
                        <div style="font-size: 12px; color: #64748b; margin-top: 4px;" id="preview-active-time"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="zt-preview-hud" id="preview-media-hud"></div>
    </div>
</div>

{{-- STYLES: Zeetaminds Add Schedule Builder Aesthetics --}}
<style>
/* Page Layout */
.zt-builder-container {
    padding: 16px 20px;
    height: calc(var(--admin-viewport-height) - 65px);
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
}

.zt-form-error {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #991b1b;
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 12px;
    font-size: 13px;
    font-weight: 600;
}

#schedule-builder-form {
    flex: 1;
    min-height: 0;
    height: auto;
    display: flex;
    flex-direction: column;
}

.zt-builder-split-wrap {
    display: flex;
    gap: 16px;
    height: 100%;
    min-height: 0;
}

/* LEFT SECTION: Calendar Canvas Card (~70%) */
.zt-builder-left-card {
    flex: 1 1 auto;
    max-width: none;
    width: auto;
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

/* Top Name Bar matching Screenshot 1 */
.zt-builder-top-bar {
    padding: 14px 20px 10px 20px;
    border-bottom: 1px solid #f1f5f9;
}

.zt-builder-back-btn {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.15s;
}

.zt-builder-back-btn:hover {
    background: #f1f5f9;
}

.zt-name-editor-wrap {
    display: flex;
    flex-direction: column;
}

.zt-name-label {
    font-size: 9.5px;
    font-weight: 700;
    color: #64748b;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    margin-bottom: 2px;
}

.zt-name-display-row {
    display: flex;
    align-items: center;
    gap: 8px;
}

.zt-builder-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    letter-spacing: -0.2px;
}

.zt-pencil-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
}

.zt-pencil-btn:hover {
    background: #f1f5f9;
}

.zt-inline-name-input {
    font-size: 16px;
    font-weight: 600;
    color: #0f172a;
    border: 1px solid #059669;
    border-radius: 6px;
    padding: 4px 10px;
    outline: none;
}

.zt-btn-ok-title {
    background: #059669;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

/* Tabs Bar: Daily | Week | Month */
.zt-builder-tabs-bar {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}

.zt-b-tab {
    flex: 1;
    padding: 10px 16px;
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

.zt-b-tab:hover {
    color: #059669;
}

.zt-b-tab.active {
    color: #059669;
    border-bottom-color: #059669;
}

/* Subbar Navigation matching Screenshot 1 */
.zt-builder-subbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 18px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}

.zt-b-nav-left {
    display: flex;
    align-items: center;
    gap: 6px;
}

.zt-b-chevron {
    background: none;
    border: none;
    color: #64748b;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    padding: 2px 6px;
    border-radius: 4px;
}

.zt-b-chevron:hover {
    background: #f1f5f9;
    color: #059669;
}

.zt-b-date-pill {
    background: #ecfdf5;
    color: #059669;
    padding: 4px 12px;
    border-radius: 4px;
    font-size: 12.5px;
    font-weight: 600;
    margin-left: 4px;
}

.zt-b-btn-current {
    background: #ffffff;
    border: 1px solid #059669;
    color: #059669;
    padding: 4px 14px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}

.zt-b-btn-current:hover {
    background: #f0f9ff;
}

/* Calendar Canvas Area */
.zt-builder-canvas-wrap {
    flex: 1;
    overflow: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
    min-height: 0;
}

.zt-canvas-view {
    min-height: 0;
}

.zt-cw-header-row {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    flex-shrink: 0;
}

.zt-cw-tz-cell {
    width: 65px;
    padding: 6px 4px;
    text-align: center;
    border-right: 1px solid #f1f5f9;
    box-sizing: border-box;
}

.zt-cw-day-cell {
    flex: 1;
    padding: 6px 2px;
    text-align: center;
    border-right: 1px solid #f1f5f9;
    box-sizing: border-box;
}

.zt-cw-day-cell:last-child {
    border-right: none;
}

.zt-cw-day-cell.today-cell {
    background: #ecfdf5;
}

.zt-cw-day-num {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 1px;
}

.zt-cw-day-name {
    font-size: 10px;
    color: #64748b;
    font-weight: 600;
    text-transform: uppercase;
}

.zt-cw-scroll-body {
    flex: 1;
    display: flex;
    align-items: flex-start;
    overflow-y: auto;
    overflow-x: hidden;
    position: relative;
    min-height: 0;
    overscroll-behavior: contain;
}

.zt-cw-scroll-body::-webkit-scrollbar,
.zt-cd-scroll-body::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.zt-cw-scroll-body::-webkit-scrollbar-track,
.zt-cd-scroll-body::-webkit-scrollbar-track {
    background: #f8fafc;
}
.zt-cw-scroll-body::-webkit-scrollbar-thumb,
.zt-cd-scroll-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.zt-cw-scroll-body::-webkit-scrollbar-thumb:hover,
.zt-cd-scroll-body::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.zt-cw-time-col {
    width: 65px;
    flex: 0 0 65px;
    align-self: flex-start;
    height: calc(35px * 24);
    border-right: 1px solid #e2e8f0;
    background: #ffffff;
}

.zt-cw-hour-slot {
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

.zt-cw-cols-wrap {
    flex: 1 0 auto;
    align-self: flex-start;
    display: flex;
    position: relative;
    height: calc(35px * 24);
    min-height: calc(35px * 24);
    width: calc(100% - 65px);
}

.zt-cw-day-column {
    flex: 1;
    border-right: 1px solid #f1f5f9;
    position: relative;
    height: calc(35px * 24); /* 12 AM to 11 PM (24 hours) */
    background-image: repeating-linear-gradient(0deg, #f1f5f9, #f1f5f9 1px, transparent 1px, transparent 35px);
    cursor: pointer;
}

.zt-cw-day-column:last-child {
    border-right: none;
}

.zt-cw-day-column:hover {
    background-color: #fafafa44;
}

/* Event Bar inside Builder Calendar */
.zt-builder-event-block {
    position: absolute;
    border-radius: 4px;
    padding: 3px 6px;
    font-size: 10px;
    font-weight: 600;
    line-height: 1.2;
    box-sizing: border-box;
    overflow: hidden;
    z-index: 5;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
    transition: transform 0.1s, box-shadow 0.1s;
}

.zt-builder-event-block:hover {
    transform: scale(1.02);
    box-shadow: 0 3px 6px rgba(0, 0, 0, 0.12);
    z-index: 10;
}

/* Red Current Time Line Indicator matching Screenshot 1 */
.zt-now-red-line {
    position: absolute;
    height: 2px;
    background: #ef4444;
    left: 0;
    right: 0;
    z-index: 15;
    pointer-events: none;
}

/* Click and Drag Range Selection Box (Screenshot Exact Replica) */
.zt-drag-selection-box {
    position: absolute;
    background: rgba(167, 243, 208, 0.55);
    border: 1.5px solid #059669;
    border-radius: 4px;
    z-index: 30;
    pointer-events: none;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-drag-tooltip-pill {
    position: fixed;
    z-index: 80;
    background: #1e293b;
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 4px;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
    pointer-events: none;
    line-height: 1.2;
    letter-spacing: 0.2px;
}

/* Daily View Canvas Styles (Image 5 Replica) */
.zt-cd-scroll-body {
    flex: 1;
    display: flex;
    align-items: flex-start;
    overflow-y: auto;
    overflow-x: hidden;
    position: relative;
    background: #ffffff;
    min-height: 0;
    overscroll-behavior: contain;
}
.zt-cd-time-col {
    width: 65px;
    flex: 0 0 65px;
    align-self: flex-start;
    height: calc(35px * 24);
    border-right: 1px solid #e2e8f0;
    background: #ffffff;
}
.zt-cd-hour-slot {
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
.zt-cd-lane-wrap {
    flex: 1 0 auto;
    align-self: flex-start;
    position: relative;
    background: #ffffff;
    height: calc(35px * 24);
    min-height: calc(35px * 24);
    width: calc(100% - 65px);
}
.zt-cd-lane {
    width: 100%;
    position: relative;
    background-image: repeating-linear-gradient(0deg, #f1f5f9, #f1f5f9 1px, transparent 1px, transparent 35px);
    cursor: pointer;
}
.zt-cd-lane:hover {
    background-color: #fafafa44;
}
.zt-cd-now-line {
    position: absolute;
    height: 2px;
    background: #ef4444;
    left: 0;
    right: 0;
    z-index: 15;
    pointer-events: none;
}

/* Month View Canvas Styles (Image 4 Replica) */
.zt-cm-header-row {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
}
.zt-cm-header-row > div {
    padding: 10px 0;
    text-align: center;
    font-size: 12px;
    font-weight: 500;
    color: #64748b;
}
.zt-cm-body-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    grid-auto-rows: 1fr;
    flex: 1;
    min-height: 420px;
    background: #ffffff;
}
.zt-cm-day-cell {
    border-right: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    padding: 12px;
    box-sizing: border-box;
    background: #ffffff;
    user-select: none;
}
.zt-cm-day-cell:nth-child(7n) {
    border-right: none;
}
.zt-cm-day-num {
    font-size: 13.5px;
    font-weight: 500;
    color: #475569;
}
.zt-cm-day-cell.other-month .zt-cm-day-num {
    color: #cbd5e1;
}
.zt-cm-day-cell.is-sunday .zt-cm-day-num {
    color: #ef4444;
}
.zt-cm-day-cell.other-month.is-sunday .zt-cm-day-num {
    color: #fca5a5;
}
.zt-cm-day-cell.is-today-cell {
    background: #e8f8e8 !important; /* Soft mint green cell */
}
.zt-cm-day-cell.is-past {
    cursor: not-allowed;
    background: #f8fafc;
}
.zt-cm-day-cell.is-past .zt-cm-day-num {
    color: #cbd5e1;
}
.zt-cm-day-cell.is-past.is-sunday .zt-cm-day-num {
    color: #fca5a5;
}
.zt-cm-day-cell.is-selectable {
    cursor: pointer;
}
.zt-cm-day-cell.is-selectable:hover {
    background: #f0f9ff;
}
.zt-cm-day-cell.is-today-cell.is-selectable:hover {
    background: #e8f8e8 !important;
}
.zt-cm-today-badge {
    background: #059669;
    color: #ffffff;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 13px;
    box-shadow: 0 1px 3px rgba(2, 132, 199, 0.3);
}

/* Footer Action Bar matching Screenshot 1 */
.zt-builder-footer-bar {
    padding: 12px 20px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    background: #ffffff;
}

.zt-btn-save-preview {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #059669;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 18px;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.15s;
}

.zt-btn-save-preview:hover {
    background: #f0f9ff;
    border-color: #059669;
}

.zt-btn-save {
    background: #059669;
    color: #ffffff;
    border: none;
    font-size: 13px;
    font-weight: 600;
    padding: 8px 24px;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.15s;
}

.zt-btn-save:hover {
    background: #047857;
}

/* RIGHT SECTION: Drawer Card (~30%) */
.zt-builder-right-card {
    flex: 0 0 340px;
    width: 340px;
    min-width: 300px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    display: flex;
    flex-direction: column;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

.zt-drawer-header {
    padding: 14px 18px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-drawer-title {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}

.zt-btn-add-default {
    background: #059669;
    color: #ffffff;
    border: none;
    border-radius: 4px;
    padding: 7px 14px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.4px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: background 0.15s ease;
}

.zt-btn-add-default:hover {
    background: #047857;
}

/* Default Playlist Banner matching Screenshot */
.zt-default-banner-wrap {
    padding: 14px 18px;
    border-bottom: 1px solid #f1f5f9;
    display: block;
}

.zt-default-banner-inner {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    text-align: center;
    transition: border-color 0.15s, background 0.15s;
}

button.zt-default-banner-inner {
    width: 100%;
    font: inherit;
    cursor: pointer;
    color: #059669;
    font-size: 13.5px;
    font-weight: 500;
    font-style: italic;
}

.zt-default-banner-inner:hover {
    background: #ecfdf5;
    border-color: #059669;
}

.zt-default-banner-name {
    font-weight: 700;
    color: #059669;
    font-size: 14px;
    font-style: normal;
}

.zt-default-banner-sub {
    font-size: 12px;
    font-weight: 500;
    color: #64748b;
    margin-top: 3px;
    font-style: normal;
}

/* Drawer Items List */
.zt-drawer-items-list {
    flex: 1;
    overflow-y: auto;
    padding: 12px 16px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.zt-drawer-item-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
}

.zt-drawer-item-card:hover {
    border-color: #059669;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.06);
}

.zt-drawer-chip {
    background: #7dd3fc;
    border: none;
    border-radius: 6px;
    padding: 11px 12px;
    align-items: center;
    box-shadow: none;
    gap: 8px;
}

.zt-drawer-chip:hover {
    border: none;
    filter: brightness(0.97);
    box-shadow: none;
}

.zt-drawer-chip-main {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    flex: 1;
}

.zt-drawer-chip-icon {
    display: inline-flex;
    color: inherit;
    flex-shrink: 0;
}

.zt-drawer-chip-name {
    font-size: 13px;
    font-weight: 600;
    color: inherit;
    line-height: 1.3;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.zt-drawer-chip-remove {
    background: none;
    border: none;
    color: inherit;
    font-size: 16px;
    line-height: 1;
    cursor: pointer;
    padding: 0 2px;
    flex-shrink: 0;
}

.zt-schedule-color-input {
    flex: 0 0 30px;
    width: 30px;
    height: 26px;
    padding: 2px;
    border: 1px solid currentColor;
    border-radius: 4px;
    color: inherit;
    background: transparent;
    cursor: pointer;
}

.zt-schedule-color-status {
    margin: 4px 14px;
    font-size: 12px;
    color: #991b1b;
}

.zt-badge-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
    margin-top: 4px;
}

/* ==================================================================== */
/* MODAL: "Edit Schedule Instance" Pop-up (Screenshot 2 Exact Replica)  */
/* ==================================================================== */
.zt-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.zt-instance-dialog {
    background: #ffffff;
    border-radius: 14px;
    width: 480px;
    max-width: 95vw;
    box-shadow: 0 20px 35px rgba(0, 0, 0, 0.2);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zt-instance-header {
    padding: 18px 24px 12px 24px;
    text-align: center;
}

.zt-instance-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #1e293b;
}

.zt-instance-body {
    padding: 10px 24px 20px 24px;
    max-height: 75vh;
    overflow-y: auto;
}

.zt-inst-field-wrap {
    margin-bottom: 14px;
}

.zt-playlist-select-box {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 12px 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    transition: border-color 0.15s;
}

.zt-playlist-select-box:hover {
    border-color: #059669;
}

.zt-inst-row {
    display: flex;
    align-items: flex-start;
    margin-bottom: 12px;
    gap: 12px;
}

.zt-inst-lbl {
    width: 90px;
    flex-shrink: 0;
    font-size: 13px;
    color: #475569;
    font-weight: 500;
    padding-top: 6px;
}

.zt-inst-lbl-block {
    display: block;
    width: auto;
    padding-top: 0;
    margin-bottom: 6px;
}

.zt-datetime-input-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.zt-input-tiny-hint {
    font-size: 10px;
    color: #64748b;
    margin-bottom: 2px;
}

.zt-datetime-box {
    display: flex;
    align-items: center;
    border-bottom: 1px solid #94a3b8;
    background: transparent;
    cursor: pointer;
    padding-bottom: 2px;
}

.zt-datetime-box:hover {
    border-bottom-color: #059669;
}

.zt-datetime-text-input {
    flex: 1;
    border: none;
    outline: none;
    background: transparent;
    font-size: 13px;
    color: #1e293b;
    font-weight: 500;
    cursor: pointer;
    padding: 4px 0;
}

.zt-cal-icon-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2px 4px;
}

.zt-cal-icon-btn:hover {
    color: #059669;
}

/* Floating Calendar & Time Picker matching Image 1 */
.zt-cal-popup {
    position: fixed;
    width: min(320px, calc(100% - 20px));
    max-height: calc(var(--admin-viewport-height, 100vh) - 20px);
    overflow-y: auto;
    background: #ffffff;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.18), 0 1px 3px rgba(0, 0, 0, 0.08);
    border: 1px solid #e2e8f0;
    padding: 16px 14px 14px 14px;
    z-index: 9999;
    box-sizing: border-box;
    font-family: inherit;
}

.zt-cal-pop-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.zt-cal-pop-month-wrap {
    display: flex;
    align-items: center;
    gap: 4px;
    cursor: pointer;
}

.zt-cal-pop-month-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
    text-transform: uppercase;
}

.zt-cal-pop-arrow {
    font-size: 11px;
    color: #475569;
}

.zt-cal-pop-nav {
    display: flex;
    gap: 12px;
}

.zt-cal-pop-nav-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    padding: 2px 4px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-cal-pop-nav-btn:hover {
    color: #059669;
    background: #f1f5f9;
}

.zt-cal-pop-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 11.5px;
    font-weight: 500;
    color: #94a3b8;
    margin-bottom: 8px;
}

.zt-cal-pop-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    row-gap: 6px;
    column-gap: 2px;
    margin-bottom: 14px;
}

.zt-cal-lead-label {
    display: flex;
    align-items: center;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    padding-left: 4px;
}

.zt-cal-pop-day-cell {
    width: 32px;
    height: 32px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12.5px;
    font-weight: 500;
    color: #64748b;
    border-radius: 50%;
    cursor: pointer;
    transition: all .12s ease;
}

.zt-cal-pop-day-cell:hover {
    background: #f1f5f9;
    color: #1e293b;
}

/* User requirement: "and remove that blue outer circle mark only the present day initially!!" */
.zt-cal-pop-day-cell.selected {
    background: #059669;
    border: 2px solid #059669;
    color: #ffffff !important;
    font-weight: 700;
}

.zt-cal-pop-day-cell.is-disabled {
    color: #cbd5e1;
    cursor: not-allowed;
    pointer-events: none;
}

.zt-cal-pop-day-cell.is-disabled:hover {
    background: transparent;
    color: #cbd5e1;
}

.zt-cal-pop-time-section {
    border-top: 1px solid #e2e8f0;
    padding-top: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.zt-time-dropdowns-wrap {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 6px;
}

.zt-time-dropdowns-wrap .zt-time-select {
    width: auto;
    min-width: 54px;
    height: 38px;
    padding: 2px 8px;
    border: 1.5px solid #059669;
    border-radius: 6px;
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    background-color: #ffffff;
    cursor: pointer;
    text-align: center;
    outline: none;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.zt-time-select:focus {
    border-color: #047857;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.2);
}

.zt-time-dropdowns-wrap .zt-time-period-select {
    min-width: 66px;
    color: #059669;
    font-weight: 800;
    border: 1.5px solid #059669;
    background-color: #f0f9ff;
    padding: 2px 10px;
}

.zt-time-colon {
    color: #475569;
    font-weight: 700;
}

.zt-cal-pop-save-btn {
    flex-shrink: 0;
    margin-inline-start: auto;
    background: #059669;
    border: none;
    border-radius: 6px;
    color: #ffffff;
    font-size: 13px;
    font-weight: 600;
    padding: 7px 18px;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(2, 132, 199, 0.25);
    transition: background .12s ease;
}

.zt-cal-pop-save-btn:hover {
    background: #047857;
}

.zt-inst-select {
    height: 36px;
    padding: 4px 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 12.5px;
    color: #1e293b;
    outline: none;
    background: #ffffff;
}

.zt-days-selector-row {
    display: flex;
    justify-content: flex-start;
    gap: 22px;
    padding: 6px 10px 10px 90px;
}

.zt-day-toggle-col.is-hidden {
    display: none;
}

.zt-day-toggle-col {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}

.zt-day-letter {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
}

.zt-inst-day-cb, .zt-inst-cb {
    width: 16px;
    height: 16px;
    accent-color: #059669;
    cursor: pointer;
}

/* Event Overlap Logic Box matching Screenshot 2 */
.zt-overlap-box {
    margin-top: 16px;
    border-top: 1px solid #f1f5f9;
    padding-top: 14px;
}

.zt-overlap-title {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 8px;
}

.zt-inst-input-count {
    width: 100%;
    height: 36px;
    padding: 4px 8px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 12.5px;
    outline: none;
    box-sizing: border-box;
}

.zt-overlap-help-text {
    font-size: 11px;
    font-style: italic;
    color: #64748b;
    line-height: 1.35;
    margin-top: 4px;
}

.zt-instance-footer {
    padding: 14px 24px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.zt-btn-inst-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #475569;
    padding: 7px 18px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.zt-btn-inst-done {
    background: #059669;
    color: #ffffff;
    border: none;
    padding: 7px 22px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.zt-btn-inst-done:hover {
    background: #047857;
}

/* Playlist Picker Modal */
.zt-picker-dialog {
    background: #ffffff;
    border-radius: 12px;
    width: 440px;
    max-width: 90vw;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zt-picker-header {
    padding: 14px 18px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-picker-list {
    max-height: 320px;
    overflow-y: auto;
}

.zt-picker-item {
    padding: 12px 18px;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}

.zt-picker-item:hover {
    background: #f8fafc;
}

.zt-btn-select-pl {
    background: #f0f9ff;
    color: #059669;
    border: 1px solid #059669;
    border-radius: 4px;
    padding: 4px 12px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

/* TV Screen Simulator Preview Modal */
.zt-preview-dialog {
    background: #0f172a;
    border-radius: 14px;
    width: 860px;
    max-width: 95vw;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
}

.zt-preview-header {
    padding: 12px 20px;
    border-bottom: 1px solid #1e293b;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-preview-badge {
    background: #059669;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 4px;
    letter-spacing: 0.5px;
}

.zt-preview-stage {
    padding: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-tv-bezel {
    width: 100%;
    aspect-ratio: 16 / 9;
    max-width: 760px;
    background: #1e293b;
    border: 8px solid #334155;
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6);
    overflow: hidden;
}

.zt-tv-screen {
    width: 100%;
    height: 100%;
    background: #020617;
    position: relative;
    overflow: hidden;
}

.zt-tv-screen img,
.zt-tv-screen video {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: contain;
    background: #000;
    display: none;
}

#preview-media-fallback {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: #94a3b8;
    padding: 24px;
}

.zt-preview-hud {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 0 24px 16px;
    color: #cbd5e1;
    font-size: 12px;
    min-height: 18px;
}
</style>

{{-- JAVASCRIPT: Complete Add Schedule Interactive Calendar & Pop-up Modal --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Current Active Date
    const baseDate = new Date();
    let activeDate = new Date(baseDate);
    let activeView = 'week'; // 'daily', 'week', 'month'

    // Existing / Seed Items Data from PHP
    @php
        $existingItemsData = $schedule->items->map(function ($it) {
            return [
                'id' => $it->id,
                'playlist_id' => $it->playlist_id,
                'name' => $it->name,
                'start_time' => substr((string) $it->start_time, 0, 5),
                'end_time' => substr((string) $it->end_time, 0, 5),
                'start_date' => $it->start_date ? $it->start_date->format('Y-m-d') : null,
                'end_date' => $it->end_date ? $it->end_date->format('Y-m-d') : null,
                'repeat' => $it->repeat ?: 'daily',
                'repeat_days' => $it->repeat_days ?: ['1', '2', '3', '4', '5', '6', '7'],
                'repeat_forever' => ($it->repeat_forever ?? true) ? 1 : 0,
                'playback_mode' => $it->playback_mode ?: 'play_items_as_per_count',
                'overlap_count' => $it->overlap_count ?: 1,
                'overlap_cycle' => $it->overlap_cycle ?: 'cycle',
                'color' => $it->color,
                'track' => (int) ($it->track ?: 2),
            ];
        })->values();
    @endphp

    let scheduleItems = @json(\App\Support\SchedulePlaylistColors::apply($existingItemsData->all()));
    let defaultPlaylist = @json($defaultPlaylist);
    const takenScheduleNames = new Set(@json($takenNames ?? []));
    const playlistPreview = @json($playlistPreview ?: (object) []);
    const playlistMediaUrls = @json($playlistMediaUrls ?? []);
    const playlistPreviewRequests = {};
    const suggestedScheduleName = @json(old('name', $schedule->name ?: 'Untitled Schedule 1'));
    const suggestedDefaultScheduleName = @json($nextDefaultScheduleName ?? 'Default Schedule 1');
    let currentEditingItemIndex = -1; // -1 = new item

    const palette = @json(\App\Support\SchedulePlaylistColors::PALETTE);

    function samePlaylist(firstId, secondId) {
        return firstId && secondId && String(firstId) === String(secondId);
    }

    function colorForPlaylist(playlistId, replacingIndex = -1) {
        const previous = scheduleItems[replacingIndex];
        if (previous && String(previous.playlist_id ?? '') === String(playlistId ?? '')) {
            return previous.color;
        }

        const existing = scheduleItems.find(item => samePlaylist(item.playlist_id, playlistId));
        if (existing) return existing.color;

        const used = new Set(scheduleItems.filter((_, index) => index !== replacingIndex).map(item => item.color));
        let color = palette.find(value => !used.has(value));
        for (let step = 0; !color || used.has(color); step++) {
            color = '#' + ((0x91c9ac + step * 0x9e3779) & 0xffffff).toString(16).padStart(6, '0');
        }
        return color;
    }

    function paintScheduleColor(element, color) {
        const channels = color.slice(1).match(/../g).map(part => {
            const value = parseInt(part, 16) / 255;
            return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
        });
        const luminance = 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
        element.style.backgroundColor = color;
        element.style.color = luminance > 0.179 ? '#000000' : '#ffffff';
    }

    // DOM Elements
    const form = document.getElementById('schedule-builder-form');
    const hiddenName = document.getElementById('hidden-schedule-name');
    const hiddenDefaultPlId = document.getElementById('hidden-default-playlist-id');
    const hiddenItemsContainer = document.getElementById('hidden-items-container');

    const displayTitle = document.getElementById('display-schedule-title');
    const inputTitle = document.getElementById('input-schedule-title');
    const btnEditTitle = document.getElementById('btn-edit-title');
    const btnSaveTitle = document.getElementById('btn-save-title');
    const titleDisplayMode = document.getElementById('title-display-mode');
    const titleEditMode = document.getElementById('title-edit-mode');

    const tabs = document.querySelectorAll('.zt-b-tab');
    const canvasWeek = document.getElementById('canvas-week-view');
    const canvasDaily = document.getElementById('canvas-daily-view');
    const canvasMonth = document.getElementById('canvas-month-view');

    const navPrevBtn = document.getElementById('nav-prev-btn');
    const navNextBtn = document.getElementById('nav-next-btn');
    const navCurrentBtn = document.getElementById('nav-current-btn');
    const dateRangeLabel = document.getElementById('b-date-range-label');

    const cwHeaderRow = document.getElementById('cw-header-row');
    const cwTimeCol = document.getElementById('cw-time-col');
    const cwColsWrap = document.getElementById('cw-cols-wrap');

    const cdScrollBody = document.getElementById('cd-scroll-body');
    const cdTimeCol = document.getElementById('cd-time-col');
    const cdLaneWrap = document.getElementById('cd-lane-wrap');
    const cmBodyGrid = document.getElementById('cm-body-grid');

    const drawerList = document.getElementById('drawer-items-list');
    const drawerEmptyMsg = document.getElementById('drawer-empty-msg');
    const colorStatus = document.getElementById('schedule-color-status');
    const defaultBanner = document.getElementById('default-playlist-banner');
    const defaultBannerText = document.getElementById('default-banner-text');
    const btnOpenDefaultModal = document.getElementById('btn-open-default-modal');

    // Instance Modal Elements (Screenshot 2 Replica)
    const instanceModal = document.getElementById('instance-modal');
    const btnChoosePlaylist = document.getElementById('btn-choose-instance-playlist');
    const selectedPlaylistName = document.getElementById('selected-playlist-name');
    const instPlaylistId = document.getElementById('modal-inst-playlist-id');
    const instItemId = document.getElementById('modal-inst-item-id');
    const instStart = document.getElementById('modal-inst-start');
    const instStop = document.getElementById('modal-inst-stop');
    const instRepeat = document.getElementById('modal-inst-repeat');
    const instDays = document.querySelectorAll('.zt-inst-day-cb');
    const instUntil = document.getElementById('modal-inst-until');
    const instForever = document.getElementById('modal-inst-forever');
    const instPlaybackMode = document.getElementById('modal-inst-playback-mode');
    const instCount = document.getElementById('modal-inst-count');
    const instCycle = document.getElementById('modal-inst-cycle');
    const btnCancelInstance = document.getElementById('btn-cancel-instance');
    const btnDoneInstance = document.getElementById('btn-done-instance');

    // Playlist Picker Modal Elements
    const pickerModal = document.getElementById('playlist-picker-modal');
    const btnClosePicker = document.getElementById('btn-close-picker');
    const pickerSearch = document.getElementById('picker-search-input');
    const pickerItems = document.querySelectorAll('.zt-picker-item');
    let pickerTarget = 'instance'; // 'instance' or 'default'

    // Preview Modal Elements
    const previewModal = document.getElementById('preview-modal');
    const btnPreview = document.getElementById('btn-preview');
    const btnClosePreview = document.getElementById('btn-close-preview');

    // ------------------------------------------------------------------------
    // Title Renaming (Inline Edit)
    // ------------------------------------------------------------------------
    btnEditTitle.addEventListener('click', function () {
        titleDisplayMode.style.display = 'none';
        titleEditMode.style.display = 'flex';
        inputTitle.focus();
        inputTitle.select();
    });

    function scheduleNameTaken(name) {
        return takenScheduleNames.has(String(name || '').trim().toLowerCase());
    }

    function commitTitle() {
        const val = inputTitle.value.trim() || suggestedScheduleName;
        if (scheduleNameTaken(val)) {
            alert('That schedule name is already used. Pick another name.');
            inputTitle.focus();
            return;
        }
        displayTitle.textContent = val;
        hiddenName.value = val;
        titleEditMode.style.display = 'none';
        titleDisplayMode.style.display = 'flex';
    }

    btnSaveTitle.addEventListener('click', commitTitle);
    inputTitle.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            commitTitle();
        }
    });

    // ------------------------------------------------------------------------
    // Tabs: Daily | Week | Month
    // ------------------------------------------------------------------------
    tabs.forEach(tab => {
        tab.addEventListener('click', function () {
            tabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            activeView = this.dataset.view;

            canvasWeek.style.display = activeView === 'week' ? 'flex' : 'none';
            canvasDaily.style.display = activeView === 'daily' ? 'flex' : 'none';
            canvasMonth.style.display = activeView === 'month' ? 'flex' : 'none';

            renderCalendar();
        });
    });

    // ------------------------------------------------------------------------
    // Navigation: < > Current
    // ------------------------------------------------------------------------
    function getWeekRange(d) {
        const date = new Date(d);
        const day = date.getDay();
        const diff = date.getDate() - day; // Sunday
        const start = new Date(date.setDate(diff));
        const end = new Date(start);
        end.setDate(start.getDate() + 6);
        return { start, end };
    }

    navPrevBtn.addEventListener('click', function () {
        if (activeView === 'week') activeDate.setDate(activeDate.getDate() - 7);
        else if (activeView === 'daily') activeDate.setDate(activeDate.getDate() - 1);
        else if (activeView === 'month') activeDate.setMonth(activeDate.getMonth() - 1);
        renderCalendar();
    });

    navNextBtn.addEventListener('click', function () {
        if (activeView === 'week') activeDate.setDate(activeDate.getDate() + 7);
        else if (activeView === 'daily') activeDate.setDate(activeDate.getDate() + 1);
        else if (activeView === 'month') activeDate.setMonth(activeDate.getMonth() + 1);
        renderCalendar();
    });

    navCurrentBtn.addEventListener('click', function () {
        activeDate = new Date(baseDate);
        renderCalendar();
    });

    // ------------------------------------------------------------------------
    // Click & Drag Time Selection for Week & Daily Canvas (Screenshot Exact Replica)
    // ------------------------------------------------------------------------
    const dragHourHeight = 35;
    let isDragging = false;
    let dragContainer = null;
    let dragType = null; // 'week' or 'daily'
    let dragDateStr = null;
    let dragDayAbbr = null;
    let dragStartHour = 0;
    let dragEndHour = 0;
    let dragSelectionEl = null;
    let dragTooltipEl = null;
    let dragPointerX = 0;
    let dragPointerY = 0;
    let dragScrollRaf = null;

    function dragScrollParent() {
        if (dragType === 'daily') return document.getElementById('cd-scroll-body');
        return document.getElementById('cw-scroll-body');
    }

    function startDragSelection(container, type, dateStr, dayAbbr, startH, clientX, clientY) {
        isDragging = true;
        dragContainer = container;
        dragType = type;
        dragDateStr = dateStr;
        dragDayAbbr = dayAbbr;
        dragStartHour = startH;
        dragEndHour = startH + 1;
        dragPointerX = clientX || 0;
        dragPointerY = clientY || 0;

        removeDragSelection();

        dragSelectionEl = document.createElement('div');
        dragSelectionEl.className = 'zt-drag-selection-box';
        if (type === 'daily') {
            dragSelectionEl.style.left = '6px';
            dragSelectionEl.style.width = 'calc(100% - 12px)';
        } else {
            dragSelectionEl.style.left = '1px';
            dragSelectionEl.style.width = 'calc(100% - 2px)';
        }

        dragTooltipEl = document.createElement('div');
        dragTooltipEl.className = 'zt-drag-tooltip-pill';
        document.body.appendChild(dragTooltipEl);

        container.appendChild(dragSelectionEl);
        updateDragSelectionVisual();
        positionDragTooltip(dragPointerX, dragPointerY);
        window.addEventListener('wheel', onDragWheel, { passive: false });
        startDragScrollLoop();
    }

    function onDragWheel(e) {
        if (!isDragging || !dragContainer) return;
        const scroller = dragScrollParent();
        if (!scroller) return;
        scroller.scrollTop += e.deltaY;
        updateDragHourFromPointer(dragPointerY);
        e.preventDefault();
    }

    function updateDragSelectionVisual() {
        if (!dragSelectionEl || !dragTooltipEl) return;

        const minH = Math.min(dragStartHour, dragEndHour);
        const maxH = Math.max(dragStartHour, dragEndHour);

        const top = minH * dragHourHeight;
        const height = Math.max(dragHourHeight, (maxH - minH) * dragHourHeight);

        dragSelectionEl.style.top = `${top}px`;
        dragSelectionEl.style.height = `${height}px`;

        const sTime = formatTime12(minH, 0);
        const eTime = maxH >= 24 ? '11:59 PM' : formatTime12(maxH, 0);
        dragTooltipEl.textContent = `${dragDayAbbr} ${sTime} - ${dragDayAbbr} ${eTime}`;
    }

    function positionDragTooltip(x, y) {
        if (!dragTooltipEl) return;
        let left = x + 16;
        let top = y - 34;
        if (left > window.innerWidth - 210) left = Math.max(8, x - 190);
        if (top < 8) top = y + 16;
        dragTooltipEl.style.left = `${left}px`;
        dragTooltipEl.style.top = `${top}px`;
    }

    function updateDragHourFromPointer(clientY) {
        if (!isDragging || !dragContainer) return;

        const rect = dragContainer.getBoundingClientRect();
        const offsetY = clientY - rect.top;
        const rawHour = Math.floor(offsetY / dragHourHeight);
        const clampedHour = Math.max(0, Math.min(23, rawHour));

        if (clampedHour >= dragStartHour) {
            dragEndHour = Math.min(24, clampedHour + 1);
        } else {
            dragEndHour = clampedHour;
        }

        updateDragSelectionVisual();
        positionDragTooltip(dragPointerX, clientY);
    }

    function stopDragScrollLoop() {
        if (dragScrollRaf) {
            cancelAnimationFrame(dragScrollRaf);
            dragScrollRaf = null;
        }
    }

    function tickDragAutoScroll() {
        if (!isDragging || !dragContainer) {
            dragScrollRaf = null;
            return;
        }

        const scroller = dragScrollParent();
        if (scroller) {
            const bounds = scroller.getBoundingClientRect();
            const edge = 56;
            let delta = 0;

            if (dragPointerY > bounds.bottom - edge) {
                const dist = dragPointerY - (bounds.bottom - edge);
                delta = Math.min(16, Math.max(4, dist * 0.28));
            } else if (dragPointerY < bounds.top + edge) {
                const dist = (bounds.top + edge) - dragPointerY;
                delta = -Math.min(16, Math.max(4, dist * 0.28));
            }

            if (delta !== 0) {
                const maxScroll = Math.max(0, scroller.scrollHeight - scroller.clientHeight);
                const next = Math.max(0, Math.min(maxScroll, scroller.scrollTop + delta));
                if (next !== scroller.scrollTop) {
                    scroller.scrollTop = next;
                }
            }
        }

        updateDragHourFromPointer(dragPointerY);
        dragScrollRaf = requestAnimationFrame(tickDragAutoScroll);
    }

    function startDragScrollLoop() {
        stopDragScrollLoop();
        dragScrollRaf = requestAnimationFrame(tickDragAutoScroll);
    }

    function removeDragSelection() {
        if (dragSelectionEl) {
            dragSelectionEl.remove();
            dragSelectionEl = null;
        }
        if (dragTooltipEl) {
            dragTooltipEl.remove();
            dragTooltipEl = null;
        }
    }

    window.addEventListener('mousemove', function (e) {
        if (!isDragging || !dragContainer) return;
        dragPointerX = e.clientX;
        dragPointerY = e.clientY;
        updateDragHourFromPointer(e.clientY);
    });

    window.addEventListener('mouseup', function () {
        if (!isDragging) return;

        isDragging = false;
        stopDragScrollLoop();
        window.removeEventListener('wheel', onDragWheel);
        const type = dragType;
        const dateStr = dragDateStr;
        const minH = Math.min(dragStartHour, dragEndHour);
        const maxH = Math.max(dragStartHour, dragEndHour);

        removeDragSelection();

        // Only open pop up modal in Daily and Week section (Never in Month section)
        if (type === 'week' || type === 'daily') {
            openInstanceModalForNew(dateStr, minH, maxH);
        }
    });

    // ------------------------------------------------------------------------
    // Render Views: Week, Daily (Image 5), and Month (Image 4)
    // ------------------------------------------------------------------------
    function normalizeRepeatDays(days) {
        if (!Array.isArray(days)) return [];
        const result = [];
        let seenT = false;
        let seenS = false;
        days.forEach(d => {
            const s = String(d);
            if (/^[1-7]$/.test(s)) {
                result.push(s);
            } else if (s === 'M') {
                result.push('1');
            } else if (s === 'W') {
                result.push('3');
            } else if (s === 'F') {
                result.push('5');
            } else if (s === 'T2') {
                result.push('4');
            } else if (s === 'S2') {
                result.push('7');
            } else if (s === 'T') {
                result.push(seenT ? '4' : '2');
                seenT = true;
            } else if (s === 'S') {
                result.push(seenS ? '7' : '6');
                seenS = true;
            }
        });
        return [...new Set(result)];
    }

    function localDateKey(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function itemOccursOnDate(item, date) {
        const dayStr = localDateKey(date);
        const start = item.start_date ? String(item.start_date).slice(0, 10) : '';
        const end = item.end_date ? String(item.end_date).slice(0, 10) : '';
        if (start && dayStr < start) return false;

        const forever = item.repeat_forever !== false && item.repeat_forever !== 0 && item.repeat_forever !== '0';
        if (!forever && end && dayStr > end) return false;

        const repeat = item.repeat || 'daily';
        if (repeat === 'never') {
            if (end && dayStr > end) return false;
            if (!end) return !start || dayStr === start;
            return true;
        }

        const jsDay = date.getDay();
        const iso = String(jsDay === 0 ? 7 : jsDay);
        if (repeat === 'weekdays') return ['1', '2', '3', '4', '5'].includes(iso);
        if (repeat === 'weekends') return ['6', '7'].includes(iso);
        if (repeat === 'weekly') {
            const days = normalizeRepeatDays(item.repeat_days || []);
            return days.length ? days.includes(iso) : false;
        }

        return true;
    }

    function syncInstUntilVisibility() {
        const repeat = instRepeat ? instRepeat.value : 'daily';
        const hideUntil = repeat === 'never' || !!(instForever && instForever.checked);
        const untilRow = document.getElementById('modal-inst-until-row');
        const untilBox = document.getElementById('modal-inst-until-box');
        if (untilRow) untilRow.style.display = hideUntil ? 'none' : '';
        if (instUntil) {
            instUntil.disabled = hideUntil;
            if (hideUntil) instUntil.value = '';
        }
        if (untilBox) {
            untilBox.style.opacity = hideUntil ? '0.5' : '1';
            untilBox.style.cursor = hideUntil ? 'not-allowed' : 'pointer';
        }
        const popup = document.getElementById('inst-calendar-picker-popup');
        if (hideUntil && instActiveTarget === 'until' && popup) {
            popup.style.display = 'none';
        }
    }

    // Weekday boxes appear only for Weekly. Daily plays every day in the time window.
    function applyRepeatDayCheckboxes(repeat, explicitDays) {
        const row = document.getElementById('modal-inst-days-row');
        const mode = repeat || 'daily';
        const weekly = mode === 'weekly';
        if (row) row.style.display = weekly ? 'flex' : 'none';

        let checkedSet = new Set(['1', '2', '3', '4', '5', '6', '7']);
        if (weekly) {
            if (explicitDays !== undefined) {
                checkedSet = new Set(normalizeRepeatDays(explicitDays));
            } else {
                checkedSet = new Set(Array.from(instDays).filter(cb => cb.checked).map(cb => cb.value));
            }
            if (checkedSet.size === 0) {
                checkedSet = new Set(['1', '2', '3', '4', '5', '6', '7']);
            }
        }

        instDays.forEach(cb => {
            const col = cb.closest('.zt-day-toggle-col');
            if (col) col.classList.remove('is-hidden');
            cb.disabled = !weekly;
            cb.checked = weekly && checkedSet.has(cb.value);
        });
    }

    function syncInstRepeatExtras(repeat, explicitDays) {
        const mode = ['never', 'daily', 'weekly'].includes(repeat) ? repeat : 'daily';
        applyRepeatDayCheckboxes(mode, explicitDays);
        const endWrap = document.getElementById('modal-inst-repeat-end');
        if (endWrap) endWrap.style.display = mode === 'never' ? 'none' : '';
        if (mode === 'never' && instForever) instForever.checked = false;
        syncInstUntilVisibility();
    }

    function isBeforeToday(date) {
        const day = new Date(date.getFullYear(), date.getMonth(), date.getDate());
        day.setHours(0, 0, 0, 0);
        return day < startOfToday();
    }

    // Past days stay inert. Today and later open the instance dialog for the full day.
    function wireMonthDayCell(cell, cellDate) {
        if (isBeforeToday(cellDate)) {
            cell.classList.add('is-past');
            cell.setAttribute('aria-disabled', 'true');
            cell.title = 'Past dates cannot be scheduled';
            return;
        }

        cell.classList.add('is-selectable');
        cell.title = 'Schedule this day';
        cell.addEventListener('click', function () {
            openInstanceModalForNew(localDateKey(cellDate), 0, 24);
        });
    }

    function renderCalendar() {
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const dayAbbrs = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
        const hourHeight = 35; // 35px per hour

        if (activeView === 'week') {
            const { start, end } = getWeekRange(activeDate);
            dateRangeLabel.textContent = `${monthNames[start.getMonth()]} ${start.getDate()} - ${monthNames[end.getMonth()]} ${end.getDate()}, ${end.getFullYear()}`;
            navCurrentBtn.textContent = 'Current Week';

            // Build Header Row (Sunday to Saturday)
            cwHeaderRow.querySelectorAll('.zt-cw-day-cell').forEach(el => el.remove());

            for (let i = 0; i < 7; i++) {
                const cur = new Date(start);
                cur.setDate(start.getDate() + i);
                const isToday = cur.toDateString() === baseDate.toDateString();

                const cell = document.createElement('div');
                cell.className = `zt-cw-day-cell ${isToday ? 'today-cell' : ''}`;
                cell.innerHTML = `
                    <div class="zt-cw-day-num">${cur.getDate()}</div>
                    <div class="zt-cw-day-name">${dayAbbrs[i]}</div>
                `;
                cwHeaderRow.appendChild(cell);
            }

            // Build Left Time Column: 12 AM to 11 PM
            cwTimeCol.innerHTML = '';
            for (let h = 0; h < 24; h++) {
                const slot = document.createElement('div');
                slot.className = 'zt-cw-hour-slot';
                const suffix = h < 12 ? 'AM' : 'PM';
                const displayH = h === 0 ? 12 : (h > 12 ? h - 12 : h);
                slot.textContent = `${displayH} ${suffix}`;
                cwTimeCol.appendChild(slot);
            }

            // Build 7 Day Interactive Columns
            cwColsWrap.innerHTML = '';

            for (let i = 0; i < 7; i++) {
                const cur = new Date(start);
                cur.setDate(start.getDate() + i);
                const isToday = cur.toDateString() === baseDate.toDateString();
                const dayIndex = i; // 0=Sun, 1=Mon, ..., 6=Sat

                const dayCol = document.createElement('div');
                dayCol.className = 'zt-cw-day-column';
                dayCol.dataset.date = cur.toISOString().split('T')[0];
                dayCol.dataset.dayIndex = dayIndex;

                // Click and Drag on date column to select time range
                dayCol.addEventListener('mousedown', function (e) {
                    if (e.button !== 0) return; // Left click only
                    if (e.target.closest('.zt-builder-event-block')) return; // Existing item click

                    const rect = dayCol.getBoundingClientRect();
                    const offsetY = e.clientY - rect.top;
                    const clickedHour = Math.floor(offsetY / hourHeight);
                    const clampedHour = Math.max(0, Math.min(23, clickedHour));

                    let dayName = dayAbbrs[dayIndex];
                    if (dayName) {
                        dayName = dayName.charAt(0) + dayName.slice(1).toLowerCase();
                    } else {
                        dayName = 'Wed';
                    }

                    startDragSelection(dayCol, 'week', dayCol.dataset.date, dayName, clampedHour, e.clientX, e.clientY);
                    e.preventDefault();
                });

                // Render Scheduled Items for this day
                scheduleItems.forEach((item, itemIdx) => {
                    if (!itemOccursOnDate(item, cur)) return;
                    const [sH, sM] = item.start_time.split(':').map(Number);
                    const [eH, eM] = item.end_time.split(':').map(Number);

                    const top = (sH + sM / 60) * hourHeight;
                    const height = Math.max(22, (eH + eM / 60 - (sH + sM / 60)) * hourHeight);

                    const block = document.createElement('div');
                    block.className = 'zt-builder-event-block';
                    block.style.top = `${top}px`;
                    block.style.height = `${height}px`;
                    block.dataset.scheduleColorIndex = itemIdx;
                    paintScheduleColor(block, item.color);
                    block.style.border = `1px solid rgba(0, 0, 0, 0.15)`;

                    if (item.track === 1) {
                        block.style.left = '2px';
                        block.style.width = '48%';
                    } else {
                        block.style.right = '2px';
                        block.style.width = '48%';
                    }

                    block.innerHTML = `
                        <div style="font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${item.name}</div>
                        <div style="font-size: 9.5px; opacity: 0.85;">${formatStoredTime12(item.start_time)} - ${formatStoredTime12(item.end_time)}</div>
                    `;

                    // Clicking an existing scheduled instance re-opens modal to edit it
                    block.addEventListener('click', function (e) {
                        e.stopPropagation();
                        openInstanceModalForEdit(itemIdx);
                    });

                    dayCol.appendChild(block);
                });

                // Red Horizontal Line Indicator across Wednesday (current time of present day)
                if (isToday) {
                    const nowLine = document.createElement('div');
                    nowLine.className = 'zt-now-red-line';
                    const now = new Date();
                    const curH = now.getHours();
                    const curM = now.getMinutes();
                    const curS = now.getSeconds();
                    const nowTop = (curH + curM / 60 + curS / 3600) * hourHeight;
                    nowLine.style.top = `${nowTop}px`;
                    dayCol.appendChild(nowLine);
                }

                cwColsWrap.appendChild(dayCol);
            }

            // Set initial scroll to top (12 AM) so entire 12 AM to 11 PM range is scrollable
            setTimeout(() => {
                const scrollBody = document.getElementById('cw-scroll-body');
                if (scrollBody) scrollBody.scrollTop = 0;
            }, 10);

        } else if (activeView === 'daily') {
            // ================================================================
            // DAILY VIEW (Image 5 Exact Replica)
            // ================================================================
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            dateRangeLabel.textContent = activeDate.toLocaleDateString('en-US', options);
            navCurrentBtn.textContent = 'Today';

            // Build Left Time Column: 12 AM to 11 PM (24 hours)
            if (cdTimeCol) {
                cdTimeCol.innerHTML = '';
                for (let h = 0; h < 24; h++) {
                    const slot = document.createElement('div');
                    slot.className = 'zt-cd-hour-slot';
                    const suffix = h < 12 ? 'AM' : 'PM';
                    const displayH = h === 0 ? 12 : (h > 12 ? h - 12 : h);
                    slot.textContent = `${displayH} ${suffix}`;
                    cdTimeCol.appendChild(slot);
                }
            }

            // Build Single Full-Width Daily Lane
            if (cdLaneWrap) {
                cdLaneWrap.innerHTML = '';
                const lane = document.createElement('div');
                lane.className = 'zt-cd-lane';
                lane.style.height = `${24 * hourHeight}px`;
                lane.dataset.date = activeDate.toISOString().split('T')[0];

                // Click and Drag on daily lane to select time range
                lane.addEventListener('mousedown', function (e) {
                    if (e.button !== 0) return; // Left click only
                    if (e.target.closest('.zt-builder-event-block')) return;

                    const rect = lane.getBoundingClientRect();
                    const offsetY = e.clientY - rect.top;
                    const clickedHour = Math.floor(offsetY / hourHeight);
                    const clampedHour = Math.max(0, Math.min(23, clickedHour));

                    const dateObj = new Date(activeDate);
                    const dayNamesShort = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                    const dayName = dayNamesShort[dateObj.getDay()];

                    startDragSelection(lane, 'daily', lane.dataset.date, dayName, clampedHour, e.clientX, e.clientY);
                    e.preventDefault();
                });

                // Render Scheduled Items for this day
                scheduleItems.forEach((item, itemIdx) => {
                    if (!itemOccursOnDate(item, activeDate)) return;
                    const [sH, sM] = item.start_time.split(':').map(Number);
                    const [eH, eM] = item.end_time.split(':').map(Number);

                    const top = (sH + sM / 60) * hourHeight;
                    const height = Math.max(22, (eH + eM / 60 - (sH + sM / 60)) * hourHeight);

                    const block = document.createElement('div');
                    block.className = 'zt-builder-event-block';
                    block.style.top = `${top}px`;
                    block.style.height = `${height}px`;
                    block.dataset.scheduleColorIndex = itemIdx;
                    paintScheduleColor(block, item.color);
                    block.style.border = `1px solid rgba(0, 0, 0, 0.15)`;
                    block.style.left = '6px';
                    block.style.width = 'calc(100% - 12px)';

                    block.innerHTML = `
                        <div style="font-weight: 700; font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${item.name}</div>
                        <div style="font-size: 10px; opacity: 0.85;">${formatStoredTime12(item.start_time)} - ${formatStoredTime12(item.end_time)}</div>
                    `;

                    block.addEventListener('click', function (e) {
                        e.stopPropagation();
                        openInstanceModalForEdit(itemIdx);
                    });

                    lane.appendChild(block);
                });

                // Red Horizontal Line Indicator across Daily View for present day (Image 5)
                // "that red line represents current time of the present day."
                const isToday = activeDate.toDateString() === baseDate.toDateString();
                if (isToday) {
                    const nowLine = document.createElement('div');
                    nowLine.className = 'zt-now-red-line zt-cd-now-line';
                    const now = new Date();
                    const curH = now.getHours();
                    const curM = now.getMinutes();
                    const curS = now.getSeconds();
                    const nowTop = (curH + curM / 60 + curS / 3600) * hourHeight;
                    nowLine.style.top = `${nowTop}px`;
                    lane.appendChild(nowLine);
                }

                cdLaneWrap.appendChild(lane);
            }

            // Set initial scroll to top (12 AM) so entire 12 AM to 11 PM range is scrollable
            setTimeout(() => {
                if (cdScrollBody) cdScrollBody.scrollTop = 0;
            }, 10);

        } else if (activeView === 'month') {
            // ================================================================
            // MONTH VIEW (Image 4 Exact Replica)
            // ================================================================
            const monthFullNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            dateRangeLabel.textContent = `${monthFullNames[activeDate.getMonth()]} ${activeDate.getFullYear()}`;
            navCurrentBtn.textContent = 'Current Month';

            if (cmBodyGrid) {
                cmBodyGrid.innerHTML = '';
                const year = activeDate.getFullYear();
                const month = activeDate.getMonth();

                const firstDayIndex = new Date(year, month, 1).getDay(); // 0 = Sun, ..., 6 = Sat
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                const prevMonthDays = new Date(year, month, 0).getDate();

                // 1. Previous month trailing days (e.g. Sep 27, 28, 29, 30)
                for (let p = firstDayIndex - 1; p >= 0; p--) {
                    const dayNum = prevMonthDays - p;
                    const dayOfWeek = (firstDayIndex - 1 - p) % 7;
                    const cellDate = new Date(year, month - 1, dayNum);
                    const cell = document.createElement('div');
                    cell.className = 'zt-cm-day-cell other-month' + (dayOfWeek === 0 ? ' is-sunday' : '');
                    cell.innerHTML = `<div class="zt-cm-day-num">${dayNum}</div>`;
                    wireMonthDayCell(cell, cellDate);
                    cmBodyGrid.appendChild(cell);
                }

                // 2. Current month days (1 to daysInMonth)
                for (let d = 1; d <= daysInMonth; d++) {
                    const cellDate = new Date(year, month, d);
                    const dayOfWeek = cellDate.getDay();
                    const isToday = cellDate.toDateString() === baseDate.toDateString();

                    const cell = document.createElement('div');
                    cell.className = `zt-cm-day-cell ${isToday ? 'is-today-cell' : ''} ${dayOfWeek === 0 ? 'is-sunday' : ''}`;

                    if (isToday) {
                        // Light green cell background and blue circular badge around 14 (Image 4 Exact)
                        cell.innerHTML = `<div class="zt-cm-today-badge">${d}</div>`;
                    } else {
                        cell.innerHTML = `<div class="zt-cm-day-num">${d}</div>`;
                    }

                    wireMonthDayCell(cell, cellDate);
                    cmBodyGrid.appendChild(cell);
                }

                // 3. Next month trailing days to complete 5 full weeks (35 cells)
                const totalFilled = firstDayIndex + daysInMonth;
                const totalGridCells = totalFilled <= 35 ? 35 : 42;
                for (let n = 1; n <= totalGridCells - totalFilled; n++) {
                    const dayOfWeek = (totalFilled + n - 1) % 7;
                    const cellDate = new Date(year, month + 1, n);
                    const cell = document.createElement('div');
                    cell.className = 'zt-cm-day-cell other-month' + (dayOfWeek === 0 ? ' is-sunday' : '');
                    cell.innerHTML = `<div class="zt-cm-day-num">${n}</div>`;
                    wireMonthDayCell(cell, cellDate);
                    cmBodyGrid.appendChild(cell);
                }
            }
        }

        renderDrawerItems();
        syncHiddenInputs();
    }

    // ------------------------------------------------------------------------
    // Floating Calendar & Time Picker (12-hour clock)
    // instSelectedHour stays 0–23 so saved times remain 24-hour H:i.
    // ------------------------------------------------------------------------
    let instActiveTarget = 'start'; // 'start', 'stop', or 'until'
    let instCalYear = 2026;
    let instCalMonth = 9; // October (0-indexed)
    let instSelectedDay = 14;
    let instSelectedHour = 5;
    let instSelectedMinute = 0;

    function parseClockTo24(timeStr) {
        const raw = String(timeStr || '').trim().toUpperCase();
        const match = raw.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)?$/);
        if (!match) return null;
        let hour = parseInt(match[1], 10);
        const minute = parseInt(match[2], 10);
        const second = match[3] ? parseInt(match[3], 10) : 0;
        const period = match[4] || '';
        if (Number.isNaN(hour) || Number.isNaN(minute)) return null;
        if (period === 'AM') {
            hour = hour === 12 ? 0 : hour % 12;
        } else if (period === 'PM') {
            hour = hour === 12 ? 12 : (hour % 12) + 12;
        } else {
            hour = ((hour % 24) + 24) % 24;
        }
        return {
            hour: ((hour % 24) + 24) % 24,
            minute: ((minute % 60) + 60) % 60,
            second: ((second % 60) + 60) % 60,
        };
    }

    function formatHour12(hour24) {
        const h = ((hour24 % 24) + 24) % 24;
        const display = h % 12 === 0 ? 12 : h % 12;
        return String(display).padStart(2, '0');
    }

    function formatTime12(hour24, minute, second) {
        const hh = formatHour12(hour24);
        const mm = String(minute).padStart(2, '0');
        const period = (((hour24 % 24) + 24) % 24) < 12 ? 'AM' : 'PM';
        if (second === undefined || second === null) {
            return `${hh}:${mm} ${period}`;
        }
        return `${hh}:${mm}:${String(second).padStart(2, '0')} ${period}`;
    }

    function formatStoredTime12(value) {
        const clock = parseClockTo24(value);
        if (!clock) return value || '';
        const hasSeconds = String(value).split(':').length >= 3;
        return formatTime12(clock.hour, clock.minute, hasSeconds ? clock.second : null);
    }

    function refreshInstTimeDisplay() {
        const hourEl = document.getElementById('inst-time-hour');
        const minEl = document.getElementById('inst-time-min');
        const periodEl = document.getElementById('inst-time-period');
        const h12 = formatHour12(instSelectedHour);
        const mStr = String(instSelectedMinute).padStart(2, '0');
        const period = instSelectedHour < 12 ? 'AM' : 'PM';
        if (hourEl) hourEl.value = h12;
        if (minEl) minEl.value = mStr;
        if (periodEl) periodEl.value = period;
    }

    function readInstTimeInputs() {
        const hourEl = document.getElementById('inst-time-hour');
        const minEl = document.getElementById('inst-time-min');
        const periodEl = document.getElementById('inst-time-period');
        const isPm = periodEl ? periodEl.value === 'PM' : instSelectedHour >= 12;
        if (hourEl && hourEl.value.trim() !== '') {
            let n = parseInt(hourEl.value, 10);
            if (!Number.isNaN(n)) {
                if (n <= 0) n = 12;
                if (n > 12) n = 12;
                instSelectedHour = n === 12 ? (isPm ? 12 : 0) : (isPm ? n + 12 : n);
            }
        }
        if (minEl && minEl.value.trim() !== '') {
            let m = parseInt(minEl.value, 10);
            if (!Number.isNaN(m)) {
                if (m < 0) m = 0;
                if (m > 59) m = 59;
                instSelectedMinute = m;
            }
        }
    }

    function startOfToday() {
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        return today;
    }

    function dateFromIso(iso) {
        const parts = String(iso || '').split('-');
        if (parts.length !== 3) return null;
        const day = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        day.setHours(0, 0, 0, 0);
        return day;
    }

    function instCalendarMinDate() {
        const today = startOfToday();
        if (instActiveTarget === 'start') return today;
        const parsed = parseInstanceDateTime(instStart ? instStart.value : '', 5);
        const startDay = parsed && parsed.date ? dateFromIso(parsed.date) : null;
        if (startDay && startDay > today) return startDay;
        return today;
    }

    function instStartDateTime() {
        const parsed = parseInstanceDateTime(instStart ? instStart.value : '', 5);
        if (!parsed || !parsed.date) return null;
        const day = dateFromIso(parsed.date);
        if (!day) return null;
        const time = String(parsed.time || '00:00:00').split(':');
        day.setHours(parseInt(time[0] || '0', 10), parseInt(time[1] || '0', 10), parseInt(time[2] || '0', 10), 0);
        return day;
    }

    function renderInstCalendarGrid() {
        const grid = document.getElementById('inst-cal-pop-grid');
        const monthTitle = document.getElementById('inst-cal-pop-month-name');
        if (!grid) return;

        const monthNames = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        monthTitle.textContent = monthNames[instCalMonth] + ' ' + instCalYear;
        grid.innerHTML = '';

        const firstDayIndex = new Date(instCalYear, instCalMonth, 1).getDay();
        const daysInMonth = new Date(instCalYear, instCalMonth + 1, 0).getDate();

        // Leading label spanning empty slots (Image 1 replica)
        if (firstDayIndex > 0) {
            const leadLabel = document.createElement('div');
            leadLabel.className = 'zt-cal-lead-label';
            leadLabel.style.gridColumn = '1 / span ' + firstDayIndex;
            leadLabel.textContent = monthNames[instCalMonth];
            grid.appendChild(leadLabel);
        }

        const minDate = instCalendarMinDate();
        for (let d = 1; d <= daysInMonth; d++) {
            const cell = document.createElement('div');
            cell.className = 'zt-cal-pop-day-cell';
            cell.textContent = d;

            const cellDate = new Date(instCalYear, instCalMonth, d);
            cellDate.setHours(0, 0, 0, 0);
            const disabled = cellDate < minDate;
            if (disabled) {
                cell.classList.add('is-disabled');
                cell.title = instActiveTarget === 'start'
                    ? 'Only today and future dates can be selected'
                    : 'Must be on or after the first start date';
            }

            if (instSelectedDay === d && !disabled) {
                cell.classList.add('selected');
            }

            if (!disabled) {
                cell.addEventListener('click', function (e) {
                    e.stopPropagation();
                    instSelectedDay = d;
                    renderInstCalendarGrid();
                });
            }

            grid.appendChild(cell);
        }
    }

    window.navInstCalMonth = function (dir) {
        let nextMonth = instCalMonth + dir;
        let nextYear = instCalYear;
        if (nextMonth < 0) {
            nextMonth = 11;
            nextYear--;
        } else if (nextMonth > 11) {
            nextMonth = 0;
            nextYear++;
        }
        if (dir < 0) {
            const minDate = instCalendarMinDate();
            const lastOfMonth = new Date(nextYear, nextMonth + 1, 0);
            lastOfMonth.setHours(0, 0, 0, 0);
            if (lastOfMonth < minDate) return;
        }
        instCalMonth = nextMonth;
        instCalYear = nextYear;
        renderInstCalendarGrid();
    };

    window.spinInstHour = function (dir) {
        readInstTimeInputs();
        instSelectedHour = (instSelectedHour + dir + 24) % 24;
        refreshInstTimeDisplay();
    };

    window.spinInstMinute = function (dir) {
        readInstTimeInputs();
        instSelectedMinute = (instSelectedMinute + dir + 60) % 60;
        refreshInstTimeDisplay();
    };

    window.toggleInstPeriod = function () {
        readInstTimeInputs();
        instSelectedHour = (instSelectedHour + 12) % 24;
        refreshInstTimeDisplay();
    };

    window.openInstCalendar = function (target, anchorEl) {
        if ((target === 'stop' || target === 'until') && !(instStart && instStart.value.trim())) {
            alert('Choose a first start date first.');
            return;
        }

        instActiveTarget = target;
        const popup = document.getElementById('inst-calendar-picker-popup');
        const inputEl = document.getElementById('modal-inst-' + target);
        if (!popup || !inputEl) return;

        const val = inputEl.value.trim();
        if (val && val.includes('/')) {
            try {
                const parts = val.split(',');
                const dateParts = parts[0].trim().split('/');
                if (dateParts.length === 3) {
                    instCalMonth = parseInt(dateParts[0], 10) - 1;
                    instSelectedDay = parseInt(dateParts[1], 10);
                    instCalYear = parseInt(dateParts[2], 10);
                }
                if (parts[1]) {
                    const clock = parseClockTo24(parts[1].trim());
                    if (clock) {
                        instSelectedHour = clock.hour;
                        instSelectedMinute = clock.minute;
                    } else {
                        instSelectedHour = 5;
                        instSelectedMinute = 0;
                    }
                }
            } catch (e) {}
        } else {
            const now = new Date();
            instCalYear = now.getFullYear();
            instCalMonth = now.getMonth();
            instSelectedDay = now.getDate();
            instSelectedHour = target === 'stop' ? (now.getHours() + 1) % 24 : now.getHours();
            instSelectedMinute = now.getMinutes();
        }

        const minDate = instCalendarMinDate();
        const selected = new Date(instCalYear, instCalMonth, instSelectedDay);
        selected.setHours(0, 0, 0, 0);
        if (selected < minDate) {
            instCalYear = minDate.getFullYear();
            instCalMonth = minDate.getMonth();
            instSelectedDay = minDate.getDate();
        }

        if (target === 'stop') {
            const startAt = instStartDateTime();
            const chosen = new Date(instCalYear, instCalMonth, instSelectedDay, instSelectedHour, instSelectedMinute, 0);
            if (startAt && chosen.getTime() <= startAt.getTime()) {
                const bumped = new Date(startAt.getTime() + 60 * 60 * 1000);
                instCalYear = bumped.getFullYear();
                instCalMonth = bumped.getMonth();
                instSelectedDay = bumped.getDate();
                instSelectedHour = bumped.getHours();
                instSelectedMinute = bumped.getMinutes();
            }
        }

        refreshInstTimeDisplay();

        renderInstCalendarGrid();

        // Position popup anchored directly below input matching Image 1
        const box = anchorEl || inputEl.closest('.zt-datetime-box') || inputEl;
        const rect = box.getBoundingClientRect();
        popup.style.display = 'block';
        const { width: popupWidth, height: popupHeight } = popup.getBoundingClientRect();
        const scale = popupWidth / popup.offsetWidth || 1;

        let topPos = rect.bottom + 4;
        if (topPos + popupHeight > window.innerHeight) {
            if (rect.top - popupHeight - 4 >= 10) {
                topPos = rect.top - popupHeight - 4;
            } else {
                topPos = Math.max(10, window.innerHeight - popupHeight - 10);
            }
        }

        // Align right edge of popup with right edge of input box (as in Image 1)
        let leftPos = rect.right - popupWidth;
        if (leftPos < 10) leftPos = 10;
        if (leftPos + popupWidth > window.innerWidth - 10) {
            leftPos = Math.max(0, window.innerWidth - popupWidth - 10);
        }

        popup.style.top = (topPos / scale) + 'px';
        popup.style.left = (leftPos / scale) + 'px';
    };

    window.handleInstUntilClick = function (anchorEl) {
        if (instForever && instForever.checked) return;
        window.openInstCalendar('until', anchorEl);
    };

    window.saveInstCalendar = function () {
        const inputEl = document.getElementById('modal-inst-' + instActiveTarget);
        if (!inputEl) return;

        readInstTimeInputs();
        refreshInstTimeDisplay();

        const chosenDay = new Date(instCalYear, instCalMonth, instSelectedDay);
        chosenDay.setHours(0, 0, 0, 0);
        const chosen = new Date(instCalYear, instCalMonth, instSelectedDay, instSelectedHour, instSelectedMinute, 0);

        if (instActiveTarget === 'start' && chosenDay < startOfToday()) {
            alert('First start must be today or a future date.');
            return;
        }

        if (instActiveTarget === 'stop') {
            const startAt = instStartDateTime();
            if (!startAt || chosen.getTime() <= startAt.getTime()) {
                alert('First stop must be after the first start date and time.');
                return;
            }
        }

        if (instActiveTarget === 'until' && chosenDay < instCalendarMinDate()) {
            alert('Repeat until must be on or after the first start date.');
            return;
        }

        const mm = String(instCalMonth + 1).padStart(2, '0');
        const dd = String(instSelectedDay).padStart(2, '0');

        if (instActiveTarget === 'until') {
            inputEl.value = `${mm}/${dd}/${instCalYear}`;
        } else {
            inputEl.value = `${mm}/${dd}/${instCalYear}, ${formatTime12(instSelectedHour, instSelectedMinute, 0)}`;
        }

        if (instActiveTarget === 'start' && instStop) {
            const stopParsed = parseInstanceDateTime(instStop.value, 6);
            const stopAt = dateFromIso(stopParsed.date);
            const stopTime = String(stopParsed.time || '00:00').split(':');
            if (stopAt) {
                stopAt.setHours(parseInt(stopTime[0] || '0', 10), parseInt(stopTime[1] || '0', 10), parseInt(stopTime[2] || '0', 10), 0);
                if (stopAt.getTime() <= chosen.getTime()) {
                    const bumped = new Date(chosen.getTime() + 60 * 60 * 1000);
                    const bmm = String(bumped.getMonth() + 1).padStart(2, '0');
                    const bdd = String(bumped.getDate()).padStart(2, '0');
                    instStop.value = `${bmm}/${bdd}/${bumped.getFullYear()}, ${formatTime12(bumped.getHours(), bumped.getMinutes(), 0)}`;
                }
            }
        }

        document.getElementById('inst-calendar-picker-popup').style.display = 'none';
    };

    ['inst-time-hour', 'inst-time-min', 'inst-time-period'].forEach(function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', function () {
            readInstTimeInputs();
        });
    });

    document.addEventListener('click', function (e) {
        const popup = document.getElementById('inst-calendar-picker-popup');
        if (!popup || popup.style.display === 'none') return;
        if (popup.contains(e.target)) return;
        if (e.target.closest('.zt-datetime-box')) return;
        popup.style.display = 'none';
    });

    function parseInstanceDateTime(str, defaultHour = 5) {
        const now = new Date();
        const todayIso = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
        const fallbackTime = String(defaultHour).padStart(2, '0') + ':00:00';
        if (!str) return { date: todayIso, time: fallbackTime };
        if (str.includes(',')) {
            const [dPart, tPart] = str.split(',').map(s => s.trim());
            const [m, d, y] = dPart.split('/');
            const dateIso = `${y}-${(m || String(now.getMonth() + 1)).padStart(2, '0')}-${(d || String(now.getDate())).padStart(2, '0')}`;
            const clock = tPart ? parseClockTo24(tPart) : null;
            const timePart = clock
                ? `${String(clock.hour).padStart(2, '0')}:${String(clock.minute).padStart(2, '0')}:${String(clock.second).padStart(2, '0')}`
                : fallbackTime;
            return { date: dateIso, time: timePart };
        } else if (str.includes('T')) {
            const [dPart, tPart] = str.split('T');
            const bits = (tPart || '05:00:00').split(':');
            const timePart = `${String(bits[0] || '05').padStart(2, '0')}:${String(bits[1] || '00').padStart(2, '0')}:${String(bits[2] || '00').padStart(2, '0')}`;
            return { date: dPart, time: timePart };
        }
        return { date: todayIso, time: fallbackTime };
    }

    function dateFromInstanceParts(dateIso, time) {
        const bits = String(time || '00:00:00').split(':');
        const hh = String(parseInt(bits[0] || '0', 10)).padStart(2, '0');
        const mm = String(parseInt(bits[1] || '0', 10)).padStart(2, '0');
        const ss = String(parseInt(bits[2] || '0', 10)).padStart(2, '0');
        return new Date(`${dateIso}T${hh}:${mm}:${ss}`);
    }

    // ------------------------------------------------------------------------
    // Modal Interaction: "Edit Schedule Instance" (Image 1 Replica)
    // ------------------------------------------------------------------------
    function openInstanceModalForNew(dateStr, startHour, endHour = null) {
        currentEditingItemIndex = -1;
        document.getElementById('instance-modal-heading').textContent = 'Edit Schedule Instance';

        // Set playlist name
        const firstPl = @json($playlists->first());
        selectedPlaylistName.textContent = firstPl ? firstPl.name : 'Select Playlist';
        instPlaylistId.value = firstPl ? firstPl.id : '';

        // Default start/stop datetimes in MM/DD/YYYY, hh:mm:ss AM/PM
        const today = new Date();
        let m = String(today.getMonth() + 1).padStart(2, '0');
        let d = String(today.getDate()).padStart(2, '0');
        let y = String(today.getFullYear());
        if (dateStr && dateStr.includes('-')) {
            const dp = dateStr.split('-');
            y = dp[0]; m = dp[1]; d = dp[2];
        }
        const finalEnd = endHour !== null ? endHour : Math.min(23, startHour + 1);

        instStart.value = `${m}/${d}/${y}, ${formatTime12(startHour, 0, 0)}`;
        if (finalEnd >= 24) {
            instStop.value = `${m}/${d}/${y}, ${formatTime12(23, 59, 59)}`;
        } else {
            instStop.value = `${m}/${d}/${y}, ${formatTime12(finalEnd, 0, 0)}`;
        }

        instRepeat.value = 'daily';
        instForever.checked = true;
        instUntil.value = '';
        syncInstRepeatExtras('daily');

        if (instPlaybackMode) instPlaybackMode.value = 'play_items_as_per_count';
        if (instCount) instCount.value = '1';
        if (instCycle) instCycle.value = 'cycle';

        instanceModal.style.display = 'flex';
    }

    function openInstanceModalForEdit(index) {
        currentEditingItemIndex = index;
        const item = scheduleItems[index];
        document.getElementById('instance-modal-heading').textContent = 'Edit Schedule Instance';

        selectedPlaylistName.textContent = item.name;
        instPlaylistId.value = item.playlist_id || '';

        const dateStr = item.start_date || '2026-10-14';
        let m = '10', d = '14', y = '2026';
        if (dateStr && dateStr.includes('-')) {
            const dp = dateStr.split('-');
            y = dp[0]; m = dp[1]; d = dp[2];
        }
        const startClock = parseClockTo24(item.start_time || '05:00') || { hour: 5, minute: 0 };
        const stopClock = parseClockTo24(item.end_time || '06:00') || { hour: 6, minute: 0 };
        instStart.value = `${m}/${d}/${y}, ${formatTime12(startClock.hour, startClock.minute, startClock.second || 0)}`;
        instStop.value = `${m}/${d}/${y}, ${formatTime12(stopClock.hour, stopClock.minute, stopClock.second || 0)}`;

        let repeatMode = item.repeat || 'daily';
        let repeatDays = item.repeat_days;
        if (repeatMode === 'weekdays') {
            repeatMode = 'weekly';
            repeatDays = ['1', '2', '3', '4', '5'];
        } else if (repeatMode === 'weekends') {
            repeatMode = 'weekly';
            repeatDays = ['6', '7'];
        } else if (!['never', 'daily', 'weekly'].includes(repeatMode)) {
            repeatMode = 'daily';
        }
        instRepeat.value = repeatMode;
        instForever.checked = repeatMode !== 'never'
            && item.repeat_forever !== false
            && item.repeat_forever !== 0
            && item.repeat_forever !== '0';
        instUntil.value = '';
        syncInstRepeatExtras(repeatMode, repeatDays);

        if (!instForever.checked && repeatMode !== 'never' && item.end_date) {
            let um = '10', ud = '14', uy = '2026';
            const endRaw = String(item.end_date).slice(0, 10);
            if (endRaw.includes('-')) {
                const udp = endRaw.split('-');
                uy = udp[0]; um = udp[1]; ud = udp[2];
            }
            instUntil.value = `${um}/${ud}/${uy}`;
            instUntil.disabled = false;
        }

        if (instPlaybackMode) instPlaybackMode.value = item.playback_mode || 'play_items_as_per_count';
        if (instCount) instCount.value = item.overlap_count || 1;
        if (instCycle) instCycle.value = item.overlap_cycle || 'cycle';

        instanceModal.style.display = 'flex';
    }

    btnCancelInstance.addEventListener('click', function () {
        instanceModal.style.display = 'none';
        const popup = document.getElementById('inst-calendar-picker-popup');
        if (popup) popup.style.display = 'none';
    });

    instRepeat.addEventListener('change', function () {
        syncInstRepeatExtras(this.value);
    });

    instForever.addEventListener('change', function () {
        syncInstUntilVisibility();
    });

    // Save Instance (Done Button in Modal)
    btnDoneInstance.addEventListener('click', function () {
        const startVal = instStart.value;
        const stopVal = instStop.value;

        if (!startVal || !stopVal) {
            alert('Please select start and stop times.');
            return;
        }

        const parsedStart = parseInstanceDateTime(startVal, 5);
        const parsedStop = parseInstanceDateTime(stopVal, 6);

        const startDatePart = parsedStart.date;
        const startTimePart = parsedStart.time;

        const stopDatePart = parsedStop.date;
        const stopTimePart = parsedStop.time;

        const startDay = dateFromIso(startDatePart);
        if (startDay && startDay < startOfToday()) {
            alert('First start must be today or a future date.');
            return;
        }
        const startAt = dateFromInstanceParts(startDatePart, startTimePart);
        const stopAt = dateFromInstanceParts(stopDatePart, stopTimePart);
        if (!(stopAt > startAt)) {
            alert('First stop must be after the first start date and time.');
            return;
        }

        const never = instRepeat.value === 'never';
        const weekly = instRepeat.value === 'weekly';
        const checkedDays = weekly
            ? Array.from(instDays).filter(cb => cb.checked && !cb.disabled).map(cb => cb.value)
            : [];

        if (weekly && checkedDays.length === 0) {
            alert('Select at least one day for a weekly repeat.');
            return;
        }

        let untilDateIso = null;
        if (never) {
            untilDateIso = stopDatePart;
        } else if (!instForever.checked) {
            if (!instUntil.value) {
                alert('Choose a Repeat Until date, or check Repeat forever.');
                return;
            }
            const uParts = instUntil.value.trim().split('/');
            if (uParts.length === 3) {
                untilDateIso = `${uParts[2]}-${uParts[0].padStart(2, '0')}-${uParts[1].padStart(2, '0')}`;
            } else {
                untilDateIso = instUntil.value;
            }
            if (startDatePart && untilDateIso.slice(0, 10) < startDatePart) {
                alert('Repeat until must be on or after the first start date.');
                return;
            }
        }

        const plId = instPlaylistId.value;
        const plName = selectedPlaylistName.textContent || 'Scheduled Instance';

        const newItemData = {
            id: currentEditingItemIndex >= 0 ? scheduleItems[currentEditingItemIndex].id : 0,
            playlist_id: plId ? parseInt(plId) : null,
            name: plName,
            start_time: startTimePart,
            end_time: stopTimePart,
            start_date: startDatePart,
            end_date: untilDateIso,
            repeat: instRepeat.value,
            repeat_days: checkedDays,
            repeat_forever: never ? 0 : (instForever.checked ? 1 : 0),
            playback_mode: (instPlaybackMode ? instPlaybackMode.value : 'play_items_as_per_count'),
            overlap_count: (instCount ? parseInt(instCount.value) : 1) || 1,
            overlap_cycle: (instCycle ? instCycle.value : 'cycle'),
            color: colorForPlaylist(plId, currentEditingItemIndex),
            track: currentEditingItemIndex >= 0
                ? (scheduleItems[currentEditingItemIndex].track || 2)
                : 2,
        };

        if (currentEditingItemIndex >= 0) {
            scheduleItems[currentEditingItemIndex] = newItemData;
        } else {
            scheduleItems.push(newItemData);
        }

        instanceModal.style.display = 'none';
        renderCalendar();
    });

    // ------------------------------------------------------------------------
    // Playlist Picker Modal
    // ------------------------------------------------------------------------
    btnChoosePlaylist.addEventListener('click', function () {
        pickerTarget = 'instance';
        document.getElementById('picker-modal-title').textContent = 'Select Playlist for Instance';
        pickerModal.style.display = 'flex';
    });

    if (btnOpenDefaultModal) {
        btnOpenDefaultModal.addEventListener('click', function () {
            if (hasDefaultPlaylist()) {
                openInstanceModalForNew(localDateKey(new Date()), 2, 5);
            } else {
                pickerTarget = 'default';
                document.getElementById('picker-modal-title').textContent = 'Select Default Playlist';
                pickerModal.style.display = 'flex';
            }
        });
    }

    if (defaultBanner) {
        defaultBanner.addEventListener('click', function () {
            pickerTarget = 'default';
            document.getElementById('picker-modal-title').textContent = 'Select Default Playlist';
            pickerModal.style.display = 'flex';
        });
    }

    btnClosePicker.addEventListener('click', function () {
        pickerModal.style.display = 'none';
    });

    pickerSearch.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        pickerItems.forEach(item => {
            const name = (item.dataset.name || '').toLowerCase();
            item.style.display = name.includes(q) ? 'flex' : 'none';
        });
    });

    pickerItems.forEach(item => {
        item.addEventListener('click', function () {
            const id = this.dataset.id;
            const name = this.dataset.name;

            if (pickerTarget === 'instance') {
                selectedPlaylistName.textContent = name;
                instPlaylistId.value = id;
            } else if (pickerTarget === 'default') {
                createDefaultDaySchedule(id, name);
            }

            pickerModal.style.display = 'none';
        });
    });

    // ------------------------------------------------------------------------
    // Drawer Items List (Right Section)
    // ------------------------------------------------------------------------
    function hasDefaultPlaylist() {
        return !!(hiddenDefaultPlId && String(hiddenDefaultPlId.value || '').trim());
    }

    function syncScheduleAddButton() {
        const bannerWrap = defaultBanner ? defaultBanner.closest('.zt-default-banner-wrap') : null;
        if (bannerWrap) bannerWrap.style.display = 'block';

        const hasDef = hasDefaultPlaylist();
        if (btnOpenDefaultModal) {
            if (hasDef) {
                btnOpenDefaultModal.style.background = '#059669';
                btnOpenDefaultModal.innerHTML = '<span style="font-size: 14px; margin-right: 4px; font-weight: 700;">+</span> <span>ADD NEW ITEM</span>';
            } else {
                btnOpenDefaultModal.style.background = '#059669';
                btnOpenDefaultModal.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> <span>ADD DEFAULT PLAYLIST</span>';
            }
        }
    }

    function paintDefaultBanner(name) {
        if (!defaultBannerText) return;
        defaultBannerText.textContent = '';
        if (!name) {
            defaultBannerText.textContent = 'Click to add Default Playlist';
            syncScheduleAddButton();
            return;
        }
        const title = document.createElement('div');
        title.className = 'zt-default-banner-name';
        title.textContent = name;
        const sub = document.createElement('div');
        sub.className = 'zt-default-banner-sub';
        sub.textContent = '24 hours a day for 365 days';
        defaultBannerText.appendChild(title);
        defaultBannerText.appendChild(sub);
        syncScheduleAddButton();
    }

    function isAllDayDefaultItem(item, playlistId) {
        if (!item || !playlistId) return false;
        return String(item.playlist_id) === String(playlistId)
            && String(item.start_time || '').slice(0, 5) === '00:00'
            && String(item.end_time || '').slice(0, 5) === '23:59';
    }

    function isAutoUntitledName(name) {
        return /^untitled schedule \d+$/i.test(String(name || '').trim());
    }

    function applyDefaultScheduleName() {
        const current = (hiddenName && hiddenName.value) || (displayTitle && displayTitle.textContent) || '';
        if (!isAutoUntitledName(current)) {
            return;
        }
        const next = suggestedDefaultScheduleName;
        if (!next || scheduleNameTaken(next)) {
            return;
        }
        if (displayTitle) displayTitle.textContent = next;
        if (hiddenName) hiddenName.value = next;
        if (inputTitle) inputTitle.value = next;
        const previewName = document.getElementById('preview-schedule-name');
        if (previewName) previewName.textContent = next;
    }

    function createDefaultDaySchedule(id, name) {
        const previousId = hiddenDefaultPlId ? hiddenDefaultPlId.value : '';
        if (hiddenDefaultPlId) hiddenDefaultPlId.value = id;
        paintDefaultBanner(name);
        applyDefaultScheduleName();

        const start = new Date();
        const end = new Date(start.getFullYear(), start.getMonth(), start.getDate() + 365);
        const existingIndex = scheduleItems.findIndex(it => isAllDayDefaultItem(it, previousId) || isAllDayDefaultItem(it, id));
        const kept = existingIndex >= 0 ? scheduleItems[existingIndex] : null;

        const item = {
            id: kept ? kept.id : 0,
            playlist_id: id,
            name: name,
            start_time: '00:00',
            end_time: '23:59',
            start_date: localDateKey(start),
            end_date: localDateKey(end),
            repeat: 'daily',
            repeat_days: ['1', '2', '3', '4', '5', '6', '7'],
            repeat_forever: 0,
            playback_mode: 'play_items_as_per_count',
            overlap_count: 1,
            overlap_cycle: 'cycle',
            color: colorForPlaylist(id, existingIndex),
            track: 1,
        };

        if (existingIndex >= 0) {
            scheduleItems[existingIndex] = item;
        } else {
            scheduleItems.push(item);
        }

        renderCalendar();
    }

    function setPlaylistColor(item, swatch) {
        const color = swatch.value.toLowerCase();
        const belongsToPlaylist = candidate => candidate === item || samePlaylist(candidate.playlist_id, item.playlist_id);

        if (scheduleItems.some(candidate => !belongsToPlaylist(candidate) && candidate.color === color)) {
            swatch.value = item.color;
            colorStatus.textContent = 'This color is already used by another playlist. Choose a different color.';
            colorStatus.hidden = false;
            return;
        }

        colorStatus.hidden = true;
        scheduleItems.forEach((candidate, index) => {
            if (!belongsToPlaylist(candidate)) return;
            candidate.color = color;
            document.querySelectorAll('[data-schedule-color-index="' + index + '"]').forEach(element => {
                paintScheduleColor(element, color);
                const input = element.querySelector('.zt-schedule-color-input');
                if (input) input.value = color;
            });
        });
        syncHiddenInputs();
    }

    function renderDrawerItems() {
        if (!drawerList) return;
        drawerList.innerHTML = '';
        colorStatus.hidden = true;
        syncScheduleAddButton();

        if (scheduleItems.length === 0) {
            if (drawerEmptyMsg) drawerList.appendChild(drawerEmptyMsg);
            return;
        }

        const ordered = scheduleItems
            .map((it, idx) => ({ it, idx }))
            .sort((a, b) => Number(isAllDayDefaultItem(b.it, hiddenDefaultPlId ? hiddenDefaultPlId.value : '')) - Number(isAllDayDefaultItem(a.it, hiddenDefaultPlId ? hiddenDefaultPlId.value : '')));

        ordered.forEach(({ it, idx }) => {
            const isDefault = isAllDayDefaultItem(it, hiddenDefaultPlId ? hiddenDefaultPlId.value : '');
            const card = document.createElement('div');
            card.className = 'zt-drawer-item-card zt-drawer-chip';
            card.dataset.scheduleColorIndex = idx;
            paintScheduleColor(card, it.color);
            const row = document.createElement('div');
            row.className = 'zt-drawer-chip-main';
            const icon = document.createElement('span');
            icon.className = 'zt-drawer-chip-icon';
            icon.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>';
            const title = document.createElement('div');
            title.className = 'zt-drawer-chip-name';
            const baseName = it.name || 'Scheduled item';
            title.textContent = isDefault ? (baseName + ' (default)') : baseName;
            row.appendChild(icon);
            row.appendChild(title);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'zt-btn-remove-item zt-drawer-chip-remove';
            remove.setAttribute('aria-label', 'Remove ' + baseName);
            remove.textContent = '×';
            card.appendChild(row);
            const swatch = document.createElement('input');
            swatch.type = 'color';
            swatch.className = 'zt-schedule-color-input';
            swatch.value = it.color;
            swatch.title = 'Change color for ' + baseName;
            swatch.setAttribute('aria-label', swatch.title);
            swatch.addEventListener('click', event => event.stopPropagation());
            swatch.addEventListener('change', () => setPlaylistColor(it, swatch));
            card.appendChild(swatch);
            card.appendChild(remove);

            card.addEventListener('click', function () {
                openInstanceModalForEdit(idx);
            });

            remove.addEventListener('click', function (e) {
                e.stopPropagation();
                const removed = scheduleItems[idx];
                scheduleItems.splice(idx, 1);
                if (isAllDayDefaultItem(removed, hiddenDefaultPlId ? hiddenDefaultPlId.value : '')) {
                    if (hiddenDefaultPlId) hiddenDefaultPlId.value = '';
                    paintDefaultBanner('');
                }
                renderCalendar();
            });

            drawerList.appendChild(card);
        });
    }

    if (hiddenDefaultPlId && hiddenDefaultPlId.value) {
        const savedName = (defaultPlaylist && String(defaultPlaylist.id) === String(hiddenDefaultPlId.value))
            ? defaultPlaylist.name
            : '';
        const pickerMatch = document.querySelector('.zt-picker-item[data-id="' + hiddenDefaultPlId.value + '"]');
        paintDefaultBanner((pickerMatch && pickerMatch.dataset.name) || savedName || 'Default playlist');
    } else {
        paintDefaultBanner('');
    }

    // ------------------------------------------------------------------------
    // Sync Hidden Form Inputs for Backend Submission
    // ------------------------------------------------------------------------
    function syncHiddenInputs() {
        hiddenItemsContainer.innerHTML = '';
        scheduleItems.forEach((it, idx) => {
            for (const [key, val] of Object.entries(it)) {
                if (key === 'repeat_days' && Array.isArray(val)) {
                    val.forEach(d => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `items[${idx}][repeat_days][]`;
                        input.value = d;
                        hiddenItemsContainer.appendChild(input);
                    });
                } else if (key === 'repeat_forever') {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${idx}][repeat_forever]`;
                    input.value = (val === true || val === '1' || val === 1 || val === 'true') ? '1' : '0';
                    hiddenItemsContainer.appendChild(input);
                } else if (val !== null && val !== undefined && val !== '') {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${idx}][${key}]`;
                    input.value = val;
                    hiddenItemsContainer.appendChild(input);
                }
            }
        });
    }

    // ------------------------------------------------------------------------
    // TV Preview Simulation
    // ------------------------------------------------------------------------
    let previewTimer = null;
    let previewIndex = 0;
    let previewItems = [];
    let previewToken = 0;

    function mediaForPlaylist(id) {
        if (!id || !playlistPreview) return [];
        const list = playlistPreview[id] || playlistPreview[String(id)];
        return Array.isArray(list) ? list.filter(item => item && item.url) : [];
    }

    function loadPlaylistPreview(id) {
        if (!id) return Promise.resolve([]);
        const key = String(id);
        const cached = mediaForPlaylist(key);
        if (cached.length) return Promise.resolve(cached);

        if (playlistPreviewRequests[key]) {
            return playlistPreviewRequests[key];
        }

        const url = playlistMediaUrls[key] || (`/playlists/${encodeURIComponent(key)}/media?studio=1`);
        playlistPreviewRequests[key] = fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('Could not load playlist media');
                return response.json();
            })
            .then(function (rows) {
                const list = Array.isArray(rows) ? rows.map(function (row) {
                    return {
                        name: row.name || 'Untitled Media',
                        type: row.type || 'image',
                        url: row.url || '',
                        duration: Number(row.duration) || 10,
                        studio: row.studio || { layers: [] },
                    };
                }).filter(function (item) { return item.url; }) : [];
                playlistPreview[key] = list;
                playlistPreview[id] = list;
                return list;
            })
            .catch(function () {
                playlistPreview[key] = [];
                return [];
            })
            .finally(function () {
                delete playlistPreviewRequests[key];
            });

        return playlistPreviewRequests[key];
    }

    function minutesOfClock(value) {
        const match = String(value || '').match(/^(\d{1,2}):(\d{2})/);
        if (!match) return null;
        return parseInt(match[1], 10) * 60 + parseInt(match[2], 10);
    }

    function stopSchedulePreview() {
        previewToken += 1;
        if (previewTimer) {
            clearTimeout(previewTimer);
            previewTimer = null;
        }
        const video = document.getElementById('preview-media-video');
        const img = document.getElementById('preview-media-img');
        if (video) {
            video.onended = null;
            video.pause();
            video.removeAttribute('src');
            video.load();
            video.style.display = 'none';
        }
        if (img) {
            img.onerror = null;
            img.removeAttribute('src');
            img.style.display = 'none';
        }
        const screen = document.getElementById('tv-screen-content');
        if (window.AnporStudio && screen) AnporStudio.clear(screen);
    }

    function showPreviewFallback(title, detail) {
        stopSchedulePreview();
        const fallback = document.getElementById('preview-media-fallback');
        if (fallback) fallback.style.display = 'flex';
        const track = document.getElementById('preview-active-track');
        const time = document.getElementById('preview-active-time');
        const hud = document.getElementById('preview-media-hud');
        if (track) track.textContent = title;
        if (time) time.textContent = detail;
        if (hud) hud.textContent = '';
    }

    function previewSlot() {
        const now = new Date();
        const minutes = now.getHours() * 60 + now.getMinutes();
        const matches = scheduleItems.filter(item => {
            const start = minutesOfClock(item.start_time);
            const end = minutesOfClock(item.end_time);
            if (start === null || end === null || start === end) return false;
            if (start < end) return minutes >= start && minutes < end;
            return minutes >= start || minutes < end;
        });
        return {
            item: matches[0] || scheduleItems[0] || null,
            live: matches.length > 0,
        };
    }

    function playPreviewMedia(slotLabel, rangeLabel) {
        if (!previewItems.length) return;
        if (previewIndex >= previewItems.length) previewIndex = 0;
        const token = previewToken;
        const media = previewItems[previewIndex];
        const duration = Math.max(parseInt(media.duration, 10) || 10, 1);
        const fallback = document.getElementById('preview-media-fallback');
        const img = document.getElementById('preview-media-img');
        const video = document.getElementById('preview-media-video');
        const hud = document.getElementById('preview-media-hud');
        if (fallback) fallback.style.display = 'none';
        if (hud) {
            hud.textContent = `${slotLabel} · ${rangeLabel} · ${previewIndex + 1} of ${previewItems.length}${media.name ? ' · ' + media.name : ''}`;
        }

        const advance = () => {
            if (token !== previewToken) return;
            if (previewTimer) {
                clearTimeout(previewTimer);
                previewTimer = null;
            }
            previewToken += 1;
            previewIndex += 1;
            playPreviewMedia(slotLabel, rangeLabel);
        };

        const screen = document.getElementById('tv-screen-content');
        const studio = media.studio || {};
        if (String(media.type || '').toLowerCase() === 'video' && video) {
            if (img) img.style.display = 'none';
            video.style.display = 'block';
            if (window.AnporStudio && screen) {
                AnporStudio.apply(screen, video, studio, { fitFallback: 'contain' });
            }
            video.onended = advance;
            video.muted = false;
            video.src = media.url;
            const playPromise = video.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => {
                    video.muted = true;
                    video.play().catch(() => {});
                });
            }
            previewTimer = setTimeout(advance, (Math.max(duration, 5) * 1000) + 1500);
            return;
        }

        if (video) {
            video.onended = null;
            video.pause();
            video.style.display = 'none';
        }
        if (img) {
            img.style.display = 'block';
            img.alt = media.name || '';
            img.onerror = () => {
                img.style.display = 'none';
                if (fallback) fallback.style.display = 'flex';
                const track = document.getElementById('preview-active-track');
                const time = document.getElementById('preview-active-time');
                if (track) track.textContent = media.name || 'Media';
                if (time) time.textContent = 'This file could not be played.';
            };
            img.src = media.url;
            if (window.AnporStudio && screen) {
                AnporStudio.apply(screen, img, studio, { fitFallback: 'contain' });
            }
        }
        previewIndex += 1;
        previewTimer = setTimeout(() => {
            if (token !== previewToken) return;
            previewToken += 1;
            playPreviewMedia(slotLabel, rangeLabel);
        }, duration * 1000);
    }

    function openSchedulePreview() {
        const nameEl = document.getElementById('preview-schedule-name');
        if (nameEl) nameEl.textContent = hiddenName.value || suggestedScheduleName;
        const picked = previewSlot();
        if (!picked.item) {
            showPreviewFallback('Nothing to preview', 'Click a time slot on the calendar and choose a playlist first.');
            previewModal.style.display = 'flex';
            return;
        }
        const range = `${formatStoredTime12(picked.item.start_time)} - ${formatStoredTime12(picked.item.end_time)} (${picked.item.repeat || 'daily'})`;
        const note = picked.live ? '' : ' · not playing now';
        const slotLabel = picked.item.name || 'Scheduled slot';
        showPreviewFallback(slotLabel, `${range}${note} · loading playlist…`);
        previewModal.style.display = 'flex';
        loadPlaylistPreview(picked.item.playlist_id).then(function (items) {
            previewItems = items;
            previewIndex = 0;
            if (!previewItems.length) {
                showPreviewFallback(slotLabel, `${range}${note} · this playlist has no media`);
                return;
            }
            stopSchedulePreview();
            playPreviewMedia(slotLabel, range + note);
        });
    }

    function closeSchedulePreview() {
        stopSchedulePreview();
        previewModal.style.display = 'none';
    }

    btnPreview.addEventListener('click', function () {
        if (!scheduleItems.length) {
            alert('Add a time slot on the calendar and choose a playlist before preview.');
            return;
        }
        openSchedulePreview();
    });

    btnClosePreview.addEventListener('click', closeSchedulePreview);
    previewModal.addEventListener('click', function (e) {
        if (e.target === previewModal) closeSchedulePreview();
    });

    // Initial render
    renderCalendar();

    if (form) {
        form.addEventListener('submit', function (e) {
            syncHiddenInputs();
            if (scheduleNameTaken(hiddenName.value)) {
                e.preventDefault();
                alert('That schedule name is already used. Pick another name.');
            }
        });
    }

    // Dynamic Live Interval: updates red line position as time moves (every 10s)
    function updateFormLiveNowLines() {
        const now = new Date();
        const curH = now.getHours();
        const curM = now.getMinutes();
        const curS = now.getSeconds();
        const hourHeight = 35;
        const nowTop = (curH + curM / 60 + curS / 3600) * hourHeight;

        document.querySelectorAll('.zt-now-red-line').forEach(line => {
            line.style.top = `${nowTop}px`;
        });
    }
    setInterval(updateFormLiveNowLines, 10000);
});
</script>
@endsection
