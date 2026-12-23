@extends('layouts.admin')

@section('title', 'Report')

@section('content')
<div class="zt-report-container">
    {{-- Tabs header: Only FINE tab as requested ("dont need aggregate....just need fine thing!") --}}
    <div class="zt-tabs-wrapper">
        <div class="zt-tabs">
            <span class="zt-tab-item active">FINE</span>
        </div>
    </div>

    {{-- Filter Bar Form --}}
    <form id="ztReportForm" method="GET" action="{{ route('reports.index') }}" class="zt-filter-bar">
        {{-- Hidden fields for state --}}
        <input type="hidden" name="report_type" id="hiddenReportType" value="{{ $reportType ?? '' }}">
        <input type="hidden" name="item_id" id="hiddenItemId" value="{{ $itemId ?? '' }}">
        <input type="hidden" name="generate" id="hiddenGenerate" value="1">

        {{-- From Date Field --}}
        <div class="zt-filter-group">
            <label class="zt-filter-label" for="fromDateInput">From Date</label>
            <div class="zt-input-underline-wrap">
                <input type="text"
                       name="from_date"
                       id="fromDateInput"
                       class="zt-underline-input"
                       value="{{ $fromDateDisplay ?? date('m/d/Y') }}"
                       placeholder="MM/DD/YYYY"
                       autocomplete="off">
                <input type="date" id="fromDatePicker" value="{{ $fromDate ?? date('Y-m-d') }}" style="position: absolute; width: 0; height: 0; opacity: 0; pointer-events: none;">
                <span class="zt-calendar-icon" id="fromDateCalBtn" title="Choose date">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
            </div>
        </div>

        {{-- End Date Field --}}
        <div class="zt-filter-group">
            <label class="zt-filter-label" for="endDateInput">End Date</label>
            <div class="zt-input-underline-wrap">
                <input type="text"
                       name="end_date"
                       id="endDateInput"
                       class="zt-underline-input"
                       value="{{ $endDateDisplay ?? date('m/d/Y') }}"
                       placeholder="MM/DD/YYYY"
                       autocomplete="off">
                <input type="date" id="endDatePicker" value="{{ $endDate ?? date('Y-m-d') }}" style="position: absolute; width: 0; height: 0; opacity: 0; pointer-events: none;">
                <span class="zt-calendar-icon" id="endDateCalBtn" title="Choose date">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                        <line x1="16" y1="2" x2="16" y2="6"></line>
                        <line x1="8" y1="2" x2="8" y2="6"></line>
                        <line x1="3" y1="10" x2="21" y2="10"></line>
                    </svg>
                </span>
            </div>
        </div>

        {{-- Report Type Dropdown Pill (Image 1 & 2: ONLY Media, Playlist, Display) --}}
        <div class="zt-dropdown-pill-wrap" id="reportTypeDropdownWrap">
            <button type="button" class="zt-dropdown-pill-btn" id="reportTypeBtn" aria-haspopup="true" aria-expanded="false">
                <span id="reportTypeBtnText">{{ !empty($reportType) ? ucfirst($reportType) : 'Report Type' }}</span>
                <svg class="zt-caret-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>
            <div class="zt-dropdown-menu" id="reportTypeMenu">
                <div class="zt-dropdown-item {{ ($reportType ?? '') === 'media' ? 'selected' : '' }}" data-value="media">Media</div>
                <div class="zt-dropdown-item {{ ($reportType ?? '') === 'playlist' ? 'selected' : '' }}" data-value="playlist">Playlist</div>
                <div class="zt-dropdown-item {{ ($reportType ?? '') === 'display' ? 'selected' : '' }}" data-value="display">Display</div>
            </div>
        </div>

        {{-- Dynamic Item Selector (Image 3: Select Media / Select Playlist / Select Display with Project records) --}}
        <div class="zt-filter-group zt-item-selector-group" id="itemSelectorGroup" style="{{ empty($reportType) ? 'display: none;' : '' }}">
            <label class="zt-filter-label" id="itemSelectorLabel">
                {{ ($reportType ?? '') === 'playlist' ? 'Select Playlist' : (($reportType ?? '') === 'display' ? 'Select Display' : 'Select Media') }}
            </label>
            <div class="zt-input-underline-wrap zt-item-selector-wrap" id="itemSelectorWrap">
                <input type="text"
                       id="itemSelectorDisplay"
                       class="zt-underline-input zt-clickable-input"
                       value="{{ $reportData['selected_item_name'] ?? 'Click to select' }}"
                       readonly
                       placeholder="Click to select">
                <span class="zt-selector-arrow">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </span>

                {{-- Dropdown list for items (populated dynamically from project's real data) --}}
                <div class="zt-dropdown-menu zt-items-menu" id="itemsMenu">
                    {{-- Dynamically populated via JS according to selected report_type --}}
                </div>
            </div>
        </div>

        {{-- Generate Button (Image 1, 2, 3, 4) --}}
        <div class="zt-btn-group">
            <button type="submit" class="zt-generate-btn" id="generateBtn">Generate</button>
        </div>
    </form>

    {{-- Report Results Section (Image 4): Shown ONLY after Generate is clicked --}}
    <div class="zt-results-wrapper" id="ztResultsWrapper" style="{{ empty($showReport) ? 'display: none;' : '' }}">
        {{-- Three Summary KPI Cards: HITS, DURATION, DISPLAYS --}}
        <div class="zt-summary-cards">
            {{-- Card 1: HITS --}}
            <div class="zt-card">
                <div class="zt-card-icon-value">
                    <div class="zt-card-icon">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"></polyline>
                            <polyline points="16 7 22 7 22 13"></polyline>
                        </svg>
                    </div>
                    <div class="zt-card-value" id="statHits">{{ $reportData['total_hits'] ?? 0 }}</div>
                </div>
                <div class="zt-card-label">HITS</div>
            </div>

            {{-- Card 2: DURATION --}}
            <div class="zt-card">
                <div class="zt-card-icon-value">
                    <div class="zt-card-icon">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="12 6 12 12 16 14"></polyline>
                        </svg>
                    </div>
                    <div class="zt-card-value" id="statDuration">{{ $reportData['total_duration'] ?? '00:00' }}</div>
                </div>
                <div class="zt-card-label">DURATION</div>
            </div>

            {{-- Card 3: DISPLAYS --}}
            <div class="zt-card">
                <div class="zt-card-icon-value">
                    <div class="zt-card-icon">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                    </div>
                    <div class="zt-card-value" id="statDisplays">{{ $reportData['total_displays'] ?? 0 }}</div>
                </div>
                <div class="zt-card-label">DISPLAYS</div>
            </div>
        </div>

        {{-- Detailed Report Table --}}
        <div class="zt-table-card">
            <table class="zt-table" id="ztReportTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th style="width: 140px;">Day</th>
                        <th>Display</th>
                        <th style="width: 100px;">Count</th>
                        <th style="width: 120px;">Duration</th>
                    </tr>
                </thead>
                <tbody id="ztReportTbody">
                    @if(!empty($reportData) && !empty($reportData['rows']))
                        @foreach($reportData['rows'] as $r)
                            <tr class="{{ $r['index'] === 1 ? 'highlighted-row' : '' }}">
                                <td>{{ $r['index'] }}</td>
                                <td>{{ $r['day'] }}</td>
                                <td class="display-name-cell">{{ $r['display'] }}</td>
                                <td>{{ $r['count'] }}</td>
                                <td>{{ $r['duration'] }}</td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="zt-no-data">No playback records found for the selected period.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{-- Bottom Actions: Export as CSV & Export as HTML --}}
        <div class="zt-footer-actions">
            <a href="{{ route('reports.export.csv', request()->query()) }}" class="zt-export-btn" id="exportCsvBtn">
                Export As CSV
            </a>
            <a href="{{ route('reports.export.html', request()->query()) }}" target="_blank" class="zt-export-btn" id="exportHtmlBtn">
                Export as HTML
            </a>
        </div>
    </div>
</div>

{{-- Floating Chat Widget at bottom right (Image 1, 2, 3, 4) --}}
<button type="button" class="zt-chat-floating-btn" aria-label="Support Assistant" title="Support Assistant">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
    </svg>
</button>

<style>
/* Exact Zeetaminds UI Styles for Single Report Module */
.zt-report-container {
    padding: 0 16px 60px 16px;
    font-family: var(--interface-font);
    color: #1e293b;
    background: #ffffff;
    min-height: calc(var(--admin-viewport-height) - 120px);
}

/* Tabs: ONLY FINE TAB */
.zt-tabs-wrapper {
    display: flex;
    justify-content: center;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 28px;
}

.zt-tabs {
    display: flex;
    gap: 40px;
}

.zt-tab-item {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    color: #059669;
    padding: 10px 24px;
    position: relative;
    cursor: default;
}

.zt-tab-item.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    right: 0;
    height: 3px;
    background-color: #059669;
    border-radius: 3px 3px 0 0;
}

/* Filter Bar */
.zt-filter-bar {
    display: flex;
    align-items: flex-end;
    gap: 32px;
    padding: 10px 0 28px 0;
    flex-wrap: wrap;
    position: relative;
}

.zt-filter-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    position: relative;
}

