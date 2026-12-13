@extends('layouts.app')

@section('title', 'Audit Stok')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Audit Stok</h1>
            <p class="mt-1 text-sm text-slate-500">
                Periksa kesesuaian stok sistem dengan jumlah fisik produk.
            </p>
        </div>

        <a href="{{ route('business.stock-audits.create', $activeBusiness->slug) }}"
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            <i data-lucide="plus" class="h-4 w-4"></i>
            Buat Audit
        </a>
    </div>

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

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form action="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
              method="GET"
              class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">

            <div>
                <label for="search" class="mb-2 block text-sm font-medium text-slate-700">
                    Cari Audit
                </label>
                <input type="text"
                       id="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Nomor atau judul audit..."
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                    Status
                </label>
                <select id="status"
                        name="status"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">Semua Status</option>
                    <option value="in_progress" @selected(request('status') === 'in_progress')>Sedang Berlangsung</option>
                    <option value="pending_approval" @selected(request('status') === 'pending_approval')>Menunggu Persetujuan</option>
                    <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                </select>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Cari
                </button>

                <a href="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Riwayat Audit Stok</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $audits->total() }} audit ditemukan.
            </p>
        </div>

        @if ($audits->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="clipboard-list" class="h-7 w-7 text-slate-400"></i>
                </div>
                <p class="mt-4 font-semibold text-slate-700">Belum ada audit stok.</p>
                <p class="mt-1 text-sm text-slate-500">
                    Buat audit untuk mulai mencocokkan stok sistem dengan stok fisik.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($audits as $audit)
                    @php
                        $statusConfig = [
                            'in_progress' => ['Sedang Berlangsung', 'bg-blue-50 text-blue-700'],
                            'pending_approval' => ['Menunggu Persetujuan', 'bg-amber-50 text-amber-700'],
                            'completed' => ['Selesai', 'bg-green-50 text-green-700'],
                            'cancelled' => ['Dibatalkan', 'bg-red-50 text-red-700'],
                        ];

                        [$statusLabel, $statusClass] = $statusConfig[$audit->status]
                            ?? ['Tidak diketahui', 'bg-slate-100 text-slate-600'];
                    @endphp

                    <a href="{{ route('business.stock-audits.show', [$activeBusiness->slug, $audit->id]) }}"
                       class="flex flex-col gap-3 p-5 transition hover:bg-slate-50 sm:flex-row sm:items-center sm:justify-between sm:px-6">

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-semibold text-slate-800">
                                    {{ $audit->title }}
                                </h3>

                                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </div>

                            <p class="mt-2 text-sm text-slate-500">
                                {{ $audit->audit_number }}
                            </p>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-400">
                                <span>
                                    Dibuat oleh: {{ $audit->creator?->name ?? '-' }}
                                </span>
                                <span>
                                    {{ $audit->created_at?->format('d M Y, H:i') }}
                                </span>
                                <span>
                                    {{ $audit->items_count }} produk
                                </span>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                            <span class="text-sm font-medium text-blue-600">Lihat Detail</span>
                            <i data-lucide="chevron-right" class="h-5 w-5 text-slate-400"></i>
                        </div>
                    </a>
                @endforeach
            </div>

            @if ($audits->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $audits->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
