@extends('layouts.admin')

@section('title', 'Add Layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/layout-module.css') }}?v={{ file_exists(public_path('css/layout-module.css')) ? filemtime(public_path('css/layout-module.css')) : time() }}">
@endpush

@section('content')
@php
    $layoutMaxImageKb = \App\Support\SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
    $layoutMaxVideoKb = \App\Support\SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
    $layoutMaxVideoLabel = $layoutMaxVideoKb >= 1024
        ? rtrim(rtrim(number_format($layoutMaxVideoKb / 1024, 1, '.', ''), '0'), '.').'MB'
        : $layoutMaxVideoKb.'KB';
    $layoutMaxImageLabel = $layoutMaxImageKb >= 1024
        ? rtrim(rtrim(number_format($layoutMaxImageKb / 1024, 1, '.', ''), '0'), '.').'MB'
        : $layoutMaxImageKb.'KB';
@endphp
<div class="zt-editor-page">
    {{-- Breadcrumb Row (Image 1) --}}
    <div class="zt-editor-breadcrumb-bar">
        <div class="zt-editor-breadcrumb">
            <a href="{{ route('layouts.index') }}">Layout</a>
            <span>→</span>
            <strong style="color: #059669;">Add Layout</strong>
        </div>
    </div>

    {{-- Main Editor Container (Image 1) --}}
    <div class="zt-editor-container">
        {{-- =====================================================================
             LEFT MAIN WORKSPACE (Image 1 Left Side)
             ===================================================================== --}}
        <div class="zt-editor-left-workspace">
            <form id="save-layout-form" method="POST" action="{{ isset($layout) ? route('layouts.update', $layout) : route('layouts.store') }}">
                @csrf
                @if(isset($layout))
                    @method('PUT')
                @endif
                <input type="hidden" name="orientation" id="form-orientation" value="{{ $template['orientation'] ?? ($layout->orientation ?? 'landscape') }}">
                <input type="hidden" name="type" id="form-type" value="{{ $template['type'] ?? ($layout->type ?? 'LANDSCAPE') }}">
                <input type="hidden" name="resolution" id="form-resolution" value="{{ $template['resolution'] ?? ($layout->resolution ?? '1920x1080') }}">
                <input type="hidden" name="template_key" id="form-template-key" value="{{ $templateKey ?? ($layout->template_key ?? 'custom') }}">
                <input type="hidden" name="zones" id="form-zones-json">

                {{-- Title & Miniature Wireframe Row (Image 1) --}}
                <div class="zt-editor-title-row">
                    <div class="zt-editor-title-left">
                        <a href="{{ route('layouts.index') }}" class="zt-btn-back-arrow" title="Back to Layouts">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                        </a>
                        <div class="zt-layout-name-meta">
                            <small>LAYOUT NAME</small>
                            <div class="zt-layout-title-interactive">
                                <input type="text" name="name" id="layout-name-input" value="{{ $layout->name ?? ($template['name'] ?? 'Untitled Layout 1') }}" class="zt-layout-title-input" required>
                                <button type="button" class="zt-btn-rename-pencil" onclick="document.getElementById('layout-name-input').focus()" title="Rename Layout">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Top-Right Miniature Layout Preview Box & Edit Pencil (Image 1) --}}
                    <div class="zt-editor-mini-preview-wrap">
                        <div class="zt-mini-wireframe-card" id="mini-wireframe-card" onclick="openLtsModal()" title="Click to edit layout template settings">
                            {{-- Mini zones injected dynamically --}}
                        </div>
                        <button type="button" class="zt-btn-edit-template-pencil" onclick="openLtsModal()" title="Edit layout template & dimensions">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                    </div>
                </div>

                {{-- Section Tabs Bar (Image 1: Section 1 | Section 2 | Background Audio) --}}
                <div class="zt-editor-tabs-bar" id="section-tabs-container">
                    {{-- Injected dynamically --}}
                </div>

                {{-- Metrics Bar (Image 1) --}}
                <div class="zt-editor-metrics-bar">
                    <div class="zt-metrics-group">
                        <div class="zt-metric-item">
                            <small>TOTAL MEDIA</small>
                            <strong id="metric-total-media">0</strong>
                        </div>
                        <div class="zt-metric-item">
                            <small>DURATION</small>
                            <strong id="metric-duration">0 sec</strong>
                        </div>
                        <div class="zt-metric-item">
                            <small>TOTAL SIZE</small>
                            <strong id="metric-total-size">0 MB</strong>
                        </div>
                    </div>
                </div>

                {{-- Media Items List for Active Section (Image 1) --}}
                <div class="zt-editor-media-list zt-editor-scroll" id="section-media-list-container">
                    {{-- Injected dynamically --}}
                </div>

                {{-- Bottom Action Buttons Bar (Image 1) --}}
                <div class="zt-editor-foot-bar">
                    <button type="button" class="zt-btn-save-preview" onclick="saveAndPreview()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Review
                    </button>
                    <button type="submit" class="zt-btn-save-layout" id="btn-submit-layout">
                        Save
                    </button>
                </div>
            </form>
        </div>

        {{-- =====================================================================
             RIGHT MEDIA LIBRARY PANE (Image 1 Right Side)
             ===================================================================== --}}
        <div class="zt-editor-media-pane">
            <div class="zt-medialib-head">
                <small>MEDIA LIBRARY</small>
            </div>

            {{-- Search & Upload Row --}}
            <div class="zt-medialib-search-row">
                <div class="zt-medialib-search-box">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="medialib-search-input" placeholder="Search By Text" onkeyup="filterMediaLibrary(this.value)">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </div>
                <button type="button" class="zt-btn-medialib-upload" onclick="openUploadModal()">
                    + UPLOAD MEDIA
                </button>
            </div>

            {{-- Filter Tabs (ALL | VIDEO | IMAGE) --}}
            <div class="zt-medialib-filter-tabs">
                <button type="button" class="zt-medialib-tab active" data-filter="all" onclick="setMediaFilter('all', this)">ALL</button>
                <button type="button" class="zt-medialib-tab" data-filter="video" onclick="setMediaFilter('video', this)">VIDEO</button>
                <button type="button" class="zt-medialib-tab" data-filter="image" onclick="setMediaFilter('image', this)">IMAGE</button>
            </div>

            {{-- Media Items Scrollable List --}}
            <div class="zt-medialib-list zt-media-lib-scroll" id="medialib-items-list">
                @forelse($media as $m)
                    @php
                        $isVideo = $m->isVideo();
                        $dur = $m->duration_seconds ?: ($isVideo ? 20 : 10);
                        $sizeMb = round(($m->file_size ?: (1024*1024*rand(10, 35))) / (1024 * 1024), 2);
                        $poster = $isVideo ? $m->videoPosterUrl() : null;
                        $thumbUrl = $isVideo
                            ? ($poster ?: route('media.thumbnail', $m, false).'?v='.($m->updated_at?->timestamp ?? 0))
                            : $m->previewUrl();
                        $thumbReady = ! $isVideo || $poster !== null;
                    @endphp
                    <div class="zt-medialib-item" 
                         draggable="true"
                         ondragstart="handleMediaLibDragStart(event, {{ $m->id }})"
                         ondragend="handleMediaLibDragEnd(event)"
                         data-id="{{ $m->id }}"
                         data-name="{{ $m->name }}"
                         data-type="{{ $m->type }}"
                         data-duration="{{ $dur }}"
                         data-size="{{ $sizeMb }}"
                         data-url="{{ $m->playbackUrl() }}">
                        <div class="zt-mli-thumb zt-media-thumb-plate"
                             data-preview-url="{{ $m->playbackUrl() }}"
                             data-preview-type="{{ $m->type }}"
                             data-preview-name="{{ $m->name }}"
                             data-preview-poster="{{ $isVideo ? $thumbUrl : '' }}"
                             onclick="event.stopPropagation(); previewMediaFromEl(this)"
                             title="Click to preview {{ $m->name }}">
                            <div class="zt-video-thumb-wrap">
                                @if($isVideo)
                                    @if($thumbReady)
                                        <img class="zt-layout-thumb-img" src="{{ $thumbUrl }}" alt="" loading="lazy" decoding="async">
                                    @else
                                        <img class="zt-layout-thumb-img" alt="" decoding="async" data-layout-thumb="{{ $thumbUrl }}">
                                    @endif
                                    <span class="zt-thumb-play-overlay">▶</span>
                                    <span class="zt-badge-pill orange">HD</span>
                                @else
                                    <img class="zt-layout-thumb-img" src="{{ $thumbUrl }}" alt="{{ $m->name }}" loading="lazy" decoding="async" onerror="this.onerror=null;this.src='/images/annapoorna-logo.png'">
                                    <span class="zt-badge-pill green">4K</span>
                                @endif
                            </div>
                        </div>
                        <div class="zt-mli-details">
                            <div class="zt-mli-name" title="{{ $m->name }}">{{ $m->name }}</div>
                            <span class="zt-mli-type">{{ strtoupper($m->type) }}</span>
                        </div>
                        {{-- Circular (+) button to add to current section --}}
                        <button type="button" class="zt-btn-add-to-section" onclick="addMediaToActiveSection({{ $m->id }})" title="Add to current section">
                            +
                        </button>
                    </div>
                @empty
                    <div style="padding: 24px 12px; text-align: center; color: #94a3b8; font-size: 12px;">
                        No media found. Upload media in Media Library.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     IMAGE 2: LAYOUT TEMPLATE SETTING MODAL
     ===================================================================== --}}
