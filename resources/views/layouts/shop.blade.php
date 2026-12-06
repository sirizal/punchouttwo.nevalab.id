<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Kärcher Professional Indonesia')</title>
        <meta name="description" content="@yield('description', 'Solusi pembersihan profesional Kärcher untuk industri, bisnis, dan kebutuhan rumah tangga.')">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-white text-neutral-900 antialiased">
        @include('components.shop.punchout-banner')
        {{-- Utility bar --}}
        <div class="bg-neutral-900 text-neutral-300">
            <div class="mx-auto flex h-9 max-w-7xl items-center justify-between gap-4 px-4 text-[11px] sm:text-xs">
                <div class="flex items-center gap-5">
                    <span class="flex items-center gap-1.5">
                        <x-heroicon-m-phone class="h-3.5 w-3.5 text-brand-400" />
                        +62 21 8065 7600
                    </span>
                    <span class="hidden items-center gap-1.5 sm:flex">
                        <x-heroicon-m-clock class="h-3.5 w-3.5 text-brand-400" />
                        Senin–Jumat 09.00–17.00 WIB
                    </span>
                </div>
                <div class="flex items-center gap-5">
                    <a href="#kontak" class="hover:text-white">Hubungi Kami</a>
                    <a href="{{ route('filament.products.auth.login') }}" class="font-semibold text-brand-400 hover:text-brand-300">
                        Masuk
                    </a>
                </div>
            </div>
        </div>

        {{-- Header --}}
        <header class="sticky top-0 z-40 border-b border-neutral-200 bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-3.5 sm:gap-6">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2" aria-label="Kärcher Professional Indonesia">
                    <span class="flex h-10 items-center bg-brand-400 px-2.5">
                        <span class="text-[15px] font-black uppercase tracking-tight text-neutral-900">Kärcher</span>
                    </span>
                    <span class="hidden text-[10px] font-semibold uppercase tracking-[0.28em] text-neutral-500 sm:block">
                        Professional
                    </span>
                </a>

                <form action="{{ route('search') }}" method="GET" class="hidden flex-1 items-stretch md:flex" role="search">
                    <label for="header-search" class="sr-only">Cari produk</label>
                    <input
                        id="header-search"
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari produk, SKU, atau kategori…"
                        class="w-full border border-r-0 border-neutral-300 bg-neutral-50 px-4 py-2.5 text-sm outline-none transition focus:border-neutral-900 focus:bg-white"
                    >
                    <button type="submit" class="flex items-center gap-2 bg-brand-400 px-5 text-sm font-semibold text-neutral-900 transition hover:bg-brand-300" aria-label="Cari">
                        <x-heroicon-m-magnifying-glass class="h-4 w-4" />
                        <span class="hidden lg:inline">Cari</span>
                    </button>
                </form>

                <a href="{{ route('cart.index') }}" class="relative ml-auto flex shrink-0 items-center gap-2 border border-neutral-300 px-3.5 py-2.5 text-sm font-medium text-neutral-800 transition hover:border-neutral-900 md:ml-0">
                    <x-heroicon-m-shopping-cart class="h-5 w-5" />
                    <span class="hidden lg:inline">Keranjang</span>
                    <span class="absolute -right-2 -top-2 flex h-5 min-w-5 items-center justify-center rounded-full bg-brand-400 px-1 text-[10px] font-bold text-neutral-900 ring-2 ring-white">
                        {{ \App\Support\Cart::count() }}
                    </span>
                </a>
            </div>

            {{-- Mobile search --}}
            <div class="border-t border-neutral-100 px-4 py-2.5 md:hidden">
                <form action="{{ route('search') }}" method="GET" class="flex items-stretch" role="search">
                    <label for="mobile-search" class="sr-only">Cari produk</label>
                    <input
                        id="mobile-search"
                        type="text"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari produk…"
                        class="w-full border border-r-0 border-neutral-300 bg-neutral-50 px-4 py-2 text-sm outline-none focus:border-neutral-900 focus:bg-white"
                    >
                    <button type="submit" class="bg-brand-400 px-4 text-neutral-900" aria-label="Cari">
                        <x-heroicon-m-magnifying-glass class="h-4 w-4" />
                    </button>
                </form>
            </div>

            {{-- Desktop navigation --}}
            <nav class="hidden border-t border-neutral-100 md:block">
                <div class="mx-auto flex max-w-7xl items-center gap-1 px-4">
                    <a href="{{ route('products.index') }}"
                       class="border-b-2 px-4 py-3 text-sm font-semibold transition {{ request()->routeIs('products.*') ? 'border-brand-400 text-neutral-900' : 'border-transparent text-neutral-600 hover:border-brand-400 hover:text-neutral-900' }}">
                        Semua Produk
                    </a>

                    <div class="group relative">
                        <a href="#kategori"
                           class="flex items-center gap-1 border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-neutral-600 transition hover:border-brand-400 hover:text-neutral-900">
                            Kategori Produk
                            <x-heroicon-m-chevron-down class="h-3.5 w-3.5 text-neutral-400" />
                        </a>

                        <div class="invisible absolute left-0 top-full z-50 w-[min(46rem,calc(100vw_-_14rem))] translate-y-1 border border-neutral-200 bg-white opacity-0 shadow-xl transition duration-150 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                            <div class="grid max-h-[70vh] grid-cols-1 gap-x-6 gap-y-5 overflow-y-auto p-6 sm:grid-cols-2">
                                @foreach ($navCategories as $category)
                                    <div>
                                        <a href="{{ route('categories.show', $category) }}"
                                           class="flex items-center gap-2.5 text-sm font-semibold text-neutral-900 transition hover:text-brand-600">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden bg-neutral-50 ring-1 ring-neutral-200">
                                                @if ($category->logo_path && \App\Support\Shop::imageUrl($category->logo_path))
                                                    <img src="{{ \App\Support\Shop::imageUrl($category->logo_path) }}" alt="{{ $category->name }}" class="h-full w-full object-contain p-1">
                                                @else
                                                    <x-heroicon-m-tag class="h-4 w-4 text-neutral-400" />
                                                @endif
                                            </span>
                                            {{ $category->name }}
                                        </a>

                                        @if ($category->children->isNotEmpty())
                                            <ul class="mt-1.5 space-y-1 pl-11">
                                                @foreach ($category->children as $child)
                                                    <li>
                                                        <a href="{{ route('categories.show', $child) }}" class="text-xs text-neutral-500 transition hover:text-neutral-900">
                                                            {{ $child->name }}
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-100 bg-neutral-50 px-6 py-3">
                                <span class="text-xs text-neutral-500">Solusi pembersihan untuk setiap kebutuhan</span>
                                <a href="{{ route('products.index') }}" class="whitespace-nowrap text-xs font-semibold text-neutral-900 underline decoration-brand-400 decoration-2 underline-offset-4 hover:decoration-brand-500">
                                    Lihat semua produk
                                </a>
                            </div>
                        </div>
                    </div>

                    <a href="#layanan" class="border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-neutral-600 transition hover:border-brand-400 hover:text-neutral-900">
                        Layanan
                    </a>
                    <a href="#kontak" class="border-b-2 border-transparent px-4 py-3 text-sm font-semibold text-neutral-600 transition hover:border-brand-400 hover:text-neutral-900">
                        Kontak
                    </a>
                </div>
            </nav>

            {{-- Mobile navigation --}}
            <div class="border-t border-neutral-100 md:hidden">
                <nav class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-4">
                    <a href="{{ route('products.index') }}" class="shrink-0 border-b-2 border-brand-400 px-3 py-2.5 text-sm font-semibold text-neutral-900">
                        Semua Produk
                    </a>
                    @foreach ($navCategories as $category)
                        <a href="{{ route('categories.show', $category) }}" class="shrink-0 whitespace-nowrap border-b-2 border-transparent px-3 py-2.5 text-sm font-medium text-neutral-600 hover:text-neutral-900">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </header>

        <main>
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer id="kontak" class="mt-20 bg-neutral-900 text-neutral-300">
            <div class="mx-auto grid max-w-7xl grid-cols-1 gap-10 px-4 py-14 md:grid-cols-2 lg:grid-cols-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="flex h-9 items-center bg-brand-400 px-2.5">
                            <span class="text-sm font-black uppercase tracking-tight text-neutral-900">Kärcher</span>
                        </span>
                    </div>
                    <p class="mt-4 text-sm leading-relaxed text-neutral-400">
                        Solusi pembersihan profesional dari Kärcher untuk industri, bisnis, dan kebutuhan rumah tangga di seluruh Indonesia.
                    </p>
                    <div class="mt-5 flex items-center gap-3">
                        <span class="text-xs uppercase tracking-widest text-neutral-500">Seit 1935</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Kategori</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($navCategories->take(5) as $category)
                            <li>
                                <a href="{{ route('categories.show', $category) }}" class="text-neutral-400 transition hover:text-white">
                                    {{ $category->name }}
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <a href="{{ route('products.index') }}" class="text-neutral-400 transition hover:text-white">Semua Produk</a>
                        </li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Layanan</h3>
                    <ul class="mt-4 space-y-2 text-sm">
                        <li><a href="{{ route('search') }}" class="text-neutral-400 transition hover:text-white">Pencarian Produk</a></li>
                        <li><a href="{{ route('cart.index') }}" class="text-neutral-400 transition hover:text-white">Keranjang Belanja</a></li>
                        <li><a href="#" class="text-neutral-400 transition hover:text-white">Pengiriman</a></li>
                        <li><a href="#" class="text-neutral-400 transition hover:text-white">Garansi &amp; Servis</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-sm font-semibold uppercase tracking-wider text-white">Kontak</h3>
                    <ul class="mt-4 space-y-3 text-sm text-neutral-400">
                        <li class="flex gap-2.5">
                            <x-heroicon-m-map-pin class="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />
                            <span>Kärcher Center Indonesia<br>Foresta Business Loft 3, Unit 8-9<br>Jl. Boulevard Raya, Tangerang 15331</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <x-heroicon-m-phone class="h-4 w-4 shrink-0 text-brand-400" />
                            <span>+62 21 8065 7600</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <x-heroicon-m-envelope class="h-4 w-4 shrink-0 text-brand-400" />
                            <span>info.id@karcher.com</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-neutral-800">
                <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-5 text-xs text-neutral-500 sm:flex-row sm:items-center sm:justify-between">
                    <span>© {{ date('Y') }} Kärcher. Hak cipta dilindungi.</span>
                    <span>Professional Cleaning Equipment &amp; Accessories</span>
                </div>
            </div>
        </footer>
    </body>
</html>
