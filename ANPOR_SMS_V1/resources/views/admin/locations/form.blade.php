@extends('layouts.admin')

@section('title', $location->exists ? 'Edit Location' : 'Add Location')

@section('content')
<div class="zt-master-container" style="max-width: 860px; margin: 0 auto;">
    <div class="zt-card-pane">
        {{-- Card Header --}}
        <div class="zt-form-header">
            <div>
                <div class="zt-form-breadcrumb">
                    <a href="{{ route('locations.index') }}">Locations</a>
                    <span>/</span>
                    <span>{{ $location->exists ? 'Edit' : 'Create' }}</span>
                </div>
                <h2 class="zt-form-title">{{ $location->exists ? 'Edit Location: ' . $location->location_name : 'Create New Location' }}</h2>
            </div>
            <a href="{{ route('locations.index') }}" class="zt-btn-back">
                ✕ Back to Locations
            </a>
        </div>

        {{-- Form Body --}}
        <form method="POST" action="{{ $location->exists ? route('locations.update', $location) : route('locations.store') }}" class="zt-modern-form">
            @csrf
            @if ($location->exists) @method('PUT') @endif

            <div class="zt-form-grid">
                {{-- Branch Select --}}
                <div class="zt-form-group zt-col-full">
                    <label for="branch_id">Branch <span class="zt-required">*</span></label>
                    <select id="branch_id" name="branch_id" class="zt-form-control" required>
                        <option value="">Select a branch</option>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $location->branch_id ?? request('branch_id')) === (string) $branch->id)>
                                {{ $branch->branch_name }} ({{ $branch->branch_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('branch_id') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Location Code --}}
                <div class="zt-form-group">
                    <label for="location_code">Location Code <span class="zt-required">*</span></label>
                    <input id="location_code" name="location_code" class="zt-form-control" value="{{ old('location_code', $location->location_code) }}" placeholder="e.g. LOC001" required>
                    @error('location_code') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Location Name --}}
                <div class="zt-form-group">
                    <label for="location_name">Location Name <span class="zt-required">*</span></label>
                    <input id="location_name" name="location_name" class="zt-form-control" value="{{ old('location_name', $location->location_name) }}" placeholder="e.g. Reception Lobby" required>
                    @error('location_name') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Status --}}
                <div class="zt-form-group zt-col-full">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="zt-form-control">
                        <option value="active" @selected(old('status', $location->status ?: 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $location->status) === 'inactive')>Inactive</option>
                    </select>
                    @error('status') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Description --}}
                <div class="zt-form-group zt-col-full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="zt-form-control" rows="3" placeholder="Optional notes or details about this location">{{ old('description', $location->description) }}</textarea>
                    @error('description') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Form Footer Actions --}}
            <div class="zt-form-footer">
                <a href="{{ route('locations.index') }}" class="zt-btn-form-cancel">Cancel</a>
                <button type="submit" class="zt-btn-form-submit">
                    {{ $location->exists ? 'Save Changes' : 'Create Location' }}
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.zt-card-pane {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}
.zt-form-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 24px;
    background: #ffffff;
    border-bottom: 1px solid #e2e8f0;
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
.zt-form-title {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}
.zt-btn-back {
    font-size: 12.5px;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    padding: 6px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    background: #f8fafc;
    transition: all 0.12s;
}
.zt-btn-back:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.zt-modern-form {
    padding: 24px;
}
.zt-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px 20px;
}
.zt-col-full {
    grid-column: span 2;
}
.zt-form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.zt-form-group label {
    font-size: 12px;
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
    padding: 9px 12px !important;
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
.zt-field-error {
    font-size: 11.5px;
    color: #dc2626;
    margin-top: 2px;
}
.zt-form-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 28px;
    padding-top: 20px;
    border-top: 1px solid #e2e8f0;
}
.zt-btn-form-cancel {
    padding: 8px 18px;
    font-size: 13px;
    font-weight: 600;
    color: #475569;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    text-decoration: none;
    transition: background 0.12s;
}
.zt-btn-form-cancel:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.zt-btn-form-submit {
    padding: 8px 22px;
    font-size: 13px;
    font-weight: 700;
    color: #ffffff;
    background: #059669;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.15s;
}
.zt-btn-form-submit:hover {
    background: #047857;
}
@media (max-width: 640px) {
    .zt-form-grid {
        grid-template-columns: 1fr;
    }
    .zt-col-full {
        grid-column: span 1;
    }
}
</style>
@endsection
