@extends('layouts.admin')

@section('title', 'Media')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/media-library.css') }}?v={{ file_exists(public_path('css/media-library.css')) ? filemtime(public_path('css/media-library.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/studio-playback.css') }}?v={{ file_exists(public_path('css/studio-playback.css')) ? filemtime(public_path('css/studio-playback.css')) : time() }}">
@endpush

@section('content')
@php
    $maxImageKb = \App\Support\SettingsStore::int('max_image_kb', (int) config('signage.max_image_kb'));
    $maxVideoKb = \App\Support\SettingsStore::int('max_video_kb', (int) config('signage.max_video_kb'));
    $maxUploadKb = max($maxImageKb, $maxVideoKb);
    $maxUploadMb = (int) max(1, ceil($maxUploadKb / 1024));
    $maxVideoMb = (int) max(1, ceil($maxVideoKb / 1024));
    $maxImageMb = (int) max(1, ceil($maxImageKb / 1024));
    $formattedMaxVideo = $maxVideoKb >= 1024 ? round($maxVideoKb / 1024, 1) . ' MB' : $maxVideoKb . ' KB';
    $formattedMaxImage = $maxImageKb >= 1024 ? round($maxImageKb / 1024, 1) . ' MB' : $maxImageKb . ' KB';
@endphp
<div class="zt-split-panels zt-media-split-container">
    {{-- LEFT PANEL: Master Media Table & Controls (Screenshot 1, 2, 3 left side) --}}
    <div class="zt-media-left-pane">
        {{-- Top Action Bar (Screenshot 1 / 2) --}}
        <div class="zt-media-action-bar">
            <div class="zt-media-search-box">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
                <input type="text" id="media-search-input" placeholder="Search By Text" onkeyup="filterMediaTable()">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </div>

            <div class="zt-media-action-buttons">
                {{-- Default state: + UPLOAD MEDIA button --}}
                <div id="media-default-actions" style="display: flex;">
                    @if (auth()->user()->hasPermission('media.manage'))
                        <button type="button" class="zt-btn-upload-media" onclick="openUploadModal()">
                            + UPLOAD MEDIA
                        </button>
                    @endif
                </div>

                {{-- Selected state: Edit & Delete buttons (Screenshot 1 & 3) --}}
                <div id="media-selected-actions" style="display: none; align-items: center; gap: 8px;">
                    <button type="button" class="zt-btn-action-edit" id="btn-edit-selected" onclick="openStudioModalForSelected()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit & Customize
                    </button>
                    <form id="bulk-delete-form" method="POST" action="{{ route('media.bulk-destroy') }}" style="display: inline;">
                        @csrf
                        <div id="bulk-delete-hidden-inputs"></div>
                        <button type="button" class="zt-btn-action-delete" onclick="promptBulkDelete(event)">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            Delete
                        </button>
                    </form>
                    <div class="zt-top-dots-wrap" style="position: relative; display: inline-block;">
                        <button type="button" class="zt-btn-dots-menu" id="media-top-dots-btn" title="More options" onclick="toggleTopDotsMenu(event)">⋮</button>
                        <div class="zt-top-dots-dropdown" id="media-top-dots-dropdown" style="display: none;">
                            <button type="button" class="zt-top-dropdown-item" onclick="openMoveToFolderModal()">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                                </svg>
                                <span>Move To Folder</span>
                            </button>
                            <button type="button" class="zt-top-dropdown-item" onclick="openAddToLayoutModal()">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="3" y1="9" x2="21" y2="9"></line>
                                    <line x1="9" y1="21" x2="9" y2="9"></line>
                                </svg>
                                <span>Add To Layout</span>
                            </button>
                            <button type="button" class="zt-top-dropdown-item" onclick="openAddToPlaylistModal()">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="8" y1="6" x2="21" y2="6"></line>
                                    <line x1="8" y1="12" x2="21" y2="12"></line>
                                    <line x1="8" y1="18" x2="21" y2="18"></line>
                                    <line x1="3" y1="6" x2="3.01" y2="6"></line>
                                    <line x1="3" y1="12" x2="3.01" y2="12"></line>
                                    <line x1="3" y1="18" x2="3.01" y2="18"></line>
                                </svg>
                                <span>Add To Playlist</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sub-Navigation Filter Tabs: ALL | VIDEO | IMAGE | APPS | MORE (Screenshot 1 / 2) --}}
        <div class="zt-media-filter-tabs">
            <button type="button" class="zt-tab-item active" data-type="all" onclick="filterMediaType('all', this)">ALL</button>
            <button type="button" class="zt-tab-item" data-type="video" onclick="filterMediaType('video', this)">VIDEO</button>
            <button type="button" class="zt-tab-item" data-type="image" onclick="filterMediaType('image', this)">IMAGE</button>
        </div>

        {{-- Master Table (Screenshot 1 / 2) --}}
        <div class="zt-media-table-wrap">
            <table class="zt-media-table">
                <colgroup>
                    <col class="zt-media-check-col">
                    <col>
                    <col class="zt-media-type-col">
                    <col class="zt-media-updated-col">
                </colgroup>
                <thead>
                    <tr>
                        <th>
                            <input type="checkbox" id="select-all-media" class="zt-media-cb-main" aria-label="Select all media on this page" onchange="toggleSelectAllMedia(this.checked)">
                        </th>
                        <th>NAME</th>
                        <th>TYPE</th>
                        <th scope="col" aria-sort="descending">
                            <button type="button" id="media-updated-sort" class="zt-table-sort-control">
                                <span>Last Updated</span>
                                <span class="zt-media-sort-arrow" aria-hidden="true">↓</span>
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody id="media-table-body">
                    @forelse ($media as $item)
                        @php
                            $isImg = $item->isImage();
                            $hasVideo = $item->isVideo();
                            $url = $item->playbackUrl();
                            // The PHP development server ignores Range on static files.
                            $previewUrl = $hasVideo && PHP_SAPI === 'cli-server' && str_starts_with($url, '/storage/')
                                ? route('media.preview', ['medium' => $item, 'v' => $item->updated_at?->timestamp], false)
                                : $url;
                            $thumbUrl = $item->isImage() ? $item->previewUrl() : $url;
                            $posterUrl = $hasVideo ? $item->videoPosterUrl() : null;
                            $resolution = ($item->width && $item->height) ? ($item->width . ' × ' . $item->height) : ($hasVideo ? '1728 × 864' : '1920 × 1080');
                            $duration = $item->formattedDuration();
                            if ($duration === '—') {
                                $duration = $hasVideo ? '00:20' : '00:10';
                            }
                            $namedPlaylists = $item->playlistItems
                                ->filter(fn($pi) => $pi->playlist && ! $pi->playlist->is_direct)
                                ->map(fn($pi) => $pi->playlist->name)
                                ->filter()
                                ->unique()
                                ->values()
                                ->toArray();
                            $playlistNames = !empty($namedPlaylists)
                                ? $namedPlaylists
                                : $item->playlistItems->map(fn($pi) => $pi->playlist?->name)->filter()->unique()->values()->toArray();
                            $playlistsCount = count($playlistNames);
                            $hasStudio = (bool) ($item->has_studio ?? false);
                        @endphp
                        <tr class="zt-media-tr" 
                            data-media-id="{{ $item->id }}"
                            data-uuid="{{ $item->uuid }}"
                            data-name="{{ $item->name }}"
                            data-type="{{ strtoupper($item->type) }}"
                            data-type-raw="{{ $item->type }}"
                            data-size="{{ $item->formattedSize() }}"
                            data-created="{{ optional($item->created_at)->format('m/d/y') }}"
                            data-updated="{{ optional($item->updated_at)->diffForHumans() }}"
                            data-duration="{{ $duration }}"
                            data-duration-seconds="{{ $item->duration_seconds }}"
                            data-trim-start="{{ $item->trim_start }}"
                            data-trim-end="{{ $item->trim_end }}"
                            data-is-trimmed="{{ $item->isTrimmed() ? '1' : '0' }}"
                            data-category="{{ $item->category }}"
                            data-description="{{ $item->description }}"
                            data-studio-data="{}"
                            data-studio-data-url="{{ route('media.studio-data', $item, false) }}"
                            data-resolution="{{ $resolution }}"
                            data-codec="{{ $hasVideo ? 'h264' : 'jpeg' }}"
                            data-profile="High"
                            data-framerate="{{ $hasVideo ? '30 f/s' : '—' }}"
                            data-url="{{ $url }}"
                            data-preview-url="{{ $previewUrl }}"
                            data-tags="{{ $item->tags ?: 'Menu, Promo, Digital Signage' }}"
                            data-start-date="{{ $item->start_date ? $item->start_date->format('Y-m-d') : '' }}"
                            data-expiry-date="{{ $item->expiry_date ? $item->expiry_date->format('Y-m-d') : '' }}"
                            data-playlists-count="{{ $playlistsCount }}"
                            data-playlists-json="{{ json_encode($playlistNames) }}"
                            onclick="handleRowClick(event, this)">
                            <td>
                                <input type="checkbox" class="zt-media-cb" value="{{ $item->id }}" onchange="handleCheckboxChange(event, this)">
                            </td>
                            <td>
                                <div class="zt-media-row-cell">
                                    <div class="zt-media-thumb-plate">
                                        @if ($isImg)
                                            <img src="{{ $thumbUrl }}" alt="{{ $item->name }}" class="zt-media-thumb-img" loading="lazy" decoding="async" onerror="this.src='/images/annapoorna-logo.png'">
                                        @else
                                            <div class="zt-video-thumb-wrap">
                                                @if ($posterUrl)
                                                    <img src="{{ $posterUrl }}" alt="" class="zt-media-thumb-img" loading="lazy" decoding="async">
                                                @else
                                                    <img alt="" class="zt-media-thumb-img" decoding="async" data-src="{{ route('media.thumbnail', $item, false) }}?v={{ $item->updated_at?->timestamp }}">
                                                @endif
                                                <span class="zt-thumb-play-overlay">▶</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="zt-media-row-info">
                                        <div class="zt-media-name-txt" title="{{ $item->name }}">{{ $item->name }}</div>
                                        <div class="zt-media-chips-row">
                                            @if ($hasVideo)
                                                @if ($item->isTrimmed())
                                                    <span style="background: #ecfdf5; color: #059669; font-weight: 700; font-size: 10px; padding: 1px 5px; border-radius: 4px; border: 1px solid #bfdbfe;" title="Trimmed duration">✂️ {{ $duration }}</span>
                                                @else
                                                    <span style="background: #f8fafc; color: #64748b; font-weight: 600; font-size: 10px; padding: 1px 5px; border-radius: 4px; border: 1px solid #e2e8f0;">⏱️ {{ $duration }}</span>
                                                @endif
                                            @endif
                                            @if ($item->category)
                                                <span style="background: #f1f5f9; color: #475569; font-size: 10px; padding: 1px 5px; border-radius: 4px; font-weight: 600;">{{ $item->category }}</span>
                                            @endif
                                            @if ($hasStudio)
                                                <span style="background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; border-radius: 4px; padding: 1px 4px; font-size: 10px; font-weight: 700;">Studio</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="zt-type-txt">{{ strtoupper($item->type) }}</span>
                            </td>
                            <td>
                                {{ optional($item->updated_at)->diffForHumans() }}
                            </td>
                        </tr>
                    @empty
                        <tr id="media-empty-row">
                            <td colspan="4" class="zt-media-empty-table">
                                <div class="zt-empty-icon-wrap">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                </div>
                                <div class="zt-empty-title">No Media Present</div>
                                <div class="zt-empty-desc">Upload photos and videos to start creating playlists and assigning screens.</div>
                                @if (auth()->user()->hasPermission('media.manage'))
                                    <button type="button" class="zt-btn-upload-media" style="margin-top: 12px;" onclick="openUploadModal()">
                                        + UPLOAD MEDIA
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <nav id="media-pagination" class="pager zt-media-pagination" aria-label="Media Library pages" hidden>
            <button type="button" id="media-previous-page" aria-label="Previous page">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <span id="media-page-number" aria-live="polite"></span>
            <button type="button" id="media-next-page" aria-label="Next page">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </nav>
    </div>

    {{-- RIGHT PANEL: Detail Inspector (Screenshots 1, 2, 3 right side) --}}
    <div class="zt-media-right-pane">
        {{-- STATE 1: No Media Selected (Screenshot 2 right side) --}}
        <div id="inspector-state-empty" class="zt-inspector-empty-view">
            <div class="zt-media-empty-heading">
                <div class="zt-empty-svg-wrap">
                    <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5">
                        <rect x="3" y="3" width="15" height="15" rx="2"/>
                        <polyline points="7 15 11 11 16 16"/>
                        <circle cx="8" cy="8" r="1.5"/>
                        <path d="M7 21h12a2 2 0 0 0 2-2V7" stroke-dasharray="2 2"/>
                    </svg>
                </div>
                <h3 class="zt-empty-heading">No Media Selected</h3>
            </div>
            <div class="zt-media-empty-message">
                <div class="zt-empty-box-callout">
                    Select a media to view more information.
                </div>
            </div>
        </div>

        {{-- STATE 2: Single Media Selected (Screenshot 1 right side) --}}
        <div id="inspector-state-single" class="zt-inspector-single-view" style="display: none;">
            {{-- Inspector Header --}}
            <div class="zt-ins-header">
                <div class="zt-ins-title-row">
                    <h3 class="zt-ins-title" id="single-ins-title">Chat Menu.mp4</h3>
                    <div style="position: relative; display: inline-block;">
                        <button type="button" class="zt-ins-menu-btn" id="ins-dots-btn" title="Options" onclick="toggleInsDotsMenu(event)">⋮</button>
                        <div class="zt-ins-dots-dropdown" id="ins-dots-dropdown" style="display: none;">
                            <button type="button" class="zt-ins-dropdown-item" onclick="openStudioModalForSelected()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#475569" stroke-width="2">
                                    <path d="M12 20h9"></path>
                                    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
                                </svg>
                                <span>Edit</span>
                            </button>
                            <button type="button" class="zt-ins-dropdown-item danger" onclick="deleteCurrentInspectorMedia()">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="2">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                                <span>Delete</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="zt-ins-sub-row">
                    <div class="zt-ins-tags">
                        <span class="zt-tag-label">TAGS</span>
                    </div>
                    <div class="zt-ins-type-pill">
                        <span class="zt-type-label">MEDIA TYPE</span>
                        <strong class="zt-type-val" id="single-ins-type">VIDEO</strong>
                    </div>
                </div>
            </div>

            {{-- Large Preview Section --}}
            <div class="zt-ins-preview-wrap">
                <div class="zt-ins-preview-box" style="position: relative; overflow: hidden;">
                    <div class="zt-ins-badge-overlay" id="single-ins-badge">HD</div>
                    <div id="single-preview-media-container" class="zt-preview-media-container" style="position: relative; width: 100%; height: 100%;">
                        {{-- Video or Image injected here --}}
                    </div>
                    <div id="single-preview-overlays" class="stage-overlays-container" style="position: absolute; inset: 0; pointer-events: none; overflow: hidden;"></div>
                </div>
                <div class="zt-ins-replace-row" style="display: flex; gap: 8px; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <button type="button" class="zt-replace-btn" onclick="openStudioModalForSelected()" style="background: #059669; color: #ffffff; border-color: #059669; font-weight: 700;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            EDIT & CUSTOMIZE
                        </button>
                        <button type="button" class="zt-replace-btn" onclick="openReplaceModal()">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                            REPLACE
                        </button>
                    </div>
                    <span class="zt-replace-caption" id="single-ins-caption"></span>
                </div>
            </div>

            {{-- Inspector Sub-Tabs: PROPERTIES | ASSOCIATED WITH | CONDITION EXPRESSION --}}
            <div class="zt-ins-tabs-row">
                <button type="button" class="zt-ins-tab-btn active" data-subtab="properties" onclick="switchInspectorSubtab('properties')">PROPERTIES</button>
                <button type="button" class="zt-ins-tab-btn" data-subtab="associated" onclick="switchInspectorSubtab('associated')">ASSOCIATED WITH</button>
            </div>

            {{-- Sub-Tab 1: Properties --}}
            <div id="ins-pane-properties" class="zt-ins-pane active">
                {{-- Media Lifespan --}}
                <div class="zt-ins-section-group">
                    <h4 class="zt-ins-section-title">Media Lifespan:</h4>
                    <div class="zt-lifespan-grid">
                        <div class="zt-lifespan-field">
                            <label>Start Date (optional):</label>
                            <div class="zt-date-input-wrap">
                                <input type="date" id="single-ins-start-date" class="zt-date-input" onchange="updateLifespan(this.value, null)">
                            </div>
                        </div>
                        <div class="zt-lifespan-field">
                            <label>Expiry Date (optional):</label>
                            <div class="zt-date-input-wrap">
                                <input type="date" id="single-ins-expiry-date" class="zt-date-input" onchange="updateLifespan(null, this.value)">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- File Properties List --}}
                <div class="zt-ins-section-group">
                    <h4 class="zt-ins-section-title">File Properties:</h4>
                    <div class="zt-file-props-list">
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Size:</span>
                            <strong class="zt-prop-val" id="single-prop-size">2.73 MB</strong>
                        </div>
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Created On:</span>
                            <span class="zt-prop-val" id="single-prop-created">10/10/26</span>
                        </div>
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Last Updated:</span>
                            <span class="zt-prop-val" id="single-prop-updated">3 days ago</span>
                        </div>
                        <div class="zt-prop-row" id="single-row-duration">
                            <span class="zt-prop-label">Duration:</span>
                            <span class="zt-prop-val" id="single-prop-duration">20 sec</span>
                        </div>
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Resolution:</span>
                            <span class="zt-prop-val" id="single-prop-res">1728 × 864</span>
                        </div>
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Codec:</span>
                            <span class="zt-prop-val" id="single-prop-codec">h264</span>
                        </div>
                        <div class="zt-prop-row">
                            <span class="zt-prop-label">Profile:</span>
                            <span class="zt-prop-val" id="single-prop-profile">High</span>
                        </div>
                        <div class="zt-prop-row" id="single-row-framerate">
                            <span class="zt-prop-label">FrameRate:</span>
                            <span class="zt-prop-val" id="single-prop-fps">30 f/s</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sub-Tab 2: Associated With --}}
            <div id="ins-pane-associated" class="zt-ins-pane" style="display: none;">
                <div class="zt-ins-section-group">
                    <h4 class="zt-ins-section-title">Playlists Using this Media (<span id="single-associated-count">0</span>):</h4>
                    <div id="single-associated-list" class="zt-associated-list">
                        {{-- Injected dynamically --}}
                    </div>
                </div>
            </div>


        </div>

        {{-- STATE 3: Multiple Media Selected (Screenshot 3 right side) --}}
        <div id="inspector-state-multi" class="zt-inspector-multi-view" style="display: none;">
            {{-- Multi Header with solid blue background --}}
            <div class="zt-multi-blue-header">
                <span class="zt-multi-title" id="multi-selected-heading">3 Media Selected</span>
                <span class="zt-multi-dots">⋮</span>
            </div>

            {{-- Subheader row: MEDIA NAME | MEDIA TYPE --}}
            <div class="zt-multi-subhead">
                <span>MEDIA NAME</span>
                <span style="text-align: right;">MEDIA TYPE</span>
            </div>

            {{-- Accordion List of Selected Media Items --}}
            <div class="zt-multi-accordion-list" id="multi-accordion-container">
                {{-- Injected dynamically via JS --}}
            </div>
        </div>
    </div>
