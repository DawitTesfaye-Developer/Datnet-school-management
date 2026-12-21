<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'payment_date' => $this->payment_date?->toDateString(),
            'status' => $this->status,
            'generated_at' => $this->generated_at?->toIso8601String(),
            'closed_at' => $this->closed_at?->toIso8601String(),
            'notes' => $this->notes,
            'payslips' => PayslipResource::collection($this->whenLoaded('payslips')),
            'summary' => $this->when($this->relationLoaded('payslips'), function () {
                $slips = $this->payslips;
                return [
                    'payslip_count' => $slips->count(),
                    'paid_count' => $slips->where('status', 'paid')->count(),
                    'total_net' => round((float) $slips->sum('net_pay'), 2),
                ];
            }),
        ];
    }
}
