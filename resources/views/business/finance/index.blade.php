@extends('layouts.app')

@section('title', 'Keuangan')

@section('content')
@php
    $canManageFinance = $currentRole?->permissions?->contains('slug', 'finance.manage') ?? false;

    $formatRupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Keuangan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Pantau pemasukan, pengeluaran, dan saldo usaha.
            </p>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Pemasukan</p>
                <div class="rounded-lg bg-green-50 p-2 text-green-600">
                    <i data-lucide="trending-up" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-green-600">
                {{ $formatRupiah($incomeTotal) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Dari transaksi yang berhasil dibayar</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Total Pengeluaran</p>
                <div class="rounded-lg bg-red-50 p-2 text-red-600">
                    <i data-lucide="trending-down" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold text-red-600">
                {{ $formatRupiah($expenseTotal) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Pengeluaran yang tercatat</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">Saldo Bersih</p>
                <div class="rounded-lg bg-blue-50 p-2 text-blue-600">
                    <i data-lucide="wallet" class="h-5 w-5"></i>
                </div>
            </div>
            <p class="mt-3 text-2xl font-bold {{ $netBalance >= 0 ? 'text-blue-600' : 'text-red-600' }}">
                {{ $formatRupiah($netBalance) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">Pemasukan dikurangi pengeluaran</p>
        </div>
    </div>

    {{-- Form Pengeluaran --}}
    @if ($canManageFinance)
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-5">
                <h2 class="text-lg font-semibold text-slate-800">Tambah Pengeluaran</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Catat biaya operasional atau pengeluaran usaha lainnya.
                </p>
            </div>

            <form action="{{ route('business.expenses.store', $activeBusiness->slug) }}"
                  method="POST"
                  class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nama Pengeluaran</label>
                        <input type="text" name="title" value="{{ old('title') }}"
                               required maxlength="255"
                               placeholder="Contoh: Pembelian bahan baku"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @error('title')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Nominal (Rupiah)</label>
                        <input type="number" name="amount" value="{{ old('amount') }}"
                               required min="0.01" step="0.01"
                               placeholder="Contoh: 50000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @error('amount')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Tanggal Pengeluaran</label>
                        <input type="date" name="expense_date"
                               value="{{ old('expense_date', now()->format('Y-m-d')) }}"
                               required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        @error('expense_date')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Kategori</label>
                        <select name="expense_category_id"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            <option value="">Tanpa kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('expense_category_id') == $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('expense_category_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">Catatan (Opsional)</label>
                        <textarea name="notes" rows="2" maxlength="2000"
                                  placeholder="Tambahkan keterangan jika diperlukan..."
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-blue-700">
                        <i data-lucide="plus" class="h-4 w-4"></i>
                        Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Kategori Pengeluaran --}}
    @if ($canManageFinance)
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-800">Kategori Pengeluaran</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Kelompokkan pengeluaran agar lebih mudah dianalisis.
                </p>
            </div>

            <form action="{{ route('business.expense-categories.store', $activeBusiness->slug) }}"
                  method="POST"
                  class="mb-5 flex flex-col gap-3 sm:flex-row">
                @csrf
                <input type="text" name="name" required maxlength="255"
                       placeholder="Contoh: Operasional, Bahan Baku, Gaji"
                       class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">

                <button type="submit"
                        class="rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">
                    Tambah Kategori
                </button>
            </form>

            @error('name')
                <p class="mb-3 text-xs text-red-600">{{ $message }}</p>
            @enderror

            @if ($categories->isEmpty())
                <p class="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500">
                    Belum ada kategori pengeluaran.
                </p>
            @else
                <div class="space-y-2">
                    @foreach ($categories as $category)
                        <div class="flex flex-col gap-3 rounded-lg border border-slate-200 p-3 sm:flex-row sm:items-center sm:justify-between">
                            <form action="{{ route('business.expense-categories.update', [$activeBusiness->slug, $category->id]) }}"
                                  method="POST"
                                  class="flex min-w-0 flex-1 gap-2">
                                @csrf
                                @method('PUT')

                                <input type="text" name="name" value="{{ $category->name }}"
                                       required maxlength="255"
                                       class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">

                                <button type="submit"
                                        class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                                    Simpan
                                </button>
                            </form>

                            <form action="{{ route('business.expense-categories.destroy', [$activeBusiness->slug, $category->id]) }}"
                                  method="POST"
                                  data-confirm="Kategori ini akan dihapus. Riwayat pengeluaran yang sudah ada tetap disimpan."
                                  data-confirm-title="Hapus Kategori"
                                  data-confirm-button="Ya, Hapus"
                                  data-confirm-type="danger">
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Filter Riwayat --}}
    <div class="rounded-xl border border-slate-200 bg-white p-5">
        <div class="mb-4">
            <h2 class="text-lg font-semibold text-slate-800">Riwayat Keuangan</h2>
            <p class="mt-1 text-sm text-slate-500">
                Riwayat pemasukan transaksi dan pengeluaran usaha.
            </p>
        </div>

        <form method="GET"
              action="{{ route('business.finance.index', $activeBusiness->slug) }}"
              class="mb-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">

            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                   placeholder="Cari keterangan..."
                   class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">

            <select name="type" class="rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                <option value="">Semua jenis</option>
                <option value="income" @selected(($filters['type'] ?? '') === 'income')>Pemasukan</option>
                <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Pengeluaran</option>
            </select>

            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                   class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">

            <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                   class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">

            <div class="flex gap-2">
                <button type="submit"
                        class="flex-1 rounded-lg bg-blue-600 px-3 py-2.5 text-sm font-medium text-white hover:bg-blue-700">
                    Filter
                </button>

                <a href="{{ route('business.finance.index', $activeBusiness->slug) }}"
                   class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>

        {{-- Tabel Riwayat --}}
        <div class="overflow-x-auto">
            <table class="w-full min-w-162.5 text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-500">
                        <th class="px-3 py-3 font-semibold">Tanggal</th>
                        <th class="px-3 py-3 font-semibold">Keterangan</th>
                        <th class="px-3 py-3 font-semibold">Jenis</th>
                        <th class="px-3 py-3 font-semibold">Detail</th>
                        <th class="px-3 py-3 text-right font-semibold">Nominal</th>
                        @if ($canManageFinance)
                            <th class="px-3 py-3 text-right font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($entries as $entry)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-3 py-3 text-slate-600">
                                {{ \Carbon\Carbon::parse($entry->occurred_at)->format('d/m/Y') }}
                            </td>

                            <td class="px-3 py-3 font-medium text-slate-800">
                                {{ $entry->description }}
                            </td>

                            <td class="px-3 py-3">
                                @if ($entry->type === 'income')
                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">Pemasukan</span>
                                @else
                                    <span class="rounded-full bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700">Pengeluaran</span>
                                @endif
                            </td>

                            <td class="px-3 py-3 text-slate-500">
                                {{ $entry->detail ?: '-' }}
                            </td>

                            <td class="whitespace-nowrap px-3 py-3 text-right font-semibold {{ $entry->type === 'income' ? 'text-green-600' : 'text-red-600' }}">
                                {{ $entry->type === 'income' ? '+' : '-' }}{{ $formatRupiah($entry->amount) }}
                            </td>

                            @if ($canManageFinance)
                                <td class="px-3 py-3 text-right">
                                    @if ($entry->type === 'expense')
                                        <details class="relative inline-block text-left">
                                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">
                                                Kelola
                                            </summary>

                                            <div class="absolute right-0 z-20 mt-2 w-80 rounded-xl border border-slate-200 bg-white p-4 text-left shadow-xl">
                                                <form action="{{ route('business.expenses.update', [$activeBusiness->slug, $entry->entry_id]) }}"
                                                      method="POST"
                                                      class="space-y-3">
                                                    @csrf
                                                    @method('PUT')

                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nama</label>
                                                        <input type="text" name="title" value="{{ $entry->description }}"
                                                               required maxlength="255"
                                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nominal</label>
                                                        <input type="number" name="amount" value="{{ $entry->amount }}"
                                                               min="0.01" step="0.01" required
                                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                                                        <input type="date" name="expense_date"
                                                               value="{{ \Carbon\Carbon::parse($entry->occurred_at)->format('Y-m-d') }}"
                                                               required
                                                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                                    </div>

                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                                                        <select name="expense_category_id"
                                                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                                            <option value="">Tanpa kategori</option>
                                                            @foreach ($categories as $category)
                                                                <option value="{{ $category->id }}" @selected($entry->detail === $category->name)>
                                                                    {{ $category->name }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                    <button type="submit"
                                                            class="w-full rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                                                        Simpan Perubahan
                                                    </button>
                                                </form>

                                                <form action="{{ route('business.expenses.destroy', [$activeBusiness->slug, $entry->entry_id]) }}"
                                                      method="POST"
                                                      class="mt-2"
                                                      data-confirm="Catatan pengeluaran ini akan dihapus."
                                                      data-confirm-title="Hapus Pengeluaran"
                                                      data-confirm-button="Ya, Hapus"
                                                      data-confirm-type="danger">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                            class="w-full rounded-lg border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                                        Hapus Pengeluaran
                                                    </button>
                                                </form>
                                            </div>
                                        </details>
                                    @else
                                        <span class="text-xs text-slate-400">Transaksi POS</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageFinance ? 6 : 5 }}"
                                class="px-3 py-10 text-center text-sm text-slate-500">
                                Belum ada riwayat keuangan untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-5">
            {{ $entries->links() }}
        </div>
    </div>
</div>
@endsection
