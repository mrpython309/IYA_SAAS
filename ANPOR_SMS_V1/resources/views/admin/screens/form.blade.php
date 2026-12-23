@extends('layouts.admin')

@section('title', $screen->exists ? 'Edit screen' : 'Register screen')

@section('content')
<div class="zt-master-container">
    <div class="zt-card-pane">
        {{-- Card Header --}}
        <div class="zt-form-header">
            <div>
                <div class="zt-form-breadcrumb">
                    <a href="{{ route('screens.index') }}">Displays</a>
                    <span>/</span>
                    <span>{{ $screen->exists ? 'Edit Screen' : 'Register Screen' }}</span>
                </div>
                <h2 class="zt-form-title">{{ $screen->exists ? 'Edit Display: ' . $screen->screen_name : 'Register Screen' }}</h2>
            </div>
            <a href="{{ route('screens.index') }}" class="zt-btn-back">
                ✕ Back to Displays
            </a>
        </div>

        {{-- Form Body --}}
        <form method="POST" action="{{ $screen->exists ? route('screens.update', $screen) : route('screens.store') }}" class="zt-modern-form" id="screen-register-form">
            @csrf
            @if ($screen->exists) @method('PUT') @endif

            <div class="zt-form-columns">
            <div class="zt-form-main">
            {{-- SECTION 1: Location & Assignment --}}
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div class="zt-section-num">1</div>
                    <div>
                        <h3 class="zt-section-heading">Location & Placement</h3>
                        <p class="zt-section-desc">Assign this display to a branch and specific indoor location</p>
                    </div>
                </div>

                <div class="zt-form-grid">
                    {{-- Branch --}}
                    <div class="zt-form-group">
                        <label for="branch_id">Branch <span class="zt-required">*</span></label>
                        <div class="zt-select-wrap">
                            <select id="branch_id" name="branch_id" class="zt-form-control" required data-locations="{{ route('options.locations') }}">
                                <option value="">Select a branch</option>
                                @foreach ($branches as $branch)
                                    <option value="{{ $branch->id }}" @selected((string) old('branch_id', $screen->branch_id) === (string) $branch->id)>
                                        {{ $branch->branch_name }} ({{ $branch->branch_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('branch_id') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Location --}}
                    <div class="zt-form-group">
                        <label for="location_id">Location <span class="zt-required">*</span></label>
                        <div class="zt-select-wrap">
                            <select id="location_id" name="location_id" class="zt-form-control" required data-screens="{{ route('options.screens') }}" data-selected="{{ old('location_id', $screen->location_id) }}">
                                <option value="">Select a branch first</option>
                            </select>
                        </div>
                        @error('location_id') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            {{-- SECTION 2: Screen Details --}}
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div class="zt-section-num">2</div>
                    <div>
                        <h3 class="zt-section-heading">Screen Details</h3>
                        <p class="zt-section-desc">Enter device hardware name, code identifier, and operating status</p>
                    </div>
                </div>

                <div class="zt-form-grid">
                    {{-- Screen Code --}}
                    <div class="zt-form-group">
                        <label for="screen_code">Screen Code</label>
                        <input id="screen_code" name="screen_code" class="zt-form-control zt-mono-input" value="{{ old('screen_code', $screen->screen_code) }}" aria-describedby="screen-code-hint">
                        <div class="zt-input-hint" id="screen-code-hint">Letters, numbers, spaces, hyphens, and underscores. {{ $screen->exists ? 'Leave blank to keep the current code.' : 'Leave blank to generate a code.' }}</div>
                        @error('screen_code') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Screen Name --}}
                    <div class="zt-form-group">
                        <label for="screen_name">Screen Name <span class="zt-required">*</span></label>
                        <input id="screen_name" name="screen_name" class="zt-form-control" value="{{ old('screen_name', $screen->screen_name) }}" placeholder="e.g. Main Lobby Display" required>
                        @error('screen_name') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Device --}}
                    <div class="zt-form-group">
                        <label for="device_type">Device <span class="zt-required">*</span></label>
                        <input id="device_type" name="device_type" class="zt-form-control" value="{{ old('device_type', $screen->device_type ?: 'Android Smart TV') }}" placeholder="e.g. Android Smart TV, LG webOS, Fire TV" required>
                        @error('device_type') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Status --}}
                    <div class="zt-form-group">
                        <label for="status">Status <span class="zt-required">*</span></label>
                        <select id="status" name="status" class="zt-form-control">
                            <option value="active" @selected(old('status', $screen->status ?: 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $screen->status) === 'inactive')>Inactive</option>
                        </select>
                        @error('status') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
            </div>

            {{-- SECTION 3: Screen Orientation (Landscape vs Portrait) --}}
            <div class="zt-form-side">
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div class="zt-section-num">3</div>
                    <div>
                        <h3 class="zt-section-heading">Screen Orientation <span class="zt-required">*</span></h3>
                        <p class="zt-section-desc">Select whether this screen is mounted horizontally or vertically. Playback and layouts adapt to this choice.</p>
                    </div>
                </div>

                {{-- Hidden Form Control to maintain exact Laravel validation and submission --}}
                @php
                    $currentOrient = strtolower(old('orientation', $screen->orientation ?: 'landscape'));
                @endphp
                <select id="orientation" name="orientation" style="display: none;">
                    <option value="landscape" @selected($currentOrient === 'landscape')>Landscape</option>
                    <option value="portrait" @selected($currentOrient === 'portrait')>Portrait</option>
                </select>

                <div class="zt-orient-layout">
                {{-- Visual Selectable Cards --}}
                <div class="zt-orient-cards-grid">
                    {{-- Card 1: Landscape --}}
                    <div class="zt-orient-card {{ $currentOrient === 'landscape' ? 'active' : '' }}" id="card-landscape" role="button" tabindex="0" onclick="chooseOrientation('landscape')">
                        <div class="zt-orient-card-header">
                            <div class="zt-orient-icon-box">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="3" width="20" height="14" rx="2"/>
                                    <line x1="8" y1="21" x2="16" y2="21"/>
                                    <line x1="12" y1="17" x2="12" y2="21"/>
                                </svg>
                            </div>
                            <span class="zt-orient-badge">16:9 (Horizontal)</span>
                        </div>
                        <div class="zt-orient-card-body">
                            <h4 class="zt-orient-card-title">Landscape</h4>
                            <p class="zt-orient-card-desc">Standard 16:9 horizontal screens, wall mounts, and TV units (1920 × 1080 resolution).</p>
                        </div>
                        <div class="zt-orient-check-indicator">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>

                    {{-- Card 2: Portrait --}}
                    <div class="zt-orient-card {{ $currentOrient === 'portrait' ? 'active' : '' }}" id="card-portrait" role="button" tabindex="0" onclick="chooseOrientation('portrait')">
                        <div class="zt-orient-card-header">
                            <div class="zt-orient-icon-box">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="5" y="2" width="14" height="20" rx="2"/>
                                    <line x1="12" y1="18" x2="12.01" y2="18"/>
                                </svg>
                            </div>
                            <span class="zt-orient-badge">9:16 (Vertical)</span>
                        </div>
                        <div class="zt-orient-card-body">
                            <h4 class="zt-orient-card-title">Portrait</h4>
                            <p class="zt-orient-card-desc">Vertical totem kiosks, digital posters, rotated pillar screens, and menu boards (1080 × 1920 resolution).</p>
                        </div>
                        <div class="zt-orient-check-indicator">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        </div>
                    </div>
                </div>

                {{-- Live Orientation Mockup Preview --}}
                <div class="zt-mockup-container">
                    <div class="zt-mockup-info-bar">
                        <span class="zt-mockup-lbl">Selected Display Profile:</span>
                        <span class="zt-mockup-status" id="preview-aspect-text">
                            {{ $currentOrient === 'portrait' ? 'Portrait — 9:16 Vertical (1080 × 1920)' : 'Landscape — 16:9 Horizontal (1920 × 1080)' }}
                        </span>
                    </div>

                    <div class="zt-mockup-stage-wrap">
                        <div class="zt-tv-mockup {{ $currentOrient }}" id="tv-mockup-box">
                            <div class="zt-tv-screen">
                                <div class="zt-tv-screen-content">
                                    <div class="zt-tv-live-pill">
                                        <span class="zt-pulse-dot"></span> LIVE
                                    </div>
                                    <div class="zt-tv-inner-meta">
                                        <div class="zt-tv-logo-tag">Annapoorna Screens</div>
                                        <div class="zt-tv-res-tag" id="tv-res-badge">{{ $currentOrient === 'portrait' ? '1080 × 1920' : '1920 × 1080' }}</div>
                                    </div>
                                </div>
                            </div>
                            <div class="zt-tv-stand" id="tv-stand-elem"></div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
            </div>
            </div>

            {{-- Form Actions Footer --}}
            <div class="zt-form-footer" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    @if ($screen->exists && auth()->user()->hasPermission('screens.manage'))
                        <button type="button" class="zt-btn-form-delete" style="background: none; border: 1px solid #fca5a5; color: #dc2626; border-radius: 8px; padding: 9px 18px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='none'" onclick="if(confirm('Are you sure you want to delete display {{ $screen->screen_code }}? This cannot be undone.')) { document.getElementById('delete-screen-form').submit(); }">
                            Delete Display
                        </button>
                    @endif
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a class="zt-btn-form-cancel" href="{{ route('screens.index') }}">Cancel</a>
                    <button class="zt-btn-form-submit" type="submit" id="submit-btn">
                        {{ $screen->exists ? 'Save Changes' : 'Register Screen' }}
                    </button>
                </div>
            </div>
        </form>

        @if ($screen->exists && auth()->user()->hasPermission('screens.manage'))
            <form id="delete-screen-form" method="POST" action="{{ route('screens.destroy', $screen) }}" style="display: none;">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
