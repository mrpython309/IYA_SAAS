@extends('layouts.admin')

@section('title', 'Activity Log')

@section('content')
    <form class="filters" method="GET">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search description">
        <select name="action">
            <option value="">All actions</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <button class="btn secondary" type="submit">Filter</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>When</th><th>User</th><th>Action</th><th>Detail</th></tr></thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ $log->created_at->format('d-M-Y h:i A') }}</td>
                        <td>{{ $log->user?->name ?: 'System' }}</td>
                        <td class="mono">{{ $log->action }}</td>
                        <td>
                            {{ $log->description }}
                            @if (!empty($log->properties['changes'][0]))
                                <div class="muted">
                                    Previous: {{ $log->properties['changes'][0]['previous'] ?? '—' }}
                                    · New: {{ $log->properties['changes'][0]['new'] ?? '—' }}
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No activity recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $logs->links() }}
    </div>
@endsection
