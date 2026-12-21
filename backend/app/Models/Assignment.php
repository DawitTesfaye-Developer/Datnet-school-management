<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'section_id', 'subject_id', 'academic_year_id', 'teacher_id',
        'title', 'description', 'instructions', 'due_at', 'max_score',
        'allow_late_submission', 'allow_resubmission', 'status', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'published_at' => 'datetime',
            'max_score' => 'decimal:2',
            'allow_late_submission' => 'boolean',
            'allow_resubmission' => 'boolean',
        ];
    }

    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function teacher() { return $this->belongsTo(Teacher::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function attachments() { return $this->hasMany(AssignmentAttachment::class); }
    public function submissions() { return $this->hasMany(Submission::class); }
    public function mySubmission() { return $this->hasOne(Submission::class); }

    public function isDraft(): bool { return $this->status === 'draft'; }
    public function isPublished(): bool { return $this->status === 'published'; }
    public function isClosed(): bool { return $this->status === 'closed'; }
}
