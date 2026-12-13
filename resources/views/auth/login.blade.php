
@extends('layouts.guest')

@section('title', 'Login')

@section('content')
<div class="rounded-2xl border border-slate-200 bg-white p-7 shadow-sm sm:p-9">

    <div class="mb-7">
        <h1 class="text-2xl font-bold text-slate-900">Selamat datang kembali</h1>
        <p class="mt-2 text-sm text-slate-500">
            Login untuk melanjutkan aktivitasmu di OCTAGONUSA.
        </p>
    </div>

    <form action="{{ route('login.store') }}" method="POST" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold">Alamat email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                placeholder="nama@email.com"
            >
            @error('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold">Password</label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                placeholder="Masukkan password"
            >
            @error('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input
                type="checkbox"
                name="remember"
                value="1"
                class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            Ingat saya
        </label>

        <button
            type="submit"
            class="w-full rounded-xl bg-blue-600 px-4 py-3 font-semibold text-white transition hover:bg-blue-700"
        >
            Login
        </button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Belum memiliki akun?
        <a href="{{ route('register') }}" class="font-semibold text-blue-600 hover:text-blue-700">
            Daftar sekarang
        </a>
    </p>

</div>
@endsection
