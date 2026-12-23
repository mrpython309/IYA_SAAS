@extends('layouts.admin')

@section('title', 'Playlists')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/playlist-module.css') }}?v={{ file_exists(public_path('css/playlist-module.css')) ? filemtime(public_path('css/playlist-module.css')) : time() }}">
@endpush

@section('content')
<div class="zt-compact-split">
    {{-- Master-Detail Split: TWO DISTINCT SECTIONS (SPLIT LAYOUT) --}}
    <div class="zt-split-panels zt-playlist-split-wrap">

        {{-- LEFT CARD: Master Playlist Table --}}
        <section class="zt-playlist-master-card">
            {{-- Top Action Bar matching Screenshot 1 & 2 --}}
            <div class="zt-playlist-action-bar">
                <div class="zt-playlist-search-wrap">
                    <form method="GET" action="{{ route('playlists.index') }}" id="search-form" style="margin: 0; display: flex; width: 100%;">
                        <input type="hidden" name="updated_order" value="{{ $updatedOrder }}">
                        <input type="text" name="q" id="playlist-search-input" value="{{ request('q') }}"
                               placeholder="Search By Text" autocomplete="off" class="zt-search-input">
                        <button type="submit" class="zt-search-btn" title="Search">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                        </button>
                    </form>
                </div>

                <div class="zt-playlist-action-buttons">
                    {{-- Delete button - visible when at least one playlist is checked (Screenshot 1) --}}
                    <form id="bulk-delete-form" method="POST" action="{{ route('playlists.bulk-destroy') }}" style="display: none; margin: 0;">
                        @csrf
                        <div id="bulk-delete-inputs"></div>
                        <button type="button" class="zt-btn-delete-selected" id="btn-delete-selected" onclick="promptBulkPlaylistDelete(event)">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="3 6 5 6 21 6"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                            </svg>
                            Delete
                        </button>
                    </form>

                    @if (auth()->user()->hasPermission('playlists.manage'))
                        <a href="{{ route('playlists.create') }}" class="zt-btn-add-playlist">
                            + ADD PLAYLIST
                        </a>
                    @endif
                </div>
            </div>

            <p id="playlist-search-status" class="zt-playlist-search-status" role="status" hidden></p>

            <div id="playlist-results" class="zt-playlist-results">
                @fragment('playlist-results')
                {{-- Table with Independent Scroll --}}
                <div class="zt-playlist-table-wrap">
                    <table class="zt-playlist-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">
                                    <input type="checkbox" id="select-all-playlists" class="zt-cb-main" title="Select all">
                                </th>
                                <th>PLAYLIST NAME</th>
                                <th style="text-align: center; width: 15%;">DISPLAY COUNT</th>
                                <th style="text-align: center; width: 15%;">MEDIA COUNT</th>
                                @include('admin.partials.updated-sort-heading')
                                <th style="text-align: right; width: 108px; padding-right: 20px;">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="playlist-table-body">
                            @forelse ($playlists as $pl)
                                @php
                                    $screensData = $pl->assigned_screens ?? [];
                                    $schedulesData = $pl->assigned_schedules ?? [];
                                    $directScheduleNames = collect($schedulesData)->pluck('name')->filter();
                                    $defaultNames = $pl->defaultSchedules?->pluck('name') ?? collect();
                                    $itemNames = $pl->scheduleItems?->map(fn($si) => $si->schedule?->name)->filter() ?? collect();
                                    $assignmentSchedules = $pl->assignments?->map(fn($as) => $as->schedule?->name)->filter() ?? collect();
                                    $allScheduleNames = $directScheduleNames->merge($defaultNames)->merge($itemNames)->merge($assignmentSchedules)->filter()->unique()->values()->all();
                                    $timeAgo = $pl->updated_at ? $pl->updated_at->diffForHumans(null, true, false).' ago' : '—';
                                @endphp
                                <tr class="zt-playlist-tr"
                                    data-id="{{ $pl->id }}"
                                    data-name="{{ $pl->name }}"
                                    data-display-count="{{ $pl->display_count ?? 0 }}"
                                    data-media-count="{{ $pl->items_count ?? 0 }}"
                                    data-updated="{{ $timeAgo }}"
                                    data-edit-url="{{ route('playlists.edit', $pl) }}"
                                    data-destroy-url="{{ route('playlists.destroy', $pl) }}"
                                    data-assign-url="{{ route('assignments.create', ['playlist_id' => $pl->id]) }}"
                                    data-media-url="{{ route('playlists.media', $pl, false) }}"
                                    data-screens="{{ json_encode($screensData) }}"
                                    data-schedules="{{ json_encode($schedulesData) }}"
                                    data-schedule-names="{{ json_encode($allScheduleNames) }}">
                                    <td style="text-align: center;" onclick="event.stopPropagation();">
                                        <input type="checkbox" class="zt-playlist-cb" value="{{ $pl->id }}">
                                    </td>
                                    <td>
                                        <span class="zt-playlist-name-txt">{{ $pl->name }}</span>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="zt-count-num">{{ $pl->display_count ?? 0 }}</span>
                                    </td>
                                    <td style="text-align: center;">
                                        <span class="zt-count-num">{{ $pl->items_count ?? 0 }}</span>
                                    </td>
                                    <td style="text-align: right; color: #475569; font-size: 13.5px; font-weight: 500; white-space: nowrap;">
                                        {{ $timeAgo }}
                                    </td>
                                    <td style="text-align: right; white-space: nowrap; padding-right: 20px;" onclick="event.stopPropagation();">
                                        <div style="display: inline-flex; gap: 6px; align-items: center; justify-content: flex-end;">
                                            <a href="{{ route('playlists.edit', $pl) }}" class="zt-action-icon-btn zt-action-edit" title="Edit Playlist {{ $pl->name }}" aria-label="Edit Playlist {{ $pl->name }}">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M12 20h9"/>
                                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                                </svg>
                                            </a>
                                            <form method="POST" action="{{ route('playlists.duplicate', $pl) }}" style="display: inline; margin: 0;">
                                                @csrf
                                                <button type="submit" class="zt-action-icon-btn zt-action-clone" title="Clone Playlist {{ $pl->name }}" aria-label="Clone Playlist {{ $pl->name }}">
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
                                    <td colspan="6" class="zt-table-empty">
                                        <div style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 4px;">No Playlists Found</div>
                                        <div style="font-size: 13px; color: #64748b;">{{ request()->filled('q') ? 'Try a different search term.' : 'Click "+ ADD PLAYLIST" to create your first content playlist.' }}</div>
                                        @if (!request()->filled('q') && auth()->user()->hasPermission('playlists.manage'))
                                            <div style="margin-top: 14px;">
                                                <a class="zt-btn-add-playlist" href="{{ route('playlists.create') }}">
                                                    + ADD PLAYLIST
                                                </a>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($playlists->hasPages())
                    <div class="zt-playlist-pagination">
                        {{ $playlists->links() }}
                    </div>
                @endif
                @endfragment
            </div>
        </section>

        {{-- RIGHT CARD: Master-Detail Inspector Panel --}}
        <aside class="zt-playlist-detail-card" id="playlist-detail-card">
            {{-- STATE 1: Empty / No Playlist Selected (Screenshot 2 Replica) --}}
            <div id="panel-empty-state" class="zt-empty-view">
                <div class="zt-empty-icon-wrap">
                    <svg width="68" height="68" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="4" width="20" height="16" rx="2"/>
                        <line x1="6" y1="2" x2="18" y2="2"/>
                        <polygon points="10 9 15 12 10 15 10 9" fill="#94a3b8" stroke="none"/>
                    </svg>
                </div>
                <h3 class="zt-empty-heading">No Playlist Selected</h3>
                <div class="zt-empty-subcard">
                    Select a playlist to view more information.
                </div>
            </div>

            {{-- STATE 2: Playlist Selected Inspector (Screenshot 1 Replica) --}}
            <div id="panel-selected-state" style="display: none; height: 100%; flex-direction: column;">
                {{-- Inspector Header matching Screenshot 1 --}}
                <div class="zt-inspector-header">
                    <div class="zt-inspector-heading">
                        <h2 class="zt-inspector-title" id="inspector-title">NIT-Daily Lunch Menu</h2>
                    </div>

                    {{-- Three Dots Menu --}}
                    <div style="position: relative;">
                        <button type="button" class="zt-dots-btn" id="inspector-dots-btn" title="More Options">⋮</button>
                        <div class="zt-dots-dropdown" id="inspector-dropdown" style="display: none;">
                            <a href="#" id="dropdown-edit-btn" class="zt-dropdown-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Edit Playlist
                            </a>
                            <a href="#" id="dropdown-assign-btn" class="zt-dropdown-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                                Assign to Screen
                            </a>
                            <button type="button" id="dropdown-preview-btn" class="zt-dropdown-item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                Preview Playlist
                            </button>
                            <form id="dropdown-delete-form" method="POST" action="" style="margin: 0;">
                                @csrf @method('DELETE')
                                <button type="button" class="zt-dropdown-item danger" onclick="promptSinglePlaylistDelete(event)">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    Delete Playlist
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Quick Metrics: Media Count | Last Updated --}}
                <div class="zt-inspector-metrics">
                    <div class="zt-metric-box">
                        <span class="zt-metric-label">Media Count</span>
                        <span class="zt-metric-val" id="inspector-media-count">2</span>
                    </div>
                    <div class="zt-metric-divider"></div>
                    <div class="zt-metric-box">
                        <span class="zt-metric-label">Last Updated</span>
                        <span class="zt-metric-val" id="inspector-updated-time">18 hours ago</span>
                    </div>
                </div>

                {{-- Inspector Tabs: MEDIA | DISPLAYS | SCHEDULES --}}
                <div class="zt-inspector-tabs">
                    <button type="button" class="zt-inspector-tab active" data-tab="media" onclick="switchInspectorTab('media', this)">MEDIA</button>
                    <button type="button" class="zt-inspector-tab" data-tab="displays" onclick="switchInspectorTab('displays', this)">DISPLAYS</button>
                    <button type="button" class="zt-inspector-tab" data-tab="schedules" onclick="switchInspectorTab('schedules', this)">SCHEDULES</button>
                </div>

                {{-- Tab Body --}}
                <div class="zt-inspector-tab-content">
                    {{-- TAB 1: MEDIA (Numbered items with thumbnail & filename matching Screenshot 1) --}}
                    <div id="tab-pane-media" class="zt-tab-pane active">
                        <div id="inspector-media-list" class="zt-media-items-list">
                            {{-- Dynamically populated via JS --}}
                        </div>
                        <div id="inspector-media-empty" class="zt-pane-empty" style="display: none;">
                            <p style="margin: 0; color: #64748b; font-size: 13px;">No media items added yet to this playlist.</p>
                            <a href="#" id="inspector-empty-add-btn" class="btn small" style="margin-top: 10px; background: #059669; color: #fff;">+ Add Media</a>
                        </div>
                    </div>

                    {{-- TAB 2: DISPLAYS --}}
                    <div id="tab-pane-displays" class="zt-tab-pane" style="display: none;">
                        <div id="inspector-displays-list" class="zt-displays-items-list">
                            {{-- Dynamically populated via JS --}}
                        </div>
                        <div id="inspector-displays-empty" class="zt-pane-empty" style="display: none;">
                            <p style="margin: 0; color: #64748b; font-size: 13px;">No displays currently assigned to this playlist.</p>
                            <a href="{{ route('assignments.create') }}" class="btn small" style="margin-top: 10px; background: #059669; color: #fff;">Assign Content</a>
                        </div>
                    </div>

                    {{-- TAB 3: SCHEDULES --}}
                    <div id="tab-pane-schedules" class="zt-tab-pane" style="display: none;">
                        <div id="inspector-schedules-list" class="zt-schedules-items-list">
                            {{-- Dynamically populated via JS --}}
                        </div>
                        <div id="inspector-schedules-empty" class="zt-pane-empty" style="display: none;">
                            <p style="margin: 0; color: #64748b; font-size: 13px;">No active playback schedule rules set for this playlist.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STATE 3: Multiple Playlists Selected (Matches Screenshot 2) --}}
            <div id="panel-multi-state" class="zt-inspector-multi-view" style="display: none; height: 100%; flex-direction: column;">
                {{-- Multi Header with solid application green background (#059669) --}}
                <div class="zt-playlist-selection-header">
                    <h2 class="zt-multi-title" id="multi-selected-heading"></h2>
                    <div style="position: relative;">
                        <button type="button" class="zt-multi-dots-btn" id="multi-dots-btn" title="Options">⋮</button>
                        <div class="zt-dots-dropdown" id="multi-dots-dropdown" style="display: none; position: absolute; right: 0; top: 100%; z-index: 100; min-width: 160px;">
                            <button type="button" class="zt-dropdown-item" id="multi-deselect-btn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                                Deselect All
                            </button>
                            <button type="button" class="zt-dropdown-item danger" id="multi-bulk-delete-btn" onclick="promptBulkPlaylistDelete(event)">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                Delete Selected
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Subheader row: PLAYLIST NAME | MEDIA COUNT --}}
                <div class="zt-multi-subhead">
                    <span>PLAYLIST NAME</span>
                    <span>MEDIA COUNT</span>
                </div>

                {{-- Accordion List of Selected Playlists --}}
                <div class="zt-multi-accordion-list" id="multi-playlist-accordion">
                    {{-- Dynamically populated via JS --}}
                </div>
            </div>
        </aside>

    </div>
</div>

<div id="playlist-preview-modal" class="zt-preview-modal-overlay" style="display: none;">
    <div class="zt-preview-modal-dialog" onclick="event.stopPropagation();">
        <div class="zt-preview-modal-head">
            <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                <span style="font-size: 18px;">📺</span>
                <span id="playlist-preview-title">Playlist Preview</span>
            </div>
            <button type="button" class="zt-preview-close-btn" id="playlist-preview-close" aria-label="Close preview">✕</button>
        </div>
        <div class="zt-preview-screen">
            <div class="zt-preview-stage">
                <img id="playlist-preview-img" alt="" style="display: none;">
                <video id="playlist-preview-video" preload="none" controls style="display: none;" autoplay playsinline></video>
                <div id="playlist-preview-empty" class="zt-preview-empty" style="display: none;">This playlist has no media to preview.</div>
            </div>
            <div class="zt-preview-hud">
                <span id="playlist-preview-status">Item 1 of 1</span>
                <span id="playlist-preview-timer">10s</span>
            </div>
        </div>
        <div class="zt-preview-modal-foot">
            <span>Simulating screen playback for the playlist shown on the right.</span>
            <button type="button" class="btn secondary small" id="playlist-preview-close-foot">Close Preview</button>
        </div>
    </div>
</div>

{{-- DELETE PLAYLIST CONFIRMATION MODAL --}}
<div id="modal-playlist-delete-confirm" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box" style="max-width: 480px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 class="zt-upload-modal-title" style="margin: 0; text-align: left; display: flex; align-items: center; gap: 7px; color: #059669;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                <span id="modal-playlist-delete-title">DELETE PLAYLIST</span>
            </h3>
            <button type="button" onclick="closePlaylistDeleteModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">✕</button>
        </div>

        <div id="modal-playlist-delete-body" style="margin-bottom: 16px;">
            {{-- Warning Box if present in schedules --}}
            <div id="modal-playlist-schedule-warning" style="display: none; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px;">
                <div style="font-size: 12.5px; color: #047857; font-weight: 600; margin-bottom: 6px;">
                    ⚠️ <span id="modal-playlist-schedule-msg">This playlist is present in the following schedule(s):</span>
                </div>
                <div id="modal-playlist-schedules-list" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>
            </div>

            <div id="modal-playlist-delete-prompt-text" style="font-size: 13.5px; color: #334155; line-height: 1.5;">
                Are you sure you want to delete this playlist?
            </div>
        </div>

        <div class="zt-upload-modal-actions" style="margin-top: 18px;">
            <button type="button" class="zt-btn-modal-cancel" onclick="closePlaylistDeleteModal()">Cancel</button>
            <button type="button" id="btn-confirm-playlist-delete" class="zt-btn-modal-upload" style="background: #059669;" onclick="executeConfirmedPlaylistDelete()">Delete</button>
        </div>
    </div>
</div>

<style>
/* Modal Delete & Upload styles */
.zt-upload-modal-box {
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
    width: 90%;
    max-width: 520px;
    padding: 26px 30px;
    box-sizing: border-box;
}
.zt-upload-modal-title {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: .05em;
    text-align: center;
    margin: 0 0 20px;
}
.zt-upload-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 24px;
}
.zt-btn-modal-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 7px 22px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
}
.zt-btn-modal-cancel:hover { background: #f8fafc; }
.zt-btn-modal-upload {
    background: #059669;
    border: none;
    border-radius: 6px;
    padding: 7px 24px;
    font-size: 13.5px;
    font-weight: 700;
    color: #ffffff;
    cursor: pointer;
    transition: background .15s ease;
}
.zt-btn-modal-upload:hover:not(:disabled) { background: #047857; }
.zt-btn-modal-upload:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}
.zt-delete-schedule-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
    font-weight: 700;
    font-size: 12px;
    padding: 2px 8px;
    border-radius: 5px;
    letter-spacing: 0.2px;
}
@media (max-width: 1100px) {
    .zt-playlist-split-wrap > .zt-playlist-master-card {
        flex: 1 0 auto;
    }
}

