@extends('layouts.admin')

@section('title', $medium->name)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/media-studio.css') }}?v={{ file_exists(public_path('css/media-studio.css')) ? filemtime(public_path('css/media-studio.css')) : time() }}">
    <style>
        .preview-stage-wrap {
            position: relative;
            background: #000;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .preview-stage-container {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .preview-media-tag {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }
        .preview-overlays-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }
        .preview-playback-bar {
            background: #0f172a;
            padding: 10px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #fff;
            font-size: 13px;
        }
    </style>
@endpush

@section('content')
    <div class="toolbar">
        <a class="btn secondary" href="{{ route('media.index') }}">← Back to Media Library</a>
        <div class="row-actions">
            @if (auth()->user()->hasPermission('media.manage'))
                <a class="btn" href="{{ route('media.edit', $medium) }}" style="background: linear-gradient(135deg, #059669, #047857); color: #fff;">
                    <span>🎨</span> Edit in Media Studio
                </a>
                <form method="POST" action="{{ route('media.toggle', $medium) }}">@csrf
                    <button class="btn secondary" type="submit">{{ $medium->isActive() ? 'Deactivate' : 'Activate' }}</button>
                </form>
                @php
                    $activePlaylists = $medium->playlistItems()
                        ->with('playlist')
                        ->get()
                        ->filter(fn($pi) => $pi->playlist && ! $pi->playlist->is_direct)
                        ->pluck('playlist.name')
                        ->unique()
                        ->values();
                    $deleteConfirmMsg = $activePlaylists->isNotEmpty()
                        ? 'This media is present in playlist(s): ' . $activePlaylists->join(', ') . '. Are you sure you want to delete it?'
                        : 'Are you sure you want to delete this file?';
                @endphp
                <form method="POST" action="{{ route('media.destroy', $medium) }}" data-confirm="{{ $deleteConfirmMsg }}">
                    @csrf @method('DELETE')
                    <button class="btn danger" type="submit">Delete</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid-2">
        <section class="panel" style="padding: 16px;">
            <div class="preview-stage-wrap">
                <div class="preview-stage-container" id="preview-stage">
                    @if ($medium->isImage())
                        <img src="{{ $medium->playbackUrl() }}" alt="{{ $medium->name }}" class="preview-media-tag">
                    @else
                        <video id="preview-video" src="{{ $medium->playbackUrl() }}" class="preview-media-tag" playsinline muted preload="auto"></video>
                    @endif
                    <div id="preview-overlays" class="preview-overlays-layer"></div>
                </div>

                @if ($medium->isVideo())
                    <div class="preview-playback-bar">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <button type="button" id="btn-preview-play" class="btn small" style="background:#f59e0b;color:#000;font-weight:700;">▶ Play Clip</button>
                            <span id="preview-time-badge" style="font-family:monospace;color:#38bdf8;font-weight:700;">00:00 / {{ $medium->formattedDuration() }}</span>
                        </div>
                        <div style="font-size:12px;color:#94a3b8;">
                            @if ($medium->isTrimmed())
                                <span class="badge" style="background:#1e3a8a;color:#93c5fd;">✂️ Trimmed: {{ $medium->formattedDuration() }} (Original: {{ $medium->duration_seconds }}s)</span>
                            @else
                                <span>Duration: {{ $medium->duration_seconds }}s</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="panel">
            <h3 style="margin-bottom: 14px; font-size: 16px;">Media Information</h3>
            <dl class="dl">
                <dt>Type</dt><dd><span class="badge badge-{{ $medium->type }}">{{ ucfirst($medium->type) }}</span></dd>
                <dt>Category</dt><dd><strong>{{ $medium->category ?: 'General' }}</strong></dd>
                <dt>MIME</dt><dd>{{ $medium->mime_type }}</dd>
                <dt>Size</dt><dd>{{ $medium->formattedSize() }}</dd>
                <dt>Playback Duration</dt>
                <dd>
                    @if ($medium->isTrimmed())
                        <strong style="color: #059669;">{{ $medium->formattedDuration() }}</strong>
                        <small style="color: #64748b;">(Trimmed from {{ sprintf('%.1fs', $medium->trim_start) }} to {{ sprintf('%.1fs', $medium->trim_end) }})</small>
                    @elseif ($medium->duration_seconds)
                        {{ $medium->duration_seconds }} sec
                    @else
                        —
                    @endif
                </dd>
                <dt>Status</dt><dd><span class="badge badge-{{ $medium->status }}">{{ $medium->status }}</span></dd>
                <dt>Tags</dt><dd>{{ $medium->tags ?: '—' }}</dd>
                <dt>Description</dt><dd>{{ $medium->description ?: '—' }}</dd>
                <dt>Studio Overlays</dt>
                <dd>
                    @php
                        $layers = $medium->studio_data['layers'] ?? [];
                    @endphp
                    @if (!empty($layers))
                        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:4px;">
                            @foreach ($layers as $layer)
                                <span class="badge" style="background:#f1f5f9;color:#334155;border:1px solid #cbd5e1;">
                                    @if (($layer['type'] ?? '') === 'calories') 🔥 Calorie Card ({{ $layer['calories'] ?? 450 }} kcal)
                                    @elseif (($layer['type'] ?? '') === 'text') 🔤 Text ("{{ Str::limit($layer['text'] ?? '', 15) }}")
                                    @elseif (($layer['type'] ?? '') === 'logo') 🏷️ Logo
                                    @else 🖼️ Image
                                    @endif
                                </span>
                            @endforeach
                        </div>
                    @else
                        <span style="color:#94a3b8;">None</span>
                    @endif
                </dd>
                <dt>Uploaded by</dt><dd>{{ $medium->uploader?->name ?: '—' }}</dd>
                <dt>Uploaded</dt><dd>{{ $medium->created_at->format('d-M-Y h:i A') }}</dd>
            </dl>
        </section>
    </div>
