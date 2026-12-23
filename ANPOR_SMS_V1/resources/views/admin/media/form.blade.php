@extends('layouts.admin')

@section('title', $medium->exists ? 'Media Studio — ' . $medium->name : 'Upload & Create Media')

@push('head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Dancing+Script:wght@700&family=Great+Vibes&family=Inter:wght@400;500;600;700;800;900&family=Pacifico&family=Playfair+Display:ital,wght@0,600;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/cropper.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/media-studio.css') }}?v={{ file_exists(public_path('css/media-studio.css')) ? filemtime(public_path('css/media-studio.css')) : time() }}">
@endpush

@section('content')
@php
    $maxImageKb = \App\Support\SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
    $maxVideoKb = \App\Support\SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
    $maxUploadKb = max($maxImageKb, $maxVideoKb);
    $maxUploadMb = (int) max(1, ceil($maxUploadKb / 1024));
@endphp
<div class="media-studio-wrapper">
    <form id="media-studio-form" method="POST" enctype="multipart/form-data" action="{{ $medium->exists ? route('media.update', $medium) : route('media.store') }}">
        @csrf
        @if ($medium->exists) @method('PUT') @endif

        <!-- Hidden Studio Inputs -->
        <input type="hidden" id="input-trim-start" name="trim_start" value="{{ old('trim_start', $medium->trim_start ?? '') }}">
        <input type="hidden" id="input-trim-end" name="trim_end" value="{{ old('trim_end', $medium->trim_end ?? '') }}">
        <input type="hidden" id="input-studio-data" name="studio_data" value="{{ old('studio_data', json_encode($medium->studio_data ?? ['layers' => []])) }}">
        <input type="hidden" id="input-composite-image" name="composite_image_data" value="">

        <!-- Standalone Mode Back Button (Shown when no media loaded) -->
        <div style="margin-bottom: 14px; display: {{ $medium->exists ? 'none' : 'flex' }};">
            <a href="{{ route('media.index') }}" class="btn-studio-back" title="Back to Media Library">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                <span>← Back to Media Library</span>
            </a>
        </div>

        <!-- Top File Upload / Dropzone Card (native label connected to file input) -->
        <label id="studio-dropzone" for="media-file-input" class="studio-dropzone-card" style="{{ $medium->exists ? 'display: none;' : 'display: block; cursor: pointer;' }}">
            <div class="dropzone-icon-circle">☁️</div>
            <div class="dropzone-title">Upload Video or Image Media</div>
            <div class="dropzone-subtitle">Drag and drop file here, or click to choose from your computer</div>
            <div class="dropzone-badges">
                <span class="dropzone-badge">MP4</span>
                <span class="dropzone-badge">WEBM</span>
                <span class="dropzone-badge">MOV</span>
                <span class="dropzone-badge">JPEG</span>
                <span class="dropzone-badge">PNG</span>
                <span class="dropzone-badge">WEBP</span>
                <span class="dropzone-badge">MAX {{ $maxUploadMb }}MB</span>
            </div>
        </label>

        <input id="media-file-input" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mov,.gif,image/jpeg,image/png,image/webp,video/mp4,video/webm" style="position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; z-index: -1;">

        <!-- Minimal Sleek Studio Topbar (Removes bulky header & banner, lifts video up) -->
        <div class="studio-compact-topbar" style="{{ $medium->exists ? 'display: flex;' : 'display: none;' }}">
            <div class="studio-topbar-left">
                <a href="{{ route('media.index') }}" class="btn-studio-back" title="Back to Media Library (Discard changes)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    <span>← Back to Media</span>
                </a>
                <span class="studio-topbar-pill">🎬 STUDIO</span>
                <span id="file-banner-name" class="studio-topbar-filename">{{ $medium->exists ? $medium->name : 'No file chosen' }}</span>
                <span id="file-banner-size" style="display: none;">{{ $medium->exists ? $medium->formattedSize() : '' }}</span>
                <span id="file-banner-type" style="display: none;">{{ $medium->exists ? $medium->mime_type : '' }}</span>
                <button type="button" id="btn-change-file" class="btn-topbar-change" title="Choose another file">
                    ⇄ Change File
                </button>
            </div>

            <!-- Center Undo & Redo (Clideo Replica from Image 2) -->
            <div class="studio-history-group">
                <button type="button" id="btn-studio-undo" class="btn-history-tool" title="Undo Trim / Edit (Ctrl+Z)" disabled>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/></svg>
                    <span>Undo</span>
                </button>
                <button type="button" id="btn-studio-redo" class="btn-history-tool" title="Redo Trim / Edit (Ctrl+Y)" disabled>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3L21 13"/></svg>
                    <span>Redo</span>
                </button>
            </div>

            <div class="studio-topbar-right">
                <button type="submit" class="btn-studio-save">
                    <span>💾</span> Save
                </button>
                <a href="{{ route('media.index') }}" class="zt-studio-close-btn" style="text-decoration:none;" title="Back to Media Library">✕</a>
            </div>
        </div>

        <!-- Hidden dummy file banner for JS compatibility -->
        <div id="studio-file-banner" style="display: none !important;"></div>

        <!-- Inline Media Studio Workspace (Reveals immediately upon upload or when editing) -->
        <div id="media-studio-workspace" style="{{ $medium->exists ? 'display: block;' : 'display: none;' }}">
            <div id="studio-grid" class="studio-grid">

                <!-- Left Column: Interactive Stage & Trimmer -->
                <div class="studio-stage-card">
                    <!-- Stage Toolbar -->
                    <div class="stage-toolbar">
                        <div class="stage-title-wrap">
                            <span class="stage-badge-sparkle">✨ INTERACTIVE STAGE</span>
                            <span class="stage-hint">Click layer on stage to move & resize</span>
                        </div>
                        <div class="stage-tools-actions">
                            <select id="select-aspect-ratio" class="tool-select" title="Canvas Aspect Ratio">
                                <option value="16:9" selected>16:9 Landscape</option>
                                <option value="9:16">9:16 Portrait (Reel)</option>
                                <option value="4:3">4:3 Standard</option>
                                <option value="1:1">1:1 Square</option>
                            </select>
                            <button type="button" id="btn-toggle-fit" class="tool-btn" title="Toggle Contain / Cover">⛶ Contain</button>
                            <button type="button" id="btn-toggle-theater" class="tool-btn" title="Toggle Theater Mode">🎦 Theater</button>
                            <button type="button" id="btn-toggle-fullscreen" class="tool-btn" title="Fullscreen Preview">⛶</button>
                        </div>
                    </div>

                    <!-- Stage Viewport Container -->
                    <div class="stage-viewport-outer">
                        <div id="stage-viewport-inner" class="stage-viewport-inner">
                            <video id="stage-video-element" class="stage-media-element" playsinline muted preload="auto" style="display: none;"></video>
                            <img id="stage-image-element" class="stage-media-element" alt="Media Preview" style="display: none;">
                            <div id="stage-overlays-container" class="stage-overlays-container"></div>
                        </div>
                    </div>

                    <!-- Video Playback Controls Bar -->
                    <div class="stage-playback-bar">
                        <div class="playback-left-controls">
                            <button type="button" id="btn-play-clip" class="btn-play-clip">
                                <span>▶</span> Play Trimmed Clip
                            </button>
                            <button type="button" id="btn-mute-toggle" class="btn-mute-toggle" title="Mute / Unmute">🔊</button>
                            <!-- Time Readout Counter (Accurate Trimmed Elapsed / Trimmed Duration) -->
                            <div class="playback-time-badge">
                                <span id="time-main-counter" class="time-main-counter">00:00 / 00:00</span>
                                <span id="time-secondary-tag" class="time-secondary-tag">(clip: 00:00 | total: 00:00)</span>
                            </div>
                        </div>
                        <div class="playback-right-controls">
                            <label class="studio-toggle-label">
                                <span class="studio-toggle-switch">
                                    <input type="checkbox" id="loop-trimmed-check" checked>
                                    <span class="studio-toggle-slider"></span>
                                </span>
                                <span>Loop Trimmed Region</span>
                            </label>
                        </div>
                    </div>

                    <!-- Video Trimming & Clip Duration Timeline -->
                    <div id="studio-trimmer-section" class="studio-trimmer-section" style="display: none;">
                        <div class="trimmer-header">
                            <div class="trimmer-title">
                                <span style="color: #f59e0b;">✂️</span>
                                <span>TIMELINE TRACK</span>
                                <span id="bottom-trim-range-badge" class="trim-clideo-badge">00:00.0 – 00:10.0</span>
                            </div>
                            <div class="trimmer-quick-buttons">
                                <button type="button" id="btn-mark-in" class="btn-trim-action">⊙ Mark In (Current)</button>
                                <button type="button" id="btn-mark-out" class="btn-trim-action">⊙ Mark Out (Current)</button>
                                <button type="button" id="btn-reset-clip" class="btn-trim-action reset">↺ Reset Full Clip</button>
                            </div>
                        </div>

                        <!-- Timeline Track -->
                        <div id="timeline-track" class="timeline-track-container" title="Drag handles to trim start/end or click to seek">
                            <div class="timeline-filmstrip-ticks"></div>
                            <div id="timeline-dimmed-left" class="timeline-dimmed-left"></div>
                            <div id="timeline-active-range" class="timeline-active-range" title="Drag to shift entire trimmed clip">
                                <div class="card-clip-grip">⋮⋮⋮</div>
                            </div>
                            <div id="timeline-dimmed-right" class="timeline-dimmed-right"></div>
                            <div id="timeline-handle-left" class="timeline-handle timeline-handle-left" title="Drag to adjust Mark In">
                                <span class="handle-bracket-char">⟨</span>
                                <div id="bottom-badge-left" class="handle-floating-badge">00:00.0</div>
                            </div>
                            <div id="timeline-handle-right" class="timeline-handle timeline-handle-right" title="Drag to adjust Mark Out">
                                <span class="handle-bracket-char">⟩</span>
                                <div id="bottom-badge-right" class="handle-floating-badge">00:10.0</div>
                            </div>
                            <div id="timeline-playhead" class="timeline-playhead-needle">
                                <div class="playhead-cap"></div>
                            </div>
                        </div>
                    </div>

                    
                </div>

                <!-- Right Column: Tabs Panel -->
                <div class="studio-controls-card">

                    <!-- Tab 0: Trimming Suite (Trimming, Transform, Animations, Adjust) -->
                    <div id="tab-trimming" class="studio-tab-content active">
