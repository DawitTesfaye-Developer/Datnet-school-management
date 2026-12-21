<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdmissionApplication extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'application_number', 'first_name', 'last_name', 'middle_name',
        'date_of_birth', 'gender', 'guardian_name', 'guardian_phone', 'guardian_email',
        'grade_level_id', 'status', 'notes', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function gradeLevel() { return $this->belongsTo(GradeLevel::class); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}