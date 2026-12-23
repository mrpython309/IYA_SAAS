@extends('layouts.admin')

@section('title', $account->exists ? 'Edit user' : 'Add user')

@section('content')
    <form class="panel" method="POST" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $account->name) }}" required>
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" @unless($account->exists) required @endunless>
                @if ($account->exists)
                    <div class="help">Leave blank to keep the current password.</div>
                @endif
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password">
            </div>
            <div class="field">
                <label for="role_id">Role</label>
                <select id="role_id" name="role_id" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) old('role_id', $account->role_id) === (string) $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="active" @selected(old('status', $account->status ?: 'active') === 'active')>Active</option>
                    <option value="inactive" @selected(old('status', $account->status) === 'inactive')>Inactive</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn secondary" href="{{ route('users.index') }}">Cancel</a>
            <button class="btn" type="submit">{{ $account->exists ? 'Save changes' : 'Create user' }}</button>
        </div>
    </form>
    @if ($account->exists && auth()->id() !== $account->id)
        <form method="POST" action="{{ route('users.destroy', $account) }}" data-confirm="Delete this user?" style="margin-top:12px">
            @csrf
            @method('DELETE')
            <button class="btn danger" type="submit">Delete user</button>
        </form>
    @endif
@endsection
