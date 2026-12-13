<?php

namespace Tests\Feature;

use App\Models\BusinessUser;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class BusinessAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PermissionSeeder::class,
            RoleSeeder::class,
        ]);

        Route::middleware(['auth', 'business.access'])
            ->get('/_test/businesses/{business}/workspace', function (Request $request) {
                return response()->json([
                    'business_id' => $request->attributes
                        ->get('currentBusiness')->id,
                ]);
            });

        Route::middleware([
            'auth',
            'business.access',
            'business.permission:transactions.create',
        ])->post('/_test/businesses/{business}/transactions', function () {
            return response('Allowed', 200);
        });

        Route::middleware([
            'auth',
            'business.access',
            'business.permission:products.delete',
        ])->post('/_test/businesses/{business}/products', function () {
            return response('Allowed', 200);
        });
    }

    public function test_active_member_can_access_business_workspace(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Aktif',
        ]);

        $response = $this->actingAs($user)
            ->get('/_test/businesses/' . $business->slug . '/workspace');

        $response->assertOk()
            ->assertJson([
                'business_id' => $business->id,
            ]);
    }

    public function test_non_member_cannot_access_another_business(): void
    {
        $owner = User::factory()->create();
        $outsider = User::factory()->create();

        $business = app(BusinessService::class)->create($owner, [
            'name' => 'Toko Rahasia',
        ]);

        $response = $this->actingAs($outsider)
            ->get('/_test/businesses/' . $business->slug . '/workspace');

        $response->assertForbidden();
    }

    public function test_inactive_member_cannot_access_business(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Nonaktif',
        ]);

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->update(['status' => 'inactive']);

        $response = $this->actingAs($user)
            ->get('/_test/businesses/' . $business->slug . '/workspace');

        $response->assertForbidden();
    }

    public function test_permission_controls_business_actions(): void
    {
        $user = User::factory()->create();

        $business = app(BusinessService::class)->create($user, [
            'name' => 'Toko Karyawan',
        ]);

        $cashierRole = Role::where('slug', 'cashier')
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->update(['role_id' => $cashierRole->id]);

        $this->actingAs($user);

        // Kasir memiliki izin membuat transaksi.
        $this->post('/_test/businesses/' . $business->slug . '/transactions')
            ->assertOk();

        // Kasir tidak memiliki izin menghapus produk.
        $this->post('/_test/businesses/' . $business->slug . '/products')
            ->assertForbidden();
    }
}
