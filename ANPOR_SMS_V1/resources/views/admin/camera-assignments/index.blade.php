@extends('layouts.admin')

@section('title', 'Camera Assignment')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
<div class="cam-wrap">
    <div class="cam-card">
        <div class="cam-bar">
            <form class="cam-search" method="GET" action="{{ route('camera-assignments.index') }}">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                @if(request('status'))
                    <a href="{{ route('camera-assignments.index') }}">Reset</a>
                @endif
            </form>
            @if (auth()->user()->hasPermission('cameras.manage'))
                <a class="cam-add" href="{{ route('camera-assignments.create') }}">+ Assign cameras</a>
            @endif
        </div>

        <div class="cam-table-wrap">
            <table class="cam-table">
                <thead>
                    <tr>
                        <th>Display</th>
                        <th>Layout</th>
                        <th>Cameras</th>
                        <th>Status</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td>
                                <a class="cam-name" href="{{ route('camera-assignments.show', $assignment) }}">{{ $assignment->screen?->screen_name }}</a>
                                <div class="cam-code">{{ $assignment->screen?->screen_code }}</div>
                            </td>
                            <td>{{ $assignment->layoutName() }}</td>
                            <td>
                                @forelse ($assignment->slots as $slot)
                                    <div>{{ $slot->camera?->name ?? 'Camera' }} <span class="cam-code">{{ $slot->interval_seconds }}s</span></div>
                                @empty
                                    <span class="cam-muted">None</span>
                                @endforelse
                            </td>
                            <td><span class="cam-pill {{ $assignment->isActive() ? 'ok' : 'off' }}">{{ $assignment->isActive() ? 'Active' : 'Inactive' }}</span></td>
                            <td style="text-align:right; white-space:nowrap">
                                <a class="cam-link" href="{{ route('camera-assignments.show', $assignment) }}">Preview</a>
                                @if (auth()->user()->hasPermission('cameras.manage'))
                                    <a class="cam-link" href="{{ route('camera-assignments.edit', $assignment) }}">Edit</a>
                                    <form method="POST" action="{{ route('camera-assignments.destroy', $assignment) }}" style="display:inline" onsubmit="return confirm('Remove this camera assignment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cam-link danger" type="submit">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="cam-empty">No camera assignments yet.@if (auth()->user()->hasPermission('cameras.manage')) <a href="{{ route('camera-assignments.create') }}">Assign cameras</a>@endif</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($assignments->hasPages())
            <div class="cam-pages">{{ $assignments->links() }}</div>
        @endif
    </div>
</div>
@endsection
