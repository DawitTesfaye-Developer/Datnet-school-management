<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;

class StudentIdGenerator
{
    public function __construct(private NumberGenerator $numbers) {}

    public function next(School $school, ?int $year = null): string
    {
        return $this->numbers->next(Student::class, 'student_number', $school, null, $year);
    }
}