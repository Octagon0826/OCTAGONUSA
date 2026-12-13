<?php

namespace Tests\Feature;

use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessMembershipService;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BusinessOwnershipTest extends TestCase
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

    public function test_last_active_owner_cannot_be_deactivated(): void
    {
        $owner = User::factory()->create();

        $business = app(BusinessService::class)->create($owner, [
            'name' => 'Toko Owner Protection',
        ]);

        $this->expectException(ValidationException::class);

        app(BusinessMembershipService::class)
            ->deactivate($business, $owner);
    }

    public function test_last_active_owner_cannot_be_demoted(): void
    {
        $owner = User::factory()->create();

        $business = app(BusinessService::class)->create($owner, [
            'name' => 'Toko Demotion Test',
        ]);

        $adminRole = Role::where('slug', 'admin')
            ->whereNull('business_id')
            ->firstOrFail();

        $this->expectException(ValidationException::class);

        app(BusinessMembershipService::class)
            ->changeRole($business, $owner, $adminRole);
    }

    public function test_owner_can_be_deactivated_if_another_owner_exists(): void
    {
        $firstOwner = User::factory()->create();
        $secondOwner = User::factory()->create();

        $business = app(BusinessService::class)->create(
            $firstOwner,
            ['name' => 'Toko Dua Owner']
        );

        $ownerRole = Role::where('slug', 'owner')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::create([
            'business_id' => $business->id,
            'user_id' => $secondOwner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        app(BusinessMembershipService::class)
            ->deactivate($business, $firstOwner);

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $firstOwner->id,
            'status' => 'inactive',
        ]);
    }

    public function test_ownership_can_be_transferred_to_another_active_member(): void
    {
        $firstOwner = User::factory()->create();
        $newOwner = User::factory()->create();

        $business = app(BusinessService::class)->create(
            $firstOwner,
            ['name' => 'Toko Transfer']
        );

        $adminRole = Role::where('slug', 'admin')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::create([
            'business_id' => $business->id,
            'user_id' => $newOwner->id,
            'role_id' => $adminRole->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        app(BusinessMembershipService::class)
            ->transferOwnership($business, $firstOwner, $newOwner);

        $ownerRole = Role::where('slug', 'owner')
            ->whereNull('business_id')
            ->firstOrFail();

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $newOwner->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $firstOwner->id,
            'role_id' => $adminRole->id,
            'status' => 'active',
        ]);
    }
}
