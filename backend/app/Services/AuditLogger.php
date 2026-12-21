<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\SchoolContext;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function log(string $event, Model $subject, array $meta = []): void
    {
        $schoolId = $subject->getAttribute('school_id') ?? app(SchoolContext::class)->id();

        AuditLog::create([
            'school_id' => $schoolId,
            'user_id' => auth()->id(),
            'event' => $event,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => (string) $subject->getKey(),
            'meta' => $meta,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}