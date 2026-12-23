@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
<div class="zt-master-container">
    <div class="zt-card-pane">
        {{-- Card Header matching Application Style --}}
        <div class="zt-form-header">
            <div>
                <div class="zt-form-breadcrumb">
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <span>/</span>
                    <span>System Settings</span>
                </div>
                <h2 class="zt-form-title">Settings</h2>
            </div>
        </div>

        {{-- Form Body --}}
        <form method="POST" action="{{ route('settings.update') }}" class="zt-modern-form" id="settings-form">
            @csrf
            @method('PUT')

            {{-- SECTION 1: Organization & Connectivity --}}
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div>
                        <h3 class="zt-section-heading">Organization & Device Connectivity</h3>
                        <p class="zt-section-desc">Manage system branding and screen offline detection thresholds</p>
                    </div>
                </div>

                <div class="zt-form-grid">
                    {{-- Organization Name --}}
                    <div class="zt-form-group">
                        <label for="organization_name">Organization Name <span class="zt-required">*</span></label>
                        <input id="organization_name"
                               name="organization_name"
                               type="text"
                               class="zt-form-control @error('organization_name') is-invalid @enderror"
                               value="{{ old('organization_name', $settings['organization_name']) }}"
                               placeholder="e.g. Annapoorna"
                               required>
                        <span class="zt-input-hint">Displayed on screen headers and administrative dashboards.</span>
                        @error('organization_name') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Offline After Seconds --}}
                    <div class="zt-form-group">
                        <label for="offline_after_seconds">Offline Threshold (seconds) <span class="zt-required">*</span></label>
                        <input id="offline_after_seconds"
                               name="offline_after_seconds"
                               type="number"
                               min="5"
                               max="3600"
                               class="zt-form-control @error('offline_after_seconds') is-invalid @enderror"
                               value="{{ old('offline_after_seconds', $settings['offline_after_seconds']) }}"
                               required>
                        <span class="zt-input-hint">A display is marked offline when no heartbeat or signal arrives within this window (recommended 15s).</span>
                        @error('offline_after_seconds') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            {{-- SECTION 2: Playback & Content Defaults --}}
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div>
                        <h3 class="zt-section-heading">Screen Playback & Content Defaults</h3>
                        <p class="zt-section-desc">Configure default media timings, fallback playlists, and video playback sequence rules</p>
                    </div>
                </div>

                <div class="zt-form-grid">
                    {{-- Default Image Duration --}}
                    <div class="zt-form-group">
                        <label for="default_image_duration">Default Image Duration (seconds) <span class="zt-required">*</span></label>
                        <input id="default_image_duration"
                               name="default_image_duration"
                               type="number"
                               min="1"
                               max="600"
                               class="zt-form-control @error('default_image_duration') is-invalid @enderror"
                               value="{{ old('default_image_duration', $settings['default_image_duration']) }}"
                               required>
                        <span class="zt-input-hint">Default slide duration when images are added to playlists or assigned directly.</span>
                        @error('default_image_duration') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Default Global Playlist --}}
                    <div class="zt-form-group">
                        <label for="default_playlist_id">Default Fallback Playlist</label>
                        <div class="zt-select-wrap">
                            <select id="default_playlist_id" name="default_playlist_id" class="zt-form-control @error('default_playlist_id') is-invalid @enderror">
                                <option value="">None (Screen idle when unscheduled)</option>
                                @foreach ($playlists as $playlist)
                                    <option value="{{ $playlist->id }}" @selected((string) old('default_playlist_id', $settings['default_playlist_id']) === (string) $playlist->id)>
                                        {{ $playlist->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <span class="zt-input-hint">Used as the base always-on playlist across displays when no scheduled content is active.</span>
                        @error('default_playlist_id') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Default Video Playback Sequence Rule --}}
                    <div class="zt-form-group zt-full-width">
                        <label for="default_playback_rule">Default Video Playback Sequence Rule</label>
                        <div class="zt-select-wrap">
                            <select id="default_playback_rule" name="default_playback_rule" class="zt-form-control @error('default_playback_rule') is-invalid @enderror">
                                <option value="interleave_with_default" @selected(old('default_playback_rule', $settings['default_playback_rule']) === 'interleave_with_default')>
                                    Play New Video with Default Playlist (Continuous Cycle)
                                </option>
                                <option value="play_once_then_default" @selected(old('default_playback_rule', $settings['default_playback_rule']) === 'play_once_then_default')>
                                    Play New Video with Priority, Then Return to Default Playlist
                                </option>
                            </select>
                        </div>
                        <span class="zt-input-hint">Default behavior applied when assigning a single video while a default playlist is playing on screens.</span>
                        @error('default_playback_rule') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            {{-- SECTION 3: Storage & Upload Limits --}}
            <div class="zt-form-section">
                <div class="zt-section-title-wrap">
                    <div>
                        <h3 class="zt-section-heading">Media Upload & File Size Limits</h3>
                        <p class="zt-section-desc">Specify maximum permissible file sizes for uploaded imagery and video assets</p>
                    </div>
                </div>

                <div class="zt-form-grid">
                    {{-- Max Image MB --}}
                    <div class="zt-form-group">
                        <label for="max_image_mb">Max Image Size (MB) <span class="zt-required">*</span></label>
                        <input id="max_image_mb"
                               name="max_image_mb"
                               type="number"
                               min="0.09765625"
                               step="any"
                               max="100"
                               class="zt-form-control @error('max_image_mb') is-invalid @enderror"
                               value="{{ old('max_image_mb', $settings['max_image_mb']) }}"
                               required>
                        <span class="zt-input-hint">e.g. 5 MB. Prevents uploading oversized images that slow down screen rendering.</span>
                        @error('max_image_mb') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>

                    {{-- Max Video MB --}}
                    <div class="zt-form-group">
                        <label for="max_video_mb">Max Video Size (MB) <span class="zt-required">*</span></label>
                        <input id="max_video_mb"
                               name="max_video_mb"
                               type="number"
                               min="0.9765625"
                               step="any"
                               max="2048"
                               class="zt-form-control @error('max_video_mb') is-invalid @enderror"
                               value="{{ old('max_video_mb', $settings['max_video_mb']) }}"
                               required>
                        <span class="zt-input-hint">Set the maximum allowed video size.</span>
                        @error('max_video_mb') <span class="zt-field-error">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            {{-- Form Actions Footer --}}
            <div class="zt-form-footer">
                <a class="zt-btn-form-cancel" href="{{ route('dashboard') }}">Cancel</a>
                <button class="zt-btn-form-submit" type="submit" id="save-settings-btn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    Save Settings
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Modern Master Container */
.zt-master-container {
    padding: 0;
    width: 100%;
    max-width: 1000px;
    margin: 0 auto;
}
.zt-card-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}

