<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessOnboardingTest extends TestCase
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

    public function test_user_without_business_sees_onboarding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/workspace')
            ->assertOk()
            ->assertSee('Mulai bisnis pertamamu');
    }

    public function test_user_can_create_business_through_onboarding(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/workspace/businesses', [
                'name' => 'Toko Onboarding',
                'description' => 'Bisnis percobaan',
            ]);

        $business = Business::where('name', 'Toko Onboarding')
            ->firstOrFail();

        $ownerRole = Role::whereNull('business_id')
            ->where('slug', 'owner')
            ->firstOrFail();

        $response->assertRedirect(
            route('business.workspace', $business->slug)
        );

        $this->assertDatabaseHas('business_user', [
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role_id' => $ownerRole->id,
            'status' => 'active',
        ]);

        $this->assertEquals(
            $business->id,
            session('active_business_id')
        );
    }

    public function test_user_can_switch_between_owned_businesses(): void
    {
        $user = User::factory()->create();

        $service = app(BusinessService::class);

        $first = $service->create($user, [
            'name' => 'Toko Pertama',
        ]);

        $second = $service->create($user, [
            'name' => 'Toko Kedua',
        ]);

        $response = $this->actingAs($user)
            ->post(route('business.switch', $second->slug));

        $response->assertRedirect(
            route('business.workspace', $second->slug)
        );

        $this->assertEquals(
            $second->id,
            session('active_business_id')
        );
    }

    public function test_user_cannot_switch_to_business_they_do_not_belong_to(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $business = app(BusinessService::class)->create($owner, [
            'name' => 'Bisnis Orang Lain',
        ]);

        $this->actingAs($outsider)
            ->post(route('business.switch', $business->slug))
            ->assertForbidden();
    }
}
