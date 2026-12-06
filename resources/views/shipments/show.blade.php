@extends('layouts.cargotrace')

@section('title', 'Detail Shipment')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')

@include('shipments.partials.weather-card')

@php
    $thresholds = config('cargotrace.delay.severity_thresholds', []);
    $lowMax = $thresholds['low_max_hours'] ?? 6;
    $mediumMax = $thresholds['medium_max_hours'] ?? 24;

    $isDelivered = $shipment->current_status === \App\Enums\ShipmentStatus::DELIVERED;
    $isTerminal = $shipment->current_status?->isTerminal() ?? false;
    $reference = $isDelivered ? $shipment->actual_arrival : $shipment->estimated_arrival;
    $referenceLabel = $isDelivered ? 'Actual Arrival' : 'Estimated Arrival';

    $sevClass = match ($shipment->delay_severity?->value) {
        'LOW' => 'bg-amber-50 text-amber-700 ring-amber-200/70',
        'MEDIUM' => 'bg-orange-50 text-orange-700 ring-orange-200/70',
        'HIGH' => 'bg-rose-50 text-rose-700 ring-rose-200/70',
        default => 'bg-emerald-50 text-emerald-700 ring-emerald-200/70',
    };

    $allowedStatuses = $shipment->current_status?->allowedTransitions() ?? [];
    $eventTypes = ['STATUS_UPDATE', 'LOADED', 'DEPARTED_PORT', 'ARRIVED_PORT', 'CUSTOMS_CLEARANCE', 'DELIVERY_ATTEMPT', 'OTHER'];

    $mapOrigin = ($shipment->origin?->latitude !== null && $shipment->origin?->longitude !== null)
        ? [
            'name' => $shipment->origin->name,
            'city' => $shipment->origin->city,
            'country' => $shipment->origin->country,
            'lat' => (float) $shipment->origin->latitude,
            'lng' => (float) $shipment->origin->longitude,
        ]
        : null;

    $mapDestination = ($shipment->destination?->latitude !== null && $shipment->destination?->longitude !== null)
        ? [
            'name' => $shipment->destination->name,
            'city' => $shipment->destination->city,
            'country' => $shipment->destination->country,
            'lat' => (float) $shipment->destination->latitude,
            'lng' => (float) $shipment->destination->longitude,
        ]
        : null;

    $mapCheckpoints = [];
    foreach ($shipment->trackingEvents as $event) {
        $lat = $event->latitude ?? $event->location?->latitude;
        $lng = $event->longitude ?? $event->location?->longitude;

        if ($lat !== null && $lng !== null) {
            $mapCheckpoints[] = [
                'lat' => (float) $lat,
                'lng' => (float) $lng,
                'event_type' => $event->event_type,
                'status' => $event->status?->value,
                'description' => $event->description,
                'location_name' => $event->location?->name ?? 'Recorded Coordinate',
                'occurred_at' => $event->occurred_at?->format('d M Y H:i'),
                'is_exception' => (bool) $event->is_exception,
            ];
        }
    }

    $trackingMapData = [
        'shipment_number' => $shipment->shipment_number,
        'status' => $shipment->current_status?->value,
        'is_delayed' => (bool) $shipment->is_delayed,
        'origin' => $mapOrigin,
        'destination' => $mapDestination,
        'checkpoints' => $mapCheckpoints,
    ];
    $hasMapCoordinates = $mapOrigin !== null || $mapDestination !== null || count($mapCheckpoints) > 0;
@endphp

{{-- Header --}}
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Detail Shipment</h1>
            <span class="inline-flex items-center rounded-full bg-[#241447] px-3 py-1 text-xs font-semibold text-[#E7CA7E]">
                {{ $shipment->current_status?->value }}
            </span>
        </div>
        <p class="text-sm font-medium text-slate-500 mt-1">{{ $shipment->shipment_number }}</p>
    </div>

    <div class="flex flex-wrap gap-2.5">
        @can('update', $shipment)
            <a href="{{ route('shipments.edit', $shipment->id) }}"
               class="rounded-xl bg-gradient-to-r from-[#E5C76B] to-[#C8A145] px-4 py-2.5 text-sm font-bold text-[#1A0F33] hover:brightness-105 shadow-sm transition-all">
                Edit
            </a>
        @endcan

        <a href="{{ route('shipments.index') }}"
           class="rounded-xl border border-purple-100 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-purple-50">
            Kembali
        </a>
    </div>
