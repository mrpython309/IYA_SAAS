@extends('layouts.admin')

@section('title', $requireSchedule ? 'New schedule' : 'Publish content')

@section('content')
    <form class="panel" method="POST" action="{{ route('assignments.store') }}">
        @csrf
        @if ($requireSchedule)
            <input type="hidden" name="require_schedule" value="1">
        @endif

        <div class="field">
            <label>Apply to</label>
            @foreach (['screen' => 'This screen', 'screens' => 'Selected screens', 'branch' => 'Entire branch', 'zone' => 'Entire zone'] as $value => $label)
                <label class="check">
                    <input type="radio" name="scope" value="{{ $value }}" data-scope @checked(old('scope', 'screen') === $value)>
                    {{ $label }}
                </label>
            @endforeach
        </div>

        <div class="form-grid">
            <div class="field" id="field-zone">
                <label for="zone_id">Zone</label>
                <select id="zone_id" name="zone_id" data-branches-url="{{ route('options.branches') }}">
                    <option value="">All Zones (Broadcast to all zones)</option>
                    @foreach ($zones as $zone)
                        <option value="{{ $zone->id }}" @selected((string) old('zone_id', request('zone_id')) === (string) $zone->id)>{{ $zone->zone_name }} ({{ $zone->zone_code }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field" id="field-branch">
                <label for="branch_id">Branch <span id="branch-star" style="color: #ef4444; display: none;">*</span></label>
                <select id="branch_id" name="branch_id" data-screens-url="{{ route('options.screens') }}">
                    <option value="">All Branches (Broadcast to all branches)</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) old('branch_id', request('branch_id')) === (string) $branch->id)>{{ $branch->branch_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" id="field-screen">
                <label for="screen_id">Display / Screen</label>
                <select id="screen_id" name="screen_id" data-selected="{{ old('screen_id', request('screen_id')) }}">
                    <option value="">Select a branch first</option>
                </select>
            </div>
            <div class="field" id="field-screens" hidden>
                <label for="screen_ids">Displays / Screens</label>
                <select id="screen_ids" name="screen_ids[]" multiple size="6" data-selected="{{ implode(',', (array) old('screen_ids', [])) }}">
                </select>
                <div class="help">Hold Ctrl to select more than one display.</div>
            </div>
            <div class="field">
                <label for="playlist_id">Playlist</label>
                <select id="playlist_id" name="playlist_id">
                    <option value="">Select a playlist</option>
                    @foreach ($playlists as $playlist)
                        <option value="{{ $playlist->id }}" @selected((string) old('playlist_id') === (string) $playlist->id)>{{ $playlist->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="media_id">Or a single file</label>
                <select id="media_id" name="media_id">
                    <option value="">Select media</option>
                    @foreach ($media as $file)
                        <option value="{{ $file->id }}" @selected((string) old('media_id') === (string) $file->id)>{{ $file->name }} ({{ $file->type }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="image_duration">Image duration (seconds)</label>
                <input id="image_duration" name="image_duration" type="number" min="1" value="{{ old('image_duration') }}">
                <div class="help">Used when publishing a single image. Leave blank for the default.</div>
            </div>
            <div class="field" id="field-playback-rule">
                <label for="playback_rule">Playback Sequence & Priority Rule</label>
                <select id="playback_rule" name="playback_rule">
                    <option value="interleave_with_default" @selected(old('playback_rule', 'interleave_with_default') === 'interleave_with_default')>
                        🔄 Play Assigned Media with Default Playlist (Continuous Cycle)
                    </option>
                    <option value="play_once_then_default" @selected(old('playback_rule') === 'play_once_then_default')>
                        ⚡ Play Video with Priority, Then Return to Default Playlist
                    </option>
                    <option value="override" @selected(old('playback_rule') === 'override')>
                        ⏹️ Override / Replace Default Playlist
                    </option>
                </select>
            </div>
            <div class="field">
                <label for="schedule_name">Schedule name</label>
                <input id="schedule_name" name="schedule_name" value="{{ old('schedule_name') }}" placeholder="Breakfast promotion">
            </div>
            <div class="field">
                <label for="start_date">Start date</label>
                <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}">
            </div>
            <div class="field">
                <label for="end_date">End date</label>
                <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}">
            </div>
            <div class="field">
                <label for="start_time">Start time</label>
                <input id="start_time" name="start_time" type="time" value="{{ old('start_time') }}">
            </div>
            <div class="field">
                <label for="end_time">End time</label>
                <input id="end_time" name="end_time" type="time" value="{{ old('end_time') }}">
            </div>
        </div>
        <div class="form-actions">
            <a class="btn secondary" href="{{ $requireSchedule ? route('schedules.index') : route('assignments.index') }}">Cancel</a>
            <button class="btn" type="submit">Publish</button>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var zoneSelect = document.getElementById('zone_id');
        var branchSelect = document.getElementById('branch_id');
        var screenSelect = document.getElementById('screen_id');
        var screensSelect = document.getElementById('screen_ids');
        var branchField = document.getElementById('field-branch');
        var screenField = document.getElementById('field-screen');
        var screensField = document.getElementById('field-screens');
        var branchStar = document.getElementById('branch-star');

        function fillSelect(select, rows, defaultLabel, valueKey, textFn) {
            if (!select) return;
            select.innerHTML = '<option value="">' + defaultLabel + '</option>';
            rows.forEach(function (r) {
                var opt = document.createElement('option');
                opt.value = r[valueKey || 'id'];
                opt.textContent = textFn ? textFn(r) : (r.name || r.title);
                select.appendChild(opt);
            });
        }

        function loadBranches(zoneId, cb) {
            if (!branchSelect) return;
            if (!zoneId) {
                fillSelect(branchSelect, [], 'Select a zone first');
                fillSelect(screenSelect, [], 'Select a branch first');
                if (cb) cb([]);
                return;
            }
            var url = (zoneSelect.getAttribute('data-branches-url') || '{{ route("options.branches") }}') + '?zone_id=' + encodeURIComponent(zoneId);
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (rows) {
                    fillSelect(branchSelect, rows, 'Select a branch', 'id', function (r) {
                        return r.branch_name + ' (' + r.branch_code + ')';
                    });
                    if (cb) cb(rows);
                }).catch(function () { if (cb) cb([]); });
        }

        function loadScreens(branchId, cb) {
            if (!screenSelect) return;
            if (!branchId) {
                fillSelect(screenSelect, [], 'Select a branch first');
                if (screensSelect) screensSelect.innerHTML = '';
                if (cb) cb([]);
                return;
            }
            var url = (branchSelect.getAttribute('data-screens-url') || '{{ route("options.screens") }}') + '?branch_id=' + encodeURIComponent(branchId);
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { return res.json(); })
                .then(function (rows) {
                    fillSelect(screenSelect, rows, 'Select a display / screen', 'id', function (r) {
                        return r.screen_code + ' — ' + r.screen_name;
                    });
                    if (screensSelect) {
                        screensSelect.innerHTML = '';
                        rows.forEach(function (r) {
                            var opt = document.createElement('option');
                            opt.value = r.id;
                            opt.textContent = r.screen_code + ' — ' + r.screen_name;
                            screensSelect.appendChild(opt);
                        });
                    }
                    if (cb) cb(rows);
                }).catch(function () { if (cb) cb([]); });
        }

        if (zoneSelect) {
            zoneSelect.addEventListener('change', function () {
                loadBranches(zoneSelect.value);
                fillSelect(screenSelect, [], 'Select a branch first');
            });
        }

        if (branchSelect) {
            branchSelect.addEventListener('change', function () {
                loadScreens(branchSelect.value);
            });
        }

        var zoneField = document.getElementById('field-zone');

        function syncScope() {
            var selected = document.querySelector('[data-scope]:checked');
            if (!selected) return;
            var scope = selected.value;

            if (zoneField) zoneField.hidden = (scope === 'branch');
            if (branchField) branchField.hidden = (scope === 'zone');
            if (branchStar) branchStar.style.display = 'none';
            if (screenField) screenField.hidden = (scope !== 'screen');
            if (screensField) screensField.hidden = (scope !== 'screens');
        }

        document.querySelectorAll('[data-scope]').forEach(function (r) {
            r.addEventListener('change', syncScope);
        });

        syncScope();
    });
    </script>
@endsection