<div id="lts-modal-backdrop" class="zt-modal-backdrop" onclick="handleLtsBackdrop(event)">
    <div class="zt-lts-dialog" onclick="event.stopPropagation()">
        {{-- Header Title (Image 2) --}}
        <div class="zt-lts-head">
            <h2 class="zt-lts-title">LAYOUT TEMPLATE SETTING</h2>
        </div>

        {{-- Body: Controls + Canvas (Image 2) --}}
        <div class="zt-lts-body">
            {{-- Left Controls Column --}}
            <div class="zt-lts-controls-col">
                {{-- Device Resolution --}}
                <div class="zt-lts-field">
                    <label class="zt-lts-label">Device Resolution</label>
                    <select class="zt-lts-select" id="lts-device-resolution" onchange="handleLtsResolutionChange(this.value)">
                        <option value="1920x1080" selected>HD 1080p</option>
                        <option value="3840x2160">4K UHD</option>
                        <option value="1280x720">HD 720p</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>

                {{-- Device Orientation --}}
                <div class="zt-lts-field">
                    <label class="zt-lts-label">Device Orientation</label>
                    <select class="zt-lts-select" id="lts-device-orientation" onchange="handleLtsOrientationChange(this.value)">
                        <option value="landscape" selected>Landscape</option>
                        <option value="portrait">Portrait</option>
                    </select>
                </div>

                {{-- Selected Section Dimensions --}}
                <div class="zt-lts-field">
                    <label class="zt-lts-label">Selected Section Dimensions</label>
                    <select class="zt-lts-select" id="lts-section-select" onchange="selectLtsSection(parseInt(this.value))">
                        {{-- Populated dynamically: 1, 2, ... --}}
                    </select>
                </div>

                {{-- Coordinates: X, WIDTH, Y, HEIGHT (2x2 Grid in Image 2) --}}
                <div class="zt-lts-coords-grid">
                    <div class="zt-lts-coord-item">
                        <span>X</span>
                        <input type="number" id="lts-coord-x" value="0" min="0" oninput="updateActiveLtsSectionProp('x', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>WIDTH</span>
                        <input type="number" id="lts-coord-w" value="1920" min="10" oninput="updateActiveLtsSectionProp('w', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>Y</span>
                        <input type="number" id="lts-coord-y" value="0" min="0" oninput="updateActiveLtsSectionProp('y', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>HEIGHT</span>
                        <input type="number" id="lts-coord-h" value="1080" min="10" oninput="updateActiveLtsSectionProp('h', parseInt(this.value))">
                    </div>
                </div>

                {{-- Remove Selected Section --}}
                <div>
                    <button type="button" class="zt-lts-btn-remove" onclick="removeActiveLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                        REMOVE SELECTED SECTION
                    </button>
                </div>
            </div>

            {{-- Right Canvas Stage Column (Image 2) --}}
            <div class="zt-lts-canvas-col">
                <div class="zt-lts-canvas-wrap">
                    <div id="lts-screen-frame" class="zt-lts-screen-frame landscape">
                        {{-- Interactive Section Blocks Injected Dynamically --}}
                    </div>
                </div>

                {{-- Action Links Below Canvas (Image 2) --}}
                <div class="zt-lts-canvas-actions">
                    <button type="button" class="zt-lts-action-link" onclick="addNewLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        ADD NEW SECTION
                    </button>
                    <button type="button" class="zt-lts-action-link" onclick="addOverlayLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                        ADD OVERLAY
                    </button>
                    <button type="button" class="zt-lts-action-link" onclick="autoFillLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                        AUTO FILL
                    </button>
                </div>
            </div>
        </div>

        {{-- Footer Buttons (Image 2) --}}
        <div class="zt-lts-foot">
            <button type="button" class="zt-btn-cancel" onclick="closeLtsModal()">CANCEL</button>
            <button type="button" class="zt-btn-lts-next" onclick="applyLtsSettingsAndClose()">NEXT</button>
        </div>
    </div>
</div>

{{-- Interactive Fullscreen / Simulation Preview Modal --}}
<div id="preview-modal-backdrop" class="zt-modal-backdrop" onclick="closePreviewModal()">
    <div class="zt-layout-live-preview" onclick="event.stopPropagation()">
        <div class="zt-layout-live-preview-head">
            <strong id="preview-modal-title">Layout Playback Simulation</strong>
            <button type="button" onclick="closePreviewModal()" aria-label="Close preview">✕</button>
        </div>
        <div id="preview-stage" class="zt-layout-live-preview-stage">
            <div id="simulation-screen">
                {{-- Injected dynamically --}}
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 3: In-Page Upload Media from PC Modal
     ===================================================================== --}}
<div id="upload-media-modal-backdrop" class="zt-modal-backdrop" onclick="closeUploadModal()">
    <div class="zt-template-dialog" style="max-width: 520px; background: #ffffff;" onclick="event.stopPropagation()">
        <div style="padding: 16px 22px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eef2f6;">
            <div>
                <strong style="font-size: 16px; font-weight: 700; color: #0f172a;">Upload Media from PC</strong>
                <div style="font-size: 12px; color: #64748b; margin-top: 2px;">Upload video or image file directly to Media Library</div>
            </div>
            <button type="button" onclick="closeUploadModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer; padding: 4px;">✕</button>
        </div>

        <form id="inpage-media-upload-form" onsubmit="handleInPageMediaUpload(event)">
            @csrf
            <div style="padding: 22px;">
                {{-- Drop Area --}}
                <div id="modal-upload-dropzone" 
                     onclick="document.getElementById('modal-upload-file-input').click()"
                     style="border: 2px dashed #059669; border-radius: 10px; background: #f0f9ff; padding: 32px 20px; text-align: center; cursor: pointer; transition: all .15s ease;">
                    <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="1.8" style="margin-bottom: 8px;">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <div style="font-weight: 700; color: #059669; font-size: 14px; margin-bottom: 4px;">Click to browse or drag file here</div>
                    <div style="color: #64748b; font-size: 12px;">Supports MP4, WebM, MOV, JPG, PNG, WEBP, GIF (Videos up to {{ $layoutMaxVideoLabel }}, images up to {{ $layoutMaxImageLabel }})</div>
                    <input type="file" id="modal-upload-file-input" name="file" accept="image/*,video/*" style="display: none;" onchange="handleModalFileSelected(this.files)">
                </div>

                {{-- Selected File Info Preview --}}
                <div id="modal-selected-file-info" style="display: none; margin-top: 16px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <div style="display: flex; align-items: center; gap: 10px; min-width: 0;">
                            <span id="modal-file-type-icon" style="font-size: 22px;">🎬</span>
                            <div style="min-width: 0;">
                                <div id="modal-file-name-display" style="font-size: 13px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 300px;"></div>
                                <div id="modal-file-size-display" style="font-size: 11px; color: #64748b;"></div>
                            </div>
                        </div>
                        <button type="button" onclick="clearModalSelectedFile()" style="background: none; border: none; color: #ef4444; font-size: 16px; cursor: pointer;" title="Remove file">✕</button>
                    </div>

                    <div style="margin-top: 12px;">
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; margin-bottom: 4px; text-transform: uppercase;">Media Title</label>
                        <input type="text" id="modal-media-title-input" name="name" style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; box-sizing: border-box;" placeholder="Enter display title">
                    </div>
                </div>

                {{-- Upload Progress --}}
                <div id="modal-upload-progress-wrap" style="display: none; margin-top: 14px;">
                    <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; color: #475569;">
                        <span>Uploading...</span>
                        <span id="modal-upload-percent">0%</span>
                    </div>
                    <div style="background: #e2e8f0; border-radius: 999px; height: 6px; overflow: hidden;">
                        <div id="modal-upload-progress-bar" style="background: #059669; width: 0%; height: 100%; transition: width .15s ease;"></div>
                    </div>
                </div>

                {{-- Error Banner --}}
                <div id="modal-upload-error" style="display: none; margin-top: 12px; padding: 8px 12px; border-radius: 6px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px;"></div>
            </div>

            <div style="padding: 12px 22px; background: #f8fafc; border-top: 1px solid #eef2f6; display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="closeUploadModal()" style="background: #ffffff; border: 1px solid #cbd5e1; color: #475569; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">
                    CANCEL
                </button>
                <button type="submit" id="modal-btn-submit-upload" style="background: #059669; border: none; color: #ffffff; padding: 8px 18px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;" disabled>
                    UPLOAD TO LIBRARY
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Media Quick Preview Modal (Video Player & Image View) --}}
<div id="media-quick-preview-modal" class="zt-modal-backdrop" onclick="closeMediaQuickPreviewModal(event)" style="display: none; z-index: 99999;">
    <div class="zt-quick-preview-dialog" onclick="event.stopPropagation()">
        <div class="zt-quick-preview-head">
            <strong id="quick-preview-title">Media Preview</strong>
            <button type="button" onclick="closeMediaQuickPreviewModal()" aria-label="Close preview">✕</button>
        </div>
        <div id="quick-preview-body" class="zt-quick-preview-stage"></div>
    </div>
</div>

