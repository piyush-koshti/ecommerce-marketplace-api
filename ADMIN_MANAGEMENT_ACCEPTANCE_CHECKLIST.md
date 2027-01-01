## 2 January 2027 | Final local checks on development

- [x] Search, clear, pagination, responsive order controls and historical product descriptions.
- [x] Compact desktop navigation, reload persistence, focus and hover labels, current groups and mobile navigation.
- [x] Linked dashboard totals compared with authorized result totals, including exclusive seller filtering.
- [x] Product links, both reorder entry points, double-click prevention, cart feedback and changed or unavailable offer checks.
- [x] Synthetic seller isolation, missing commission and hold fields, on-demand invoice versions and repeat download checks.
- [ ] Reconcile actual seller agreements and historical document obligations with authorized owners.
- [ ] Complete remaining manual accessibility, owner, external integration and deployment evidence. Retain 43/44 and 359/366.

See the latest section of ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md for test scope and limitations.

## 1 January 2027 owner requirements | Local QA through 2 January 2027

- [x] 1. Catalogue now opens on Overview with Categories, Products, Brands, Attributes, Inventory and Storefront content in that order. The shared script sorts only links already permitted by Blade.
- [x] 2. My account groups Support tickets, Seller workspace, Notifications and My orders. Recent orders link to their own details. Opening the seller page does not create a business.
- [x] 3. My orders shows placement, products, quantities, seller counts, statuses and totals. The existing scoped API handles search, status and newest-first pagination. Clear filters restores the list.
- [x] 4. Customer order detail uses saved addresses, seller and variant lines, payment attempts, GST components and history. Existing eligibility checks control documents, tracking and adjustments. Public product images are current previews when available. No delivery method is inferred from a shipping fee.
- [x] 5. Seller registration spans the hidden sidebar column and uses two fields per row on wider screens. A verified owner cannot repeat a legal business name after case and whitespace normalization. Distinct businesses remain supported. Review, rejection, suspension and permission gates remain in force. The four-order dashboard preview no longer truncates view-only staff order pages.
- [x] 6. Operations now lists Customers, Orders, Sellers, Order Statuses, Shipping rules, GST rules, Support and Coupons in that order.
- [x] 7. Admin order detail groups seller items, invoices, parcels, adjustments, payments, totals, addresses, status history and notes. Customer-visible messages and private notes remain separate. Gateway payment references require management access.
- [x] 8. The shared Account disclosure floats above content. Use the arrow keys to move between My profile and Sign out. Escape returns focus to Account. Outside clicks close it. Sign out retains POST and CSRF protection.

The final sequential SQLite PHPUnit run passed 237 tests with 4,257 assertions in 547.115 seconds. The focused 6 tests and 387 assertions overlap that total. An earlier run passed 236 of 237 while source and build assets were changing. The backup test passed alone with 13 assertions and again in the full rerun with stable inputs. The overlap is a possible cause, unconfirmed. Existing process-specific fake storage was retained. Laravel Pint, node --check for all three edited modules, Vite production build and git diff --check passed. Vite reported an optional fontaine warning. No dependencies were added. Chromium passed the isolated workspace checks at all four widths.

- [ ] Confirm payable terms and invoice issuance separately before release.
- [ ] Verify outstanding production integration and staging checks.

Keep the existing acceptance totals of 43/44 and 359/366 unchanged. This local UI pass does not certify the outstanding release checks. Review missing commission and hold terms, invoice issuance and deployment prerequisites before staging sign-off. Preserve the 311 deferred images and the source workbook. The working tree includes earlier catalogue changes. Nothing was staged, committed, pushed or deployed.

## 31 December 2026 | Product image regression

Focused SQLite PHPUnit passed 11 tests with 114 assertions. Consolidated SQLite PHPUnit passed 236 tests with 4,124 assertions, including the focused tests. Previous baseline was 233 tests with 4,094 assertions. Acceptance remains 43/44 and 359/366.

- [x] Reproduce 403 with authorized synthetic staff, then remove the only legacy reference and verify a refreshed empty gallery.
- [x] Cancel with an unsaved caption, verify the selection persists and confirm once. Check the success notice after save.
- [x] Verify ordering, primary replacement, multiple removal, unauthorized and foreign access, invalid uploads, rollback and shared file retention.
- [x] Verify uploaded media in Chromium at 390, 768 and 1440 px across admin and storefront views.

The 23 local PNGs in storage/app/admin-qa/product-images-20261231 cover the original broken preview, corrected fallback, confirmation, pending uploads, saved images, admin list and storefront galleries. They contain synthetic data and are ignored by Git.

