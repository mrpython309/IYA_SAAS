@extends('layouts.admin')

@section('title', $playlist->exists ? 'Edit Playlist' : 'Add Playlist')

@push('head')
<style>
/* Page & Breadcrumb */
.content:has(> .zt-builder-page) {
    padding: 2px;
}

.zt-builder-page {
    width: 100%;
    margin: 0 auto;
}

@media (width > 1100px) and (min-height: 520px) {
    .workspace:has(> .content > .zt-builder-page),
    .content:has(> .zt-builder-page),
    .zt-builder-page {
        display: flex;
        flex-direction: column;
    }

    .workspace:has(> .content > .zt-builder-page) {
        height: var(--admin-viewport-height);
    }

    .workspace:has(> .content > .zt-builder-page) > .topbar,
    .content:has(> .zt-builder-page) > .alert {
        flex-shrink: 0;
    }

    .content:has(> .zt-builder-page),
    .zt-builder-page,
    .zt-builder-split-wrap {
        flex: 1;
        min-height: 0;
    }
}

@media (max-width: 1100px), (max-height: 519.99px) {
    .zt-builder-split-wrap > :is(.zt-builder-left-pane, .zt-builder-right-pane) {
        flex: none;
        height: clamp(320px, calc(var(--admin-viewport-height) - 180px), 560px);
    }
}

