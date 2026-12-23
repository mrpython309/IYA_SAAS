@extends('layouts.admin')

@section('title', 'Zone: ' . $zone->zone_name)

@section('content')
    <div class="toolbar" style="margin-bottom: 16px;">
        <a class="btn secondary" href="{{ route('zones.index') }}">← Back to Zone</a>
        <div class="row-actions">
            @if (auth()->user()->hasPermission('zones.manage') || auth()->user()->hasPermission('locations.manage'))
                <a class="btn secondary" href="{{ route('zones.edit', $zone) }}">Edit Zone</a>
                <form method="POST" action="{{ route('zones.toggle', $zone) }}">
                    @csrf
                    <button class="btn secondary" type="submit">{{ $zone->isActive() ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route('zones.destroy', $zone) }}" onsubmit="return confirm('Delete this zone? Branches will be unlinked.');">
                    @csrf @method('DELETE')
                    <button class="btn danger" type="submit">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <section class="panel" style="margin-bottom: 20px; padding: 20px;">
        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700; letter-spacing: .05em;">Zone Code</span>
                <div class="mono" style="font-size: 16px; font-weight: 700; color: #059669; margin-top: 4px;">{{ $zone->zone_code }}</div>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700; letter-spacing: .05em;">Zone Name</span>
                <div style="font-size: 16px; font-weight: 700; color: #1e293b; margin-top: 4px;">{{ $zone->zone_name }}</div>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700; letter-spacing: .05em;">Linked Branches</span>
                <div style="font-size: 14px; font-weight: 600; color: #334155; margin-top: 4px;">
                    🏢 {{ $zone->branches->count() }} Branches
                </div>
            </div>
            <div>
                <span style="font-size: 11px; text-transform: uppercase; color: #94a3b8; font-weight: 700; letter-spacing: .05em;">Zone Status</span>
                <div style="margin-top: 4px;">
                    <span class="badge {{ $zone->status === 'active' ? 'badge-active' : 'badge-inactive' }}">{{ ucfirst($zone->status) }}</span>
                </div>
            </div>
        </div>
        @if ($zone->description)
            <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #f1f5f9; font-size: 13px; color: #64748b;">
                <strong>Description:</strong> {{ $zone->description }}
            </div>
        @endif
    </section>

    {{-- Linked Branches in this Zone --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <h3 style="font-size: 16px; font-weight: 700; color: #1e293b;">Branches in this Zone ({{ $zone->branches->count() }})</h3>
        @if (auth()->user()->hasPermission('branches.manage'))
            <a href="{{ route('branches.create', ['zone_id' => $zone->id]) }}" class="btn small" style="background: #059669;">+ Add Branch to Zone</a>
        @endif
    </div>

    <section class="table-wrap" style="margin-bottom: 24px;">
        <table>
            <thead>
                <tr>
                    <th>Branch Code</th>
                    <th>Branch Name</th>
                    <th>City / Location</th>
                    <th>Displays</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zone->branches as $branch)
                    <tr>
                        <td class="mono" style="font-weight: 600; color: #059669;">{{ $branch->branch_code }}</td>
                        <td>
                            <a href="{{ route('branches.show', $branch) }}" style="font-weight: 600; color: #1e293b; text-decoration: none;">
                                {{ $branch->branch_name }}
                            </a>
                        </td>
                        <td>{{ $branch->city ?: ($branch->address ? Str::limit($branch->address, 30) : '—') }}</td>
                        <td>
                            <span class="badge" style="background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;">
                                {{ $branch->screens->count() }} Displays
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $branch->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($branch->status) }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a class="btn secondary" href="{{ route('branches.show', $branch) }}" style="padding: 3px 8px; font-size: 12px;">View Branch</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No branches currently linked to this zone.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>

    {{-- Displays in this Zone --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <h3 style="font-size: 16px; font-weight: 700; color: #1e293b;">Displays Across this Zone</h3>
        <a href="{{ route('assignments.index') }}" class="btn small secondary">Open Displays Module</a>
    </div>

    @php
        $zoneScreens = $zone->branches->flatMap->screens;
    @endphp

    <section class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Display Code</th>
                    <th>Display Name</th>
                    <th>Branch</th>
                    <th>Device</th>
                    <th>Status</th>
                    <th style="text-align: right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zoneScreens as $screen)
                    <tr>
                        <td class="mono" style="font-weight: 600; color: #059669;">{{ $screen->screen_code }}</td>
                        <td>
                            <a href="{{ route('screens.show', $screen) }}" style="font-weight: 600; color: #1e293b; text-decoration: none;">
                                {{ $screen->screen_name }}
                            </a>
                        </td>
                        <td>{{ $screen->branch?->branch_name ?? '—' }}</td>
                        <td>{{ $screen->device_type }}</td>
                        <td>
                            <span class="badge {{ $screen->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                {{ ucfirst($screen->status) }}
                            </span>
                        </td>
                        <td style="text-align: right;">
                            <a class="btn secondary" href="{{ route('screens.show', $screen) }}" style="padding: 3px 8px; font-size: 12px;">Inspect</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">No displays installed in this zone yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </section>
@endsection
