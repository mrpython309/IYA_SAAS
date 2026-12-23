@extends('layouts.admin')

@section('title', $zone->exists ? 'Edit Zone' : 'Add Zone')

@section('content')
<div class="zone-form-page">
    <form method="POST" action="{{ $zone->exists ? route('zones.update', $zone) : route('zones.store') }}" id="zone-form">
        @csrf
        @if ($zone->exists) @method('PUT') @endif

        {{-- Split into TWO distinct sections side-by-side, matching Display Module aesthetic --}}
        <div class="zone-split-layout">

            {{-- SECTION 1: Left Card - Zone Information & Details --}}
            <section class="zone-pane zone-details-pane">
                <div class="zone-pane-header">
                    <div class="zone-pane-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 2 7 12 12 22 7 12 2"/>
                            <polyline points="2 17 12 22 22 17"/>
                            <polyline points="2 12 12 17 22 12"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="zone-pane-title">Zone Details</h2>
                        <p class="zone-pane-desc">Core parameters and operational status for this zone</p>
                    </div>
                </div>

                <div class="zone-pane-body">
                    <div class="field">
                        <label for="zone_code" class="zone-field-label">
                            Zone Code <span class="zone-req">*</span>
                        </label>
                        <input id="zone_code" name="zone_code" value="{{ old('zone_code', $zone->zone_code) }}"
                               placeholder="e.g. ZN-CBE-URBAN, ZN-HWY" required class="zone-input mono">
                        <div class="zone-help-text">Unique code identifier for regional grouping.</div>
                        @error('zone_code')
                            <div class="zone-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="zone_name" class="zone-field-label">
                            Zone Name <span class="zone-req">*</span>
                        </label>
                        <input id="zone_name" name="zone_name" value="{{ old('zone_name', $zone->zone_name) }}"
                               placeholder="e.g. Coimbatore Urban Zone" required class="zone-input">
                        <div class="zone-help-text">Descriptive name representing this zone region.</div>
                        @error('zone_name')
                            <div class="zone-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="status" class="zone-field-label">Zone Status</label>
                        <select id="status" name="status" class="zone-select">
                            <option value="active" @selected(old('status', $zone->status ?? 'active') === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $zone->status) === 'inactive')>Inactive</option>
                        </select>
                        <div class="zone-help-text">Inactive zones temporarily suspend targeted campaigns.</div>
                        @error('status')
                            <div class="zone-error-text">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="description" class="zone-field-label">Zone Description / Notes</label>
                        <textarea id="description" name="description" rows="4" class="zone-textarea"
                                  placeholder="Optional details regarding regional coverage, highway corridor, urban city limits...">{{ old('description', $zone->description) }}</textarea>
                        <div class="zone-help-text">Any operational notes or boundary details for administrators.</div>
                        @error('description')
                            <div class="zone-error-text">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="zone-pane-actions">
                    <a class="btn secondary zone-btn-cancel" href="{{ route('zones.index') }}">Cancel</a>
                    <button class="btn zone-btn-submit" type="submit">
                        {{ $zone->exists ? 'Update Zone' : 'Create Zone' }}
                    </button>
                </div>
            </section>

            {{-- SECTION 2: Right Card - Assign Branches to this Zone (Displayed beside Section 1) --}}
            <section class="zone-pane zone-branches-pane">
                <div class="zone-pane-header">
                    <div class="zone-pane-icon" style="background: #ecfdf5;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18"/>
                            <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                            <path d="M9 9h1"/>
                            <path d="M9 13h1"/>
                            <path d="M9 17h1"/>
                            <path d="M14 9h1"/>
                            <path d="M14 13h1"/>
                            <path d="M14 17h1"/>
                        </svg>
                    </div>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
                            <h2 class="zone-pane-title">Assign Branches to this Zone</h2>
                            <span id="zone-branch-counter" class="zone-counter-badge">
                                0 Selected
                            </span>
                        </div>
                        <p class="zone-pane-desc">Select the branches that belong to this zone</p>
                    </div>
                </div>

                {{-- Action & Quick Search Toolbar --}}
                <div class="zone-branch-toolbar">
                    <div class="zone-branch-search-box">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        <input type="search" id="branch-search-input" placeholder="Search branches by name or code..." autocomplete="off">
                    </div>
                    <div class="zone-branch-quick-btns">
                        <button type="button" class="zone-quick-btn" id="btn-select-all-branches">Select All</button>
                        <button type="button" class="zone-quick-btn secondary" id="btn-clear-branches">Clear</button>
                    </div>
                </div>

                {{-- Scrollable Branch Cards List --}}
                <div class="zone-branch-list-wrap">
                    @forelse ($branches as $branch)
                        @php
                            $isChecked = in_array($branch->id, (array) old('branch_ids', $selectedBranches ?? []));
                            $currentZoneName = $branch->zone && $branch->zone->id !== $zone->id ? $branch->zone->zone_name : null;
                            $isAlreadyInThisZone = $zone->exists && $branch->zone && $branch->zone->id === $zone->id;
                        @endphp
                        <label class="zone-branch-item {{ $isChecked ? 'is-selected' : '' }}" data-branch-item data-name="{{ strtolower($branch->branch_name) }}" data-code="{{ strtolower($branch->branch_code) }}">
                            <div class="zone-branch-cb-col">
                                <input type="checkbox" name="branch_ids[]" value="{{ $branch->id }}"
                                       class="zone-branch-cb" @checked($isChecked)>
                            </div>
                            <div class="zone-branch-info-col">
                                <div class="zone-branch-title-row">
                                    <span class="zone-branch-name">{{ $branch->branch_name }}</span>
                                    <span class="zone-branch-code-badge">{{ $branch->branch_code }}</span>
                                </div>
                                <div class="zone-branch-status-row">
                                    @if ($isAlreadyInThisZone)
                                        <span class="zone-branch-status-tag tag-current">
                                            ✓ In this zone
                                        </span>
                                    @elseif ($currentZoneName)
                                        <span class="zone-branch-status-tag tag-warning">
                                            ⚠️ Current: {{ $currentZoneName }}
                                        </span>
                                    @else
                                        <span class="zone-branch-status-tag tag-unassigned">
                                            Unassigned
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </label>
                    @empty
                        <div class="zone-branch-empty">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5">
                                <path d="M3 21h18"/>
                                <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/>
                            </svg>
                            <p style="margin: 8px 0 2px; font-weight: 600; color: #1e293b;">No branches found</p>
                            <p style="font-size: 12px; color: #64748b; margin: 0;">Create branches first in the Branches master.</p>
                        </div>
                    @endforelse

                    <div id="zone-branch-no-results" class="zone-branch-empty" style="display: none;">
                        <p style="margin: 0; font-weight: 600; color: #1e293b;">No matching branches</p>
                        <p style="font-size: 12px; color: #64748b; margin: 4px 0 0;">Try adjusting your search query.</p>
                    </div>
                </div>

                <div class="zone-branch-footer-note">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <line x1="12" y1="16" x2="12" y2="12"/>
                        <line x1="12" y1="8" x2="12.01" y2="8"/>
                    </svg>
                    <span>Selecting a branch moves it into this zone. Unchecked branches remain or become unassigned.</span>
                </div>
            </section>

        </div>
    </form>
