@extends('layouts.app')

@section('title', 'Detail Audit Stok')

@section('content')
@php
    // Format angka untuk tampilan biasa dengan format Indonesia.
    // Contoh: 1000.000 menjadi 1.000, 12.500 menjadi 12,5.
    $formatQuantity = function ($value) {
        $formatted = number_format((float) $value, 3, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    };

    // Format khusus input type="number".
    // HTML number input harus menggunakan titik untuk desimal.
    // Contoh: 30.000 menjadi 30, 12.500 menjadi 12.5.
    $formatInputQuantity = function ($value) {
        if ($value === null || $value === '') {
            return '';
        }

        $formatted = number_format((float) $value, 3, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    };

    $statusConfig = [
        'in_progress' => ['Sedang Berlangsung', 'bg-blue-50 text-blue-700'],
        'pending_approval' => ['Menunggu Persetujuan', 'bg-amber-50 text-amber-700'],
        'completed' => ['Selesai', 'bg-green-50 text-green-700'],
        'cancelled' => ['Dibatalkan', 'bg-red-50 text-red-700'],
    ];

    [$statusLabel, $statusClass] = $statusConfig[$audit->status]
        ?? ['Tidak diketahui', 'bg-slate-100 text-slate-600'];

    $totalItems = $audit->items->count();

    $countedItems = $audit->items->filter(
        fn ($item) => $item->physical_quantity !== null
    )->count();

    $canAdjustCount = $currentRole->permissions->contains('slug', 'inventory.adjust');
    $canApproveAudit = $currentRole->permissions->contains('slug', 'audit.approve');

    $allCounted = $totalItems > 0 && $countedItems === $totalItems;
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Audit Stok
        </a>

        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-2xl font-bold text-slate-800">{{ $audit->title }}</h1>
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClass }}">
                        {{ $statusLabel }}
                    </span>
                </div>

                <p class="mt-2 text-sm text-slate-500">
                    {{ $audit->audit_number }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($audit->status === 'in_progress' && $canAdjustCount)
                    <form action="{{ route('business.stock-audits.submit', [$activeBusiness->slug, $audit->id]) }}"
                          method="POST"
                          data-confirm="Ajukan audit ini untuk persetujuan? Setelah diajukan, hasil hitung tidak dapat diubah melalui halaman ini.">
                        @csrf
                        <button type="submit"
                                @disabled(!$allCounted)
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <i data-lucide="send" class="h-4 w-4"></i>
                            Ajukan Audit
                        </button>
                    </form>

                    <form action="{{ route('business.stock-audits.cancel', [$activeBusiness->slug, $audit->id]) }}"
                          method="POST"
                          data-confirm="Yakin ingin membatalkan audit ini?">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50">
                            <i data-lucide="x-circle" class="h-4 w-4"></i>
                            Batalkan
                        </button>
                    </form>
                @endif

                @if ($audit->status === 'pending_approval' && $canApproveAudit)
                    <form action="{{ route('business.stock-audits.approve', [$activeBusiness->slug, $audit->id]) }}"
                          method="POST"
                          data-confirm="Setujui audit ini dan terapkan penyesuaian stok ke inventaris?">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-green-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-green-700">
                            <i data-lucide="check-circle" class="h-4 w-4"></i>
                            Setujui Audit
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Flash Message --}}
    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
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

    @if (session('error'))
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            {{ session('error') }}
        </div>
    @endif

    {{-- Ringkasan Audit --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Total Produk</p>
            <p class="mt-2 text-2xl font-bold text-slate-800">{{ $totalItems }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Sudah Dihitung</p>
            <p class="mt-2 text-2xl font-bold text-green-600">{{ $countedItems }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Belum Dihitung</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">
                {{ $totalItems - $countedItems }}
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Progres Audit</p>
            <p class="mt-2 text-2xl font-bold text-blue-600">
                {{ $totalItems > 0 ? number_format(($countedItems / $totalItems) * 100, 0) : 0 }}%
            </p>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-blue-600"
                     style="width: {{ $totalItems > 0 ? ($countedItems / $totalItems) * 100 : 0 }}%">
                </div>
            </div>
        </div>
    </div>

    {{-- Informasi Audit --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-slate-800">Informasi Audit</h2>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <p class="text-xs text-slate-400">Dibuat oleh</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $audit->creator?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Tanggal dibuat</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $audit->created_at?->format('d M Y, H:i') ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Diajukan oleh</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $audit->submitter?->name ?? '-' }}
                </p>
            </div>

            <div>
                <p class="text-xs text-slate-400">Disetujui oleh</p>
                <p class="mt-1 text-sm font-medium text-slate-700">
                    {{ $audit->approver?->name ?? '-' }}
                </p>
            </div>

            @if ($audit->notes)
                <div class="sm:col-span-2">
                    <p class="text-xs text-slate-400">Catatan audit</p>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-700">
                        {{ $audit->notes }}
                    </p>
                </div>
            @endif
        </div>
    </div>

    {{-- Daftar Penghitungan Produk --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Daftar Penghitungan Produk</h2>
            <p class="mt-1 text-sm text-slate-500">
                Bandingkan stok sistem dengan hasil penghitungan fisik.
            </p>
        </div>

        @if ($audit->items->isEmpty())
            <div class="px-5 py-14 text-center">
                <i data-lucide="package-x" class="mx-auto h-10 w-10 text-slate-300"></i>
                <p class="mt-3 font-semibold text-slate-700">
                    Tidak ada produk untuk diaudit.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($audit->items as $item)
                    @php
                        $hasCount = $item->physical_quantity !== null;
                        $difference = $hasCount ? (float) $item->difference : null;
                        $unit = $item->unit ?: 'pcs';

                        $inputQuantity = old(
                            'physical_quantity',
                            $item->physical_quantity
                        );
                    @endphp

                    <div class="p-5 sm:px-6">
                        <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1fr)_400px] lg:items-start">

                            {{-- Informasi Produk --}}
                            <div class="min-w-0 w-full">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold text-slate-800">
                                        {{ $item->product_name }}
                                    </h3>

                                    @if ($hasCount)
                                        <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                            Sudah dihitung
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                                            Belum dihitung
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-1 text-xs text-slate-400">
                                    SKU: {{ $item->sku ?: '-' }}
                                </p>

                                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                    <div class="rounded-xl bg-slate-50 p-3">
                                        <p class="text-xs text-slate-500">Stok Sistem</p>
                                        <p class="mt-1 font-semibold text-slate-800">
                                            {{ $formatQuantity($item->system_quantity) }}
                                            {{ $unit }}
                                        </p>
                                    </div>

                                    <div class="rounded-xl bg-slate-50 p-3">
                                        <p class="text-xs text-slate-500">Stok Fisik</p>
                                        <p class="mt-1 font-semibold text-slate-800">
                                            @if ($hasCount)
                                                {{ $formatQuantity($item->physical_quantity) }}
                                                {{ $unit }}
                                            @else
                                                -
                                            @endif
                                        </p>
                                    </div>

                                    <div class="col-span-2 rounded-xl bg-slate-50 p-3 sm:col-span-1">
                                        <p class="text-xs text-slate-500">Selisih</p>

                                        @if ($hasCount)
                                            <p class="mt-1 font-semibold {{ $difference < 0 ? 'text-red-600' : ($difference > 0 ? 'text-green-600' : 'text-slate-700') }}">
                                                {{ $difference > 0 ? '+' : '' }}{{ $formatQuantity($difference) }}
                                                {{ $unit }}
                                            </p>
                                        @else
                                            <p class="mt-1 font-semibold text-slate-400">-</p>
                                        @endif
                                    </div>
                                </div>

                                @if ($item->notes)
                                    <p class="mt-3 text-xs text-slate-500">
                                        Catatan: {{ $item->notes }}
                                    </p>
                                @endif
                            </div>

                            {{-- Form Penghitungan Fisik --}}
                            @if ($audit->status === 'in_progress' && $canAdjustCount)
                                <form action="{{ route('business.stock-audits.items.update', [$activeBusiness->slug, $audit->id, $item->id]) }}"
                                      method="POST"
                                      class="w-full min-w-0 space-y-4 rounded-xl border border-slate-200 bg-white p-4">
                                    @csrf
                                    @method('PUT')

                                    <div>
                                        <label for="physical-{{ $item->id }}"
                                               class="mb-2 block text-sm font-medium text-slate-700">
                                            Jumlah Stok Fisik ({{ $unit }})
                                        </label>

                                        <input type="number"
                                               id="physical-{{ $item->id }}"
                                               name="physical_quantity"
                                               min="0"
                                               max="999999999999.999"
                                               step="{{ $item->allow_fraction ? '0.001' : '1' }}"
                                               required
                                               value="{{ $formatInputQuantity($inputQuantity) }}"
                                               placeholder="Masukkan jumlah aktual"
                                               class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    </div>

                                    <div>
                                        <label for="notes-{{ $item->id }}"
                                               class="mb-2 block text-sm font-medium text-slate-700">
                                            Catatan <span class="text-slate-400">(Opsional)</span>
                                        </label>

                                        <input type="text"
                                               id="notes-{{ $item->id }}"
                                               name="notes"
                                               maxlength="1000"
                                               value="{{ old('notes', $item->notes) }}"
                                               placeholder="Keterangan hasil hitung..."
                                               class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                    </div>

                                    <button type="submit"
                                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                                        <i data-lucide="save" class="h-4 w-4"></i>
                                        Simpan Hitungan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
