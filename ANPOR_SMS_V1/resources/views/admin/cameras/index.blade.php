@extends('layouts.admin')

@section('title', 'Cameras')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
<div class="cam-wrap">
    <div class="cam-card">
        <div class="cam-bar">
            <form class="cam-search" method="GET" action="{{ route('cameras.index') }}">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search cameras" autocomplete="off">
                <select name="status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
                @if(request('q') || request('status'))
                    <a href="{{ route('cameras.index') }}">Reset</a>
                @endif
            </form>
            @if (auth()->user()->hasPermission('cameras.manage'))
                <a class="cam-add" href="{{ route('cameras.create') }}">+ Add camera</a>
            @endif
        </div>

        <div class="cam-table-wrap">
            <table class="cam-table">
                <thead>
                    <tr>
                        <th>Camera</th>
                        <th>RTSP address</th>
                        <th>On displays</th>
                        <th>Last check</th>
                        <th>Status</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cameras as $camera)
                        <tr>
                            <td>
                                <a class="cam-name" href="{{ route('cameras.show', $camera) }}">{{ $camera->name }}</a>
                            </td>
                            <td class="cam-url">{{ $camera->maskedUrl() }}</td>
                            <td>
                                @php
                                    $uses = $camera->slots->map(fn ($slot) => $slot->assignment)->filter()->unique('id');
                                @endphp
                                @forelse ($uses as $use)
                                    <div><a class="cam-name" href="{{ route('camera-assignments.show', $use) }}">{{ $use->screen?->screen_name }}</a></div>
                                @empty
                                    <span class="cam-muted">Not assigned</span>
                                @endforelse
                            </td>
                            <td>
                                @if ($camera->last_checked_at)
                                    <span class="cam-pill {{ $camera->last_check_ok ? 'ok' : 'bad' }}">{{ $camera->last_check_ok ? 'Answered' : 'Failed' }}</span>
                                    <div class="cam-muted">{{ $camera->last_checked_at->format('d M Y, h:i A') }}</div>
                                @else
                                    <span class="cam-muted">Not checked</span>
                                @endif
                            </td>
                            <td>
                                <span class="cam-pill {{ $camera->isActive() ? 'ok' : 'off' }}">{{ $camera->isActive() ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td style="text-align:right; white-space:nowrap">
                                <a class="cam-link" href="{{ route('cameras.show', $camera) }}">Check</a>
                                @if (auth()->user()->hasPermission('cameras.manage'))
                                    <a class="cam-link" href="{{ route('cameras.edit', $camera) }}">Edit</a>
                                    <form method="POST" action="{{ route('cameras.destroy', $camera) }}" style="display:inline" onsubmit="return confirm('Delete camera {{ $camera->name }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="cam-link danger" type="submit">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="cam-empty">No cameras yet.@if (auth()->user()->hasPermission('cameras.manage')) <a href="{{ route('cameras.create') }}">Add a camera</a>@endif</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($cameras->hasPages())
            <div class="cam-pages">{{ $cameras->links() }}</div>
        @endif
    </div>
</div>
@endsection
