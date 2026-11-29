@extends('layouts.cargotrace')

@section('title', 'Detail Shipment')

@section('content')

<div class="flex flex-wrap justify-between items-center gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Detail Shipment</h1>
        <p class="text-slate-500">{{ $shipment->shipment_number }}</p>
    </div>

    <div class="flex gap-2">
        @can('update', $shipment)
            <a href="{{ route('shipments.edit', $shipment->id) }}"
               class="bg-amber-500 text-white px-4 py-2 rounded">Edit</a>
        @endcan

        <a href="{{ route('shipments.index') }}" class="bg-slate-200 px-4 py-2 rounded">Kembali</a>
    </div>
</div>

<div class="grid md:grid-cols-2 gap-5">

    <div class="bg-white p-5 rounded shadow-sm">
        <h2 class="font-bold text-lg mb-4">Informasi Pengiriman</h2>

        <p class="mb-2"><strong>Customer:</strong> {{ $shipment->customer?->name }}</p>
        <p class="mb-2"><strong>Carrier:</strong> {{ $shipment->carrier?->name }}</p>
        <p class="mb-2"><strong>Jenis Cargo:</strong> {{ $shipment->cargo_type }}</p>
        <p class="mb-2"><strong>Berat:</strong> {{ $shipment->weight_kg }} kg</p>
        <p class="mb-2"><strong>Volume:</strong> {{ $shipment->volume_cbm }} CBM</p>
        <p class="mb-2"><strong>Status:</strong> {{ $shipment->current_status?->value }}</p>
        <p class="mb-2"><strong>Expected Arrival:</strong> {{ $shipment->expected_arrival?->format('d M Y H:i') }}</p>
        <p class="mb-2"><strong>Estimated Arrival:</strong> {{ $shipment->estimated_arrival?->format('d M Y H:i') ?? '-' }}</p>
        <p class="mb-2"><strong>Delay:</strong> {{ $shipment->is_delayed ? 'Ya' : 'Tidak' }}</p>

        @if($shipment->is_delayed)
            <p class="text-red-600">
                {{ $shipment->delay_hours }} jam ({{ $shipment->delay_severity?->value ?? '-' }})
            </p>
        @endif
    </div>

    <div class="bg-white p-5 rounded shadow-sm">
        <h2 class="font-bold text-lg mb-4">Rute Pengiriman</h2>

        <p class="mb-3">
            <strong>Origin:</strong><br>
            {{ $shipment->origin?->name }}, {{ $shipment->origin?->city }}, {{ $shipment->origin?->country }}
        </p>

        <p>
            <strong>Destination:</strong><br>
            {{ $shipment->destination?->name }}, {{ $shipment->destination?->city }}, {{ $shipment->destination?->country }}
        </p>
    </div>

</div>

<div class="bg-white p-5 rounded shadow-sm mt-5">
    <h2 class="font-bold text-lg mb-4">Tracking Timeline</h2>

    @forelse($shipment->trackingEvents as $event)
        <div class="border-l-2 {{ $event->is_exception ? 'border-red-500' : 'border-blue-500' }} pl-4 pb-5 ml-2">
            <p class="font-semibold">{{ $event->event_type }}</p>
            <p class="text-sm text-slate-600">{{ $event->status?->value ?? '-' }}</p>
            <p class="text-sm">{{ $event->description }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $event->occurred_at?->format('d M Y H:i') }}</p>
        </div>
    @empty
        <p class="text-slate-500">Belum ada tracking event.</p>
    @endforelse
</div>

<div class="bg-white p-5 rounded shadow-sm mt-5">
    <h2 class="font-bold text-lg mb-4">Shipment Exceptions</h2>

    @forelse($shipment->exceptions as $exception)
        <div class="border-b py-3">
            <p class="font-semibold">{{ $exception->type?->value }}</p>
            <p>{{ $exception->description }}</p>
            <p class="text-sm text-slate-500">Status: {{ $exception->status?->value }}</p>
        </div>
    @empty
        <p class="text-slate-500">Belum ada exception.</p>
    @endforelse
</div>

@endsection
