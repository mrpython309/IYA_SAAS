@extends('layouts.admin')

@section('title', 'Roles & Permissions')

@section('content')
    @foreach ($roles as $role)
        <section class="panel" style="margin-bottom:16px">
            <h2>{{ $role->name }}</h2>
            <p class="muted">{{ $role->description }}</p>
            <form method="POST" action="{{ route('roles.update', $role) }}">
                @csrf
                @method('PUT')
                @foreach ($permissions as $group => $items)
                    <h3 style="margin:14px 0 8px">{{ $group }}</h3>
                    <div class="filters">
                        @foreach ($items as $permission)
                            <label class="check">
                                <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                    @checked($role->slug === 'super-admin' || $role->permissions->contains('id', $permission->id))
                                    @disabled($role->slug === 'super-admin' || !auth()->user()->hasPermission('roles.manage'))>
                                {{ $permission->name }}
                            </label>
                        @endforeach
                    </div>
                @endforeach
                @if ($role->slug !== 'super-admin' && auth()->user()->hasPermission('roles.manage'))
                    <div class="form-actions" style="margin-top:12px">
                        <button class="btn" type="submit">Save permissions</button>
                    </div>
                @endif
            </form>
        </section>
    @endforeach
@endsection
