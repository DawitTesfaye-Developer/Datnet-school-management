<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExamAnswer extends Model
{
    use HasUuids;

    protected $fillable = [
        'exam_attempt_id', 'exam_question_id',
        'answer_text', 'is_correct', 'marks_awarded', 'answered_at',
        'is_flagged', 'time_spent_seconds', 'confidence',
        'grader_feedback', 'graded_by', 'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
            'is_flagged' => 'boolean',
            'marks_awarded' => 'decimal:2',
            'answered_at' => 'datetime',
            'graded_at' => 'datetime',
            'time_spent_seconds' => 'integer',
        ];
    }

    public function attempt() { return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id'); }
    public function question() { return $this->belongsTo(ExamQuestion::class, 'exam_question_id'); }
    public function grader() { return $this->belongsTo(User::class, 'graded_by'); }
}
