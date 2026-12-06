---
paths:
  - app/Support/Cart.php
---

# Support

## Storefront session cart (add/update/remove/badge)
Storefront cart is session-based (App\Support\Cart: session key 'cart' => [product_id => quantity]) — keyed by product, since products are SKUs. Cart::items() returns arrays of {product, quantity, line_total} priced from Product->selling_price. Routes under /cart (cart.index/add/update/remove/clear) via CartController, regular web middleware so forms need @csrf. Add-to-cart forms live on the product detail page (single product, hidden product_id + quantity; only rendered when is_sellable) POSTing to cart.add; success uses flash session('status'). The layouts/shop cart badge renders Cart::count() and links to cart.index. There is no checkout -> order creation in this application. Tailwind: resources/css/app.css should @source resources/views/**/*.blade.php so new view classes compile.
