@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <section class="panel login-card">
        <img class="login-logo" src="{{ asset('images/annapoorna-logo.png') }}" alt="Annapoorna">
        <div class="login-rule"></div>
        <p class="muted">Sign in to manage screens.</p>
        @include('admin.partials.alerts')

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field">
                <label for="email">Email or Username</label>
                <input id="email" name="email" type="text" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Enter your email or username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter your password">
            </div>
            <label class="check">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>
            <div class="form-actions" style="margin-top:16px">
                <button class="btn" type="submit" style="width: 100%; justify-content: center;">Sign in</button>
            </div>
        </form>
    </section>
@endsection
