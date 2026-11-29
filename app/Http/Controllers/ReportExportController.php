<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __construct(
        public AnalyticsService $analyticsService,
    ) {}

    /**
     * Reports hub page.
     */
    public function index(): View
    {
        return view('admin.reports.index', [
            'purchaseOrderCount' => PurchaseOrder::query()->count(),
        ]);
    }

    /**
     * Stream an Excel-compatible CSV export of the current Stock & Burn Rate Report.
     */
    public function exportStockCsv(Request $request): StreamedResponse
    {
        $days = max(1, (int) $request->integer('days', 30));
        $products = $this->analyticsService->getProductsWithAnalytics($days);
        $filename = 'laporan-stok-burnrate-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($products, $days): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'SKU',
                'Nama Produk',
                'Supplier',
                'Satuan',
                'Harga Satuan (IDR)',
                'Stok Saat Ini',
                'Min Safety Stock',
                'Reorder Qty',
                'Burn Rate 7 Hari (Unit/Hari)',
                "Burn Rate {$days} Hari (Unit/Hari)",
                'DIR - Sisa Hari Stok',
                'Prediksi Tanggal Habis',
                'Status Stok',
            ]);

            foreach ($products as $product) {
                fputcsv($handle, [
                    $product->sku,
                    $product->name,
                    $product->supplier?->name ?? '-',
                    $product->unit,
                    $product->unit_price,
                    $product->current_stock,
                    $product->min_safety_stock,
                    $product->reorder_quantity,
                    $product->burn_rate_7d,
                    $product->daily_burn_rate,
                    $product->days_inventory_remaining ?? 'Tidak Terbatas',
                    $product->predicted_stockout_date ? $product->predicted_stockout_date->format('Y-m-d') : '-',
                    strtoupper((string) $product->stock_status),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Stream an Excel-compatible CSV export of Purchase Orders.
     */
    public function exportPurchaseOrdersCsv(): StreamedResponse
    {
        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'items.product'])
            ->latest('id')
            ->get();

        $filename = 'daftar-purchase-orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($purchaseOrders): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Nomor PO',
                'Tanggal Terbit',
                'Supplier',
                'Status',
                'Daftar Item (SKU & Qty)',
                'Total Nilai PO (IDR)',
                'Tanggal Otorisasi',
                'Catatan',
            ]);

            foreach ($purchaseOrders as $po) {
                $itemSummary = $po->items
                    ->map(fn ($item): string => ($item->product?->sku ?? 'ITEM').' x'.$item->quantity)
                    ->implode('; ');

                fputcsv($handle, [
                    $po->po_number,
                    $po->created_at?->format('Y-m-d H:i:s'),
                    $po->supplier?->name ?? '-',
                    strtoupper($po->status),
                    $itemSummary,
                    $po->total_amount,
                    $po->approved_at?->format('Y-m-d H:i:s') ?? '-',
                    $po->notes,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Render a printable PDF-ready Stock & Burn Rate Report page.
     */
    public function printStockReport(Request $request): View
    {
        $days = max(1, (int) $request->integer('days', 30));
        $products = $this->analyticsService->getProductsWithAnalytics($days);

        return view('inventory.stock-report-print', [
            'days' => $days,
            'products' => $products,
            'generatedAt' => now(),
        ]);
    }
}
