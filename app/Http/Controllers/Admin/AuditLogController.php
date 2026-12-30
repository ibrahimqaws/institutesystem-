<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** سجل العمليات المالية للمدير (للقراءة فقط). */
class AuditLogController extends Controller
{
    private const TYPES = ['Payment', 'Payroll', 'Expense'];

    public function index(Request $request)
    {
        $type = $request->query('type');
        $type = in_array($type, self::TYPES, true) ? $type : null;

        $logs = AuditLog::with('user:id,name')
            ->when($type, fn ($q) => $q->where('auditable_type', $type))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'auditable_type' => $log->auditable_type,
                'auditable_id' => $log->auditable_id,
                'user' => $log->user?->name,
                'changes' => $log->changes ?? [],
                'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
            ]);

        return Inertia::render('Admin/Audit/Index', [
            'logs' => $logs,
            'filters' => ['type' => $type],
            'types' => self::TYPES,
        ]);
    }
}
