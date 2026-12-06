@extends('layouts.shop')

@section('title', 'Pencarian — Kärcher Professional Indonesia')

@section('content')
    <section class="border-b border-neutral-200 bg-neutral-50">
        <div class="mx-auto max-w-7xl px-4 py-10">
            <nav class="flex items-center gap-2 text-xs text-neutral-500">
                <a href="{{ route('home') }}" class="transition hover:text-neutral-900">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-neutral-900">Pencarian</span>
            </nav>

            <h1 class="mt-4 text-3xl font-bold text-neutral-900">Pencarian Produk</h1>

            <form action="{{ route('search') }}" method="GET" class="mt-5 flex max-w-2xl items-stretch" role="search">
                <label for="search-q" class="sr-only">Cari produk</label>
                <input
                    id="search-q"
                    type="text"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Cari nama produk, SKU, atau deskripsi…"
                    class="w-full border border-r-0 border-neutral-300 bg-white px-4 py-2.5 text-sm outline-none focus:border-neutral-900"
                >
                <button type="submit" class="flex items-center gap-2 bg-brand-400 px-5 text-sm font-semibold text-neutral-900 transition hover:bg-brand-300">
                    <x-heroicon-m-magnifying-glass class="h-4 w-4" />
                    Cari
                </button>
            </form>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if ($q === '')
            <div class="border border-dashed border-neutral-300 py-24 text-center">
                <x-heroicon-m-magnifying-glass class="mx-auto h-12 w-12 text-neutral-300" />
                <p class="mt-4 font-semibold text-neutral-800">Masukkan kata kunci untuk mencari produk.</p>
            </div>
        @elseif ($products->isEmpty())
            <div class="border border-dashed border-neutral-300 py-24 text-center">
                <x-heroicon-m-magnifying-glass class="mx-auto h-12 w-12 text-neutral-300" />
                <p class="mt-4 font-semibold text-neutral-800">Tidak ada hasil untuk “<span class="text-brand-700">{{ $q }}</span>”.</p>
                <p class="mt-1 text-sm text-neutral-500">Coba kata kunci lain atau telusuri seluruh produk.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-flex bg-brand-400 px-5 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                    Lihat semua produk
                </a>
            </div>
        @else
            <p class="text-sm text-neutral-500">
                {{ $products->total() }} hasil untuk “<span class="font-semibold text-neutral-900">{{ $q }}</span>”
            </p>

            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)
                    <x-shop.product-card :product="$product" />
                @endforeach
            </div>

            <div class="mt-12">
                {{ $products->links() }}
            </div>
        @endif
    </div>
@endsection
