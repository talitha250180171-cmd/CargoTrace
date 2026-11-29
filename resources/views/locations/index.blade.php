@extends('layouts.cargotrace')

@section('title', 'Locations')

@section('content')

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold">Locations</h1>
        <p class="text-slate-500">Daftar lokasi pengiriman.</p>
    </div>

    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.locations.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">
            + Tambah Location
        </a>
    @endif
</div>

<div class="bg-white rounded shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Nama</th>
                <th class="p-3">Kota</th>
                <th class="p-3">Negara</th>
                <th class="p-3">Latitude</th>
                <th class="p-3">Longitude</th>
                @if(auth()->user()->isAdmin())
                    <th class="p-3">Aksi</th>
                @endif
            </tr>
        </thead>

        <tbody>
            @forelse($locations as $location)
                <tr class="border-t">
                    <td class="p-3">{{ $location->name }}</td>
                    <td class="p-3">{{ $location->city }}</td>
                    <td class="p-3">{{ $location->country }}</td>
                    <td class="p-3">{{ $location->latitude ?? '-' }}</td>
                    <td class="p-3">{{ $location->longitude ?? '-' }}</td>

                    @if(auth()->user()->isAdmin())
                        <td class="p-3">
                            <a href="{{ route('admin.locations.edit', $location) }}" class="text-blue-600">Edit</a>

                            <form method="POST" action="{{ route('admin.locations.destroy', $location) }}"
                                  class="inline" onsubmit="return confirm('Hapus lokasi ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 ml-2">Hapus</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="p-5 text-center">Belum ada lokasi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    {{ $locations->links() }}
</div>

@endsection