</div>

{{-- MEDIA STUDIO MODAL (Upload & Customize in one seamless step, without Proceed button) --}}
<div id="media-studio-modal" class="zt-modal-backdrop" style="display: none; position: fixed; inset: 0; background: #090e1c; z-index: 9999; align-items: stretch; justify-content: stretch; padding: 0; overflow: hidden;">
    <div class="zt-studio-modal-box">
        <!-- Minimal Sleek Studio Topbar (Removes old bulky header & banner, lifts video up) -->
        <div class="studio-compact-topbar">
            <div class="studio-topbar-left">
                <button type="button" class="btn-studio-back" onclick="closeStudioModal()" title="Back to Media Library (Discard changes)">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    <span>← Back to Media</span>
                </button>
                <span class="studio-topbar-pill">🎬 STUDIO</span>
                <span id="file-banner-name" class="studio-topbar-filename">sample_showcase_video.mp4</span>
                <span id="file-banner-size" style="display: none;"></span>
                <span id="file-banner-type" style="display: none;"></span>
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
                <button type="button" class="btn-studio-preview" onclick="previewBroadcastModal()" title="Preview Broadcast">
                    <span>📺</span> Preview
                </button>
                <button type="submit" form="media-studio-form" class="btn-studio-save">
                    <span>💾</span> Save
                </button>
                <button type="button" class="zt-studio-close-btn" onclick="closeStudioModal()" title="Back to Media Library">✕</button>
            </div>
        </div>

        <form id="media-studio-form" method="POST" action="{{ route('media.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="input-method-spoof" name="_method" value="POST" disabled>
            <input type="hidden" id="input-trim-start" name="trim_start" value="">
            <input type="hidden" id="input-trim-end" name="trim_end" value="">
            <input type="hidden" id="input-studio-data" name="studio_data" value='{"layers":[]}'>
            <input type="hidden" id="input-composite-image" name="composite_image_data" value="">

            <!-- Top File Upload / Dropzone Card (Visible only when no file is active) -->
            <label id="studio-dropzone" for="media-file-input" class="studio-dropzone-card" style="display: none; cursor: pointer;">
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
                    <span class="dropzone-badge">VIDEO MAX {{ $formattedMaxVideo }} · IMAGE MAX {{ $formattedMaxImage }}</span>
                </div>
            </label>

            <input id="media-file-input" name="file" type="file" accept=".jpg,.jpeg,.png,.webp,.mp4,.webm,.mov,.gif,image/jpeg,image/png,image/webp,video/mp4,video/webm" style="position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; z-index: -1;">

            <!-- Hidden dummy file banner for JS compatibility -->
            <div id="studio-file-banner" style="display: none !important;"></div>

            <!-- Inline Media Studio Workspace (Reveals immediately upon upload or when editing) -->
            <div id="media-studio-workspace" style="display: none;">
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
                                    <span id="time-main-counter" class="time-main-counter">00:00</span>
                                    <span id="time-secondary-tag" class="time-secondary-tag">(clip: 00:00)</span>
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

                    <!-- Middle Column: Tool Settings Panel (Tab Panes) -->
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
                            <!-- Clip trim lives on the timeline under the video. This tab is transform, animation, and adjust only. -->
                            <div id="tab-trim-controls-card" class="trim-controls-master-card" hidden>
                                <div class="trim-card-header">
                                    <span class="trim-card-label">✂️ Video Clip Trimming</span>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <button type="button" class="btn-trim-back-secondary" onclick="closeStudioModal()" title="Back to Media Library">← Back to Media</button>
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
                                    <button type="button" class="btn-trim-discard" onclick="closeStudioModal()" title="Back to Media Library (Discard changes)">
                                        Discard Changes & Exit
                                    </button>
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
                                <label for="studio-input-name">Title / Headline</label>
                                <input id="studio-input-name" name="name" class="studio-input" required placeholder="e.g. Special Dosa Showcase">
                            </div>
                            <div class="studio-field-group">
                                <label for="category">Category</label>
                                <select id="category" name="category" class="studio-select">
                                    <option value="Food & Nutrition">🥗 Food & Nutrition (Enables Calorie Counter)</option>
                                    <option value="Promotions & Offers">🏷️ Promotions & Offers</option>
                                    <option value="Menu Highlights">🍽️ Menu Highlights</option>
                                    <option value="Announcements">📢 Announcements</option>
                                    <option value="General" selected>📁 General</option>
                                </select>
                            </div>
                            <div class="studio-field-group">
                                <label for="status">Initial Status</label>
                                <select id="status" name="status" class="studio-select">
                                    <option value="active" selected>Active (Ready to Display)</option>
                                    <option value="inactive">Inactive (Draft)</option>
                                </select>
                            </div>
                            <div class="studio-field-group">
                                <label for="tags">Tags</label>
                                <input id="tags" name="tags" class="studio-input" placeholder="e.g. food, promo, video, 2026">
                            </div>
                            <div class="studio-field-group">
                                <label for="description">Description / Notes</label>
                                <textarea id="description" name="description" class="studio-textarea" rows="3" placeholder="Brief description of the media asset..."></textarea>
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
                        <button type="button" class="studio-tab-btn studio-vnav-btn" data-tab="calories" title="Calories Nutrition Card">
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
</div>

