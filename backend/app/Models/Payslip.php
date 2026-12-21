<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payslip extends Model
{
    use BelongsToSchool, HasUuids, HasFactory;

    protected $fillable = [
        'school_id', 'employee_id', 'payroll_period_id', 'payslip_number',
        'position', 'department_name', 'basic_salary', 'total_allowances',
        'total_deductions', 'gross_pay', 'net_pay', 'currency', 'status',
        'paid_at', 'paid_by', 'payment_method', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'total_allowances' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'gross_pay' => 'decimal:2',
            'net_pay' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function employee() { return $this->belongsTo(Employee::class); }
    public function payrollPeriod() { return $this->belongsTo(PayrollPeriod::class); }
    public function items() { return $this->hasMany(PayslipItem::class); }
    public function payer() { return $this->belongsTo(User::class, 'paid_by'); }

    public function isPaid(): bool { return $this->status === 'paid'; }
    public function isGenerated(): bool { return $this->status === 'generated'; }
}
