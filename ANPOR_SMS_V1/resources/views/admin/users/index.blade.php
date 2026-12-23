@extends('layouts.admin')

@section('title', 'Users')

@section('content')
<div class="zt-master-container">
    {{-- Card Wrapper --}}
    <div class="zt-card-pane">
        {{-- Top Action Bar --}}
        <div class="zt-top-action-bar">
            <div class="zt-action-bar-left">
                <form class="zt-search-box" method="GET" id="user-search-form" action="{{ route('users.index') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.2"><polyline points="15 18 9 12 15 6"/></svg>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search by name or email" autocomplete="off">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" style="cursor: pointer;" onclick="document.getElementById('user-search-form').submit()"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    @if(request('role_id'))
                        <input type="hidden" name="role_id" value="{{ request('role_id') }}">
                    @endif
                    @if(request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                </form>

                <button class="zt-btn-filter-clean" type="button" id="toggle-user-filter-btn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    FILTER
                </button>
            </div>

            <div class="zt-action-buttons">
                @if (auth()->user()->hasPermission('users.manage'))
                    <a class="zt-btn-add-primary" href="{{ route('users.create') }}">
                        + ADD USER
                    </a>
                @endif
                <div class="zt-dots-menu-wrapper" style="position: relative; display: inline-block;">
                    <button class="zt-dots-menu-btn" id="users-dots-btn" type="button" title="More Options">⋮</button>
                    <div class="zt-dots-dropdown-menu" id="users-dots-menu" style="display: none;">
                        <button type="button" class="zt-dots-dropdown-item" id="export-users-btn">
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
        <div id="user-filter-drawer" class="zt-filter-drawer" style="display: {{ (request('role_id') || request('status')) ? 'block' : 'none' }};">
            <form method="GET" action="{{ route('users.index') }}" class="zt-filters-form">
                <input type="hidden" name="q" value="{{ request('q') }}">
                
                @if(isset($roles) && count($roles) > 0)
                    <div class="zt-filter-field">
                        <label>Role</label>
                        <select name="role_id">
                            <option value="">All Roles</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) request('role_id') === (string) $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif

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
                    <a href="{{ route('users.index') }}" class="zt-btn-filter-reset">Reset</a>
                </div>
            </form>
        </div>

        {{-- Master Table Pane --}}
        <div class="zt-table-wrap">
            <table class="zt-master-table">
                <thead>
                    <tr>
                        <th style="width: 280px;">User</th>
                        <th>Email</th>
                        <th style="width: 170px;">Role</th>
                        <th style="width: 130px;">Status</th>
                        <th style="width: 190px;">Last Login</th>
                        <th style="text-align: right; width: 150px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        @php
                            $initial = strtoupper(substr($account->name ?: 'U', 0, 1));
                            $roleName = $account->role?->name ?: 'Standard User';
                            $roleSlug = $account->role?->slug ?: 'user';
                            $roleClass = match($roleSlug) {
                                'super-admin' => 'zt-role-super',
                                'admin', 'administrator' => 'zt-role-admin',
                                default => 'zt-role-default',
                            };
                        @endphp
                        <tr class="zt-user-tr" data-name="{{ $account->name }}" data-email="{{ $account->email }}" data-role="{{ $roleName }}" data-status="{{ $account->status }}">
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div class="zt-user-avatar">
                                        {{ $initial }}
                                    </div>
                                    <div style="min-width: 0;">
                                        <div class="zt-user-name">{{ $account->name }}</div>
                                        @if(auth()->id() === $account->id)
                                            <span class="zt-user-you-tag">You</span>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="zt-user-email">{{ $account->email }}</div>
                            </td>
                            <td>
                                <span class="zt-role-badge {{ $roleClass }}">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    {{ $roleName }}
                                </span>
                            </td>
                            <td>
                                @if($account->isActive())
                                    <span class="zt-status-active">
                                        <span class="zt-status-dot active"></span>
                                        Active
                                    </span>
                                @else
                                    <span class="zt-status-inactive">
                                        <span class="zt-status-dot inactive"></span>
                                        Inactive
                                    </span>
                                @endif
                            </td>
                            <td>
                                <div class="zt-last-login">
                                    {{ optional($account->last_login_at)->format('d-M-Y h:i A') ?: 'Never' }}
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div class="zt-row-actions">
                                    @if (auth()->user()->hasPermission('users.manage'))
                                        <a class="zt-btn-action-edit" href="{{ route('users.edit', $account) }}" title="Edit User">
                                            Edit
                                        </a>
                                        @if(auth()->id() !== $account->id && (!$account->isSuperAdmin() || auth()->user()->isSuperAdmin()))
                                            <form method="POST" action="{{ route('users.destroy', $account) }}" style="display: inline; margin: 0;" onsubmit="return confirm('Are you sure you want to delete user {{ $account->name }}? This action cannot be undone.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="zt-btn-action-delete" title="Delete User">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="zt-empty-row">
                                <div class="zt-empty-card">
                                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <div class="zt-empty-title">No Users Found</div>
                                    <div class="zt-empty-desc">No accounts match the current filter criteria.</div>
                                    @if (auth()->user()->hasPermission('users.manage'))
                                        <div style="margin-top: 14px;">
                                            <a class="zt-btn-add-primary" href="{{ route('users.create') }}">+ ADD USER</a>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Table Foot Pagination --}}
        @if ($users->hasPages())
            <div class="zt-table-foot">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Styles matching Zeetaminds standard --}}
