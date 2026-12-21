<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeLevel extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'name', 'level', 'stage'];

    protected function casts(): array
    {
        return ['level' => 'integer'];
    }

    public function sections()
    {
        return $this->hasMany(Section::class);
    }

    public function curricula()
    {
        return $this->hasMany(Curriculum::class);
    }

    public function admissionApplications()
    {
        return $this->hasMany(AdmissionApplication::class);
    }
}