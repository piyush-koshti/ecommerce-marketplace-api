# Customer Storefront – Frontend Phases 3–6

## Phase 3 – Product Catalogue & Search
- `/products` provides available products with category, brand, price range, text search, sorting, pagination and grid/list presentation.
- Catalogue records are restricted to approved products, active variants, active offers from approved sellers and inventory with available quantity.
- Price filters use seller-offer prices. The UI does not calculate tax, shipping or commission.
- Public API: `GET /api/v1/catalog/products` supports `q`, `category_id`, `brand_id`, `min_price`, `max_price`, `sort`, `per_page`.
- Sort values: `latest`, `price_asc`, `price_desc`, `name_asc`, `name_desc`.

## Phase 4 – Product Details & Variants
- `/products/{slug}` displays description, media, available variants and eligible seller offers.
- Public API: `GET /api/v1/catalog/products/{slug}`.
- Offer selection exposes the seller offer ID to the existing cart API. Cart API validates offer status, seller approval and stock server-side.
- Product SKU is the seller SKU on the selected offer. Variant data comes from stored variant attributes/name.
- Related products are drawn from the same category and the same availability scope.

## Phase 5 – Customer Authentication
- Pages: `/account/login`, `/account/register`, `/account/forgot-password`, `/account/reset-password`, `/account/verify-email`, `/account/verify-otp`.
- Uses existing API routes for registration, login, logout, password reset, email verification and OTP.
- The returned Sanctum personal access token is kept in `sessionStorage` (tab-scoped), never `localStorage`, and attached as a Bearer token to protected API requests.
- On login/register, a guest cart token is submitted to the existing authenticated guest-cart merge endpoint.
- The web pages are client-rendered protected surfaces; the API endpoints remain the security boundary and enforce Sanctum authentication.

## Phase 6 – Cart & Wishlist
- `/cart` uses the existing guest/customer cart APIs.
- Guest cart identity is kept in `sessionStorage`; API stores only a SHA-256 hash of the guest token.
- Signed-in cart uses the Sanctum token. Guest cart merge uses the existing endpoint.
- `/wishlist` requires a signed-in customer and uses existing wishlist endpoints.
- Cart quantities and stock are revalidated by the API. Displayed subtotal is informational; server checkout quote remains authoritative.

## Important integration limits
- No new database tables or migrations are introduced.
- No payment gateway, shipping carrier, tax formula, commission formula, rating or discount logic is invented.
- Checkout/payment remains outside these four phases and follows existing backend capabilities.
- Email/OTP/password reset delivery depends on the configured mail transport. Verify `.env` mail settings before testing delivery.