/* LEFT PANEL */
.zt-builder-left-pane {
    flex: 1;
    min-width: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zt-builder-header-row,
.zt-builder-metrics-bar,
.zt-builder-bottom-bar,
.zt-library-header,
.zt-library-search-bar,
.zt-library-filter-tabs {
    flex-shrink: 0;
}

/* Top Header Row */
.zt-builder-header-row {
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    border-bottom: 1px solid #f1f5f9;
}

.zt-back-arrow {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #f0f9ff;
    text-decoration: none;
    transition: background .15s;
    flex-shrink: 0;
}

.zt-back-arrow:hover {
    background: #ecfdf5;
}

.zt-title-input-wrap {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.zt-name-label {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: .08em;
    color: #94a3b8;
    text-transform: uppercase;
}

.zt-editable-title-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.zt-editable-title-input {
    border: none;
    border-bottom: 2px solid #22c55e;
    background: transparent;
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    padding: 2px 4px;
    outline: none;
    width: 100%;
    max-width: 420px;
    transition: border-color .15s;
}

.zt-editable-title-input:focus {
    border-bottom-color: #059669;
}

.zt-editable-title-input.is-invalid {
    border-bottom-color: #dc2626;
}

.zt-name-error {
    margin: 4px 0 0;
    font-size: 12px;
    font-weight: 600;
    color: #dc2626;
}

.zt-edit-pencil-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Summary Metrics Bar */
.zt-builder-metrics-bar {
    padding: 12px 20px;
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    gap: 24px;
    flex-wrap: wrap;
}

.zt-metric-item {
    display: flex;
    flex-direction: column;
}

.zt-m-label {
    font-size: 10px;
    font-weight: 700;
    color: #94a3b8;
    letter-spacing: .05em;
    text-transform: uppercase;
}

.zt-m-val {
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
    margin-top: 1px;
}

.zt-builder-utility-icons {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 6px;
}

.zt-util-btn {
    width: 32px;
    height: 32px;
    border: 1px solid transparent;
    background: transparent;
    border-radius: 6px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all .15s;
}

.zt-util-btn:hover {
    background: #f1f5f9;
    border-color: #e2e8f0;
}

.zt-builder-canvas-wrap,
.zt-library-items-list {
    background: #f1f5f9;
}

/* Canvas Drop Area */
.zt-builder-canvas-wrap {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
    padding: 2px;
    overflow-y: auto;
    position: relative;
    border-bottom: 1px solid #f1f5f9;
}

.zt-builder-canvas-wrap.drag-over {
    background: #f0f9ff;
    box-shadow: inset 0 0 0 2px #059669;
}

/* Canvas Empty State */
.zt-canvas-empty-state {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 0;
    text-align: center;
    user-select: none;
}

.zt-canvas-drag-text {
    font-size: 19px;
    font-weight: 600;
    color: #94a3b8;
    letter-spacing: .02em;
}

.zt-canvas-drag-sub {
    font-size: 12.5px;
    color: #cbd5e1;
    margin-top: 8px;
}

/* Canvas Items List */
.zt-canvas-items-list {
    display: flex;
    flex-direction: column;
    gap: 3px;
    width: 100%;
}

/* Added Item Card on Canvas */
.zt-canvas-item-row {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 2px 14px;
    background: #ffffff;
    border-radius: 9px;
    cursor: grab;
    transition: all .15s ease;
}

.zt-canvas-item-row:hover {
    background: #f8fafc;
}

.zt-canvas-item-row.dragging {
    opacity: 0.35;
    background: #ecfdf5 !important;
    cursor: grabbing;
    transform: scale(0.98);
}

.zt-canvas-item-row.drag-over-row {
    box-shadow: inset 0 3px #059669;
    background: #f0fdf4 !important;
}

.zt-builder-canvas-wrap.drag-over {
    border: 2px dashed #059669 !important;
    background: #f0f9ff !important;
}

.zt-lib-media-card {
    cursor: grab;
    user-select: none;
}

.zt-lib-media-card:active {
    cursor: grabbing;
}

.zt-lib-media-card.is-dragging {
    opacity: 0.45;
    transform: scale(0.97);
}

.zt-canvas-handle {
    color: #94a3b8;
    cursor: grab;
    font-size: 16px;
    user-select: none;
}

.zt-canvas-seq-num {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: #059669;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.zt-canvas-thumb-box {
    width: 76px;
    height: 60px;
    border-radius: 6px;
    background: #000;
    overflow: hidden;
    position: relative;
    flex-shrink: 0;
}

.zt-canvas-thumb-img,
.zt-lib-thumb-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    pointer-events: none;
    background: #0f172a;
}

.zt-canvas-info-box {
    flex: 1;
    min-width: 0;
}

.zt-canvas-item-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.zt-canvas-item-tags {
    font-size: 11px;
    color: #64748b;
    margin-top: 1px;
}

.zt-canvas-dur-wrap {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    gap: 6px;
    font-size: 12.5px;
    color: #334155;
    font-variant-numeric: tabular-nums;
}

.zt-canvas-dur-wrap .zt-dur-value {
    display: grid;
    place-items: center;
    width: 68px;
    height: 36px;
    padding: 4px 6px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font: inherit;
    text-align: center;
}

.zt-video-dur-badge {
    background: #f1f5f9;
    user-select: none;
}
.zt-canvas-remove-btn {
    background: none;
    border: none;
    font-size: 18px;
    color: #94a3b8;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    transition: all .15s;
}

@media (max-width: 600px) {
    .zt-canvas-item-row {
        gap: 6px;
        padding-inline: 6px;
    }

    .zt-canvas-thumb-box {
        width: clamp(48px, 14vw, 76px);
    }

    .zt-builder-metrics-bar {
        gap: 8px 16px;
    }
}

.zt-canvas-remove-btn:hover {
    color: #dc2626;
    background: #fee2e2;
}

/* Bottom Bar */
.zt-builder-bottom-bar {
    padding: 14px 20px;
    background: #ffffff;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    align-items: center;
}

.zt-btn-preview {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 18px;
    font-size: 13px;
    font-weight: 600;
    color: #059669;
    background: #ffffff;
    border: 1px solid #059669;
    border-radius: 6px;
    cursor: pointer;
    transition: all .15s;
}

.zt-btn-preview:hover {
    background: #f0f9ff;
}

.zt-btn-save-main {
    padding: 7px 24px;
    font-size: 13px;
    font-weight: 700;
    color: #ffffff;
    background: #059669;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(2, 132, 199, 0.3);
    transition: background .15s;
}

.zt-btn-save-main:hover {
    background: #047857;
}

/* RIGHT PANEL: Media Library */
.zt-builder-right-pane {
    min-width: 0;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zt-library-header {
    padding: 16px 18px 10px;
}

.zt-library-title {
    margin: 0;
    font-size: 12.5px;
    font-weight: 800;
    color: #64748b;
    letter-spacing: .06em;
}

/* Search bar */
.zt-library-search-bar {
    padding: 4px 18px 12px;
    display: flex;
    gap: 8px;
    align-items: center;
}

.zt-lib-search-input-wrap {
    min-width: 0;
    position: relative;
    flex: 1;
}

.zt-lib-search-input-wrap input {
    width: 100%;
    padding: 6px 36px 6px 10px;
    font-size: 12.5px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    box-sizing: border-box;
}

.zt-lib-search-icon {
    position: absolute;
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
}

.zt-lib-chevron-icon {
    position: absolute;
    right: 7px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
}

.zt-lib-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}

.zt-lib-folder-btn {
    width: 30px;
    height: 30px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}

.zt-lib-upload-btn {
    padding: 6px 10px;
    font-size: 11px;
    font-weight: 700;
    color: #ffffff;
    background: #059669;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    white-space: nowrap;
}

.zt-lib-upload-btn:hover {
    background: #047857;
}

/* Category Filter Tabs */
.zt-library-filter-tabs {
    display: flex;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 18px;
    background: #ffffff;
}

.zt-lib-tab {
    background: none;
    border: none;
    padding: 8px 12px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .06em;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2px solid transparent;
}

.zt-lib-tab.active {
    color: #059669;
    border-bottom-color: #059669;
}

/* Media Items List */
.zt-library-items-list {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    padding: 2px;
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.zt-lib-media-card {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 2px 10px;
    border-radius: 8px;
    background: #ffffff;
    cursor: grab;
    transition: all .15s ease;
}

.zt-lib-media-card:hover {
    background: #f8fafc;
}

.zt-lib-thumb-box {
    width: 76px;
    height: 60px;
    border-radius: 5px;
    background: #0f172a;
    overflow: hidden;
    position: relative;
    flex-shrink: 0;
}


.zt-lib-thumb-badge {
    position: absolute;
    top: 2px;
    left: 2px;
    font-size: 9px;
    background: rgba(0,0,0,0.6);
    border-radius: 3px;
    padding: 1px 2px;
}

.zt-lib-details-col {
    flex: 1;
    min-width: 0;
}

.zt-lib-media-name {
    font-size: 12.5px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.zt-lib-media-type {
    font-size: 10.5px;
    font-weight: 600;
    color: #94a3b8;
    margin-top: 1px;
}

.zt-lib-add-btn {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    transition: transform .15s;
}

.zt-lib-add-btn:hover {
    transform: scale(1.15);
}

.zt-lib-empty {
    padding: 40px 16px;
    text-align: center;
}

/* TV Preview Modal */
.zt-preview-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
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
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    display: flex;
    flex-direction: column;
}

.zt-preview-modal-head {
    padding: 12px 18px;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.zt-preview-close-btn {
    background: none;
    border: none;
    font-size: 16px;
    cursor: pointer;
    color: #64748b;
}

.zt-preview-screen {
    width: 100%;
    height: 420px;
    background: #000;
    position: relative;
    overflow: hidden;
}

#preview-item-container {
    position: relative;
    width: 100%;
    height: 100%;
    min-width: 0;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #000;
}

#preview-img-display,
#preview-video-display {
    width: 100%;
    height: 100%;
    min-width: 0;
    min-height: 0;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    background: #000;
}

#preview-loading {
    position: absolute;
    inset: 0;
    display: none;
    align-items: center;
    justify-content: center;
    color: #e2e8f0;
    font-size: 13px;
    font-weight: 600;
    pointer-events: none;
    background: rgba(0, 0, 0, 0.28);
}

