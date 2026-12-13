@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
@php
    $formatRupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');

    $formatQuantity = function ($value) {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    };

    $movementLabels = [
        'opening' => 'Stok Awal',
        'in' => 'Stok Masuk',
        'out' => 'Stok Keluar',
        'adjustment' => 'Penyesuaian',
    ];
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Laporan</h1>
        <p class="mt-1 text-sm text-slate-500">
            Pantau performa penjualan, keuangan, dan persediaan usaha.
        </p>
    </div>

    {{-- Filter Periode --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Periode Laporan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Pilih rentang tanggal untuk melihat laporan usaha.
            </p>
        </div>

        <form method="GET"
              action="{{ route('business.reports.index', $activeBusiness->slug) }}"
              class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Dari Tanggal
                </label>
                <input type="date"
                       name="from"
                       value="{{ $filters['from'] }}"
                       required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label class="mb-1.5 block text-sm font-medium text-slate-700">
                    Sampai Tanggal
                </label>
                <input type="date"
                       name="to"
                       value="{{ $filters['to'] }}"
                       required
                       min="{{ $filters['from'] }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700"
    >
                    <i data-lucide="filter" class="mr-1 inline h-4 w-4"></i>
                    Terapkan
                </button>

                <a href="{{ route('business.reports.index', $activeBusiness->slug) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Ringkasan Penjualan --}}
    <div>
        <div class="mb-3">
            <h2 class="text-lg font-semibold text-slate-800">Ringkasan Penjualan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Data transaksi selesai selama periode yang dipilih.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Jumlah Transaksi</p>
                    <div class="rounded-lg bg-blue-50 p-2 text-blue-600">
                        <i data-lucide="receipt" class="h-5 w-5"></i>
                    </div>
                </div>
                <p class="mt-3 text-2xl font-bold text-slate-800">
                    {{ number_format($sales['transactionCount'], 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Transaksi berhasil</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Subtotal Penjualan</p>
                    <div class="rounded-lg bg-slate-100 p-2 text-slate-600">
                        <i data-lucide="shopping-bag" class="h-5 w-5"></i>
                    </div>
                </div>
                <p class="mt-3 text-xl font-bold text-slate-800">
                    {{ $formatRupiah($sales['subtotal']) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Sebelum diskon</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Total Diskon</p>
                    <div class="rounded-lg bg-orange-50 p-2 text-orange-600">
                        <i data-lucide="tags" class="h-5 w-5"></i>
                    </div>
                </div>
                <p class="mt-3 text-xl font-bold text-orange-600">
                    {{ $formatRupiah($sales['discount']) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Potongan penjualan</p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">Total Penjualan</p>
                    <div class="rounded-lg bg-green-50 p-2 text-green-600">
                        <i data-lucide="trending-up" class="h-5 w-5"></i>
                    </div>
                </div>
                <p class="mt-3 text-xl font-bold text-green-600">
                    {{ $formatRupiah($sales['total']) }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Setelah diskon</p>
            </div>

        </div>
    </div>

    {{-- Ringkasan Keuangan --}}
    <div>
        <div class="mb-3">
            <h2 class="text-lg font-semibold text-slate-800">Ringkasan Keuangan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Pemasukan pembayaran dan pengeluaran tercatat.
            </p>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Pemasukan</p>
                <p class="mt-3 text-2xl font-bold text-green-600">
                    {{ $formatRupiah($finance['income']) }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Pengeluaran</p>
                <p class="mt-3 text-2xl font-bold text-red-600">
                    {{ $formatRupiah($finance['expenses']) }}
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-medium text-slate-500">Saldo Bersih</p>
                <p class="mt-3 text-2xl font-bold {{ $finance['netBalance'] >= 0 ? 'text-blue-600' : 'text-red-600' }}">
                    {{ $formatRupiah($finance['netBalance']) }}
                </p>
            </div>

        </div>
    </div>

    {{-- Produk Terlaris --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Produk Terlaris</h2>
            <p class="mt-1 text-sm text-slate-500">
                Maksimal 10 produk dengan jumlah penjualan terbanyak.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-137.5 text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="px-3 py-3 font-semibold">No.</th>
                        <th class="px-3 py-3 font-semibold">Nama Produk</th>
                        <th class="px-3 py-3 text-right font-semibold">Terjual</th>
                        <th class="px-3 py-3 text-right font-semibold">Total Penjualan</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($bestSellingProducts as $index => $product)
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 text-slate-500">
                                {{ $index + 1 }}
                            </td>
                            <td class="px-3 py-3 font-medium text-slate-800">
                                {{ $product->product_name }}
                            </td>
                            <td class="px-3 py-3 text-right text-slate-600">
                                {{ $formatQuantity($product->total_quantity) }}
                            </td>
                            <td class="px-3 py-3 text-right font-semibold text-slate-800">
                                {{ $formatRupiah($product->total_sales) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-8 text-center text-sm text-slate-500">
                                Belum ada penjualan produk pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Kondisi Inventaris --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Kondisi Stok Saat Ini</h2>
            <p class="mt-1 text-sm text-slate-500">
                Menampilkan stok terkini, tidak mengikuti filter tanggal.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-150 text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="px-3 py-3 font-semibold">Produk</th>
                        <th class="px-3 py-3 font-semibold">SKU</th>
                        <th class="px-3 py-3 text-right font-semibold">Stok</th>
                        <th class="px-3 py-3 text-right font-semibold">Batas Stok Rendah</th>
                        <th class="px-3 py-3 text-center font-semibold">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($inventories as $product)
                        @php
                            $isOut = $product['quantity'] <= 0;
                            $isLow = !$isOut
                                && $product['lowStockThreshold'] > 0
                                && $product['quantity'] <= $product['lowStockThreshold'];
                        @endphp

                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-3 font-medium text-slate-800">
                                {{ $product['name'] }}
                            </td>
                            <td class="px-3 py-3 text-slate-500">
                                {{ $product['sku'] ?: '-' }}
                            </td>
                            <td class="px-3 py-3 text-right font-semibold text-slate-800">
                                {{ $formatQuantity($product['quantity']) }}
                                {{ $product['unit'] }}
                            </td>
                            <td class="px-3 py-3 text-right text-slate-600">
                                {{ $formatQuantity($product['lowStockThreshold']) }}
                                {{ $product['unit'] }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                @if ($isOut)
                                    <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">
                                        Habis
                                    </span>
                                @elseif ($isLow)
                                    <span class="rounded-full bg-orange-50 px-2.5 py-1 text-xs font-medium text-orange-700">
                                        Stok Rendah
                                    </span>
                                @else
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                        Aman
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-3 py-8 text-center text-sm text-slate-500">
                                Belum ada produk yang menggunakan inventaris.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Pergerakan Stok --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Riwayat Pergerakan Stok</h2>
            <p class="mt-1 text-sm text-slate-500">
                Maksimal 50 aktivitas stok dalam periode laporan.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-162.5 text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="px-3 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 py-3 font-semibold">Produk</th>
                        <th class="px-3 py-3 font-semibold">Jenis</th>
                        <th class="px-3 py-3 text-right font-semibold">Perubahan</th>
                        <th class="px-3 py-3 text-right font-semibold">Sebelum</th>
                        <th class="px-3 py-3 text-right font-semibold">Sesudah</th>
                        <th class="px-3 py-3 font-semibold">Pengguna</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($stockMovements as $movement)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">
                                {{ $movement->created_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-3 py-3 font-medium text-slate-800">
                                {{ $movement->product?->name ?? 'Produk dihapus' }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ $movementLabels[$movement->type] ?? ucfirst($movement->type) }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold {{ $movement->quantity < 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ $movement->quantity > 0 ? '+' : '' }}{{ $formatQuantity($movement->quantity) }}
                            </td>
                            <td class="px-3 py-3 text-right text-slate-600">
                                {{ $formatQuantity($movement->quantity_before) }}
                            </td>
                            <td class="px-3 py-3 text-right text-slate-600">
                                {{ $formatQuantity($movement->quantity_after) }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ $movement->user?->name ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-sm text-slate-500">
                                Belum ada pergerakan stok pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Transaksi --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Riwayat Penjualan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Daftar transaksi selesai pada periode yang dipilih.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-162.5 text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="px-3 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 py-3 font-semibold">Nomor Transaksi</th>
                        <th class="px-3 py-3 font-semibold">Kasir</th>
                        <th class="px-3 py-3 text-center font-semibold">Jumlah Item</th>
                        <th class="px-3 py-3 text-right font-semibold">Total</th>
                        <th class="px-3 py-3 text-center font-semibold">Detail</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">
                                {{ $transaction->completed_at->format('d/m/Y H:i') }}
                            </td>
                            <td class="px-3 py-3 font-medium text-slate-800">
                                {{ $transaction->transaction_number }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ $transaction->user?->name ?? '-' }}
                            </td>
                            <td class="px-3 py-3 text-center text-slate-600">
                                {{ $transaction->items->count() }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold text-slate-800">
                                {{ $formatRupiah($transaction->total) }}
                            </td>
                            <td class="px-3 py-3 text-center">
                                <a href="{{ route('business.transactions.show', [$activeBusiness->slug, $transaction->id]) }}"
                                   class="font-medium text-blue-600 hover:text-blue-800">
                                    Lihat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-sm text-slate-500">
                                Belum ada transaksi pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $transactions->links() }}
        </div>
    </div>

</div>
@endsection
