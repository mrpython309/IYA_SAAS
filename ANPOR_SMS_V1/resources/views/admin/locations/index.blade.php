@extends('layouts.admin')

@section('title', 'Locations')

@section('content')
<div class="zt-master-container">
    {{-- Card Wrapper --}}
    <div class="zt-card-pane">
        {{-- Top Action Bar --}}
        <div class="zt-top-action-bar">
            <div class="zt-action-bar-left">
                <form class="zt-search-box" method="GET" id="location-search-form" action="{{ route('locations.index') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search By Text" autocomplete="off">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;" onclick="document.getElementById('location-search-form').submit()"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    @if(request('branch_id'))
                        <input type="hidden" name="branch_id" value="{{ request('branch_id') }}">
                    @endif
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                </form>

                <button class="zt-btn-filter-clean" type="button" id="toggle-location-filter-btn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    FILTER
                </button>
            </div>

            <div class="zt-action-buttons">
                @if (auth()->user()->hasPermission('locations.manage'))
                    <a class="zt-btn-add-primary" href="{{ route('locations.create') }}">
                        + ADD LOCATION
                    </a>
                @endif
                <div class="zt-dots-menu-wrapper" style="position: relative; display: inline-block;">
                    <button class="zt-dots-menu-btn" id="locations-dots-btn" type="button" title="More Options">⋮</button>
                    <div class="zt-dots-dropdown-menu" id="locations-dots-menu" style="display: none;">
                        <button type="button" class="zt-dots-dropdown-item" id="export-locations-btn">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7 10 12 15 17 10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            <span>EXPORT</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Expandable Filter Drawer --}}
        <div id="location-filter-drawer" class="zt-filter-drawer" style="display: {{ (request('branch_id') || request('status')) ? 'block' : 'none' }};">
            <form method="GET" action="{{ route('locations.index') }}" class="zt-filters-form">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <div class="zt-filter-field">
                    <label>Branch</label>
                    <select name="branch_id">
                        <option value="">All Branches</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->branch_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="zt-filter-field">
                    <label>Status</label>
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="zt-filter-actions">
                    <button class="zt-btn-filter-apply" type="submit">Filter</button>
                    <a href="{{ route('locations.index') }}" class="zt-btn-filter-reset">Reset</a>
                </div>
            </form>
        </div>

        {{-- Master Table Pane --}}
        <div class="zt-table-wrap">
            <table class="zt-master-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Location Code</th>
                        <th>Location Name</th>
                        <th>Branch</th>
                        <th style="width: 120px;">Displays</th>
                        <th style="width: 110px;">Status</th>
                        <th style="width: 150px;">Last Updated</th>
                        <th style="text-align: right; width: 260px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($locations as $location)
                        <tr class="zt-location-tr" data-code="{{ $location->location_code }}" data-name="{{ $location->location_name }}" data-branch="{{ $location->branch?->branch_name }}" data-screens="{{ $location->screens_count }}" data-status="{{ $location->status }}">
                            <td class="zt-code-cell">
                                <span class="zt-mono-code">{{ $location->location_code }}</span>
                            </td>
                            <td>
                                <a href="{{ route('locations.show', $location) }}" class="zt-name-link">
                                    {{ $location->location_name }}
                                </a>
                                @if($location->description)
                                    <div class="zt-sub-text">{{ $location->description }}</div>
                                @endif
                            </td>
                            <td>
                                @if ($location->branch)
                                    <a href="{{ route('branches.show', $location->branch) }}" class="zt-branch-link">
                                        {{ $location->branch->branch_name }}
                                    </a>
                                @else
                                    <span class="zt-muted-dash">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="zt-badge-count">
                                    {{ $location->screens_count }}&nbsp;{{ \Illuminate\Support\Str::plural('Display', $location->screens_count) }}
                                </span>
                            </td>
                            <td>
                                @if($location->status === 'active')
                                    <span class="zt-badge-status active">
                                        <span class="zt-dot-green"></span> Active
                                    </span>
                                @else
                                    <span class="zt-badge-status inactive">
                                        <span class="zt-dot-gray"></span> Inactive
                                    </span>
                                @endif
                            </td>
                            <td style="white-space: nowrap;">
                                <span style="color: #475569; font-size: 13.5px; font-weight: 500;">
                                    {{ $location->updated_at ? $location->updated_at->diffForHumans(null, true, false).' ago' : '—' }}
                                </span>
                            </td>
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="zt-row-action-btns">
                                    @if (auth()->user()->hasPermission('locations.manage'))
                                        <a class="zt-btn-row-action zt-btn-edit" href="{{ route('locations.edit', $location) }}">Edit</a>
                                        <form method="POST" action="{{ route('locations.duplicate', $location) }}" style="display: inline; margin: 0;">
                                            @csrf
                                            <button class="zt-btn-row-action zt-btn-clone" type="submit" title="Clone Location">Clone</button>
                                        </form>
                                    @endif
                                    <a class="zt-btn-row-action" href="{{ route('locations.show', $location) }}">View</a>
                                    @if (auth()->user()->hasPermission('locations.manage'))
                                        <form method="POST" action="{{ route('locations.toggle', $location) }}" style="display: inline;">
                                            @csrf
                                            <button class="zt-btn-row-action" type="submit">
                                                {{ $location->isActive() ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('locations.destroy', $location) }}" style="display: inline;" onsubmit="return confirm('Delete location {{ $location->location_name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="zt-btn-row-action zt-danger" type="submit">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="zt-empty-row">
                                <div class="zt-empty-state">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                    <p>No locations found.</p>
                                    @if (auth()->user()->hasPermission('locations.manage'))
                                        <a class="zt-btn-add-primary" href="{{ route('locations.create') }}" style="margin-top: 8px;">+ Add Location</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if ($locations->hasPages())
            <div class="zt-pagination-wrap">
                {{ $locations->links() }}
            </div>
        @endif
    </div>
</div>

<style>
/* Modern Application-wide Container & Card Pane */
.zt-master-container {
    padding: 0;
}
.zt-card-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}

