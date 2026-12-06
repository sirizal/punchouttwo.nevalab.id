@extends('layouts.shop')

@section('title', 'Kärcher Professional Indonesia — Solusi Pembersihan Profesional')

@section('description', 'Temukan mesin pembersih profesional Kärcher: high-pressure cleaner, vacuum, floor scrubber, sweeper, dan solusi industri.')

@section('content')
    {{-- Product groups --}}
    <section id="kategori" class="mx-auto max-w-7xl scroll-mt-32 px-4 py-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Product Groups</p>
                <h2 class="mt-2 text-2xl font-bold text-neutral-900 sm:text-3xl">Kategori Produk</h2>
                <p class="mt-2 max-w-2xl text-sm text-neutral-500">
                    Pilih kelompok produk yang sesuai dengan tugas pembersihan Anda.
                </p>
            </div>
            <a href="{{ route('products.index') }}" class="text-sm font-semibold text-neutral-900 underline decoration-brand-400 decoration-2 underline-offset-4 transition hover:decoration-brand-500">
                Lihat semua produk
            </a>
        </div>

        <div class="mt-9 grid grid-cols-2 gap-x-6 gap-y-9 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($categories as $category)
                <a href="{{ route('categories.show', $category) }}" class="group block">
                    <div class="flex aspect-[4/3] items-center justify-center overflow-hidden bg-neutral-50 p-5 ring-1 ring-neutral-200 transition group-hover:ring-brand-400">
                        @if ($category->logo_path && \App\Support\Shop::imageUrl($category->logo_path))
                            <img
                                src="{{ \App\Support\Shop::imageUrl($category->logo_path) }}"
                                alt="{{ $category->name }}"
                                loading="lazy"
                                class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
                            >
                        @else
                            <x-heroicon-m-tag class="h-10 w-10 text-neutral-300" />
                        @endif
                    </div>
                    <h3 class="mt-4 text-center text-sm font-semibold leading-snug text-neutral-900 transition group-hover:text-brand-600">
                        {{ $category->name }}
                    </h3>
                    <p class="mt-1 text-center text-xs text-neutral-400">{{ $category->products_count }} produk</p>
                </a>
            @empty
                <p class="col-span-full py-10 text-center text-sm text-neutral-400">Belum ada kategori.</p>
            @endforelse
        </div>
    </section>

    {{-- Industry solutions --}}
    <section id="layanan" class="mx-auto max-w-7xl scroll-mt-32 px-4 py-14">
        <div class="grid gap-10 lg:grid-cols-[0.9fr_1.1fr]">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Industry Solutions</p>
                <h2 class="mt-2 text-2xl font-bold text-neutral-900 sm:text-3xl">Solusi industri untuk kebutuhan profesional</h2>
                <p class="mt-4 text-sm leading-relaxed text-neutral-600">
                    Menemukan solusi optimal untuk setiap tugas pembersihan adalah faktor ekonomi penting bagi
                    setiap jenis bisnis. Aspek lingkungan juga semakin penting secara global.
                </p>
                <p class="mt-3 text-sm leading-relaxed text-neutral-600">
                    Itulah sebabnya kami menyesuaikan rangkaian produk yang luas secara presisi dengan kebutuhan Anda.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="border border-neutral-200 p-6">
                    <span class="flex h-11 w-11 items-center justify-center bg-brand-400 text-neutral-900">
                        <x-heroicon-m-globe-alt class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-base font-bold text-neutral-900">eco!efficiency</h3>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500">
                        Teknologi yang mengurangi konsumsi energi, air, dan bahan pembersih tanpa mengorbankan hasil.
                    </p>
                </div>

                <div class="border border-neutral-200 p-6">
                    <span class="flex h-11 w-11 items-center justify-center bg-neutral-900 text-brand-400">
                        <x-heroicon-m-check-badge class="h-6 w-6" />
                    </span>
                    <h3 class="mt-4 text-base font-bold text-neutral-900">Blue Competence</h3>
                    <p class="mt-2 text-sm leading-relaxed text-neutral-500">
                        Komitmen pada pengembangan produk yang efisien, ramah lingkungan, dan berkelanjutan.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured products --}}
    @if ($featuredProducts->isNotEmpty())
        <section class="border-t border-neutral-100 bg-neutral-50 py-14">
            <div class="mx-auto max-w-7xl px-4">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Featured</p>
                        <h2 class="mt-2 text-2xl font-bold text-neutral-900 sm:text-3xl">Produk Pilihan</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-neutral-900 underline decoration-brand-400 decoration-2 underline-offset-4 transition hover:decoration-brand-500">
                        Lihat semua produk
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($featuredProducts as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Benefits --}}
    <section class="bg-neutral-900 py-12 text-white">
        <div class="mx-auto grid max-w-7xl grid-cols-1 gap-8 px-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $benefits = [
                    ['icon' => 'shipping', 'title' => 'Pengiriman Cepat', 'desc' => 'Jabodetabek & seluruh Indonesia'],
                    ['icon' => 'cube', 'title' => 'Produk Original', 'desc' => 'Garansi resmi Kärcher'],
                    ['icon' => 'shield', 'title' => 'Kualitas Jerman', 'desc' => 'Teknologi cleaning terpercaya'],
                    ['icon' => 'support', 'title' => 'Dukungan Produk', 'desc' => 'Product advisor siap membantu'],
                ];
            @endphp

            @foreach ($benefits as $benefit)
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center bg-brand-400 text-neutral-900">
                        @if ($benefit['icon'] === 'shipping')
                            <x-heroicon-m-truck class="h-6 w-6" />
                        @elseif ($benefit['icon'] === 'cube')
                            <x-heroicon-m-cube class="h-6 w-6" />
                        @elseif ($benefit['icon'] === 'shield')
                            <x-heroicon-m-shield-check class="h-6 w-6" />
                        @else
                            <x-heroicon-m-lifebuoy class="h-6 w-6" />
                        @endif
                    </span>
                    <div>
                        <p class="font-semibold text-white">{{ $benefit['title'] }}</p>
                        <p class="mt-0.5 text-sm text-neutral-400">{{ $benefit['desc'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Brands --}}
    @if ($brands->isNotEmpty())
        <section class="border-t border-neutral-100 py-14">
            <div class="mx-auto max-w-7xl px-4">
                <p class="text-center text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Brands</p>
                <h2 class="mt-2 text-center text-2xl font-bold text-neutral-900 sm:text-3xl">Brand Unggulan</h2>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-x-10 gap-y-6">
                    @foreach ($brands as $brand)
                        <div class="flex items-center gap-2 text-neutral-500 transition hover:text-neutral-900">
                            @if ($brand->logo_path)
                                <img src="{{ \App\Support\Shop::imageUrl($brand->logo_path) }}" alt="{{ $brand->name }}" class="h-8 w-auto">
                            @else
                                <span class="text-lg font-black uppercase tracking-tight">{{ $brand->name }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
