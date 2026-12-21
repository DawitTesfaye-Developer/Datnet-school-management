<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'invoice_id', 'student_id', 'payment_number', 'amount', 'currency',
        'method', 'reference', 'paid_at', 'status', 'recorded_by', 'verified_by', 'verified_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function student() { return $this->belongsTo(Student::class); }
    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }
    public function refunds() { return $this->hasMany(Refund::class); }

    public function isPending(): bool { return $this->status === 'pending'; }
    public function isVerified(): bool { return $this->status === 'verified'; }
    public function isReversed(): bool { return $this->status === 'reversed'; }
}
