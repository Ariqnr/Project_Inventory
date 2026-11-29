<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\PickingList;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Role-based permission matrix used to register authorization gates.
     *
     * @var array<string, array<int, UserRole>>
     */
    public const PERMISSIONS = [
        'view-dashboard' => [UserRole::Administrator, UserRole::Supervisor, UserRole::WarehouseStaff],
        'record-stock-movements' => [UserRole::Administrator, UserRole::Supervisor, UserRole::WarehouseStaff],
        'receive-purchase-orders' => [UserRole::Administrator, UserRole::Supervisor, UserRole::WarehouseStaff],
        'view-purchase-orders' => [UserRole::Administrator, UserRole::Supervisor, UserRole::WarehouseStaff],
        'approve-purchase-orders' => [UserRole::Administrator, UserRole::Supervisor],
        'manage-products' => [UserRole::Administrator, UserRole::Supervisor],
        'manage-suppliers' => [UserRole::Administrator, UserRole::Supervisor],
        'run-inventory-scan' => [UserRole::Administrator, UserRole::Supervisor],
        'export-reports' => [UserRole::Administrator, UserRole::Supervisor, UserRole::WarehouseStaff],
        'manage-users' => [UserRole::Administrator],
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (self::PERMISSIONS as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->is_active && $user->hasRole(...$roles));
        }

        View::composer('layouts.admin', function (ViewInstance $view): void {
            $user = auth()->user();
            $hasWmsTables = Schema::hasTable('production_batches') && Schema::hasTable('picking_lists');

            $view->with([
                'unreadCount' => $user?->unreadNotifications()->count() ?? 0,
                'draftPoCount' => PurchaseOrder::query()->where('status', 'draft')->count(),
                'lowStockCount' => Product::query()->lowStock()->count(),
                'inboundBatchCount' => $hasWmsTables ? ProductionBatch::query()->where('status', 'selesai_packing')->count() : 0,
                'putawayQueueCount' => $hasWmsTables ? ProductionBatch::query()->where('status', 'diterima_gudang')->count() : 0,
                'outboundPickingCount' => $hasWmsTables ? PickingList::query()->where('status', 'menunggu_picking')->count() : 0,
            ]);
        });
    }
}
