@extends('layouts.admin')

@section('title', $branch->branch_name)

@section('content')
<div class="zt-master-container">
    {{-- Card Pane --}}
    <div class="zt-card-pane" style="margin-bottom: 20px;">
        {{-- Detail Header --}}
        <div class="zt-detail-header">
            <div class="zt-detail-header-left">
                <div class="zt-form-breadcrumb">
                    <a href="{{ route('branches.index') }}">Branches</a>
                    <span>/</span>
                    <span>{{ $branch->branch_code }}</span>
                </div>
                <div class="zt-title-badge-row">
                    <h2 class="zt-detail-title">{{ $branch->branch_name }}</h2>
                    <span class="zt-mono-code-badge">{{ $branch->branch_code }}</span>
                    @if($branch->status === 'active')
                        <span class="zt-badge-status active">
                            <span class="zt-dot-green"></span> Active
                        </span>
                    @else
                        <span class="zt-badge-status inactive">
                            <span class="zt-dot-gray"></span> Inactive
                        </span>
                    @endif
                </div>
            </div>

            <div class="zt-detail-actions">
                <a href="{{ route('branches.index') }}" class="zt-btn-row-action">
                    ← Back
                </a>
                @if (auth()->user()->hasPermission('branches.manage'))
                    <a href="{{ route('branches.edit', $branch) }}" class="zt-btn-add-primary" style="padding: 6px 14px; font-size: 12px;">
                        Edit Branch
                    </a>
                    <form method="POST" action="{{ route('branches.toggle', $branch) }}" style="display: inline;">
                        @csrf
                        <button class="zt-btn-row-action" type="submit">
                            {{ $branch->isActive() ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('branches.destroy', $branch) }}" style="display: inline;" onsubmit="return confirm('Delete this branch? Associated locations will be unlinked.');">
                        @csrf
                        @method('DELETE')
                        <button class="zt-btn-row-action zt-danger" type="submit">Delete</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- 3 KPI Summary Cards --}}
        <div class="zt-kpi-grid">
            <div class="zt-kpi-card">
                <span class="zt-kpi-label">Zone</span>
                <strong class="zt-kpi-value" style="color: #059669;">{{ $branch->zone ? $branch->zone->zone_name : 'Unassigned' }}</strong>
            </div>
            <div class="zt-kpi-card">
                <span class="zt-kpi-label">Total Locations</span>
                <strong class="zt-kpi-value">{{ $branch->locations->count() }}</strong>
            </div>
            <div class="zt-kpi-card">
                <span class="zt-kpi-label">Total Displays</span>
                <strong class="zt-kpi-value" style="color: #15803d;">{{ $branch->screens_count ?? $branch->locations->sum('screens_count') }}</strong>
            </div>
        </div>

        {{-- Details DL Grid --}}
        <div class="zt-info-grid">
            <div class="zt-info-item">
                <span class="zt-info-label">City</span>
                <span class="zt-info-val">{{ $branch->city ?: '—' }}</span>
            </div>
            <div class="zt-info-item">
                <span class="zt-info-label">State</span>
                <span class="zt-info-val">{{ $branch->state ?: '—' }}</span>
            </div>
            <div class="zt-info-item">
                <span class="zt-info-label">Contact Number</span>
                <span class="zt-info-val">{{ $branch->contact_number ?: '—' }}</span>
            </div>
            <div class="zt-info-item zt-info-full">
                <span class="zt-info-label">Address</span>
                <span class="zt-info-val">{{ $branch->address ?: '—' }}</span>
            </div>
        </div>
    </div>

    {{-- Linked Locations Card Pane --}}
    <div class="zt-card-pane">
        <div class="zt-section-bar">
            <h3 class="zt-section-title">Locations in this Branch ({{ $branch->locations->count() }})</h3>
            @if (auth()->user()->hasPermission('locations.manage'))
                <a href="{{ route('locations.create', ['branch_id' => $branch->id]) }}" class="zt-btn-add-primary" style="padding: 5px 12px; font-size: 12px;">
                    + Add Location
                </a>
            @endif
        </div>

        <div class="zt-table-wrap">
            <table class="zt-master-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Location Code</th>
                        <th>Location Name</th>
                        <th style="width: 120px;">Displays</th>
                        <th style="width: 110px;">Status</th>
                        <th style="text-align: right; width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branch->locations as $location)
                        <tr>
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
                                <span class="zt-badge-count">
                                    {{ $location->screens_count }} Displays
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
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="zt-row-action-btns">
                                    <a class="zt-btn-row-action" href="{{ route('locations.show', $location) }}">View</a>
                                    @if (auth()->user()->hasPermission('locations.manage'))
                                        <a class="zt-btn-row-action" href="{{ route('locations.edit', $location) }}">Edit</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="zt-empty-row">
                                <div class="zt-empty-state">
                                    <p>No locations assigned to this branch yet.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.zt-card-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}
