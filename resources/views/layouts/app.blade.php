<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CargoTrace')</title>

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
<body class="min-h-screen bg-[#F6F4FB] text-slate-900 antialiased overflow-x-hidden">
<div class="min-h-screen grid lg:grid-cols-12">

    {{-- Left Brand & Logistics Visual Panel --}}
    <div class="lg:col-span-6 xl:col-span-6 relative overflow-hidden bg-gradient-to-br from-[#1B1035] via-[#190F32] to-[#150C2A] text-white px-6 py-10 sm:px-12 lg:px-14 lg:py-14 flex flex-col justify-between">
        {{-- Decorative Background Glows & Grid --}}
        <div class="absolute -top-24 -left-20 w-72 h-72 rounded-full bg-purple-600/20 blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-16 w-80 h-80 rounded-full bg-[#E5C76B]/10 blur-3xl pointer-events-none"></div>

        {{-- Brand Logo --}}
        <div class="relative z-10 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 group">
                <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-[#E5C76B] to-[#B8923A] text-[#150C2A] flex items-center justify-center shadow-lg shadow-black/30 ring-1 ring-[#F5E1A4]/40">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
                <div>
                    <div class="text-lg font-bold tracking-tight text-white group-hover:text-[#E5C76B] transition-colors">CargoTrace</div>
                    <div class="text-[11px] font-semibold uppercase tracking-[0.15em] text-[#E5C76B]/90">Enterprise Logistics Platform</div>
                </div>
            </a>

            <a href="{{ route('home') }}" class="text-xs font-semibold text-purple-200/80 hover:text-[#E5C76B] transition-colors">
                Back to Home
            </a>
        </div>

        {{-- Logistics Illustration & Copy --}}
        <div class="relative z-10 my-10 lg:my-0 space-y-6">
            {{-- Custom SVG Logistics Route & Container Illustration --}}
            <div class="rounded-2xl border border-white/10 bg-white/5 p-5 sm:p-6 backdrop-blur-sm max-w-lg">
                <svg viewBox="0 0 420 155" class="w-full h-auto" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <defs>
                        <linearGradient id="routeGold" x1="0" y1="0" x2="420" y2="0" gradientUnits="userSpaceOnUse">
                            <stop offset="0%" stop-color="#8B5CF6"/>
                            <stop offset="50%" stop-color="#E5C76B"/>
                            <stop offset="100%" stop-color="#34D399"/>
                        </linearGradient>
                    </defs>
                    <g opacity="0.18" stroke="#C4B5FD" stroke-width="1">
                        <line x1="20" y1="30" x2="400" y2="30"/>
                        <line x1="20" y1="75" x2="400" y2="75"/>
                        <line x1="20" y1="120" x2="400" y2="120"/>
                        <line x1="70" y1="15" x2="70" y2="140"/>
                        <line x1="210" y1="15" x2="210" y2="140"/>
                        <line x1="350" y1="15" x2="350" y2="140"/>
                    </g>
                    <path d="M52 108 C 120 35, 190 35, 225 78 S 315 115, 368 48" stroke="url(#routeGold)" stroke-width="3" stroke-dasharray="6 6" stroke-linecap="round"/>
                    <circle cx="52" cy="108" r="9" fill="#4C1D95" stroke="#FFFFFF" stroke-width="2.5"/>
                    <circle cx="225" cy="78" r="10" fill="#E5C76B" stroke="#150C2A" stroke-width="2.5"/>
                    <circle cx="368" cy="48" r="9" fill="#10B981" stroke="#FFFFFF" stroke-width="2.5"/>
                    <rect x="28" y="122" width="76" height="20" rx="6" fill="#2A1952" stroke="#E5C76B" stroke-opacity="0.35"/>
                    <text x="66" y="135" text-anchor="middle" fill="#E5C76B" font-size="9" font-weight="700" font-family="sans-serif">ORIGIN HUB</text>
                    <rect x="179" y="94" width="92" height="20" rx="6" fill="#2A1952" stroke="#E5C76B" stroke-opacity="0.5"/>
                    <text x="225" y="107" text-anchor="middle" fill="#FFFFFF" font-size="9" font-weight="700" font-family="sans-serif">CHECKPOINT</text>
                    <rect x="316" y="16" width="84" height="20" rx="6" fill="#064E3B" stroke="#34D399" stroke-opacity="0.5"/>
                    <text x="358" y="29" text-anchor="middle" fill="#A7F3D0" font-size="9" font-weight="700" font-family="sans-serif">DELIVERY</text>
                </svg>
            </div>

            <div class="max-w-lg space-y-3">
                <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                    End-to-End Shipment Visibility Across Every Corridor.
                </h2>
                <p class="text-sm text-purple-100/80 leading-relaxed">
                    Monitor global cargo milestones, evaluate deterministic arrival delays, and coordinate operational exceptions with role-enforced governance.
                </p>
            </div>

            {{-- Feature Highlights --}}
            <div class="grid sm:grid-cols-3 gap-3 max-w-lg pt-1">
                <div class="rounded-xl bg-white/5 border border-white/10 p-3.5">
                    <div class="text-xs font-bold text-[#E5C76B]">Append-Only</div>
                    <p class="text-[11px] text-purple-100/75 mt-1">Immutable chronological shipment event timeline.</p>
                </div>
                <div class="rounded-xl bg-white/5 border border-white/10 p-3.5">
                    <div class="text-xs font-bold text-[#E5C76B]">ETA &amp; Severity</div>
                    <p class="text-[11px] text-purple-100/75 mt-1">Configurable delay alerts and deterministic scoring.</p>
                </div>
                <div class="rounded-xl bg-white/5 border border-white/10 p-3.5">
                    <div class="text-xs font-bold text-[#E5C76B]">Route Maps</div>
                    <p class="text-[11px] text-purple-100/75 mt-1">Interactive Leaflet route views from real coordinates.</p>
                </div>
            </div>
        </div>

        <div class="relative z-10 text-xs text-purple-200/60">
            CargoTrace Enterprise Logistics Visibility &copy; {{ date('Y') }}
        </div>
    </div>

    {{-- Right Authentication Form Panel --}}
    <div class="lg:col-span-6 xl:col-span-6 flex items-center justify-center px-5 py-10 sm:px-10 bg-gradient-to-br from-[#F6F4FB] via-white to-purple-50/60">
        <div class="w-full max-w-md">
            @if ($errors->any())
                <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700 shadow-sm">
                    <div class="font-semibold mb-1">Please check your input:</div>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        const showIcon = btn.querySelector('[data-eye-show]');
        const hideIcon = btn.querySelector('[data-eye-hide]');
        if (showIcon && hideIcon) {
            showIcon.classList.toggle('hidden', isPassword);
            hideIcon.classList.toggle('hidden', !isPassword);
        }
    }
</script>
</body>
</html>
