@extends('layouts.shop')

@section('title', 'Keranjang Belanja — Kärcher Professional Indonesia')

@section('content')
    <section class="border-b border-neutral-200 bg-neutral-50">
        <div class="mx-auto max-w-7xl px-4 py-10">
            <nav class="flex items-center gap-2 text-xs text-neutral-500">
                <a href="{{ route('home') }}" class="transition hover:text-neutral-900">Beranda</a>
                <span aria-hidden="true">/</span>
                <span class="text-neutral-900">Keranjang</span>
            </nav>

            <h1 class="mt-4 text-3xl font-bold text-neutral-900">Keranjang Belanja</h1>
            <p class="mt-2 text-sm text-neutral-500">Periksa kembali produk pilihan Anda sebelum menyelesaikan pesanan.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if (session('status'))
            <div class="mb-6 border-l-4 border-brand-400 bg-brand-50 px-4 py-3 text-sm font-medium text-neutral-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($items->isEmpty())
            <div class="border border-dashed border-neutral-300 py-24 text-center">
                <x-heroicon-m-shopping-cart class="mx-auto h-12 w-12 text-neutral-300" />
                <p class="mt-4 font-semibold text-neutral-800">Keranjang Anda masih kosong.</p>
                <a href="{{ route('products.index') }}"
                   class="mt-5 inline-flex bg-brand-400 px-5 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                    Mulai belanja
                </a>
            </div>
        @else
            <div class="grid gap-8 lg:grid-cols-[1.6fr_0.4fr] lg:items-start">
                <div class="overflow-x-auto border border-neutral-200">
                    <table class="w-full min-w-[640px] text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-500">
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3 text-right">Harga</th>
                                <th class="px-4 py-3 text-center">Jumlah</th>
                                <th class="px-4 py-3 text-right">Subtotal</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 bg-white">
                            @foreach ($items as $item)
                                <tr>
                                    <td class="px-4 py-4">
                                        <p class="font-semibold text-neutral-900">{{ $item['product']->name }}</p>
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $item['product']->sku }}</p>
                                    </td>
                                    <td class="px-4 py-4 text-right text-neutral-700">
                                        Rp {{ number_format((float) $item['product']->selling_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4">
                                        @if (! $punchoutSession?->isReadOnly())
                                            <form method="POST" action="{{ route('cart.update') }}" class="flex items-center justify-center gap-2">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $item['product']->id }}">
                                                <input type="number" name="quantity" min="1" value="{{ $item['quantity'] }}"
                                                       class="w-16 border border-neutral-300 px-2 py-1.5 text-center text-sm outline-none focus:border-neutral-900">
                                                <button type="submit" class="text-xs font-medium text-neutral-600 underline underline-offset-4 hover:text-neutral-900">Update</button>
                                            </form>
                                        @else
                                            <p class="text-center font-semibold text-neutral-900">{{ $item['quantity'] }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-right font-semibold text-neutral-900">
                                        Rp {{ number_format($item['line_total'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-4 text-right">
                                        @if (! $punchoutSession?->isReadOnly())
                                            <form method="POST" action="{{ route('cart.remove') }}">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $item['product']->id }}">
                                                <button type="submit" class="text-xs font-semibold text-red-600 hover:text-red-700">Hapus</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <aside class="border border-neutral-200 bg-neutral-50 p-6">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Ringkasan</h2>
                    <div class="mt-4 flex items-end justify-between border-b border-neutral-200 pb-4">
                        <span class="text-sm text-neutral-600">Total</span>
                        <span class="text-2xl font-bold text-neutral-900">Rp {{ number_format($total, 0, ',', '.') }}</span>
                    </div>

                    @if ($punchoutSession)
                        <p class="mt-4 text-xs leading-relaxed text-neutral-500">
                            Keranjang ini akan dikembalikan ke Coupa sebagai requisition. Harga dan jumlah dihitung ulang dari katalog Kärcher.
                        </p>

                        <form method="POST" action="{{ route('punchout.return') }}" class="mt-5">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 bg-brand-400 px-5 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                                <x-heroicon-m-arrow-uturn-right class="h-4 w-4" />
                                Kirim ke Coupa
                            </button>
                        </form>

                        <a href="{{ route('products.index') }}" class="mt-3 inline-flex w-full items-center justify-center border border-neutral-300 px-5 py-2.5 text-sm font-medium text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900">
                            Lanjut belanja
                        </a>
                    @else
                        <p class="mt-4 text-xs leading-relaxed text-neutral-500">
                            Hubungi tim kami untuk menyelesaikan pesanan, pembayaran, dan pengiriman.
                        </p>

                        <a href="{{ route('products.index') }}" class="mt-5 inline-flex w-full items-center justify-center bg-brand-400 px-5 py-2.5 text-sm font-bold text-neutral-900 transition hover:bg-brand-300">
                            Lanjut belanja
                        </a>

                        <form method="POST" action="{{ route('cart.clear') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="w-full border border-neutral-300 px-5 py-2.5 text-sm font-medium text-neutral-600 transition hover:border-neutral-900 hover:text-neutral-900">
                                Kosongkan keranjang
                            </button>
                        </form>
                    @endif
                </aside>
            </div>
        @endif
    </div>
@endsection
