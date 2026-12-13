<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessUser;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\Business\BusinessService;
use App\Services\Inventory\InventoryService;
use App\Services\Reports\ReportsService;
use App\Services\Transactions\TransactionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private int $productSequence = 0;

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
        $this->productSequence++;

        return $business->products()->create(array_merge([
            'name' => 'Produk Laporan ' . $this->productSequence,
            'sku' => 'RPT-' . str_pad(
                (string) $this->productSequence,
                3,
                '0',
                STR_PAD_LEFT
            ),
            'description' => 'Produk untuk pengujian laporan',
            'price' => 15000,
            'status' => 'active',
            'track_inventory' => false,
            'unit' => 'pcs',
            'allow_fraction' => false,
        ], $overrides));
    }

    private function createTransaction(
        Business $business,
        User $user,
        array $overrides = []
    ) {
        $product = $this->createProduct($business, [
            'price' => 15000,
        ]);

        return app(TransactionService::class)->create(
            $business,
            $user,
            array_merge([
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 0,
                'cash_received' => 50000,
            ], $overrides)
        );
    }

    private function assignRole(
        Business $business,
        User $user,
        string $roleSlug
    ): void {
        $role = Role::where('slug', $roleSlug)
            ->whereNull('business_id')
            ->firstOrFail();

        BusinessUser::where('business_id', $business->id)
            ->where('user_id', $user->id)
            ->update([
                'role_id' => $role->id,
            ]);
    }

    private function reportFilters(array $overrides = []): array
    {
        return array_merge([
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
        ], $overrides);
    }

    public function test_report_calculates_sales_and_best_selling_products(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Laporan');

        $transaction = $this->createTransaction($business, $owner);

        $report = app(ReportsService::class)->dashboard(
            $business,
            $this->reportFilters()
        );

        $this->assertEquals(
            1,
            $report['sales']['transactionCount']
        );

        $this->assertEquals(
            30000,
            $report['sales']['subtotal']
        );

        $this->assertEquals(
            30000,
            $report['sales']['total']
        );

        $this->assertCount(1, $report['bestSellingProducts']);

        $bestProduct = $report['bestSellingProducts']->first();

        $this->assertEquals(
            2,
            (float) $bestProduct->total_quantity
        );

        $this->assertEquals(
            30000,
            (float) $bestProduct->total_sales
        );

        $this->assertCount(
            1,
            $report['transactions']->items()
        );
    }

    public function test_report_calculates_finance_summary(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Keuangan Laporan');

        $transaction = $this->createTransaction($business, $owner);

        $business->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Pembelian bahan baku',
            'amount' => 10000,
            'expense_date' => now()->toDateString(),
            'notes' => 'Pengeluaran laporan',
        ]);

        $report = app(ReportsService::class)->dashboard(
            $business,
            $this->reportFilters()
        );

        $this->assertEquals(
            30000,
            $report['finance']['income']
        );

        $this->assertEquals(
            10000,
            $report['finance']['expenses']
        );

        $this->assertEquals(
            20000,
            $report['finance']['netBalance']
        );
    }

    public function test_report_does_not_count_unpaid_payments_as_income(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Pembayaran Laporan');

        $transaction = $this->createTransaction($business, $owner);

        DB::table('payments')
            ->where('transaction_id', $transaction->id)
            ->update([
                'status' => 'pending',
            ]);

        $report = app(ReportsService::class)->dashboard(
            $business,
            $this->reportFilters()
        );

        $this->assertEquals(
            0,
            $report['finance']['income']
        );

        $this->assertEquals(
            0,
            $report['finance']['netBalance']
        );
    }

    public function test_report_only_counts_data_from_its_own_business(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko Laporan A');
        $businessB = $this->createBusiness($owner, 'Toko Laporan B');

        $this->createTransaction($businessA, $owner);
        $this->createTransaction($businessB, $owner);

        $businessA->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Pengeluaran A',
            'amount' => 10000,
            'expense_date' => now()->toDateString(),
        ]);

        $businessB->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Pengeluaran B',
            'amount' => 90000,
            'expense_date' => now()->toDateString(),
        ]);

        $service = app(ReportsService::class);

        $reportA = $service->dashboard(
            $businessA,
            $this->reportFilters()
        );

        $reportB = $service->dashboard(
            $businessB,
            $this->reportFilters()
        );

        $this->assertEquals(
            30000,
            $reportA['finance']['income']
        );

        $this->assertEquals(
            10000,
            $reportA['finance']['expenses']
        );

        $this->assertEquals(
            30000,
            $reportB['finance']['income']
        );

        $this->assertEquals(
            90000,
            $reportB['finance']['expenses']
        );

        $this->assertEquals(
            1,
            $reportA['sales']['transactionCount']
        );

        $this->assertEquals(
            1,
            $reportB['sales']['transactionCount']
        );
    }

    public function test_report_displays_current_inventory_with_product_unit(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Inventaris Laporan');

        $product = $this->createProduct($business, [
            'name' => 'Air Mineral',
            'sku' => 'RPT-AIR',
            'track_inventory' => true,
            'unit' => 'botol',
        ]);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $report = app(ReportsService::class)->dashboard(
            $business,
            $this->reportFilters()
        );

        $this->assertCount(1, $report['inventories']);

        $inventory = $report['inventories']->first();

        $this->assertEquals('Air Mineral', $inventory['name']);
        $this->assertEquals('RPT-AIR', $inventory['sku']);
        $this->assertEquals('botol', $inventory['unit']);
        $this->assertEquals(100, $inventory['quantity']);
    }

    public function test_report_displays_stock_movement_history(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Pergerakan Laporan');

        $product = $this->createProduct($business, [
            'track_inventory' => true,
        ]);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            100,
            $owner
        );

        $report = app(ReportsService::class)->dashboard(
            $business,
            $this->reportFilters()
        );

        $this->assertNotEmpty($report['stockMovements']);

        $movement = $report['stockMovements']->first();

        $this->assertEquals($product->id, $movement->product_id);
        $this->assertEquals('opening', $movement->type);
    }

    public function test_report_route_accepts_authorized_roles(): void
    {
        foreach (['owner', 'admin', 'manager', 'auditor'] as $roleSlug) {
            $user = User::factory()->create();

            $business = $this->createBusiness(
                $user,
                'Toko Laporan ' . ucfirst($roleSlug)
            );

            if ($roleSlug !== 'owner') {
                $this->assignRole($business, $user, $roleSlug);
            }

            $this->actingAs($user)->get(
                route('business.reports.index', $business->slug)
            )->assertOk();
        }
    }

    public function test_report_route_rejects_unauthorized_roles(): void
    {
        foreach (['cashier', 'inventory_staff'] as $roleSlug) {
            $user = User::factory()->create();

            $business = $this->createBusiness(
                $user,
                'Toko Laporan ' . ucfirst($roleSlug)
            );

            $this->assignRole($business, $user, $roleSlug);

            $this->actingAs($user)->get(
                route('business.reports.index', $business->slug)
            )->assertForbidden();
        }
    }

    public function test_report_route_filters_data_by_requested_date(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Filter Laporan');

        $business->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Pengeluaran Kemarin',
            'amount' => 40000,
            'expense_date' => now()->subDay()->toDateString(),
        ]);

        $business->expenses()->create([
            'user_id' => $owner->id,
            'title' => 'Pengeluaran Hari Ini',
            'amount' => 10000,
            'expense_date' => now()->toDateString(),
        ]);

        $report = app(ReportsService::class)->dashboard(
            $business,
            [
                'from' => now()->toDateString(),
                'to' => now()->toDateString(),
            ]
        );

        $this->assertEquals(
            10000,
            $report['finance']['expenses']
        );
    }
}