</div>

<style>
/* Modern Master Container */
.zt-master-container {
    padding: 0;
    width: 100%;
    max-width: none;
}
.zt-form-columns {
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(420px, 0.95fr);
    gap: 8px 28px;
    align-items: start;
}
.zt-form-side {
    border-left: 1px solid #f1f5f9;
    padding-left: 28px;
    min-width: 0;
}
.zt-form-main {
    min-width: 0;
}
.zt-form-main .zt-form-section:last-of-type {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}
.zt-card-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}

/* Form Header */
.zt-form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 12px;
}
.zt-form-breadcrumb {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #64748b;
    margin-bottom: 4px;
}
.zt-form-breadcrumb a {
    color: #059669;
    text-decoration: none;
    font-weight: 500;
}
.zt-form-title {
    font-size: 19px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.zt-btn-back {
    font-size: 12.5px;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    padding: 6px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
    transition: all 0.12s;
}
.zt-btn-back:hover {
    background: #e2e8f0;
    color: #0f172a;
}

/* Form Body & Sections */
.zt-modern-form {
    padding: 18px 22px 16px;
}
.zt-form-section {
    padding-bottom: 16px;
    margin-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
}
.zt-form-section:last-of-type {
    border-bottom: none;
    padding-bottom: 0;
    margin-bottom: 0;
}
.zt-section-title-wrap {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 12px;
}
.zt-section-num {
    width: 24px;
    height: 24px;
    background: #ecfdf5;
    color: #059669;
    font-weight: 700;
    font-size: 12px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
}
.zt-section-heading {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 2px 0;
}
.zt-section-desc {
    font-size: 12.5px;
    color: #64748b;
    margin: 0;
}

/* Form Grid & Inputs */
.zt-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px 20px;
}
.zt-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.zt-form-group label {
    font-size: 12px;
    font-weight: 700;
    color: #334155;
    margin: 0;
}
.zt-required {
    color: #ef4444;
}
.zt-form-control {
    width: 100% !important;
    max-width: 100% !important;
    padding: 9px 12px !important;
    font-size: 13.5px !important;
    color: #0f172a !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;
    outline: none !important;
    box-sizing: border-box !important;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.zt-form-control:focus {
    border-color: #059669 !important;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15) !important;
}
.zt-mono-input {
    font-family: monospace;
    font-size: 13px !important;
}
.zt-input-hint {
    font-size: 11.5px;
    color: #94a3b8;
}
.zt-field-error {
    font-size: 11.5px;
    color: #dc2626;
}

/* Orientation choices, with the live preview underneath */
.zt-orient-layout {
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.zt-orient-cards-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 0;
}
.zt-orient-card {
    position: relative;
    background: #ffffff;
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 12px 14px;
    cursor: pointer;
    user-select: none;
    transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}
.zt-orient-card:hover {
    border-color: #94a3b8;
    background: #f8fafc;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.zt-orient-card.active {
    border-color: #059669;
    background: #f0f9ff;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.18), 0 4px 14px rgba(2, 132, 199, 0.08);
}
.zt-orient-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    padding-right: 28px;
}
.zt-orient-icon-box {
    width: 36px;
    height: 36px;
    background: #f1f5f9;
    color: #475569;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s;
}
.zt-orient-card.active .zt-orient-icon-box {
    background: #ecfdf5;
    color: #059669;
}
.zt-orient-badge {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.02em;
    white-space: nowrap;
    padding: 4px 9px;
    border-radius: 20px;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    transition: all 0.15s;
}
.zt-orient-card.active .zt-orient-badge {
    background: #ecfdf5;
    color: #047857;
    border-color: #bae6fd;
}
.zt-orient-card-title {
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 4px 0;
}
.zt-orient-card-desc {
    font-size: 12px;
    line-height: 1.45;
    color: #64748b;
    margin: 0;
}
.zt-orient-check-indicator {
    position: absolute;
    top: 14px;
    right: 14px;
    width: 22px;
    height: 22px;
    background: #059669;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transform: scale(0.6);
    transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
}
.zt-orient-card.active .zt-orient-check-indicator {
    opacity: 1;
    transform: scale(1);
}

