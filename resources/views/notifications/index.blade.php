@extends('layouts.cargotrace')

@section('title', 'Notifications')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Notifications</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Your account notifications
            <span class="ml-1 inline-flex items-center rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-purple-200/70">
                {{ $unreadCount }} unread
            </span>
        </p>
    </div>
</div>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm divide-y divide-slate-100 overflow-hidden">
    @forelse($notifications as $notification)
        <div class="p-5 flex flex-wrap items-start justify-between gap-4 {{ $notification->read_at ? 'bg-white' : 'bg-purple-50/45 border-l-4 border-l-[#D8B765]' }}">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700">
                        {{ $notification->type }}
                    </span>

                    @if($notification->read_at)
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70">
                            Read
                        </span>
                    @else
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 ring-1 ring-amber-200/70">
                            Unread
                        </span>
                    @endif

                    @if($notification->shipment)
                        <a href="{{ route('shipments.show', $notification->shipment->id) }}"
                           class="text-xs font-semibold text-purple-700 hover:text-purple-800 hover:underline">
                            {{ $notification->shipment->shipment_number }}
                        </a>
                    @endif
                </div>

                <p class="text-sm text-slate-800">{{ $notification->message }}</p>

                <p class="text-xs text-slate-400">
                    Created: {{ $notification->created_at?->format('d M Y H:i') }}
                    @if($notification->read_at)
                        &middot; Read: {{ $notification->read_at->format('d M Y H:i') }}
                    @endif
                </p>
            </div>

            @if(! $notification->read_at)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="rounded-xl bg-purple-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-800 shadow-2xs transition-colors">
                        Mark as Read
                    </button>
                </form>
            @endif
        </div>
    @empty
        <div class="p-10 text-center text-sm text-slate-500">
            No notifications found.
        </div>
    @endforelse
</div>

<div class="mt-5">
    {{ $notifications->links() }}
</div>
@endsection
