@extends('layouts.admin')

@section('title', 'Screen Assignment')

@push('head')
<style>
/* Container & Layout */
.sa-container {
    max-width: 1240px;
    margin: 0 auto;
    padding: 8px 4px 40px;
    font-family: var(--interface-font);
}
.sa-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    flex-wrap: wrap;
    gap: 12px;
}
.sa-title {
    font-size: 22px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}
.sa-subtitle {
    font-size: 13px;
    color: #64748b;
    margin-top: 2px;
}
.sa-tabs {
    display: flex;
    gap: 6px;
    background: #e2e8f0;
    padding: 4px;
    border-radius: 8px;
}
.sa-tab-btn {
    border: none;
    background: transparent;
    padding: 7px 16px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .15s ease;
}
.sa-tab-btn.active {
    background: #ffffff;
    color: #059669;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.sa-form-grid {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

/* Cards */
.sa-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 6px -1px rgba(0,0,0,0.04);
}
.sa-card-header {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid #f1f5f9;
}
.sa-step-num {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #ecfdf5;
    color: #059669;
    font-weight: 700;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.sa-card-title {
    font-size: 16px;
    font-weight: 700;
    color: #1e293b;
    margin: 0;
}
.sa-card-desc {
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
}

/* Scope Pills */
.sa-scope-group {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 18px;
}
.sa-scope-pill {
    position: relative;
    cursor: pointer;
    text-align: center;
}
.sa-scope-pill input {
    position: absolute;
    opacity: 0;
}
.sa-scope-pill span {
    display: block;
    padding: 8px 4px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    transition: all .15s ease;
}
.sa-scope-pill input:checked + span {
    background: #ecfdf5;
    border-color: #059669;
    color: #059669;
}

/* Cascading Dropdowns */
.sa-cascade-row {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
}
.sa-field-wrap {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.sa-label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
}
.sa-req { color: #ef4444; }
.sa-select {
    width: 100%;
    height: 38px;
    padding: 0 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 13px;
    background: #ffffff;
    color: #1e293b;
    outline: none;
    transition: border-color .15s ease;
}
.sa-select:focus {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
}

/* Display Picker Section */
.sa-picker-section {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px;
    background: #f8fafc;
}
.sa-picker-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.sa-search-input-wrap {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 5px 10px;
    flex: 1;
    min-width: 180px;
}
.sa-search-input-wrap input {
    border: none;
    outline: none;
    font-size: 12px;
    width: 100%;
}
.sa-picker-actions {
    display: flex;
    align-items: center;
    gap: 6px;
}
.sa-small-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    border-radius: 4px;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
}
.sa-count-pill {
    background: #ecfdf5;
    color: #059669;
    font-size: 11px;
    font-weight: 700;
    padding: 4px 8px;
    border-radius: 12px;
}
.sa-displays-list {
    max-height: 250px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 6px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 6px;
}
.sa-display-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #f1f5f9;
    background: #ffffff;
    cursor: pointer;
    transition: background .15s ease;
}
.sa-display-item:hover { background: #f8fafc; }
.sa-item-details { flex: 1; min-width: 0; }
.sa-item-code { font-weight: 700; font-size: 12px; color: #059669; font-family: monospace; }
.sa-item-name { font-size: 13px; font-weight: 600; color: #1e293b; }
.sa-item-meta { display: flex; gap: 6px; font-size: 11px; margin-top: 2px; }
.sa-branch-tag { color: #64748b; }
.sa-zone-tag { color: #047857; background: #ecfdf5; padding: 1px 5px; border-radius: 4px; }
.sa-item-status { display: flex; align-items: center; gap: 4px; font-size: 11px; }
.sa-status-dot { width: 7px; height: 7px; border-radius: 50%; }
.sa-status-dot.online { background: #15803d; }
.sa-status-dot.offline { background: #dc2626; }
.sa-status-text { color: #64748b; }

.sa-notice-box {
    margin-top: 14px;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    padding: 12px;
    display: flex;
    gap: 10px;
    align-items: center;
}
.sa-notice-icon { font-size: 20px; }
.sa-notice-text { font-size: 12px; color: #166534; font-weight: 500; }

/* Screen Assignment: both columns share one height; each scrolls inside itself */
.content:has(#sa-tab-create-panel:not([style*="display: none"])) {
    padding-bottom: 12px;
    overflow: hidden;
}
.sa-container:has(#sa-tab-create-panel:not([style*="display: none"])) {
    padding-bottom: 0;
}
.sa-master-split-wrap {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(320px, 0.9fr);
    gap: 16px;
    align-items: stretch;
    height: calc(var(--admin-viewport-height) - 196px);
    min-height: 520px;
}
.sa-form-pane {
    min-width: 0;
    height: 100%;
    min-height: 0;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-right: 4px;
}
.sa-beside-pane {
    min-width: 0;
    height: 100%;
    min-height: 0;
}

/* Content Select Trigger Cards (Left Section) */
.sa-content-row {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 20px;
}
.sa-select-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 18px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    transition: all .15s ease;
}
.sa-select-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.06);
}
.sa-select-card.active-trigger {
    border-color: #059669;
    background: #f0f9ff;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15);
}
.sa-select-card.active-trigger .sa-card-label {
    color: #059669;
    font-weight: 700;
}
.sa-select-card-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.sa-card-icon {
    color: #475569;
    display: flex;
    align-items: center;
}
.sa-card-label {
    font-size: 14px;
    font-weight: 600;
    color: #334155;
}
.sa-card-hint {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 2px;
}
.sa-select-card.selected {
    border-color: #059669;
    background: #f0f9ff;
}
.sa-select-card.selected .sa-card-label { color: #059669; font-weight: 700; }
.sa-clear-btn {
    border: none;
    background: #e2e8f0;
    color: #475569;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 10px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.sa-clear-btn:hover { background: #cbd5e1; }

/* Beside Selection Card (Right Section) */
.sa-beside-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 2px 6px -1px rgba(0,0,0,0.04);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    height: 100%;
    min-height: 0;
    animation: saFadeInBeside .18s ease;
}
@keyframes saFadeInBeside {
    from { opacity: 0; transform: translateY(-4px); }
    to { opacity: 1; transform: translateY(0); }
}
.sa-beside-card-header {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 16px 18px 14px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.sa-beside-card-header > div:first-child {
    flex-wrap: wrap;
    gap: 8px;
}
.sa-switcher-tabs {
    display: flex;
    gap: 6px;
    background: #e2e8f0;
    padding: 3px;
    border-radius: 8px;
}
.sa-switcher-pill {
    border: none;
    background: transparent;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    border-radius: 6px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .15s ease;
}
.sa-switcher-pill.active {
    background: #ffffff;
    color: #059669;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}
.sa-count-pill {
    background: #059669;
    color: #ffffff;
    font-size: 10px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 10px;
}
.sa-beside-search-box {
    position: relative;
    width: 100%;
    display: flex;
    align-items: center;
}
.sa-beside-search-box svg {
    position: absolute;
    left: 10px;
    pointer-events: none;
}
.sa-beside-search-box .sa-beside-search {
    width: 100%;
    padding: 7px 12px 7px 32px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    font-size: 12px;
    outline: none;
    background: #ffffff;
    box-sizing: border-box;
    transition: border-color .15s ease;
}
.sa-beside-search-box .sa-beside-search:focus {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.1);
}
.sa-beside-panel-content {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 0;
}
.sa-beside-list {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    padding: 10px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}
@media (max-width: 1040px) {
    .sa-master-split-wrap {
        grid-template-columns: 1fr;
        height: auto;
        min-height: 0;
    }
    .sa-form-pane,
    .sa-beside-pane,
    .sa-beside-card {
        height: auto;
        overflow: visible;
    }
    .sa-beside-list {
        flex: none;
        max-height: 360px;
        min-height: 180px;
    }
}
.sa-beside-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 14px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
    transition: all .12s ease;
}
.sa-beside-item:last-child {
    border-bottom: none;
}
.sa-beside-item:hover {
    background: #f8fafc;
}
.sa-beside-item.selected {
    background: #f0f9ff;
    border-left: 3px solid #059669;
}
.sa-beside-item-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 0;
}
.sa-beside-item-left > div:last-child {
    min-width: 0;
    flex: 1;
}
.sa-beside-indicator {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #cbd5e1;
    flex-shrink: 0;
}
.sa-beside-item.selected .sa-beside-indicator {
    background: #059669;
}
.sa-beside-item-name {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.sa-beside-item-sub {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.sa-beside-select-pill {
    font-size: 11px;
    font-weight: 600;
    color: #059669;
    background: #ecfdf5;
    padding: 4px 10px;
    border-radius: 999px;
    transition: all .12s ease;
    white-space: nowrap;
    flex-shrink: 0;
    margin-left: 12px;
}
.sa-beside-item:hover .sa-beside-select-pill {
    background: #059669;
    color: #ffffff;
}
.sa-beside-item.selected .sa-beside-select-pill {
    background: #059669;
    color: #ffffff;
}
.sa-beside-empty {
    padding: 20px;
    text-align: center;
    font-size: 12px;
    color: #94a3b8;
}

/* Media & Playlist Thumbnails (Image 3 Replica) */
.zt-media-thumb-plate {
    width: 48px;
    height: 38px;
    border-radius: 4px;
    overflow: hidden;
    background: #0f172a;
    position: relative;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.zt-media-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.zt-video-thumb-wrap {
    width: 100%;
    height: 100%;
    position: relative;
}
.zt-thumb-play-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 11px;
    background: rgba(0,0,0,0.25);
}
.zt-badge-pill {
    position: absolute;
    top: 2px;
    right: 2px;
    font-size: 8px;
    font-weight: 800;
    padding: 1px 3px;
    border-radius: 2px;
    line-height: 1;
}
.zt-badge-pill.orange { background: #ea580c; color: #fff; }
.zt-badge-pill.green { background: #16a34a; color: #fff; }
.zt-count-stack-badge {
    width: 44px;
    height: 36px;
    border-radius: 4px;
    background: #059669;
    color: #fff;
    font-weight: 700;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.sa-item-cb {
    width: 17px;
    height: 17px;
    accent-color: #059669;
    cursor: pointer;
    flex-shrink: 0;
}
.sa-card-thumb-wrap {
    display: flex;
    align-items: center;
    flex-shrink: 0;
}
.sa-card-thumb-wrap .zt-media-thumb-plate {
    width: 42px;
    height: 32px;
}

.sa-combo-hint {
    background: #ecfdf5;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 12px;
    color: #1e40af;
    margin-bottom: 16px;
}
.sa-duration-field {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 8px 12px;
    font-size: 12px;
    color: #475569;
}
.sa-duration-field input {
    width: 70px;
    padding: 4px 8px;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    font-size: 13px;
}

/* Date & Time Rows (Screenshot 1) */
.sa-datetime-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 20px;
}
.sa-datetime-row {
    display: flex;
    align-items: center;
    gap: 20px;
}
.sa-row-label {
    width: 110px;
    font-size: 14px;
    font-weight: 500;
    color: #475569;
    flex-shrink: 0;
}
.sa-datetime-input-wrap {
    flex: 1;
    position: relative;
}
.sa-floating-sublabel {
    display: block;
    font-size: 11px;
    color: #94a3b8;
    margin-bottom: 3px;
}
.sa-datetime-input-box {
    display: flex;
    align-items: center;
    border-bottom: 1px solid #475569;
    padding-bottom: 4px;
    cursor: pointer;
    transition: border-color .15s ease;
}
.sa-datetime-input-box:hover { border-color: #059669; }
.sa-dt-input {
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    outline: none;
    width: 100%;
    cursor: pointer;
}
.sa-cal-icon-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    padding: 0 4px;
    display: flex;
    align-items: center;
}

.sa-divider {
    border-top: 1px solid #f1f5f9;
    margin: 18px 0;
}

/* Repeat Section (Screenshots 1 & 4) */
.sa-repeat-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    margin-bottom: 20px;
}
.sa-repeat-header-row {
    display: flex;
    align-items: center;
    gap: 20px;
}
.sa-repeat-dropdown-wrap { position: relative; }
.sa-repeat-pill-btn {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 7px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
}
.sa-repeat-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);
    min-width: 130px;
    z-index: 40;
    overflow: hidden;
}
.sa-repeat-option {
    padding: 8px 14px;
    font-size: 13px;
    color: #334155;
    cursor: pointer;
    transition: background .1s ease;
}
.sa-repeat-option:hover { background: #f1f5f9; }

/* Day Checkboxes (Screenshot 1) */
.sa-days-grid {
    display: flex;
    gap: 24px;
    padding-left: 130px;
}
@media (max-width: 600px) {
    .sa-days-grid { padding-left: 0; gap: 12px; }
}
.sa-day-col {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}
.sa-day-letter {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
}
.sa-day-checkbox {
    width: 16px;
    height: 16px;
    accent-color: #059669;
    cursor: pointer;
}

/* Repeat Until */
.sa-repeat-until-row {
    display: flex;
    align-items: flex-start;
    gap: 20px;
    margin-top: 4px;
}
.sa-until-right {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.sa-until-input-box {
    max-width: 260px;
}
.sa-forever-check {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    font-size: 13px;
    color: #475569;
    cursor: pointer;
}
.sa-forever-check input {
    width: 16px;
    height: 16px;
    accent-color: #059669;
}

/* Playback rule */
.sa-playback-rule-wrap {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
}
.sa-playback-rule-wrap label {
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    display: block;
    margin-bottom: 6px;
}

/* Foot Action Buttons (Screenshot 1 bottom) */
.sa-foot-actions {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 26px;
    padding-top: 18px;
    border-top: 1px solid #f1f5f9;
}
.sa-btn-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 8px 24px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    cursor: pointer;
    transition: background .15s ease;
}
.sa-btn-cancel:hover { background: #f8fafc; }
.sa-btn-done {
    background: #059669;
    border: 1px solid #059669;
    border-radius: 6px;
    padding: 8px 28px;
    font-size: 13px;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(2, 132, 199, 0.2);
    transition: background .15s ease;
}
.sa-btn-done:hover { background: #047857; }

/* 3. INTERACTIVE CALENDAR & TIME PICKER POPUP (SCREENSHOT 3 EXACT REPLICA) */
.sa-calendar-popup {
    position: fixed;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    box-shadow: 0 16px 36px -4px rgba(0,0,0,0.18), 0 6px 12px -2px rgba(0,0,0,0.08);
    width: 320px;
    padding: 18px 16px 14px;
    z-index: 9999;
    user-select: none;
    box-sizing: border-box;
}
.sa-cal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    padding: 0 4px;
}
.sa-cal-month-wrap {
    display: flex;
    align-items: center;
    gap: 5px;
    cursor: pointer;
}
.sa-cal-month-title {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    letter-spacing: .02em;
}
.sa-cal-dropdown-arrow {
    font-size: 10px;
    color: #1e293b;
    margin-left: 2px;
}
.sa-cal-nav-btns {
    display: flex;
    gap: 12px;
    align-items: center;
}
.sa-cal-nav-btn {
    border: none;
    background: transparent;
    color: #64748b;
    cursor: pointer;
    padding: 3px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: color .12s, background .12s;
}
.sa-cal-nav-btn:hover {
    color: #059669;
    background: #f1f5f9;
}
.sa-cal-weekdays {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    text-align: center;
    font-size: 12px;
    font-weight: 600;
    color: #94a3b8;
    margin-bottom: 8px;
}
.sa-cal-divider {
    border-top: 1px solid #e2e8f0;
    margin: 6px 0 10px;
}
.sa-cal-days-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    row-gap: 8px;
    column-gap: 2px;
    margin-bottom: 14px;
    align-items: center;
}
.sa-cal-lead-label {
    display: flex;
    align-items: center;
    padding-left: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    letter-spacing: .02em;
}
.sa-cal-day-cell {
    width: 32px;
    height: 32px;
    margin: 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 500;
    color: #64748b;
    border-radius: 50%;
    cursor: pointer;
    transition: all .12s ease;
}
.sa-cal-day-cell:hover {
    background: #f1f5f9;
    color: #1e293b;
}
.sa-cal-day-cell.today {
    color: #059669;
    font-weight: 600;
}
.sa-cal-day-cell.selected {
    background: #059669;
    border: 2px solid #059669;
    color: #ffffff !important;
    font-weight: 700;
}
.sa-cal-day-cell.is-disabled {
    color: #cbd5e1;
    cursor: not-allowed;
    pointer-events: none;
}
.sa-cal-day-cell.is-disabled:hover {
    background: transparent;
    color: #cbd5e1;
}

/* Time Spinner & Save Button */
.sa-cal-time-section {
    border-top: 1px solid #e2e8f0;
    padding-top: 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.sa-time-spinner {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 6px;
    margin: 0 auto;
}
.sa-time-col {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
}
.sa-time-chev {
    border: none;
    background: transparent;
    color: #475569;
    cursor: pointer;
    padding: 2px 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 4px;
    transition: color .12s, background .12s;
}
.sa-time-chev:hover {
    color: #059669;
    background: #f1f5f9;
}
.sa-time-num {
    width: 24px;
    text-align: center;
}
.sa-time-period {
    margin-left: 2px;
    border: none;
    background: #f0f9ff;
    color: #047857;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.04em;
    border-radius: 4px;
    padding: 4px 6px;
    cursor: pointer;
    line-height: 1;
}
.sa-time-period:hover {
    background: #ecfdf5;
}
.sa-time-input {
    width: 38px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    border-radius: 4px;
    padding: 2px 0;
    font-family: inherit;
    font-size: 15px;
    font-weight: 600;
    color: #1e293b;
}
.sa-time-input:focus {
    outline: none;
    border-color: #059669;
    background: #ffffff;
}
.sa-time-colon {
    color: #475569;
    font-weight: 700;
}
.sa-cal-save-btn {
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
.sa-cal-save-btn:hover {
    background: #047857;
}

.sa-list-toolbar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    border-bottom: 1px solid #fecaca;
    background: #fff7f7;
}
.sa-list-toolbar.is-visible {
    display: flex;
}
.sa-selected-count {
    font-size: 13px;
    font-weight: 600;
    color: #991b1b;
}
.sa-btn-delete-selected {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 600;
    color: #ffffff;
    background: #dc2626;
    border: 1px solid #dc2626;
    border-radius: 6px;
    cursor: pointer;
}
.sa-btn-delete-selected:hover {
    background: #b91c1c;
    border-color: #b91c1c;
}
.sa-assignment-check {
    width: 44px;
    text-align: center;
    vertical-align: middle;
}
.sa-assignment-cb {
    width: 16px;
    height: 16px;
    accent-color: #059669;
    cursor: pointer;
    margin: 0;
}
</style>
@endpush

@section('content')
@php
    $activeTab = request('tab') === 'list' ? 'list' : 'create';
@endphp
<div class="sa-container">
    {{-- Top Header with Title and Mode Switcher --}}
    <div class="sa-topbar">
        <div class="sa-title-area">
            <h2 class="sa-title">Screen Assignment</h2>
            <div class="sa-subtitle">Assign playlists and media content to displays across zones and branches</div>
        </div>
        <div class="sa-tabs">
            <button type="button" class="sa-tab-btn {{ $activeTab === 'create' ? 'active' : '' }}" id="tab-btn-create" onclick="switchSaTab('create')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                Publish / Assign Content
            </button>
            <button type="button" class="sa-tab-btn {{ $activeTab === 'list' ? 'active' : '' }}" id="tab-btn-list" onclick="switchSaTab('list')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                Current Assignments ({{ $assignments->total() }})
            </button>
        </div>
    </div>

    {{-- 1. MAIN TAB: The Normal Inline Screen Assignment Form --}}
    <div id="sa-tab-create-panel" class="sa-panel-view" style="{{ $activeTab === 'create' ? '' : 'display: none;' }}">
        <form id="sa-publish-form" method="POST" action="{{ route('assignments.store') }}">
            @csrf

            {{-- Master-Detail Split: TWO DISTINCT SECTIONS (SPLIT LAYOUT) --}}
            <div class="sa-master-split-wrap">

                {{-- SECTION 1: Left Form Section (Target Displays + Content Trigger Cards & Timing) --}}
                <div class="sa-form-pane">

                    {{-- Target Selection Card --}}
                    <div class="sa-card sa-target-card">
                        <div class="sa-card-header">
                            <div>
                                <h3 class="sa-card-title">Select Target Displays</h3>
                                <div class="sa-card-desc">Choose a single display, multiple displays, or an entire branch / zone</div>
                            </div>
                        </div>

                        {{-- Scope Selector Pills --}}
                        <div class="sa-scope-group">
                            <label class="sa-scope-pill">
                                <input type="radio" name="scope" value="screen" checked onchange="handleScopeChange(this.value)">
                                <span>This Display</span>
                            </label>
                            <label class="sa-scope-pill">
                                <input type="radio" name="scope" value="screens" onchange="handleScopeChange(this.value)">
                                <span>Multiple Displays</span>
                            </label>
                            <label class="sa-scope-pill">
                                <input type="radio" name="scope" value="branch" onchange="handleScopeChange(this.value)">
                                <span>Entire Branch</span>
                            </label>
                            <label class="sa-scope-pill">
                                <input type="radio" name="scope" value="zone" onchange="handleScopeChange(this.value)">
                                <span>Entire Zone</span>
                            </label>
                        </div>

                        {{-- Cascading Hierarchy Filters: Zone First -> Branch -> Location --}}
                        <div class="sa-cascade-row" id="sa-cascade-row">
                            <div class="sa-field-wrap" id="sa-wrap-zone">
                                <label class="sa-label" for="sa_zone_id">Zone</label>
                                <select id="sa_zone_id" name="zone_id" class="sa-select" data-branches-url="{{ route('options.branches') }}">
                                    <option value="">All Zones (Broadcast to all zones)</option>
                                    @foreach ($zones as $zone)
                                        <option value="{{ $zone->id }}" @selected(request('zone_id') == $zone->id)>{{ $zone->zone_name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sa-field-wrap" id="sa-wrap-branch">
                                <label class="sa-label" for="sa_branch_id">Branch <span class="sa-req" id="sa-branch-star" style="display: none;">*</span></label>
                                <select id="sa_branch_id" name="branch_id" class="sa-select" data-screens-url="{{ route('options.screens') }}" data-locations-url="{{ route('options.locations') }}">
                                    <option value="">All Branches (Broadcast to all branches)</option>
                                    @foreach ($branches as $branch)
                                        <option value="{{ $branch->id }}" data-zone="{{ $branch->zone_id }}" @selected(request('branch_id') == $branch->id)>{{ $branch->branch_name }} ({{ $branch->branch_code }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        {{-- Display / Screen Selection Area --}}
                        <div id="sa-displays-picker-section" class="sa-picker-section">
                            {{-- Single Screen Select (Hidden when multi-select active) --}}
                            <div id="sa-single-screen-select-wrap" style="display: block; margin-bottom: 12px;">
                                <label class="sa-label" for="sa_single_screen_id">Choose Primary Display</label>
                                <select id="sa_single_screen_id" name="screen_id" class="sa-select">
                                    <option value="">Select a display</option>
                                    @foreach ($screens as $sc)
                                        <option value="{{ $sc->id }}" data-branch="{{ $sc->branch_id }}" data-zone="{{ $sc->branch?->zone_id }}">
                                            {{ $sc->screen_code }} — {{ $sc->screen_name }} ({{ $sc->branch?->branch_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Multi Screen Checklist (Visible when multi-select active) --}}
                            <div id="sa-screens-checklist-wrap" class="sa-displays-list" style="display: none;">
                                @foreach ($screens as $screen)
                                    @php
                                        $isOnline = $screen->last_seen_at && $screen->last_seen_at >= now()->subSeconds(60);
                                    @endphp
                                    <label class="sa-display-item" data-screen-id="{{ $screen->id }}" data-branch-id="{{ $screen->branch_id }}" data-zone-id="{{ $screen->branch?->zone_id }}" data-text="{{ strtolower($screen->screen_code . ' ' . $screen->screen_name . ' ' . ($screen->branch?->branch_name ?? '')) }}">
                                        <input type="checkbox" name="screen_ids[]" value="{{ $screen->id }}" class="sa-screen-cb" onchange="updateSelectedCount()">
                                        <div class="sa-item-details">
                                            <div class="sa-item-code">{{ $screen->screen_code }}</div>
                                            <div class="sa-item-name">{{ $screen->screen_name }}</div>
                                            <div class="sa-item-meta">
                                                <span class="sa-branch-tag">{{ $screen->branch?->branch_name }}</span>
                                                @if($screen->branch?->zone)
                                                    <span class="sa-zone-tag">{{ $screen->branch->zone->zone_name }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="sa-item-status">
                                            @if ($isOnline)
                                                <span class="sa-status-dot online" title="Online"></span>
                                                <span class="sa-status-text">Live</span>
                                            @else
                                                <span class="sa-status-dot offline" title="Offline"></span>
                                                <span class="sa-status-text">Offline</span>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        {{-- Scope Notice --}}
                        <div id="sa-zone-branch-notice" class="sa-notice-box" style="display: none;">
                            <div class="sa-notice-icon">📢</div>
                            <div class="sa-notice-text" id="sa-notice-msg">
                                This content will be broadcasted across all displays in the selected target.
                            </div>
                        </div>
                    </div>

                    {{-- Content & Schedule Configuration Card --}}
                    <div class="sa-card sa-content-schedule-card">
                        <div class="sa-card-header">
                            <div>
                                <h3 class="sa-card-title">Content & Schedule Configuration</h3>
                                <div class="sa-card-desc">Assign playlist, media file, or both, with date and timing parameters</div>
                            </div>
                        </div>

                        {{-- Hidden Inputs for Form Submission --}}
                        <input type="hidden" name="playlist_id" id="hidden_playlist_id" value="">
                        <input type="hidden" name="media_id" id="hidden_media_id" value="">
                        <input type="hidden" name="schedule_id" id="hidden_schedule_id" value="{{ $selectedSchedule?->id }}">
                        <div id="hidden-playlists-container"></div>
                        <div id="hidden-media-container"></div>
                        <input type="hidden" name="repeat" id="hidden_repeat" value="daily">

                        @if ($selectedSchedule)
                            <div id="sa-schedule-assigned-banner" style="background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 9px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <span style="font-size: 24px;">📅</span>
                                    <div>
                                        <div style="font-weight: 700; color: #15803d; font-size: 14px;">Assigning Schedule: {{ $selectedSchedule->name }}</div>
                                        <div style="font-size: 12px; color: #166534; margin-top: 2px;">This schedule already contains its configured time slots and playlists. Select your target displays above and click Done!</div>
                                    </div>
                                </div>
                                <a href="{{ route('assignments.index') }}" style="font-size: 11px; font-weight: 700; color: #dc2626; text-decoration: none; padding: 4px 10px; background: #fee2e2; border-radius: 6px;">✕ Remove</a>
                            </div>
                        @endif

                        {{-- 1. Content Selection Trigger Buttons (Linked to Beside Section) --}}
                        <div class="sa-content-row">
                            {{-- Select Playlist(s) Button --}}
                            <div class="sa-select-card active-trigger" id="sa-playlist-card-btn" onclick="activateBesidePicker('playlist')">
                                <div class="sa-select-card-left">
                                    <span class="sa-card-icon" id="sa-playlist-default-icon">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor"/></svg>
                                    </span>
                                    <div id="sa-playlist-card-preview" class="sa-card-thumb-wrap" style="display: none;"></div>
                                    <div>
                                        <div class="sa-card-label" id="sa-playlist-label">Select Playlist(s)</div>
                                        <div class="sa-card-hint" id="sa-playlist-hint">Click to choose playlist</div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <button type="button" class="sa-clear-btn" id="sa-playlist-clear" style="display: none;" onclick="clearAllPlaylists(event)">✕</button>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                                </div>
                            </div>

                            {{-- Add Single Media File Button --}}
                            <div class="sa-select-card" id="sa-media-card-btn" onclick="activateBesidePicker('media')">
                                <div class="sa-select-card-left">
                                    <span class="sa-card-icon" id="sa-media-default-icon">
                                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                    </span>
                                    <div id="sa-media-card-preview" class="sa-card-thumb-wrap" style="display: none;"></div>
                                    <div>
                                        <div class="sa-card-label" id="sa-media-label">Add Single Media File</div>
                                        <div class="sa-card-hint" id="sa-media-hint">Click to choose image or video</div>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <button type="button" class="sa-clear-btn" id="sa-media-clear" style="display: none;" onclick="clearAllMedia(event)">✕</button>
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="9 18 15 12 9 6"/></svg>
                                </div>
                            </div>
                        </div>

                        {{-- Optional Duration Field (Shows when single image selected) --}}
                        <div id="sa-media-duration-wrap" class="sa-duration-field" style="display: none;">
                            <label for="sa_image_duration">Image Display Duration (seconds):</label>
                            <input type="number" id="sa_image_duration" name="image_duration" min="2" max="3600" value="10">
                        </div>

                        {{-- Video Playback Sequence with Default Playlist (Shows when video selected) --}}
                        <div id="sa-video-rule-wrap" style="display: none; margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                            <div style="font-size: 12px; font-weight: 700; color: #1e293b; margin-bottom: 6px;">
                                Video Playback Rule (with Default Playlist):
                            </div>
                            <div style="display: flex; gap: 18px; flex-wrap: wrap;">
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #334155; cursor: pointer;">
                                    <input type="radio" name="playback_rule" value="interleave_with_default" checked>
                                    <span><strong>Continuous Rotation:</strong> Play alongside default playlist in rotation</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #334155; cursor: pointer;">
                                    <input type="radio" name="playback_rule" value="play_once_then_default">
                                    <span><strong>Priority Playback:</strong> Play video once, then return to default playlist</span>
                                </label>
                            </div>
                        </div>

                        {{-- Combined Content Notice --}}
                        <div class="sa-combo-hint" id="sa-combo-hint" style="display: none;">
                            ✨ <strong>Both Playlist & Single Media Selected:</strong> The single media file will play in continuous rotation with the playlist.
                        </div>

                        {{-- Timing Mode: Continuous All-Day vs Scheduled Window --}}
                        <div class="sa-timing-mode-card" style="margin-top: 14px; margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 14px;">
                            <div style="font-size: 12px; font-weight: 700; color: #1e293b; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between;">
                                <span>Timing & Playback Duration:</span>
                                <span id="sa-timing-badge" style="font-size: 11px; padding: 2px 8px; border-radius: 12px; background: #ecfdf5; color: #047857; font-weight: 600;">Play All The Time (Continuous)</span>
                            </div>
                            <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #1e293b; font-weight: 600; cursor: pointer;">
                                    <input type="radio" name="timing_mode" value="always" checked onchange="handleTimingModeChange('always')">
                                    <span>🔄 Play All The Time (Continuous / 24x7)</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; color: #1e293b; font-weight: 600; cursor: pointer;">
                                    <input type="radio" name="timing_mode" value="scheduled" onchange="handleTimingModeChange('scheduled')">
                                    <span>⏰ Specific Schedule Window (Start to End Time)</span>
                                </label>
                            </div>
                            <div id="sa-timing-always-hint" style="font-size: 11px; color: #64748b; margin-top: 6px;">
                                💡 By default, this playlist will play continuously on the screen all the time. When a timed playlist (such as Breakfast, Lunch, or Dinner) is scheduled, both will combine seamlessly during that window without refreshing the screen!
                            </div>
                        </div>

                        {{-- 2. First Start & First Stop Date-Time Rows (Shown only when Specific Schedule is active) --}}
                        <div id="sa-schedule-timing-wrap" style="display: none;">
                            <div class="sa-datetime-section">
                                {{-- First Start Row --}}
                                <div class="sa-datetime-row">
                                    <div class="sa-row-label">First Start :</div>
                                    <div class="sa-datetime-input-wrap">
                                        <span class="sa-floating-sublabel">Choose a date & time</span>
                                        <div class="sa-datetime-input-box" onclick="openDatePicker('first_start')">
                                            <input type="text" id="sa_first_start" name="first_start" class="sa-dt-input" value="" placeholder="Select start time" readonly>
                                            <button type="button" class="sa-cal-icon-btn" aria-label="Open Calendar">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- First Stop Row --}}
                                <div class="sa-datetime-row">
                                    <div class="sa-row-label">First Stop :</div>
                                    <div class="sa-datetime-input-wrap">
                                        <span class="sa-floating-sublabel">Choose a date & time</span>
                                        <div class="sa-datetime-input-box" onclick="openDatePicker('first_stop')">
                                            <input type="text" id="sa_first_stop" name="first_stop" class="sa-dt-input" value="" placeholder="Select end time" readonly>
                                            <button type="button" class="sa-cal-icon-btn" aria-label="Open Calendar">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="sa-divider"></div>

                            {{-- 3. Repeat Dropdown & Days Checklist (Screenshot 1 & 4) --}}
                            <div class="sa-repeat-section">
                                <div class="sa-repeat-header-row">
                                    <div class="sa-row-label">Repeat</div>
                                    <div class="sa-repeat-dropdown-wrap" id="sa-repeat-dropdown-wrap">
                                        <button type="button" class="sa-repeat-pill-btn" id="sa-repeat-btn" onclick="toggleRepeatDropdown()">
                                            <span id="sa-repeat-text">Daily</span>
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                                        </button>

                                        {{-- Repeat Dropdown Menu (Screenshot 4) --}}
                                        <div class="sa-repeat-menu" id="sa-repeat-menu" style="display: none;">
                                            <div class="sa-repeat-option" onclick="selectRepeat('Never')">Never</div>
                                            <div class="sa-repeat-option" onclick="selectRepeat('Daily')">Daily</div>
                                            <div class="sa-repeat-option" onclick="selectRepeat('Weekly')">Weekly</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Weekday checks. Shown only when Repeat is Weekly. --}}
                                <div class="sa-days-grid" id="sa-days-grid" style="display: none;">
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">M</span>
                                        <input type="checkbox" name="repeat_days[]" value="1" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">T</span>
                                        <input type="checkbox" name="repeat_days[]" value="2" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">W</span>
                                        <input type="checkbox" name="repeat_days[]" value="3" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">T</span>
                                        <input type="checkbox" name="repeat_days[]" value="4" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">F</span>
                                        <input type="checkbox" name="repeat_days[]" value="5" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">S</span>
                                        <input type="checkbox" name="repeat_days[]" value="6" class="sa-day-checkbox" checked disabled>
                                    </div>
                                    <div class="sa-day-col">
                                        <span class="sa-day-letter">S</span>
                                        <input type="checkbox" name="repeat_days[]" value="7" class="sa-day-checkbox" checked disabled>
                                    </div>
                                </div>

                                {{-- Repeat Until is hidden while Repeat forever is checked. Both hide when Repeat is Never. --}}
                                <div class="sa-repeat-until-row" id="sa-repeat-until-row">
                                    <div class="sa-row-label" id="sa-repeat-until-label" style="display: none;">Repeat Until:</div>
                                    <div class="sa-until-right">
                                        <div class="sa-datetime-input-box sa-until-input-box" id="sa-repeat-until-field" onclick="handleRepeatUntilClick()" style="display: none;">
                                            <input type="text" id="sa_repeat_until" name="repeat_until" class="sa-dt-input" placeholder="Select end date" disabled>
                                            <button type="button" class="sa-cal-icon-btn" aria-label="Open Calendar">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                            </button>
                                        </div>
                                        <label class="sa-forever-check" id="sa-forever-wrap">
                                            <span>Repeat forever</span>
                                            <input type="checkbox" id="sa_repeat_forever" name="repeat_forever" value="1" checked onchange="toggleRepeatForever(this.checked)">
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Action Buttons (Screenshot 1 bottom) --}}
                        <div class="sa-foot-actions">
                            <button type="button" class="sa-btn-cancel" onclick="resetForm()">Cancel</button>
                            <button type="submit" class="sa-btn-done" id="sa-submit-btn">Done</button>
                        </div>
                    </div>
                </div>

                {{-- SECTION 2: Right Beside Selection Panel (Split Section matching Displays module) --}}
                <div class="sa-beside-pane">
                    <div class="sa-beside-card">
                        <div class="sa-beside-card-header">
                            <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                <div class="sa-switcher-tabs">
                                    <button type="button" class="sa-switcher-pill active" id="sa-switch-playlists-tab" onclick="activateBesidePicker('playlist')">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><polygon points="10 8 16 12 10 16 10 8" fill="currentColor"/></svg>
                                        Playlists <span id="sa-pl-badge-count" class="sa-count-pill" style="display: none;">0</span>
                                    </button>
                                    <button type="button" class="sa-switcher-pill" id="sa-switch-media-tab" onclick="activateBesidePicker('media')">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        Single Media <span id="sa-med-badge-count" class="sa-count-pill" style="display: none;">0</span>
                                    </button>
                                </div>
                                <span style="font-size: 11px; color: #64748b; font-weight: 600;" id="sa-beside-header-note">Click item to select</span>
                            </div>
                            <div class="sa-beside-search-box">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                                <input type="text" class="sa-beside-search" id="sa-beside-search-input" placeholder="Search playlists..." onkeyup="handleBesideSearch(this.value)">
                            </div>
                        </div>

                        {{-- Panel A: Playlists List (Default active) --}}
                        <div class="sa-beside-panel-content" id="sa-beside-playlist-panel" style="display: flex;">
                            <div class="sa-beside-list" id="sa-playlist-items-list">
                                @forelse ($playlists as $pl)
                                    @php
                                        $firstPlItem = $pl->items->first();
                                        $firstPlMedia = $firstPlItem?->media;
                                        $isPlImg = $firstPlMedia?->isImage();
                                        $hasPlVideo = $firstPlMedia?->isVideo();
                                        $plUrl = $firstPlMedia?->playbackUrl();
                                    @endphp
                                    <div class="sa-beside-item" data-id="{{ $pl->id }}" onclick="togglePlaylistSelection('{{ $pl->id }}', '{{ addslashes($pl->name) }}', '{{ $pl->items->count() }}')">
                                        <div class="sa-beside-item-left">
                                            <input type="checkbox" class="sa-item-cb sa-pl-cb" data-id="{{ $pl->id }}" onclick="event.stopPropagation(); togglePlaylistSelection('{{ $pl->id }}', '{{ addslashes($pl->name) }}', '{{ $pl->items->count() }}')">
                                            <div class="zt-media-thumb-plate" id="pl-thumb-plate-{{ $pl->id }}">
                                                @if ($firstPlMedia && $isPlImg)
                                                    <img src="{{ $firstPlMedia->previewUrl() }}" alt="{{ $pl->name }}" class="zt-media-thumb-img" loading="lazy" decoding="async" onerror="this.src='/images/annapoorna-logo.png'">
                                                    <span class="zt-badge-pill green">4K</span>
                                                @elseif ($firstPlMedia && $hasPlVideo)
                                                    <div class="zt-video-thumb-wrap">
                                                        <video data-src="{{ $plUrl }}#t=0.5" class="zt-media-thumb-img" preload="none" muted playsinline></video>
                                                        <span class="zt-thumb-play-overlay">▶</span>
                                                        <span class="zt-badge-pill orange">HD</span>
                                                    </div>
                                                @else
                                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><polygon points="10 8 16 12 10 16 10 8" fill="#94a3b8"/></svg>
                                                    <span class="zt-badge-pill orange">{{ $pl->items->count() }}</span>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="sa-beside-item-name">{{ $pl->name }}</div>
                                                <div class="sa-beside-item-sub">{{ $pl->items->count() }} items · {{ $pl->description ?: 'Active Playlist' }}</div>
                                            </div>
                                        </div>
                                        <span class="sa-beside-select-pill">Choose</span>
                                    </div>
                                @empty
                                    <div class="sa-beside-empty">No active playlists found.</div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Panel B: Single Media List (Compresses/hides playlist and shows media) --}}
                        <div class="sa-beside-panel-content" id="sa-beside-media-panel" style="display: none;">
                            <div class="sa-beside-list" id="sa-media-items-list">
                                @forelse ($media as $item)
                                    @php
                                        $isImg = $item->isImage();
                                        $hasVideo = $item->isVideo();
                                        $url = $item->playbackUrl();
                                    @endphp
                                    <div class="sa-beside-item" data-id="{{ $item->id }}" onclick="toggleMediaSelection('{{ $item->id }}', '{{ addslashes($item->name) }}', '{{ $item->type }}')">
                                        <div class="sa-beside-item-left">
                                            <input type="checkbox" class="sa-item-cb sa-med-cb" data-id="{{ $item->id }}" onclick="event.stopPropagation(); toggleMediaSelection('{{ $item->id }}', '{{ addslashes($item->name) }}', '{{ $item->type }}')">
                                            <div class="zt-media-thumb-plate" id="med-thumb-plate-{{ $item->id }}">
                                                @if ($isImg)
                                                    <img src="{{ $item->previewUrl() }}" alt="{{ $item->name }}" class="zt-media-thumb-img" loading="lazy" decoding="async" onerror="this.src='/images/annapoorna-logo.png'">
                                                    <span class="zt-badge-pill green">4K</span>
                                                @else
                                                    <div class="zt-video-thumb-wrap">
                                                        <video data-src="{{ $url }}#t=0.5" class="zt-media-thumb-img" preload="none" muted playsinline></video>
                                                        <span class="zt-thumb-play-overlay">▶</span>
                                                        <span class="zt-badge-pill orange">HD</span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div>
                                                <div class="sa-beside-item-name">{{ $item->name }}</div>
                                                <div class="sa-beside-item-sub">{{ strtoupper($item->type) }} · {{ number_format($item->file_size / (1024 * 1024), 1) }} MB</div>
                                            </div>
                                        </div>
                                        <span class="sa-beside-select-pill">Choose</span>
                                    </div>
                                @empty
                                    <div class="sa-beside-empty">No media uploaded yet.</div>
                                @endforelse
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </form>
    </div>

    {{-- 2. SECOND TAB: Current Active Screen Assignments List --}}
    <div id="sa-tab-list-panel" class="sa-panel-view" style="{{ $activeTab === 'list' ? '' : 'display: none;' }}">
        <div class="sa-card" style="padding: 0; overflow: hidden;">
            <div id="sa-list-toolbar" class="sa-list-toolbar">
                <span id="sa-selected-count" class="sa-selected-count"></span>
                <form id="assignment-bulk-delete-form" method="POST" action="{{ route('assignments.bulk-destroy') }}" style="margin: 0;" onsubmit="return confirm('Remove the selected assignments? The schedules will stay.');">
                    @csrf
                    <input type="hidden" name="tab" value="list">
                    <div id="assignment-bulk-delete-inputs"></div>
                    <button type="submit" class="sa-btn-delete-selected" id="btn-delete-selected-assignments">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                        <span id="sa-delete-selected-label">Delete selected</span>
                    </button>
                </form>
            </div>
            <div class="table-wrap" style="margin: 0;">
                <table>
                    <thead>
                        <tr>
                            <th class="sa-assignment-check">
                                <input type="checkbox" id="select-all-assignments" class="sa-assignment-cb" title="Select all" aria-label="Select all assignments" @disabled($assignments->isEmpty())>
                            </th>
                            <th>Target / Screen</th>
                            <th>Zone</th>
                            <th>Branch</th>
                            <th>Assigned Playlist / Media</th>
                            <th>Timing & Schedule</th>
                            <th>Assigned Date</th>
                            <th>Status</th>
                            <th style="text-align: right;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $item)
                            @php
                                $sched = $item->schedule ?? $item->legacySchedule;
                                $targetName = $item->screen?->screen_code
                                    ?? $item->location?->location_name
                                    ?? $item->branch?->branch_name
                                    ?? $item->zone?->zone_name;
                                $slotPlaylists = $sched
                                    ? $sched->items->pluck('playlist')->filter()->unique('id')->values()
                                    : collect();
                                $scheduledPlaylists = $slotPlaylists->isNotEmpty()
                                    ? $slotPlaylists
                                    : collect([$sched?->defaultPlaylist])->filter()->unique('id')->values();
                                $assignedPlaylists = $scheduledPlaylists->isNotEmpty()
                                    ? $scheduledPlaylists
                                    : collect([$item->playlist])->filter()->values();
                                $assignedPlaylistName = $assignedPlaylists->pluck('name')->implode(', ');
                                $assignedMediaCount = $assignedPlaylists->sum(fn ($playlist) => (int) ($playlist->items_count ?? 0));
                            @endphp
                            <tr>
                                <td class="sa-assignment-check">
                                    <input type="checkbox" class="sa-assignment-row-cb sa-assignment-cb" value="{{ $item->id }}" aria-label="Select {{ $targetName }}">
                                </td>
                                <td>
                                    <strong style="color: #059669;">{{ $targetName }}</strong>
                                    @if ($item->screen && $item->screen->screen_name)
                                        <div style="font-size: 11px; color: #64748b;">{{ $item->screen->screen_name }}</div>
                                    @endif
                                </td>
                                <td>{{ $item->zone?->zone_name ?? $item->branch?->zone?->zone_name ?? $item->screen?->branch?->zone?->zone_name ?? '—' }}</td>
                                <td>{{ $item->branch?->branch_name ?? $item->screen?->branch?->branch_name ?? '—' }}</td>
                                <td>
                                    <span style="font-weight: 600; color: #1e293b;">{{ $assignedPlaylistName !== '' ? $assignedPlaylistName : ($sched ? 'No playlist selected' : 'Single Media') }}</span>
                                    @if ($assignedPlaylists->isNotEmpty())
                                        <div style="font-size: 11px; color: #94a3b8;">{{ $assignedPlaylists->count() > 1 ? $assignedPlaylists->count().' playlists · ' : '' }}{{ $assignedMediaCount }} media items</div>
                                    @endif
                                </td>
                                <td>
                                    @php $windows = $sched ? $sched->timingWindows() : []; @endphp
                                    @if (count($windows))
                                        @foreach ($windows as $window)
                                            <div style="font-size: 12px; font-weight: 600; color: #059669;">
                                                📅 {{ $window['range'] }}
                                            </div>
                                            <div style="font-size: 11px; color: #64748b;{{ $loop->last ? '' : ' margin-bottom: 4px;' }}">
                                                {{ $window['detail'] }}
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="badge" style="background: #f1f5f9; color: #475569;">Always-On</span>
                                    @endif
                                </td>
                                <td>{{ $item->published_at?->timezone(config('signage.timezone', config('app.timezone')))->format('d-M-Y h:i A') }}</td>
                                <td>
                                    <span class="badge {{ $item->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <form method="POST" action="{{ route('assignments.toggle', $item) }}" style="display: inline;">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $item->isActive() ? 'inactive' : 'active' }}">
                                        <input type="hidden" name="tab" value="list">
                                        <button class="btn secondary" type="submit" style="padding: 3px 8px; font-size: 11px;">
                                            {{ $item->isActive() ? 'Pause' : 'Resume' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('assignments.destroy', $item) }}" style="display: inline;" onsubmit="return confirm('Remove this assignment? The schedule will stay.');">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="tab" value="list">
                                        <button class="btn secondary" type="submit" style="padding: 3px 8px; font-size: 11px; color: #dc2626;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="empty">No screen assignments active yet. Use the Publish / Assign Content tab to assign content.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="padding: 12px 16px;">
                {{ $assignments->appends(['tab' => 'list'])->links() }}
            </div>
        </div>
    </div>
</div>

{{-- 3. THE FLOATING INTERACTIVE CALENDAR & TIME PICKER (SCREENSHOT 3 EXACT REPLICA) --}}
<div id="sa-calendar-picker-popup" class="sa-calendar-popup" style="display: none;">
    <div class="sa-cal-header">
        <div class="sa-cal-month-wrap">
            <span id="sa-cal-month-name" class="sa-cal-month-title">OCT 2026</span>
            <span class="sa-cal-dropdown-arrow">▾</span>
        </div>
        <div class="sa-cal-nav-btns">
            <button type="button" class="sa-cal-nav-btn" onclick="navCalendarMonth(-1)" title="Previous Month">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
            </button>
            <button type="button" class="sa-cal-nav-btn" onclick="navCalendarMonth(1)" title="Next Month">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"/></svg>
            </button>
        </div>
    </div>

    {{-- Days of Week Header S M T W T F S --}}
    <div class="sa-cal-weekdays">
        <span>S</span><span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span>
    </div>

    <div class="sa-cal-divider"></div>

    {{-- Calendar Grid (Populated dynamically via JS matching Image 3) --}}
    <div class="sa-cal-days-grid" id="sa-cal-days-grid">
    </div>

    {{-- Time Picker & Save Button (12-hour clock with AM/PM) --}}
    <div class="sa-cal-time-section">
        <div class="sa-time-spinner">
            <div class="sa-time-col">
                <button type="button" class="sa-time-chev" onclick="spinHour(1)" aria-label="Hour Up">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg>
                </button>
                <input type="text" id="sa-time-hour" class="sa-time-num sa-time-input" value="05" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="Hour" onclick="event.stopPropagation()">
                <button type="button" class="sa-time-chev" onclick="spinHour(-1)" aria-label="Hour Down">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
            </div>
            <span class="sa-time-colon">:</span>
            <div class="sa-time-col">
                <button type="button" class="sa-time-chev" onclick="spinMinute(5)" aria-label="Minute Up">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"/></svg>
                </button>
                <input type="text" id="sa-time-min" class="sa-time-num sa-time-input" value="00" inputmode="numeric" maxlength="2" autocomplete="off" aria-label="Minute" onclick="event.stopPropagation()">
                <button type="button" class="sa-time-chev" onclick="spinMinute(-5)" aria-label="Minute Down">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
            </div>
            <button type="button" id="sa-time-period" class="sa-time-period" onclick="toggleSaPeriod()" aria-label="Toggle AM or PM">AM</button>
        </div>
        <button type="button" class="sa-cal-save-btn" onclick="saveCalendarPicker()">Save</button>
    </div>
</div>

{{-- JavaScript Component --}}
<script>
// --- State & Variables ---
var currentScope = 'screen';
var activeCalendarTarget = null; // 'first_start', 'first_stop', or 'repeat_until'
var calYear = 2026;
var calMonth = 9; // 0-indexed: 9 = October
var selectedDay = 14;
var selectedHour = 5;
var selectedMinute = 0;

var monthNames = ["JAN", "FEB", "MAR", "APR", "MAY", "JUN", "JUL", "AUG", "SEP", "OCT", "NOV", "DEC"];

// Multi-select state arrays
var selectedPlaylists = []; // array of { id, name, count, thumbHtml }
var selectedMedia = [];     // array of { id, name, type, thumbHtml }

// --- Assignment list multi-select delete ---
(function () {
    var selectAll = document.getElementById('select-all-assignments');
    var toolbar = document.getElementById('sa-list-toolbar');
    var inputs = document.getElementById('assignment-bulk-delete-inputs');
    var countLabel = document.getElementById('sa-selected-count');
    var buttonLabel = document.getElementById('sa-delete-selected-label');
    if (!selectAll || !toolbar || !inputs) return;

    function rowBoxes() {
        return Array.prototype.slice.call(document.querySelectorAll('.sa-assignment-row-cb'));
    }

    function syncAssignmentSelection() {
        var all = rowBoxes();
        var checked = all.filter(function (box) { return box.checked; });
        selectAll.checked = all.length > 0 && checked.length === all.length;
        selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
        toolbar.classList.toggle('is-visible', checked.length > 0);
        inputs.innerHTML = '';
        checked.forEach(function (box) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = box.value;
            inputs.appendChild(input);
        });
        if (countLabel) {
            countLabel.textContent = checked.length === 1
                ? '1 assignment selected'
                : checked.length + ' assignments selected';
        }
        if (buttonLabel) {
            buttonLabel.textContent = checked.length > 1
                ? 'Delete selected (' + checked.length + ')'
                : 'Delete selected';
        }
    }

    selectAll.addEventListener('change', function () {
        rowBoxes().forEach(function (box) { box.checked = selectAll.checked; });
        syncAssignmentSelection();
    });
    rowBoxes().forEach(function (box) {
        box.addEventListener('change', syncAssignmentSelection);
    });
})();

// --- Tab Switching ---
function switchSaTab(tab) {
    var createPanel = document.getElementById('sa-tab-create-panel');
    var listPanel = document.getElementById('sa-tab-list-panel');
    var btnCreate = document.getElementById('tab-btn-create');
    var btnList = document.getElementById('tab-btn-list');

    if (tab === 'create') {
        if (createPanel) createPanel.style.display = 'block';
        if (listPanel) listPanel.style.display = 'none';
        if (btnCreate) btnCreate.classList.add('active');
        if (btnList) btnList.classList.remove('active');
        try {
            var url = new URL(window.location);
            url.searchParams.set('tab', 'create');
            window.history.replaceState(null, '', url);
        } catch(e){}
    } else {
        if (createPanel) createPanel.style.display = 'none';
        if (listPanel) listPanel.style.display = 'block';
        if (btnCreate) btnCreate.classList.remove('active');
        if (btnList) btnList.classList.add('active');
        try {
            var url = new URL(window.location);
            url.searchParams.set('tab', 'list');
            window.history.replaceState(null, '', url);
        } catch(e){}
    }
}

// --- Scope Switching ---
function updateScopeNotice() {
    var zoneSelect = document.getElementById('sa_zone_id');
    var branchSelect = document.getElementById('sa_branch_id');
    var noticeBox = document.getElementById('sa-zone-branch-notice');
    var noticeMsg = document.getElementById('sa-notice-msg');
    if (!noticeBox || !noticeMsg) return;

    if (currentScope === 'zone') {
        noticeBox.style.display = 'flex';
        var zText = zoneSelect && zoneSelect.value && zoneSelect.options[zoneSelect.selectedIndex] ? zoneSelect.options[zoneSelect.selectedIndex].text : '';
        if (zoneSelect && zoneSelect.value) {
            noticeMsg.textContent = 'Entire Zone (' + zText + ') selected: Content will broadcast to all branches and displays in this Zone.';
        } else {
            noticeMsg.textContent = 'All Zones selected: Content will broadcast across every display of ALL zones!';
        }
    } else if (currentScope === 'branch') {
        noticeBox.style.display = 'flex';
        var bText = branchSelect && branchSelect.value && branchSelect.options[branchSelect.selectedIndex] ? branchSelect.options[branchSelect.selectedIndex].text : '';
        if (branchSelect && branchSelect.value) {
            noticeMsg.textContent = 'Entire Branch (' + bText + ') selected: Content will broadcast to all displays installed in this Branch.';
        } else {
            noticeMsg.textContent = 'All Branches selected: Content will broadcast across every display of ALL branches!';
        }
    } else {
        noticeBox.style.display = 'none';
    }
}

function handleTimingModeChange(mode) {
    var wrap = document.getElementById('sa-schedule-timing-wrap');
    var startInput = document.getElementById('sa_first_start');
    var stopInput = document.getElementById('sa_first_stop');
    var badge = document.getElementById('sa-timing-badge');
    var hint = document.getElementById('sa-timing-always-hint');

    if (mode === 'always') {
        if (wrap) wrap.style.display = 'none';
        if (startInput) startInput.value = '';
        if (stopInput) stopInput.value = '';
        if (badge) {
            badge.textContent = 'Play All The Time (Continuous)';
            badge.style.background = '#ecfdf5';
            badge.style.color = '#047857';
        }
        if (hint) hint.style.display = 'block';
    } else {
        if (wrap) wrap.style.display = 'block';
        if (startInput && !startInput.value) {
            var now = new Date();
            var later = new Date(now.getTime() + 60 * 60 * 1000);
            startInput.value = formatDateTime(now);
            if (stopInput) stopInput.value = formatDateTime(later);
        }
        if (badge) {
            badge.textContent = 'Scheduled Window Active';
            badge.style.background = '#fef3c7';
            badge.style.color = '#b45309';
        }
        if (hint) hint.style.display = 'none';
    }
}

function handleScopeChange(scope) {
    currentScope = scope;
    var cascadeRow = document.getElementById('sa-cascade-row');
    var zoneWrap = document.getElementById('sa-wrap-zone');
    var branchWrap = document.getElementById('sa-wrap-branch');
    var zoneSelect = document.getElementById('sa_zone_id');
    var branchSelect = document.getElementById('sa_branch_id');
    var branchStar = document.getElementById('sa-branch-star');
    var singleWrap = document.getElementById('sa-single-screen-select-wrap');
    var multiWrap = document.getElementById('sa-screens-checklist-wrap');
    var pickerSection = document.getElementById('sa-displays-picker-section');
    var noticeBox = document.getElementById('sa-zone-branch-notice');
    var noticeMsg = document.getElementById('sa-notice-msg');

    if (scope === 'zone') {
        // Entire Zone: Zone visible & enabled; Branch hidden & disabled
        if (cascadeRow) cascadeRow.style.display = 'flex';
        if (zoneWrap) zoneWrap.style.display = 'flex';
        if (zoneSelect) zoneSelect.disabled = false;
        if (branchWrap) branchWrap.style.display = 'none';
        if (branchSelect) {
            branchSelect.disabled = true;
            branchSelect.value = '';
        }
        if (branchStar) branchStar.style.display = 'none';
        if (pickerSection) pickerSection.style.display = 'none';
        updateScopeNotice();
    } else if (scope === 'branch') {
        // Entire Branch: Zone hidden & disabled; Branch visible & enabled
        if (cascadeRow) cascadeRow.style.display = 'flex';
        if (zoneWrap) zoneWrap.style.display = 'none';
        if (zoneSelect) {
            zoneSelect.disabled = true;
            zoneSelect.value = '';
        }
        if (branchWrap) branchWrap.style.display = 'flex';
        if (branchSelect) branchSelect.disabled = false;
        if (branchStar) branchStar.style.display = 'none';
        if (pickerSection) pickerSection.style.display = 'none';
        updateScopeNotice();
    } else if (scope === 'screens') {
        // Multiple Displays: Both Zone and Branch dropdowns disabled & not visible!
        if (cascadeRow) cascadeRow.style.display = 'none';
        if (zoneWrap) zoneWrap.style.display = 'none';
        if (zoneSelect) {
            zoneSelect.disabled = true;
            zoneSelect.value = '';
        }
        if (branchWrap) branchWrap.style.display = 'none';
        if (branchSelect) {
            branchSelect.disabled = true;
            branchSelect.value = '';
        }
        if (branchStar) branchStar.style.display = 'none';
        if (pickerSection) pickerSection.style.display = 'block';
        if (singleWrap) singleWrap.style.display = 'none';
        if (multiWrap) multiWrap.style.display = 'flex';
        // Show all displays in the checklist
        document.querySelectorAll('.sa-display-item').forEach(function (item) {
            item.style.display = 'flex';
        });
        if (noticeBox) noticeBox.style.display = 'none';
    } else { // 'screen' (This Display)
        // Single display: Both Zone and Branch dropdowns visible & enabled
        if (cascadeRow) cascadeRow.style.display = 'flex';
        if (zoneWrap) zoneWrap.style.display = 'flex';
        if (zoneSelect) zoneSelect.disabled = false;
        if (branchWrap) branchWrap.style.display = 'flex';
        if (branchSelect) branchSelect.disabled = false;
        if (branchStar) branchStar.style.display = 'none';
        if (pickerSection) pickerSection.style.display = 'block';
        if (singleWrap) singleWrap.style.display = 'block';
        if (multiWrap) multiWrap.style.display = 'none';
        if (noticeBox) noticeBox.style.display = 'none';
    }
}

// --- Cascading Dropdowns: Zone -> Branch -> Displays ---
document.addEventListener('DOMContentLoaded', function () {
    // Check URL parameters for active tab
    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tab') === 'list') {
        switchSaTab('list');
    }

    // Initialize Scope
    var checkedScope = document.querySelector('input[name="scope"]:checked');
    if (checkedScope) {
        handleScopeChange(checkedScope.value);
    }

    // Initialize Repeat Forever
    var repForeverCb = document.getElementById('sa_repeat_forever');
    if (repForeverCb) {
        toggleRepeatForever(repForeverCb.checked);
    }

    var zoneSelect = document.getElementById('sa_zone_id');
    var branchSelect = document.getElementById('sa_branch_id');

    if (zoneSelect && branchSelect) {
        zoneSelect.addEventListener('change', function () {
            var zoneId = zoneSelect.value;
            var url = branchSelect.getAttribute('data-branches-url') || '{{ route("options.branches") }}';

            if (!zoneId) {
                // Show all branches
                Array.from(branchSelect.options).forEach(function (opt) {
                    opt.hidden = false;
                });
                filterDisplaysByZoneAndBranch('', '');
                return;
            }

            fetch(url + '?zone_id=' + encodeURIComponent(zoneId), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) { return res.json(); }).then(function (rows) {
                branchSelect.innerHTML = '<option value="">Select a branch</option>';
                rows.forEach(function (b) {
                    var opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.branch_name + ' (' + b.branch_code + ')';
                    branchSelect.appendChild(opt);
                });
                filterDisplaysByZoneAndBranch(zoneId, '');
            });
        });

        branchSelect.addEventListener('change', function () {
            var bId = branchSelect.value;
            var zId = zoneSelect ? zoneSelect.value : '';
            filterDisplaysByZoneAndBranch(zId, bId);
        });
    }
});

function filterDisplaysByZoneAndBranch(zoneId, branchId) {
    var singleScreenSelect = document.getElementById('sa_single_screen_id');
    var multiItems = document.querySelectorAll('.sa-display-item');

    // Filter single select dropdown
    if (singleScreenSelect) {
        Array.from(singleScreenSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            var matchZone = !zoneId || opt.getAttribute('data-zone') === zoneId;
            var matchBranch = !branchId || opt.getAttribute('data-branch') === branchId;
            opt.hidden = !(matchZone && matchBranch);
        });
    }

    // Filter multi checklist
    multiItems.forEach(function (item) {
        var matchZone = !zoneId || item.getAttribute('data-zone-id') === zoneId;
        var matchBranch = !branchId || item.getAttribute('data-branch-id') === branchId;
        item.style.display = (matchZone && matchBranch) ? 'flex' : 'none';
    });
}

function filterDisplayList() {
    var searchEl = document.getElementById('sa-display-search');
    if (!searchEl) return;
    var q = searchEl.value.toLowerCase().trim();
    document.querySelectorAll('.sa-display-item').forEach(function (item) {
        var text = item.getAttribute('data-text') || '';
        if (!q || text.indexOf(q) !== -1) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
}

function toggleSelectAllDisplays(select) {
    document.querySelectorAll('.sa-screen-cb').forEach(function (cb) {
        if (cb.closest('.sa-display-item').style.display !== 'none') {
            cb.checked = select;
        }
    });
    updateSelectedCount();
}

function updateSelectedCount() {
    var count = document.querySelectorAll('.sa-screen-cb:checked').length;
    var pill = document.getElementById('sa-selected-count');
    if (pill) pill.textContent = count + ' selected';
}

// --- Content Selection (Playlist & Media Beside Lists) ---
function togglePlaylistBesideList() {
    activateBesidePicker('playlist');
}

function toggleMediaBesideList() {
    activateBesidePicker('media');
}

function activateBesidePicker(type) {
    var plPanel = document.getElementById('sa-beside-playlist-panel');
    var medPanel = document.getElementById('sa-beside-media-panel');
    var plCard = document.getElementById('sa-playlist-card-btn');
    var medCard = document.getElementById('sa-media-card-btn');
    var plTab = document.getElementById('sa-switch-playlists-tab');
    var medTab = document.getElementById('sa-switch-media-tab');
    var searchInput = document.getElementById('sa-beside-search-input');

    if (type === 'playlist') {
        if (plPanel) plPanel.style.display = 'flex';
        if (medPanel) medPanel.style.display = 'none';
        if (plCard) plCard.classList.add('active-trigger');
        if (medCard) medCard.classList.remove('active-trigger');
        if (plTab) plTab.classList.add('active');
        if (medTab) medTab.classList.remove('active');
        if (searchInput) {
            searchInput.placeholder = 'Search playlists...';
            searchInput.value = '';
            filterPlaylistBesideList('');
        }
    } else if (type === 'media') {
        if (plPanel) plPanel.style.display = 'none';
        if (medPanel) medPanel.style.display = 'flex';
        if (plCard) plCard.classList.remove('active-trigger');
        if (medCard) medCard.classList.add('active-trigger');
        if (plTab) plTab.classList.remove('active');
        if (medTab) medTab.classList.add('active');
        if (searchInput) {
            searchInput.placeholder = 'Search media library...';
            searchInput.value = '';
            filterMediaBesideList('');
        }
    }
}

function handleBesideSearch(q) {
    var plPanel = document.getElementById('sa-beside-playlist-panel');
    if (plPanel && plPanel.style.display !== 'none') {
        filterPlaylistBesideList(q);
    } else {
        filterMediaBesideList(q);
    }
}

// Multi-playlist selection
function togglePlaylistSelection(id, name, count) {
    id = String(id);
    var idx = selectedPlaylists.findIndex(function (p) { return String(p.id) === id; });
    if (idx !== -1) {
        selectedPlaylists.splice(idx, 1);
    } else {
        var thumbPlate = document.getElementById('pl-thumb-plate-' + id);
        var thumbHtml = thumbPlate ? thumbPlate.innerHTML : '';
        selectedPlaylists.push({ id: id, name: name, count: count, thumbHtml: thumbHtml });
    }
    updatePlaylistUI();
}

function clearAllPlaylists(e) {
    if (e) e.stopPropagation();
    selectedPlaylists = [];
    updatePlaylistUI();
}

function updatePlaylistUI() {
    var card = document.getElementById('sa-playlist-card-btn');
    var label = document.getElementById('sa-playlist-label');
    var hint = document.getElementById('sa-playlist-hint');
    var clear = document.getElementById('sa-playlist-clear');
    var defIcon = document.getElementById('sa-playlist-default-icon');
    var previewWrap = document.getElementById('sa-playlist-card-preview');
    var hiddenSingle = document.getElementById('hidden_playlist_id');
    var container = document.getElementById('hidden-playlists-container');

    // Synchronize hidden inputs
    if (container) {
        container.innerHTML = '';
        selectedPlaylists.forEach(function (p) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'playlist_ids[]';
            input.value = p.id;
            container.appendChild(input);
        });
    }
    if (hiddenSingle) {
        hiddenSingle.value = selectedPlaylists.length > 0 ? selectedPlaylists[0].id : '';
    }

    // Update beside list item styles and checkboxes
    var selectedIdSet = new Set(selectedPlaylists.map(function (p) { return String(p.id); }));
    document.querySelectorAll('#sa-playlist-items-list .sa-beside-item').forEach(function (el) {
        var pid = el.getAttribute('data-id');
        var cb = el.querySelector('.sa-pl-cb');
        var pill = el.querySelector('.sa-beside-select-pill');
        var isSelected = selectedIdSet.has(pid);

        if (cb) cb.checked = isSelected;
        if (isSelected) {
            el.classList.add('selected');
            if (pill) pill.textContent = 'Selected ✓';
        } else {
            el.classList.remove('selected');
            if (pill) pill.textContent = 'Choose';
        }
    });

    // Update left trigger card
    if (selectedPlaylists.length === 0) {
        if (card) card.classList.remove('selected');
        if (label) label.textContent = 'Select Playlist(s)';
        if (hint) hint.textContent = 'Click to choose playlist';
        if (clear) clear.style.display = 'none';
        if (previewWrap) {
            previewWrap.style.display = 'none';
            previewWrap.innerHTML = '';
        }
        if (defIcon) defIcon.style.display = 'flex';
    } else if (selectedPlaylists.length === 1) {
        if (card) card.classList.add('selected');
        if (label) label.textContent = selectedPlaylists[0].name;
        if (hint) hint.textContent = selectedPlaylists[0].count + ' items in playlist';
        if (clear) clear.style.display = 'flex';
        if (previewWrap && selectedPlaylists[0].thumbHtml) {
            previewWrap.innerHTML = '<div class="zt-media-thumb-plate">' + selectedPlaylists[0].thumbHtml + '</div>';
            previewWrap.style.display = 'flex';
            if (defIcon) defIcon.style.display = 'none';
        }
    } else {
        if (card) card.classList.add('selected');
        label.textContent = selectedPlaylists.length + ' Playlists Selected';
        hint.textContent = selectedPlaylists.map(function (p) { return p.name; }).join(', ');
        if (clear) clear.style.display = 'flex';
        if (previewWrap && selectedPlaylists[0].thumbHtml) {
            previewWrap.innerHTML = '<div class="zt-media-thumb-plate">' + selectedPlaylists[0].thumbHtml + '<span class="zt-badge-pill orange" style="top:auto;bottom:2px;right:2px;">+' + (selectedPlaylists.length - 1) + '</span></div>';
            previewWrap.style.display = 'flex';
            if (defIcon) defIcon.style.display = 'none';
        }
    }

    var plBadge = document.getElementById('sa-pl-badge-count');
    if (plBadge) {
        plBadge.textContent = selectedPlaylists.length;
        plBadge.style.display = selectedPlaylists.length > 0 ? 'inline-block' : 'none';
    }

    checkComboHint();
}

// Multi-media selection
function toggleMediaSelection(id, name, type) {
    id = String(id);
    var idx = selectedMedia.findIndex(function (m) { return String(m.id) === id; });
    if (idx !== -1) {
        selectedMedia.splice(idx, 1);
    } else {
        var thumbPlate = document.getElementById('med-thumb-plate-' + id);
        var thumbHtml = thumbPlate ? thumbPlate.innerHTML : '';
        selectedMedia.push({ id: id, name: name, type: type, thumbHtml: thumbHtml });
    }
    updateMediaUI();
}

function clearAllMedia(e) {
    if (e) e.stopPropagation();
    selectedMedia = [];
    updateMediaUI();
}

function updateMediaUI() {
    var card = document.getElementById('sa-media-card-btn');
    var label = document.getElementById('sa-media-label');
    var hint = document.getElementById('sa-media-hint');
    var clear = document.getElementById('sa-media-clear');
    var defIcon = document.getElementById('sa-media-default-icon');
    var previewWrap = document.getElementById('sa-media-card-preview');
    var durWrap = document.getElementById('sa-media-duration-wrap');
    var hiddenSingle = document.getElementById('hidden_media_id');
    var container = document.getElementById('hidden-media-container');

    // Synchronize hidden inputs
    if (container) {
        container.innerHTML = '';
        selectedMedia.forEach(function (m) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'media_ids[]';
            input.value = m.id;
            container.appendChild(input);
        });
    }
    if (hiddenSingle) {
        hiddenSingle.value = selectedMedia.length > 0 ? selectedMedia[0].id : '';
    }

    // Toggle duration input if any selected media is an image
    var hasImage = selectedMedia.some(function (m) { return (m.type || '').toLowerCase() === 'image'; });
    if (durWrap) {
        durWrap.style.display = hasImage ? 'flex' : 'none';
    }

    // Toggle video playback sequence rule if any selected media is a video
    var hasVideo = selectedMedia.some(function (m) { return (m.type || '').toLowerCase() === 'video'; });
    var videoRuleWrap = document.getElementById('sa-video-rule-wrap');
    if (videoRuleWrap) {
        videoRuleWrap.style.display = hasVideo ? 'block' : 'none';
    }

    // Update beside list item styles and checkboxes
    var selectedIdSet = new Set(selectedMedia.map(function (m) { return String(m.id); }));
    document.querySelectorAll('#sa-media-items-list .sa-beside-item').forEach(function (el) {
        var mid = el.getAttribute('data-id');
        var cb = el.querySelector('.sa-med-cb');
        var pill = el.querySelector('.sa-beside-select-pill');
        var isSelected = selectedIdSet.has(mid);

        if (cb) cb.checked = isSelected;
        if (isSelected) {
            el.classList.add('selected');
            if (pill) pill.textContent = 'Selected ✓';
        } else {
            el.classList.remove('selected');
            if (pill) pill.textContent = 'Choose';
        }
    });

    // Update left trigger card
    if (selectedMedia.length === 0) {
        if (card) card.classList.remove('selected');
        if (label) label.textContent = 'Add Single Media File';
        if (hint) hint.textContent = 'Click to choose image or video';
        if (clear) clear.style.display = 'none';
        if (previewWrap) {
            previewWrap.style.display = 'none';
            previewWrap.innerHTML = '';
        }
        if (defIcon) defIcon.style.display = 'flex';
    } else if (selectedMedia.length === 1) {
        if (card) card.classList.add('selected');
        if (label) label.textContent = selectedMedia[0].name;
        if (hint) hint.textContent = selectedMedia[0].type.toUpperCase() + ' media selected';
        if (clear) clear.style.display = 'flex';
        if (previewWrap && selectedMedia[0].thumbHtml) {
            previewWrap.innerHTML = '<div class="zt-media-thumb-plate">' + selectedMedia[0].thumbHtml + '</div>';
            previewWrap.style.display = 'flex';
            if (defIcon) defIcon.style.display = 'none';
        }
    } else {
        if (card) card.classList.add('selected');
        label.textContent = selectedMedia.length + ' Media Files Selected';
        hint.textContent = selectedMedia.map(function (m) { return m.name; }).join(', ');
        if (clear) clear.style.display = 'flex';
        if (previewWrap && selectedMedia[0].thumbHtml) {
            previewWrap.innerHTML = '<div class="zt-media-thumb-plate">' + selectedMedia[0].thumbHtml + '<span class="zt-badge-pill orange" style="top:auto;bottom:2px;right:2px;">+' + (selectedMedia.length - 1) + '</span></div>';
            previewWrap.style.display = 'flex';
            if (defIcon) defIcon.style.display = 'none';
        }
    }

    var medBadge = document.getElementById('sa-med-badge-count');
    if (medBadge) {
        medBadge.textContent = selectedMedia.length;
        medBadge.style.display = selectedMedia.length > 0 ? 'inline-block' : 'none';
    }

    checkComboHint();
}

function filterPlaylistBesideList(q) {
    q = (q || '').toLowerCase().trim();
    document.querySelectorAll('#sa-playlist-items-list .sa-beside-item').forEach(function (it) {
        var text = it.textContent.toLowerCase();
        it.style.display = (!q || text.indexOf(q) !== -1) ? 'flex' : 'none';
    });
}

function filterMediaBesideList(q) {
    q = (q || '').toLowerCase().trim();
    document.querySelectorAll('#sa-media-items-list .sa-beside-item').forEach(function (it) {
        var text = it.textContent.toLowerCase();
        it.style.display = (!q || text.indexOf(q) !== -1) ? 'flex' : 'none';
    });
}

function checkComboHint() {
    var hasPl = selectedPlaylists.length > 0;
    var hasMed = selectedMedia.length > 0;
    var hint = document.getElementById('sa-combo-hint');
    if (hint) {
        hint.style.display = (hasPl && hasMed) ? 'block' : 'none';
    }
}

// --- Repeat Dropdown Menu (Screenshot 4) ---
function toggleRepeatDropdown() {
    var menu = document.getElementById('sa-repeat-menu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
}

function selectRepeat(val) {
    if (val !== 'Never' && val !== 'Daily' && val !== 'Weekly') {
        val = 'Daily';
    }
    document.getElementById('hidden_repeat').value = val.toLowerCase();
    document.getElementById('sa-repeat-text').textContent = val;
    document.getElementById('sa-repeat-menu').style.display = 'none';

    var mode = val.toLowerCase();
    var isNever = mode === 'never';
    var isWeekly = mode === 'weekly';

    var daysGrid = document.getElementById('sa-days-grid');
    if (daysGrid) {
        daysGrid.style.display = isWeekly ? 'flex' : 'none';
    }

    var dayBoxes = document.querySelectorAll('.sa-day-checkbox');
    dayBoxes.forEach(function (cb) {
        cb.disabled = !isWeekly;
    });
    if (isWeekly && !document.querySelector('.sa-day-checkbox:checked')) {
        dayBoxes.forEach(function (cb) {
            cb.checked = true;
        });
    }

    var untilRow = document.getElementById('sa-repeat-until-row');
    if (untilRow) {
        untilRow.style.display = isNever ? 'none' : '';
    }

    var forever = document.getElementById('sa_repeat_forever');
    if (forever) {
        forever.disabled = isNever;
        if (isNever) {
            forever.checked = false;
        }
    }

    syncRepeatUntilField();
}

function syncRepeatUntilField() {
    var forever = document.getElementById('sa_repeat_forever');
    var repeat = (document.getElementById('hidden_repeat') || {}).value || 'daily';
    var hideUntil = repeat === 'never' || !!(forever && forever.checked);
    var untilField = document.getElementById('sa-repeat-until-field');
    var untilLabel = document.getElementById('sa-repeat-until-label');
    var untilInput = document.getElementById('sa_repeat_until');

    if (untilField) untilField.style.display = hideUntil ? 'none' : '';
    if (untilLabel) untilLabel.style.display = hideUntil ? 'none' : '';
    if (untilInput) {
        untilInput.disabled = hideUntil;
        if (hideUntil) untilInput.value = '';
    }

    var calPopup = document.getElementById('sa-calendar-picker-popup');
    if (hideUntil && activeCalendarTarget === 'repeat_until' && calPopup) {
        calPopup.style.display = 'none';
        activeCalendarTarget = null;
    }
}

function toggleRepeatForever(isForever) {
    var forever = document.getElementById('sa_repeat_forever');
    if (forever && !forever.disabled) {
        forever.checked = !!isForever;
    }
    syncRepeatUntilField();
}

function handleRepeatUntilClick() {
    var repForeverCb = document.getElementById('sa_repeat_forever');
    if (repForeverCb && repForeverCb.checked) {
        return; // Disabled when repeat forever is active
    }
    openDatePicker('repeat_until');
}

// --- Interactive Calendar & Time Picker Component (Screenshot 3 Exact Replica) ---
function startOfDay(date) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate());
}

function calendarMinDate() {
    var today = startOfDay(new Date());
    if (activeCalendarTarget === 'first_start') {
        return today;
    }
    var start = parsePickerValue(document.getElementById('sa_first_start').value);
    if (start && !isNaN(start.getTime())) {
        var startDay = startOfDay(start);
        return startDay > today ? startDay : today;
    }
    return today;
}

function formatHour12(hour24) {
    var h = ((hour24 % 24) + 24) % 24;
    var display = h % 12 === 0 ? 12 : h % 12;
    return (display < 10 ? '0' : '') + display;
}

function formatTime12(hour24, minute) {
    var hh = formatHour12(hour24);
    var mm = (minute < 10 ? '0' : '') + minute;
    var period = (((hour24 % 24) + 24) % 24) < 12 ? 'AM' : 'PM';
    return hh + ':' + mm + ':00 ' + period;
}

function parseClockToken(timeStr) {
    var raw = String(timeStr || '').trim().toUpperCase();
    var match = raw.match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)?$/);
    if (!match) return null;
    var hour = parseInt(match[1], 10);
    var minute = parseInt(match[2], 10);
    var period = match[4] || '';
    if (isNaN(hour) || isNaN(minute)) return null;
    if (period === 'AM') {
        hour = hour === 12 ? 0 : hour % 12;
    } else if (period === 'PM') {
        hour = hour === 12 ? 12 : (hour % 12) + 12;
    } else {
        hour = ((hour % 24) + 24) % 24;
    }
    return {
        hour: ((hour % 24) + 24) % 24,
        minute: ((minute % 60) + 60) % 60
    };
}

