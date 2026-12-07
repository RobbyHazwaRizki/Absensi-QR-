<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $action = trim((string) $request->query('action', ''));

        $query = AuditLog::with('user')->latest('created_at');

        if ($action !== '') {
            $query->where('action', $action);
        }

        return Inertia::render('AuditLogs/Index', [
            'logs'    => $query->paginate(25)->withQueryString(),
            'filters' => ['action' => $action],
        ]);
    }
}