<style>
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
    border-bottom: 1px solid #e2e8f0;
    background: #ffffff;
    gap: 12px;
    flex-wrap: wrap;
}
.zt-action-bar-left {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    min-width: 260px;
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
    transition: all 0.2s;
}
.zt-search-box:focus-within {
    border-color: #059669;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.15);
}
.zt-search-box input {
    border: none;
    outline: none;
    font-size: 13px;
    width: 100%;
    color: #1e293b;
    background: transparent;
}
.zt-search-box input::placeholder {
    color: #94a3b8;
}
.zt-btn-filter-clean {
    display: flex;
    align-items: center;
    gap: 5px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 6px 12px;
    font-size: 11px;
    font-weight: 700;
    color: #059669;
    cursor: pointer;
    letter-spacing: 0.05em;
    transition: all 0.15s;
}
.zt-btn-filter-clean:hover {
    background: #f0f9ff;
    border-color: #bae6fd;
}
.zt-action-buttons {
    display: flex;
    align-items: center;
    gap: 8px;
}
.zt-btn-add-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #059669;
    color: #ffffff;
    font-size: 12px;
    font-weight: 700;
    padding: 7px 16px;
    border-radius: 6px;
    text-decoration: none;
    letter-spacing: 0.03em;
    border: none;
    cursor: pointer;
    transition: background 0.15s, box-shadow 0.15s;
    box-shadow: 0 1px 2px rgba(2, 132, 199, 0.2);
}
.zt-btn-add-primary:hover {
    background: #047857;
    color: #ffffff;
}
.zt-dots-menu-btn {
    background: transparent;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s;
}
.zt-dots-menu-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.zt-dots-dropdown-menu {
    position: absolute;
    right: 0;
    top: calc(100% + 4px);
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    min-width: 140px;
    z-index: 50;
    overflow: hidden;
    padding: 4px;
}
.zt-dots-dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 8px 12px;
    border: none;
    background: transparent;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    border-radius: 4px;
    text-align: left;
    transition: background 0.15s;
}
.zt-dots-dropdown-item:hover {
    background: #f1f5f9;
    color: #059669;
}

/* Filter Drawer */
.zt-filter-drawer {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 14px 18px;
}
.zt-filters-form {
    display: flex;
    align-items: flex-end;
    gap: 14px;
    flex-wrap: wrap;
    margin: 0;
}
.zt-filter-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.zt-filter-field label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.zt-filter-field select {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 5px 10px;
    font-size: 13px;
    background: #ffffff;
    color: #1e293b;
    outline: none;
    min-width: 170px;
}
.zt-filter-field select:focus {
    border-color: #059669;
}
.zt-filter-actions {
    display: flex;
    gap: 8px;
    align-items: center;
}
.zt-btn-filter-apply {
    background: #059669;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.zt-btn-filter-apply:hover {
    background: #047857;
}
.zt-btn-filter-reset {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #475569;
    border-radius: 6px;
    padding: 5px 12px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
}
.zt-btn-filter-reset:hover {
    background: #f1f5f9;
    color: #0f172a;
}

/* Master Table */
.zt-table-wrap {
    overflow-x: auto;
}
.zt-master-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}
.zt-master-table thead {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
}
.zt-master-table th {
    padding: 10px 16px;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    white-space: nowrap;
}
.zt-master-table tbody tr {
    border-bottom: 1px solid #f1f5f9;
    transition: background 0.15s;
}
.zt-master-table tbody tr:hover {
    background: #f8fafc;
}
.zt-master-table td {
    padding: 12px 16px;
    vertical-align: middle;
}

