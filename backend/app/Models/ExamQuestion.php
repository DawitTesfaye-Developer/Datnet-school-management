<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExamQuestion extends Model
{
    use HasUuids;

    protected $fillable = [
        'exam_subject_id', 'question_text', 'question_type', 'marks', 'order',
        'options', 'correct_answer', 'explanation',
    ];

    protected function casts(): array
    {
        return [
            'marks' => 'decimal:2',
            'order' => 'integer',
            'options' => 'array',
        ];
    }

    public function examSubject() { return $this->belongsTo(ExamSubject::class); }
    public function answers() { return $this->hasMany(ExamAnswer::class); }

    /** Auto-grade a single answer. Returns [isCorrect, marksAwarded]. */
    public function gradeAnswer(?string $studentAnswer): array
    {
        if ($studentAnswer === null || $studentAnswer === '') {
            return [false, 0.0];
        }

        return match ($this->question_type) {
            'mcq'          => [strcasecmp($studentAnswer, (string) $this->correct_answer) === 0, strcasecmp($studentAnswer, (string) $this->correct_answer) === 0 ? (float) $this->marks : 0.0],
            'true_false'   => [strtolower($studentAnswer) === strtolower((string) $this->correct_answer), strtolower($studentAnswer) === strtolower((string) $this->correct_answer) ? (float) $this->marks : 0.0],
            'short_answer' => [strcasecmp(trim($studentAnswer), trim((string) $this->correct_answer)) === 0, strcasecmp(trim($studentAnswer), trim((string) $this->correct_answer)) === 0 ? (float) $this->marks : 0.0],
            'essay'        => [null, null], // manual grading
            default        => [false, 0.0],
        };
    }
}
