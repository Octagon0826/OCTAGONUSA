
@php
    /*
    |--------------------------------------------------------------------------
    | Workspace Context
    |--------------------------------------------------------------------------
    */

    $currentMembership = $currentMembership
        ?? request()->attributes->get('currentMembership');

    $activeBusiness = $activeBusiness
        ?? request()->attributes->get('currentBusiness');

    $currentRole = $currentRole
        ?? $currentMembership?->role;

    $businessMemberships = $businessMemberships
        ?? collect();

    $hasBusinessContext = $activeBusiness !== null
        && $currentRole !== null;

    $user = auth()->user();

    $unreadNotificationCount = $user?->unreadNotifications()->count() ?? 0;
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png?v=2') }}">
<link rel="shortcut icon" href="{{ asset('images/favicon.png?v=2') }}">
<link rel="apple-touch-icon" href="{{ asset('images/favicon.png?v=2') }}">

    <title>@yield('title', 'Dashboard') — OCTAGONUSA</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <div class="app-shell">

        <div class="sidebar-overlay" data-sidebar-overlay></div>

        <aside class="sidebar" data-sidebar>

            {{-- BRAND --}}
            <div class="brand">
                <img
                    src="{{ asset('images/Octagon.jpeg') }}"
                    alt="Logo OCTAGONUSA"
                    class="h-10 w-10 shrink-0 object-contain"
                >

                <div>
                    <div class="brand-name">OCTAGONUSA</div>
                    <div class="brand-caption">BUSINESS ECOSYSTEM</div>
                </div>

                <button
                    class="sidebar-close"
                    data-sidebar-close
                    aria-label="Tutup navigasi"
                >
                    <i data-lucide="x"></i>
                </button>
            </div>

            @if ($hasBusinessContext)

                {{-- WORKSPACE NAVIGATION --}}
                <div class="sidebar-label">Workspace</div>

                <nav class="nav-list">

                    <a
                        href="{{ route('business.workspace', $activeBusiness->slug) }}"
                        class="nav-link {{ request()->routeIs('business.workspace') ? 'active' : '' }}"
                    >
                        <i data-lucide="layout-dashboard"></i>
                        <span>Dashboard</span>
                    </a>

                    @if ($currentRole->permissions->contains('slug', 'products.view'))
                    <a
                        href="{{ route('business.products.index', $activeBusiness->slug) }}"
                        class="nav-link {{ request()->routeIs('business.products.*') ? 'active' : '' }}"
                    >
                        <i data-lucide="package"></i>
                        <span>Produk</span>
                    </a>
                @endif

                    @if ($currentRole->permissions->contains('slug', 'inventory.view'))
                        <a
                            href="{{ route('business.inventory.index', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.inventory.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="warehouse"></i>
                            <span>Inventaris</span>
                        </a>
                    @endif
                    
                    @if ($currentRole->permissions->contains('slug', 'transactions.create'))
                        <a
                            href="{{ route('business.transactions.pos', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.transactions.pos') ? 'active' : '' }}"
                        >
                            <i data-lucide="shopping-cart"></i>
                            <span>Kasir (POS)</span>
                        </a>
                    @endif

                    @if ($currentRole->permissions->contains('slug', 'inventory.audit'))
                        <a href="{{ route('business.stock-audits.index', $activeBusiness->slug) }}"
                        class="nav-link {{ request()->routeIs('business.stock-audits.*') ? 'active' : '' }}">
                            <i data-lucide="clipboard-check"></i>
                            <span>Audit Stok</span>
                        </a>
                    @endif

                    @if ($currentRole->permissions->contains('slug', 'transactions.view'))
                    <a
                        href="{{ route('business.transactions.index', $activeBusiness->slug) }}"
                        class="nav-link {{ request()->routeIs('business.transactions.index', 'business.transactions.show') ? 'active' : '' }}"
                    >
                        <i data-lucide="receipt-text"></i>
                        <span>Transaksi</span>
                    </a>
                @endif

                </nav>

                {{-- MANAGEMENT NAVIGATION --}}
                <div class="sidebar-label" style="margin-top: 28px;">
                    Manajemen
                </div>

                <nav class="nav-list">

                    
                    @if ($currentRole->permissions->contains('slug', 'finance.view'))
                        <a href="{{ route('business.finance.index', $activeBusiness->slug) }}"
                        class="nav-link {{ request()->routeIs('business.finance.index') ? 'active' : '' }}"
                        >
                            <i data-lucide="wallet"></i>
                            <span>Keuangan</span>
                        </a>
                    @endif


                    @if ($currentRole->permissions->contains('slug', 'reports.view'))
                        <a
                            href="{{ route('business.reports.index', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.reports.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="chart-no-axes-combined"></i>
                            <span>Laporan</span>
                        </a>
                    @endif

                    {{-- EMPLOYEE MANAGEMENT --}}
                    @if ($currentRole->permissions->contains('slug', 'employees.view'))
                        <a
                            href="{{ route('business.employees.index', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.employees.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="users"></i>
                            <span>Karyawan</span>
                        </a>
                    @endif

                    {{-- ROLE MANAGEMENT --}}
                    @if ($currentRole->permissions->contains('slug', 'roles.view'))
                        <a
                            href="{{ route('business.roles.index', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.roles.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="shield-check"></i>
                            <span>Manajemen Role</span>
                        </a>
                    @endif

                    {{-- ACTIVITY LOG --}}
                    @if ($currentRole->permissions->contains('slug', 'activity_logs.view'))
                        <a
                            href="{{ route('business.activity-logs.index', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.activity-logs.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="history"></i>
                            <span>Activity Log</span>
                        </a>
                    @endif

                    {{-- BUSINESS PROFILE --}}
                    @if ($currentRole->permissions->contains('slug', 'business.profile.view'))
                        <a
                            href="{{ route('business.profile.edit', $activeBusiness->slug) }}"
                            class="nav-link {{ request()->routeIs('business.profile.*') ? 'active' : '' }}"
                        >
                            <i data-lucide="settings"></i>
                            <span>Profil Bisnis</span>
                        </a>
                    @endif

                </nav>

                <div class="nav-spacer"></div>

                {{-- ACTIVE BUSINESS --}}
                <div class="sidebar-business">
                    <small>WORKSPACE AKTIF</small>

                    <strong>{{ $activeBusiness->name }}</strong>

                    <p>
                        {{ $currentRole->name }} · Workspace Bisnis
                    </p>
                </div>

            @else

                {{-- GENERAL PAGE NAVIGATION --}}
                <div class="sidebar-label">Akun</div>

                <nav class="nav-list">
                    <a
                        href="{{ route('business.dashboard') }}"
                        class="nav-link"
                    >
                        <i data-lucide="layout-dashboard"></i>
                        <span>Workspace</span>
                    </a>
                </nav>

                <div class="nav-spacer"></div>

            @endif

        </aside>

        {{-- MAIN AREA --}}
        <main class="main-area">

            <header class="topbar">

                <div class="topbar-left">

                    <button
                        class="icon-button mobile-menu"
                        data-sidebar-open
                        aria-label="Buka navigasi"
                    >
                        <i data-lucide="menu"></i>
                    </button>

                    <div>
                        <div class="page-context">
                            {{ $hasBusinessContext ? 'Business Workspace' : 'OCTAGONUSA' }}
                        </div>

                        <div class="topbar-title">
                            @yield('page-heading', $__env->yieldContent('title', 'Dashboard'))
                        </div>
                    </div>

                </div>

                <div class="topbar-right">

                    {{-- BUSINESS SWITCHER --}}
                    @if ($hasBusinessContext)
                        <details class="business-switcher">

                            <summary class="business-switcher-trigger">
                                <i data-lucide="store"></i>

                                <span>
                                    {{ $activeBusiness->name }}
                                </span>

                                <i data-lucide="chevron-down"></i>
                            </summary>

                            <div class="business-switcher-dropdown">

                                <small>PINDAH WORKSPACE</small>

                                @foreach ($businessMemberships as $membership)
                                    <form
                                        action="{{ route('business.switch', $membership->business->slug) }}"
                                        method="POST"
                                    >
                                        @csrf

                                        <button
                                            type="submit"
                                            class="business-switcher-item {{ $membership->business_id === $activeBusiness->id ? 'selected' : '' }}"
                                        >
                                            <span class="business-switcher-icon">
                                                <i data-lucide="building-2"></i>
                                            </span>

                                            <span class="business-switcher-details">
                                                <strong>
                                                    {{ $membership->business->name }}
                                                </strong>

                                                <small>
                                                    {{ $membership->role->name }}
                                                </small>
                                            </span>

                                            @if ($membership->business_id === $activeBusiness->id)
                                                <i data-lucide="check"></i>
                                            @endif
                                        </button>
                                    </form>
                                @endforeach

                                <div class="business-switcher-divider"></div>

                                <a
                                    href="{{ route('business.create') }}"
                                    class="business-switcher-create"
                                >
                                    <i data-lucide="plus"></i>
                                    Buat bisnis baru
                                </a>

                            </div>

                        </details>
                    @endif

                    {{-- NOTIFICATION --}}
                    <a
                        href="{{ route('notifications.index') }}"
                        class="icon-button relative"
                        aria-label="Notifikasi"
                        title="Notifikasi"
                    >
                        <i data-lucide="bell"></i>

                        @if ($unreadNotificationCount > 0)
                            <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                                {{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}
                            </span>
                        @endif
                    </a>

                    {{-- PROFILE MENU --}}
                    @if ($user)
                        <details class="profile-menu">

                            <summary class="profile-button">

                                <div class="avatar">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>

                                <div class="profile-details">
                                    <div class="profile-name">
                                        {{ $user->name }}
                                    </div>

                                    <div class="profile-role">
                                        {{ $currentRole?->name ?? 'Akun Pengguna' }}
                                    </div>
                                </div>

                                <i
                                    class="profile-chevron"
                                    data-lucide="chevron-down"
                                ></i>

                            </summary>

                            <div class="profile-dropdown">

                                <div class="profile-dropdown-info">
                                    <strong>{{ $user->name }}</strong>
                                    <small>{{ $user->email }}</small>
                                </div>

                                <form
                                    action="{{ route('logout') }}"
                                    method="POST"
                                >
                                    @csrf

                                    <button
                                        type="submit"
                                        class="profile-logout"
                                    >
                                        <i data-lucide="log-out"></i>
                                        Logout
                                    </button>
                                </form>

                            </div>

                        </details>
                    @endif

                </div>

            </header>

            {{-- PAGE CONTENT --}}
            <section class="content">
                @yield('content')
            </section>

        </main>

    </div>
    
    {{-- GLOBAL CONFIRMATION MODAL --}}
<div
    class="confirm-modal"
    data-confirm-modal
    aria-hidden="true"
>
    <div
        class="confirm-backdrop"
        data-confirm-cancel
    ></div>

    <div
        class="confirm-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-title"
        aria-describedby="confirm-message"
    >
        <div class="confirm-icon">
            <i data-lucide="alert-triangle"></i>
        </div>

        <h3 id="confirm-title">Konfirmasi Tindakan</h3>

        <p data-confirm-message id="confirm-message">
            Apakah kamu yakin ingin melanjutkan?
        </p>

        <div class="confirm-actions">
            <button
                type="button"
                data-confirm-cancel
                class="confirm-cancel"
            >
                Batal
            </button>

            <button
                type="button"
                data-confirm-accept
                class="confirm-accept"
            >
                Ya, Lanjutkan
            </button>
        </div>
    </div>
</div>

    {{-- GLOBAL TOAST CONTAINER --}}
    <div
        class="toast-container"
        data-toast-container
        role="region"
        aria-label="Notifikasi"
        aria-live="polite"
        aria-relevant="additions"
    >
        @foreach (['success', 'error', 'warning', 'info'] as $type)
            @if (session()->has($type))
                <div
                    data-toast-flash
                    data-type="{{ $type }}"
                    data-message="{{ session($type) }}"
                ></div>
            @endif
        @endforeach
    </div>

</body>
</html>
