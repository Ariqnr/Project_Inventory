<?php

namespace App\Services;

use App\Events\StockThresholdReached;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /**
     * Update product stock atomically using MySQL row-level locking (lockForUpdate)
     * and record the stock movement transaction.
     */
    public function updateStock(
        int $productId,
        int $quantity,
        string $type,
        ?string $referenceNote = null,
    ): StockMovement {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Jumlah barang (quantity) harus lebih besar dari 0.');
        }

        if (! in_array($type, ['in', 'out'], true)) {
            throw new InvalidArgumentException("Tipe transaksi harus bernilai 'in' atau 'out'.");
        }

        return DB::transaction(function () use ($productId, $quantity, $type, $referenceNote): StockMovement {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($type === 'out' && $product->current_stock < $quantity) {
                throw new InvalidArgumentException(
                    "Stok tidak mencukupi untuk produk {$product->name} ({$product->sku}). Stok tersedia: {$product->current_stock}, diminta: {$quantity}."
                );
            }

            $newStock = $type === 'in'
                ? $product->current_stock + $quantity
                : $product->current_stock - $quantity;

            $product->update([
                'current_stock' => $newStock,
            ]);

            $movement = StockMovement::query()->create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity' => $quantity,
                'reference_note' => $referenceNote ?? ($type === 'in' ? 'Barang Masuk Gudang' : 'Pengeluaran Barang Gudang'),
            ]);

            if ($type === 'out' && $product->current_stock <= $product->min_safety_stock) {
                StockThresholdReached::dispatch($product->fresh(['supplier']));
            }

            return $movement->load('product.supplier');
        });
    }

    /**
     * Complete a Purchase Order and receive its items into stock atomically.
     */
    public function completePurchaseOrderAndRestock(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        if (! in_array($purchaseOrder->status, ['approved', 'sent'], true)) {
            throw new InvalidArgumentException("Purchase Order harus berstatus 'approved' atau 'sent' sebelum barang dapat diterima ke gudang.");
        }

        return DB::transaction(function () use ($purchaseOrder): PurchaseOrder {
            $po = PurchaseOrder::query()
                ->with('items')
                ->whereKey($purchaseOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            foreach ($po->items as $item) {
                $this->updateStock(
                    $item->product_id,
                    $item->quantity,
                    'in',
                    "Penerimaan PO {$po->po_number}"
                );
            }

            $po->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            return $po->refresh()->load(['supplier', 'items.product']);
        });
    }
}
