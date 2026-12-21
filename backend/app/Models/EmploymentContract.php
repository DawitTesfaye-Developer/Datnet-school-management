<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmploymentContract extends Model
{
    use HasUuids, HasFactory;

    protected $fillable = [
        'employee_id', 'contract_type', 'start_date', 'end_date',
        'salary', 'currency', 'terms', 'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'salary' => 'decimal:2',
        ];
    }

    public function employee() { return $this->belongsTo(Employee::class); }
}