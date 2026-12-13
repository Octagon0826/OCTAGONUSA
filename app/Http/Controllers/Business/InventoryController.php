<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryService $inventoryService
    ) {
    }

    /**
     * Menampilkan daftar inventaris bisnis.
     */
    public function index(Request $request, Business $business)
    {
        $query = $business->products()
            ->where('track_inventory', true)
            ->with(['category', 'inventory']);

        // Pencarian produk.
        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // Filter kondisi stok.
        $filter = $request->input('stock_status', 'all');

        if ($filter === 'low') {
            $query->whereHas('inventory', function ($q) {
                $q->whereNotNull('low_stock_threshold')
                    ->whereColumn('quantity', '<=', 'low_stock_threshold')
                    ->where('quantity', '>', 0);
            });
        } elseif ($filter === 'out') {
            $query->where(function ($q) {
                $q->whereDoesntHave('inventory')
                    ->orWhereHas('inventory', function ($inventory) {
                        $inventory->where('quantity', '<=', 0);
                    });
            });
        }

        $products = $query
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activeBusiness = $business;

        $businessMemberships = $request->user()
            ->businessMemberships()
            ->with(['business', 'role'])
            ->where('status', 'active')
            ->get();

        $currentRole = $business->memberships()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->with('role')
            ->first()?->role;

        return view('business.inventory.index', compact(
            'activeBusiness',
            'businessMemberships',
            'currentRole',
            'products',
            'filter'
        ));
    }

    /**
     * Menetapkan stok awal produk.
     */
    public function opening(Request $request, Business $business)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(fn ($query) => $query
                        ->where('business_id', $business->id)
                        ->where('track_inventory', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = $business->products()
            ->findOrFail($validated['product_id']);

        $this->inventoryService->setOpeningStock(
            $business,
            $product,
            $validated['quantity'],
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('business.inventory.index', $business->slug)
            ->with('success', 'Stok awal berhasil ditetapkan.');
    }

    /**
     * Mencatat stok masuk.
     */
    public function stockIn(Request $request, Business $business)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(fn ($query) => $query
                        ->where('business_id', $business->id)
                        ->where('track_inventory', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = $business->products()
            ->findOrFail($validated['product_id']);

        $this->inventoryService->stockIn(
            $business,
            $product,
            $validated['quantity'],
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('business.inventory.index', $business->slug)
            ->with('success', 'Stok masuk berhasil dicatat.');
    }

    /**
     * Mencatat stok keluar.
     */
    public function stockOut(Request $request, Business $business)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(fn ($query) => $query
                        ->where('business_id', $business->id)
                        ->where('track_inventory', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0.001'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = $business->products()
            ->findOrFail($validated['product_id']);

        $this->inventoryService->stockOut(
            $business,
            $product,
            $validated['quantity'],
            $request->user(),
            $validated['notes'] ?? null
        );

        return redirect()
            ->route('business.inventory.index', $business->slug)
            ->with('success', 'Stok keluar berhasil dicatat.');
    }

    /**
     * Menyesuaikan stok berdasarkan jumlah fisik aktual.
     */
    public function adjust(Request $request, Business $business)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(fn ($query) => $query
                        ->where('business_id', $business->id)
                        ->where('track_inventory', true)),
            ],
            'quantity' => ['required', 'numeric', 'min:0'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $product = $business->products()
            ->findOrFail($validated['product_id']);

        $this->inventoryService->adjustStock(
            $business,
            $product,
            $validated['quantity'],
            $request->user(),
            $validated['notes']
        );

        return redirect()
            ->route('business.inventory.index', $business->slug)
            ->with('success', 'Penyesuaian stok berhasil dicatat.');
    }
}
