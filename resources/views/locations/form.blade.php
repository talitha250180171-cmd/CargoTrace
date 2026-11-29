@extends('layouts.cargotrace')

@section('title', $location ? 'Edit Location' : 'Tambah Location')

@section('content')

<div class="max-w-xl bg-white p-6 rounded shadow-sm">
    <h1 class="text-2xl font-bold mb-6">
        {{ $location ? 'Edit Location' : 'Tambah Location' }}
    </h1>

    <form method="POST"
          action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}">

        @csrf

        @if($location)
            @method('PUT')
        @endif

        <label class="block mb-1">Nama Lokasi</label>
        <input name="name" required value="{{ old('name', $location?->name) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Kota</label>
        <input name="city" required value="{{ old('city', $location?->city) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Negara</label>
        <input name="country" required value="{{ old('country', $location?->country) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Latitude</label>
        <input type="number" step="any" name="latitude" required
            value="{{ old('latitude', $location?->latitude) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Longitude</label>
        <input type="number" step="any" name="longitude" required
            value="{{ old('longitude', $location?->longitude) }}"
            class="w-full border rounded p-2 mb-5">

        <button class="bg-blue-600 text-white px-5 py-2 rounded">Simpan</button>

        <a href="{{ route('locations.index') }}" class="ml-2 bg-slate-200 px-5 py-2 rounded">Batal</a>
    </form>
</div>

@endsection
