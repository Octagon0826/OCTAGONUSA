<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\Transactions\TransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Menampilkan riwayat transaksi bisnis.
     */
    public function index(Request $request, Business $business): View
    {
        $query = $business->transactions()
            ->with('user')
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }

        $transactions = $query
            ->paginate(15)
            ->withQueryString();

        return view('business.transactions.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')?->role,
            'transactions' => $transactions,
        ]);
    }

    /**
     * Menampilkan halaman kasir / POS.
     */
    public function pos(Request $request, Business $business): View
    {
        $products = $business->products()
            ->with(['category', 'inventory'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('business.transactions.pos', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')?->role,
            'products' => $products,
        ]);
    }

    /**
     * Menyimpan transaksi POS.
     */
    public function store(
        Request $request,
        Business $business,
        TransactionService $transactionService
    ): RedirectResponse {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'array'],
            'items.*.product_id' => [
                'required',
                'integer',
                'min:1',
            ],
            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999999',
            ],
            'discount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999999999.99',
            ],
            'cash_received' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999999999.99',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $transaction = $transactionService->create(
            $business,
            $request->user(),
            $validated
        );

        return redirect()
            ->route('business.transactions.show', [
                'business' => $business->slug,
                'transaction' => $transaction->id,
            ])
            ->with('success', 'Transaksi berhasil disimpan.');
    }

    /**
     * Menampilkan detail transaksi.
     */
    public function show(
        Request $request,
        Business $business,
        Transaction $transaction
    ): View {
        $transaction = $business->transactions()
            ->with(['user', 'items', 'payments'])
            ->findOrFail($transaction->id);

        return view('business.transactions.show', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes
                ->get('currentMembership')?->role,
            'transaction' => $transaction,
        ]);
    }

    /**
     * Mengambil daftar bisnis aktif milik user.
     */
    private function memberships(Request $request)
    {
        return $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->whereHas('business')
            ->get();
    }
}
