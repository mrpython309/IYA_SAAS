@extends('layouts.admin')

@section('title', 'Camera preview')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
<div class="cam-wrap">
    <div class="cam-form-head" style="padding: 0 0 16px;">
        <div>
            <div class="cam-crumb"><a href="{{ route('camera-assignments.index') }}">Camera Assignment</a> / Preview</div>
            <h2 style="margin:0">{{ $assignment->screen?->screen_name }}</h2>
            <p class="cam-hint" style="margin:6px 0 0">{{ $assignment->layoutName() }} · {{ $assignment->screen?->screen_code }}</p>
        </div>
        <div style="display:flex; gap:8px;">
            @if (auth()->user()->hasPermission('cameras.manage'))
                <a class="cam-back" href="{{ route('camera-assignments.edit', $assignment) }}">Edit</a>
            @endif
            <a class="cam-back" href="{{ route('tv.camera', $assignment->screen?->screen_code) }}" target="_blank" rel="noopener">Open on display</a>
        </div>
    </div>

    <div class="cam-card cam-pad">
        <div id="camera-wall" class="camera-wall"></div>
        @if (! $wall['can_play'])
            <p class="cam-hint">The wall switches on each camera’s interval. A moving picture needs FFmpeg on this server (<code>CAMERA_FFMPEG_PATH</code>). Until then the preview shows the camera name, or the last checked picture.</p>
        @else
            <p class="cam-hint">Cameras in the same area switch after the seconds you set. Cameras in different areas stay on screen together.</p>
        @endif
    </div>
</div>
<script>
    window.CAMERA_WALL = @json($wall);
</script>
<script src="{{ asset('js/camera-wall.js') }}?v={{ filemtime(public_path('js/camera-wall.js')) }}"></script>
@endsection