{{-- BROADCAST PREVIEW SIMULATION MODAL --}}
<div id="broadcast-preview-modal" class="zt-modal-backdrop" style="display: none;" onclick="if (event.target === this) closeBroadcastModal()">
    <button type="button" class="broadcast-preview-close" onclick="closeBroadcastModal()" title="Close preview">✕ Close</button>
    <div class="broadcast-preview-shell" onclick="event.stopPropagation()">
        <div class="broadcast-preview-title">
            <span>📺</span>
            <strong>LIVE TV SIGNAGE PREVIEW</strong>
            <span class="broadcast-on-air">ON AIR</span>
        </div>
        <div id="broadcast-preview-frame">
            <video id="broadcast-video" autoplay playsinline></video>
            <img id="broadcast-image" alt="">
            <div id="broadcast-overlays" class="stage-overlays-container"></div>
        </div>
    </div>
</div>

{{-- UPLOAD MEDIA MODAL (library upload, then optional Studio edit) --}}
<div id="upload-media-modal" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box">
        <div id="upload-media-form-pane">
            <h3 class="zt-upload-modal-title">UPLOAD MEDIA</h3>
            <div class="zt-dropzone-box" id="library-upload-dropzone" onclick="document.getElementById('library-upload-file-input').click()">
                <input type="file" id="library-upload-file-input" style="display: none;" accept="image/*,video/*,.jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,.mov" onchange="handleLibraryFileChosen(this.files)">
                <div class="zt-dropzone-icon">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </div>
                <div class="zt-dropzone-text" id="library-upload-prompt">
                    Drag and drop a video or image here, or
                    <span class="zt-dropzone-link">browse your computer</span>
                </div>
                <div style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 6px; justify-content: center;">
                    <span class="zt-upload-type-chip">MP4</span>
                    <span class="zt-upload-type-chip">WEBM</span>
                    <span class="zt-upload-type-chip">MOV</span>
                    <span class="zt-upload-type-chip">JPEG</span>
                    <span class="zt-upload-type-chip">PNG</span>
                    <span class="zt-upload-type-chip">WEBP</span>
                    <span class="zt-upload-type-chip">VIDEO MAX {{ $formattedMaxVideo }} · IMAGE MAX {{ $formattedMaxImage }}</span>
                </div>
            </div>

            <div id="upload-chosen-file" class="zt-chosen-file-plate" style="display: none;">
                <div class="zt-file-preview-thumb" id="upload-chosen-icon">📁</div>
                <div class="zt-file-meta">
                    <span class="zt-file-name-text" id="upload-chosen-name"></span>
                    <span class="zt-file-size-text" id="upload-chosen-size"></span>
                </div>
                <button type="button" class="zt-file-remove-btn" onclick="clearLibraryUploadFile()" title="Remove file">✕</button>
            </div>

            <div style="margin-top: 14px;">
                <label for="library-upload-name" style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Media name</label>
                <input type="text" id="library-upload-name" class="sa-select" maxlength="150" placeholder="Display name in the library" style="width: 100%;">
            </div>

            <div id="upload-progress-wrap" style="display: none; margin-top: 14px;">
                <div style="display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 4px; color: #475569;">
                    <span>Uploading...</span>
                    <span id="upload-progress-percent">0%</span>
                </div>
                <div style="background: #e2e8f0; border-radius: 999px; height: 6px; overflow: hidden;">
                    <div id="upload-progress-bar" style="background: #059669; width: 0%; height: 100%; transition: width .15s ease;"></div>
                </div>
            </div>

            <div id="upload-error" style="display: none; margin-top: 12px; padding: 8px 12px; border-radius: 6px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; font-size: 12px;"></div>

            <div class="zt-upload-modal-actions">
                <button type="button" class="zt-btn-modal-cancel" id="btn-cancel-library-upload" onclick="closeUploadModal()">Cancel</button>
                <button type="button" class="zt-btn-modal-upload" id="btn-submit-library-upload" onclick="submitLibraryUpload()" disabled>Upload</button>
            </div>
        </div>

        <div id="upload-media-success-pane" style="display: none; text-align: center;">
            <div class="zt-upload-success-mark">✓</div>
            <h3 class="zt-upload-modal-title" style="margin-bottom: 8px;">MEDIA UPLOADED</h3>
            <p id="upload-success-copy" style="margin: 0 0 6px; font-size: 14px; font-weight: 700; color: #0f172a;"></p>
            <p style="margin: 0; font-size: 13px; color: #64748b; line-height: 1.5;">The file is in your media library. Open Studio when you want to trim, crop, or add overlays.</p>
            <div class="zt-upload-modal-actions" style="justify-content: center;">
                <a id="upload-back-library" class="zt-btn-modal-cancel" href="{{ route('media.index', [], false) }}" onclick="return finishLibraryUpload(false, event)">Back to Library</a>
                <a id="upload-edit-studio" class="zt-btn-modal-upload" href="{{ route('media.index', [], false) }}" onclick="return finishLibraryUpload(true, event)">Edit in Studio</a>
            </div>
        </div>
    </div>
</div>

{{-- REPLACE MEDIA MODAL --}}
<div id="replace-media-modal" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box">
        <h3 class="zt-upload-modal-title">REPLACE MEDIA FILE</h3>
        <form id="media-replace-form" method="POST" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="name" id="replace-media-name-hidden" value="">
            <input type="hidden" name="status" value="active">

            <div class="zt-dropzone-box" onclick="document.getElementById('replace-file-input').click()">
                <input type="file" name="file" id="replace-file-input" style="display: none;" onchange="handleReplaceFileChosen(this.files)" accept="image/*,video/*" required>
                <div class="zt-dropzone-icon">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="1.8"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                </div>
                <div class="zt-dropzone-text" id="replace-text-prompt">
                    Select a new media file to replace this content
                    <span class="zt-dropzone-link">browse local machine</span>
                </div>
            </div>

            <div class="zt-upload-modal-actions">
                <button type="button" class="zt-btn-modal-cancel" onclick="closeReplaceModal()">Cancel</button>
                <button type="submit" class="zt-btn-modal-upload" id="btn-submit-replace" disabled>Replace</button>
            </div>
        </form>
    </div>
</div>

{{-- EDIT MEDIA METADATA MODAL --}}
<div id="edit-media-modal" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box" style="max-width: 480px;">
        <h3 class="zt-upload-modal-title">EDIT MEDIA DETAILS</h3>
        <form id="edit-metadata-form" method="POST" action="">
            @csrf
            @method('PUT')
            <div style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Media Name</label>
                <input type="text" name="name" id="edit-input-name" class="sa-select" required style="width: 100%;">
            </div>
            <div style="margin-bottom: 14px;">
                <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Tags</label>
                <input type="text" name="tags" id="edit-input-tags" class="sa-select" placeholder="e.g. Menu, Lunch, Promo" style="width: 100%;">
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Start Date</label>
                    <input type="date" name="start_date" id="edit-input-start" class="sa-select" style="width: 100%;">
                </div>
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 4px;">Expiry Date</label>
                    <input type="date" name="expiry_date" id="edit-input-expiry" class="sa-select" style="width: 100%;">
                </div>
            </div>
            <input type="hidden" name="status" id="edit-input-status" value="active">
            <div class="zt-upload-modal-actions">
                <button type="button" class="zt-btn-modal-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="zt-btn-modal-upload">Save Changes</button>
            </div>
        </form>
    </div>
</div>