/* User Avatar & Name */
.zt-user-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #ecfdf5;
    color: #059669;
    font-weight: 700;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1.5px solid #bae6fd;
    flex-shrink: 0;
}
.zt-user-name {
    font-weight: 600;
    color: #0f172a;
    font-size: 13px;
}
.zt-user-you-tag {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 4px;
    background: #f1f5f9;
    color: #475569;
    font-size: 10px;
    font-weight: 700;
    margin-top: 2px;
}
.zt-user-email {
    color: #475569;
    font-size: 13px;
}

/* Role Badges */
.zt-role-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 600;
    border: 1px solid transparent;
}
.zt-role-super {
    background: #faf5ff;
    color: #7e22ce;
    border-color: #e9d5ff;
}
.zt-role-admin {
    background: #ecfdf5;
    color: #047857;
    border-color: #bfdbfe;
}
.zt-role-default {
    background: #f1f5f9;
    color: #334155;
    border-color: #e2e8f0;
}

/* Status Badges */
.zt-status-active {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 2px 8px;
    border-radius: 9999px;
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
    font-size: 11px;
    font-weight: 600;
}
.zt-status-inactive {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 2px 8px;
    border-radius: 9999px;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
    font-size: 11px;
    font-weight: 600;
}
.zt-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.zt-status-dot.active {
    background: #10b981;
}
.zt-status-dot.inactive {
    background: #ef4444;
}

.zt-last-login {
    color: #64748b;
    font-size: 12px;
}

/* Action Buttons */
.zt-row-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
}
.zt-btn-action-edit {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 5px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s;
}
.zt-btn-action-edit:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #0f172a;
}
.zt-btn-action-delete {
    display: inline-flex;
    align-items: center;
    padding: 4px 10px;
    border-radius: 5px;
    background: #ffffff;
    border: 1px solid #fca5a5;
    color: #dc2626;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.zt-btn-action-delete:hover {
    background: #fef2f2;
    border-color: #ef4444;
}

/* Table Foot & Empty State */
.zt-table-foot {
    padding: 12px 18px;
    border-top: 1px solid #e2e8f0;
    background: #ffffff;
}
.zt-empty-row {
    text-align: center;
    padding: 60px 20px !important;
}
.zt-empty-card {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}
.zt-empty-title {
    font-size: 15px;
    font-weight: 700;
    color: #1e293b;
    margin-top: 6px;
}
.zt-empty-desc {
    font-size: 13px;
    color: #64748b;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Filter Drawer Toggle
    var filterBtn = document.getElementById('toggle-user-filter-btn');
    var filterDrawer = document.getElementById('user-filter-drawer');
    if (filterBtn && filterDrawer) {
        filterBtn.addEventListener('click', function () {
            filterDrawer.style.display = filterDrawer.style.display === 'none' ? 'block' : 'none';
        });
    }

    // 2. Dots Dropdown Toggle & Click Outside
    var dotsBtn = document.getElementById('users-dots-btn');
    var dotsMenu = document.getElementById('users-dots-menu');
    if (dotsBtn && dotsMenu) {
        dotsBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            dotsMenu.style.display = dotsMenu.style.display === 'none' ? 'block' : 'none';
        });
        document.addEventListener('click', function (e) {
            if (!dotsMenu.contains(e.target) && e.target !== dotsBtn) {
                dotsMenu.style.display = 'none';
            }
        });
    }

    // 3. Export Users to CSV
    var exportBtn = document.getElementById('export-users-btn');
    if (exportBtn) {
        exportBtn.addEventListener('click', function () {
            var rows = document.querySelectorAll('.zt-user-tr');
            if (rows.length === 0) {
                alert('No users available to export.');
                return;
            }

            var csvContent = 'data:text/csv;charset=utf-8,';
            csvContent += ['Name', 'Email', 'Role', 'Status'].join(',') + '\r\n';

            rows.forEach(function (r) {
                var name = '"' + (r.getAttribute('data-name') || '').replace(/"/g, '""') + '"';
                var email = '"' + (r.getAttribute('data-email') || '').replace(/"/g, '""') + '"';
                var role = '"' + (r.getAttribute('data-role') || '').replace(/"/g, '""') + '"';
                var status = '"' + (r.getAttribute('data-status') || '').replace(/"/g, '""') + '"';
                csvContent += [name, email, role, status].join(',') + '\r\n';
            });

            var encodedUri = encodeURI(csvContent);
            var link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'users_export_' + new Date().toISOString().slice(0, 10) + '.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            if (dotsMenu) dotsMenu.style.display = 'none';
        });
    }
});
</script>
@endsection
