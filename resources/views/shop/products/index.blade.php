@extends('layouts.shop')

@section('title', 'Semua Produk — Kärcher Professional Indonesia')

@section('content')
    <section class="border-b border-neutral-200 bg-neutral-50">
        <div class="mx-auto max-w-7xl px-4 py-10">
            <nav class="flex items-center gap-2 text-xs text-neutral-500">
                <a href="{{ route('home') }}" class="transition hover:text-neutral-900">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-neutral-900">Semua Produk</span>
            </nav>

            <div class="mt-4 flex flex-wrap items-end justify-between gap-6">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Catalog</p>
                    <h1 class="mt-2 text-3xl font-bold text-neutral-900">Semua Produk</h1>
                    <p class="mt-2 text-sm text-neutral-500">{{ $products->total() }} produk tersedia</p>
                </div>

                <div class="flex items-center gap-2 text-sm">
                    <span class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Brand:</span>
                    <div class="flex flex-wrap gap-1.5">
                        <a href="{{ route('products.index', request()->except('brand')) }}"
                           class="border px-3 py-1.5 text-xs font-semibold transition {{ request()->missing('brand') ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-neutral-300 text-neutral-700 hover:border-neutral-900' }}">
                            Semua
                        </a>
                        @foreach ($brands as $brand)
                            <a href="{{ route('products.index', ['brand' => $brand->slug] + request()->except(['brand', 'page'])) }}"
                               class="border px-3 py-1.5 text-xs font-semibold transition {{ request('brand') === $brand->slug ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-neutral-300 text-neutral-700 hover:border-neutral-900' }}">
                                {{ $brand->name }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if ($products->isEmpty())
            <div class="border border-dashed border-neutral-300 py-24 text-center">
                <x-heroicon-m-magnifying-glass class="mx-auto h-12 w-12 text-neutral-300" />
                <p class="mt-4 font-semibold text-neutral-800">Tidak ada produk ditemukan.</p>
                <p class="mt-1 text-sm text-neutral-500">Coba ubah kata kunci atau filter brand Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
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
