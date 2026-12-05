@extends('layouts.cargotrace')

@section('title', 'Carriers')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Carriers</h1>
        <p class="text-sm text-slate-500 mt-0.5">Daftar perusahaan pengangkut yang terdaftar.</p>
    </div>

    @if(auth()->user()->isAdmin())
        <a href="{{ route('admin.carriers.create') }}"
           class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#241447] to-[#4C1D95] px-4 py-2.5 text-sm font-semibold text-white hover:brightness-110 shadow-sm ring-1 ring-[#D8B765]/40 transition-all">
            <svg class="w-4 h-4 text-[#E7CA7E]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Tambah Carrier</span>
        </a>
    @endif
</div>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Nama</th>
                    <th class="px-5 py-3.5">Kode</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Status</th>
                    @if(auth()->user()->isAdmin())
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse($carriers as $carrier)
                    <tr class="hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $carrier->name }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-mono font-semibold text-slate-700">
                                {{ $carrier->code }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $carrier->contact_email }}</td>
                        <td class="px-5 py-3.5">
                            @if($carrier->is_active)
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200/70">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200/70">
                                    Tidak aktif
                                </span>
                            @endif
                        </td>

                        @if(auth()->user()->isAdmin())
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-2">
                                <a href="{{ route('admin.carriers.edit', $carrier) }}"
                                   class="inline-flex items-center rounded-lg bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100">
                                    Edit
                                </a>

                                <form method="POST" action="{{ route('admin.carriers.destroy', $carrier) }}"
                                      class="inline" onsubmit="return confirm('Hapus carrier ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada carrier.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $carriers->links() }}
</div>
@endsection
