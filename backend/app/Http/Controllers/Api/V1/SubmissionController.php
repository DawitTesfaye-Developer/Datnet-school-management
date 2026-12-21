<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\GradeSubmissionRequest;
use App\Http\Resources\V1\SubmissionResource;
use App\Models\Assignment;
use App\Models\Student;
use App\Models\Submission;
use App\Services\SubmissionService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SubmissionController extends Controller
{
    public function __construct(private SubmissionService $submissions) {}

    public function store(string $assignmentId, Request $request)
    {
        $assignment = Assignment::findOrFail($assignmentId);
        $this->authorize('view', $assignment);

        $student = Student::where('user_id', $request->user()->id)->first();
        abort_unless($student, 403, 'This account is not linked to a student record.');

        $request->validate([
            'content' => ['nullable', 'string', 'max:10000'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,txt,ppt,pptx,xls,xlsx,jpg,jpeg,png'],
        ]);

        try {
            $submission = $this->submissions->submit($assignment, $student, $request);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new SubmissionResource($submission);
    }

    public function indexByAssignment(Request $request, string $assignmentId)
    {
        $assignment = Assignment::findOrFail($assignmentId);
        $this->authorize('view', $assignment);
        abort_unless($request->user()->hasPermissionTo('submission.grade'), 403);

        $submissions = $assignment->submissions()->with(['student', 'attachments'])
            ->orderByDesc('submitted_at')->get();

        return SubmissionResource::collection($submissions);
    }

    public function show(string $id)
    {
        $submission = Submission::with(['assignment', 'student', 'attachments'])->findOrFail($id);
        $this->authorize('view', $submission);

        return new SubmissionResource($submission);
    }

    public function grade(string $id, GradeSubmissionRequest $request)
    {
        $submission = Submission::with('assignment')->findOrFail($id);
        $this->authorize('grade', $submission);

        try {
            $submission = $this->submissions->grade(
                $submission,
                (float) $request->input('score'),
                $request->input('feedback'),
                $request->user()->id,
            );
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new SubmissionResource($submission);
    }

    public function downloadAttachment(string $submissionId, string $attachmentId)
    {
        $submission = Submission::with('assignment')->findOrFail($submissionId);
        $this->authorize('view', $submission);

        $attachment = $submission->attachments()->findOrFail($attachmentId);
        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
