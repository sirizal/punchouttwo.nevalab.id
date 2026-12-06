<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use App\Support\Coupa\PunchOutContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        return view('shop.cart', [
            'items' => Cart::items(),
            'total' => Cart::total(),
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:9999'],
        ]);

        $product = Product::query()->findOrFail((int) $data['product_id']);

        if (app(PunchOutContext::class)->isActive() && ! $product->isPunchOutEligible()) {
            return back()->withErrors([
                'product_id' => 'Produk ini belum dapat dipesan melalui Coupa: '.$product->punchOutIneligibilityReason(),
            ]);
        }

        Cart::add((int) $data['product_id'], (int) ($data['quantity'] ?? 1));

        return back()->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        Cart::update((int) $data['product_id'], (int) $data['quantity']);

        return redirect()->route('cart.index')->with('status', 'Keranjang diperbarui.');
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        Cart::remove((int) $data['product_id']);

        return redirect()->route('cart.index')->with('status', 'Item dihapus dari keranjang.');
    }

    public function clear(): RedirectResponse
    {
        Cart::clear();

        return redirect()->route('cart.index')->with('status', 'Keranjang dikosongkan.');
    }
}
