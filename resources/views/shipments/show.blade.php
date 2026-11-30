@extends('layouts.cargotrace')

@section('title', 'Detail Shipment')

@section('content')

@php
    $thresholds = config('cargotrace.delay.severity_thresholds', []);
    $lowMax = $thresholds['low_max_hours'] ?? 6;
    $mediumMax = $thresholds['medium_max_hours'] ?? 24;

    $isDelivered = $shipment->current_status === \App\Enums\ShipmentStatus::DELIVERED;
    $isTerminal = $shipment->current_status?->isTerminal() ?? false;
    $reference = $isDelivered ? $shipment->actual_arrival : $shipment->estimated_arrival;
    $referenceLabel = $isDelivered ? 'Actual Arrival' : 'Estimated Arrival';

    $sevClass = match ($shipment->delay_severity?->value) {
        'LOW' => 'bg-yellow-100 text-yellow-800',
        'MEDIUM' => 'bg-orange-100 text-orange-800',
        'HIGH' => 'bg-red-100 text-red-800',
        default => 'bg-green-100 text-green-800',
    };

    $allowedStatuses = $shipment->current_status?->allowedTransitions() ?? [];
    $eventTypes = ['STATUS_UPDATE', 'LOADED', 'DEPARTED_PORT', 'ARRIVED_PORT', 'CUSTOMS_CLEARANCE', 'DELIVERY_ATTEMPT', 'OTHER'];
@endphp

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

{{-- ETA & Delay --}}
<div class="bg-white p-5 rounded shadow-sm mt-5">
    <h2 class="font-bold text-lg mb-4">ETA &amp; Delay</h2>

    <div class="grid md:grid-cols-4 gap-4 mb-4">
        <div>
            <p class="text-xs text-slate-500">Expected Arrival</p>
            <p class="font-semibold">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">{{ $referenceLabel }}</p>
            <p class="font-semibold">{{ $reference?->format('d M Y H:i') ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Selisih</p>
            <p class="font-semibold">{{ number_format((float) $shipment->delay_hours, 2) }} jam</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Severity</p>
            <span class="inline-block px-2 py-1 rounded text-sm font-semibold {{ $sevClass }}">
                {{ $shipment->is_delayed ? ($shipment->delay_severity?->value ?? '-') : 'ON TIME' }}
            </span>
        </div>
    </div>

    <p class="text-sm text-slate-600">
        @if(! $reference)
            Belum ada estimasi kedatangan, sehingga keterlambatan belum dapat dihitung.
        @elseif($shipment->is_delayed)
            Kedatangan ({{ strtolower($referenceLabel) }}) {{ number_format((float) $shipment->delay_hours, 2) }} jam lebih lambat dari jadwal.
            Aturan severity: LOW sampai {{ $lowMax }} jam, MEDIUM sampai {{ $mediumMax }} jam, HIGH di atas {{ $mediumMax }} jam.
        @else
            Kedatangan sesuai atau lebih cepat dari jadwal.
        @endif
    </p>

    @can('update', $shipment)
        @if(! $isTerminal)
            <form method="POST" action="{{ route('shipments.eta.update', $shipment->id) }}"
                  class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block mb-1 text-sm font-medium">Ubah Estimated Arrival</label>
                    <input type="datetime-local" name="estimated_arrival" required
                        value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}"
                        class="border rounded p-2">
                </div>

                <button class="bg-slate-800 text-white px-4 py-2 rounded">Simpan Estimasi</button>
            </form>
        @endif
    @endcan
</div>

{{-- Tracking timeline --}}
<div class="bg-white p-5 rounded shadow-sm mt-5">
    <h2 class="font-bold text-lg mb-4">Tracking Timeline</h2>

    @forelse($shipment->trackingEvents as $event)
        <div class="border-l-2 {{ $event->is_exception ? 'border-red-500' : 'border-blue-500' }} pl-4 pb-5 ml-2">
            <p class="font-semibold">
                {{ $event->event_type }}
                @if($event->is_exception)
                    <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded ml-1">EXCEPTION</span>
                @endif
            </p>
            <p class="text-sm text-slate-600">
                {{ $event->status?->value ?? '-' }}
                @if($event->location)
                    &middot; {{ $event->location->name }}
                @endif
            </p>
            <p class="text-sm">{{ $event->description }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $event->occurred_at?->format('d M Y H:i') }}</p>
        </div>
    @empty
        <p class="text-slate-500">Belum ada tracking event.</p>
    @endforelse
</div>

{{-- Add tracking event (admin and operator only) --}}
@can('create', App\Models\TrackingEvent::class)
    @php $locations = \App\Models\Location::orderBy('name')->get(); @endphp

    <div class="bg-white p-5 rounded shadow-sm mt-5">
        <h2 class="font-bold text-lg mb-4">Tambah Tracking Event</h2>

        <form method="POST" action="{{ route('shipments.tracking.store', $shipment->id) }}">
            @csrf

            <div class="grid md:grid-cols-2 gap-4">

                <div>
                    <label class="block mb-1 font-medium">Tipe Event</label>
                    <select name="event_type" required class="w-full border rounded p-2">
                        @foreach($eventTypes as $type)
                            <option value="{{ $type }}" @selected(old('event_type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1 font-medium">Ubah Status (opsional)</label>
                    <select name="status" class="w-full border rounded p-2">
                        <option value="">(Tanpa perubahan status)</option>
                        @foreach($allowedStatuses as $next)
                            <option value="{{ $next->value }}" @selected(old('status') === $next->value)>
                                {{ $next->value }}
                            </option>
                        @endforeach
                    </select>
                    @if($isTerminal)
                        <p class="text-xs text-slate-500 mt-1">Status terminal, tidak bisa diubah lagi.</p>
                    @endif
                </div>

                <div>
                    <label class="block mb-1 font-medium">Lokasi</label>
                    <select name="location_id" class="w-full border rounded p-2">
                        <option value="">(Tidak ada)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected((string) old('location_id') === (string) $loc->id)>
                                {{ $loc->name }} - {{ $loc->city }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1 font-medium">Waktu Kejadian</label>
                    <input type="datetime-local" name="occurred_at" required
                        value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}"
                        class="w-full border rounded p-2">
                </div>

                <div class="md:col-span-2">
                    <label class="block mb-1 font-medium">Deskripsi</label>
                    <textarea name="description" required rows="3"
                        class="w-full border rounded p-2">{{ old('description') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <input type="hidden" name="is_exception" value="0">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_exception" value="1" @checked(old('is_exception'))>
                        Tandai sebagai exception
                    </label>
                </div>

            </div>

            <button class="bg-blue-600 text-white px-5 py-2 rounded mt-4 hover:bg-blue-700">
                Tambah Event
            </button>
        </form>
    </div>
@endcan

{{-- Exceptions --}}
<div class="bg-white p-5 rounded shadow-sm mt-5">
    <h2 class="font-bold text-lg mb-4">Shipment Exceptions</h2>
<a href="{{ route('shipments.exceptions.index', $shipment->id) }}"
   class="inline-block bg-blue-600 text-white px-4 py-2 rounded mb-4 hover:bg-blue-700">
    Kelola Exceptions
</a>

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