function readSaTimeInputs() {
    var hourEl = document.getElementById('sa-time-hour');
    var minEl = document.getElementById('sa-time-min');
    if (hourEl && hourEl.value.trim() !== '') {
        var n = parseInt(hourEl.value, 10);
        if (!isNaN(n)) {
            if (n <= 0) n = 12;
            if (n > 12) n = 12;
            var isPm = selectedHour >= 12;
            selectedHour = n === 12 ? (isPm ? 12 : 0) : (isPm ? n + 12 : n);
        }
    }
    if (minEl && minEl.value.trim() !== '') {
        var m = parseInt(minEl.value, 10);
        if (!isNaN(m)) selectedMinute = Math.min(59, Math.max(0, m));
    }
}

function syncSaTimeFields() {
    var hourEl = document.getElementById('sa-time-hour');
    var minEl = document.getElementById('sa-time-min');
    var periodEl = document.getElementById('sa-time-period');
    if (hourEl && document.activeElement !== hourEl) {
        hourEl.value = formatHour12(selectedHour);
    }
    if (minEl && document.activeElement !== minEl) {
        minEl.value = (selectedMinute < 10 ? '0' : '') + selectedMinute;
    }
    if (periodEl) periodEl.textContent = selectedHour < 12 ? 'AM' : 'PM';
}