</div>

{{-- Information & Route --}}
<div class="grid md:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm">
        <h2 class="font-bold text-base text-slate-900 mb-4">Informasi Pengiriman</h2>

        <dl class="space-y-3 text-sm">
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Customer</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $shipment->customer?->name }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Carrier</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $shipment->carrier?->name }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Jenis Cargo</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $shipment->cargo_type }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Berat</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $shipment->weight_kg }} kg</dd>
            </div>
            <div class="flex justify-between gap-4 border-b border-slate-100 pb-2">
                <dt class="text-slate-500">Volume</dt>
                <dd class="font-semibold text-slate-900 text-right">{{ $shipment->volume_cbm }} CBM</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Status</dt>
                <dd class="font-semibold text-[#4C1D95] text-right">{{ $shipment->current_status?->value }}</dd>
            </div>
        </dl>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm">
        <h2 class="font-bold text-base text-slate-900 mb-4">Rute Pengiriman</h2>

        <div class="space-y-4">
            <div class="rounded-xl bg-[#F6F4FB] border border-purple-100 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-[#4C1D95]">Origin</p>
                <p class="font-semibold text-slate-900 mt-1">{{ $shipment->origin?->name }}</p>
                <p class="text-sm text-slate-600">{{ $shipment->origin?->city }}, {{ $shipment->origin?->country }}</p>
            </div>

            <div class="rounded-xl bg-emerald-50/60 border border-emerald-100 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">Destination</p>
                <p class="font-semibold text-slate-900 mt-1">{{ $shipment->destination?->name }}</p>
                <p class="text-sm text-slate-600">{{ $shipment->destination?->city }}, {{ $shipment->destination?->country }}</p>
            </div>
        </div>
    </div>
</div>

{{-- Map 2: Shipment Tracking Map --}}
<div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="font-bold text-base text-slate-900">Shipment Tracking Map</h2>
            <p class="text-xs text-slate-500">Peta perjalanan nyata berdasarkan lokasi asal, checkpoint tracking, dan tujuan</p>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#4C1D95]"></span> Origin
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E5C76B] ring-1 ring-[#241447]"></span> Tracking Checkpoint
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-600"></span> Exception Checkpoint
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span> Destination
            </span>
        </div>
    </div>

    @if($hasMapCoordinates)
        <div id="shipmentTrackingMap" class="w-full h-80 rounded-xl border border-purple-100 z-10 overflow-hidden bg-slate-50"></div>
    @else
        <div class="h-56 rounded-xl border border-dashed border-purple-200 bg-[#F9F7FD] flex items-center justify-center p-6 text-center text-sm text-slate-500">
            Koordinat lokasi asal, tujuan, atau tracking event belum tersedia untuk ditampilkan di peta.
        </div>
    @endif
</div>

{{-- ETA & Delay --}}
<div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm mt-5">
    <h2 class="font-bold text-base text-slate-900 mb-4">ETA &amp; Delay</h2>

    <div class="grid sm:grid-cols-2 md:grid-cols-4 gap-4 mb-4">
        <div class="rounded-xl bg-[#F9F7FD] p-3.5 border border-purple-100/70">
            <p class="text-xs text-slate-500">Expected Arrival</p>
            <p class="font-semibold text-slate-900 mt-1">{{ $shipment->expected_arrival?->format('d M Y H:i') }}</p>
        </div>
        <div class="rounded-xl bg-[#F9F7FD] p-3.5 border border-purple-100/70">
            <p class="text-xs text-slate-500">{{ $referenceLabel }}</p>
            <p class="font-semibold text-slate-900 mt-1">{{ $reference?->format('d M Y H:i') ?? '-' }}</p>
        </div>
        <div class="rounded-xl bg-[#F9F7FD] p-3.5 border border-purple-100/70">
            <p class="text-xs text-slate-500">Selisih</p>
            <p class="font-semibold text-slate-900 mt-1">{{ number_format((float) $shipment->delay_hours, 2) }} jam</p>
        </div>
        <div class="rounded-xl bg-[#F9F7FD] p-3.5 border border-purple-100/70">
            <p class="text-xs text-slate-500">Severity</p>
            <span class="mt-1 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold ring-1 {{ $sevClass }}">
                {{ $shipment->is_delayed ? ($shipment->delay_severity?->value ?? '-') : 'ON TIME' }}
            </span>
        </div>
    </div>

    <p class="text-sm text-slate-600 bg-[#F9F7FD] rounded-xl px-4 py-3 border border-purple-100/70">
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
                  class="mt-5 pt-5 border-t border-slate-100 flex flex-wrap items-end gap-3">
                @csrf
                @method('PATCH')

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Ubah Estimated Arrival</label>
                    <input type="datetime-local" name="estimated_arrival" required
                        value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}"
                        class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
                </div>

                <button type="submit"
                        class="rounded-xl bg-[#241447] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] transition-colors">
                    Simpan Estimasi
                </button>
            </form>
        @endif
    @endcan
