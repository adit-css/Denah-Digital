<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Digital School Map')
    </title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="app-admin-body bg-gray-100 text-gray-800 @yield('body-class')">

    {{-- =========================
         NAVBAR
    ========================= --}}
    
    <nav class="app-admin-nav sticky top-0 z-[100] border-b border-slate-200/80 shadow-sm">
        <div class="app-admin-nav-inner max-w-[1500px] mx-auto px-4 sm:px-6">
            <div class="h-[68px] flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="app-admin-brand">
                    <span class="app-admin-brand-mark" aria-hidden="true">🏫</span>
                    <span class="app-admin-brand-copy">
                        <strong>Digital School Map</strong>
                        <small>Administrasi denah sekolah</small>
                    </span>
                </a>

                @auth
                    <div class="flex items-center gap-2 sm:gap-3">
                        <div class="hidden md:flex items-center gap-1">
                            <a href="{{ url('/') }}" class="app-admin-nav-link" @if(request()->routeIs('home')) aria-current="page" @endif>Lihat Denah</a>
                            @if(request()->route('map'))
                                <a href="{{ route('admin.maps.digital.index', request()->route('map')) }}" class="app-admin-nav-link" @if(request()->routeIs('admin.maps.digital.index')) aria-current="page" @endif>Digital Map</a>
                                <a href="{{ route('admin.maps.rooms.index', request()->route('map')) }}" class="app-admin-nav-link" @if(request()->routeIs('admin.maps.rooms.index')) aria-current="page" @endif>Kelola Ruangan</a>
                                <a href="{{ route('admin.maps.door-mapping.index', request()->route('map')) }}" class="app-admin-nav-link" @if(request()->routeIs('admin.maps.door-mapping.index')) aria-current="page" @endif>Pemetaan Pintu</a>
                            @endif
                            <a href="{{ route('admin.maps.index') }}" class="app-admin-nav-link" @if(request()->routeIs('admin.maps.index')) aria-current="page" @endif>Kelola Denah</a>
                        </div>
                        <details class="app-admin-mobile-nav md:hidden">
                            <summary aria-label="Buka navigasi admin" title="Navigasi">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                            </summary>
                            <div class="app-admin-mobile-nav-panel">
                                <a href="{{ url('/') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Lihat Denah</a>
                                @if(request()->route('map'))
                                    <a href="{{ route('admin.maps.digital.index', request()->route('map')) }}" @if(request()->routeIs('admin.maps.digital.index')) aria-current="page" @endif>Digital Map</a>
                                    <a href="{{ route('admin.maps.rooms.index', request()->route('map')) }}" @if(request()->routeIs('admin.maps.rooms.index')) aria-current="page" @endif>Kelola Ruangan</a>
                                    <a href="{{ route('admin.maps.door-mapping.index', request()->route('map')) }}" @if(request()->routeIs('admin.maps.door-mapping.index')) aria-current="page" @endif>Pemetaan Pintu</a>
                                @endif
                                <a href="{{ route('admin.maps.index') }}" @if(request()->routeIs('admin.maps.index')) aria-current="page" @endif>Kelola Denah</a>
                            </div>
                        </details>
                        <span class="app-admin-user hidden sm:inline-flex">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="app-admin-logout">Logout</button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    {{-- =========================
         MAIN CONTENT
    ========================= --}}
    <main class="@yield('main-class')">
        @yield('content')
    </main>

    {{-- Shared design system loads last so it overrides legacy page-specific styling. --}}
    <link rel="stylesheet" href="{{ asset('css/site-refresh.css') }}?v=20261126-03">
    <link rel="stylesheet" href="{{ asset('css/school-atlas-polish.css') }}?v=20261126-v19-blueprint-multiselect-home-polish">

    {{-- =========================
         FOOTER
    ========================= --}}
    @hasSection('hide-footer')
    @else
        <footer class="py-6 text-center text-xs text-gray-400">Digital School Map · {{ date('Y') }}</footer>
    @endif

</body>

</html>