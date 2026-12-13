
@extends('layouts.app')

@section('title', 'Manajemen Karyawan')

@section('content')
<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Manajemen Karyawan</h1>
            <p class="mt-1 text-sm text-slate-500">
                Kelola anggota dan undangan pada {{ $activeBusiness->name }}.
            </p>
        </div>
    </div>

    {{-- VALIDATION ERRORS --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">Terjadi kesalahan:</p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- INVITATION LINK --}}
    @if (session('invitation_url'))
        <div class="rounded-xl border border-blue-200 bg-blue-50 p-5">
            <h3 class="text-sm font-semibold text-slate-800">Tautan Undangan</h3>

            <p class="mt-1 text-sm text-slate-500">
                Kamu dapat menyalin tautan ini dan membagikannya kepada calon anggota bisnis.
            </p>

            <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                <input
                    type="text"
                    id="invitationUrl"
                    value="{{ session('invitation_url') }}"
                    readonly
                    class="min-w-0 flex-1 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm text-slate-700"
                >

                <button
                    type="button"
                    onclick="copyInvitationLink()"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"
                >
                    Salin Tautan
                </button>
            </div>
        </div>
    @endif

    {{-- INVITE FORM --}}
    @if ($currentRole->permissions->contains('slug', 'employees.invite'))
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-800">Undang Anggota Baru</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Buat tautan undangan untuk dibagikan kepada orang yang ingin bergabung dengan bisnis ini.
                </p>
            </div>

            @if ($roles->isNotEmpty())
                <form
                    action="{{ route('business.employees.invite', $activeBusiness->slug) }}"
                    method="POST"
                    class="grid grid-cols-1 gap-4 md:grid-cols-3"
                >
                    @csrf

                    <div class="md:col-span-1">
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            Email Anggota
                        </label>
                        <input
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="contoh@email.com"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >
                    </div>

                    <div class="md:col-span-1">
                        <label class="mb-2 block text-sm font-medium text-slate-700">
                            Peran / Role
                        </label>
                        <select
                            name="role_id"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                        >
                            <option value="">Pilih Role</option>
                            @foreach ($roles as $role)
                                <option
                                    value="{{ $role->id }}"
                                    @selected(old('role_id') == $role->id)
                                >
                                    {{ $role->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex items-end md:col-span-1">
                        <button
                            type="submit"
                            class="w-full rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700"
                        >
                            Undang Anggota
                        </button>
                    </div>
                </form>
            @else
                <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-700">
                    Belum tersedia role yang dapat digunakan untuk undangan.
                </p>
            @endif
        </div>
    @endif

    {{-- MEMBER LIST --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-lg font-semibold text-slate-800">Anggota Bisnis</h2>
            <p class="mt-1 text-sm text-slate-500">
                Daftar pengguna yang terdaftar sebagai anggota bisnis ini.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-162.5 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Anggota</th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Bergabung</th>
                        @if ($currentRole->permissions->contains('slug', 'employees.manage'))
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($members as $member)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">
                                    {{ $member->user->name }}
                                </div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ $member->user->email }}
                                </div>
                            </td>

                            <td class="px-5 py-4">
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                    {{ $member->role->name }}
                                </span>
                            </td>

                            <td class="px-5 py-4">
                                @if ($member->status === 'active')
                                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-medium text-green-700">
                                        Aktif
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                        Tidak Aktif
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-slate-500">
                                {{ $member->joined_at?->format('d M Y') ?? '-' }}
                            </td>

                            @if ($currentRole->permissions->contains('slug', 'employees.manage'))
                                <td class="px-5 py-4">
                                    @if ($member->user_id !== auth()->id())
                                        <div class="flex flex-wrap justify-end gap-2">
                                            @if ($member->status === 'active')
                                                <form
                                                    action="{{ route('business.employees.role', [$activeBusiness->slug, $member->user_id]) }}"
                                                    method="POST"
                                                    class="flex gap-1"
                                                >
                                                    @csrf
                                                    @method('PATCH')

                                                    <select
                                                        name="role_id"
                                                        required
                                                        class="max-w-32 rounded-lg border border-slate-300 px-2 py-1.5 text-xs"
                                                    >
                                                        @foreach ($roles as $role)
                                                            <option
                                                                value="{{ $role->id }}"
                                                                @selected($member->role_id == $role->id)
                                                            >
                                                                {{ $role->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <button
                                                        type="submit"
                                                        class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                                                    >
                                                        Ubah
                                                    </button>
                                                </form>

                                                <form
                                                    action="{{ route('business.employees.deactivate', [$activeBusiness->slug, $member->user_id]) }}"
                                                    method="POST"
                                                    data-confirm="Nonaktifkan anggota ini?"
                                                    data-confirm-title="Nonaktifkan Anggota"
                                                    data-confirm-button="Ya, Nonaktifkan"
                                                    data-confirm-type="danger"
                                                >
                                                    @csrf
                                                    @method('PATCH')

                                                    <button
                                                        type="submit"
                                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                                                    >
                                                        Nonaktifkan
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">Akun Anda</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="{{ $currentRole->permissions->contains('slug', 'employees.manage') ? 5 : 4 }}"
                                class="px-5 py-10 text-center text-slate-500"
                            >
                                Belum ada anggota bisnis.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($members->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $members->links() }}
            </div>
        @endif
    </div>

    {{-- PENDING INVITATIONS --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-lg font-semibold text-slate-800">Undangan Anggota</h2>
            <p class="mt-1 text-sm text-slate-500">
                Pantau undangan yang sudah dibuat untuk calon anggota.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-150 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Email Tujuan</th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Berlaku Sampai</th>
                        @if ($currentRole->permissions->contains('slug', 'employees.invite'))
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        @endif
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">
                    @forelse ($invitations as $invitation)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-4 font-medium text-slate-800">
                                {{ $invitation->invited_email }}
                            </td>

                            <td class="px-5 py-4 text-slate-600">
                                {{ $invitation->role->name }}
                            </td>

                            <td class="px-5 py-4">
                                @php
                                    $statusStyles = [
                                        'pending' => 'bg-amber-50 text-amber-700',
                                        'accepted' => 'bg-green-50 text-green-700',
                                        'revoked' => 'bg-red-50 text-red-700',
                                        'expired' => 'bg-slate-100 text-slate-600',
                                    ];

                                    $statusLabels = [
                                        'pending' => 'Menunggu',
                                        'accepted' => 'Diterima',
                                        'revoked' => 'Dicabut',
                                        'expired' => 'Kedaluwarsa',
                                    ];
                                @endphp

                                <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusStyles[$invitation->status] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ $statusLabels[$invitation->status] ?? ucfirst($invitation->status) }}
                                </span>
                            </td>

                            <td class="px-5 py-4 text-slate-500">
                                {{ $invitation->expires_at?->format('d M Y, H:i') ?? '-' }}
                            </td>

                            @if ($currentRole->permissions->contains('slug', 'employees.invite'))
                                <td class="px-6 py-4 text-right">
                                    @if ($invitation->status === 'pending' && $invitation->expires_at?->isFuture())
                                        <div class="flex flex-wrap justify-end gap-2">

                                            {{-- BUAT TAUTAN BARU --}}
                                            <form
                                                action="{{ route('business.employees.invitations.resend', [$activeBusiness->slug, $invitation->id]) }}"
                                                method="POST"
                                                data-confirm="Tautan undangan sebelumnya akan diganti. Bagikan tautan terbaru kepada calon anggota."
                                                data-confirm-title="Buat Tautan Baru"
                                                data-confirm-button="Ya, Buat Tautan"
                                            >
                                                @csrf

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-blue-200 px-3 py-1.5 text-xs font-semibold text-blue-600 transition hover:bg-blue-50"
                                                >
                                                    Buat Tautan Baru
                                                </button>
                                            </form>

                                            {{-- CABUT UNDANGAN --}}
                                            <form
                                                action="{{ route('business.employees.invitations.revoke', [$activeBusiness->slug, $invitation->id]) }}"
                                                method="POST"
                                                data-confirm="Undangan ini akan dicabut dan tautannya tidak dapat digunakan lagi."
                                                data-confirm-title="Cabut Undangan"
                                                data-confirm-button="Ya, Cabut Undangan"
                                                data-confirm-type="danger"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                                >
                                                    Cabut Undangan
                                                </button>
                                            </form>

                                        </div>
                                    @else
                                        <span class="text-sm text-slate-400">-</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td
                                colspan="{{ $currentRole->permissions->contains('slug', 'employees.invite') ? 5 : 4 }}"
                                class="px-5 py-10 text-center text-slate-500"
                            >
                                Belum ada undangan anggota.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($invitations->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">
                {{ $invitations->links() }}
            </div>
        @endif
    </div>

</div>

{{-- COPY INVITATION LINK --}}
<script>
    async function copyInvitationLink() {
        const input = document.getElementById('invitationUrl');

        if (!input) return;

        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(input.value);
            } else {
                input.focus();
                input.select();
                input.setSelectionRange(0, input.value.length);

                const copied = document.execCommand('copy');

                if (!copied) {
                    throw new Error('Gagal menyalin tautan.');
                }

                input.setSelectionRange(0, 0);
            }

            window.OctagonToast.show(
                'Tautan undangan berhasil disalin!',
                'success'
            );
        } catch (error) {
            window.OctagonToast.show(
                'Gagal menyalin tautan. Silakan salin secara manual.',
                'error'
            );
        }
    }
</script>
@endsection
