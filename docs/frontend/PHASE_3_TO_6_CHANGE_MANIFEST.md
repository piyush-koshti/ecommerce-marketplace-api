# Phase 3–6 Change Manifest

## Added
- `app/Http/Controllers/Storefront/DiscoveryController.php`
- `resources/views/storefront/catalog/index.blade.php`
- `resources/views/storefront/catalog/show.blade.php`
- `resources/views/storefront/auth/*.blade.php`
- `resources/views/storefront/shopping/*.blade.php`
- `resources/views/storefront/account/index.blade.php`
- `docs/frontend/FRONTEND_PHASE_3_TO_6_README.md`

## Updated
- `app/Http/Controllers/Api/V1/Catalog/CatalogController.php`: public product filters and product detail response.
- `routes/api.php`: public product detail route.
- `routes/web.php`: catalogue, product detail, authentication, account, cart and wishlist pages.
- `resources/views/storefront/partials/header.blade.php`: working catalogue/account/wishlist/cart navigation.
- `resources/views/storefront/components/product-card.blade.php`: product links and add-to-cart action.
- `resources/js/app.js`: API client, authentication, guest-cart token, cart merge, cart/wishlist interactions, detail offer selector.
- `resources/css/app.css`: responsive catalogue/detail/auth/shopping layouts.

## Database
- No migrations added.
- Existing product, offer, inventory, cart and wishlist schema is reused.
- Existing test fix in `tests/Feature/ExampleTest.php` (RefreshDatabase) is retained.
- `resources/js/app.js` does not import the absent `resources/js/bootstrap.js`.
