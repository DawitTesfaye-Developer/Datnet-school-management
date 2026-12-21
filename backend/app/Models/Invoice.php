<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'term_id', 'fee_structure_id',
        'invoice_number', 'issued_date', 'due_date', 'subtotal', 'discount_total',
        'total', 'paid_amount', 'balance', 'currency', 'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
            'due_date' => 'date',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function student() { return $this->belongsTo(Student::class); }
    public function academicYear() { return $this->belongsTo(AcademicYear::class); }
    public function term() { return $this->belongsTo(Term::class); }
    public function feeStructure() { return $this->belongsTo(FeeStructure::class); }
    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function refunds() { return $this->hasMany(Refund::class); }

    public function isVoid(): bool { return $this->status === 'void'; }
    public function isPaid(): bool { return $this->status === 'paid'; }
}
