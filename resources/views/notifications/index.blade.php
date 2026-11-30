@extends('layouts.cargotrace')

@section('title', 'Notifications - CargoTrace')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Notifications</h1>
        <p class="text-slate-500">Notifikasi akun Anda ({{ $unreadCount }} belum dibaca).</p>
    </div>
</div>

<div class="bg-white rounded shadow-sm divide-y">
    @forelse($notifications as $notification)
        <div class="p-5 flex flex-wrap items-start justify-between gap-4 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/40' }}">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-slate-100 text-slate-700">
                        {{ $notification->type }}
                    </span>

                    @if($notification->read_at)
                        <span class="text-xs font-medium px-2.5 py-0.5 rounded bg-green-100 text-green-800">
                            Read
                        </span>
                    @else
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded bg-amber-100 text-amber-800">
                            Unread
                        </span>
                    @endif

                    @if($notification->shipment)
                        <a href="{{ route('shipments.show', $notification->shipment->id) }}"
                           class="text-xs font-medium text-blue-600 hover:underline">
                            {{ $notification->shipment->shipment_number }}
                        </a>
                    @endif
                </div>

                <p class="text-sm text-slate-800">{{ $notification->message }}</p>

                <p class="text-xs text-slate-400">
                    Dibuat: {{ $notification->created_at?->format('d M Y H:i') }}
                    @if($notification->read_at)
                        &middot; Dibaca: {{ $notification->read_at->format('d M Y H:i') }}
                    @endif
                </p>
            </div>

            @if(! $notification->read_at)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="bg-slate-800 text-white text-xs font-medium px-3 py-2 rounded hover:bg-slate-700">
                        Tandai Dibaca
                    </button>
                </form>
            @endif
        </div>
    @empty
        <div class="p-6 text-center text-slate-500">
            Belum ada notifikasi.
        </div>
    @endforelse
</div>

<div class="mt-5">
    {{ $notifications->links() }}
</div>
@endsection
