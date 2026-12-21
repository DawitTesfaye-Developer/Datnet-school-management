<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class NumberGenerator
{
    /**
     * Generates "{CODE}-{PREFIX}-{YEAR}-{0001}" or "{CODE}-{YEAR}-{0001}" when prefix is null.
     * Must be called inside a transaction (lockForUpdate needs one).
     *
     * @param  class-string<Model>  $modelClass
     */
    public function next(
        string $modelClass,
        string $column,
        School $school,
        ?string $prefix = null,
        ?int $year = null,
    ): string {
        $year ??= (int) now()->format('Y');

        $segments = array_filter([$school->code, $prefix, (string) $year]);
        $fullPrefix = implode('-', $segments).'-';

        $last = $modelClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where($column, 'like', $fullPrefix.'%')
            ->orderByDesc($column)
            ->lockForUpdate()
            ->value($column);

        $next = $last ? (int) substr($last, strlen($fullPrefix)) + 1 : 1;

        return $fullPrefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}