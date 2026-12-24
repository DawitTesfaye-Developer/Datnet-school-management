<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExamBookmark extends Model
{
    use HasUuids;

    protected $fillable = ['student_id', 'exam_subject_id'];

    public function student() { return $this->belongsTo(Student::class); }
    public function examSubject() { return $this->belongsTo(ExamSubject::class); }
}
