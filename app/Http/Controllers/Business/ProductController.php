<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ProductController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        $query = $business->products()->with('category');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        return view('business.products.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes->get('currentMembership')->role,
            'products' => $query->latest()->paginate(15)->withQueryString(),
            'categories' => $business->categories()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request, Business $business): View
    {
        return view('business.products.create', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes->get('currentMembership')->role,
            'categories' => $business->categories()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'unit' => ['required', 'string', 'max:30'],
            'allow_fraction' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $imagePath = $request->file('image')
            ?->store("products/{$business->id}", 'public');

        unset($validated['image']);

        $validated['image_path'] = $imagePath;

        $business->products()->create($validated);

        return redirect()
            ->route('business.products.index', $business->slug)
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(
        Request $request,
        Business $business,
        Product $product
    ): View {
        $product = $business->products()->findOrFail($product->id);

        return view('business.products.edit', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes->get('currentMembership')->role,
            'product' => $product,
            'categories' => $business->categories()
                ->where('status', 'active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function update(
        Request $request,
        Business $business,
        Product $product
    ): RedirectResponse {
        $product = $business->products()->findOrFail($product->id);

        $validated = $request->validate([
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')
                    ->where(fn ($query) => $query->where('business_id', $business->id))
                    ->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999999.99'],
            'unit' => ['required', 'string', 'max:30'],
            'allow_fraction' => ['required', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        unset($validated['image']);

        $oldImagePath = $product->image_path;

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')
                ->store("products/{$business->id}", 'public');
        }

        $product->update($validated);

        if (
            $request->hasFile('image') &&
            $oldImagePath &&
            $oldImagePath !== $product->image_path
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('business.products.index', $business->slug)
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(
        Business $business,
        Product $product
    ): RedirectResponse {
        $product = $business->products()->findOrFail($product->id);

        $product->delete();

        return redirect()
            ->route('business.products.index', $business->slug)
            ->with('success', 'Produk berhasil dihapus.');
    }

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
