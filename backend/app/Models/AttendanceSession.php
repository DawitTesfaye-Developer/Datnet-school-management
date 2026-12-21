<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'section_id', 'subject_id', 'academic_year_id', 'term_id',
        'teacher_id', 'taken_by', 'date', 'session_type', 'period', 'status',
        'notes', 'submitted_at', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'period' => 'integer',
        ];
    }

    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function taker() { return $this->belongsTo(User::class, 'taken_by'); }
    public function approver() { return $this->belongsTo(User::class, 'approved_by'); }
    public function records() { return $this->hasMany(AttendanceRecord::class); }

    public function isDraft(): bool { return $this->status === 'draft'; }
    public function isSubmitted(): bool { return $this->status === 'submitted'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
    public function isEditable(): bool { return in_array($this->status, ['draft'], true); }
}