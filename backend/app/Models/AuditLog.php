<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id', 'user_id', 'event', 'auditable_type',
        'auditable_id', 'meta', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}