</div>

{{-- Tracking Timeline --}}
<div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm mt-5">
    <h2 class="font-bold text-base text-slate-900 mb-5">Tracking Timeline</h2>

    @forelse($shipment->trackingEvents as $event)
        <div class="relative border-l-2 {{ $event->is_exception ? 'border-rose-500' : 'border-[#5B21B6]' }} pl-5 pb-6 last:pb-0 ml-2">
            <span class="absolute -left-[7px] top-1 w-3 h-3 rounded-full {{ $event->is_exception ? 'bg-rose-500' : 'bg-[#D8B765]' }} ring-4 ring-white"></span>
            <div class="flex flex-wrap items-center gap-2">
                <p class="font-semibold text-slate-900 text-sm">{{ $event->event_type }}</p>
                @if($event->is_exception)
                    <span class="text-[11px] font-semibold bg-rose-50 text-rose-700 px-2 py-0.5 rounded-full ring-1 ring-rose-200/70">EXCEPTION</span>
                @endif
                @if($event->status)
                    <span class="text-[11px] font-semibold bg-purple-50 text-[#4C1D95] px-2 py-0.5 rounded-full ring-1 ring-purple-200/70">{{ $event->status->value }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ $event->status?->value ?? '-' }}
                @if($event->location)
                    &middot; {{ $event->location->name }}
                @endif
            </p>
            <p class="text-sm text-slate-700 mt-1.5">{{ $event->description }}</p>
            <p class="text-xs text-slate-400 mt-1">{{ $event->occurred_at?->format('d M Y H:i') }}</p>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada tracking event.</p>
    @endforelse
</div>