/* Master Table Card */
.zt-playlist-master-card {
    min-width: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* Action Bar */
.zt-playlist-action-bar {
    padding: 16px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
    gap: 16px;
    flex-wrap: wrap;
}

.zt-playlist-search-wrap {
    flex: 1;
    max-width: 280px;
    position: relative;
}

.zt-search-input {
    width: 100%;
    padding: 8px 36px 8px 14px;
    font-size: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: #0f172a;
    box-sizing: border-box;
    transition: border-color .15s;
}

.zt-search-input:focus {
    outline: none;
    border-color: #059669;
    box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.12);
}

.zt-search-btn {
    position: absolute;
    right: 8px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-playlist-action-buttons {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Red Delete Button matching Screenshot 1 */
.zt-btn-delete-selected {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    color: #dc2626;
    background: #ffffff;
    border: 1px solid #fca5a5;
    border-radius: 6px;
    cursor: pointer;
    transition: all .15s;
}

.zt-btn-delete-selected:hover {
    background: #fee2e2;
    border-color: #ef4444;
}

/* Green + ADD PLAYLIST button matching screenshot */
.zt-btn-add-playlist {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 20px;
    font-size: 12.5px;
    font-weight: 550;
    letter-spacing: .03em;
    color: #ffffff !important;
    background: #059669;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(5, 150, 105, 0.25);
    transition: background .15s;
}

.zt-btn-add-playlist:hover {
    background: #047857;
}

/* Master Table */
.zt-playlist-results {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
}

.zt-playlist-search-status {
    margin: 6px 16px;
    font-size: 13px;
}

.zt-playlist-table-wrap {
    flex: 1;
    overflow-y: auto;
    overflow-x: auto;
}

.zt-playlist-table {
    width: 100%;
    border-collapse: collapse;
}

.zt-playlist-table th {
    position: sticky;
    top: 0;
    z-index: 5;
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .05em;
    padding: 14px 18px;
    border-bottom: 0;
    text-align: left;
}

.zt-playlist-table td {
    padding: 16px 18px;
    border-bottom: 0;
    font-size: 13.5px;
    color: #1e293b;
    font-weight: 400;
    vertical-align: middle;
    background: #ffffff;
}

.zt-playlist-tr {
    cursor: pointer;
    transition: background .15s ease;
}

.zt-playlist-tr:hover td {
    background: #f8fafc;
}

/* Active / Selected Row (Screenshot 1) */
.zt-playlist-tr.is-selected td {
    background: #ecfdf5 !important;
}

.zt-playlist-tr.is-selected .zt-playlist-name-txt {
    color: #047857;
    font-weight: 550;
}

.zt-playlist-name-txt {
    overflow-wrap: anywhere;
    font-size: 13.5px;
    font-weight: 550;
    color: #0f172a;
    transition: color .15s;
}

.zt-count-num {
    font-size: 13px;
    font-weight: 550;
    color: #047857;
}

.zt-cb-main,
.zt-playlist-cb {
    width: 18px;
    height: 18px;
    accent-color: #059669;
    cursor: pointer;
    margin: 0;
}

.zt-table-empty {
    padding: 60px 20px;
    text-align: center;
}

.zt-playlist-pagination {
    padding: 10px 20px;
    border-top: 1px solid #f1f5f9;
    background: #ffffff;
}

/* RIGHT CARD: Inspector Panel */
.zt-playlist-detail-card {
    flex-shrink: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

@media (max-width: 1100px) {
    .zt-playlist-detail-card {
        width: 100%;
        height: 480px;
    }
}

/* Empty State (Screenshot 2) */
.zt-empty-view {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    padding: 40px 24px;
    text-align: center;
}

.zt-empty-icon-wrap {
    margin-bottom: 18px;
}

.zt-empty-heading {
    font-size: 15px;
    font-weight: 700;
    color: #1e293b;
    margin: 0 0 16px;
}

.zt-empty-subcard {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 24px;
    font-size: 12.5px;
    color: #64748b;
}

/* Inspector Header (Screenshot 1) */
.zt-inspector-header {
    padding: 20px 24px 10px;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}

.zt-inspector-heading {
    flex: 1;
    min-width: 0;
}

.zt-inspector-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    word-break: break-word;
}

.zt-dots-btn {
    background: none;
    border: none;
    font-size: calc(19px * var(--admin-dots-scale));
    font-weight: bold;
    color: #64748b;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    line-height: 1;
}

.zt-dots-btn:hover {
    background: #f8fafc;
    color: #475569;
}

.zt-dots-dropdown {
    position: absolute;
    right: 0;
    top: 30px;
    z-index: 20;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
    min-width: 190px;
    padding: 6px 0;
}

.zt-dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    font-size: 13px;
    color: #334155;
    text-decoration: none;
    cursor: pointer;
    width: 100%;
    background: none;
    border: none;
    text-align: left;
    box-sizing: border-box;
}

.zt-dropdown-item:hover {
    background: #f8fafc;
    color: #059669;
}

.zt-dropdown-item.danger {
    color: #dc2626;
}

.zt-dropdown-item.danger:hover {
    background: #fee2e2;
}

/* Inspector Metrics */
.zt-inspector-metrics {
    display: flex;
    align-items: center;
    padding: 8px 24px 16px;
    gap: 24px;
}

.zt-metric-box {
    display: flex;
    flex-direction: column;
}

.zt-metric-label {
    font-size: 11px;
    font-weight: 650;
    color: #64748b;
    margin-bottom: 2px;
}

.zt-metric-val {
    font-size: 14.5px;
    font-weight: 800;
    color: #0f172a;
}

.zt-metric-divider {
    width: 1px;
    height: 28px;
    background: #e2e8f0;
}

/* Tabs: MEDIA | DISPLAYS | SCHEDULES */
.zt-inspector-tabs {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 24px;
    background: #ffffff;
}

.zt-inspector-tab {
    background: none;
    border: none;
    padding: 10px 16px;
    font-size: 12px;
    font-weight: 550;
    letter-spacing: .06em;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: all .15s;
}

.zt-inspector-tab:hover {
    color: #059669;
}

.zt-inspector-tab.active {
    color: #059669;
    border-bottom-color: #059669;
}

/* Tab Content Area */
.zt-inspector-tab-content {
    flex: 1;
    overflow-y: auto;
    padding: 16px 20px;
    background: #ffffff;
}

.zt-tab-pane {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

/* Media Item Row matching Screenshot 1 */
.zt-media-item-row {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #f1f5f9;
    border-radius: 9px;
    background: #ffffff;
    text-align: left;
    font: inherit;
    cursor: pointer;
    transition: all .15s ease;
}

.zt-media-thumb-box span {
    position: relative;
    z-index: 1;
    color: #fff;
    font-size: 12px;
    pointer-events: none;
    text-shadow: 0 1px 2px rgba(0, 0, 0, 0.8);
}

.zt-media-item-row:hover {
    background: #f8fafc;
    border-color: #e2e8f0;
}

.zt-media-badge-num {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #f1f5f9;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.zt-media-thumb-box {
    width: 44px;
    height: 34px;
    border-radius: 5px;
    background: #0f172a;
    overflow: hidden;
    position: relative;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-media-thumb-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    pointer-events: none;
}

.zt-media-info {
    flex: 1;
    min-width: 0;
}

.zt-media-name {
    font-size: 13px;
    font-weight: 600;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.zt-media-meta {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 1px;
}

.zt-pane-empty {
    padding: 40px 20px;
    text-align: center;
    background: #f8fafc;
    border-radius: 8px;
    border: 1px dashed #cbd5e1;
}

/* Displays & Schedules items */
.zt-display-card-item,
.zt-schedule-card-item {
    padding: 10px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    background: #ffffff;
}

.zt-display-card-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-status-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
}

.zt-status-pill.online {
    background: #dcfce7;
    color: #15803d;
}

.zt-status-pill.offline {
    background: #fee2e2;
    color: #b91c1c;
}

.zt-preview-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.zt-preview-modal-dialog {
    background: #ffffff;
    border-radius: 12px;
    width: 100%;
    max-width: 760px;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    display: flex;
    flex-direction: column;
}

.zt-preview-modal-head {
    padding: 12px 18px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

#playlist-preview-title {
    font-weight: 700;
    color: #0f172a;
    font-size: 16px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.zt-preview-close-btn {
    background: none;
    border: none;
    font-size: 16px;
    cursor: pointer;
    color: #64748b;
    flex-shrink: 0;
}

.zt-preview-screen {
    width: 100%;
    height: 420px;
    background: #000;
    position: relative;
    overflow: hidden;
}

.zt-preview-stage,
#playlist-preview-img,
#playlist-preview-video {
    width: 100%;
    height: 100%;
}

.zt-preview-stage {
    display: flex;
    align-items: center;
    justify-content: center;
    background: #000;
}

#playlist-preview-img,
#playlist-preview-video {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.zt-preview-empty {
    color: #cbd5e1;
    font-size: 14px;
    padding: 24px;
    text-align: center;
}

.zt-preview-hud {
    position: absolute;
    bottom: 12px;
    left: 12px;
    right: 12px;
    display: flex;
    justify-content: space-between;
    gap: 12px;
    background: rgba(0, 0, 0, 0.7);
    color: #fff;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
}

.zt-preview-modal-foot {
    padding: 12px 18px;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    background: #f8fafc;
    font-size: 12px;
    color: #64748b;
}

/* Multi-selection inspector styles matching Screenshot 2 */
.zt-inspector-multi-view {
    display: flex;
    flex-direction: column;
    height: 100%;
    background: #ffffff;
    border-radius: 14px;
    overflow: hidden;
}

.zt-playlist-selection-header {
    background: #ecfdf5;
    color: #065f46;
    border-bottom: 1px solid #d1fae5;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top-left-radius: 14px;
    border-top-right-radius: 14px;
}

.zt-multi-title {
    margin: 0;
    font-size: 17px;
    color: inherit;
}

.zt-multi-dots-btn {
    background: none;
    border: none;
    color: inherit;
    font-size: calc(20px * var(--admin-dots-scale));
    cursor: pointer;
    line-height: 1;
    padding: 2px 6px;
    border-radius: 4px;
    transition: background .15s ease;
}

.zt-multi-dots-btn:hover {
    background: #d1fae5;
}

.zt-multi-subhead,
.zt-multi-item-header {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(65px, 24%) 20px;
    align-items: center;
    gap: 10px;
    padding-inline: 16px;
}

.zt-multi-subhead {
    padding-block: 10px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    letter-spacing: .05em;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}

.zt-multi-accordion-list {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    background: #ffffff;
}

.zt-multi-item-card {
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
    transition: background .12s ease;
}

.zt-multi-item-card:last-child {
    border-bottom: none;
}

.zt-multi-item-header {
    width: 100%;
    padding-block: 12px;
    border: 0;
    text-align: left;
    cursor: pointer;
    background: #ffffff;
    user-select: none;
    transition: background .15s ease;
}

.zt-multi-item-header:hover,
.zt-multi-item-header[aria-expanded="true"] {
    background: #f0fdf4;
}

.zt-multi-item-name {
    font-size: 13.5px;
    font-weight: 500;
    color: #1e293b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    padding-right: 12px;
}

.zt-multi-subhead > :nth-child(2),
.zt-multi-item-count {
    text-align: center;
}

.zt-multi-item-count {
    font-size: 13.5px;
    font-weight: 500;
    color: #1e293b;
}

.zt-multi-item-chevron {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #059669;
    transition: transform .2s ease;
}

.zt-multi-item-chevron svg {
    stroke: #059669;
}

.zt-multi-item-card.expanded .zt-multi-item-chevron {
    transform: rotate(180deg);
}

.zt-multi-item-body {
    display: none;
    padding: 14px 18px 18px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    border-bottom: 1px solid #e2e8f0;
}

.zt-multi-item-card.expanded .zt-multi-item-body {
    display: block;
}

.zt-acc-meta-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 10px;
    margin-bottom: 12px;
    border-bottom: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 8px;
}

