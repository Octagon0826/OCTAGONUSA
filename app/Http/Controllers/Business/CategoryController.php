<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class CategoryController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        $categories = $business->categories()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return view('business.categories.index', [
            'activeBusiness' => $business,
            'businessMemberships' => $this->memberships($request),
            'currentRole' => $request->attributes->get('currentMembership')->role,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request, Business $business): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $business->categories()->create($validated);

        return redirect()
            ->route('business.categories.index', $business->slug)
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(
        Request $request,
        Business $business,
        Category $category
    ): RedirectResponse {
        $category = $business->categories()->findOrFail($category->id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $query->where('business_id', $business->id))
                    ->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $category->update($validated);

        return redirect()
            ->route('business.categories.index', $business->slug)
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(
        Business $business,
        Category $category
    ): RedirectResponse {
        $category = $business->categories()->findOrFail($category->id);

        if ($category->products()->exists()) {
            return back()->with(
                'error',
                'Kategori tidak bisa dihapus karena masih digunakan produk.'
            );
        }

        $category->delete();

        return redirect()
            ->route('business.categories.index', $business->slug)
            ->with('success', 'Kategori berhasil dihapus.');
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
