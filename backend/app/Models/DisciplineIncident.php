<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisciplineIncident extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'student_id', 'reported_by', 'occurred_at', 'incident_type', 'category', 'title', 'description', 'location', 'status', 'severity_points'];

    protected $attributes = [
        'status' => 'reported',
        'severity_points' => 0,
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'severity_points' => 'integer',
        ];
    }

    public function student() { return $this->belongsTo(Student::class); }
    public function actions() { return $this->hasMany(DisciplineAction::class, 'incident_id'); }
}
