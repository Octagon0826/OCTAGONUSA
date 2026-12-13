<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\ExpenseCategory;
use App\Services\Audit\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;

class ExpenseCategoryController extends Controller
{
    public function __construct(
        private ActivityLogger $activityLogger
    ) {
    }

    public function store(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category = $business->expenseCategories()->create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        $this->activityLogger->log(
            'expense_category.created',
            "Menambahkan kategori pengeluaran: {$category->name}",
            $business,
            $category,
            [],
            $request->user()
        );

        return back()->with('success', 'Kategori pengeluaran berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        Business $business,
        ExpenseCategory $expenseCategory
    ): RedirectResponse {
        $category = $business->expenseCategories()
            ->findOrFail($expenseCategory->id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('expense_categories', 'name')
                    ->where(fn ($query) => $query->where('business_id', $business->id))
                    ->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $category->update($validated);

        $this->activityLogger->log(
            'expense_category.updated',
            "Memperbarui kategori pengeluaran: {$category->name}",
            $business,
            $category,
            [],
            $request->user()
        );

        return back()->with('success', 'Kategori pengeluaran berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Business $business,
        ExpenseCategory $expenseCategory
    ): RedirectResponse {
        $category = $business->expenseCategories()
            ->findOrFail($expenseCategory->id);

        $name = $category->name;

        // Foreign key nullOnDelete akan mempertahankan pengeluaran lama.
        $category->delete();

        $this->activityLogger->log(
            'expense_category.deleted',
            "Menghapus kategori pengeluaran: {$name}",
            $business,
            $category,
            [],
            $request->user()
        );

        return back()->with('success', 'Kategori dihapus. Riwayat pengeluaran tetap tersimpan.');
    }
}
