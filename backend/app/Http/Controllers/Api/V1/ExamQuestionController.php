<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ExamQuestionResource;
use App\Models\ExamQuestion;
use App\Models\ExamSubject;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamQuestionController extends Controller
{
    /** List questions for an exam_subject (includes correct answers for teachers). */
    public function index(string $examSubjectId)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(
            auth()->user()->hasPermissionTo('exam.manage')
            || auth()->user()->hasRole('super_admin')
            || auth()->user()->school_id === $subject->exam->school_id,
            403,
        );

        return ExamQuestionResource::collection(
            $subject->questions()->orderBy('order')->get()
        );
    }

    /** Create a question. */
    public function store(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $validated = $this->validateQuestion($request);

        // Default order = next available
        $nextOrder = ($subject->questions()->max('order') ?? 0) + 1;
        $validated['order'] = $validated['order'] ?? $nextOrder;
        $validated['exam_subject_id'] = $subject->id;

        $question = ExamQuestion::create($validated);

        AuditLogger::log('exam.question.created', $question);

        return new ExamQuestionResource($question);
    }

    /** Update a question. */
    public function update(string $examSubjectId, string $id, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $question = $subject->questions()->findOrFail($id);
        $validated = $this->validateQuestion($request, isUpdate: true);

        $question->update($validated);

        AuditLogger::log('exam.question.updated', $question);

        return new ExamQuestionResource($question->fresh());
    }

    /** Delete a question. */
    public function destroy(string $examSubjectId, string $id)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $question = $subject->questions()->findOrFail($id);
        $question->delete();

        return response()->noContent();
    }

    /** Bulk-create many questions at once (for pasting a whole test). */
    public function bulkStore(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::with('exam')->findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:200'],
            'questions.*.question_text' => ['required', 'string', 'max:5000'],
            'questions.*.question_type' => ['required', 'in:mcq,true_false,short_answer,essay'],
            'questions.*.marks' => ['required', 'numeric', 'min:0.5', 'max:100'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.correct_answer' => ['nullable', 'string', 'max:1000'],
            'questions.*.explanation' => ['nullable', 'string', 'max:5000'],
        ]);

        $nextOrder = ($subject->questions()->max('order') ?? 0) + 1;
        $created = DB::transaction(function () use ($request, $subject, $nextOrder) {
            $rows = [];
            foreach ($request->input('questions') as $i => $q) {
                $rows[] = ExamQuestion::create([
                    'exam_subject_id' => $subject->id,
                    'question_text' => $q['question_text'],
                    'question_type' => $q['question_type'],
                    'marks' => $q['marks'],
                    'order' => $nextOrder + $i,
                    'options' => $q['options'] ?? null,
                    'correct_answer' => $q['correct_answer'] ?? null,
                    'explanation' => $q['explanation'] ?? null,
                ]);
            }
            return $rows;
        });

        AuditLogger::log('exam.questions.bulk_created', $subject, ['count' => count($created)]);

        return ExamQuestionResource::collection(collect($created));
    }

    /** Reorder questions. Body: { question_ids: ["uuid1", "uuid2", ...] } in the new order. */
    public function reorder(string $examSubjectId, Request $request)
    {
        $subject = ExamSubject::findOrFail($examSubjectId);
        abort_unless(auth()->user()->hasPermissionTo('exam.manage'), 403);

        $request->validate([
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => ['required', 'uuid', 'exists:exam_questions,id'],
        ]);

        DB::transaction(function () use ($request, $subject) {
            foreach ($request->input('question_ids') as $i => $id) {
                ExamQuestion::where('exam_subject_id', $subject->id)
                    ->where('id', $id)
                    ->update(['order' => $i + 1]);
            }
        });

        return ExamQuestionResource::collection(
            $subject->questions()->orderBy('order')->get()
        );
    }

    private function validateQuestion(Request $request, bool $isUpdate = false): array
    {
        $prefix = $isUpdate ? 'sometimes' : 'required';

        $rules = [
            'question_text' => ['sometimes', 'string', 'max:5000', $prefix],
            'question_type' => ['sometimes', 'in:mcq,true_false,short_answer,essay', $prefix],
            'marks' => ['sometimes', 'numeric', 'min:0.5', 'max:100', $prefix],
            'order' => ['sometimes', 'integer', 'min:0'],
            'options' => ['nullable', 'array'],
            'options.*.id' => ['required_with:options', 'string', 'max:5'],
            'options.*.text' => ['required_with:options', 'string', 'max:1000'],
            'correct_answer' => ['nullable', 'string', 'max:1000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
        ];

        $validated = $request->validate($rules);

        if (($validated['question_type'] ?? null) === 'mcq') {
            $options = $validated['options'] ?? [];
            if (count($options) < 2) {
                abort(422, 'MCQ questions need at least 2 options.');
            }
            $correct = $validated['correct_answer'] ?? null;
            if ($correct && !in_array($correct, array_column($options, 'id'), true)) {
                abort(422, 'Correct answer must match one of the option ids.');
            }
        }

        return $validated;
    }
}