## 30 December 2026 | Admin table follow-up

Final isolated SQLite regression passed 233 tests with 4,094 assertions. The previous baseline was 233 with 4,093. The extra assertion checks the Inventory reconciliation column. The final focused run passed 14 tests with 295 assertions and overlaps the full suite. HTTPS Chromium passed 87 authenticated cases at five widths. The local screenshot index contains 989 PNG files, including comparison and intermediate states. Acceptance remains 43/44 and 359/366.

- [x] Reconciled the 115 admin web routes with the original inventory. The other 38 admin path matches are API routes.
- [x] Reviewed the five-width Chromium matrix and the synthetic Inventory card and row comparison. The ten converted surfaces are identified in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md.
- [x] Exercised filtered inventory downloads, stock movements, masked finance exports and the product preview and import controls in isolated Chromium.
- [ ] Owner visual sign-off and exhaustive permission and data-state combinations remain open. Existing acceptance totals stay at 43/44 and 359/366.

## 30 December 2026 | Admin coverage and checkout recovery

Local regression evidence is in PHASE_15_FINAL_QA_REPORT.md and the route matrix in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md. All 44 original and 366 supplementary requirements are retained. Verified counts remain **43/44** and **359/366**. Admin layout checks, checkout recovery and SVG centering did not close additional requirements. Owner acceptance, Razorpay webhook integration, eight Composer advisory reviews and production dependencies stay open separately.

## 30 December 2026 | Catalogue administration and product gallery

Keep all 44 original and 366 supplementary requirements. Verified totals remain **43/44 original** and **359/366 supplementary**. Local coverage of navigation, catalogue review, management forms and storefront media is recorded in PHASE_15_FINAL_QA_REPORT.md. No additional acceptance item was closed. Owner acceptance, the eight Composer advisory reviews and external production requirements remain separate.

## 29 December 2026 | Second local acceptance follow-up

Evidence recorded in PHASE_15_FINAL_QA_REPORT.md covers media, order views, SEO and transactional communication. Retain all original and supplementary requirements. Original 43/44 and supplementary 359/366 remain unchanged. Owner acceptance, environment approval, live delivery, indexing and external provider verification remain separate.

## 28 December 2026 | Catalogue and order administration

Original 43/44 and supplementary 359/366 remain unchanged. No new owner sign-off.

Review product drafts, approval, seller-specific offers and inventory, catalogue image delivery, closed filters and order display labels against the existing requirements. See PHASE_15_FINAL_QA_REPORT.md for isolated evidence. Keep outstanding infrastructure, provider and owner checks open.

## 28 December 2026 | Storefront follow-up

Four synthetic account login checks passed. Review the existing storefront content controls against the public preview using the manual checklist. No additional acceptance item has been signed off. Original 43/44 and supplementary 359/366 remain unchanged.

## 28 December 2026 | Local interface regression passed

Local regression passed 227 tests with 3,911 assertions. No acceptance status or denominator changed. See ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md for module coverage and PHASE_15_FINAL_QA_REPORT.md for local evidence. Owner walkthrough, live providers, financial redemption, infrastructure and release approval remain open.

﻿## 27 December 2026 | Final local verification | development 57a74de

Original 43/44. Phases 13, 14 and 15 remain 10/10, 20/20 and 13/14. Supplementary 359/366 verified, six partial, one external, zero missing or pending. No acceptance credit added. Partial 11.23 authoritative voucher funding and delivery, 10.20 production campaigns and queue, 10.21 provider idempotency, 11.24 external abandoned-cart delivery, 11.25 external marketing and suppression, 17.3 production infrastructure. External 6.34 financial redemption. Original 15.12 operational verification and release remains open.

Evidence in PHASE_15_FINAL_QA_REPORT.md covers 16.10 address isolation through the corrected QA proxy, 16.15 recipient recovery and finance review, and 16.21 isolated MySQL restore. The 400 paise synthetic split restored to 1000 on full reversal and stayed at 600 on a separate partial review. Owner walkthrough pending in docs/implementation/MANUAL_QA_CHECKLIST.md. Earlier entries below are historical.

## 27 December 2026 | Accelerated local QA | development 91bde2a

Piyush Koshti approved A1-A7, B1-B5 and C1-C8 for isolated local development. The target for local handover is 28 December 2026 EOD. No authorization for production access, live financial activity, provider delivery or deployment.
Original 43/44 (97.73%). Supplementary 359/366 (98.09%). No new acceptance credit. Partial 10.20, 10.21, 11.23, 11.24, 11.25 and 17.3. External 6.34. Original 15.12 remains incomplete.

