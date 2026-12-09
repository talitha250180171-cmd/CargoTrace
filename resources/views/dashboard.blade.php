@extends('layouts.cargotrace')

@section('title', 'Dashboard')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
@php
    $stats = $dashboard['stats'];
    $rates = $dashboard['rates'];
    $charts = $dashboard['charts'];
    $lists = $dashboard['lists'];
    $scenario = $dashboard['scenario'];
    $mapShipments = $dashboard['map_shipments'] ?? [];
@endphp

{{-- Premium Enterprise Announcement Banner --}}
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#1B1035] via-[#2C1859] to-[#42237C] text-white p-6 sm:p-7 mb-7 shadow-md ring-1 ring-[#D8B765]/30">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-[#D8B765]/10 blur-2xl pointer-events-none"></div>
    <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="space-y-2 max-w-2xl">
            <div class="inline-flex items-center gap-2 rounded-full bg-[#D8B765]/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-[#F0D78C] ring-1 ring-[#D8B765]/35">
                <span class="w-1.5 h-1.5 rounded-full bg-[#E7CA7E]"></span>
                <span>{{ $user->isCustomer() ? 'Customer Visibility Portal' : 'Operations Command Center' }}</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight">
                Welcome back, {{ $user->name }}
            </h1>

            <p class="text-sm text-purple-100/85 leading-relaxed">
                @if($user->isCustomer())
                    Monitor your account's shipment status, arrival estimates, and latest route checkpoints.
                @else
                    Centralized operational overview for <span class="font-semibold text-[#F0D78C]">{{ $scenario['route_focus'] }}</span>
                    with a <span class="font-semibold text-white">{{ $scenario['delay_threshold_hours'] }}h</span> delay alert threshold.
                @endif
            </p>

            <div class="flex flex-wrap items-center gap-3 pt-1 text-xs text-purple-100/90">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1">
                    <span class="text-[#E7CA7E] font-semibold">KPI:</span> {{ ucfirst($scenario['kpi_name']) }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-2.5 py-1">
                    <span class="text-[#E7CA7E] font-semibold">Primary Exception:</span> {{ $scenario['main_exception'] }}
                </span>
                @if($stats['open_exceptions'] > 0 || $stats['threshold_delayed_shipments'] > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-amber-400/20 px-2.5 py-1 text-amber-200 ring-1 ring-amber-300/30">
                        {{ $stats['threshold_delayed_shipments'] }} delayed &ge; {{ $scenario['delay_threshold_hours'] }}h &middot; {{ $stats['open_exceptions'] }} open exceptions
                    </span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 shrink-0">
            @can('create', App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#E5C76B] to-[#C8A145] px-4 py-2.5 text-sm font-bold text-[#1A0F33] hover:brightness-105 shadow-sm transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>New Shipment</span>
                </a>
            @endcan

            <a href="{{ route('shipments.index') }}"
               class="inline-flex items-center gap-2 rounded-xl bg-white/12 px-4 py-2.5 text-sm font-semibold text-white hover:bg-white/20 ring-1 ring-white/20 transition-colors">
                <span>All Shipments</span>
            </a>
        </div>
    </div>
</div>

{{-- Primary KPI Statistic Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Shipments</p>
            <span class="w-9 h-9 rounded-xl bg-purple-50 text-[#4C1D95] flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-slate-900 mt-3">{{ $stats['total_shipments'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Total recorded shipments</p>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">In Transit</p>
            <span class="w-9 h-9 rounded-xl bg-violet-50 text-violet-700 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-violet-700 mt-3">{{ $stats['in_transit_shipments'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Currently in transit</p>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Delivered</p>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-emerald-700 mt-3">{{ $stats['delivered_shipments'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Completed deliveries</p>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Delayed</p>
            <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-rose-600 mt-3">{{ $stats['delayed_shipments'] }}</p>
        <p class="text-xs text-slate-500 mt-1">
            {{ $stats['threshold_delayed_shipments'] }} exceeding {{ $scenario['delay_threshold_hours'] }}h threshold
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Open Exceptions</p>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </span>
        </div>
        <p class="text-3xl font-extrabold text-amber-600 mt-3">{{ $stats['open_exceptions'] }}</p>
        <p class="text-xs text-slate-400 mt-1">Awaiting resolution</p>
    </div>
</div>

{{-- Logistics Overview Map + Quick Insights --}}
<div class="grid lg:grid-cols-12 gap-6 mb-6">
    {{-- Map 1: Logistics Overview Map (7 cols) --}}
    <div class="lg:col-span-7 bg-white rounded-2xl border border-purple-100 p-6 shadow-sm flex flex-col">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Logistics Overview Map</h2>
                <p class="text-xs text-slate-500">Route visualization from stored origin, destination, and latest tracking checkpoints</p>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#4C1D95]"></span> Origin
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Destination
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#C8A145]"></span> Latest Checkpoint
                </span>
            </div>
        </div>

        @if(count($mapShipments) > 0)
            <div id="logisticsOverviewMap" class="w-full h-80 rounded-xl border border-purple-100 z-10 overflow-hidden bg-slate-50"></div>
        @else
            <div class="flex-1 min-h-80 rounded-xl border border-dashed border-purple-200 bg-[#F9F7FD] flex flex-col items-center justify-center p-8 text-center">
                <div class="w-11 h-11 rounded-2xl bg-purple-100 text-[#4C1D95] flex items-center justify-center mb-3">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-800">No shipment coordinates available to display on the map</p>
                <p class="text-xs text-slate-500 mt-1 max-w-sm">Add locations and shipments to display routes automatically on this map.</p>
            </div>
        @endif
    </div>

    {{-- Quick Insights (5 cols) --}}
    <div class="lg:col-span-5 flex flex-col gap-4">
        <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
            <div class="flex items-center justify-between mb-1.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                    KPI: {{ ucfirst($scenario['kpi_name']) }}
                </p>
                <span class="rounded-full bg-[#241447] px-2.5 py-0.5 text-[10px] font-semibold text-[#E7CA7E]">
                    On-Time Target
                </span>
            </div>
            <div class="flex items-baseline justify-between gap-2">
                <p class="text-3xl font-extrabold text-[#4C1D95]">{{ number_format($rates['on_time_delivery_rate'], 1) }}%</p>
                <span class="text-xs text-slate-500">{{ $stats['delivered_shipments'] }} delivered shipments</span>
            </div>
            <div class="mt-3 h-2 rounded-full bg-purple-100 overflow-hidden">
                <div class="h-full rounded-full bg-gradient-to-r from-[#4C1D95] to-[#D8B765]"
                     style="width: {{ min(100, max(0, $rates['on_time_delivery_rate'])) }}%"></div>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Delay Rate</p>
                <p class="text-2xl font-extrabold text-rose-600 mt-2">{{ number_format($rates['delay_rate'], 1) }}%</p>
                <p class="text-[11px] text-slate-500 mt-1">Of total shipments</p>
            </div>

            <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Exception Rate</p>
                <p class="text-2xl font-extrabold text-amber-600 mt-2">{{ number_format($rates['exception_rate'], 1) }}%</p>
                <p class="text-[11px] text-slate-500 mt-1">Shipments with exceptions</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm flex-1">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Shipments by Status</h2>
            @if($stats['total_shipments'] > 0)
                <div class="h-44">
                    <canvas id="shipmentsByStatusChart"></canvas>
                </div>
            @else
                <p class="text-xs text-slate-500 py-10 text-center bg-[#F9F7FD] rounded-xl border border-dashed border-purple-200">
                    No shipment data available for the status chart.
                </p>
            @endif
        </div>
    </div>
</div>

{{-- Carrier Distribution + Operational Lists --}}
<div class="grid lg:grid-cols-12 gap-6 mb-6">
    <div class="lg:col-span-4 bg-white rounded-2xl border border-purple-100 p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-1">Shipments by Carrier</h2>
        <p class="text-xs text-slate-500 mb-4">Shipment share by carrier</p>
        @if(count($charts['by_carrier']['labels']) > 0)
            <div class="h-60">
                <canvas id="shipmentsByCarrierChart"></canvas>
            </div>
        @else
            <p class="text-sm text-slate-500 py-12 text-center bg-[#F9F7FD] rounded-xl border border-dashed border-purple-200">
                No carrier data available for the chart.
            </p>
        @endif
    </div>

    <div class="lg:col-span-8 grid md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-slate-900">Delayed Shipments</h2>
                <a href="{{ route('shipments.index', ['is_delayed' => '1']) }}"
                   class="text-xs font-semibold text-[#5B21B6] hover:underline">
                    Filter Delayed
                </a>
            </div>

            <div class="divide-y divide-slate-100 text-sm flex-1">
                @forelse($lists['delayed_shipments'] as $shipment)
                    <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('shipments.show', $shipment->id) }}"
                               class="font-semibold text-[#4C1D95] hover:underline">
                                {{ $shipment->shipment_number }}
                            </a>
                            <p class="text-xs text-slate-500 truncate mt-0.5">
                                {{ $shipment->carrier?->name }} &middot; {{ number_format((float) $shipment->delay_hours, 2) }} hrs
                            </p>
                        </div>
                        <span class="shrink-0 text-[11px] px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold ring-1 ring-rose-200/70">
                            {{ $shipment->delay_severity?->value ?? 'DELAYED' }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-8 text-center">No delayed shipments.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-purple-100 p-5 shadow-sm flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-slate-900">Open Exceptions</h2>
                @if($user->isAdmin() || $user->isOperator())
                    <a href="{{ route('exceptions.index', ['status' => 'OPEN']) }}"
                       class="text-xs font-semibold text-[#5B21B6] hover:underline">
                        View All
                    </a>
                @endif
            </div>

            <div class="divide-y divide-slate-100 text-sm flex-1">
                @forelse($lists['open_exceptions'] as $exception)
                    <div class="py-3 first:pt-0 last:pb-0 flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('shipments.exceptions.index', $exception->shipment_id) }}"
                               class="font-semibold text-[#4C1D95] hover:underline">
                                {{ $exception->shipment?->shipment_number ?? ('Shipment #' . $exception->shipment_id) }}
                            </a>
                            <p class="text-xs text-slate-600 truncate mt-0.5">{{ $exception->type?->value }} &middot; {{ $exception->severity?->value }}</p>
                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $exception->detected_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="shrink-0 text-[11px] px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold ring-1 ring-amber-200/70">
                            {{ $exception->status?->value }}
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-slate-500 py-8 text-center">No open exceptions.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modern Recent Shipments Table --}}
<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="px-6 py-4 border-b border-purple-100/70 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Recent Shipments</h2>
            <p class="text-xs text-slate-500">Latest 5 shipments visible to your account</p>
        </div>
        <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-[#5B21B6] hover:underline">
            View All Shipments &rarr;
        </a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-6 py-3.5">Tracking Number</th>
                    <th class="px-6 py-3.5">Route</th>
                    <th class="px-6 py-3.5">Carrier</th>
                    <th class="px-6 py-3.5">Status</th>
                    <th class="px-6 py-3.5">Estimated Arrival</th>
                    <th class="px-6 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($lists['recent_shipments'] as $shipment)
                    <tr class="hover:bg-purple-50/40 transition-colors">
                        <td class="px-6 py-3.5 font-semibold text-[#4C1D95] whitespace-nowrap">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="hover:underline">
                                {{ $shipment->shipment_number }}
                            </a>
                        </td>
                        <td class="px-6 py-3.5 text-slate-700">
                            {{ $shipment->origin?->city ?? '-' }} &rarr; {{ $shipment->destination?->city ?? '-' }}
                        </td>
                        <td class="px-6 py-3.5 text-slate-600">{{ $shipment->carrier?->name ?? '-' }}</td>
                        <td class="px-6 py-3.5">
                            <span class="inline-flex items-center rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-semibold text-[#4C1D95] ring-1 ring-purple-200/70">
                                {{ $shipment->current_status?->value }}
                            </span>
                        </td>
                        <td class="px-6 py-3.5 text-slate-600 whitespace-nowrap">
                            {{ ($shipment->estimated_arrival ?? $shipment->expected_arrival)?->format('d M Y H:i') ?? '-' }}
                        </td>
                        <td class="px-6 py-3.5 text-right">
                            <a href="{{ route('shipments.show', $shipment->id) }}"
                               class="inline-flex items-center rounded-lg bg-purple-50 px-3 py-1 text-xs font-semibold text-[#4C1D95] hover:bg-purple-100">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-slate-500">No shipments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.Chart !== 'undefined') {
            const statusData = @json($charts['by_status']);
            const statusCanvas = document.getElementById('shipmentsByStatusChart');
            if (statusCanvas) {
                new Chart(statusCanvas, {
                    type: 'bar',
                    data: {
                        labels: statusData.labels,
                        datasets: [{
                            label: 'Shipments',
                            data: statusData.counts,
                            backgroundColor: ['#94a3b8', '#7c3aed', '#5b21b6', '#241447', '#059669', '#e11d48'],
                            borderRadius: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f3effa' } }
                        }
                    }
                });
            }

            const carrierData = @json($charts['by_carrier']);
            const carrierCanvas = document.getElementById('shipmentsByCarrierChart');
            if (carrierCanvas) {
                new Chart(carrierCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: carrierData.labels,
                        datasets: [{
                            data: carrierData.counts,
                            backgroundColor: ['#241447', '#5b21b6', '#8b5cf6', '#c8a145', '#0d9488', '#d97706'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } }
                        }
                    }
                });
            }
        }

        const mapShipments = @json($mapShipments);
        const mapContainer = document.getElementById('logisticsOverviewMap');
        if (mapContainer && mapShipments.length > 0 && typeof window.L !== 'undefined') {
            const map = L.map(mapContainer);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            const bounds = [];

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');

            mapShipments.forEach((s) => {
                const originLatLng = [s.origin.lat, s.origin.lng];
                const destLatLng = [s.destination.lat, s.destination.lng];
                bounds.push(originLatLng, destLatLng);

                const routePoints = [originLatLng];
                if (s.latest_point) {
                    routePoints.push([s.latest_point.lat, s.latest_point.lng]);
                    bounds.push([s.latest_point.lat, s.latest_point.lng]);
                }
                routePoints.push(destLatLng);

                L.polyline(routePoints, {
                    color: s.is_delayed ? '#e11d48' : '#5b21b6',
                    weight: 2.5,
                    opacity: 0.75,
                    dashArray: s.status === 'DELIVERED' ? null : '6, 6'
                }).addTo(map);

                L.circleMarker(originLatLng, {
                    radius: 6,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: '#4c1d95',
                    fillOpacity: 1
                }).bindPopup(
                    `<strong>${escapeHtml(s.shipment_number)}</strong><br>` +
                    `Origin: ${escapeHtml(s.origin.name)} (${escapeHtml(s.origin.city)})<br>` +
                    `Status: ${escapeHtml(s.status)}<br>` +
                    `<a href="${escapeHtml(s.url)}" style="color:#4c1d95;font-weight:600;">View Details</a>`
                ).addTo(map);

                L.circleMarker(destLatLng, {
                    radius: 6,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: '#059669',
                    fillOpacity: 1
                }).bindPopup(
                    `<strong>${escapeHtml(s.shipment_number)}</strong><br>` +
                    `Destination: ${escapeHtml(s.destination.name)} (${escapeHtml(s.destination.city)})<br>` +
                    `Status: ${escapeHtml(s.status)}<br>` +
                    `<a href="${escapeHtml(s.url)}" style="color:#4c1d95;font-weight:600;">View Details</a>`
                ).addTo(map);

                if (s.latest_point) {
                    L.circleMarker([s.latest_point.lat, s.latest_point.lng], {
                        radius: 7,
                        color: '#241447',
                        weight: 2,
                        fillColor: s.latest_point.is_exception ? '#e11d48' : '#e5c76b',
                        fillOpacity: 1
                    }).bindPopup(
                        `<strong>${escapeHtml(s.shipment_number)}</strong><br>` +
                        `Latest Checkpoint: ${escapeHtml(s.latest_point.location_name)}<br>` +
                        `Event: ${escapeHtml(s.latest_point.event_type)} (${escapeHtml(s.latest_point.occurred_at)})<br>` +
                        `<a href="${escapeHtml(s.url)}" style="color:#4c1d95;font-weight:600;">View Details</a>`
                    ).addTo(map);
                }
            });

            if (bounds.length > 0) {
                map.fitBounds(bounds, { padding: [30, 30] });
            }
        }
    });
</script>
@endpush
