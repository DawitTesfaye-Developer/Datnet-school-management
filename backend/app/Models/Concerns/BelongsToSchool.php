<?php

namespace App\Models\Concerns;

use App\Support\SchoolContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::creating(function (Model $model) {
            if (! $model->school_id) {
                $context = app(SchoolContext::class);
                if ($context->has()) {
                    $model->school_id = $context->id();
                }
            }
        });

        static::addGlobalScope('school', function (Builder $builder) {
            $context = app(SchoolContext::class);
            if ($context->has()) {
                $builder->where(
                    $builder->getModel()->getTable().'.school_id',
                    $context->id()
                );
            }
        });
    }

    public function school()
    {
        return $this->belongsTo(\App\Models\School::class);
    }
}