{{-- MOVE TO FOLDER MODAL (Screenshot 1 Option 1) --}}
<div id="modal-move-folder" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box" style="max-width: 440px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 class="zt-upload-modal-title" style="margin: 0; text-align: left;">📁 MOVE TO FOLDER</h3>
            <button type="button" onclick="closeMoveToFolderModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">✕</button>
        </div>
        <form id="form-move-folder" onsubmit="submitMoveToFolder(event)">
            @csrf
            <div style="margin-bottom: 14px;">
                <div style="font-size: 12.5px; color: #475569; margin-bottom: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px;">
                    Moving <strong id="move-folder-count" style="color: #059669;">1</strong> selected media item(s).
                </div>
                @if (!empty($existingFolders))
                    <div style="margin-bottom: 10px;">
                        <label style="font-size: 12px; font-weight: 600; color: #64748b; display: block; margin-bottom: 4px;">Choose Existing Folder</label>
                        <select id="select-existing-folder" class="sa-select" style="width: 100%;" onchange="if(this.value) document.getElementById('input-custom-folder').value = this.value;">
                            <option value="">-- Select Existing Folder --</option>
                            @foreach ($existingFolders as $f)
                                <option value="{{ $f }}">{{ $f }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label style="font-size: 12px; font-weight: 600; color: #64748b; display: block; margin-bottom: 4px;">Or Enter Folder Name</label>
                    <input type="text" id="input-custom-folder" class="sa-select" placeholder="e.g. Menu Items, Promos, Breakfast" style="width: 100%;" required>
                </div>
            </div>
            <div class="zt-upload-modal-actions" style="margin-top: 18px;">
                <button type="button" class="zt-btn-modal-cancel" onclick="closeMoveToFolderModal()">Cancel</button>
                <button type="submit" class="zt-btn-modal-upload" id="btn-submit-move-folder">Move</button>
            </div>
        </form>
    </div>
</div>

{{-- ADD TO LAYOUT MODAL (Screenshot 1 Option 2) --}}
<div id="modal-add-to-layout" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box" style="max-width: 480px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 class="zt-upload-modal-title" style="margin: 0; text-align: left;">▤ ADD TO LAYOUT</h3>
            <button type="button" onclick="closeAddToLayoutModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">✕</button>
        </div>
        <form id="form-add-to-layout" onsubmit="submitAddToLayout(event)">
            @csrf
            <div style="margin-bottom: 16px;">
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 12.5px; color: #166534;">
                    Adding <strong id="layout-media-count" style="color: #15803d;">1</strong> media item(s) to the chosen layout's content zone.
                </div>
                <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 6px;">Select Target Layout</label>
                <select id="select-target-layout" class="sa-select" style="width: 100%;" required>
                    <option value="">-- Choose Layout --</option>
                    @foreach ($layouts as $lay)
                        <option value="{{ $lay->id }}">{{ $lay->name }} ({{ strtoupper($lay->orientation ?? 'Landscape') }})</option>
                    @endforeach
                </select>
            </div>
            <div class="zt-upload-modal-actions" style="margin-top: 18px;">
                <button type="button" class="zt-btn-modal-cancel" onclick="closeAddToLayoutModal()">Cancel</button>
                <button type="submit" class="zt-btn-modal-upload" id="btn-submit-add-layout" style="background: #16a34a;">Add to Layout</button>
            </div>
        </form>
    </div>
</div>

{{-- ADD TO PLAYLIST MODAL (Screenshot 1 Option 3) --}}
<div id="modal-add-to-playlist" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box" style="max-width: 480px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <h3 class="zt-upload-modal-title" style="margin: 0; text-align: left;">▶ ADD TO PLAYLIST</h3>
            <button type="button" onclick="closeAddToPlaylistModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">✕</button>
        </div>
        <form id="form-add-to-playlist" onsubmit="submitAddToPlaylist(event)">
            @csrf
            <div style="margin-bottom: 16px;">
                <div style="background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 12.5px; color: #047857;">
                    Adding <strong id="playlist-media-count" style="color: #059669;">1</strong> media item(s) to playlist.
                </div>
                <label style="font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 6px;">Select Target Playlist</label>
                <select id="select-target-playlist" class="sa-select" style="width: 100%;" required>
                    <option value="">-- Choose Playlist --</option>
                    @foreach ($playlists as $pl)
                        <option value="{{ $pl->id }}">{{ $pl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="zt-upload-modal-actions" style="margin-top: 18px;">
                <button type="button" class="zt-btn-modal-cancel" onclick="closeAddToPlaylistModal()">Cancel</button>
                <button type="submit" class="zt-btn-modal-upload" id="btn-submit-add-playlist" style="background: #059669;">Add to Playlist</button>
            </div>
        </form>
    </div>
</div>

{{-- DELETE CONFIRMATION MODAL --}}
<div id="modal-delete-confirm" class="zt-modal-backdrop" style="display: none;">
    <div class="zt-upload-modal-box zt-delete-confirm-dialog">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="zt-upload-modal-title" style="margin: 0; text-align: left; display: flex; align-items: center; gap: 7px; color: #059669;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                <span id="modal-delete-title">DELETE MEDIA</span>
            </h3>
            <button type="button" onclick="closeDeleteConfirmModal()" style="background: none; border: none; font-size: 20px; color: #94a3b8; cursor: pointer;">✕</button>
        </div>

        <div id="modal-delete-body" tabindex="0" role="region" aria-label="Media deletion details">
            <div id="modal-delete-prompt-text" style="font-size: 13.5px; color: #334155; line-height: 1.5;">
                Are you sure you want to delete this media?
            </div>

            {{-- Warning Box if present in playlists --}}
            <div id="modal-delete-playlist-warning" style="display: none; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 8px; padding: 12px 14px; margin-top: 14px;">
                <div style="font-size: 12.5px; color: #047857; font-weight: 600; margin-bottom: 6px;">
                    ⚠️ <span id="modal-delete-playlist-msg">This media is present in the following playlist(s):</span>
                </div>
                <div id="modal-delete-playlists-list" style="display: flex; flex-wrap: wrap; gap: 6px;"></div>
            </div>

        </div>

        <div class="zt-upload-modal-actions">
            <button type="button" class="zt-btn-modal-cancel" onclick="closeDeleteConfirmModal()">Cancel</button>
            <button type="button" id="btn-confirm-delete" class="zt-btn-modal-upload" style="background: #059669;" onclick="executeConfirmedDelete()">Delete</button>
        </div>
    </div>
</div>


<script src="{{ asset('js/studio-stage.js') }}?v={{ file_exists(public_path('js/studio-stage.js')) ? filemtime(public_path('js/studio-stage.js')) : time() }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var tableBody = document.getElementById('media-table-body');
    var rows = Array.from(tableBody.querySelectorAll('.zt-media-tr'));
    var updatedSortButton = document.getElementById('media-updated-sort');
    var updatedSortHeader = updatedSortButton.closest('th');
    var updatedSortArrow = updatedSortButton.querySelector('.zt-media-sort-arrow');
    var selectAllMain = document.getElementById('select-all-media');
    var currentFilterType = 'all';
    var pageSize = 20;
    var currentPage = 1;
    var pageRows = [];
    var pagination = document.getElementById('media-pagination');
    var previousPage = document.getElementById('media-previous-page');
    var nextPage = document.getElementById('media-next-page');
    var pageNumber = document.getElementById('media-page-number');

    // Inspector States
    var stateEmpty = document.getElementById('inspector-state-empty');
    var stateSingle = document.getElementById('inspector-state-single');
    var stateMulti = document.getElementById('inspector-state-multi');

    // Single Inspector Elements
    var singleTitle = document.getElementById('single-ins-title');
    var singleType = document.getElementById('single-ins-type');
    var singleBadge = document.getElementById('single-ins-badge');
    var singlePreviewContainer = document.getElementById('single-preview-media-container');
    var singleCaption = document.getElementById('single-ins-caption');
    var singlePropSize = document.getElementById('single-prop-size');
    var singlePropCreated = document.getElementById('single-prop-created');
    var singlePropUpdated = document.getElementById('single-prop-updated');
    var singlePropDuration = document.getElementById('single-prop-duration');
    var singleRowDuration = document.getElementById('single-row-duration');
    var singlePropRes = document.getElementById('single-prop-res');
    var singlePropCodec = document.getElementById('single-prop-codec');
    var singlePropProfile = document.getElementById('single-prop-profile');
    var singlePropFps = document.getElementById('single-prop-fps');
    var singleRowFps = document.getElementById('single-row-framerate');
    var singleStartDate = document.getElementById('single-ins-start-date');
    var singleExpiryDate = document.getElementById('single-ins-expiry-date');
    var singleAssociatedCount = document.getElementById('single-associated-count');
    var singleAssociatedList = document.getElementById('single-associated-list');

    // Multi Inspector Elements
    var multiHeading = document.getElementById('multi-selected-heading');
    var multiAccordionContainer = document.getElementById('multi-accordion-container');
    var selectedCards = new Map();
    var expandedCard = null;
    var thumbnailSources = new WeakMap();
    var thumbnailObserver = 'IntersectionObserver' in window
        ? new IntersectionObserver(function (entries, observer) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                observer.unobserve(entry.target);
                loadCardVideoThumbnail(entry.target);
            });
        }, { root: multiAccordionContainer })
        : null;

    // Top action bar elements
    var defaultActions = document.getElementById('media-default-actions');
    var selectedActions = document.getElementById('media-selected-actions');
    var editSelected = document.getElementById('btn-edit-selected');
    var bulkDeleteHidden = document.getElementById('bulk-delete-hidden-inputs');

    window.updateMediaSelectionView = function () {
        var checkedBoxes = pageRows.map(function (row) {
            return row.querySelector('.zt-media-cb');
        }).filter(function (checkbox) {
            return checkbox.checked;
        });
        var count = checkedBoxes.length;

        selectAllMain.checked = count > 0 && count === pageRows.length;
        selectAllMain.indeterminate = count > 0 && count < pageRows.length;
        selectAllMain.disabled = pageRows.length === 0;
        editSelected.style.display = count === 1 ? '' : 'none';

        // Highlight selected rows
        rows.forEach(function (r) {
            var cb = r.querySelector('.zt-media-cb');
            if (cb && cb.checked) {
                r.classList.add('selected');
            } else {
                r.classList.remove('selected');
            }
        });

        // Top Action bar switch
        if (count > 0) {
            defaultActions.style.display = 'none';
            selectedActions.style.display = 'flex';

            // Populate bulk delete form
            bulkDeleteHidden.innerHTML = '';
            checkedBoxes.forEach(function (cb) {
                var inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'media_ids[]';
                inp.value = cb.value;
                bulkDeleteHidden.appendChild(inp);
            });
        } else {
            defaultActions.style.display = 'flex';
            selectedActions.style.display = 'none';
        }

        // Inspector 3 states (Screenshot 1, 2, 3)
        if (count < 2) {
            closeExpandedMedia();
            selectedCards.forEach(stopObservingThumbnail);
            selectedCards.clear();
            multiAccordionContainer.replaceChildren();
        }
        if (count === 0) {
            // State 1: No media selected
            stateEmpty.style.display = 'flex';
            stateSingle.style.display = 'none';
            stateMulti.style.display = 'none';
            clearInspectorPreview();
        } else if (count === 1) {
            // State 2: Single media selected
            stateEmpty.style.display = 'none';
            stateSingle.style.display = 'flex';
            stateMulti.style.display = 'none';

            var row = checkedBoxes[0].closest('.zt-media-tr');
            populateSingleInspector(row);
        } else {
            // State 3: Multiple media selected
            stateEmpty.style.display = 'none';
            if (!expandedCard) stateSingle.style.display = 'none';
            stateMulti.style.display = 'flex';

            multiHeading.textContent = count + ' Media Selected';
            if (!expandedCard) clearInspectorPreview();
            updateMultiAccordion(checkedBoxes);
        }
    };

    var studioRequests = new WeakMap();

    window.loadMediaStudioData = function (row) {
        if (!row.dataset.studioDataUrl) {
            try { return Promise.resolve(JSON.parse(row.dataset.studioData || '{}')); }
            catch (e) { return Promise.resolve({ layers: [] }); }
        }

        if (row._studioDataCache) {
            return Promise.resolve(row._studioDataCache);
        }

        if (!studioRequests.has(row)) {
            var request = fetch(row.dataset.studioDataUrl, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Could not load media studio data');
                    return response.json();
                })
                .then(function (data) {
                    var studio = data && typeof data === 'object' ? data : { layers: [] };
                    if (studio.imageAdjust && studio.imageAdjust.croppedData) {
                        delete studio.imageAdjust.croppedData;
                    }
                    row._studioDataCache = studio;
                    row.setAttribute('data-studio-data', JSON.stringify(studio));
                    return studio;
                })
                .finally(function () {
                    studioRequests.delete(row);
                });
            studioRequests.set(row, request);
        }

        return studioRequests.get(row);
    };

    function populateSingleInspector(row) {
        if (!row) return;
        var id = row.getAttribute('data-media-id');
        var name = row.getAttribute('data-name');
        var type = row.getAttribute('data-type');
        var typeRaw = row.getAttribute('data-type-raw');
        var size = row.getAttribute('data-size');
        var created = row.getAttribute('data-created');
        var updated = row.getAttribute('data-updated');
        var duration = row.getAttribute('data-duration');
        var res = row.getAttribute('data-resolution');
        var codec = row.getAttribute('data-codec');
        var profile = row.getAttribute('data-profile');
        var fps = row.getAttribute('data-framerate');
        var url = row.dataset.previewUrl || row.dataset.url;
        var startDate = row.getAttribute('data-start-date');
        var expiryDate = row.getAttribute('data-expiry-date');
        var plCount = row.getAttribute('data-playlists-count') || '0';
        var plNames = [];
        try { plNames = JSON.parse(row.getAttribute('data-playlists-json') || '[]'); } catch (e) {}

        singleTitle.textContent = name;
        singleType.textContent = type;
        singleBadge.textContent = typeRaw === 'video' ? 'HD' : '4K';
        singleBadge.style.background = typeRaw === 'video' ? '#ea580c' : '#16a34a';

        var trimStart = parseFloat(row.getAttribute('data-trim-start') || 0);
        var trimEnd = parseFloat(row.getAttribute('data-trim-end') || 0);
        var isTrimmed = row.getAttribute('data-is-trimmed') === '1';
        var studioData = row._studioDataCache || {};

        function formatClipClock(seconds) {
            var total = Math.max(0, Math.round(seconds));
            var mins = Math.floor(total / 60);
            var secs = total % 60;
            return mins + ':' + (secs < 10 ? '0' : '') + secs;
        }

        clearInspectorPreview();
        if (typeRaw === 'video') {
            var clipTrimmed = isTrimmed && trimEnd > trimStart;
            var clipLength = clipTrimmed ? (trimEnd - trimStart) : 0;
            if (clipTrimmed) {
                singlePreviewContainer.innerHTML = '<video id="ins-preview-video" preload="auto" muted playsinline style="width:100%; height:100%; object-fit:contain;"></video>' +
                    '<div class="ins-trim-bar">' +
                        '<button type="button" id="ins-trim-play" class="ins-trim-play">❚❚</button>' +
                        '<input type="range" id="ins-trim-seek" class="ins-trim-seek" min="0" max="1000" value="0" step="1">' +
                        '<span id="ins-trim-time" class="ins-trim-time">0:00 / ' + formatClipClock(clipLength) + '</span>' +
                    '</div>';
            } else {
                singlePreviewContainer.innerHTML = '<video id="ins-preview-video" preload="auto" controls muted loop playsinline style="width:100%; height:100%; object-fit:contain;"></video>';
            }
            singleRowDuration.style.display = 'flex';
            singleRowFps.style.display = 'flex';

            var pv = document.getElementById('ins-preview-video');
            if (pv) {
                var trimSeeking = false;
                if (clipTrimmed) {
                    pv.addEventListener('loadedmetadata', function () {
                        pv.currentTime = trimStart;
                        pv.play().catch(function () {});
                    }, { once: true });
                }
                pv.src = url;
                if (!clipTrimmed) pv.play().catch(function () {});

                var paintTrimClock = function () {
                    if (!clipTrimmed) return;
                    var elapsed = Math.min(clipLength, Math.max(0, pv.currentTime - trimStart));
                    var timeEl = document.getElementById('ins-trim-time');
                    var seekEl = document.getElementById('ins-trim-seek');
                    var playBtn = document.getElementById('ins-trim-play');
                    if (timeEl) timeEl.textContent = formatClipClock(elapsed) + ' / ' + formatClipClock(clipLength);
                    if (seekEl && !trimSeeking) seekEl.value = String(clipLength > 0 ? Math.round((elapsed / clipLength) * 1000) : 0);
                    if (playBtn) playBtn.textContent = pv.paused ? '▶' : '❚❚';
                };

                pv.addEventListener('timeupdate', function () {
                    if (clipTrimmed) {
                        if (pv.currentTime >= trimEnd - 0.05 || pv.currentTime < trimStart) {
                            pv.currentTime = trimStart;
                            pv.play().catch(function () {});
                        }
                        paintTrimClock();
                    }
                });
                pv.addEventListener('play', paintTrimClock);
                pv.addEventListener('pause', paintTrimClock);

                var playBtn = document.getElementById('ins-trim-play');
                var seekEl = document.getElementById('ins-trim-seek');
                if (playBtn) {
                    playBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (pv.paused) {
                            if (pv.currentTime < trimStart || pv.currentTime >= trimEnd) pv.currentTime = trimStart;
                            pv.play().catch(function () {});
                        } else {
                            pv.pause();
                        }
                    });
                }
                if (seekEl) {
                    seekEl.addEventListener('pointerdown', function () { trimSeeking = true; });
                    seekEl.addEventListener('input', function () {
                        pv.currentTime = trimStart + (clipLength * (Number(seekEl.value) / 1000));
                        paintTrimClock();
                    });
                    seekEl.addEventListener('change', function () { trimSeeking = false; });
                    seekEl.addEventListener('pointerup', function () { trimSeeking = false; });
                }
            }
        } else {
            singlePreviewContainer.innerHTML = '<img id="ins-preview-img" src="' + url + '" alt="' + name + '" onerror="this.onerror=null;this.src=\'/images/annapoorna-logo.png\';">';
            singleRowDuration.style.display = 'none';
            singleRowFps.style.display = 'none';
        }

        singlePreviewContainer.style.overflow = 'hidden';
        singlePreviewContainer.style.position = 'relative';
        var overlaysEl = document.getElementById('single-preview-overlays');
        var previewMedia = document.getElementById('ins-preview-video') || document.getElementById('ins-preview-img');
        var previewHost = singlePreviewContainer.closest('.zt-ins-preview-box') || singlePreviewContainer;
        if (window.AnporStudio && previewMedia) {
            var applyPreviewStudio = function (data) {
                if (!singlePreviewContainer.contains(previewMedia)) return;
                AnporStudio.apply(singlePreviewContainer, previewMedia, data, {
                    fitFallback: 'contain',
                    overlayEl: overlaysEl,
                    measureEl: previewHost
                });
            };

            if (overlaysEl) overlaysEl.replaceChildren();
            window.loadMediaStudioData(row).then(applyPreviewStudio, function () {
                applyPreviewStudio(studioData);
            });
        } else if (overlaysEl) {
            overlaysEl.innerHTML = '';
        }

        singleCaption.textContent = name;
        singlePropSize.textContent = size;
        singlePropCreated.textContent = created;
        singlePropUpdated.textContent = updated;
        singlePropDuration.innerHTML = duration + (isTrimmed ? ' <span style="background:#ecfdf5;color:#059669;font-weight:700;font-size:10px;padding:2px 6px;border-radius:4px;margin-left:4px;" title="Video is trimmed to this exact duration">✂️ Trimmed</span>' : '');
        singlePropRes.textContent = res;
        singlePropCodec.textContent = codec;
        singlePropProfile.textContent = profile;
        singlePropFps.textContent = fps;
        singleStartDate.value = startDate;
        singleExpiryDate.value = expiryDate;

        // Associated playlists
        singleAssociatedCount.textContent = plCount;
        singleAssociatedList.innerHTML = '';
        if (plNames.length > 0) {
            plNames.forEach(function (plName) {
                var div = document.createElement('div');
                div.className = 'zt-associated-item';
                div.innerHTML = '<span>🎬 ' + plName + '</span><span>In Playlist</span>';
                singleAssociatedList.appendChild(div);
            });
        } else {
            singleAssociatedList.innerHTML = '<div style="font-size:12px; color:#94a3b8;">Not assigned to any playlists yet.</div>';
        }

        // Set replace modal action
        var replaceForm = document.getElementById('media-replace-form');
        if (replaceForm) {
            replaceForm.action = '/media/' + id;
            document.getElementById('replace-media-name-hidden').value = name;
        }

        // Set edit metadata action
        var editForm = document.getElementById('edit-metadata-form');
        if (editForm) {
            editForm.action = '/media/' + id;
            document.getElementById('edit-input-name').value = name;
            document.getElementById('edit-input-tags').value = row.getAttribute('data-tags') || '';
            document.getElementById('edit-input-start').value = startDate;
            document.getElementById('edit-input-expiry').value = expiryDate;
        }
    }

    function clearInspectorPreview() {
        var video = singlePreviewContainer.querySelector('video');
        if (video) {
            video.pause();
            video.removeAttribute('src');
            video.load();
        }
        singlePreviewContainer.replaceChildren();
    }

    function loadCardVideoThumbnail(canvas) {
        var source = thumbnailSources.get(canvas);
        var paint = function () {
            var width = source.videoWidth;
            var height = source.videoHeight;
            if (!width || !height) return;

            var scale = Math.max(canvas.width / width, canvas.height / height);
            var frameWidth = width * scale;
            var frameHeight = height * scale;
            canvas.getContext('2d').drawImage(source, (canvas.width - frameWidth) / 2,
                (canvas.height - frameHeight) / 2, frameWidth, frameHeight);
        };
        if (source.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA && !source.seeking) {
            paint();
        } else {
            source.addEventListener('loadeddata', paint, { once: true });
        }
        if (!source.getAttribute('src')) {
            source.preload = 'metadata';
            source.src = source.dataset.src;
        }
    }

    function closeExpandedMedia() {
        if (!expandedCard) return;

        clearInspectorPreview();
        stateMulti.before(stateSingle);
        stateSingle.style.display = 'none';
        singleStartDate.readOnly = false;
        singleExpiryDate.readOnly = false;
        expandedCard.classList.remove('expanded');
        expandedCard.firstElementChild.setAttribute('aria-expanded', 'false');
        expandedCard = null;
    }

    function stopObservingThumbnail(card) {
        var canvas = card.querySelector('canvas');
        if (canvas && thumbnailObserver) thumbnailObserver.unobserve(canvas);
    }

    function updateMultiAccordion(checkedBoxes) {
        var selectedRows = new Set(checkedBoxes.map(function (checkbox) {
            return checkbox.closest('.zt-media-tr');
        }));
        selectedCards.forEach(function (card, row) {
            if (selectedRows.has(row)) return;
            if (card === expandedCard) closeExpandedMedia();
            stopObservingThumbnail(card);
            card.remove();
            selectedCards.delete(row);
        });

        selectedRows.forEach(function (row) {
            if (selectedCards.has(row)) return;
            var name = row.dataset.name;
            var card = document.createElement('div');
            card.className = 'zt-multi-item-card';

            var header = document.createElement('button');
            header.type = 'button';
            header.className = 'zt-multi-item-header';
            header.setAttribute('aria-expanded', 'false');
            header.setAttribute('aria-controls', 'media-details-' + row.dataset.mediaId);

            var thumb = document.createElement('span');
            thumb.className = 'zt-multi-item-thumb';
            var source = row.querySelector('.zt-media-thumb-img');
            var thumbnail;
            if (!source) {
                thumbnail = document.createElement('span');
                thumbnail.className = 'zt-media-thumb-img';
            } else if (source.tagName === 'VIDEO') {
                thumbnail = document.createElement('canvas');
                thumbnail.width = 96;
                thumbnail.height = 72;
                thumbnail.className = 'zt-media-thumb-img';
                thumbnail.setAttribute('aria-hidden', 'true');
                thumbnailSources.set(thumbnail, source);
                if (thumbnailObserver) {
                    thumbnailObserver.observe(thumbnail);
                } else {
                    loadCardVideoThumbnail(thumbnail);
                }
                var playIcon = document.createElement('span');
                playIcon.className = 'zt-thumb-play-overlay';
                playIcon.textContent = '▶';
                playIcon.setAttribute('aria-hidden', 'true');
                thumb.appendChild(playIcon);
            } else {
                thumbnail = source.cloneNode();
                thumbnail.alt = '';
                if (!thumbnail.getAttribute('src') && source.dataset.src) {
                    thumbnail.src = source.dataset.src;
                }
            }
            thumb.prepend(thumbnail);

            var title = document.createElement('span');
            title.className = 'zt-multi-item-name';
            title.textContent = name;
            title.title = name;
            var type = document.createElement('span');
            type.className = 'zt-multi-item-type';
            type.textContent = row.dataset.type;
            var chevron = document.createElement('span');
            chevron.className = 'zt-multi-item-chevron';
            chevron.textContent = '▼';
            chevron.setAttribute('aria-hidden', 'true');
            header.append(thumb, title, type, chevron);

            var body = document.createElement('div');
            body.className = 'zt-multi-item-body';
            body.id = 'media-details-' + row.dataset.mediaId;

            header.addEventListener('click', function () {
                var wasExpanded = expandedCard === card;
                closeExpandedMedia();
                if (wasExpanded) return;

                expandedCard = card;
                card.classList.add('expanded');
                header.setAttribute('aria-expanded', 'true');
                body.appendChild(stateSingle);
                stateSingle.style.display = 'flex';
                switchInspectorSubtab('properties');
                populateSingleInspector(row);
                singleStartDate.readOnly = true;
                singleExpiryDate.readOnly = true;
            });

            card.append(header, body);
            selectedCards.set(row, card);
            multiAccordionContainer.appendChild(card);
        });
    }

    // Row click selection
    window.handleRowClick = function (e, row) {
        if (e.target.matches('input[type="checkbox"]')) return;
        var cb = row.querySelector('.zt-media-cb');
        if (cb) {
            document.querySelectorAll('.zt-media-cb').forEach(function (c) { c.checked = false; });
            cb.checked = true;
            updateMediaSelectionView();
        }
    };

    window.handleCheckboxChange = function (e, cb) {
        e.stopPropagation();
        updateMediaSelectionView();
    };

    window.toggleSelectAllMedia = function (checked) {
        pageRows.forEach(function (row) {
            row.querySelector('.zt-media-cb').checked = checked;
        });
        updateMediaSelectionView();
    };

    var thumbQueue = [];
    var thumbActive = 0;

    function queueThumb(image) {
        if (!image || thumbQueue.indexOf(image) !== -1 || image.getAttribute('src')) return;
        thumbQueue.push(image);
    }

    function pumpThumbs() {
        while (thumbActive < 6 && thumbQueue.length) {
            var image = thumbQueue.shift();
            if (!image || !image.isConnected || image.getAttribute('src')) continue;
            var row = image.closest('tr');
            if (row && row.hidden) continue;
            watchThumb(image);
        }
    }

    function watchThumb(image) {
        thumbActive += 1;
        var settled = false;
        var finish = function () {
            if (settled) return;
            settled = true;
            thumbActive = Math.max(0, thumbActive - 1);
            pumpThumbs();
        };
        image.addEventListener('load', finish, { once: true });
        image.addEventListener('error', function () {
            image.remove();
            finish();
        }, { once: true });
        setTimeout(finish, 20000);
        image.src = image.getAttribute('data-src');
    }

    function showMediaPage(page) {
        var query = document.getElementById('media-search-input').value.toLowerCase().trim();
        var matchingRows = rows.filter(function (row) {
            return (currentFilterType === 'all' || row.dataset.typeRaw === currentFilterType)
                && row.dataset.name.toLowerCase().includes(query);
        });
        var pageCount = Math.max(1, Math.ceil(matchingRows.length / pageSize));
        currentPage = Math.max(1, Math.min(page, pageCount));
        var start = (currentPage - 1) * pageSize;
        pageRows = matchingRows.slice(start, start + pageSize);
        var visibleRows = new Set(pageRows);

        rows.forEach(function (row) {
            var show = visibleRows.has(row);
            row.hidden = !show;
            if (!show) {
                var checkbox = row.querySelector('.zt-media-cb');
                if (checkbox) checkbox.checked = false;
            }
            var pending = row.querySelector('img[data-src]');
            if (show && pending && !pending.getAttribute('src')) {
                queueThumb(pending);
            }
        });
        pumpThumbs();

        pagination.hidden = pageCount <= 1;
        previousPage.disabled = currentPage === 1;
        nextPage.disabled = currentPage === pageCount;
        pageNumber.textContent = 'Page ' + currentPage + ' of ' + pageCount;
        document.querySelector('.zt-media-table-wrap').scrollTop = 0;
        updateMediaSelectionView();
    }

    updatedSortButton.addEventListener('click', function () {
        var ascending = updatedSortHeader.getAttribute('aria-sort') === 'descending';
        updatedSortHeader.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
        updatedSortArrow.textContent = ascending ? '↑' : '↓';

        // The server supplies newest-first rows, including a stable order for equal timestamps.
        rows.reverse().forEach(function (row) {
            tableBody.appendChild(row);
        });
        showMediaPage(1);
    });

    previousPage.addEventListener('click', function () { showMediaPage(currentPage - 1); });
    nextPage.addEventListener('click', function () { showMediaPage(currentPage + 1); });

    window.filterMediaType = function (type, tabBtn) {
        currentFilterType = type;
        document.querySelectorAll('.zt-media-filter-tabs .zt-tab-item').forEach(function (btn) {
            btn.classList.toggle('active', btn === tabBtn);
        });
        showMediaPage(1);
    };

    window.filterMediaTable = function () {
        showMediaPage(1);
    };

    // Inspector Subtabs: PROPERTIES | ASSOCIATED WITH | CONDITION EXPRESSION
    window.switchInspectorSubtab = function (subtab) {
        document.querySelectorAll('.zt-ins-tab-btn').forEach(function (b) { b.classList.remove('active'); });
        document.querySelectorAll('.zt-ins-pane').forEach(function (p) { p.style.display = 'none'; });

        var targetBtn = document.querySelector('.zt-ins-tab-btn[data-subtab="' + subtab + '"]');
        var targetPane = document.getElementById('ins-pane-' + subtab);

        if (targetBtn) targetBtn.classList.add('active');
        if (targetPane) targetPane.style.display = 'block';
    };

    var studioParam = new URLSearchParams(window.location.search).get('studio');
    var studioRowIndex = rows.findIndex(function (row) {
        return row.dataset.mediaId === studioParam;
    });
    showMediaPage(studioRowIndex < 0 ? 1 : Math.floor(studioRowIndex / pageSize) + 1);
    if (studioParam && /^\d+$/.test(studioParam)) {
        var studioRow = document.querySelector('.zt-media-tr[data-media-id="' + studioParam + '"]');
        if (studioRow) {
            document.querySelectorAll('.zt-media-cb').forEach(function (cb) { cb.checked = false; });
            var studioCb = studioRow.querySelector('.zt-media-cb');
            if (studioCb) studioCb.checked = true;
            window.__openStudioOnLoad = true;
            updateMediaSelectionView();
        }
        if (window.history && window.history.replaceState) {
            window.history.replaceState(null, '', window.location.pathname);
        }
    }
});

