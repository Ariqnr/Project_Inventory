<?php

namespace App\Http\Controllers;

use App\Models\ProductionBatch;
use App\Models\Rack;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PutawayController extends Controller
{
    /**
     * UC-02: Menampilkan antrean barang di Staging Area yang perlu dialokasikan ke rak/bin
     * beserta Fitur Pintar Rekomendasi Rak Otomatis (Alternative Flow 5a).
     */
    public function index(): View
    {
        $putawayQueue = ProductionBatch::query()
            ->with(['product.rack'])
            ->where('status', 'diterima_gudang')
            ->orderBy('received_at')
            ->get();

        $racks = Rack::query()
            ->with('products')
            ->orderBy('code')
            ->get();

        // Alternative Flow 5a: Sistem merekomendasikan rak kosong terdekat yang kapasitasnya mencukupi
        $recommendations = [];
        foreach ($putawayQueue as $batch) {
            $recommendedRack = $racks->first(fn (Rack $rack): bool => $rack->cekKapasitas($batch->quantity));
            $recommendations[$batch->id] = $recommendedRack;
        }

        $recentPutaways = ProductionBatch::query()
            ->with(['product', 'allocatedRack'])
            ->where('status', 'sudah_putaway')
            ->orderByDesc('allocated_at')
            ->limit(10)
            ->get();

        return view('admin.wms.putaway', [
            'putawayQueue' => $putawayQueue,
            'racks' => $racks,
            'recommendations' => $recommendations,
            'recentPutaways' => $recentPutaways,
        ]);
    }

    /**
     * UC-02 Langkah 4-7: Memvalidasi kapasitas rak (cekKapasitas) dan memperbarui koordinat lokasi.
     */
    public function updateKoordinatLokasi(Request $request, ProductionBatch $productionBatch): RedirectResponse
    {
        $validated = $request->validate([
            'scanned_product_code' => ['required', 'string'],
            'rack_code' => ['required', 'string'],
        ]);

        $product = $productionBatch->product;
        $scannedCode = trim($validated['scanned_product_code']);

        if (
            strcasecmp($scannedCode, $productionBatch->barcode) !== 0
            && strcasecmp($scannedCode, $productionBatch->batch_code) !== 0
            && strcasecmp($scannedCode, (string) $product?->sku) !== 0
        ) {
            return redirect()
                ->route('wms.putaway.index')
                ->with('error', "Barcode barang '{$scannedCode}' tidak sesuai dengan batch {$productionBatch->batch_code} ({$product?->sku}).");
        }

        $rack = Rack::query()->where('code', trim($validated['rack_code']))->first();

        if (! $rack) {
            return redirect()
                ->route('wms.putaway.index')
                ->with('error', "Barcode Rak '{$validated['rack_code']}' tidak terdaftar di database gudang.");
        }

        // Exceptional Flow 5b: Rak penuh secara sistem
        if (! $rack->cekKapasitas($productionBatch->quantity)) {
            return redirect()
                ->route('wms.putaway.index')
                ->with('error', "Kapasitas rak {$rack->code} sudah penuh. Silakan pindai rak lain");
        }

        $rack->update([
            'used_capacity' => $rack->used_capacity + $productionBatch->quantity,
        ]);

        $product?->updateLokasi($rack->id);

        $productionBatch->update([
            'status' => 'sudah_putaway',
            'allocated_rack_id' => $rack->id,
            'allocated_at' => now(),
        ]);

        return redirect()
            ->route('wms.putaway.index')
            ->with('status', "Alokasi Rak (Putaway) berhasil! {$product?->name} ({$productionBatch->quantity} {$product?->unit}) telah ditempatkan di {$rack->code} ({$rack->aisle}, Tingkat {$rack->level}).");
    }
}
