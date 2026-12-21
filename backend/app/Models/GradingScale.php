<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingScale extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'name', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function items()
    {
        return $this->hasMany(GradingScaleItem::class)->orderByDesc('min_score');
    }

    /** Look up the item that applies to a given percentage score. */
    public function itemForScore(float $score): ?GradingScaleItem
    {
        return $this->items()
            ->where('min_score', '<=', $score)
            ->orderByDesc('min_score')
            ->first();
    }
}