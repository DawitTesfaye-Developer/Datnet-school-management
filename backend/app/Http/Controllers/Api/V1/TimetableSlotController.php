<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\V1\StoreTimetableSlotRequest;
use App\Http\Requests\V1\UpdateTimetableSlotRequest;
use App\Http\Resources\V1\TimetableSlotResource;
use App\Models\TimetableSlot;
use Illuminate\Http\Request;

class TimetableSlotController extends BaseCrudController
{
    protected function modelClass(): string { return TimetableSlot::class; }
    protected function resourceClass(): string { return TimetableSlotResource::class; }
    protected function storeRequestClass(): string { return StoreTimetableSlotRequest::class; }
    protected function updateRequestClass(): string { return UpdateTimetableSlotRequest::class; }
    protected function with(): array { return ['section.gradeLevel', 'subject', 'teacher', 'classroom']; }
    protected function filterable(): array { return ['section_id', 'subject_id', 'teacher_id', 'day_of_week']; }
    protected function defaultSort(): string { return 'start_time'; }

    /**
     * GET /api/v1/timetables/by-section/{section}
     * Convenience endpoint that returns slots grouped by weekday.
     */
    public function bySection(string $sectionId)
    {
        $this->authorize('viewAny', TimetableSlot::class);

        $slots = TimetableSlot::with(['subject', 'teacher', 'classroom'])
            ->where('section_id', $sectionId)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        return response()->json([
            'data' => $slots->map(fn ($daySlots) =>
                TimetableSlotResource::collection($daySlots)
            ),
        ]);
    }
}