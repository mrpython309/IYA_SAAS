<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ file_exists(public_path('css/admin.css')) ? filemtime(public_path('css/admin.css')) : time() }}">
    @stack('head')
</head>
<body>
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img class="brand-logo" src="{{ asset('images/annapoorna-logo.png') }}" alt="{{ \App\Support\SettingsStore::get('organization_name', 'Annapoorna') }}">
        </div>
        <nav class="menu">
            @include('layouts.partials.menu')
        </nav>
    </aside>
    <div class="workspace">
        <header class="topbar">
            <button type="button" class="nav-toggle" data-nav-toggle aria-controls="sidebar" aria-expanded="false">Menu</button>
            <h1>@yield('title')</h1>
            <div style="margin-left: auto; display: flex; align-items: center; gap: 14px;">
                <a class="topbar-settings" href="{{ route('settings.edit') }}" title="Settings" style="color: #64748b; display: flex; align-items: center; text-decoration: none; padding: 6px; border-radius: 6px; transition: background 0.15s, color 0.15s;" onmouseover="this.style.color='#059669'; this.style.background='#ecfdf5';" onmouseout="this.style.color='#64748b'; this.style.background='transparent';">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </a>

                {{-- User Profile Dropdown Button & Card --}}
                <div class="user-profile-menu-wrap" style="position: relative;">
                    <button type="button" id="user-profile-toggle-btn" style="background: none; border: none; padding: 0; cursor: pointer; display: flex; align-items: center; gap: 8px; border-radius: 9999px; outline: none;" title="{{ auth()->user()->name }}">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: #ecfdf5; color: #047857; font-weight: 750; font-size: 16px; display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; box-shadow: 0 1px 3px rgba(5, 150, 105, 0.15); transition: transform 0.15s, box-shadow 0.15s;">
                            {{ strtoupper(substr(auth()->user()->name ?? 'N', 0, 1)) }}
                        </div>
                    </button>

                    <div id="user-profile-dropdown" style="display: none; position: absolute; right: 0; top: calc(100% + 10px); width: 280px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1); z-index: 1000; overflow: hidden;">
                        <div style="padding: 16px; border-bottom: 1px solid #f1f5f9; display: flex; align-items: center; gap: 12px;">
                            <div style="width: 44px; height: 44px; border-radius: 50%; background: #ecfdf5; color: #047857; font-weight: 750; font-size: 18px; display: flex; align-items: center; justify-content: center; border: 2px solid #a7f3d0; flex-shrink: 0;">
                                {{ strtoupper(substr(auth()->user()->name ?? 'N', 0, 1)) }}
                            </div>
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 700; font-size: 14px; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ auth()->user()->name }}</div>
                                <div style="font-size: 12px; color: #64748b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px;">{{ auth()->user()->email }}</div>
                            </div>
                        </div>

                        <div style="padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;">
                                <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                {{ auth()->user()->role?->name ?? 'User' }}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0;">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: #10b981;"></span>
                                {{ ucfirst(auth()->user()->status ?? 'Active') }}
                            </span>
                        </div>

                        <div style="padding: 6px;">
                            <a href="{{ route('settings.edit') }}" style="display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 6px; font-size: 13px; color: #334155; text-decoration: none; transition: background 0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='transparent'">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                                <span>Settings</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}" style="margin: 0;">
                                @csrf
                                <button type="submit" style="width: 100%; display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 6px; font-size: 13px; color: #dc2626; background: none; border: none; cursor: pointer; text-align: left; transition: background 0.15s;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='transparent'">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                    <span>Log out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        <main class="content">
            @include('admin.partials.alerts')
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/admin.js') }}?v={{ file_exists(public_path('js/admin.js')) ? filemtime(public_path('js/admin.js')) : time() }}"></script>
<script>
(function () {
    // 1. Sidebar menu scroll persistence
    var menuNav = document.querySelector('.sidebar .menu');
    if (menuNav) {
        var savedScroll = sessionStorage.getItem('anpor_sidebar_scroll');
        if (savedScroll !== null) {
            menuNav.scrollTop = parseInt(savedScroll, 10);
        }
        var saveScroll = function () {
            sessionStorage.setItem('anpor_sidebar_scroll', menuNav.scrollTop);
        };
        menuNav.addEventListener('scroll', saveScroll, { passive: true });
        window.addEventListener('beforeunload', saveScroll);
    }

    // 2. Profile dropdown toggle & click-outside close
    var profileBtn = document.getElementById('user-profile-toggle-btn');
    var profileDropdown = document.getElementById('user-profile-dropdown');
    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = profileDropdown.style.display === 'block';
            profileDropdown.style.display = isOpen ? 'none' : 'block';
        });
        document.addEventListener('click', function (e) {
            if (!profileDropdown.contains(e.target) && e.target !== profileBtn) {
                profileDropdown.style.display = 'none';
            }
        });
    }
})();
</script>
@stack('scripts')
</body>
</html>
