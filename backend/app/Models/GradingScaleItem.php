<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingScaleItem extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = ['grading_scale_id', 'grade', 'min_score', 'gpa_points', 'description'];

    protected function casts(): array
    {
        return [
            'min_score' => 'decimal:2',
            'gpa_points' => 'decimal:2',
        ];
    }

    public function scale()
    {
        return $this->belongsTo(GradingScale::class, 'grading_scale_id');
    }
}