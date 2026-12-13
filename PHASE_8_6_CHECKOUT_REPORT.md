# Phase 8.6 checkout report

## 2026-12-13 review

Phase 8.5 was already at HEAD as 78233cb. The working tree started clean. Its 35-file change set includes a tracked .phase-8-5-composer-backup directory with a timestamp suffix, development prompt and tooling changes. The credential pattern scan found no matching private keys, populated secret lines or provider keys. This was a scoped review and cannot certify all historical content. See the final review below for cleanup and recovery. No commit, push, external payment or deployment occurred in Phase 8.6.

## Local rules

DemoCheckoutSeeder runs only in local or testing. It uses a transaction and the unique type, code and scope key. It inserts missing settings marked synthetic_demo, preserves existing entries and skips shipping generation where a wildcard already exists. Changing defaults does not overwrite seeded entries. Use the authorized rule editor for changes. No migration, role changes or order, payment or inventory updates were required.

MySQL on port 3309 had five approved demo-qa-seller-1 through demo-qa-seller-5 accounts with 40 offers each across 20 categories. After repeat runs and extending coverage to the original PIN, Boost found 200 tax rules, five profiles and 25 shipping rules. Original rows 1 through 3 remain. New counts are 199, four and 24 respectively.

- Active DEMO-QA offers on active variants of approved demo products inherit a synthetic rate at seed time from category ID modulo three. Remainders 0, 1 and 2 map to zero, 12% inclusive and 18% exclusive. The engine uses offer IDs. There is no live category inheritance. HSN 0000, Gujarat profiles, identifiers and rates are synthetic and unsuitable for real invoices.
- Gujarat PINs 380001, 382445 and 395003 use INR 20 plus 5 times the demo seller number. Mumbai 400001 and Delhi 110001 add INR 20. New rules add 18% shipping GST and waive shipping at INR 3,000 net per seller. Existing seller settings take precedence, including the original 382445 rule. Seller overrides fall back to marketplace shipping. Marketplace denial blocks checkout. Unknown PINs without fallback leave shipping pending. Quantity affects merchandise value. There is no separate weight or quantity tariff.
- COD requires both placement and COD switches. MARKETPLACE_COD_SELLERS and MARKETPLACE_COD_PINS are comma-separated allowlists, empty for unrestricted. MARKETPLACE_COD_MIN_MINOR and MARKETPLACE_COD_MAX_MINOR are inclusive paise bounds. MARKETPLACE_COD_MULTI_SELLER controls combined carts. MARKETPLACE_COD_EXCLUDED_OFFERS blocks the entire cart when any listed offer is present. The local environment file was left alone.
- In /account/checkout-rules use an existing authorized marketplace or seller account. Choose coupon and a unique code such as QA86, active, percentage 20, minimum 300, maximum discount 30 INR, dates spanning today, usage 5, customer limit 1, and reduce taxable value. For seller scope use a distinct fixed code and that seller's offer IDs. No coupons seeded. One code per quote, limits by normalized email, optional registered-only access, eligible offers only. No category coupon selector. Existing redemption at placement remains in force. Decide separately whether failed or abandoned online payments should restore usage.

## Changes

- New database/seeders/DemoCheckoutSeeder.php supplies the synthetic data.
- app/Services/Checkout/CheckoutPricing.php applies the cap before proportional allocation and includes seller IDs on lines. app/Services/Checkout/CheckoutPlacement.php checks current prices, addresses and rules for COD too. Older snapshots may require a fresh quote.
- app/Services/Checkout/CashOnDelivery.php, config/marketplace.php and .env.example add offer exclusions.
- app/Http/Controllers/Api/V1/Checkout/CheckoutConfigurationController.php validates maximum_discount. CheckoutController.php in the same directory suppresses payment options for zero totals. Free order fulfillment is outside the existing positive payment policy.
- resources/js/checkout.js and resources/views/storefront/shopping/checkout-preview.blade.php add coupon feedback and removal, seller ID grouping, shipping per seller, GST added versus total GST, cap editing and a pending collection receipt.
- tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php adds three regressions. DEVELOPMENT_PROGRESS.md and PHASE_8_5_RAZORPAY_REPORT.md link here.

## Evidence

In-memory SQLite baseline passed 102 tests and 569 assertions. Final focused checkout and signature tests passed 21 tests and 310 assertions. Full PHPUnit passed 105 tests and 640 assertions. Pint, both JS syntax checks, Vite and git diff --check passed. Optional fontaine and line-ending warnings remain.

