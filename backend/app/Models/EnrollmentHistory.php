<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class EnrollmentHistory extends Model
{
    use HasUuids;

    protected $fillable = ['enrollment_id', 'event', 'meta', 'actor_id'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function enrollment() { return $this->belongsTo(Enrollment::class); }
}