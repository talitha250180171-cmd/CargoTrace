@extends('layouts.cargotrace')

@section('title', 'Carriers')

@section('content')

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold">Carriers</h1>
        <p class="text-slate-500">Daftar perusahaan pengiriman.</p>
    </div>

    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.carriers.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded">
            + Tambah Carrier
        </a>
    @endif
</div>

<div class="bg-white rounded shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Nama</th>
                <th class="p-3">Kode</th>
                <th class="p-3">Email</th>
                <th class="p-3">Status</th>
                @if(auth()->user()->isAdmin())
                    <th class="p-3">Aksi</th>
                @endif
            </tr>
        </thead>

        <tbody>
            @forelse($carriers as $carrier)
                <tr class="border-t">
                    <td class="p-3">{{ $carrier->name }}</td>
                    <td class="p-3">{{ $carrier->code }}</td>
                    <td class="p-3">{{ $carrier->contact_email }}</td>
                    <td class="p-3">{{ $carrier->is_active ? 'Aktif' : 'Tidak aktif' }}</td>

                    @if(auth()->user()->isAdmin())
                        <td class="p-3">
                            <a href="{{ route('admin.carriers.edit', $carrier) }}" class="text-blue-600">Edit</a>

                            <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}"
                                  class="inline" onsubmit="return confirm('Hapus carrier ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 ml-2">Hapus</button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="p-5 text-center">Belum ada carrier.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    {{ $carriers->links() }}
</div>

@endsection
