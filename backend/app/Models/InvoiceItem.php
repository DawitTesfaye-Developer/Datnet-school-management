<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class InvoiceItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'invoice_id', 'fee_structure_item_id', 'description', 'quantity', 'unit_price', 'line_total', 'discount',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'line_total' => 'decimal:2', 'discount' => 'decimal:2'];
    }

    public function invoice() { return $this->belongsTo(Invoice::class); }
    public function feeStructureItem() { return $this->belongsTo(FeeStructureItem::class); }
}