</div>

<style>
/* Page Layout matching Display Module aesthetic */
.zone-form-page {
    max-width: 1320px;
    margin: 0 auto;
}

/* Two-section Split Layout side-by-side */
.zone-split-layout {
    display: flex;
    gap: 22px;
    align-items: stretch;
}

@media (max-width: 960px) {
    .zone-split-layout {
        flex-direction: column;
    }
}

/* Standalone Pane Cards */
.zone-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.zone-details-pane {
    flex: 1;
    min-width: 340px;
    max-width: 520px;
}

.zone-branches-pane {
    flex: 1.25;
    min-width: 360px;
}

@media (max-width: 960px) {
    .zone-details-pane,
    .zone-branches-pane {
        max-width: 100%;
    }
}

/* Pane Header */
.zone-pane-header {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 18px 22px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
}

.zone-pane-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #f0f9ff;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.zone-pane-title {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
}

.zone-pane-desc {
    margin: 2px 0 0;
    font-size: 12.5px;
    color: #64748b;
}

/* Counter Badge */
.zone-counter-badge {
    display: inline-block;
    padding: 3px 10px;
    font-size: 11.5px;
    font-weight: 700;
    color: #047857;
    background: #ecfdf5;
    border-radius: 999px;
    white-space: nowrap;
}

