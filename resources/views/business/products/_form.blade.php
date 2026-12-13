@php
    $product = $product ?? null;
@endphp

@if ($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 p-4">
        <p class="text-sm font-semibold text-red-800">
            Terdapat kesalahan pada formulir:
        </p>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $product
        ? route('business.products.update', [$activeBusiness->slug, $product->id])
        : route('business.products.store', $activeBusiness->slug) }}"
      method="POST"
      enctype="multipart/form-data"
      class="space-y-6">

    @csrf

    @if ($product)
        @method('PUT')
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <h2 class="font-semibold text-slate-800">Informasi Produk</h2>
        <p class="mt-1 text-sm text-slate-500">
            Masukkan informasi dasar produk bisnis.
        </p>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">

            <div class="sm:col-span-2">
                <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                    Nama Produk <span class="text-red-500">*</span>
                </label>
                <input type="text" id="name" name="name"
                       value="{{ old('name', $product?->name) }}"
                       maxlength="255" required
                       placeholder="Contoh: Es Teh Original"
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>

            <div class="sm:col-span-2">
                <label for="image" class="mb-2 block text-sm font-medium text-slate-700">
                    Foto Produk
                </label>

                @if ($product?->image_path)
                    <div class="mb-3">
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::url($product->image_path) }}"
                            alt="Foto {{ $product->name }}"
                            class="h-36 w-36 rounded-xl border border-slate-200 object-cover"
                        >
                        <p class="mt-2 text-xs text-slate-500">
                            Foto saat ini. Unggah foto baru jika ingin menggantinya.
                        </p>
                    </div>
                @endif

                <input
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                >

                <p class="mt-2 text-xs text-slate-400">
                    Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.
                </p>
            </div>

            <div>
                <label for="sku" class="mb-2 block text-sm font-medium text-slate-700">
                    SKU
                </label>
                <input type="text" id="sku" name="sku"
                       value="{{ old('sku', $product?->sku) }}"
                       maxlength="100"
                       placeholder="Contoh: PRD-001"
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                <p class="mt-1 text-xs text-slate-400">
                    Boleh dikosongkan jika tidak menggunakan SKU.
                </p>
            </div>

            <div>
                <label for="category_id" class="mb-2 block text-sm font-medium text-slate-700">
                    Kategori
                </label>
                <select id="category_id" name="category_id"
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="">Tanpa Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}"
                            @selected(old('category_id', $product?->category_id) == $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="price" class="mb-2 block text-sm font-medium text-slate-700">
                    Harga (Rp) <span class="text-red-500">*</span>
                </label>
                <input type="number" id="price" name="price"
                       value="{{ old('price', $product?->price ?? '0') }}"
                       min="0" max="9999999999999.99" step="0.01" required
                       class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
            </div>

            <div>
                <label for="unit" class="mb-2 block text-sm font-medium text-slate-700">
                    Satuan Produk <span class="text-red-500">*</span>
                </label>

                <input
                    type="text"
                    id="unit"
                    name="unit"
                    value="{{ old('unit', $product?->unit ?? 'pcs') }}"
                    maxlength="30"
                    list="unit-options"
                    required
                    placeholder="Contoh: pcs, kg, porsi"
                    class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                >

                <datalist id="unit-options">
                    <option value="pcs">
                    <option value="buah">
                    <option value="porsi">
                    <option value="tusuk">
                    <option value="botol">
                    <option value="gelas">
                    <option value="pack">
                    <option value="dus">
                    <option value="kg">
                    <option value="gram">
                    <option value="liter">
                    <option value="ml">
                    <option value="meter">
                    <option value="lembar">
                    <option value="ikat">
                </datalist>

                <p class="mt-1 text-xs text-slate-400">
                    Pilih satuan yang tersedia atau ketik satuan sendiri.
                </p>
            </div>

            <div class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                <input
                    type="hidden"
                    name="allow_fraction"
                    value="0"
                >

                <input
                    type="checkbox"
                    id="allow_fraction"
                    name="allow_fraction"
                    value="1"
                    @checked((bool) old('allow_fraction', $product?->allow_fraction ?? false))
                    class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                >

                <div>
                    <label for="allow_fraction" class="text-sm font-medium text-slate-700">
                        Izinkan jumlah pecahan
                    </label>

                    <p class="mt-1 text-xs text-slate-500">
                        Aktifkan untuk produk seperti kg, gram, liter, atau meter.
                        Nonaktifkan untuk produk seperti pcs, botol, tusuk, atau porsi.
                    </p>
                </div>
            </div>

            <div>
                <label for="status" class="mb-2 block text-sm font-medium text-slate-700">
                    Status <span class="text-red-500">*</span>
                </label>
                <select id="status" name="status" required
                        class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">
                    <option value="active" @selected(old('status', $product?->status ?? 'active') === 'active')>
                        Aktif
                    </option>
                    <option value="inactive" @selected(old('status', $product?->status) === 'inactive')>
                        Nonaktif
                    </option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                    Deskripsi
                </label>
                <textarea id="description" name="description" rows="4"
                          maxlength="2000"
                          placeholder="Deskripsikan produk..."
                          class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100">{{ old('description', $product?->description) }}</textarea>
            </div>

        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        <a href="{{ route('business.products.index', $activeBusiness->slug) }}"
           class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
            Batal
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
            <i data-lucide="save" class="h-4 w-4"></i>
            {{ $product ? 'Simpan Perubahan' : 'Simpan Produk' }}
        </button>
    </div>
</form>