/* Form Header */
.zt-form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 26px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
    flex-wrap: wrap;
    gap: 12px;
}
.zt-form-breadcrumb {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: #64748b;
    margin-bottom: 4px;
}
.zt-form-breadcrumb a {
    color: #059669;
    text-decoration: none;
    font-weight: 500;
}
.zt-form-breadcrumb a:hover {
    text-decoration: underline;
}
.zt-form-title {
    font-size: 20px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

/* Form Body & Sections */
.zt-modern-form {
    padding: 24px 26px 20px;
}
.zt-form-section {
    padding-bottom: 22px;
    margin-bottom: 22px;
    border-bottom: 1px solid #f1f5f9;
}
.zt-form-section:last-of-type {
    border-bottom: none;
    padding-bottom: 4px;
    margin-bottom: 0;
}
.zt-section-title-wrap {
    margin-bottom: 16px;
}
.zt-section-heading {
    font-size: 15px;
    font-weight: 700;
    color: #0f172a;
    margin: 0 0 3px 0;
}
.zt-section-desc {
    font-size: 12.5px;
    color: #64748b;
    margin: 0;
}

/* Form Grid & Inputs */
.zt-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px 24px;
}
@media (max-width: 768px) {
    .zt-form-grid {
        grid-template-columns: 1fr;
    }
}
.zt-full-width {
    grid-column: 1 / -1;
}
.zt-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.zt-form-group label {
    font-size: 12.5px;
    font-weight: 700;
    color: #334155;
    margin: 0;
}
.zt-required {
    color: #ef4444;
}
.zt-form-control {
    width: 100% !important;
    max-width: 100% !important;
    padding: 10px 14px !important;
    font-size: 13.5px !important;
    color: #0f172a !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 8px !important;
    outline: none !important;
    box-sizing: border-box !important;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.zt-form-control:focus {
    border-color: #059669 !important;
    box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.15) !important;
}
.zt-form-control.is-invalid {
    border-color: #ef4444 !important;
    box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
}
.zt-select-wrap {
    position: relative;
    width: 100%;
}
.zt-select-wrap select {
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    padding-right: 36px !important;
    cursor: pointer;
}
.zt-select-wrap::after {
    content: "";
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-top: 5px solid #64748b;
    pointer-events: none;
}
.zt-input-hint {
    font-size: 11.5px;
    color: #94a3b8;
    line-height: 1.4;
}
.zt-field-error {
    font-size: 11.5px;
    color: #dc2626;
    font-weight: 600;
}

/* Footer Actions */
.zt-form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    padding-top: 18px;
    margin-top: 12px;
    border-top: 1px solid #f1f5f9;
}
.zt-btn-form-cancel {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 9px 20px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
}
.zt-btn-form-cancel:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #1e293b;
}
.zt-btn-form-submit {
    background: #059669;
    border: none;
    border-radius: 8px;
    padding: 9px 24px;
    font-size: 13px;
    font-weight: 600;
    color: #ffffff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: background 0.15s ease, transform 0.1s ease;
}
.zt-btn-form-submit:hover {
    background: #047857;
}
.zt-btn-form-submit:active {
    transform: scale(0.99);
}
</style>
@endsection
