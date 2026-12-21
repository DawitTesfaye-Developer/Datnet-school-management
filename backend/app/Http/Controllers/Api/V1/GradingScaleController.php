<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreGradingScaleRequest;
use App\Http\Resources\V1\GradingScaleResource;
use App\Models\GradingScale;
use App\Models\GradingScaleItem;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradingScaleController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', GradingScale::class);
        return GradingScaleResource::collection(
            GradingScale::with('items')->orderBy('name')->get()
        );
    }

    public function show(string $id)
    {
        $scale = GradingScale::with('items')->findOrFail($id);
        $this->authorize('view', $scale);
        return new GradingScaleResource($scale);
    }

    public function store(StoreGradingScaleRequest $request)
    {
        $this->authorize('create', GradingScale::class);

        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $scale = DB::transaction(function () use ($request, $school) {
            // Only one active scale per school.
            if ($request->boolean('is_active')) {
                GradingScale::where('school_id', $school->id)->update(['is_active' => false]);
            }

            $scale = GradingScale::create([
                'school_id' => $school->id,
                'name' => $request->input('name'),
                'is_active' => $request->boolean('is_active'),
            ]);

            foreach ($request->input('items') as $item) {
                $scale->items()->create([
                    'grade' => $item['grade'],
                    'min_score' => $item['min_score'],
                    'gpa_points' => $item['gpa_points'] ?? null,
                    'description' => $item['description'] ?? null,
                ]);
            }

            return $scale;
        });

        return new GradingScaleResource($scale->load('items'));
    }

    public function update(string $id, StoreGradingScaleRequest $request)
    {
        $scale = GradingScale::findOrFail($id);
        $this->authorize('update', $scale);

        DB::transaction(function () use ($request, $scale) {
            if ($request->boolean('is_active')) {
                GradingScale::where('school_id', $scale->school_id)
                    ->where('id', '!=', $scale->id)
                    ->update(['is_active' => false]);
            }

            $scale->update([
                'name' => $request->input('name'),
                'is_active' => $request->boolean('is_active'),
            ]);

            // Replace items wholesale.
            $scale->items()->delete();
            foreach ($request->input('items') as $item) {
                $scale->items()->create([
                    'grade' => $item['grade'],
                    'min_score' => $item['min_score'],
                    'gpa_points' => $item['gpa_points'] ?? null,
                    'description' => $item['description'] ?? null,
                ]);
            }
        });

        return new GradingScaleResource($scale->fresh('items'));
    }

    public function destroy(string $id)
    {
        $scale = GradingScale::findOrFail($id);
        $this->authorize('delete', $scale);

        if ($scale->is_active) {
            abort(422, 'Cannot delete an active grading scale.');
        }

        $scale->delete();

        return response()->noContent();
    }
}