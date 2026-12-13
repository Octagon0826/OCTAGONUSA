@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Transaksi</h1>
        <p class="mt-1 text-sm text-slate-500">
            Lihat dan kelola riwayat transaksi bisnis.
        </p>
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
        <form action="{{ route('business.transactions.index', $activeBusiness->slug) }}"
              method="GET"
              class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">

            <div class="sm:col-span-2">
                <label for="search" class="mb-2 block text-sm font-medium text-slate-700">
                    Cari Transaksi
                </label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Nomor transaksi atau nama kasir..."
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
                    <option value="">Semua Status</option>
                    <option value="completed" @selected(request('status') === 'completed')>
                        Selesai
                    </option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>
                        Dibatalkan
                    </option>
                </select>
            </div>

            <div>
                <label for="from" class="mb-2 block text-sm font-medium text-slate-700">
                    Dari Tanggal
                </label>
                <input
                    type="date"
                    id="from"
                    name="from"
                    value="{{ request('from') }}"
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
            </div>

            <div>
                <label for="to" class="mb-2 block text-sm font-medium text-slate-700">
                    Sampai Tanggal
                </label>
                <input
                    type="date"
                    id="to"
                    name="to"
                    value="{{ request('to') }}"
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >
            </div>

            <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-3">
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                >
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Terapkan Filter
                </button>

                <a
                    href="{{ route('business.transactions.index', $activeBusiness->slug) }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Daftar Transaksi --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Riwayat Transaksi</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $transactions->total() }} transaksi ditemukan.
            </p>
        </div>

        @if ($transactions->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="receipt-text" class="h-7 w-7 text-slate-400"></i>
                </div>

                <p class="mt-4 font-semibold text-slate-700">
                    Belum ada transaksi.
                </p>

                <p class="mt-1 text-sm text-slate-500">
                    Transaksi yang berhasil dilakukan akan muncul di sini.
                </p>

                @if ($currentRole->permissions->contains('slug', 'transactions.create'))
                    <a
                        href="{{ route('business.transactions.pos', $activeBusiness->slug) }}"
                        class="mt-5 inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                    >
                        <i data-lucide="shopping-cart" class="h-4 w-4"></i>
                        Buka Kasir
                    </a>
                @endif
            </div>
        @else
            <div class="divide-y divide-slate-100">

                @foreach ($transactions as $transaction)
                    <div class="flex flex-col gap-4 p-5 transition hover:bg-slate-50 sm:px-6 lg:flex-row lg:items-center lg:justify-between">

                        {{-- Informasi Transaksi --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-slate-800">
                                    {{ $transaction->transaction_number }}
                                </h3>

                                @if ($transaction->status === 'completed')
                                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                        Selesai
                                    </span>
                                @elseif ($transaction->status === 'cancelled')
                                    <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-medium text-red-700">
                                        Dibatalkan
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="calendar" class="h-4 w-4"></i>
                                    {{ $transaction->created_at->format('d M Y, H:i') }}
                                </span>

                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="user" class="h-4 w-4"></i>
                                    {{ $transaction->user?->name ?? 'Pengguna tidak tersedia' }}
                                </span>

                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="monitor" class="h-4 w-4"></i>
                                    {{ strtoupper($transaction->source) }}
                                </span>
                            </div>
                        </div>

                        {{-- Total dan Detail --}}
                        <div class="flex flex-wrap items-center justify-between gap-4 sm:justify-end">
                            <div class="sm:text-right">
                                <p class="text-xs text-slate-500">Total Transaksi</p>
                                <p class="mt-1 text-lg font-bold text-slate-800">
                                    Rp{{ number_format((float) $transaction->total, 0, ',', '.') }}
                                </p>
                            </div>

                            <a
                                href="{{ route('business.transactions.show', [
                                    $activeBusiness->slug,
                                    $transaction->id
                                ]) }}"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700"
                            >
                                Detail
                                <i data-lucide="arrow-right" class="h-4 w-4"></i>
                            </a>
                        </div>

                    </div>
                @endforeach

            </div>

            {{-- Pagination --}}
            @if ($transactions->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $transactions->withQueryString()->links() }}
                </div>
            @endif
        @endif

    </div>

</div>
@endsection
