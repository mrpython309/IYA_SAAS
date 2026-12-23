@extends('layouts.admin')

@section('title', 'Apps')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/apps-module.css') }}?v={{ file_exists(public_path('css/apps-module.css')) ? filemtime(public_path('css/apps-module.css')) : time() }}">
@endpush

@section('content')
<div class="zt-apps-container">
    {{-- =====================================================================
         LEFT PANEL: Apps Catalog Grid (Only the 5 specified apps)
         ===================================================================== --}}
    <div class="zt-apps-left-pane">
        {{-- Search Box --}}
        <div class="zt-apps-search-wrap">
            <input type="text" id="apps-search-input" class="zt-apps-search-input" placeholder="Search By Text" oninput="filterApps(this.value)">
            <span class="zt-apps-search-icon">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <circle cx="11" cy="11" r="8"/>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
            </span>
        </div>

        {{-- Catalog Grid (5 Apps) --}}
        <div class="zt-apps-grid" id="apps-grid">
            {{-- 1. CLOCK (Active App) --}}
            <div class="zt-app-card" id="app-card-clock" data-app-id="clock" data-name="CLOCK" onclick="selectApp('clock')">
                <div class="zt-app-card-top">
                    <div class="zt-app-card-identity">
                        <div class="zt-app-icon-wrap" style="background: #fff7ed; border: 1.5px solid #fed7aa;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="9"/>
                                <polyline points="12 7 12 12 15 15"/>
                            </svg>
                        </div>
                        <div class="zt-app-title">CLOCK</div>
                    </div>
                    <div class="zt-app-badge" id="badge-clock-count">{{ $clockCount }}</div>
                </div>
                <div class="zt-app-desc">Add Clock App your screen</div>
            </div>

            {{-- 2. YOUTUBE --}}
            <div class="zt-app-card" id="app-card-youtube" data-app-id="youtube" data-name="YOUTUBE" onclick="selectApp('youtube')">
                <div class="zt-app-card-top">
                    <div class="zt-app-card-identity">
                        <div class="zt-app-icon-wrap" style="background: #fef2f2; border: 1.5px solid #fee2e2;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="#dc2626" stroke="#dc2626" stroke-width="1">
                                <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                                <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="#ffffff"/>
                            </svg>
                        </div>
                        <div class="zt-app-title">YOUTUBE</div>
                    </div>
                    <div class="zt-app-badge" id="badge-youtube-count">{{ $youtubeCount }}</div>
                </div>
                <div class="zt-app-desc">Add youtube videos to your screens</div>
            </div>

            {{-- 3. QR --}}
            <div class="zt-app-card" id="app-card-qr" data-app-id="qr" data-name="QR" onclick="selectApp('qr')">
                <div class="zt-app-card-top">
                    <div class="zt-app-card-identity">
                        <div class="zt-app-icon-wrap" style="background: #f0f9ff; border: 1.5px solid #ecfdf5;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"/>
                                <rect x="14" y="3" width="7" height="7"/>
                                <rect x="3" y="14" width="7" height="7"/>
                                <rect x="5" y="5" width="3" height="3" fill="#059669"/>
                                <rect x="16" y="5" width="3" height="3" fill="#059669"/>
                                <rect x="5" y="16" width="3" height="3" fill="#059669"/>
                                <line x1="14" y1="14" x2="14" y2="14.01"/>
                                <line x1="14" y1="18" x2="18" y2="18"/>
                                <line x1="18" y1="14" x2="21" y2="14"/>
                                <line x1="18" y1="21" x2="21" y2="21"/>
                            </svg>
                        </div>
                        <div class="zt-app-title">QR</div>
                    </div>
                    <div class="zt-app-badge">0</div>
                </div>
                <div class="zt-app-desc">Show a QR code on your screens</div>
            </div>

            {{-- 4. Wifi Share --}}
            <div class="zt-app-card" id="app-card-wifi-share" data-app-id="wifi_share" data-name="Wifi Share" onclick="selectApp('wifi_share')">
                <div class="zt-app-card-top">
                    <div class="zt-app-card-identity">
                        <div class="zt-app-icon-wrap" style="background: #f0f9ff; border: 1.5px solid #ecfdf5;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
                                <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
                                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
                                <line x1="12" y1="20" x2="12.01" y2="20" stroke-width="3"/>
                            </svg>
                        </div>
                        <div class="zt-app-title">Wifi Share</div>
                    </div>
                    <div class="zt-app-badge">0</div>
                </div>
                <div class="zt-app-desc">Share your wifi with a scan</div>
            </div>

            {{-- 5. Count Down --}}
            <div class="zt-app-card" id="app-card-count-down" data-app-id="count_down" data-name="Count Down" onclick="selectApp('count_down')">
                <div class="zt-app-card-top">
                    <div class="zt-app-card-identity">
                        <div class="zt-app-icon-wrap" style="background: #f0f9ff; border: 1.5px solid #ecfdf5;">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="12" r="8"/>
                                <polyline points="11 8 11 12 14 14"/>
                                <line x1="20" y1="9" x2="20" y2="17"/>
                                <polyline points="17 14 20 17 23 14"/>
                            </svg>
                        </div>
                        <div class="zt-app-title">Count Down</div>
                    </div>
                    <div class="zt-app-badge">0</div>
                </div>
                <div class="zt-app-desc">Count down to a date on your screens</div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         RIGHT PANEL: Split Inspector (Empty state or App selected)
         ===================================================================== --}}
    <div class="zt-apps-right-pane">
        {{-- STATE 1: No App Selected (Image 1 Empty) --}}
        <div id="inspector-empty-state" class="zt-empty-inspector">
            <svg class="zt-empty-grid-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
            </svg>
            <h3>No App Selected</h3>
            <div class="zt-empty-callout">
                Select an app to view more information.
            </div>
        </div>

        {{-- STATE 2: Clock App Selected --}}
        <div id="inspector-clock-state" class="zt-clock-inspector" style="display: none;">
            {{-- Header --}}
            <div class="zt-clock-ins-head">
                <div class="zt-clock-ins-identity">
                    <div class="zt-clock-ins-icon" style="background: #fff7ed; border: 2px solid #fed7aa;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/>
                            <polyline points="12 7 12 12 15 15"/>
                        </svg>
                    </div>
                    <div class="zt-clock-ins-text">
                        <h3>CLOCK</h3>
                        <span>Add Clock App...</span>
                    </div>
                </div>
                <button type="button" class="zt-btn-add-instance" onclick="openAddInstanceModal()">
                    ADD INSTANCE
                </button>
            </div>

            {{-- TV Mockup Preview --}}
            <div class="zt-tv-mockup-wrap">
                <div class="zt-tv-mockup-frame" id="tv-mockup-frame">
                    <div class="zt-tv-clock-content" id="tv-clock-content">
                        <span class="zt-tv-clock-ampm" id="tv-clock-ampm">PM</span>
                        <span class="zt-tv-clock-digits" id="tv-clock-digits">12:00:00</span>
                        <div class="zt-tv-clock-divider" id="tv-clock-divider"></div>
                        <div class="zt-tv-clock-date-col" id="tv-clock-date-col">
                            <span class="zt-tv-clock-day" id="tv-clock-day">FRI</span>
                            <span class="zt-tv-clock-date-num" id="tv-clock-date-num">16</span>
                        </div>
                    </div>
                </div>
                <div class="zt-tv-stand-legs">
                    <div class="zt-tv-stand-leg-left"></div>
                    <div class="zt-tv-stand-leg-right"></div>
                </div>
            </div>

            {{-- App Instances Section --}}
            <div class="zt-instances-section">
                <h4 class="zt-instances-title">App Instances</h4>

                {{-- Empty state when 0 instances --}}
                <div id="instances-empty-view" class="zt-instances-empty" style="{{ $clockCount === 0 ? '' : 'display: none;' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <rect x="2" y="3" width="20" height="14" rx="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                    <span>No Media</span>
                </div>

                {{-- Instances list container --}}
                <div id="instances-list-view" class="zt-instances-list" style="{{ $clockCount > 0 ? '' : 'display: none;' }}">
                    @foreach ($clockInstances as $inst)
                        <div class="zt-instance-item" id="instance-item-{{ $inst->id }}" data-id="{{ $inst->id }}">
                            <div class="zt-instance-info">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2">
                                    <circle cx="12" cy="12" r="9"/>
                                    <polyline points="12 7 12 12 15 15"/>
                                </svg>
                                <div class="zt-instance-name-wrap">
                                    <div class="zt-instance-name">{{ $inst->name }}</div>
                                    <div class="zt-instance-details">{{ ucfirst($inst->clock_type) }} • {{ ucfirst($inst->color_theme) }} • {{ $inst->is_12_hour ? '12hr' : '24hr' }}</div>
                                </div>
                            </div>
                            <div class="zt-instance-actions">
                                <button type="button" class="zt-btn-icon" style="color: #059669;" title="Edit Instance" onclick="openEditInstanceModal({{ $inst->id }})">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                </button>
                                <button type="button" class="zt-btn-icon danger" title="Delete Instance" onclick="deleteInstance({{ $inst->id }})">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- STATE 3: YouTube App Selected (Image 1) --}}
        <div id="inspector-youtube-state" class="zt-youtube-inspector" style="display: none;">
            {{-- Header --}}
            <div class="zt-clock-ins-head">
                <div class="zt-clock-ins-identity">
                    <div class="zt-app-icon-wrap" style="background: #fef2f2; border: 1.5px solid #fee2e2; width: 46px; height: 46px;">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="#dc2626" stroke="#dc2626" stroke-width="1">
                            <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                            <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="#ffffff"/>
                        </svg>
                    </div>
                    <div class="zt-clock-ins-text">
                        <h3>YOUTUBE</h3>
                        <span>Add youtube...</span>
                    </div>
                </div>
                <button type="button" class="zt-btn-add-instance" onclick="openAddYoutubeInstanceModal()">
                    ADD INSTANCE
                </button>
            </div>

            {{-- TV Video Player (Image 1) --}}
            <div class="zt-tv-mockup-wrap" style="background: #eef2f6;">
                <div class="zt-youtube-tv-frame" id="youtube-tv-frame">
                    <iframe id="youtube-tv-iframe" 
                            src="https://www.youtube.com/embed/PeonBmeFR8o?autoplay=0&mute=1&enablejsapi=1" 
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                            allowfullscreen>
                    </iframe>
                </div>
                <div class="zt-tv-stand-legs">
                    <div class="zt-tv-stand-leg-left"></div>
                    <div class="zt-tv-stand-leg-right"></div>
                </div>
            </div>

            {{-- App Instances Section --}}
            <div class="zt-instances-section">
                <h4 class="zt-instances-title">App Instances</h4>

                {{-- Empty state when 0 instances (Image 1) --}}
                <div id="youtube-instances-empty-view" class="zt-instances-empty" style="{{ $youtubeCount === 0 ? '' : 'display: none;' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <rect x="2" y="3" width="20" height="14" rx="2"/>
                        <line x1="8" y1="21" x2="16" y2="21"/>
                        <line x1="12" y1="17" x2="12" y2="21"/>
                    </svg>
                    <span>No Media</span>
                </div>

                {{-- YouTube Instances list container --}}
                <div id="youtube-instances-list-view" class="zt-instances-list" style="{{ $youtubeCount > 0 ? '' : 'display: none;' }}">
                    @foreach ($youtubeInstances as $inst)
                        <div class="zt-instance-item" id="youtube-instance-item-{{ $inst->id }}" data-id="{{ $inst->id }}" onclick="playYoutubeInstance({{ $inst->id }})" style="cursor: pointer;">
                            <div class="zt-instance-info">
                                <div class="zt-app-icon-wrap" style="background: #fef2f2; width: 28px; height: 28px; flex-shrink: 0;">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="#dc2626">
                                        <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                                        <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="#ffffff"/>
                                    </svg>
                                </div>
                                <div class="zt-instance-name-wrap">
                                    <div class="zt-instance-name">{{ $inst->name }}</div>
                                    <div class="zt-instance-details">{{ Str::limit($inst->url, 42) }}</div>
                                </div>
                            </div>
                            <div class="zt-instance-actions" onclick="event.stopPropagation()">
                                <button type="button" class="zt-btn-icon" style="color: #059669;" title="Edit Instance" onclick="openEditYoutubeInstanceModal({{ $inst->id }})">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                </button>
                                <button type="button" class="zt-btn-icon danger" title="Delete Instance" onclick="deleteYoutubeInstance({{ $inst->id }})">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     ADD / EDIT CLOCK INSTANCE MODAL
     ===================================================================== --}}
