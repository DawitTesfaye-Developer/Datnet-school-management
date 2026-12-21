<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\GenerateReportCardsRequest;
use App\Http\Resources\V1\ReportCardResource;
use App\Models\AcademicYear;
use App\Models\ReportCard;
use App\Models\Section;
use App\Models\Student;
use App\Models\Term;
use App\Services\ReportCardService;
use DomainException;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    public function __construct(private ReportCardService $service) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', ReportCard::class);

        $query = ReportCard::with(['student', 'academicYear', 'term', 'section', 'entries.subject'])
            ->orderByDesc('published_at')
            ->orderByDesc('created_at');

        foreach (['student_id', 'section_id', 'academic_year_id', 'term_id', 'status'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        return ReportCardResource::collection($query->paginate(20));
    }

    public function show(string $id)
    {
        $card = ReportCard::with(['student', 'academicYear', 'term', 'section', 'entries.subject'])
            ->findOrFail($id);
        $this->authorize('view', $card);

        return new ReportCardResource($card);
    }

    public function generateForSection(GenerateReportCardsRequest $request)
    {
        $this->authorize('generate', ReportCard::class);
        $request->validate(['section_id' => ['required', 'uuid', 'exists:sections,id']]);

        $section = Section::findOrFail($request->input('section_id'));
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));
        $term = $request->filled('term_id') ? Term::findOrFail($request->input('term_id')) : null;

        $cards = $this->service->generateForSection($section, $year, $term, $request->user()->id);

        return ReportCardResource::collection(
            collect($cards)->map->load(['student', 'academicYear', 'term', 'section', 'entries.subject'])
        );
    }

    public function generateForStudent(string $studentId, GenerateReportCardsRequest $request)
    {
        $this->authorize('generate', ReportCard::class);

        $student = Student::findOrFail($studentId);
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));
        $term = $request->filled('term_id') ? Term::findOrFail($request->input('term_id')) : null;

        try {
            $card = $this->service->generateForStudent($student, $year, $term, $request->user()->id);
        } catch (DomainException $e) {
            abort(422, $e->getMessage());
        }

        return new ReportCardResource($card->load(['student', 'academicYear', 'term', 'section', 'entries.subject']));
    }

    public function publishForSection(GenerateReportCardsRequest $request)
    {
        $this->authorize('generate', ReportCard::class);
        abort_unless($request->user()->hasPermissionTo('grade.publish'), 403);
        $request->validate(['section_id' => ['required', 'uuid', 'exists:sections,id']]);

        $section = Section::findOrFail($request->input('section_id'));
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));
        $term = $request->filled('term_id') ? Term::findOrFail($request->input('term_id')) : null;

        $count = $this->service->publishForSection($section, $year, $term, $request->user()->id);

        return response()->json([
            'data' => ['published_count' => $count],
        ]);
    }

    public function eligibility(string $studentId, Request $request)
    {
        $this->authorize('viewAny', ReportCard::class);

        $student = Student::findOrFail($studentId);
        $year = AcademicYear::findOrFail($request->query('academic_year_id', $student->school->settings['current_year_id'] ?? null));

        $passMark = (float) $request->query('pass_mark', 50);

        return response()->json([
            'data' => $this->service->promotionEligibility($student, $year, $passMark),
        ]);
    }

    public function destroy(string $id)
    {
        $card = ReportCard::findOrFail($id);
        $this->authorize('delete', $card);

        $card->delete();

        return response()->noContent();
    }
}
