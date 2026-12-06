<?php

use App\Models\Product;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->product = Product::factory()->create([
        'status' => 'active',
        'slug' => 'demo-product',
        'sku' => 'VAR-001',
        'selling_price' => 50000,
        'is_sellable' => true,
    ]);
});

it('renders the add-to-cart form on the product page', function () {
    get('/products/demo-product')
        ->assertOk()
        ->assertSee('Tambah ke Keranjang')
        ->assertSee('cart/add');
});

it('adds a product to the cart', function () {
    post('/cart/add', ['product_id' => $this->product->id, 'quantity' => 3])
        ->assertRedirect();

    expect(Cart::count())->toBe(3)
        ->and(Cart::items())->toHaveCount(1)
        ->and((float) Cart::total())->toBe(150000.0);
});

it('accumulates quantity when the same product is added twice', function () {
    post('/cart/add', ['product_id' => $this->product->id, 'quantity' => 2]);
    post('/cart/add', ['product_id' => $this->product->id, 'quantity' => 1]);

    expect(Cart::count())->toBe(3);
});

it('rejects an unknown product', function () {
    post('/cart/add', ['product_id' => 999999, 'quantity' => 1])
        ->assertSessionHasErrors('product_id');
});

it('renders the cart page with items and total', function () {
    Cart::add($this->product->id, 2);

    get('/cart')
        ->assertOk()
        ->assertSee('VAR-001')
        ->assertSee('Rp 100.000');
});

it('updates and removes a cart line', function () {
    Cart::add($this->product->id, 2);

    post('/cart/update', ['product_id' => $this->product->id, 'quantity' => 5])->assertRedirect();
    expect(Cart::count())->toBe(5);

    post('/cart/remove', ['product_id' => $this->product->id])->assertRedirect();
    expect(Cart::isEmpty())->toBeTrue();
});

it('clears the cart', function () {
    Cart::add($this->product->id, 2);

    post('/cart/clear')->assertRedirect();

    expect(Cart::isEmpty())->toBeTrue();
});