// --- Library upload (Studio opens only from the post-upload button) ---
var selectedLibraryFile = null;
var pendingUploadedMediaId = null;
var pendingStudioUrl = null;
var libraryUploadXhr = null;
var libraryIndexPath = @json(route('media.index', [], false));
var libraryUploadMaxBytes = {{ (int) $maxUploadKb }} * 1024;
var libraryMaxVideoBytes = {{ (int) $maxVideoKb }} * 1024;
var libraryMaxImageBytes = {{ (int) $maxImageKb }} * 1024;
var libraryMaxVideoFormatted = @json($formattedMaxVideo);
var libraryMaxImageFormatted = @json($formattedMaxImage);

function openUploadModal() {
    resetLibraryUploadModal();
    var modal = document.getElementById('upload-media-modal');
    if (modal) modal.style.display = 'flex';
    bindLibraryUploadDropzone();
}

function closeUploadModal() {
    if (libraryUploadXhr) {
        libraryUploadXhr.abort();
        libraryUploadXhr = null;
    }
    var modal = document.getElementById('upload-media-modal');
    if (modal) modal.style.display = 'none';
}

function resetLibraryUploadModal() {
    selectedLibraryFile = null;
    pendingUploadedMediaId = null;
    pendingStudioUrl = null;
    var formPane = document.getElementById('upload-media-form-pane');
    var successPane = document.getElementById('upload-media-success-pane');
    var fileInput = document.getElementById('library-upload-file-input');
    var chosen = document.getElementById('upload-chosen-file');
    var nameInput = document.getElementById('library-upload-name');
    var progress = document.getElementById('upload-progress-wrap');
    var bar = document.getElementById('upload-progress-bar');
    var percent = document.getElementById('upload-progress-percent');
    var errorEl = document.getElementById('upload-error');
    var submitBtn = document.getElementById('btn-submit-library-upload');
    var cancelBtn = document.getElementById('btn-cancel-library-upload');
    if (formPane) formPane.style.display = 'block';
    if (successPane) successPane.style.display = 'none';
    if (fileInput) fileInput.value = '';
    if (chosen) chosen.style.display = 'none';
    if (nameInput) nameInput.value = '';
    if (progress) progress.style.display = 'none';
    if (bar) bar.style.width = '0%';
    if (percent) percent.textContent = '0%';
    if (errorEl) {
        errorEl.style.display = 'none';
        errorEl.textContent = '';
    }
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Upload';
    }
    if (cancelBtn) cancelBtn.disabled = false;
    var studioLink = document.getElementById('upload-edit-studio');
    var backLink = document.getElementById('upload-back-library');
    if (studioLink) studioLink.setAttribute('href', libraryIndexPath);
    if (backLink) backLink.setAttribute('href', libraryIndexPath);
}

