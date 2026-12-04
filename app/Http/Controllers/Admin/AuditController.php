<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuditFilterRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(AuditFilterRequest $request): View
    {
        $f = $request->validated();

        $logs = AuditLog::query()
            ->with('user')
            ->when($f['user_id'] ?? null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($f['entity_type'] ?? null, fn ($q, $v) => $q->where('entity_type', $v))
            ->when($f['date_from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', LocalTime::dayStartUtc($v)))
            ->when($f['date_to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', LocalTime::dayEndUtc($v)))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'filters' => $f,
            'users' => User::query()->orderBy('login')->get(['id', 'login']),
            'entityTypes' => AuditLog::query()->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
