@extends('layouts.admin')

@section('title', $screen->screen_code)

@push('head')
    <link rel="stylesheet" href="{{ asset('css/power-schedule.css') }}?v={{ file_exists(public_path('css/power-schedule.css')) ? filemtime(public_path('css/power-schedule.css')) : time() }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/power-schedule.js') }}?v={{ file_exists(public_path('js/power-schedule.js')) ? filemtime(public_path('js/power-schedule.js')) : time() }}"></script>
@endpush

@section('content')
    <div class="toolbar">
        <div class="row-actions">
            <a class="btn" href="{{ route('tv.display', $screen->screen_code) }}" target="_blank" rel="noopener">Open TV page</a>
            @if (auth()->user()->hasPermission('assignments.manage'))
                <a class="btn secondary" href="{{ route('assignments.create', ['branch_id' => $screen->branch_id, 'location_id' => $screen->location_id, 'screen_id' => $screen->id]) }}">Assign content</a>
            @endif
            @if (auth()->user()->hasPermission('screens.manage'))
                <a class="btn secondary" href="{{ route('screens.edit', $screen) }}">Edit</a>
                <form method="POST" action="{{ route('screens.toggle', $screen) }}">@csrf
                    <button class="btn secondary" type="submit">{{ $screen->isActive() ? 'Deactivate' : 'Activate' }}</button>
                </form>
                <form method="POST" action="{{ route('screens.pairing', $screen) }}" data-confirm="Generate a new pairing code? The TV will need to pair again.">
                    @csrf
                    <button class="btn secondary" type="submit">New pairing code</button>
                </form>
            @endif
        </div>
    </div>
    <section class="panel">
        <p class="muted">TV address</p>
        <p class="mono">{{ route('tv.display', $screen->screen_code) }}</p>
        <p class="muted">Pairing code</p>
        <p class="pair-code">{{ $screen->pairing_code }}</p>
        <dl class="dl">
            <dt>Name</dt><dd>{{ $screen->screen_name }}</dd>
            <dt>Branch</dt><dd>{{ $screen->branch?->branch_name }}</dd>
            <dt>Location</dt><dd>{{ $screen->location?->location_name }}</dd>
            <dt>Device</dt><dd>{{ $screen->device_type }}</dd>
            <dt>Orientation</dt><dd>{{ ucfirst($screen->orientation) }}</dd>
            <dt>Record status</dt><dd><span class="badge badge-{{ $screen->status }}">{{ $screen->status }}</span></dd>
            <dt>Connection</dt><dd><span class="badge badge-{{ $screen->connection_status }}">{{ str_replace('_', ' ', $screen->connection_status) }}</span></dd>
            <dt>Last seen</dt><dd>{{ optional($screen->last_seen_at)->format('d-M-Y h:i A') ?: 'Never' }}</dd>
            <dt>Current content</dt><dd>{{ $currentContent }}</dd>
            <dt>Display Power</dt>
            <dd>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span id="show-power-badge" class="badge {{ $screen->is_powered_on ? 'badge-active' : 'badge-danger' }}">
                        {{ $screen->is_powered_on ? '● Display ON' : '○ Standby (OFF)' }}
                    </span>
                    <button type="button" id="show-power-toggle" class="btn secondary" style="padding: 2px 8px; font-size: 12px; cursor: pointer;">
                        {{ $screen->is_powered_on ? 'Turn OFF' : 'Turn ON' }}
                    </button>
                </div>
            </dd>
            <dt class="power-schedule-label">Power Schedule</dt>
            <dd class="power-schedule-container">
                @include('admin.screens.partials.power-schedule', ['prefix' => 'show'])
            </dd>
            <dt>Volume</dt>
            <dd>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" id="show-audio-mute" style="background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px 8px; cursor: pointer;" title="Toggle Mute">
                        {{ $screen->audio_enabled ? '🔊' : '🔇' }}
                    </button>
                    <input type="range" id="show-volume-slider" min="0" max="100" value="{{ $screen->volume ?? 100 }}" style="width: 120px; cursor: pointer;">
                    <span id="show-volume-pct" style="font-weight: bold; width: 40px;">{{ $screen->volume ?? 100 }}%</span>
                    <span id="show-volume-status" style="display: none; font-size: 11px; color: #16a34a; font-weight: bold;">Saved ✓</span>
                </div>
            </dd>
            <dt>Paired</dt><dd>{{ optional($screen->paired_at)->format('d-M-Y h:i A') ?: 'Not yet' }}</dd>
        </dl>
    </section>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var controlsUrl = '{{ route("screens.controls", $screen) }}';
        var csrfToken = '{{ csrf_token() }}';
        var isPoweredOn = {{ $screen->is_powered_on ? 'true' : 'false' }};
        var isAudioOn = {{ $screen->audio_enabled ? 'true' : 'false' }};

        var powerBtn = document.getElementById('show-power-toggle');
        var powerBadge = document.getElementById('show-power-badge');
        var showOperating = @json($screen->isOperatingNow());
        function updatePowerDisplay() {
            if (powerBadge) {
                powerBadge.textContent = !isPoweredOn ? 'Manual standby' : !showOperating ? 'Sleeping (schedule)' : 'Playback ON';
                powerBadge.className = 'badge ' + (isPoweredOn && showOperating ? 'badge-active' : 'badge-danger');
            }
            if (powerBtn) powerBtn.textContent = isPoweredOn ? 'Turn OFF' : 'Turn ON';
        }
        var powerEditor = new window.PowerScheduleEditor(document.getElementById('show-power-editor'), { csrfToken: csrfToken });
        powerEditor.setScreen({
            id: @json($screen->id), controls_url: controlsUrl,
            power_schedule_enabled: @json((bool) $screen->power_schedule_enabled),
            power_on_time: @json($screen->power_on_time ?? '06:00'),
            power_off_time: @json($screen->power_off_time ?? '23:00'),
            power_schedule_timezone: @json(config('signage.timezone', config('app.timezone', 'Asia/Kolkata'))),
            is_powered_on: isPoweredOn, is_operating: showOperating,
            onSaved: function (screen) {
                isPoweredOn = screen.is_powered_on;
                showOperating = screen.is_operating;
                updatePowerDisplay();
            }
        });
        updatePowerDisplay();
        if (powerBtn) {
            powerBtn.addEventListener('click', function () {
                var nextPower = !isPoweredOn;
                powerBtn.disabled = true;
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ is_powered_on: nextPower })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    powerBtn.disabled = false;
                    if (res && res.success) {
                        isPoweredOn = nextPower;
                        showOperating = res.screen.is_operating;
                        updatePowerDisplay();
                        powerEditor.updateManualPower(@json($screen->id), isPoweredOn, showOperating);
                    }
                });
            });
        }

        var volSlider = document.getElementById('show-volume-slider');
        var volPct = document.getElementById('show-volume-pct');
        var muteBtn = document.getElementById('show-audio-mute');
        var volStatus = document.getElementById('show-volume-status');

        if (volSlider) {
            volSlider.addEventListener('input', function () {
                if (volPct) volPct.textContent = this.value + '%';
            });
            volSlider.addEventListener('change', function () {
                var newVol = parseInt(this.value, 10);
                var newAudio = newVol > 0;
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ volume: newVol, audio_enabled: newAudio })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success && volStatus) {
                        isAudioOn = newAudio;
                        if (muteBtn) muteBtn.textContent = newAudio ? '🔊' : '🔇';
                        volStatus.style.display = 'inline';
                        setTimeout(function () { volStatus.style.display = 'none'; }, 2000);
                    }
                });
            });
        }

        if (muteBtn) {
            muteBtn.addEventListener('click', function () {
                var nextAudio = !isAudioOn;
                fetch(controlsUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ audio_enabled: nextAudio })
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res && res.success) {
                        isAudioOn = nextAudio;
                        muteBtn.textContent = nextAudio ? '🔊' : '🔇';
                        if (volStatus) {
                            volStatus.style.display = 'inline';
                            setTimeout(function () { volStatus.style.display = 'none'; }, 2000);
                        }
                    }
                });
            });
        }
    });
    </script>
@endsection
