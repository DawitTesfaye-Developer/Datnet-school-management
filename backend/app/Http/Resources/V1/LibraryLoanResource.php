<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibraryLoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_copy_id' => $this->book_copy_id,
            'student_id' => $this->student_id,
            'borrowed_at' => $this->borrowed_at?->toIso8601String(),
            'due_at' => $this->due_at?->toIso8601String(),
            'returned_at' => $this->returned_at?->toIso8601String(),
            'status' => $this->status,
            'fine_amount' => $this->fine_amount,
            'notes' => $this->notes,
            'issued_by' => $this->issued_by,
            'received_by' => $this->received_by,
        ];
    }
}
