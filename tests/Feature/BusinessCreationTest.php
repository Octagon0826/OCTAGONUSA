<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessCreationTest extends TestCase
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

    public function test_business_creator_automatically_becomes_owner(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Jaya Makmur',
        ]);

        $this->assertDatabaseHas('businesses', [
            'id' => $business->id,
            'name' => 'Toko Jaya Makmur',
            'created_by' => $user->id,
        ]);

        $ownerRole = Role::where('slug', 'owner')
            ->whereNull('business_id')
            ->firstOrFail();

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);
    }

    public function test_user_can_own_multiple_businesses(): void
    {
        $user = User::factory()->create();

        $service = app(BusinessService::class);

        $firstBusiness = $service->create($user, [
            'name' => 'Toko Pertama',
        ]);

        $secondBusiness = $service->create($user, [
            'name' => 'Toko Kedua',
        ]);

        $this->assertDatabaseCount('businesses', 2);

        $this->assertDatabaseCount('business_user', 2);

        $this->assertEquals(
            2,
            $user->businesses()->count()
        );

        $this->assertNotEquals(
            $firstBusiness->slug,
            $secondBusiness->slug
        );
    }

    public function test_business_slug_is_unique(): void
    {
        $user = User::factory()->create();

        $service = app(BusinessService::class);

        $firstBusiness = $service->create($user, [
            'name' => 'Toko Jaya',
        ]);

        $secondBusiness = $service->create($user, [
            'name' => 'Toko Jaya',
        ]);

        $this->assertEquals('toko-jaya', $firstBusiness->slug);

        $this->assertEquals('toko-jaya-2', $secondBusiness->slug);
    }
}
