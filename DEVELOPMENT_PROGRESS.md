# Development progress

## Phase 8.1–8.4

- **8.1 Checkout** — Added guest and registered quotes, saved or inline addresses, separate billing, expiration, scoped quote lookup, and immutable address and price snapshots. The placement transaction serializes checkout and cart conversion with inventory commitment.
- **8.2 Shipping** — Added marketplace and seller rules by delivery PIN or default, serviceability, charges, free shipping, and optional PIN-to-state checks.
- **8.3 GST** — Added offer HSN and GST configuration, seller registration details, inclusive and exclusive calculations, and tax components for goods and configurable delivery charges.
- **8.4 Promotions** — Added marketplace and seller coupon configuration, eligibility, date windows, usage limits, discount allocation and transactional redemption.
- **Storefront** — Extended the existing Blade checkout page and added the checkout rule editor for authorized marketplace roles and seller owners.
- **Corrections** — Fixed signed-in cart resolution for Sanctum tokens, guest cart token reuse after expiration or conversion, ownership hash exposure, cart mutation races, and the order status history table mapping. Quote and placement now load offers in batches.
- **Laravel Boost** — Composer rejected compatible versions because of advisories affecting Boost or its Laravel MCP dependency. The user approved an exception for this task. Advisory checks stayed enabled and both Composer manifests match their repository versions.
- **Release controls** — Placement defaults to disabled. Online payment remains unavailable. The development run uses an isolated in-memory SQLite database and forward migrations.

Verification details are in [PHASE_8_1_TO_8_4_REPORT.md](PHASE_8_1_TO_8_4_REPORT.md).
