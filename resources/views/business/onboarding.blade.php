@extends('layouts.guest')

@section('title', 'Mulai Workspace')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm sm:p-9">

    <div class="mb-7 text-center">
        <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
            <i data-lucide="store" class="h-8 w-8"></i>
        </div>

        <h1 class="text-2xl font-bold text-slate-900">
            Mulai bisnis pertamamu
        </h1>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Buat workspace untuk mengelola produk, stok, transaksi,
            karyawan, dan aktivitas bisnismu.
        </p>
    </div>

    <form action="{{ route('business.store') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="mb-2 block text-sm font-semibold">
                Nama bisnis
            </label>

            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                maxlength="255"
                placeholder="Contoh: Toko Jaya Makmur"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >

            @error('name')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-2 block text-sm font-semibold">
                Deskripsi bisnis
                <span class="font-normal text-slate-400">(Opsional)</span>
            </label>

            <textarea
                id="description"
                name="description"
                rows="3"
                maxlength="2000"
                placeholder="Ceritakan sedikit tentang bisnismu..."
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >{{ old('description') }}</textarea>

            @error('description')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold">
                Email bisnis
                <span class="font-normal text-slate-400">(Opsional)</span>
            </label>

            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="bisnis@email.com"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >

            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="mb-2 block text-sm font-semibold">
                Nomor telepon bisnis
                <span class="font-normal text-slate-400">(Opsional)</span>
            </label>

            <input
                id="phone"
                name="phone"
                type="text"
                value="{{ old('phone') }}"
                maxlength="30"
                placeholder="08xxxxxxxxxx"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
            >

            @error('phone')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-700"
        >
            Buat Workspace Bisnis
        </button>
    </form>

    <p class="mt-5 text-center text-xs text-slate-400">
        Kamu otomatis menjadi Owner dari bisnis yang dibuat.
    </p>
</div>
@endsection
