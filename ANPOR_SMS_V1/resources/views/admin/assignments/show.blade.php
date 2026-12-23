@extends('layouts.admin')

@section('title', 'Assignment')

@section('content')
    <div class="toolbar">
        <div class="row-actions">
            @if (auth()->user()->hasPermission('assignments.manage'))
                <form method="POST" action="{{ route('assignments.toggle', $assignment) }}">@csrf
                    <button class="btn secondary" type="submit">{{ $assignment->isActive() ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route('assignments.destroy', $assignment) }}" data-confirm="Remove this assignment? The schedule will stay.">
                    @csrf @method('DELETE')
                    <button class="btn danger" type="submit">Remove</button>
                </form>
            @endif
        </div>
    </div>
    <section class="panel">
        <dl class="dl">
            <dt>Scope</dt><dd>{{ ucfirst($assignment->scope) }}</dd>
            <dt>Branch</dt><dd>{{ $assignment->branch?->branch_name ?: '—' }}</dd>
            <dt>Location</dt><dd>{{ $assignment->location?->location_name ?: '—' }}</dd>
            <dt>Screen</dt><dd>{{ $assignment->screen?->screen_code ?: '—' }}</dd>
            <dt>Playlist</dt><dd>{{ $assignment->playlist?->name }}</dd>
            <dt>Assigned by</dt><dd>{{ $assignment->assigner?->name ?: '—' }}</dd>
            <dt>Published</dt><dd>{{ optional($assignment->published_at)->format('d-M-Y h:i A') }}</dd>
            <dt>Status</dt><dd><span class="badge badge-{{ $assignment->status }}">{{ $assignment->status }}</span></dd>
            <dt>Schedule</dt>
            <dd>
                @if ($assignment->schedule)
                    {{ $assignment->schedule->name }}
                    @php $windows = $assignment->schedule->timingWindows(); @endphp
                    @if (count($windows))
                        @foreach ($windows as $window)
                            ({{ $window['range'] }}, {{ $window['detail'] }})
                        @endforeach
                    @else
                        (always on)
                    @endif
                @else
                    Always on
                @endif
            </dd>
        </dl>
    </section>
@endsection