/* Live Mockup Box */
.zt-mockup-container {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin: 0;
    height: auto;
}
.zt-mockup-info-bar {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    font-size: 12px;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 8px;
}
.zt-mockup-lbl {
    font-weight: 600;
    color: #64748b;
}
.zt-mockup-status {
    font-weight: 700;
    color: #059669;
}

/* TV Bezel Container */
.zt-mockup-stage-wrap {
    height: 148px;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
}
.zt-tv-mockup {
    display: flex;
    flex-direction: column;
    align-items: center;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Landscape Mode TV */
.zt-tv-mockup.landscape .zt-tv-screen {
    width: 210px;
    height: 118px; /* 16:9 */
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border: 6px solid #1e293b;
    border-radius: 10px;
    box-shadow: 0 12px 24px -4px rgba(15, 23, 42, 0.25);
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.zt-tv-mockup.landscape .zt-tv-stand {
    width: 70px;
    height: 14px;
    background: #334155;
    border-radius: 2px 2px 6px 6px;
    margin-top: 2px;
}

/* Portrait Mode TV / Kiosk */
.zt-tv-mockup.portrait .zt-tv-screen {
    width: 74px;
    height: 132px; /* 9:16 */
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    border: 6px solid #1e293b;
    border-radius: 10px;
    box-shadow: 0 12px 24px -4px rgba(15, 23, 42, 0.25);
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.zt-tv-mockup.portrait .zt-tv-stand {
    width: 90px;
    height: 8px;
    background: #334155;
    border-radius: 4px;
    margin-top: 4px;
}

.zt-tv-screen-content {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 8px;
    background: radial-gradient(circle at center, rgba(56, 189, 248, 0.15) 0%, rgba(15, 23, 42, 0.8) 100%);
}
.zt-tv-live-pill {
    align-self: flex-start;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: rgba(22, 101, 52, 0.9);
    color: #4ade80;
    font-size: 9px;
    font-weight: 800;
    padding: 2px 6px;
    border-radius: 10px;
    letter-spacing: 0.05em;
}
.zt-pulse-dot {
    width: 5px;
    height: 5px;
    background: #4ade80;
    border-radius: 50%;
    animation: ztPulse 1.5s infinite;
}
@keyframes ztPulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.4; transform: scale(0.7); }
}
.zt-tv-inner-meta {
    text-align: center;
}
.zt-tv-logo-tag {
    font-size: 10px;
    font-weight: 700;
    color: #ffffff;
    letter-spacing: 0.02em;
}
.zt-tv-res-tag {
    font-size: 8.5px;
    color: #38bdf8;
    margin-top: 1px;
    font-family: monospace;
}

/* Footer Actions */
.zt-form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 16px;
    padding-top: 14px;
    border-top: 1px solid #e2e8f0;
}
.zt-btn-form-cancel {
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    text-decoration: none;
    transition: background 0.12s;
}
.zt-btn-form-cancel:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.zt-btn-form-submit {
    padding: 9px 24px;
    font-size: 13.5px;
    font-weight: 700;
    color: #ffffff;
    background: #059669;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.15s;
}
.zt-btn-form-submit:hover {
    background: #047857;
}

