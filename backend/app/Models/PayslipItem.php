<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PayslipItem extends Model
{
    use HasUuids;

    protected $fillable = ['payslip_id', 'name', 'type', 'amount', 'notes'];

    protected function casts(): array { return ['amount' => 'decimal:2']; }

    public function payslip() { return $this->belongsTo(Payslip::class); }
}
