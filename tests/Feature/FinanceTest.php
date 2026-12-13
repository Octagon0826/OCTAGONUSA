<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use App\Services\Business\BusinessService;
use App\Services\Finance\FinanceService;
use App\Services\Transactions\TransactionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use App\Models\BusinessUser;
use App\Models\Role;

class FinanceTest extends TestCase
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
            'name' => 'Produk Keuangan',
            'sku' => 'FIN-001',
            'description' => 'Produk untuk pengujian keuangan',
            'price' => 15000,
            'status' => 'active',
            'track_inventory' => false,
        ], $overrides));
    }

    private function createTransaction(
        Business $business,
        User $user
    ) {
        $product = $this->createProduct($business);

        return app(TransactionService::class)->create(
            $business,
            $user,
            [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 0,
                'cash_received' => 50000,
            ]
        );
    }

    private function createExpense(
        Business $business,
        User $user,
        array $overrides = []
    ) {
        return $business->expenses()->create(array_merge([
            'user_id' => $user->id,
            'title' => 'Pengeluaran Pengujian',
            'amount' => 50000,
            'expense_date' => now()->toDateString(),
            'notes' => 'Catatan pengujian',
        ], $overrides));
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

    public function test_finance_calculates_income_expense_and_net_balance(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Keuangan');

        // Transaksi POS menghasilkan pemasukan Rp30.000.
        $this->createTransaction($business, $owner);

        // Pengeluaran usaha sebesar Rp10.000.
        $this->createExpense($business, $owner, [
            'title' => 'Pembelian bahan baku',
            'amount' => 10000,
        ]);

        $finance = app(FinanceService::class)->dashboard($business);

        $this->assertEquals(30000, (float) $finance['incomeTotal']);
        $this->assertEquals(10000, (float) $finance['expenseTotal']);
        $this->assertEquals(20000, (float) $finance['netBalance']);
    }

    public function test_finance_only_counts_data_from_its_own_business(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $this->createTransaction($businessA, $owner);
        $this->createTransaction($businessB, $owner);

        $this->createExpense($businessA, $owner, [
            'title' => 'Pengeluaran Toko A',
            'amount' => 10000,
        ]);

        $this->createExpense($businessB, $owner, [
            'title' => 'Pengeluaran Toko B',
            'amount' => 90000,
        ]);

        $financeA = app(FinanceService::class)->dashboard($businessA);
        $financeB = app(FinanceService::class)->dashboard($businessB);

        $this->assertEquals(30000, (float) $financeA['incomeTotal']);
        $this->assertEquals(10000, (float) $financeA['expenseTotal']);
        $this->assertEquals(20000, (float) $financeA['netBalance']);

        $this->assertEquals(30000, (float) $financeB['incomeTotal']);
        $this->assertEquals(90000, (float) $financeB['expenseTotal']);
        $this->assertEquals(-60000, (float) $financeB['netBalance']);
    }

    public function test_finance_filters_entries_by_type_and_search_without_changing_summary(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Filter');

        $this->createTransaction($business, $owner);

        $this->createExpense($business, $owner, [
            'title' => 'Pembelian listrik',
            'amount' => 10000,
        ]);

        $this->createExpense($business, $owner, [
            'title' => 'Pembelian bahan baku',
            'amount' => 20000,
        ]);

        $finance = app(FinanceService::class)->dashboard($business, [
            'type' => 'expense',
            'search' => 'listrik',
        ]);

        // Ringkasan tetap menghitung semua data dalam rentang tanggal.
        $this->assertEquals(30000, (float) $finance['incomeTotal']);
        $this->assertEquals(30000, (float) $finance['expenseTotal']);
        $this->assertEquals(0, (float) $finance['netBalance']);

        // Riwayat hanya menampilkan hasil pencarian.
        $this->assertCount(1, $finance['entries']->items());

        $entry = $finance['entries']->items()[0];

        $this->assertEquals('Pembelian listrik', $entry->description);
        $this->assertEquals('expense', $entry->type);
    }

    public function test_finance_filters_income_and_expenses_by_date(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Tanggal');

        $this->createTransaction($business, $owner);

        $this->createExpense($business, $owner, [
            'title' => 'Pengeluaran Kemarin',
            'amount' => 40000,
            'expense_date' => now()->subDay()->toDateString(),
        ]);

        $this->createExpense($business, $owner, [
            'title' => 'Pengeluaran Hari Ini',
            'amount' => 10000,
            'expense_date' => now()->toDateString(),
        ]);

        $today = now()->toDateString();

        $finance = app(FinanceService::class)->dashboard($business, [
            'from' => $today,
            'to' => $today,
        ]);

        $this->assertEquals(30000, (float) $finance['incomeTotal']);
        $this->assertEquals(10000, (float) $finance['expenseTotal']);
        $this->assertEquals(20000, (float) $finance['netBalance']);

        $this->assertCount(2, $finance['entries']->items());
    }

    public function test_deleted_expenses_are_not_counted_in_finance(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Hapus');

        $activeExpense = $this->createExpense($business, $owner, [
            'title' => 'Pengeluaran Aktif',
            'amount' => 10000,
        ]);

        $deletedExpense = $this->createExpense($business, $owner, [
            'title' => 'Pengeluaran Dihapus',
            'amount' => 50000,
        ]);

        $deletedExpense->delete();

        $finance = app(FinanceService::class)->dashboard($business);

        $this->assertEquals(10000, (float) $finance['expenseTotal']);

        $this->assertDatabaseHas('expenses', [
            'id' => $activeExpense->id,
            'deleted_at' => null,
        ]);

        $this->assertNotNull($deletedExpense->fresh()->deleted_at);

        $this->assertCount(1, $finance['entries']->items());
    }

    public function test_unpaid_payment_is_not_counted_as_income(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Pembayaran');

        $transaction = $this->createTransaction($business, $owner);

        // Ubah status pembayaran untuk simulasi pembayaran belum lunas.
        DB::table('payments')
            ->where('transaction_id', $transaction->id)
            ->update([
                'status' => 'pending',
            ]);

        $finance = app(FinanceService::class)->dashboard($business);

        $this->assertEquals(0, (float) $finance['incomeTotal']);
        $this->assertEquals(0, (float) $finance['expenseTotal']);
        $this->assertEquals(0, (float) $finance['netBalance']);

        $this->assertCount(0, $finance['entries']->items());
    }


    public function test_owner_can_create_expense(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko CRUD');

        $response = $this->actingAs($owner)->post(
            route('business.expenses.store', $business->slug),
            [
                'title' => 'Bayar listrik',
                'amount' => 75000,
                'expense_date' => now()->toDateString(),
                'notes' => 'Tagihan listrik bulanan',
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expenses', [
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'title' => 'Bayar listrik',
            'amount' => 75000,
            'notes' => 'Tagihan listrik bulanan',
        ]);
    }

    public function test_owner_can_update_expense(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Edit');

        $expense = $this->createExpense($business, $owner);

        $response = $this->actingAs($owner)->put(
            route('business.expenses.update', [
                'business' => $business->slug,
                'expense' => $expense->id,
            ]),
            [
                'title' => 'Pembayaran internet',
                'amount' => 150000,
                'expense_date' => now()->toDateString(),
                'notes' => 'Internet kantor',
            ]
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'business_id' => $business->id,
            'title' => 'Pembayaran internet',
            'amount' => 150000,
            'notes' => 'Internet kantor',
        ]);
    }

    public function test_owner_can_delete_expense(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Hapus');

        $expense = $this->createExpense($business, $owner);

        $this->actingAs($owner)->delete(
            route('business.expenses.destroy', [
                'business' => $business->slug,
                'expense' => $expense->id,
            ])
        );

        $this->assertSoftDeleted('expenses', [
            'id' => $expense->id,
        ]);
    }

    public function test_expense_from_another_business_cannot_be_updated_or_deleted(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $expense = $this->createExpense($businessB, $owner);

        $this->actingAs($owner)->put(
            route('business.expenses.update', [
                'business' => $businessA->slug,
                'expense' => $expense->id,
            ]),
            [
                'title' => 'Percobaan perubahan',
                'amount' => 100000,
                'expense_date' => now()->toDateString(),
            ]
        )->assertNotFound();

        $this->actingAs($owner)->delete(
            route('business.expenses.destroy', [
                'business' => $businessA->slug,
                'expense' => $expense->id,
            ])
        )->assertNotFound();

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'business_id' => $businessB->id,
            'title' => 'Pengeluaran Pengujian',
        ]);
    }

    public function test_expense_cannot_use_category_from_another_business(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $category = $businessB->expenseCategories()->create([
            'created_by' => $owner->id,
            'name' => 'Kategori Toko B',
        ]);

        $this->actingAs($owner)->post(
            route('business.expenses.store', $businessA->slug),
            [
                'expense_category_id' => $category->id,
                'title' => 'Pengeluaran Toko A',
                'amount' => 25000,
                'expense_date' => now()->toDateString(),
            ]
        )->assertSessionHasErrors('expense_category_id');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_owner_can_manage_expense_categories(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Kategori');

        // Membuat kategori.
        $this->actingAs($owner)->post(
            route('business.expense-categories.store', $business->slug),
            [
                'name' => 'Operasional',
                'description' => 'Biaya operasional usaha',
            ]
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expense_categories', [
            'business_id' => $business->id,
            'name' => 'Operasional',
        ]);

        $category = $business->expenseCategories()
            ->where('name', 'Operasional')
            ->firstOrFail();

        // Mengubah kategori.
        $this->put(
            route('business.expense-categories.update', [
                'business' => $business->slug,
                'expenseCategory' => $category->id,
            ]),
            [
                'name' => 'Operasional Bulanan',
                'description' => 'Biaya rutin usaha',
            ]
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expense_categories', [
            'id' => $category->id,
            'name' => 'Operasional Bulanan',
        ]);

        // Menghapus kategori.
        $this->delete(
            route('business.expense-categories.destroy', [
                'business' => $business->slug,
                'expenseCategory' => $category->id,
            ])
        )->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('expense_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_deleting_expense_category_preserves_expense_history(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Riwayat');

        $category = $business->expenseCategories()->create([
            'created_by' => $owner->id,
            'name' => 'Transportasi',
        ]);

        $expense = $this->createExpense($business, $owner, [
            'expense_category_id' => $category->id,
        ]);

        $this->actingAs($owner)->delete(
            route('business.expense-categories.destroy', [
                'business' => $business->slug,
                'expenseCategory' => $category->id,
            ])
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expenses', [
            'id' => $expense->id,
            'business_id' => $business->id,
            'title' => 'Pengeluaran Pengujian',
            'expense_category_id' => null,
        ]);
    }

    public function test_expense_category_name_must_be_unique_within_business(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Unik');

        $business->expenseCategories()->create([
            'created_by' => $owner->id,
            'name' => 'Operasional',
        ]);

        $this->actingAs($owner)->post(
            route('business.expense-categories.store', $business->slug),
            [
                'name' => 'Operasional',
            ]
        )->assertSessionHasErrors('name');

        $this->assertDatabaseCount('expense_categories', 1);
    }

    public function test_admin_can_manage_finance(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Admin');

        $this->assignRole($business, $owner, 'admin');

        $this->actingAs($owner)->get(
            route('business.finance.index', $business->slug)
        )->assertOk();

        $this->post(
            route('business.expenses.store', $business->slug),
            [
                'title' => 'Pengeluaran Admin',
                'amount' => 20000,
                'expense_date' => now()->toDateString(),
            ]
        )->assertSessionHasNoErrors();

        $this->assertDatabaseHas('expenses', [
            'business_id' => $business->id,
            'title' => 'Pengeluaran Admin',
        ]);
    }

    public function test_manager_and_auditor_can_view_but_cannot_manage_finance(): void
    {
        foreach (['manager', 'auditor'] as $roleSlug) {
            $user = User::factory()->create();
            $business = $this->createBusiness($user, 'Toko ' . ucfirst($roleSlug));

            $this->assignRole($business, $user, $roleSlug);

            $this->actingAs($user)->get(
                route('business.finance.index', $business->slug)
            )->assertOk();

            $this->post(
                route('business.expenses.store', $business->slug),
                [
                    'title' => 'Pengeluaran Terlarang',
                    'amount' => 20000,
                    'expense_date' => now()->toDateString(),
                ]
            )->assertForbidden();

            $this->assertDatabaseMissing('expenses', [
                'business_id' => $business->id,
                'title' => 'Pengeluaran Terlarang',
            ]);
        }
    }

    public function test_cashier_and_inventory_staff_cannot_access_finance(): void
    {
        foreach (['cashier', 'inventory_staff'] as $roleSlug) {
            $user = User::factory()->create();
            $business = $this->createBusiness($user, 'Toko ' . ucfirst($roleSlug));

            $this->assignRole($business, $user, $roleSlug);

            $this->actingAs($user)->get(
                route('business.finance.index', $business->slug)
            )->assertForbidden();
        }
    }

}
