@extends('layouts.admin')

@section('title', $camera->exists ? 'Edit camera' : 'Add camera')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/camera-module.css') }}?v={{ file_exists(public_path('css/camera-module.css')) ? filemtime(public_path('css/camera-module.css')) : time() }}">
@endpush

@section('content')
<div class="cam-wrap" style="max-width: 860px; margin: 0 auto;">
    <div class="cam-card">
        <div class="cam-form-head">
            <div>
                <div class="cam-crumb"><a href="{{ route('cameras.index') }}">Cameras</a> / {{ $camera->exists ? 'Edit' : 'Add' }}</div>
                <h2>{{ $camera->exists ? 'Edit '.$camera->name : 'Add camera' }}</h2>
            </div>
            <a class="cam-back" href="{{ route('cameras.index') }}">Back</a>
        </div>

        <form method="POST" action="{{ $camera->exists ? route('cameras.update', $camera) : route('cameras.store') }}" class="cam-form" autocomplete="off">
            @csrf
            @if ($camera->exists) @method('PUT') @endif

            <label for="name">Camera name <span>*</span></label>
            <input id="name" name="name" value="{{ old('name', $camera->name) }}" placeholder="Kitchen" required>
            @error('name') <p class="cam-error">{{ $message }}</p> @enderror

            <label for="rtsp_url">RTSP URL <span>*</span></label>
            <input id="rtsp_url" name="rtsp_url" value="{{ old('rtsp_url', $camera->rtsp_url) }}" placeholder="rtsp://user:password@192.168.1.50:554/Streaming/Channels/102" required spellcheck="false">
            <p class="cam-hint">Paste the address from the NVR. Use the sub stream when the TV will show the camera all day. The password stays on this server.</p>
            @error('rtsp_url') <p class="cam-error">{{ $message }}</p> @enderror

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" @selected(old('status', $camera->status ?: 'active') === 'active')>Active</option>
                <option value="inactive" @selected(old('status', $camera->status) === 'inactive')>Inactive</option>
            </select>

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3" placeholder="Counter camera, channel 2">{{ old('notes', $camera->notes) }}</textarea>
            @error('notes') <p class="cam-error">{{ $message }}</p> @enderror
            <p class="cam-hint">Save the camera here. Put it on a display from Camera Assignment, where you can add more than one camera, a layout, and a switch time.</p>

            <div class="cam-actions">
                <a href="{{ route('cameras.index') }}">Cancel</a>
                <button type="submit">{{ $camera->exists ? 'Save camera' : 'Add camera' }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
