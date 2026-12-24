<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ExamBookmark;
use App\Models\ExamSubject;
use App\Models\Student;
use App\Services\ExamStatsService;
use Illuminate\Http\Request;

class ExamStatsController extends Controller
{
    public function __construct(private ExamStatsService $stats) {}

    public function index(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        return response()->json(['data' => $this->stats->forStudent($student)]);
    }

    public function toggleBookmark(string $examSubjectId, Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        $subject = ExamSubject::findOrFail($examSubjectId);

        $existing = ExamBookmark::where('student_id', $student->id)
            ->where('exam_subject_id', $subject->id)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json(['data' => ['bookmarked' => false]]);
        }

        ExamBookmark::create([
            'student_id' => $student->id,
            'exam_subject_id' => $subject->id,
        ]);

        return response()->json(['data' => ['bookmarked' => true]]);
    }

    public function weaknesses(Request $request)
    {
        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403);

        $passMark = (float) $request->query('pass_mark', 50);

        return response()->json([
            'data' => $this->stats->weaknesses($student, $passMark),
        ]);
    }

}
