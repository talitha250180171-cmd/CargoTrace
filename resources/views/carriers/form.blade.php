@extends('layouts.cargotrace')

@section('title', $carrier ? 'Edit Carrier' : 'Tambah Carrier')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="flex items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ $carrier ? 'Edit Carrier' : 'Tambah Carrier' }}
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola informasi dan status aktif perusahaan pengangkut.</p>
        </div>

        <a href="{{ route('carriers.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Kembali
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-purple-100 p-6 sm:p-8 shadow-sm">
        <form method="POST"
              action="{{ $carrier ? route('admin.carriers.update', $carrier) : route('admin.carriers.store') }}"
              class="space-y-4">
            @csrf
            @if($carrier)
                @method('PUT')
            @endif

            <div>
                <label class="block mb-1.5 text-sm font-medium text-slate-700">Nama Carrier</label>
                <input name="name" required value="{{ old('name', $carrier?->name) }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
            </div>

            <div>
                <label class="block mb-1.5 text-sm font-medium text-slate-700">Kode Carrier</label>
                <input name="code" required value="{{ old('code', $carrier?->code) }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
            </div>

            <div>
                <label class="block mb-1.5 text-sm font-medium text-slate-700">Contact Email</label>
                <input type="email" name="contact_email" required
                    value="{{ old('contact_email', $carrier?->contact_email) }}"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm focus:border-purple-600 focus:ring-2 focus:ring-purple-600/15 focus:outline-none">
            </div>

            <div class="pt-1">
                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1"
                        @checked(old('is_active', $carrier?->is_active ?? true))
                        class="rounded border-slate-300 text-purple-700 focus:ring-purple-600">
                    <span>Carrier aktif</span>
                </label>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-4 border-t border-slate-100">
                <button type="submit"
                        class="rounded-xl bg-[#241447] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#321C62] shadow-sm ring-1 ring-[#D8B765]/35 transition-colors">
                    Simpan
                </button>

                <a href="{{ route('carriers.index') }}"
                   class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
