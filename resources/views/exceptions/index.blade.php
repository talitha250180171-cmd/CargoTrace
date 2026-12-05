@extends('layouts.cargotrace')

@section('title', 'Shipment Exceptions')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Shipment Exceptions</h1>
        <p class="text-sm text-slate-500 mt-0.5">Pengiriman: <span class="font-semibold text-purple-700">{{ $shipment->shipment_number }}</span></p>
    </div>

    <a href="{{ route('shipments.show', $shipment->id) }}"
       class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
        Kembali ke Shipment
    </a>
</div>

@if(auth()->user()->isAdmin() || auth()->user()->isOperator())
<div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm mb-6">
    <h2 class="font-bold text-base text-slate-900 mb-4">Catat Exception Baru</h2>

    <form method="POST" action="{{ route('shipments.exceptions.store', $shipment->id) }}" class="grid md:grid-cols-2 gap-4">
        @csrf

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Jenis Exception</label>
            <select name="type" required
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                <option value="">Pilih jenis</option>
                @foreach(\App\Enums\ExceptionType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->value }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Severity</label>
            <select name="severity" required
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                <option value="">Pilih severity</option>
                @foreach(\App\Enums\Severity::cases() as $severity)
                    <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ $severity->value }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Waktu Terdeteksi</label>
            <input type="datetime-local" name="detected_at"
                   value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
            <textarea name="description" required minlength="5" maxlength="5000" rows="3"
                      class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">{{ old('description') }}</textarea>
        </div>

        <div class="md:col-span-2">
            <button type="submit"
                    class="rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm ring-1 ring-[#D8B765]/35 transition-colors">
                Simpan Exception
            </button>
        </div>
    </form>
</div>
@endif

<div class="bg-white rounded-2xl border border-purple-100 p-6 shadow-sm">
    <h2 class="font-bold text-base text-slate-900 mb-4">Riwayat Exception</h2>

    <div class="divide-y divide-slate-100">
        @forelse($shipment->exceptions as $exception)
            @php
                $statusBadge = match($exception->status) {
                    \App\Enums\ExceptionStatus::RESOLVED => 'bg-emerald-50 text-emerald-700 ring-emerald-200/70',
                    \App\Enums\ExceptionStatus::INVESTIGATING => 'bg-purple-50 text-purple-700 ring-purple-200/70',
                    default => 'bg-amber-50 text-amber-700 ring-amber-200/70',
                };
            @endphp
            <div class="py-4 first:pt-0 last:pb-0">
                <div class="flex flex-wrap justify-between items-start gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-slate-900 text-sm">{{ $exception->type?->value }}</p>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">
                                {{ $exception->severity?->value }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-600 mt-1">{{ $exception->description }}</p>
                        <p class="text-xs text-slate-400 mt-1.5">
                            Terdeteksi: {{ $exception->detected_at?->format('d M Y H:i') }}
                            &middot; Dibuat oleh: {{ $exception->creator?->name ?? 'Unknown' }}
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 {{ $statusBadge }}">
                        {{ $exception->status?->value }}
                    </span>
                </div>

                @if((auth()->user()->isAdmin() || auth()->user()->isOperator()) && $exception->status !== \App\Enums\ExceptionStatus::RESOLVED)
                    <form method="POST" action="{{ route('shipments.exceptions.update', $exception->id) }}"
                          class="mt-3 flex flex-wrap gap-2 items-center">
                        @csrf
                        @method('PATCH')
                        <label for="status-{{ $exception->id }}" class="text-xs font-medium text-slate-600">Ubah status:</label>
                        <select id="status-{{ $exception->id }}" name="status"
                                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-purple-600 focus:outline-none">
                            @foreach($exception->status?->allowedTransitions() ?? [] as $next)
                                <option value="{{ $next->value }}">{{ $next->value }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                                class="rounded-xl bg-purple-700 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-purple-800 transition-colors">
                            Perbarui
                        </button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500 py-4">Belum ada exception untuk pengiriman ini.</p>
        @endforelse
    </div>
</div>
@endsection