function bindLibraryUploadDropzone() {
    var dropzone = document.getElementById('library-upload-dropzone');
    if (!dropzone || dropzone.getAttribute('data-bound') === '1') return;
    dropzone.setAttribute('data-bound', '1');
    dropzone.addEventListener('dragover', function (e) {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });
    dropzone.addEventListener('dragleave', function (e) {
        e.preventDefault();
        dropzone.classList.remove('dragover');
    });
    dropzone.addEventListener('drop', function (e) {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
            handleLibraryFileChosen(e.dataTransfer.files);
        }
    });
}

function handleLibraryFileChosen(files) {
    var errorEl = document.getElementById('upload-error');
    if (!files || !files.length) return;
    var file = files[0];
    var isVideo = (file.type || '').indexOf('video/') === 0 || /\.(mp4|webm|mov)$/i.test(file.name);
    var isImage = (file.type || '').indexOf('image/') === 0 || /\.(jpe?g|png|webp|gif)$/i.test(file.name);

    if (errorEl) errorEl.style.display = 'none';

    if (!isVideo && !isImage) {
        if (errorEl) {
            errorEl.textContent = 'Choose an image (JPEG, PNG, WEBP, GIF) or video (MP4, WEBM, MOV).';
            errorEl.style.display = 'block';
        }
        clearLibraryUploadFile();
        return;
    }

    if (isVideo && file.size > libraryMaxVideoBytes) {
        if (errorEl) {
            errorEl.textContent = 'This video is larger than the allowed size. Maximum allowed size is ' + libraryMaxVideoFormatted + '.';
            errorEl.style.display = 'block';
        }
        clearLibraryUploadFile();
        return;
    }

    if (isImage && file.size > libraryMaxImageBytes) {
        if (errorEl) {
            errorEl.textContent = 'This image is larger than the allowed size. Maximum allowed size is ' + libraryMaxImageFormatted + '.';
            errorEl.style.display = 'block';
        }
        clearLibraryUploadFile();
        return;
    }

    if (file.size > libraryUploadMaxBytes) {
        if (errorEl) {
            errorEl.textContent = 'This file is larger than the allowed size. Maximum allowed size is ' + Math.round(libraryUploadMaxBytes / (1024 * 1024)) + ' MB.';
            errorEl.style.display = 'block';
        }
        clearLibraryUploadFile();
        return;
    }

    selectedLibraryFile = file;
    var icon = document.getElementById('upload-chosen-icon');
    var nameEl = document.getElementById('upload-chosen-name');
    var sizeEl = document.getElementById('upload-chosen-size');
    var chosen = document.getElementById('upload-chosen-file');
    var nameInput = document.getElementById('library-upload-name');
    var submitBtn = document.getElementById('btn-submit-library-upload');
    var cleanName = file.name.replace(/\.[^.]+$/, '');

    if (icon) icon.textContent = isVideo ? '🎬' : '🖼️';
    if (nameEl) nameEl.textContent = file.name;
    if (sizeEl) sizeEl.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB • ' + (isVideo ? 'Video' : 'Image');
    if (chosen) chosen.style.display = 'flex';
    if (nameInput && !nameInput.value.trim()) nameInput.value = cleanName;
    if (submitBtn) submitBtn.disabled = false;
}

