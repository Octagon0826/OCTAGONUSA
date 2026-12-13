<?php

namespace App\Services\Reports;

use App\Models\Business;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsService
{
    public function dashboard(Business $business, array $filters = []): array
    {
        $from = Carbon::parse($filters['from'])->startOfDay();
        $to = Carbon::parse($filters['to'])->endOfDay();

        return [
            'sales' => $this->salesSummary($business, $from, $to),
            'bestSellingProducts' => $this->bestSellingProducts($business, $from, $to),
            'finance' => $this->financeSummary($business, $from, $to),
            'inventories' => $this->inventorySummary($business),
            'stockMovements' => $this->stockMovementHistory($business, $from, $to),
            'transactions' => $this->transactionHistory($business, $from, $to),
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ];
    }

    /**
     * Ringkasan transaksi penjualan selesai.
     */
    private function salesSummary(
        Business $business,
        Carbon $from,
        Carbon $to
    ): array {
        $summary = $business->transactions()
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$from, $to])
            ->selectRaw('
                COUNT(*) as transaction_count,
                COALESCE(SUM(subtotal), 0) as subtotal,
                COALESCE(SUM(discount), 0) as discount,
                COALESCE(SUM(total), 0) as total
            ')
            ->first();

        return [
            'transactionCount' => (int) $summary->transaction_count,
            'subtotal' => (float) $summary->subtotal,
            'discount' => (float) $summary->discount,
            'total' => (float) $summary->total,
        ];
    }

    /**
     * Produk dengan jumlah penjualan terbanyak.
     */
    private function bestSellingProducts(
        Business $business,
        Carbon $from,
        Carbon $to
    ) {
        return DB::table('transaction_items')
            ->join(
                'transactions',
                'transactions.id',
                '=',
                'transaction_items.transaction_id'
            )
            ->where('transactions.business_id', $business->id)
            ->where('transactions.status', 'completed')
            ->whereNotNull('transactions.completed_at')
            ->whereBetween('transactions.completed_at', [$from, $to])
            ->select(
                'transaction_items.product_id',
                'transaction_items.product_name'
            )
            ->selectRaw('
                SUM(transaction_items.quantity) as total_quantity,
                SUM(transaction_items.subtotal) as total_sales
            ')
            ->groupBy(
                'transaction_items.product_id',
                'transaction_items.product_name'
            )
            ->orderByDesc('total_quantity')
            ->limit(10)
            ->get();
    }

    /**
     * Ringkasan keuangan dengan aturan yang sama seperti modul Finance.
     */
    private function financeSummary(
        Business $business,
        Carbon $from,
        Carbon $to
    ): array {
        $income = DB::table('payments')
            ->join(
                'transactions',
                'transactions.id',
                '=',
                'payments.transaction_id'
            )
            ->where('transactions.business_id', $business->id)
            ->where('transactions.status', 'completed')
            ->where('payments.status', 'paid')
            ->whereNotNull('payments.paid_at')
            ->whereBetween('payments.paid_at', [$from, $to])
            ->sum('payments.amount');

        // Pengeluaran mengikuti aturan filter dan soft delete modul Finance.
        $expenseQuery = DB::table('expenses')
            ->where('business_id', $business->id)
            ->whereNull('deleted_at')
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString());

        $expenses = $expenseQuery->sum('amount');

        return [
            'income' => (float) $income,
            'expenses' => (float) $expenses,
            'netBalance' => (float) $income - (float) $expenses,
        ];
    }

    /**
     * Kondisi stok terkini untuk produk yang menggunakan inventaris.
     * Tidak mengikuti filter tanggal karena ini adalah kondisi saat ini.
     */
    private function inventorySummary(Business $business)
    {
        return Product::query()
            ->where('business_id', $business->id)
            ->where('track_inventory', true)
            ->with('inventory')
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                return [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'unit' => $product->unit,
                    'quantity' => (float) ($product->inventory?->quantity ?? 0),
                    'lowStockThreshold' => (float) (
                        $product->inventory?->low_stock_threshold ?? 0
                    ),
                ];
            });
    }

    /**
     * Riwayat pergerakan stok dalam periode laporan.
     */
    private function stockMovementHistory(
        Business $business,
        Carbon $from,
        Carbon $to
    ) {
        return $business->stockMovements()
            ->with(['product', 'user'])
            ->whereBetween('created_at', [$from, $to])
            ->latest('created_at')
            ->limit(50)
            ->get();
    }

    /**
     * Riwayat transaksi dalam periode laporan.
     */
    private function transactionHistory(
        Business $business,
        Carbon $from,
        Carbon $to
    ) {
        return $business->transactions()
            ->with(['user', 'items'])
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$from, $to])
            ->latest('completed_at')
            ->paginate(15)
            ->withQueryString();
    }
}