.zt-filter-label {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 500;
    text-transform: none;
    letter-spacing: 0.2px;
    margin: 0;
}

/* Precise Underline Inputs (Overriding admin.css boxed inputs completely) */
.zt-report-container .zt-input-underline-wrap {
    display: flex !important;
    align-items: center !important;
    position: relative !important;
    border: none !important;
    border-bottom: 1.5px solid #cbd5e1 !important;
    border-radius: 0 !important;
    padding-bottom: 2px !important;
    transition: border-color 0.2s !important;
    background: transparent !important;
}

.zt-report-container .zt-input-underline-wrap:focus-within {
    border-bottom-color: #059669 !important;
}

.zt-report-container input[type="text"].zt-underline-input {
    border: none !important;
    border-radius: 0 !important;
    background: transparent !important;
    font-size: 14px !important;
    color: #1e293b !important;
    font-weight: 500 !important;
    padding: 3px 26px 3px 0 !important;
    width: 140px !important;
    max-width: none !important;
    outline: none !important;
    box-shadow: none !important;
    height: auto !important;
    line-height: normal !important;
}

.zt-report-container input[type="text"].zt-underline-input:focus {
    outline: none !important;
    box-shadow: none !important;
    border: none !important;
}

.zt-report-container input[type="text"].zt-clickable-input {
    cursor: pointer !important;
    width: 230px !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
    overflow: hidden !important;
}

