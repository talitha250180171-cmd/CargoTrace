@extends('layouts.cargotrace')

@section('title', $shipment ? 'Edit Shipment' : 'New Shipment')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="flex items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $shipment ? 'Edit Shipment' : 'New Shipment' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">
                {{ $shipment ? 'Update shipment details and arrival schedule.' : 'Create a new shipment with route, carrier, and schedule.' }}
            </p>
        </div>

        <a href="{{ route('shipments.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-6 sm:p-8 shadow-sm">
        <form method="POST"
              action="{{ $shipment ? route('shipments.update', $shipment->id) : route('shipments.store') }}">
            @csrf
            @if($shipment)
                @method('PUT')
            @endif

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Customer</label>
                    <select name="customer_id" required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                        <option value="">Select customer</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}"
                                @selected(old('customer_id', $shipment?->customer_id) == $customer->id)>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Carrier</label>
                    <select name="carrier_id" required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                        <option value="">Select carrier</option>
                        @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}"
                                @selected(old('carrier_id', $shipment?->carrier_id) == $carrier->id)>
                                {{ $carrier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Origin</label>
                    <select name="origin_id" required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                        <option value="">Select origin location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}"
                                @selected(old('origin_id', $shipment?->origin_id) == $location->id)>
                                {{ $location->name }} - {{ $location->city }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Destination</label>
                    <select name="destination_id" required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                        <option value="">Select destination location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}"
                                @selected(old('destination_id', $shipment?->destination_id) == $location->id)>
                                {{ $location->name }} - {{ $location->city }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Cargo Type</label>
                    <input type="text" name="cargo_type" required
                        value="{{ old('cargo_type', $shipment?->cargo_type) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Weight (kg)</label>
                    <input type="number" step="0.01" min="0.01" name="weight_kg" required
                        value="{{ old('weight_kg', $shipment?->weight_kg) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Volume (CBM)</label>
                    <input type="number" step="0.01" min="0.01" name="volume_cbm" required
                        value="{{ old('volume_cbm', $shipment?->volume_cbm) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Expected Departure</label>
                    <input type="datetime-local" name="expected_departure" required
                        value="{{ old('expected_departure', $shipment?->expected_departure?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Expected Arrival</label>
                    <input type="datetime-local" name="expected_arrival" required
                        value="{{ old('expected_arrival', $shipment?->expected_arrival?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 mt-7 pt-5 border-t border-slate-100">
                <button type="submit"
                        class="rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm ring-1 ring-[#D8B765]/35 transition-colors">
                    {{ $shipment ? 'Save Changes' : 'Create Shipment' }}
                </button>

                <a href="{{ route('shipments.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