{{-- Add Tracking Event (admin and operator only) --}}
@can('create', App\Models\TrackingEvent::class)
    @php $locations = \App\Models\Location::orderBy('name')->get(); @endphp

    <div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm mt-5">
        <h2 class="font-bold text-base text-slate-900 mb-4">Tambah Tracking Event</h2>

        <form method="POST" action="{{ route('shipments.tracking.store', $shipment->id) }}">
            @csrf

            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Tipe Event</label>
                    <select name="event_type" required
                            class="w-full rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
                        @foreach($eventTypes as $type)
                            <option value="{{ $type }}" @selected(old('event_type') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Ubah Status (opsional)</label>
                    <select name="status"
                            class="w-full rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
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
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Lokasi</label>
                    <select name="location_id"
                            class="w-full rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
                        <option value="">(Tidak ada)</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" @selected((string) old('location_id') === (string) $loc->id)>
                                {{ $loc->name }} - {{ $loc->city }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Waktu Kejadian</label>
                    <input type="datetime-local" name="occurred_at" required
                        value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Deskripsi</label>
                    <textarea name="description" required rows="3"
                        class="w-full rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">{{ old('description') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <input type="hidden" name="is_exception" value="0">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="is_exception" value="1" @checked(old('is_exception'))
                               class="rounded border-slate-300 text-[#4C1D95] focus:ring-purple-600">
                        <span>Tandai sebagai exception</span>
                    </label>
                </div>
            </div>

            <button type="submit"
                    class="mt-5 rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm transition-colors">
                Tambah Event
            </button>
        </form>
    </div>
@endcan

{{-- Exceptions --}}
<div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm mt-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h2 class="font-bold text-base text-slate-900">Shipment Exceptions</h2>
        <a href="{{ route('shipments.exceptions.index', $shipment->id) }}"
           class="inline-flex items-center rounded-xl bg-[#241447] px-4 py-2 text-xs font-semibold text-[#E7CA7E] hover:bg-[#321C62] transition-colors">
            Kelola Exceptions
        </a>
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($shipment->exceptions as $exception)
            <div class="py-3 first:pt-0 last:pb-0 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-semibold text-sm text-slate-900">{{ $exception->type?->value }}</p>
                    <p class="text-sm text-slate-600 mt-0.5">{{ $exception->description }}</p>
                </div>
                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700 ring-1 ring-amber-200/70">
                    Status: {{ $exception->status?->value }}
                </span>
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada exception.</p>
        @endforelse
    </div>
</div>

@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const mapData = @json($trackingMapData);
        const container = document.getElementById('shipmentTrackingMap');
        if (!container || typeof window.L === 'undefined') {
            return;
        }

        const routePoints = [];
        const map = L.map(container);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        const escapeHtml = (value) => String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

        if (mapData.origin) {
            const pt = [mapData.origin.lat, mapData.origin.lng];
            routePoints.push(pt);
            L.circleMarker(pt, {
                radius: 7,
                color: '#ffffff',
                weight: 2,
                fillColor: '#4c1d95',
                fillOpacity: 1
            }).bindPopup(
                `<strong>Origin</strong><br>${escapeHtml(mapData.origin.name)}<br>${escapeHtml(mapData.origin.city)}, ${escapeHtml(mapData.origin.country)}`
            ).addTo(map);
        }

        mapData.checkpoints.forEach((cp, index) => {
            const pt = [cp.lat, cp.lng];
            routePoints.push(pt);
            L.circleMarker(pt, {
                radius: 7,
                color: '#241447',
                weight: 2,
                fillColor: cp.is_exception ? '#e11d48' : '#e5c76b',
                fillOpacity: 1
            }).bindPopup(
                `<strong>Checkpoint #${index + 1}: ${escapeHtml(cp.event_type)}</strong><br>` +
                `Lokasi: ${escapeHtml(cp.location_name)}<br>` +
                (cp.status ? `Status: ${escapeHtml(cp.status)}<br>` : '') +
                `Waktu: ${escapeHtml(cp.occurred_at)}<br>` +
                `${escapeHtml(cp.description)}`
            ).addTo(map);
        });

        if (mapData.destination) {
            const pt = [mapData.destination.lat, mapData.destination.lng];
            routePoints.push(pt);
            L.circleMarker(pt, {
                radius: 7,
                color: '#ffffff',
                weight: 2,
                fillColor: '#059669',
                fillOpacity: 1
            }).bindPopup(
                `<strong>Destination</strong><br>${escapeHtml(mapData.destination.name)}<br>${escapeHtml(mapData.destination.city)}, ${escapeHtml(mapData.destination.country)}`
            ).addTo(map);
        }

        if (routePoints.length > 1) {
            L.polyline(routePoints, {
                color: mapData.is_delayed ? '#e11d48' : '#5b21b6',
                weight: 3,
                opacity: 0.85,
                dashArray: mapData.status === 'DELIVERED' ? null : '6, 6'
            }).addTo(map);
        }

        if (routePoints.length > 0) {
            map.fitBounds(routePoints, { padding: [35, 35], maxZoom: 12 });
        }
    });
</script>
@endpush
