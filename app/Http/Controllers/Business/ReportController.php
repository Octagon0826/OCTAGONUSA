<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\Reports\ReportsService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(
        Request $request,
        Business $business,
        ReportsService $reportsService
    ) {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $validated['from']
            ?? now()->startOfMonth()->toDateString();

        $to = $validated['to']
            ?? now()->toDateString();

        $data = $reportsService->dashboard($business, [
            'from' => $from,
            'to' => $to,
        ]);

        return view('business.reports.index', array_merge($data, [
            'business' => $business,
            'activeBusiness' => $business,
        ]));
    }
}
