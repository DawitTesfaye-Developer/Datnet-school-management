<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreFeeStructureRequest;
use App\Http\Resources\V1\FeeStructureResource;
use App\Models\FeeStructure;
use App\Models\FeeStructureItem;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FeeStructureController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', FeeStructure::class);

        $query = FeeStructure::with(['academicYear', 'gradeLevel', 'items']);

        foreach (['academic_year_id', 'grade_level_id'] as $f) {
            if ($request->filled($f)) $query->where($f, $request->query($f));
        }

        return FeeStructureResource::collection($query->orderBy('name')->paginate(20));
    }

    public function show(string $id)
    {
        $fs = FeeStructure::with(['academicYear', 'gradeLevel', 'items'])->findOrFail($id);
        $this->authorize('view', $fs);

        return new FeeStructureResource($fs);
    }

    public function store(StoreFeeStructureRequest $request)
    {
        $this->authorize('create', FeeStructure::class);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $fs = DB::transaction(function () use ($request, $school) {
            $fs = FeeStructure::create([
                'school_id' => $school->id,
                'academic_year_id' => $request->input('academic_year_id'),
                'grade_level_id' => $request->input('grade_level_id'),
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'is_active' => $request->boolean('is_active', true),
            ]);

            foreach ($request->input('items') as $item) {
                $fs->items()->create([
                    'category' => $item['category'],
                    'name' => $item['name'],
                    'description' => $item['description'] ?? null,
                    'amount' => $item['amount'],
                    'currency' => $item['currency'] ?? 'ETB',
                    'is_optional' => $item['is_optional'] ?? false,
                ]);
            }

            return $fs;
        });

        return new FeeStructureResource($fs->load(['academicYear', 'gradeLevel', 'items']));
    }

    public function update(StoreFeeStructureRequest $request, string $id)
    {
        $fs = FeeStructure::findOrFail($id);
        $this->authorize('update', $fs);

        DB::transaction(function () use ($request, $fs) {
            $fs->update([
                'academic_year_id' => $request->input('academic_year_id'),
                'grade_level_id' => $request->input('grade_level_id'),
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'is_active' => $request->boolean('is_active', $fs->is_active),
            ]);

            $fs->items()->delete();
            foreach ($request->input('items') as $item) {
                $fs->items()->create([
                    'category' => $item['category'],
                    'name' => $item['name'],
                    'description' => $item['description'] ?? null,
                    'amount' => $item['amount'],
                    'currency' => $item['currency'] ?? 'ETB',
                    'is_optional' => $item['is_optional'] ?? false,
                ]);
            }
        });

        return new FeeStructureResource($fs->fresh(['academicYear', 'gradeLevel', 'items']));
    }

    public function destroy(string $id)
    {
        $fs = FeeStructure::findOrFail($id);
        $this->authorize('delete', $fs);

        if ($fs->invoices()->count() > 0) {
            abort(422, 'Cannot delete a fee structure that has invoices.');
        }

        $fs->delete();

        return response()->noContent();
    }
}
