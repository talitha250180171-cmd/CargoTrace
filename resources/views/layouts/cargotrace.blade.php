<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace') — CargoTrace</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    @stack('styles')

    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif; }
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-track { background: transparent; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(229, 199, 107, 0.25); border-radius: 9999px; }
    </style>
</head>
<body class="bg-[#F6F4FB] text-slate-800 min-h-screen antialiased overflow-x-hidden">
@php
    $currentUser = auth()->user();
    $initials = collect(explode(' ', trim((string) $currentUser?->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'CT';
@endphp

<div class="min-h-screen lg:h-screen lg:overflow-hidden flex">
    {{-- Mobile Backdrop --}}
    <div id="sidebar-backdrop"
         class="fixed inset-0 z-40 bg-[#150C2A]/65 backdrop-blur-sm hidden lg:hidden"
         onclick="toggleSidebar(false)"></div>

    {{-- Fixed Full-Height Midnight Purple Sidebar (Desktop) / Responsive Drawer (Mobile) --}}
    <aside id="app-sidebar"
           aria-label="Primary Navigation"
           class="fixed inset-y-0 left-0 z-50 w-72 h-screen lg:static lg:h-full shrink-0 bg-gradient-to-b from-[#1B1035] via-[#180E30] to-[#150C2A] text-slate-200 border-r border-purple-900/40 flex flex-col transform -translate-x-full transition-transform duration-200 ease-in-out lg:translate-x-0 shadow-2xl lg:shadow-none">

        {{-- Brand Logo Header (Fixed at Top of Sidebar) --}}
        <div class="h-16 px-5 shrink-0 flex items-center justify-between border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-[#E5C76B] to-[#B8923A] text-[#150C2A] flex items-center justify-center shadow-md shadow-black/30 ring-1 ring-[#F5E1A4]/40">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <div class="text-base font-bold tracking-tight text-white group-hover:text-[#E5C76B] transition-colors">
                        CargoTrace
                    </div>
                    <div class="text-[10px] font-semibold text-[#E5C76B]/90 tracking-[0.14em] uppercase leading-none mt-0.5">
                        Enterprise Logistics
                    </div>
                </div>
            </a>

            <button type="button" onclick="toggleSidebar(false)"
                    class="lg:hidden p-2 rounded-lg text-purple-200/75 hover:text-white hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-[#E5C76B]/50"
                    aria-label="Close navigation menu">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        {{-- Scrollable Sidebar Navigation --}}
        <nav class="flex-1 overflow-y-auto sidebar-scroll px-3.5 py-5 space-y-6">
            {{-- Overview --}}
            <div>
                <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-purple-300/60">Overview</p>
                <div class="space-y-1">
                    @php $isDashboard = request()->routeIs('dashboard'); @endphp
                    <a href="{{ route('dashboard') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isDashboard ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ $isDashboard ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Dashboard</span>
                        @if($isDashboard)
                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                        @endif
                    </a>
                </div>
            </div>

            {{-- Operations --}}
            <div>
                <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-purple-300/60">Operations</p>
                <div class="space-y-1">
                    @php $isShipments = request()->routeIs('shipments.*'); @endphp
                    <a href="{{ route('shipments.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isShipments ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ $isShipments ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1"/>
                        </svg>
                        <span>Shipments</span>
                        @if($isShipments)
                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                        @endif
                    </a>

                    @php $isNotifications = request()->routeIs('notifications.*'); @endphp
                    <a href="{{ route('notifications.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isNotifications ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0 {{ $isNotifications ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span>Notifications</span>
                        @if($isNotifications)
                            <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                        @endif
                    </a>

                    @if($currentUser && ($currentUser->isAdmin() || $currentUser->isOperator()))
                        @php $isExceptions = request()->routeIs('exceptions.*', 'shipments.exceptions.*'); @endphp
                        <a href="{{ route('exceptions.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isExceptions ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isExceptions ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Exceptions</span>
                            @if($isExceptions)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>

            {{-- Master Data (Admin & Operator) --}}
            @if($currentUser && ($currentUser->isAdmin() || $currentUser->isOperator()))
                <div>
                    <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-purple-300/60">Master Data</p>
                    <div class="space-y-1">
                        @php $isCarriers = request()->routeIs('carriers.*', 'admin.carriers.*'); @endphp
                        <a href="{{ route('carriers.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isCarriers ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isCarriers ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                            <span>Carriers</span>
                            @if($isCarriers)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                            @endif
                        </a>

                        @php $isLocations = request()->routeIs('locations.*', 'admin.locations.*'); @endphp
                        <a href="{{ route('locations.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isLocations ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isLocations ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span>Locations</span>
                            @if($isLocations)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                            @endif
                        </a>
                    </div>
                </div>
            @endif

            {{-- Administration (Admin only) --}}
            @if($currentUser && $currentUser->isAdmin())
                <div>
                    <p class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.15em] text-purple-300/60">Administration</p>
                    <div class="space-y-1">
                        @php $isUsers = request()->routeIs('admin.users.*'); @endphp
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isUsers ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isUsers ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Users</span>
                            @if($isUsers)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                            @endif
                        </a>

                        @php $isAuditLogs = request()->routeIs('admin.audit-logs.*'); @endphp
                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all {{ $isAuditLogs ? 'bg-white/10 text-white font-semibold ring-1 ring-[#E5C76B]/50 shadow-sm' : 'text-purple-100/75 hover:bg-white/5 hover:text-white' }}">
                            <svg class="w-4 h-4 shrink-0 {{ $isAuditLogs ? 'text-[#E5C76B]' : 'text-purple-300/70' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Audit Logs</span>
                            @if($isAuditLogs)
                                <span class="ml-auto w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
                            @endif
                        </a>
                    </div>
                </div>
            @endif
        </nav>

        {{-- Profile Section Pinned to Bottom of Sidebar --}}
        @if($currentUser)
            <div class="shrink-0 mt-auto p-4 border-t border-white/10 bg-[#150C2A]">
                <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5 ring-1 ring-white/10">
                    <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#E5C76B] to-[#B8923A] text-[#150C2A] font-bold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-white truncate">{{ $currentUser->name }}</p>
                        <p class="text-[11px] text-[#E5C76B] font-medium truncate">{{ $currentUser->role->label() }}</p>
                    </div>
                </div>
            </div>
        @endif
    </aside>

    {{-- Independently Scrollable Main Content Column --}}
    <div class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-y-auto">
        {{-- Sticky Top Header --}}
        <header class="h-16 bg-white/95 backdrop-blur-sm border-b border-purple-100 sticky top-0 z-20 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 shrink-0 shadow-sm">
            <div class="flex items-center gap-2.5 sm:gap-3 flex-1 min-w-0">
                <button type="button"
                        id="mobile-menu-btn"
                        onclick="toggleSidebar(true)"
                        aria-controls="app-sidebar"
                        aria-expanded="false"
                        aria-label="Open navigation menu"
                        class="lg:hidden p-2 rounded-xl border border-purple-100 bg-[#F8F6FC] text-[#1B1035] hover:bg-purple-100/70 focus:outline-none focus:ring-2 focus:ring-purple-500/30 shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="hidden xl:block shrink-0">
                    <span class="block text-[10px] font-bold uppercase tracking-[0.14em] text-purple-400">Workspace</span>
                    <h2 class="text-sm font-bold text-slate-900 leading-tight">@yield('title', 'CargoTrace')</h2>
                </div>

                {{-- Responsive Header Search Bar -> Shipments Search --}}
                <form method="GET" action="{{ route('shipments.index') }}" class="flex-1 max-w-md min-w-0 xl:ml-4">
                    <div class="relative">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Search shipments or cargo..."
                               aria-label="Search shipments or cargo"
                               class="w-full rounded-xl border border-purple-100 bg-[#F8F6FC] pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none transition-all">
                    </div>
                </form>
            </div>

            @if($currentUser)
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <a href="{{ route('notifications.index') }}"
                       class="p-2 rounded-xl border border-purple-100 bg-[#F8F6FC] text-slate-600 hover:text-[#1B1035] hover:border-[#E5C76B] hover:bg-purple-50 transition-colors"
                       aria-label="Notifications"
                       title="Notifications">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </a>

                    <div class="hidden md:flex items-center gap-2 rounded-xl border border-purple-100 bg-[#F8F6FC] px-3 py-1.5">
                        <span class="text-xs font-semibold text-slate-800 max-w-[140px] truncate">{{ $currentUser->name }}</span>
                        <span class="rounded-full bg-[#1B1035] px-2.5 py-0.5 text-[10px] font-semibold text-[#E5C76B]">
                            {{ $currentUser->role->label() }}
                        </span>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 transition-colors"
                                aria-label="Logout">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                </div>
            @endif
        </header>

        {{-- Page Body --}}
        <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-7">
            @if(session('success'))
                <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/95 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 rounded-2xl border border-rose-200 bg-rose-50/95 px-4 py-3.5 text-sm text-rose-800 shadow-sm">
                    <div class="font-semibold mb-1">Please review the following errors:</div>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="border-t border-purple-100 bg-white/80 px-6 py-4 text-center text-xs text-slate-400 shrink-0">
            CargoTrace Enterprise Logistics Visibility Platform &copy; {{ date('Y') }}
        </footer>
    </div>
</div>

<script>
    function toggleSidebar(open) {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        const menuBtn = document.getElementById('mobile-menu-btn');
        if (!sidebar || !backdrop) return;

        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            if (menuBtn) menuBtn.setAttribute('aria-expanded', 'true');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            if (menuBtn) menuBtn.setAttribute('aria-expanded', 'false');
        }
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            toggleSidebar(false);
        }
    });
</script>
@stack('scripts')
</body>
</html>
