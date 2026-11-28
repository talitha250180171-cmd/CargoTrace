@extends('layouts.app')

@section('title', 'Users - CargoTrace Admin')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-semibold text-slate-900">User Management</h1>
        <span class="text-xs font-medium text-slate-500">Admin Access Only</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-4 py-2 text-left font-medium text-slate-600">ID</th>
                    <th class="px-4 py-2 text-left font-medium text-slate-600">Name</th>
                    <th class="px-4 py-2 text-left font-medium text-slate-600">Email</th>
                    <th class="px-4 py-2 text-left font-medium text-slate-600">Role</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $account)
                    <tr>
                        <td class="px-4 py-2 text-slate-700">{{ $account->id }}</td>
                        <td class="px-4 py-2 font-medium text-slate-900">{{ $account->name }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $account->email }}</td>
                        <td class="px-4 py-2 text-slate-700">{{ $account->role->label() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-slate-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
</div>
@endsection
