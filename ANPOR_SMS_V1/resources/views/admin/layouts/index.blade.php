@extends('layouts.admin')

@section('title', 'Layout')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/layout-module.css') }}?v={{ file_exists(public_path('css/layout-module.css')) ? filemtime(public_path('css/layout-module.css')) : time() }}">
@endpush

@section('content')
<div class="zt-layout-container">
    {{-- =====================================================================
         LEFT PANEL: Master Table & Controls (Image 3 Left Side)
         ===================================================================== --}}
    <div class="zt-layout-left-pane">
        {{-- Top Action Bar (Image 3) --}}
        <div class="zt-layout-action-bar">
            {{-- Search Box: < Search By Text [glass] [v] --}}
            <div class="zt-layout-search-box">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;"><polyline points="15 18 9 12 15 6"/></svg>
                <input type="text" id="layout-search-input" placeholder="Search By Text" value="{{ request('q') }}" onkeyup="handleLayoutSearch(event)">
                <button type="button" class="zt-search-icon-btn" onclick="submitLayoutSearch()" title="Search">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;"><polyline points="6 9 12 15 18 9"/></svg>
            </div>

            {{-- Action Buttons --}}
            <div class="zt-layout-action-buttons">
                {{-- Default state: + ADD LAYOUT button (Image 3) --}}
                <div id="layout-default-actions" style="display: flex; gap: 8px;">
                    @if (!auth()->check() || auth()->user()?->hasPermission('layouts.manage') || auth()->user()?->hasPermission('playlists.manage'))
                        <button type="button" class="zt-btn-add-layout" id="btn-add-layout" onclick="openTemplateModal()">
                            + ADD LAYOUT
                        </button>
                    @endif
                </div>

                {{-- Selected state: Edit, Duplicate & Delete buttons --}}
                <div id="layout-selected-actions" style="display: none; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                    <button type="button" class="zt-btn-act" onclick="openEditModalForSelected()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit
                    </button>
                    <button type="button" class="zt-btn-act" onclick="duplicateSelectedLayout()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        Duplicate
                    </button>
                    @if (!auth()->check() || auth()->user()?->hasPermission('layouts.manage') || auth()->user()?->hasPermission('playlists.manage'))
                        <button type="button" class="zt-btn-act" onclick="openAssignScreensModal()">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            Assign
                        </button>
                    @endif
                    <button type="button" class="zt-btn-act danger" onclick="deleteSelectedLayouts()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        Delete
                    </button>
                    <button type="button" class="zt-btn-act zt-layout-dots-btn" title="More options" onclick="toggleDropdownMenu(event)">⋮</button>
                </div>
            </div>
        </div>

        {{-- Master Table Container (Image 3) --}}
        <div class="zt-layout-table-wrap">
            <table class="zt-layout-table">
                <thead>
                    <tr>
                        <th style="width: 38px; text-align: center;">
                            <input type="checkbox" id="select-all-layouts" onchange="toggleSelectAllLayouts(this.checked)">
                        </th>
                        <th class="sortable" onclick="sortTable('name')">NAME</th>
                        <th class="sortable" style="width: 140px;" onclick="sortTable('type')">TYPE</th>
                        <th class="sortable" style="width: 150px;" onclick="sortTable('updated_at')">LAST UPDATED ↓</th>
                        <th style="text-align: right; width: 150px; padding-right: 18px;">ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="layout-table-body">
                    @forelse ($layouts as $item)
                        @php
                            $isLandscape = $item->isLandscape();
                            $zones = $item->zones ?: [];
                            $zoneCount = count($zones);
                        @endphp
                        <tr class="zt-layout-row" 
                            data-layout-id="{{ $item->id }}"
                            data-name="{{ $item->name }}"
                            data-type="{{ strtoupper($item->type) }}"
                            data-orientation="{{ strtolower($item->orientation) }}"
                            data-resolution="{{ $item->resolution }}"
                            data-template="{{ $item->template_key }}"
                            data-zones="{{ json_encode($zones, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                            data-creator="{{ optional($item->creator)->name ?: 'Admin' }}"
                            data-updated="{{ optional($item->updated_at)->diffForHumans() }}"
                            onclick="handleRowClick(event, this)">
                            <td style="text-align: center;">
                                <input type="checkbox" class="layout-row-cb" value="{{ $item->id }}" onclick="event.stopPropagation();" onchange="handleRowCheckboxChange(this, event)">
                            </td>
                            <td>
                                <div style="display: flex; align-items: center;">
                                    <div class="zt-layout-thumb {{ $isLandscape ? 'landscape' : 'portrait' }}" style="position: relative; overflow: hidden; background: #0f172a; border-radius: 4px; border: 1px solid #334155;">
                                        @if($zoneCount <= 1)
                                            <div style="width: 100%; height: 100%; background: #475569;"></div>
                                        @else
                                            @foreach($zones as $zIdx => $z)
                                                @php
                                                    $zx = (float)($z['x'] ?? 0);
                                                    $zy = (float)($z['y'] ?? 0);
                                                    $zw = (float)($z['width'] ?? 100);
                                                    $zh = (float)($z['height'] ?? 100);
                                                    if ($zw > 100 || $zh > 100) {
                                                        $bW = $isLandscape ? 1920 : 1080;
                                                        $bH = $isLandscape ? 1080 : 1920;
                                                        $zx = round(($zx / $bW) * 100, 1);
                                                        $zy = round(($zy / $bH) * 100, 1);
                                                        $zw = round(($zw / $bW) * 100, 1);
                                                        $zh = round(($zh / $bH) * 100, 1);
                                                    }
                                                    $bgColors = ['#64748b', '#475569', '#334155', '#1e293b'];
                                                    $bgColor = $bgColors[$zIdx % count($bgColors)];
                                                @endphp
                                                <div style="position: absolute; left: {{ $zx }}%; top: {{ $zy }}%; width: {{ $zw }}%; height: {{ $zh }}%; background: {{ $bgColor }}; border: 0.5px solid #0f172a; box-sizing: border-box;" title="{{ $z['name'] ?? ('Zone ' . ($zIdx+1)) }}"></div>
                                            @endforeach
                                        @endif
                                    </div>
                                    <strong style="color: #0f172a; font-weight: 600;">{{ $item->name }}</strong>
                                </div>
                            </td>
                            <td>
                                <span class="zt-type-badge {{ strtolower($item->type) }}">{{ strtoupper($item->type) }}</span>
                            </td>
                            <td>
                                <span style="color: #475569; font-size: 13.5px; font-weight: 500;">{{ optional($item->updated_at)->diffForHumans() }}</span>
                            </td>
                            <td style="text-align: right; white-space: nowrap; padding-right: 18px;" onclick="event.stopPropagation();">
                                <div style="display: inline-flex; gap: 6px; align-items: center;">
                                    <a href="{{ route('layouts.create.alias') }}?layout_id={{ $item->id }}" class="zt-btn-row-action zt-btn-edit" style="padding: 4px 10px; font-size: 12.5px; font-weight: 600; text-decoration: none;">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('layouts.duplicate', $item) }}" style="display: inline; margin: 0;">
                                        @csrf
                                        <button type="submit" class="zt-btn-row-action zt-btn-clone" style="padding: 4px 10px; font-size: 12.5px; font-weight: 600; cursor: pointer;">
                                            Clone
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        {{-- Image 3 exact empty replica: Center badge saying "No media found" --}}
                        <tr id="empty-state-row">
                            <td colspan="5" style="padding: 0; border: none;">
                                <div class="zt-layout-empty-center">
                                    <div class="zt-empty-badge-pill">
                                        No media found
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- =====================================================================
         RIGHT PANEL: Detail Inspector (Image 3 Right Side)
         ===================================================================== --}}
    <div class="zt-layout-right-pane">
        {{-- STATE 1: Empty Selection (Exact replica of Image 3 right side) --}}
        <div id="inspector-state-empty" class="zt-layout-inspector-empty">
            <div class="zt-empty-icon-box">
                {{-- Picture frame icon matching Image 3 --}}
                <svg viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5">
                    <rect x="3" y="3" width="15" height="15" rx="2" stroke="#94a3b8" stroke-width="1.5"/>
                    <polyline points="7 14 11 10 16 15" stroke="#94a3b8" stroke-width="1.5"/>
                    <circle cx="8" cy="8" r="1.5" fill="#94a3b8"/>
                    <path d="M7 21h12a2 2 0 0 0 2-2V7" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="2 2"/>
                </svg>
            </div>
            <h3 class="zt-inspector-empty-heading">No Layout Selected</h3>
            <div class="zt-inspector-callout">
                Check a layout checkbox to view its preview and details.
            </div>
        </div>

        {{-- STATE 2: Layout Selected (Interactive Canvas & Inspector Details) --}}
        <div id="inspector-state-active" class="zt-layout-inspector-active" style="display: none;">
            {{-- Inspector Header --}}
            <div class="zt-ins-head">
                <div class="zt-ins-head-left">
                    <h3 class="zt-ins-name" id="ins-layout-name">Main Dining 3-Zone</h3>
                    <div class="zt-ins-badges">
                        <span class="zt-type-badge landscape" id="ins-badge-type">LANDSCAPE</span>
                        <span style="color: #64748b; font-size: 11px;" id="ins-badge-res">1920 × 1080</span>
                    </div>
                </div>
                <button type="button" class="zt-ins-options-btn" onclick="openEditModalForSelected()" title="Edit Layout">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                </button>
            </div>

            {{-- Inspector Body --}}
            <div class="zt-ins-scrollable">
                {{-- Interactive Visual Stage Preview --}}
                <div class="zt-ins-stage-card">
                    <div id="ins-stage-bezel" class="zt-stage-bezel landscape">
                        {{-- Zones injected dynamically --}}
                    </div>
                </div>

                {{-- Metadata Grid --}}
                <div class="zt-ins-meta-grid">
                    <div class="zt-meta-item">
                        <small>Total Zones</small>
                        <strong id="ins-meta-zones">3 Zones</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small>Orientation</small>
                        <strong id="ins-meta-orientation">Landscape (16:9)</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small>Created By</small>
                        <strong id="ins-meta-creator">Admin</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small>Last Updated</small>
                        <strong id="ins-meta-updated">Just now</strong>
                    </div>
                </div>

                {{-- Zones Breakdown --}}
                <div class="zt-zone-list-card">
                    <div class="zt-zone-list-head">
                        <span>CONFIGURED ZONES</span>
                        <span id="ins-zone-count-badge" style="background: #e2e8f0; color: #334155; padding: 2px 6px; border-radius: 4px; font-size: 11px;">0 Zones</span>
                    </div>
                    <div id="ins-zones-container">
                        {{-- Injected dynamically --}}
                    </div>
                </div>
            </div>

            {{-- Inspector Actions Footer --}}
            <div class="zt-ins-foot">
                <button type="button" class="zt-btn-ins-primary" onclick="openEditModalForSelected()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    Edit Layout Zones
                </button>
                @if (!auth()->check() || auth()->user()?->hasPermission('layouts.manage') || auth()->user()?->hasPermission('playlists.manage'))
                    <button type="button" class="zt-btn-ins-preview" onclick="openAssignScreensModal()" title="Assign this layout to screens">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        Assign
                    </button>
                @endif
                <button type="button" class="zt-btn-ins-preview" onclick="openLayoutPreview()" title="Preview this layout">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview
                </button>
                <button type="button" class="zt-btn-ins-sec" onclick="duplicateSelectedLayout()" title="Duplicate">
                    Duplicate
                </button>
                <button type="button" class="zt-btn-ins-sec" style="color: #dc2626;" onclick="deleteSelectedLayouts()" title="Delete">
                    Delete
                </button>
            </div>
        </div>

        {{-- STATE 3: Multiple Layouts Selected (Media Library Dropdown Accordion Replica) --}}
        <div id="inspector-state-multi" class="zt-layout-inspector-multi" style="display: none;">
            {{-- Multi Header with solid blue background (Media Library style) --}}
            <div class="zt-multi-blue-header">
                <span class="zt-multi-title" id="multi-layout-selected-heading">2 Layouts Selected</span>
                <span class="zt-multi-dots" title="Options">⋮</span>
            </div>

            {{-- Subheader row: LAYOUT NAME | ORIENTATION --}}
            <div class="zt-multi-subhead">
                <span>LAYOUT NAME</span>
                <span style="text-align: right;">ORIENTATION</span>
            </div>

            {{-- Accordion List of Selected Layout Cards --}}
            <div class="zt-multi-accordion-list" id="multi-layout-accordion-container">
                {{-- Injected dynamically via JS --}}
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 1: SELECT LAYOUT TEMPLATE (Exact replica of Image 1 & Image 2)
     ===================================================================== --}}
