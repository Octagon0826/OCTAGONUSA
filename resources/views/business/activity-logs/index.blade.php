@extends('layouts.app')

@section('title', 'Activity Log')
@section('page-heading', 'Activity Log')

@section('content')
<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-slate-800">Activity Log</h1>
        <p class="mt-1 text-sm text-slate-500">
            Riwayat aktivitas yang terjadi di bisnis {{ $business->name }}.
        </p>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-700">
            {{ session('success') }}
        </div>
    @endif

    {{-- FILTER --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <form method="GET" class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Aktivitas</label>
                <select name="action" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="">Semua aktivitas</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>
                            {{ \Illuminate\Support\Str::headline($action) }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Pengguna</label>
                <select name="user_id" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $activityUser)
                        <option value="{{ $activityUser->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $activityUser->id)>
                            {{ $activityUser->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Dari tanggal</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>

            <div>
                <label class="mb-2 block text-sm font-medium text-slate-700">Sampai tanggal</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>

            <div class="flex flex-wrap gap-2 md:col-span-2 xl:col-span-4">
                <button type="submit"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Terapkan Filter
                </button>

                <a href="{{ route('business.activity-logs.index', $business->slug) }}"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                    Reset
                </a>
            </div>

        </form>
    </div>

    {{-- ACTIVITY LIST --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-800">Riwayat Aktivitas</h2>
            <p class="mt-1 text-xs text-slate-500">
                {{ $activityLogs->total() }} aktivitas tercatat
            </p>
        </div>

        @forelse ($activityLogs as $log)
            <div class="flex gap-4 border-b border-slate-100 px-5 py-5 last:border-0">

                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <i data-lucide="history"></i>
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-slate-800">
                            {{ \Illuminate\Support\Str::headline($log->action) }}
                        </p>

                        <span class="text-xs text-slate-400">
                            {{ $log->created_at?->format('d M Y, H:i') }}
                        </span>
                    </div>

                    <p class="mt-1 text-sm text-slate-600">
                        {{ $log->description }}
                    </p>

                    <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                        <span>
                            {{ $log->user?->name ?? 'Pengguna tidak tersedia' }}
                        </span>

                        @if ($log->ip_address)
                            <span>·</span>
                            <span>{{ $log->ip_address }}</span>
                        @endif
                    </div>
                </div>

            </div>
        @empty
            <div class="px-5 py-16 text-center">
                <i data-lucide="clipboard-list" class="mx-auto mb-3 h-10 w-10 text-slate-300"></i>
                <h3 class="font-semibold text-slate-700">Belum ada aktivitas</h3>
                <p class="mt-1 text-sm text-slate-400">
                    Aktivitas bisnis akan muncul di halaman ini.
                </p>
            </div>
        @endforelse

        @if ($activityLogs->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $activityLogs->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
