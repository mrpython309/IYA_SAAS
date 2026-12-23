@extends('layouts.admin')

@section('title', $assignment->exists ? 'Edit camera assignment' : 'Assign cameras')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
@php
    $selectedLayout = old('layout_key', $assignment->layout_key ?: 'single');
@endphp
<div class="cam-wrap" style="max-width: 980px; margin: 0 auto;">
    <div class="cam-card">
        <div class="cam-form-head">
            <div>
                <div class="cam-crumb"><a href="{{ route('camera-assignments.index') }}">Camera Assignment</a> / {{ $assignment->exists ? 'Edit' : 'New' }}</div>
                <h2>{{ $assignment->exists ? 'Edit assignment' : 'Assign cameras to a display' }}</h2>
            </div>
            <a class="cam-back" href="{{ route('camera-assignments.index') }}">Back</a>
        </div>

        <form method="POST" action="{{ $assignment->exists ? route('camera-assignments.update', $assignment) : route('camera-assignments.store') }}" class="cam-form" id="camera-assignment-form">
            @csrf
            @if ($assignment->exists) @method('PUT') @endif

            <label for="screen_id">Display <span>*</span></label>
            <select id="screen_id" name="screen_id" required>
                <option value="">Select a display</option>
                @foreach ($screens as $screen)
                    <option value="{{ $screen->id }}" @selected((string) old('screen_id', $assignment->screen_id) === (string) $screen->id)>
                        {{ $screen->screen_name }} ({{ $screen->screen_code }}){{ $takenScreens->contains($screen->id) ? ' — already assigned' : '' }}
                    </option>
                @endforeach
            </select>
            @error('screen_id') <p class="cam-error">{{ $message }}</p> @enderror

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" @selected(old('status', $assignment->status ?: 'active') === 'active')>Active</option>
                <option value="inactive" @selected(old('status', $assignment->status) === 'inactive')>Inactive</option>
            </select>

            <label>Layout</label>
            <div class="layout-choices">
                @foreach ($layouts as $key => $layout)
                    <label class="layout-choice">
                        <input type="radio" name="layout_key" value="{{ $key }}" @checked($selectedLayout === $key)>
                        <span class="layout-thumb" aria-hidden="true">
                            @foreach ($layout['zones'] as $zone)
                                <span style="left:{{ $zone['x'] }}%;top:{{ $zone['y'] }}%;width:{{ $zone['width'] }}%;height:{{ $zone['height'] }}%"></span>
                            @endforeach
                        </span>
                        <span>{{ $layout['name'] }}</span>
                    </label>
                @endforeach
            </div>
            @error('layout_key') <p class="cam-error">{{ $message }}</p> @enderror
            <p class="cam-hint">Put camera 1 and camera 2 in the same area to switch between them. Put them in different areas to show them together. Each camera has its own seconds on screen.</p>

            @error('slots') <p class="cam-error">{{ $message }}</p> @enderror

            @foreach ($layouts as $key => $layout)
                <div class="zone-panel" data-layout="{{ $key }}" @if($selectedLayout !== $key) hidden @endif>
                    @foreach ($layout['zones'] as $zone)
                        @php
                            $rows = $filledSlots[$zone['key']] ?? [['camera_id' => '', 'interval_seconds' => 15]];
                            if ($rows === []) {
                                $rows = [['camera_id' => '', 'interval_seconds' => 15]];
                            }
                        @endphp
                        <fieldset class="zone-box" data-zone="{{ $zone['key'] }}">
                            <legend>{{ $zone['name'] }}</legend>
                            <div class="slot-rows">
                                @foreach ($rows as $index => $row)
                                    <div class="slot-row">
                                        <select data-field="camera">
                                            <option value="">Select camera</option>
                                            @foreach ($cameras as $camera)
                                                <option value="{{ $camera->id }}" @selected((string) ($row['camera_id'] ?? '') === (string) $camera->id)>
                                                    {{ $camera->name }}{{ $camera->status === 'inactive' ? ' (inactive)' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <label class="interval-label">
                                            Seconds
                                            <input data-field="interval" type="number" min="3" max="3600" value="{{ $row['interval_seconds'] ?? 15 }}">
                                        </label>
                                        <button type="button" class="cam-link danger remove-slot">Remove</button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="cam-back add-slot">+ Add camera</button>
                        </fieldset>
                    @endforeach
                </div>
            @endforeach

            @if ($cameras->isEmpty())
                <p class="cam-hint">Add a camera first, then come back to assign it. <a href="{{ route('cameras.create') }}">Add camera</a></p>
            @endif

            <div class="cam-actions">
                <a href="{{ route('camera-assignments.index') }}">Cancel</a>
                <button type="submit">{{ $assignment->exists ? 'Save assignment' : 'Assign cameras' }}</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    var form = document.getElementById('camera-assignment-form');
    if (!form) return;

    function selectedLayout() {
        var chosen = form.querySelector('input[name="layout_key"]:checked');
        return chosen ? chosen.value : 'single';
    }

    function reindex(rows) {
        var zone = rows.closest('[data-zone]').getAttribute('data-zone');
        rows.querySelectorAll('.slot-row').forEach(function (row, index) {
            row.querySelector('[data-field="camera"]').name = 'slots[' + zone + '][' + index + '][camera_id]';
            row.querySelector('[data-field="interval"]').name = 'slots[' + zone + '][' + index + '][interval_seconds]';
        });
    }

    function applyLayout() {
        var layout = selectedLayout();
        form.querySelectorAll('.zone-panel').forEach(function (panel) {
            var on = panel.getAttribute('data-layout') === layout;
            panel.hidden = !on;
            panel.querySelectorAll('input, select, button').forEach(function (el) {
                el.disabled = !on;
            });
            if (on) {
                panel.querySelectorAll('.slot-rows').forEach(reindex);
            }
        });
    }

    form.querySelectorAll('input[name="layout_key"]').forEach(function (input) {
        input.addEventListener('change', applyLayout);
    });

    form.addEventListener('click', function (event) {
        var add = event.target.closest('.add-slot');
        if (add) {
            var box = add.closest('.zone-box');
            var rows = box.querySelector('.slot-rows');
            var clone = rows.querySelector('.slot-row').cloneNode(true);
            clone.querySelector('[data-field="camera"]').value = '';
            clone.querySelector('[data-field="interval"]').value = '15';
            rows.appendChild(clone);
            reindex(rows);
            return;
        }
        var remove = event.target.closest('.remove-slot');
        if (remove) {
            var row = remove.closest('.slot-row');
            var rows = row.parentElement;
            if (rows.querySelectorAll('.slot-row').length === 1) {
                row.querySelector('[data-field="camera"]').value = '';
                row.querySelector('[data-field="interval"]').value = '15';
            } else {
                row.remove();
            }
            reindex(rows);
        }
    });

    applyLayout();
})();
</script>
@endsection
