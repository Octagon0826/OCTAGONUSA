@extends('layouts.app')

@section('title', 'Notifikasi')
@section('page-heading', 'Notifikasi')

@section('content')
<div class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Notifikasi</h1>
            <p class="mt-1 text-sm text-slate-500">
                Informasi dan pemberitahuan untuk akunmu.
            </p>
        </div>

        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')

                <button type="submit"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Tandai semua dibaca
                </button>
            </form>
        @endif
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- FILTER --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" class="flex flex-wrap items-end gap-3">

            <div class="min-w-48 flex-1">
                <label class="mb-2 block text-sm font-medium text-slate-700">Kategori</label>
                <select name="category" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="">Semua kategori</option>
                    @foreach (['invitation' => 'Undangan', 'employee' => 'Karyawan', 'role' => 'Role', 'business' => 'Bisnis', 'system' => 'Sistem'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="min-w-40 flex-1">
                <label class="mb-2 block text-sm font-medium text-slate-700">Status</label>
                <select name="status" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>Semua</option>
                    <option value="unread" @selected(($filters['status'] ?? '') === 'unread')>Belum dibaca</option>
                    <option value="read" @selected(($filters['status'] ?? '') === 'read')>Sudah dibaca</option>
                </select>
            </div>

            <button type="submit"
                class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Filter
            </button>

            <a href="{{ route('notifications.index') }}"
                class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                Reset
            </a>

        </form>
    </div>

    {{-- NOTIFICATION LIST --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 px-5 py-4">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Semua Notifikasi</h2>
                <span class="text-xs text-slate-500">
                    {{ $unreadCount }} belum dibaca
                </span>
            </div>
        </div>

        @forelse ($notifications as $notification)
            <div class="flex gap-4 border-b border-slate-100 px-5 py-5 last:border-0
                {{ $notification->read_at ? '' : 'bg-blue-50/40' }}">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl
                    {{ $notification->read_at ? 'bg-slate-100 text-slate-500' : 'bg-blue-100 text-blue-600' }}">
                    <i data-lucide="{{ $notification->read_at ? 'bell' : 'bell-ring' }}"></i>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold text-slate-800">
                            {{ $notification->data['title'] ?? 'Notifikasi' }}
                        </h3>

                        <span class="text-xs text-slate-400">
                            {{ $notification->created_at?->format('d M Y, H:i') }}
                        </span>
                    </div>

                    <p class="mt-1 text-sm text-slate-600">
                        {{ $notification->data['message'] ?? '' }}
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        @if (!empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}"
                                class="text-sm font-semibold text-blue-600 hover:text-blue-700">
                                Lihat detail
                            </a>
                        @endif

                        @if (!$notification->read_at)
                            <form method="POST"
                                action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="text-sm font-medium text-slate-500 hover:text-slate-800">
                                    Tandai dibaca
                                </button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">Sudah dibaca</span>
                        @endif
                    </div>
                </div>

            </div>
        @empty
            <div class="px-5 py-16 text-center">
                <i data-lucide="bell-off" class="mx-auto mb-3 h-10 w-10 text-slate-300"></i>
                <h3 class="font-semibold text-slate-700">Belum ada notifikasi</h3>
                <p class="mt-1 text-sm text-slate-400">
                    Notifikasi aktivitas akunmu akan muncul di sini.
                </p>
            </div>
        @endforelse

        @if ($notifications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $notifications->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
