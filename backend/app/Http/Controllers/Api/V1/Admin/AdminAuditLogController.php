<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\SchoolContext;
use Illuminate\Http\Request;

class AdminAuditLogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('audit.view'), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422);

        $query = AuditLog::with('user:id,name,email')
            ->where('school_id', $school->id)
            ->orderByDesc('created_at');

        if ($request->filled('event')) {
            $e = $request->query('event');
            if (str_ends_with($e, '*')) $query->where('event', 'like', rtrim($e, '*').'%');
            else $query->where('event', $e);
        }
        if ($request->filled('user_id')) $query->where('user_id', $request->query('user_id'));
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->query('from'));
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->query('to'));
        if ($request->filled('search')) {
            $q = $request->query('search');
            $query->where(function ($s) use ($q) {
                $s->where('event', 'like', "%{$q}%")->orWhere('auditable_id', 'like', "%{$q}%");
            });
        }

        $logs = $query->paginate(30);

        return response()->json([
            'data' => $logs->map(fn (AuditLog $l) => [
                'id' => $l->id,
                'event' => $l->event,
                'user' => $l->user ? ['id' => $l->user->id, 'name' => $l->user->name, 'email' => $l->user->email] : null,
                'auditable_type' => class_basename($l->auditable_type),
                'auditable_id' => $l->auditable_id,
                'meta' => $l->meta,
                'ip_address' => $l->ip_address,
                'created_at' => $l->created_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $logs->total(), 'current_page' => $logs->currentPage(), 'per_page' => $logs->perPage()],
        ]);
    }

    public function events(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('audit.view'), 403);
        $school = app(SchoolContext::class)->get();
        return response()->json([
            'data' => AuditLog::where('school_id', $school->id)->select('event')->distinct()->orderBy('event')->pluck('event'),
        ]);
    }

    public function actors(Request $request)
    {
        abort_unless($request->user()->hasPermissionTo('audit.view'), 403);
        $school = app(SchoolContext::class)->get();
        $userIds = AuditLog::where('school_id', $school->id)->whereNotNull('user_id')->distinct()->pluck('user_id');
        return response()->json([
            'data' => User::whereIn('id', $userIds)->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }
}
