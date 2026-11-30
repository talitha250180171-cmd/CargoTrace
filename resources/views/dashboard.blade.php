@extends('layouts.cargotrace')

@section('title', 'Dashboard - CargoTrace')

@section('content')
@php
    $stats = $dashboard['stats'];
    $rates = $dashboard['rates'];
    $charts = $dashboard['charts'];
    $lists = $dashboard['lists'];
    $scenario = $dashboard['scenario'];
@endphp

<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">CargoTrace Dashboard</h1>
        <p class="text-sm text-slate-600 mt-1">
            Selamat datang, <span class="font-semibold text-slate-900">{{ $user->name }}</span>
            <span class="ml-1 inline-flex items-center rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                {{ $user->role->label() }}
            </span>
            &middot;
            @if($user->isCustomer())
                Menampilkan ringkasan pengiriman milik akun Anda.
            @else
                Menampilkan ringkasan seluruh pengiriman operasional.
            @endif
        </p>
    </div>

    <a href="{{ route('shipments.index') }}"
       class="bg-slate-900 text-white text-sm font-medium px-4 py-2 rounded hover:bg-slate-800">
        Lihat Semua Shipments
    </a>
</div>

{{-- Primary Shipment & Exception Counts --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="bg-white rounded shadow-sm p-4 border-l-4 border-slate-700">
        <p class="text-xs text-slate-500 uppercase font-semibold">Total Shipments</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['total_shipments'] }}</p>
    </div>

    <div class="bg-white rounded shadow-sm p-4 border-l-4 border-blue-600">
        <p class="text-xs text-slate-500 uppercase font-semibold">In Transit</p>
        <p class="text-2xl font-bold text-blue-700 mt-1">{{ $stats['in_transit_shipments'] }}</p>
    </div>

    <div class="bg-white rounded shadow-sm p-4 border-l-4 border-green-600">
        <p class="text-xs text-slate-500 uppercase font-semibold">Delivered</p>
        <p class="text-2xl font-bold text-green-700 mt-1">{{ $stats['delivered_shipments'] }}</p>
    </div>

    <div class="bg-white rounded shadow-sm p-4 border-l-4 border-red-600">
        <p class="text-xs text-slate-500 uppercase font-semibold">Delayed</p>
        <p class="text-2xl font-bold text-red-700 mt-1">{{ $stats['delayed_shipments'] }}</p>
        <p class="text-xs text-slate-500 mt-1">
            {{ $stats['threshold_delayed_shipments'] }} melebihi batas {{ $scenario['delay_threshold_hours'] }} jam
        </p>
    </div>

    <div class="bg-white rounded shadow-sm p-4 border-l-4 border-amber-500">
        <p class="text-xs text-slate-500 uppercase font-semibold">Open Exceptions</p>
        <p class="text-2xl font-bold text-amber-700 mt-1">{{ $stats['open_exceptions'] }}</p>
    </div>
</div>

{{-- Rates & Provisional Scenario KPI --}}
<div class="grid md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded shadow-sm p-4">
        <p class="text-xs text-slate-500 uppercase font-semibold">Delay Rate</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($rates['delay_rate'], 1) }}%</p>
        <p class="text-xs text-slate-500 mt-1">Persentase shipment terlambat dari total shipment.</p>
    </div>

    <div class="bg-white rounded shadow-sm p-4">
        <p class="text-xs text-slate-500 uppercase font-semibold">Exception Rate</p>
        <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($rates['exception_rate'], 1) }}%</p>
        <p class="text-xs text-slate-500 mt-1">Persentase shipment yang memiliki riwayat exception.</p>
    </div>

    <div class="bg-white rounded shadow-sm p-4">
        <p class="text-xs text-slate-500 uppercase font-semibold">
            KPI: {{ ucfirst($scenario['kpi_name']) }}
        </p>
        <p class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($rates['on_time_delivery_rate'], 1) }}%</p>
        <p class="text-xs text-slate-500 mt-1">
            Rute fokus: {{ $scenario['route_focus'] }} &middot; Exception utama: {{ $scenario['main_exception'] }}
        </p>
    </div>
