<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'CargoTrace') }} — Enterprise Logistics Visibility</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif

    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-[#F6F4FB] via-white to-purple-50 text-slate-900 antialiased flex flex-col">
    <header class="bg-[#1B1035] border-b border-purple-900/50 text-white">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#E5C76B] to-[#B8923A] text-[#1A0F33] flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <span class="font-bold text-lg text-white tracking-tight">CargoTrace</span>
            </a>

            @if (Route::has('login'))
                <nav class="flex items-center gap-3">
                    @auth
                        <a href="{{ url('/dashboard') }}"
                           class="rounded-xl bg-gradient-to-r from-[#E5C76B] to-[#C8A145] px-4 py-2 text-sm font-semibold text-[#1A0F33] hover:brightness-105 shadow-sm transition-all">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="px-3.5 py-2 text-sm font-medium text-purple-100/85 hover:text-white transition-colors">
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="rounded-xl bg-gradient-to-r from-[#E5C76B] to-[#C8A145] px-4 py-2 text-sm font-semibold text-[#1A0F33] hover:brightness-105 shadow-sm transition-all">
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            @endif
        </div>
    </header>

    <main class="flex-1 flex items-center">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 grid lg:grid-cols-2 gap-12 items-center">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-[#241447] px-3.5 py-1 text-xs font-semibold text-[#E7CA7E] mb-5">
                    Enterprise Shipment Visibility &amp; Tracking
                </span>
                <h1 class="text-4xl sm:text-5xl font-extrabold tracking-tight text-slate-900 leading-tight mb-5">
                    Track every shipment with <span class="text-[#4C1D95]">clarity &amp; control</span>.
                </h1>
                <p class="text-base text-slate-600 leading-relaxed mb-8">
                    CargoTrace centralizes shipment lifecycle tracking, interactive route mapping, deterministic ETA delay monitoring, and operational exception resolution in one unified workspace.
                </p>

                <div class="flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}"
                           class="rounded-xl bg-[#241447] px-5 py-3 text-sm font-semibold text-white hover:bg-[#311C5E] shadow-sm transition-colors ring-1 ring-[#D8B765]/40">
                            Open Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="rounded-xl bg-[#241447] px-5 py-3 text-sm font-semibold text-white hover:bg-[#311C5E] shadow-sm transition-colors ring-1 ring-[#D8B765]/40">
                            Sign In to Workspace
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                               class="rounded-xl border border-purple-200 bg-white px-5 py-3 text-sm font-semibold text-[#241447] hover:border-[#D8B765] transition-colors">
                                Create Customer Account
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-[#4C1D95] flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-900 mb-1">Append-Only Timeline</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Chronological tracking events with validated status transitions.</p>
                </div>

                <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-[#4C1D95] flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-900 mb-1">Deterministic ETA</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Automatic delay hours calculation and severity classification.</p>
                </div>

                <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-[#4C1D95] flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-900 mb-1">Interactive Maps</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Leaflet &amp; OpenStreetMap route visualization from real database coordinates.</p>
                </div>

                <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 text-[#4C1D95] flex items-center justify-center mb-3">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <h3 class="font-semibold text-slate-900 mb-1">Role-Based Access</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">Strict server-side isolation for Admin, Operator, and Customer roles.</p>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
