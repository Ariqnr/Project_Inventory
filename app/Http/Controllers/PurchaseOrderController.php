<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Services\PurchaseOrderService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PurchaseOrderController extends Controller
{
    /**
     * @var array<int, string>
     */
    public const STATUSES = ['draft', 'approved', 'sent', 'completed', 'cancelled'];

    public function __construct(
        public PurchaseOrderService $purchaseOrderService,
        public StockService $stockService,
    ) {}

    /**
     * List purchase orders filtered by status.
     */
    public function index(Request $request): View
    {
        $statusFilter = in_array($request->query('status'), self::STATUSES, true) ? (string) $request->query('status') : null;

        $purchaseOrders = PurchaseOrder::query()
            ->with(['supplier', 'items.product'])
            ->when($statusFilter !== null, fn ($query) => $query->where('status', $statusFilter))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $statusCounts = PurchaseOrder::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.purchase-orders.index', [
            'purchaseOrders' => $purchaseOrders,
            'statusFilter' => $statusFilter,
            'statusCounts' => $statusCounts,
            'statuses' => self::STATUSES,
        ]);
    }

    /**
     * 1-Click Supervisor authorization: change PO status from 'draft' to 'approved'.
     */
    public function approve(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->runAction(function () use ($purchaseOrder): string {
            $po = $this->purchaseOrderService->approveDraftPo($purchaseOrder);

            return "Purchase Order {$po->po_number} untuk {$po->supplier->name} telah diotorisasi (APPROVED).";
        });
    }

    public function send(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->runAction(function () use ($purchaseOrder): string {
            $po = $this->purchaseOrderService->markAsSent($purchaseOrder);

            return "Purchase Order {$po->po_number} ditandai telah dikirim ke supplier (SENT).";
        });
    }

    /**
     * Receive goods into warehouse and mark PO as completed.
     */
    public function complete(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->runAction(function () use ($purchaseOrder): string {
            $po = $this->stockService->completePurchaseOrderAndRestock($purchaseOrder);

            return "Barang dari PO {$po->po_number} telah diterima dan stok produk bertambah otomatis (COMPLETED).";
        });
    }

    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        return $this->runAction(function () use ($purchaseOrder): string {
            $po = $this->purchaseOrderService->cancelPo($purchaseOrder);

            return "Purchase Order {$po->po_number} telah dibatalkan.";
        });
    }

    /**
     * Render printable / PDF-ready Purchase Order document.
     */
    public function document(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load(['supplier', 'items.product']);

        return view('inventory.po-document', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    /**
     * @param  callable(): string  $action
     */
    protected function runAction(callable $action): RedirectResponse
    {
        try {
            return back()->with('success', $action());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
