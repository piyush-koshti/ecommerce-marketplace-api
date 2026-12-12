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

## Phase 8.5 Razorpay Test Mode verification in progress

- Laravel 13.46.0 and Razorpay SDK 2.9.3 run on PHP 8.5.12. Composer validation, platform checks, and the lock-file audit passed with zero security advisories.
- Checkout retains one marketplace order and one provider order through payment retries. The final verification pass added regression coverage and fixed stale payment status updates and checkout resume behavior.
- The complete SQLite suite passed with 101 tests and 538 assertions using mocked Razorpay responses. Phase 8.5 Pint and the Vite production build passed.
- An isolated MySQL 8.4.13 forward migration preserved seeded checkout, order, and payment records. Razorpay accepted one real Test Mode order and later returned it by receipt with no payment attempts.
- Local verification remains open for dismissal, failure, retry, successful checkout signature verification, capture, reconciliation, order creation, inventory deduction and cart conversion.
- Laragon has no public HTTPS endpoint. Keep webhook validation fail-closed with the local secret unset. Once local checks pass, mark development complete with external webhook integration verification pending. Staging must pass provider delivery, replay and refund checks before production release.

- On 2026-12-13, Step 2 pricing passed on local MySQL port 3309. Dedicated Finance Admin 14 and rules 1 (offer tax), 2 (seller GST) and 3 (shipping) are synthetic local fixtures that must never transfer to production. Quote 8 returned INR 2,388.82, empty pending rules and online eligibility in Razorpay Test Mode. Browser verification and pending order creation remain open. No payment was initiated.

See the [Phase 8.5 report and manual Test Mode checklist](PHASE_8_5_RAZORPAY_REPORT.md).

### 2026-12-13 · Phase 8.5 payment confirmed

The manual Test Mode checkout above is now complete. Read-only Razorpay and marketplace checks verified ORD-BJGQPAAAIGSD (checkout 9), captured by Netbanking for INR 2,388.82, one paid order and one inventory deduction. The original signature was unavailable for retrospective verification.

Added a responsive receipt dialog to the existing confirmation flow for verified guest and customer purchases. Fixed stale header and mini-cart counts after conversion. The isolated suite passed 102 tests with 566 assertions. Pint and Vite passed. Browser review of the new dialog remains open. See the Phase 8.5 report for evidence and verification limits.

### 2026-12-13 · Phase 8.5 receipt verification

The latest manual checkout supersedes the open browser review above. For ORD-Y7V3QAYH5K0P, the read-only Razorpay Test Mode lookup confirmed INR 4,747.64 captured. Local records showed one paid order, one captured transaction, cart conversion and one stock deduction from 21 to 19.

The receipt now locks background scrolling while open and returns focus without scrolling on close. Isolated Chrome checks passed at 320, 375, 390, 414, 768 and 1440 CSS pixels, including long receipts, dismissal, refresh and Continue Shopping to /products. Added a second successful reconciliation to the existing retry regression. On in-memory SQLite, 18 focused tests passed with 239 assertions and 102 full-suite tests passed with 569 assertions. Pint, production build and git diff --check passed. Physical devices, other browser engines and actual webhook delivery remain unverified. See PHASE_8_5_RAZORPAY_REPORT.md for scope.