<div id="clock-instance-modal" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-clock-modal">
        {{-- Header --}}
        <div class="zt-modal-head">
            <div class="zt-modal-head-left">
                <div class="zt-modal-head-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 15"/>
                    </svg>
                </div>
                <div class="zt-modal-head-title-col">
                    <span class="zt-modal-head-label">INSTANCE NAME</span>
                    <div class="zt-modal-title-input-wrap">
                        <input type="text" id="modal-instance-name" class="zt-modal-title-input" value="Untitled clock 1" placeholder="Clock Instance Name">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;" onclick="document.getElementById('modal-instance-name').focus()">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </div>
                </div>
            </div>
            <button type="button" class="zt-modal-close-btn" onclick="closeInstanceModal()" title="Close">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/>
                    <line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </button>
        </div>

        {{-- Body: Form Controls (Left) + Live Preview (Right) --}}
        <div class="zt-modal-body">
            {{-- Left Column: Settings Form --}}
            <div class="zt-modal-form-col">
                {{-- 1. Clock Type (Standard, Modern, Flip, Analog) --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-clock-type">Clock Type</label>
                    <select id="modal-clock-type" class="zt-form-select" onchange="updateLivePreview()">
                        <option value="standard" selected>Standard</option>
                        <option value="modern">Modern</option>
                        <option value="flip">Flip</option>
                        <option value="analog">Analog</option>
                    </select>
                </div>

                {{-- 2. Timezone --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-timezone">Timezone <span style="color:#ef4444;">*</span></label>
                    <select id="modal-timezone" class="zt-form-select" onchange="updateLivePreview()">
                        <option value="Asia/Calcutta UTC+05:30" selected>Asia/Calcutta UTC+05:30</option>
                        <option value="America/New_York UTC-05:00">America/New_York UTC-05:00</option>
                        <option value="America/Los_Angeles UTC-08:00">America/Los_Angeles UTC-08:00</option>
                        <option value="America/Chicago UTC-06:00">America/Chicago UTC-06:00</option>
                        <option value="Europe/London UTC+00:00">Europe/London UTC+00:00</option>
                        <option value="Europe/Paris UTC+01:00">Europe/Paris UTC+01:00</option>
                        <option value="Asia/Dubai UTC+04:00">Asia/Dubai UTC+04:00</option>
                        <option value="Asia/Singapore UTC+08:00">Asia/Singapore UTC+08:00</option>
                        <option value="Asia/Tokyo UTC+09:00">Asia/Tokyo UTC+09:00</option>
                        <option value="Australia/Sydney UTC+10:00">Australia/Sydney UTC+10:00</option>
                    </select>
                </div>

                {{-- 3. 12 hr Digital Toggle --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-12hr">12 hr Digital</label>
                    <label class="zt-toggle-switch">
                        <input type="checkbox" id="modal-12hr" checked onchange="updateLivePreview()">
                        <span class="zt-toggle-slider"></span>
                    </label>
                </div>

                {{-- 4. Show Date Toggle --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-show-date">Show Date</label>
                    <label class="zt-toggle-switch">
                        <input type="checkbox" id="modal-show-date" checked onchange="updateLivePreview()">
                        <span class="zt-toggle-slider"></span>
                    </label>
                </div>

                {{-- 5. Show Seconds Toggle --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-show-seconds">Show Seconds</label>
                    <label class="zt-toggle-switch">
                        <input type="checkbox" id="modal-show-seconds" checked onchange="updateLivePreview()">
                        <span class="zt-toggle-slider"></span>
                    </label>
                </div>

                {{-- 6. Colour Theme (Light, Dark, Contrasting, Custom) --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-theme">Colour Theme</label>
                    <select id="modal-theme" class="zt-form-select" onchange="updateLivePreview()">
                        <option value="light" selected>Light</option>
                        <option value="dark">Dark</option>
                        <option value="contrasting">Contrasting</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>

                {{-- 7. Language --}}
                <div class="zt-form-row">
                    <label class="zt-form-label" for="modal-language">Language</label>
                    <select id="modal-language" class="zt-form-select" onchange="updateLivePreview()">
                        <option value="English" selected>English</option>
                        <option value="Hindi">Hindi</option>
                        <option value="Spanish">Spanish</option>
                        <option value="French">French</option>
                        <option value="German">German</option>
                    </select>
                </div>
            </div>

            {{-- Right Column: Live Preview Box --}}
            <div class="zt-modal-preview-col">
                <div class="zt-preview-head">
                    <div class="zt-preview-title">Preview</div>
                    <div class="zt-preview-orientation">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                            <path d="M10 2v3M14 2v3"/>
                        </svg>
                        <span>Landscape</span>
                    </div>
                </div>

                <div class="zt-preview-frame" id="modal-preview-frame">
                    {{-- Clock Live Rendering Target inside Modal --}}
                    <div class="zt-live-clock-wrap" id="modal-live-clock">
                        <span class="zt-live-ampm" id="preview-ampm">PM</span>
                        <span class="zt-live-digits" id="preview-digits">12:29:23</span>
                        <div class="zt-live-divider" id="preview-divider"></div>
                        <div class="zt-live-date-col" id="preview-date-col">
                            <span class="zt-live-day" id="preview-day">FRI</span>
                            <span class="zt-live-date-num" id="preview-date-num">16</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="zt-modal-foot">
            <button type="button" class="zt-modal-btn-cancel" onclick="closeInstanceModal()">Cancel</button>
            <button type="button" class="zt-modal-btn-save" id="btn-save-instance" onclick="saveInstance()">Save</button>
        </div>
    </div>
</div>

{{-- =====================================================================
     ADD / EDIT YOUTUBE INSTANCE MODAL (Image 2)
     ===================================================================== --}}
<div id="youtube-instance-modal" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-clock-modal">
        {{-- Header --}}
        <div class="zt-modal-head">
            <div class="zt-modal-head-left">
                <div class="zt-app-icon-wrap" style="background: #fef2f2; border: 1.5px solid #fee2e2; width: 44px; height: 44px; flex-shrink: 0;">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="#dc2626">
                        <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                        <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="#ffffff"/>
                    </svg>
                </div>
                <div class="zt-modal-head-title-col">
                    <span class="zt-modal-head-label">INSTANCE NAME</span>
                    <div class="zt-modal-title-input-wrap">
                        <input type="text" id="modal-youtube-instance-name" class="zt-modal-title-input" value="Untitled youtube 1" placeholder="YouTube Instance Name">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;" onclick="document.getElementById('modal-youtube-instance-name').focus()">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </div>
                </div>
            </div>
            <button type="button" class="zt-modal-close-btn" onclick="closeYoutubeInstanceModal()" title="Close">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="15" y1="9" x2="9" y2="15"/>
                    <line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
            </button>
        </div>

        {{-- Body: Form Controls (Left) + Live Preview (Right) --}}
        <div class="zt-modal-body">
            {{-- Left Column: URL Input --}}
            <div class="zt-modal-form-col">
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label class="zt-form-label" for="modal-youtube-url" style="font-weight: 600; color: #475569;">URL <span style="color:#ef4444;">*</span></label>
                    <div class="zt-url-input-wrap">
                        <input type="text" id="modal-youtube-url" class="zt-url-input" placeholder="https://www.youtube.com/watch?v=..." oninput="updateYoutubePreview()">
                        <button type="button" class="zt-url-paste-btn" title="Paste from clipboard" onclick="pasteYoutubeUrl()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"/>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                            </svg>
                        </button>
                    </div>
                    <small id="youtube-url-hint" style="color: #64748b; font-size: 11.5px; margin-top: 4px;">Paste any YouTube video link (e.g. watch, share, or shorts link).</small>
                </div>
            </div>

            {{-- Right Column: Live Preview Box (Image 2 Right Side) --}}
            <div class="zt-modal-preview-col">
                <div class="zt-preview-head">
                    <div class="zt-preview-title">Preview</div>
                    <div class="zt-preview-orientation">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="2" y="5" width="20" height="14" rx="2"/>
                            <path d="M10 2v3M14 2v3"/>
                        </svg>
                        <span>Landscape</span>
                    </div>
                </div>

                <div class="zt-youtube-preview-frame" id="modal-youtube-preview-frame">
                    <div class="zt-preview-dots" id="modal-youtube-dots">...</div>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="zt-modal-foot">
            <button type="button" class="zt-modal-btn-cancel" onclick="closeYoutubeInstanceModal()">Cancel</button>
            <button type="button" class="zt-modal-btn-save" id="btn-save-youtube-instance" onclick="saveYoutubeInstance()">Save</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // State variables
    let selectedAppId = null;
    let editingInstanceId = null;
    let editingYoutubeInstanceId = null;
    let currentInstances = @json($clockInstances);
    let currentYoutubeInstances = @json($youtubeInstances);
    let tvClockInterval = null;
    let previewClockInterval = null;

    // Days & Months
    const daysArr = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];

    // Initialize on load
    document.addEventListener('DOMContentLoaded', function () {
        startTvClock();
        startPreviewClock();

        // If there are YouTube instances, load the first one in the TV player
        if (currentYoutubeInstances && currentYoutubeInstances.length > 0) {
            const firstId = getYoutubeId(currentYoutubeInstances[0].url);
            if (firstId) {
                const iframe = document.getElementById('youtube-tv-iframe');
                if (iframe) iframe.src = 'https://www.youtube.com/embed/' + firstId + '?autoplay=0&enablejsapi=1';
            }
        }
    });

    // 1. Search Filter for Apps
    function filterApps(query) {
        const q = (query || '').toLowerCase().trim();
        const cards = document.querySelectorAll('.zt-app-card');
        cards.forEach(card => {
            const name = (card.getAttribute('data-name') || '').toLowerCase();
            const desc = (card.querySelector('.zt-app-desc')?.textContent || '').toLowerCase();
            if (!q || name.includes(q) || desc.includes(q)) {
                card.style.display = 'flex';
            } else {
                card.style.display = 'none';
            }
        });
    }

    // 2. Select App in Catalog
    function selectApp(appId) {
        selectedAppId = appId;

        // Update active class on cards
        document.querySelectorAll('.zt-app-card').forEach(c => c.classList.remove('active'));
        const normalizedId = 'app-card-' + appId.replace(/_/g, '-');
        const selectedCard = document.getElementById(normalizedId);
        if (selectedCard) {
            selectedCard.classList.add('active');
        }

        const emptyState = document.getElementById('inspector-empty-state');
        const clockState = document.getElementById('inspector-clock-state');
        const youtubeState = document.getElementById('inspector-youtube-state');

        // Hide all inspector panes first
        emptyState.style.display = 'none';
        clockState.style.display = 'none';
        youtubeState.style.display = 'none';

        if (appId === 'clock') {
            clockState.style.display = 'flex';
            renderInstancesList();
        } else if (appId === 'youtube') {
            youtubeState.style.display = 'flex';
            renderYoutubeInstancesList();
        } else {
            // Selected QR, Wifi Share, or Count Down
            emptyState.style.display = 'flex';
            const appTitles = {
                'qr': 'QR',
                'wifi_share': 'Wifi Share',
                'count_down': 'Count Down'
            };
            const title = appTitles[appId] || appId.replace(/_/g, ' ').toUpperCase();
            emptyState.querySelector('h3').textContent = title;
            emptyState.querySelector('.zt-empty-callout').textContent = 'This app module is coming soon.';
        }
    }

    // =====================================================================
    // YOUTUBE MODULE LOGIC (Images 1 & 2)
    // =====================================================================

    // Helper: Extract 11-char YouTube Video ID from any URL format
    function getYoutubeId(url) {
        if (!url) return null;
        url = url.trim();
        if (/^[a-zA-Z0-9_-]{11}$/.test(url)) return url;
        const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|shorts\/|watch\?v=|&v=)([^#&?]*).*/;
        const match = url.match(regExp);
        return (match && match[2].length === 11) ? match[2] : null;
    }

    // Open Add YouTube Modal
    function openAddYoutubeInstanceModal() {
        editingYoutubeInstanceId = null;
        document.getElementById('modal-youtube-instance-name').value = 'Untitled youtube ' + (currentYoutubeInstances.length + 1);
        document.getElementById('modal-youtube-url').value = '';
        document.getElementById('btn-save-youtube-instance').textContent = 'Save';

        const previewFrame = document.getElementById('modal-youtube-preview-frame');
        previewFrame.innerHTML = '<div class="zt-preview-dots" id="modal-youtube-dots">...</div>';

        document.getElementById('youtube-instance-modal').style.display = 'flex';
        document.getElementById('modal-youtube-url').focus();
    }

    // Open Edit YouTube Modal
    function openEditYoutubeInstanceModal(instanceId) {
        editingYoutubeInstanceId = instanceId;
        const inst = currentYoutubeInstances.find(i => i.id == instanceId);
        if (!inst) return;

        document.getElementById('modal-youtube-instance-name').value = inst.name || 'Untitled youtube';
        document.getElementById('modal-youtube-url').value = inst.url || '';
        document.getElementById('btn-save-youtube-instance').textContent = 'Save';

        updateYoutubePreview();
        document.getElementById('youtube-instance-modal').style.display = 'flex';
    }

    function closeYoutubeInstanceModal() {
        document.getElementById('youtube-instance-modal').style.display = 'none';
        const previewFrame = document.getElementById('modal-youtube-preview-frame');
        previewFrame.innerHTML = '<div class="zt-preview-dots" id="modal-youtube-dots">...</div>';
        editingYoutubeInstanceId = null;
    }

    // Update Live Preview inside YouTube Modal as URL is typed/pasted
    function updateYoutubePreview() {
        const url = document.getElementById('modal-youtube-url').value;
        const yId = getYoutubeId(url);
        const previewFrame = document.getElementById('modal-youtube-preview-frame');
        const hint = document.getElementById('youtube-url-hint');

        if (yId) {
            previewFrame.innerHTML = `<iframe src="https://www.youtube.com/embed/${yId}?autoplay=1&mute=1&enablejsapi=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>`;
            if (hint) hint.innerHTML = '<span style="color:#10b981;">✓ Valid YouTube video detected!</span>';
        } else {
            previewFrame.innerHTML = '<div class="zt-preview-dots" id="modal-youtube-dots">...</div>';
            if (hint) hint.innerHTML = url ? '<span style="color:#ef4444;">Please enter a valid YouTube video URL.</span>' : 'Paste any YouTube video link (e.g. watch, share, or shorts link).';
        }
    }

    // Paste from clipboard helper
    async function pasteYoutubeUrl() {
        try {
            if (navigator.clipboard && navigator.clipboard.readText) {
                const text = await navigator.clipboard.readText();
                if (text) {
                    document.getElementById('modal-youtube-url').value = text.trim();
                    updateYoutubePreview();
                }
            } else {
                document.getElementById('modal-youtube-url').focus();
            }
        } catch (e) {
            document.getElementById('modal-youtube-url').focus();
        }
    }

    // Save YouTube Instance (Create or Update)
    async function saveYoutubeInstance() {
        const name = document.getElementById('modal-youtube-instance-name').value.trim();
        const url = document.getElementById('modal-youtube-url').value.trim();

        if (!name) {
            alert('Please enter an instance name.');
            document.getElementById('modal-youtube-instance-name').focus();
            return;
        }

        if (!url) {
            alert('Please enter a YouTube video URL.');
            document.getElementById('modal-youtube-url').focus();
            return;
        }

        const yId = getYoutubeId(url);
        if (!yId) {
            alert('Please enter a valid YouTube video URL.');
            document.getElementById('modal-youtube-url').focus();
            return;
        }

        const payload = {
            app_type: 'youtube',
            name: name,
            url: url,
            _token: '{{ csrf_token() }}'
        };

        const saveBtn = document.getElementById('btn-save-youtube-instance');
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const endpoint = editingYoutubeInstanceId 
                ? `/apps/instances/${editingYoutubeInstanceId}`
                : `/apps/instances`;
            const method = editingYoutubeInstanceId ? 'PUT' : 'POST';

            const response = await fetch(endpoint, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            if (result.success) {
                if (editingYoutubeInstanceId) {
                    const idx = currentYoutubeInstances.findIndex(i => i.id == editingYoutubeInstanceId);
                    if (idx !== -1) currentYoutubeInstances[idx] = result.instance;
                } else {
                    currentYoutubeInstances.unshift(result.instance);
                }

                // Update YouTube badge count
                document.getElementById('badge-youtube-count').textContent = result.count;

                // Render YouTube instances list
                renderYoutubeInstancesList();

                // Play the video in the main TV player
                playYoutubeVideoById(yId);

                // Close modal
                closeYoutubeInstanceModal();
            } else {
                alert(result.message || 'Error saving YouTube instance.');
            }
        } catch (err) {
            console.error('Error saving YouTube instance:', err);
            alert('Network error while saving. Please try again.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save';
        }
    }

    // Delete YouTube Instance
    async function deleteYoutubeInstance(instanceId) {
        if (!confirm('Are you sure you want to delete this YouTube instance?')) {
            return;
        }

        try {
            const response = await fetch(`/apps/instances/${instanceId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            const result = await response.json();
            if (result.success) {
                currentYoutubeInstances = currentYoutubeInstances.filter(i => i.id != instanceId);
                document.getElementById('badge-youtube-count').textContent = result.youtube_count ?? result.count;
                renderYoutubeInstancesList();

                // If remaining instances, play the first one; else fallback demo
                if (currentYoutubeInstances.length > 0) {
                    const nextId = getYoutubeId(currentYoutubeInstances[0].url);
                    if (nextId) playYoutubeVideoById(nextId);
                } else {
                    playYoutubeVideoById('PeonBmeFR8o');
                }
            } else {
                alert(result.message || 'Error deleting instance.');
            }
        } catch (err) {
            console.error('Error deleting instance:', err);
            alert('Failed to delete YouTube instance.');
        }
    }

    // Play specific YouTube instance in the TV Mockup
    function playYoutubeInstance(instanceId) {
        const inst = currentYoutubeInstances.find(i => i.id == instanceId);
        if (!inst || !inst.url) return;
        const yId = getYoutubeId(inst.url);
        if (yId) {
            playYoutubeVideoById(yId);
        }
    }

    function playYoutubeVideoById(videoId) {
        const iframe = document.getElementById('youtube-tv-iframe');
        if (iframe) {
            iframe.src = `https://www.youtube.com/embed/${videoId}?autoplay=1&mute=1&enablejsapi=1`;
        }
    }

    // Render YouTube Instances list in right pane
    function renderYoutubeInstancesList() {
        const emptyView = document.getElementById('youtube-instances-empty-view');
        const listView = document.getElementById('youtube-instances-list-view');

        if (!currentYoutubeInstances || currentYoutubeInstances.length === 0) {
            emptyView.style.display = 'flex';
            listView.style.display = 'none';
            listView.innerHTML = '';
            return;
        }

        emptyView.style.display = 'none';
        listView.style.display = 'flex';

        listView.innerHTML = currentYoutubeInstances.map(inst => `
            <div class="zt-instance-item" id="youtube-instance-item-${inst.id}" data-id="${inst.id}" onclick="playYoutubeInstance(${inst.id})" style="cursor: pointer;">
                <div class="zt-instance-info">
                    <div class="zt-app-icon-wrap" style="background: #fef2f2; width: 28px; height: 28px; flex-shrink: 0;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#dc2626">
                            <path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/>
                            <polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02" fill="#ffffff"/>
                        </svg>
                    </div>
                    <div class="zt-instance-name-wrap">
                        <div class="zt-instance-name">${escapeHtml(inst.name)}</div>
                        <div class="zt-instance-details">${escapeHtml(inst.url ? inst.url.substring(0, 42) : '')}</div>
                    </div>
                </div>
                <div class="zt-instance-actions" onclick="event.stopPropagation()">
                    <button type="button" class="zt-btn-icon" style="color: #059669;" title="Edit Instance" onclick="openEditYoutubeInstanceModal(${inst.id})">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button type="button" class="zt-btn-icon danger" title="Delete Instance" onclick="deleteYoutubeInstance(${inst.id})">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            </div>
        `).join('');
    }

    // =====================================================================
    // CLOCK MODULE LOGIC
    // =====================================================================

    // 3. Render TV Clock Live
    function startTvClock() {
        if (tvClockInterval) clearInterval(tvClockInterval);
        updateTvClock();
        tvClockInterval = setInterval(updateTvClock, 1000);
    }

    function updateTvClock() {
        const now = new Date();
        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const isPm = hours >= 12;
        const ampm = isPm ? 'PM' : 'AM';

        // 12hr format
        hours = hours % 12;
        hours = hours ? hours : 12;
        const hoursStr = String(hours);

        const dayName = daysArr[now.getDay()];
        const dateNum = now.getDate();

        const ampmEl = document.getElementById('tv-clock-ampm');
        const digitsEl = document.getElementById('tv-clock-digits');
        const dayEl = document.getElementById('tv-clock-day');
        const dateNumEl = document.getElementById('tv-clock-date-num');

        if (ampmEl) ampmEl.textContent = ampm;
        if (digitsEl) digitsEl.textContent = `${hoursStr}:${minutes}:${seconds}`;
        if (dayEl) dayEl.textContent = dayName;
        if (dateNumEl) dateNumEl.textContent = dateNum;
    }

    // 4. Modal Live Clock Preview
    function startPreviewClock() {
        if (previewClockInterval) clearInterval(previewClockInterval);
        updateLivePreview();
        previewClockInterval = setInterval(updateLivePreview, 1000);
    }

    function updateLivePreview() {
        const clockType = document.getElementById('modal-clock-type')?.value || 'standard';
        const is12Hr = document.getElementById('modal-12hr')?.checked;
        const showDate = document.getElementById('modal-show-date')?.checked;
        const showSeconds = document.getElementById('modal-show-seconds')?.checked;
        const theme = document.getElementById('modal-theme')?.value || 'light';

        const previewFrame = document.getElementById('modal-preview-frame');
        const liveClockWrap = document.getElementById('modal-live-clock');
        if (!previewFrame || !liveClockWrap) return;

        // Apply theme classes
        previewFrame.className = 'zt-preview-frame theme-' + theme;

        const now = new Date();
        let hours = now.getHours();
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');
        const isPm = hours >= 12;
        const ampm = isPm ? 'PM' : 'AM';

        let displayHours = hours;
        if (is12Hr) {
            displayHours = hours % 12;
            displayHours = displayHours ? displayHours : 12;
        }

        const dayName = daysArr[now.getDay()];
        const dateNum = now.getDate();

        // Render based on clockType
        if (clockType === 'analog') {
            const secDeg = (now.getSeconds() / 60) * 360;
            const minDeg = ((now.getMinutes() + now.getSeconds() / 60) / 60) * 360;
            const hrDeg = (((now.getHours() % 12) + now.getMinutes() / 60) / 12) * 360;

            liveClockWrap.innerHTML = `
                <div class="zt-analog-clock">
                    <div class="zt-analog-center-dot"></div>
                    <div class="zt-analog-hand zt-analog-hour" style="transform: rotate(${hrDeg}deg);"></div>
                    <div class="zt-analog-hand zt-analog-minute" style="transform: rotate(${minDeg}deg);"></div>
                    <div class="zt-analog-hand zt-analog-second" style="transform: rotate(${secDeg}deg); ${showSeconds ? '' : 'display:none;'}"></div>
                </div>
                ${showDate ? `
                    <div class="zt-live-date-col" style="margin-left: 14px;">
                        <span class="zt-live-day">${dayName}</span>
                        <span class="zt-live-date-num">${dateNum}</span>
                    </div>
                ` : ''}
            `;
        } else if (clockType === 'flip') {
            liveClockWrap.innerHTML = `
                ${is12Hr ? `<span class="zt-live-ampm">${ampm}</span>` : ''}
                <div class="zt-flip-group">
                    <div class="zt-flip-card">${String(displayHours).padStart(2, '0')}</div>
                    <span style="font-size: 22px; font-weight: 800;">:</span>
                    <div class="zt-flip-card">${minutes}</div>
                    ${showSeconds ? `
                        <span style="font-size: 22px; font-weight: 800;">:</span>
                        <div class="zt-flip-card">${seconds}</div>
                    ` : ''}
                </div>
                ${showDate ? `
                    <div class="zt-live-divider"></div>
                    <div class="zt-live-date-col">
                        <span class="zt-live-day">${dayName}</span>
                        <span class="zt-live-date-num">${dateNum}</span>
                    </div>
                ` : ''}
            `;
        } else {
            // Standard and Modern
            const timeString = showSeconds 
                ? `${displayHours} : ${minutes} : ${seconds}`
                : `${displayHours} : ${minutes}`;

            liveClockWrap.innerHTML = `
                ${is12Hr ? `<span class="zt-live-ampm" id="preview-ampm">${ampm}</span>` : ''}
                <span class="zt-live-digits" id="preview-digits" style="${clockType === 'modern' ? 'font-family: Inter, sans-serif; font-weight: 600;' : ''}">${timeString}</span>
                ${showDate ? `
                    <div class="zt-live-divider" id="preview-divider"></div>
                    <div class="zt-live-date-col" id="preview-date-col">
                        <span class="zt-live-day">${dayName}</span>
                        <span class="zt-live-date-num">${dateNum}</span>
                    </div>
                ` : ''}
            `;
        }
    }

    // 5. Open Modal to Add Instance
    function openAddInstanceModal() {
        editingInstanceId = null;
        document.getElementById('modal-instance-name').value = 'Untitled clock ' + (currentInstances.length + 1);
        document.getElementById('modal-clock-type').value = 'standard';
        document.getElementById('modal-timezone').value = 'Asia/Calcutta UTC+05:30';
        document.getElementById('modal-12hr').checked = true;
        document.getElementById('modal-show-date').checked = true;
        document.getElementById('modal-show-seconds').checked = true;
        document.getElementById('modal-theme').value = 'light';
        document.getElementById('modal-language').value = 'English';
        document.getElementById('btn-save-instance').textContent = 'Save';

        updateLivePreview();
        document.getElementById('clock-instance-modal').style.display = 'flex';
    }

    // 6. Open Modal to Edit Instance
    function openEditInstanceModal(instanceId) {
        editingInstanceId = instanceId;
        const inst = currentInstances.find(i => i.id == instanceId);
        if (!inst) return;

        document.getElementById('modal-instance-name').value = inst.name || 'Untitled clock';
        document.getElementById('modal-clock-type').value = inst.clock_type || 'standard';
        document.getElementById('modal-timezone').value = inst.timezone || 'Asia/Calcutta UTC+05:30';
        document.getElementById('modal-12hr').checked = !!inst.is_12_hour;
        document.getElementById('modal-show-date').checked = !!inst.show_date;
        document.getElementById('modal-show-seconds').checked = !!inst.show_seconds;
        document.getElementById('modal-theme').value = inst.color_theme || 'light';
        document.getElementById('modal-language').value = inst.language || 'English';
        document.getElementById('btn-save-instance').textContent = 'Save';

        updateLivePreview();
        document.getElementById('clock-instance-modal').style.display = 'flex';
    }

    function closeInstanceModal() {
        document.getElementById('clock-instance-modal').style.display = 'none';
        editingInstanceId = null;
    }

    // 7. Save Clock Instance (Create or Update)
    async function saveInstance() {
        const name = document.getElementById('modal-instance-name').value.trim();
        if (!name) {
            alert('Please enter an instance name.');
            document.getElementById('modal-instance-name').focus();
            return;
        }

        const payload = {
            app_type: 'clock',
            name: name,
            clock_type: document.getElementById('modal-clock-type').value,
            timezone: document.getElementById('modal-timezone').value,
            is_12_hour: document.getElementById('modal-12hr').checked ? 1 : 0,
            show_date: document.getElementById('modal-show-date').checked ? 1 : 0,
            show_seconds: document.getElementById('modal-show-seconds').checked ? 1 : 0,
            color_theme: document.getElementById('modal-theme').value,
            language: document.getElementById('modal-language').value,
            _token: '{{ csrf_token() }}'
        };

        const saveBtn = document.getElementById('btn-save-instance');
        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        try {
            const url = editingInstanceId 
                ? `/apps/instances/${editingInstanceId}`
                : `/apps/instances`;
            const method = editingInstanceId ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            if (result.success) {
                if (editingInstanceId) {
                    const idx = currentInstances.findIndex(i => i.id == editingInstanceId);
                    if (idx !== -1) currentInstances[idx] = result.instance;
                } else {
                    currentInstances.unshift(result.instance);
                }

                document.getElementById('badge-clock-count').textContent = result.clock_count ?? result.count;
                renderInstancesList();
                closeInstanceModal();
            } else {
                alert(result.message || 'Error saving instance.');
            }
        } catch (err) {
            console.error('Error saving instance:', err);
            alert('Network error while saving instance. Please try again.');
        } finally {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Save';
        }
    }

    // 8. Delete Clock Instance
    async function deleteInstance(instanceId) {
        if (!confirm('Are you sure you want to delete this clock instance?')) {
            return;
        }

        try {
            const response = await fetch(`/apps/instances/${instanceId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            const result = await response.json();
            if (result.success) {
                currentInstances = currentInstances.filter(i => i.id != instanceId);
                document.getElementById('badge-clock-count').textContent = result.clock_count ?? result.count;
                renderInstancesList();
            } else {
                alert(result.message || 'Error deleting instance.');
            }
        } catch (err) {
            console.error('Error deleting instance:', err);
            alert('Failed to delete instance.');
        }
    }

    // 9. Render Clock Instances List in right pane
    function renderInstancesList() {
        const emptyView = document.getElementById('instances-empty-view');
        const listView = document.getElementById('instances-list-view');

        if (!currentInstances || currentInstances.length === 0) {
            emptyView.style.display = 'flex';
            listView.style.display = 'none';
            listView.innerHTML = '';
            return;
        }

        emptyView.style.display = 'none';
        listView.style.display = 'flex';

        listView.innerHTML = currentInstances.map(inst => `
            <div class="zt-instance-item" id="instance-item-${inst.id}" data-id="${inst.id}">
                <div class="zt-instance-info">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 15"/>
                    </svg>
                    <div class="zt-instance-name-wrap">
                        <div class="zt-instance-name">${escapeHtml(inst.name)}</div>
                        <div class="zt-instance-details">${capitalize(inst.clock_type)} • ${capitalize(inst.color_theme)} • ${inst.is_12_hour ? '12hr' : '24hr'}</div>
                    </div>
                </div>
                <div class="zt-instance-actions">
                    <button type="button" class="zt-btn-icon" style="color: #059669;" title="Edit Instance" onclick="openEditInstanceModal(${inst.id})">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                        </svg>
                    </button>
                    <button type="button" class="zt-btn-icon danger" title="Delete Instance" onclick="deleteInstance(${inst.id})">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            </div>
        `).join('');
    }

    function capitalize(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
</script>
@endpush
