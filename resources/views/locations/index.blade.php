@extends('layouts.cargotrace')

@section('title', 'Locations')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Locations</h1>
        <p class="text-sm text-slate-500 mt-0.5">Registered ports, hubs, and shipping locations.</p>
    </div>

    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.locations.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#241447] to-[#4C1D95] px-4 py-2.5 text-sm font-semibold text-white hover:brightness-110 shadow-sm ring-1 ring-[#D8B765]/40 transition-all">
            <svg class="w-4 h-4 text-[#E7CA7E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>New Location</span>
        </a>
    @endif
</div>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Name</th>
                    <th class="px-5 py-3.5">City</th>
                    <th class="px-5 py-3.5">Country</th>
                    <th class="px-5 py-3.5">Latitude</th>
                    <th class="px-5 py-3.5">Longitude</th>
                    @if(auth()->user()->isAdmin())
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    @endif
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($locations as $location)
                    <tr class="hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $location->name }}</td>
                        <td class="px-5 py-3.5 text-slate-700">{{ $location->city }}</td>
                        <td class="px-5 py-3.5 text-slate-700">{{ $location->country }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $location->latitude ?? '-' }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $location->longitude ?? '-' }}</td>

                        @if(auth()->user()->isAdmin())
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.locations.edit', $location) }}"
                                   class="inline-flex items-center rounded-lg bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100">
                                    Edit
                                </a>

                                <form method="POST" action="{{ route('admin.locations.destroy', $location) }}"
                                      class="inline" onsubmit="return confirm('Delete this location?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-500">No locations found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $locations->links() }}
</div>
@endsection
