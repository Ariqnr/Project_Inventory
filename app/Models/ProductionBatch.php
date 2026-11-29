<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'batch_code',
    'barcode',
    'product_id',
    'quantity',
    'production_line',
    'status',
    'received_by',
    'received_at',
    'allocated_rack_id',
    'allocated_at',
])]
class ProductionBatch extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'received_at' => 'datetime',
            'allocated_at' => 'datetime',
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
     * @return BelongsTo<Rack, $this>
     */
    public function allocatedRack(): BelongsTo
    {
        return $this->belongsTo(Rack::class, 'allocated_rack_id');
    }
}
