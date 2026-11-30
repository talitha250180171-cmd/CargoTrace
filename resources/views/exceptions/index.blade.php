@extends('layouts.cargotrace')

@section('title', 'Shipment Exceptions')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Shipment Exceptions</h1>
        <p class="text-slate-500">Pengiriman: {{ $shipment->shipment_number }}</p>
    </div>
    <a href="{{ route('shipments.show', $shipment->id) }}" class="bg-slate-200 px-4 py-2 rounded">Kembali ke Shipment</a>
</div>

@if(auth()->user()->isAdmin() || auth()->user()->isOperator())
<div class="bg-white p-5 rounded shadow-sm mb-6">
    <h2 class="font-bold text-lg mb-4">Catat Exception Baru</h2>
    <form method="POST" action="{{ route('shipments.exceptions.store', $shipment->id) }}" class="grid md:grid-cols-2 gap-4">
        @csrf
        <div>
            <label class="block text-sm font-medium mb-1">Jenis Exception</label>
            <select name="type" required class="w-full border rounded p-2">
                <option value="">Pilih jenis</option>
                @foreach(\App\Enums\ExceptionType::cases() as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Severity</label>
            <select name="severity" required class="w-full border rounded p-2">
                <option value="">Pilih severity</option>
                @foreach(\App\Enums\Severity::cases() as $severity)
                    <option value="{{ $severity->value }}" @selected(old('severity') === $severity->value)>{{ $severity->value }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium mb-1">Waktu Terdeteksi</label>
            <input type="datetime-local" name="detected_at" value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}" class="w-full border rounded p-2">
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium mb-1">Deskripsi</label>
            <textarea name="description" required minlength="5" maxlength="5000" rows="3" class="w-full border rounded p-2">{{ old('description') }}</textarea>
        </div>
        <div class="md:col-span-2">
            <button class="bg-blue-600 text-white px-5 py-2 rounded">Simpan Exception</button>
        </div>
    </form>
</div>
@endif

<div class="bg-white p-5 rounded shadow-sm">
    <h2 class="font-bold text-lg mb-4">Riwayat Exception</h2>
    @forelse($shipment->exceptions as $exception)
        <div class="border-b last:border-b-0 py-4">
            <div class="flex flex-wrap justify-between gap-2">
                <div>
                    <p class="font-semibold">{{ $exception->type?->value }} · {{ $exception->severity?->value }}</p>
                    <p class="text-sm text-slate-600">{{ $exception->description }}</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Terdeteksi: {{ $exception->detected_at?->format('d M Y H:i') }}
                        · Dibuat oleh: {{ $exception->creator?->name ?? 'Unknown' }}
                    </p>
                </div>
                <span class="text-sm font-semibold px-3 py-1 rounded bg-slate-100 h-fit">{{ $exception->status?->value }}</span>
            </div>

            @if((auth()->user()->isAdmin() || auth()->user()->isOperator()) && $exception->status !== \App\Enums\ExceptionStatus::RESOLVED)
                <form method="POST" action="{{ route('shipments.exceptions.update', $exception->id) }}" class="mt-3 flex flex-wrap gap-2 items-center">
                    @csrf
                    @method('PATCH')
                    <label for="status-{{ $exception->id }}" class="text-sm">Ubah status:</label>
                    <select id="status-{{ $exception->id }}" name="status" class="border rounded p-2 text-sm">
                        @foreach($exception->status?->allowedTransitions() ?? [] as $next)
                            <option value="{{ $next->value }}">{{ $next->value }}</option>
                        @endforeach
                    </select>
                    <button class="bg-slate-800 text-white px-3 py-2 rounded text-sm">Perbarui</button>
                </form>
            @endif
        </div>
    @empty
        <p class="text-slate-500">Belum ada exception untuk pengiriman ini.</p>
    @endforelse
</div>
@endsection
