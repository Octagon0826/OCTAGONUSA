<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\Product;
use App\Models\User;
use App\Services\Business\BusinessService;
use App\Services\Inventory\InventoryService;
use App\Services\Transactions\TransactionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TransactionTest extends TestCase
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
            'name' => 'Produk Transaksi',
            'sku' => 'TRX-001',
            'description' => 'Produk pengujian transaksi',
            'price' => 15000,
            'status' => 'active',
            'track_inventory' => true,
        ], $overrides));
    }

    private function createTransaction(
        Business $business,
        User $cashier,
        array $overrides = []
    ) {
        return app(TransactionService::class)->create(
            $business,
            $cashier,
            array_merge([
                'items' => [
                    [
                        'product_id' => $this->createProduct($business)->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 0,
                'cash_received' => 50000,
            ], $overrides)
        );
    }

    public function test_owner_can_create_cash_transaction(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Transaksi');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            10,
            $owner
        );

        $transaction = app(TransactionService::class)->create(
            $business,
            $owner,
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

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'source' => 'pos',
            'subtotal' => '30000.00',
            'discount' => '0.00',
            'total' => '30000.00',
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'price' => '15000.00',
            'quantity' => '2.000',
            'subtotal' => '30000.00',
        ]);

        $this->assertDatabaseHas('payments', [
            'transaction_id' => $transaction->id,
            'method' => 'cash',
            'amount' => '30000.00',
            'cash_received' => '50000.00',
            'change_amount' => '20000.00',
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '8.000',
        ]);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => '-2.000',
            'quantity_before' => '10.000',
            'quantity_after' => '8.000',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'business_id' => $business->id,
            'user_id' => $owner->id,
            'action' => 'transaction.created',
        ]);
    }

    public function test_transaction_calculates_discount_correctly(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Diskon');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            10,
            $owner
        );

        $transaction = app(TransactionService::class)->create(
            $business,
            $owner,
            [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 5000,
                'cash_received' => 30000,
            ]
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'subtotal' => '30000.00',
            'discount' => '5000.00',
            'total' => '25000.00',
        ]);

        $this->assertDatabaseHas('payments', [
            'transaction_id' => $transaction->id,
            'amount' => '25000.00',
            'cash_received' => '30000.00',
            'change_amount' => '5000.00',
        ]);
    }

    public function test_untracked_product_can_be_sold_without_inventory(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Tanpa Stok');

        $product = $this->createProduct($business, [
            'sku' => 'TRX-002',
            'track_inventory' => false,
        ]);

        $transaction = app(TransactionService::class)->create(
            $business,
            $owner,
            [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                    ],
                ],
                'discount' => 0,
                'cash_received' => 30000,
            ]
        );

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseMissing('inventories', [
            'product_id' => $product->id,
        ]);

        $this->assertDatabaseMissing('stock_movements', [
            'product_id' => $product->id,
        ]);
    }

    public function test_insufficient_stock_rolls_back_entire_transaction(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Stok Terbatas');

        $product = $this->createProduct($business);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            5,
            $owner
        );

        try {
            app(TransactionService::class)->create(
                $business,
                $owner,
                [
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'quantity' => 6,
                        ],
                    ],
                    'discount' => 0,
                    'cash_received' => 100000,
                ]
            );

            $this->fail('Transaksi seharusnya gagal karena stok tidak cukup.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'quantity',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertDatabaseCount('payments', 0);

        $this->assertDatabaseHas('inventories', [
            'product_id' => $product->id,
            'quantity' => '5.000',
        ]);

        $this->assertDatabaseCount('stock_movements', 1);

        $this->assertDatabaseMissing('activity_logs', [
            'business_id' => $business->id,
            'action' => 'transaction.created',
        ]);
    }

    public function test_browser_cannot_manipulate_product_price(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Harga');

        $product = $this->createProduct($business, [
            'price' => 15000,
        ]);

        app(InventoryService::class)->setOpeningStock(
            $business,
            $product,
            10,
            $owner
        );
        
        $transaction = app(TransactionService::class)->create(
            $business,
            $owner,
            [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'quantity' => 2,
                        'price' => 1,
                    ],
                ],
                'discount' => 0,
                'cash_received' => 30000,
            ]
        );

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'price' => '15000.00',
            'subtotal' => '30000.00',
        ]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'total' => '30000.00',
        ]);
    }

    public function test_product_from_another_business_cannot_be_sold(): void
    {
        $owner = User::factory()->create();

        $businessA = $this->createBusiness($owner, 'Toko A');
        $businessB = $this->createBusiness($owner, 'Toko B');

        $productB = $this->createProduct($businessB);

        try {
            app(TransactionService::class)->create(
                $businessA,
                $owner,
                [
                    'items' => [
                        [
                            'product_id' => $productB->id,
                            'quantity' => 1,
                        ],
                    ],
                    'discount' => 0,
                    'cash_received' => 15000,
                ]
            );

            $this->fail('Produk bisnis lain tidak boleh dijual.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('transaction_items', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_cash_payment_must_cover_transaction_total(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Pembayaran');

        $product = $this->createProduct($business);

        try {
            app(TransactionService::class)->create(
                $business,
                $owner,
                [
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'quantity' => 2,
                        ],
                    ],
                    'discount' => 0,
                    'cash_received' => 10000,
                ]
            );

            $this->fail('Pembayaran yang kurang seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'cash_received',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_transaction_rejects_zero_or_negative_quantity(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Jumlah');

        $product = $this->createProduct($business);

        try {
            app(TransactionService::class)->create(
                $business,
                $owner,
                [
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'quantity' => 0,
                        ],
                    ],
                    'discount' => 0,
                    'cash_received' => 50000,
                ]
            );

            $this->fail('Jumlah produk harus lebih dari nol.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items.0.quantity',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transaction_rejects_duplicate_product_items(): void
    {
        $owner = User::factory()->create();
        $business = $this->createBusiness($owner, 'Toko Duplikat');

        $product = $this->createProduct($business);

        try {
            app(TransactionService::class)->create(
                $business,
                $owner,
                [
                    'items' => [
                        [
                            'product_id' => $product->id,
                            'quantity' => 1,
                        ],
                        [
                            'product_id' => $product->id,
                            'quantity' => 1,
                        ],
                    ],
                    'discount' => 0,
                    'cash_received' => 50000,
                ]
            );

            $this->fail('Produk duplikat seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'items.1.product_id',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('transactions', 0);
    }
}
