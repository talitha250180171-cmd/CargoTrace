@extends('layouts.cargotrace')

@section('title', 'Exceptions')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Global Exceptions</h1>
        <p class="text-sm text-slate-500 mt-0.5">Monitor and filter operational exceptions across visible shipments.</p>
    </div>

    <a href="{{ route('shipments.index') }}"
       class="rounded-xl border border-purple-100 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-purple-50">
        All Shipments
    </a>
</div>

<form method="GET" action="{{ route('exceptions.index') }}"
      class="bg-white rounded-2xl border border-purple-100 p-4 shadow-sm mb-6 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
           placeholder="Search shipment # or description..."
           class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-900 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">

    <select name="status"
            class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-700 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
        <option value="">All statuses</option>
        @foreach($statuses as $status)
            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                {{ $status->value }}
            </option>
        @endforeach
    </select>

    <select name="severity"
            class="rounded-xl border border-purple-100 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-700 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none">
        <option value="">All severities</option>
        @foreach($severities as $severity)
            <option value="{{ $severity->value }}" @selected(($filters['severity'] ?? '') === $severity->value)>
                {{ $severity->value }}
            </option>
        @endforeach
    </select>

    <div class="flex items-center gap-2">
        <button type="submit"
                class="flex-1 rounded-xl bg-[#241447] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] transition-colors">
            Filter
        </button>
        @if(! empty($filters['search']) || ! empty($filters['status']) || ! empty($filters['severity']))
            <a href="{{ route('exceptions.index') }}"
               class="rounded-xl border border-purple-100 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-600 hover:bg-purple-50">
                Reset
            </a>
        @endif
    </div>
</form>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Shipment</th>
                    <th class="px-5 py-3.5">Customer</th>
                    <th class="px-5 py-3.5">Type &amp; Description</th>
                    <th class="px-5 py-3.5">Severity</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Detected At</th>
                    <th class="px-5 py-3.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($exceptions as $exception)
                    @php
                        $statusBadge = match($exception->status) {
                            \App\Enums\ExceptionStatus::RESOLVED => 'bg-emerald-50 text-emerald-700 ring-emerald-200/70',
                            \App\Enums\ExceptionStatus::INVESTIGATING => 'bg-purple-50 text-purple-700 ring-purple-200/70',
                            default => 'bg-amber-50 text-amber-700 ring-amber-200/70',
                        };
                        $severityBadge = match($exception->severity) {
                            \App\Enums\Severity::HIGH => 'bg-rose-50 text-rose-700 ring-rose-200/70',
                            \App\Enums\Severity::MEDIUM => 'bg-orange-50 text-orange-700 ring-orange-200/70',
                            default => 'bg-slate-100 text-slate-700 ring-slate-200/70',
                        };
                    @endphp
                    <tr class="hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 font-semibold whitespace-nowrap">
                            @if($exception->shipment)
                                <a href="{{ route('shipments.show', $exception->shipment->id) }}"
                                   class="text-[#4C1D95] hover:underline">
                                    {{ $exception->shipment->shipment_number }}
                                </a>
                            @else
                                <span>#{{ $exception->shipment_id }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-slate-700">
                            {{ $exception->shipment?->customer?->name ?? '-' }}
                        </td>
                        <td class="px-5 py-3.5 max-w-sm">
                            <p class="font-semibold text-slate-900 text-xs">{{ $exception->type?->value }}</p>
                            <p class="text-slate-600 text-xs mt-0.5 line-clamp-2">{{ $exception->description }}</p>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $severityBadge }}">
                                {{ $exception->severity?->value }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $statusBadge }}">
                                {{ $exception->status?->value }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                            <div>{{ $exception->detected_at?->format('d M Y H:i') }}</div>
                            <div class="text-[11px] text-slate-400">By {{ $exception->creator?->name ?? 'System' }}</div>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                            @if($exception->shipment)
                                <a href="{{ route('shipments.exceptions.index', $exception->shipment->id) }}"
                                   class="inline-flex items-center rounded-lg bg-[#241447] px-3 py-1.5 text-xs font-semibold text-[#E7CA7E] hover:bg-[#321C62]">
                                    Manage
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            No exceptions found matching the current filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $exceptions->links() }}
</div>
@endsection
