<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $q = ActivityLog::with('user');
        if ($r->user_id) {
            $q->where('user_id', $r->user_id);
        }if ($r->action) {
            $q->where('action', $r->action);
        }if ($r->q) {
            $q->where('auditable_type', 'like', '%'.$r->q.'%');
        }$logs = $q->latest('created_at')->paginate(50)->withQueryString();

        return view('audit.index', compact('logs'));
    }
}
