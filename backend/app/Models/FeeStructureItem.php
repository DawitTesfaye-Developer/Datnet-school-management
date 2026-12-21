<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FeeStructureItem extends Model
{
    use HasUuids;

    protected $fillable = ['fee_structure_id', 'category', 'name', 'description', 'amount', 'currency', 'is_optional'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'is_optional' => 'boolean'];
    }

    public function structure() { return $this->belongsTo(FeeStructure::class, 'fee_structure_id'); }
}
