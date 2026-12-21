<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisciplineAction extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'incident_id', 'action_type', 'description', 'decided_by', 'decided_at', 'effective_from', 'effective_to', 'notes'];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
        ];
    }

    public function incident() { return $this->belongsTo(DisciplineIncident::class, 'incident_id'); }
}
