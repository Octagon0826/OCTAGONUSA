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

class CategoryTest extends TestCase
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

    private function categoryData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kategori Percobaan',
            'description' => 'Deskripsi kategori',
            'status' => 'active',
        ], $overrides);
    }

    public function test_owner_can_view_categories_page(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $response = $this->actingAs($owner)
            ->get(route('business.categories.index', $business->slug));

        $response->assertOk()
            ->assertViewIs('business.categories.index');
    }

    public function test_owner_can_create_category(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $response = $this->actingAs($owner)
            ->post(
                route('business.categories.store', $business->slug),
                $this->categoryData()
            );

        $response->assertRedirect(
            route('business.categories.index', $business->slug)
        );

        $this->assertDatabaseHas('categories', [
            'business_id' => $business->id,
            'name' => 'Kategori Percobaan',
            'status' => 'active',
        ]);
    }

    public function test_category_name_must_be_unique_within_same_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $business->categories()->create(
            $this->categoryData()
        );

        $response = $this->actingAs($owner)
            ->post(
                route('business.categories.store', $business->slug),
                $this->categoryData()
            );

        $response->assertSessionHasErrors('name');

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_same_category_name_can_be_used_in_different_businesses(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $businessA->categories()->create(
            $this->categoryData()
        );

        $response = $this->actingAs($owner)
            ->post(
                route('business.categories.store', $businessB->slug),
                $this->categoryData()
            );

        $response->assertRedirect(
            route('business.categories.index', $businessB->slug)
        );

        $this->assertDatabaseCount('categories', 2);
    }

    public function test_owner_can_update_category(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $category = $business->categories()->create(
            $this->categoryData()
        );

        $response = $this->actingAs($owner)
            ->put(
                route('business.categories.update', [
                    'business' => $business->slug,
                    'category' => $category->id,
                ]),
                $this->categoryData([
                    'name' => 'Kategori Diperbarui',
                ])
            );

        $response->assertRedirect(
            route('business.categories.index', $business->slug)
        );

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'business_id' => $business->id,
            'name' => 'Kategori Diperbarui',
        ]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $category = $business->categories()->create(
            $this->categoryData()
        );

        $business->products()->create([
            'category_id' => $category->id,
            'name' => 'Produk Kategori',
            'sku' => 'PRD-001',
            'price' => 15000,
            'status' => 'active',
        ]);

        $indexUrl = route('business.categories.index', $business->slug);

        $response = $this->actingAs($owner)
            ->from($indexUrl)
            ->delete(route('business.categories.destroy', [
                'business' => $business->slug,
                'category' => $category->id,
            ]));

        $response->assertRedirect($indexUrl)
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'deleted_at' => null,
        ]);
    }

    public function test_owner_can_soft_delete_unused_category(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        $category = $business->categories()->create(
            $this->categoryData()
        );

        $response = $this->actingAs($owner)
            ->delete(route('business.categories.destroy', [
                'business' => $business->slug,
                'category' => $category->id,
            ]));

        $response->assertRedirect(
            route('business.categories.index', $business->slug)
        );

        $this->assertSoftDeleted('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_category_from_another_business_cannot_be_updated_or_deleted(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $categoryB = $businessB->categories()->create(
            $this->categoryData()
        );

        $this->actingAs($owner);

        $this->put(
            route('business.categories.update', [
                'business' => $businessA->slug,
                'category' => $categoryB->id,
            ]),
            $this->categoryData([
                'name' => 'Kategori Diretas',
            ])
        )->assertNotFound();

        $this->delete(
            route('business.categories.destroy', [
                'business' => $businessA->slug,
                'category' => $categoryB->id,
            ])
        )->assertNotFound();

        $this->assertDatabaseHas('categories', [
            'id' => $categoryB->id,
            'business_id' => $businessB->id,
            'name' => 'Kategori Percobaan',
            'deleted_at' => null,
        ]);
    }

    public function test_cashier_cannot_access_category_management(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kasir');

        $cashierRole = Role::where('slug', 'cashier')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $owner->id)
            ->update(['role_id' => $cashierRole->id]);

        $response = $this->actingAs($owner)
            ->get(route('business.categories.index', $business->slug));

        $response->assertForbidden();
    }
}
