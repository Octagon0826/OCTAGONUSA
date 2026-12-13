<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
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

    private function productData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Produk Percobaan',
        'sku' => 'PRD-001',
        'description' => 'Deskripsi produk',
        'price' => 15000,
        'status' => 'active',
        'category_id' => null,
        'unit' => 'pcs',
        'allow_fraction' => false,
    ], $overrides);
}

    public function test_owner_can_view_products_page(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Produk');

        $response = $this->actingAs($owner)
            ->get(route('business.products.index', $business->slug));

        $response->assertOk()
            ->assertViewIs('business.products.index');
    }

    public function test_owner_can_create_product(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Produk');

        $category = $business->categories()->create([
            'name' => 'Makanan',
            'status' => 'active',
        ]);

        $response = $this->actingAs($owner)
            ->post(
                route('business.products.store', $business->slug),
                $this->productData([
                    'category_id' => $category->id,
                ])
            );

        $response->assertRedirect(
            route('business.products.index', $business->slug)
        );

        $this->assertDatabaseHas('products', [
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => 'Produk Percobaan',
            'sku' => 'PRD-001',
            'status' => 'active',
        ]);
    }

    public function test_product_sku_must_be_unique_within_same_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Produk');

        $business->products()->create($this->productData());

        $response = $this->actingAs($owner)
            ->post(
                route('business.products.store', $business->slug),
                $this->productData([
                    'name' => 'Produk Kedua',
                ])
            );

        $response->assertSessionHasErrors('sku');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_same_sku_can_be_used_in_different_businesses(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $businessA->products()->create($this->productData());

        $response = $this->actingAs($owner)
            ->post(
                route('business.products.store', $businessB->slug),
                $this->productData()
            );

        $response->assertRedirect(
            route('business.products.index', $businessB->slug)
        );

        $this->assertDatabaseCount('products', 2);
    }

    public function test_product_cannot_use_category_from_another_business(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $foreignCategory = $businessB->categories()->create([
            'name' => 'Kategori Toko B',
            'status' => 'active',
        ]);

        $response = $this->actingAs($owner)
            ->post(
                route('business.products.store', $businessA->slug),
                $this->productData([
                    'category_id' => $foreignCategory->id,
                ])
            );

        $response->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_owner_can_update_product(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Produk');

        $product = $business->products()->create(
            $this->productData()
        );

        $response = $this->actingAs($owner)
            ->put(
                route('business.products.update', [
                    'business' => $business->slug,
                    'product' => $product->id,
                ]),
                $this->productData([
                    'name' => 'Produk Diperbarui',
                    'sku' => 'PRD-002',
                    'price' => 25000,
                ])
            );

        $response->assertRedirect(
            route('business.products.index', $business->slug)
        );

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'business_id' => $business->id,
            'name' => 'Produk Diperbarui',
            'sku' => 'PRD-002',
        ]);
    }

    public function test_owner_can_soft_delete_product(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Produk');

        $product = $business->products()->create(
            $this->productData()
        );

        $response = $this->actingAs($owner)
            ->delete(
                route('business.products.destroy', [
                    'business' => $business->slug,
                    'product' => $product->id,
                ])
            );

        $response->assertRedirect(
            route('business.products.index', $business->slug)
        );

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
    }

    public function test_product_from_another_business_cannot_be_accessed(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $productB = $businessB->products()->create(
            $this->productData()
        );

        $response = $this->actingAs($owner)
            ->get(route('business.products.edit', [
                'business' => $businessA->slug,
                'product' => $productB->id,
            ]));

        $response->assertNotFound();
    }

    public function test_cashier_cannot_create_update_or_delete_products(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kasir');

        $product = $business->products()->create(
            $this->productData()
        );

        $cashierRole = Role::where('slug', 'cashier')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $owner->id)
            ->update(['role_id' => $cashierRole->id]);

        $this->actingAs($owner);

        $this->post(
            route('business.products.store', $business->slug),
            $this->productData([
                'sku' => 'PRD-002',
            ])
        )->assertForbidden();

        $this->put(
            route('business.products.update', [
                'business' => $business->slug,
                'product' => $product->id,
            ]),
            $this->productData()
        )->assertForbidden();

        $this->delete(
            route('business.products.destroy', [
                'business' => $business->slug,
                'product' => $product->id,
            ])
        )->assertForbidden();
    }
}
