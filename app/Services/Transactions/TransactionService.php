<?php

namespace App\Services\Transactions;

use App\Models\Business;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Audit\ActivityLogger;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function __construct(
        private InventoryService $inventoryService,
        private ActivityLogger $activityLogger,
    ) {}

    /**
     * Membuat transaksi POS dan mengurangi stok secara atomik.
     */
    public function create(
        Business $business,
        User $cashier,
        array $data
    ): Transaction {
        $items = $data['items'] ?? [];

        if (! is_array($items) || count($items) === 0) {
            $this->fail('items', 'Keranjang belanja masih kosong.');
        }

        $discount = $this->moneyToCents($data['discount'] ?? 0);

        if ($discount < 0) {
            $this->fail('discount', 'Diskon tidak boleh negatif.');
        }

        $preparedItems = [];
        $productIds = [];

        foreach ($items as $index => $item) {
            $productId = filter_var(
                $item['product_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (! $productId || $productId <= 0) {
                $this->fail("items.$index.product_id", 'Produk tidak valid.');
            }

            if (in_array($productId, $productIds, true)) {
                $this->fail("items.$index.product_id", 'Produk yang sama tidak boleh dimasukkan dua kali.');
            }

            $quantity = $this->quantityToUnits(
                $item['quantity'] ?? 0
            );

            if ($quantity <= 0) {
                $this->fail("items.$index.quantity", 'Jumlah produk harus lebih dari 0.');
            }

            $productIds[] = $productId;

            $preparedItems[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
            ];
        }

        return DB::transaction(function () use (
            $business,
            $cashier,
            $data,
            $preparedItems,
            $productIds,
            $discount
        ) {
            $products = $business->products()
                ->whereIn('id', $productIds)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                $this->fail('items', 'Ada produk yang tidak ditemukan atau sudah tidak aktif.');
            }

            $subtotal = 0;
            $calculatedItems = [];

            foreach ($preparedItems as $item) {
                $product = $products->get($item['product_id']);

                $price = $this->moneyToCents($product->price);

                if ($price < 0) {
                    $this->fail('items', 'Harga produk tidak valid.');
                }

                $lineSubtotal = (int) round(
                    ($price * $item['quantity']) / 1000,
                    0,
                    PHP_ROUND_HALF_UP
                );

                $subtotal += $lineSubtotal;

                $calculatedItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'price' => $price,
                    'subtotal' => $lineSubtotal,
                ];
            }

            if ($discount > $subtotal) {
                $this->fail('discount', 'Diskon tidak boleh melebihi subtotal.');
            }

            $total = $subtotal - $discount;

            if ($total <= 0) {
                $this->fail('discount', 'Total transaksi harus lebih dari 0.');
            }

            $cashReceived = $this->moneyToCents(
                $data['cash_received'] ?? 0
            );

            if ($cashReceived < $total) {
                $this->fail('cash_received', 'Uang pembayaran tidak mencukupi.');
            }

            $transaction = $business->transactions()->create([
                'user_id' => $cashier->id,
                'customer_id' => null,
                'transaction_number' => $this->generateNumber(),
                'source' => 'pos',
                'subtotal' => $this->fromCents($subtotal),
                'discount' => $this->fromCents($discount),
                'total' => $this->fromCents($total),
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'completed_at' => now(),
            ]);

            foreach ($calculatedItems as $item) {
                $product = $item['product'];
                $quantity = $this->fromQuantityUnits($item['quantity']);

                $transaction->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'price' => $this->fromCents($item['price']),
                    'quantity' => $quantity,
                    'subtotal' => $this->fromCents($item['subtotal']),
                ]);

                if ($product->track_inventory) {
                    $this->inventoryService->stockOut(
                        $business,
                        $product,
                        $quantity,
                        $cashier,
                        'Penjualan POS: '.$transaction->transaction_number
                    );
                }
            }

            $transaction->payments()->create([
                'method' => 'cash',
                'amount' => $this->fromCents($total),
                'cash_received' => $this->fromCents($cashReceived),
                'change_amount' => $this->fromCents(
                    $cashReceived - $total
                ),
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $this->activityLogger->log(
                action: 'transaction.created',
                description: 'Membuat transaksi penjualan '.$transaction->transaction_number,
                business: $business,
                subject: $transaction,
                properties: [
                    'transaction_number' => $transaction->transaction_number,
                    'subtotal' => $this->fromCents($subtotal),
                    'discount' => $this->fromCents($discount),
                    'total' => $this->fromCents($total),
                    'items_count' => count($calculatedItems),
                ],
                user: $cashier,
            );

            return $transaction->load([
                'items',
                'payments',
                'user',
            ]);
        });
    }

    /**
     * Membuat nomor transaksi.
     */
    private function generateNumber(): string
    {
        return 'TRX-'.now()->format('Ymd').'-'.Str::upper(
            Str::random(8)
        );
    }

    /**
     * Mengubah uang menjadi satuan integer (sen).
     */
    private function moneyToCents(int|float|string $value): int
    {
        if (! is_numeric($value) || ! is_finite((float) $value)) {
            $this->fail('payment', 'Nominal uang tidak valid.');
        }

        $scaled = (float) $value * 100;

        if (
            abs($scaled) > PHP_INT_MAX ||
            abs($scaled) > 999999999999999
        ) {
            $this->fail('payment', 'Nominal uang terlalu besar.');
        }

        return (int) round($scaled);
    }

    /**
     * Mengubah jumlah produk menjadi satuan integer (3 desimal).
     */
    private function quantityToUnits(int|float|string $value): int
    {
        if (! is_numeric($value) || ! is_finite((float) $value)) {
            $this->fail('quantity', 'Jumlah produk tidak valid.');
        }

        $scaled = (float) $value * 1000;

        if (
            abs($scaled) > PHP_INT_MAX ||
            abs($scaled) > 999999999999999
        ) {
            $this->fail('quantity', 'Jumlah produk terlalu besar.');
        }

        return (int) round($scaled);
    }

    private function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function fromQuantityUnits(int $units): string
    {
        return number_format($units / 1000, 3, '.', '');
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
