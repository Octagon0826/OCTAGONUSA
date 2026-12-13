<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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

    private function createBusiness(User $user, string $name)
    {
        return app(BusinessService::class)->create($user, [
            'name' => $name,
        ]);
    }

    private function createLog(
        int $businessId,
        int $userId,
        string $action,
        string $description,
        string $createdAt
    ): ActivityLog {
        return ActivityLog::create([
            'business_id' => $businessId,
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'properties' => [],
            'created_at' => $createdAt,
        ]);
    }

    public function test_owner_can_view_business_activity_logs(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user, 'Toko Aktivitas');

        $this->actingAs($user)
            ->get(route('business.activity-logs.index', $business->slug))
            ->assertOk()
            ->assertSee('Membuat bisnis baru: Toko Aktivitas');
    }

    public function test_cashier_without_activity_log_permission_cannot_view_logs(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user, 'Toko Kasir');

        $cashierRole = Role::where('slug', 'cashier')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->update(['role_id' => $cashierRole->id]);

        $this->actingAs($user)
            ->get(route('business.activity-logs.index', $business->slug))
            ->assertForbidden();
    }

    public function test_non_member_cannot_view_another_business_logs(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $business = $this->createBusiness($owner, 'Toko Rahasia');

        $this->actingAs($outsider)
            ->get(route('business.activity-logs.index', $business->slug))
            ->assertForbidden();
    }

    public function test_activity_logs_are_isolated_between_businesses(): void
    {
        $ownerA = User::factory()->create();
        $ownerB = User::factory()->create();

        $businessA = $this->createBusiness($ownerA, 'Toko Alpha');
        $businessB = $this->createBusiness($ownerB, 'Toko Beta');

        $this->actingAs($ownerA)
            ->get(route('business.activity-logs.index', $businessA->slug))
            ->assertOk()
            ->assertSee('Membuat bisnis baru: Toko Alpha')
            ->assertDontSee('Membuat bisnis baru: Toko Beta');
    }

    public function test_activity_logs_can_be_filtered_by_action(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user, 'Toko Filter');

        $this->createLog(
            $business->id,
            $user->id,
            'product.created',
            'Produk Tes ABC',
            now()->toDateTimeString()
        );

        $this->createLog(
            $business->id,
            $user->id,
            'transaction.created',
            'Transaksi Tes XYZ',
            now()->toDateTimeString()
        );

        $this->actingAs($user)
            ->get(route('business.activity-logs.index', [
                'business' => $business->slug,
                'action' => 'product.created',
            ]))
            ->assertOk()
            ->assertSee('Produk Tes ABC')
            ->assertDontSee('Transaksi Tes XYZ');
    }
}
