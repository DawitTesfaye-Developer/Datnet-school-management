<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    use BelongsToSchool, HasUuids;

    protected $fillable = [
        'school_id', 'exam_subject_id', 'student_id',
        'started_at', 'submitted_at', 'duration_seconds',
        'total_marks', 'obtained_marks', 'percentage', 'status',
        'mode', 'violations_count', 'last_violation_at', 'violations',
        'device_info', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'last_violation_at' => 'datetime',
            'violations' => 'array',
            'duration_seconds' => 'integer',
            'total_marks' => 'decimal:2',
            'obtained_marks' => 'decimal:2',
            'percentage' => 'decimal:2',
            'violations_count' => 'integer',
        ];
    }

    public function examSubject() { return $this->belongsTo(ExamSubject::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function answers() { return $this->hasMany(ExamAnswer::class); }

    public function isInProgress(): bool { return $this->status === 'in_progress'; }
    public function isSubmitted(): bool { return in_array($this->status, ['submitted', 'graded']); }
    public function isPractice(): bool { return $this->mode === 'practice'; }

    public function secondsRemaining(): ?int
    {
        $duration = $this->examSubject?->duration_minutes;
        if (!$duration) return null;
        $elapsed = now()->diffInSeconds($this->started_at);
        return max(0, ($duration * 60) - $elapsed);
    }

    /** Record an anti-cheat violation. */
    public function recordViolation(string $type): void
    {
        $list = $this->violations ?? [];
        $list[] = ['type' => $type, 'at' => now()->toIso8601String()];
        $this->update([
            'violations' => $list,
            'violations_count' => count($list),
            'last_violation_at' => now(),
        ]);
    }
}