The registered COD fixture had two units plus one from another seller. INR 376.50 less 30 allocated 20 and 10, plus 55 shipping and 30.69 exclusive GST gave 432.19. Total GST including 24.75 embedded tax was 55.44. Interstate GST was 62.64 with higher freight. Tests cover local CGST and SGST rounding, zero tax, free shipping, missing rules, expired quotes, stale carts, unavailable inventory, denied COD, duplicate placement, pending collection, two seller orders and stock falling to 18 and 19. Mocked guest Razorpay tests cover retries, capture, replay, receipts and cart conversion. No new provider request was made.

A separate MySQL experiment copied only the structures of checkout_rules and coupon_redemptions into a randomly named disposable schema. Two PHP processes called CheckoutPricing::redeem in transactions for distinct orders with one shared slot. The first held the lock for ten seconds. The second waited, then returned the usage-limit validation error. One redemption remained. The disposable schema was removed. This tested the service lock, not full HTTP concurrency.

Loopback headless Chrome used the Blade checkout fragment, production CSS, actual JS and mocked API responses. COD coupon removal, same-name sellers in separate sections, two receipt lines, pending collection text, one cart refresh callback and receipt width passed at 320, 390, 504 and 1262 CSS pixels. Mock captured payment resume passed at 320 and 390. Manual end-to-end browser checkout and live header rendering were not repeated. Physical devices, other browsers and real webhook delivery remain open.

## Manual checks in PowerShell

```powershell
Set-Location C:\laragon\www\ecommerce-marketplace\api
php artisan db:seed --class=DemoCheckoutSeeder --no-interaction
npm.cmd run build
$env:MARKETPLACE_COD_ENABLED='true'
$env:MARKETPLACE_PRICED_CHECKOUT_PLACEMENT_ENABLED='true'
$env:MARKETPLACE_COD_MULTI_SELLER='true'
$env:MARKETPLACE_COD_PINS='380001,382445,395003,400001,110001'
php artisan serve --host=127.0.0.1 --port=8000 --no-interaction
```

Use a fresh shell with uncached configuration. Open the printed address and visit /products. Add two units from one seller and one from another. Visit /checkout as guest and again signed in. Compare Gujarat and Maharashtra with matching PINs, try 380002, apply and remove QA86, and check totals and payment visibility. Stop before placement on preserved data. Only in a disposable dataset place COD and check pending status, one receipt, two seller groups, header count zero and duplicate prevention. Do not initiate Razorpay. Close the shell after stopping the server.

Run verification in a separate fresh shell from the project directory.

```powershell
if (Test-Path bootstrap/cache/config.php) { throw 'Cached configuration present' }
$env:APP_ENV='testing'
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
$env:DB_URL=''
php vendor/bin/phpunit --no-progress tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php tests/Feature/Api/V1/RazorpaySignatureTest.php
php vendor/bin/phpunit --no-progress
php vendor/bin/pint --dirty --format agent
node --check resources/js/app.js
node --check resources/js/checkout.js
git diff --check
```

Phase 9 development can proceed after review. Before production, isolate demo data, obtain approved tax registrations, HSN and rates, configure real delivery coverage, COD and promotion policies, verify full storefront and concurrent order flows, and complete staging payment, webhook, refund and reconciliation checks.

## Local manual checkout setup

This 2026-12-13 follow-up supersedes the earlier local switch and coupon status. Verified local MySQL ecommerce_marketplace on port 3309 and Razorpay Test Mode. Only the ignored local environment enables priced placement and COD. Sellers 1 and 2 can share a COD cart on 380001, 395003, 400001 or 110001 with an inclusive INR 100 to 5,000 payable range. Production defaults are unchanged.

The rule controller saved marketplace coupons under a transaction-only synthetic operations admin and the seller coupon under the existing seller owner. The temporary identity and membership rolled back. Each code has a unique scope-checked entry. Preserve identical entries on reruns and stop on conflicts. All three reduce taxable value, accept guests, run from 2026-12-01 through 2027-12-31 IST and allow 1,000 uses overall and 50 per customer. Apply one at a time.

Use one Demo Seller 1 Mechanical Keyboard Standard (offer 11, INR 1099, 0% exclusive) and one Demo Seller 2 Bluetooth Speaker Premium (offer 4, INR 599, 18% exclusive). Gujarat shipping is 25 and 30, interstate 45 and 50, plus 18% GST. Each seller ships free at INR 3,000 after discounts.