@push('scripts')
<script>
    // Initial Data
    const RAW_TEMPLATE = @json($template ?? null);
    const RAW_LAYOUT = @json($layout ?? null);
    const RAW_MEDIA_DB = @json($mediaItems ?? []);
    const IS_CUSTOM_INITIAL = {{ $isCustom ? 'true' : 'false' }};

    // State Variables
    let currentOrientation = RAW_TEMPLATE?.orientation || RAW_LAYOUT?.orientation || 'landscape';
    let currentResolution = RAW_TEMPLATE?.resolution || RAW_LAYOUT?.resolution || '1920x1080';
    let baseWidth = currentOrientation === 'landscape' ? 1920 : 1080;
    let baseHeight = currentOrientation === 'landscape' ? 1080 : 1920;

    let sections = [];
    let activeSectionIndex = 0;
    let ltsSelectedSectionIndex = 0;
    let backgroundAudioEnabled = false;

    // Initialize layout sections
    function initSections() {
        const urlParams = new URLSearchParams(window.location.search);
        const isCustomParam = urlParams.get('custom') === '1' || IS_CUSTOM_INITIAL;

        // Check sessionStorage first if coming from custom layout setting
        const storedSections = sessionStorage.getItem('custom_layout_sections');
        const storedOrient = sessionStorage.getItem('custom_layout_orient');
        const storedRes = sessionStorage.getItem('custom_layout_res');

        if (isCustomParam && storedSections && !RAW_LAYOUT) {
            try {
                const parsed = JSON.parse(storedSections);
                if (Array.isArray(parsed) && parsed.length > 0) {
                    if (storedOrient) {
                        currentOrientation = storedOrient;
                        baseWidth = currentOrientation === 'landscape' ? 1920 : 1080;
                        baseHeight = currentOrientation === 'landscape' ? 1080 : 1920;
                    }
                    if (storedRes) {
                        currentResolution = storedRes;
                    }
                    sections = parsed.map((s, idx) => ({
                        id: s.id || ('section_' + (idx + 1)),
                        name: s.name || ('Section ' + (idx + 1)),
                        x: s.x ?? 0,
                        y: s.y ?? 0,
                        width: s.width ?? baseWidth,
                        height: s.height ?? baseHeight,
                        items: []
                    }));
                    sessionStorage.removeItem('custom_layout_sections');
                    sessionStorage.removeItem('custom_layout_orient');
                    sessionStorage.removeItem('custom_layout_res');
                }
            } catch (err) {
                console.error("Error restoring custom layout sections:", err);
            }
        }

        if (sections.length === 0) {
            if (RAW_LAYOUT && RAW_LAYOUT.zones && RAW_LAYOUT.zones.length > 0) {
                sections = RAW_LAYOUT.zones.map((z, idx) => ({
                    id: z.id || ('section_' + (idx + 1)),
                    name: z.name || ('Section ' + (idx + 1)),
                    x: typeof z.pixel_x !== 'undefined' ? z.pixel_x : Math.round((z.x / 100) * baseWidth),
                    y: typeof z.pixel_y !== 'undefined' ? z.pixel_y : Math.round((z.y / 100) * baseHeight),
                    width: typeof z.pixel_w !== 'undefined' ? z.pixel_w : Math.round((z.width / 100) * baseWidth),
                    height: typeof z.pixel_h !== 'undefined' ? z.pixel_h : Math.round((z.height / 100) * baseHeight),
                    items: z.items || [],
                    playlist_id: z.playlist_id || null,
                    media_fit: z.media_fit || 'cover',
                    media_align: z.media_align || 'center'
                }));
            } else if (RAW_TEMPLATE && RAW_TEMPLATE.zones && RAW_TEMPLATE.zones.length > 0) {
                sections = RAW_TEMPLATE.zones.map((z, idx) => ({
                    id: 'section_' + (idx + 1),
                    name: 'Section ' + (idx + 1),
                    x: Math.round((z.x / 100) * baseWidth),
                    y: Math.round((z.y / 100) * baseHeight),
                    width: Math.round((z.width / 100) * baseWidth),
                    height: Math.round((z.height / 100) * baseHeight),
                    items: []
                }));
            } else {
                // Default 1 section full screen
                sections = [
                    {
                        id: 'section_1',
                        name: 'Section 1',
                        x: 0,
                        y: 0,
                        width: baseWidth,
                        height: baseHeight,
                        items: []
                    }
                ];
            }
        }
    }

    // Page Load
    document.addEventListener('DOMContentLoaded', function () {
        initSections();
        renderMiniWireframe();
        renderSectionTabs();
        renderActiveSectionMediaList();
        updateMetrics();
        setupSectionDropZoneOnce();
        setupModalDropZoneOnce();
        armLayoutThumbs(document.getElementById('medialib-items-list'));

        // If explicitly requested via query param modal=lts, open Image 2 LTS modal automatically
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('modal') === 'lts') {
            openLtsModal();
        }

        // Form submit handler
        document.getElementById('save-layout-form').addEventListener('submit', function (e) {
            const normalizedZones = sections.map((sec, idx) => ({
                id: sec.id || ('zone_' + (idx + 1)),
                name: sec.name || ('Zone ' + (idx + 1)),
                x: Math.round((sec.x / baseWidth) * 100),
                y: Math.round((sec.y / baseHeight) * 100),
                width: Math.round((sec.width / baseWidth) * 100),
                height: Math.round((sec.height / baseHeight) * 100),
                pixel_x: sec.x,
                pixel_y: sec.y,
                pixel_w: sec.width,
                pixel_h: sec.height,
                playlist_id: sec.playlist_id || null,
                media_fit: sec.media_fit || 'cover',
                media_align: sec.media_align || 'center',
                items: sec.items || []
            }));
            document.getElementById('form-zones-json').value = JSON.stringify(normalizedZones);
            document.getElementById('form-orientation').value = currentOrientation;
            document.getElementById('form-resolution').value = currentResolution;
            document.getElementById('form-type').value = currentOrientation.toUpperCase();
        });
    });

    // Render Section Tabs (Image 1)
    function renderSectionTabs() {
        const container = document.getElementById('section-tabs-container');
        container.innerHTML = '';

        sections.forEach((sec, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'zt-editor-tab ' + (idx === activeSectionIndex ? 'active' : '');
            btn.textContent = sec.name || ('Section ' + (idx + 1));
            btn.onclick = () => switchActiveSection(idx);
            container.appendChild(btn);
        });
    }

    function switchActiveSection(index) {
        activeSectionIndex = Math.max(0, Math.min(index, sections.length - 1));
        renderSectionTabs();
        renderMiniWireframe();
        renderActiveSectionMediaList();
        updateMetrics();
    }

    // =========================================================================
    // DRAG AND DROP REORDERING & INSERTION (Bulletproof Single-Listener Logic)
    // =========================================================================
    let currentActiveDragPayload = null;
    let isProcessingDrop = false;
    let dropZoneInitialized = false;

    // Media Library Drag Handlers
    function handleMediaLibDragStart(event, mediaId) {
        isProcessingDrop = false;
        currentActiveDragPayload = { type: 'media_library_item', id: Number(mediaId) };
        try {
            event.dataTransfer.setData('text/plain', JSON.stringify(currentActiveDragPayload));
            event.dataTransfer.effectAllowed = 'copy';
        } catch (e) {}
        if (event.currentTarget) {
            event.currentTarget.classList.add('dragging');
        }
    }

    function handleMediaLibDragEnd(event) {
        if (event.currentTarget) {
            event.currentTarget.classList.remove('dragging');
        }
        document.querySelectorAll('.drag-over-active').forEach(el => el.classList.remove('drag-over-active'));
        setTimeout(() => {
            currentActiveDragPayload = null;
            isProcessingDrop = false;
        }, 120);
    }

    // Setup Section Container DropZone (Attached ONCE only)
    function setupSectionDropZoneOnce() {
        if (dropZoneInitialized) return;
        const container = document.getElementById('section-media-list-container');
        if (!container) return;

        container.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
            container.classList.add('drag-over-active');
            const emptyEl = document.getElementById('section-empty-dropzone');
            if (emptyEl) emptyEl.classList.add('drag-over-active');
        });

        container.addEventListener('dragleave', (e) => {
            if (!container.contains(e.relatedTarget)) {
                container.classList.remove('drag-over-active');
                const emptyEl = document.getElementById('section-empty-dropzone');
                if (emptyEl) emptyEl.classList.remove('drag-over-active');
            }
        });

        container.addEventListener('drop', (e) => {
            e.preventDefault();
            container.classList.remove('drag-over-active');
            const emptyEl = document.getElementById('section-empty-dropzone');
            if (emptyEl) emptyEl.classList.remove('drag-over-active');

            if (isProcessingDrop) return;
            isProcessingDrop = true;
            setTimeout(() => { isProcessingDrop = false; }, 250);

            const currentSec = sections[activeSectionIndex];
            if (currentSec && currentSec.items && currentSec.items.length >= 1) {
                showSectionWarningToast(`Section "${currentSec.name || ('Section ' + (activeSectionIndex + 1))}" already contains a media. Only 1 media per section is allowed!`);
                currentActiveDragPayload = null;
                return;
            }

            let payload = currentActiveDragPayload;
            if (!payload) {
                try {
                    const rawData = e.dataTransfer.getData('text/plain');
                    if (rawData) payload = JSON.parse(rawData);
                } catch (err) {}
            }

            if (payload && payload.type === 'media_library_item') {
                insertMediaIntoActiveSection(payload.id);
                currentActiveDragPayload = null;
            }
        });

        dropZoneInitialized = true;
    }

    // Swap Two Section Media Items
    function swapSectionMediaItems(index1, index2) {
        const currentSec = sections[activeSectionIndex];
        if (!currentSec || !currentSec.items) return;
        if (index1 < 0 || index1 >= currentSec.items.length || index2 < 0 || index2 >= currentSec.items.length) return;

        const temp = currentSec.items[index1];
        currentSec.items[index1] = currentSec.items[index2];
        currentSec.items[index2] = temp;

        renderActiveSectionMediaList();
        updateMetrics();
    }

    // Insert Media into Active Section (STRICT: Max 1 media per section!)
    function insertMediaIntoActiveSection(mediaId, atIndex) {
        const mediaObj = RAW_MEDIA_DB.find(m => m.id == mediaId);
        if (!mediaObj) return;

        const currentSec = sections[activeSectionIndex];
        if (!currentSec.items) currentSec.items = [];

        // STRICT REQUIREMENT: Only 1 media per section!
        if (currentSec.items.length >= 1) {
            showSectionWarningToast(`Section "${currentSec.name || ('Section ' + (activeSectionIndex + 1))}" already contains a media. Only 1 media per section is allowed!`);
            return;
        }

        const newItem = {
            media_id: mediaObj.id,
            name: mediaObj.name,
            type: mediaObj.type,
            url: mediaObj.url || '',
            thumb_url: mediaObj.thumb_url || '',
            thumb_ready: !!mediaObj.thumb_ready,
            duration: mediaObj.duration_seconds || (mediaObj.type === 'video' ? 18 : 10),
            size: Number((mediaObj.file_size / (1024 * 1024)).toFixed(2)) || 25.0
        };

        if (typeof atIndex === 'number' && atIndex >= 0 && atIndex <= currentSec.items.length) {
            currentSec.items.splice(atIndex, 0, newItem);
        } else {
            currentSec.items.push(newItem);
        }

        renderActiveSectionMediaList();
        updateMetrics();
    }

    // Render Active Section Media List (Image 1 with Swap & Drag & Drop)
    function renderActiveSectionMediaList() {
        const container = document.getElementById('section-media-list-container');
        container.innerHTML = '';

        const currentSec = sections[activeSectionIndex];
        if (!currentSec || !currentSec.items || currentSec.items.length === 0) {
            container.innerHTML = `
                <div class="zt-section-empty" id="section-empty-dropzone">
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="1.6" style="margin-bottom: 8px;">
                        <rect x="2" y="2" width="20" height="20" rx="4" />
                        <path d="M12 8v8m-4-4h8" />
                    </svg>
                    <p style="font-weight: 700; color: #0f172a; margin-bottom: 4px; font-size: 14px;">No Media Added in ${currentSec ? currentSec.name : 'this section'}</p>
                    <p style="color: #64748b; font-size: 12px; margin-bottom: 0;">Drag &amp; drop video or image here, or click the blue <strong>(+)</strong> in Media Library</p>
                </div>
            `;
            return;
        }

        currentSec.items.forEach((item, idx) => {
            const row = document.createElement('div');
            row.className = 'zt-section-media-row draggable-active';
            row.draggable = true;
            row.setAttribute('data-index', idx);

            const thumb = layoutThumbFields(item);
            row.innerHTML = `
                <div class="zt-sm-drag-handle" title="Drag to reorder / swap">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="9" cy="5" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="19" r="1"/></svg>
                </div>
                <div class="zt-sm-index">${idx + 1}</div>
                ${layoutThumbHtml('zt-sm-thumb', thumb)}
                <div class="zt-sm-details">
                    <div class="zt-sm-name" title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</div>
                    <div class="zt-sm-type">${(item.type || 'VIDEO').toUpperCase()}</div>
                </div>
                <div class="zt-sm-duration">${item.duration} sec</div>
                <button type="button" class="zt-btn-remove-media" onclick="removeMediaFromSection(${idx})" title="Remove from section">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                </button>
            `;

            // Row drag events for swapping/reordering
            row.addEventListener('dragstart', (e) => {
                currentActiveDragPayload = { type: 'reorder_row', index: idx };
                try {
                    e.dataTransfer.setData('text/plain', JSON.stringify(currentActiveDragPayload));
                    e.dataTransfer.effectAllowed = 'move';
                } catch (err) {}
                row.classList.add('dragging');
            });

            row.addEventListener('dragend', () => {
                row.classList.remove('dragging');
                document.querySelectorAll('.zt-section-media-row').forEach(r => {
                    r.classList.remove('drag-over-top', 'drag-over-bottom');
                });
                setTimeout(() => {
                    currentActiveDragPayload = null;
                }, 120);
            });

            row.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                const rect = row.getBoundingClientRect();
                const mid = rect.top + rect.height / 2;
                if (e.clientY < mid) {
                    row.classList.add('drag-over-top');
                    row.classList.remove('drag-over-bottom');
                } else {
                    row.classList.add('drag-over-bottom');
                    row.classList.remove('drag-over-top');
                }
            });

            row.addEventListener('dragleave', () => {
                row.classList.remove('drag-over-top', 'drag-over-bottom');
            });

            row.addEventListener('drop', (e) => {
                e.preventDefault();
                e.stopPropagation();
                row.classList.remove('drag-over-top', 'drag-over-bottom');

                if (isProcessingDrop) return;
                isProcessingDrop = true;
                setTimeout(() => { isProcessingDrop = false; }, 250);

                let payload = currentActiveDragPayload;
                if (!payload) {
                    try {
                        const rawData = e.dataTransfer.getData('text/plain');
                        if (rawData) payload = JSON.parse(rawData);
                    } catch (err) {}
                }

                if (!payload) return;

                if (payload.type === 'reorder_row') {
                    const fromIdx = payload.index;
                    const toIdx = idx;
                    if (fromIdx !== toIdx) {
                        swapSectionMediaItems(fromIdx, toIdx);
                    }
                } else if (payload.type === 'media_library_item') {
                    insertMediaIntoActiveSection(payload.id, idx);
                }
                currentActiveDragPayload = null;
            });

            container.appendChild(row);
        });
        armLayoutThumbs(container);
    }

    // Add media from library to active section
    function addMediaToActiveSection(mediaId) {
        insertMediaIntoActiveSection(mediaId);
    }

    // Remove media from section
    function removeMediaFromSection(itemIndex) {
        const currentSec = sections[activeSectionIndex];
        if (currentSec && currentSec.items) {
            currentSec.items.splice(itemIndex, 1);
            renderActiveSectionMediaList();
            updateMetrics();
        }
    }

    // =========================================================================
    // IN-PAGE MEDIA UPLOAD FROM PC LOGIC
    // =========================================================================
    let selectedUploadFile = null;

    function openUploadModal() {
        clearModalSelectedFile();
        const errEl = document.getElementById('modal-upload-error');
        if (errEl) errEl.style.display = 'none';
        const progEl = document.getElementById('modal-upload-progress-wrap');
        if (progEl) progEl.style.display = 'none';
        document.getElementById('upload-media-modal-backdrop').classList.add('show');
    }

    function closeUploadModal() {
        document.getElementById('upload-media-modal-backdrop').classList.remove('show');
    }

    function setupModalDropZoneOnce() {
        const modalDropzone = document.getElementById('modal-upload-dropzone');
        if (!modalDropzone) return;

        modalDropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.stopPropagation();
            modalDropzone.style.background = '#ecfdf5';
            modalDropzone.style.borderColor = '#059669';
        });

        modalDropzone.addEventListener('dragleave', (e) => {
            e.preventDefault();
            e.stopPropagation();
            modalDropzone.style.background = '#f0f9ff';
            modalDropzone.style.borderColor = '#059669';
        });

        modalDropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            e.stopPropagation();
            modalDropzone.style.background = '#f0f9ff';
            modalDropzone.style.borderColor = '#059669';
            if (e.dataTransfer.files && e.dataTransfer.files.length > 0) {
                handleModalFileSelected(e.dataTransfer.files);
            }
        });
    }

    function handleModalFileSelected(files) {
        if (!files || files.length === 0) return;
        const file = files[0];
        selectedUploadFile = file;

        const errorEl = document.getElementById('modal-upload-error');
        errorEl.style.display = 'none';

        const isVideo = file.type.startsWith('video/');
        const isImage = file.type.startsWith('image/');
        if (!isVideo && !isImage) {
            errorEl.textContent = 'Please select a valid image (JPG, PNG, GIF, WEBP) or video (MP4, WebM, MOV) file.';
            errorEl.style.display = 'block';
            clearModalSelectedFile();
            return;
        }

        const maxBytes = isVideo ? {{ (int) $layoutMaxVideoKb }} * 1024 : {{ (int) $layoutMaxImageKb }} * 1024;
        const maxLabel = isVideo ? @json($layoutMaxVideoLabel) : @json($layoutMaxImageLabel);
        if (file.size > maxBytes) {
            errorEl.textContent = `File size (${(file.size / (1024 * 1024)).toFixed(1)} MB) exceeds maximum allowed size of ${maxLabel}.`;
            errorEl.style.display = 'block';
            clearModalSelectedFile();
            return;
        }

        // Show selected file information
        document.getElementById('modal-file-type-icon').textContent = isVideo ? '🎬' : '🖼️';
        document.getElementById('modal-file-name-display').textContent = file.name;
        document.getElementById('modal-file-size-display').textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB • ' + (isVideo ? 'Video' : 'Image');

        // Clean title
        const cleanName = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
        document.getElementById('modal-media-title-input').value = cleanName;

        document.getElementById('modal-selected-file-info').style.display = 'block';
        document.getElementById('modal-btn-submit-upload').removeAttribute('disabled');
    }

    function clearModalSelectedFile() {
        selectedUploadFile = null;
        const fileInput = document.getElementById('modal-upload-file-input');
        if (fileInput) fileInput.value = '';
        const info = document.getElementById('modal-selected-file-info');
        if (info) info.style.display = 'none';
        const submitBtn = document.getElementById('modal-btn-submit-upload');
        if (submitBtn) submitBtn.setAttribute('disabled', 'disabled');
    }

    function handleInPageMediaUpload(event) {
        event.preventDefault();
        if (!selectedUploadFile) return;

        const errorEl = document.getElementById('modal-upload-error');
        errorEl.style.display = 'none';

        const titleInput = document.getElementById('modal-media-title-input');
        const title = titleInput.value.trim() || selectedUploadFile.name;

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('file', selectedUploadFile);
        formData.append('name', title);
        formData.append('status', 'active');

        const progressWrap = document.getElementById('modal-upload-progress-wrap');
        const progressBar = document.getElementById('modal-upload-progress-bar');
        const progressPercent = document.getElementById('modal-upload-percent');
        const submitBtn = document.getElementById('modal-btn-submit-upload');

        progressWrap.style.display = 'block';
        progressBar.style.width = '0%';
        progressPercent.textContent = '0%';
        submitBtn.setAttribute('disabled', 'disabled');
        submitBtn.innerHTML = 'Uploading...';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', '{{ route("media.store") }}');
        xhr.setRequestHeader('Accept', 'application/json');

        xhr.upload.onprogress = function (e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                progressBar.style.width = percent + '%';
                progressPercent.textContent = percent + '%';
            }
        };

        xhr.onload = function () {
            submitBtn.innerHTML = 'UPLOAD TO LIBRARY';
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const res = JSON.parse(xhr.responseText);
                    const mediaData = res.media;
                    if (mediaData) {
                        onMediaUploadSuccess(mediaData);
                    } else {
                        location.reload();
                    }
                } catch (e) {
                    location.reload();
                }
            } else {
                let msg = 'Upload failed. Please check the file and try again.';
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.message) msg = res.message;
                    if (res.errors) msg = Object.values(res.errors).flat().join(' ');
                } catch (err) {}
                errorEl.textContent = msg;
                errorEl.style.display = 'block';
                submitBtn.removeAttribute('disabled');
            }
        };

        xhr.onerror = function () {
            submitBtn.innerHTML = 'UPLOAD TO LIBRARY';
            submitBtn.removeAttribute('disabled');
            errorEl.textContent = 'Network error while uploading. Please check connection and try again.';
            errorEl.style.display = 'block';
        };

        xhr.send(formData);
    }

    function onMediaUploadSuccess(media) {
        const isVideo = media.type === 'video';
        const dur = media.duration_seconds || media.duration || (isVideo ? 20 : 10);
        const sizeMb = Number((media.file_size / (1024 * 1024)).toFixed(2)) || 15.0;

        const mediaUrl = media.url || media.playback_url || '';
        const thumbUrl = media.thumb_url || (isVideo ? '' : mediaUrl);
        const thumbReady = media.thumb_ready === true || (!isVideo && !!thumbUrl);
        const mediaObj = {
            id: media.id,
            name: media.name,
            type: media.type,
            duration_seconds: dur,
            file_size: media.file_size,
            url: mediaUrl,
            thumb_url: thumbUrl,
            thumb_ready: thumbReady
        };

        // Add to local database array
        RAW_MEDIA_DB.unshift(mediaObj);

        // Prepend strictly to Media Library list on right (Image 1 right panel)
        const list = document.getElementById('medialib-items-list');
        if (list) {
            const emptyNotice = list.querySelector('.zt-medialib-empty-notice');
            if (emptyNotice) emptyNotice.remove();

            const itemEl = document.createElement('div');
            itemEl.className = 'zt-medialib-item zt-item-just-uploaded';
            itemEl.setAttribute('draggable', 'true');
            itemEl.setAttribute('ondragstart', `handleMediaLibDragStart(event, ${media.id})`);
            itemEl.setAttribute('ondragend', `handleMediaLibDragEnd(event)`);
            itemEl.setAttribute('data-id', media.id);
            itemEl.setAttribute('data-name', media.name);
            itemEl.setAttribute('data-type', media.type);
            itemEl.setAttribute('data-duration', dur);
            itemEl.setAttribute('data-size', sizeMb);

            itemEl.setAttribute('data-url', mediaUrl);
            itemEl.innerHTML = `
                ${layoutThumbHtml('zt-mli-thumb', {
                    type: media.type,
                    url: mediaUrl,
                    name: media.name,
                    thumbUrl: thumbUrl,
                    thumbReady: thumbReady
                })}
                <div class="zt-mli-details">
                    <div class="zt-mli-name" title="${escapeHtml(media.name)}">${escapeHtml(media.name)}</div>
                    <span class="zt-mli-type">${(media.type || 'VIDEO').toUpperCase()}</span>
                </div>
                <button type="button" class="zt-btn-add-to-section" onclick="addMediaToActiveSection(${media.id})" title="Add to current section">
                    +
                </button>
            `;

            list.insertBefore(itemEl, list.firstChild);
            list.scrollTop = 0;
            armLayoutThumbs(itemEl);
        }

        // Close upload modal without inserting into main screen
        closeUploadModal();
        clearModalSelectedFile();

        // Show confirmation toast: uploaded to library only
        showMediaLibNotice(`"${media.name}" uploaded to Media Library. Drag or click (+) to add.`);
    }

    function showMediaLibNotice(msg) {
        let toast = document.getElementById('zt-medialib-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'zt-medialib-toast';
            toast.className = 'zt-medialib-toast';
            document.body.appendChild(toast);
        }
        toast.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            <span>${msg}</span>
        `;
        toast.style.display = 'flex';
        toast.style.opacity = '1';
        toast.style.transform = 'translateY(0)';
        setTimeout(() => {
            if (toast) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                setTimeout(() => { if (toast) toast.style.display = 'none'; }, 300);
            }
        }, 4000);
    }

    // Update Metrics Row (Image 1 - Total Media, Duration, Total Size)
    function updateMetrics() {
        const currentSec = sections[activeSectionIndex];
        const items = currentSec?.items || [];
        const totalMedia = items.length;
        const totalSecs = items.reduce((acc, it) => acc + (parseInt(it.duration) || 0), 0);
        const totalSize = items.reduce((acc, it) => acc + (parseFloat(it.size) || 0), 0).toFixed(2);

        const elTotalMedia = document.getElementById('metric-total-media');
        const elDuration = document.getElementById('metric-duration');
        const elTotalSize = document.getElementById('metric-total-size');

        if (elTotalMedia) elTotalMedia.textContent = totalMedia;
        if (elDuration) elDuration.textContent = totalSecs + ' sec';
        if (elTotalSize) elTotalSize.textContent = totalSize + ' MB';
    }

    // Render Top-Right Miniature Layout Preview (Image 1)
    function renderMiniWireframe() {
        const card = document.getElementById('mini-wireframe-card');
        card.innerHTML = '';

        sections.forEach((sec, idx) => {
            const zEl = document.createElement('div');
            zEl.className = 'zt-mini-wire-zone';
            zEl.style.left = (sec.x / baseWidth * 100) + '%';
            zEl.style.top = (sec.y / baseHeight * 100) + '%';
            zEl.style.width = (sec.width / baseWidth * 100) + '%';
            zEl.style.height = (sec.height / baseHeight * 100) + '%';

            // Yellow for active section, dark slate for other sections (Image 1 top right)
            if (idx === activeSectionIndex) {
                zEl.style.background = '#f6d27e';
                zEl.style.color = '#0f172a';
                zEl.style.border = '1px solid #d97706';
            } else {
                zEl.style.background = '#64748b';
                zEl.style.color = '#ffffff';
                zEl.style.border = '1px solid #475569';
            }
            zEl.textContent = idx + 1;
            card.appendChild(zEl);
        });
    }

    // Filter media library
    function filterMediaLibrary(query) {
        const q = query.toLowerCase().trim();
        document.querySelectorAll('.zt-medialib-item').forEach(item => {
            const name = item.getAttribute('data-name').toLowerCase();
            item.style.display = name.includes(q) ? 'flex' : 'none';
        });
    }

    function setMediaFilter(type, btnElem) {
        document.querySelectorAll('.zt-medialib-tab').forEach(b => b.classList.remove('active'));
        btnElem.classList.add('active');

        document.querySelectorAll('.zt-medialib-item').forEach(item => {
            const itemType = item.getAttribute('data-type');
            if (type === 'all' || itemType === type) {
                item.style.display = 'flex';
            } else {
                item.style.display = 'none';
            }
        });
    }

    // =========================================================================
    // IMAGE 2: LAYOUT TEMPLATE SETTING (LTS) MODAL LOGIC
    // =========================================================================
    function openLtsModal() {
        ltsSelectedSectionIndex = typeof activeSectionIndex === 'number' ? activeSectionIndex : 0;
        document.getElementById('lts-device-orientation').value = currentOrientation;
        document.getElementById('lts-device-resolution').value = currentResolution;
        document.getElementById('lts-bg-audio-check').checked = backgroundAudioEnabled;

        updateLtsSectionDropdown();
        renderLtsCanvas();
        populateLtsInputs();

        document.getElementById('lts-modal-backdrop').classList.add('show');
    }

    function closeLtsModal() {
        document.getElementById('lts-modal-backdrop').classList.remove('show');
    }

    function handleLtsBackdrop(event) {
        closeLtsModal();
    }

    function updateLtsSectionDropdown() {
        const select = document.getElementById('lts-section-select');
        select.innerHTML = '';
        sections.forEach((s, idx) => {
            const opt = document.createElement('option');
            opt.value = idx;
            opt.textContent = (idx + 1);
            if (idx === ltsSelectedSectionIndex) opt.selected = true;
            select.appendChild(opt);
        });
    }

    function selectLtsSection(index) {
        ltsSelectedSectionIndex = index;
        populateLtsInputs();
        renderLtsCanvas();
    }

    function populateLtsInputs() {
        const sec = sections[ltsSelectedSectionIndex];
        if (!sec) return;

        document.getElementById('lts-coord-x').value = sec.x;
        document.getElementById('lts-coord-y').value = sec.y;
        document.getElementById('lts-coord-w').value = sec.width;
        document.getElementById('lts-coord-h').value = sec.height;
    }

    function updateActiveLtsSectionProp(prop, val) {
        const sec = sections[ltsSelectedSectionIndex];
        if (!sec || isNaN(val)) return;

        if (prop === 'x') sec.x = Math.max(0, Math.min(val, baseWidth - sec.width));
        if (prop === 'y') sec.y = Math.max(0, Math.min(val, baseHeight - sec.height));
        if (prop === 'w') sec.width = Math.max(50, Math.min(val, baseWidth - sec.x));
        if (prop === 'h') sec.height = Math.max(50, Math.min(val, baseHeight - sec.y));

        renderLtsCanvas();
        renderMiniWireframe();
    }

    function handleLtsOrientationChange(newOrient) {
        currentOrientation = newOrient;
        baseWidth = currentOrientation === 'landscape' ? 1920 : 1080;
        baseHeight = currentOrientation === 'landscape' ? 1080 : 1920;

        const frame = document.getElementById('lts-screen-frame');
        frame.className = 'zt-lts-screen-frame ' + currentOrientation;

        // Auto adjust section 1
        if (sections.length === 1) {
            sections[0].x = 0;
            sections[0].y = 0;
            sections[0].width = baseWidth;
            sections[0].height = baseHeight;
        }

        renderLtsCanvas();
        populateLtsInputs();
        renderMiniWireframe();
    }

    function handleLtsResolutionChange(res) {
        currentResolution = res;
    }

    // Render Canvas in LTS Modal (Image 2)
    function renderLtsCanvas() {
        const frame = document.getElementById('lts-screen-frame');
        frame.className = 'zt-lts-screen-frame ' + currentOrientation;
        frame.innerHTML = '';

        sections.forEach((sec, idx) => {
            const block = document.createElement('div');
            const isActive = idx === ltsSelectedSectionIndex;
            block.className = 'zt-lts-section-block ' + (isActive ? 'active' : 'inactive');

            block.style.left = (sec.x / baseWidth * 100) + '%';
            block.style.top = (sec.y / baseHeight * 100) + '%';
            block.style.width = (sec.width / baseWidth * 100) + '%';
            block.style.height = (sec.height / baseHeight * 100) + '%';

            const textSpan = document.createElement('span');
            textSpan.textContent = `${sec.width} X ${sec.height}`;
            block.appendChild(textSpan);

            if (isActive) {
                const handle = document.createElement('div');
                handle.className = 'zt-lts-resize-handle';
                handle.title = 'Drag arrow to resize section';
                handle.innerHTML = '⤡';

                handle.addEventListener('mousedown', function (e) {
                    e.stopPropagation();
                    e.preventDefault();
                    startLtsResize(e, sec, block, textSpan);
                });
                block.appendChild(handle);

                // Drag block to move X and Y
                block.addEventListener('mousedown', function (e) {
                    if (e.target.closest('.zt-lts-resize-handle')) return;
                    e.preventDefault();
                    startLtsMove(e, sec, block);
                });
            } else {
                block.onclick = (e) => {
                    e.stopPropagation();
                    selectLtsSection(idx);
                    document.getElementById('lts-section-select').value = idx;
                };
            }

            frame.appendChild(block);
        });
    }

    function startLtsResize(e, sec, block, textSpan) {
        const frame = document.getElementById('lts-screen-frame');
        const frameRect = frame.getBoundingClientRect();
        const scaleX = baseWidth / frameRect.width;
        const scaleY = baseHeight / frameRect.height;

        const startMouseX = e.clientX;
        const startMouseY = e.clientY;
        const startWidth = sec.width;
        const startHeight = sec.height;

        function onMouseMove(moveEvent) {
            const dx = (moveEvent.clientX - startMouseX) * scaleX;
            const dy = (moveEvent.clientY - startMouseY) * scaleY;

            let newW = Math.round(startWidth + dx);
            let newH = Math.round(startHeight + dy);

            newW = Math.max(50, Math.min(newW, baseWidth - sec.x));
            newH = Math.max(50, Math.min(newH, baseHeight - sec.y));

            sec.width = newW;
            sec.height = newH;

            block.style.width = (sec.width / baseWidth * 100) + '%';
            block.style.height = (sec.height / baseHeight * 100) + '%';
            textSpan.textContent = `${sec.width} X ${sec.height}`;

            const inputW = document.getElementById('lts-coord-w');
            const inputH = document.getElementById('lts-coord-h');
            if (inputW) inputW.value = sec.width;
            if (inputH) inputH.value = sec.height;
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove);
            window.removeEventListener('mouseup', onMouseUp);
            renderMiniWireframe();
        }

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
    }

    function startLtsMove(e, sec, block) {
        const frame = document.getElementById('lts-screen-frame');
        const frameRect = frame.getBoundingClientRect();
        const scaleX = baseWidth / frameRect.width;
        const scaleY = baseHeight / frameRect.height;

        const startMouseX = e.clientX;
        const startMouseY = e.clientY;
        const startX = sec.x;
        const startY = sec.y;

        function onMouseMove(moveEvent) {
            const dx = (moveEvent.clientX - startMouseX) * scaleX;
            const dy = (moveEvent.clientY - startMouseY) * scaleY;

            let newX = Math.round(startX + dx);
            let newY = Math.round(startY + dy);

            newX = Math.max(0, Math.min(newX, baseWidth - sec.width));
            newY = Math.max(0, Math.min(newY, baseHeight - sec.height));

            sec.x = newX;
            sec.y = newY;

            block.style.left = (sec.x / baseWidth * 100) + '%';
            block.style.top = (sec.y / baseHeight * 100) + '%';

            const inputX = document.getElementById('lts-coord-x');
            const inputY = document.getElementById('lts-coord-y');
            if (inputX) inputX.value = sec.x;
            if (inputY) inputY.value = sec.y;
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove);
            window.removeEventListener('mouseup', onMouseUp);
            renderMiniWireframe();
        }

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
    }

    // Add New Section (Image 2 button)
    function addNewLtsSection() {
        const nextIdx = sections.length + 1;
        let newX = 0, newY = 0, newW = baseWidth, newH = Math.round(baseHeight / 2);

        if (sections.length === 1) {
            // Split into two halves
            sections[0].height = Math.round(baseHeight / 2);
            newY = Math.round(baseHeight / 2);
            newH = Math.round(baseHeight / 2);
        } else if (sections.length === 2) {
            // Split right side
            newX = Math.round(baseWidth / 2);
            newY = Math.round(baseHeight / 2);
            newW = Math.round(baseWidth / 2);
            newH = Math.round(baseHeight / 2);
        }

        sections.push({
            id: 'section_' + nextIdx,
            name: 'Section ' + nextIdx,
            x: newX,
            y: newY,
            width: newW,
            height: newH,
            items: []
        });

        ltsSelectedSectionIndex = sections.length - 1;
        updateLtsSectionDropdown();
        populateLtsInputs();
        renderLtsCanvas();
    }

    // Add Overlay Section
    function addOverlayLtsSection() {
        const nextIdx = sections.length + 1;
        sections.push({
            id: 'section_' + nextIdx,
            name: 'Overlay Section ' + nextIdx,
            x: Math.round(baseWidth * 0.1),
            y: Math.round(baseHeight * 0.1),
            width: Math.round(baseWidth * 0.4),
            height: Math.round(baseHeight * 0.4),
            items: []
        });

        ltsSelectedSectionIndex = sections.length - 1;
        updateLtsSectionDropdown();
        populateLtsInputs();
        renderLtsCanvas();
    }

    // Auto Fill Sections (Intelligently tiles and auto-fits ALL sections to fill 100% of canvas)
    function autoFillLtsSection() {
        if (!sections || sections.length === 0) return;
        autoFitAllSections(sections, baseWidth, baseHeight, currentOrientation);
        populateLtsInputs();
        renderLtsCanvas();
    }

    function autoFitAllSections(secList, canvasW, canvasH, orient) {
        if (!secList || secList.length === 0) return;
        const n = secList.length;

        if (n === 1) {
            secList[0].x = 0;
            secList[0].y = 0;
            secList[0].width = canvasW;
            secList[0].height = canvasH;
            return;
        }

        if (n === 2) {
            if (orient === 'portrait') {
                const halfH = Math.round(canvasH / 2);
                secList[0].x = 0;
                secList[0].y = 0;
                secList[0].width = canvasW;
                secList[0].height = halfH;

                secList[1].x = 0;
                secList[1].y = halfH;
                secList[1].width = canvasW;
                secList[1].height = canvasH - halfH;
            } else {
                const halfW = Math.round(canvasW / 2);
                secList[0].x = 0;
                secList[0].y = 0;
                secList[0].width = halfW;
                secList[0].height = canvasH;

                secList[1].x = halfW;
                secList[1].y = 0;
                secList[1].width = canvasW - halfW;
                secList[1].height = canvasH;
            }
            return;
        }

        if (n === 3) {
            const centers = secList.map((s, idx) => ({
                idx,
                cx: (s.x || 0) + (s.width || 0) / 2,
                cy: (s.y || 0) + (s.height || 0) / 2
            }));

            const halfW = Math.round(canvasW / 2);
            const halfH = Math.round(canvasH / 2);

            if (orient === 'portrait') {
                centers.sort((a, b) => a.cy - b.cy);
                const topSec = secList[centers[0].idx];
                const bottomPair = [secList[centers[1].idx], secList[centers[2].idx]];
                bottomPair.sort((a, b) => ((a.x || 0) - (b.x || 0)));

                const topH = Math.round(canvasH * 0.45);
                topSec.x = 0;
                topSec.y = 0;
                topSec.width = canvasW;
                topSec.height = topH;

                bottomPair[0].x = 0;
                bottomPair[0].y = topH;
                bottomPair[0].width = halfW;
                bottomPair[0].height = canvasH - topH;

                bottomPair[1].x = halfW;
                bottomPair[1].y = topH;
                bottomPair[1].width = canvasW - halfW;
                bottomPair[1].height = canvasH - topH;
                return;
            }

            // Landscape 3 sections:
            // Check if 2 on left and 1 on right (Image 2 arrangement)
            const leftCandidates = centers.filter(c => c.cx < canvasW * 0.55);
            const rightCandidates = centers.filter(c => c.cx >= canvasW * 0.45);

            if (leftCandidates.length >= 2) {
                leftCandidates.sort((a, b) => a.cy - b.cy);
                const leftTop = secList[leftCandidates[0].idx];
                const leftBottom = secList[leftCandidates[1].idx];
                const remaining = centers.find(c => c.idx !== leftCandidates[0].idx && c.idx !== leftCandidates[1].idx);
                const rightTall = secList[remaining ? remaining.idx : centers[2].idx];

                leftTop.x = 0;
                leftTop.y = 0;
                leftTop.width = halfW;
                leftTop.height = halfH;

                leftBottom.x = 0;
                leftBottom.y = halfH;
                leftBottom.width = halfW;
                leftBottom.height = canvasH - halfH;

                rightTall.x = halfW;
                rightTall.y = 0;
                rightTall.width = canvasW - halfW;
                rightTall.height = canvasH;
            } else if (rightCandidates.length >= 2) {
                rightCandidates.sort((a, b) => a.cy - b.cy);
                const rightTop = secList[rightCandidates[0].idx];
                const rightBottom = secList[rightCandidates[1].idx];
                const remaining = centers.find(c => c.idx !== rightCandidates[0].idx && c.idx !== rightCandidates[1].idx);
                const leftTall = secList[remaining ? remaining.idx : centers[0].idx];

                leftTall.x = 0;
                leftTall.y = 0;
                leftTall.width = halfW;
                leftTall.height = canvasH;

                rightTop.x = halfW;
                rightTop.y = 0;
                rightTop.width = canvasW - halfW;
                rightTop.height = halfH;

                rightBottom.x = halfW;
                rightBottom.y = halfH;
                rightBottom.width = canvasW - halfW;
                rightBottom.height = canvasH - halfH;
            } else {
                const colW = Math.round(canvasW / 3);
                centers.sort((a, b) => a.cx - b.cx);
                secList[centers[0].idx].x = 0;
                secList[centers[0].idx].y = 0;
                secList[centers[0].idx].width = colW;
                secList[centers[0].idx].height = canvasH;

                secList[centers[1].idx].x = colW;
                secList[centers[1].idx].y = 0;
                secList[centers[1].idx].width = colW;
                secList[centers[1].idx].height = canvasH;

                secList[centers[2].idx].x = colW * 2;
                secList[centers[2].idx].y = 0;
                secList[centers[2].idx].width = canvasW - (colW * 2);
                secList[centers[2].idx].height = canvasH;
            }
            return;
        }

        if (n === 4) {
            const halfW = Math.round(canvasW / 2);
            const halfH = Math.round(canvasH / 2);
            const centers = secList.map((s, idx) => ({
                idx,
                cx: (s.x || 0) + (s.width || 0) / 2,
                cy: (s.y || 0) + (s.height || 0) / 2
            }));

            centers.sort((a, b) => a.cy - b.cy);
            const topTwo = [centers[0], centers[1]].sort((a, b) => a.cx - b.cx);
            const bottomTwo = [centers[2], centers[3]].sort((a, b) => a.cx - b.cx);

            secList[topTwo[0].idx].x = 0;
            secList[topTwo[0].idx].y = 0;
            secList[topTwo[0].idx].width = halfW;
            secList[topTwo[0].idx].height = halfH;

            secList[topTwo[1].idx].x = halfW;
            secList[topTwo[1].idx].y = 0;
            secList[topTwo[1].idx].width = canvasW - halfW;
            secList[topTwo[1].idx].height = halfH;

            secList[bottomTwo[0].idx].x = 0;
            secList[bottomTwo[0].idx].y = halfH;
            secList[bottomTwo[0].idx].width = halfW;
            secList[bottomTwo[0].idx].height = canvasH - halfH;

            secList[bottomTwo[1].idx].x = halfW;
            secList[bottomTwo[1].idx].y = halfH;
            secList[bottomTwo[1].idx].width = canvasW - halfW;
            secList[bottomTwo[1].idx].height = canvasH - halfH;
            return;
        }

        // Generic N >= 5
        const cols = Math.ceil(Math.sqrt(n));
        const rows = Math.ceil(n / cols);
        const cellW = Math.round(canvasW / cols);
        const cellH = Math.round(canvasH / rows);

        secList.forEach((s, i) => {
            const c = i % cols;
            const r = Math.floor(i / cols);
            s.x = c * cellW;
            s.y = r * cellH;
            s.width = (c === cols - 1) ? (canvasW - s.x) : cellW;
            s.height = (r === rows - 1) ? (canvasH - s.y) : cellH;
        });
    }

    // Remove Selected Section
    function removeActiveLtsSection() {
        if (sections.length <= 1) {
            alert('A layout must contain at least one section.');
            return;
        }

        sections.splice(ltsSelectedSectionIndex, 1);
        ltsSelectedSectionIndex = Math.max(0, ltsSelectedSectionIndex - 1);
        updateLtsSectionDropdown();
        populateLtsInputs();
        renderLtsCanvas();
    }

    // Apply LTS Settings & Next (Image 2 NEXT button)
    function applyLtsSettingsAndClose() {
        closeLtsModal();
        activeSectionIndex = Math.min(ltsSelectedSectionIndex, sections.length - 1);
        renderSectionTabs();
        renderMiniWireframe();
        renderActiveSectionMediaList();
        updateMetrics();
    }

    function fitSimulationScreen() {
        const screen = document.getElementById('simulation-screen');
        const stage = document.getElementById('preview-stage');
        if (!screen || !stage) return;

        const isLandscape = currentOrientation === 'landscape';
        const ratio = isLandscape ? (16 / 9) : (9 / 16);
        const stageStyle = window.getComputedStyle(stage);
        const padX = (parseFloat(stageStyle.paddingLeft) || 0) + (parseFloat(stageStyle.paddingRight) || 0);
        const padY = (parseFloat(stageStyle.paddingTop) || 0) + (parseFloat(stageStyle.paddingBottom) || 0);
        const availW = Math.max(160, stage.clientWidth - padX);
        const availH = Math.max(160, stage.clientHeight - padY);
        let width = availW;
        let height = width / ratio;
        if (height > availH) {
            height = availH;
            width = height * ratio;
        }
        screen.style.width = Math.floor(width) + 'px';
        screen.style.height = Math.floor(height) + 'px';
    }

    // Save & Preview simulation — full layout, entire media visible in each zone
    function saveAndPreview() {
        closeMediaQuickPreviewModal();
        const screen = document.getElementById('simulation-screen');
        const nameInput = document.getElementById('layout-name-input');
        const layoutTitle = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : 'Layout';
        document.getElementById('preview-modal-title').textContent = layoutTitle + ' — Live Preview';
        document.getElementById('preview-modal-backdrop').classList.add('show');
        fitSimulationScreen();
        requestAnimationFrame(fitSimulationScreen);
        screen.innerHTML = '';

        sections.forEach((sec, idx) => {
            const zEl = document.createElement('div');
            zEl.className = 'zt-sim-zone';
            zEl.style.left = (sec.x / baseWidth * 100) + '%';
            zEl.style.top = (sec.y / baseHeight * 100) + '%';
            zEl.style.width = (sec.width / baseWidth * 100) + '%';
            zEl.style.height = (sec.height / baseHeight * 100) + '%';

            const firstMedia = sec.items && sec.items[0];

            if (firstMedia && firstMedia.url) {
                const isVideo = firstMedia.type === 'video';
                const media = document.createElement(isVideo ? 'video' : 'img');
                media.className = 'zt-sim-media';
                if (isVideo) {
                    const thumb = layoutThumbFields(firstMedia);
                    media.muted = true;
                    media.defaultMuted = true;
                    media.setAttribute('muted', '');
                    media.autoplay = true;
                    media.loop = true;
                    media.playsInline = true;
                    media.preload = 'auto';
                    if (thumb.thumbUrl) media.poster = thumb.thumbUrl;
                    media.src = firstMedia.url;
                    media.play().catch(function () {});
                } else {
                    media.src = firstMedia.url;
                    media.alt = firstMedia.name || '';
                    media.onerror = function () { this.onerror = null; this.src = '/images/annapoorna-logo.png'; };
                }
                const sectionFit = (sec.media_fit === 'contain' || sec.media_fit === 'fill' || sec.media_fit === 'cover') ? sec.media_fit : 'cover';
                const sectionAlign = {
                    center: 'center center',
                    top: 'center top',
                    bottom: 'center bottom',
                    left: 'left center',
                    right: 'right center'
                }[sec.media_align] || 'center center';
                media.style.objectFit = sectionFit;
                media.style.objectPosition = sectionAlign;
                zEl.appendChild(media);

                const caption = document.createElement('div');
                caption.className = 'zt-sim-caption';
                caption.innerHTML = `
                    <span class="zt-sim-name">${isVideo ? '🎬' : '🖼️'} ${escapeHtml(firstMedia.name)}</span>
                    <span class="zt-sim-section">${escapeHtml(sec.name || ('Section ' + (idx + 1)))}</span>
                `;
                zEl.appendChild(caption);
            } else {
                zEl.style.display = 'flex';
                zEl.style.flexDirection = 'column';
                zEl.style.alignItems = 'center';
                zEl.style.justifyContent = 'center';
                zEl.style.background = '#0f172a';
                zEl.innerHTML = `
                    <div style="font-weight: 700; font-size: 13px; color: #38bdf8;">${escapeHtml(sec.name || ('Section ' + (idx + 1)))}</div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">No media assigned</div>
                `;
            }

            screen.appendChild(zEl);
        });
    }

    window.addEventListener('resize', function () {
        const backdrop = document.getElementById('preview-modal-backdrop');
        if (backdrop && backdrop.classList.contains('show')) {
            fitSimulationScreen();
        }
    });

    function closePreviewModal() {
        const screen = document.getElementById('simulation-screen');
        if (screen) {
            screen.querySelectorAll('video').forEach(v => {
                try { v.pause(); v.src = ''; } catch(e) {}
            });
            screen.innerHTML = '';
        }
        const backdrop = document.getElementById('preview-modal-backdrop');
        if (backdrop) backdrop.classList.remove('show');
    }

    function previewLayoutFullscreen() {
        saveAndPreview();
    }

    // Section Warning Toast (Amber/Orange)
    function showSectionWarningToast(msg) {
        let toast = document.getElementById('zt-section-warning-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'zt-section-warning-toast';
            toast.className = 'zt-section-warning-toast';
            document.body.appendChild(toast);
        }
        toast.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>${msg}</span>
            <button type="button" onclick="this.parentElement.style.display='none'" style="background: none; border: none; font-size: 16px; color: #d97706; cursor: pointer; padding: 0 4px; margin-left: 6px;">✕</button>
        `;
        toast.style.display = 'flex';
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) translateY(0)';

        if (window._warningToastTimeout) clearTimeout(window._warningToastTimeout);
        window._warningToastTimeout = setTimeout(() => {
            if (toast) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(-50%) translateY(-10px)';
                setTimeout(() => { if (toast) toast.style.display = 'none'; }, 250);
            }
        }, 4000);
    }

    function layoutThumbFields(item) {
        const rec = RAW_MEDIA_DB.find(function (m) {
            return String(m.id) === String(item.media_id || item.id);
        });
        const type = item.type || (rec && rec.type) || 'video';
        const url = item.url || (rec && rec.url) || '';
        const name = item.name || (rec && rec.name) || '';
        let thumbUrl = item.thumb_url || (rec && rec.thumb_url) || '';
        let thumbReady = item.thumb_ready;
        if (thumbReady === undefined || thumbReady === null) {
            thumbReady = rec ? !!rec.thumb_ready : type !== 'video';
        }
        if (!thumbUrl && type !== 'video') thumbUrl = url;
        return {
            type: type,
            url: url,
            name: name,
            thumbUrl: thumbUrl,
            thumbReady: !!thumbReady && !!thumbUrl
        };
    }

    function layoutThumbHtml(plateClass, thumb) {
        const isVideo = thumb.type === 'video';
        const safeUrl = escapeHtml(thumb.url || '');
        const safeType = escapeHtml(thumb.type || 'video');
        const safeName = escapeHtml(thumb.name || '');
        const safeThumb = escapeHtml(thumb.thumbUrl || '');
        const useSrc = !!safeThumb && (!isVideo || thumb.thumbReady);
        let image = '';
        if (safeThumb) {
            image = useSrc
                ? `<img class="zt-layout-thumb-img" alt="" src="${safeThumb}" loading="lazy" decoding="async"${isVideo ? '' : ` onerror="this.onerror=null;this.src='/images/annapoorna-logo.png'"`}>`
                : `<img class="zt-layout-thumb-img" alt="" decoding="async" data-layout-thumb="${safeThumb}">`;
        }
        return `
            <div class="${plateClass} zt-media-thumb-plate" data-preview-url="${safeUrl}" data-preview-type="${safeType}" data-preview-name="${safeName}" data-preview-poster="${isVideo ? safeThumb : ''}" onclick="event.stopPropagation(); previewMediaFromEl(this)" title="Click to preview ${safeName}">
                <div class="zt-video-thumb-wrap">
                    ${image}
                    ${isVideo ? '<span class="zt-thumb-play-overlay">▶</span><span class="zt-badge-pill orange">HD</span>' : '<span class="zt-badge-pill green">4K</span>'}
                </div>
            </div>`;
    }

    let layoutThumbQueue = [];
    let layoutThumbActive = 0;
    let layoutThumbObserver = null;

    function armLayoutThumbs(root) {
        if (!root) return;
        root.querySelectorAll('img[data-layout-thumb]').forEach(function (image) {
            if (image.getAttribute('src') || image.dataset.thumbArmed === '1') return;
            image.dataset.thumbArmed = '1';
            if (!('IntersectionObserver' in window)) {
                layoutThumbQueue.push(image);
                pumpLayoutThumbs();
                return;
            }
            if (!layoutThumbObserver) {
                layoutThumbObserver = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (!entry.isIntersecting) return;
                        layoutThumbObserver.unobserve(entry.target);
                        layoutThumbQueue.push(entry.target);
                        pumpLayoutThumbs();
                    });
                }, { rootMargin: '180px' });
            }
            layoutThumbObserver.observe(image);
        });
    }

    function pumpLayoutThumbs() {
        while (layoutThumbActive < 2 && layoutThumbQueue.length) {
            const image = layoutThumbQueue.shift();
            if (!image || !image.isConnected || image.getAttribute('src')) continue;
            const src = image.getAttribute('data-layout-thumb');
            if (!src) continue;
            layoutThumbActive += 1;
            let settled = false;
            const finish = function () {
                if (settled) return;
                settled = true;
                layoutThumbActive = Math.max(0, layoutThumbActive - 1);
                pumpLayoutThumbs();
            };
            image.addEventListener('load', finish, { once: true });
            image.addEventListener('error', function () {
                image.remove();
                finish();
            }, { once: true });
            setTimeout(finish, 25000);
            image.src = src;
        }
    }

    function previewMediaFromEl(el) {
        if (!el) return;
        previewMediaModal(
            el.getAttribute('data-preview-url') || '',
            el.getAttribute('data-preview-type') || 'video',
            el.getAttribute('data-preview-name') || '',
            el.getAttribute('data-preview-poster') || ''
        );
    }

    function previewMediaModal(url, type, name, poster) {
        if (!url) return;
        const modal = document.getElementById('media-quick-preview-modal');
        const title = document.getElementById('quick-preview-title');
        const body = document.getElementById('quick-preview-body');
        if (!modal || !body) return;

        stopQuickPreview(body);
        title.textContent = name || 'Media Preview';

        if (type === 'video') {
            const video = document.createElement('video');
            video.controls = true;
            video.autoplay = true;
            video.playsInline = true;
            video.preload = 'auto';
            if (poster) video.poster = poster;
            video.src = url;
            body.appendChild(video);
            const showStill = function () {
                if (!poster || !video.isConnected || video.videoWidth > 0) return;
                if (body.querySelector('img')) return;
                const still = document.createElement('img');
                still.src = poster;
                still.alt = name || '';
                video.classList.add('is-audio-only');
                body.insertBefore(still, video);
            };
            video.addEventListener('loadeddata', showStill);
            video.addEventListener('error', function () {
                if (!poster || body.querySelector('img')) return;
                const still = document.createElement('img');
                still.src = poster;
                still.alt = name || '';
                video.replaceWith(still);
            });
            video.play().catch(function () {});
        } else {
            const img = document.createElement('img');
            img.src = url;
            img.alt = name || '';
            img.addEventListener('error', function () {
                img.onerror = null;
                img.src = '/images/annapoorna-logo.png';
            });
            body.appendChild(img);
        }

        modal.classList.add('show');
        modal.style.display = 'flex';
    }

    function stopQuickPreview(body) {
        const host = body || document.getElementById('quick-preview-body');
        if (!host) return;
        host.querySelectorAll('video').forEach(function (video) {
            try {
                video.pause();
                video.removeAttribute('src');
                video.load();
            } catch (err) {}
        });
        host.innerHTML = '';
    }

    function closeMediaQuickPreviewModal(e) {
        if (e && e.target && e.target.id !== 'media-quick-preview-modal' && !e.target.closest('button')) return;
        const modal = document.getElementById('media-quick-preview-modal');
        stopQuickPreview();
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
        }
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
</script>
@endpush
@endsection
