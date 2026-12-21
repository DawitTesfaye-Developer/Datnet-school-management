<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollPeriod extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'name', 'start_date', 'end_date', 'payment_date',
        'status', 'generated_by', 'generated_at', 'closed_by', 'closed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'payment_date' => 'date',
            'generated_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function payslips() { return $this->hasMany(Payslip::class); }
    public function generator() { return $this->belongsTo(User::class, 'generated_by'); }
    public function closer() { return $this->belongsTo(User::class, 'closed_by'); }

    public function isDraft(): bool { return $this->status === 'draft'; }
    public function isActive(): bool { return $this->status === 'active'; }
    public function isClosed(): bool { return $this->status === 'closed'; }
}