function clearLibraryUploadFile() {
    selectedLibraryFile = null;
    var fileInput = document.getElementById('library-upload-file-input');
    var chosen = document.getElementById('upload-chosen-file');
    var submitBtn = document.getElementById('btn-submit-library-upload');
    if (fileInput) fileInput.value = '';
    if (chosen) chosen.style.display = 'none';
    if (submitBtn) submitBtn.disabled = true;
}

function submitLibraryUpload() {
    if (!selectedLibraryFile || libraryUploadXhr) return;

    var errorEl = document.getElementById('upload-error');
    var nameInput = document.getElementById('library-upload-name');
    var title = (nameInput && nameInput.value.trim()) || selectedLibraryFile.name.replace(/\.[^.]+$/, '');
    var progress = document.getElementById('upload-progress-wrap');
    var bar = document.getElementById('upload-progress-bar');
    var percent = document.getElementById('upload-progress-percent');
    var submitBtn = document.getElementById('btn-submit-library-upload');
    var cancelBtn = document.getElementById('btn-cancel-library-upload');

    if (errorEl) errorEl.style.display = 'none';
    if (progress) progress.style.display = 'block';
    if (bar) bar.style.width = '0%';
    if (percent) percent.textContent = '0%';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Uploading...';
    }
    if (cancelBtn) cancelBtn.disabled = false;

    var formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('file', selectedLibraryFile);
    formData.append('name', title);
    formData.append('status', 'active');

    var xhr = new XMLHttpRequest();
    libraryUploadXhr = xhr;
    xhr.open('POST', '{{ route('media.store') }}');
    xhr.setRequestHeader('Accept', 'application/json');
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.upload.onprogress = function (e) {
        if (!e.lengthComputable) return;
        var value = Math.round((e.loaded / e.total) * 100);
        if (bar) bar.style.width = value + '%';
        if (percent) percent.textContent = value + '%';
    };

    xhr.onload = function () {
        libraryUploadXhr = null;
        if (xhr.status >= 200 && xhr.status < 300) {
            var mediaId = null;
            var mediaName = title;
            var studioUrl = null;
            try {
                var raw = xhr.responseText || '';
                var res = null;
                try {
                    res = JSON.parse(raw);
                } catch (parseErr) {
                    var start = raw.indexOf('{');
                    var end = raw.lastIndexOf('}');
                    if (start !== -1 && end > start) {
                        res = JSON.parse(raw.slice(start, end + 1));
                    }
                }
                if (res) {
                    studioUrl = res.studio_url || null;
                    if (res.media && res.media.id != null) {
                        mediaId = res.media.id;
                        mediaName = res.media.name || title;
                    }
                }
            } catch (e) {}
            showLibraryUploadSuccess(mediaId, mediaName, studioUrl);
            return;
        }

        var msg = 'Upload failed. Check the file and try again.';
        if (xhr.status === 413) {
            msg = 'The server rejected the upload because it exceeds the server upload limit.';
        } else if (xhr.status === 419) {
            msg = 'Your session expired. Refresh the page and try uploading again.';
        } else if (xhr.status >= 500) {
            msg = 'The server could not process the upload. Try again.';
        } else {
            try {
                var failed = JSON.parse(xhr.responseText);
                if (failed.message) msg = failed.message;
                if (failed.errors) msg = Object.values(failed.errors).flat().join(' ');
            } catch (err) {}
        }
        if (progress) progress.style.display = 'none';
        if (errorEl) {
            errorEl.textContent = msg;
            errorEl.style.display = 'block';
        }
        if (submitBtn) {
            submitBtn.disabled = !selectedLibraryFile;
            submitBtn.textContent = 'Upload';
        }
        if (cancelBtn) cancelBtn.disabled = false;
    };

    xhr.onerror = function () {
        libraryUploadXhr = null;
        if (progress) progress.style.display = 'none';
        if (errorEl) {
            errorEl.textContent = 'Network error while uploading. Check the connection and try again.';
            errorEl.style.display = 'block';
        }
        if (submitBtn) {
            submitBtn.disabled = !selectedLibraryFile;
            submitBtn.textContent = 'Upload';
        }
        if (cancelBtn) cancelBtn.disabled = false;
    };

    xhr.onabort = function () {
        libraryUploadXhr = null;
    };

    xhr.send(formData);
}

function showLibraryUploadSuccess(mediaId, mediaName, studioUrl) {
    pendingUploadedMediaId = mediaId || null;
    pendingStudioUrl = studioUrl || null;
    var formPane = document.getElementById('upload-media-form-pane');
    var successPane = document.getElementById('upload-media-success-pane');
    var copy = document.getElementById('upload-success-copy');
    var studioLink = document.getElementById('upload-edit-studio');
    if (formPane) formPane.style.display = 'none';
    if (successPane) successPane.style.display = 'block';
    if (copy) copy.textContent = mediaName ? ('“' + mediaName + '” is saved.') : 'Your file is saved.';
    if (studioLink) studioLink.href = libraryUrl(true);
}

function libraryUrl(openStudio) {
    if (openStudio && pendingUploadedMediaId) {
        var join = libraryIndexPath.indexOf('?') === -1 ? '?' : '&';
        return libraryIndexPath + join + 'studio=' + encodeURIComponent(pendingUploadedMediaId);
    }
    if (openStudio && pendingStudioUrl) {
        try {
            var parsed = new URL(pendingStudioUrl, window.location.origin);
            return parsed.pathname + parsed.search;
        } catch (e) {}
    }
    return libraryIndexPath;
}

function finishLibraryUpload(openStudio, event) {
    var target = libraryUrl(!!openStudio);
    var current = window.location.pathname + window.location.search;
    if (event && event.currentTarget && event.currentTarget.tagName === 'A') {
        event.currentTarget.setAttribute('href', target);
    }
    if (target === current) {
        if (event) event.preventDefault();
        window.location.reload();
        return false;
    }
    window.location.assign(target);
    if (event) event.preventDefault();
    return false;
}

// --- Replace Modal Functions ---
function openReplaceModal() {
    document.getElementById('replace-media-modal').style.display = 'flex';
}
function closeReplaceModal() {
    document.getElementById('replace-media-modal').style.display = 'none';
}
function handleReplaceFileChosen(files) {
    if (files && files.length > 0) {
        document.getElementById('replace-text-prompt').textContent = 'Selected: ' + files[0].name;
        document.getElementById('btn-submit-replace').disabled = false;
    }
}

// --- Edit Details Modal Functions ---
function openEditModalForSelected() {
    window.openStudioModalForSelected();
}
function closeEditModal() {
    document.getElementById('edit-media-modal').style.display = 'none';
}

function updateLifespan(start, expiry) {
    var editForm = document.getElementById('edit-metadata-form');
    if (!editForm || !editForm.action) return;

    var formData = new FormData(editForm);
    if (start !== null) formData.set('start_date', start);
    if (expiry !== null) formData.set('expiry_date', expiry);

    fetch(editForm.action, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
    }).catch(function () {});
}

// ------------------------------------------------------------------------
// 3-Dot Menus & Actions Logic (Move to Folder, Add to Layout, Add to Playlist, Delete)
// ------------------------------------------------------------------------
function toggleTopDotsMenu(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    const insMenu = document.getElementById('ins-dots-dropdown');
    if (insMenu) insMenu.style.display = 'none';
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu) {
        topMenu.style.display = (topMenu.style.display === 'none' || !topMenu.style.display) ? 'block' : 'none';
    }
}

function toggleInsDotsMenu(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu) topMenu.style.display = 'none';
    const insMenu = document.getElementById('ins-dots-dropdown');
    if (insMenu) {
        insMenu.style.display = (insMenu.style.display === 'none' || !insMenu.style.display) ? 'block' : 'none';
    }
}

document.addEventListener('click', function (e) {
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu && !e.target.closest('.zt-top-dots-wrap')) {
        topMenu.style.display = 'none';
    }
    const insMenu = document.getElementById('ins-dots-dropdown');
    if (insMenu && !e.target.closest('#ins-dots-btn')) {
        insMenu.style.display = 'none';
    }
});

function getSelectedMediaIds() {
    let ids = Array.from(document.querySelectorAll('.zt-media-cb:checked')).map(cb => cb.value);
    if (ids.length === 0) {
        const singleRow = document.querySelector('.zt-media-tr.selected');
        if (singleRow) {
            const sid = singleRow.getAttribute('data-media-id');
            if (sid) ids = [sid];
        }
    }
    return ids;
}

function showMediaToast(message, isSuccess = true) {
    const toast = document.createElement('div');
    toast.className = `zt-media-toast ${isSuccess ? 'success' : ''}`;
    toast.innerHTML = `
        <span style="font-size: 16px;">${isSuccess ? '✓' : 'ℹ'}</span>
        <span>${message}</span>
    `;
    document.body.appendChild(toast);
    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-10px)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(function () { toast.remove(); }, 300);
    }, 3500);
}

// Move To Folder
function openMoveToFolderModal() {
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu) topMenu.style.display = 'none';

    const ids = getSelectedMediaIds();
    if (ids.length === 0) {
        alert('Please select at least one media item.');
        return;
    }
    const countEl = document.getElementById('move-folder-count');
    if (countEl) countEl.textContent = ids.length;

    const inp = document.getElementById('input-custom-folder');
    if (inp) inp.value = '';

    const sel = document.getElementById('select-existing-folder');
    if (sel) sel.value = '';

    const modal = document.getElementById('modal-move-folder');
    if (modal) modal.style.display = 'flex';
}

function closeMoveToFolderModal() {
    const modal = document.getElementById('modal-move-folder');
    if (modal) modal.style.display = 'none';
}

function submitMoveToFolder(e) {
    e.preventDefault();
    const ids = getSelectedMediaIds();
    const folder = document.getElementById('input-custom-folder').value.trim();
    if (!folder) {
        alert('Please enter or select a folder name.');
        return;
    }

    const btn = document.getElementById('btn-submit-move-folder');
    if (btn) { btn.disabled = true; btn.textContent = 'Moving...'; }

    fetch('{{ route("media.move-folder") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            media_ids: ids,
            folder: folder
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) { btn.disabled = false; btn.textContent = 'Move'; }
        if (data.success) {
            closeMoveToFolderModal();
            showMediaToast(data.message, true);
            ids.forEach(id => {
                const tr = document.querySelector(`.zt-media-tr[data-media-id="${id}"]`);
                if (tr) tr.setAttribute('data-category', folder);
            });
        } else {
            alert(data.message || 'Error moving media.');
        }
    })
    .catch(err => {
        if (btn) { btn.disabled = false; btn.textContent = 'Move'; }
        console.error(err);
        alert('Failed to move media to folder. Please try again.');
    });
}

// Add To Layout
function openAddToLayoutModal() {
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu) topMenu.style.display = 'none';

    const ids = getSelectedMediaIds();
    if (ids.length === 0) {
        alert('Please select at least one media item.');
        return;
    }
    const countEl = document.getElementById('layout-media-count');
    if (countEl) countEl.textContent = ids.length;

    const modal = document.getElementById('modal-add-to-layout');
    if (modal) modal.style.display = 'flex';
}

function closeAddToLayoutModal() {
    const modal = document.getElementById('modal-add-to-layout');
    if (modal) modal.style.display = 'none';
}

function submitAddToLayout(e) {
    e.preventDefault();
    const ids = getSelectedMediaIds();
    const layoutId = document.getElementById('select-target-layout').value;
    if (!layoutId) {
        alert('Please select a layout.');
        return;
    }

    const btn = document.getElementById('btn-submit-add-layout');
    if (btn) { btn.disabled = true; btn.textContent = 'Adding...'; }

    fetch('{{ route("media.add-to-layout") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            media_ids: ids,
            layout_id: layoutId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) { btn.disabled = false; btn.textContent = 'Add to Layout'; }
        if (data.success) {
            closeAddToLayoutModal();
            showMediaToast(data.message, true);
        } else {
            alert(data.message || 'Error adding to layout.');
        }
    })
    .catch(err => {
        if (btn) { btn.disabled = false; btn.textContent = 'Add to Layout'; }
        console.error(err);
        alert('Failed to add media to layout. Please try again.');
    });
}