| Coupon and terms in INR | Discount | Ahmedabad 380001 GST | Total | Mumbai 400001 IGST | Total |
|---|---:|---:|---:|---:|---:|
| None or removed | 0 | 117.72 | 1870.72 | 124.92 | 1917.92 |
| DEMO10, 10% from 500 capped at 200 | 169.80 | 106.94 | 1690.14 | 114.14 | 1737.34 |
| DEMO100, fixed 100 from 1000 | 100 | 111.37 | 1764.37 | 118.57 | 1811.57 |
| SELLER2DEMO10, 10% from 300 of seller 2 merchandise capped at 150 | 59.90 | 106.94 | 1800.04 | 114.14 | 1847.24 |

Guest and registered requests through the local HTTP kernel returned COD and online for this cart. The registered check used demo customer 2 with an injected authenticated session. Customer 1 already had six cart lines. Invalid codes returned 422. Three keyboards and six speakers at 380001 qualified for free shipping and online only at 7537.92 with no coupon. Both percentage caps applied on separate quotes. All quote fixtures rolled back. No local order or payment was initiated.

The first SQLite run inherited the enabled placement switch and failed a default-disabled assertion. PHPUnit now supplies isolated checkout defaults. ShoppingCheckoutOrdersTest and RazorpaySignatureTest passed with 21 tests and 310 assertions. Browser login, order placement and provider interaction remain untested in this follow-up.

## Final review on 2026-12-13

**Local development and verification complete.** Ready to begin Phase 9. This review supersedes earlier pending local checks. Production requirements remain open.

### Manual checkout and local database evidence

The two reported manual placements succeeded. The earlier read-only MySQL audit passed all 12 checks for each. No additional order or provider request was made during final verification.

| Order | Parent / seller order IDs | Owner | Session / cart | Coupon | Discount S1 / S2 | Total INR |
|---|---|---|---|---|---|---:|
| ORD-C4L0BM3TNH5E | 3 / 4 and 3 | Guest, no user ID | 45 / 11 | DEMO10 | 109.90 / 59.90 | 1690.14 |
| ORD-DQ4HZVKZJLTJ | 4 / 6 and 5 | User 16 | 49 / 12 | SELLER2DEMO10 | 0 / 59.90 | 1800.04 |

Both parents and all four seller orders were confirmed, COD pending. Owner emails and both address snapshots matched checkout. Each order contained one keyboard and one speaker as listed above. From INR 1698 subtract the indicated discounts and add 55 shipping and 106.94 GST (53.47 each CGST and SGST). Both differences were zero. Each code had one redemption against its intended parent, one use of 1000.

Four committed reservations matched four single-unit deductions. Keyboard stock went 26 → 25 → 24 and speaker stock 22 → 21 → 20 with zero reserved. Both sessions were ordered. Converted carts retain two historical lines each, with no purchased lines active. No duplicate orders, payments or movements appeared. Neither checkout had an intent or transaction. The two captured Razorpay records belonged to older online orders.

### Interstate and intrastate checks

Read-only CheckoutPricing calculations against local MySQL reproduced all eight totals in the setup table with no pending rules. Both sellers originate in Gujarat (24). For Mumbai, Maharashtra (27), PIN 400001, freight of 45 and 50 added IGST of 8.10 and 9.00. The keyboard added zero tax. With either percentage coupon, 539.10 × 18% on the speaker rounds from 97.038 to 97.04, giving 114.14 IGST and zero CGST, SGST and UTGST. DEMO100 split 64.72 and 35.28, giving speaker IGST 101.47. With no coupon speaker IGST was 107.82. Ahmedabad 380001 retained zero IGST, including the DEMO100 split of 55.69 CGST and 55.68 SGST. These are synthetic rules.

### Phase 9 invoice assessment

CheckoutPlacement copies the quote into orders.pricing_snapshot. Although order_items.tax_snapshot is null, both orders preserve seller and offer IDs, quantity, gross, discount, taxable amount, rate, mode, HSN, seller profile, tax components and seller delivery breakdown. This suffices to reconstruct these demo amounts using seller and offer IDs plus order item descriptions and unit prices. The JSON is assignable and has no demonstrated write-once guarantee. Before invoice issuance, validate unique line matching, completeness and reconciliation, preserve a versioned immutable invoice snapshot, and require approved seller data and tax codes. Flag incomplete historical data for review. Preserve historical pricing snapshots. Never recalculate historical orders using current tax rules. No backfill or schema change was made.

### User-confirmed manual browser verification

The user verified the two-offer basket in Mumbai, Maharashtra 400001. All five displayed totals passed (INR).

