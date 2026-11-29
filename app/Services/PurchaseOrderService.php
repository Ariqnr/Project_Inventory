<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchaseOrderService
{
    /**
     * Generate a new draft Purchase Order (status = 'draft') with items in an atomic MySQL transaction.
     *
     * @param  array<int, array{product_id: int, quantity?: int, unit_price?: float|string}|Product|int>  $items
     */
    public function generateDraftPo(int $supplierId, array $items, ?string $notes = null): PurchaseOrder
    {
        if ($items === []) {
            throw new InvalidArgumentException('Purchase Order harus memiliki minimal 1 item barang.');
        }

        return DB::transaction(function () use ($supplierId, $items, $notes): PurchaseOrder {
            $poNumber = $this->generateUniquePoNumber();

            $purchaseOrder = PurchaseOrder::query()->create([
                'po_number' => $poNumber,
                'supplier_id' => $supplierId,
                'status' => 'draft',
                'total_amount' => 0,
                'notes' => $notes ?? 'Auto-generated Draft PO oleh sistem AutoInventory karena stok mencapai batas minimum.',
            ]);

            $totalAmount = 0.0;

            foreach ($items as $item) {
                if ($item instanceof Product) {
                    $product = $item;
                    $quantity = max(1, (int) $product->reorder_quantity);
                    $unitPrice = (float) $product->unit_price;
                } elseif (is_int($item)) {
                    $product = Product::query()->findOrFail($item);
                    $quantity = max(1, (int) $product->reorder_quantity);
                    $unitPrice = (float) $product->unit_price;
                } else {
                    $product = Product::query()->findOrFail((int) $item['product_id']);
                    $quantity = max(1, (int) ($item['quantity'] ?? $product->reorder_quantity));
                    $unitPrice = isset($item['unit_price']) ? (float) $item['unit_price'] : (float) $product->unit_price;
                }

                $subtotal = round($quantity * $unitPrice, 2);
                $totalAmount += $subtotal;

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $purchaseOrder->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            }

            $purchaseOrder->update([
                'total_amount' => round($totalAmount, 2),
            ]);

            return $purchaseOrder->load(['supplier', 'items.product']);
        });
    }

    /**
     * Ensure an active Draft PO exists for a low-stock product without creating duplicate draft items.
     */
    public function createOrUpdateDraftPoForProduct(Product $product): PurchaseOrder
    {
        return DB::transaction(function () use ($product): PurchaseOrder {
            $existingDraftPo = PurchaseOrder::query()
                ->where('supplier_id', $product->supplier_id)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existingDraftPo !== null) {
                $existingItem = PurchaseOrderItem::query()
                    ->where('purchase_order_id', $existingDraftPo->id)
                    ->where('product_id', $product->id)
                    ->first();

                if ($existingItem !== null) {
                    return $existingDraftPo->load(['supplier', 'items.product']);
                }

                $quantity = max(1, (int) $product->reorder_quantity);
                $unitPrice = (float) $product->unit_price;
                $subtotal = round($quantity * $unitPrice, 2);

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $existingDraftPo->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);

                $newTotal = (float) PurchaseOrderItem::query()
                    ->where('purchase_order_id', $existingDraftPo->id)
                    ->sum('subtotal');

                $existingDraftPo->update([
                    'total_amount' => round($newTotal, 2),
                ]);

                return $existingDraftPo->load(['supplier', 'items.product']);
            }

            return $this->generateDraftPo(
                $product->supplier_id,
                [
                    [
                        'product_id' => $product->id,
                        'quantity' => max(1, (int) $product->reorder_quantity),
                        'unit_price' => (float) $product->unit_price,
                    ],
                ],
                "Auto-generated Draft PO: Stok {$product->name} ({$product->sku}) berada pada level {$product->current_stock} (<= Safety Stock {$product->min_safety_stock})."
            );
        });
    }

    /**
     * 1-Click Supervisor/Manager authorization: change PO status from 'draft' to 'approved'.
     */
    public function approveDraftPo(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        if ($purchaseOrder->status !== 'draft') {
            throw new InvalidArgumentException("Hanya Purchase Order berstatus 'draft' yang dapat diotorisasi.");
        }

        $purchaseOrder->update([
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        return $purchaseOrder->refresh()->load(['supplier', 'items.product']);
    }

    /**
     * Mark an approved PO as sent to supplier.
     */
    public function markAsSent(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        if (! in_array($purchaseOrder->status, ['draft', 'approved'], true)) {
            throw new InvalidArgumentException('Status PO tidak valid untuk dikirim.');
        }

        $purchaseOrder->update([
            'status' => 'sent',
            'approved_at' => $purchaseOrder->approved_at ?? now(),
        ]);

        return $purchaseOrder->refresh();
    }

    /**
     * Cancel a draft or approved PO.
     */
    public function cancelPo(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        if ($purchaseOrder->status === 'completed') {
            throw new InvalidArgumentException('Purchase Order yang sudah selesai (completed) tidak dapat dibatalkan.');
        }

        $purchaseOrder->update([
            'status' => 'cancelled',
        ]);

        return $purchaseOrder->refresh();
    }

    /**
     * Generate a unique PO number with date prefix.
     */
    protected function generateUniquePoNumber(): string
    {
        $prefix = 'PO-'.now()->format('Ymd').'-';

        do {
            $candidate = $prefix.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (PurchaseOrder::query()->where('po_number', $candidate)->exists());

        return $candidate;
    }
}
