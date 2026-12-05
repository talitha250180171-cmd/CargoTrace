@extends('layouts.cargotrace')

@section('title', 'Shipments')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Shipments</h1>
        <p class="text-sm text-slate-500 mt-0.5">Daftar pengiriman barang beserta status dan estimasi kedatangan.</p>
    </div>

    @can('create', App\Models\Shipment::class)
        <a href="{{ route('shipments.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#241447] to-[#4C1D95] px-4 py-2.5 text-sm font-semibold text-white hover:brightness-110 shadow-sm ring-1 ring-[#D8B765]/40 transition-all">
            <svg class="w-4 h-4 text-[#E7CA7E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Shipment</span>
        </a>
    @endcan
</div>

{{-- Filter Bar --}}
<form method="GET" action="{{ route('shipments.index') }}"
      class="bg-white rounded-2xl border border-purple-100 p-4 shadow-sm mb-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Cari nomor shipment atau kargo..."
           class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">

    <select name="status"
            class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-700 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
        <option value="">Semua status</option>
        @foreach(\App\Enums\ShipmentStatus::cases() as $status)
            <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                {{ $status->value }}
            </option>
        @endforeach
    </select>

    <select name="is_delayed"
            class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-700 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
        <option value="">Semua kondisi</option>
        <option value="1" @selected(request('is_delayed') === '1')>Terlambat</option>
        <option value="0" @selected(request('is_delayed') === '0')>Tidak terlambat</option>
    </select>

    <div class="flex items-center gap-2">
        <button type="submit"
                class="flex-1 rounded-xl bg-[#241447] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] transition-colors">
            Cari
        </button>
        @if(request()->hasAny(['search', 'status', 'is_delayed']) && (request('search') || request('status') || request('is_delayed') !== null && request('is_delayed') !== ''))
            <a href="{{ route('shipments.index') }}"
               class="rounded-xl border border-purple-100 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-600 hover:bg-purple-50">
                Reset
            </a>
        @endif
    </div>
</form>

{{-- Shipments Table --}}
<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Nomor</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Carrier</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Estimasi Tiba</th>
                    <th class="px-5 py-3.5">Kondisi</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($shipments as $shipment)
                    @php
                        $statusBadge = match($shipment->current_status?->value) {
                            'DELIVERED' => 'bg-emerald-50 text-emerald-700 ring-emerald-200/70',
                            'CANCELLED' => 'bg-rose-50 text-rose-700 ring-rose-200/70',
                            'IN_TRANSIT', 'PICKED_UP' => 'bg-purple-50 text-purple-700 ring-purple-200/70',
                            default => 'bg-slate-100 text-slate-700 ring-slate-200/70',
                        };
                    @endphp
                    <tr class="hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="text-purple-700 hover:text-purple-800 hover:underline">
                                {{ $shipment->shipment_number }}
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-slate-700">{{ $shipment->customer?->name ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-slate-700">{{ $shipment->carrier?->name ?? '-' }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $statusBadge }}">
                                {{ $shipment->current_status?->value ?? '-' }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">
                            {{ $shipment->estimated_arrival?->format('d M Y H:i')
                                ?? $shipment->expected_arrival?->format('d M Y H:i') }}
                        </td>
                        <td class="px-5 py-3.5">
                            @if($shipment->is_delayed)
                                <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-rose-200/70">
                                    Terlambat
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200/70">
                                    Normal
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('shipments.show', $shipment->id) }}"
                               class="inline-flex items-center rounded-lg bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100">
                                Detail
                            </a>

                            @can('update', $shipment)
                                <a href="{{ route('shipments.edit', $shipment->id) }}"
                                   class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-amber-300 hover:text-amber-700">
                                    Edit
                                </a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            Belum ada data shipment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $shipments->withQueryString()->links() }}
</div>
@endsection
