<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grade extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'exam_subject_id', 'student_id', 'score', 'is_absent', 'remarks',
        'entered_by', 'entered_at',
        'submitted_by', 'submitted_at',
        'reviewed_by', 'reviewed_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'is_absent' => 'boolean',
            'entered_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function examSubject() { return $this->belongsTo(ExamSubject::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function enterer() { return $this->belongsTo(User::class, 'entered_by'); }
    public function submitter() { return $this->belongsTo(User::class, 'submitted_by'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function isSubmitted(): bool { return $this->submitted_at !== null; }
    public function isReviewed(): bool { return $this->reviewed_at !== null; }
    public function isPublished(): bool { return $this->published_at !== null; }
    public function isEditable(): bool { return $this->submitted_at === null; }
}