<div id="template-modal-backdrop" class="zt-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="zt-template-dialog" onclick="event.stopPropagation()">
        {{-- Header Title (Images 1 & 2) --}}
        <div class="zt-template-head">
            <h2 class="zt-template-title">SELECT LAYOUT TEMPLATE</h2>
        </div>

        {{-- Grid of Template Cards (Images 1 & 2) --}}
        <div class="zt-template-body">
            <div class="zt-templates-grid">
                {{-- Card 1: Make Custom Layout (Image 1) --}}
                <div class="zt-template-card make-custom" onclick="openCustomLayoutDialog()">
                    <div class="zt-custom-plus">+</div>
                    <div class="zt-custom-label">Make Custom Layout</div>
                </div>

                {{-- Card 2: Landscape 1 Zone + Bottom Ticker (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_ticker')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 84%;"></div>
                        <div class="zt-wire-zone" style="top: 84%; left: 0; width: 100%; height: 16%; background: #f8fafc;"></div>
                    </div>
                </div>

                {{-- Card 3: Landscape 1 Left + 2 Right (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_1left_2right')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 50%; height: 100%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 50%; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 50%; width: 50%; height: 50%;"></div>
                    </div>
                </div>

                {{-- Card 4: Landscape 2 Columns Unequal (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_2col_unequal')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 65%; height: 100%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 65%; width: 35%; height: 100%;"></div>
                    </div>
                </div>

                {{-- Card 5: Landscape 2 Rows (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_2row')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 70%;"></div>
                        <div class="zt-wire-zone" style="top: 70%; left: 0; width: 100%; height: 30%;"></div>
                    </div>
                </div>

                {{-- Card 6: Portrait Single Zone (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_single')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 100%;"></div>
                    </div>
                </div>

                {{-- Card 7: Portrait 1 Zone + Ticker (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_ticker')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 88%;"></div>
                        <div class="zt-wire-zone" style="top: 88%; left: 0; width: 100%; height: 12%; background: #f8fafc;"></div>
                    </div>
                </div>

                {{-- Card 8: Portrait 2 Rows Equal (50/50) (Image 1) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_2row_equal')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 0; width: 100%; height: 50%;"></div>
                    </div>
                </div>

                {{-- Card 9: Landscape 2 Columns Equal (50/50) (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_2col_equal')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 50%; height: 100%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 50%; width: 50%; height: 100%;"></div>
                    </div>
                </div>

                {{-- Card 10: Portrait 1 Top + 2 Bottom (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_1top_2bottom')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 45%;"></div>
                        <div class="zt-wire-zone" style="top: 45%; left: 0; width: 50%; height: 55%;"></div>
                        <div class="zt-wire-zone" style="top: 45%; left: 50%; width: 50%; height: 55%;"></div>
                    </div>
                </div>

                {{-- Card 11: Portrait 3 Rows Stacked (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_3row')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 33.33%;"></div>
                        <div class="zt-wire-zone" style="top: 33.33%; left: 0; width: 100%; height: 33.33%;"></div>
                        <div class="zt-wire-zone" style="top: 66.66%; left: 0; width: 100%; height: 33.34%;"></div>
                    </div>
                </div>

                {{-- Card 12: Portrait 4 Zones (2x2 Grid) (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_4grid')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 50%; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 0; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 50%; width: 50%; height: 50%;"></div>
                    </div>
                </div>

                {{-- Card 13: Portrait 2 Rows (70/30) (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_2row_70_30')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 70%;"></div>
                        <div class="zt-wire-zone" style="top: 70%; left: 0; width: 100%; height: 30%;"></div>
                    </div>
                </div>

                {{-- Card 14: Portrait 2 Rows (40/60) (Image 2) --}}
                <div class="zt-template-card" onclick="selectTemplate('portrait_2row_40_60')">
                    <div class="zt-wireframe-box portrait">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 100%; height: 40%;"></div>
                        <div class="zt-wire-zone" style="top: 40%; left: 0; width: 100%; height: 60%;"></div>
                    </div>
                </div>

                {{-- Card 15: Landscape 3 Columns --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_3col')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 33.33%; height: 100%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 33.33%; width: 33.33%; height: 100%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 66.66%; width: 33.34%; height: 100%;"></div>
                    </div>
                </div>

                {{-- Card 16: Landscape 4 Zones (2x2 Grid) --}}
                <div class="zt-template-card" onclick="selectTemplate('landscape_4grid')">
                    <div class="zt-wireframe-box landscape">
                        <div class="zt-wire-zone" style="top: 0; left: 0; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 0; left: 50%; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 0; width: 50%; height: 50%;"></div>
                        <div class="zt-wire-zone" style="top: 50%; left: 50%; width: 50%; height: 50%;"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Footer: CANCEL button at bottom right (Images 1 & 2) --}}
        <div class="zt-template-foot">
            <button type="button" class="zt-btn-cancel" onclick="closeTemplateModal()">CANCEL</button>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 2: Name Layout Prompt (shown after choosing a template)
     ===================================================================== --}}
<div id="name-modal-backdrop" class="zt-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="zt-template-dialog zt-name-dialog" onclick="event.stopPropagation()">
        <form method="POST" action="{{ route('layouts.store') }}" id="template-create-form" onsubmit="handleTemplateCreateSubmit(event)">
            @csrf
            <input type="hidden" name="template_key" id="create-template-key">
            <input type="hidden" name="orientation" id="create-template-orientation">
            <input type="hidden" name="type" id="create-template-type">

            <div class="zt-template-head" style="text-align: left; padding: 20px 24px 10px; border-bottom: 1px solid #eef2f6;">
                <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">Name Your Layout</h3>
                <small style="color: #64748b; font-size: 13px;">Selected Template: <span id="name-dialog-template-title" style="font-weight: 600; color: #059669;">Template</span></small>
            </div>

            <div style="padding: 20px 24px;">
                <div style="margin-bottom: 14px;">
                    <label style="font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; display: block;">Layout Name *</label>
                    <input type="text" name="name" id="create-layout-name" required placeholder="e.g. Main Dining 3-Zone Display" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                </div>
                <div style="font-size: 12px; color: #64748b; background: #f8fafc; padding: 10px 14px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    ✓ Preconfigured zone dimensions & proportions will be automatically initialized for you. You can adjust and assign playlists right away.
                </div>
            </div>

            <div class="zt-template-foot" style="gap: 10px;">
                <button type="button" class="zt-btn-cancel" onclick="closeNameModal()">Back</button>
                <button type="submit" class="zt-btn-add-layout" id="btn-save-template-layout" style="padding: 8px 24px;">CREATE LAYOUT</button>
            </div>
        </form>
    </div>
</div>

{{-- =====================================================================
     MODAL 3: LAYOUT TEMPLATE SETTING (Exact replica of Image 2)
     ===================================================================== --}}
<div id="custom-modal-backdrop" class="zt-modal-backdrop" onclick="handleBackdropClick(event)">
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
                    <select class="zt-lts-select" id="idx-lts-device-resolution" onchange="handleIdxLtsResChange(this.value)">
                        <option value="1920x1080" selected>HD 1080p</option>
                        <option value="3840x2160">4K UHD</option>
                        <option value="1280x720">HD 720p</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>

                {{-- Device Orientation --}}
                <div class="zt-lts-field">
                    <label class="zt-lts-label">Device Orientation</label>
                    <select class="zt-lts-select" id="idx-lts-device-orientation" onchange="handleIdxLtsOrientChange(this.value)">
                        <option value="landscape" selected>Landscape</option>
                        <option value="portrait">Portrait</option>
                    </select>
                </div>

                {{-- Selected Section Dimensions --}}
                <div class="zt-lts-field">
                    <label class="zt-lts-label">Selected Section Dimensions</label>
                    <select class="zt-lts-select" id="idx-lts-section-select" onchange="selectIdxLtsSection(parseInt(this.value))">
                    </select>
                </div>

                {{-- Coordinates: X, WIDTH, Y, HEIGHT (2x2 Grid in Image 2) --}}
                <div class="zt-lts-coords-grid">
                    <div class="zt-lts-coord-item">
                        <span>X</span>
                        <input type="number" id="idx-lts-coord-x" value="0" min="0" oninput="updateIdxLtsProp('x', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>WIDTH</span>
                        <input type="number" id="idx-lts-coord-w" value="1920" min="10" oninput="updateIdxLtsProp('w', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>Y</span>
                        <input type="number" id="idx-lts-coord-y" value="0" min="0" oninput="updateIdxLtsProp('y', parseInt(this.value))">
                    </div>
                    <div class="zt-lts-coord-item">
                        <span>HEIGHT</span>
                        <input type="number" id="idx-lts-coord-h" value="1080" min="10" oninput="updateIdxLtsProp('h', parseInt(this.value))">
                    </div>
                </div>

                {{-- Remove Selected Section --}}
                <div>
                    <button type="button" class="zt-lts-btn-remove" onclick="removeIdxLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                        REMOVE SELECTED SECTION
                    </button>
                </div>
            </div>

            {{-- Right Canvas Stage Column (Image 2) --}}
            <div class="zt-lts-canvas-col">
                <div class="zt-lts-canvas-wrap">
                    <div id="idx-lts-screen-frame" class="zt-lts-screen-frame landscape">
                    </div>
                </div>

                {{-- Action Links Below Canvas (Image 2) --}}
                <div class="zt-lts-canvas-actions">
                    <button type="button" class="zt-lts-action-link" onclick="addNewIdxLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        ADD NEW SECTION
                    </button>
                    <button type="button" class="zt-lts-action-link" onclick="addOverlayIdxLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
                        ADD OVERLAY
                    </button>
                    <button type="button" class="zt-lts-action-link" onclick="autoFillIdxLtsSection()">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                        AUTO FILL
                    </button>
                </div>
            </div>
        </div>

        {{-- Footer Buttons (Image 2: CANCEL & NEXT) --}}
        <div class="zt-lts-foot">
            <button type="button" class="zt-btn-cancel" onclick="closeCustomModal()">CANCEL</button>
            <button type="button" class="zt-btn-lts-next" onclick="submitIdxLtsToEditor()">NEXT</button>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 4: Edit Layout & Assign Content
     ===================================================================== --}}
<div id="edit-modal-backdrop" class="zt-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="zt-template-dialog" style="max-width: 760px;" onclick="event.stopPropagation()">
        <form method="POST" id="edit-layout-form" onsubmit="handleEditLayoutSubmit(event)">
            @csrf
            @method('PUT')
            <input type="hidden" name="zones" id="edit-zones-json">

            <div class="zt-template-head" style="text-align: left; padding: 20px 24px 12px; border-bottom: 1px solid #eef2f6;">
                <h3 style="font-size: 16px; font-weight: 700; color: #0f172a; margin: 0;">Edit Layout & Assign Content</h3>
                <small style="color: #64748b; font-size: 13px;">Set each section title, playlist, and how the video is cropped or fitted</small>
            </div>

            <div style="padding: 20px 24px; overflow-y: auto; max-height: 60vh;">
                <div style="margin-bottom: 16px;">
                    <label style="font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; display: block;">Layout Name *</label>
                    <input type="text" name="name" id="edit-layout-name-input" required style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                </div>

                <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 16px;">
                    <div style="padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-weight: 700; font-size: 12px; color: #334155;">
                        SECTION VIDEO &amp; PLAYLIST
                    </div>
                    <div id="edit-zones-list" style="padding: 12px 14px; display: flex; flex-direction: column; gap: 12px;">
                        {{-- Populated by JS --}}
                    </div>
                </div>
            </div>

            <div class="zt-template-foot" style="gap: 10px;">
                <button type="button" class="zt-btn-ins-preview" onclick="openLayoutPreview()">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview
                </button>
                <button type="button" class="zt-btn-cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="zt-btn-add-layout" style="padding: 8px 24px;">SAVE CHANGES</button>
            </div>
        </form>
    </div>
</div>

{{-- Full-size layout playback preview --}}
<div id="preview-modal-backdrop" class="zt-modal-backdrop" style="z-index: 10050;" onclick="closeLayoutPreview()">
    <div class="zt-layout-live-preview" onclick="event.stopPropagation()">
        <div class="zt-layout-live-preview-head">
            <strong id="preview-modal-title">Layout Preview</strong>
            <button type="button" onclick="closeLayoutPreview()" aria-label="Close preview">✕</button>
        </div>
        <div id="preview-stage" class="zt-layout-live-preview-stage">
            <div id="simulation-screen"></div>
        </div>
    </div>
</div>

{{-- Assign layout to screens --}}
@if (!auth()->check() || auth()->user()?->hasPermission('layouts.manage') || auth()->user()?->hasPermission('playlists.manage'))
<div id="assign-screens-backdrop" class="zt-modal-backdrop" onclick="closeAssignScreensModal()">
    <div class="zt-assign-dialog" onclick="event.stopPropagation()">
        <div class="zt-assign-head">
            <div>
                <h3>Assign to Screens</h3>
                <p id="assign-layout-name">Select the displays that should play this layout.</p>
            </div>
            <button type="button" class="zt-assign-close" onclick="closeAssignScreensModal()" aria-label="Close">✕</button>
        </div>
        <div class="zt-assign-body">
            <div class="zt-assign-tools">
                <select id="assign-branch-filter" onchange="filterLayoutScreens()">
                    <option value="">All branches</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->branch_name }}</option>
                    @endforeach
                </select>
                <div class="zt-assign-search">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="assign-screen-search" placeholder="Search by code or name" oninput="filterLayoutScreens()">
                </div>
            </div>
            <div class="zt-assign-list-head">
                <span><strong id="assign-selected-count">0</strong> selected</span>
                <span>
                    <button type="button" onclick="toggleLayoutScreenSelection(true)">Select visible</button>
                    <button type="button" onclick="toggleLayoutScreenSelection(false)">Clear</button>
                </span>
            </div>
            <div id="assign-screens-list" class="zt-assign-list">
                @forelse ($screens as $screen)
                    @php $isLive = $screen->isOnline(); @endphp
                    <label class="zt-assign-row" data-branch-id="{{ $screen->branch_id }}" data-text="{{ strtolower($screen->screen_code.' '.$screen->screen_name.' '.($screen->branch?->branch_name ?? '')) }}">
                        <span class="zt-assign-row-main">
                            <input type="checkbox" class="layout-assign-cb" value="{{ $screen->id }}" onchange="updateLayoutAssignCount()">
                            <span>
                                <strong>{{ $screen->screen_code }}</strong>
                                <small>{{ $screen->screen_name }} · {{ $screen->branch?->branch_name ?? 'No branch' }} · {{ ucfirst($screen->orientation ?: 'landscape') }}</small>
                            </span>
                        </span>
                        <span class="zt-assign-live {{ $isLive ? 'is-live' : '' }}">{{ $isLive ? 'Live' : 'Offline' }}</span>
                    </label>
                @empty
                    <div class="zt-assign-empty">No screens have been added yet.</div>
                @endforelse
            </div>
            <p id="assign-screens-error" class="zt-assign-error" hidden></p>
        </div>
        <div class="zt-assign-foot">
            <button type="button" class="zt-btn-cancel" onclick="closeAssignScreensModal()">Cancel</button>
            <button type="button" class="zt-btn-add-layout" id="assign-screens-submit" onclick="submitLayoutScreenAssignment()">Assign to Screens</button>
        </div>
    </div>
</div>
@endif

{{-- Hidden Bulk Delete Form --}}
<form id="bulk-delete-layout-form" method="POST" action="{{ route('layouts.bulk-destroy') }}" style="display: none;">
    @csrf
    <input type="hidden" name="ids" id="bulk-delete-ids">
</form>

{{-- Floating Chat Bubble (Bottom Right in Image 3) --}}
<div class="zt-floating-chat-bubble" title="Help & Chat" onclick="alert('Digital Signage Support Assistant is active.');">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
    </svg>
</div>

@push('scripts')
<script>
    // Templates & Layouts registry
    const ALL_LAYOUTS_MAP = @json($layouts->getCollection()->keyBy('id'));
    const LAYOUT_TEMPLATES = @json($templates);
    const AVAILABLE_PLAYLISTS = @json($playlists);

    let selectedLayoutId = null;
    let selectedLayoutData = null;

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    const MEDIA_FIT_HINTS = {
        cover: 'Crop fills this section and trims the edges, so the black bars disappear.',
        contain: 'Fit shows the whole video. Empty space stays black when the video shape does not match the section.',
        fill: 'Stretch pulls the video to every edge. The picture can look wider or taller than the original.'
    };

    function mediaFitValue(zone) {
        const fit = zone && zone.media_fit;
        if (fit === 'contain' || fit === 'fill' || fit === 'cover') return fit;
        return 'cover';
    }

    function mediaAlignValue(zone) {
        const align = zone && zone.media_align;
        if (align === 'top' || align === 'bottom' || align === 'left' || align === 'right' || align === 'center') return align;
        return 'center';
    }

    function mediaObjectPosition(align) {
        const positions = {
            center: 'center center',
            top: 'center top',
            bottom: 'center bottom',
            left: 'left center',
            right: 'right center'
        };
        return positions[align] || 'center center';
    }

    function zoneMediaMarkup(media, zone) {
        if (!media || !media.url) return '';
        const fit = mediaFitValue(zone);
        const pos = mediaObjectPosition(mediaAlignValue(zone));
        const style = 'width:100%;height:100%;object-fit:' + fit + ';object-position:' + pos + ';position:absolute;inset:0;background:#000;';
        const url = escapeHtml(media.url);
        const name = escapeHtml(media.name || '');
        if (media.type === 'video') {
            return '<video class="zt-zone-fit-media" src="' + url + '" autoplay muted loop playsinline style="' + style + '"></video>';
        }
        return '<img class="zt-zone-fit-media" src="' + url + '" alt="' + name + '" onerror="this.src=\'/images/annapoorna-logo.png\'" style="' + style + '">';
    }

    function zoneAspectRatio(zone, orientation) {
        let zw = Number(zone && zone.width) || 100;
        let zh = Number(zone && zone.height) || 100;
        const isLandscape = String(orientation || 'landscape').toLowerCase() === 'landscape';
        if (zw > 100 || zh > 100) {
            return zw / Math.max(zh, 1);
        }
        const w = (zw / 100) * (isLandscape ? 16 : 9);
        const h = (zh / 100) * (isLandscape ? 9 : 16);
        return w / Math.max(h, 0.01);
    }

    function fitChoiceButtons(current) {
        return [
            ['cover', 'Crop'],
            ['contain', 'Fit'],
            ['fill', 'Stretch']
        ].map(function (option) {
            const active = option[0] === current ? ' is-active' : '';
            return '<button type="button" class="zt-fit-choice' + active + '" data-fit-choice="' + option[0] + '">' + option[1] + '</button>';
        }).join('');
    }

    function alignChoiceButtons(current) {
        return [
            ['center', 'Center'],
            ['top', 'Top'],
            ['bottom', 'Bottom'],
            ['left', 'Left'],
            ['right', 'Right']
        ].map(function (option) {
            const active = option[0] === current ? ' is-active' : '';
            return '<button type="button" class="zt-fit-choice' + active + '" data-align-choice="' + option[0] + '">' + option[1] + '</button>';
        }).join('');
    }

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const preselectedId = urlParams.get('selected');

        if (preselectedId) {
            const targetRow = document.querySelector(`.zt-layout-row[data-layout-id="${preselectedId}"]`);
            if (targetRow) {
                const cb = targetRow.querySelector('.layout-row-cb');
                if (cb) {
                    cb.checked = true;
                    handleRowCheckboxChange(cb);
                    return;
                }
            }
        }

        // Only when checked: by default on clean page load, show empty state
        clearInspector();
    });

    // Row click selection: clicking row checks/unchecks the checkbox and displays/hides inspector
    function handleRowClick(event, rowElem) {
        if (event && event.target && (event.target.classList.contains('layout-row-cb') || event.target.tagName === 'INPUT')) {
            return;
        }

        const cb = rowElem.querySelector('.layout-row-cb');
        if (!cb) return;

        cb.checked = !cb.checked;
        handleRowCheckboxChange(cb, event);
    }

    function clearInspector() {
        selectedLayoutId = null;
        selectedLayoutData = null;
        document.querySelectorAll('.zt-layout-row').forEach(r => r.classList.remove('active-row'));

        const activeState = document.getElementById('inspector-state-active');
        const emptyState = document.getElementById('inspector-state-empty');
        const multiState = document.getElementById('inspector-state-multi');
        if (activeState) activeState.style.display = 'none';
        if (emptyState) emptyState.style.display = 'flex';
        if (multiState) multiState.style.display = 'none';

        const bezel = document.getElementById('ins-stage-bezel');
        if (bezel) {
            bezel.querySelectorAll('video').forEach(v => {
                try { v.pause(); v.src = ''; } catch(e) {}
            });
            bezel.innerHTML = '';
        }

        const multiContainer = document.getElementById('multi-layout-accordion-container');
        if (multiContainer) {
            multiContainer.querySelectorAll('video').forEach(v => {
                try { v.pause(); v.src = ''; } catch(e) {}
            });
            multiContainer.innerHTML = '';
        }

        const defaultActions = document.getElementById('layout-default-actions');
        const selectedActions = document.getElementById('layout-selected-actions');
        if (defaultActions) defaultActions.style.display = 'flex';
        if (selectedActions) selectedActions.style.display = 'none';

        const selectAllCb = document.getElementById('layout-select-all');
        if (selectAllCb) selectAllCb.checked = false;
    }

    function showLayoutDetailsFromRow(rowElem) {
        if (!rowElem) {
            clearInspector();
            return;
        }

        const layoutId = rowElem.getAttribute('data-layout-id');
        selectedLayoutId = layoutId;

        const layoutObj = (typeof ALL_LAYOUTS_MAP !== 'undefined' && ALL_LAYOUTS_MAP) ? ALL_LAYOUTS_MAP[layoutId] : null;

        let zonesData = [];
        if (layoutObj && Array.isArray(layoutObj.zones)) {
            zonesData = layoutObj.zones;
        } else {
            try {
                zonesData = JSON.parse(rowElem.getAttribute('data-zones') || '[]');
            } catch (e) {
                console.warn('Failed to parse data-zones attribute:', e);
                zonesData = [];
            }
        }

        selectedLayoutData = {
            id: layoutId,
            name: layoutObj ? layoutObj.name : rowElem.getAttribute('data-name'),
            type: (layoutObj ? layoutObj.type : rowElem.getAttribute('data-type')) || 'LANDSCAPE',
            orientation: (layoutObj ? layoutObj.orientation : rowElem.getAttribute('data-orientation')) || 'landscape',
            resolution: (layoutObj ? layoutObj.resolution : rowElem.getAttribute('data-resolution')) || '1920x1080',
            template: (layoutObj ? layoutObj.template_key : rowElem.getAttribute('data-template')) || '',
            zones: zonesData,
            creator: (layoutObj && layoutObj.creator && layoutObj.creator.name) ? layoutObj.creator.name : (rowElem.getAttribute('data-creator') || 'Admin'),
            updated: rowElem.getAttribute('data-updated') || 'Just now'
        };

        renderInspector(selectedLayoutData);
    }

    // Render Inspector Pane
    function renderInspector(data) {
        document.getElementById('inspector-state-empty').style.display = 'none';
        document.getElementById('inspector-state-active').style.display = 'flex';

        document.getElementById('ins-layout-name').textContent = data.name;
        document.getElementById('ins-badge-type').textContent = (data.type || '').toUpperCase();
        document.getElementById('ins-badge-type').className = 'zt-type-badge ' + (data.orientation || 'landscape');
        document.getElementById('ins-badge-res').textContent = data.resolution;

        const zoneList = Array.isArray(data.zones) ? data.zones : [];
        document.getElementById('ins-meta-zones').textContent = zoneList.length + ' Zones';
        document.getElementById('ins-meta-orientation').textContent = data.orientation === 'portrait' ? 'Portrait (9:16)' : 'Landscape (16:9)';
        document.getElementById('ins-meta-creator').textContent = data.creator || 'Admin';
        document.getElementById('ins-meta-updated').textContent = data.updated || 'Just now';
        document.getElementById('ins-zone-count-badge').textContent = zoneList.length + ' Zones';

        // Stage Bezel Preview
        const bezel = document.getElementById('ins-stage-bezel');
        bezel.className = 'zt-stage-bezel ' + (data.orientation || 'landscape');
        bezel.innerHTML = '';

        const zonesContainer = document.getElementById('ins-zones-container');
        zonesContainer.innerHTML = '';

        const isLandscape = (data.orientation || 'landscape').toLowerCase() === 'landscape';
        const baseW = isLandscape ? 1920 : 1080;
        const baseH = isLandscape ? 1080 : 1920;

        zoneList.forEach((zone, idx) => {
            let zx = Number(zone.x) || 0;
            let zy = Number(zone.y) || 0;
            let zw = Number(zone.width) || 100;
            let zh = Number(zone.height) || 100;

            if (zw > 100 || zh > 100) {
                zx = (zx / baseW) * 100;
                zy = (zy / baseH) * 100;
                zw = (zw / baseW) * 100;
                zh = (zh / baseH) * 100;
            }

            // Stage Zone
            const zoneElem = document.createElement('div');
            zoneElem.className = 'zt-stage-zone';
            zoneElem.style.left = zx + '%';
            zoneElem.style.top = zy + '%';
            zoneElem.style.width = zw + '%';
            zoneElem.style.height = zh + '%';
            zoneElem.style.position = 'absolute';
            zoneElem.style.overflow = 'hidden';
            zoneElem.style.boxSizing = 'border-box';
            zoneElem.style.border = '1px solid rgba(255, 255, 255, 0.3)';
            zoneElem.style.background = '#0f172a';

            const assignedMedia = (zone.items && zone.items.length > 0) ? zone.items[0] : null;

            if (assignedMedia && assignedMedia.url) {
                const isVideo = assignedMedia.type === 'video';
                zoneElem.innerHTML = `
                    ${zoneMediaMarkup(assignedMedia, zone)}
                    <div class="zt-zone-media-tag" style="position: absolute; bottom: 6px; left: 6px; right: 6px; display: flex; align-items: center; justify-content: space-between; z-index: 2; pointer-events: none;">
                        <span style="background: rgba(15,23,42,0.85); color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 65%;">
                            ${isVideo ? '🎬' : '🖼️'} ${escapeHtml(assignedMedia.name)}
                        </span>
                        <span style="background: rgba(2,132,199,0.9); color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 9px; font-weight: 800;">
                            ${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}
                        </span>
                    </div>
                `;
            } else {
                zoneElem.innerHTML = `
                    <span class="zone-lbl">${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}</span>
                    <span class="zone-dim">${Math.round(zw)}% × ${Math.round(zh)}%</span>
                `;
            }
            bezel.appendChild(zoneElem);

            // Inspector Zone breakdown item
            const itemElem = document.createElement('div');
            itemElem.className = 'zt-zone-item';
            
            const matchedPlaylist = AVAILABLE_PLAYLISTS.find(p => p.id == zone.playlist_id);
            const playlistName = matchedPlaylist ? matchedPlaylist.name : null;
            
            itemElem.innerHTML = `
                <div class="zt-zone-item-info">
                    <span class="zt-zone-item-name">${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}</span>
                    <span class="zt-zone-item-coords">Pos: (${Math.round(zx)}%, ${Math.round(zy)}%) • Size: (${Math.round(zw)}% × ${Math.round(zh)}%)</span>
                </div>
                <div>
                    ${assignedMedia ? `
                        <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #f0fdf4; color: #16a34a; font-weight: 600; border: 1px solid #bbf7d0; display: inline-flex; align-items: center; gap: 4px;">
                            ${assignedMedia.type === 'video' ? '🎬' : '🖼️'} ${escapeHtml(assignedMedia.name)}
                        </span>
                    ` : (playlistName ? `
                        <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #ecfdf5; color: #059669; font-weight: 600;">
                            ${escapeHtml(playlistName)}
                        </span>
                    ` : `
                        <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #f1f5f9; color: #64748b; font-weight: 600;">
                            No media assigned
                        </span>
                    `)}
                </div>
            `;
            zonesContainer.appendChild(itemElem);
        });
    }

    // Modal Control: Select Template Modal
    function openTemplateModal() {
        document.getElementById('template-modal-backdrop').classList.add('show');
    }

    function closeTemplateModal() {
        document.getElementById('template-modal-backdrop').classList.remove('show');
    }

    // Selecting a template from the grid (Image 1 flow)
    function selectTemplate(templateKey) {
        closeTemplateModal();
        // Redirects directly to Layout Editor (Image 1) with template preloaded
        window.location.href = `/layouts/create?template=${templateKey}`;
    }

    function closeNameModal() {
        document.getElementById('name-modal-backdrop').classList.remove('show');
    }

    function handleTemplateCreateSubmit(event) {
        // Regular submit
    }

    // =========================================================================
    // IMAGE 2: LAYOUT TEMPLATE SETTING MODAL HANDLERS
    // =========================================================================
    let idxLtsOrientation = 'landscape';
    let idxLtsResolution = '1920x1080';
    let idxBaseWidth = 1920;
    let idxBaseHeight = 1080;
    let idxLtsSections = [];
    let idxLtsSelectedIndex = 0;

    function openCustomLayoutDialog() {
        closeTemplateModal();
        idxLtsOrientation = 'landscape';
        idxLtsResolution = '1920x1080';
        idxBaseWidth = 1920;
        idxBaseHeight = 1080;
        idxLtsSelectedIndex = 0;
        idxLtsSections = [
            { id: 'section_1', name: 'Section 1', x: 0, y: 0, width: 1920, height: 1080, items: [] }
        ];

        document.getElementById('idx-lts-device-orientation').value = 'landscape';
        document.getElementById('idx-lts-device-resolution').value = '1920x1080';
        updateIdxLtsDropdown();
        renderIdxLtsCanvas();
        populateIdxLtsInputs();

        document.getElementById('custom-modal-backdrop').classList.add('show');
    }

    function closeCustomModal() {
        document.getElementById('custom-modal-backdrop').classList.remove('show');
    }

    function updateIdxLtsDropdown() {
        const select = document.getElementById('idx-lts-section-select');
        select.innerHTML = '';
        idxLtsSections.forEach((s, idx) => {
            const opt = document.createElement('option');
            opt.value = idx;
            opt.textContent = (idx + 1);
            if (idx === idxLtsSelectedIndex) opt.selected = true;
            select.appendChild(opt);
        });
    }

    function selectIdxLtsSection(index) {
        idxLtsSelectedIndex = index;
        populateIdxLtsInputs();
        renderIdxLtsCanvas();
    }

    function populateIdxLtsInputs() {
        const sec = idxLtsSections[idxLtsSelectedIndex];
        if (!sec) return;
        document.getElementById('idx-lts-coord-x').value = sec.x;
        document.getElementById('idx-lts-coord-y').value = sec.y;
        document.getElementById('idx-lts-coord-w').value = sec.width;
        document.getElementById('idx-lts-coord-h').value = sec.height;
    }

    function updateIdxLtsProp(prop, val) {
        const sec = idxLtsSections[idxLtsSelectedIndex];
        if (!sec || isNaN(val)) return;
        if (prop === 'x') sec.x = Math.max(0, Math.min(val, idxBaseWidth - sec.width));
        if (prop === 'y') sec.y = Math.max(0, Math.min(val, idxBaseHeight - sec.height));
        if (prop === 'w') sec.width = Math.max(50, Math.min(val, idxBaseWidth - sec.x));
        if (prop === 'h') sec.height = Math.max(50, Math.min(val, idxBaseHeight - sec.y));
        renderIdxLtsCanvas();
    }

    function handleIdxLtsOrientChange(newOrient) {
        idxLtsOrientation = newOrient;
        idxBaseWidth = idxLtsOrientation === 'landscape' ? 1920 : 1080;
        idxBaseHeight = idxLtsOrientation === 'landscape' ? 1080 : 1920;

        if (idxLtsSections.length === 1) {
            idxLtsSections[0].x = 0;
            idxLtsSections[0].y = 0;
            idxLtsSections[0].width = idxBaseWidth;
            idxLtsSections[0].height = idxBaseHeight;
        }

        renderIdxLtsCanvas();
        populateIdxLtsInputs();
    }

    function handleIdxLtsResChange(res) {
        idxLtsResolution = res;
    }

    function renderIdxLtsCanvas() {
        const frame = document.getElementById('idx-lts-screen-frame');
        frame.className = 'zt-lts-screen-frame ' + idxLtsOrientation;
        frame.innerHTML = '';

        idxLtsSections.forEach((sec, idx) => {
            const block = document.createElement('div');
            const isActive = idx === idxLtsSelectedIndex;
            block.className = 'zt-lts-section-block ' + (isActive ? 'active' : 'inactive');
            block.style.left = (sec.x / idxBaseWidth * 100) + '%';
            block.style.top = (sec.y / idxBaseHeight * 100) + '%';
            block.style.width = (sec.width / idxBaseWidth * 100) + '%';
            block.style.height = (sec.height / idxBaseHeight * 100) + '%';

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
                    startIdxLtsResize(e, sec, block, textSpan);
                });
                block.appendChild(handle);

                // Drag block to move X and Y
                block.addEventListener('mousedown', function (e) {
                    if (e.target.closest('.zt-lts-resize-handle')) return;
                    e.preventDefault();
                    startIdxLtsMove(e, sec, block);
                });
            } else {
                block.onclick = (e) => {
                    e.stopPropagation();
                    selectIdxLtsSection(idx);
                    document.getElementById('idx-lts-section-select').value = idx;
                };
            }

            frame.appendChild(block);
        });
    }

    function startIdxLtsResize(e, sec, block, textSpan) {
        const frame = document.getElementById('idx-lts-screen-frame');
        const frameRect = frame.getBoundingClientRect();
        const scaleX = idxBaseWidth / frameRect.width;
        const scaleY = idxBaseHeight / frameRect.height;

        const startMouseX = e.clientX;
        const startMouseY = e.clientY;
        const startWidth = sec.width;
        const startHeight = sec.height;

        function onMouseMove(moveEvent) {
            const dx = (moveEvent.clientX - startMouseX) * scaleX;
            const dy = (moveEvent.clientY - startMouseY) * scaleY;

            let newW = Math.round(startWidth + dx);
            let newH = Math.round(startHeight + dy);

            newW = Math.max(50, Math.min(newW, idxBaseWidth - sec.x));
            newH = Math.max(50, Math.min(newH, idxBaseHeight - sec.y));

            sec.width = newW;
            sec.height = newH;

            block.style.width = (sec.width / idxBaseWidth * 100) + '%';
            block.style.height = (sec.height / idxBaseHeight * 100) + '%';
            textSpan.textContent = `${sec.width} X ${sec.height}`;

            const inputW = document.getElementById('idx-lts-coord-w');
            const inputH = document.getElementById('idx-lts-coord-h');
            if (inputW) inputW.value = sec.width;
            if (inputH) inputH.value = sec.height;
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove);
            window.removeEventListener('mouseup', onMouseUp);
        }

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
    }

    function startIdxLtsMove(e, sec, block) {
        const frame = document.getElementById('idx-lts-screen-frame');
        const frameRect = frame.getBoundingClientRect();
        const scaleX = idxBaseWidth / frameRect.width;
        const scaleY = idxBaseHeight / frameRect.height;

        const startMouseX = e.clientX;
        const startMouseY = e.clientY;
        const startX = sec.x;
        const startY = sec.y;

        function onMouseMove(moveEvent) {
            const dx = (moveEvent.clientX - startMouseX) * scaleX;
            const dy = (moveEvent.clientY - startMouseY) * scaleY;

            let newX = Math.round(startX + dx);
            let newY = Math.round(startY + dy);

            newX = Math.max(0, Math.min(newX, idxBaseWidth - sec.width));
            newY = Math.max(0, Math.min(newY, idxBaseHeight - sec.height));

            sec.x = newX;
            sec.y = newY;

            block.style.left = (sec.x / idxBaseWidth * 100) + '%';
            block.style.top = (sec.y / idxBaseHeight * 100) + '%';

            const inputX = document.getElementById('idx-lts-coord-x');
            const inputY = document.getElementById('idx-lts-coord-y');
            if (inputX) inputX.value = sec.x;
            if (inputY) inputY.value = sec.y;
        }

        function onMouseUp() {
            window.removeEventListener('mousemove', onMouseMove);
            window.removeEventListener('mouseup', onMouseUp);
        }

        window.addEventListener('mousemove', onMouseMove);
        window.addEventListener('mouseup', onMouseUp);
    }

    function addNewIdxLtsSection() {
        const nextIdx = idxLtsSections.length + 1;
        let newX = 0, newY = 0, newW = idxBaseWidth, newH = Math.round(idxBaseHeight / 2);

        if (idxLtsSections.length === 1) {
            idxLtsSections[0].height = Math.round(idxBaseHeight / 2);
            newY = Math.round(idxBaseHeight / 2);
            newH = Math.round(idxBaseHeight / 2);
        } else if (idxLtsSections.length === 2) {
            newX = Math.round(idxBaseWidth / 2);
            newY = Math.round(idxBaseHeight / 2);
            newW = Math.round(idxBaseWidth / 2);
            newH = Math.round(idxBaseHeight / 2);
        }

        idxLtsSections.push({
            id: 'section_' + nextIdx,
            name: 'Section ' + nextIdx,
            x: newX,
            y: newY,
            width: newW,
            height: newH,
            items: []
        });

        idxLtsSelectedIndex = idxLtsSections.length - 1;
        updateIdxLtsDropdown();
        populateIdxLtsInputs();
        renderIdxLtsCanvas();
    }

    function addOverlayIdxLtsSection() {
        const nextIdx = idxLtsSections.length + 1;
        idxLtsSections.push({
            id: 'section_' + nextIdx,
            name: 'Overlay Section ' + nextIdx,
            x: Math.round(idxBaseWidth * 0.1),
            y: Math.round(idxBaseHeight * 0.1),
            width: Math.round(idxBaseWidth * 0.4),
            height: Math.round(idxBaseHeight * 0.4),
            items: []
        });

        idxLtsSelectedIndex = idxLtsSections.length - 1;
        updateIdxLtsDropdown();
        populateIdxLtsInputs();
        renderIdxLtsCanvas();
    }

    function autoFillIdxLtsSection() {
        if (!idxLtsSections || idxLtsSections.length === 0) return;
        autoFitAllSections(idxLtsSections, idxBaseWidth, idxBaseHeight, idxLtsOrientation);
        populateIdxLtsInputs();
        renderIdxLtsCanvas();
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

    function removeIdxLtsSection() {
        if (idxLtsSections.length <= 1) {
            alert('A layout must contain at least one section.');
            return;
        }

        idxLtsSections.splice(idxLtsSelectedIndex, 1);
        idxLtsSelectedIndex = Math.max(0, idxLtsSelectedIndex - 1);
        updateIdxLtsDropdown();
        populateIdxLtsInputs();
        renderIdxLtsCanvas();
    }

    // NEXT button clicked in Image 2 modal -> Takes user to Image 1 (Layout Editor)
    function submitIdxLtsToEditor() {
        closeCustomModal();
        sessionStorage.setItem('custom_layout_sections', JSON.stringify(idxLtsSections));
        sessionStorage.setItem('custom_layout_orient', idxLtsOrientation);
        sessionStorage.setItem('custom_layout_res', idxLtsResolution);
        window.location.href = `/layouts/create?custom=1&orientation=${idxLtsOrientation}&resolution=${idxLtsResolution}`;
    }

    let editZonesSnapshot = null;

    function applyFitToBlock(block, zone) {
        if (!block || !zone) return;
        const fit = mediaFitValue(zone);
        const align = mediaAlignValue(zone);
        block.querySelectorAll('[data-fit-choice]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-fit-choice') === fit);
        });
        block.querySelectorAll('[data-align-choice]').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-align-choice') === align);
        });
        const media = block.querySelector('.zt-zone-fit-media');
        if (media) {
            media.style.objectFit = fit;
            media.style.objectPosition = mediaObjectPosition(align);
        }
        const hint = block.querySelector('.zt-fit-hint');
        if (hint) hint.textContent = MEDIA_FIT_HINTS[fit] || '';
    }

    function handleEditZoneChoiceClick(event) {
        const block = event.target.closest('[data-edit-zone]');
        if (!block) return;
        const fitBtn = event.target.closest('[data-fit-choice]');
        const alignBtn = event.target.closest('[data-align-choice]');
        if (!fitBtn && !alignBtn) return;
        event.preventDefault();
        const index = Number(block.getAttribute('data-edit-zone'));
        if (fitBtn) setEditZoneFit(index, fitBtn.getAttribute('data-fit-choice'));
        if (alignBtn) setEditZoneAlign(index, alignBtn.getAttribute('data-align-choice'));
    }

    function setEditZoneFit(index, fit) {
        updateEditZone(index, 'media_fit', fit);
        const block = document.querySelector('[data-edit-zone="' + index + '"]');
        if (block && selectedLayoutData && selectedLayoutData.zones[index]) {
            applyFitToBlock(block, selectedLayoutData.zones[index]);
        }
    }

    function setEditZoneAlign(index, align) {
        updateEditZone(index, 'media_align', align);
        const block = document.querySelector('[data-edit-zone="' + index + '"]');
        if (block && selectedLayoutData && selectedLayoutData.zones[index]) {
            applyFitToBlock(block, selectedLayoutData.zones[index]);
        }
    }

    // Edit Layout & Zones Modal
    function openEditModalForSelected() {
        if (!selectedLayoutData) return;

        const form = document.getElementById('edit-layout-form');
        form.action = `/layouts/${selectedLayoutData.id}`;
        document.getElementById('edit-layout-name-input').value = selectedLayoutData.name;

        editZonesSnapshot = JSON.parse(JSON.stringify(selectedLayoutData.zones || []));
        selectedLayoutData.zones.forEach(function (z) {
            if (!z.media_fit) z.media_fit = 'cover';
            if (!z.media_align) z.media_align = 'center';
        });

        const container = document.getElementById('edit-zones-list');
        container.innerHTML = '';
        if (!container.dataset.fitBound) {
            container.dataset.fitBound = '1';
            container.addEventListener('click', handleEditZoneChoiceClick);
        }

        selectedLayoutData.zones.forEach((z, idx) => {
            const block = document.createElement('div');
            block.setAttribute('data-edit-zone', String(idx));
            block.style.background = '#f8fafc';
            block.style.padding = '12px';
            block.style.borderRadius = '8px';
            block.style.border = '1px solid #e2e8f0';

            let optionsHtml = '<option value="">-- No Playlist Assigned --</option>';
            AVAILABLE_PLAYLISTS.forEach(pl => {
                const sel = (pl.id == z.playlist_id) ? 'selected' : '';
                optionsHtml += `<option value="${pl.id}" ${sel}>${escapeHtml(pl.name)} (${pl.items_count || 0} items)</option>`;
            });

            const assignedMedia = (z.items && z.items.length > 0) ? z.items[0] : null;
            const aspect = zoneAspectRatio(z, selectedLayoutData.orientation);
            const previewInner = (assignedMedia && assignedMedia.url)
                ? zoneMediaMarkup(assignedMedia, z)
                : '<div class="zt-edit-zone-empty">No video in this section yet</div>';
            const mediaName = (assignedMedia && assignedMedia.name)
                ? `<div class="zt-edit-zone-filename">${escapeHtml(assignedMedia.name)}</div>`
                : '';

            block.innerHTML = `
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                    <strong style="font-size: 13px; color: #0f172a;">${escapeHtml(z.name || ('Section ' + (idx + 1)))}</strong>
                    <span style="font-size: 11px; color: #64748b;">(${Math.round(Number(z.width) || 0)}% × ${Math.round(Number(z.height) || 0)}%)</span>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <label style="font-size: 11px; color: #475569; display: block; margin-bottom: 3px;">Zone Title</label>
                        <input type="text" value="${escapeHtml(z.name || '')}" onchange="updateEditZone(${idx}, 'name', this.value)" style="width: 100%; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; box-sizing: border-box;">
                    </div>
                    <div>
                        <label style="font-size: 11px; color: #475569; display: block; margin-bottom: 3px;">Assigned Playlist</label>
                        <select onchange="updateEditZone(${idx}, 'playlist_id', this.value)" style="width: 100%; padding: 6px 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; box-sizing: border-box;">
                            ${optionsHtml}
                        </select>
                    </div>
                </div>
                <div class="zt-zone-fit-panel">
                    <div>
                        <label>Video in this section</label>
                        <div class="zt-fit-choices">${fitChoiceButtons(mediaFitValue(z))}</div>
                    </div>
                    <div>
                        <label>Align</label>
                        <div class="zt-fit-choices">${alignChoiceButtons(mediaAlignValue(z))}</div>
                    </div>
                    <div class="zt-edit-zone-stage" style="aspect-ratio: ${aspect};">
                        ${previewInner}
                    </div>
                    ${mediaName}
                    <p class="zt-fit-hint">${escapeHtml(MEDIA_FIT_HINTS[mediaFitValue(z)] || '')}</p>
                </div>
            `;
            container.appendChild(block);
        });

        document.getElementById('edit-zones-json').value = JSON.stringify(selectedLayoutData.zones);
        document.getElementById('edit-modal-backdrop').classList.add('show');
    }

    function updateEditZone(index, prop, value) {
        if (!selectedLayoutData || !selectedLayoutData.zones[index]) return;
        selectedLayoutData.zones[index][prop] = value;
        document.getElementById('edit-zones-json').value = JSON.stringify(selectedLayoutData.zones);
    }

    function closeEditModal() {
        if (editZonesSnapshot && selectedLayoutData) {
            selectedLayoutData.zones = editZonesSnapshot;
            editZonesSnapshot = null;
            const zonesInput = document.getElementById('edit-zones-json');
            if (zonesInput) zonesInput.value = JSON.stringify(selectedLayoutData.zones);
        }
        document.getElementById('edit-modal-backdrop').classList.remove('show');
    }

    let previewOrientation = 'landscape';

    function layoutDataFromId(layoutId) {
        const layoutObj = (typeof ALL_LAYOUTS_MAP !== 'undefined' && ALL_LAYOUTS_MAP) ? ALL_LAYOUTS_MAP[layoutId] : null;
        const row = document.querySelector('.zt-layout-row[data-layout-id="' + layoutId + '"]');
        if (!layoutObj && !row) return null;

        let zonesData = [];
        if (layoutObj && Array.isArray(layoutObj.zones)) {
            zonesData = layoutObj.zones;
        } else if (row) {
            try {
                zonesData = JSON.parse(row.getAttribute('data-zones') || '[]');
            } catch (e) {
                zonesData = [];
            }
        }

        return {
            id: layoutId,
            name: layoutObj ? layoutObj.name : (row ? row.getAttribute('data-name') : 'Layout'),
            orientation: (layoutObj ? layoutObj.orientation : (row ? row.getAttribute('data-orientation') : 'landscape')) || 'landscape',
            zones: zonesData
        };
    }

    function showLayoutPreview(data) {
        if (!data) return;
        previewOrientation = String(data.orientation || 'landscape').toLowerCase();
        const title = document.getElementById('preview-modal-title');
        if (title) title.textContent = (data.name || 'Layout') + ' — Preview';

        const backdrop = document.getElementById('preview-modal-backdrop');
        const screen = document.getElementById('simulation-screen');
        if (!backdrop || !screen) return;

        backdrop.classList.add('show');
        screen.innerHTML = '';

        const isLandscape = previewOrientation === 'landscape';
        const baseW = isLandscape ? 1920 : 1080;
        const baseH = isLandscape ? 1080 : 1920;
        const zones = Array.isArray(data.zones) ? data.zones : [];

        zones.forEach(function (zone, idx) {
            let zx = Number(zone.x) || 0;
            let zy = Number(zone.y) || 0;
            let zw = Number(zone.width) || 100;
            let zh = Number(zone.height) || 100;
            if (zw > 100 || zh > 100) {
                zx = (zx / baseW) * 100;
                zy = (zy / baseH) * 100;
                zw = (zw / baseW) * 100;
                zh = (zh / baseH) * 100;
            }

            const zEl = document.createElement('div');
            zEl.className = 'zt-sim-zone';
            zEl.style.left = zx + '%';
            zEl.style.top = zy + '%';
            zEl.style.width = zw + '%';
            zEl.style.height = zh + '%';

            const assignedMedia = (zone.items && zone.items.length > 0) ? zone.items[0] : null;
            if (assignedMedia && assignedMedia.url) {
                const isVideo = assignedMedia.type === 'video';
                zEl.innerHTML = zoneMediaMarkup(assignedMedia, zone) + `
                    <div class="zt-sim-caption">
                        <span class="zt-sim-name">${isVideo ? '🎬' : '🖼️'} ${escapeHtml(assignedMedia.name || '')}</span>
                        <span class="zt-sim-section">${escapeHtml(zone.name || ('Section ' + (idx + 1)))}</span>
                    </div>
                `;
            } else {
                zEl.style.display = 'flex';
                zEl.style.flexDirection = 'column';
                zEl.style.alignItems = 'center';
                zEl.style.justifyContent = 'center';
                zEl.style.background = '#0f172a';
                zEl.innerHTML = `
                    <div style="font-weight: 700; font-size: 13px; color: #38bdf8;">${escapeHtml(zone.name || ('Section ' + (idx + 1)))}</div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">No media assigned</div>
                `;
            }
            screen.appendChild(zEl);
        });

        fitLayoutPreviewScreen();
        requestAnimationFrame(fitLayoutPreviewScreen);
    }

    function fitLayoutPreviewScreen() {
        const screen = document.getElementById('simulation-screen');
        const stage = document.getElementById('preview-stage');
        if (!screen || !stage) return;

        const ratio = previewOrientation === 'landscape' ? (16 / 9) : (9 / 16);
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

    function openLayoutPreview() {
        if (!selectedLayoutData) return;
        showLayoutPreview(selectedLayoutData);
    }

    function openLayoutPreviewById(layoutId) {
        if (selectedLayoutData && String(selectedLayoutData.id) === String(layoutId)) {
            showLayoutPreview(selectedLayoutData);
            return;
        }
        showLayoutPreview(layoutDataFromId(layoutId));
    }

    function closeLayoutPreview() {
        const screen = document.getElementById('simulation-screen');
        if (screen) {
            screen.querySelectorAll('video').forEach(function (video) {
                try { video.pause(); video.removeAttribute('src'); video.load(); } catch (e) {}
            });
            screen.innerHTML = '';
        }
        const backdrop = document.getElementById('preview-modal-backdrop');
        if (backdrop) backdrop.classList.remove('show');
    }

    window.addEventListener('resize', function () {
        const backdrop = document.getElementById('preview-modal-backdrop');
        if (backdrop && backdrop.classList.contains('show')) {
            fitLayoutPreviewScreen();
        }
    });

    function handleEditLayoutSubmit(event) {
        editZonesSnapshot = null;
        document.getElementById('edit-zones-json').value = JSON.stringify(selectedLayoutData.zones);
    }

    // Duplicate Layout
    function duplicateSelectedLayout() {
        if (!selectedLayoutId) return;
        if (!confirm('Duplicate this layout?')) return;

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/layouts/${selectedLayoutId}/duplicate`;
        form.innerHTML = `@csrf`;
        document.body.appendChild(form);
        form.submit();
    }

    // Delete Layouts
    function deleteSelectedLayouts() {
        const checked = Array.from(document.querySelectorAll('.layout-row-cb:checked')).map(cb => cb.value);
        if (checked.length === 0 && selectedLayoutId) {
            checked.push(selectedLayoutId);
        }

        if (checked.length === 0) {
            alert('Please select at least one layout to delete.');
            return;
        }

        if (!confirm(`Are you sure you want to delete ${checked.length} layout(s)? This action cannot be undone.`)) {
            return;
        }

        document.getElementById('bulk-delete-ids').value = checked.join(',');
        document.getElementById('bulk-delete-layout-form').submit();
    }

    // Checkbox & Selection state handling
    function handleRowCheckboxChange(cbElem, event) {
        if (event) event.stopPropagation();

        const checkedBoxes = Array.from(document.querySelectorAll('.layout-row-cb:checked'));
        const defaultActions = document.getElementById('layout-default-actions');
        const selectedActions = document.getElementById('layout-selected-actions');

        const activeState = document.getElementById('inspector-state-active');
        const emptyState = document.getElementById('inspector-state-empty');
        const multiState = document.getElementById('inspector-state-multi');

        // Update active-row styling
        document.querySelectorAll('.zt-layout-row').forEach(row => {
            const cb = row.querySelector('.layout-row-cb');
            if (cb && cb.checked) {
                row.classList.add('active-row');
            } else {
                row.classList.remove('active-row');
            }
        });

        if (checkedBoxes.length === 0) {
            clearInspector();
        } else if (checkedBoxes.length === 1) {
            // Exactly 1 layout checked -> Single Inspector state
            if (defaultActions) defaultActions.style.display = 'none';
            if (selectedActions) selectedActions.style.display = 'flex';

            if (emptyState) emptyState.style.display = 'none';
            if (multiState) multiState.style.display = 'none';
            if (activeState) activeState.style.display = 'flex';

            const targetRow = checkedBoxes[0].closest('.zt-layout-row');
            showLayoutDetailsFromRow(targetRow);
        } else {
            // More than 1 layout checked -> Multi-layout dropdown accordion state (Media library style)!
            if (defaultActions) defaultActions.style.display = 'none';
            if (selectedActions) selectedActions.style.display = 'flex';

            if (emptyState) emptyState.style.display = 'none';
            if (activeState) activeState.style.display = 'none';
            if (multiState) multiState.style.display = 'flex';

            const heading = document.getElementById('multi-layout-selected-heading');
            if (heading) {
                heading.textContent = checkedBoxes.length + ' Layouts Selected';
            }

            buildMultiLayoutAccordion(checkedBoxes);
        }
    }

    function generateLayoutDetailsHtml(data) {
        const isLandscape = (data.orientation || 'landscape').toLowerCase() === 'landscape';
        const baseW = isLandscape ? 1920 : 1080;
        const baseH = isLandscape ? 1080 : 1920;
        const zoneList = Array.isArray(data.zones) ? data.zones : [];

        let zonesHtml = '';
        let zoneItemsHtml = '';

        zoneList.forEach((zone, idx) => {
            let zx = Number(zone.x) || 0;
            let zy = Number(zone.y) || 0;
            let zw = Number(zone.width) || 100;
            let zh = Number(zone.height) || 100;

            if (zw > 100 || zh > 100) {
                zx = (zx / baseW) * 100;
                zy = (zy / baseH) * 100;
                zw = (zw / baseW) * 100;
                zh = (zh / baseH) * 100;
            }

            const assignedMedia = (zone.items && zone.items.length > 0) ? zone.items[0] : null;

            let zoneInner = '';
            if (assignedMedia && assignedMedia.url) {
                const isVideo = assignedMedia.type === 'video';
                zoneInner = `
                    ${zoneMediaMarkup(assignedMedia, zone)}
                    <div class="zt-zone-media-tag" style="position: absolute; bottom: 4px; left: 4px; right: 4px; display: flex; align-items: center; justify-content: space-between; z-index: 2; pointer-events: none;">
                        <span style="background: rgba(15,23,42,0.85); color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 9px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 65%;">
                            ${isVideo ? '🎬' : '🖼️'} ${escapeHtml(assignedMedia.name)}
                        </span>
                        <span style="background: rgba(2,132,199,0.9); color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 8px; font-weight: 800;">
                            ${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}
                        </span>
                    </div>
                `;
            } else {
                zoneInner = `
                    <span class="zone-lbl" style="font-weight: 700; font-size: 11px;">${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}</span>
                    <span class="zone-dim" style="font-size: 9px; color: #94a3b8; margin-top: 2px;">${Math.round(zw)}% × ${Math.round(zh)}%</span>
                `;
            }

            zonesHtml += `
                <div class="zt-stage-zone" style="position: absolute; left: ${zx}%; top: ${zy}%; width: ${zw}%; height: ${zh}%; overflow: hidden; box-sizing: border-box; border: 1px solid rgba(255, 255, 255, 0.3); background: #0f172a;">
                    ${zoneInner}
                </div>
            `;

            const matchedPlaylist = AVAILABLE_PLAYLISTS.find(p => p.id == zone.playlist_id);
            const playlistName = matchedPlaylist ? matchedPlaylist.name : null;

            zoneItemsHtml += `
                <div class="zt-zone-item" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 12px; background: #fff; border-radius: 6px; border: 1px solid #e2e8f0; font-size: 12px; margin-bottom: 6px;">
                    <div class="zt-zone-item-info" style="display: flex; flex-direction: column;">
                        <span class="zt-zone-item-name" style="font-weight: 600; color: #0f172a;">${escapeHtml(zone.name || ('Zone ' + (idx + 1)))}</span>
                        <span class="zt-zone-item-coords" style="font-size: 11px; color: #64748b;">Pos: (${Math.round(zx)}%, ${Math.round(zy)}%) • Size: (${Math.round(zw)}% × ${Math.round(zh)}%)</span>
                    </div>
                    <div>
                        ${assignedMedia ? `
                            <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #f0fdf4; color: #16a34a; font-weight: 600; border: 1px solid #bbf7d0; display: inline-flex; align-items: center; gap: 4px;">
                                ${assignedMedia.type === 'video' ? '🎬' : '🖼️'} ${escapeHtml(assignedMedia.name)}
                            </span>
                        ` : (playlistName ? `
                            <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #ecfdf5; color: #059669; font-weight: 600;">
                                ${escapeHtml(playlistName)}
                            </span>
                        ` : `
                            <span style="font-size: 11px; padding: 3px 8px; border-radius: 4px; background: #f1f5f9; color: #64748b; font-weight: 600;">
                                No media assigned
                            </span>
                        `)}
                    </div>
                </div>
            `;
        });

        return `
            <div style="display: flex; flex-direction: column; gap: 14px;">
                {{-- Detail Header --}}
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 8px; border-bottom: 1px solid #eef2f6;">
                    <div>
                        <h4 style="margin: 0 0 2px 0; font-size: 15px; font-weight: 700; color: #0f172a;">${escapeHtml(data.name)}</h4>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span class="zt-type-badge ${data.orientation || 'landscape'}" style="font-size: 10px; padding: 1px 6px;">${(data.type || '').toUpperCase()}</span>
                            <span style="color: #64748b; font-size: 11px;">${data.resolution || '1920 × 1080'}</span>
                        </div>
                    </div>
                    <button type="button" class="zt-ins-options-btn" onclick="window.location.href='/layouts/${data.id}/edit'" title="Edit Layout" style="width: 28px; height: 28px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4L16.5 3.5z"/></svg>
                    </button>
                </div>

                {{-- Interactive Visual Stage Preview --}}
                <div class="zt-ins-stage-card" style="background: #0f172a; border-radius: 10px; padding: 14px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <div class="zt-stage-bezel ${data.orientation || 'landscape'}" style="position: relative; overflow: hidden; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                        ${zonesHtml}
                    </div>
                </div>

                {{-- Metadata Grid --}}
                <div class="zt-ins-meta-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px;">
                    <div class="zt-meta-item">
                        <small style="color: #64748b; font-size: 11px; display: block;">Total Zones</small>
                        <strong style="color: #0f172a; font-size: 13px;">${zoneList.length} Zones</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small style="color: #64748b; font-size: 11px; display: block;">Orientation</small>
                        <strong style="color: #0f172a; font-size: 13px;">${data.orientation === 'portrait' ? 'Portrait (9:16)' : 'Landscape (16:9)'}</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small style="color: #64748b; font-size: 11px; display: block;">Created By</small>
                        <strong style="color: #0f172a; font-size: 13px;">${escapeHtml(data.creator || 'Admin')}</strong>
                    </div>
                    <div class="zt-meta-item">
                        <small style="color: #64748b; font-size: 11px; display: block;">Last Updated</small>
                        <strong style="color: #0f172a; font-size: 13px;">${escapeHtml(data.updated || 'Just now')}</strong>
                    </div>
                </div>

                {{-- Configured Zones Breakdown --}}
                <div class="zt-zone-list-card" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
                    <div class="zt-zone-list-head" style="padding: 8px 12px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; font-size: 11px; font-weight: 700; color: #475569;">
                        <span>CONFIGURED ZONES</span>
                        <span style="background: #e2e8f0; color: #334155; padding: 2px 6px; border-radius: 4px; font-size: 11px;">${zoneList.length} Zones</span>
                    </div>
                    <div style="padding: 8px; background: #fafafa;">
                        ${zoneItemsHtml || '<div style="font-size: 12px; color: #64748b; text-align: center; padding: 8px;">No zones configured</div>'}
                    </div>
                </div>

                {{-- Action Buttons --}}
                <div class="zt-ins-foot" style="display: flex; gap: 8px; padding-top: 4px; flex-wrap: wrap;">
                    <button type="button" class="zt-btn-ins-primary" onclick="window.location.href='/layouts/${data.id}/edit'" style="flex: 1; padding: 8px 12px; background: #059669; color: #fff; border: none; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                        Edit Layout Zones
                    </button>
                    <button type="button" class="zt-btn-ins-preview" onclick="openLayoutPreviewById(${data.id})" style="padding: 8px 12px;">
                        Preview
                    </button>
                    <button type="button" class="zt-btn-ins-sec" onclick="duplicateSpecificLayout(${data.id})" style="padding: 8px 12px; background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                        Duplicate
                    </button>
                    <button type="button" class="zt-btn-ins-sec" onclick="deleteSpecificLayout(${data.id})" style="padding: 8px 12px; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;">
                        Delete
                    </button>
                </div>
            </div>
        `;
    }

    function buildMultiLayoutAccordion(checkedBoxes) {
        const container = document.getElementById('multi-layout-accordion-container');
        if (!container) return;
        container.innerHTML = '';

        checkedBoxes.forEach(function (cb, cardIdx) {
            const row = cb.closest('.zt-layout-row');
            if (!row) return;

            const layoutId = row.getAttribute('data-layout-id');
            const layoutObj = (typeof ALL_LAYOUTS_MAP !== 'undefined' && ALL_LAYOUTS_MAP) ? ALL_LAYOUTS_MAP[layoutId] : null;

            let zonesData = [];
            if (layoutObj && Array.isArray(layoutObj.zones)) {
                zonesData = layoutObj.zones;
            } else {
                try {
                    zonesData = JSON.parse(row.getAttribute('data-zones') || '[]');
                } catch (e) {
                    zonesData = [];
                }
            }

            const data = {
                id: layoutId,
                name: layoutObj ? layoutObj.name : row.getAttribute('data-name'),
                type: (layoutObj ? layoutObj.type : row.getAttribute('data-type')) || 'LANDSCAPE',
                orientation: (layoutObj ? layoutObj.orientation : row.getAttribute('data-orientation')) || 'landscape',
                resolution: (layoutObj ? layoutObj.resolution : row.getAttribute('data-resolution')) || '1920x1080',
                template: (layoutObj ? layoutObj.template_key : row.getAttribute('data-template')) || '',
                zones: zonesData,
                creator: (layoutObj && layoutObj.creator && layoutObj.creator.name) ? layoutObj.creator.name : (row.getAttribute('data-creator') || 'Admin'),
                updated: row.getAttribute('data-updated') || 'Just now'
            };

            const isLandscape = data.orientation.toLowerCase() === 'landscape';

            // Miniature thumbnail zones
            let thumbZonesHtml = '';
            const zoneCount = data.zones.length;
            if (zoneCount <= 1) {
                thumbZonesHtml = '<div style="width:100%; height:100%; background:#475569;"></div>';
            } else {
                const bgColors = ['#64748b', '#475569', '#334155', '#1e293b'];
                data.zones.forEach((z, zIdx) => {
                    let zx = Number(z.x) || 0;
                    let zy = Number(z.y) || 0;
                    let zw = Number(z.width) || 100;
                    let zh = Number(z.height) || 100;
                    if (zw > 100 || zh > 100) {
                        const bW = isLandscape ? 1920 : 1080;
                        const bH = isLandscape ? 1080 : 1920;
                        zx = (zx / bW) * 100;
                        zy = (zy / bH) * 100;
                        zw = (zw / bW) * 100;
                        zh = (zh / bH) * 100;
                    }
                    const bgColor = bgColors[zIdx % bgColors.length];
                    thumbZonesHtml += `<div style="position: absolute; left: ${zx}%; top: ${zy}%; width: ${zw}%; height: ${zh}%; background: ${bgColor}; border: 0.5px solid #0f172a; box-sizing: border-box;"></div>`;
                });
            }

            const card = document.createElement('div');
            card.className = 'zt-multi-item-card';

            const header = document.createElement('div');
            header.className = 'zt-multi-item-header';
            header.innerHTML = `
                <div class="zt-multi-item-thumb zt-layout-thumb ${isLandscape ? 'landscape' : 'portrait'}" style="position: relative; overflow: hidden; background: #0f172a; border-radius: 4px; border: 1px solid #334155; width: 44px; height: ${isLandscape ? '25px' : '44px'};">
                    ${thumbZonesHtml}
                </div>
                <span class="zt-multi-item-name" title="${escapeHtml(data.name)}">${escapeHtml(data.name)}</span>
                <span class="zt-type-badge ${isLandscape ? 'landscape' : 'portrait'}" style="font-size: 10px; padding: 2px 6px;">${(data.type || '').toUpperCase()}</span>
                <button type="button" class="zt-multi-item-chevron-btn" title="Toggle Layout Details" aria-label="Toggle Details">
                    <span class="zt-multi-item-chevron">▼</span>
                </button>
            `;

            const body = document.createElement('div');
            body.className = 'zt-multi-item-body';
            body.innerHTML = generateLayoutDetailsHtml(data);

            header.addEventListener('click', function () {
                const isExpanded = card.classList.contains('expanded');

                // Collapse other cards
                container.querySelectorAll('.zt-multi-item-card').forEach(c => {
                    c.classList.remove('expanded');
                    const b = c.querySelector('.zt-multi-item-body');
                    if (b) {
                        b.style.display = 'none';
                        b.querySelectorAll('video').forEach(v => { try { v.pause(); } catch(e){} });
                    }
                });

                if (!isExpanded) {
                    card.classList.add('expanded');
                    body.style.display = 'block';
                    body.querySelectorAll('video').forEach(v => { try { v.play(); } catch(e){} });
                    setTimeout(function() {
                        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }, 50);
                }
            });

            card.appendChild(header);
            card.appendChild(body);
            container.appendChild(card);
        });
    }

    function duplicateSpecificLayout(layoutId) {
        if (!layoutId) return;
        if (!confirm('Duplicate this layout?')) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/layouts/${layoutId}/duplicate`;
        form.innerHTML = `@csrf`;
        document.body.appendChild(form);
        form.submit();
    }

    function deleteSpecificLayout(layoutId) {
        if (!layoutId) return;
        if (!confirm('Are you sure you want to delete this layout? This action cannot be undone.')) return;
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/layouts/${layoutId}`;
        form.innerHTML = `@csrf<input type="hidden" name="_method" value="DELETE">`;
        document.body.appendChild(form);
        form.submit();
    }

    function toggleSelectAllLayouts(isChecked) {
        document.querySelectorAll('.layout-row-cb').forEach(cb => {
            cb.checked = isChecked;
        });
        handleRowCheckboxChange(null);
    }

    // Backdrop click close
    function handleBackdropClick(event) {
        closeTemplateModal();
        closeNameModal();
        closeCustomModal();
        closeEditModal();
    }

    // Search input
    function handleLayoutSearch(event) {
        if (event.key === 'Enter') {
            submitLayoutSearch();
        }
    }

    function submitLayoutSearch() {
        const q = document.getElementById('layout-search-input').value.trim();
        const url = new URL(window.location.href);
        if (q) {
            url.searchParams.set('q', q);
        } else {
            url.searchParams.delete('q');
        }
        window.location.href = url.toString();
    }

    function sortTable(column) {
        const url = new URL(window.location.href);
        const currentSort = url.searchParams.get('sort');
        const currentDir = url.searchParams.get('direction') || 'desc';
        const newDir = (currentSort === column && currentDir === 'asc') ? 'desc' : 'asc';
        url.searchParams.set('sort', column);
        url.searchParams.set('direction', newDir);
        window.location.href = url.toString();
    }

    function toggleDropdownMenu(event) {
        event.stopPropagation();
        openAssignScreensModal();
    }

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function selectedLayoutForAssign() {
        const checked = Array.from(document.querySelectorAll('.layout-row-cb:checked'));
        if (checked.length !== 1) {
            return null;
        }
        return checked[0].value;
    }

    function openAssignScreensModal() {
        const layoutId = selectedLayoutForAssign();
        if (!layoutId) {
            alert('Select one layout, then choose Assign.');
            return;
        }
        const backdrop = document.getElementById('assign-screens-backdrop');
        if (!backdrop) return;

        const row = document.querySelector(`.zt-layout-row[data-layout-id="${layoutId}"]`);
        const name = row ? row.getAttribute('data-name') : 'this layout';
        const nameEl = document.getElementById('assign-layout-name');
        if (nameEl) nameEl.textContent = name + ' will play on the screens you select.';

        const error = document.getElementById('assign-screens-error');
        if (error) {
            error.hidden = true;
            error.textContent = '';
        }
        document.querySelectorAll('.layout-assign-cb').forEach(cb => { cb.checked = false; });
        const search = document.getElementById('assign-screen-search');
        const branch = document.getElementById('assign-branch-filter');
        if (search) search.value = '';
        if (branch) branch.value = '';
        filterLayoutScreens();
        updateLayoutAssignCount();
        backdrop.classList.add('show');

        fetch(`/layouts/${layoutId}/assigned-screens`, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(response => response.ok ? response.json() : null).then(data => {
            const ids = data && Array.isArray(data.screen_ids) ? data.screen_ids.map(String) : [];
            document.querySelectorAll('.layout-assign-cb').forEach(cb => {
                cb.checked = ids.includes(String(cb.value));
            });
            updateLayoutAssignCount();
        }).catch(() => {});
    }

    function closeAssignScreensModal() {
        const backdrop = document.getElementById('assign-screens-backdrop');
        if (backdrop) backdrop.classList.remove('show');
    }

    function filterLayoutScreens() {
        const search = (document.getElementById('assign-screen-search')?.value || '').trim().toLowerCase();
        const branch = document.getElementById('assign-branch-filter')?.value || '';
        document.querySelectorAll('.zt-assign-row').forEach(row => {
            const matchesBranch = !branch || String(row.getAttribute('data-branch-id')) === String(branch);
            const matchesText = !search || (row.getAttribute('data-text') || '').includes(search);
            row.style.display = matchesBranch && matchesText ? 'flex' : 'none';
        });
    }

    function toggleLayoutScreenSelection(selectAll) {
        document.querySelectorAll('.zt-assign-row').forEach(row => {
            if (row.style.display === 'none') return;
            const cb = row.querySelector('.layout-assign-cb');
            if (cb) cb.checked = selectAll;
        });
        updateLayoutAssignCount();
    }

    function updateLayoutAssignCount() {
        const count = document.querySelectorAll('.layout-assign-cb:checked').length;
        const label = document.getElementById('assign-selected-count');
        if (label) label.textContent = String(count);
    }

    function showLayoutAssignNotice(message) {
        let notice = document.getElementById('layout-assign-notice');
        if (!notice) {
            notice = document.createElement('div');
            notice.id = 'layout-assign-notice';
            notice.className = 'zt-assign-notice';
            document.body.appendChild(notice);
        }
        notice.textContent = message;
        notice.classList.add('show');
        clearTimeout(showLayoutAssignNotice._timer);
        showLayoutAssignNotice._timer = setTimeout(() => notice.classList.remove('show'), 3200);
    }

    function submitLayoutScreenAssignment() {
        const layoutId = selectedLayoutForAssign();
        if (!layoutId) {
            closeAssignScreensModal();
            return;
        }
        const button = document.getElementById('assign-screens-submit');
        const error = document.getElementById('assign-screens-error');
        const screenIds = Array.from(document.querySelectorAll('.layout-assign-cb:checked')).map(cb => Number(cb.value));
        if (button) {
            button.disabled = true;
            button.textContent = 'Assigning...';
        }
        if (error) error.hidden = true;

        fetch(`/layouts/${layoutId}/assign-screens`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ screen_ids: screenIds })
        }).then(async response => {
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const message = data.message || (data.errors && Object.values(data.errors).flat()[0]) || 'Could not assign this layout.';
                throw new Error(message);
            }
            closeAssignScreensModal();
            showLayoutAssignNotice(data.message || 'Layout assigned to the selected screens.');
        }).catch(err => {
            if (error) {
                error.hidden = false;
                error.textContent = err.message || 'Could not assign this layout.';
            }
        }).finally(() => {
            if (button) {
                button.disabled = false;
                button.textContent = 'Assign to Screens';
            }
        });
    }
</script>
@endpush
@endsection
