
@extends('layouts.app')

@section('title', 'Manajemen Role')

@section('content')
<div class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">
                Manajemen Role
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                Kelola jabatan dan hak akses anggota bisnis.
            </p>
        </div>

        @if ($currentRole->permissions->contains('slug', 'roles.manage'))
            <a
                href="{{ route('business.roles.create', $activeBusiness->slug) }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700"
            >
                <i data-lucide="plus" class="h-4 w-4"></i>
                Buat Role
            </a>
        @endif
    </div>

    {{-- Informasi --}}
    <div class="rounded-2xl border border-blue-100 bg-blue-50 p-5">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600">
                <i data-lucide="info" class="h-5 w-5"></i>
            </div>

            <div>
                <p class="text-sm font-semibold text-blue-900">
                    Tentang Role
                </p>
                <p class="mt-1 text-sm leading-relaxed text-blue-700">
                    Role menentukan fitur dan tindakan yang dapat diakses oleh anggota bisnis.
                    Role sistem disediakan oleh OCTAGONUSA, sedangkan Custom Role dapat dibuat
                    sesuai kebutuhan bisnis.
                </p>
            </div>
        </div>
    </div>

    {{-- Daftar Role --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        {{-- Header Daftar --}}
        <div class="flex flex-col gap-1 border-b border-slate-200 px-5 py-5 sm:px-6">
            <h2 class="font-semibold text-slate-800">
                Daftar Role
            </h2>
            <p class="text-sm text-slate-500">
                {{ $roles->count() }} role tersedia.
            </p>
        </div>

        @if ($roles->isEmpty())
            <div class="px-5 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                    <i data-lucide="shield-check" class="h-7 w-7 text-slate-400"></i>
                </div>

                <p class="mt-4 font-semibold text-slate-700">
                    Belum ada role.
                </p>

                <p class="mt-1 text-sm text-slate-500">
                    Buat Custom Role untuk mulai mengatur akses anggota.
                </p>
            </div>
        @else

            {{-- Role Cards --}}
            <div class="space-y-3 bg-slate-50/60 p-4 sm:p-5">

                @foreach ($roles as $role)
                    <div class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-blue-200 hover:shadow-md sm:p-6 lg:flex-row lg:items-center lg:justify-between">

                        {{-- Informasi Role --}}
                        <div class="min-w-0 flex-1">

                            {{-- Nama dan Jenis Role --}}
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h3 class="text-base font-bold text-slate-800">
                                    {{ $role->name }}
                                </h3>

                                @if ($role->is_system)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                                        <i data-lucide="shield" class="h-3.5 w-3.5"></i>
                                        Role Sistem
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                        <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                                        Custom Role
                                    </span>
                                @endif
                            </div>

                            {{-- Deskripsi --}}
                            <p class="mt-2 text-sm leading-relaxed text-slate-500">
                                {{ $role->description ?: 'Tidak ada deskripsi.' }}
                            </p>

                            {{-- Statistik Role --}}
                            <div class="mt-4 flex flex-wrap items-center gap-2.5">

                                <div class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                    <i data-lucide="shield-check" class="h-4 w-4 shrink-0 text-blue-600"></i>
                                    <span class="text-sm font-semibold text-slate-700">
                                        {{ $role->permissions_count }}
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        Permission
                                    </span>
                                </div>

                                <div class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
                                    <i data-lucide="users" class="h-4 w-4 shrink-0 text-blue-600"></i>
                                    <span class="text-sm font-semibold text-slate-700">
                                        {{ $role->memberships_count }}
                                    </span>
                                    <span class="text-xs text-slate-500">
                                        Anggota
                                    </span>
                                </div>

                            </div>
                        </div>

                        {{-- Aksi Role --}}
                        <div class="flex shrink-0 flex-wrap items-center gap-2 border-t border-slate-100 pt-4 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">

                            @if (!$role->is_system && $currentRole->permissions->contains('slug', 'roles.manage'))

                                <a
                                    href="{{ route('business.roles.edit', [$activeBusiness->slug, $role->id]) }}"
                                    class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700"
                                >
                                    <i data-lucide="pencil" class="h-4 w-4"></i>
                                    Edit
                                </a>

                                <form
                                    action="{{ route('business.roles.destroy', [$activeBusiness->slug, $role->id]) }}"
                                    method="POST"
                                    data-confirm="Yakin ingin menghapus Custom Role ini?"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-200 px-4 py-2.5 text-sm font-medium text-red-600 transition hover:bg-red-50"
                                    >
                                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                                        Hapus
                                    </button>
                                </form>

                            @else

                                <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-400">
                                    <i data-lucide="lock" class="h-4 w-4"></i>
                                    {{ $role->is_system ? 'Dikelola sistem' : 'Hanya dapat dilihat' }}
                                </span>

                            @endif

                        </div>

                    </div>
                @endforeach

            </div>
        @endif
    </div>

</div>
@endsection
