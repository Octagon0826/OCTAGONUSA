<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Finance\FinanceService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private FinanceService $financeService
    ) {
    }

    public function index(Request $request, Business $business): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:income,expense'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $finance = $this->financeService->dashboard($business, $filters);

        $businessMemberships = $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();

        $currentRole = $request->attributes
            ->get('currentMembership')?->role;

        return view('business.finance.index', array_merge([
            'activeBusiness' => $business,
            'businessMemberships' => $businessMemberships,
            'currentRole' => $currentRole,
            'filters' => $filters,
            'categories' => $business->expenseCategories()
                ->orderBy('name')
                ->get(),
        ], $finance));
    }
}