@endsection

@push('head')
<script>
    (function () {
        var studioData = {!! json_encode($medium->studio_data ?? ['layers' => []]) !!};
        var layers = studioData.layers || [];
        var overlaysContainer = document.getElementById('preview-overlays');

        // Render saved layers onto preview container
        layers.forEach(function (layer) {
            if (layer.visible === false) return;
            var box = document.createElement('div');
            box.style.position = 'absolute';
            box.style.left = (layer.x || 0) + '%';
            box.style.top = (layer.y || 0) + '%';
            box.style.zIndex = layer.zIndex || 1;
            if (layer.width) box.style.width = layer.width + '%';

            if (layer.type === 'calories') {
                var card = document.createElement('div');
                card.className = 'calorie-nutrition-card';
                card.innerHTML =
                    '<div class="calorie-header">' +
                        (layer.showFlame !== false ? '<div class="calorie-flame-icon">🔥</div>' : '') +
                        '<div class="calorie-amount-wrap">' +
                            '<div><span class="calorie-number">' + (layer.calories || 450) + '</span><span class="calorie-unit">kcal</span></div>' +
                            '<div class="calorie-subtitle">' + (layer.subtitle || 'Per Serving') + '</div>' +
                        '</div>' +
                    '</div>' +
                    '<div class="calorie-macros-row">' +
                        '<span class="macro-chip">P: ' + (layer.protein || '24g') + '</span>' +
                        '<span class="macro-chip">C: ' + (layer.carbs || '45g') + '</span>' +
                        '<span class="macro-chip">F: ' + (layer.fat || '12g') + '</span>' +
                    '</div>';
                box.appendChild(card);
            } else if (layer.type === 'text') {
                var txt = document.createElement('div');
                txt.className = 'stage-text-element';
                txt.textContent = layer.text || '';
                txt.style.fontSize = (layer.fontSize || 22) + 'px';
                txt.style.color = layer.color || '#fff';
                txt.style.background = layer.bgColor || 'rgba(15, 23, 42, 0.85)';
                box.appendChild(txt);
            } else if (layer.type === 'logo' || layer.type === 'image') {
                var img = document.createElement('img');
                img.className = 'stage-image-element';
                img.src = layer.url || '{{ asset('images/annapoorna-logo.png') }}';
                img.style.opacity = (layer.opacity || 100) / 100;
                box.appendChild(img);
            }

            overlaysContainer.appendChild(box);
        });

        // Trimmed Video Playback handler
        var video = document.getElementById('preview-video');
        var btnPlay = document.getElementById('btn-preview-play');
        var timeBadge = document.getElementById('preview-time-badge');

        if (video && btnPlay) {
            var trimStart = {!! json_encode($medium->trim_start ?? 0) !!} || 0;
            var trimEnd = {!! json_encode($medium->trim_end ?? ($medium->duration_seconds ?: 0)) !!} || 0;
            var isTrimmed = {!! json_encode($medium->isTrimmed()) !!};

            function fmt(sec) {
                var total = Math.floor(sec || 0);
                var m = Math.floor(total / 60);
                var s = total % 60;
                return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
            }

            var clipLen = isTrimmed ? (trimEnd - trimStart) : (video.duration || 10);

            btnPlay.addEventListener('click', function () {
                if (video.paused) {
                    if (isTrimmed && (video.currentTime < trimStart || video.currentTime >= trimEnd)) {
                        video.currentTime = trimStart;
                    }
                    video.play();
                    btnPlay.textContent = '⏸ Pause';
                } else {
                    video.pause();
                    btnPlay.textContent = '▶ Play Clip';
                }
            });

            video.addEventListener('timeupdate', function () {
                if (isTrimmed) {
                    if (video.currentTime >= trimEnd) {
                        video.currentTime = trimStart;
                        video.play();
                    } else if (video.currentTime < trimStart) {
                        video.currentTime = trimStart;
                    }
                    var curElapsed = Math.max(0, video.currentTime - trimStart);
                    timeBadge.textContent = fmt(curElapsed) + ' / ' + fmt(clipLen);
                } else {
                    timeBadge.textContent = fmt(video.currentTime) + ' / ' + fmt(video.duration);
                }
            });

            video.addEventListener('pause', function () {
                btnPlay.textContent = '▶ Play Clip';
            });
        }
    })();
</script>
@endpush
