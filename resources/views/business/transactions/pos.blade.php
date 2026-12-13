@extends('layouts.app')

@section('page-heading', 'Kasir POS')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Kasir POS</h1>
            <p class="mt-1 text-sm text-slate-500">
                Buat transaksi penjualan dan kelola pembayaran pelanggan.
            </p>
        </div>

        <a href="{{ route('business.transactions.index', $activeBusiness->slug) }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
            <i data-lucide="receipt" class="h-4 w-4"></i>
            Riwayat Transaksi
        </a>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <div class="flex items-center gap-2 font-semibold">
                <i data-lucide="alert-circle" class="h-4 w-4"></i>
                Transaksi belum dapat diproses.
            </div>

            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">

        {{-- Product Section --}}
        <div class="space-y-4 xl:col-span-2">

            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">

                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-800">Daftar Produk</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Pilih produk untuk dimasukkan ke keranjang.
                        </p>
                    </div>

                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        {{ $products->count() }} Produk
                    </span>
                </div>

                {{-- Search --}}
                <div class="relative">
                    <i data-lucide="search"
                       class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>

                    <input
                        type="text"
                        id="product-search"
                        placeholder="Cari nama produk atau SKU..."
                        class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                {{-- Category Filter --}}
                <div class="mt-3">
                    <select
                        id="category-filter"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                        <option value="">Semua Kategori</option>

                        @foreach ($products->pluck('category.name')->filter()->unique()->sort() as $category)
                            <option value="{{ $category }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Product Grid --}}
                <div id="product-grid"
                    class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">

                    @forelse ($products as $product)
                        @php
                            $stock = (float) ($product->inventory?->quantity ?? 0);
                            $tracked = (bool) $product->track_inventory;
                            $outOfStock = $tracked && $stock <= 0;
                        @endphp

                        <div
                            class="product-card overflow-hidden rounded-xl border border-slate-200 bg-white transition hover:border-blue-300 hover:shadow-md"
                            data-name="{{ strtolower($product->name) }}"
                            data-sku="{{ strtolower($product->sku ?? '') }}"
                            data-category="{{ $product->category?->name ?? '' }}"
                        >
                            @if ($product->image_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::url($product->image_path) }}"
                                    alt="{{ $product->name }}"
                                    class="h-36 w-full object-cover"
                                >
                            @else
                                <div class="flex h-36 w-full items-center justify-center bg-slate-100 text-slate-400">
                                    <i data-lucide="image" class="h-10 w-10"></i>
                                </div>
                            @endif

                            <div class="p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="product-name truncate font-semibold text-slate-800">
                                            {{ $product->name }}
                                        </h3>

                                        <p class="mt-1 truncate text-xs text-slate-500">
                                            {{ $product->sku ?: 'Tanpa SKU' }}
                                        </p>
                                    </div>

                                    <span class="shrink-0 rounded-lg bg-slate-100 px-2 py-1 text-xs text-slate-600">
                                        {{ $product->category?->name ?? 'Umum' }}
                                    </span>
                                </div>

                                <div class="mt-4 flex items-end justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-blue-700">
                                            Rp{{ number_format((float) $product->price, 0, ',', '.') }}
                                        </p>

                                        <p class="mt-1 text-xs {{ $outOfStock ? 'text-red-600' : 'text-slate-500' }}">
                                            @if (! $tracked)
                                                Stok tidak dilacak
                                            @elseif ($outOfStock)
                                                Stok habis
                                            @else
                                                Stok: {{ number_format($stock, 3, ',', '.') }}
                                            @endif
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        class="add-product-btn inline-flex shrink-0 items-center gap-1 rounded-lg px-3 py-2 text-xs font-semibold transition disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400
                                            {{ $outOfStock ? 'bg-slate-100 text-slate-400' : 'bg-blue-600 text-white hover:bg-blue-700' }}"
                                        data-id="{{ $product->id }}"
                                        data-name="{{ $product->name }}"
                                        data-sku="{{ $product->sku }}"
                                        data-price="{{ $product->price }}"
                                        data-stock="{{ $stock }}"
                                        data-tracked="{{ $tracked ? '1' : '0' }}"
                                        @disabled($outOfStock)
                                    >
                                        <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                        Tambah
                                    </button>
                                </div>
                            </div>
                        </div>

                    @empty
                        <div class="col-span-full rounded-xl border border-dashed border-slate-300 py-12 text-center">
                            <i data-lucide="package-open" class="mx-auto h-9 w-9 text-slate-300"></i>
                            <p class="mt-3 font-medium text-slate-600">Belum ada produk aktif.</p>
                            <p class="mt-1 text-sm text-slate-400">
                                Tambahkan produk terlebih dahulu sebelum berjualan.
                            </p>
                            <a href="{{ route('business.products.create', $activeBusiness->slug) }}"
                               class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:text-blue-700">
                                Tambah Produk
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </a>
                        </div>
                    @endforelse

                </div>

                <div id="empty-search"
                     class="hidden rounded-xl border border-dashed border-slate-300 py-10 text-center">
                    <i data-lucide="search-x" class="mx-auto h-8 w-8 text-slate-300"></i>
                    <p class="mt-3 text-sm font-medium text-slate-600">
                        Produk tidak ditemukan.
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Coba kata pencarian lain.
                    </p>
                </div>

            </div>
        </div>

        {{-- Cart Section --}}
        <div class="self-start xl:sticky xl:top-24 xl:col-span-1">
            <form
                id="pos-form"
                action="{{ route('business.transactions.store', $activeBusiness->slug) }}"
                method="POST"
                class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5"
            >
                @csrf

                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold text-slate-800">Keranjang</h2>
                        <p class="mt-1 text-xs text-slate-500">Daftar belanja pelanggan</p>
                    </div>

                    <span id="cart-count"
                          class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                        0 Item
                    </span>
                </div>

                <div class="border-t border-slate-100"></div>

                {{-- Cart Items --}}
                <div id="cart-items" class="max-h-72 space-y-3 overflow-y-auto">
                    <div id="cart-empty" class="py-8 text-center">
                        <i data-lucide="shopping-cart"
                           class="mx-auto h-9 w-9 text-slate-300"></i>
                        <p class="mt-3 text-sm font-medium text-slate-500">
                            Keranjang masih kosong.
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            Pilih produk untuk memulai transaksi.
                        </p>
                    </div>
                </div>

                {{-- Hidden Cart Inputs --}}
                <div id="cart-inputs"></div>

                <div class="border-t border-slate-100"></div>

                {{-- Summary --}}
                <div class="space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-500">Subtotal</span>
                        <span id="subtotal-display" class="font-semibold text-slate-800">
                            Rp0
                        </span>
                    </div>

                    <div>
                        <label for="discount" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Diskon (Rp)
                        </label>
                        <input
                            type="number"
                            name="discount"
                            id="discount"
                            min="0"
                            step="1"
                            value="{{ old('discount', 0) }}"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >
                        <p id="discount-error" class="mt-1 hidden text-xs text-red-600">
                            Diskon tidak boleh melebihi subtotal.
                        </p>
                    </div>

                    <div class="flex justify-between border-t border-slate-100 pt-3">
                        <span class="font-semibold text-slate-700">Total</span>
                        <span id="total-display" class="text-lg font-bold text-blue-700">
                            Rp0
                        </span>
                    </div>
                </div>

                <div class="border-t border-slate-100"></div>

                {{-- Payment --}}
                <div class="space-y-3">
                    <div>
                        <label for="cash_received" class="mb-1.5 block text-sm font-medium text-slate-700">
                            Uang Diterima (Rp)
                        </label>

                        <input
                            type="number"
                            name="cash_received"
                            id="cash_received"
                            min="0"
                            step="1"
                            value="{{ old('cash_received', '') }}"
                            required
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                            placeholder="Masukkan uang pelanggan"
                        >

                        <p id="payment-error" class="mt-1 hidden text-xs text-red-600">
                            Uang diterima belum mencukupi.
                        </p>
                    </div>

                    <div class="flex justify-between rounded-xl bg-slate-50 p-3">
                        <span class="text-sm font-medium text-slate-600">Kembalian</span>
                        <span id="change-display" class="font-bold text-emerald-600">
                            Rp0
                        </span>
                    </div>
                </div>

                {{-- Notes --}}
                <div>
                    <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-700">
                        Catatan <span class="font-normal text-slate-400">(Opsional)</span>
                    </label>

                    <textarea
                        name="notes"
                        id="notes"
                        rows="2"
                        maxlength="1000"
                        class="w-full resize-none rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        placeholder="Catatan transaksi..."
                    >{{ old('notes') }}</textarea>
                </div>

                {{-- Submit --}}
                <button
                    type="submit"
                    id="submit-transaction"
                    disabled
                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300"
                >
                    <i data-lucide="wallet" class="h-4 w-4"></i>
                    Proses Pembayaran
                </button>

                <p class="text-center text-xs text-slate-400">
                    Pastikan produk dan pembayaran sudah benar.
                </p>

            </form>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const cart = new Map();

    const productSearch = document.getElementById('product-search');
    const categoryFilter = document.getElementById('category-filter');
    const productCards = document.querySelectorAll('.product-card');
    const emptySearch = document.getElementById('empty-search');

    const cartItems = document.getElementById('cart-items');
    const cartEmpty = document.getElementById('cart-empty');
    const cartInputs = document.getElementById('cart-inputs');
    const cartCount = document.getElementById('cart-count');

    const discountInput = document.getElementById('discount');
    const cashInput = document.getElementById('cash_received');

    const subtotalDisplay = document.getElementById('subtotal-display');
    const totalDisplay = document.getElementById('total-display');
    const changeDisplay = document.getElementById('change-display');

    const discountError = document.getElementById('discount-error');
    const paymentError = document.getElementById('payment-error');
    const submitButton = document.getElementById('submit-transaction');
    const posForm = document.getElementById('pos-form');

    const formatMoney = (value) => {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0
        }).format(value);
    };

    const escapeHtml = (value) => {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    };

    function notifyStockLimit() {
        if (window.OctagonToast?.show) {
            window.OctagonToast.show(
                'Jumlah produk melebihi stok yang tersedia.',
                'warning'
            );
        }
    }

    function filterProducts() {
        const keyword = productSearch.value.trim().toLowerCase();
        const category = categoryFilter.value;
        let visible = 0;

        productCards.forEach(card => {
            const matchesKeyword =
                card.dataset.name.includes(keyword) ||
                card.dataset.sku.includes(keyword);

            const matchesCategory =
                !category || card.dataset.category === category;

            const show = matchesKeyword && matchesCategory;

            card.classList.toggle('hidden', !show);

            if (show) visible++;
        });

        emptySearch.classList.toggle('hidden', visible !== 0);
    }

    productSearch.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);

    document.querySelectorAll('.add-product-btn').forEach(button => {
        button.addEventListener('click', function () {
            const id = Number(this.dataset.id);
            const tracked = this.dataset.tracked === '1';
            const stock = Number(this.dataset.stock);
            const existing = cart.get(id);

            const nextQuantity = (existing?.quantity ?? 0) + 1;

            if (tracked && nextQuantity > stock) {
                notifyStockLimit();
                return;
            }

            if (existing) {
                existing.quantity = nextQuantity;
            } else {
                cart.set(id, {
                    id,
                    name: this.dataset.name,
                    sku: this.dataset.sku,
                    price: Number(this.dataset.price),
                    quantity: 1,
                    stock,
                    tracked
                });
            }

            renderCart();
        });
    });

    function renderCart() {
        cartItems.querySelectorAll('.cart-row').forEach(row => row.remove());
        cartInputs.innerHTML = '';

        let itemCount = 0;
        let subtotal = 0;

        cart.forEach(item => {
            itemCount += item.quantity;
            subtotal += Math.round(item.price * 100) * item.quantity;

            const row = document.createElement('div');
            row.className = 'cart-row rounded-xl border border-slate-100 p-3';

            row.innerHTML = `
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">
                            ${escapeHtml(item.name)}
                        </p>
                        <p class="mt-1 text-xs text-slate-500">
                            ${formatMoney(item.price)}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="remove-item rounded-lg p-1 text-slate-400 hover:bg-red-50 hover:text-red-600"
                        data-id="${item.id}"
                        aria-label="Hapus produk"
                    >
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                    </button>
                </div>

                <div class="mt-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="quantity-minus rounded-lg border border-slate-200 px-2.5 py-1 text-sm hover:bg-slate-50"
                            data-id="${item.id}"
                        >-</button>

                        <span class="min-w-8 text-center text-sm font-semibold">
                            ${item.quantity}
                        </span>

                        <button
                            type="button"
                            class="quantity-plus rounded-lg border border-slate-200 px-2.5 py-1 text-sm hover:bg-slate-50"
                            data-id="${item.id}"
                        >+</button>
                    </div>

                    <span class="text-sm font-semibold text-slate-800">
                        ${formatMoney(item.price * item.quantity)}
                    </span>
                </div>
            `;

            cartItems.appendChild(row);

            const hiddenId = document.createElement('input');
            hiddenId.type = 'hidden';
            hiddenId.name = `items[${item.id}][product_id]`;
            hiddenId.value = item.id;

            const hiddenQuantity = document.createElement('input');
            hiddenQuantity.type = 'hidden';
            hiddenQuantity.name = `items[${item.id}][quantity]`;
            hiddenQuantity.value = item.quantity;

            cartInputs.appendChild(hiddenId);
            cartInputs.appendChild(hiddenQuantity);
        });

        cartEmpty.classList.toggle('hidden', cart.size !== 0);

        cartCount.textContent = `${itemCount} Item`;

        subtotalDisplay.textContent = formatMoney(subtotal / 100);

        updateSummary(subtotal / 100);

        if (window.lucide) {
            window.lucide.createIcons();
        }
    }

    cartItems.addEventListener('click', function (event) {
        const button = event.target.closest('button');

        if (!button) return;

        const id = Number(button.dataset.id);
        const item = cart.get(id);

        if (!item) return;

        if (button.classList.contains('remove-item')) {
            cart.delete(id);
        }

        if (button.classList.contains('quantity-minus')) {
            item.quantity--;

            if (item.quantity <= 0) {
                cart.delete(id);
            }
        }

        if (button.classList.contains('quantity-plus')) {
            const nextQuantity = item.quantity + 1;

            if (item.tracked && nextQuantity > item.stock) {
                notifyStockLimit();
                return;
            }

            item.quantity = nextQuantity;
        }

        renderCart();
    });

    function updateSummary(subtotal) {
        const discount = Number(discountInput.value) || 0;
        const cashReceived = Number(cashInput.value) || 0;

        const discountValid =
            Number.isFinite(discount) &&
            discount >= 0 &&
            discount <= subtotal;

        const total = Math.max(0, subtotal - discount);
        const paymentValid =
            Number.isFinite(cashReceived) &&
            cashReceived >= total;

        const hasItems = cart.size > 0;
        const validTotal = total > 0;

        totalDisplay.textContent = formatMoney(total);

        discountError.classList.toggle('hidden', discountValid);
        paymentError.classList.toggle(
            'hidden',
            !hasItems || paymentValid
        );

        changeDisplay.textContent = formatMoney(
            paymentValid && hasItems ? cashReceived - total : 0
        );

        submitButton.disabled = !(
            hasItems &&
            discountValid &&
            validTotal &&
            paymentValid
        );
    }

    discountInput.addEventListener('input', function () {
        const subtotal = [...cart.values()].reduce(
            (sum, item) => sum + Math.round(item.price * 100) * item.quantity,
            0
        ) / 100;

        updateSummary(subtotal);
    });

    cashInput.addEventListener('input', function () {
        const subtotal = [...cart.values()].reduce(
            (sum, item) => sum + Math.round(item.price * 100) * item.quantity,
            0
        ) / 100;

        updateSummary(subtotal);
    });

    posForm.addEventListener('submit', function (event) {
        const subtotal = [...cart.values()].reduce(
            (sum, item) => sum + Math.round(item.price * 100) * item.quantity,
            0
        ) / 100;

        const discount = Number(discountInput.value) || 0;
        const cashReceived = Number(cashInput.value) || 0;
        const total = subtotal - discount;

        if (
            cart.size === 0 ||
            discount < 0 ||
            discount > subtotal ||
            total <= 0 ||
            cashReceived < total
        ) {
            event.preventDefault();
            updateSummary(subtotal);
        }
    });

    renderCart();
});
</script>
@endsection
