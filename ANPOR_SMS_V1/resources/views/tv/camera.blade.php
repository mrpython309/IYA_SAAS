<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $screen?->screen_name ?? $screenCode }} — Cameras</title>
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ filemtime(public_path('css/camera-module.css')) }}">
    <style>
        html, body { margin: 0; height: 100%; background: #000; }
        .camera-wall { position: fixed; inset: 0; width: auto; height: auto; aspect-ratio: auto; border-radius: 0; }
    </style>
</head>
<body>
    @if (! $screen)
        <div class="wall-message"><h1>{{ $screenCode }}</h1><p>This display code is not registered.</p></div>
    @elseif (! $assignment || ! $wall)
        <div class="wall-message"><h1>{{ $screen->screen_name }}</h1><p>No active camera assignment for this display.</p></div>
    @else
        <div id="camera-wall" class="camera-wall"></div>
        <script>window.CAMERA_WALL = @json($wall);</script>
        <script src="{{ asset('js/camera-wall.js') }}?v={{ filemtime(public_path('js/camera-wall.js')) }}"></script>
    @endif
</body>
</html>
