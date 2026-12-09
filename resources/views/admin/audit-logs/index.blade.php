@extends('layouts.cargotrace')

@section('title', 'Audit Logs - Admin')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Audit Logs</h1>
        <p class="text-sm text-slate-500 mt-0.5">System activity trail (read-only, Admin access only).</p>
    </div>

    <span class="inline-flex items-center rounded-full bg-[#241447] px-3 py-1 text-xs font-semibold text-[#E7CA7E]">
        Read-Only History
    </span>
</div>

<div class="bg-white rounded-2xl border border-purple-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-[#F9F7FD] border-b border-purple-100 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-5 py-3.5">Timestamp</th>
                    <th class="px-5 py-3.5">Actor</th>
                    <th class="px-5 py-3.5">Action</th>
                    <th class="px-5 py-3.5">Entity Type</th>
                    <th class="px-5 py-3.5">Entity ID</th>
                    <th class="px-5 py-3.5">IP Address</th>
                    <th class="px-5 py-3.5">Changes</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($auditLogs as $log)
                    <tr class="align-top hover:bg-purple-50/30 transition-colors">
                        <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                            {{ $log->created_at?->format('d M Y H:i:s') }}
                        </td>
                        <td class="px-5 py-3.5">
                            @if($log->user)
                                <div class="font-semibold text-slate-900">{{ $log->user->name }}</div>
                                <div class="text-xs text-slate-500">{{ $log->user->email }}</div>
                            @else
                                <span class="text-slate-500">System</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center rounded-full bg-purple-50 px-2.5 py-0.5 text-xs font-semibold text-purple-700 ring-1 ring-purple-200/70">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-slate-700 font-medium" title="{{ $log->entity_type }}">
                            {{ class_basename($log->entity_type) }}
                        </td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-600">{{ $log->entity_id ?? '-' }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-600 max-w-xs break-words space-y-1">
                            @if($log->old_values)
                                <div class="rounded-lg bg-slate-50 px-2 py-1 border border-slate-100">
                                    <span class="font-semibold text-slate-700">Old:</span> {{ json_encode($log->old_values, JSON_UNESCAPED_SLASHES) }}
                                </div>
                            @endif
                            @if($log->new_values)
                                <div class="rounded-lg bg-purple-50/50 px-2 py-1 border border-purple-100">
                                    <span class="font-semibold text-purple-800">New:</span> {{ json_encode($log->new_values, JSON_UNESCAPED_SLASHES) }}
                                </div>
                            @endif
                            @if(! $log->old_values && ! $log->new_values)
                                <span>-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                            No audit log records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-5">
    {{ $auditLogs->links() }}
</div>
@endsection