Final local regression passed 226 tests / 3,850 assertions. Admin Chromium also passed at 390, 768 and 1440 px. Pint and whitespace checks passed. Both supplementary registers agree on all 366 IDs. External evidence remains separate. See the 27 December QA report.

## 27 December 2026 | Piyush Koshti | development 022e98b

Original 43/44 (97.73%) unchanged. Phases 13 and 14 are 10/10 and 20/20. Phase 15 is 13/14 with 15.12 incomplete. Supplementary increased from 358/366 (97.81%) to 359/366 (98.09%). Both registers agree on every ID. Six partial (10.20, 10.21, 11.23, 11.24, 11.25, 17.3), one external (6.34), zero pending or absent.

12.18 locally verified through authorized replacement shipment records, custom labels and three-role browser evidence. See PHASE_15_FINAL_QA_REPORT.md.

## Historical entries through 26 December 2026

## Isolated implementation checkpoint

26 December 2026 | Development 62f63ef, initially clean. Piyush Koshti approved A-D for isolated local implementation. Earlier requests for local approval are superseded. No external or financial operations authorized.
11.23 remains partial. A super administrator creates a dated draft. In tests only, separate finance approval binds a synthetic marketplace reference and liability to a verified recipient. Claim exposes the code once. Finance can cancel unused vouchers. No live issue, delivery or redemption. 6.34 remains external. Supplementary 358/366, original 43/44.
MySQL 8.4.13 qa-mysql-3e263f834f4f verified two concurrent claims, one winner, one conflict and one claim audit. No financial movement. The temporary server closed.
12.18 has a test-only delivered-item request, separate operations approval and seller shipment with transactional stock reservation and history. Refunds cannot authorize shipment. No courier calls. SQLite focused run including replacement passed 5 tests with 133 assertions.
10.20, 10.21, 11.24 and 11.25 use the existing password-approved campaign simulation. Consent and eligibility are rechecked at processing. Reminders require 24 hours of inactivity, one per cart and one per customer in seven days. Keep uncertain deliveries quarantined until reconciled. No live provider.
17.3 and 15.12 preflight checks heartbeat age and deliveries awaiting reconciliation. Prior recovery evidence remains historical. Production sign-off, supervisor evidence, alert receipt and protected off-site recovery remain outstanding.

SQLite regression passed 222 tests / 3,715 assertions before final test additions. Subsequent overlapping runs passed 13 / 278 and 2 / 77 including insufficient stock rollback and exclusion after refund approval. MySQL ran forward migrations in isolation and voucher PHPUnit setup plus two contenders. Other new workflows have SQLite coverage only. No development database changes. Prior zero reconciliation difference remains historical. No new financial reconciliation or full restore performed.
Chromium admin sessions and navigation passed at 390, 768 and 1440. No new public voucher or replacement endpoints. Pint, JavaScript syntax, Vite, Composer locked audit, npm audit and Git whitespace passed. Optional fontaine optimization skipped. Carbon 3.17.0 unchanged.
Acceptance unchanged with seven partial and one external supplementary criterion. Next local task for 12.18 is to connect the replacement_sent label to an authorized read of the shipped replacement and its shipment reference. Test customer and seller isolation and confirm a refund alone never displays that label. Voucher and replacement service actions remain test-only. Preserve the development database and workbook.

Earlier dated entries describe their respective checkpoints.

# Supplementary acceptance

26 December 2026 · Post-Carbon verification at development c47eebd. The synthetic voucher replay test now checks that a second administrator cannot replace the delivery or change preview history. No new acceptance credit. 11.23 remains partial and 6.34 externally blocked. See PHASE_15_FINAL_QA_REPORT.md for separate test results and PHASE_13_TO_15_FINAL_REPORT.md for approvals.

26 December 2026 Notification corrections and Carbon security update checkpoint. 358 verified, 7 partial, zero pending, zero absent and one external (6.34). All 366 scores agree. See PHASE_15_FINAL_QA_REPORT.md for evidence.

Use the audit status key. Each item requires a working integration and applicable permission, failure and browser checks.

