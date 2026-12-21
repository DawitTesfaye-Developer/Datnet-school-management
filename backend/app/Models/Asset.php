<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'name', 'code', 'category', 'serial_number', 'brand', 'model', 'purchase_date', 'purchase_price', 'currency', 'location', 'condition', 'status'];

    protected $attributes = [
        'condition' => 'good',
        'status' => 'available',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'datetime',
            'purchase_price' => 'decimal:2',
        ];
    }

    public function allocations() { return $this->hasMany(AssetAllocation::class); }
}
