<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Support\SchoolContext;
use Illuminate\Http\Request;

class SchoolSettingsController extends Controller
{
    public function show(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $s = app(SchoolContext::class)->get();
        abort_unless($s, 422);

        return response()->json(['data' => [
            'id' => $s->id, 'name' => $s->name, 'slug' => $s->slug, 'code' => $s->code,
            'email' => $s->email, 'phone' => $s->phone, 'address' => $s->address,
            'city' => $s->city, 'country' => $s->country, 'timezone' => $s->timezone,
            'currency' => $s->currency, 'locale' => $s->locale, 'is_active' => $s->is_active,
        ]]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'school_director']), 403);
        $s = app(SchoolContext::class)->get();
        abort_unless($s, 422);

        $v = $request->validate([
            'name' => ['sometimes', 'string', 'max:200'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'country' => ['sometimes', 'string', 'size:2'],
            'timezone' => ['sometimes', 'string', 'max:60'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'locale' => ['sometimes', 'string', 'max:10'],
        ]);

        $s->update($v);
        AuditLogger::log('admin.school.settings_updated', $s, ['fields' => array_keys($v)]);

        return response()->json(['data' => ['success' => true]]);
    }
}
