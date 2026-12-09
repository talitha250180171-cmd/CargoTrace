@extends('layouts.cargotrace')

@section('title', $location ? 'Edit Location' : 'New Location')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="flex items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $location ? 'Edit Location' : 'New Location' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">Manage coordinates and shipping location details.</p>
        </div>

        <a href="{{ route('locations.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-6 sm:p-8 shadow-sm">
        <form method="POST"
              action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}"
              class="space-y-4">
            @csrf
            @if($location)
                @method('PUT')
            @endif

            <div>
                <label class="block mb-1.5 text-sm font-medium text-slate-700">Location Name</label>
                <input id="location-name" name="name" required value="{{ old('name', $location?->name) }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">City</label>
                    <input id="location-city" name="city" required value="{{ old('city', $location?->city) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Country</label>
                    <input id="location-country" name="country" required value="{{ old('country', $location?->country) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>
            </div>

            <div class="rounded-xl bg-[#F9F7FD] border border-purple-100 p-3.5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold text-slate-800">Optional Coordinate Lookup (Nominatim)</p>
                    <p id="geocode-status" class="text-xs text-slate-500 mt-0.5">
                        Auto-fill coordinates from Location Name, City, and Country, or enter them manually below.
                    </p>
                </div>

                <button type="button"
                        id="lookup-coordinates-btn"
                        data-url="{{ route('admin.locations.geocode') }}"
                        class="rounded-xl border border-purple-200 bg-white px-3.5 py-2 text-xs font-semibold text-[#4C1D95] hover:bg-purple-50 transition-colors">
                    Lookup Coordinates
                </button>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Latitude</label>
                    <input id="location-latitude" type="number" step="any" name="latitude" required
                        value="{{ old('latitude', $location?->latitude) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Longitude</label>
                    <input id="location-longitude" type="number" step="any" name="longitude" required
                        value="{{ old('longitude', $location?->longitude) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-100">
                <button type="submit"
                        class="rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm ring-1 ring-[#D8B765]/35 transition-colors">
                    Save
                </button>

                <a href="{{ route('locations.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const btn = document.getElementById('lookup-coordinates-btn');
        if (!btn) return;

        const nameInput = document.getElementById('location-name');
        const cityInput = document.getElementById('location-city');
        const countryInput = document.getElementById('location-country');
        const latInput = document.getElementById('location-latitude');
        const lngInput = document.getElementById('location-longitude');
        const statusEl = document.getElementById('geocode-status');

        btn.addEventListener('click', function () {
            const parts = [nameInput?.value, cityInput?.value, countryInput?.value]
                .map((v) => (v || '').trim())
                .filter(Boolean);

            const query = parts.join(', ');
            if (query.length < 2) {
                statusEl.textContent = 'Enter a location name, city, or country first.';
                return;
            }

            btn.disabled = true;
            statusEl.textContent = 'Looking up coordinates via OpenStreetMap Nominatim...';

            const url = new URL(btn.dataset.url, window.location.origin);
            url.searchParams.set('query', query);

            fetch(url.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then((res) => {
                    if (!res.ok) throw new Error('HTTP ' + res.status);
                    return res.json();
                })
                .then((data) => {
                    if (!data.available) {
                        statusEl.textContent = data.message || 'Geocoding unavailable. Please enter coordinates manually.';
                        return;
                    }

                    latInput.value = data.latitude;
                    lngInput.value = data.longitude;
                    statusEl.textContent = 'Matched: ' + (data.display_name || query) + ' (OpenStreetMap Nominatim).';
                })
                .catch(() => {
                    statusEl.textContent = 'Geocoding unavailable. Please enter latitude and longitude manually.';
                })
                .finally(() => {
                    btn.disabled = false;
                });
        });
    })();
</script>
@endpush
