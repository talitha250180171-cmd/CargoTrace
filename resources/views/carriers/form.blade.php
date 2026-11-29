@extends('layouts.cargotrace')

@section('title', $carrier ? 'Edit Carrier' : 'Tambah Carrier')

@section('content')

<div class="max-w-xl bg-white p-6 rounded shadow-sm">
    <h1 class="text-2xl font-bold mb-6">
        {{ $carrier ? 'Edit Carrier' : 'Tambah Carrier' }}
    </h1>

    <form method="POST"
          action="{{ $carrier ? route('admin.carriers.update', $carrier) : route('admin.carriers.store') }}">

        @csrf

        @if($carrier)
            @method('PUT')
        @endif

        <label class="block mb-1">Nama Carrier</label>
        <input name="name" required value="{{ old('name', $carrier?->name) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Kode Carrier</label>
        <input name="code" required value="{{ old('code', $carrier?->code) }}"
            class="w-full border rounded p-2 mb-4">

        <label class="block mb-1">Contact Email</label>
        <input type="email" name="contact_email" required
            value="{{ old('contact_email', $carrier?->contact_email) }}"
            class="w-full border rounded p-2 mb-4">

        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-2 mb-5">
            <input type="checkbox" name="is_active" value="1"
                @checked(old('is_active', $carrier?->is_active ?? true))>
            Carrier aktif
        </label>

        <button class="bg-blue-600 text-white px-5 py-2 rounded">Simpan</button>

        <a href="{{ route('carriers.index') }}" class="ml-2 bg-slate-200 px-5 py-2 rounded">Batal</a>
    </form>
</div>

@endsection
