<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\LowStockAlertNotification;
use App\Services\AnalyticsService;
use App\Services\PurchaseOrderService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use InvalidArgumentException;
use Tests\TestCase;

class AutoInventorySystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_service_updates_stock_atomically_and_triggers_draft_po_when_threshold_reached(): void
    {
        Notification::fake();

        $supervisor = User::factory()->supervisor()->create();
        $staff = User::factory()->warehouseStaff()->create();
        $supplier = Supplier::factory()->create(['lead_time_days' => 3]);

        $product = Product::factory()->create([
            'sku' => 'SKU-TEST-001',
            'name' => 'Servo Motor 400W',
            'unit' => 'unit',
            'unit_price' => 1500000,
            'current_stock' => 25,
            'min_safety_stock' => 15,
            'reorder_quantity' => 40,
            'supplier_id' => $supplier->id,
        ]);

        $stockService = app(StockService::class);

        // Outbound movement bringing stock from 25 -> 12 (<= min_safety_stock 15)
        $movement = $stockService->updateStock($product->id, 13, 'out', 'WO-PROD-101');

        $this->assertSame('out', $movement->type);
        $this->assertSame(13, $movement->quantity);
        $this->assertSame(12, $product->fresh()->current_stock);

        // Assert Draft PO was automatically generated with status = 'draft'
        $draftPo = PurchaseOrder::query()->where('supplier_id', $supplier->id)->first();
        $this->assertNotNull($draftPo);
        $this->assertSame('draft', $draftPo->status);
        $this->assertEquals(60000000.00, (float) $draftPo->total_amount);

        $this->assertDatabaseHas('purchase_order_items', [
            'purchase_order_id' => $draftPo->id,
            'product_id' => $product->id,
            'quantity' => 40,
        ]);

        // Notification is sent to Supervisor/Administrator, not Warehouse Staff
        Notification::assertSentTo($supervisor, LowStockAlertNotification::class);
        Notification::assertNotSentTo($staff, LowStockAlertNotification::class);
    }

    public function test_stock_service_prevents_negative_stock(): void
    {
        $product = Product::factory()->create([
            'current_stock' => 5,
            'min_safety_stock' => 2,
        ]);

        $stockService = app(StockService::class);

        $this->expectException(InvalidArgumentException::class);
        $stockService->updateStock($product->id, 10, 'out', 'OVER-WITHDRAW');
    }

    public function test_analytics_service_calculates_burn_rate_and_days_inventory_remaining(): void
    {
        $product = Product::factory()->create([
            'current_stock' => 50,
            'min_safety_stock' => 10,
        ]);

        StockMovement::factory()->create([
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 60,
            'created_at' => now()->subDays(2),
        ]);

        StockMovement::factory()->create([
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 40,
            'created_at' => now()->subDays(5),
        ]);

        $analytics = app(AnalyticsService::class);

        $burnRate10d = $analytics->calculateBurnRate($product->id, 10);
        $dir10d = $analytics->calculateDaysInventoryRemaining($product, 10);

        $this->assertSame(10.0, $burnRate10d);
        $this->assertSame(5.0, $dir10d);
    }

    public function test_supervisor_one_click_approve_and_complete_purchase_order_restocks_product(): void
    {
        $supplier = Supplier::factory()->create();
        $product = Product::factory()->create([
            'current_stock' => 8,
            'min_safety_stock' => 10,
            'reorder_quantity' => 50,
            'unit_price' => 100000,
            'supplier_id' => $supplier->id,
        ]);

        $poService = app(PurchaseOrderService::class);
        $stockService = app(StockService::class);

        $po = $poService->generateDraftPo($supplier->id, [$product]);
        $this->assertSame('draft', $po->status);

        $approvedPo = $poService->approveDraftPo($po);
        $this->assertSame('approved', $approvedPo->status);
        $this->assertNotNull($approvedPo->approved_at);

        $completedPo = $stockService->completePurchaseOrderAndRestock($approvedPo);
        $this->assertSame('completed', $completedPo->status);
        $this->assertSame(58, $product->fresh()->current_stock);
    }

    public function test_check_burn_rate_artisan_command_scans_and_creates_draft_po(): void
    {
        $supplier = Supplier::factory()->create(['lead_time_days' => 5]);
        $product = Product::factory()->create([
            'current_stock' => 9,
            'min_safety_stock' => 15,
            'reorder_quantity' => 35,
            'supplier_id' => $supplier->id,
        ]);

        $this->artisan('inventory:check-burn-rate --days=14 --sync')
            ->assertSuccessful();

        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $supplier->id,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('purchase_order_items', [
            'product_id' => $product->id,
            'quantity' => 35,
        ]);
    }

    public function test_role_based_access_control_enforces_permissions_across_admin_ui(): void
    {
        $this->seed();

        $admin = User::query()->where('role', UserRole::Administrator->value)->firstOrFail();
        $supervisor = User::query()->where('role', UserRole::Supervisor->value)->firstOrFail();
        $staff = User::query()->where('role', UserRole::WarehouseStaff->value)->firstOrFail();
        $draftPo = PurchaseOrder::query()->where('status', 'draft')->firstOrFail();

        // Guest is redirected to login
        $this->get(route('inventory.dashboard'))
            ->assertRedirect(route('login'));

        // Warehouse Staff can view dashboard and stock movements, but CANNOT approve POs or manage users
        $this->actingAs($staff)
            ->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertSee('AutoInventory');

        $this->actingAs($staff)
            ->post(route('purchase-orders.approve', $draftPo))
            ->assertForbidden();

        $this->actingAs($staff)
            ->get(route('users.index'))
            ->assertForbidden();

        // Supervisor CAN approve draft POs, but CANNOT access User Management
        $this->actingAs($supervisor)
            ->post(route('purchase-orders.approve', $draftPo))
            ->assertRedirect();

        $this->assertSame('approved', $draftPo->fresh()->status);

        // Warehouse Staff CAN receive goods for an approved PO
        $this->actingAs($staff)
            ->post(route('purchase-orders.complete', $draftPo))
            ->assertRedirect();

        $this->assertSame('completed', $draftPo->fresh()->status);

        $this->actingAs($supervisor)
            ->get(route('users.index'))
            ->assertForbidden();

        // Administrator CAN access User & Role Management, all Admin UI pages, and exports
        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Matriks Hak Akses per Role');

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('SKU-ONT-GPON4');

        $this->actingAs($admin)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Divisi Produksi Broadband & Fiber Optik');

        $this->actingAs($staff)
            ->get(route('wms.inbound.index'))
            ->assertOk()
            ->assertSee('BATCH-PROD-2611-001');

        $this->actingAs($staff)
            ->get(route('wms.putaway.index'))
            ->assertOk()
            ->assertSee('RAK-A01-L1');

        $this->actingAs($staff)
            ->get(route('wms.outbound.index'))
            ->assertOk()
            ->assertSee('SJ-OUT-202611-001');

        $this->actingAs($admin)
            ->get(route('stock-movements.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('purchase-orders.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('notifications.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('exports.stock.csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