.zt-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    border-bottom: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 14px;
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
.zt-title-badge-row {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.zt-detail-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.zt-mono-code-badge {
    font-family: monospace;
    font-size: 13px;
    font-weight: 700;
    color: #047857;
    background: #ecfdf5;
    padding: 3px 8px;
    border-radius: 6px;
    border: 1px solid #bae6fd;
}
.zt-detail-actions {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

/* KPI Summary Cards */
.zt-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    padding: 20px 24px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.zt-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 12px 16px;
}
.zt-kpi-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 4px;
}
.zt-kpi-value {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
}

/* Info Grid */
.zt-info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px 24px;
    padding: 20px 24px;
}
.zt-info-full {
    grid-column: span 3;
}
.zt-info-item {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.zt-info-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.zt-info-val {
    font-size: 14px;
    color: #1e293b;
    font-weight: 500;
}

/* Section Bar */
.zt-section-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
}
.zt-section-title {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

/* Master Table Styles */
.zt-table-wrap { overflow-x: auto; }
.zt-master-table { width: 100%; border-collapse: collapse; text-align: left; }
.zt-master-table th {
    background: #f8fafc; color: #64748b; font-size: 11.5px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.05em; padding: 12px 18px;
    border-bottom: 1px solid #e2e8f0;
}
.zt-master-table td {
    padding: 12px 18px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px;
    color: #334155; vertical-align: middle;
}
.zt-master-table tr:hover td { background: #f8fafc; }
.zt-mono-code { font-family: monospace; font-size: 13px; font-weight: 700; color: #059669; }
.zt-name-link { font-weight: 600; color: #0f172a; text-decoration: none; }
.zt-name-link:hover { color: #059669; }
.zt-sub-text { font-size: 11.5px; color: #94a3b8; margin-top: 2px; }

/* Badges */
.zt-badge-count {
    display: inline-block; padding: 2px 8px; font-size: 11px; font-weight: 600;
    background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; border-radius: 12px;
}
.zt-badge-status {
    display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px;
    font-size: 11.5px; font-weight: 600; border-radius: 20px;
}
.zt-badge-status.active { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
.zt-badge-status.inactive { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
.zt-dot-green { width: 6px; height: 6px; background: #16a34a; border-radius: 50%; }
.zt-dot-gray { width: 6px; height: 6px; background: #94a3b8; border-radius: 50%; }

/* Buttons */
.zt-btn-add-primary {
    display: inline-flex; align-items: center; background: #059669; color: #ffffff !important;
    font-size: 12px; font-weight: 700; padding: 6px 14px; border-radius: 6px;
    text-decoration: none; border: none; cursor: pointer; transition: background 0.15s;
}
.zt-btn-add-primary:hover { background: #047857; }
.zt-row-action-btns { display: flex; gap: 6px; justify-content: flex-end; }
.zt-btn-row-action {
    display: inline-flex; align-items: center; padding: 4px 10px; font-size: 12px;
    font-weight: 500; color: #334155; background: #ffffff; border: 1px solid #cbd5e1;
    border-radius: 6px; text-decoration: none; cursor: pointer; transition: all 0.12s;
}
.zt-btn-row-action:hover { background: #f8fafc; border-color: #94a3b8; color: #0f172a; }
.zt-btn-row-action.zt-danger { color: #dc2626; }
.zt-btn-row-action.zt-danger:hover { background: #fef2f2; border-color: #fca5a5; }

.zt-empty-row { text-align: center; padding: 36px 18px !important; color: #94a3b8; }
</style>
@endsection
