<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'name', 'description', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function components() { return $this->hasMany(SalaryStructureComponent::class)->orderBy('sort_order'); }
    public function employees() { return $this->hasMany(Employee::class); }
}
