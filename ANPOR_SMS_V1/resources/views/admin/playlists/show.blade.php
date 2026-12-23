@extends('layouts.admin')

@section('title', $playlist->name)

@section('content')
    @php
        $directScheduleNames = collect($playlist->assigned_schedules ?? [])->pluck('name')->filter();
        $defaultNames = $playlist->defaultSchedules?->pluck('name') ?? collect();
        $itemNames = $playlist->scheduleItems?->map(fn($si) => $si->schedule?->name)->filter() ?? collect();
        $assignmentSchedules = $playlist->assignments?->map(fn($as) => $as->schedule?->name)->filter() ?? collect();
        $allScheduleNames = $directScheduleNames->merge($defaultNames)->merge($itemNames)->merge($assignmentSchedules)->filter()->unique()->values()->all();
        $confirmMsg = count($allScheduleNames) > 0
            ? 'This playlist is present in schedule(s): ' . implode(', ', $allScheduleNames) . '. Are you sure you want to delete it?'
            : 'Delete this playlist?';
    @endphp
    <div class="toolbar">
        <p class="muted">{{ $playlist->description }}</p>
        <div class="row-actions">
            @if (auth()->user()->hasPermission('playlists.manage'))
                <a class="btn secondary" href="{{ route('playlists.edit', $playlist) }}">Edit</a>
                <form method="POST" action="{{ route('playlists.toggle', $playlist) }}">@csrf
                    <button class="btn secondary" type="submit">{{ $playlist->isActive() ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route('playlists.destroy', $playlist) }}" data-confirm="{{ $confirmMsg }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn danger" type="submit">Delete</button>
                </form>
            @endif
        </div>
    </div>

    @if (auth()->user()->hasPermission('playlists.manage'))
        <form class="panel" method="POST" action="{{ route('playlists.items.store', $playlist) }}" style="margin-bottom:16px">
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="media_id">Add media</label>
                    <select id="media_id" name="media_id" required>
                        <option value="">Select a file</option>
                        @foreach ($library as $file)
                            <option value="{{ $file->id }}">{{ $file->name }} ({{ $file->type }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="duration_seconds">Duration in seconds</label>
                    <input id="duration_seconds" name="duration_seconds" type="number" min="1" placeholder="Images default to 10. Videos use their own length.">
                </div>
            </div>
            <button class="btn" type="submit">Add to playlist</button>
        </form>
    @endif

    <section class="table-wrap">
        <ul class="playlist" id="playlist-items" data-reorder="{{ route('playlists.reorder', $playlist) }}">
            @forelse ($playlist->items as $item)
                <li draggable="true" data-id="{{ $item->id }}">
                    <span class="handle" title="Drag to reorder">↕</span>
                    <div>
                        <strong>{{ $item->media?->name ?? 'Missing file' }}</strong>
                        <div class="muted">{{ ucfirst($item->media?->type ?? 'unknown') }} · {{ $item->duration_seconds ? $item->duration_seconds.' sec' : 'Use media length' }}</div>
                        @if (auth()->user()->hasPermission('playlists.manage'))
                            <form method="POST" action="{{ route('playlists.items.update', [$playlist, $item]) }}" class="filters" style="margin-top:8px">
                                @csrf @method('PATCH')
                                <input type="number" name="duration_seconds" min="1" value="{{ $item->duration_seconds }}" style="max-width:120px" placeholder="Seconds">
                                <button class="btn secondary small" type="submit">Save duration</button>
                            </form>
                        @endif
                    </div>
                    <div class="row-actions">
                        <button class="btn secondary small" type="button" data-move="up">Up</button>
                        <button class="btn secondary small" type="button" data-move="down">Down</button>
                        @if (auth()->user()->hasPermission('playlists.manage'))
                            <form method="POST" action="{{ route('playlists.items.destroy', [$playlist, $item]) }}" data-confirm="Remove this item?">
                                @csrf @method('DELETE')
                                <button class="btn danger small" type="submit">Remove</button>
                            </form>
                        @endif
                    </div>
                </li>
            @empty
                <li class="empty">This playlist has no items yet.</li>
            @endforelse
        </ul>
    </section>
@endsection