- 3.1 Navigation / Header â€” 1
- 3.2 Navigation / Breadcrumbs â€” 1
- 3.3 Navigation / Responsive links â€” 1
- 3.4 Navigation / Confirmation dialog â€” 1
- 3.5 Navigation / Loading and success feedback â€” 1
- 3.6 Navigation / Permission navigation â€” 1
- 3.7 Navigation / Empty and error states â€” 1
- 3.8 Navigation / Tables forms pagination â€” 1
- 3.9 Navigation / Sorting search filters â€” 1
- 3.10 Navigation / Notifications â€” 1
- 3.11 Navigation / Sidebar collapse â€” 1
- 3.12 Navigation / Expandable groups â€” 1
- 3.13 Navigation / Active link â€” 1
- 3.14 Navigation / Profile dropdown â€” 1
- 4.1 Dashboard / Seven-day order comparison â€” 1
- 4.2 Dashboard / Revenue comparison â€” 1
- 4.3 Dashboard / Date ranges â€” 1
- 4.4 Dashboard / Gross and net sales â€” 1
- 4.5 Dashboard / Marketplace commission â€” 1
- 4.6 Dashboard / Seller earnings â€” 1
- 4.7 Dashboard / Refund treatment â€” 1
- 4.8 Dashboard / Sales chart â€” 1
- 4.9 Dashboard / Order chart â€” 1
- 4.10 Dashboard / Recent orders table â€” 1
- 4.11 Dashboard / Seller performance â€” 1
- 4.12 Dashboard / Operational alerts â€” 1
- 4.13 Dashboard / Activity feed â€” 1
- 4.14 Dashboard / Total orders â€” 1
- 4.15 Dashboard / Customers â€” 1
- 4.16 Dashboard / Sellers â€” 1
- 4.17 Dashboard / Active sellers â€” 1
- 4.18 Dashboard / Pending sellers â€” 1
- 4.19 Dashboard / Pending products â€” 1
- 4.20 Dashboard / Pending returns â€” 1
- 4.21 Dashboard / Pending payouts â€” 1
- 4.22 Dashboard / Low stock â€” 1
- 4.23 Dashboard / Visitor tracking and exclusions â€” 1
- 4.24 Dashboard / Online window â€” 1
- 4.25 Dashboard / Conversion attribution â€” 1
- 4.26 Dashboard / Previous week visits â€” 1
- 4.27 Dashboard / Timezone and coverage disclosure â€” 1
- 5.1 Catalogue / Category lifecycle â€” 1
- 5.2 Catalogue / Products â€” 1
- 5.3 Catalogue / Brands â€” 1
- 5.4 Catalogue / Options and variants â€” 1
- 5.5 Catalogue / Attributes â€” 1
- 5.6 Catalogue / Groups â€” 1
- 5.7 Catalogue / Reviews and ratings â€” 1
- 5.8 Catalogue / Product media â€” 1
- 5.9 Catalogue / Featured products â€” 1
- 5.10 Catalogue / Stock visibility â€” 1
- 5.11 Catalogue / Bulk import â€” 1
- 5.12 Catalogue / Bulk export â€” 1
- 5.13 Catalogue / Search â€” 1
- 5.14 Catalogue / Filters â€” 1
- 5.15 Catalogue / Sorting â€” 1
- 5.16 Catalogue / Pagination â€” 1
- 5.17 Catalogue / Validation â€” 1
- 5.18 Catalogue / Duplicate prevention â€” 1
- 5.19 Catalogue / Metadata â€” 1
- 5.20 Catalogue / Slugs â€” 1
- 5.21 Catalogue / Product links â€” 1
- 5.22 Catalogue / Variant links â€” 1
- 5.23 Catalogue / Offer links â€” 1
- 5.24 Catalogue / History â€” 1
- 5.25 Catalogue / Product approval â€” 1
- 6.1 Orders / Listing â€” 1
- 6.2 Orders / Detail â€” 1
- 6.3 Orders / Search and filters â€” 1
- 6.4 Orders / Seller splits â€” 1
- 6.5 Orders / Payments â€” 1
- 6.6 Orders / Addresses â€” 1
- 6.7 Orders / History â€” 1
- 6.8 Orders / Shipment controls â€” 1
- 6.9 Orders / Tracking â€” 1
- 6.10 Orders / Cancellation â€” 1
- 6.11 Orders / Returns â€” 1
- 6.12 Orders / Refunds â€” 1
- 6.13 Orders / Evidence â€” 1
- 6.14 Orders / Approvals â€” 1
- 6.15 Orders / Private notes â€” 1
- 6.16 Orders / Invoices â€” 1
- 6.17 Orders / Credit notes â€” 1
- 6.18 Orders / Customer-visible order notes â€” 1
- 6.19 Orders / Order export â€” 1
- 6.20 Vouchers / Code generation â€” 1
- 6.21 Vouchers / Value â€” 1
- 6.22 Vouchers / Currency â€” 1
- 6.23 Vouchers / Recipient â€” 1
- 6.24 Vouchers / Issue date â€” 1
- 6.25 Vouchers / Expiry â€” 1
- 6.26 Vouchers / Activation â€” 1
- 6.27 Vouchers / Redemption journal â€” 1
- 6.28 Vouchers / Balance â€” 1
- 6.29 Vouchers / Duplicate prevention â€” 1
- 6.30 Vouchers / Locks â€” 1
- 6.31 Vouchers / Idempotency â€” 1
- 6.32 Vouchers / Audit â€” 1
- 6.33 Vouchers / Management â€” 1
- 6.34 Vouchers / Real financial redemption â€” 5
- 7.1 Sellers / Directory â€” 1
- 7.2 Sellers / Onboarding â€” 1
- 7.3 Sellers / Approval and rejection â€” 1
- 7.4 Sellers / Activation and suspension â€” 1
- 7.5 Sellers / Business profile â€” 1
- 7.6 Sellers / Documents â€” 1
- 7.7 Sellers / GST â€” 1
- 7.8 Sellers / Bank masking â€” 1
- 7.9 Sellers / Staff â€” 1
- 7.10 Sellers / Products â€” 1
- 7.11 Sellers / Orders â€” 1
- 7.12 Sellers / Performance â€” 1
- 7.13 Sellers / Stock â€” 1
- 7.14 Sellers / Commission â€” 1
- 7.15 Sellers / Balance â€” 1
- 7.16 Sellers / Statements â€” 1
- 7.17 Sellers / Payout requests â€” 1
- 7.18 Sellers / Approval â€” 1
- 7.19 Sellers / Payout history â€” 1
- 7.20 Sellers / Suspension propagation â€” 1
- 7.21 Sellers / Seller grouping â€” 1
- 8.1 Finance / Transactions â€” 1
- 8.2 Finance / Commission â€” 1
- 8.3 Finance / Payables â€” 1
- 8.4 Finance / Ledger â€” 1
- 8.5 Finance / Settlements â€” 1
- 8.6 Finance / Payouts â€” 1
- 8.7 Finance / Refund matching â€” 1
- 8.8 Finance / Payment matching â€” 1
- 8.9 Finance / Discrepancies â€” 1
- 8.10 Finance / Adjustments â€” 1
- 8.11 Finance / Statements â€” 1
- 8.12 Finance / GST reports â€” 1
- 8.13 Finance / Exports â€” 1
- 8.14 Finance / Concurrent ledger claim exclusion â€” 1
- 9.1 Customers / Listing â€” 1
- 9.2 Customers / Details â€” 1
- 9.3 Customers / Search and filters â€” 1
- 9.4 Customers / Addresses â€” 1
- 9.5 Customers / Orders â€” 1
- 9.6 Customers / Activity â€” 1
- 9.7 Customers / Suspension and reactivation â€” 1
- 9.8 Groups / Name â€” 1
- 9.9 Groups / Description â€” 1
- 9.10 Groups / Status â€” 1
- 9.11 Groups / Default â€” 1
- 9.12 Groups / Assignment â€” 1
- 9.13 Groups / Filters and reports â€” 1
- 9.14 Custom fields / Text â€” 1
- 9.15 Custom fields / Textarea â€” 1
- 9.16 Custom fields / Number â€” 1
- 9.17 Custom fields / Select â€” 1
- 9.18 Custom fields / Radio â€” 1
- 9.19 Custom fields / Checkbox â€” 1
- 9.20 Custom fields / Date â€” 1
- 9.21 Custom fields / Required flags â€” 1
- 9.22 Custom fields / Ordering â€” 1
- 9.23 Custom fields / Status â€” 1
- 9.24 Custom fields / Registration â€” 1
- 9.25 Custom fields / Profile â€” 1
- 9.26 Custom fields / Address â€” 1
- 9.27 Custom fields / Validation â€” 1
- 9.28 Custom fields / Rendering â€” 1
- 9.29 Custom fields / Historical preservation â€” 1
- 10.1 Marketing / Marketplace coupons â€” 1
- 10.2 Marketing / Seller coupons â€” 1
- 10.3 Marketing / Banners â€” 1
- 10.4 Marketing / Restrictions â€” 1
- 10.5 Marketing / Validity â€” 1
- 10.6 Marketing / Limits â€” 1
- 10.7 Marketing / Audit â€” 1
- 10.8 Marketing / Consent â€” 1
- 10.9 Marketing / Overview â€” 1
- 10.10 Marketing / Campaigns â€” 1
- 10.11 Marketing / Subscribers â€” 1
- 10.12 Marketing / Abandoned carts â€” 1
- 10.13 Marketing / Marketing email â€” 1
- 10.14 Marketing / Performance â€” 1
- 10.15 Marketing / Segmentation â€” 1
- 10.16 Marketing / Unsubscribe â€” 1
- 10.17 Marketing / Suppression â€” 1
- 10.18 Marketing / Preview â€” 1
- 10.19 Marketing / Test send â€” 1
- 10.20 Marketing / Queue â€” 3
- 10.21 Marketing / Duplicate prevention â€” 3
- 10.22 Marketing / Outcomes â€” 1
- 10.23 Marketing / Permissions â€” 1
- 11.1 Templates / Order confirmation â€” 1
- 11.2 Templates / Order status â€” 1
- 11.3 Templates / Shipment â€” 1
- 11.4 Templates / Delivery â€” 1
- 11.5 Templates / Cancellation â€” 1
- 11.6 Templates / Return request â€” 1
- 11.7 Templates / Return approval â€” 1
- 11.8 Templates / Refund â€” 1
- 11.9 Templates / Seller approval â€” 1
- 11.10 Templates / Payout â€” 1
- 11.11 Templates / Variables â€” 1
- 11.12 Templates / Preview â€” 1
- 11.13 Templates / Activation â€” 1
- 11.14 Templates / Versions â€” 1
- 11.15 Templates / Fallback â€” 1
- 11.16 Templates / Plain text â€” 1
- 11.17 Templates / Mock delivery â€” 1
- 11.18 Templates / Registration â€” 1
- 11.19 Templates / Verification â€” 1
- 11.20 Templates / Reset â€” 1
- 11.21 Templates / Payment confirmation â€” 1
- 11.22 Templates / Seller registration â€” 1
- 11.23 Templates / Gift voucher â€” 3
- 11.24 Templates / Abandoned cart â€” 3
- 11.25 Templates / Marketing â€” 3
- 11.26 Templates / Name â€” 1
- 11.27 Templates / Subject â€” 1
- 11.28 Templates / Sanitized HTML â€” 1
- 12.1 Localisation / Location name â€” 1
- 12.2 Localisation / Address â€” 1
- 12.3 Localisation / Contact â€” 1
- 12.4 Localisation / Hours â€” 1
- 12.5 Localisation / Active â€” 1
- 12.6 Localisation / Ownership â€” 1
- 12.7 Localisation / Stock labels â€” 1
- 12.8 Localisation / Availability mapping â€” 1
- 12.9 Localisation / Status ordering â€” 1
- 12.10 Localisation / Order labels â€” 1
- 12.11 Localisation / Descriptions â€” 1
- 12.12 Localisation / Safe activation â€” 1
- 12.13 Localisation / Awaiting products â€” 1
- 12.14 Localisation / Complete â€” 1
- 12.15 Localisation / Pending â€” 1
- 12.16 Localisation / Credit issued â€” 1
- 12.17 Localisation / Refunded â€” 1
- 12.18 Localisation / Replacement sent â€” 1
- 12.19 Localisation / Dead on arrival â€” 1
- 12.20 Localisation / Faulty â€” 1
- 12.21 Localisation / Order error â€” 1
- 12.22 Localisation / Other â€” 1
- 12.23 Localisation / Wrong item â€” 1
- 12.24 Localisation / Details required â€” 1
- 12.25 Localisation / Reason history â€” 1
- 12.26 Localisation / Centimeter â€” 1
- 12.27 Localisation / Inch â€” 1
- 12.28 Localisation / Millimeter â€” 1
- 12.29 Localisation / Gram â€” 1
- 12.30 Localisation / Kilogram â€” 1
- 12.31 Localisation / Ounce â€” 1
- 12.32 Localisation / Pound â€” 1
- 12.33 Localisation / Countries â€” 1
- 12.34 Localisation / Zones â€” 1
- 12.35 Localisation / Languages â€” 1
- 12.36 Localisation / Tax rates â€” 1
- 12.37 Localisation / Classes â€” 1
- 12.38 Localisation / Regions â€” 1
- 12.39 Localisation / Effective dates â€” 1
- 12.40 Localisation / Assignments â€” 1
- 12.41 Localisation / Historical reference â€” 1
- 12.42 Localisation / States â€” 1
- 12.43 Localisation / Currencies â€” 1
- 12.44 Localisation / Timezone â€” 1
- 13.1 Reports / Sales â€” 1
- 13.2 Reports / Orders â€” 1
- 13.3 Reports / Products â€” 1
- 13.4 Reports / Product performance â€” 1
- 13.5 Reports / Customers â€” 1
- 13.6 Reports / Seller performance â€” 1
- 13.7 Reports / Seller sales â€” 1
- 13.8 Reports / Inventory â€” 1
- 13.9 Reports / Movements â€” 1
- 13.10 Reports / Returns â€” 1
- 13.11 Reports / Refunds â€” 1
- 13.12 Reports / Coupons â€” 1
- 13.13 Reports / Tax â€” 1
- 13.14 Reports / Commission â€” 1
- 13.15 Reports / Settlement â€” 1
- 13.16 Reports / Payout â€” 1
- 13.17 Reports / Reconciliation â€” 1
- 13.18 Reports / Dates â€” 1
- 13.19 Reports / Seller filters â€” 1
- 13.20 Reports / Category filters â€” 1
- 13.21 Reports / Status â€” 1
- 13.22 Reports / Pagination â€” 1
- 13.23 Reports / Totals â€” 1
- 13.24 Reports / Charts â€” 1
- 13.25 Reports / CSV â€” 1
- 13.26 Reports / Excel â€” 1
- 13.27 Reports / Permission scope â€” 1
- 13.28 Reports / Formula protection â€” 1
- 13.29 Reports / Customer groups â€” 1
- 13.30 Reports / Vouchers â€” 1
- 13.31 Reports / Marketing â€” 1
- 13.32 Reports / Visits and conversion â€” 1
- 14.1 System / General settings â€” 1
- 14.2 System / Store details â€” 1
- 14.3 System / Branding â€” 1
- 14.4 System / Email â€” 1
- 14.5 System / Notifications â€” 1
- 14.6 System / Payments â€” 1
- 14.7 System / Shipping â€” 1
- 14.8 System / Checkout â€” 1
- 14.9 System / Users â€” 1
- 14.10 System / Roles â€” 1
- 14.11 System / Activity â€” 1
- 14.12 System / Audit â€” 1
- 14.13 System / Health â€” 1
- 14.14 System / Queue â€” 1
- 14.15 System / Scheduler â€” 1
- 14.16 System / Backup â€” 1
- 14.17 System / Maintenance â€” 1
- 15.1 Standards / Authorization â€” 1
- 15.2 Standards / CSRF â€” 1
- 15.3 Standards / IDOR â€” 1
- 15.4 Standards / SQL safety â€” 1
- 15.5 Standards / Escaping â€” 1
- 15.6 Standards / Mass assignment â€” 1
- 15.7 Standards / Privacy â€” 1
- 15.8 Standards / Transactions â€” 1
- 15.9 Standards / API compatibility â€” 1
- 15.10 Standards / Migration preservation â€” 1
- 15.11 Standards / Indexes â€” 1
- 15.12 Standards / Query growth â€” 1
- 15.13 Standards / Responsive UI â€” 1
- 16.1 Verification / Authentication â€” 1
- 16.2 Verification / Role matrix â€” 1
- 16.3 Verification / Denied routes â€” 1
- 16.4 Verification / Validation â€” 1
- 16.5 Verification / Status â€” 1
- 16.6 Verification / History â€” 1
- 16.7 Verification / Search â€” 1
- 16.8 Verification / Pagination â€” 1
- 16.9 Verification / Exports â€” 1
- 16.10 Verification / Isolation â€” 1
- 16.11 Verification / Groups â€” 1
- 16.12 Verification / Fields â€” 1
- 16.13 Verification / Localisation â€” 1
- 16.14 Verification / Conversions â€” 1
- 16.15 Verification / Voucher safety â€” 1
- 16.16 Verification / Template security â€” 1
- 16.17 Verification / Consent â€” 1
- 16.18 Verification / Finance â€” 1
- 16.19 Verification / Analytics â€” 1
- 16.20 Verification / SQLite â€” 1
- 16.21 Verification / MySQL â€” 1
- 16.22 Verification / Regression â€” 1
- 16.23 Verification / Browser widths â€” 1
- 16.24 Verification / Pint â€” 1
- 16.25 Verification / JS â€” 1
- 16.26 Verification / Build â€” 1
- 16.27 Verification / Composer checks â€” 1
- 16.28 Verification / Dependency audits â€” 1
- 16.29 Verification / Whitespace â€” 1
- 17.1 Integration / Phase 13 additions â€” 1
- 17.2 Integration / Phase 14 additions â€” 1
- 17.3 Integration / Phase 15 integration â€” 3
- 18.1 Documentation / Audit â€” 1
- 18.2 Documentation / Supplementary acceptance â€” 1
- 18.3 Documentation / Implementation report â€” 1
- 18.4 Documentation / User guide â€” 1
- 18.5 Documentation / Progress â€” 1
- 18.6 Documentation / Master report â€” 1
- 18.7 Documentation / Phase reports â€” 1
- 19.1 Safeguards / Data preservation â€” 1
- 19.2 Safeguards / External side effects â€” 1
- 19.3 Safeguards / Dependencies â€” 1
- 19.4 Safeguards / Release controls â€” 1
- 20.1 Acceptance / Totals and evidence â€” 1
- 20.2 Acceptance / Release assessment â€” 1


