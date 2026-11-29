@extends('layouts.cargotrace')

@section('title', $shipment ? 'Edit Shipment' : 'Tambah Shipment')

@section('content')

<div class="max-w-3xl mx-auto bg-white p-6 rounded shadow-sm">

    <h1 class="text-2xl font-bold mb-6">
        {{ $shipment ? 'Edit Shipment' : 'Tambah Shipment' }}
    </h1>

    <form method="POST"
          action="{{ $shipment ? route('shipments.update', $shipment->id) : route('shipments.store') }}">

        @csrf

        @if($shipment)
            @method('PUT')
        @endif

        <div class="grid md:grid-cols-2 gap-5">

            <div>
                <label class="block mb-1 font-medium">Customer</label>
                <select name="customer_id" required class="w-full border rounded p-2">
                    <option value="">Pilih customer</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}"
                            @selected(old('customer_id', $shipment?->customer_id) == $customer->id)>
                            {{ $customer->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block mb-1 font-medium">Carrier</label>
                <select name="carrier_id" required class="w-full border rounded p-2">
                    <option value="">Pilih carrier</option>
                    @foreach($carriers as $carrier)
                        <option value="{{ $carrier->id }}"
                            @selected(old('carrier_id', $shipment?->carrier_id) == $carrier->id)>
                            {{ $carrier->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block mb-1 font-medium">Origin</label>
                <select name="origin_id" required class="w-full border rounded p-2">
                    <option value="">Pilih lokasi asal</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}"
                            @selected(old('origin_id', $shipment?->origin_id) == $location->id)>
                            {{ $location->name }} - {{ $location->city }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block mb-1 font-medium">Destination</label>
                <select name="destination_id" required class="w-full border rounded p-2">
                    <option value="">Pilih lokasi tujuan</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}"
                            @selected(old('destination_id', $shipment?->destination_id) == $location->id)>
                            {{ $location->name }} - {{ $location->city }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block mb-1 font-medium">Jenis Cargo</label>
                <input type="text" name="cargo_type" required
                    value="{{ old('cargo_type', $shipment?->cargo_type) }}"
                    class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block mb-1 font-medium">Berat (kg)</label>
                <input type="number" step="0.01" min="0.01" name="weight_kg" required
                    value="{{ old('weight_kg', $shipment?->weight_kg) }}"
                    class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block mb-1 font-medium">Volume (CBM)</label>
                <input type="number" step="0.01" min="0.01" name="volume_cbm" required
                    value="{{ old('volume_cbm', $shipment?->volume_cbm) }}"
                    class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block mb-1 font-medium">Expected Departure</label>
                <input type="datetime-local" name="expected_departure" required
                    value="{{ old('expected_departure', $shipment?->expected_departure?->format('Y-m-d\TH:i')) }}"
                    class="w-full border rounded p-2">
            </div>

            <div>
                <label class="block mb-1 font-medium">Expected Arrival</label>
                <input type="datetime-local" name="expected_arrival" required
                    value="{{ old('expected_arrival', $shipment?->expected_arrival?->format('Y-m-d\TH:i')) }}"
                    class="w-full border rounded p-2">
            </div>

        </div>

        <div class="flex gap-3 mt-6">
            <button type="submit" class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700">
                {{ $shipment ? 'Simpan Perubahan' : 'Buat Shipment' }}
            </button>

            <a href="{{ route('shipments.index') }}" class="bg-slate-200 px-5 py-2 rounded">Batal</a>
        </div>

    </form>
</div>

@endsection
