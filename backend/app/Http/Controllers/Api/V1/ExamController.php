<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreExamRequest;
use App\Http\Resources\V1\ExamResource;
use App\Models\Exam;
use App\Services\GradingService;
use App\Services\NotificationDispatcher;
use App\Support\SchoolContext;
use DomainException;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function __construct(private GradingService $grading) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Exam::class);

        $query = Exam::with(['academicYear', 'term'])->orderByDesc('starts_on');

        foreach (['status', 'type', 'academic_year_id', 'term_id'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        return ExamResource::collection($query->paginate(20));
    }

    public function show(string $id)
    {
        $exam = Exam::with(['academicYear', 'term', 'subjects.subject', 'subjects.gradeLevel'])
            ->findOrFail($id);
        $this->authorize('view', $exam);

        return new ExamResource($exam);
    }

    public function store(StoreExamRequest $request)
    {
        $this->authorize('create', Exam::class);

        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $exam = Exam::create(array_merge($request->validated(), [
            'school_id' => $school->id,
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]));

        return new ExamResource($exam->load(['academicYear', 'term']));
    }

    public function update(string $id, StoreExamRequest $request)
    {
        $exam = Exam::findOrFail($id);
        $this->authorize('update', $exam);

        $exam->update($request->validated());

        return new ExamResource($exam->fresh(['academicYear', 'term']));
    }

    public function destroy(string $id)
    {
        $exam = Exam::findOrFail($id);
        $this->authorize('delete', $exam);

        $exam->delete();

        return response()->noContent();
    }

    public function activate(string $id)
    {
        $exam = Exam::findOrFail($id);
        $this->authorize('activate', $exam);

        if ($exam->subjects()->count() === 0) {
            abort(422, 'Add at least one subject before activating the exam.');
        }

        $exam->update(['status' => 'active']);

        return new ExamResource($exam->fresh());
    }

    public function publish(string $id, Request $request)
    {
        $exam = Exam::findOrFail($id);
        $this->authorize('publish', $exam);

        try {
            $exam = $this->grading->publishExam($exam, $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        // Notify enrolled students
        try {
            app(NotificationDispatcher::class)->onExamPublished($exam);
        } catch (\Throwable $e) { /* non-blocking */ }

        return new ExamResource($exam);
    }
}