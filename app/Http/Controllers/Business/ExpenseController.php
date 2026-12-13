<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Expense;
use App\Services\Audit\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;

class ExpenseController extends Controller
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {
    }

    public function store(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'expense_category_id' => [
                'nullable',
                Rule::exists('expense_categories', 'id')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $expense = $business->expenses()->create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        $this->activityLogger->log(
            'expense.created',
            "Menambahkan pengeluaran: {$expense->title}",
            $business,
            $expense,
            ['amount' => $expense->amount],
            $request->user()
        );

        return back()->with('success', 'Pengeluaran berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        Business $business,
        Expense $expense
    ): RedirectResponse {
        $expense = $business->expenses()->findOrFail($expense->id);

        $validated = $request->validate([
            'expense_category_id' => [
                'nullable',
                Rule::exists('expense_categories', 'id')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $expense->update($validated);

        $this->activityLogger->log(
            'expense.updated',
            "Memperbarui pengeluaran: {$expense->title}",
            $business,
            $expense,
            ['amount' => $expense->amount],
            $request->user()
        );

        return back()->with('success', 'Pengeluaran berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Business $business,
        Expense $expense
    ): RedirectResponse {
        $expense = $business->expenses()->findOrFail($expense->id);

        $title = $expense->title;
        $amount = $expense->amount;

        $expense->delete();

        $this->activityLogger->log(
            'expense.deleted',
            "Menghapus pengeluaran: {$title}",
            $business,
            $expense,
            ['amount' => $amount],
            $request->user()
        );

        return back()->with('success', 'Pengeluaran berhasil dihapus.');
    }
}
