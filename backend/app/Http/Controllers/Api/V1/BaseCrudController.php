<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

abstract class BaseCrudController extends Controller
{
    abstract protected function modelClass(): string;
    abstract protected function resourceClass(): string;
    abstract protected function storeRequestClass(): string;
    abstract protected function updateRequestClass(): string;

    /** Relations to eager-load on index/show. */
    protected function with(): array { return []; }

    /** Query params that filter the index query (exact match). */
    protected function filterable(): array { return []; }

    /** Default sort column. */
    protected function defaultSort(): string { return 'created_at'; }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', $this->modelClass());

        $query = $this->modelClass()::query()->with($this->with());

        foreach ($this->filterable() as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->query($field));
            }
        }

        $perPage = min((int) $request->query('per_page', 15), 100);

        return $this->resourceClass()::collection(
            $query->orderBy($this->defaultSort(), 'desc')->paginate($perPage)
        );
    }

    public function show(string $id)
    {
        $model = $this->findOrFail($id);
        $this->authorize('view', $model);

        return new ($this->resourceClass())($model->load($this->with()));
    }

    public function store()
    {
        $this->authorize('create', $this->modelClass());

        $request = app($this->storeRequestClass());
        $model = $this->modelClass()::create($request->validated());

        return new ($this->resourceClass())($model->load($this->with()));
    }

    public function update(string $id)
    {
        $model = $this->findOrFail($id);
        $this->authorize('update', $model);

        $request = app($this->updateRequestClass());
        $model->update($request->validated());

        return new ($this->resourceClass())($model->fresh($this->with()));
    }

    public function destroy(string $id)
    {
        $model = $this->findOrFail($id);
        $this->authorize('delete', $model);

        $model->delete();

        return response()->noContent();
    }

    protected function findOrFail(string $id): Model
    {
        $model = $this->modelClass()::query()->find($id);
        abort_unless($model, 404);

        return $model;
    }
}