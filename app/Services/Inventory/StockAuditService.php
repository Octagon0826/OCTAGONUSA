<?php

namespace App\Services\Inventory;

use App\Models\Business;
use App\Models\Product;
use App\Models\StockAudit;
use App\Models\StockAuditItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAuditService
{
    public function __construct(
        private InventoryService $inventoryService
    ) {
    }

    /**
     * Membuat audit dan mengambil snapshot seluruh produk
     * yang menggunakan fitur pelacakan inventaris.
     */
    public function createAudit(
        Business $business,
        User $user,
        string $title,
        ?string $notes = null
    ): StockAudit {
        return DB::transaction(function () use (
            $business,
            $user,
            $title,
            $notes
        ) {
            // Mengunci bisnis agar nomor audit tidak dibuat bersamaan.
            $lockedBusiness = Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $datePrefix = 'AUD-' . now()->format('Ymd') . '-';

            $sequence = StockAudit::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('audit_number', 'like', $datePrefix . '%')
                ->count() + 1;

            $audit = StockAudit::create([
                'business_id' => $lockedBusiness->id,
                'audit_number' => $datePrefix . str_pad(
                    (string) $sequence,
                    4,
                    '0',
                    STR_PAD_LEFT
                ),
                'title' => $title,
                'notes' => $notes,
                'status' => 'in_progress',
                'created_by' => $user->id,
                'started_at' => now(),
            ]);

            $products = Product::query()
                ->where('business_id', $lockedBusiness->id)
                ->where('track_inventory', true)
                ->with('inventory')
                ->orderBy('id')
                ->get();

            foreach ($products as $product) {
                StockAuditItem::create([
                    'stock_audit_id' => $audit->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit' => $product->unit ?: 'pcs',
                    'allow_fraction' => $product->allow_fraction,
                    'system_quantity' => $product->inventory?->quantity ?? 0,
                ]);
            }

            return $audit->load('items');
        });
    }

    /**
     * Menyimpan hasil hitung fisik satu produk.
     */
    public function updateCount(
        StockAudit $audit,
        StockAuditItem $item,
        int|float|string $physicalQuantity,
        ?string $notes = null
    ): StockAuditItem {
        return DB::transaction(function () use (
            $audit,
            $item,
            $physicalQuantity,
            $notes
        ) {
            $lockedAudit = StockAudit::query()
                ->whereKey($audit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAudit->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'audit' => 'Audit ini tidak sedang dalam proses penghitungan.',
                ]);
            }

            $lockedItem = StockAuditItem::query()
                ->whereKey($item->id)
                ->where('stock_audit_id', $lockedAudit->id)
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = round((float) $physicalQuantity, 3);

            if (! is_finite($quantity) || $quantity < 0) {
                throw ValidationException::withMessages([
                    'physical_quantity' => 'Jumlah stok fisik tidak boleh negatif.',
                ]);
            }

            $quantityUnits = (int) round($quantity * 1000);

            if (
                ! $lockedItem->allow_fraction &&
                abs($quantityUnits) % 1000 !== 0
            ) {
                throw ValidationException::withMessages([
                    'physical_quantity' => "Produk {$lockedItem->product_name} menggunakan satuan {$lockedItem->unit} dan tidak mengizinkan jumlah pecahan.",
                ]);
            }

            $lockedItem->update([
                'physical_quantity' => $quantity,
                'difference' => round(
                    $quantity - (float) $lockedItem->system_quantity,
                    3
                ),
                'notes' => $notes,
            ]);

            return $lockedItem->fresh();
        });
    }

    /**
     * Mengirim audit untuk menunggu persetujuan.
     */
    public function submitAudit(
        StockAudit $audit,
        User $user
    ): StockAudit {
        return DB::transaction(function () use ($audit, $user) {
            $lockedAudit = StockAudit::query()
                ->whereKey($audit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAudit->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'audit' => 'Audit ini tidak dapat dikirim.',
                ]);
            }

            $items = $lockedAudit->items()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'audit' => 'Tidak ada produk yang dapat diaudit.',
                ]);
            }

            if ($items->contains(fn ($item) => $item->physical_quantity === null)) {
                throw ValidationException::withMessages([
                    'audit' => 'Semua produk harus selesai dihitung sebelum audit dikirim.',
                ]);
            }

            foreach ($items as $item) {
                $item->update([
                    'difference' => round(
                        (float) $item->physical_quantity
                        - (float) $item->system_quantity,
                        3
                    ),
                ]);
            }

            $lockedAudit->update([
                'status' => 'pending_approval',
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);

            return $lockedAudit->fresh('items');
        });
    }

    /**
     * Menyetujui audit dan menerapkan selisih stok.
     *
     * Jika stok berubah sejak snapshot dibuat, seluruh
     * proses dibatalkan agar stok terbaru tidak tertimpa.
     */
    public function approveAudit(
        StockAudit $audit,
        User $approver
    ): StockAudit {
        return DB::transaction(function () use ($audit, $approver) {
            $lockedAudit = StockAudit::query()
                ->whereKey($audit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAudit->status !== 'pending_approval') {
                throw ValidationException::withMessages([
                    'audit' => 'Audit ini belum menunggu persetujuan.',
                ]);
            }

            $items = $lockedAudit->items()
                ->orderBy('product_id')
                ->get();

            if (
                $items->isEmpty()
                || $items->contains(fn ($item) => $item->physical_quantity === null)
            ) {
                throw ValidationException::withMessages([
                    'audit' => 'Data hitungan audit belum lengkap.',
                ]);
            }

            $productIds = $items->pluck('product_id')->all();

            $products = Product::query()
                ->where('business_id', $lockedAudit->business_id)
                ->whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== count($productIds)) {
                throw ValidationException::withMessages([
                    'audit' => 'Ada produk audit yang sudah tidak tersedia.',
                ]);
            }

            $inventories = DB::table('inventories')
                ->where('business_id', $lockedAudit->business_id)
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            // Pastikan stok belum berubah sejak audit dimulai.
            foreach ($items as $item) {
                $product = $products[$item->product_id];

                if (
                    $product->unit !== $item->unit ||
                    (bool) $product->allow_fraction !== (bool) $item->allow_fraction
                ) {
                    throw ValidationException::withMessages([
                        'audit' => "Satuan atau pengaturan jumlah pecahan produk {$item->product_name} berubah setelah audit dimulai. Buat audit baru agar datanya konsisten.",
                    ]);
                }

                $currentQuantity = (float) (
                    $inventories[$item->product_id]->quantity ?? 0
                );

                if (
                    round($currentQuantity, 3)
                    !== round((float) $item->system_quantity, 3)
                ) {
                    throw ValidationException::withMessages([
                        'audit' => "Stok produk {$item->product_name} berubah sejak audit dimulai. Periksa ulang sebelum menyetujui.",
                    ]);
                }
            }

            // Terapkan penyesuaian melalui InventoryService
            // agar riwayat StockMovement tetap tercatat.
            foreach ($items as $item) {
                $physicalQuantity = (float) $item->physical_quantity;
                $systemQuantity = (float) $item->system_quantity;

                if (round($physicalQuantity, 3) === round($systemQuantity, 3)) {
                    continue;
                }

                $product = $products[$item->product_id];

                $reason = 'Stock opname ' . $lockedAudit->audit_number;

                if ($item->notes) {
                    $reason .= ' - ' . $item->notes;
                }

                $this->inventoryService->adjustStock(
                    $lockedAudit->business()->firstOrFail(),
                    $product,
                    $physicalQuantity,
                    $approver,
                    $reason
                );
            }

            $lockedAudit->update([
                'status' => 'completed',
                'approved_by' => $approver->id,
                'completed_at' => now(),
            ]);

            return $lockedAudit->fresh('items');
        });
    }

    /**
     * Membatalkan audit yang masih dalam proses.
     */
    public function cancelAudit(StockAudit $audit): StockAudit
    {
        return DB::transaction(function () use ($audit) {
            $lockedAudit = StockAudit::query()
                ->whereKey($audit->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAudit->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'audit' => 'Hanya audit yang masih berlangsung yang dapat dibatalkan.',
                ]);
            }

            $lockedAudit->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            return $lockedAudit->fresh();
        });
    }
}