.zt-preview-hud {
    position: absolute;
    bottom: 58px;
    left: 12px;
    right: 12px;
    display: flex;
    justify-content: space-between;
    background: rgba(0,0,0,0.7);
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
    background: #f8fafc;
}
.zt-media-placeholder {
    position: absolute;
    inset: 0;
    z-index: 1;
    display: grid;
    place-items: center;
    width: 100%;
    height: 100%;
    color: #fff;
    font-size: 14px;
    pointer-events: none;
    text-shadow: 0 1px 3px rgba(0, 0, 0, 0.8);
}

.zt-media-open {
    padding: 0;
    border: 0;
    cursor: pointer;
}

.zt-canvas-item-title.zt-media-open,
.zt-lib-media-name.zt-media-open {
    background: none;
    text-align: left;
    display: block;
    max-width: 100%;
}

.zt-media-open:hover {
    text-decoration: underline;
}
</style>
@endpush

@section('content')
<div class="zt-builder-page" id="playlist-editor"
     data-items="{{ \Illuminate\Support\Js::encode($existingItemsData) }}"
     data-taken-names="{{ \Illuminate\Support\Js::encode($takenNames) }}"
     data-library-url="{{ route('playlists.editor-media', [], false) }}"
     data-upload-url="{{ route('media.store', [], false) }}">
    {{-- Hidden form for form submissions / data binding --}}
    <form id="playlist-builder-form" method="POST" action="{{ $playlist->exists ? route('playlists.update', $playlist) : route('playlists.store') }}">
        @csrf
        @if ($playlist->exists) @method('PUT') @endif
        <input type="hidden" name="name" id="hidden-playlist-name" value="{{ old('name', $playlist->name ?: 'Untitled Playlist 1') }}">
        <input type="hidden" name="status" id="hidden-playlist-status" value="{{ old('status', $playlist->status ?: 'active') }}">
        <div id="hidden-items-container"></div>
    </form>

    {{-- Two-Panel Split Layout matching Screenshot 3 exactly --}}
    <div class="zt-split-panels zt-builder-split-wrap">

        {{-- LEFT PANEL: Playlist Canvas & Meta --}}
        <section class="zt-builder-left-pane">
            {{-- Top Header Row: Back Arrow + Playlist Name --}}
            <div class="zt-builder-header-row">
                <a href="{{ route('playlists.index') }}" class="zt-back-arrow" title="Back to Playlists">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="15 18 9 12 15 6"/>
                    </svg>
                </a>
                <div class="zt-title-input-wrap">
                    <span class="zt-name-label">PLAYLIST NAME</span>
                    <div class="zt-editable-title-group">
                        <input type="text" id="visible-playlist-name" class="zt-editable-title-input @error('name') is-invalid @enderror"
                               value="{{ old('name', $playlist->name ?: 'Untitled Playlist 1') }}"
                               placeholder="Untitled Playlist 1" autocomplete="off">
                        <button type="button" class="zt-edit-pencil-btn" id="btn-edit-playlist-name" title="Edit Name">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                            </svg>
                        </button>
                    </div>
                    <p class="zt-name-error" id="playlist-name-error" @unless($errors->has('name')) style="display: none;" @endunless>@error('name'){{ $message }}@enderror</p>
                </div>
            </div>

            {{-- Summary Metrics Bar: TOTAL MEDIA | DURATION | TOTAL SIZE | FREQUENCY --}}
            <div class="zt-builder-metrics-bar">
                <div class="zt-metric-item">
                    <span class="zt-m-label">TOTAL MEDIA</span>
                    <span class="zt-m-val" id="stat-total-media">0</span>
                </div>
                <div class="zt-metric-item">
                    <span class="zt-m-label">DURATION</span>
                    <span class="zt-m-val" id="stat-duration">0 sec</span>
                </div>
                <div class="zt-metric-item">
                    <span class="zt-m-label">TOTAL SIZE</span>
                    <span class="zt-m-val" id="stat-size">0 Bytes</span>
                </div>
                <div class="zt-metric-item">
                    <span class="zt-m-label">FREQUENCY</span>
                    <span class="zt-m-val" id="stat-frequency">0 times / Hour</span>
                </div>
            </div>

            {{-- Canvas / Drop Area matching Screenshot 3 --}}
            <div class="zt-builder-canvas-wrap" id="canvas-dropzone" role="region" aria-label="Playlist items" tabindex="0">
                {{-- Empty Placeholder: [ Drag & Drop Media Here ] --}}
                <div class="zt-canvas-empty-state" id="canvas-empty-state">
                    <div class="zt-canvas-drag-text">[ Drag & Drop Media Here ]</div>
                    <div class="zt-canvas-drag-sub">Or click the blue (+) button next to any item in the Media Library</div>
                </div>

                {{-- Added Items Sortable List --}}
                <div class="zt-canvas-items-list" id="canvas-items-list" style="display: none;">
                    {{-- Dynamically inserted items --}}
                </div>
            </div>

            <div class="zt-builder-bottom-bar">
                <button type="button" class="zt-btn-preview" id="btn-preview-playlist">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    Preview
                </button>
                <button type="button" class="zt-btn-save-main" id="btn-save-playlist">
                    Save
                </button>
            </div>
        </section>

        {{-- RIGHT PANEL: Media Library Drawer matching Screenshot 3 --}}
        <aside class="zt-builder-right-pane">
            <div class="zt-library-header">
                <h3 class="zt-library-title">MEDIA LIBRARY</h3>
            </div>

            {{-- Search & Upload Toolbar --}}
            <div class="zt-library-search-bar">
                <div class="zt-lib-search-input-wrap">
                    <input type="text" id="lib-search-input" placeholder="Search By Text" autocomplete="off">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" class="zt-lib-search-icon"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" class="zt-lib-chevron-icon"><polyline points="6 9 12 15 18 9"/></svg>
                </div>

                <div class="zt-lib-actions">
                    @if (auth()->user()->hasPermission('media.manage'))
                        <button type="button" class="zt-lib-upload-btn" id="btn-quick-upload-media">
                            + UPLOAD MEDIA
                        </button>
                    @endif
                </div>
            </div>

            <p id="playlist-upload-status" role="status" hidden style="margin: 4px 14px; font-size: 13px;"></p>

            {{-- Category Filter Tabs: ALL | VIDEO | IMAGE --}}
            <div class="zt-library-filter-tabs">
                <button type="button" class="zt-lib-tab active" data-type="all">ALL</button>
                <button type="button" class="zt-lib-tab" data-type="video">VIDEO</button>
                <button type="button" class="zt-lib-tab" data-type="image">IMAGE</button>
            </div>

            {{-- Scrollable Media Items List matching Screenshot 3 --}}
            <div class="zt-library-items-list" id="lib-items-list" role="region" aria-label="Media Library items" tabindex="0">
                <p id="lib-status" class="zt-lib-empty" role="status">Loading media…</p>
                <div id="lib-pagination" style="display: none; justify-content: center; gap: 8px;">
                    <button type="button" class="btn secondary small" id="lib-previous">Previous</button>
                    <button type="button" class="btn secondary small" id="lib-next">Next</button>
                </div>
            </div>
        </aside>

    </div>
