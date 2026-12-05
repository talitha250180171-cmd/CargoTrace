@extends('layouts.cargotrace')

@section('title', 'Users - Admin')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">User Management</h1>
        <p class="text-sm text-slate-500 mt-0.5">Daftar seluruh pengguna terdaftar beserta hak aksesnya.</p>
    </div>

    <span class="inline-flex items-center rounded-full bg-[#241447] px-3 py-1 text-xs font-semibold text-[#E7CA7E]">
        Admin Access Only
    </span>
</div>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">ID</th>
                    <th class="px-5 py-3.5">Name</th>
                    <th class="px-5 py-3.5">Email</th>
                    <th class="px-5 py-3.5">Role</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $account)
                    <tr class="hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 text-slate-500 font-mono text-xs">#{{ $account->id }}</td>
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $account->name }}</td>
                        <td class="px-5 py-3.5 text-slate-600">{{ $account->email }}</td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-purple-200/70">
                                {{ $account->role->label() }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-10 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $users->links() }}
</div>
@endsection
