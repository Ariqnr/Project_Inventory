<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\StockThresholdReached;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Services\AnalyticsService;
use App\Services\PurchaseOrderService;
use Illuminate\Support\Facades\Notification;

class CreateDraftPurchaseOrderListener
{
    /**
     * Create the event listener.
     */
    public function __construct(
        public PurchaseOrderService $purchaseOrderService,
        public AnalyticsService $analyticsService,
    ) {}

    /**
     * Handle the event: create/extend a draft PO and alert Supervisors & Administrators.
     */
    public function handle(StockThresholdReached $event): void
    {
        $product = $event->product->loadMissing('supplier');

        $purchaseOrder = $this->purchaseOrderService->createOrUpdateDraftPoForProduct($product);

        $burnRate = $this->analyticsService->calculateBurnRate($product->id, 30);
        $dir = $this->analyticsService->calculateDaysInventoryRemaining($product, 30, $burnRate);

        $approvers = User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Administrator->value, UserRole::Supervisor->value])
            ->get();

        if ($approvers->isNotEmpty()) {
            Notification::send(
                $approvers,
                new LowStockAlertNotification($product, $purchaseOrder, $burnRate, $dir)
            );
        }
    }
}
