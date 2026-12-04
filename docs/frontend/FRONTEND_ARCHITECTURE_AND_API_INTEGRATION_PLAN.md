# Ecommerce Marketplace – Frontend Architecture & API Integration Plan

**Baseline inspected:** `ecommerce-marketplace-api.zip` uploaded on 3 December 2026  
**Frontend stack:** Laravel 13, Blade, JavaScript ES modules, Vite 8, Tailwind CSS 4  
**Scope in this delivery:** Phase 0 architecture, Phase 1 design foundation, Phase 2 customer homepage/navigation

## 1. Architecture decisions

- Keep the customer storefront inside the existing Laravel application.
- Use Blade for server-rendered pages and reusable partials.
- Use JavaScript ES modules for progressive enhancement and asynchronous interactions.
- Keep Vite and Tailwind CSS 4 already configured by the project.
- Keep the existing `/api/v1` API namespace and response envelope.
- Read catalogue data from the existing marketplace database/API; do not hardcode products, prices, seller availability, or stock.
- Do not introduce a second frontend application, a new database, or a new authentication package in this phase.
- Keep customer account, cart, wishlist and checkout links as future-phase entry points until their pages and session strategy are implemented.

## 2. Proposed frontend structure

```text
app/
  Http/
    Controllers/
      Storefront/
        HomeController.php
resources/
  css/
    app.css
  js/
    app.js
  views/
    layouts/
      storefront.blade.php
    storefront/
      home.blade.php
      components/
        product-card.blade.php
      partials/
        header.blade.php
        footer.blade.php
        modal.blade.php
config/
  storefront.php
routes/
  web.php
docs/
  frontend/
    FRONTEND_ARCHITECTURE_AND_API_INTEGRATION_PLAN.md
```

## 3. Existing API contract verified from source

All API routes below use `/api/v1` and the standard response shape:

```json
{
  "data": {},
  "meta": {
    "request_id": "..."
  }
}
```

| Purpose | Existing endpoint | Authentication |
|---|---|---|
| API health | `GET /api/v1/health` | Public |
| Active categories | `GET /api/v1/catalog/categories` | Public |
| Active brands | `GET /api/v1/catalog/brands` | Public |
| Approved/available products | `GET /api/v1/catalog/products` | Public |
| Category filter attributes | `GET /api/v1/catalog/categories/{category}/attributes` | Public |
| Registration | `POST /api/v1/auth/register` | Public |
| Login | `POST /api/v1/auth/login` | Public |
| Guest/customer cart | `GET /api/v1/cart` | Public route; guest token/customer identity handled by API |
| Add cart item | `POST /api/v1/cart/items` | Public route |
| Wishlist | `GET /api/v1/wishlist` | Sanctum |
| Customer profile | `GET /api/v1/customer/profile` | Sanctum |
| Customer addresses | `GET/POST /api/v1/customer/addresses` | Sanctum |
| Checkout quote | `POST /api/v1/checkout/quote` | Sanctum |
| Place checkout | `POST /api/v1/checkout/{checkout}/place` | Sanctum |
| Customer orders | `GET /api/v1/orders` | Sanctum |
| Notifications | `GET /api/v1/notifications` | Sanctum |

### Catalogue query parameters verified

`GET /api/v1/catalog/products` currently supports:
- `q` – matches product name or description.
- `category_id` – filters by category.
- `brand_id` – filters by brand.
- `per_page` – page size, clamped between 1 and 50 by the controller.

The API only returns approved products with active variants, active offers from approved sellers, and inventory where available quantity is positive.

The catalogue response now eager-loads product media metadata (`disk`, `path`, `mime_type`, `alt_text`, `sort_order`) so clients can render product images. A public product-detail endpoint is not present in the inspected API routes and remains a later backend dependency.

## 4. Phase 1 design system

- Brand palette: forest green, warm off-white, muted sage, neutral text.
- Typography: existing Instrument Sans font configuration.
- Shared elements: header, search field, navigation, footer, product card, buttons, empty state, toast region and modal shell.
- Accessibility: semantic landmarks, skip link, labels, visible focus behavior, reduced-motion handling and keyboard dismiss for modal.
- Responsive breakpoints: desktop, tablet and mobile.
- Avoid third-party UI libraries in this foundation to keep the current Vite dependency footprint small.

## 5. Phase 2 homepage data strategy

| Homepage area | Source |
|---|---|
| Main navigation categories | Active top-level `categories` rows |
| Category tiles | Active top-level categories and active child count |
| Brand strip | Active `brands` rows |
| Featured finds | Approved products with active offers and available inventory |
| New arrivals | Same eligibility rules, ordered by product creation time |
| Product images | Product media stored on its configured filesystem disk |
| Price | Minimum price among the eligible active offers loaded for the product |
| Hero and campaign copy | `config/storefront.php` presentation configuration |

### Deliberate omissions

- No "best seller" label is shown because a verified sales-ranking metric is not available in the current public catalogue contract.
- No fake reviews, ratings, discounts, stock counts, or delivery promises are displayed.
- Promotional banner copy is configuration-driven static content until a CMS/banner management API exists.
- Product cards are not linked to a non-existent product detail route; product detail navigation is part of the next catalogue phase.
- Account, wishlist and cart navigation items are clearly treated as upcoming frontend work until those pages are delivered.

## 6. API integration rules

1. Never trust browser-supplied price, tax, discount, stock, seller ID, or order totals.
2. Use the backend checkout quote as the authoritative source for checkout totals.
3. Do not expose seller-only/admin-only API endpoints in the public storefront.
4. Use the API's `data` envelope and display a neutral empty/error state when data is unavailable.
5. Keep API base URL configurable for later environment-specific deployment; current same-origin public API calls use relative `/api/v1/...` paths.
6. Do not store access tokens in local storage. Authentication/session integration will be designed and reviewed in the authentication phase.
7. Product media URLs must be generated from the configured storage disk; run `php artisan storage:link` where the public disk requires it.

## 7. Current phase boundaries

- Phase 0: architecture and API plan – included.
- Phase 1: reusable design foundation – included.
- Phase 2: homepage, dynamic category/product/brand sections and search suggestions – included.
- Phase 3: full catalogue, filters, sorting and pagination – not included.
- Phase 4: product detail/variant selection – not included.
- Customer authentication, cart/wishlist pages, account, checkout, order history and production integrations remain future phases.
