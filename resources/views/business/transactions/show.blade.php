@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('business.transactions.index', $activeBusiness->slug) }}"
                    class="text-sm font-medium text-slate-500 transition hover:text-blue-600"
                >
                    Transaksi
                </a>
                <i data-lucide="chevron-right" class="h-4 w-4 text-slate-400"></i>
                <span class="text-sm font-medium text-slate-700">Detail</span>
            </div>

            <h1 class="mt-2 text-2xl font-bold text-slate-800">
                Detail Transaksi
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Informasi lengkap transaksi {{ $transaction->transaction_number }}.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('business.transactions.index', $activeBusiness->slug) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
            >
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Kembali
            </a>

            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                <i data-lucide="printer" class="h-4 w-4"></i>
                Cetak
            </button>
        </div>
    </div>

    {{-- Informasi Utama --}}
    <div class="grid gap-4 md:grid-cols-2">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Nomor Transaksi</p>
            <h2 class="mt-2 break-all text-lg font-bold text-slate-800">
                {{ $transaction->transaction_number }}
            </h2>

            <div class="mt-4">
                @if ($transaction->status === 'completed')
                    <span class="inline-flex rounded-full bg-green-50 px-3 py-1.5 text-xs font-semibold text-green-700">
                        Selesai
                    </span>
                @elseif ($transaction->status === 'cancelled')
                    <span class="inline-flex rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700">
                        Dibatalkan
                    </span>
                @else
                    <span class="inline-flex rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-600">
                        {{ ucfirst($transaction->status) }}
                    </span>
                @endif
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Pembayaran</p>
            <h2 class="mt-2 text-2xl font-bold text-blue-600">
                Rp{{ number_format((float) $transaction->total, 0, ',', '.') }}
            </h2>
            <p class="mt-2 text-xs text-slate-500">
                {{ $transaction->created_at->format('d F Y, H:i') }}
            </p>
        </div>

    </div>

    {{-- Informasi Transaksi --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-slate-800">Informasi Transaksi</h2>

        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <p class="text-xs text-slate-500">Tanggal Transaksi</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $transaction->created_at->format('d M Y, H:i') }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Kasir</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $transaction->user?->name ?? 'Pengguna tidak tersedia' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Sumber Transaksi</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ strtoupper($transaction->source) }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-500">Pelanggan</p>
                <p class="mt-1 text-sm font-medium text-slate-800">
                    {{ $transaction->customer?->name ?? 'Pembeli umum' }}
                </p>
            </div>

            @if ($transaction->completed_at)
                <div>
                    <p class="text-xs text-slate-500">Waktu Selesai</p>
                    <p class="mt-1 text-sm font-medium text-slate-800">
                        {{ $transaction->completed_at->format('d M Y, H:i') }}
                    </p>
                </div>
            @endif

            @if ($transaction->cancelled_at)
                <div>
                    <p class="text-xs text-slate-500">Waktu Pembatalan</p>
                    <p class="mt-1 text-sm font-medium text-red-600">
                        {{ $transaction->cancelled_at->format('d M Y, H:i') }}
                    </p>
                </div>
            @endif

        </div>
    </div>

    {{-- Daftar Produk --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-200 px-5 py-5">
            <h2 class="font-semibold text-slate-800">Produk yang Dibeli</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $transaction->items->count() }} jenis produk.
            </p>
        </div>

        @if ($transaction->items->isEmpty())
            <div class="px-5 py-10 text-center text-sm text-slate-500">
                Tidak ada item transaksi.
            </div>
        @else
            <div class="divide-y divide-slate-100">

                @foreach ($transaction->items as $item)
                    <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">

                        <div class="min-w-0">
                            <h3 class="font-semibold text-slate-800">
                                {{ $item->product_name }}
                            </h3>

                            @if ($item->sku)
                                <p class="mt-1 text-xs text-slate-500">
                                    SKU: {{ $item->sku }}
                                </p>
                            @endif

                            <p class="mt-1 text-sm text-slate-500">
                                {{ number_format((float) $item->quantity, 3, ',', '.') }}
                                ×
                                Rp{{ number_format((float) $item->price, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="sm:text-right">
                            <p class="text-xs text-slate-500">Subtotal Item</p>
                            <p class="mt-1 font-semibold text-slate-800">
                                Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}
                            </p>
                        </div>

                    </div>
                @endforeach

            </div>
        @endif
    </div>

    {{-- Ringkasan Pembayaran --}}
    <div class="grid gap-6 lg:grid-cols-2">

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Catatan Transaksi</h2>

            @if ($transaction->notes)
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-600">{{ $transaction->notes }}</p>
            @else
                <p class="mt-3 text-sm text-slate-400">
                    Tidak ada catatan untuk transaksi ini.
                </p>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-slate-800">Ringkasan Pembayaran</h2>

            <div class="mt-5 space-y-3 text-sm">

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Subtotal</span>
                    <span class="font-medium text-slate-800">
                        Rp{{ number_format((float) $transaction->subtotal, 0, ',', '.') }}
                    </span>
                </div>

                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Diskon</span>
                    <span class="font-medium text-red-600">
                        - Rp{{ number_format((float) $transaction->discount, 0, ',', '.') }}
                    </span>
                </div>

                <div class="border-t border-dashed border-slate-200 pt-4">
                    <div class="flex justify-between gap-4">
                        <span class="font-semibold text-slate-800">Total</span>
                        <span class="text-lg font-bold text-blue-600">
                            Rp{{ number_format((float) $transaction->total, 0, ',', '.') }}
                        </span>
                    </div>
                </div>

            </div>

            {{-- Detail Pembayaran --}}
            <div class="mt-6 border-t border-slate-200 pt-5">
                <h3 class="mb-4 text-sm font-semibold text-slate-800">
                    Metode Pembayaran
                </h3>

                @forelse ($transaction->payments as $payment)
                    <div class="mb-4 rounded-xl bg-slate-50 p-4 last:mb-0">

                        <div class="flex justify-between gap-4">
                            <span class="text-sm text-slate-500">Metode</span>
                            <span class="text-sm font-semibold text-slate-800">
                                {{ strtoupper($payment->method) }}
                            </span>
                        </div>

                        <div class="mt-3 flex justify-between gap-4">
                            <span class="text-sm text-slate-500">Jumlah Dibayar</span>
                            <span class="text-sm font-medium text-slate-800">
                                Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($payment->cash_received !== null)
                            <div class="mt-3 flex justify-between gap-4">
                                <span class="text-sm text-slate-500">Uang Diterima</span>
                                <span class="text-sm font-medium text-slate-800">
                                    Rp{{ number_format((float) $payment->cash_received, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        @if ($payment->change_amount !== null)
                            <div class="mt-3 flex justify-between gap-4">
                                <span class="text-sm text-slate-500">Kembalian</span>
                                <span class="text-sm font-semibold text-green-600">
                                    Rp{{ number_format((float) $payment->change_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        <div class="mt-3 flex justify-between gap-4">
                            <span class="text-sm text-slate-500">Status Pembayaran</span>
                            <span class="text-sm font-medium text-slate-800">
                                {{ ucfirst($payment->status) }}
                            </span>
                        </div>

                        @if ($payment->paid_at)
                            <p class="mt-3 text-xs text-slate-400">
                                Dibayar: {{ $payment->paid_at->format('d M Y, H:i') }}
                            </p>
                        @endif

                    </div>
                @empty
                    <p class="text-sm text-slate-400">
                        Belum ada informasi pembayaran.
                    </p>
                @endforelse
            </div>
        </div>

    </div>

</div>

<style>
    @media print {
        aside,
        nav,
        header,
        button,
        a {
            display: none !important;
        }

        body {
            background: white !important;
        }

        main {
            margin: 0 !important;
            padding: 0 !important;
        }

        .shadow-sm {
            box-shadow: none !important;
        }
    }
</style>
@endsection
