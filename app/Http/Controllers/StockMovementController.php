<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockMovementRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class StockMovementController extends Controller
{
    public function __construct(
        public StockService $stockService,
    ) {}

    /**
     * Show the stock movement entry form and paginated history.
     */
    public function index(Request $request): View
    {
        $typeFilter = in_array($request->query('type'), ['in', 'out'], true) ? (string) $request->query('type') : null;
        $productFilter = $request->integer('product_id') ?: null;

        $movements = StockMovement::query()
            ->with('product:id,sku,name,unit')
            ->when($typeFilter !== null, fn ($query) => $query->where('type', $typeFilter))
            ->when($productFilter !== null, fn ($query) => $query->where('product_id', $productFilter))
            ->latest('created_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.stock-movements.index', [
            'movements' => $movements,
            'products' => Product::query()->orderBy('name')->get(['id', 'sku', 'name', 'unit', 'current_stock', 'min_safety_stock']),
            'typeFilter' => $typeFilter,
            'productFilter' => $productFilter,
        ]);
    }

    /**
     * Record a real-time stock movement using MySQL atomic lockForUpdate.
     */
    public function store(StoreStockMovementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $note = $validated['reference_note'] ?? null;
        $note = trim(($note ? $note.' ' : '').'— oleh '.$request->user()->name);

        try {
            $movement = $this->stockService->updateStock(
                (int) $validated['product_id'],
                (int) $validated['quantity'],
                (string) $validated['type'],
                $note
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $product = $movement->product;
        $typeLabel = $movement->type === 'in' ? 'Barang Masuk (IN)' : 'Barang Keluar (OUT)';
        $message = "{$typeLabel} {$movement->quantity} {$product->unit} untuk {$product->name} ({$product->sku}) berhasil dicatat. Stok saat ini: {$product->current_stock} {$product->unit}.";

        if ($movement->type === 'out' && $product->isBelowSafetyStock()) {
            $message .= ' [AUTO-TRIGGER] Stok menyentuh batas minimum — Draf PO & notifikasi telah diterbitkan otomatis.';
        }

        return back()->with('success', $message);
    }
}
