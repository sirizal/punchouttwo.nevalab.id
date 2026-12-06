<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class Cart
{
    protected const KEY = 'cart';

    /**
     * Session key used while a Coupa PunchOut session is active. Keeping the
     * carts separate guarantees public and PunchOut baskets never mix.
     */
    protected const PUNCHOUT_KEY = 'punchout_cart';

    public static function key(): string
    {
        return Session::has('punchout_session_id') ? self::PUNCHOUT_KEY : self::KEY;
    }

    /**
     * @return array<int, int>
     */
    public static function raw(): array
    {
        return Session::get(self::key(), []);
    }

    public static function add(int $productId, int $quantity = 1): void
    {
        $cart = self::raw();
        $cart[$productId] = ($cart[$productId] ?? 0) + max(1, $quantity);
        Session::put(self::key(), $cart);
    }

    public static function update(int $productId, int $quantity): void
    {
        $cart = self::raw();

        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }

        Session::put(self::key(), $cart);
    }

    public static function remove(int $productId): void
    {
        $cart = self::raw();
        unset($cart[$productId]);
        Session::put(self::key(), $cart);
    }

    public static function clear(): void
    {
        Session::forget(self::key());
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    public static function isEmpty(): bool
    {
        return self::raw() === [];
    }

    /**
     * @return Collection<int, array{product: Product, quantity: int, line_total: float}>
     */
    public static function items(): Collection
    {
        $cart = self::raw();

        if ($cart === []) {
            return collect();
        }

        $products = Product::query()
            ->with(['brand', 'unit', 'category.parent.parent.parent'])
            ->whereIn('id', array_keys($cart))
            ->get()
            ->keyBy('id');

        return collect($cart)
            ->map(function (int $quantity, int $productId) use ($products): ?array {
                $product = $products->get($productId);

                if (! $product) {
                    return null;
                }

                return [
                    'product' => $product,
                    'quantity' => (int) $quantity,
                    'line_total' => (int) $quantity * (float) $product->selling_price,
                ];
            })
            ->filter()
            ->values();
    }

    public static function total(): float
    {
        return (float) self::items()->sum('line_total');
    }
}
