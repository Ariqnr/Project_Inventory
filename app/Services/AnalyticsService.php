<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    /**
     * Calculate the daily burn rate for a product over the given number of days (typically 7-30 days).
     */
    public function calculateBurnRate(int $productId, int $days = 30): float
    {
        $days = max(1, $days);
        $since = now()->subDays($days)->startOfDay();

        $totalOut = (int) StockMovement::query()
            ->where('product_id', $productId)
            ->where('type', 'out')
            ->where('created_at', '>=', $since)
            ->sum('quantity');

        return round($totalOut / $days, 2);
    }

    /**
     * Calculate Days Inventory Remaining (DIR): current_stock / daily burn rate.
     * Returns null when burn rate is zero (no outbound consumption in the window).
     */
    public function calculateDaysInventoryRemaining(Product|int $product, int $days = 30, ?float $precomputedBurnRate = null): ?float
    {
        $productModel = $product instanceof Product
            ? $product
            : Product::query()->findOrFail($product);

        $burnRate = $precomputedBurnRate ?? $this->calculateBurnRate($productModel->id, $days);

        if ($burnRate <= 0) {
            return null;
        }

        return round(max(0, $productModel->current_stock) / $burnRate, 1);
    }

    /**
     * Predict the estimated stockout date based on Days Inventory Remaining (DIR).
     */
    public function predictStockoutDate(Product|int $product, int $days = 30, ?float $precomputedDir = null): ?CarbonInterface
    {
        $dir = $precomputedDir ?? $this->calculateDaysInventoryRemaining($product, $days);

        if ($dir === null) {
            return null;
        }

        $hoursRemaining = (int) round($dir * 24);

        return now()->addHours($hoursRemaining);
    }

    /**
     * Retrieve all products with eager-loaded supplier and aggregated burn rate metrics
     * in a single query to avoid N+1 problems.
     *
     * @return Collection<int, Product>
     */
    public function getProductsWithAnalytics(int $days = 30): Collection
    {
        $days = max(1, $days);
        $sinceWindow = now()->subDays($days)->startOfDay();
        $since7Days = now()->subDays(7)->startOfDay();

        $products = Product::query()
            ->with('supplier')
            ->withSum([
                'stockMovements as total_out_window' => function ($query) use ($sinceWindow): void {
                    $query->where('type', 'out')->where('created_at', '>=', $sinceWindow);
                },
            ], 'quantity')
            ->withSum([
                'stockMovements as total_out_7d' => function ($query) use ($since7Days): void {
                    $query->where('type', 'out')->where('created_at', '>=', $since7Days);
                },
            ], 'quantity')
            ->withSum([
                'stockMovements as total_in_window' => function ($query) use ($sinceWindow): void {
                    $query->where('type', 'in')->where('created_at', '>=', $sinceWindow);
                },
            ], 'quantity')
            ->orderByRaw('CASE WHEN current_stock <= min_safety_stock THEN 0 ELSE 1 END ASC')
            ->orderBy('current_stock')
            ->get();

        return $products->map(function (Product $product) use ($days): Product {
            $outWindow = (int) ($product->total_out_window ?? 0);
            $out7d = (int) ($product->total_out_7d ?? 0);

            $burnRateWindow = round($outWindow / $days, 2);
            $burnRate7d = round($out7d / 7, 2);
            $dir = $burnRateWindow > 0
                ? round(max(0, $product->current_stock) / $burnRateWindow, 1)
                : null;

            $leadTime = $product->supplier?->lead_time_days ?? 3;
            $status = 'healthy';
            if ($product->current_stock <= 0) {
                $status = 'out_of_stock';
            } elseif ($product->current_stock <= $product->min_safety_stock) {
                $status = 'critical';
            } elseif ($dir !== null && $dir <= ($leadTime + 4)) {
                $status = 'warning';
            }

            $product->setAttribute('daily_burn_rate', $burnRateWindow);
            $product->setAttribute('burn_rate_7d', $burnRate7d);
            $product->setAttribute('days_inventory_remaining', $dir);
            $product->setAttribute('predicted_stockout_date', $this->predictStockoutDate($product, $days, $dir));
            $product->setAttribute('stock_status', $status);

            return $product;
        });
    }

    /**
     * Get daily stock movement trend (IN vs OUT) for Chart.js visualization.
     *
     * @return array{labels: array<int, string>, dates: array<int, string>, in: array<int, int>, out: array<int, int>}
     */
    public function getDailyConsumptionTrend(int $days = 14, ?int $productId = null): array
    {
        $days = max(1, $days);
        $startDate = now()->subDays($days - 1)->startOfDay();

        $query = StockMovement::query()
            ->select([
                DB::raw('DATE(created_at) as movement_date'),
                'type',
                DB::raw('SUM(quantity) as total_qty'),
            ])
            ->where('created_at', '>=', $startDate)
            ->groupBy(DB::raw('DATE(created_at)'), 'type')
            ->orderBy('movement_date');

        if ($productId !== null) {
            $query->where('product_id', $productId);
        }

        $rows = $query->get();

        $grouped = [];
        foreach ($rows as $row) {
            $dateKey = (string) $row->movement_date;
            $type = (string) $row->type;
            $grouped[$dateKey][$type] = (int) $row->total_qty;
        }

        $labels = [];
        $dates = [];
        $inSeries = [];
        $outSeries = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $dateKey = $date->format('Y-m-d');
            $dates[] = $dateKey;
            $labels[] = $date->format('d M');
            $inSeries[] = $grouped[$dateKey]['in'] ?? 0;
            $outSeries[] = $grouped[$dateKey]['out'] ?? 0;
        }

        return [
            'labels' => $labels,
            'dates' => $dates,
            'in' => $inSeries,
            'out' => $outSeries,
        ];
    }
}
