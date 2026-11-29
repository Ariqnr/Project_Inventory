<?php

namespace App\Jobs;

use App\Events\StockThresholdReached;
use App\Models\Product;
use App\Services\AnalyticsService;
use App\Services\PurchaseOrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessReorderJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $productId,
        public int $windowDays = 30,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(
        AnalyticsService $analyticsService,
        PurchaseOrderService $purchaseOrderService,
    ): void {
        $product = Product::query()->with('supplier')->find($this->productId);

        if ($product === null) {
            return;
        }

        $burnRate = $analyticsService->calculateBurnRate($product->id, $this->windowDays);
        $dir = $analyticsService->calculateDaysInventoryRemaining($product, $this->windowDays, $burnRate);
        $leadTimeDays = $product->supplier?->lead_time_days ?? 3;

        $isLowStock = $product->current_stock <= $product->min_safety_stock;
        $isBurnRateCritical = $dir !== null && $dir <= $leadTimeDays;

        if ($isLowStock || $isBurnRateCritical) {
            $purchaseOrderService->createOrUpdateDraftPoForProduct($product);

            if ($isLowStock) {
                StockThresholdReached::dispatch($product);
            }
        }
    }
}
