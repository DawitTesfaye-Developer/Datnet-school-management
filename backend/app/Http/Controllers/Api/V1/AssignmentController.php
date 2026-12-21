<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreAssignmentRequest;
use App\Http\Requests\V1\UpdateAssignmentRequest;
use App\Http\Resources\V1\AssignmentAttachmentResource;
use App\Http\Resources\V1\AssignmentResource;
use App\Models\Assignment;
use App\Models\Student;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Assignment::class);

        $query = Assignment::with(['section.gradeLevel', 'subject', 'attachments']);

        foreach (['section_id', 'subject_id', 'status', 'academic_year_id'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        $user = $request->user();
        if ($user->hasRole('student')) {
            $student = Student::where('user_id', $user->id)->first();
            if (!$student) {
                return AssignmentResource::collection(collect([]));
            }
            $sectionIds = $student->enrollments()->where('status', 'active')->pluck('section_id');
            $query->whereIn('section_id', $sectionIds)->where('status', 'published');
        }

        return AssignmentResource::collection($query->orderByDesc('due_at')->paginate(20));
    }

    public function show(Request $request, string $id)
    {
        $assignment = Assignment::with(['section.gradeLevel', 'subject', 'academicYear', 'teacher', 'attachments'])
            ->findOrFail($id);
        $this->authorize('view', $assignment);

        $user = $request->user();
        if ($user->hasRole('student')) {
            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                $assignment->load(['mySubmission' => fn ($q) => $q->where('student_id', $student->id)]);
            }
        }

        return new AssignmentResource($assignment);
    }

    public function store(StoreAssignmentRequest $request)
    {
        $this->authorize('create', Assignment::class);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $assignment = Assignment::create(array_merge($request->validated(), [
            'school_id' => $school->id,
            'created_by' => $request->user()->id,
            'status' => 'draft',
        ]));

        return new AssignmentResource($assignment->load(['section.gradeLevel', 'subject', 'attachments']));
    }

    public function update(string $id, UpdateAssignmentRequest $request)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('update', $assignment);
        $assignment->update($request->validated());

        return new AssignmentResource($assignment->fresh(['section.gradeLevel', 'subject', 'attachments']));
    }

    public function destroy(string $id)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('delete', $assignment);

        foreach ($assignment->attachments as $att) {
            Storage::disk('local')->delete($att->path);
        }
        $assignment->delete();

        return response()->noContent();
    }

    public function publish(string $id)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('publish', $assignment);

        $assignment->update(['status' => 'published', 'published_at' => now()]);

        return new AssignmentResource($assignment->fresh(['section.gradeLevel', 'subject', 'attachments']));
    }

    public function close(string $id)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('close', $assignment);
        $assignment->update(['status' => 'closed']);

        return new AssignmentResource($assignment->fresh(['section.gradeLevel', 'subject', 'attachments']));
    }

    public function uploadAttachment(string $id, Request $request)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('update', $assignment);

        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,txt,ppt,pptx,xls,xlsx,jpg,jpeg,png'],
        ]);

        $file = $request->file('file');
        $path = $file->store("assignments/{$assignment->id}", 'local');

        $attachment = $assignment->attachments()->create([
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $request->user()->id,
        ]);

        return new AssignmentAttachmentResource($attachment);
    }

    public function downloadAttachment(string $id, string $attachmentId)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('view', $assignment);

        $attachment = $assignment->attachments()->findOrFail($attachmentId);
        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function deleteAttachment(string $id, string $attachmentId)
    {
        $assignment = Assignment::findOrFail($id);
        $this->authorize('update', $assignment);

        $attachment = $assignment->attachments()->findOrFail($attachmentId);
        Storage::disk('local')->delete($attachment->path);
        $attachment->delete();

        return response()->noContent();
    }
}