.zt-calendar-icon, .zt-selector-arrow {
    position: absolute;
    right: 0;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    display: flex;
    align-items: center;
}

/* Dropdown Pill Button */
.zt-dropdown-pill-wrap {
    position: relative;
    margin-bottom: 2px;
}

.zt-report-container .zt-dropdown-pill-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    padding: 6px 14px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    color: #475569 !important;
    cursor: pointer !important;
    outline: none !important;
    box-shadow: none !important;
    transition: all 0.2s !important;
}

.zt-report-container .zt-dropdown-pill-btn:hover {
    border-color: #94a3b8 !important;
    background: #f8fafc !important;
}

.zt-caret-icon {
    color: #64748b;
    transition: transform 0.2s;
}

/* Floating Dropdowns */
.zt-dropdown-menu {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    background: #ffffff;
    border-radius: 8px;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    border: 1px solid #e2e8f0;
    min-width: 160px;
    z-index: 1000;
    display: none;
    padding: 6px 0;
}

.zt-dropdown-menu.show {
    display: block;
}

.zt-dropdown-item {
    padding: 9px 18px;
    font-size: 13px;
    color: #334155;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}

.zt-dropdown-item:hover {
    background: #f1f5f9;
    color: #059669;
}

.zt-dropdown-item.selected {
    font-weight: 600;
    color: #059669;
    background: #f0f9ff;
}

/* Dynamic Items Menu */
.zt-items-menu {
    min-width: 260px;
    max-height: 280px;
    overflow-y: auto;
}

/* Generate Button */
.zt-btn-group {
    margin-left: auto;
    margin-bottom: 2px;
}

.zt-report-container .zt-generate-btn {
    background: #059669 !important;
    color: #ffffff !important;
    border: none !important;
    border-radius: 6px !important;
    padding: 7px 24px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    outline: none !important;
    box-shadow: none !important;
    transition: background 0.2s, box-shadow 0.2s !important;
}

.zt-report-container .zt-generate-btn:hover {
    background: #047857 !important;
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.35) !important;
}

