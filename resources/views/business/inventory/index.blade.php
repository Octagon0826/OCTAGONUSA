@extends('layouts.app')

@section('title', 'Inventaris')

@section('content')
@php
    $formatQuantity = function ($value) {
        $formatted = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    };

    $totalProducts = $products->total();

    $lowStockCount = $products->getCollection()->filter(function ($product) {
        $inventory = $product->inventory;

        return $inventory
            && $inventory->low_stock_threshold !== null
            && (float) $inventory->quantity > 0
            && (float) $inventory->quantity <= (float) $inventory->low_stock_threshold;
    })->count();

    $outOfStockCount = $products->getCollection()->filter(function ($product) {
        return !$product->inventory || (float) $product->inventory->quantity <= 0;
    })->count();
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Inventaris</h1>
            <p class="mt-1 text-sm text-slate-500">
                Pantau persediaan dan kelola pergerakan stok produk.
            </p>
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

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="font-semibold">Terjadi kesalahan:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan Stok --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Produk Dilacak</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50">
                    <i data-lucide="package" class="h-5 w-5 text-blue-600"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-slate-800">
                {{ $totalProducts }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Produk pada hasil filter</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Stok Menipis</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50">
                    <i data-lucide="alert-triangle" class="h-5 w-5 text-amber-600"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-amber-600">
                {{ $lowStockCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Pada halaman saat ini</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Stok Habis</p>
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-50">
                    <i data-lucide="package-x" class="h-5 w-5 text-red-600"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-red-600">
                {{ $outOfStockCount }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Pada halaman saat ini</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form action="{{ route('business.inventory.index', $activeBusiness->slug) }}"
              method="GET"
              class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">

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
                <label for="stock_status" class="mb-2 block text-sm font-medium text-slate-700">
                    Kondisi Stok
                </label>
                <select id="stock_status"
                        name="stock_status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="all" @selected($filter === 'all')>Semua Kondisi</option>
                    <option value="low" @selected($filter === 'low')>Stok Menipis</option>
                    <option value="out" @selected($filter === 'out')>Stok Habis</option>
                </select>
            </div>

            <div class="flex flex-wrap gap-2 sm:col-span-2 lg:col-span-3">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Terapkan Filter
                </button>

                <a href="{{ route('business.inventory.index', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Daftar Inventaris --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Daftar Inventaris</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $products->total() }} produk ditemukan.
            </p>
        </div>

        @if ($products->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="package" class="h-7 w-7 text-slate-400"></i>
                </div>
                <p class="mt-4 font-semibold text-slate-700">Belum ada produk inventaris.</p>
                <p class="mt-1 text-sm text-slate-500">
                    Produk yang menggunakan fitur inventaris akan muncul di sini.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($products as $product)
                    @php
                        $inventory = $product->inventory;
                        $quantity = (float) ($inventory?->quantity ?? 0);
                        $threshold = $inventory?->low_stock_threshold;

                        $isOut = !$inventory || $quantity <= 0;

                        $isLow = !$isOut
                            && $threshold !== null
                            && $quantity <= (float) $threshold;
                    @endphp

                    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-slate-800">
                                    {{ $product->name }}
                                </h3>

                                @if ($isOut)
                                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                        Habis
                                    </span>
                                @elseif ($isLow)
                                    <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                                        Menipis
                                    </span>
                                @else
                                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                        Tersedia
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                                <span>SKU: {{ $product->sku ?: '-' }}</span>
                                <span>Kategori: {{ $product->category?->name ?: 'Tanpa kategori' }}</span>
                            </div>

                            <p class="mt-2 text-sm font-semibold text-blue-700">
                                Stok: {{ $formatQuantity($quantity) }} {{ $product->unit ?: 'pcs' }}
                            </p>

                            @if ($threshold !== null)
                                <p class="mt-1 text-xs text-slate-400">
                                    Batas stok menipis:
                                    {{ $formatQuantity($threshold) }} {{ $product->unit ?: 'pcs' }}
                                </p>
                            @endif
                        </div>

                        @if ($currentRole->permissions->contains('slug', 'inventory.adjust'))
                            <div class="flex shrink-0 flex-wrap items-center gap-2 border-t border-slate-100 pt-3 sm:border-0 sm:pt-0">

                                @if (!$inventory || !$product->stockMovements()->exists())
                                    <button type="button"
                                            onclick="openInventoryModal('opening', {{ $product->id }}, @js($product->name), {{ $quantity }}, @js($product->unit ?: 'pcs'), {{ $product->allow_fraction ? 'true' : 'false' }})"
                                            class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                                        <i data-lucide="package-plus" class="h-4 w-4"></i>
                                        Stok Awal
                                    </button>
                                @endif

                                <button type="button"
                                        onclick="openInventoryModal('stock-in', {{ $product->id }}, @js($product->name), 0, @js($product->unit ?: 'pcs'), {{ $product->allow_fraction ? 'true' : 'false' }})"
                                        class="inline-flex items-center gap-2 rounded-xl border border-green-200 px-3 py-2.5 text-sm font-medium text-green-700 transition hover:bg-green-50">
                                    <i data-lucide="plus" class="h-4 w-4"></i>
                                    Masuk
                                </button>

                                <button type="button"
                                        onclick="openInventoryModal('stock-out', {{ $product->id }}, @js($product->name), 0, @js($product->unit ?: 'pcs'), {{ $product->allow_fraction ? 'true' : 'false' }})"
                                        class="inline-flex items-center gap-2 rounded-xl border border-amber-200 px-3 py-2.5 text-sm font-medium text-amber-700 transition hover:bg-amber-50">
                                    <i data-lucide="minus" class="h-4 w-4"></i>
                                    Keluar
                                </button>

                                <button type="button"
                                        onclick="openInventoryModal('adjust', {{ $product->id }}, @js($product->name), {{ $quantity }}, @js($product->unit ?: 'pcs'), {{ $product->allow_fraction ? 'true' : 'false' }})"
                                        class="inline-flex items-center gap-2 rounded-xl border border-blue-200 px-3 py-2.5 text-sm font-medium text-blue-700 transition hover:bg-blue-50">
                                    <i data-lucide="sliders-horizontal" class="h-4 w-4"></i>
                                    Sesuaikan
                                </button>
                            </div>
                        @endif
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

{{-- Modal Pengelolaan Stok --}}
@if ($currentRole->permissions->contains('slug', 'inventory.adjust'))
    <div id="inventoryModal"
         class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4"
         onclick="if(event.target === this) closeInventoryModal()">

        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="inventoryModalTitle" class="text-lg font-bold text-slate-800">
                        Kelola Stok
                    </h2>
                    <p id="inventoryModalProduct" class="mt-1 text-sm text-slate-500"></p>
                </div>

                <button type="button"
                        onclick="closeInventoryModal()"
                        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <form id="inventoryForm" method="POST" class="mt-6 space-y-4">
                @csrf

                <input type="hidden" name="product_id" id="inventoryProductId">

                <div>
                    <label for="inventoryQuantity" id="inventoryQuantityLabel"
                           class="mb-2 block text-sm font-medium text-slate-700">
                        Jumlah
                    </label>

                    <input type="number"
                           id="inventoryQuantity"
                           name="quantity"
                           min="0"
                           step="1"
                           required
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>

                <div id="inventoryNotesWrapper">
                    <label for="inventoryNotes" id="inventoryNotesLabel"
                           class="mb-2 block text-sm font-medium text-slate-700">
                        Catatan
                    </label>

                    <textarea id="inventoryNotes"
                              name="notes"
                              rows="3"
                              maxlength="1000"
                              class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                              placeholder="Tambahkan catatan jika diperlukan..."></textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button"
                            onclick="closeInventoryModal()"
                            class="rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                        Batal
                    </button>

                    <button type="submit"
                            class="rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const inventoryUrls = {
            opening: @json(route('business.inventory.opening', $activeBusiness->slug)),
            'stock-in': @json(route('business.inventory.stock-in', $activeBusiness->slug)),
            'stock-out': @json(route('business.inventory.stock-out', $activeBusiness->slug)),
            adjust: @json(route('business.inventory.adjust', $activeBusiness->slug)),
        };

        function openInventoryModal(type, productId, productName, currentQuantity, unit, allowFraction) {
            const modal = document.getElementById('inventoryModal');
            const form = document.getElementById('inventoryForm');
            const quantity = document.getElementById('inventoryQuantity');
            const notes = document.getElementById('inventoryNotes');
            const notesWrapper = document.getElementById('inventoryNotesWrapper');

            const quantityStep = allowFraction ? '0.001' : '1';
            const minimumQuantity = allowFraction ? '0.001' : '1';

            const config = {
                opening: {
                    title: 'Tetapkan Stok Awal',
                    label: 'Jumlah Stok Awal',
                    min: '0',
                    step: quantityStep,
                    value: '0',
                    notesRequired: false,
                    placeholder: 'Catatan stok awal...',
                },
                'stock-in': {
                    title: 'Catat Stok Masuk',
                    label: 'Jumlah Stok Masuk',
                    min: minimumQuantity,
                    step: quantityStep,
                    value: '',
                    notesRequired: false,
                    placeholder: 'Contoh: Pembelian barang...',
                },
                'stock-out': {
                    title: 'Catat Stok Keluar',
                    label: 'Jumlah Stok Keluar',
                    min: minimumQuantity,
                    step: quantityStep,
                    value: '',
                    notesRequired: false,
                    placeholder: 'Contoh: Barang rusak atau pemakaian...',
                },
                adjust: {
                    title: 'Sesuaikan Stok',
                    label: 'Jumlah Stok Aktual',
                    min: '0',
                    step: quantityStep,
                    value: currentQuantity,
                    notesRequired: true,
                    placeholder: 'Jelaskan alasan penyesuaian...',
                },
            };

            const selected = config[type];

            if (!selected) {
                return;
            }

            form.action = inventoryUrls[type];

            document.getElementById('inventoryProductId').value = productId;
            document.getElementById('inventoryModalTitle').textContent = selected.title;
            document.getElementById('inventoryModalProduct').textContent =
                `${productName} · Satuan: ${unit}`;

            document.getElementById('inventoryQuantityLabel').textContent =
                `${selected.label} (${unit})`;

            quantity.min = selected.min;
            quantity.step = selected.step;
            quantity.value = selected.value;

            notes.required = selected.notesRequired;
            notes.placeholder = selected.placeholder;

            notesWrapper.classList.remove('hidden');

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            quantity.focus();
        }

        function closeInventoryModal() {
            const modal = document.getElementById('inventoryModal');

            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeInventoryModal();
            }
        });
    </script>
@endif
@endsection
