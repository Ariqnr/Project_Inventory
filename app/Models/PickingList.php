<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'document_number',
    'picking_date',
    'customer_name',
    'product_id',
    'requested_qty',
    'picked_qty',
    'status',
    'discrepancy_note',
    'picked_by',
    'completed_at',
])]
class PickingList extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'picking_date' => 'date',
            'requested_qty' => 'integer',
            'picked_qty' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Method updateStatus() sesuai Class Diagram PickingList.
     */
    public function updateStatus(string $status, ?string $note = null, ?string $pickedBy = null): void
    {
        $this->update([
            'status' => $status,
            'discrepancy_note' => $note ?? $this->discrepancy_note,
            'picked_by' => $pickedBy ?? $this->picked_by,
            'completed_at' => $status === 'selesai_siap_kirim' ? now() : $this->completed_at,
        ]);
    }
}