## Evidence update · 31 December 2026

Keep the reported baseline at 43/44 original and 359/366 supplementary. No new checklist points awarded.

- Authenticated temporary SQLite Chromium checks covered the coupon list and forms, settings, product images and sidebar at 390, 768, 1024, 1280 and 1440 px. See storage/app/catalogue-refresh/before and after.
- Marketplace targeting and seller coupon creation passed independently. Seller edits stay outside the admin form.
- Open verification covers a successful real 5 MiB upload and a maximum-size batch after approved server reconfiguration.
- Catalogue work ends at read-only export and package checks. Owner approval and the image package remain outstanding.


## Media settings follow-up · 31 December 2026

Focused in-memory SQLite PHPUnit passed 11 tests and 250 assertions, covering access, setting limits, revisions, banners, category and brand images, seller uploads and gallery rollback, removal and replacement. Authenticated Chromium used temporary SQLite and storage with the real php.ini and no upload-size overrides. The same running server accepted exact 5 MiB and 10 MiB PNG uploads at their corresponding limits. Chromium rejected each one-byte overflow. Direct multipart submissions bypassing the browser check returned 422 for photos.0. Settings persisted through 5 → 10 → 5 and both saved images remained. New settings require no server restart.

Screenshots are under storage/app/catalogue-refresh/media, including settings-5.png, settings-10.png, uploaded-5.png, uploaded-10.png, rejected-5.png, rejected-10.png and retained-images.png. The existing Apache workers still need a one-time Laragon restart to adopt the new local php.ini. Acceptance totals unchanged.