function renderCalendarGrid() {
    var grid = document.getElementById('sa-cal-days-grid');
    var monthTitle = document.getElementById('sa-cal-month-name');
    if (!grid) return;

    monthTitle.textContent = monthNames[calMonth] + ' ' + calYear;
    grid.innerHTML = '';

    // First day of current month (0 = Sun, 1 = Mon, ..., 6 = Sat)
    var firstDayIndex = new Date(calYear, calMonth, 1).getDay();
    // Days in current month
    var daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

    // If there are leading empty slots, display the month abbreviation spanning those columns (as in Image 3)
    if (firstDayIndex > 0) {
        var leadLabel = document.createElement('div');
        leadLabel.className = 'sa-cal-lead-label';
        leadLabel.style.gridColumn = '1 / span ' + firstDayIndex;
        leadLabel.textContent = monthNames[calMonth];
        grid.appendChild(leadLabel);
    }

    var minDate = calendarMinDate();
    for (var d = 1; d <= daysInMonth; d++) {
        var cell = document.createElement('div');
        cell.className = 'sa-cal-day-cell';
        cell.textContent = d;

        var cellDate = new Date(calYear, calMonth, d);
        var disabled = startOfDay(cellDate) < minDate;
        if (disabled) {
            cell.classList.add('is-disabled');
            cell.title = activeCalendarTarget === 'first_start'
                ? 'Only today and future dates can be selected'
                : 'Must be on or after the first start date';
        }

        if (selectedDay === d && !disabled) {
            cell.classList.add('selected');
        }

        if (!disabled) {
            (function (dayNum) {
                cell.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selectedDay = dayNum;
                    renderCalendarGrid();
                });
            })(d);
        }

        grid.appendChild(cell);
    }
}

