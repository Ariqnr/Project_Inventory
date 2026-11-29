<?php

namespace App\Http\Controllers;

use App\Events\StockThresholdReached;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        public AnalyticsService $analyticsService,
    ) {}

    /**
     * List products with burn rate / DIR analytics and status filter.
     */
    public function index(Request $request): View
    {
        $windowDays = in_array($request->integer('days', 30), [7, 14, 30], true) ? $request->integer('days', 30) : 30;
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');

        $products = $this->analyticsService->getProductsWithAnalytics($windowDays)
            ->when($search !== '', fn ($collection) => $collection->filter(
                fn (Product $product): bool => str_contains(strtolower($product->sku.' '.$product->name), strtolower($search))
            ))
            ->when($statusFilter !== '', fn ($collection) => $collection->filter(
                fn (Product $product): bool => $product->stock_status === $statusFilter
            ))
            ->values();

        return view('admin.products.index', [
            'products' => $products,
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'windowDays' => $windowDays,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Store a new product and trigger draft PO if initial stock is already critical.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = Product::query()->create($request->validated());

        if ($product->isBelowSafetyStock()) {
            StockThresholdReached::dispatch($product->load('supplier'));
        }

        return back()->with('success', "Produk {$product->name} ({$product->sku}) berhasil ditambahkan.");
    }

    /**
     * Update product master data (stock quantity is only changed via stock movements).
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        if ($product->isBelowSafetyStock()) {
            StockThresholdReached::dispatch($product->load('supplier'));
        }

        return back()->with('success', "Produk {$product->name} ({$product->sku}) berhasil diperbarui.");
    }
}
