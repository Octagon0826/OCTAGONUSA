@extends('layouts.app')

@section('title', 'Kategori Produk')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div>
        <a href="{{ route('business.products.index', $activeBusiness->slug) }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Produk
        </a>

        <h1 class="mt-4 text-2xl font-bold text-slate-800">Kategori Produk</h1>
        <p class="mt-1 text-sm text-slate-500">
            Kelompokkan produk agar lebih mudah dikelola.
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

    {{-- Error Validasi --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4">
            <p class="text-sm font-semibold text-red-800">Terdapat kesalahan:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Tambah Kategori --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="font-semibold text-slate-800">Tambah Kategori</h2>
        <p class="mt-1 text-sm text-slate-500">
            Buat kategori baru untuk mengelompokkan produk.
        </p>

        <form action="{{ route('business.categories.store', $activeBusiness->slug) }}"
              method="POST"
              class="mt-5 space-y-4">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        Nama Kategori <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name') }}"
                           maxlength="255" required
                           placeholder="Contoh: Minuman"
                           class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                </div>

                <div>
                    <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                        Status <span class="text-red-500">*</span>
                    </label>
                    <select id="status" name="status" required
                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                        <option value="active" @selected(old('status', 'active') === 'active')>Aktif</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Nonaktif</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Deskripsi
                    </label>
                    <textarea id="description" name="description" rows="3"
                              maxlength="1000"
                              placeholder="Deskripsi kategori (opsional)..."
                              class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('description') }}</textarea>
                </div>
            </div>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                <i data-lucide="plus" class="h-4 w-4"></i>
                Tambah Kategori
            </button>
        </form>
    </div>

    {{-- Daftar Kategori --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">Daftar Kategori</h2>
            <p class="mt-1 text-sm text-slate-500">
                {{ $categories->total() }} kategori tersedia.
            </p>
        </div>

        @if ($categories->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="tags" class="h-7 w-7 text-slate-400"></i>
                </div>
                <p class="mt-4 font-semibold text-slate-700">Belum ada kategori.</p>
                <p class="mt-1 text-sm text-slate-500">
                    Tambahkan kategori pertama untuk bisnis ini.
                </p>
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($categories as $category)
                    <div class="p-5 sm:px-6">
                        <form action="{{ route('business.categories.update', [$activeBusiness->slug, $category->id]) }}"
                              method="POST"
                              class="space-y-4">
                            @csrf
                            @method('PUT')

                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-semibold text-slate-800">
                                            {{ $category->name }}
                                        </h3>

                                        @if ($category->status === 'active')
                                            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                                Aktif
                                            </span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                                Nonaktif
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-1 text-sm text-slate-500">
                                        {{ $category->products_count }} produk menggunakan kategori ini.
                                    </p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="name-{{ $category->id }}"
                                           class="mb-2 block text-xs font-medium text-slate-600">
                                        Nama Kategori
                                    </label>
                                    <input type="text"
                                           id="name-{{ $category->id }}"
                                           name="name"
                                           value="{{ $category->name }}"
                                           maxlength="255"
                                           required
                                           class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                </div>

                                <div>
                                    <label for="status-{{ $category->id }}"
                                           class="mb-2 block text-xs font-medium text-slate-600">
                                        Status
                                    </label>
                                    <select id="status-{{ $category->id }}"
                                            name="status"
                                            required
                                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                                        <option value="active" @selected($category->status === 'active')>Aktif</option>
                                        <option value="inactive" @selected($category->status === 'inactive')>Nonaktif</option>
                                    </select>
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="description-{{ $category->id }}"
                                           class="mb-2 block text-xs font-medium text-slate-600">
                                        Deskripsi
                                    </label>
                                    <textarea id="description-{{ $category->id }}"
                                              name="description"
                                              rows="2"
                                              maxlength="1000"
                                              class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ $category->description }}</textarea>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                                <button type="submit"
                                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                                    <i data-lucide="save" class="h-4 w-4"></i>
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>

                        <form action="{{ route('business.categories.destroy', [$activeBusiness->slug, $category->id]) }}"
                              method="POST"
                              class="mt-2"
                              data-confirm="Yakin ingin menghapus kategori ini?"
                            @csrf
                            @method('DELETE')

                            <button type="submit"
                                    class="inline-flex items-center gap-2 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                Hapus Kategori
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            @if ($categories->hasPages())
                <div class="border-t border-slate-200 px-5 py-4 sm:px-6">
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