function navCalendarMonth(dir) {
    var nextMonth = calMonth + dir;
    var nextYear = calYear;
    if (nextMonth < 0) {
        nextMonth = 11;
        nextYear--;
    } else if (nextMonth > 11) {
        nextMonth = 0;
        nextYear++;
    }
    if (dir < 0) {
        var minDate = calendarMinDate();
        var lastOfMonth = new Date(nextYear, nextMonth + 1, 0);
        if (startOfDay(lastOfMonth) < minDate) return;
    }
    calMonth = nextMonth;
    calYear = nextYear;
    renderCalendarGrid();
}

function spinHour(dir) {
    readSaTimeInputs();
    selectedHour = (selectedHour + dir + 24) % 24;
    syncSaTimeFields();
}

function spinMinute(dir) {
    readSaTimeInputs();
    selectedMinute = (selectedMinute + dir + 60) % 60;
    syncSaTimeFields();
}

function toggleSaPeriod() {
    readSaTimeInputs();
    selectedHour = (selectedHour + 12) % 24;
    syncSaTimeFields();
}

function openDatePicker(targetField) {
    if (targetField === 'first_stop' || targetField === 'repeat_until') {
        var startReady = parsePickerValue(document.getElementById('sa_first_start').value);
        if (!startReady) {
            alert('Choose a first start date first.');
            return;
        }
    }

    activeCalendarTarget = targetField;
    var popup = document.getElementById('sa-calendar-picker-popup');
    var inputEl = document.getElementById('sa_' + targetField);
    if (!popup || !inputEl) return;

    // Parse existing value if available
    var currentVal = inputEl.value;
    if (currentVal && currentVal.indexOf('/') !== -1) {
        try {
            var parts = currentVal.split(',');
            var dateParts = parts[0].trim().split('/');
            if (dateParts.length === 3) {
                calMonth = parseInt(dateParts[0], 10) - 1;
                selectedDay = parseInt(dateParts[1], 10);
                calYear = parseInt(dateParts[2], 10);
            }
            if (parts[1]) {
                var clock = parseClockToken(parts[1]);
                selectedHour = clock ? clock.hour : 5;
                selectedMinute = clock ? clock.minute : 0;
            }
        } catch (e) {}
    } else {
        var now = new Date();
        calYear = now.getFullYear();
        calMonth = now.getMonth();
        selectedDay = now.getDate();
        selectedHour = targetField === 'first_stop' ? (now.getHours() + 1) % 24 : now.getHours();
        selectedMinute = now.getMinutes();
    }

    var minDate = calendarMinDate();
    var selected = new Date(calYear, calMonth, selectedDay);
    if (startOfDay(selected) < minDate) {
        calYear = minDate.getFullYear();
        calMonth = minDate.getMonth();
        selectedDay = minDate.getDate();
    }

    if (targetField === 'first_stop') {
        var startAt = parsePickerValue(document.getElementById('sa_first_start').value);
        var chosen = new Date(calYear, calMonth, selectedDay, selectedHour, selectedMinute, 0);
        if (startAt && chosen.getTime() <= startAt.getTime()) {
            var bumped = new Date(startAt.getTime() + 60 * 60 * 1000);
            calYear = bumped.getFullYear();
            calMonth = bumped.getMonth();
            selectedDay = bumped.getDate();
            selectedHour = bumped.getHours();
            selectedMinute = bumped.getMinutes();
        }
    }

    syncSaTimeFields();

    renderCalendarGrid();

    // Position popup anchored directly below the input field (fixed viewport coordinates)
    var box = inputEl.closest('.sa-datetime-input-box') || inputEl;
    var rect = box.getBoundingClientRect();

    var popupHeight = 400;
    var popupWidth = 320;

    // Anchor directly under input box
    var topPos = rect.bottom + 6;
    // Check bottom boundary of viewport
    if (topPos + popupHeight > window.innerHeight) {
        if (rect.top - popupHeight - 6 >= 10) {
            topPos = rect.top - popupHeight - 6;
        } else {
            topPos = Math.max(10, window.innerHeight - popupHeight - 12);
        }
    }

    var leftPos = rect.left;
    if (leftPos + popupWidth > window.innerWidth) {
        leftPos = Math.max(10, window.innerWidth - popupWidth - 16);
    }

    popup.style.top = topPos + 'px';
    popup.style.left = leftPos + 'px';
    popup.style.display = 'block';
}

