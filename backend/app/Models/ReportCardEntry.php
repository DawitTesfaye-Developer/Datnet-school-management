<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportCardEntry extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'report_card_id', 'subject_id',
        'weighted_score', 'max_possible',
        'letter_grade', 'gpa_points', 'remarks',
    ];

    protected function casts(): array
    {
        return [
            'weighted_score' => 'decimal:2',
            'max_possible' => 'decimal:2',
            'gpa_points' => 'decimal:2',
        ];
    }

    public function reportCard() { return $this->belongsTo(ReportCard::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
}
