<?php

namespace App\Console\Commands;

use App\Jobs\ProcessReorderJob;
use App\Services\AnalyticsService;
use App\Services\PurchaseOrderService;
use Illuminate\Console\Command;

class CheckBurnRateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:check-burn-rate
                            {--days=30 : Rentang hari historis untuk kalkulasi burn rate (7-30 hari)}
                            {--sync : Eksekusi job reorder secara sinkron}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memindai seluruh data inventaris di MySQL, menghitung burn rate & DIR, dan menerbitkan draf PO otomatis untuk barang kritis';

    /**
     * Execute the console command.
     */
    public function handle(
        AnalyticsService $analyticsService,
        PurchaseOrderService $purchaseOrderService,
    ): int {
        $days = max(1, (int) $this->option('days'));
        $sync = (bool) $this->option('sync');

        $this->info("Memindai inventaris dan menghitung Burn Rate ({$days} hari terakhir)...");

        $products = $analyticsService->getProductsWithAnalytics($days);
        $tableRows = [];
        $criticalCount = 0;

        foreach ($products as $product) {
            $burnRate = (float) $product->daily_burn_rate;
            $dir = $product->days_inventory_remaining;
            $leadTime = $product->supplier?->lead_time_days ?? 3;

            $isLowStock = $product->current_stock <= $product->min_safety_stock;
            $isDirCritical = $dir !== null && $dir <= $leadTime;

            $actionText = 'Aman (Healthy)';

            if ($isLowStock || $isDirCritical) {
                $criticalCount++;

                if ($sync) {
                    ProcessReorderJob::dispatchSync($product->id, $days);
                } else {
                    ProcessReorderJob::dispatch($product->id, $days);
                    $purchaseOrderService->createOrUpdateDraftPoForProduct($product);
                }

                $actionText = $isLowStock
                    ? 'CRITICAL (<= Safety Stock) -> Draft PO Dispatched'
                    : "WARNING (DIR <= {$leadTime}d Lead Time) -> Draft PO Dispatched";
            }

            $tableRows[] = [
                $product->sku,
                $product->name,
                $product->supplier?->name ?? '-',
                "{$product->current_stock} {$product->unit}",
                "{$product->min_safety_stock} {$product->unit}",
                number_format($burnRate, 2)." {$product->unit}/hr",
                $dir !== null ? number_format((float) $dir, 1).' hari' : '∞',
                $product->predicted_stockout_date ? $product->predicted_stockout_date->format('d M Y') : '-',
                $actionText,
            ];
        }

        $this->table(
            ['SKU', 'Nama Produk', 'Supplier', 'Stok Fisik', 'Safety Stock', 'Burn Rate', 'DIR (Sisa Hari)', 'Est. Habis', 'Status / Aksi'],
            $tableRows
        );

        $this->info("Pemindaian selesai. Total produk dipindai: {$products->count()} | Produk kritis/mendekati batas: {$criticalCount}.");

        return self::SUCCESS;
    }
}