<!-- Image Tools: Crop, Rotate, Flip, Zoom (Only for Images) -->
                    <div id="imageTransformPanel" class="image-transform-panel" style="display: none;">
                        <div class="transform-panel-header">
                            <div class="transform-panel-title">
                                <span class="transform-icon">🎛️</span>
                                <div>
                                    <h4>Image Editing Suite</h4>
                                    <small>Crop, Rotate, Flip & Zoom controls for uploaded image</small>
                                </div>
                            </div>
                            <div class="transform-panel-badges">
                                <span class="badge-dim" id="imgDimensionsBadge">Auto</span>
                                <button type="button" class="btn-reset-original" id="btnResetAllImageAdjust" title="Reset all transformations to original">
                                    ↺ Reset Original
                                </button>
                            </div>
                        </div>

                        <div class="transform-grid-3">
                            <!-- 1. Rotate & Flip Controls -->
                            <div class="transform-col">
                                <label class="transform-label">🔄 Rotate & Flip</label>
                                <div class="transform-btn-row">
                                    <button type="button" class="btn-transform-action" id="btnRotateLeft90" title="Rotate 90° Counter-Clockwise">↺ -90°</button>
                                    <button type="button" class="btn-transform-action" id="btnRotateRight90" title="Rotate 90° Clockwise">↻ +90°</button>
                                </div>
                                <div class="transform-btn-row">
                                    <button type="button" class="btn-transform-action" id="btnFlipH" title="Flip Horizontal">↔ Flip H</button>
                                    <button type="button" class="btn-transform-action" id="btnFlipV" title="Flip Vertical">↕ Flip V</button>
                                </div>
                                <div class="transform-slider-row">
                                    <div class="slider-label-row">
                                        <span>Fine Rotation</span>
                                        <span id="rotateAngleVal" class="slider-val">0°</span>
                                    </div>
                                    <input type="range" class="studio-slider" id="imagePropRotation" min="-180" max="180" value="0">
                                </div>
                            </div>

                            <!-- 2. Zoom In / Zoom Out Controls -->
                            <div class="transform-col">
                                <label class="transform-label">🔍 Zoom Controls</label>
                                <div class="transform-btn-row" style="align-items: center; gap: 8px;">
                                    <button type="button" class="btn-transform-action icon-only" id="btnZoomOut" title="Zoom Out (-10%)">−</button>
                                    <input type="range" class="studio-slider flex-grow" id="imagePropZoom" min="50" max="300" value="100">
                                    <button type="button" class="btn-transform-action icon-only" id="btnZoomIn" title="Zoom In (+10%)">+</button>
                                </div>
                                <div class="slider-label-row mt-2">
                                    <span>Current Scale: <strong id="zoomLevelVal" class="slider-val">100%</strong></span>
                                    <button type="button" class="btn-mini-reset" id="btnResetZoom">Reset 100%</button>
                                </div>
                            </div>

                            <!-- 3. Interactive Normal Crop Tool -->
                            <div class="transform-col">
                                <div class="slider-label-row mb-1">
                                    <label class="transform-label" style="margin: 0;">✂️ Interactive Crop</label>
                                    <span class="badge-status" id="cropStatusBadge">Full Original</span>
                                </div>
                                <button type="button" class="btn-open-cropper" id="btnOpenCropper">
                                    <span>✂️</span> Crop Image
                                </button>
                                <button type="button" class="btn-reset-crop" id="btnResetCrop" style="display: none;">
                                    ↺ Revert to Full Image
                                </button>
                                <div class="transform-hint">
                                    Freeform draggable crop box or standard aspect ratios (1:1, 4:3, 16:9, 9:16). Drag handles to select any area.
                                </div>
                            </div>
                        </div>
                    </div>
