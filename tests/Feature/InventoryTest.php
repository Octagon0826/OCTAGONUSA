<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use App\Services\Business\BusinessService;
use App\Services\Inventory\InventoryService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InventoryTest extends TestCase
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
            'name' => 'Produk Inventaris',
            'sku' => 'INV-001',
            'description' => 'Produk untuk pengujian inventaris',
            'price' => 15000,
            'status' => 'active',
            'track_inventory' => true,
        ], $overrides));
    }

    public function test_owner_can_set_opening_stock(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $inventory = app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $this->assertDatabaseHas('inventories', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'quantity' => '100.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'type' => 'opening',
            'quantity' => '100.000',
            'quantity_before' => '0.000',
            'quantity_after' => '100.000',
        ]);
    }

    public function test_opening_stock_cannot_be_set_twice(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);

        try {
            $service->setOpeningStock($business, $product, 150, $owner);
            $this->fail('Stok awal seharusnya tidak bisa ditetapkan dua kali.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'quantity',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('inventories', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'quantity' => '100.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_owner_can_add_stock(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);
        $service->stockIn($business, $product, 50, $owner, 'Pembelian stok');

        $this->assertDatabaseHas('inventories', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'quantity' => '150.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => '50.000',
            'quantity_before' => '100.000',
            'quantity_after' => '150.000',
        ]);
    }

    public function test_owner_can_reduce_stock(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);
        $service->stockOut($business, $product, 30, $owner, 'Barang terjual');

        $this->assertDatabaseHas('inventories', [
            'business_id' => $business->id,
            'product_id' => $product->id,
            'quantity' => '70.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => '-30.000',
            'quantity_before' => '100.000',
            'quantity_after' => '70.000',
        ]);
    }

    public function test_stock_cannot_be_reduced_below_zero(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 10, $owner);

        try {
            $service->stockOut($business, $product, 15, $owner);
            $this->fail('Stok tidak boleh berkurang melebihi jumlah tersedia.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'quantity',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '10.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_owner_can_adjust_stock_with_reason(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);

        $service->adjustStock(
            $business,
            $product,
            90,
            $owner,
            'Hasil pengecekan stok fisik'
        );

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '90.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => '-10.000',
            'quantity_before' => '100.000',
            'quantity_after' => '90.000',
            'notes' => 'Hasil pengecekan stok fisik',
        ]);
    }

    public function test_adjustment_requires_a_reason(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);

        $this->expectException(ValidationException::class);

        $service->adjustStock(
            $business,
            $product,
            90,
            $owner,
            null
        );
    }

    public function test_adjustment_cannot_use_negative_quantity(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);

        $this->expectException(ValidationException::class);

        $service->adjustStock(
            $business,
            $product,
            -10,
            $owner,
            'Pengujian stok negatif'
        );
    }

    public function test_adjustment_rejects_unchanged_quantity(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');
        $product = $this->createProduct($business);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, 100, $owner);

        $this->expectException(ValidationException::class);

        $service->adjustStock(
            $business,
            $product,
            100,
            $owner,
            'Pengecekan stok'
        );
    }

    public function test_inventory_rejects_product_from_another_business(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $productB = $this->createProduct($businessB);

        $this->expectException(ModelNotFoundException::class);

        app(InventoryService::class)->stockIn(
            $businessA,
            $productB,
            10,
            $owner
        );
    }

    public function test_untracked_product_cannot_use_inventory_service(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');

        $product = $this->createProduct($business, [
            'sku' => 'INV-002',
            'track_inventory' => false,
        ]);

        $this->expectException(ValidationException::class);

        app(InventoryService::class)->stockIn(
            $business,
            $product,
            10,
            $owner
        );
    }

    
    public function test_inventory_supports_decimal_quantities(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris');

        $product = $this->createProduct($business, [
            'unit' => 'kg',
            'allow_fraction' => true,
        ]);

        $service = app(InventoryService::class);

        $service->setOpeningStock($business, $product, '1.250', $owner);
        $service->stockIn($business, $product, '0.750', $owner);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '2.000',
        ]);
    }

}
