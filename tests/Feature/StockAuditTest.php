<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\StockAudit;
use App\Models\User;
use App\Services\Business\BusinessService;
use App\Services\Inventory\InventoryService;
use App\Services\Inventory\StockAuditService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);
    }

    private function createBusiness(User $user, string $name): Business
    {
        return app(BusinessService::class)->create($user, [
            'name' => $name,
        ]);
    }

    private function createProduct(
        Business $business,
        array $overrides = []
    ): Product {
        return $business->products()->create(array_merge([
            'name' => 'Produk Audit',
            'sku' => 'AUD-001',
            'description' => 'Produk untuk pengujian audit stok',
            'price' => 15000,
            'status' => 'active',
            'track_inventory' => true,
        ], $overrides));
    }

    private function createAudit(
        Business $business,
        User $user,
        string $title = 'Audit Stok Bulanan'
    ): StockAudit {
        return app(StockAuditService::class)->createAudit(
            $business,
            $user,
            $title,
            'Audit untuk pengujian'
        );
    }

    public function test_owner_can_create_stock_audit_with_system_stock_snapshot(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $audit = $this->createAudit($business, $owner);

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'business_id' => $business->id,
            'created_by' => $owner->id,
            'status' => 'in_progress',
        ]);

        $this->assertDatabaseHas('stock_audit_items', [
            'stock_audit_id' => $audit->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'system_quantity' => '100.000',
            'physical_quantity' => null,
        ]);
    }

    public function test_stock_audit_only_includes_products_that_track_inventory(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $trackedProduct = $this->createProduct($business);

        $untrackedProduct = $this->createProduct($business, [
            'name' => 'Produk Tanpa Stok',
            'sku' => 'AUD-002',
            'track_inventory' => false,
        ]);

        $audit = $this->createAudit($business, $owner);

        $this->assertDatabaseHas('stock_audit_items', [
            'stock_audit_id' => $audit->id,
            'product_id' => $trackedProduct->id,
        ]);

        $this->assertDatabaseMissing('stock_audit_items', [
            'stock_audit_id' => $audit->id,
            'product_id' => $untrackedProduct->id,
        ]);
    }

    public function test_owner_can_record_physical_stock_count(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $audit = $this->createAudit($business, $owner);
        $item = $audit->items()->firstOrFail();

        app(StockAuditService::class)->updateCount(
            $audit,
            $item,
            95,
            'Hasil hitung fisik'
        );

        $this->assertDatabaseHas('stock_audit_items', [
            'id' => $item->id,
            'physical_quantity' => '95.000',
            'difference' => '-5.000',
            'notes' => 'Hasil hitung fisik',
        ]);
    }

    public function test_stock_audit_cannot_be_submitted_before_all_items_are_counted(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $productA = $this->createProduct($business);

        $productB = $this->createProduct($business, [
            'name' => 'Produk Kedua',
            'sku' => 'AUD-002',
        ]);

        $audit = $this->createAudit($business, $owner);

        $itemA = $audit->items()
            ->where('product_id', $productA->id)
            ->firstOrFail();

        app(StockAuditService::class)->updateCount(
            $audit,
            $itemA,
            90
        );

        try {
            app(StockAuditService::class)->submitAudit($audit, $owner);
            $this->fail('Audit tidak boleh diajukan jika masih ada produk yang belum dihitung.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_owner_can_submit_completed_stock_count_for_approval(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $product = $this->createProduct($business);

        $audit = $this->createAudit($business, $owner);
        $item = $audit->items()->firstOrFail();

        app(StockAuditService::class)->updateCount(
            $audit,
            $item,
            90
        );

        app(StockAuditService::class)->submitAudit($audit, $owner);

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'status' => 'pending_approval',
            'submitted_by' => $owner->id,
        ]);
    }

    public function test_approved_stock_audit_adjusts_inventory_and_records_stock_movement(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $audit = $this->createAudit($business, $owner);
        $item = $audit->items()->firstOrFail();

        app(StockAuditService::class)->updateCount(
            $audit,
            $item,
            90,
            'Selisih hasil penghitungan'
        );

        app(StockAuditService::class)->submitAudit($audit, $owner);

        app(StockAuditService::class)->approveAudit($audit, $owner);

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'status' => 'completed',
            'approved_by' => $owner->id,
        ]);

        $this->assertDatabaseHas('inventories', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'quantity' => '90.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => '-10.000',
            'quantity_before' => '100.000',
            'quantity_after' => '90.000',
        ]);
    }

    public function test_stock_audit_cannot_be_approved_if_inventory_changed_after_snapshot(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $product = $this->createProduct($business);

        $inventoryService = app(InventoryService::class);

        $inventoryService->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $audit = $this->createAudit($business, $owner);
        $item = $audit->items()->firstOrFail();

        app(StockAuditService::class)->updateCount(
            $audit,
            $item,
            90
        );

        app(StockAuditService::class)->submitAudit($audit, $owner);

        // Stok berubah setelah audit dibuat.
        $inventoryService->stockIn(
            $business,
            $product,
            20,
            $owner,
            'Barang masuk saat audit berlangsung'
        );

        try {
            app(StockAuditService::class)->approveAudit($audit, $owner);
            $this->fail('Audit tidak boleh disetujui jika stok sistem sudah berubah.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }

        // Stok terbaru harus tetap 120, tidak boleh tertimpa menjadi 90.
        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '120.000',
        ]);

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'status' => 'pending_approval',
        ]);
    }

    public function test_owner_can_cancel_stock_audit_that_is_still_in_progress(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Audit');

        $this->createProduct($business);

        $audit = $this->createAudit($business, $owner);

        app(StockAuditService::class)->cancelAudit($audit);

        $this->assertDatabaseHas('stock_audits', [
            'id' => $audit->id,
            'status' => 'cancelled',
        ]);
    }
}
