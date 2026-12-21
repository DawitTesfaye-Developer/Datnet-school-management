<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'plate_number', 'model', 'capacity', 'status', 'purchase_date', 'notes'];

    protected $attributes = [
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function routes() { return $this->hasMany(TransportRoute::class); }
}