function saveCalendarPicker() {
    if (!activeCalendarTarget) return;
    var inputEl = document.getElementById('sa_' + activeCalendarTarget);
    if (!inputEl) return;

    readSaTimeInputs();
    syncSaTimeFields();

    var chosenDay = startOfDay(new Date(calYear, calMonth, selectedDay));
    var chosen = new Date(calYear, calMonth, selectedDay, selectedHour, selectedMinute, 0);
    var minDate = calendarMinDate();

    if (activeCalendarTarget === 'first_start' && chosenDay < startOfDay(new Date())) {
        alert('First start must be today or a future date.');
        return;
    }

    if (activeCalendarTarget === 'first_stop') {
        var start = parsePickerValue(document.getElementById('sa_first_start').value);
        if (!start || chosen.getTime() <= start.getTime()) {
            alert('First stop must be after the first start date and time.');
            return;
        }
    }

    if (activeCalendarTarget === 'repeat_until') {
        if (chosenDay < minDate) {
            alert('Repeat until must be on or after the first start date.');
            return;
        }
    }

    var mm = (calMonth + 1 < 10 ? '0' : '') + (calMonth + 1);
    var dd = (selectedDay < 10 ? '0' : '') + selectedDay;

    // Format: MM/DD/YYYY, hh:mm:ss AM/PM
    if (activeCalendarTarget === 'repeat_until') {
        inputEl.value = mm + '/' + dd + '/' + calYear;
    } else {
        inputEl.value = mm + '/' + dd + '/' + calYear + ', ' + formatTime12(selectedHour, selectedMinute);
    }

    if (activeCalendarTarget === 'first_start') {
        var stopEl = document.getElementById('sa_first_stop');
        var stop = stopEl ? parsePickerValue(stopEl.value) : null;
        if (stopEl && (!stop || stop.getTime() <= chosen.getTime())) {
            stopEl.value = formatDateTime(new Date(chosen.getTime() + 60 * 60 * 1000));
        }
    }

    document.getElementById('sa-calendar-picker-popup').style.display = 'none';
    activeCalendarTarget = null;
}