/* KPI Summary Cards */
.zt-summary-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 28px;
}

.zt-card {
    background: #f8fafc;
    border-radius: 8px;
    padding: 22px 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 1px solid #f1f5f9;
}

.zt-card-icon-value {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
}

.zt-card-icon {
    display: flex;
    align-items: center;
    justify-content: center;
}

.zt-card-value {
    font-size: 34px;
    font-weight: 700;
    color: #059669;
    letter-spacing: -0.5px;
    line-height: 1;
}

.zt-card-label {
    font-size: 13px;
    font-weight: 700;
    letter-spacing: 1.2px;
    color: #059669;
    text-transform: uppercase;
}

/* Table Card */
.zt-table-card {
    background: #ffffff;
    border: 1px solid #f1f5f9;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 24px;
}

.zt-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}

.zt-table thead th {
    color: #64748b;
    font-weight: 600;
    padding: 12px 18px;
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
    letter-spacing: 0.3px;
}

.zt-table tbody td {
    padding: 14px 18px;
    color: #334155;
    border-bottom: 1px solid #f8fafc;
    font-weight: 400;
}

.zt-table tbody tr:last-child td {
    border-bottom: none;
}

.zt-table tbody tr:hover {
    background: #f8fafc;
}

/* Row 1 Highlight (as in Image 4) */
.zt-table tbody tr.highlighted-row {
    background: #f0f9ff;
}

.zt-table tbody tr.highlighted-row td {
    color: #059669;
    font-weight: 500;
}

.zt-table tbody tr.highlighted-row .display-name-cell {
    color: #059669;
}

.zt-no-data {
    text-align: center;
    padding: 40px !important;
    color: #94a3b8 !important;
}

/* Export Buttons */
.zt-footer-actions {
    display: flex;
    gap: 14px;
    margin-top: 18px;
}

.zt-export-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #059669;
    color: #059669;
    background: #ffffff;
    border-radius: 6px;
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
    cursor: pointer;
}

.zt-export-btn:hover {
    background: #f0f9ff;
    color: #047857;
    border-color: #047857;
}

/* Floating Chat Assistant Button */
.zt-chat-floating-btn {
    position: fixed;
    bottom: 24px;
    right: 24px;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #059669;
    border: none;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 999;
    transition: transform 0.2s, background 0.2s;
}

.zt-chat-floating-btn:hover {
    background: #047857;
    transform: scale(1.05);
}

