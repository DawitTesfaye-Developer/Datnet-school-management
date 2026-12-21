<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StudentDocument extends Model
{
    use HasUuids;

    protected $fillable = [
        'student_id', 'type', 'label', 'path', 'mime', 'size_bytes', 'uploaded_by',
    ];

    public function student() { return $this->belongsTo(Student::class); }
}