// Close popups on click outside
document.addEventListener('click', function (e) {
    var calPopup = document.getElementById('sa-calendar-picker-popup');
    var repMenu = document.getElementById('sa-repeat-menu');

    if (calPopup && calPopup.style.display !== 'none' && !calPopup.contains(e.target) && !e.target.closest('.sa-datetime-input-box')) {
        calPopup.style.display = 'none';
    }
    if (repMenu && repMenu.style.display !== 'none' && !e.target.closest('#sa-repeat-dropdown-wrap')) {
        repMenu.style.display = 'none';
    }
});

function formatDateTime(d) {
    var mm = (d.getMonth() + 1 < 10 ? '0' : '') + (d.getMonth() + 1);
    var dd = (d.getDate() < 10 ? '0' : '') + d.getDate();
    var yyyy = d.getFullYear();
    return mm + '/' + dd + '/' + yyyy + ', ' + formatTime12(d.getHours(), d.getMinutes());
}

function resetForm() {
    var form = document.getElementById('sa-publish-form');
    if (form) form.reset();
    clearAllPlaylists();
    clearAllMedia();
    selectRepeat('Daily');
    var repForever = document.getElementById('sa_repeat_forever');
    if (repForever) {
        repForever.checked = true;
        toggleRepeatForever(true);
    }
    var screenRadio = document.querySelector('input[name="scope"][value="screen"]');
    if (screenRadio) screenRadio.checked = true;
    handleScopeChange('screen');

    var timingRadio = document.querySelector('input[name="timing_mode"][value="always"]');
    if (timingRadio) timingRadio.checked = true;
    handleTimingModeChange('always');
}

