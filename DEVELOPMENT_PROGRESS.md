# Development progress

## Current checkpoint for 17 December 2026

42 criteria passed locally, three require external verification, and none are blocked or incomplete. Criterion 10.7 is complete on the working project. The [consolidated report](PHASE_9_TO_12_FINAL_REPORT.md) includes the [acceptance register](PHASE_9_TO_12_ACCEPTANCE_CHECKLIST.md), exact package versions and the recovery record.

The previous audit reported 28 advisories across seven transitive packages. Approval covered the previously tested updates. Only those seven package entries changed in composer.lock. The root manifest, development dependencies and all other package entries were preserved. There were no package additions, removals or major upgrades. Installed source references matched the tested candidate. The final project lock SHA-256 is 522A678D20EB1FD670194625007F803C3EE0BC59F1E5C544FFBDD6E2DDD6F8A1.

Composer validation, package discovery, platform requirements, installed audit and locked audit passed on PHP 8.5.12. Both audits reported zero advisories. The project regression passed 124 tests and 1,234 assertions on in-memory SQLite with no failures. Repository-wide Pint left all 246 inspected PHP files unchanged. JavaScript syntax, the production Vite build, npm audit and Git whitespace checks passed. The optional fontaine warning remains.

Chromium used the real local application and the populated QA database. Seller sign-in, owner PDF download, tab switching, logout and revoked-token rejection passed. Guest OTP tracking, signed-link isolation in a second session and responsive layouts passed at 390, 768 and 1440 pixels. The guest email was intercepted. No external message receipt is claimed.

Remaining external checks are 9.3 Razorpay test merchant verification, 9.4 GST review and historical evidence, and 9.9 external messaging receipts. Production release is pending. Use approved staging for the operational rehearsal. The original MySQL 8.4.13 instance on 3309 was inspected read-only. QA used port 13319 and the local browser server used 8924. Both temporary servers were shut down. This local Git checkpoint on `development` builds on `fcbe75e`. No push, deployment, real financial transaction or Phase 13 work occurred.

## Historical development log

## 2026-12-13 · Phase 9 in progress

Customer order filters, snapshot display and guest tracking implemented. SQLite regression passed 105 tests with 665 assertions. Resume from [the consolidated checklist and evidence](PHASE_9_TO_12_FINAL_REPORT.md). Phase 9 is incomplete and Phases 10–12 remain open. Historical entries below retain their original scope.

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

## 2026-12-13 Phase 8.6 checkout validation

Phase 8.5 was already committed as 78233cb with a tracked Composer backup. The SQLite baseline passed 102 tests with 569 assertions. Phase 8.6 added synthetic checkout rules, COD revalidation and receipts, coupon caps and seller shipping detail. Final SQLite results were 105 tests and 640 assertions. No further provider payment was initiated. See [Phase 8.6 evidence and remaining checks](PHASE_8_6_CHECKOUT_REPORT.md).

## 2026-12-13 Phase 8.6 local manual checkout setup

