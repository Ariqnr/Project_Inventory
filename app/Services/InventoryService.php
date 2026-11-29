<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Support\Collection;

class InventoryService
{
    public function __construct(
        public StockService $stockService,
        public AnalyticsService $analyticsService,
        public PurchaseOrderService $purchaseOrderService,
    ) {}

    /**
     * Record a stock movement atomically and trigger auto-PO if safety threshold is reached.
     */
    public function updateStock(
        int $productId,
        int $quantity,
        string $type,
        ?string $referenceNote = null,
    ): StockMovement {
        return $this->stockService->updateStock($productId, $quantity, $type, $referenceNote);
    }

    /**
     * Calculate daily burn rate for a product over 7-30 days.
     */
    public function calculateBurnRate(int $productId, int $days = 30): float
    {
        return $this->analyticsService->calculateBurnRate($productId, $days);
    }

    /**
     * Calculate Days Inventory Remaining (DIR): current_stock / daily burn rate.
     */
    public function calculateDaysInventoryRemaining(Product|int $product, int $days = 30): ?float
    {
        return $this->analyticsService->calculateDaysInventoryRemaining($product, $days);
    }

    /**
     * Generate a draft Purchase Order for a supplier.
     *
     * @param  array<int, array{product_id: int, quantity?: int, unit_price?: float|string}|Product|int>  $items
     */
    public function generateDraftPo(int $supplierId, array $items, ?string $notes = null): PurchaseOrder
    {
        return $this->purchaseOrderService->generateDraftPo($supplierId, $items, $notes);
    }

    /**
     * Retrieve all products with eager-loaded supplier and burn rate metrics.
     *
     * @return Collection<int, Product>
     */
    public function getInventoryOverview(int $days = 30): Collection
    {
        return $this->analyticsService->getProductsWithAnalytics($days);
    }
}