</div>

{{-- Hidden Quick Upload File Input --}}
<input type="file" id="quick-media-file-input" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm" style="display: none;">

{{-- Simulated TV Playback Preview Modal --}}
<div id="preview-modal" class="zt-preview-modal-overlay" style="display: none;">
    <div class="zt-preview-modal-dialog">
        <div class="zt-preview-modal-head">
            <div style="display: flex; align-items: center; gap: 10px; flex: 1; min-width: 0;">
                <span style="font-size: 18px; flex-shrink: 0;">📺</span>
                <span style="font-weight: 700; color: #0f172a; font-size: 16px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" id="preview-modal-title">Playlist Preview</span>
            </div>
            <button type="button" class="zt-preview-close-btn" data-close-preview>✕</button>
        </div>
        <div class="zt-preview-screen" id="preview-screen-viewport">
            {{-- TV Simulator Viewport --}}
            <div id="preview-item-container">
                <img id="preview-img-display" alt="" style="display: none;">
                <video id="preview-video-display" preload="metadata" controls playsinline style="display: none;"></video>
                <div id="preview-loading">Loading preview…</div>
            </div>
            <div class="zt-preview-hud">
                <span id="preview-hud-status" role="status"></span>
                <span id="preview-hud-timer"></span>
            </div>
        </div>
        <div class="zt-preview-modal-foot">
            <span style="font-size: 12px; color: #64748b;">Simulating screen playback with current playlist sequence & item durations.</span>
            <button type="button" class="btn secondary small" data-close-preview>Close Preview</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
