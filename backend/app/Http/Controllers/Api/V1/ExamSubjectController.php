<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreExamSubjectRequest;
use App\Http\Resources\V1\ExamSubjectResource;
use App\Models\Exam;
use App\Models\ExamSubject;
use Illuminate\Http\Request;

class ExamSubjectController extends Controller
{
    public function index(string $examId)
    {
        $exam = Exam::findOrFail($examId);
        $this->authorize('view', $exam);

        $subjects = $exam->subjects()->with(['subject', 'gradeLevel'])->get();
        return ExamSubjectResource::collection($subjects);
    }

    public function store(string $examId, StoreExamSubjectRequest $request)
    {
        $exam = Exam::findOrFail($examId);
        $this->authorize('update', $exam);

        $subject = $exam->subjects()->create($request->validated());

        return new ExamSubjectResource($subject->load(['subject', 'gradeLevel']));
    }

    public function show(string $examId, string $id)
    {
        $subject = ExamSubject::with(['subject', 'gradeLevel', 'exam'])
            ->where('exam_id', $examId)->findOrFail($id);
        $this->authorize('view', $subject);

        return new ExamSubjectResource($subject);
    }

    public function update(string $examId, string $id, StoreExamSubjectRequest $request)
    {
        $subject = ExamSubject::where('exam_id', $examId)->findOrFail($id);
        $this->authorize('update', $subject);

        $subject->update($request->validated());

        return new ExamSubjectResource($subject->fresh(['subject', 'gradeLevel']));
    }

    public function destroy(string $examId, string $id)
    {
        $subject = ExamSubject::where('exam_id', $examId)->findOrFail($id);
        $this->authorize('delete', $subject);

        $subject->delete();

        return response()->noContent();
    }
}