// Add To Playlist
function openAddToPlaylistModal() {
    const topMenu = document.getElementById('media-top-dots-dropdown');
    if (topMenu) topMenu.style.display = 'none';

    const ids = getSelectedMediaIds();
    if (ids.length === 0) {
        alert('Please select at least one media item.');
        return;
    }
    const countEl = document.getElementById('playlist-media-count');
    if (countEl) countEl.textContent = ids.length;

    const modal = document.getElementById('modal-add-to-playlist');
    if (modal) modal.style.display = 'flex';
}

function closeAddToPlaylistModal() {
    const modal = document.getElementById('modal-add-to-playlist');
    if (modal) modal.style.display = 'none';
}

function submitAddToPlaylist(e) {
    e.preventDefault();
    const ids = getSelectedMediaIds();
    const playlistId = document.getElementById('select-target-playlist').value;
    if (!playlistId) {
        alert('Please select a playlist.');
        return;
    }

    const btn = document.getElementById('btn-submit-add-playlist');
    if (btn) { btn.disabled = true; btn.textContent = 'Adding...'; }

    fetch('{{ route("media.add-to-playlist") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            media_ids: ids,
            playlist_id: playlistId
        })
    })
    .then(res => res.json())
    .then(data => {
        if (btn) { btn.disabled = false; btn.textContent = 'Add to Playlist'; }
        if (data.success) {
            closeAddToPlaylistModal();
            showMediaToast(data.message, true);
        } else {
            alert(data.message || 'Error adding to playlist.');
        }
    })
    .catch(err => {
        if (btn) { btn.disabled = false; btn.textContent = 'Add to Playlist'; }
        console.error(err);
        alert('Failed to add media to playlist. Please try again.');
    });
}

// Delete Single Media from Inspector (Screenshot 2)
let pendingDeleteCallback = null;

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function closeDeleteConfirmModal() {
    const modal = document.getElementById('modal-delete-confirm');
    if (modal) modal.style.display = 'none';
    pendingDeleteCallback = null;
    const btnConfirm = document.getElementById('btn-confirm-delete');
    if (btnConfirm) {
        btnConfirm.disabled = false;
        btnConfirm.textContent = 'Delete';
    }
}

function executeConfirmedDelete() {
    if (typeof pendingDeleteCallback === 'function') {
        pendingDeleteCallback();
    }
}

// Bulk Delete from Top Action Bar
function promptBulkDelete(e) {
    if (e) e.preventDefault();

    let checkedBoxes = Array.from(document.querySelectorAll('.zt-media-cb:checked'));
    if (checkedBoxes.length === 0) {
        const singleSelected = document.querySelector('.zt-media-tr.selected');
        if (singleSelected) {
            const cb = singleSelected.querySelector('.zt-media-cb');
            if (cb) {
                cb.checked = true;
                checkedBoxes = [cb];
                if (window.updateMediaSelectionView) {
                    window.updateMediaSelectionView();
                }
            }
        }
    }

    if (checkedBoxes.length === 0) {
        alert('Please select at least one media item to delete.');
        return;
    }

    const items = [];
    const itemsInPlaylists = [];

    checkedBoxes.forEach(cb => {
        const row = cb.closest('.zt-media-tr');
        if (!row) return;
        const id = row.getAttribute('data-media-id');
        const name = row.getAttribute('data-name') || ('Media #' + id);
        let playlists = [];
        try {
            playlists = JSON.parse(row.getAttribute('data-playlists-json') || '[]');
        } catch (err) {
            playlists = [];
        }

        const itemObj = { id, name, playlists };
        items.push(itemObj);
        if (playlists && playlists.length > 0) {
            itemsInPlaylists.push(itemObj);
        }
    });

    showDeleteConfirmation({
        items: items,
        itemsInPlaylists: itemsInPlaylists,
        onConfirm: function () {
            const form = document.getElementById('bulk-delete-form');
            const hiddenWrap = document.getElementById('bulk-delete-hidden-inputs');
            hiddenWrap.innerHTML = '';
            items.forEach(it => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'media_ids[]';
                inp.value = it.id;
                hiddenWrap.appendChild(inp);
            });
            form.submit();
        }
    });
}

function deleteCurrentInspectorMedia() {
    const insMenu = document.getElementById('ins-dots-dropdown');
    if (insMenu) insMenu.style.display = 'none';

    const singleRow = document.querySelector('.zt-media-tr.selected');
    if (!singleRow) return;

    const id = singleRow.getAttribute('data-media-id');
    const name = singleRow.getAttribute('data-name') || ('Media #' + id);
    let playlists = [];
    try {
        playlists = JSON.parse(singleRow.getAttribute('data-playlists-json') || '[]');
    } catch (e) {
        playlists = [];
    }

    const itemObj = { id, name, playlists };
    const items = [itemObj];
    const itemsInPlaylists = playlists.length > 0 ? [itemObj] : [];

    showDeleteConfirmation({
        items: items,
        itemsInPlaylists: itemsInPlaylists,
        onConfirm: function () {
            const btnConfirm = document.getElementById('btn-confirm-delete');
            if (btnConfirm) {
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Deleting...';
            }

            fetch(`/media/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    _method: 'DELETE'
                })
            })
            .then(res => res.json())
            .then(data => {
                closeDeleteConfirmModal();
                singleRow.remove();
                showMediaToast(`"${name}" deleted successfully.`, true);
                if (window.updateMediaSelectionView) {
                    window.updateMediaSelectionView();
                } else {
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error(err);
                closeDeleteConfirmModal();
                window.location.reload();
            });
        }
    });
}

function showDeleteConfirmation(opts) {
    const items = opts.items || [];
    const itemsInPlaylists = opts.itemsInPlaylists || [];
    pendingDeleteCallback = opts.onConfirm;

    const modal = document.getElementById('modal-delete-confirm');
    const warningBox = document.getElementById('modal-delete-playlist-warning');
    const warningMsg = document.getElementById('modal-delete-playlist-msg');
    const playlistsList = document.getElementById('modal-delete-playlists-list');
    const promptText = document.getElementById('modal-delete-prompt-text');
    const title = document.getElementById('modal-delete-title');
    const btnConfirm = document.getElementById('btn-confirm-delete');

    const isSingle = items.length === 1;
    const hasPlaylists = itemsInPlaylists.length > 0;

    if (hasPlaylists) {
        warningBox.style.display = 'block';
        playlistsList.innerHTML = '';

        if (isSingle) {
            const singleItem = items[0];
            title.textContent = 'DELETE MEDIA';
            warningMsg.textContent = 'This media is present in the following playlist(s):';

            singleItem.playlists.forEach(pl => {
                const badge = document.createElement('span');
                badge.className = 'zt-delete-playlist-badge';
                badge.innerHTML = '▶ ' + escapeHtml(pl);
                playlistsList.appendChild(badge);
            });

            promptText.innerHTML = `Are you sure you want to delete <strong>"${escapeHtml(singleItem.name)}"</strong>?`;
        } else {
            title.textContent = `DELETE MEDIA (${items.length})`;
            warningMsg.textContent = 'The following selected media are present in playlist(s):';

            itemsInPlaylists.forEach(it => {
                const rowDiv = document.createElement('div');
                rowDiv.style.cssText = 'margin-top: 6px; font-size: 12px; color: #047857; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;';
                const plBadges = it.playlists.map(pl => `<span class="zt-delete-playlist-badge">▶ ${escapeHtml(pl)}</span>`).join(' ');
                rowDiv.innerHTML = `<span>• <strong>${escapeHtml(it.name)}</strong> in:</span> ${plBadges}`;
                playlistsList.appendChild(rowDiv);
            });

            promptText.innerHTML = `Are you sure you want to delete these <strong>${items.length}</strong> selected media items?`;
        }
    } else {
        warningBox.style.display = 'none';
        playlistsList.innerHTML = '';

        if (isSingle) {
            title.textContent = 'DELETE MEDIA';
            promptText.innerHTML = `Are you sure you want to delete <strong>"${escapeHtml(items[0].name)}"</strong>?`;
        } else {
            title.textContent = `DELETE MEDIA (${items.length})`;
            promptText.innerHTML = `Are you sure you want to delete these <strong>${items.length}</strong> selected media items?`;
        }
    }

    if (btnConfirm) {
        btnConfirm.disabled = false;
        btnConfirm.textContent = isSingle ? 'Delete' : `Delete (${items.length})`;
    }

    modal.style.display = 'flex';
    document.getElementById('modal-delete-body').scrollTop = 0;
}

window.addEventListener('click', function(e) {
    const modal = document.getElementById('modal-delete-confirm');
    if (e.target === modal) {
        closeDeleteConfirmModal();
    }
});

window.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('modal-delete-confirm');
        if (modal && modal.style.display !== 'none') {
            closeDeleteConfirmModal();
        }
    }
});
</script>

@push('scripts')
<script>
    window.MEDIA_STUDIO_CONFIG = {
        isEdit: false,
        mediaType: 'none',
        mediaUrl: null,
        duration: 0,
        trimStart: null,
        trimEnd: null,
        studioData: { layers: [] },
        defaultLogoUrl: "{{ asset('images/annapoorna-logo.png') }}",
        hasDefaultCalories: false
    };

    (function () {
        var loading = null;
        var stub = function () {
            var args = arguments;
            loadMediaStudio().then(function () {
                var current = window.openStudioModalForSelected;
                if (typeof current === 'function' && current !== stub) {
                    current.apply(window, args);
                }
            });
        };

        function stylesheet(href, wait) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            var ready = wait ? new Promise(function (resolve) {
                link.onload = resolve;
                link.onerror = resolve;
            }) : Promise.resolve();
            document.head.appendChild(link);
            return ready;
        }

        function script(src) {
            return new Promise(function (resolve, reject) {
                var tag = document.createElement('script');
                tag.src = src;
                tag.onload = resolve;
                tag.onerror = reject;
                document.body.appendChild(tag);
            });
        }

        function loadMediaStudio() {
            if (window.__mediaStudioReady) {
                return Promise.resolve();
            }
            if (loading) {
                return loading;
            }
            stylesheet('https://fonts.googleapis.com/css2?family=Caveat:wght@600;700&family=Dancing+Script:wght@700&family=Great+Vibes&family=Inter:wght@400;500;600;700;800;900&family=Pacifico&family=Playfair+Display:ital,wght@0,600;1,600&display=swap', false);
            stylesheet(@json(asset('assets/cropper.min.css')), false);
            var studioCss = stylesheet(@json(asset('css/media-studio.css')).concat('?v={{ file_exists(public_path('css/media-studio.css')) ? filemtime(public_path('css/media-studio.css')) : time() }}'), true);
            loading = studioCss.then(function () {
                return script(@json(asset('assets/cropper.min.js')));
            })
                .then(function () {
                    return script(@json(asset('js/media-studio.js')).concat('?v={{ file_exists(public_path('js/media-studio.js')) ? filemtime(public_path('js/media-studio.js')) : time() }}'));
                })
                .then(function () {
                    window.__mediaStudioReady = true;
                });
            return loading;
        }

        window.openStudioModalForSelected = stub;

        function openStudioFromUpload() {
            if (!window.__openStudioOnLoad || window.__studioOpenStarted) {
                return;
            }
            window.__studioOpenStarted = true;
            stub();
        }

        document.addEventListener('DOMContentLoaded', openStudioFromUpload);
        openStudioFromUpload();
    })();
</script>
@endpush
@endsection
