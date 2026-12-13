<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Models\Product;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $memberships = $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();

        if ($memberships->isEmpty()) {
            return view('business.onboarding');
        }

        $activeMembership = $memberships->first(
            fn ($membership) =>
                $membership->business_id === $request->session()->get('active_business_id')
        );

        if (!$activeMembership) {
            $activeMembership = $memberships->first();
        }

        return redirect()->route('business.workspace', [
            'business' => $activeMembership->business->slug,
        ]);
    }

    public function show(
        Request $request,
        Business $business
    ): View {
        $request->session()->put('active_business_id', $business->id);

        $memberships = $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();

        $membership = $request->attributes->get('currentMembership');

        // Periode hari ini.
        $today = Carbon::today();
        $startToday = $today->copy()->startOfDay();
        $endToday = $today->copy()->endOfDay();

        // Periode grafik: 7 hari termasuk hari ini.
        $chartStart = $today->copy()->subDays(6)->startOfDay();
        $chartEnd = $today->copy()->endOfDay();

        // Total produk yang belum dihapus.
        $totalProducts = Product::query()
            ->where('business_id', $business->id)
            ->count();

        // Total penjualan hari ini.
        $todaySales = Transaction::query()
            ->where('business_id', $business->id)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$startToday, $endToday])
            ->sum('total');

        // Total transaksi selesai hari ini.
        $todayTransactions = Transaction::query()
            ->where('business_id', $business->id)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$startToday, $endToday])
            ->count();

        // Produk yang stoknya mencapai atau di bawah batas minimum.
        // Produk tanpa batas stok minimum tidak dihitung.
        $lowStockProducts = Product::query()
            ->where('business_id', $business->id)
            ->where('track_inventory', true)
            ->whereHas('inventory', function ($query) {
                $query->whereNotNull('low_stock_threshold')
                    ->whereColumn('quantity', '<=', 'low_stock_threshold');
            })
            ->count();

        // Data penjualan harian untuk grafik.
        $salesByDate = DB::table('transactions')
            ->where('business_id', $business->id)
            ->where('status', 'completed')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$chartStart, $chartEnd])
            ->selectRaw('DATE(completed_at) as sale_date')
            ->selectRaw('SUM(total) as total_sales')
            ->groupBy('sale_date')
            ->get()
            ->keyBy('sale_date');

        $salesChart = collect();

        for ($i = 0; $i < 7; $i++) {
            $date = $chartStart->copy()->addDays($i);
            $dateKey = $date->toDateString();

            $total = (float) ($salesByDate[$dateKey]->total_sales ?? 0);

            $salesChart->push([
                'label' => $date->translatedFormat('D'),
                'date' => $dateKey,
                'total' => $total,
            ]);
        }

        $chartMaximum = max(
            1,
            (float) $salesChart->max('total')
        );

        $salesChart = $salesChart->map(function ($day) use ($chartMaximum) {
            $day['height'] = $day['total'] > 0
                ? max(8, round(($day['total'] / $chartMaximum) * 100))
                : 0;

            return $day;
        });

        // Lima produk terlaris dalam 30 hari terakhir.
        $bestSellingProducts = DB::table('transaction_items')
            ->join(
                'transactions',
                'transactions.id',
                '=',
                'transaction_items.transaction_id'
            )
            ->leftJoin(
                'products',
                'products.id',
                '=',
                'transaction_items.product_id'
            )
            ->leftJoin('inventories', function ($join) use ($business) {
                $join->on('inventories.product_id', '=', 'products.id')
                    ->where('inventories.business_id', '=', $business->id);
            })
            ->where('transactions.business_id', $business->id)
            ->where('transactions.status', 'completed')
            ->whereNotNull('transactions.completed_at')
            ->whereBetween('transactions.completed_at', [
                $today->copy()->subDays(29)->startOfDay(),
                $endToday,
            ])
            ->select(
                'transaction_items.product_name',
                'transaction_items.product_sku',
                'products.status as product_status',
                'products.unit',
                'inventories.quantity as stock_quantity'
            )
            ->selectRaw('SUM(transaction_items.quantity) as total_quantity')
            ->groupBy(
                'transaction_items.product_name',
                'transaction_items.product_sku',
                'products.status',
                'products.unit',
                'inventories.quantity'
            )
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        // Aktivitas terbaru untuk bisnis aktif.
        $recentActivities = ActivityLog::query()
            ->with('user:id,name')
            ->where('business_id', $business->id)
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('business.dashboard', [
            'activeBusiness' => $business,
            'businessMemberships' => $memberships,
            'currentRole' => $membership->role,

            'dashboardStats' => [
                'todaySales' => (float) $todaySales,
                'totalProducts' => $totalProducts,
                'todayTransactions' => $todayTransactions,
                'lowStockProducts' => $lowStockProducts,
            ],

            'salesChart' => $salesChart,
            'bestSellingProducts' => $bestSellingProducts,
            'recentActivities' => $recentActivities,
        ]);
    }

    public function switch(
        Request $request,
        Business $business
    ): RedirectResponse {
        $membership = $request->user()
            ->businessMemberships()
            ->where('business_id', $business->id)
            ->where('status', 'active')
            ->first();

        if (!$membership) {
            abort(403, 'Kamu bukan anggota aktif bisnis ini.');
        }

        $request->session()->put('active_business_id', $business->id);

        return redirect()->route('business.workspace', [
            'business' => $business->slug,
        ]);
    }
}