@media (max-width: 1100px) {
    .zt-form-columns {
        grid-template-columns: 1fr;
        gap: 0;
    }
    .zt-form-side {
        border-left: none;
        padding-left: 0;
        border-top: 1px solid #f1f5f9;
        padding-top: 16px;
        margin-top: 8px;
    }
    .zt-orient-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(240px, 0.9fr);
        align-items: stretch;
    }
    .zt-mockup-container {
        height: 100%;
    }
}
@media (max-width: 720px) {
    .zt-form-grid,
    .zt-orient-cards-grid,
    .zt-orient-layout {
        grid-template-columns: 1fr;
        display: grid;
    }
    .zt-mockup-container {
        height: auto;
    }
}
</style>

<script>
// Orientation Switcher with Dynamic Live Mockup Update
function chooseOrientation(type) {
    var select = document.getElementById('orientation');
    if (select) {
        select.value = type;
    }

    var cardLand = document.getElementById('card-landscape');
    var cardPort = document.getElementById('card-portrait');
    var tvBox = document.getElementById('tv-mockup-box');
    var aspectText = document.getElementById('preview-aspect-text');
    var resBadge = document.getElementById('tv-res-badge');

    if (type === 'portrait') {
        if (cardLand) cardLand.classList.remove('active');
        if (cardPort) cardPort.classList.add('active');
        if (tvBox) {
            tvBox.classList.remove('landscape');
            tvBox.classList.add('portrait');
        }
        if (aspectText) aspectText.textContent = 'Portrait — 9:16 Vertical (1080 × 1920)';
        if (resBadge) resBadge.textContent = '1080 × 1920';
    } else {
        if (cardPort) cardPort.classList.remove('active');
        if (cardLand) cardLand.classList.add('active');
        if (tvBox) {
            tvBox.classList.remove('portrait');
            tvBox.classList.add('landscape');
        }
        if (aspectText) aspectText.textContent = 'Landscape — 16:9 Horizontal (1920 × 1080)';
        if (resBadge) resBadge.textContent = '1920 × 1080';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Branch -> Location dependent loading fallback
    var branchSelect = document.getElementById('branch_id');
    var locationSelect = document.getElementById('location_id');

    if (branchSelect && locationSelect) {
        function fetchLocationsForBranch(branchId, selectedLocId) {
            if (!branchId) {
                locationSelect.innerHTML = '<option value="">Select a branch first</option>';
                return;
            }

            fetch('{{ route("options.locations") }}?branch_id=' + encodeURIComponent(branchId), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (rows) {
                locationSelect.innerHTML = '<option value="">Select a location</option>';
                rows.forEach(function (loc) {
                    var opt = document.createElement('option');
                    opt.value = loc.id;
                    opt.textContent = loc.location_name + (loc.location_code ? ' (' + loc.location_code + ')' : '');
                    if (String(loc.id) === String(selectedLocId)) {
                        opt.selected = true;
                    }
                    locationSelect.appendChild(opt);
                });
            })
            .catch(function () {});
        }

        branchSelect.addEventListener('change', function () {
            fetchLocationsForBranch(this.value, '');
        });

        // Initialize if branch is already selected (e.g. edit screen or validation redirect)
        if (branchSelect.value) {
            var preSelected = locationSelect.getAttribute('data-selected') || '';
            fetchLocationsForBranch(branchSelect.value, preSelected);
        }
    }
});
</script>
@endsection
