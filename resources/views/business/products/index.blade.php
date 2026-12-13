@extends('layouts.app')

@section('title', 'Produk')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Produk</h1>
            <p class="mt-1 text-sm text-slate-500">
                Kelola produk dan informasi barang bisnis.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($currentRole->permissions->contains('slug', 'categories.manage'))
                <a href="{{ route('business.categories.index', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    <i data-lucide="tags" class="h-4 w-4"></i>
                    Kategori
                </a>
            @endif

            @if ($currentRole->permissions->contains('slug', 'products.create'))
                <a href="{{ route('business.products.create', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah Produk
                </a>
            @endif
        </div>
    </div>

    {{-- Flash Message --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Filter --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form action="{{ route('business.products.index', $activeBusiness->slug) }}"
              method="GET"
              class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">

            <div class="sm:col-span-2">
                <label for="search" class="mb-2 block text-sm font-medium text-slate-700">
                    Cari Produk
                </label>
                <input type="text"
                       id="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Nama produk atau SKU..."
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label for="category_id" class="mb-2 block text-sm font-medium text-slate-700">
                    Kategori
                </label>
                <select id="category_id" name="category_id"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(request('category_id') == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select id="status" name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-4">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Terapkan Filter
                </button>

                <a href="{{ route('business.products.index', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Daftar Produk --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Daftar Produk</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $products->total() }} produk ditemukan.
            </p>
        </div>

        @if ($products->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="package" class="h-7 w-7 text-slate-400"></i>
                </div>
                <p class="mt-4 font-semibold text-slate-700">Belum ada produk.</p>
                <p class="mt-1 text-sm text-slate-500">
                    Produk yang ditambahkan akan muncul di sini.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($products as $product)
                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                        
<div class="flex min-w-0 flex-1 items-center gap-4">
    @if ($product->image_path)
        <img
            src="{{ \Illuminate\Support\Facades\Storage::url($product->image_path) }}"
            alt="{{ $product->name }}"
            class="h-20 w-20 shrink-0 rounded-xl border border-slate-200 object-cover"
        >
    @else
        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
            <i data-lucide="image" class="h-7 w-7"></i>
        </div>
    @endif

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-semibold text-slate-800">
                {{ $product->name }}
            </h3>

            @if ($product->status === 'active')
                <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                    Aktif
                </span>
            @else
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                    Nonaktif
                </span>
            @endif
        </div>

        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
            <span>SKU: {{ $product->sku ?: '-' }}</span>
            <span>Kategori: {{ $product->category?->name ?: 'Tanpa kategori' }}</span>
        </div>

        <p class="mt-2 text-sm font-semibold text-blue-700">
            Rp {{ number_format((float) $product->price, 0, ',', '.') }}
        </p>
    </div>
</div>


                        <div class="flex shrink-0 flex-wrap items-center gap-2 border-t border-slate-100 pt-3 sm:border-0 sm:pt-0">
                            @if ($currentRole->permissions->contains('slug', 'products.update'))
                                <a href="{{ route('business.products.edit', [$activeBusiness->slug, $product->id]) }}"
                                   class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                    Edit
                                </a>
                            @endif

                            @if ($currentRole->permissions->contains('slug', 'products.delete'))
                                <form action="{{ route('business.products.destroy', [$activeBusiness->slug, $product->id]) }}"
                                      method="POST"
                                      data-confirm="Yakin ingin menghapus produk ini?"
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="inline-flex items-center gap-2 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>

                    </div>
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
