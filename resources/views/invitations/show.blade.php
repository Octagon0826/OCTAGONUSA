@extends('layouts.app')

@section('title', 'Undangan Bergabung')

@section('content')
<div class="mx-auto max-w-xl py-8">

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">

        {{-- HEADER --}}
        <div class="mb-6 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-50 text-blue-600">
                <i data-lucide="mail" class="h-8 w-8"></i>
            </div>

            <h1 class="text-2xl font-bold text-slate-800">
                Undangan Bergabung
            </h1>

            <p class="mt-2 text-sm text-slate-500">
                Anda mendapatkan undangan untuk bergabung dengan sebuah bisnis di OCTAGONUSA.
            </p>
        </div>

        {{-- DETAIL UNDANGAN --}}
        <div class="space-y-4 rounded-xl bg-slate-50 p-5">

            <div>
                <p class="text-xs font-medium uppercase text-slate-400">
                    Nama Bisnis
                </p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $invitation->business->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-slate-400">
                    Role yang Ditawarkan
                </p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $invitation->role->name }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-slate-400">
                    Diundang Oleh
                </p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $invitation->invitedBy?->name ?? 'Administrator' }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-slate-400">
                    Undangan Untuk
                </p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $invitation->invited_email }}
                </p>
            </div>

            <div>
                <p class="text-xs font-medium uppercase text-slate-400">
                    Berlaku Sampai
                </p>
                <p class="mt-1 font-semibold text-slate-800">
                    {{ $invitation->expires_at?->format('d M Y, H:i') ?? '-' }}
                </p>
            </div>

        </div>

        {{-- STATUS DAN AKSI --}}
        <div class="mt-6">

            @if ($invitation->status === 'accepted')

                <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
                    Undangan ini sudah diterima sebelumnya.
                </div>

            @elseif ($invitation->status === 'revoked')

                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    Undangan ini telah dicabut oleh pemilik bisnis.
                </div>

            @elseif ($invitation->status === 'expired' || $isExpired)

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">
                    Masa berlaku undangan ini sudah habis. Silakan hubungi pemilik bisnis untuk meminta undangan baru.
                </div>

            @elseif ($invitation->status !== 'pending')

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    Undangan ini tidak lagi tersedia.
                </div>

            @elseif ($isGuest)

                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                    Anda harus login atau membuat akun OCTAGONUSA menggunakan email penerima undangan untuk melanjutkan.
                </div>

                <div class="mt-5 space-y-3">

                    <a
                        href="{{ route('login') }}"
                        class="block w-full rounded-xl bg-blue-600 px-5 py-3 text-center font-semibold text-white transition hover:bg-blue-700"
                    >
                        Login ke Akun
                    </a>

                    <a
                        href="{{ route('register') }}"
                        class="block w-full rounded-xl border border-slate-200 bg-white px-5 py-3 text-center font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Buat Akun Baru
                    </a>

                </div>

                <p class="mt-4 text-center text-xs text-slate-400">
                    Pastikan menggunakan email:
                    <strong>{{ $invitation->invited_email }}</strong>
                </p>

            @elseif (!$emailMatches)

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">

                    Akun yang sedang digunakan tidak sesuai dengan email penerima undangan.

                    <p class="mt-2 font-semibold">
                        Silakan keluar dari akun saat ini, kemudian buka kembali tautan undangan dan login menggunakan:
                    </p>

                    <p class="mt-2 font-bold">
                        {{ $invitation->invited_email }}
                    </p>

                </div>

            @else

                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-700">
                    Anda dapat menerima undangan ini untuk bergabung sebagai
                    <strong>{{ $invitation->role->name }}</strong>.
                </div>

                <form
                    action="{{ route('invitations.accept', ['token' => request()->route('token')]) }}"
                    method="POST"
                    class="mt-5"
                    data-confirm="Anda akan bergabung dengan {{ $invitation->business->name }} sebagai {{ $invitation->role->name }}. Pastikan akun yang digunakan sudah benar."
                    data-confirm-title="Terima Undangan"
                    data-confirm-button="Ya, Terima Undangan"
                >
                    @csrf

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700"
                    >
                        Terima Undangan
                    </button>
                </form>

            @endif

        </div>

        {{-- VALIDATION ERRORS --}}
        @if ($errors->any())
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                <p class="mb-1 font-semibold">Terjadi kesalahan:</p>
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

    </div>
</div>
@endsection