/* Action Bar */
.zt-top-action-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 18px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 12px;
}
.zt-action-bar-left {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.zt-search-box {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 5px 10px;
    width: 250px;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.zt-search-box:focus-within {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.15);
}
.zt-search-box input {
    border: none !important;
    outline: none !important;
    padding: 0 !important;
    font-size: 14.5px !important;
    color: #1e293b !important;
    width: 100% !important;
    background: transparent !important;
}
.zt-btn-filter-clean {
    display: flex;
    align-items: center;
    gap: 6px;
    background: transparent;
    border: none;
    font-size: 13.5px;
    font-weight: 550;
    color: #059669;
    cursor: pointer;
    padding: 6px 12px;
    border-radius: 6px;
    transition: background 0.12s;
}
.zt-btn-filter-clean:hover {
    background: #ecfdf5;
}
.zt-action-buttons {
    display: flex;
    align-items: center;
    gap: 10px;
}
.zt-btn-add-primary {
    display: inline-flex;
    align-items: center;
    background: #059669;
    color: #ffffff !important;
    font-size: 14.5px;
    font-weight: 550;
    padding: 9px 20px;
    border-radius: 6px;
    text-decoration: none;
    letter-spacing: 0.03em;
    border: none;
    cursor: pointer;
    box-shadow: 0 1px 3px rgba(5, 150, 105, 0.25);
    transition: background 0.15s;
}
.zt-btn-add-primary:hover {
    background: #047857;
}
.zt-dots-menu-btn {
    background: transparent;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    font-size: 16px;
    line-height: 1;
    color: #64748b;
    padding: 6px 10px;
    cursor: pointer;
    transition: all 0.12s;
}
.zt-dots-menu-btn:hover {
    background: #f8fafc;
    color: #475569;
}
.zt-dots-dropdown-menu {
    position: absolute;
    right: 0;
    top: calc(100% + 4px);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12), 0 2px 6px rgba(0,0,0,0.06);
    min-width: 140px;
    z-index: 100;
    padding: 6px 0;
}
.zt-dots-dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 16px;
    width: 100%;
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 500;
    color: #334155;
    cursor: pointer;
    text-align: left;
    transition: background 0.12s, color 0.12s;
}
.zt-dots-dropdown-item:hover {
    background: #f1f5f9;
    color: #059669;
}

/* Filter Drawer */
.zt-filter-drawer {
    padding: 14px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    animation: ztFadeDown .15s ease-out;
}
.zt-filters-form {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    align-items: flex-end;
}
.zt-filter-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.zt-filter-field label {
    font-size: 12px;
    font-weight: 550;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin: 0;
}
.zt-filter-field select {
    font-size: 14px;
    padding: 7px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
    min-width: 160px;
}
.zt-filter-actions {
    display: flex;
    gap: 8px;
}
.zt-btn-filter-apply {
    background: #059669;
    color: #ffffff;
    font-size: 13.5px;
    font-weight: 700;
    padding: 7px 16px;
    border-radius: 6px;
    border: none;
    cursor: pointer;
}
.zt-btn-filter-reset {
    background: #ffffff;
    color: #475569;
    font-size: 13.5px;
    font-weight: 650;
    padding: 7px 14px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    text-decoration: none;
}

