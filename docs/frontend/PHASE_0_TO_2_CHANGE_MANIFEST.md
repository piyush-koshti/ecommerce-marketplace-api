# Phase 0–2 Change Manifest

## New files
- `app/Http/Controllers/Storefront/HomeController.php`
- `config/storefront.php`
- `resources/views/layouts/storefront.blade.php`
- `resources/views/storefront/home.blade.php`
- `resources/views/storefront/partials/header.blade.php`
- `resources/views/storefront/partials/footer.blade.php`
- `resources/views/storefront/partials/modal.blade.php`
- `resources/views/storefront/components/product-card.blade.php`
- `docs/frontend/FRONTEND_ARCHITECTURE_AND_API_INTEGRATION_PLAN.md`
- `docs/frontend/FRONTEND_PHASE_0_TO_2_README.md`
- `docs/frontend/PHASE_0_TO_2_CHANGE_MANIFEST.md`
- `tests/Feature/Storefront/HomepageTest.php`

## Modified files
- `routes/web.php` – replaces the default welcome route with the storefront homepage route.
- `resources/css/app.css` – adds the responsive marketplace design system and Tailwind source scanning for Blade templates.
- `resources/js/app.js` – adds mobile navigation, catalogue search suggestions, toast and modal helpers.
- `app/Http/Controllers/Api/V1/Catalog/CatalogController.php` – includes approved product media metadata in the public product listing response.

## Database impact
- No migrations or schema changes.
- No existing API routes removed.
- No authentication, checkout, stock, payment, tax or shipping business rules changed.

## Known scope boundaries
- Product detail page and product-specific route are deferred to Phase 3/4.
- Account, wishlist and cart navigation destinations are placeholders for later phases.
- Best-seller rankings are not fabricated; no verified sales-ranking endpoint was identified.
- Campaign/hero copy is configuration-driven; no CMS/banner administration API exists in this delivery.