## 1 January 2027 - Catalogue readiness

- Verified the unchanged manifest, 87 candidates, 13 exclusions, 870 distinct SKUs, 447 filenames and conservation of 5,922 eligible units. See PHASE_15_FINAL_QA_REPORT.md for evidence.
- Awaiting original artwork, package validation, physical allocation and owner approval. Live import remains outside this checkpoint.
- Original 43/44 and supplementary 359/366 remain unchanged. No acceptance credit added.


## 1 January 2027 - Pilot pending approval

Six of 447 files prepared. Visual approval, full package checks, final mapping, stock, tax and import authorization remain pending. Acceptance unchanged at 43/44 and 359/366.


## Limited catalogue imported locally - 1 January 2027

Local ecommerce_marketplace now contains the approved update to products 1, 4, 5 and 7 through 28. The 250 selected variants hold 1,790 units and the remaining 75 products hold 4,922. Total inventory is unchanged at 6,712. The limited package uses 136 of 447 images. The remaining 311 are deferred.

- [x] Owner approved the limited mapping, synthetic taxes, images and stock for local development.
- [x] Pass the original rollback assertion and all 124 regression cases with isolated storage.
- [x] Verify the 96-table backup, package digest, image hashes, local target and inventory before import.
- [x] Reconcile all selected SKUs and the 75 untouched products, historical orders and financial rows.
- [x] Check storefront, filters, galleries, zoom, pricing, stock, cart, wishlist, quote, admin edit and seller product retrieval. Capture responsive screenshots.
- [ ] Obtain separate authorization before any staging release. Production tax classification and physical stock verification remain outside this demo.


## Customer management | 2 January 2027

- [x] Customer list excludes notes, addresses and forms. View and Edit use labelled icons.
- [x] Chromium checked list, View, Edit, sidebar and account menu at 390, 768, 1024, 1440 and 1920 px. Local evidence is in storage/app/customer-management-qa.
- [x] Synthetic searches, pagination, default and inactive assignments, CSV and XLSX totals, private notes, order links, returns, refund status, support ticket visibility, address privacy, inline password errors, suspension and activation passed.
- [x] Feature checks cover denied access, customer-only scope, escaped notes and audited activity.
- [ ] Future scope requires explicit authority before profile, custom answer or address editing.
