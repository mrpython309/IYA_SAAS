<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $boot['screenCode'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/tv.css') }}?v={{ file_exists(public_path('css/tv.css')) ? filemtime(public_path('css/tv.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('css/studio-playback.css') }}?v={{ file_exists(public_path('css/studio-playback.css')) ? filemtime(public_path('css/studio-playback.css')) : time() }}">
</head>
<body class="{{ ($screen && $screen->orientation === 'portrait') ? 'portrait' : 'landscape' }}{{ !empty($boot['preview']) ? ' preview' : '' }}" data-orientation="{{ $screen ? ($screen->orientation ?: 'landscape') : 'landscape' }}">
    <div id="stage" class="{{ ($screen && $screen->orientation === 'portrait') ? 'portrait' : 'landscape' }}">
        <img id="slide" alt="">
        <video id="clip" playsinline muted preload="auto"></video>
        <div id="layout-board" hidden></div>
        <div id="message" hidden></div>
    </div>
    <form id="pair" hidden>
        <h1>{{ $boot['screenCode'] }}</h1>
        <label for="pairing-code">Pairing code</label>
        <input id="pairing-code" autocomplete="off" autocapitalize="characters" spellcheck="false">
        <button type="submit">Connect</button>
        <p id="pair-error"></p>
    </form>
    <script>
        window.ANPOR_TV = @json($boot);
    </script>
    <script src="{{ asset('js/studio-stage.js') }}?v={{ file_exists(public_path('js/studio-stage.js')) ? filemtime(public_path('js/studio-stage.js')) : time() }}"></script>
    <script src="{{ asset('js/tv-player.js') }}?v={{ file_exists(public_path('js/tv-player.js')) ? filemtime(public_path('js/tv-player.js')) : time() }}"></script>
</body>
</html>
