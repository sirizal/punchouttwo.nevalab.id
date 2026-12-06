@props(['product'])

<div class="group relative flex flex-col border border-neutral-200 bg-white transition duration-200 hover:border-neutral-900 hover:shadow-sm">
    <a href="{{ route('products.show', $product) }}" class="relative flex aspect-square items-center justify-center overflow-hidden bg-white p-5">
        @php($image = $product->images->first()?->image_path ?? $product->image_path)
        @if ($image && \App\Support\Shop::imageUrl($image))
            <img
                src="{{ \App\Support\Shop::imageUrl($image) }}"
                alt="{{ $product->name }}"
                loading="lazy"
                class="h-full w-full object-contain transition duration-300 group-hover:scale-105"
            >
        @else
            <x-heroicon-m-photo class="h-12 w-12 text-neutral-300" />
        @endif

        @if ($product->quantity_on_hand <= 0)
            <span class="absolute left-0 top-0 bg-neutral-900 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white">
                Habis
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col border-t border-neutral-100 p-4">
        @if ($product->brand)
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-neutral-400">{{ $product->brand->name }}</p>
        @endif

        <a href="{{ route('products.show', $product) }}" class="mt-1 line-clamp-2 text-sm font-semibold leading-snug text-neutral-900 transition hover:text-brand-600">
            {{ $product->name }}
        </a>

        @if ((float) $product->selling_price > 0)
            <p class="mt-2 text-base font-bold text-neutral-900">
                Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}
            </p>
        @else
            <p class="mt-2 text-sm font-semibold text-neutral-500">Harga belum tersedia</p>
        @endif

        <div class="mt-auto flex items-center justify-between pt-3">
            <span class="truncate text-[11px] text-neutral-400">SKU: {{ $product->sku }}</span>
            <a href="{{ route('products.show', $product) }}"
               class="flex h-9 w-9 shrink-0 items-center justify-center bg-brand-400 text-neutral-900 transition hover:bg-brand-300"
               title="Lihat detail">
                <x-heroicon-m-shopping-cart class="h-4 w-4" />
            </a>
        </div>
    </div>
</div>
