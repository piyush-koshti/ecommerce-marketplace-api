# Frontend Phase 0–2 Delivery

This patch is built on the newly uploaded `ecommerce-marketplace-api.zip`.

## Included
- Phase 0: architecture and API integration plan.
- Phase 1: responsive design system, shared Blade layout, header/navigation, footer, product card, toast and modal foundations.
- Phase 2: dynamic homepage categories, brands, eligible products, new arrivals, search suggestions, query search and category selection.
- Catalogue API now includes product media metadata.

## Apply
1. Back up or commit your current working tree.
2. Extract this archive into the Laravel project root, preserving the folder structure.
3. Review the changed `routes/web.php`, `resources/css/app.css`, `resources/js/app.js`, and `CatalogController.php`.
4. Run:

```bash
npm install
npm run build
php artisan optimize:clear
php artisan storage:link
php artisan test --filter=HomepageTest
php artisan route:list --path=/
php artisan serve
```

Open `http://127.0.0.1:8000`.

`storage:link` may report that the link already exists; that is fine if `public/storage` points to `storage/app/public`.

## Notes
- No database migration is added.
- No existing API route is removed.
- Search suggestions use `GET /api/v1/catalog/products?q=...`.
- Product prices are read from eligible active seller offers. The browser does not calculate checkout totals.
- Product details, authentication, cart/wishlist pages and checkout are not part of this delivery.
- Best-seller ranking is omitted because no verified sales ranking was found in the current public catalogue API.
- Verify the build and tests in your Laragon environment before committing.
