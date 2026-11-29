<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\InboundController;
use App\Http\Controllers\InventoryDashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OutboundController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PutawayController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::post('/auth/switch-role', [AuthenticatedSessionController::class, 'switchDemoRole'])->name('auth.switch-role');

    /** Semua role: Administrator, Supervisor, Staff Gudang */
    Route::get('/', [InventoryDashboardController::class, 'index'])->can('view-dashboard')->name('inventory.dashboard');

    /** Modul Operasional Gudang Manufaktur PT INTI (Persero): UC-01, UC-02, UC-03 */
    Route::middleware('can:record-stock-movements')->prefix('wms')->name('wms.')->group(function (): void {
        // UC-01: Menyimpan Barang Jadi (Penerimaan Barang Produksi / Inbound)
        Route::get('/inbound', [InboundController::class, 'index'])->name('inbound.index');
        Route::post('/inbound/{productionBatch}/receive', [InboundController::class, 'simpanPenerimaan'])->name('inbound.receive');
        Route::post('/inbound/batches', [InboundController::class, 'storeBatch'])->name('inbound.store-batch');

        // UC-02: Mengalokasikan Penyimpanan Rak/Bin (Putaway)
        Route::get('/putaway', [PutawayController::class, 'index'])->name('putaway.index');
        Route::post('/putaway/{productionBatch}/allocate', [PutawayController::class, 'updateKoordinatLokasi'])->name('putaway.allocate');

        // UC-03: Memproses Pengeluaran Barang (Outbound / Picking List)
        Route::get('/outbound', [OutboundController::class, 'index'])->name('outbound.index');
        Route::post('/outbound/{pickingList}/process', [OutboundController::class, 'prosesOutbound'])->name('outbound.process');
        Route::post('/outbound/{pickingList}/discrepancy', [OutboundController::class, 'laporSelisihStok'])->name('outbound.discrepancy');
        Route::post('/outbound', [OutboundController::class, 'storePickingList'])->name('outbound.store');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('/stock-movements', [StockMovementController::class, 'index'])->can('record-stock-movements')->name('stock-movements.index');
    Route::post('/stock-movements', [StockMovementController::class, 'store'])->can('record-stock-movements')->name('inventory.movements.store');

    Route::get('/products', [ProductController::class, 'index'])->can('view-dashboard')->name('products.index');
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->can('view-purchase-orders')->name('purchase-orders.index');
    Route::get('/purchase-orders/{purchaseOrder}/document', [PurchaseOrderController::class, 'document'])->can('view-purchase-orders')->name('purchase-orders.document');
    Route::post('/purchase-orders/{purchaseOrder}/complete', [PurchaseOrderController::class, 'complete'])->can('receive-purchase-orders')->name('purchase-orders.complete');

    Route::middleware('can:export-reports')->group(function (): void {
        Route::get('/reports', [ReportExportController::class, 'index'])->name('reports.index');
        Route::get('/exports/stock-report-csv', [ReportExportController::class, 'exportStockCsv'])->name('exports.stock.csv');
        Route::get('/exports/purchase-orders-csv', [ReportExportController::class, 'exportPurchaseOrdersCsv'])->name('exports.po.csv');
        Route::get('/exports/stock-report-print', [ReportExportController::class, 'printStockReport'])->name('exports.stock.print');
    });

    /** Supervisor / Manager & Administrator */
    Route::middleware('can:approve-purchase-orders')->group(function (): void {
        Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
        Route::post('/purchase-orders/{purchaseOrder}/send', [PurchaseOrderController::class, 'send'])->name('purchase-orders.send');
        Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    });

    Route::middleware('can:manage-products')->group(function (): void {
        Route::post('/products', [ProductController::class, 'store'])->name('inventory.products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    });

    Route::middleware('can:manage-suppliers')->group(function (): void {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    });

    Route::middleware('can:run-inventory-scan')->group(function (): void {
        Route::post('/inventory/simulate-low-stock', [InventoryDashboardController::class, 'simulateLowStock'])->name('inventory.simulate');
        Route::post('/inventory/scan-burn-rate', [InventoryDashboardController::class, 'runBurnRateScan'])->name('inventory.scan');
    });

    /** Administrator only */
    Route::middleware('can:manage-users')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
