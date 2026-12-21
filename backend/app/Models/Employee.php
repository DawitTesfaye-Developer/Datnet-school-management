<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use BelongsToSchool, HasUuids, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'user_id', 'employee_number', 'first_name', 'last_name', 'middle_name',
        'email', 'phone', 'date_of_birth', 'gender', 'national_id', 'address',
        'position', 'department_id', 'salary_structure_id', 'hire_date', 'termination_date', 'status', 'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'hire_date' => 'date',
            'termination_date' => 'date',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function department() { return $this->belongsTo(Department::class); }
    public function contracts() { return $this->hasMany(EmploymentContract::class); }
    public function teacher() { return $this->hasOne(Teacher::class); }

    public function activeContract()
    {
        return $this->hasOne(EmploymentContract::class)
            ->where('status', 'active')
            ->latest('start_date');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name}");
    }

    public function salaryStructure() { return $this->belongsTo(SalaryStructure::class); }
    public function payslips() { return $this->hasMany(Payslip::class); }
}