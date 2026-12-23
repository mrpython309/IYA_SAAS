@extends('layouts.admin')

@section('title', $camera->name)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
<div class="cam-wrap">
    <div class="cam-form-head" style="padding: 0 0 16px;">
        <div>
            <div class="cam-crumb"><a href="{{ route('cameras.index') }}">Cameras</a> / {{ $camera->name }}</div>
            <h2 style="margin:0">{{ $camera->name }}</h2>
        </div>
        <div style="display:flex; gap:8px;">
            @if (auth()->user()->hasPermission('cameras.manage'))
                <a class="cam-back" href="{{ route('camera-assignments.create') }}">Assign</a>
                <a class="cam-back" href="{{ route('cameras.edit', $camera) }}">Edit</a>
            @endif
            <a class="cam-back" href="{{ route('cameras.index') }}">Back</a>
        </div>
    </div>

    <div class="cam-split">
        <div class="cam-card cam-pad">
            <h3>Stream</h3>
            <p class="cam-url">{{ $camera->maskedUrl() }}</p>
            @if ($camera->notes)
                <p class="cam-hint">{{ $camera->notes }}</p>
            @endif

            <div class="cam-status-row">
                <span class="cam-pill {{ $camera->isActive() ? 'ok' : 'off' }}">{{ $camera->isActive() ? 'Active' : 'Inactive' }}</span>
                @if ($camera->last_checked_at)
                    <span class="cam-pill {{ $camera->last_check_ok ? 'ok' : 'bad' }}">{{ $camera->last_check_ok ? 'Answered' : 'Check failed' }}</span>
                    <span class="cam-muted">{{ $camera->last_checked_at->diffForHumans() }}</span>
                @else
                    <span class="cam-muted">Not checked yet</span>
                @endif
            </div>
            @if ($camera->last_check_message)
                <p class="cam-result">{{ $camera->last_check_message }}</p>
            @endif

            @if (auth()->user()->hasPermission('cameras.manage'))
                <form method="POST" action="{{ route('cameras.check', $camera) }}">
                    @csrf
                    <button class="cam-check-btn" type="submit">Check stream</button>
                </form>
            @endif
            <p class="cam-hint">Check asks the camera on the LAN for its video description. Assign the camera to a display from Camera Assignment.</p>
        </div>

        <div class="cam-card cam-pad">
            <h3>Preview</h3>
            @if ($camera->hasSnapshot())
                <img class="cam-shot" src="{{ route('cameras.snapshot', $camera) }}?t={{ filemtime($camera->snapshotPath()) }}" alt="Latest picture from {{ $camera->name }}">
            @endif
            @if ($canPlay && $camera->isActive())
                <img class="cam-live" src="{{ route('cameras.stream', $camera) }}" alt="Live stream from {{ $camera->name }}">
            @elseif (! $canPlay)
                <div class="cam-wait">
                    <p>A moving picture needs FFmpeg on this server. Set <code>CAMERA_FFMPEG_PATH</code> to ffmpeg.exe. Check stream still confirms the RTSP address.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
