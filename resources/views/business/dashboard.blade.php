@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard')

@section('content')

<div class="welcome-row">
    <div>
        <p class="eyebrow">OVERVIEW BISNIS</p>
        <h1 class="welcome-title">Selamat datang di OCTAGONUSA!</h1>
        <p class="welcome-description">
            Pantau dan kelola aktivitas bisnis kamu dari satu tempat.
        </p>
    </div>

    <div class="date-chip">
        <i data-lucide="calendar-days"></i>
        {{ now()->translatedFormat('l, d F Y') }}
    </div>
</div>

{{-- RINGKASAN BISNIS --}}
<div class="section-heading">
    <h2>Ringkasan Bisnis</h2>
    <span>Data aktual · {{ $activeBusiness->name }}</span>
</div>

<div class="stats-grid">

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Penjualan Hari Ini</span>
            <div class="stat-icon">
                <i data-lucide="wallet"></i>
            </div>
        </div>

        <div class="stat-value">
            Rp {{ number_format($dashboardStats['todaySales'], 0, ',', '.') }}
        </div>

        <div class="stat-note">Total transaksi selesai hari ini</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Total Produk</span>
            <div class="stat-icon">
                <i data-lucide="package"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($dashboardStats['totalProducts'], 0, ',', '.') }}
        </div>

        <div class="stat-note">Produk yang terdaftar</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Transaksi Hari Ini</span>
            <div class="stat-icon">
                <i data-lucide="receipt-text"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($dashboardStats['todayTransactions'], 0, ',', '.') }}
        </div>

        <div class="stat-note">Transaksi yang selesai hari ini</div>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-label">Stok Perlu Dicek</span>
            <div class="stat-icon">
                <i data-lucide="alert-circle"></i>
            </div>
        </div>

        <div class="stat-value">
            {{ number_format($dashboardStats['lowStockProducts'], 0, ',', '.') }}
        </div>

        <div class="stat-note">Produk mencapai batas stok minimum</div>
    </article>

</div>

{{-- AKTIVITAS BISNIS --}}
<div class="section-heading">
    <h2>Aktivitas Bisnis</h2>
    <span>Ringkasan operasional</span>
</div>

<div class="dashboard-grid">

    {{-- GRAFIK PENJUALAN --}}
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Ringkasan Penjualan</h3>
                <p>Penjualan selama 7 hari terakhir</p>
            </div>

            <span class="period-select">7 hari terakhir</span>
        </div>

        <div class="chart-placeholder" aria-label="Grafik penjualan mingguan">

            @foreach ($salesChart as $day)
                <div class="chart-column">

                    <div
                        class="chart-bar {{ $day['date'] === now()->toDateString() ? 'highlight' : '' }}"
                        style="height: {{ $day['height'] }}%;"
                        title="Rp {{ number_format($day['total'], 0, ',', '.') }}"
                    ></div>

                    <span>{{ $day['label'] }}</span>
                </div>
            @endforeach

        </div>
    </section>

    {{-- AKTIVITAS TERBARU --}}
    <section class="panel">
        <div class="panel-heading">
            <div>
                <h3>Aktivitas Terbaru</h3>
                <p>Aktivitas yang tercatat dalam bisnis</p>
            </div>
        </div>

        <div class="activity-list">

            @forelse ($recentActivities as $activity)
                <div class="activity-item">

                    <div class="activity-icon">
                        <i data-lucide="activity"></i>
                    </div>

                    <div class="activity-text">
                        <strong>
                            {{ $activity->description ?: ucfirst(str_replace('_', ' ', $activity->action)) }}
                        </strong>

                        <small>
                            {{ $activity->user?->name ?? 'Sistem' }}
                            ·
                            {{ $activity->created_at?->diffForHumans() ?? '-' }}
                        </small>
                    </div>

                </div>
            @empty
                <div class="activity-item">
                    <div class="activity-icon">
                        <i data-lucide="info"></i>
                    </div>

                    <div class="activity-text">
                        <strong>Belum ada aktivitas</strong>
                        <small>Aktivitas bisnis akan muncul di sini.</small>
                    </div>
                </div>
            @endforelse

        </div>
    </section>

</div>

{{-- PRODUK TERLARIS --}}
<div class="section-heading">
    <h2>Produk Terlaris</h2>
    <span>30 hari terakhir</span>
</div>

<section class="panel">

    <div class="panel-heading">
        <div>
            <h3>Daftar Produk Terlaris</h3>
            <p>Produk berdasarkan jumlah yang terjual</p>
        </div>
    </div>

    <div style="overflow-x: auto;">
        <table class="product-list">

            <thead>
                <tr>
                    <th>PRODUK</th>
                    <th>SKU</th>
                    <th>TERJUAL</th>
                    <th>STATUS</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($bestSellingProducts as $product)
                    <tr>
                        <td>
                            {{ $product->product_name }}
                        </td>

                        <td>
                            {{ $product->product_sku ?: '-' }}
                        </td>

                        <td>
                            {{ number_format((float) $product->total_quantity, 3, ',', '.') }}
                            {{ $product->unit ?: 'unit' }}
                        </td>

                        <td>
                            @if ($product->product_status === 'active')
                                <span>Aktif</span>
                            @elseif ($product->product_status === 'inactive')
                                <span>Nonaktif</span>
                            @else
                                <span>Riwayat produk</span>
                            @endif
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="4" style="padding: 28px 10px; text-align: center; color: #99a3b1;">
                            Belum ada transaksi penjualan dalam 30 hari terakhir.
                        </td>
                    </tr>
                @endforelse

            </tbody>

        </table>
    </div>

</section>

@endsection
