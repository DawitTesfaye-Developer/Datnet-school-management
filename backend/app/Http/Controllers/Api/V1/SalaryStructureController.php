<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreSalaryStructureRequest;
use App\Http\Resources\V1\SalaryStructureResource;
use App\Models\SalaryStructure;
use App\Support\SchoolContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalaryStructureController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SalaryStructure::class);
        $query = SalaryStructure::with('components');
        if ($request->filled('is_active')) $query->where('is_active', $request->boolean('is_active'));
        return SalaryStructureResource::collection($query->orderBy('name')->paginate(20));
    }

    public function show(string $id)
    {
        $s = SalaryStructure::with('components')->findOrFail($id);
        $this->authorize('view', $s);
        return new SalaryStructureResource($s);
    }

    public function store(StoreSalaryStructureRequest $request)
    {
        $this->authorize('create', SalaryStructure::class);
        $school = app(SchoolContext::class)->get();
        abort_unless($school, 422, 'No school context.');

        $structure = DB::transaction(function () use ($request, $school) {
            $s = SalaryStructure::create([
                'school_id' => $school->id,
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'is_active' => $request->boolean('is_active', true),
            ]);
            foreach ($request->input('components') as $i => $c) {
                $s->components()->create([
                    'name' => $c['name'],
                    'type' => $c['type'],
                    'amount_type' => $c['amount_type'],
                    'amount' => $c['amount'],
                    'is_taxable' => $c['is_taxable'] ?? false,
                    'sort_order' => $c['sort_order'] ?? $i,
                ]);
            }
            return $s;
        });

        return new SalaryStructureResource($structure->load('components'));
    }

    public function update(StoreSalaryStructureRequest $request, string $id)
    {
        $s = SalaryStructure::findOrFail($id);
        $this->authorize('update', $s);

        DB::transaction(function () use ($request, $s) {
            $s->update([
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'is_active' => $request->boolean('is_active', $s->is_active),
            ]);
            $s->components()->delete();
            foreach ($request->input('components') as $i => $c) {
                $s->components()->create([
                    'name' => $c['name'],
                    'type' => $c['type'],
                    'amount_type' => $c['amount_type'],
                    'amount' => $c['amount'],
                    'is_taxable' => $c['is_taxable'] ?? false,
                    'sort_order' => $c['sort_order'] ?? $i,
                ]);
            }
        });

        return new SalaryStructureResource($s->fresh('components'));
    }

    public function destroy(string $id)
    {
        $s = SalaryStructure::findOrFail($id);
        $this->authorize('delete', $s);
        $s->delete();
        return response()->noContent();
    }
}
