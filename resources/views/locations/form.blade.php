@extends('layouts.cargotrace')

@section('title', $location ? 'Edit Location' : 'Tambah Location')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="flex items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $location ? 'Edit Location' : 'Tambah Location' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola koordinat dan detail lokasi pengiriman.</p>
        </div>

        <a href="{{ route('locations.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-6 sm:p-8 shadow-sm">
        <form method="POST"
              action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}"
              class="space-y-4">
            @csrf
            @if($location)
                @method('PUT')
            @endif

            <div>
                <label class="block mb-1.5 text-sm font-medium text-slate-700">Nama Lokasi</label>
                <input name="name" required value="{{ old('name', $location?->name) }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Kota</label>
                    <input name="city" required value="{{ old('city', $location?->city) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Negara</label>
                    <input name="country" required value="{{ old('country', $location?->country) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Latitude</label>
                    <input type="number" step="any" name="latitude" required
                        value="{{ old('latitude', $location?->latitude) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-slate-700">Longitude</label>
                    <input type="number" step="any" name="longitude" required
                        value="{{ old('longitude', $location?->longitude) }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-100">
                <button type="submit"
                        class="rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm ring-1 ring-[#D8B765]/35 transition-colors">
                    Simpan
                </button>

                <a href="{{ route('locations.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
