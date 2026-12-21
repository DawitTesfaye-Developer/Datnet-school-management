<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransportRoute extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = ['school_id', 'name', 'description', 'vehicle_id', 'driver_name', 'driver_phone', 'fee_amount', 'is_active'];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'fee_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function vehicle() { return $this->belongsTo(Vehicle::class); }
    public function assignments() { return $this->hasMany(StudentTransportAssignment::class, 'route_id'); }
}
