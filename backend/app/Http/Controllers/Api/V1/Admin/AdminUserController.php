<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $query = User::with('roles')->where('school_id', $school->id)->orderByDesc('created_at');
        if ($request->filled('role')) $query->role($request->query('role'));
        if ($request->filled('status')) $query->where('is_active', $request->query('status') === 'active');
        if ($request->filled('search')) {
            $q = $request->query('search');
            $query->where(function ($s) use ($q) {
                $s->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%");
            });
        }

        $users = $query->paginate(20);

        return response()->json([
            'data' => $users->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'is_active' => $u->is_active,
                'roles' => $u->roles->pluck('name'),
                'created_at' => $u->created_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $users->total(), 'current_page' => $users->currentPage(), 'per_page' => $users->perPage()],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $v = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        if (!$request->user()->hasRole('super_admin') && in_array('super_admin', $v['roles'], true)) {
            abort(403, 'You cannot assign the super_admin role.');
        }

        $user = User::create([
            'school_id' => $school->id,
            'name' => $v['name'],
            'email' => strtolower($v['email']),
            'password' => Hash::make($v['password']),
            'is_active' => true,
        ]);
        $user->syncRoles($v['roles']);

        AuditLogger::log('admin.user.created', $user, ['roles' => $v['roles']]);

        return response()->json([
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                       'is_active' => $user->is_active, 'roles' => $user->getRoleNames()],
        ], 201);
    }

    public function update(string $id, Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $school = app(SchoolContext::class)->get();
        $user = User::where('school_id', $school->id)->findOrFail($id);

        $v = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'email' => ['sometimes', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'is_active' => ['sometimes', 'boolean'],
            'roles' => ['sometimes', 'array', 'min:1'],
            'roles.*' => ['string', 'exists:roles,name'],
        ]);

        if (isset($v['roles']) && !$request->user()->hasRole('super_admin')
            && in_array('super_admin', $v['roles'], true)) {
            abort(403, 'You cannot assign the super_admin role.');
        }
        if (isset($v['email'])) $v['email'] = strtolower($v['email']);
        if (isset($v['is_active']) && $v['is_active'] === false && $user->id === $request->user()->id) {
            abort(422, 'You cannot deactivate your own account.');
        }

        $roles = $v['roles'] ?? null;
        unset($v['roles']);
        $user->update($v);
        if ($roles) $user->syncRoles($roles);

        AuditLogger::log('admin.user.updated', $user, ['roles' => $roles, 'changes' => array_keys($v)]);

        return response()->json([
            'data' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                       'is_active' => $user->is_active, 'roles' => $user->fresh()->getRoleNames()],
        ]);
    }

    public function resetPassword(string $id, Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $school = app(SchoolContext::class)->get();
        $user = User::where('school_id', $school->id)->findOrFail($id);

        $v = $request->validate(['password' => ['required', 'string', 'min:8', 'max:100']]);
        $user->update(['password' => Hash::make($v['password'])]);
        $user->tokens()->delete();

        AuditLogger::log('admin.user.password_reset', $user);

        return response()->json(['data' => ['success' => true]]);
    }

    public function roles(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        return response()->json([
            'data' => Role::where('guard_name', 'web')->orderBy('name')->pluck('name')
                ->map(fn ($n) => ['name' => $n, 'label' => str_replace('_', ' ', ucfirst($n))]),
        ]);
    }
}
