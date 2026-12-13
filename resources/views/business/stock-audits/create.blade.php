@extends('layouts.app')

@section('title', 'Buat Audit Stok')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <div>
        <a href="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Audit Stok
        </a>

        <h1 class="mt-4 text-2xl font-bold text-slate-800">Buat Audit Stok</h1>
        <p class="mt-1 text-sm text-slate-500">
            Mulai pemeriksaan stok fisik produk bisnis.
        </p>
    </div>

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

    <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600">
                <i data-lucide="info" class="h-5 w-5"></i>
            </div>

            <div>
                <h2 class="font-semibold text-blue-900">Sebelum memulai audit</h2>
                <p class="mt-1 text-sm leading-relaxed text-blue-800">
                    Sistem akan menyimpan snapshot jumlah stok saat audit dibuat.
                    Setelah itu, hitung stok fisik dan masukkan hasilnya pada halaman detail audit.
                </p>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-slate-800">Informasi Audit</h2>
                <p class="mt-1 text-sm text-slate-500">Lengkapi informasi pemeriksaan stok.</p>
            </div>

            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                <i data-lucide="clipboard-list" class="h-5 w-5"></i>
            </div>
        </div>

        <div class="mb-6 rounded-xl border border-slate-200 p-4">
            <p class="text-sm text-slate-500">Produk yang akan diaudit</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">
                {{ number_format($trackedProductCount) }}
            </p>
            <p class="mt-1 text-xs text-slate-400">
                Hanya produk dengan pelacakan inventaris aktif.
            </p>
        </div>

        @if ($trackedProductCount < 1)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                Belum ada produk yang menggunakan pelacakan inventaris.
                Aktifkan pelacakan inventaris pada produk sebelum membuat audit.
            </div>
        @endif

        <form action="{{ route('business.stock-audits.store', $activeBusiness->slug) }}"
              method="POST"
              class="space-y-5">
            @csrf

            <div>
                <label for="title" class="mb-2 block text-sm font-medium text-slate-700">
                    Judul Audit <span class="text-red-500">*</span>
                </label>
                <input type="text"
                       id="title"
                       name="title"
                       value="{{ old('title') }}"
                       maxlength="255"
                       required
                       placeholder="Contoh: Audit Stok Desember 2026"
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="notes" class="mb-2 block text-sm font-medium text-slate-700">
                    Catatan <span class="text-slate-400">(Opsional)</span>
                </label>
                <textarea id="notes"
                          name="notes"
                          rows="4"
                          maxlength="2000"
                          placeholder="Tuliskan keterangan atau tujuan audit..."
                          class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('notes') }}</textarea>
                @error('notes')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
                   class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </a>

                <button type="submit"
                        @disabled($trackedProductCount < 1)
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">
                    <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                    Buat Audit
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
