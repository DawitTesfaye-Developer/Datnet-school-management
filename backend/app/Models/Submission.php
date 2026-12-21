<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    use HasUuids;

    protected $fillable = [
        'assignment_id', 'student_id', 'content', 'submitted_at', 'is_late',
        'score', 'feedback', 'graded_at', 'graded_by', 'status',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'is_late' => 'boolean',
            'score' => 'decimal:2',
        ];
    }

    public function assignment() { return $this->belongsTo(Assignment::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function grader() { return $this->belongsTo(User::class, 'graded_by'); }
    public function attachments() { return $this->hasMany(SubmissionAttachment::class); }

    public function isGraded(): bool { return $this->status === 'graded'; }
}
