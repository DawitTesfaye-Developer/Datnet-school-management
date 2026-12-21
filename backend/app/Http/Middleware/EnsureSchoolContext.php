<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Support\SchoolContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $context = app(SchoolContext::class);

        // Super administrators may switch school context via header.
        if ($user->hasRole('super_admin')) {
            $headerSchool = $request->header('X-School-Id');
            if ($headerSchool) {
                $school = School::find($headerSchool);
                abort_unless($school, 404, 'School not found.');
                $context->set($school);
            }

            return $next($request);
        }

        if ($user->school_id) {
            $context->set(School::find($user->school_id));
        }

        return $next($request);
    }
}