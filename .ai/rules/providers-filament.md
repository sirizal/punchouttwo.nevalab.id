---
paths:
  - app/Providers/Filament/ProductsPanelProvider.php
---

# Providers Filament

## Products panel id vs path (/catalog) collision with storefront
The catalog panel has id 'products' but path '/catalog' because the public storefront route '/products' (ShopController) occupies that path — a Filament panel at /products would be shadowed by the web route. Panel is open to any authenticated user (User::canAccessPanel returns true). Resources live at app/Filament/Products/Resources/{Brands,Categories,Products,Units} with namespace App\Filament\Products\Resources. Test product resource pages with filament()->setCurrentPanel('products').