(() => {
    const editor = document.getElementById('playlist-editor');
    const canvasItems = JSON.parse(editor.dataset.items);

    const titleInput = document.getElementById('visible-playlist-name');
    const hiddenNameInput = document.getElementById('hidden-playlist-name');
    const hiddenItemsContainer = document.getElementById('hidden-items-container');
    const builderForm = document.getElementById('playlist-builder-form');

    const canvasDropzone = document.getElementById('canvas-dropzone');
    const emptyState = document.getElementById('canvas-empty-state');
    const itemsList = document.getElementById('canvas-items-list');

    const statTotalMedia = document.getElementById('stat-total-media');
    const statDuration = document.getElementById('stat-duration');
    const statSize = document.getElementById('stat-size');
    const statFrequency = document.getElementById('stat-frequency');

    const libSearchInput = document.getElementById('lib-search-input');
    const libList = document.getElementById('lib-items-list');
    const libStatus = document.getElementById('lib-status');
    const libPagination = document.getElementById('lib-pagination');
    const previousPage = document.getElementById('lib-previous');
    const nextPage = document.getElementById('lib-next');
    const mediaById = new Map();

    const btnSave = document.getElementById('btn-save-playlist');
    const btnPreview = document.getElementById('btn-preview-playlist');
    const nameError = document.getElementById('playlist-name-error');
    const quickUploadBtn = document.getElementById('btn-quick-upload-media');
    const quickFileInput = document.getElementById('quick-media-file-input');
    const takenNames = new Set(JSON.parse(editor.dataset.takenNames));

    function playlistNameError(value) {
        const name = (value || '').trim();
        if (!name) {
            return 'Playlist name is required.';
        }
        if (takenNames.has(name.toLowerCase())) {
            return 'A playlist with this name already exists.';
        }
        return '';
    }

    function setNameError(message) {
        if (!nameError) return;
        if (message) {
            nameError.textContent = message;
            nameError.style.display = 'block';
            if (titleInput) titleInput.classList.add('is-invalid');
        } else {
            nameError.textContent = '';
            nameError.style.display = 'none';
            if (titleInput) titleInput.classList.remove('is-invalid');
        }
    }

    // Title sync
    if (titleInput) {
        titleInput.addEventListener('input', function () {
            if (hiddenNameInput) hiddenNameInput.value = this.value;
            const name = this.value.trim();
            if (!name) {
                setNameError('');
                return;
            }
            const duplicate = takenNames.has(name.toLowerCase());
            setNameError(duplicate ? 'A playlist with this name already exists.' : '');
        });

        const initialError = playlistNameError(titleInput.value);
        if (initialError && initialError.indexOf('already exists') !== -1 && !nameError.textContent.trim()) {
            setNameError(initialError);
        }
    }

    document.getElementById('btn-edit-playlist-name').addEventListener('click', function () {
        if (titleInput) {
            titleInput.focus();
            titleInput.select();
        }
    });

    // Format helper for bytes
    function formatBytes(bytes) {
        if (!bytes || bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
    }

    // Recalculate summary metrics
    function updateMetrics() {
        const count = canvasItems.length;
        let totalSec = 0;
        let totalBytes = 0;

        canvasItems.forEach(item => {
            totalSec += parseInt(item.duration) || 0;
            totalBytes += parseInt(item.size_bytes) || 0;
        });

        if (statTotalMedia) statTotalMedia.textContent = count;
        if (statDuration) statDuration.textContent = totalSec + ' sec';
        if (statSize) statSize.textContent = formatBytes(totalBytes);

        let timesPerHour = 0;
        if (totalSec > 0) {
            timesPerHour = (3600 / totalSec).toFixed(1);
            if (timesPerHour.endsWith('.0')) timesPerHour = parseInt(timesPerHour);
        }
        if (statFrequency) {
            statFrequency.textContent = timesPerHour + ' times / Hour';
        }

        // Toggle empty vs items list
        if (count === 0) {
            if (emptyState) emptyState.style.display = 'flex';
            if (itemsList) itemsList.style.display = 'none';
        } else {
            if (emptyState) emptyState.style.display = 'none';
            if (itemsList) itemsList.style.display = 'flex';
        }
    }

    // Render Canvas Items
    let draggedRowIndex = null;

    function renderCanvas() {
        itemsList.replaceChildren();


        canvasItems.forEach((item, index) => {
            const row = document.createElement('div');
            row.className = 'zt-canvas-item-row';
            row.draggable = true;
            row.dataset.index = index;

            const durationValue = item.type === 'video'
                ? "<span class='zt-dur-value zt-video-dur-badge' title='Video duration (plays naturally)'>" + item.duration + '</span>'
                : "<input type='number' min='1' max='86400' value='" + item.duration + "' class='zt-dur-value zt-dur-input' data-index='" + index + "' title='Image display duration in seconds' draggable='false'>";
            row.innerHTML = `
                <span class="zt-canvas-handle" title="Drag up or down to swap position">↕</span>
                <span class="zt-canvas-seq-num">${index + 1}</span>
                <div class="zt-canvas-thumb-slot"></div>
                <div class="zt-canvas-info-box">
                    <button type="button" class="zt-canvas-item-title zt-media-open"></button>
                    <div class="zt-canvas-item-tags"></div>
                </div>
                <div class="zt-canvas-dur-wrap" onmousedown="event.stopPropagation()">
                    ${durationValue}
                    <span>sec</span>
                </div>
                <button type="button" class="zt-canvas-remove-btn" data-index="${index}" title="Remove item" draggable="false" onmousedown="event.stopPropagation()">✕</button>
            `;

            const title = row.querySelector('.zt-canvas-item-title');
            title.textContent = item.name;
            title.title = 'Preview ' + item.name;
            title.addEventListener('click', () => openPreviewModal(item.name, [item]));
            row.querySelector('.zt-canvas-item-tags').textContent = item.type.toUpperCase() + ' · ' + item.size_str;
            const thumb = createThumbnail(item, 'canvas');
            row.querySelector('.zt-canvas-thumb-slot').replaceWith(thumb);
            thumb.addEventListener('click', () => openPreviewModal(item.name, [item]));
            itemsList.appendChild(row);
        });

        // Attach item events
        itemsList.querySelectorAll('.zt-dur-input').forEach(input => {
            const handleDurUpdate = function () {
                const idx = parseInt(this.dataset.index);
                const val = Math.max(1, parseInt(this.value) || 10);
                canvasItems[idx].duration = val;
                updateMetrics();
            };
            input.addEventListener('change', handleDurUpdate);
            input.addEventListener('input', handleDurUpdate);
        });

        itemsList.querySelectorAll('.zt-canvas-remove-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const idx = parseInt(this.dataset.index);
                canvasItems.splice(idx, 1);
                renderCanvas();
            });
        });

        setupCanvasDragReorder();
        updateMetrics();
    }

    function createThumbnail(item, surface) {
        const isVideo = item.type === 'video';
        const box = document.createElement('div');
        box.className = 'zt-media-open zt-' + surface + '-thumb-box';
        box.tabIndex = 0;
        box.setAttribute('role', 'button');
        box.title = 'Preview ' + item.name;
        box.setAttribute('aria-label', box.title);
        box.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' && event.key !== ' ') return;
            event.preventDefault();
            box.click();
        });

        const placeholder = document.createElement('span');
        placeholder.className = 'zt-media-placeholder';
        placeholder.setAttribute('aria-hidden', 'true');
        placeholder.textContent = isVideo ? '▶' : '🖼';
        box.appendChild(placeholder);

        if (isVideo && item.url) {
            const video = document.createElement('video');
            video.className = 'zt-' + surface + '-thumb-img';
            video.muted = true;
            video.defaultMuted = true;
            video.playsInline = true;
            video.preload = 'none';
            video.tabIndex = -1;
            video.setAttribute('aria-hidden', 'true');
            video.dataset.posterFrame = '1';
            video.dataset.src = item.url;
            video.addEventListener('error', () => video.remove(), { once: true });
            box.prepend(video);
            const arm = () => window.armLazyVideo && window.armLazyVideo(video);
            if (video.isConnected) arm();
            else requestAnimationFrame(arm);
        } else if (item.url) {
            const image = document.createElement('img');
            image.className = 'zt-' + surface + '-thumb-img';
            image.alt = '';
            image.loading = 'lazy';
            image.decoding = 'async';
            image.draggable = false;
            image.addEventListener('load', () => placeholder.remove(), { once: true });
            image.addEventListener('error', () => image.remove(), { once: true });
            image.src = item.url;
            box.prepend(image);
        }

        return box;
    }

    function addMediaToCanvas(media, targetIndex = canvasItems.length) {
        if (!media) return;
        canvasItems.splice(targetIndex, 0, {
            media_id: media.id,
            name: media.name,
            type: media.type,
            url: media.url,
            duration: Number(media.duration) || 10,
            size_bytes: Number(media.file_size) || 0,
            size_str: media.size || '—',
        });
        renderCanvas();
    }

    function createLibraryCard(media) {
        const card = document.createElement('div');
        card.className = 'zt-lib-media-card';
        card.draggable = true;
        card.innerHTML = '<div class="zt-lib-details-col"><button type="button" class="zt-lib-media-name zt-media-open"></button>' +
            '<div class="zt-lib-media-type"></div></div>' +
            '<button type="button" class="zt-lib-add-btn" title="Add to playlist" aria-label="Add to playlist">' +
            '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5">' +
            '<circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg></button>';
        const thumb = createThumbnail(media, 'lib');
        thumb.addEventListener('click', () => openPreviewModal(media.name, [media]));
        card.prepend(thumb);
        const name = card.querySelector('.zt-lib-media-name');
        name.textContent = media.name;
        name.title = 'Preview ' + media.name;
        name.addEventListener('click', () => openPreviewModal(media.name, [media]));
        card.querySelector('.zt-lib-media-type').textContent = media.type.toUpperCase();
        card.querySelector('.zt-lib-add-btn').addEventListener('click', () => addMediaToCanvas(media));
        card.addEventListener('dragstart', event => {
            event.dataTransfer.setData('text/plain', media.id);
            event.dataTransfer.setData('source', 'library');
            event.dataTransfer.effectAllowed = 'copy';
            card.classList.add('is-dragging');
        });
        card.addEventListener('dragend', () => card.classList.remove('is-dragging'));

        return card;
    }
    if (canvasDropzone) {
        canvasDropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = (draggedRowIndex !== null) ? 'move' : 'copy';
            canvasDropzone.classList.add('drag-over');
        });

        canvasDropzone.addEventListener('dragleave', function (e) {
            if (e.target === canvasDropzone) {
                canvasDropzone.classList.remove('drag-over');
            }
        });

        canvasDropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            canvasDropzone.classList.remove('drag-over');
            document.querySelectorAll('.zt-canvas-item-row').forEach(r => r.classList.remove('drag-over-row'));

            const source = e.dataTransfer.getData('source');
            if (source === 'library') {
                const mediaId = e.dataTransfer.getData('text/plain');
                if (mediaId && !isNaN(parseInt(mediaId))) {
                    addMediaToCanvas(mediaById.get(Number(mediaId)));
                }
            }
        });
    }

    // Reorder & Swap inside Canvas
    function setupCanvasDragReorder() {
        const itemRows = itemsList.querySelectorAll('.zt-canvas-item-row');
        itemRows.forEach(row => {
            row.addEventListener('dragstart', function (e) {
                draggedRowIndex = parseInt(this.dataset.index);
                this.classList.add('dragging');
                e.dataTransfer.setData('text/plain', this.dataset.index);
                e.dataTransfer.setData('source', 'canvas-row');
                e.dataTransfer.effectAllowed = 'move';
            });

            row.addEventListener('dragend', function () {
                this.classList.remove('dragging');
                document.querySelectorAll('.zt-canvas-item-row').forEach(r => r.classList.remove('drag-over-row'));
                draggedRowIndex = null;
            });

            row.addEventListener('dragover', function (e) {
                e.preventDefault();
                e.stopPropagation();
                e.dataTransfer.dropEffect = (draggedRowIndex !== null) ? 'move' : 'copy';
                this.classList.add('drag-over-row');
            });

            row.addEventListener('dragleave', function () {
                this.classList.remove('drag-over-row');
            });

            row.addEventListener('drop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                this.classList.remove('drag-over-row');
                const targetIndex = parseInt(this.dataset.index);
                const source = e.dataTransfer.getData('source');

                if (source === 'canvas-row' || draggedRowIndex !== null) {
                    if (draggedRowIndex !== null && draggedRowIndex !== targetIndex) {
                        // Swap / move position in array
                        const movedItem = canvasItems.splice(draggedRowIndex, 1)[0];
                        canvasItems.splice(targetIndex, 0, movedItem);
                        renderCanvas();
                    }
                    draggedRowIndex = null;
                } else if (source === 'library') {
                    // Dropped from media library directly onto this row position
                    const mediaId = e.dataTransfer.getData('text/plain');
                    if (mediaId && !isNaN(parseInt(mediaId))) {
                        addMediaToCanvas(mediaById.get(Number(mediaId)), targetIndex);
                    }
                }
            });
        });
    }

    let libraryType = 'all';
    let libraryPage = 1;
    let libraryRequest;
    let searchTimer;

    async function loadLibrary(page = 1) {
        clearTimeout(searchTimer);
        libraryRequest?.abort();
        const request = new AbortController();
        libraryRequest = request;
        const url = new URL(editor.dataset.libraryUrl, window.location.href);
        url.search = new URLSearchParams({ q: libSearchInput.value.trim(), type: libraryType, page });

        previousPage.disabled = true;
        nextPage.disabled = true;
        libStatus.hidden = false;
        libStatus.textContent = 'Loading media…';

        try {
            const response = await fetch(url, { signal: request.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Media request failed');
            const data = await response.json();
            if (request.signal.aborted) return;

            libraryPage = page;
            mediaById.clear();
            const cards = data.items.map(media => {
                mediaById.set(media.id, media);
                return createLibraryCard(media);
            });
            libList.replaceChildren(libStatus, ...cards, libPagination);
            libList.scrollTop = 0;
            libStatus.hidden = cards.length > 0;
            libStatus.textContent = 'No matching media.';
            previousPage.disabled = page === 1;
            nextPage.disabled = !data.has_more;
            libPagination.style.display = page > 1 || data.has_more ? 'flex' : 'none';
        } catch {
            if (request.signal.aborted) return;
            libStatus.textContent = 'Could not load media. ';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.className = 'btn secondary small';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => loadLibrary(page));
            libStatus.appendChild(retry);
        }
    }

    libSearchInput.addEventListener('input', () => {
        libraryRequest?.abort();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadLibrary(), 250);
    });

    editor.querySelectorAll('.zt-lib-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            editor.querySelector('.zt-lib-tab.active').classList.remove('active');
            tab.classList.add('active');
            libraryType = tab.dataset.type;
            loadLibrary();
        });
    });
    previousPage.addEventListener('click', () => loadLibrary(libraryPage - 1));
    nextPage.addEventListener('click', () => loadLibrary(libraryPage + 1));
    function savePlaylist() {
        const nameVal = titleInput ? titleInput.value.trim() : '';
        const error = playlistNameError(nameVal);
        if (error) {
            setNameError(error);
            if (titleInput) {
                titleInput.focus();
                titleInput.select();
            }
            return;
        }

        if (hiddenNameInput) hiddenNameInput.value = nameVal;

        hiddenItemsContainer.innerHTML = '';
        canvasItems.forEach((item, index) => {
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `items[${index}][media_id]`;
            idInput.value = item.media_id;
            hiddenItemsContainer.appendChild(idInput);

            const durInput = document.createElement('input');
            durInput.type = 'hidden';
            durInput.name = `items[${index}][duration_seconds]`;
            durInput.value = item.duration;
            hiddenItemsContainer.appendChild(durInput);

            const ordInput = document.createElement('input');
            ordInput.type = 'hidden';
            ordInput.name = `items[${index}][display_order]`;
            ordInput.value = index + 1;
            hiddenItemsContainer.appendChild(ordInput);
        });

        builderForm.submit();
    }

    if (btnSave) {
        btnSave.addEventListener('click', function () {
            savePlaylist();
        });
    }

    if (btnPreview) {
        btnPreview.addEventListener('click', function () {
            const nameVal = (titleInput ? titleInput.value.trim() : '') || 'Playlist';
            openPreviewModal(nameVal);
        });
    }

    if (quickUploadBtn && quickFileInput) {
        const uploadStatus = document.getElementById('playlist-upload-status');
        quickUploadBtn.addEventListener('click', () => quickFileInput.click());

        quickFileInput.addEventListener('change', async function () {
            const file = this.files[0];
            if (!file) return;
            this.value = '';

            const formData = new FormData();
            formData.append('file', file);
            const name = file.name.replace(/\.[^/.]+$/, '').trim() || 'Untitled Media';
            formData.append('name', Array.from(name).slice(0, 150).join(''));
            formData.append('status', 'active');

            uploadStatus.hidden = false;
            uploadStatus.textContent = 'Uploading ' + file.name + '…';
            quickUploadBtn.disabled = true;

            try {
                const response = await fetch(editor.dataset.uploadUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': builderForm.elements._token.value,
                        Accept: 'application/json',
                    },
                    body: formData,
                });

                const data = (response.headers.get('Content-Type') || '').includes('application/json')
                    ? await response.json().catch(() => null)
                    : null;

                if (response.ok && data?.success && data.media) {
                    addMediaToCanvas(data.media);
                    uploadStatus.textContent = data.media.name + ' uploaded and added to the playlist.';
                    loadLibrary();
                } else if (response.redirected || [401, 419].includes(response.status)) {
                    uploadStatus.textContent = 'Your session expired. Sign in again in another tab, then retry the upload.';
                } else if (response.status === 413) {
                    uploadStatus.textContent = 'The file exceeds the server upload limit. Choose a smaller file.';
                } else if (response.status === 403) {
                    uploadStatus.textContent = 'Your account does not have permission to upload media.';
                } else if (response.status === 422) {
                    uploadStatus.textContent = Object.values(data?.errors || {}).flat()[0] || data?.message || 'Choose a supported image or video.';
                } else {
                    uploadStatus.textContent = 'The server could not complete the upload (HTTP ' + response.status + ').';
                }
            } catch {
                uploadStatus.textContent = 'The connection was interrupted during upload. Check the media library before retrying.';
            } finally {
                quickUploadBtn.disabled = false;
            }
        });
    }
    const modal = document.getElementById('preview-modal');
    const modalTitle = document.getElementById('preview-modal-title');
    const imgDisplay = document.getElementById('preview-img-display');
    const videoDisplay = document.getElementById('preview-video-display');
    const previewLoading = document.getElementById('preview-loading');
    const hudStatus = document.getElementById('preview-hud-status');
    const hudTimer = document.getElementById('preview-hud-timer');
    let previewTimer;
    let previewIndex = 0;
    let previewItems = [];
    let previewOpen = false;

    function setPreviewLoading(active) {
        if (previewLoading) previewLoading.style.display = active ? 'flex' : 'none';
    }

    function clearPreviewMedia() {
        clearTimeout(previewTimer);
        setPreviewLoading(false);
        imgDisplay.onerror = null;
        imgDisplay.removeAttribute('src');
        imgDisplay.style.display = 'none';
        videoDisplay.onended = null;
        videoDisplay.onerror = null;
        videoDisplay.onplaying = null;
        videoDisplay.onloadeddata = null;
        videoDisplay.style.display = 'none';
        if (videoDisplay.hasAttribute('src')) {
            videoDisplay.pause();
            videoDisplay.removeAttribute('src');
            videoDisplay.load();
        }
    }

    function openPreviewModal(title, items = canvasItems) {
        if (!items.length) {
            alert('Please add at least one media item to preview.');
            return;
        }

        if (!previewOpen && window.suspendPosterVideos) {
            window.suspendPosterVideos(editor);
        }
        previewOpen = true;
        modalTitle.textContent = title + ' — Simulated TV Preview';
        modal.style.display = 'flex';
        previewItems = items;
        previewIndex = 0;
        playPreviewItem();
    }

    function closePreviewModal() {
        clearPreviewMedia();
        modal.style.display = 'none';
        if (previewOpen && window.resumePosterVideos) {
            window.resumePosterVideos(editor);
        }
        previewOpen = false;
    }

    function playPreviewItem() {
        clearPreviewMedia();
        const item = previewItems[previewIndex];
        const duration = Number(item.duration) || 10;
        const advance = () => {
            previewIndex = (previewIndex + 1) % previewItems.length;
            playPreviewItem();
        };
        const unavailable = () => {
            clearPreviewMedia();
            hudStatus.textContent = 'Could not load ' + item.name;
            if (previewItems.length > 1) previewTimer = setTimeout(advance, 3000);
        };
        const markReady = () => {
            clearTimeout(previewTimer);
            setPreviewLoading(false);
        };

        hudStatus.textContent = 'Item ' + (previewIndex + 1) + ' of ' + previewItems.length;
        hudTimer.textContent = duration + 's';
        if (!item.url) {
            unavailable();
            return;
        }

        if (item.type === 'video') {
            videoDisplay.style.display = 'block';
            videoDisplay.preload = 'auto';
            setPreviewLoading(true);
            if (previewItems.length > 1) videoDisplay.onended = advance;
            videoDisplay.onerror = unavailable;
            videoDisplay.onloadeddata = markReady;
            videoDisplay.onplaying = () => {
                markReady();
                if (previewItems.length > 1) previewTimer = setTimeout(advance, Math.max(duration, 5) * 1000 + 1500);
            };
            videoDisplay.src = item.url;
            previewTimer = setTimeout(unavailable, 45000);
            videoDisplay.play().catch(error => {
                if (videoDisplay.onerror !== unavailable) return;
                if (error.name === 'NotAllowedError') {
                    markReady();
                    hudStatus.textContent = 'Click the video to play';
                } else if (error.name !== 'AbortError') {
                    unavailable();
                }
            });
        } else {
            imgDisplay.style.display = 'block';
            imgDisplay.alt = item.name;
            imgDisplay.onerror = unavailable;
            imgDisplay.src = item.url;
            if (previewItems.length > 1) previewTimer = setTimeout(advance, duration * 1000);
        }
    }

    modal.querySelectorAll('[data-close-preview]').forEach(button => {
        button.addEventListener('click', closePreviewModal);
    });

    renderCanvas();
    loadLibrary();
})();
</script>
@endpush
@endsection