<div class="video-trim-suite">
                        <!-- Clip trim lives on the timeline under the video. -->
                        <div id="tab-trim-controls-card" class="trim-controls-master-card" hidden>
                            <div class="trim-card-header">
                                <span class="trim-card-label">✂️ Video Clip Trimming</span>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <a href="{{ route('media.index') }}" class="btn-trim-back-secondary" title="Back to Media Library">← Back to Media</a>
                                    <button type="button" id="tab-btn-reset-trim" class="btn-mini-reset" title="Reset clip to full video">↺ Reset Full Clip</button>
                                </div>
                            </div>

                            <!-- Interactive Draggable Trimmer Dock (Drag yellow brackets [ and ] to trim freely!) -->
                            <div class="card-timeline-dock">
                                <div class="dock-header-row">
                                    <span class="dock-label">🖐️ Drag handles to cut clip freely:</span>
                                    <span id="card-dock-span" class="dock-duration-badge">00:00.0 – 00:10.0</span>
                                </div>
                                <div id="card-timeline-track" class="card-timeline-track" title="Drag handles to trim start/end or click track to seek">
                                    <div class="timeline-filmstrip-bg">
                                        <div class="filmstrip-frame"></div>
                                        <div class="filmstrip-frame"></div>
                                        <div class="filmstrip-frame"></div>
                                        <div class="filmstrip-frame"></div>
                                        <div class="filmstrip-frame"></div>
                                    </div>
                                    <div id="card-dim-left" class="card-dim-left"></div>
                                    <div id="card-active-clip" class="card-active-clip" title="Drag to shift entire trimmed clip">
                                        <div class="card-clip-grip">⋮⋮⋮</div>
                                    </div>
                                    <div id="card-dim-right" class="card-dim-right"></div>
                                    
                                    <div id="card-handle-left" class="card-trim-bracket card-handle-left" title="Drag to adjust Start (Mark In)">
                                        <span class="bracket-icon">⟨</span>
                                        <div id="card-badge-left" class="bracket-tooltip">00:00.0</div>
                                    </div>

                                    <div id="card-handle-right" class="card-trim-bracket card-handle-right" title="Drag to adjust End (Mark Out)">
                                        <span class="bracket-icon">⟩</span>
                                        <div id="card-badge-right" class="bracket-tooltip">00:10.0</div>
                                    </div>

                                    <div id="card-timeline-playhead" class="card-timeline-playhead">
                                        <div class="playhead-pill"></div>
                                    </div>
                                </div>

                                <div id="card-ruler-ticks" class="card-ruler-ticks">
                                    <span>00:00</span>
                                    <span id="card-ruler-mid">00:05</span>
                                    <span id="card-ruler-end">00:10</span>
                                </div>
                            </div>

                            <div class="trim-inputs-grid">
                                <!-- Mark In (Start Point) -->
                                <div class="trim-input-group">
                                    <div class="trim-input-label-row">
                                        <label>Start (Mark In):</label>
                                        <button type="button" id="tab-btn-set-start-curr" class="btn-nudge-pill" title="Set start to current playhead">⊙ Current</button>
                                    </div>
                                    <div class="trim-time-box">
                                        <button type="button" class="btn-nudge" id="nudge-start-minus-1" title="-1.0 second">−1s</button>
                                        <button type="button" class="btn-nudge" id="nudge-start-minus-01" title="-0.1 second">−.1s</button>
                                        <div class="trim-scrub-input-wrap" title="Drag horizontally or type to adjust Start time">
                                            <input type="text" id="tab-input-start-time" class="trim-time-val-input" value="00:00.0" title="Start Time (Drag left/right or type)">
                                            <span class="scrub-hint-icon">↔</span>
                                        </div>
                                        <button type="button" class="btn-nudge" id="nudge-start-plus-01" title="+0.1 second">+.1s</button>
                                        <button type="button" class="btn-nudge" id="nudge-start-plus-1" title="+1.0 second">+1s</button>
                                    </div>
                                </div>

                                <!-- Mark Out (End Point) -->
                                <div class="trim-input-group">
                                    <div class="trim-input-label-row">
                                        <label>End (Mark Out):</label>
                                        <button type="button" id="tab-btn-set-end-curr" class="btn-nudge-pill" title="Set end to current playhead">⊙ Current</button>
                                    </div>
                                    <div class="trim-time-box">
                                        <button type="button" class="btn-nudge" id="nudge-end-minus-1" title="-1.0 second">−1s</button>
                                        <button type="button" class="btn-nudge" id="nudge-end-minus-01" title="-0.1 second">−.1s</button>
                                        <div class="trim-scrub-input-wrap" title="Drag horizontally or type to adjust End time">
                                            <input type="text" id="tab-input-end-time" class="trim-time-val-input" value="00:10.0" title="End Time (Drag left/right or type)">
                                            <span class="scrub-hint-icon">↔</span>
                                        </div>
                                        <button type="button" class="btn-nudge" id="nudge-end-plus-01" title="+0.1 second">+.1s</button>
                                        <button type="button" class="btn-nudge" id="nudge-end-plus-1" title="+1.0 second">+1s</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Quick Trim Presets & Duration Summary -->
                            <div class="trim-presets-and-summary">
                                <div class="trim-summary-pill">
                                    <span>Duration:</span>
                                    <strong id="tab-readout-duration" style="color: #38bdf8; font-family: monospace;">00:00</strong>
                                    <span id="tab-readout-original" style="color: #64748b; font-size: 11px;">(Total: 00:00)</span>
                                </div>
                                <div class="trim-quick-presets">
                                    <button type="button" class="btn-trim-preset" data-preset="5">First 5s</button>
                                    <button type="button" class="btn-trim-preset" data-preset="10">First 10s</button>
                                    <button type="button" class="btn-trim-preset" data-preset="15">First 15s</button>
                                    <button type="button" class="btn-trim-preset" data-preset="all">Full</button>
                                </div>
                            </div>

                            <div class="trim-play-action-row">
                                <button type="button" id="tab-btn-play-trim" class="btn-tab-play-clip">
                                    <span>▶</span> Play Trimmed Clip
                                </button>
                                <a href="{{ route('media.index') }}" class="btn-trim-discard" title="Back to Media Library (Discard changes)">
                                    Discard Changes & Exit
                                </a>
                                <label class="studio-toggle-label" style="font-size: 11px;">
                                    <input type="checkbox" id="tab-loop-check" checked>
                                    <span>Loop trimmed region</span>
                                </label>
                            </div>
                        </div>

                        <!-- Trimming Subtabs (Transform | Animations | Adjust) -->
                        <div class="trimming-subnav-bar">
                            <button type="button" class="trim-subtab-btn active" data-subtab="transform">Transform</button>
                            <button type="button" class="trim-subtab-btn" data-subtab="animations">Animations</button>
                            <button type="button" class="trim-subtab-btn" data-subtab="adjust">Adjust</button>
                        </div>

                        <!-- Subpane 1: Transform (Image 4 Replica) -->
                        <div id="trim-subpane-transform" class="trim-subpane active">
                            <div class="transform-modes-3">
                                <button type="button" id="btn-mode-fill" class="transform-mode-card" title="Fill Screen (Cover)">
                                    <div class="tmode-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="18" height="18" rx="2"/></svg>
                                    </div>
                                    <span>Fill</span>
                                </button>
                                <button type="button" id="btn-mode-fit" class="transform-mode-card active" title="Fit Inside Screen (Contain)">
                                    <div class="tmode-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><rect x="7" y="8" width="10" height="8" rx="1" fill="currentColor"/></svg>
                                    </div>
                                    <span>Fit</span>
                                </button>
                                <button type="button" id="btn-mode-crop" class="transform-mode-card" title="Interactive Crop Video or Image">
                                    <div class="tmode-icon">
                                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2v14a2 2 0 0 0 2 2h14"/><path d="M18 22V8a2 2 0 0 0-2-2H2"/></svg>
                                    </div>
                                    <span>Crop</span>
                                </button>
                            </div>

                            <!-- Active Crop Banner in Transform tab -->
                            <div id="active-crop-banner" class="active-crop-banner" style="display: none;">
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <span style="font-size: 14px;">✂️</span>
                                    <span id="active-crop-info-text" style="font-size: 12px; font-weight: 700; color: #38bdf8;">Crop Applied</span>
                                </div>
                                <button type="button" id="btn-revert-crop-transform" class="btn-mini-revert">Revert Full Media</button>
                            </div>

                            <div class="trim-tool-group-card">
                                <div class="trim-tool-title">Flip & Rotate</div>
                                <div class="flip-rotate-action-row">
                                    <button type="button" id="btn-quick-flip-h" class="btn-trim-tool" title="Flip Horizontal">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="8 4 4 8 8 12"/><polyline points="16 4 20 8 16 12"/><line x1="4" y1="8" x2="20" y2="8"/><line x1="12" y1="2" x2="12" y2="22" stroke-dasharray="2 2"/></svg>
                                    </button>
                                    <button type="button" id="btn-quick-flip-v" class="btn-trim-tool" title="Flip Vertical">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="4 8 8 4 12 8"/><polyline points="4 16 8 20 12 16"/><line x1="8" y1="4" x2="8" y2="20"/><line x1="2" y1="12" x2="22" y2="12" stroke-dasharray="2 2"/></svg>
                                    </button>
                                    <button type="button" id="btn-quick-rot-90" class="btn-trim-tool" title="Rotate 90° Clockwise">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6"/><path d="M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                                    </button>
                                    <div class="angle-stepper-box">
                                        <button type="button" id="btn-quick-angle-minus" class="stepper-btn">−</button>
                                        <span id="trim-angle-val" class="stepper-val">0°</span>
                                        <button type="button" id="btn-quick-angle-plus" class="stepper-btn">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Subpane 2: Animations -->
                        <div id="trim-subpane-animations" class="trim-subpane" style="display: none;">
                            <div class="animations-preset-grid">
                                <button type="button" class="btn-anim-item active" data-anim="none">None</button>
                                <button type="button" class="btn-anim-item" data-anim="fade-in">Fade In</button>
                                <button type="button" class="btn-anim-item" data-anim="fade-out">Fade Out</button>
                                <button type="button" class="btn-anim-item" data-anim="slide-left">Slide Left</button>
                                <button type="button" class="btn-anim-item" data-anim="slide-right">Slide Right</button>
                                <button type="button" class="btn-anim-item" data-anim="zoom-in">Zoom In</button>
                                <button type="button" class="btn-anim-item" data-anim="zoom-out">Zoom Out</button>
                                <button type="button" class="btn-anim-item" data-anim="bounce">Bounce</button>
                            </div>
                            <div class="studio-field-group" style="margin-top: 14px;">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 4px;">
                                    <label style="margin: 0;">Animation Duration</label>
                                    <span id="anim-duration-readout" style="color: #38bdf8; font-weight: 700; font-family: monospace;">1.0s</span>
                                </div>
                                <input type="range" id="anim-duration-slider" class="studio-slider" min="0.3" max="3" step="0.1" value="1.0">
                            </div>
                        </div>

                        <!-- Subpane 3: Adjust (Image 4 Adjust Replica) -->
                        <div id="trim-subpane-adjust" class="trim-subpane" style="display: none;">
                            <div class="adjust-sliders-list">
                                <div class="adjust-control-item">
                                    <div class="slider-label-row">
                                        <span>Brightness</span>
                                        <span id="val-brightness" class="slider-val">100%</span>
                                    </div>
                                    <input type="range" id="slider-brightness" class="studio-slider" min="0" max="200" value="100">
                                </div>
                                <div class="adjust-control-item">
                                    <div class="slider-label-row">
                                        <span>Contrast</span>
                                        <span id="val-contrast" class="slider-val">100%</span>
                                    </div>
                                    <input type="range" id="slider-contrast" class="studio-slider" min="0" max="200" value="100">
                                </div>
                                <div class="adjust-control-item">
                                    <div class="slider-label-row">
                                        <span>Saturation</span>
                                        <span id="val-saturation" class="slider-val">100%</span>
                                    </div>
                                    <input type="range" id="slider-saturation" class="studio-slider" min="0" max="200" value="100">
                                </div>
                                <div class="adjust-control-item">
                                    <div class="slider-label-row">
                                        <span>Blur</span>
                                        <span id="val-blur" class="slider-val">0px</span>
                                    </div>
                                    <input type="range" id="slider-blur" class="studio-slider" min="0" max="20" value="0">
                                </div>
                                <div class="adjust-control-item">
                                    <div class="slider-label-row">
                                        <span>Opacity</span>
                                        <span id="val-opacity" class="slider-val">100%</span>
                                    </div>
                                    <input type="range" id="slider-opacity" class="studio-slider" min="10" max="100" value="100">
                                </div>
                                <button type="button" id="btn-reset-filters" class="btn-reset-adjust-all">
                                    ↺ Reset All Adjustments
                                </button>
                            </div>
                        </div>
                    </div>
                    </div>

                    <!-- Tab 1: Layers Stack -->
                    <div id="tab-layers" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>Layers Stack & Ordering</h3>
                            <span id="layers-count-badge" class="tab-badge">0 Layers</span>
                        </div>
                        <div id="layers-stack-list" class="layers-stack-list"></div>
                        <div class="studio-callout">
                            💡 Layers at the top of this list appear on top of layers below them on the media canvas. Use the <strong>↑</strong> and <strong>↓</strong> buttons to sort their stacking order.
                        </div>
                    </div>

                    <!-- Tab 2: Text Overlay (With 15 Presets matching Image 2 & 3) -->
                    <div id="tab-text" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>Text Styles & Overlays</h3>
                            <button type="button" id="btn-add-text-layer" class="btn small">+ Add Text</button>
                        </div>

                        <!-- 15 Presets Grid (Exact Image 2 & 3 Replica) -->
                        <div class="text-presets-wrap">
                            <div class="text-presets-subhead">CHOOSE TEXT STYLE</div>
                            <div class="text-presets-grid-3">
                                <!-- Row 1 -->
                                <button type="button" class="text-style-card card-title" data-preset="title" title="Title text">
                                    <span>Title text</span>
                                </button>
                                <button type="button" class="text-style-card card-regular" data-preset="regular" title="Regular text">
                                    <span>Regular text</span>
                                </button>
                                <button type="button" class="text-style-card card-handwrite" data-preset="handwrite" title="Hand Write">
                                    <span>Hand Write</span>
                                </button>

                                <!-- Row 2 -->
                                <button type="button" class="text-style-card card-italic" data-preset="italic" title="Italic Text">
                                    <span>Italic Text</span>
                                </button>
                                <button type="button" class="text-style-card card-underline" data-preset="underline" title="Underline">
                                    <span>Underline</span>
                                </button>
                                <button type="button" class="text-style-card card-uppercase" data-preset="uppercase" title="UPPERCASE">
                                    <span>UPPERCASE</span>
                                </button>

                                <!-- Row 3 -->
                                <button type="button" class="text-style-card card-rounded" data-preset="rounded" title="Rounded Pill">
                                    <span class="pill-chip">Rounded</span>
                                </button>
                                <button type="button" class="text-style-card card-black" data-preset="black" title="BLACK">
                                    <span class="black-chip">BLACK</span>
                                </button>
                                <button type="button" class="text-style-card card-white" data-preset="white" title="WHITE">
                                    <span class="white-chip">WHITE</span>
                                </button>

                                <!-- Row 4 -->
                                <button type="button" class="text-style-card card-classic" data-preset="classic" title="Classic Serif">
                                    <span>Classic</span>
                                </button>
                                <button type="button" class="text-style-card card-meme" data-preset="meme" title="MEME TEXT">
                                    <span>MEME TEXT</span>
                                </button>
                                <button type="button" class="text-style-card card-spacing" data-preset="spacing" title="Letter Spacing">
                                    <span>S p a c i n g</span>
                                </button>

                                <!-- Row 5 (Image 3) -->
                                <button type="button" class="text-style-card card-manuscript" data-preset="manuscript" title="Manuscript Calligraphy">
                                    <span>Manuscript</span>
                                </button>
                                <button type="button" class="text-style-card card-strict" data-preset="strict" title="STRICT Bold Condensed">
                                    <span>STRICT</span>
                                </button>
                                <button type="button" class="text-style-card card-cheerful" data-preset="cheerful" title="Cheerful Playful">
                                    <span>Cheerful</span>
                                </button>
                            </div>
                        </div>

                        <!-- Custom Text Controls (Kept intact below presets) -->
                        <div class="studio-field-group" style="margin-top: 16px;">
                            <label for="text-input-val">Text Content</label>
                            <input type="text" id="text-input-val" class="studio-input" placeholder="e.g. SPECIAL OFFER or ANPOR SCREEN">
                        </div>
                        <div class="studio-row-2">
                            <div class="studio-field-group">
                                <label for="text-input-size">Font Size (px)</label>
                                <input type="number" id="text-input-size" class="studio-input" value="24" min="12" max="72">
                            </div>
                            <div class="studio-field-group">
                                <label for="text-input-color">Text Color</label>
                                <input type="color" id="text-input-color" class="studio-input" value="#ffffff" style="height:38px;padding:2px 4px;">
                            </div>
                        </div>
                        <div class="studio-field-group">
                            <label for="text-input-bg">Background Pill Style</label>
                            <select id="text-input-bg" class="studio-select">
                                <option value="rgba(15, 23, 42, 0.85)">Dark Slate Pill</option>
                                <option value="rgba(0, 0, 0, 0.75)">Black Glass</option>
                                <option value="rgba(37, 99, 235, 0.9)">Accent Blue</option>
                                <option value="rgba(198, 165, 76, 0.9)">Annapoorna Gold</option>
                                <option value="transparent">None (Transparent)</option>
                            </select>
                        </div>
                        <div class="studio-field-group">
                            <label>Quick Alignment Presets</label>
                            <div class="position-grid">
                                <button type="button" class="btn-pos-preset" data-pos="top-center">Top Center</button>
                                <button type="button" class="btn-pos-preset" data-pos="center">Center</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-center">Bottom Center</button>
                            </div>
                        </div>
                        <button type="button" id="btn-remove-text-layer" class="btn-remove-layer-tab" style="display: none;">
                            ✕ Remove This Text Layer
                        </button>
                    </div>

                    <!-- Tab 3: Logo Overlay -->
                    <div id="tab-logo" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>Logo Overlay</h3>
                            <div style="display: flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end;">
                                <button type="button" id="btn-add-veg-logo" class="btn small outline" title="Add vegetarian mark">+ Veg Logo</button>
                                <button type="button" id="btn-add-default-logo" class="btn small outline" title="Add default Annapoorna logo">+ Default Logo</button>
                                <button type="button" id="btn-add-logo-layer" class="btn small">+ Upload Logo</button>
                            </div>
                        </div>

                        <!-- Active Logo Switcher Bar if multiple logos -->
                        <div id="logo-active-indicator" class="studio-field-group" style="margin-bottom: 12px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                                <label style="margin:0;font-size:11px;color:#64748b;text-transform:uppercase;">Active Logo</label>
                                <span id="logo-active-title" style="font-size:12px;font-weight:700;color:#059669;">None Selected</span>
                            </div>
                            <div id="logo-pills-list" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
                        </div>

                        <div class="studio-field-group">
                            <label>Logo Asset</label>
                            <input type="file" id="logo-file-input" accept="image/*" class="studio-input">
                            <small style="color:#64748b;margin-top:4px;display:block;">Upload PNG/SVG to add as a new logo overlay.</small>
                        </div>
                        <div class="studio-field-group">
                            <label for="logo-scale-slider">Logo Scale (%)</label>
                            <div class="studio-slider-wrap">
                                <input type="range" id="logo-scale-slider" class="studio-slider" min="20" max="200" value="100">
                            </div>
                        </div>
                        <div class="studio-field-group">
                            <div class="slider-label-row">
                                <label for="logo-opacity-slider" style="margin: 0;">Opacity</label>
                                <span id="logo-opacity-val" class="slider-val">100%</span>
                            </div>
                            <div class="studio-slider-wrap">
                                <input type="range" id="logo-opacity-slider" class="studio-slider" min="0" max="100" value="100">
                            </div>
                        </div>
                        <div class="studio-field-group">
                            <label>Corner Placement</label>
                            <div class="position-grid">
                                <button type="button" class="btn-pos-preset" data-pos="top-left">Top Left</button>
                                <button type="button" class="btn-pos-preset" data-pos="top-right">Top Right</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-left">Bottom Left</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-right">Bottom Right</button>
                            </div>
                        </div>
                        <button type="button" id="btn-remove-logo-layer" class="btn-remove-layer-tab" style="display: none;">
                            ✕ Remove Selected Logo
                        </button>
                    </div>

                    <!-- Tab 4: Images Overlay -->
                    <div id="tab-images" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>Images & Stickers</h3>
                            <button type="button" id="btn-add-image-layer" class="btn small">+ Upload Image</button>
                        </div>
                        <input type="file" id="image-overlay-input" accept="image/*" style="display:none;">
                        <p style="color:#64748b;font-size:13px;line-height:1.5;">Add promotional badges, vegetarian tags, hygiene certification logos, discount stickers, or watermarks directly onto your screen media.</p>
                        <div class="studio-field-group" style="margin-top:14px;">
                            <label>Default Presets</label>
                            <div class="position-grid">
                                <button type="button" class="btn-pos-preset" data-pos="top-right">Top Right</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-left">Bottom Left</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-right">Bottom Right</button>
                            </div>
                        </div>
                        <button type="button" id="btn-remove-image-layer" class="btn-remove-layer-tab" style="display: none;">
                            ✕ Remove This Image Overlay
                        </button>
                    </div>

                    <!-- Tab 5: Calories (Nutrition Counter Badge) -->
                    <div id="tab-calories" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>🔥 Calories Nutrition Card</h3>
                            <button type="button" id="btn-add-calorie-layer" class="btn small">+ Add Badge</button>
                        </div>
                        <div class="studio-row-2">
                            <div class="studio-field-group">
                                <label for="calorie-input-val">Calories (kcal)</label>
                                <input type="number" id="calorie-input-val" class="studio-input" value="450" placeholder="450">
                            </div>
                            <div class="studio-field-group">
                                <label for="calorie-input-sub">Serving Unit</label>
                                <input type="text" id="calorie-input-sub" class="studio-input" value="Per Serving" placeholder="Per Serving">
                            </div>
                        </div>
                        <div class="studio-row-3">
                            <div class="studio-field-group">
                                <label for="calorie-input-protein">Protein</label>
                                <input type="text" id="calorie-input-protein" class="studio-input" value="24g" placeholder="24g">
                            </div>
                            <div class="studio-field-group">
                                <label for="calorie-input-carbs">Carbs</label>
                                <input type="text" id="calorie-input-carbs" class="studio-input" value="45g" placeholder="45g">
                            </div>
                            <div class="studio-field-group">
                                <label for="calorie-input-fat">Fat</label>
                                <input type="text" id="calorie-input-fat" class="studio-input" value="12g" placeholder="12g">
                            </div>
                        </div>
                        <div class="studio-field-group">
                            <div class="slider-label-row">
                                <label for="calorie-scale-slider" style="margin: 0;">Modify Size</label>
                                <span id="calorie-scale-val" class="slider-val">100%</span>
                            </div>
                            <input type="range" id="calorie-scale-slider" class="studio-slider" min="40" max="180" value="100">
                        </div>
                        <div class="studio-field-group">
                            <label class="studio-toggle-label">
                                <input type="checkbox" id="calorie-input-flame" checked>
                                <span>Show Animated Flame Icon (🔥)</span>
                            </label>
                        </div>
                        <div class="studio-field-group">
                            <label>Card Position</label>
                            <div class="position-grid">
                                <button type="button" class="btn-pos-preset" data-pos="bottom-right">Bottom Right</button>
                                <button type="button" class="btn-pos-preset" data-pos="bottom-left">Bottom Left</button>
                                <button type="button" class="btn-pos-preset" data-pos="top-right">Top Right</button>
                            </div>
                        </div>
                        <button type="button" id="btn-remove-calorie-layer" class="btn-remove-layer-tab" style="display: none;">
                            ✕ Remove Calories Card
                        </button>
                    </div>

                    <!-- Tab 6: Details & Metadata -->
                    <div id="tab-details" class="studio-tab-content">
                        <div class="tab-section-header">
                            <h3>Media Details & Categorization</h3>
                        </div>
                        <div class="studio-field-group">
                            <label for="name">Title / Headline</label>
                            <input id="name" name="name" class="studio-input" value="{{ old('name', $medium->name) }}" required placeholder="e.g. sample showcase video">
                        </div>
                        <div class="studio-field-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="studio-select">
                                <option value="Food & Nutrition" @selected(old('category', $medium->category ?? '') === 'Food & Nutrition')>🥗 Food & Nutrition (Enables Calorie Counter)</option>
                                <option value="Promotions & Offers" @selected(old('category', $medium->category ?? '') === 'Promotions & Offers')>🏷️ Promotions & Offers</option>
                                <option value="Menu Highlights" @selected(old('category', $medium->category ?? '') === 'Menu Highlights')>🍽️ Menu Highlights</option>
                                <option value="Announcements" @selected(old('category', $medium->category ?? '') === 'Announcements')>📢 Announcements</option>
                                <option value="General" @selected(old('category', $medium->category ?? 'General') === 'General')>📁 General</option>
                            </select>
                        </div>
                        <div class="studio-field-group">
                            <label for="status">Initial Status</label>
                            <select id="status" name="status" class="studio-select">
                                <option value="active" @selected(old('status', $medium->status ?: 'active') === 'active')>Active (Ready to Display)</option>
                                <option value="inactive" @selected(old('status', $medium->status) === 'inactive')>Inactive (Draft)</option>
                            </select>
                        </div>
                        <div class="studio-field-group">
                            <label for="tags">Tags</label>
                            <input id="tags" name="tags" class="studio-input" value="{{ old('tags', $medium->tags ?? '') }}" placeholder="e.g. food, promo, video, 2026">
                        </div>
                        <div class="studio-field-group">
                            <label for="description">Description / Notes</label>
                            <textarea id="description" name="description" class="studio-textarea" rows="3" placeholder="Brief description of the media asset...">{{ old('description', $medium->description ?? '') }}</textarea>
                        </div>
                    </div>

                </div>

                <!-- Column 3: Vertical Nav Rail (At Far Right End) -->
                <div class="studio-vertical-nav">
                    <button type="button" class="studio-tab-btn studio-vnav-btn active" data-tab="trimming" title="Trimming & Video Settings">
                        <span class="vnav-icon">✂️</span>
                        <span class="vnav-label">Trim</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="layers" title="Layers Stack">
                        <span class="vnav-icon">📑</span>
                        <span class="vnav-label">Layers</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="text" title="Text Styles & Overlays">
                        <span class="vnav-icon">🔤</span>
                        <span class="vnav-label">Text</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="logo" title="Logo Branding">
                        <span class="vnav-icon">🏷️</span>
                        <span class="vnav-label">Logo</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="images" title="Images & Stickers">
                        <span class="vnav-icon">🖼️</span>
                        <span class="vnav-label">Images</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="calories" title="Calorie Card">
                        <span class="vnav-icon">🔥</span>
                        <span class="vnav-label">Calories</span>
                    </button>
                    <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="details" title="Details & Metadata">
                        <span class="vnav-icon">⚙️</span>
                        <span class="vnav-label">Details</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Upload Progress & Processing Overlay -->
        <div id="studio-upload-loading" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); z-index: 99999; flex-direction: column; align-items: center; justify-content: center; color: #fff;">
            <div style="font-size: 48px; margin-bottom: 16px; animation: studioPulse 1.5s infinite ease-in-out;">🚀</div>
            <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 8px;">Uploading & Processing Media...</h2>
            <p style="font-size: 14px; color: #94a3b8; max-width: 400px; text-align: center;">Saving media file and applying studio customization layers. Please do not close this window.</p>
        </div>

        <!-- Interactive Universal Media Cropper Modal (Video & Image) -->
        <div id="cropModal" class="crop-modal-backdrop" style="display: none;">
            <div class="crop-modal-dialog">
                <div class="crop-modal-header">
                    <div>
                        <h3 class="crop-modal-title" id="cropModalTitle">Interactive Media Cropper</h3>
                        <small class="crop-modal-sub" id="cropModalSub">Drag selection handles or pick an aspect ratio preset to frame your video or photo.</small>
                    </div>
                    <button type="button" class="crop-modal-close" id="btnCloseCropperModal">✕</button>
                </div>
                <div class="crop-modal-toolbar">
                    <div class="crop-ratio-buttons">
                        <span class="crop-toolbar-label">Aspect Ratio:</span>
                        <button type="button" class="crop-aspect-btn active" data-ratio="NaN">Freeform</button>
                        <button type="button" class="crop-aspect-btn" data-ratio="1.7777777778">16:9 Wide</button>
                        <button type="button" class="crop-aspect-btn" data-ratio="0.5625">9:16 Story</button>
                        <button type="button" class="crop-aspect-btn" data-ratio="1">1:1 Square</button>
                        <button type="button" class="crop-aspect-btn" data-ratio="1.3333333333">4:3 Photo</button>
                    </div>
                    <div class="crop-helper-tools">
                        <div class="crop-tool-group">
                            <button type="button" class="crop-tool-btn" id="cropperZoomOutBtn" title="Zoom Out">−</button>
                            <button type="button" class="crop-tool-btn" id="cropperZoomInBtn" title="Zoom In">+</button>
                        </div>
                        <div class="crop-tool-group">
                            <button type="button" class="crop-tool-btn" id="cropperRotLeftBtn" title="Rotate Left 90°">↺</button>
                            <button type="button" class="crop-tool-btn" id="cropperRotRightBtn" title="Rotate Right 90°">↻</button>
                        </div>
                        <div class="crop-tool-group">
                            <button type="button" class="crop-tool-btn" id="cropperFlipHBtn" title="Flip Horizontal">↔</button>
                            <button type="button" class="crop-tool-btn" id="cropperFlipVBtn" title="Flip Vertical">↕</button>
                        </div>
                        <button type="button" class="crop-tool-btn reset" id="cropperResetBtn" title="Reset Crop Frame">↺ Reset Frame</button>
                    </div>
                </div>

                <!-- Video Crop Playback Scrubber (Visible only when cropping video) -->
                <div id="cropVideoScrubberBar" class="crop-video-scrubber-bar" style="display: none;">
                    <button type="button" id="btnCropVideoPlay" class="btn-crop-video-play">▶ Play</button>
                    <input type="range" id="cropVideoSeekSlider" class="crop-video-slider" min="0" max="100" step="0.1" value="0">
                    <span id="cropVideoTimeTxt" class="crop-video-time-txt">00:00 / 00:00</span>
                </div>

                <div class="crop-modal-canvas-area" id="cropModalCanvasArea">
                    <!-- Image Container for Cropper.js -->
                    <div id="cropperImageWrapper" style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;">
                        <img id="cropperImageSource" src="" alt="Crop Source" style="max-width: 100%; max-height: 100%; display: block;">
                    </div>
                    <!-- Video Container with Universal Interactive Draggable Box -->
                    <div id="cropperVideoContainer" style="display: none; position: relative; width: 100%; height: 100%; align-items: center; justify-content: center; overflow: hidden;">
                        <video id="cropperVideoSource" playsinline muted preload="auto" style="max-width: 100%; max-height: 100%; object-fit: contain; pointer-events: none;"></video>
                        <!-- Draggable & Resizable Crop Overlay Box -->
                        <div id="cropOverlayBox" class="crop-overlay-box" style="display: none;">
                            <div class="crop-box-outline"></div>
                            <div class="crop-grid-rule-h1"></div>
                            <div class="crop-grid-rule-h2"></div>
                            <div class="crop-grid-rule-v1"></div>
                            <div class="crop-grid-rule-v2"></div>
                            <div class="crop-handle handle-nw" data-handle="nw"></div>
                            <div class="crop-handle handle-n" data-handle="n"></div>
                            <div class="crop-handle handle-ne" data-handle="ne"></div>
                            <div class="crop-handle handle-e" data-handle="e"></div>
                            <div class="crop-handle handle-se" data-handle="se"></div>
                            <div class="crop-handle handle-s" data-handle="s"></div>
                            <div class="crop-handle handle-sw" data-handle="sw"></div>
                            <div class="crop-handle handle-w" data-handle="w"></div>
                        </div>
                    </div>
                </div>

                <div class="crop-modal-footer">
                    <div class="crop-selection-info">
                        <span>Selected Area:</span>
                        <span id="cropperSelectionBadge" class="crop-badge-dim">0 × 0 px</span>
                        <span id="cropperRatioBadge" style="font-size: 11px; color: #64748b; font-weight: 600;">(Freeform)</span>
                    </div>
                    <div class="crop-modal-footer-actions">
                        <button type="button" class="btn-crop-cancel" id="btnCancelCropperModal">Cancel</button>
                        <button type="button" class="btn-crop-apply" id="btnApplyCropConfirm">Apply Crop</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/cropper.min.js') }}"></script>
<script>
    window.MEDIA_STUDIO_CONFIG = {
        isEdit: {!! json_encode((bool) $medium->exists) !!},
        mediaType: {!! json_encode($medium->exists ? $medium->type : 'none') !!},
        mediaUrl: {!! json_encode($medium->exists ? $medium->playbackUrl() : null) !!},
        duration: {!! json_encode($medium->exists ? ($medium->duration_seconds ?: 10) : 0) !!},
        trimStart: {!! json_encode($medium->exists ? $medium->trim_start : null) !!},
        trimEnd: {!! json_encode($medium->exists ? $medium->trim_end : null) !!},
        studioData: {!! json_encode($medium->exists ? ($medium->studio_data ?? ['layers' => []]) : ['layers' => []]) !!},
        defaultLogoUrl: {!! json_encode(asset('images/annapoorna-logo.png')) !!},
        hasDefaultCalories: {!! json_encode($medium->exists && ($medium->category === 'Food & Nutrition')) !!}
    };
</script>
<script src="{{ asset('js/media-studio.js') }}"></script>
@endpush
