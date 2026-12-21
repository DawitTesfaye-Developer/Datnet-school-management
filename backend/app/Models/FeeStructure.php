<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FeeStructure extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'academic_year_id', 'grade_level_id', 'name', 'description', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function gradeLevel() { return $this->belongsTo(GradeLevel::class); }
    public function items() { return $this->hasMany(FeeStructureItem::class); }
    public function invoices() { return $this->hasMany(Invoice::class); }

    public function total(): float
    {
        return (float) $this->items()->sum('amount');
    }
}
