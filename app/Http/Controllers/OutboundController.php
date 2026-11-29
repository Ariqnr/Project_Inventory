<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\PickingList;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OutboundController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * UC-03: Menampilkan daftar Picking List berdasarkan Surat Jalan/DO beserta petunjuk koordinat lokasi rak.
     */
    public function index(): View
    {
        $activePickingLists = PickingList::query()
            ->with(['product.rack', 'product.supplier'])
            ->where('status', 'menunggu_picking')
            ->orderBy('picking_date')
            ->orderBy('id')
            ->get();

        $discrepancyLists = PickingList::query()
            ->with(['product.rack'])
            ->where('status', 'tertunda_selisih_stok')
            ->orderByDesc('updated_at')
            ->get();

        $completedLists = PickingList::query()
            ->with(['product.rack'])
            ->where('status', 'selesai_siap_kirim')
            ->orderByDesc('completed_at')
            ->limit(15)
            ->get();

        $products = Product::query()->with('rack')->orderBy('name')->get();

        return view('admin.wms.outbound', [
            'activePickingLists' => $activePickingLists,
            'discrepancyLists' => $discrepancyLists,
            'completedLists' => $completedLists,
            'products' => $products,
        ]);
    }

    /**
     * UC-03 Langkah 5-8: Memvalidasi barcode SKU & kuantitas yang diambil, lalu memotong stok database.
     */
    public function prosesOutbound(Request $request, PickingList $pickingList): RedirectResponse
    {
        $validated = $request->validate([
            'scanned_sku' => ['required', 'string'],
            'picked_qty' => ['required', 'integer', 'min:1'],
        ]);

        $product = $pickingList->product;
        $scannedSku = trim($validated['scanned_sku']);

        // Exceptional Flow 5a: Salah memindai barang
        if (! $product || strcasecmp($scannedSku, $product->sku) !== 0) {
            return redirect()
                ->route('wms.outbound.index')
                ->with('error', 'Barang yang dipindai tidak sesuai dengan Picking List. Periksa kembali nomor SKU');
        }

        $pickedQty = (int) $validated['picked_qty'];

        if ($pickedQty !== $pickingList->requested_qty) {
            return redirect()
                ->route('wms.outbound.index')
                ->with('error', "Jumlah yang diambil ({$pickedQty} {$product->unit}) tidak sesuai dengan dokumen Picking List ({$pickingList->requested_qty} {$product->unit}). Gunakan tombol 'Lapor Selisih Stok' jika fisik barang di rak kurang.");
        }

        if ($product->current_stock < $pickedQty) {
            return redirect()
                ->route('wms.outbound.index')
                ->with('error', "Stok sistem tidak mencukupi ({$product->current_stock} {$product->unit}). Silakan klik 'Lapor Selisih Stok' untuk investigasi Supervisor.");
        }

        $staffName = auth()->user()?->name ?? 'Staff Warehouse';

        $this->stockService->updateStock(
            productId: $product->id,
            qty: $pickedQty,
            type: 'out',
            referenceNote: "Outbound Picking {$pickingList->document_number} ({$pickingList->customer_name}) — oleh {$staffName}",
        );

        if ($product->rack) {
            $product->rack->update([
                'used_capacity' => max(0, $product->rack->used_capacity - $pickedQty),
            ]);
        }

        $pickingList->update([
            'picked_qty' => $pickedQty,
            'status' => 'selesai_siap_kirim',
            'picked_by' => $staffName,
            'completed_at' => now(),
        ]);

        return redirect()
            ->route('wms.outbound.index')
            ->with('status', "Pengambilan selesai! Dokumen {$pickingList->document_number} ({$pickedQty} {$product->unit} {$product->name}) kini berstatus 'Selesai / Siap Kirim'.");
    }

    /**
     * UC-03 Alternative Flow 6a: Stok fisik kurang/hilang -> Menunda pengiriman & mengirim notifikasi investigasi ke Supervisor.
     */
    public function laporSelisihStok(Request $request, PickingList $pickingList): RedirectResponse
    {
        $validated = $request->validate([
            'discrepancy_note' => ['required', 'string', 'max:255'],
        ]);

        $staffName = auth()->user()?->name ?? 'Staff Warehouse';
        $product = $pickingList->product;

        $pickingList->updateStatus(
            status: 'tertunda_selisih_stok',
            note: $validated['discrepancy_note'],
            pickedBy: $staffName,
        );

        // Kirim notifikasi investigasi selisih stok ke semua Supervisor & Administrator aktif
        $supervisors = User::query()
            ->whereIn('role', [UserRole::Supervisor->value, UserRole::Administrator->value])
            ->where('is_active', true)
            ->get();

        foreach ($supervisors as $supervisor) {
            DB::table('notifications')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => LowStockAlertNotification::class,
                'notifiable_type' => User::class,
                'notifiable_id' => $supervisor->id,
                'data' => json_encode([
                    'product_id' => $product?->id,
                    'sku' => $product?->sku,
                    'product_name' => $product?->name,
                    'current_stock' => $product?->current_stock,
                    'min_safety_stock' => $product?->min_safety_stock,
                    'supplier_name' => $product?->rack?->code ?? 'Staging Area',
                    'message' => "[INVESTIGASI SELISIH STOK] Pengiriman {$pickingList->document_number} ({$pickingList->customer_name}) ditunda oleh {$staffName}: {$validated['discrepancy_note']}.",
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return redirect()
            ->route('wms.outbound.index')
            ->with('status', "Laporan Selisih Stok untuk dokumen {$pickingList->document_number} berhasil dikirim. Pengiriman ditunda dan notifikasi investigasi telah diteruskan ke Supervisor.");
    }

    /**
     * Terbitkan Surat Jalan / Picking List baru (Trigger UC-03).
     */
    public function storePickingList(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:140'],
            'product_id' => ['required', 'exists:products,id'],
            'requested_qty' => ['required', 'integer', 'min:1', 'max:2000'],
        ]);

        $seq = PickingList::query()->count() + 1;
        $docNumber = 'SJ-OUT-'.now()->format('Ym').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        PickingList::query()->create([
            'document_number' => $docNumber,
            'picking_date' => now()->toDateString(),
            'customer_name' => $validated['customer_name'],
            'product_id' => (int) $validated['product_id'],
            'requested_qty' => (int) $validated['requested_qty'],
            'status' => 'menunggu_picking',
        ]);

        return redirect()
            ->route('wms.outbound.index')
            ->with('status', "Surat Jalan / DO {$docNumber} berhasil diterbitkan dan tugas Picking List telah dikirim ke dashboard Staff Warehouse.");
    }
}