.zt-acc-updated {
    font-size: 11.5px;
    color: #64748b;
    font-weight: 500;
}

.zt-acc-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.zt-acc-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    transition: all .15s ease;
}

.zt-acc-btn:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}

.zt-acc-btn-preview {
    color: #059669;
    border-color: #a7f3d0;
    background: #ecfdf5;
}

.zt-acc-btn-preview:hover {
    background: #d1fae5;
    border-color: #6ee7b7;
}

.zt-acc-tabs {
    display: flex;
    gap: 4px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 12px;
}

.zt-acc-tab-btn {
    background: none;
    border: none;
    padding: 6px 12px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .04em;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
    transition: all .15s ease;
}

.zt-acc-tab-btn:hover {
    color: #059669;
}

.zt-acc-tab-btn.active {
    color: #059669;
    border-bottom-color: #059669;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchForm = document.getElementById('search-form');
    const searchInput = document.getElementById('playlist-search-input');
    const searchStatus = document.getElementById('playlist-search-status');
    const results = document.getElementById('playlist-results');
    let rows;
    let selectAllCb;
    const bulkDeleteForm = document.getElementById('bulk-delete-form');
    const bulkDeleteInputs = document.getElementById('bulk-delete-inputs');

    const emptyState = document.getElementById('panel-empty-state');
    const selectedState = document.getElementById('panel-selected-state');
    const multiState = document.getElementById('panel-multi-state');
    const multiHeading = document.getElementById('multi-selected-heading');
    const multiAccordion = document.getElementById('multi-playlist-accordion');
    const multiDotsBtn = document.getElementById('multi-dots-btn');
    const multiDotsDropdown = document.getElementById('multi-dots-dropdown');
    const multiDeselectBtn = document.getElementById('multi-deselect-btn');

    const inspectorTitle = document.getElementById('inspector-title');
    const inspectorMediaCount = document.getElementById('inspector-media-count');
    const inspectorUpdatedTime = document.getElementById('inspector-updated-time');
    const inspectorMediaList = document.getElementById('inspector-media-list');
    const inspectorMediaEmpty = document.getElementById('inspector-media-empty');
    const inspectorDisplaysList = document.getElementById('inspector-displays-list');
    const inspectorDisplaysEmpty = document.getElementById('inspector-displays-empty');
    const inspectorSchedulesList = document.getElementById('inspector-schedules-list');
    const inspectorSchedulesEmpty = document.getElementById('inspector-schedules-empty');

    const dropdownEditBtn = document.getElementById('dropdown-edit-btn');
    const dropdownAssignBtn = document.getElementById('dropdown-assign-btn');
    const dropdownPreviewBtn = document.getElementById('dropdown-preview-btn');
    const dropdownDeleteForm = document.getElementById('dropdown-delete-form');
    const inspectorDotsBtn = document.getElementById('inspector-dots-btn');
    const inspectorDropdown = document.getElementById('inspector-dropdown');
    const previewModal = document.getElementById('playlist-preview-modal');
    const previewTitle = document.getElementById('playlist-preview-title');
    const previewImg = document.getElementById('playlist-preview-img');
    const previewVideo = document.getElementById('playlist-preview-video');
    const previewEmpty = document.getElementById('playlist-preview-empty');
    const previewStatus = document.getElementById('playlist-preview-status');
    const previewTimerLabel = document.getElementById('playlist-preview-timer');

    let currentlySelectedRow = null;
    let currentPreviewItems = [];
    const mediaRequests = new WeakMap();
    let previewTimer = null;
    let previewIndex = 0;

    // Toggle dots menu dropdown
    if (inspectorDotsBtn && inspectorDropdown) {
        inspectorDotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = inspectorDropdown.style.display === 'block';
            inspectorDropdown.style.display = isOpen ? 'none' : 'block';
        });

        document.addEventListener('click', function () {
            inspectorDropdown.style.display = 'none';
        });

        inspectorDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    // Toggle multi dots dropdown
    if (multiDotsBtn && multiDotsDropdown) {
        multiDotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = multiDotsDropdown.style.display === 'block';
            multiDotsDropdown.style.display = isOpen ? 'none' : 'block';
        });

        document.addEventListener('click', function () {
            multiDotsDropdown.style.display = 'none';
        });

        multiDotsDropdown.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    if (multiDeselectBtn) {
        multiDeselectBtn.addEventListener('click', function () {
            if (multiDotsDropdown) multiDotsDropdown.style.display = 'none';
            rows.forEach(r => {
                const cb = r.querySelector('.zt-playlist-cb');
                if (cb) cb.checked = false;
            });
            if (selectAllCb) {
                selectAllCb.checked = false;
                selectAllCb.indeterminate = false;
            }
            updateSelectionState();
        });
    }

    if (dropdownPreviewBtn) {
        dropdownPreviewBtn.addEventListener('click', () => {
            if (inspectorDropdown) inspectorDropdown.style.display = 'none';
            if (currentlySelectedRow) previewPlaylistRow(currentlySelectedRow);
        });
    }

    function loadPlaylistMedia(row) {
        if (!mediaRequests.has(row)) {
            const request = fetch(row.dataset.mediaUrl, { headers: { Accept: 'application/json' } })
                .then(response => {
                    if (!response.ok) throw new Error('Could not load playlist media');
                    return response.json();
                })
                .catch(error => {
                    mediaRequests.delete(row);
                    throw error;
                });
            mediaRequests.set(row, request);
        }
        return mediaRequests.get(row);
    }

    async function previewPlaylistRow(row) {
        try {
            const items = await loadPlaylistMedia(row);
            openPlaylistPreview(items, row.dataset.name);
        } catch {
            openPlaylistPreview([], row.dataset.name, 'Could not load playlist media. Close this preview and try again.');
        }
    }

    async function renderMediaRows(row, container, isCurrent = () => container.isConnected) {
        container.textContent = 'Loading media…';
        try {
            const items = await loadPlaylistMedia(row);
            if (!isCurrent()) return;

            container.replaceChildren();
            if (!items.length) {
                container.textContent = 'No media items added yet to this playlist.';
                return;
            }

            items.forEach((item, index) => {
                const button = document.createElement('div');
                button.className = 'zt-media-item-row';
                button.tabIndex = 0;
                button.setAttribute('role', 'button');
                button.innerHTML = '<span class="zt-media-badge-num"></span><span class="zt-media-thumb-box"></span>' +
                    '<span class="zt-media-info"><span class="zt-media-name" style="display: block;"></span>' +
                    '<span class="zt-media-meta"></span></span>';
                button.querySelector('.zt-media-badge-num').textContent = index + 1;
                button.querySelector('.zt-media-name').textContent = item.name;
                button.querySelector('.zt-media-meta').textContent = item.type.toUpperCase() + ' · ' + item.duration + 's · ' + item.size;
                const thumb = button.querySelector('.zt-media-thumb-box');
                const placeholder = document.createElement('span');
                placeholder.textContent = item.type === 'video' ? '▶' : '🖼';
                placeholder.setAttribute('aria-hidden', 'true');
                thumb.appendChild(placeholder);
                if (item.type === 'video' && item.url) {
                    const video = document.createElement('video');
                    video.className = 'zt-media-thumb-img';
                    video.muted = true;
                    video.defaultMuted = true;
                    video.playsInline = true;
                    video.preload = 'none';
                    video.tabIndex = -1;
                    video.setAttribute('aria-hidden', 'true');
                    video.dataset.posterFrame = '1';
                    video.dataset.src = item.url;
                    video.addEventListener('error', () => video.remove(), { once: true });
                    thumb.prepend(video);
                } else if (item.type === 'image' && item.url) {
                    const image = document.createElement('img');
                    image.className = 'zt-media-thumb-img';
                    image.alt = '';
                    image.loading = 'lazy';
                    image.decoding = 'async';
                    image.onload = () => placeholder.remove();
                    image.onerror = () => image.remove();
                    image.src = item.url;
                    thumb.prepend(image);
                }
                button.addEventListener('keydown', (event) => {
                    if (event.key !== 'Enter' && event.key !== ' ') return;
                    event.preventDefault();
                    button.click();
                });
                button.addEventListener('click', () => openPlaylistPreview([item], item.name));
                container.appendChild(button);
                const frame = thumb.querySelector('video[data-src]');
                if (frame && window.armLazyVideo) window.armLazyVideo(frame);
            });
        } catch {
            if (!isCurrent()) return;
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'btn secondary small';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => renderMediaRows(row, container, isCurrent));
            container.replaceChildren('Could not load media. ', retry);
        }
    }
    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    // Function to render Inspector for a given row
    function renderInspector(row) {
        if (!row) {
            emptyState.style.display = 'flex';
            selectedState.style.display = 'none';
            if (multiState) multiState.style.display = 'none';
            return;
        }

        emptyState.style.display = 'none';
        selectedState.style.display = 'flex';
        if (multiState) multiState.style.display = 'none';

        const name = row.dataset.name;
        const mediaCount = row.dataset.mediaCount;
        const updated = row.dataset.updated;
        const editUrl = row.dataset.editUrl;
        const destroyUrl = row.dataset.destroyUrl;
        const assignUrl = row.dataset.assignUrl;

        let screens = [];
        let schedules = [];

        try { screens = JSON.parse(row.dataset.screens || '[]'); } catch (e) { screens = []; }
        try { schedules = JSON.parse(row.dataset.schedules || '[]'); } catch (e) { schedules = []; }

        inspectorTitle.textContent = name;
        inspectorMediaCount.textContent = mediaCount;
        inspectorUpdatedTime.textContent = updated;

        if (dropdownEditBtn) dropdownEditBtn.href = editUrl;
        if (dropdownAssignBtn) dropdownAssignBtn.href = assignUrl;
        if (dropdownDeleteForm) dropdownDeleteForm.action = destroyUrl;

        inspectorMediaList.replaceChildren();
        inspectorMediaEmpty.style.display = Number(mediaCount) ? 'none' : 'block';
        const emptyAddBtn = document.getElementById('inspector-empty-add-btn');
        if (emptyAddBtn) emptyAddBtn.href = editUrl;
        if (Number(mediaCount)) renderMediaRows(row, inspectorMediaList, () => currentlySelectedRow === row);
        // Render Displays List
        inspectorDisplaysList.innerHTML = '';
        if (screens.length > 0) {
            inspectorDisplaysEmpty.style.display = 'none';
            screens.forEach(scr => {
                const scrEl = document.createElement('div');
                scrEl.className = 'zt-display-card-item';
                scrEl.innerHTML = `
                    <div>
                        <div style="font-weight: 700; color: #0f172a; font-size: 13px;">${escapeHtml(scr.code)} · ${escapeHtml(scr.name)}</div>
                        <div style="font-size: 11.5px; color: #64748b;">${escapeHtml(scr.branch)}</div>
                    </div>
                    <span class="zt-status-pill ${scr.is_online ? 'online' : 'offline'}">${scr.is_online ? 'Online' : 'Offline'}</span>
                `;
                inspectorDisplaysList.appendChild(scrEl);
            });
        } else {
            inspectorDisplaysEmpty.style.display = 'block';
        }

        // Render Schedules List
        inspectorSchedulesList.innerHTML = '';
        if (schedules.length > 0) {
            inspectorSchedulesEmpty.style.display = 'none';
            schedules.forEach(sch => {
                const schEl = document.createElement('div');
                schEl.className = 'zt-schedule-card-item';
                const scheduleTitle = sch.name
                    ? escapeHtml(sch.name)
                    : escapeHtml(sch.repeat) + ' playback';
                const scheduleMeta = sch.name
                    ? escapeHtml(sch.repeat) + ' playback · ' + escapeHtml(sch.start_date) + ' → ' + escapeHtml(sch.end_date)
                    : escapeHtml(sch.start_date) + ' → ' + escapeHtml(sch.end_date);
                schEl.innerHTML = `
                    <div style="font-weight: 700; color: #0f172a; font-size: 13px;">${scheduleTitle}</div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 2px;">${scheduleMeta}</div>
                    <div style="font-size: 11px; color: #059669; font-weight: 600; margin-top: 2px;">${escapeHtml(sch.time_range)}</div>
                `;
                inspectorSchedulesList.appendChild(schEl);
            });
        } else {
            inspectorSchedulesEmpty.style.display = 'block';
        }
    }

    // Function to render Multi-selected Inspector matching Screenshot 2
    function renderMultiInspector(selectedRows) {
        if (!multiState || !multiAccordion) return;
        emptyState.style.display = 'none';
        selectedState.style.display = 'none';
        multiState.style.display = 'flex';

        if (multiHeading) {
            multiHeading.textContent = selectedRows.length + ' Playlists Selected';
        }

        // Preserve expanded playlist IDs
        const previouslyExpandedIds = new Set();
        multiAccordion.querySelectorAll('.zt-multi-item-card.expanded').forEach(card => {
            if (card.dataset.playlistId) previouslyExpandedIds.add(card.dataset.playlistId);
        });

        multiAccordion.innerHTML = '';

        selectedRows.forEach(row => {
            const id = row.dataset.id;
            const name = row.dataset.name || 'Untitled Playlist';
            const mediaCount = row.dataset.mediaCount || '0';
            const updated = row.dataset.updated || '';
            const editUrl = row.dataset.editUrl || ('/playlists/' + id + '/edit');
            const assignUrl = row.dataset.assignUrl || ('/assignments/create?playlist_id=' + id);

            let screens = [];
            let schedules = [];
            try { screens = JSON.parse(row.dataset.screens || '[]'); } catch (e) { screens = []; }
            try { schedules = JSON.parse(row.dataset.schedules || '[]'); } catch (e) { schedules = []; }

            const card = document.createElement('div');
            card.className = 'zt-multi-item-card';
            card.dataset.playlistId = id;
            if (previouslyExpandedIds.has(id)) {
                card.classList.add('expanded');
            }

            // Accordion Item Header (Image 2 style)
            const header = document.createElement('button');
            header.type = 'button';
            header.className = 'zt-multi-item-header';
            header.setAttribute('aria-controls', 'playlist-details-' + id);
            header.setAttribute('aria-expanded', card.classList.contains('expanded') ? 'true' : 'false');
            header.innerHTML = `
                <span class="zt-multi-item-name" title="${escapeHtml(name)}">${escapeHtml(name)}</span>
                <span class="zt-multi-item-count">${escapeHtml(mediaCount)}</span>
                <span class="zt-multi-item-chevron" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>
            `;

            // Accordion Item Body
            const body = document.createElement('div');
            body.className = 'zt-multi-item-body';
            body.id = 'playlist-details-' + id;

            // Quick actions inside accordion body
            const actionsBarHtml = `
                <div class="zt-acc-meta-bar">
                    <span class="zt-acc-updated">Updated ${escapeHtml(updated)}</span>
                    <div class="zt-acc-actions">
                        <button type="button" class="zt-acc-btn zt-acc-btn-preview" title="Preview Playlist">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            Preview
                        </button>
                        <a href="${editUrl}" class="zt-acc-btn" title="Edit Playlist">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit
                        </a>
                        <a href="${assignUrl}" class="zt-acc-btn" title="Assign to Screen">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            Assign
                        </a>
                    </div>
                </div>
            `;

            // Sub-tabs
            const tabsHtml = `
                <div class="zt-acc-tabs">
                    <button type="button" class="zt-acc-tab-btn active" data-tab="media">MEDIA (${escapeHtml(mediaCount)})</button>
                    <button type="button" class="zt-acc-tab-btn" data-tab="displays">DISPLAYS (${screens.length})</button>
                    <button type="button" class="zt-acc-tab-btn" data-tab="schedules">SCHEDULES (${schedules.length})</button>
                </div>
            `;

            // Displays list
            let displaysHtml = '';
            if (screens.length > 0) {
                screens.forEach(scr => {
                    displaysHtml += `
                        <div class="zt-display-card-item" style="margin-bottom: 6px;">
                            <div>
                                <div style="font-weight: 700; color: #0f172a; font-size: 12.5px;">${escapeHtml(scr.code)} · ${escapeHtml(scr.name)}</div>
                                <div style="font-size: 11px; color: #64748b;">${escapeHtml(scr.branch)}</div>
                            </div>
                            <span class="zt-status-pill ${scr.is_online ? 'online' : 'offline'}" style="font-size: 10.5px;">${scr.is_online ? 'Online' : 'Offline'}</span>
                        </div>
                    `;
                });
            } else {
                displaysHtml = `
                    <div class="zt-pane-empty" style="padding: 20px 14px;">
                        <p style="margin: 0; color: #64748b; font-size: 12.5px;">No displays assigned.</p>
                        <a href="${assignUrl}" class="btn small" style="margin-top: 8px; background: #059669; color: #fff; font-size: 11.5px; padding: 4px 10px;">Assign Screen</a>
                    </div>
                `;
            }

            // Schedules list
            let schedulesHtml = '';
            if (schedules.length > 0) {
                schedules.forEach(sch => {
                    const schTitle = sch.name ? escapeHtml(sch.name) : (escapeHtml(sch.repeat) + ' playback');
                    const schMeta = sch.name ? (escapeHtml(sch.repeat) + ' playback · ' + escapeHtml(sch.start_date) + ' → ' + escapeHtml(sch.end_date)) : (escapeHtml(sch.start_date) + ' → ' + escapeHtml(sch.end_date));
                    schedulesHtml += `
                        <div class="zt-schedule-card-item" style="margin-bottom: 6px;">
                            <div style="font-weight: 700; color: #0f172a; font-size: 12.5px;">${schTitle}</div>
                            <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">${schMeta}</div>
                            <div style="font-size: 10.5px; color: #059669; font-weight: 600; margin-top: 2px;">${escapeHtml(sch.time_range)}</div>
                        </div>
                    `;
                });
            } else {
                schedulesHtml = `
                    <div class="zt-pane-empty" style="padding: 20px 14px;">
                        <p style="margin: 0; color: #64748b; font-size: 12.5px;">No active playback schedules.</p>
                    </div>
                `;
            }

            body.innerHTML = `
                ${actionsBarHtml}
                ${tabsHtml}
                <div class="zt-acc-pane zt-acc-pane-media" style="display: block;"></div>
                <div class="zt-acc-pane zt-acc-pane-displays" style="display: none;">${displaysHtml}</div>
                <div class="zt-acc-pane zt-acc-pane-schedules" style="display: none;">${schedulesHtml}</div>
            `;

            // Wire Preview button
            const previewBtn = body.querySelector('.zt-acc-btn-preview');
            if (previewBtn) {
                previewBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    previewPlaylistRow(row);
                });
            }

            // Wire Tabs switching
            body.querySelectorAll('.zt-acc-tab-btn').forEach(tBtn => {
                tBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    body.querySelectorAll('.zt-acc-tab-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    const targetTab = this.getAttribute('data-tab');
                    body.querySelectorAll('.zt-acc-pane').forEach(p => p.style.display = 'none');
                    const activePane = body.querySelector('.zt-acc-pane-' + targetTab);
                    if (activePane) activePane.style.display = 'block';
                });
            });

            const mediaPane = body.querySelector('.zt-acc-pane-media');
            let mediaLoaded = false;
            const showMedia = () => {
                if (mediaLoaded) return;
                mediaLoaded = true;
                renderMediaRows(row, mediaPane);
            };

            // Toggle Expand / Collapse on header click
            header.addEventListener('click', function (e) {
                e.stopPropagation();
                const isCurrentlyExpanded = card.classList.contains('expanded');
                card.classList.toggle('expanded', !isCurrentlyExpanded);
                header.setAttribute('aria-expanded', !isCurrentlyExpanded ? 'true' : 'false');
                if (!isCurrentlyExpanded) showMedia();
            });

            card.appendChild(header);
            card.appendChild(body);
            multiAccordion.appendChild(card);
            if (card.classList.contains('expanded')) showMedia();
        });
    }

    // Update Delete button visibility & hidden inputs
    function updateSelectionState() {
        const checkedBoxes = Array.from(document.querySelectorAll('.zt-playlist-cb:checked'));
        if (bulkDeleteForm) {
            if (checkedBoxes.length > 0) {
                bulkDeleteForm.style.display = 'inline-block';
                bulkDeleteInputs.innerHTML = '';
                checkedBoxes.forEach(cb => {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'ids[]';
                    hidden.value = cb.value;
                    bulkDeleteInputs.appendChild(hidden);
                });
            } else {
                bulkDeleteForm.style.display = 'none';
                bulkDeleteInputs.innerHTML = '';
            }
        }

        if (selectAllCb) {
            const allCbs = document.querySelectorAll('.zt-playlist-cb');
            selectAllCb.checked = allCbs.length > 0 && checkedBoxes.length === allCbs.length;
            selectAllCb.indeterminate = checkedBoxes.length > 0 && checkedBoxes.length < allCbs.length;
        }

        const selectedRows = checkedBoxes
            .map(cb => cb.closest('.zt-playlist-tr'))
            .filter(Boolean);

        if (selectedRows.length === 0) {
            currentlySelectedRow = null;
            rows.forEach(r => {
                r.classList.remove('is-selected');
            });
            renderInspector(null);
            return;
        }

        if (selectedRows.length === 1) {
            currentlySelectedRow = selectedRows[0];
            rows.forEach(r => {
                const selected = selectedRows.includes(r);
                r.classList.toggle('is-selected', selected);
            });
            renderInspector(currentlySelectedRow);
            return;
        }

        // Multiple playlists selected: State 3 - Multi Accordion View (Screenshot 2)
        currentlySelectedRow = null;
        rows.forEach(r => {
            const selected = selectedRows.includes(r);
            r.classList.toggle('is-selected', selected);
        });
        renderMultiInspector(selectedRows);
    }

    function clearPreviewMedia() {
        clearTimeout(previewTimer);
        previewImg.onerror = null;
        previewImg.removeAttribute('src');
        previewImg.style.display = 'none';
        previewVideo.onended = null;
        previewVideo.onerror = null;
        previewVideo.onplaying = null;
        previewVideo.style.display = 'none';
        if (previewVideo.hasAttribute('src')) {
            previewVideo.pause();
            previewVideo.removeAttribute('src');
            previewVideo.load();
        }
    }

    function closePlaylistPreview() {
        clearPreviewMedia();
        previewModal.style.display = 'none';
    }

    function playPreviewItem() {
        clearPreviewMedia();
        const item = currentPreviewItems[previewIndex];
        const duration = Math.max(Number(item.duration) || 10, 1);
        const isSequence = currentPreviewItems.length > 1;
        const advance = () => {
            previewIndex = (previewIndex + 1) % currentPreviewItems.length;
            playPreviewItem();
        };
        const unavailable = () => {
            clearPreviewMedia();
            previewStatus.textContent = 'Could not load ' + item.name;
            if (isSequence) previewTimer = setTimeout(advance, 3000);
        };

        previewStatus.textContent = item.name;
        previewTimerLabel.textContent = duration + 's';
        if (!item.url) {
            unavailable();
        } else if (item.type === 'video') {
            previewVideo.style.display = 'block';
            previewVideo.onended = isSequence ? advance : null;
            previewVideo.onerror = unavailable;
            previewVideo.onplaying = () => {
                clearTimeout(previewTimer);
                if (isSequence) previewTimer = setTimeout(advance, Math.max(duration, 5) * 1000 + 1500);
            };
            previewVideo.src = item.url;
            previewTimer = setTimeout(unavailable, 15000);
            previewVideo.play().catch(error => {
                if (previewVideo.onerror !== unavailable) return;
                if (error.name === 'NotAllowedError') clearTimeout(previewTimer);
                else if (error.name !== 'AbortError') unavailable();
            });
        } else {
            previewImg.style.display = 'block';
            previewImg.alt = item.name;
            previewImg.onerror = unavailable;
            previewImg.src = item.url;
            if (isSequence) previewTimer = setTimeout(advance, duration * 1000);
        }
    }

    function openPlaylistPreview(items, name, message) {
        currentPreviewItems = items;
        previewTitle.textContent = name + ' — Preview';
        previewModal.style.display = 'flex';
        previewEmpty.style.display = items.length ? 'none' : 'block';
        if (items.length) {
            previewIndex = 0;
            playPreviewItem();
        } else {
            clearPreviewMedia();
            previewEmpty.textContent = message || 'No media in this playlist.';
            previewStatus.textContent = '';
            previewTimerLabel.textContent = '';
        }
    }
    if (previewModal) {
        previewModal.addEventListener('click', function (e) {
            if (e.target === previewModal) closePlaylistPreview();
        });
        ['playlist-preview-close', 'playlist-preview-close-foot'].forEach(function (id) {
            const btn = document.getElementById(id);
            if (btn) btn.addEventListener('click', closePlaylistPreview);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && previewModal.style.display === 'flex') closePlaylistPreview();
        });
    }

    function bindPlaylistRows() {
        rows = Array.from(results.querySelectorAll('.zt-playlist-tr'));
        selectAllCb = results.querySelector('#select-all-playlists');


        // Row Click / Checkbox Change handling
        rows.forEach(row => {
            const cb = row.querySelector('.zt-playlist-cb');

            row.addEventListener('click', function (e) {
                if (e.target.closest('.zt-playlist-cb') || e.target.closest('a') || e.target.closest('button')) {
                    return;
                }
                if (cb) cb.checked = !cb.checked;
                currentlySelectedRow = cb && cb.checked ? row : null;
                updateSelectionState();
            });

            if (cb) {
                cb.addEventListener('change', function () {
                    if (cb.checked) {
                        currentlySelectedRow = row;
                    } else if (currentlySelectedRow === row) {
                        currentlySelectedRow = null;
                    }
                    updateSelectionState();
                });
            }
        });

        // Select All Checkbox
        if (selectAllCb) {
            selectAllCb.addEventListener('change', function () {
                const checked = this.checked;
                rows.forEach(row => {
                    const cb = row.querySelector('.zt-playlist-cb');
                    if (cb) cb.checked = checked;
                });
                currentlySelectedRow = checked && rows.length ? rows[0] : null;
                updateSelectionState();
            });
        }
    }

    let searchTimer;
    let searchRequest;

    async function refreshResults() {
        clearTimeout(searchTimer);
        searchRequest?.abort();

        const request = new AbortController();
        searchRequest = request;
        results.setAttribute('aria-busy', 'true');
        searchStatus.hidden = true;

        const url = new URL(window.location.href);
        const term = searchInput.value.trim();
        url.searchParams.delete('page');
        if (term) url.searchParams.set('q', term);
        else url.searchParams.delete('q');

        try {
            const response = await fetch(url, {
                headers: { 'X-Playlist-Results': '1' },
                signal: request.signal,
                cache: 'no-store',
            });
            if (!response.ok || response.headers.get('X-Playlist-Results') !== '1') {
                throw new Error('Playlist search failed');
            }
            const html = await response.text();
            if (request.signal.aborted) return;

            const selectedIds = new Set(rows.filter(row => row.querySelector('.zt-playlist-cb').checked)
                .map(row => row.dataset.id));
            results.innerHTML = html;
            bindPlaylistRows();
            rows.forEach(row => {
                row.querySelector('.zt-playlist-cb').checked = selectedIds.has(row.dataset.id);
            });
            updateSelectionState();
            window.history.replaceState(null, '', url);
        } catch {
            if (!request.signal.aborted) {
                searchStatus.textContent = 'Could not search playlists. Try again.';
                searchStatus.hidden = false;
            }
        } finally {
            if (searchRequest === request) results.removeAttribute('aria-busy');
        }
    }

    function queuePlaylistSearch() {
        searchRequest?.abort();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(refreshResults, 180);
    }

    searchInput.addEventListener('input', event => {
        if (!event.isComposing) queuePlaylistSearch();
    });
    searchInput.addEventListener('compositionend', queuePlaylistSearch);
    searchForm.addEventListener('submit', event => {
        event.preventDefault();
        event.stopPropagation();
        refreshResults();
    });

    bindPlaylistRows();


    // Playlist Delete Confirmation Logic
    let pendingPlaylistDeleteCallback = null;

    function closePlaylistDeleteModal() {
        const modal = document.getElementById('modal-playlist-delete-confirm');
        if (modal) modal.style.display = 'none';
        pendingPlaylistDeleteCallback = null;
        const btnConfirm = document.getElementById('btn-confirm-playlist-delete');
        if (btnConfirm) {
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'Delete';
        }
    }

    function executeConfirmedPlaylistDelete() {
        if (typeof pendingPlaylistDeleteCallback === 'function') {
            const btnConfirm = document.getElementById('btn-confirm-playlist-delete');
            if (btnConfirm) {
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Deleting...';
            }
            pendingPlaylistDeleteCallback();
        }
    }

    function promptSinglePlaylistDelete(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (inspectorDropdown) inspectorDropdown.style.display = 'none';

        const row = currentlySelectedRow;
        if (!row) return;

        const id = row.getAttribute('data-id');
        const name = row.getAttribute('data-name') || 'Untitled Playlist';
        let schedules = [];
        try {
            schedules = JSON.parse(row.getAttribute('data-schedule-names') || '[]');
        } catch (err) {
            schedules = [];
        }

        const item = {
            id: id,
            name: name,
            schedules: schedules
        };

        showPlaylistDeleteConfirmation([item], function () {
            if (dropdownDeleteForm) dropdownDeleteForm.submit();
        });
    }

    function promptBulkPlaylistDelete(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const checkedBoxes = Array.from(document.querySelectorAll('.zt-playlist-cb:checked'));
        if (!checkedBoxes.length) return;

        const items = checkedBoxes.map(cb => {
            const row = cb.closest('.zt-playlist-tr');
            const id = cb.value;
            const name = row ? (row.getAttribute('data-name') || 'Playlist #' + id) : ('Playlist #' + id);
            let schedules = [];
            try {
                schedules = JSON.parse(row?.getAttribute('data-schedule-names') || '[]');
            } catch (err) {
                schedules = [];
            }
            return { id, name, schedules };
        });

        showPlaylistDeleteConfirmation(items, function () {
            if (bulkDeleteForm) bulkDeleteForm.submit();
        });
    }

    function showPlaylistDeleteConfirmation(items, onConfirm) {
        const modal = document.getElementById('modal-playlist-delete-confirm');
        if (!modal) {
            if (typeof onConfirm === 'function') onConfirm();
            return;
        }

        pendingPlaylistDeleteCallback = onConfirm;

        const itemsInSchedules = items.filter(it => it.schedules && it.schedules.length > 0);
        const warningBox = document.getElementById('modal-playlist-schedule-warning');
        const warningMsg = document.getElementById('modal-playlist-schedule-msg');
        const schedulesList = document.getElementById('modal-playlist-schedules-list');
        const promptText = document.getElementById('modal-playlist-delete-prompt-text');
        const title = document.getElementById('modal-playlist-delete-title');
        const btnConfirm = document.getElementById('btn-confirm-playlist-delete');

        const isSingle = items.length === 1;
        const hasSchedules = itemsInSchedules.length > 0;

        function escapeHtmlPl(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        }

        if (hasSchedules) {
            warningBox.style.display = 'block';
            schedulesList.innerHTML = '';

            if (isSingle) {
                const singleItem = items[0];
                title.textContent = 'DELETE PLAYLIST';
                warningMsg.textContent = 'This playlist is present in the following schedule(s):';

                singleItem.schedules.forEach(sch => {
                    const badge = document.createElement('span');
                    badge.className = 'zt-delete-schedule-badge';
                    badge.innerHTML = '📅 ' + escapeHtmlPl(sch);
                    schedulesList.appendChild(badge);
                });

                promptText.innerHTML = `Are you sure you want to delete <strong>"${escapeHtmlPl(singleItem.name)}"</strong>?`;
            } else {
                title.textContent = `DELETE PLAYLISTS (${items.length})`;
                warningMsg.textContent = 'The following selected playlist(s) are present in schedule(s):';

                itemsInSchedules.forEach(it => {
                    const rowDiv = document.createElement('div');
                    rowDiv.style.cssText = 'margin-top: 6px; font-size: 12px; color: #047857; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;';
                    const schBadges = it.schedules.map(sch => `<span class="zt-delete-schedule-badge">📅 ${escapeHtmlPl(sch)}</span>`).join(' ');
                    rowDiv.innerHTML = `<span>• <strong>${escapeHtmlPl(it.name)}</strong> in:</span> ${schBadges}`;
                    schedulesList.appendChild(rowDiv);
                });

                promptText.innerHTML = `Are you sure you want to delete these <strong>${items.length}</strong> selected playlists?`;
            }
        } else {
            warningBox.style.display = 'none';
            schedulesList.innerHTML = '';

            if (isSingle) {
                title.textContent = 'DELETE PLAYLIST';
                promptText.innerHTML = `Are you sure you want to delete <strong>"${escapeHtmlPl(items[0].name)}"</strong>?`;
            } else {
                title.textContent = `DELETE PLAYLISTS (${items.length})`;
                promptText.innerHTML = `Are you sure you want to delete these <strong>${items.length}</strong> selected playlists?`;
            }
        }

        if (btnConfirm) {
            btnConfirm.disabled = false;
            btnConfirm.textContent = isSingle ? 'Delete' : `Delete (${items.length})`;
        }

        modal.style.display = 'flex';
    }

    // Expose helpers globally for buttons and backdrop
    window.promptSinglePlaylistDelete = promptSinglePlaylistDelete;
    window.promptBulkPlaylistDelete = promptBulkPlaylistDelete;
    window.closePlaylistDeleteModal = closePlaylistDeleteModal;
    window.executeConfirmedPlaylistDelete = executeConfirmedPlaylistDelete;

    const modalConfirm = document.getElementById('modal-playlist-delete-confirm');
    if (modalConfirm) {
        modalConfirm.addEventListener('click', function(e) {
            if (e.target === modalConfirm) {
                closePlaylistDeleteModal();
            }
        });
    }

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('modal-playlist-delete-confirm');
            if (modal && modal.style.display !== 'none') {
                closePlaylistDeleteModal();
            }
        }
    });

    // Default state: By default, NO playlist is selected as shown in Screenshot 2!
    renderInspector(null);
});

// Tab switcher for right inspector
function switchInspectorTab(tabName, btn) {
    document.querySelectorAll('.zt-inspector-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.zt-tab-pane').forEach(p => p.style.display = 'none');
    const activePane = document.getElementById('tab-pane-' + tabName);
    if (activePane) activePane.style.display = 'flex';
}
</script>
@endsection
