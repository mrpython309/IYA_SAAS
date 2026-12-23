@extends('layouts.admin')

@section('title', 'Screen Monitoring')

@push('head')
    <meta http-equiv="refresh" content="{{ $refreshSeconds }}">
@endpush

@section('content')
    <p class="muted">This page refreshes every {{ $refreshSeconds }} seconds. Green is online, red is offline, grey has never connected.</p>
    <form class="filters" method="GET">
        <select name="branch_id">
            <option value="">All branches</option>
            @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->branch_name }}</option>
            @endforeach
        </select>
        <select name="connection">
            <option value="">Any connection</option>
            <option value="online" @selected(request('connection') === 'online')>Online</option>
            <option value="offline" @selected(request('connection') === 'offline')>Offline</option>
            <option value="never_connected" @selected(request('connection') === 'never_connected')>Never connected</option>
        </select>
        <button class="btn secondary" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Screen</th><th>Branch</th><th>Location</th><th>Content</th><th>Status</th><th>Last seen</th></tr></thead>
            <tbody>
                @forelse ($screens as $screen)
                    <tr>
                        <td><a class="mono" href="{{ route('screens.show', $screen) }}">{{ $screen->screen_code }}</a></td>
                        <td>{{ $screen->branch?->branch_name }}</td>
                        <td>{{ $screen->location?->location_name }}</td>
                        <td>{{ $labels[$screen->id] ?? '—' }}</td>
                        <td><span class="badge badge-{{ $screen->connection_status }}">{{ str_replace('_', ' ', $screen->connection_status) }}</span></td>
                        <td>{{ optional($screen->last_seen_at)->format('d-M-Y h:i A') ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty">No screens to monitor.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $screens->links() }}
    </div>
@endsection
