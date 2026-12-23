@extends('layouts.admin')

@section('title', $branch->exists ? 'Edit Branch' : 'Add Branch')

@section('content')
<div class="zt-master-container" style="max-width: 860px; margin: 0 auto;">
    <div class="zt-card-pane">
        {{-- Card Header --}}
        <div class="zt-form-header">
            <div>
                <div class="zt-form-breadcrumb">
                    <a href="{{ route('branches.index') }}">Branches</a>
                    <span>/</span>
                    <span>{{ $branch->exists ? 'Edit' : 'Create' }}</span>
                </div>
                <h2 class="zt-form-title">{{ $branch->exists ? 'Edit Branch: ' . $branch->branch_name : 'Create New Branch' }}</h2>
            </div>
            <a href="{{ route('branches.index') }}" class="zt-btn-back">
                ✕ Back to Branches
            </a>
        </div>

        {{-- Form Body --}}
        <form method="POST" action="{{ $branch->exists ? route('branches.update', $branch) : route('branches.store') }}" class="zt-modern-form">
            @csrf
            @if ($branch->exists) @method('PUT') @endif

            <div class="zt-form-grid">
                {{-- Zone Select --}}
                <div class="zt-form-group">
                    <label for="zone_id">Zone</label>
                    <select id="zone_id" name="zone_id" class="zt-form-control">
                        <option value="">No Zone (Unassigned)</option>
                        @foreach ($zones as $zone)
                            <option value="{{ $zone->id }}" @selected((string) old('zone_id', $branch->zone_id ?? request('zone_id')) === (string) $zone->id)>
                                {{ $zone->zone_name }} ({{ $zone->zone_code }})
                            </option>
                        @endforeach
                    </select>
                    @error('zone_id') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Branch Code --}}
                <div class="zt-form-group">
                    <label for="branch_code">Branch Code <span class="zt-required">*</span></label>
                    <input id="branch_code" name="branch_code" class="zt-form-control" value="{{ old('branch_code', $branch->branch_code) }}" placeholder="e.g. BR001" required>
                    @error('branch_code') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Branch Name --}}
                <div class="zt-form-group zt-col-full">
                    <label for="branch_name">Branch Name <span class="zt-required">*</span></label>
                    <input id="branch_name" name="branch_name" class="zt-form-control" value="{{ old('branch_name', $branch->branch_name) }}" placeholder="e.g. Downtown Central" required>
                    @error('branch_name') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- City --}}
                <div class="zt-form-group">
                    <label for="city">City</label>
                    <input id="city" name="city" class="zt-form-control" value="{{ old('city', $branch->city) }}" placeholder="City">
                    @error('city') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- State --}}
                <div class="zt-form-group">
                    <label for="state">State</label>
                    <input id="state" name="state" class="zt-form-control" value="{{ old('state', $branch->state) }}" placeholder="State">
                    @error('state') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Contact Number --}}
                <div class="zt-form-group">
                    <label for="contact_number">Contact Number</label>
                    <input id="contact_number" name="contact_number" class="zt-form-control" value="{{ old('contact_number', $branch->contact_number) }}" placeholder="10-digit number" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" title="Enter a 10-digit contact number" autocomplete="tel" oninput="this.value=this.value.replace(/\D/g,'').slice(0,10)">
                    @error('contact_number') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Status --}}
                <div class="zt-form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="zt-form-control">
                        <option value="active" @selected(old('status', $branch->status ?: 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $branch->status) === 'inactive')>Inactive</option>
                    </select>
                    @error('status') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>

                {{-- Address --}}
                <div class="zt-form-group zt-col-full">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" class="zt-form-control" rows="3" placeholder="Full street address">{{ old('address', $branch->address) }}</textarea>
                    @error('address') <span class="zt-field-error">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Form Footer Actions --}}
            <div class="zt-form-footer">
                <a href="{{ route('branches.index') }}" class="zt-btn-form-cancel">Cancel</a>
                <button type="submit" class="zt-btn-form-submit">
                    {{ $branch->exists ? 'Save Changes' : 'Create Branch' }}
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
