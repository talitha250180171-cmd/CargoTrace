@extends('layouts.cargotrace')

@section('title', 'Audit Logs - CargoTrace Admin')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold">Audit Logs</h1>
        <p class="text-slate-500">Catatan aktivitas sistem (read-only, khusus Admin).</p>
    </div>
    <span class="text-xs font-medium px-3 py-1 rounded bg-slate-200 text-slate-700">
        Read-Only History
    </span>
</div>

<div class="bg-white rounded shadow-sm overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-200">
            <tr>
                <th class="p-3">Waktu</th>
                <th class="p-3">Aktor</th>
                <th class="p-3">Action</th>
                <th class="p-3">Entity Type</th>
                <th class="p-3">Entity ID</th>
                <th class="p-3">IP Address</th>
                <th class="p-3">Perubahan</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @forelse($auditLogs as $log)
                <tr class="align-top">
                    <td class="p-3 whitespace-nowrap text-slate-600">
                        {{ $log->created_at?->format('d M Y H:i:s') }}
                    </td>
                    <td class="p-3">
                        @if($log->user)
                            <div class="font-medium text-slate-900">{{ $log->user->name }}</div>
                            <div class="text-xs text-slate-500">{{ $log->user->email }}</div>
                        @else
                            <span class="text-slate-500">System</span>
                        @endif
                    </td>
                    <td class="p-3 font-semibold text-slate-800">{{ $log->action }}</td>
                    <td class="p-3 text-slate-700" title="{{ $log->entity_type }}">
                        {{ class_basename($log->entity_type) }}
                    </td>
                    <td class="p-3 text-slate-700">{{ $log->entity_id ?? '-' }}</td>
                    <td class="p-3 text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                    <td class="p-3 text-xs text-slate-600 max-w-xs break-words">
                        @if($log->old_values)
                            <div><strong>Old:</strong> {{ json_encode($log->old_values, JSON_UNESCAPED_SLASHES) }}</div>
                        @endif
                        @if($log->new_values)
                            <div><strong>New:</strong> {{ json_encode($log->new_values, JSON_UNESCAPED_SLASHES) }}</div>
                        @endif
                        @if(! $log->old_values && ! $log->new_values)
                            <span>-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="p-6 text-center text-slate-500">
                        Belum ada catatan audit log.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-5">
    {{ $auditLogs->links() }}
</div>
@endsection
