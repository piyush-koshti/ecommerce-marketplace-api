# Phase 8.1–8.4 implementation report

## Checkout and placement

Customers can quote with inline shipping and billing addresses or owned address-book entries. Billing defaults to shipping. Each quote captures server offer prices, submitted contact and address details, and a rule-level pricing breakdown. Guests use the server-issued cart token and quote UUID. A signed-in customer can use their own quote UUID or existing numeric ID. Quote access uses private, non-cacheable responses.

The placement transaction locks the cart and quote, checks expiration and current cart contents, and verifies offer price, eligibility and available inventory. The cart can convert once, even when it has multiple quotes. The order, inventory movements, coupon redemption and cart conversion commit together. Older quote versions require a new quote to place an order using this flow.

The storefront provides order review and displays the Cash on Delivery action only when both placement policies permit it and pricing rules are complete. Both policies are disabled by default. The migration adds nullable ownership for guest records and a nullable inventory movement actor for guest orders.

## Shipping, GST and promotions

| Area | Configuration and calculation |
| --- | --- |
| Shipping | Marketplace and approved seller owners set PIN-specific or default rules. A marketplace denial blocks delivery. An exact seller PIN rule takes precedence over a seller default, then the marketplace rule. Charges and free thresholds apply per seller group using the discounted merchandise subtotal. |
| GST | Marketplace finance and super admins configure HSN, GST percentage and inclusive or exclusive treatment per seller offer. Approved seller owners enter legal name, GSTIN and registration state. The checkout uses the delivery state for domestic consumer goods and splits intra-state GST into central and regional components. Delivery tax treatment is configurable per shipping rule. |
| Coupons | Each code is unique across the marketplace. Coupons support fixed and percentage discounts, applicable offers, seller scope, minimum spend, registration requirements, validity windows, total redemptions, and redemptions per normalized email. One coupon applies per quote. The rule specifies whether its discount reduces the taxable value. |

Money is calculated in paise. The quote allocates discount rounding across eligible lines and snapshots tax bases, rate and mode, seller registration, delivery charges and GST components. Included GST is reported separately from the tax added to the amount payable. Billing can differ from shipping within this domestic consumer checkout. Tax scenarios that require separate business buyer, multi-registration, special supply, or invoicing logic are outside this checkout flow. Guest coupon limits use the supplied email because guests have no account identity. Registered-only coupons are available when guest redemption is unsuitable.

[CBIC GST valuation guidance](https://cbic-gst.gov.in/hindi/CGST-bill-e.html) · [CBIC place-of-supply guidance](https://cbic-gst.gov.in/hindi/IGST-bill-e.html)

## Interfaces

| Interface | Purpose |
| --- | --- |
| `/checkout` | Blade checkout with saved or inline addresses, coupon entry, item review and expiry |
| `POST /api/v1/checkout/quote` | Create a quote from the current cart |
| `GET /api/v1/checkout/{checkout}` | Retrieve a live owned quote or its placed order |
| `POST /api/v1/checkout/{checkout}/place` | Policy-gated placement using the existing order and inventory services |
| `/account/checkout-rules` | Blade rule editor with configuration scoped by the authenticated API |
| `GET /api/v1/admin/checkout-rules` and `PUT /api/v1/admin/checkout-rules/{type}/{code}` | List and save rules according to marketplace role |
| `GET /api/v1/seller/accounts/{sellerAccount}/checkout-rules` and `PUT /api/v1/seller/accounts/{sellerAccount}/checkout-rules/{type}/{code}` | List and save an approved seller’s rules as its active owner |

For the shipping rule key, supply an Indian PIN code or `*` for the default. For offer GST, supply the seller offer ID. The seller registration key is `profile`. For coupon rules, supply the coupon code. Coupon validity dates use ISO 8601 with an explicit offset. No commercial rates, fees, discounts, or rules are seeded.

## Verification

- The full regression suite passed with 95 tests and 440 assertions. The harness verified the active SQLite connection was in memory and ran forward migrations.
- A disposable MySQL 8.4 instance ran the Phase 8 migration over seeded pre-upgrade data. The existing checkout and order retained their snapshots, and the inventory movement actor column accepted guest records.
- Laravel Pint passed for the implementation files. The Vite production build passed with a notice about the optional Fontaine font fallback dependency.
- The Composer manifests match the baseline. Placement flags, the project database, and deployment settings were left untouched.