/* Pane Body */
.zone-pane-body {
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
}

.zone-field-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    margin-bottom: 6px;
}

.zone-req {
    color: #ef4444;
    font-weight: 700;
}

.zone-input,
.zone-select,
.zone-textarea {
    width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 13.5px;
    color: #0f172a;
    background: #ffffff;
    transition: border-color .15s, box-shadow .15s;
    box-sizing: border-box;
}

.zone-input:focus,
.zone-select:focus,
.zone-textarea:focus {
    outline: none;
    border-color: #059669;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
}

.zone-help-text {
    font-size: 11.5px;
    color: #94a3b8;
    margin-top: 4px;
}

.zone-error-text {
    font-size: 12px;
    color: #ef4444;
    font-weight: 600;
    margin-top: 4px;
}

/* Pane Actions (Bottom of left card) */
.zone-pane-actions {
    padding: 16px 22px;
    border-top: 1px solid #f1f5f9;
    background: #f8fafc;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    align-items: center;
}

.zone-btn-cancel {
    text-decoration: none;
    font-weight: 600;
    padding: 8px 18px;
    font-size: 13px;
}

.zone-btn-submit {
    background: #059669 !important;
    color: #ffffff !important;
    font-weight: 600;
    padding: 8px 22px;
    font-size: 13.5px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(2, 132, 199, 0.3);
    transition: background .15s;
}

.zone-btn-submit:hover {
    background: #047857 !important;
}

/* Right Section - Branch Toolbar */
.zone-branch-toolbar {
    padding: 12px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}

.zone-branch-search-box {
    position: relative;
    flex: 1;
    min-width: 200px;
    display: flex;
    align-items: center;
}

.zone-branch-search-box svg {
    position: absolute;
    left: 10px;
    pointer-events: none;
}

.zone-branch-search-box input {
    width: 100%;
    padding: 7px 12px 7px 32px;
    font-size: 12.5px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    background: #ffffff;
    box-sizing: border-box;
}

.zone-branch-search-box input:focus {
    outline: none;
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.12);
}

.zone-branch-quick-btns {
    display: flex;
    gap: 6px;
}

.zone-quick-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    padding: 6px 12px;
    border-radius: 6px;
    cursor: pointer;
    transition: all .15s;
}

.zone-quick-btn:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}

.zone-quick-btn.secondary {
    color: #64748b;
}

/* Branch List & Items */
.zone-branch-list-wrap {
    padding: 14px 18px;
    flex: 1;
    min-height: 280px;
    max-height: 440px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 9px;
    background: #ffffff;
}

.zone-branch-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 14px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    background: #ffffff;
    cursor: pointer;
    transition: all .15s ease;
    user-select: none;
}

.zone-branch-item:hover {
    border-color: #93c5fd;
    background: #f8fafc;
}

.zone-branch-item.is-selected {
    background: #f0f9ff;
    border-color: #059669;
    box-shadow: 0 0 0 1px #059669;
}

.zone-branch-cb-col {
    display: flex;
    align-items: center;
}

.zone-branch-cb {
    width: 18px;
    height: 18px;
    accent-color: #059669;
    cursor: pointer;
    margin: 0;
}