</div>

{{-- Charts (Chart.js) --}}
<div class="grid md:grid-cols-2 gap-6 mb-6">
    <div class="bg-white rounded shadow-sm p-5">
        <h2 class="font-bold text-lg text-slate-900 mb-3">Shipments by Status</h2>
        @if($stats['total_shipments'] > 0)
            <div class="h-64">
                <canvas id="shipmentsByStatusChart"></canvas>
            </div>
        @else
            <p class="text-sm text-slate-500 py-10 text-center">Belum ada data shipment untuk ditampilkan di grafik status.</p>
        @endif
    </div>

    <div class="bg-white rounded shadow-sm p-5">
        <h2 class="font-bold text-lg text-slate-900 mb-3">Shipments by Carrier</h2>
        @if(count($charts['by_carrier']['labels']) > 0)
            <div class="h-64">
                <canvas id="shipmentsByCarrierChart"></canvas>
            </div>
        @else
            <p class="text-sm text-slate-500 py-10 text-center">Belum ada data carrier untuk ditampilkan di grafik.</p>
        @endif
    </div>
</div>

{{-- Recent Shipments, Delayed Shipments & Open Exceptions --}}
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-lg text-slate-900">Recent Shipments</h2>
            <a href="{{ route('shipments.index') }}" class="text-xs text-blue-600 hover:underline">Semua</a>
        </div>

        <div class="divide-y text-sm">
            @forelse($lists['recent_shipments'] as $shipment)
                <div class="py-3 flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('shipments.show', $shipment->id) }}"
                           class="font-semibold text-blue-600 hover:underline">
                            {{ $shipment->shipment_number }}
                        </a>
                        <p class="text-xs text-slate-500">
                            {{ $shipment->origin?->city }} &rarr; {{ $shipment->destination?->city }}
                            &middot; {{ $shipment->carrier?->name }}
                        </p>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">
                        {{ $shipment->current_status?->value }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">Belum ada shipment.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-lg text-slate-900">Delayed Shipments</h2>
            <a href="{{ route('shipments.index', ['is_delayed' => '1']) }}" class="text-xs text-blue-600 hover:underline">Filter Delayed</a>
        </div>

        <div class="divide-y text-sm">
            @forelse($lists['delayed_shipments'] as $shipment)
                <div class="py-3 flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('shipments.show', $shipment->id) }}"
                           class="font-semibold text-blue-600 hover:underline">
                            {{ $shipment->shipment_number }}
                        </a>
                        <p class="text-xs text-slate-500">
                            {{ $shipment->carrier?->name }} &middot; {{ number_format((float) $shipment->delay_hours, 2) }} jam
                        </p>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded bg-red-100 text-red-700 font-semibold">
                        {{ $shipment->delay_severity?->value ?? 'DELAYED' }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">Tidak ada shipment yang terlambat.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-lg text-slate-900">Open Exceptions</h2>
        </div>

        <div class="divide-y text-sm">
            @forelse($lists['open_exceptions'] as $exception)
                <div class="py-3 flex items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('shipments.exceptions.index', $exception->shipment_id) }}"
                           class="font-semibold text-blue-600 hover:underline">
                            {{ $exception->shipment?->shipment_number ?? ('Shipment #' . $exception->shipment_id) }}
                        </a>
                        <p class="text-xs text-slate-600">{{ $exception->type?->value }} &middot; {{ $exception->severity?->value }}</p>
                        <p class="text-xs text-slate-400">{{ $exception->detected_at?->format('d M Y H:i') }}</p>
                    </div>
                    <span class="text-xs px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">
                        {{ $exception->status?->value }}
                    </span>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-4">Tidak ada open exception.</p>
            @endforelse
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.Chart === 'undefined') {
            return;
        }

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
                        backgroundColor: ['#64748b', '#0284c7', '#6366f1', '#2563eb', '#16a34a', '#dc2626'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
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
                        backgroundColor: ['#1e293b', '#2563eb', '#0d9488', '#d97706', '#dc2626', '#7c3aed'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }
    });
</script>
@endsection
