# Ecommerce Marketplace – Full Project (Backend + Storefront Phases 0–6)

This archive combines the latest backend project supplied by the user with the existing storefront Phases 0–2 and new storefront Phases 3–6.

## Included frontend phases
- Phase 0: architecture and API integration plan.
- Phase 1: design system, responsive layout and reusable components.
- Phase 2: homepage, categories, brands and search suggestions.
- Phase 3: catalogue filters, sorting, pagination, grid/list view and availability.
- Phase 4: product detail, media gallery, variants, seller offers, SKU and add-to-cart.
- Phase 5: customer register/login/logout, forgot/reset password, email and OTP verification.
- Phase 6: guest/customer cart, guest cart merge, wishlist and header cart count.

## Security and environment
- `.env` is excluded; it can contain credentials and secrets. Keep your local `.env` file.
- `.env.example` is included.
- `public/hot` is excluded to prevent Laravel from trying to use a stale Vite dev server.
- `vendor/` and `node_modules/` are not included.

## Setup / update
1. Back up or commit your current project before replacing files.
2. Extract the archive into a separate folder first and compare/merge if you have local changes.
3. Copy `.env.example` to `.env` only if you do not already have a working local `.env`.
4. Preserve your existing `APP_KEY` and MySQL credentials.
5. Run:

```bash
composer install
npm install
php artisan optimize:clear
php artisan storage:link
npm run build
php artisan test
```

If this is a fresh local database only, run `php artisan migrate` after confirming `.env` points to the intended development database. Do not run `migrate:fresh` and do not reset an existing database.

For development, use two terminals:
```bash
npm run dev
```
```bash
php artisan serve
```

Open `http://127.0.0.1:8000`.

## Routes
- Storefront home: `/`
- Catalogue: `/products`
- Product details: `/products/{slug}`
- Login: `/account/login`
- Register: `/account/register`
- Forgot password: `/account/forgot-password`
- Reset password: `/account/reset-password?token=...&email=...`
- Email verification: `/account/verify-email`
- OTP verification: `/account/verify-otp`
- Account: `/account`
- Cart: `/cart`
- Wishlist: `/wishlist`
- API health: `/api/v1/health`

## API integration
See `docs/frontend/FRONTEND_PHASE_3_TO_6_README.md` for supported parameters, token handling and boundaries.

## Verification status
- PHP syntax validation was run for the PHP application, route, test and migration files in this delivery.
- JavaScript syntax validation is run separately where Node is available.
- This build environment did not have Composer installed, and npm dependency installation did not complete; therefore Laravel tests and a fresh Vite production build could not be executed here. Run the commands above in Laragon and share any errors for correction.
