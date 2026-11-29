<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductionBatch;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InboundController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * UC-01: Menampilkan daftar batch produksi yang telah berstatus "Selesai Packing".
     */
    public function index(Request $request): View
    {
        $scannedQuery = trim((string) $request->query('scan', ''));
        $scannedBatch = null;
        $scanError = null;

        if ($scannedQuery !== '') {
            $scannedBatch = ProductionBatch::query()
                ->with(['product.rack', 'product.supplier'])
                ->where('status', 'selesai_packing')
                ->where(function ($query) use ($scannedQuery): void {
                    $query->where('barcode', $scannedQuery)
                        ->orWhere('batch_code', $scannedQuery)
                        ->orWhereHas('product', fn ($q) => $q->where('sku', $scannedQuery));
                })
                ->first();

            if (! $scannedBatch) {
                $scanError = 'Data produksi tidak ditemukan, barang belum diregistrasi oleh tim produksi';
            }
        }

        $pendingBatches = ProductionBatch::query()
            ->with(['product.rack', 'product.supplier'])
            ->where('status', 'selesai_packing')
            ->orderBy('created_at')
            ->get();

        $receivedBatches = ProductionBatch::query()
            ->with(['product.rack', 'allocatedRack'])
            ->whereIn('status', ['diterima_gudang', 'sudah_putaway'])
            ->orderByDesc('received_at')
            ->limit(15)
            ->get();

        $products = Product::query()->orderBy('name')->get();

        return view('admin.wms.inbound', [
            'pendingBatches' => $pendingBatches,
            'receivedBatches' => $receivedBatches,
            'scannedBatch' => $scannedBatch,
            'scannedQuery' => $scannedQuery,
            'scanError' => $scanError,
            'products' => $products,
        ]);
    }

    /**
     * UC-01 Langkah 5-7: Staff Warehouse memverifikasi fisik barang dan menekan tombol "Terima Barang".
     */
    public function simpanPenerimaan(ProductionBatch $productionBatch): RedirectResponse
    {
        if ($productionBatch->status !== 'selesai_packing') {
            return redirect()
                ->route('wms.inbound.index')
                ->with('error', "Batch {$productionBatch->batch_code} sudah pernah diterima sebelumnya.");
        }

        $staffName = auth()->user()?->name ?? 'Staff Warehouse';

        $this->stockService->updateStock(
            productId: $productionBatch->product_id,
            qty: $productionBatch->quantity,
            type: 'in',
            referenceNote: "Penerimaan Batch Produksi {$productionBatch->batch_code} ({$productionBatch->production_line}) — oleh {$staffName}",
        );

        $productionBatch->update([
            'status' => 'diterima_gudang',
            'received_by' => $staffName,
            'received_at' => now(),
        ]);

        $productionBatch->product?->updateStatus('Staging Area');

        return redirect()
            ->route('wms.inbound.index')
            ->with('status', "Barang berhasil disimpan ke sistem gudang ({$productionBatch->batch_code}: +{$productionBatch->quantity} {$productionBatch->product?->unit} {$productionBatch->product?->name} kini berstatus Tersedia di Staging Area).");
    }

    /**
     * Simulasi tambah batch produksi baru dari Lini Produksi PT INTI (Persero).
     */
    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:5000'],
            'production_line' => ['required', 'string', 'max:100'],
        ]);

        $seq = ProductionBatch::query()->count() + 1;
        $batchCode = 'BATCH-PROD-'.now()->format('ym').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $barcode = '8997001'.now()->format('d').str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        ProductionBatch::query()->create([
            'batch_code' => $batchCode,
            'barcode' => $barcode,
            'product_id' => (int) $validated['product_id'],
            'quantity' => (int) $validated['quantity'],
            'production_line' => $validated['production_line'],
            'status' => 'selesai_packing',
        ]);

        return redirect()
            ->route('wms.inbound.index', ['scan' => $barcode])
            ->with('status', "Batch produksi baru {$batchCode} (Barcode: {$barcode}) tiba di Staging Area dengan status 'Selesai Packing'.");
    }
}
