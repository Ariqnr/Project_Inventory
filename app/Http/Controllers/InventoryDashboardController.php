<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Services\AnalyticsService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class InventoryDashboardController extends Controller
{
    public function __construct(
        public AnalyticsService $analyticsService,
        public StockService $stockService,
    ) {}

    /**
     * Render the main admin dashboard.
     */
    public function index(Request $request): View
    {
        $windowDays = in_array($request->integer('days', 30), [7, 14, 30], true) ? $request->integer('days', 30) : 30;

        $products = $this->analyticsService->getProductsWithAnalytics($windowDays);
        $trendData = $this->analyticsService->getDailyConsumptionTrend(14);

        $draftPurchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'items.product'])
            ->where('status', 'draft')
            ->latest('id')
            ->limit(5)
            ->get();

        $recentMovements = StockMovement::query()
            ->with('product:id,sku,name,unit')
            ->latest('created_at')
            ->latest('id')
            ->limit(8)
            ->get();

        $metrics = [
            'total_products' => $products->count(),
            'total_stock_units' => (int) $products->sum('current_stock'),
            'total_inventory_value' => (float) $products->sum(fn (Product $p): float => (float) $p->current_stock * (float) $p->unit_price),
            'low_stock_count' => $products->filter(fn (Product $p): bool => $p->isBelowSafetyStock())->count(),
            'warning_dir_count' => $products->where('stock_status', 'warning')->count(),
            'draft_po_count' => PurchaseOrder::query()->where('status', 'draft')->count(),
            'approved_po_count' => PurchaseOrder::query()->whereIn('status', ['approved', 'sent'])->count(),
            'avg_daily_burn_rate' => round((float) $products->avg('daily_burn_rate'), 2),
        ];

        $chartProducts = [
            'labels' => $products->pluck('sku')->values()->all(),
            'burn_rates' => $products->pluck('daily_burn_rate')->map(fn ($v): float => (float) $v)->values()->all(),
            'current_stocks' => $products->pluck('current_stock')->map(fn ($v): int => (int) $v)->values()->all(),
            'safety_stocks' => $products->pluck('min_safety_stock')->map(fn ($v): int => (int) $v)->values()->all(),
        ];

        return view('admin.dashboard', [
            'windowDays' => $windowDays,
            'criticalProducts' => $products->filter(fn (Product $p): bool => in_array($p->stock_status, ['out_of_stock', 'critical', 'warning'], true))->take(8),
            'draftPurchaseOrders' => $draftPurchaseOrders,
            'recentMovements' => $recentMovements,
            'metrics' => $metrics,
            'trendData' => $trendData,
            'chartProducts' => $chartProducts,
        ]);
    }

    /**
     * Simulation: reduce a healthy product's stock below safety stock to demonstrate auto draft PO.
     */
    public function simulateLowStock(Request $request): RedirectResponse
    {
        $productId = $request->integer('product_id');

        $product = $productId > 0
            ? Product::query()->find($productId)
            : Product::query()->whereColumn('current_stock', '>', 'min_safety_stock')->orderBy('id')->first();

        if ($product === null || $product->current_stock <= 0) {
            return back()->with('error', 'Tidak ada produk dengan stok di atas Safety Stock untuk disimulasikan.');
        }

        $dropQty = min(max(1, ($product->current_stock - $product->min_safety_stock) + 2), $product->current_stock);

        $movement = $this->stockService->updateStock(
            $product->id,
            $dropQty,
            'out',
            'SIMULASI-LONJAKAN-PERMINTAAN — oleh '.$request->user()->name
        );

        $updated = $movement->product;

        return back()->with(
            'success',
            "Simulasi: OUT {$dropQty} {$updated->unit} pada {$updated->name} ({$updated->sku}) → stok {$updated->current_stock} (Safety: {$updated->min_safety_stock}). Draf PO otomatis diterbitkan."
        );
    }

    /**
     * Trigger the Artisan `inventory:check-burn-rate` command from the admin panel.
     */
    public function runBurnRateScan(Request $request): RedirectResponse
    {
        $days = in_array($request->integer('days', 30), [7, 14, 30], true) ? $request->integer('days', 30) : 30;

        Artisan::call('inventory:check-burn-rate', [
            '--days' => $days,
            '--sync' => true,
        ]);

        return back()->with('success', "Pemindaian inventory:check-burn-rate --days={$days} selesai. Produk kritis telah dibuatkan Draf PO otomatis.");
    }
}
