<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCard extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'term_id', 'section_id',
        'total_weighted_score', 'average_score', 'overall_grade', 'gpa_points',
        'rank_in_class', 'class_size', 'attendance_percentage',
        'status', 'published_at', 'generated_by', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'total_weighted_score' => 'decimal:2',
            'average_score' => 'decimal:2',
            'gpa_points' => 'decimal:2',
            'attendance_percentage' => 'decimal:2',
            'published_at' => 'datetime',
            'rank_in_class' => 'integer',
            'class_size' => 'integer',
        ];
    }

    public function student() { return $this->belongsTo(Student::class); }
    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function term() { return $this->belongsTo(Term::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function entries() { return $this->hasMany(ReportCardEntry::class); }
    public function generator() { return $this->belongsTo(User::class, 'generated_by'); }

    public function isPublished(): bool { return $this->status === 'published'; }
}
