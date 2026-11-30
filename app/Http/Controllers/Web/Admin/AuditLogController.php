<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AuditLog::class);

        $auditLogs = AuditLog::query()
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(config('cargotrace.pagination.per_page', 15));

        return view('admin.audit-logs.index', [
            'auditLogs' => $auditLogs,
        ]);
    }
}
