
@extends('layouts.app')

@section('title', $role ? 'Edit Role' : 'Buat Role')

@section('content')
@php
    $selectedPermissions = old(
        'permission_ids',
        $role ? $role->permissions->pluck('id')->all() : []
    );

    $selectedPermissions = array_map('strval', $selectedPermissions);
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div>
        <a
            href="{{ route('business.roles.index', $activeBusiness->slug) }}"
            class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600"
        >
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Manajemen Role
        </a>

        <h1 class="mt-4 text-2xl font-bold text-slate-800">
            {{ $role ? 'Edit Custom Role' : 'Buat Custom Role' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Atur nama jabatan, deskripsi, dan hak akses anggota bisnis.
        </p>
    </div>

    {{-- Error Validasi --}}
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

    <form
        action="{{ $role
            ? route('business.roles.update', [$activeBusiness->slug, $role->id])
            : route('business.roles.store', $activeBusiness->slug) }}"
        method="POST"
        class="space-y-6"
    >
        @csrf

        @if ($role)
            @method('PUT')
        @endif

        {{-- Informasi Role --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-semibold text-slate-800">
                Informasi Role
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Tentukan identitas Custom Role.
            </p>

            <div class="mt-5 space-y-4">

                <div>
                    <label for="name" class="mb-2 block text-sm font-medium text-slate-700">
                        Nama Role <span class="text-red-500">*</span>
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $role?->name) }}"
                        maxlength="100"
                        required
                        placeholder="Contoh: Supervisor"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                </div>

                <div>
                    <label for="description" class="mb-2 block text-sm font-medium text-slate-700">
                        Deskripsi
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="3"
                        maxlength="1000"
                        placeholder="Jelaskan tanggung jawab role ini..."
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >{{ old('description', $role?->description) }}</textarea>
                </div>

            </div>
        </div>

        {{-- Permission --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">

            <div class="border-b border-slate-200 p-5 sm:p-6">
                <h2 class="font-semibold text-slate-800">
                    Hak Akses (Permissions)
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Pilih fitur dan tindakan yang boleh dilakukan oleh pemegang role ini.
                </p>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($permissionGroups as $module => $permissions)
                    <div class="p-5 sm:p-6">

                        <div class="mb-4">
                            <h3 class="font-semibold text-slate-800">
                                {{ \Illuminate\Support\Str::headline($module) }}
                            </h3>

                            <p class="mt-1 text-xs text-slate-500">
                                {{ $permissions->count() }} hak akses tersedia.
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($permissions as $permission)
                                <label
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 transition hover:border-blue-300 hover:bg-blue-50/50"
                                >
                                    <input
                                        type="checkbox"
                                        name="permission_ids[]"
                                        value="{{ $permission->id }}"
                                        @checked(in_array((string) $permission->id, $selectedPermissions, true))
                                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    >

                                    <span class="min-w-0">
                                        <span class="block text-sm font-medium text-slate-700">
                                            {{ $permission->name }}
                                        </span>

                                        @if ($permission->description)
                                            <span class="mt-1 block text-xs leading-relaxed text-slate-500">
                                                {{ $permission->description }}
                                            </span>
                                        @else
                                            <span class="mt-1 block text-xs text-slate-400">
                                                {{ $permission->slug }}
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>

                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500">
                        Belum ada permission yang tersedia.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Tombol --}}
        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a
                href="{{ route('business.roles.index', $activeBusiness->slug) }}"
                class="inline-flex items-center justify-center rounded-xl border border-slate-200 px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-50"
            >
                Batal
            </a>

            <button
                type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                <i data-lucide="save" class="h-4 w-4"></i>
                {{ $role ? 'Simpan Perubahan' : 'Buat Role' }}
            </button>
        </div>

    </form>
</div>
@endsection
