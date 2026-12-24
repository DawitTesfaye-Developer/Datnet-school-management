<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\ExamSubject;
use App\Models\Student;
use Illuminate\Http\Request;

class OnlineExamController extends Controller
{
    public function index(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403, 'This account is not linked to a student record.');

        $gradeIds = $student->enrollments()
            ->where('status', 'active')
            ->with('section:id,grade_level_id')
            ->get()
            ->pluck('section.grade_level_id')
            ->filter()
            ->unique();

        $subjects = ExamSubject::query()
            ->whereIn('grade_level_id', $gradeIds)
            ->whereHas('exam', fn ($q) => $q->whereIn('status', ['active', 'published']))
            ->whereHas('questions')
            ->with(['exam', 'subject', 'gradeLevel'])
            ->withCount('questions')
            ->get()
            ->map(function (ExamSubject $s) use ($student) {
                $examAttempt = ExamAttempt::where('exam_subject_id', $s->id)
                    ->where('student_id', $student->id)
                    ->where('mode', 'exam')
                    ->latest()->first();

                $practiceCount = ExamAttempt::where('exam_subject_id', $s->id)
                    ->where('student_id', $student->id)
                    ->where('mode', 'practice')
                    ->whereIn('status', ['submitted', 'graded'])
                    ->count();

                $isBookmarked = \App\Models\ExamBookmark::where('student_id', $student->id)
                    ->where('exam_subject_id', $s->id)
                    ->exists();

                return [
                    'id' => $s->id,
                    'exam_name' => $s->exam->name,
                    'is_bookmarked' => $isBookmarked,
                    'exam_type' => $s->exam->type,
                    'subject' => $s->subject->name,
                    'grade_level' => $s->gradeLevel->name,
                    'max_score' => $s->max_score,
                    'pass_mark' => $s->pass_mark,
                    'duration_minutes' => $s->duration_minutes,
                    'question_count' => $s->questions_count,
                    'attempt_status' => $examAttempt?->status ?? 'not_started',
                    'attempt_id' => $examAttempt?->id,
                    'percentage' => $examAttempt?->percentage,
                    'practice_attempts' => $practiceCount,
                ];
            });

        return response()->json(['data' => $subjects]);
    }

    public function show(string $id, Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        $subject = ExamSubject::with(['exam', 'subject', 'gradeLevel'])->findOrFail($id);

        $gradeIds = $student->enrollments()->where('status', 'active')
            ->with('section:id,grade_level_id')->get()
            ->pluck('section.grade_level_id')->filter()->unique();
        abort_unless($gradeIds->contains($subject->grade_level_id), 403, 'Not enrolled in this exam.');

        return response()->json([
            'data' => [
                'id' => $subject->id,
                'exam_name' => $subject->exam->name,
                'subject' => $subject->subject->name,
                'duration_minutes' => $subject->duration_minutes,
                'max_score' => $subject->max_score,
                'pass_mark' => $subject->pass_mark,
                'question_count' => $subject->questions()->count(),
            ],
        ]);
    }
}
