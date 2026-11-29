<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'sku',
    'name',
    'unit',
    'unit_price',
    'current_stock',
    'min_safety_stock',
    'reorder_quantity',
    'supplier_id',
    'rack_id',
    'warehouse_status',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'current_stock' => 'integer',
            'min_safety_stock' => 'integer',
            'reorder_quantity' => 'integer',
            'supplier_id' => 'integer',
            'rack_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * Relasi ke Rak penyimpanan (id_rak pada Class Diagram).
     *
     * @return BelongsTo<Rack, $this>
     */
    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class, 'rack_id');
    }

    /**
     * @return HasMany<ProductionBatch, $this>
     */
    public function productionBatches(): HasMany
    {
        return $this->hasMany(ProductionBatch::class);
    }

    /**
     * @return HasMany<PickingList, $this>
     */
    public function pickingLists(): HasMany
    {
        return $this->hasMany(PickingList::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<PurchaseOrderItem, $this>
     */
    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    /**
     * Method updateStatus() sesuai Class Diagram Barang.
     */
    public function updateStatus(string $status): void
    {
        $this->update(['warehouse_status' => $status]);
    }

    /**
     * Method updateLokasi() sesuai Class Diagram Barang.
     */
    public function updateLokasi(int $rackId): void
    {
        $this->update([
            'rack_id' => $rackId,
            'warehouse_status' => 'Tersedia',
        ]);
    }

    /**
     * Determine whether the product is at or below its minimum safety stock.
     */
    public function isBelowSafetyStock(): bool
    {
        return $this->current_stock <= $this->min_safety_stock;
    }

    /**
     * Scope query to products that have reached or fallen below minimum safety stock.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn('current_stock', '<=', 'min_safety_stock');
    }
}
