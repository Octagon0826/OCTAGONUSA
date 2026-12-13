@extends('layouts.app')

@section('title', 'Edit Produk')

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('business.products.index', $activeBusiness->slug) }}"
           class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-blue-600">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Produk
        </a>

        <h1 class="mt-4 text-2xl font-bold text-slate-800">Edit Produk</h1>
        <p class="mt-1 text-sm text-slate-500">
            Perbarui informasi {{ $product->name }}.
        </p>
    </div>

    @include('business.products._form')
</div>
@endsection
