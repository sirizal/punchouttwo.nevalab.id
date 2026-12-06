@extends('layouts.shop')

@section('title', $product->name.' — Kärcher Professional Indonesia')

@section('content')
    @php
        $gallery = $product->images->pluck('image_path')->all();

        if ($product->image_path && ! in_array($product->image_path, $gallery, true)) {
            $gallery[] = $product->image_path;
        }

        $mainImage = $gallery[0] ?? null;
        $specs = collect([
            'Model' => $product->model_number,
            'Ukuran' => $product->size,
            'Warna' => $product->color,
        ])->filter()->all();
        $inStock = (int) $product->quantity_on_hand > 0;
    @endphp

    <div class="border-b border-neutral-200 bg-neutral-50">
        <div class="mx-auto max-w-7xl px-4 py-5">
            <nav class="flex flex-wrap items-center gap-2 text-xs text-neutral-500">
                <a href="{{ route('home') }}" class="transition hover:text-neutral-900">Beranda</a>
                <span aria-hidden="true">/</span>
                @if ($product->category)
                    <a href="{{ route('categories.show', $product->category) }}" class="transition hover:text-neutral-900">{{ $product->category->name }}</a>
                    <span aria-hidden="true">/</span>
                @endif
                <span class="text-neutral-900">{{ Str::limit($product->name, 50) }}</span>
            </nav>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if (session('status'))
            <div class="mb-6 flex flex-wrap items-center gap-2 border-l-4 border-brand-400 bg-brand-50 px-4 py-3 text-sm font-medium text-neutral-800">
                {{ session('status') }}
                <a href="{{ route('cart.index') }}" class="underline decoration-brand-500 underline-offset-4 hover:text-brand-700">Lihat keranjang</a>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] lg:gap-16">
            {{-- Gallery --}}
            <div>
                <div class="flex aspect-square items-center justify-center overflow-hidden border border-neutral-200 bg-white p-8">
                    @if ($mainImage && \App\Support\Shop::imageUrl($mainImage))
                        <img src="{{ \App\Support\Shop::imageUrl($mainImage) }}" alt="{{ $product->name }}" class="h-full w-full object-contain">
                    @else
                        <x-heroicon-m-photo class="h-16 w-16 text-neutral-300" />
                    @endif
                </div>

                @if (count($gallery) > 1)
                    <div class="mt-3 flex gap-3 overflow-x-auto">
                        @foreach ($gallery as $image)
                            <img src="{{ \App\Support\Shop::imageUrl($image) }}" alt="{{ $product->name }}"
                                 class="h-20 w-20 shrink-0 cursor-pointer border border-neutral-200 bg-white object-contain p-1 transition hover:border-neutral-900">
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Details --}}
            <div>
                @if ($product->brand)
                    <p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600">{{ $product->brand->name }}</p>
                @endif

                <h1 class="mt-2 text-2xl font-bold leading-tight text-neutral-900 sm:text-3xl">{{ $product->name }}</h1>

                <div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-neutral-500">
                    <span>SKU: <span class="font-semibold text-neutral-800">{{ $product->sku }}</span></span>
                    @if ($product->customer_sku)
                        <span>Customer SKU: <span class="font-semibold text-neutral-800">{{ $product->customer_sku }}</span></span>
                    @endif
                    @if ($product->unit)
                        <span>Unit: <span class="font-semibold text-neutral-800">{{ $product->unit->symbol ?: $product->unit->name }}</span></span>
                    @endif
                </div>

                @if ((float) $product->selling_price > 0)
                    <p class="mt-6 text-3xl font-bold text-neutral-900">
                        Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}
                        @if ($product->list_price && (float) $product->list_price > (float) $product->selling_price)
                            <span class="ml-2 text-base font-normal text-neutral-400 line-through">Rp {{ number_format((float) $product->list_price, 0, ',', '.') }}</span>
                        @endif
                    </p>
                @else
                    <p class="mt-6 text-base font-semibold text-neutral-500">
                        Harga belum tersedia — hubungi kami untuk penawaran.
                    </p>
                @endif

                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    @if ($inStock)
                        <span class="bg-green-50 px-2.5 py-1 font-semibold text-green-700">Ready · {{ $product->quantity_on_hand }} tersedia</span>
                    @else
                        <span class="bg-red-50 px-2.5 py-1 font-semibold text-red-700">Habis</span>
                        @if ($product->leadtime)
                            <span class="text-neutral-500">Lead time {{ $product->leadtime }} hari</span>
                        @endif
                    @endif
                    @if ($product->supply_city)
                        <span class="text-neutral-500">Kota supply: {{ $product->supply_city }}</span>
                    @endif
                </div>

                @if (! $punchoutSession?->isReadOnly() && (! $punchoutSession || $product->isPunchOutEligible()))
                    <form method="POST" action="{{ route('cart.add') }}" class="mt-7 flex flex-wrap items-stretch gap-3 border-t border-neutral-200 pt-6">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <label for="quantity" class="sr-only">Jumlah</label>
                        <input id="quantity" type="number" name="quantity" min="1" value="1"
                               class="w-24 border border-neutral-300 px-3 py-2.5 text-center text-sm outline-none focus:border-neutral-900">
                        <button type="submit"
                                class="flex items-center gap-2 bg-brand-400 px-6 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                            <x-heroicon-m-shopping-cart class="h-4 w-4" />
                            Tambah ke Keranjang
                        </button>
                    </form>
                @elseif ($punchoutSession && ! $punchoutSession->isReadOnly() && ! $product->isPunchOutEligible())
                    <div class="mt-7 border-t border-neutral-200 pt-6">
                        <p class="bg-neutral-100 px-4 py-3 text-sm text-neutral-600">
                            Produk ini belum dapat dipesan melalui Coupa: {{ $product->punchOutIneligibilityReason() }}
                        </p>
                    </div>
                @endif

                {{-- Description --}}
                @if ($product->description)
                    <div class="mt-8">
                        <h2 class="text-lg font-bold text-neutral-900">Deskripsi Produk</h2>
                        <div class="prose mt-3 max-w-none text-sm leading-relaxed text-neutral-600">
                            {{ $product->description }}
                        </div>
                    </div>
                @endif

                {{-- Specifications --}}
                @php($allSpecs = array_merge($specs, $product->metadata ?? []))
                @if (! empty($allSpecs))
                    <div class="mt-8">
                        <h2 class="text-lg font-bold text-neutral-900">Spesifikasi</h2>
                        <dl class="mt-3 divide-y divide-neutral-100 border border-neutral-200">
                            @foreach ($allSpecs as $key => $value)
                                <div class="flex justify-between gap-6 px-4 py-3 text-sm">
                                    <dt class="text-neutral-500">{{ Str::title(str_replace('_', ' ', (string) $key)) }}</dt>
                                    <dd class="text-right font-semibold text-neutral-900">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
