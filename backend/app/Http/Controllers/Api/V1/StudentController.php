<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreStudentRequest;
use App\Http\Requests\V1\UpdateStudentRequest;
use App\Http\Resources\V1\StudentResource;
use App\Models\School;
use App\Models\Student;
use App\Services\AuditLogger;
use App\Services\StudentIdGenerator;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentController extends BaseCrudController
{
    protected function modelClass(): string { return Student::class; }
    protected function resourceClass(): string { return StudentResource::class; }
    protected function storeRequestClass(): string { return StoreStudentRequest::class; }
    protected function updateRequestClass(): string { return UpdateStudentRequest::class; }
    protected function with(): array { return ['guardians', 'enrollments.section.gradeLevel', 'enrollments.academicYear']; }
    protected function filterable(): array { return ['status']; }
    protected function defaultSort(): string { return 'last_name'; }

    public function store()
    {
        $this->authorize('create', Student::class);
        $request = app(StoreStudentRequest::class);
        $validated = $request->validated();

        $school = app(SchoolContext::class)->get()
            ?? School::findOrFail($validated['school_id'] ?? null);

        $student = DB::transaction(function () use ($validated, $school) {
            $data = $validated;
            $data['school_id'] = $school->id;
            $data['student_number'] = app(StudentIdGenerator::class)->next($school);

            $student = Student::create($data);

            AuditLogger::log('student.created', $student);

            return $student;
        });

        return new StudentResource($student->load($this->with()));
    }

    public function enroll(string $id, Request $request)
    {
        $student = Student::findOrFail($id);
        $this->authorize('update', $student);

        $request->validate([
            'section_id' => ['required', 'uuid', 'exists:sections,id'],
            'academic_year_id' => ['required', 'uuid', 'exists:academic_years,id'],
        ]);

        $section = \App\Models\Section::findOrFail($request->input('section_id'));
        $year = \App\Models\AcademicYear::findOrFail($request->input('academic_year_id'));

        try {
            $enrollment = app(\App\Services\EnrollmentService::class)
                ->enroll($student, $section, $year);
        } catch (\DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new \App\Http\Resources\V1\EnrollmentResource(
            $enrollment->load(['section.gradeLevel', 'academicYear', 'student'])
        );
    }
}