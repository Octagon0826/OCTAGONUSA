<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Menetapkan stok awal produk.
     * Hanya boleh dilakukan sebelum ada riwayat pergerakan stok.
     */
    public function setOpeningStock(
        Business $business,
        Product $product,
        int|float|string $quantity,
        ?User $user = null,
        ?string $notes = null
    ): Inventory {
        $units = $this->toUnits($quantity);

        if ($units < 0) {
            $this->fail('quantity', 'Stok awal tidak boleh negatif.');
        }

        return DB::transaction(function () use (
            $business, $product, $units, $user, $notes
        ) {
            $product = $this->lockProduct($business, $product);

            $this->assertQuantityAllowed($product, $units);

            $inventory = $this->getOrCreateInventory($business, $product);

            if ($product->stockMovements()->exists()) {
                $this->fail('quantity', 'Stok awal sudah pernah ditetapkan atau produk sudah memiliki riwayat stok.');
            }

            $before = $this->toUnits($inventory->quantity);
            $this->saveQuantity($inventory, $units);

            $this->recordMovement(
                $business,
                $product,
                $user,
                'opening',
                $units,
                $before,
                $units,
                $notes
            );

            return $inventory->refresh();
        });
    }

    /**
     * Menambah stok produk.
     */
    public function stockIn(
        Business $business,
        Product $product,
        int|float|string $quantity,
        ?User $user = null,
        ?string $notes = null
    ): Inventory {
        $units = $this->toUnits($quantity);

        if ($units <= 0) {
            $this->fail('quantity', 'Jumlah stok masuk harus lebih dari 0.');
        }

        return DB::transaction(function () use (
            $business, $product, $units, $user, $notes
        ) {
            $product = $this->lockProduct($business, $product);

            $this->assertQuantityAllowed($product, $units);
            
            $inventory = $this->getOrCreateInventory($business, $product);

            $before = $this->toUnits($inventory->quantity);
            $after = $before + $units;

            $this->saveQuantity($inventory, $after);

            $this->recordMovement(
                $business,
                $product,
                $user,
                'in',
                $units,
                $before,
                $after,
                $notes
            );

            return $inventory->refresh();
        });
    }

    /**
     * Mengurangi stok produk.
     */
    public function stockOut(
        Business $business,
        Product $product,
        int|float|string $quantity,
        ?User $user = null,
        ?string $notes = null
    ): Inventory {
        $units = $this->toUnits($quantity);

        if ($units <= 0) {
            $this->fail('quantity', 'Jumlah stok keluar harus lebih dari 0.');
        }

        return DB::transaction(function () use (
            $business, $product, $units, $user, $notes
        ) {
            $product = $this->lockProduct($business, $product);

            $this->assertQuantityAllowed($product, $units);

            $inventory = $this->getOrCreateInventory($business, $product);

            $before = $this->toUnits($inventory->quantity);

            if ($units > $before) {
                $this->fail('quantity', 'Stok tidak mencukupi.');
            }

            $after = $before - $units;

            $this->saveQuantity($inventory, $after);

            $this->recordMovement(
                $business,
                $product,
                $user,
                'out',
                -$units,
                $before,
                $after,
                $notes
            );

            return $inventory->refresh();
        });
    }

    /**
     * Menyesuaikan stok ke jumlah aktual hasil pengecekan fisik.
     */
    public function adjustStock(
        Business $business,
        Product $product,
        int|float|string $newQuantity,
        ?User $user = null,
        ?string $notes = null
    ): Inventory {
        $units = $this->toUnits($newQuantity);

        if ($units < 0) {
            $this->fail('quantity', 'Stok aktual tidak boleh negatif.');
        }

        if (blank($notes)) {
            $this->fail('notes', 'Alasan penyesuaian stok wajib diisi.');
        }

        return DB::transaction(function () use (
            $business, $product, $units, $user, $notes
        ) {
            $product = $this->lockProduct($business, $product);

            $this->assertQuantityAllowed($product, $units);

            $inventory = $this->getOrCreateInventory($business, $product);

            $before = $this->toUnits($inventory->quantity);
            $difference = $units - $before;

            if ($difference === 0) {
                $this->fail('quantity', 'Stok aktual sama dengan stok saat ini.');
            }

            $this->saveQuantity($inventory, $units);

            $this->recordMovement(
                $business,
                $product,
                $user,
                'adjustment',
                $difference,
                $before,
                $units,
                $notes
            );

            return $inventory->refresh();
        });
    }

    /**
     * Mengunci produk dan memastikan produk milik bisnis yang aktif.
     */
    private function lockProduct(Business $business, Product $product): Product
    {
        $lockedProduct = $business->products()
            ->whereKey($product->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $lockedProduct->track_inventory) {
            $this->fail('product', 'Produk ini tidak menggunakan fitur inventaris.');
        }

        return $lockedProduct;
    }

    /**
     * Mengambil inventaris atau membuat data awal dengan stok 0.
     */
    private function getOrCreateInventory(
        Business $business,
        Product $product
    ): Inventory {
        return Inventory::firstOrCreate(
            [
                'business_id' => $business->id,
                'product_id' => $product->id,
            ],
            [
                'quantity' => 0,
            ]
        );
    }

    /**
     * Menyimpan jumlah stok.
     */
    private function saveQuantity(Inventory $inventory, int $units): void
    {
        $inventory->quantity = $this->fromUnits($units);
        $inventory->save();
    }

    /**
     * Mencatat riwayat pergerakan stok.
     */
    private function recordMovement(
        Business $business,
        Product $product,
        ?User $user,
        string $type,
        int $quantity,
        int $before,
        int $after,
        ?string $notes
    ): void {
        $business->stockMovements()->create([
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'type' => $type,
            'quantity' => $this->fromUnits($quantity),
            'quantity_before' => $this->fromUnits($before),
            'quantity_after' => $this->fromUnits($after),
            'notes' => $notes,
        ]);
    }

    /**
     * Mengubah nilai desimal menjadi satuan integer (3 angka desimal).
     */
    private function toUnits(int|float|string $value): int
    {
        if (! is_numeric($value) || ! is_finite((float) $value)) {
            $this->fail('quantity', 'Jumlah stok harus berupa angka yang valid.');
        }

        $scaled = (float) $value * 1000;

        if (abs($scaled) > PHP_INT_MAX) {
            $this->fail('quantity', 'Jumlah stok terlalu besar.');
        }

        return (int) round($scaled);
    }

    /**
     * Mengubah satuan integer kembali menjadi format desimal.
     */
    private function fromUnits(int $units): string
    {
        return number_format($units / 1000, 3, '.', '');
    }

    /**
     * Memastikan jumlah pecahan hanya digunakan
     * pada produk yang mengizinkannya.
     */
    private function assertQuantityAllowed(
        Product $product,
        int $units
    ): void {
        if (
            ! $product->allow_fraction &&
            abs($units) % 1000 !== 0
        ) {
            $this->fail(
                'quantity',
                "Produk {$product->name} menggunakan satuan {$product->unit} dan tidak mengizinkan jumlah pecahan."
            );
        }
    }
    
    /**
     * Menghasilkan error validasi.
     */
    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([
            $field => $message,
        ]);
    }
}
