<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Student;
use App\Models\Submission;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubmissionService
{
    public function submit(Assignment $assignment, Student $student, Request $request): Submission
    {
        if (!$assignment->isPublished()) {
            throw new DomainException('Only published assignments can be submitted.');
        }
        if ($assignment->isClosed()) {
            throw new DomainException('This assignment is closed.');
        }

        $isLate = now()->gt($assignment->due_at);
        if ($isLate && !$assignment->allow_late_submission) {
            throw new DomainException('Late submissions are not allowed for this assignment.');
        }

        $existing = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && !$assignment->allow_resubmission) {
            throw new DomainException('This assignment does not allow resubmission.');
        }

        return DB::transaction(function () use ($assignment, $student, $request, $existing, $isLate) {
            if ($existing) {
                $existing->update([
                    'content' => $request->input('content'),
                    'submitted_at' => now(),
                    'is_late' => $isLate,
                    'score' => null,
                    'feedback' => null,
                    'graded_at' => null,
                    'graded_by' => null,
                    'status' => 'submitted',
                ]);
                $submission = $existing;
            } else {
                $submission = Submission::create([
                    'assignment_id' => $assignment->id,
                    'student_id' => $student->id,
                    'content' => $request->input('content'),
                    'submitted_at' => now(),
                    'is_late' => $isLate,
                    'status' => 'submitted',
                ]);
            }

            foreach ($request->file('files', []) as $file) {
                $path = $file->store("assignments/{$assignment->id}/submissions/{$submission->id}", 'local');
                $submission->attachments()->create([
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => $file->getClientMimeType(),
                    'size_bytes' => $file->getSize(),
                ]);
            }

            AuditLogger::log($existing ? 'submission.resubmitted' : 'submission.created', $submission);

            return $submission->fresh(['attachments', 'student']);
        });
    }

    public function grade(Submission $submission, float $score, ?string $feedback, int $gradedBy): Submission
    {
        $assignment = $submission->assignment;
        if ($score > (float) $assignment->max_score) {
            throw new DomainException("Score {$score} exceeds max {$assignment->max_score}.");
        }

        $submission->update([
            'score' => $score,
            'feedback' => $feedback,
            'graded_at' => now(),
            'graded_by' => $gradedBy,
            'status' => 'graded',
        ]);

        AuditLogger::log('submission.graded', $submission, ['score' => $score]);

        return $submission->fresh(['student', 'attachments']);
    }
}