Enabled priced placement and COD locally and added three synthetic coupon rules. Guest and registered quote checks passed on local MySQL with rollback. PHPUnit now isolates checkout settings from the local demo. The focused SQLite run passed 21 tests with 310 assertions. See [manual checkout data](PHASE_8_6_CHECKOUT_REPORT.md#local-manual-checkout-setup). Browser order placement remains a manual step.

## 2026-12-13 Phase 8.6 final verification

Manual guest and registered COD placements supersede the setup note. Both passed 12/12 local backend checks including seller splits, snapshots, coupon redemption, cart conversion and four single-unit stock deductions. DEMO10 and SELLER2DEMO10 reconciled to INR 1690.14 and 1800.04 in Gujarat. Read-only Mumbai pricing gave 1737.34 and 1847.24 with 114.14 IGST. PHP 8.5.12 in-memory SQLite passed 105 tests with 640 assertions and zero failures. Build, JS, changed-file Pint, Composer checks, routes, credential scan and diff checks passed. Historical Composer copies were removed and remain recoverable at 78233cb.

**Local development and verification complete. Phase 9 can begin.** The user confirmed Mumbai 400001 in the browser. No coupon and removal both gave INR 1917.92, DEMO10 gave 1737.34, DEMO100 gave 1811.57 and SELLER2DEMO10 gave 1847.24. Shipping was 45 + 50 = 95 with IGST only. Gujarat shipping was 25 + 30 = 55. Each manual COD coupon was redeemed once. Mocked Chrome verified the confirmation modal and cart refresh. Local records confirmed cart conversion and clearance.

Repository-wide Pint passed after 21 formatting-only changes. Normalized PHP syntax trees matched. The final regression matched the 640-assertion baseline. Prior Phase 8.5 Test Mode evidence is separate from mocked regression. Actual staging webhook delivery and production commercial configuration remain open. Historical order_items.tax_snapshot is null on both orders. Preserve parent pricing snapshots, never reprice historical orders from current tax rules and implement immutable invoice snapshots in Phase 9. See [verification and complete file inventory](PHASE_8_6_CHECKOUT_REPORT.md#phase-86-working-tree-at-sign-off).


## 2026-12-15 local checkpoint

Phase 9 remains in progress. SQLite passed 105 tests and 699 assertions. See PHASE_9_TO_12_FINAL_REPORT.md and PHASE_9_TO_12_ACCEPTANCE_CHECKLIST.md. Resume at 9.1 with collection and payment reconciliation before enabling live cancellation.


## 2026-12-15 desktop verification

Desktop checkpoint on development. 108 tests and 808 assertions passed. Isolated MySQL and Playwright details are in Phase 10. See the acceptance register for remaining work. Production readiness is unverified.


## 2026-12-15 desktop pause

7 locally verified, 9 implemented with verification outstanding, 29 partial. No release sign-off. The interrupted terminal command finished with exit 0. PHPUnit on SQLite memory passed **112 tests, 954 assertions, zero failures**. Seller JS syntax and Vite build passed. Dirty Pint applied fixes. Git diff whitespace check passed with line-ending warnings. No regression run was started for this pause.

Resume at **12.1** in `resources/js/seller-portal.js`, function `catalogue()`. The last edit connected catalogue, offers, bulk and reports. The build and suite finished, but the browser run for these screens never started. First use an isolated seller session at /seller#catalogue, create and edit a draft with variants, verify persistence and the shared catalogue lookup response against CatalogController. Then test media, offer controls, bulk preview and reports. Revisit earlier open criteria starting at 9.2.

Read the final report's desktop pause section for database names, tools, failures and browser scope. No live financial operations. Resume prompt follows.

Resume on development from the 2026-12-15 desktop pause in PHASE_9_TO_12_FINAL_REPORT.md and the 45-row checklist. Preserve all uncommitted files and data. Start with 12.1 seller catalogue Chromium verification, then close all remaining Phase 9–12 gaps. Use isolated QA only. No live money, destructive commands, commit, push, deploy or Phase 13.

## 2026-12-15 resumed development

Catalogue checkpoint resumed. Initial focused regression 33 tests and 651 assertions. Subsequent order run 22 tests and 584 assertions. See phase reports for evidence. No financial provider calls.

## 2026-12-15 integration checks

Security, inventory, billing, reports, staff and storefront verification recorded in phase reports. Latest changes remain uncommitted.

## 2026-12-15 populated QA and workflow checks

Split dispatch test passed with 43 assertions. Invoice history and seller preferences passed 2 tests with 21 assertions. Dashboard query growth passed 29 assertions. Product approval and stale rejection passed 10 assertions. The populated migration digest matched.

## 2026-12-16 invoice checkpoint

Resumed on development at fcbe75e with 106 Git status entries. InvoiceController now requires verified seller email in addition to active owner membership, approved status and the selected seller order. The focused multi-seller regression passed 132 assertions. Portal document actions and expanded assertions are next for verification. The original Laragon database on 3309 was inspected read-only. All six historical item tax snapshots were NULL. Orders 1 and 2 failed pricing review. The other four items mapped on orders 3 and 4, which still need seller or tax identity review. No backfill. Disposable QA runs separately on 13319.