.zone-branch-info-col {
    flex: 1;
    min-width: 0;
}

.zone-branch-title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 2px;
}

.zone-branch-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #0f172a;
}

.zone-branch-code-badge {
    display: inline-block;
    padding: 1px 6px;
    font-size: 11px;
    font-weight: 700;
    font-family: monospace;
    background: #f1f5f9;
    color: #475569;
    border-radius: 4px;
    border: 1px solid #e2e8f0;
}

.zone-branch-status-row {
    display: flex;
    align-items: center;
    gap: 6px;
}

.zone-branch-status-tag {
    font-size: 11px;
    padding: 1px 7px;
    border-radius: 4px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
}

.zone-branch-status-tag.tag-current {
    background: #dcfce7;
    color: #15803d;
}

.zone-branch-status-tag.tag-warning {
    background: #fef3c7;
    color: #b45309;
}

.zone-branch-status-tag.tag-unassigned {
    background: #f1f5f9;
    color: #64748b;
}

/* Empty States */
.zone-branch-empty {
    padding: 36px 20px;
    text-align: center;
    color: #64748b;
}

/* Footer Note */
.zone-branch-footer-note {
    padding: 10px 18px;
    background: #f8fafc;
    border-top: 1px solid #f1f5f9;
    font-size: 11.5px;
    color: #64748b;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('branch-search-input');
    const branchItems = Array.from(document.querySelectorAll('[data-branch-item]'));
    const counterBadge = document.getElementById('zone-branch-counter');
    const noResultsEl = document.getElementById('zone-branch-no-results');
    const selectAllBtn = document.getElementById('btn-select-all-branches');
    const clearBtn = document.getElementById('btn-clear-branches');

    function updateCounter() {
        const checkedCount = branchItems.filter(item => {
            const cb = item.querySelector('.zone-branch-cb');
            return cb && cb.checked;
        }).length;
        const total = branchItems.length;
        if (counterBadge) {
            counterBadge.textContent = checkedCount + ' of ' + total + ' Selected';
        }
    }

    // Toggle card selection state on checkbox change
    branchItems.forEach(item => {
        const cb = item.querySelector('.zone-branch-cb');
        if (cb) {
            cb.addEventListener('change', function () {
                if (cb.checked) {
                    item.classList.add('is-selected');
                } else {
                    item.classList.remove('is-selected');
                }
                updateCounter();
            });
        }

        // Allow clicking anywhere on the card to toggle checkbox
        item.addEventListener('click', function (e) {
            if (e.target.tagName.toLowerCase() === 'input') {
                return; // Natural checkbox event
            }
            if (cb) {
                cb.checked = !cb.checked;
                cb.dispatchEvent(new Event('change'));
            }
        });
    });

    // Real-time Search Filter
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.trim().toLowerCase();
            let visibleCount = 0;

            branchItems.forEach(item => {
                const name = item.dataset.name || '';
                const code = item.dataset.code || '';
                const match = !query || name.includes(query) || code.includes(query);
                item.style.display = match ? 'flex' : 'none';
                if (match) visibleCount++;
            });

            if (noResultsEl) {
                noResultsEl.style.display = (visibleCount === 0 && branchItems.length > 0) ? 'block' : 'none';
            }
        });
    }

    // Select All (visible)
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function () {
            branchItems.forEach(item => {
                if (item.style.display !== 'none') {
                    const cb = item.querySelector('.zone-branch-cb');
                    if (cb && !cb.checked) {
                        cb.checked = true;
                        item.classList.add('is-selected');
                    }
                }
            });
            updateCounter();
        });
    }

    // Clear (visible or all)
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            branchItems.forEach(item => {
                const cb = item.querySelector('.zone-branch-cb');
                if (cb && cb.checked) {
                    cb.checked = false;
                    item.classList.remove('is-selected');
                }
            });
            updateCounter();
        });
    }

    // Initial counter update
    updateCounter();
});
</script>
@endsection
