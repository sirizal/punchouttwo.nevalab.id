@extends('layouts.shop')

@section('title', $category->name.' — Kärcher Professional Indonesia')

@section('content')
    <section class="relative overflow-hidden bg-neutral-900 text-white">
        <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rotate-12 bg-brand-400/10"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-10">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-neutral-400">
                <a href="{{ route('home') }}" class="transition hover:text-white">Beranda</a>
                @foreach ($ancestors as $ancestor)
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('categories.show', $ancestor) }}" class="transition hover:text-white">{{ $ancestor->name }}</a>
                @endforeach
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $category->name }}</span>
            </nav>

            <div class="mt-6 flex flex-wrap items-center gap-6">
                @if ($category->logo_path && \App\Support\Shop::imageUrl($category->logo_path))
                    <span class="flex h-24 w-24 shrink-0 items-center justify-center bg-white p-2">
                        <img src="{{ \App\Support\Shop::imageUrl($category->logo_path) }}" alt="{{ $category->name }}" class="h-full w-full object-contain">
                    </span>
                @endif

                <div class="min-w-0">
                    <h1 class="text-3xl font-bold sm:text-4xl">{{ $category->name }}</h1>
                    @if ($category->description)
                        <p class="mt-3 max-w-3xl text-sm leading-relaxed text-neutral-300">{{ $category->description }}</p>
                    @endif
                    <p class="mt-4 text-xs font-semibold uppercase tracking-[0.18em] text-brand-400">
                        {{ $products->total() }} produk
                        @if ($category->children->isNotEmpty())
                            · {{ $category->children->count() }} kelompok produk
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>

    @php
        $hasRichChildren = $category->children->contains(
            fn ($child) => filled($child->logo_path) || filled($child->description)
        );
    @endphp

    @if ($category->children->isNotEmpty())
        <section class="border-b border-neutral-100 py-12">
            <div class="mx-auto max-w-7xl px-4">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Product Groups</p>
                        <h2 class="mt-2 text-2xl font-bold text-neutral-900 sm:text-3xl">Kelompok Produk</h2>
                    </div>
                    <p class="max-w-md text-sm text-neutral-500">
                        Pilih kelompok produk yang sesuai dengan tugas pembersihan Anda.
                    </p>
                </div>

                @if ($hasRichChildren)
                    <div class="mt-8 grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($category->children as $child)
                            <article class="flex flex-col border border-neutral-200 bg-white transition hover:border-neutral-900">
                                <a href="{{ route('categories.show', $child) }}" class="flex aspect-[16/10] items-center justify-center overflow-hidden bg-neutral-50">
                                    @if ($child->logo_path && \App\Support\Shop::imageUrl($child->logo_path))
                                        <img
                                            src="{{ \App\Support\Shop::imageUrl($child->logo_path) }}"
                                            alt="{{ $child->name }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition duration-300 hover:scale-105"
                                        >
                                    @else
                                        <x-heroicon-m-tag class="h-10 w-10 text-neutral-300" />
                                    @endif
                                </a>

                                <div class="flex flex-1 flex-col p-5">
                                    <h3 class="text-base font-bold leading-snug text-neutral-900">
                                        <a href="{{ route('categories.show', $child) }}" class="transition hover:text-brand-600">
                                            {{ $child->name }}
                                        </a>
                                    </h3>

                                    @if ($child->description)
                                        <p class="mt-2 text-sm leading-relaxed text-neutral-500">{{ $child->description }}</p>
                                    @endif

                                    <p class="mt-2 text-xs text-neutral-400">{{ $child->products_count }} produk</p>

                                    @if ($child->children->isNotEmpty())
                                        <ul class="mt-4 space-y-1.5 border-t border-neutral-100 pt-4">
                                            @foreach ($child->children as $subgroup)
                                                <li>
                                                    <a href="{{ route('categories.show', $subgroup) }}" class="group/link flex items-start gap-2 text-sm text-neutral-600 transition hover:text-neutral-900">
                                                        <x-heroicon-m-arrow-right class="mt-0.5 h-3.5 w-3.5 shrink-0 text-brand-500 transition group-hover/link:translate-x-0.5" />
                                                        {{ $subgroup->name }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <a href="{{ route('categories.show', $child) }}" class="mt-auto inline-flex items-center gap-2 pt-5 text-[11px] font-bold uppercase tracking-wide text-neutral-900 underline decoration-brand-400 decoration-2 underline-offset-4 transition hover:decoration-brand-500">
                                        Lihat selengkapnya
                                        <x-heroicon-m-arrow-right class="h-3.5 w-3.5" />
                                    </a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($category->children as $child)
                            <a href="{{ route('categories.show', $child) }}" class="group flex items-center justify-between gap-4 border border-neutral-200 bg-white px-5 py-4 transition hover:border-neutral-900">
                                <span class="flex items-center gap-3">
                                    <x-heroicon-m-arrow-right class="h-4 w-4 shrink-0 text-brand-500 transition group-hover:translate-x-0.5" />
                                    <span class="text-sm font-semibold text-neutral-900">{{ $child->name }}</span>
                                </span>
                                <span class="shrink-0 text-xs text-neutral-400">{{ $child->products_count }} produk</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if ($products->isNotEmpty() || $category->children->isEmpty())
        <div class="mx-auto max-w-7xl px-4 py-10">
            @if ($products->isNotEmpty())
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">Products</p>
                        <h2 class="mt-2 text-2xl font-bold text-neutral-900 sm:text-3xl">Produk</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-neutral-900 underline decoration-brand-400 decoration-2 underline-offset-4 transition hover:decoration-brand-500">
                        Lihat semua produk
                    </a>
                </div>

                <div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($products as $product)
                        <x-shop.product-card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-12">
                    {{ $products->links() }}
                </div>
            @else
                <div class="border border-dashed border-neutral-300 py-24 text-center">
                    <x-heroicon-m-tag class="mx-auto h-12 w-12 text-neutral-300" />
                    <p class="mt-4 font-semibold text-neutral-800">Belum ada produk pada kategori ini.</p>
                    <a href="{{ route('products.index') }}" class="mt-4 inline-flex bg-brand-400 px-5 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                        Lihat semua produk
                    </a>
                </div>
            @endif
        </div>
    @endif
@endsection
