<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\CreateCorrectionRequest;
use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Services\AuditLogger;
use App\Support\SchoolContext;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceCorrectionRequestController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', AttendanceCorrectionRequest::class);

        $query = AttendanceCorrectionRequest::with(['record.student', 'requester'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) $query->where('status', $request->query('status'));

        return response()->json([
            'data' => $query->paginate(20),
        ]);
    }

    public function store(string $recordId, CreateCorrectionRequest $request)
    {
        $this->authorize('create', AttendanceCorrectionRequest::class);

        $record = AttendanceRecord::with('session')->findOrFail($recordId);
        abort_unless($record->session->isApproved(), 422, 'Only approved attendance can be corrected.');

        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $correction = AttendanceCorrectionRequest::create([
            'school_id' => $school->id,
            'attendance_record_id' => $record->id,
            'requested_by' => $request->user()->id,
            'old_status' => $record->status,
            'new_status' => $request->input('new_status'),
            'reason' => $request->input('reason'),
            'status' => 'pending',
        ]);

        return response()->json(['data' => $correction], 201);
    }

    public function approve(string $id, Request $request)
    {
        $correction = AttendanceCorrectionRequest::findOrFail($id);
        $this->authorize('review', $correction);

        $this->applyCorrection($correction, 'approved', $request->user()->id, null);

        return response()->json(['data' => $correction->fresh()]);
    }

    public function reject(string $id, Request $request)
    {
        $correction = AttendanceCorrectionRequest::findOrFail($id);
        $this->authorize('review', $correction);

        $this->applyCorrection($correction, 'rejected', $request->user()->id, $request->input('notes'));

        return response()->json(['data' => $correction->fresh()]);
    }

    private function applyCorrection(AttendanceCorrectionRequest $c, string $decision, int $reviewerId, ?string $notes): void
    {
        if ($c->status !== 'pending') {
            throw new DomainException('Correction already reviewed.');
        }

        DB::transaction(function () use ($c, $decision, $reviewerId, $notes) {
            $c->update([
                'status' => $decision,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'review_notes' => $notes,
            ]);

            if ($decision === 'approved') {
                $c->record->update(['status' => $c->new_status]);
            }
        });

        AuditLogger::log('attendance.correction.'.$decision, $c);
    }
}