<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function __invoke(Request $request)
    {
        $action = $request->input('dejanje');

        $logs = AuditLog::query()
            ->with('user')
            ->when($action, fn ($q) => $q->where('action', 'like', $action.'%'))
            ->latest('occurred_at')->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('audit.index', ['logs' => $logs, 'action' => $action]);
    }
}