/* Master Table */
.zt-table-wrap {
    overflow-x: auto;
}
.zt-master-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}
.zt-master-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 16px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 14px 18px;
    border-bottom: 2px solid #cbd5e1;
}
.zt-master-table td {
    padding: 16px 18px;
    border-bottom: 1.5px solid #e2e8f0;
    font-size: 17.5px;
    color: #1e293b;
    font-weight: 400;
    vertical-align: middle;
}
.zt-master-table tr:hover td {
    background: #f8fafc;
}
.zt-mono-code {
    font-family: monospace;
    font-size: 16px;
    font-weight: 550;
    color: #047857;
}
.zt-name-link {
    font-size: 18px;
    font-weight: 550;
    color: #0f172a;
    text-decoration: none;
    transition: color 0.12s;
}
.zt-name-link:hover {
    color: #059669;
}
.zt-sub-text {
    font-size: 14.5px;
    color: #334155;
    font-weight: 500;
    margin-top: 3px;
}
.zt-branch-link {
    color: #047857;
    font-weight: 550;
    font-size: 15px;
    text-decoration: none;
}
.zt-branch-link:hover {
    color: #059669;
    text-decoration: underline;
}
.zt-muted-dash {
    color: #64748b;
}

/* Badges */
.zt-badge-count {
    display: inline-block;
    padding: 4px 12px;
    font-size: 14px;
    font-weight: 500;
    background: #ecfdf5;
    color: #047857;
    border: 1.5px solid #a7f3d0;
    border-radius: 12px;
}
.zt-badge-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    font-size: 14px;
    font-weight: 500;
    border-radius: 20px;
}
.zt-badge-status.active {
    background: #dcfce7;
    color: #14532d;
    border: none;
}
.zt-badge-status.inactive {
    background: #f1f5f9;
    color: #334155;
    border: 1.5px solid #cbd5e1;
}
.zt-dot-green {
    width: 7px;
    height: 7px;
    background: #16a34a;
    border-radius: 50%;
}
.zt-dot-gray {
    width: 7px;
    height: 7px;
    background: #64748b;
    border-radius: 50%;
}

/* Row Action Buttons */
.zt-row-action-btns {
    display: flex;
    gap: 6px;
    justify-content: flex-end;
    align-items: center;
}
.zt-btn-row-action {
    display: inline-flex;
    align-items: center;
    padding: 6px 14px;
    font-size: 14px;
    font-weight: 500;
    color: #0f172a;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.12s;
}
.zt-btn-row-action:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    color: #0f172a;
}
.zt-btn-row-action.zt-btn-edit {
    color: #047857;
    background: transparent;
    border: none;
    font-weight: 550;
}
.zt-btn-row-action.zt-btn-edit:hover {
    background: #d1fae5;
    border-color: #6ee7b7;
    color: #065f46;
}
.zt-btn-row-action.zt-btn-clone {
    color: #059669;
    background: transparent;
    border: none;
    font-weight: 550;
}
.zt-btn-row-action.zt-btn-clone:hover {
    background: #dcfce7;
    border-color: #4ade80;
    color: #166534;
}
.zt-btn-row-action.zt-danger {
    color: #b91c1c;
    border-color: #fca5a5;
    background: #fef2f2;
}
.zt-btn-row-action.zt-danger:hover {
    background: #fee2e2;
    border-color: #f87171;
    color: #991b1b;
}
}

/* Empty State */
.zt-empty-row {
    text-align: center;
    padding: 48px 18px !important;
}
.zt-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: #64748b;
}

/* Pagination */
.zt-pagination-wrap {
    padding: 14px 18px;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Toggle Filter Drawer
    var filterBtn = document.getElementById('toggle-location-filter-btn');
    var filterDrawer = document.getElementById('location-filter-drawer');
    if (filterBtn && filterDrawer) {
        filterBtn.addEventListener('click', function () {
            filterDrawer.style.display = filterDrawer.style.display === 'none' ? 'block' : 'none';
        });
    }

    // 2. Three-Dots Menu
    var dotsBtn = document.getElementById('locations-dots-btn');
    var dotsMenu = document.getElementById('locations-dots-menu');
    var exportBtn = document.getElementById('export-locations-btn');

    if (dotsBtn && dotsMenu) {
        dotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = dotsMenu.style.display !== 'none';
            dotsMenu.style.display = isOpen ? 'none' : 'block';
        });

        document.addEventListener('click', function (e) {
            if (!dotsMenu.contains(e.target) && e.target !== dotsBtn) {
                dotsMenu.style.display = 'none';
            }
        });
    }

    // 3. Export to CSV
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            if (dotsMenu) dotsMenu.style.display = 'none';
            var rows = document.querySelectorAll('.zt-location-tr');
            var headers = ['Location Code', 'Location Name', 'Branch', 'Displays', 'Status'];
            var csv = [headers.join(',')];

            rows.forEach(function (r) {
                var code = '"' + (r.getAttribute('data-code') || '').replace(/"/g, '""') + '"';
                var name = '"' + (r.getAttribute('data-name') || '').replace(/"/g, '""') + '"';
                var branch = '"' + (r.getAttribute('data-branch') || '').replace(/"/g, '""') + '"';
                var screens = '"' + (r.getAttribute('data-screens') || '0').replace(/"/g, '""') + '"';
                var status = '"' + (r.getAttribute('data-status') || '').replace(/"/g, '""') + '"';
                csv.push([code, name, branch, screens, status].join(','));
            });

            var blob = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = 'locations_export.csv';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        });
    }
});
</script>
@endsection
