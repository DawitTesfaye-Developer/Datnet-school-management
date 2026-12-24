<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSubject extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'exam_id',
        'subject_id',
        'grade_level_id',
        'max_score',
        'pass_mark',
        'exam_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'room',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'decimal:2',
            'pass_mark' => 'decimal:2',
            'exam_date' => 'date',
            'duration_minutes' => 'integer',
        ];
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function gradeLevel()
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }

    public function sessions() { return $this->hasMany(\App\Models\ExamSession::class); }
}