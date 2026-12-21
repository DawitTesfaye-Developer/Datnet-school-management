<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SalaryStructureComponent extends Model
{
    use HasUuids;

    protected $fillable = ['salary_structure_id', 'name', 'type', 'amount_type', 'amount', 'is_taxable', 'sort_order'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_taxable' => 'boolean', 'sort_order' => 'integer'];
    }

    public function structure() { return $this->belongsTo(SalaryStructure::class, 'salary_structure_id'); }
}