| Action | Payable |
|---|---:|
| No coupon | 1917.92 |
| Apply DEMO10 | 1737.34 |
| Remove coupon | 1917.92 |
| Apply DEMO100 | 1811.57 |
| Apply SELLER2DEMO10 | 1847.24 |

The user confirmed seller 1 freight of 45.00 and seller 2 freight of 50.00, totaling 95.00. CGST and SGST were both zero. Only IGST applied. The numeric tax breakdown above comes from the read-only pricing checks. No manual checkout was repeated at sign-off.

### Final regression and production boundaries

PHP 8.5.12 with uncached testing configuration and SQLite in memory passed 105 tests, zero failures and 640 assertions, unchanged from baseline. Coverage includes authentication, address ownership, checkout, seller splits, COD, stock, GST, coupons, storefront, API and mocked payment signatures and retries. Repository-wide Pint passed after formatting 21 files. Their parsed PHP matched HEAD after resolving names and normalizing imports. JavaScript syntax (three files), npm production build, Composer validation and platform checks passed. The locked audit reported zero advisories. Checkout, placement, payment intent, verification, reconciliation and webhook routes were registered. Git whitespace checks passed and the scoped credential scan found no matches.

Earlier mocked Chrome checks verified the order confirmation modal layout, pending COD receipt and cart refresh callback. Local records establish active cart clearance. The live header count was not separately attested. Actual Razorpay Test Mode capture evidence remains in the Phase 8.5 report. Staging webhook delivery and reconciliation remain unverified. Production needs approved GST identities, HSN and rates, shipping coverage and charges, COD and promotion policies. Phase 9 must implement immutable invoice snapshots as described above.

Phase 8.6 removed the two obsolete Composer copies after verifying both Git blobs and finding only documentation references in the project and adjacent scripts. Recover composer.json and composer.lock from commit 78233cb under .phase-8-5-composer-backup-20261212-004603-6953/ using git show 78233cb:<backup-path>/<filename>. Root Composer files are unchanged.

### Phase 8.6 working tree at sign-off

Includes earlier phase edits. M means modified, D means deleted and ?? means new. The final pass changed only the 21 Pint files and two reports.

~~~text
 M .env.example
 D .phase-8-5-composer-backup-20261212-004603-6953/composer.json
 D .phase-8-5-composer-backup-20261212-004603-6953/composer.lock
 M DEVELOPMENT_PROGRESS.md
 M PHASE_8_5_RAZORPAY_REPORT.md
 M app/Http/Controllers/Api/V1/Catalog/CatalogController.php
 M app/Http/Controllers/Api/V1/Checkout/CheckoutConfigurationController.php
 M app/Http/Controllers/Api/V1/Checkout/CheckoutController.php
 M app/Http/Controllers/Api/V1/Customer/AccountSecurityController.php
 M app/Http/Controllers/Api/V1/Customer/AddressController.php
 M app/Http/Controllers/Storefront/DiscoveryController.php
 M app/Http/Controllers/Storefront/HomeController.php
 M app/Services/Checkout/CashOnDelivery.php
 M app/Services/Checkout/CheckoutPlacement.php
 M app/Services/Checkout/CheckoutPricing.php
 M config/marketplace.php
 M database/migrations/2026_12_04_000001_add_default_billing_to_addresses.php
 M database/seeders/MarketplaceDemoSeeder.php
 M phpunit.xml
 M resources/js/checkout.js
 M resources/views/storefront/shopping/checkout-preview.blade.php
 M routes/console.php
 M tests/Feature/Api/V1/Auth/EmailOtpTest.php
 M tests/Feature/Api/V1/Auth/EmailVerificationTest.php
 M tests/Feature/Api/V1/Auth/PasswordResetTest.php
 M tests/Feature/Api/V1/Auth/RegisterTest.php
 M tests/Feature/Api/V1/CatalogTaxonomyTest.php
 M tests/Feature/Api/V1/CustomerProfileAddressTest.php
 M tests/Feature/Api/V1/MarketplaceOperationsTest.php
 M tests/Feature/Api/V1/Phase7AccountTest.php
 M tests/Feature/Api/V1/ProductOfferInventoryTest.php
 M tests/Feature/Api/V1/RbacMiddlewareTest.php
 M tests/Feature/Api/V1/SellerAccountTest.php
 M tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php
 M tests/Feature/Storefront/HomepageTest.php
 M tests/Feature/Storefront/Phase810IncrementTest.php
?? PHASE_8_6_CHECKOUT_REPORT.md
?? database/seeders/DemoCheckoutSeeder.php
~~~
