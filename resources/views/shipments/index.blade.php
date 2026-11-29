@extends('layouts.cargotrace')

@section('title', 'Shipments - CargoTrace')

@section('content')

<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Shipments</h1>
        <p class="text-slate-500">Daftar pengiriman barang.</p>
    </div>

    @can('create', App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}"
           class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            + Tambah Shipment
        </a>
    @endcan
</div>

<form method="GET" action="{{ route('shipments.index') }}"
      class="bg-white p-4 rounded shadow-sm mb-6 grid md:grid-cols-4 gap-3">

    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Cari nomor shipment..." class="border rounded p-2">

    <select name="status" class="border rounded p-2">
        <option value="">Semua status</option>
        @foreach(\App\Enums\ShipmentStatus::cases() as $status)
            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                {{ $status->value }}
            </option>
        @endforeach
    </select>

    <select name="is_delayed" class="border rounded p-2">
        <option value="">Semua kondisi</option>
        <option value="1" @selected(request('is_delayed') === '1')>Terlambat</option>
        <option value="0" @selected(request('is_delayed') === '0')>Tidak terlambat</option>
    </select>

    <button class="bg-slate-800 text-white rounded p-2">Cari</button>
</form>

<div class="bg-white rounded shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Nomor</th>
                <th class="p-3">Customer</th>
                <th class="p-3">Carrier</th>
                <th class="p-3">Status</th>
                <th class="p-3">Estimasi tiba</th>
                <th class="p-3">Kondisi</th>
                <th class="p-3">Aksi</th>
            </tr>
        </thead>

        <tbody>
            @forelse($shipments as $shipment)
                <tr class="border-t">
                    <td class="p-3 font-semibold">{{ $shipment->shipment_number }}</td>
                    <td class="p-3">{{ $shipment->customer?->name ?? '-' }}</td>
                    <td class="p-3">{{ $shipment->carrier?->name ?? '-' }}</td>
                    <td class="p-3">{{ $shipment->current_status?->value ?? '-' }}</td>
                    <td class="p-3">
                        {{ $shipment->estimated_arrival?->format('d M Y H:i')
                            ?? $shipment->expected_arrival?->format('d M Y H:i') }}
                    </td>
                    <td class="p-3">
                        @if($shipment->is_delayed)
                            <span class="text-red-600 font-semibold">Terlambat</span>
                        @else
                            <span class="text-green-600">Normal</span>
                        @endif
                    </td>
                    <td class="p-3">
                        <a href="{{ route('shipments.show', $shipment->id) }}"
                           class="text-blue-600 hover:underline">Detail</a>

                        @can('update', $shipment)
                            <a href="{{ route('shipments.edit', $shipment->id) }}"
                               class="text-amber-600 hover:underline ml-2">Edit</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-6 text-center text-slate-500">Belum ada data shipment.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    {{ $shipments->withQueryString()->links() }}
</div>

@endsection