@media (max-width: 900px) {
    .zt-summary-cards {
        grid-template-columns: 1fr;
    }
    .zt-filter-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .zt-btn-group {
        margin-left: 0;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Real existing database items in this project
    const projectData = {
        media: [
            { id: 'all', name: 'All Media' },
            @foreach($allMedia as $m)
                { id: '{{ $m->id }}', name: '{{ addslashes($m->name) }}' },
            @endforeach
        ],
        playlist: [
            { id: 'all', name: 'All Playlists' },
            @foreach($allPlaylists as $p)
                { id: '{{ $p->id }}', name: '{{ addslashes($p->name) }}' },
            @endforeach
        ],
        display: [
            { id: 'all', name: 'All Displays' },
            @foreach($allScreens as $s)
                { id: '{{ $s->id }}', name: '{{ addslashes($s->screen_name) }} ({{ $s->screen_code }})' },
            @endforeach
        ]
    };

    const reportTypeBtn = document.getElementById('reportTypeBtn');
    const reportTypeMenu = document.getElementById('reportTypeMenu');
    const reportTypeBtnText = document.getElementById('reportTypeBtnText');
    const hiddenReportType = document.getElementById('hiddenReportType');
    const hiddenItemId = document.getElementById('hiddenItemId');
    const itemSelectorGroup = document.getElementById('itemSelectorGroup');
    const itemSelectorLabel = document.getElementById('itemSelectorLabel');
    const itemSelectorDisplay = document.getElementById('itemSelectorDisplay');
    const itemsMenu = document.getElementById('itemsMenu');
    const fromDateInput = document.getElementById('fromDateInput');
    const endDateInput = document.getElementById('endDateInput');
    const fromDatePicker = document.getElementById('fromDatePicker');
    const endDatePicker = document.getElementById('endDatePicker');
    const fromDateCalBtn = document.getElementById('fromDateCalBtn');
    const endDateCalBtn = document.getElementById('endDateCalBtn');
    const generateBtn = document.getElementById('generateBtn');
    const ztResultsWrapper = document.getElementById('ztResultsWrapper');
    const exportCsvBtn = document.getElementById('exportCsvBtn');
    const exportHtmlBtn = document.getElementById('exportHtmlBtn');

    let currentReportType = hiddenReportType.value || '';
    let currentItemId = hiddenItemId.value || '';

    // Date picker helpers
    fromDateCalBtn.addEventListener('click', function () {
        if (typeof fromDatePicker.showPicker === 'function') {
            fromDatePicker.showPicker();
        } else {
            fromDateInput.focus();
        }
    });

    endDateCalBtn.addEventListener('click', function () {
        if (typeof endDatePicker.showPicker === 'function') {
            endDatePicker.showPicker();
        } else {
            endDateInput.focus();
        }
    });

    fromDatePicker.addEventListener('change', function () {
        if (this.value) {
            const parts = this.value.split('-'); // YYYY-MM-DD
            fromDateInput.value = `${parts[1]}/${parts[2]}/${parts[0]}`;
            updateExportLinks();
        }
    });

    endDatePicker.addEventListener('change', function () {
        if (this.value) {
            const parts = this.value.split('-');
            endDateInput.value = `${parts[1]}/${parts[2]}/${parts[0]}`;
            updateExportLinks();
        }
    });

    // Toggle Report Type Dropdown
    reportTypeBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        itemsMenu.classList.remove('show');
        reportTypeMenu.classList.toggle('show');
    });

    // Handle Report Type Selection (ONLY Media, Playlist, Display)
    reportTypeMenu.querySelectorAll('.zt-dropdown-item').forEach(function (item) {
        item.addEventListener('click', function (e) {
            e.stopPropagation();
            const val = this.getAttribute('data-value');
            setReportType(val, true);
            reportTypeMenu.classList.remove('show');
        });
    });

    function setReportType(type, openSecondDropdown) {
        currentReportType = type;
        hiddenReportType.value = type;
        reportTypeBtnText.textContent = type.charAt(0).toUpperCase() + type.slice(1);

        reportTypeMenu.querySelectorAll('.zt-dropdown-item').forEach(function (i) {
            i.classList.toggle('selected', i.getAttribute('data-value') === type);
        });

        // Show second field
        itemSelectorGroup.style.display = 'flex';

        // Update Label
        if (type === 'media') {
            itemSelectorLabel.textContent = 'Select Media';
        } else if (type === 'playlist') {
            itemSelectorLabel.textContent = 'Select Playlist';
        } else if (type === 'display') {
            itemSelectorLabel.textContent = 'Select Display';
        }

        // Populate items dropdown
        populateItemsMenu();

        // Default item
        const list = projectData[type] || [];
        if (list.length > 1) {
            selectItem(list[1].id, list[1].name);
        } else if (list.length > 0) {
            selectItem(list[0].id, list[0].name);
        }

        // Auto-open second dropdown as in Image 3
        if (openSecondDropdown) {
            setTimeout(function () {
                itemsMenu.classList.add('show');
            }, 100);
        }
    }

    // Populate Item Selector Dropdown
    function populateItemsMenu() {
        itemsMenu.innerHTML = '';
        if (!currentReportType) return;
        const list = projectData[currentReportType] || [];
        list.forEach(function (entry) {
            const el = document.createElement('div');
            el.className = 'zt-dropdown-item' + (entry.id.toString() === currentItemId.toString() ? ' selected' : '');
            el.setAttribute('data-id', entry.id);
            el.textContent = entry.name;
            el.addEventListener('click', function (e) {
                e.stopPropagation();
                selectItem(entry.id, entry.name);
                itemsMenu.classList.remove('show');
            });
            itemsMenu.appendChild(el);
        });
    }

    function selectItem(id, name) {
        currentItemId = id;
        hiddenItemId.value = id;
        itemSelectorDisplay.value = name;
        populateItemsMenu();
        updateExportLinks();
    }

    // Toggle Items Menu
    itemSelectorDisplay.addEventListener('click', function (e) {
        e.stopPropagation();
        reportTypeMenu.classList.remove('show');
        itemsMenu.classList.toggle('show');
    });

    // Close dropdowns on outside click
    document.addEventListener('click', function () {
        reportTypeMenu.classList.remove('show');
        itemsMenu.classList.remove('show');
    });

    // Initial setup if reportType was present in request
    if (currentReportType) {
        populateItemsMenu();
    }

    // Update Export URLs
    function updateExportLinks() {
        const fromDate = encodeURIComponent(fromDateInput.value);
        const endDate = encodeURIComponent(endDateInput.value);
        const reportType = encodeURIComponent(currentReportType || 'media');
        const itemId = encodeURIComponent(currentItemId || 'all');

        const query = `from_date=${fromDate}&end_date=${endDate}&report_type=${reportType}&item_id=${itemId}`;
        if (exportCsvBtn) {
            exportCsvBtn.href = `{{ route('reports.export.csv') }}?${query}`;
        }
        if (exportHtmlBtn) {
            exportHtmlBtn.href = `{{ route('reports.export.html') }}?${query}`;
        }
    }

    fromDateInput.addEventListener('change', updateExportLinks);
    endDateInput.addEventListener('change', updateExportLinks);

    // Instant AJAX Report Generation when clicking Generate
    const form = document.getElementById('ztReportForm');
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        // Require report type
        if (!currentReportType) {
            reportTypeMenu.classList.add('show');
            return;
        }

        generateBtn.textContent = 'Generating...';
        generateBtn.disabled = true;

        const url = form.getAttribute('action') || window.location.pathname;
        const params = new URLSearchParams(new FormData(form));

        fetch(`${url}?${params.toString()}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            generateBtn.textContent = 'Generate';
            generateBtn.disabled = false;
            if (json.success && json.data) {
                // Reveal the results section as in Image 4
                ztResultsWrapper.style.display = 'block';
                renderReport(json.data);
                updateExportLinks();
                // Scroll smoothly to results
                ztResultsWrapper.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        })
        .catch(function (err) {
            console.error('Report error:', err);
            generateBtn.textContent = 'Generate';
            generateBtn.disabled = false;
            form.submit();
        });
    });

    function renderReport(data) {
        document.getElementById('statHits').textContent = data.total_hits;
        document.getElementById('statDuration').textContent = data.total_duration;
        document.getElementById('statDisplays').textContent = data.total_displays;

        const tbody = document.getElementById('ztReportTbody');
        tbody.innerHTML = '';

        if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="zt-no-data">No playback records found for the selected period.</td></tr>`;
            return;
        }

        data.rows.forEach(function (r) {
            const tr = document.createElement('tr');
            if (r.index === 1) {
                tr.className = 'highlighted-row';
            }
            tr.innerHTML = `
                <td>${r.index}</td>
                <td>${r.day}</td>
                <td class="display-name-cell">${escapeHtml(r.display)}</td>
                <td>${r.count}</td>
                <td>${r.duration}</td>
            `;
            tbody.appendChild(tr);
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }
});
</script>
@endsection