function parsePickerValue(raw) {
    if (!raw || raw.indexOf('/') === -1) return null;
    var parts = raw.split(',');
    var dateParts = parts[0].trim().split('/');
    if (dateParts.length !== 3) return null;
    var clock = parseClockToken(parts[1] || '00:00:00') || { hour: 0, minute: 0 };
    return new Date(
        parseInt(dateParts[2], 10),
        parseInt(dateParts[0], 10) - 1,
        parseInt(dateParts[1], 10),
        clock.hour,
        clock.minute,
        0
    );
}

document.addEventListener('DOMContentLoaded', function () {
    activateBesidePicker('playlist');
    handleTimingModeChange('always');
    selectRepeat('Daily');
    var repForeverInit = document.getElementById('sa_repeat_forever');
    if (repForeverInit) {
        repForeverInit.checked = true;
        toggleRepeatForever(true);
    }

    var publishForm = document.getElementById('sa-publish-form');
    if (publishForm) {
        publishForm.addEventListener('submit', function (event) {
            var mode = document.querySelector('input[name="timing_mode"]:checked');
            if (!mode || mode.value !== 'scheduled') return;
            var start = parsePickerValue(document.getElementById('sa_first_start').value);
            var stop = parsePickerValue(document.getElementById('sa_first_stop').value);
            if (!start || !stop || isNaN(start.getTime()) || isNaN(stop.getTime())) {
                event.preventDefault();
                alert('Choose a start time and a stop time for this schedule.');
                return;
            }
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            if (startOfDay(start) < today) {
                event.preventDefault();
                alert('First start must be today or a future date.');
                return;
            }
            if (stop.getTime() <= start.getTime()) {
                event.preventDefault();
                alert('Stop time must be after the start time. A stop earlier than the start keeps the media on the screen.');
                return;
            }

            var repeatEl = document.getElementById('hidden_repeat');
            var repeat = repeatEl ? repeatEl.value : 'daily';
            if (repeat === 'weekly' && document.querySelectorAll('.sa-day-checkbox:checked').length === 0) {
                event.preventDefault();
                alert('Select at least one day for a weekly repeat.');
                return;
            }
            if (repeat === 'daily' || repeat === 'weekly') {
                var foreverBox = document.getElementById('sa_repeat_forever');
                if (!foreverBox || !foreverBox.checked) {
                    var untilRaw = (document.getElementById('sa_repeat_until') || {}).value || '';
                    var until = parsePickerValue(untilRaw);
                    if (!until || isNaN(until.getTime())) {
                        event.preventDefault();
                        alert('Choose a Repeat Until date, or check Repeat forever.');
                        return;
                    }
                    if (startOfDay(until) < startOfDay(start)) {
                        event.preventDefault();
                        alert('Repeat until must be on or after the first start date.');
                    }
                }
            }
        });
    }

    var zSel = document.getElementById('sa_zone_id');
    var bSel = document.getElementById('sa_branch_id');
    if (zSel) zSel.addEventListener('change', updateScopeNotice);
    if (bSel) bSel.addEventListener('change', updateScopeNotice);

    ['sa-time-hour', 'sa-time-min'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 2);
        });
        el.addEventListener('blur', function () {
            readSaTimeInputs();
            syncSaTimeFields();
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.blur();
            }
        });
    });
});
</script>
@endsection
