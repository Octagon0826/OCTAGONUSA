<?php

namespace App\Services\Finance;

use App\Models\Business;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    /**
     * Mengambil ringkasan dan riwayat keuangan bisnis.
     */
    public function dashboard(Business $business, array $filters = []): array
    {
        $incomeQuery = DB::table('payments')
            ->join('transactions', 'transactions.id', '=', 'payments.transaction_id')
            ->where('transactions.business_id', $business->id)
            ->where('transactions.status', 'completed')
            ->where('payments.status', 'paid')
            ->whereNotNull('payments.paid_at');

        $expenseQuery = DB::table('expenses')
            ->leftJoin(
                'expense_categories',
                'expense_categories.id',
                '=',
                'expenses.expense_category_id'
            )
            ->where('expenses.business_id', $business->id)
            ->whereNull('expenses.deleted_at');

        // Filter tanggal pemasukan.
        if (!empty($filters['from'])) {
            $incomeQuery->whereDate('payments.paid_at', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $incomeQuery->whereDate('payments.paid_at', '<=', $filters['to']);
        }

        // Filter tanggal pengeluaran.
        if (!empty($filters['from'])) {
            $expenseQuery->whereDate('expenses.expense_date', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $expenseQuery->whereDate('expenses.expense_date', '<=', $filters['to']);
        }

        // Total pemasukan dan pengeluaran.
        $incomeTotal = (clone $incomeQuery)->sum('payments.amount');
        $expenseTotal = (clone $expenseQuery)->sum('expenses.amount');

        // Data pemasukan untuk riwayat.
        $incomeEntries = (clone $incomeQuery)
            ->select([
                'payments.id as entry_id',
                'payments.paid_at as occurred_at',
                'transactions.transaction_number as description',
                DB::raw("'income' as type"),
                'payments.amount as amount',
                'payments.method as detail',
            ]);

        // Data pengeluaran untuk riwayat.
        $expenseEntries = (clone $expenseQuery)
            ->select([
                'expenses.id as entry_id',
                'expenses.expense_date as occurred_at',
                'expenses.title as description',
                DB::raw("'expense' as type"),
                'expenses.amount as amount',
                DB::raw("COALESCE(expense_categories.name, 'Tanpa kategori') as detail"),
            ]);

        // Gabungkan pemasukan dan pengeluaran.
        $entries = $incomeEntries->unionAll($expenseEntries);

        $ledgerQuery = DB::query()
            ->fromSub($entries, 'finance_entries')
            ->select([
                'entry_id',
                'occurred_at',
                'description',
                'type',
                'amount',
                'detail',
            ]);

        // Filter jenis transaksi.
        if (!empty($filters['type'])) {
            $ledgerQuery->where('type', $filters['type']);
        }

        // Pencarian riwayat.
        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $ledgerQuery->where(function ($query) use ($search) {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhere('detail', 'like', "%{$search}%");
            });
        }

        $entries = $ledgerQuery
            ->orderByDesc('occurred_at')
            ->orderByDesc('entry_id')
            ->paginate(15)
            ->withQueryString();

        return [
            'incomeTotal' => $incomeTotal,
            'expenseTotal' => $expenseTotal,
            'netBalance' => $incomeTotal - $expenseTotal,
            'entries' => $entries,
        ];
    }
}
