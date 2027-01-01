## 2 January 2027 | Local regression on development at 7b1ce22

Sequential PHPUnit passed 237 tests and 4,302 assertions in 333.724 seconds. The focused multi-seller case passed 397 assertions, included in that total. It compares each linked destination's paginator total with its card and checks exclusion of a shared order from an exclusive seller filter. Tests include denied access, ownership, changed variant and SKU, unavailable listing, price changes, invalid quantities and insufficient inventory. Pint, node --check on all six resources/js modules, the Vite production build and git diff --check passed. Vite warned that optional fontaine is absent.

Authenticated Chromium workspace checks passed at 390, 768, 1024 and 1440 px. See storage/app/admin-qa/final-ui/before (40 PNGs) and after (41 PNGs including compact.png). Each width includes the same ten page suffixes as jan01. The after fixture uses an approved product and confirmed order with an active offer to exercise links and reorders. The before fixture lacked a live offer. The after fixture adds a temporary journal cover. Both views exposed a linked thumbnail and the list image decoded successfully. The run checked permitted dashboard destinations without redirects, menu ordering, compact persistence and tooltips, responsive overflow, search and reset, linked titles, cart counts of one then two, duplicate click protection, notifications, seller registration and staff pagination.

The HTTPS browser journeys seller, address, multi, quote, no-tax, no-shipping and storefront completed against temporary fixtures. Coverage included profile rejection and approval, synthetic payout reservation, staff access, inventory, cross-seller isolation, account and address flows, guest and member checkout, pending rules, coupons, network failure, stale responses, quote expiry and shared-order isolation. The storefront run also checked navigation, filters, pagination, gallery, comparison, wishlist and cart. An initial combined staff visit assertion and a subsequent gallery selection failed intermittently. The rerun passed after separating status and count assertions, waiting for the signed-in page to settle and verifying both viewer thumbnails before selection. The original causes remain unconfirmed.

The authenticated admin matrix passed 87 route entries at 390, 768, 1024, 1440 and 1920 px, including filter expansion, active navigation and horizontal overflow checks. The full admin session, clothing, catalogue and native upload limit journeys passed. The archive storage/app/admin-qa/final-ui/screenshots.zip contains 40 before and 41 after PNGs.

### Finance investigation

The synthetic two-seller COD test reproduced null commission_minor and hold_days when no applicable rule covered a sale. SellerFinance checks active rules, effective dates, seller and category. A single uncovered line leaves both group terms unknown. Existing tests verify priority, a disabled rule falling back to another rule, unchanged prior entries and balance withholding. This explains one reproducible cause. It cannot establish which historical agreements applied. Obtain approved terms and reconcile affected balances before payment.

The same fixture had zero invoice versions after placement. A confirmed order's first authorized summary request created a summary. The selected seller's first document request created its own invoice. Repeated requests reused the version and a separate credit brought the total to three. Unauthorized seller access was denied. InvoiceController requires placement and confirmed history. Confirm whether on-demand issuance meets the business requirement and reconcile any missing historical documents separately. No historical data was changed.

### Open checks

Reviewed docs/implementation/MANUAL_QA_CHECKLIST.md and the admin, phase 9 to 12 and phase 13 to 15 registers. This pass does not certify every manual combination. Owner visual review, physical-device and screen-reader checks, exhaustive permissions, large datasets and media boundary checks remain open. Preserve original 43/44 and supplementary 359/366. Partial IDs are 10.20, 10.21, 11.23, 11.24, 11.25 and 17.3. External 6.34 and deployment and recovery 15.12 remain open. Production integrations, monitoring, off-site recovery and release authorization require separate evidence. The 311 deferred catalogue images remain untouched.

See ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md for the full file list and admin browser findings.

## 1 January 2027 owner requirements | Local QA through 2 January 2027

The final sequential SQLite PHPUnit run passed 237 tests with 4,257 assertions in 547.115 seconds. The focused 6 tests and 387 assertions overlap that total. An earlier run passed 236 of 237 while source and build assets were changing. The backup test passed alone with 13 assertions and again in the full rerun with stable inputs. The overlap is a possible cause, unconfirmed. Existing process-specific fake storage was retained. Laravel Pint, node --check for all three edited modules, Vite production build and git diff --check passed. Vite reported an optional fontaine warning. No dependencies were added. Chromium passed the isolated workspace checks at all four widths.

Chromium used isolated SQLite fixtures, a real local admin login and the storefront token returned by the local login API. The workspace run passed at 390, 768, 1024 and 1440 pixels. Each width has 10 before and 10 after PNGs under storage/app/admin-qa/jan01/before and storage/app/admin-qa/jan01/after. File suffixes are Catalogue, Operations, dashboard, orders, detail, registration, approved, admin-order, closed and account. The after fixture includes a synthetic order item for SKU checks that was absent from the original empty-line fixture.

The Account heading displacement fell from 96 px to 0 px at every width. Header bounds were stable, the floating panel fit inside the viewport, and keyboard focus, arrows, Escape and outside dismissal passed. The main page had no horizontal overflow. Wide tables retain local scrolling. The browser checked exact menu sequencing, default Catalogue expansion, active Orders highlighting, quick links, no results, reset, order details and staff controls. With 21 orders the customer saw 20 then 1, while view-only seller staff saw a four-row preview and pages of 15 then 6. Additional isolated checks covered a restricted support account, incomplete registration, duplicate rejection without losing inputs, pending verification, rejection and suspension. The last two states used fixture changes. No real seller or customer was altered.

To reproduce the main run from PowerShell, set $env:QA_STAGE='workspace' and run py -3.13 -B tests/admin_browser.py. This refreshes the after directory. The local screenshots are ignored evidence, outside the Git diff. The run did not exercise every seller editor or payment, invoice, settlement and case action in a browser. It did not use live identities, external couriers, real funds or staging.

1. Catalogue now opens on Overview with Categories, Products, Brands, Attributes, Inventory and Storefront content in that order. The shared script sorts only links already permitted by Blade.
2. My account groups Support tickets, Seller workspace, Notifications and My orders. Recent orders link to their own details. Opening the seller page does not create a business.
3. My orders shows placement, products, quantities, seller counts, statuses and totals. The existing scoped API handles search, status and newest-first pagination. Clear filters restores the list.
4. Customer order detail uses saved addresses, seller and variant lines, payment attempts, GST components and history. Existing eligibility checks control documents, tracking and adjustments. Public product images are current previews when available. No delivery method is inferred from a shipping fee.
5. Seller registration spans the hidden sidebar column and uses two fields per row on wider screens. A verified owner cannot repeat a legal business name after case and whitespace normalization. Distinct businesses remain supported. Review, rejection, suspension and permission gates remain in force. The four-order dashboard preview no longer truncates view-only staff order pages.
6. Operations now lists Customers, Orders, Sellers, Order Statuses, Shipping rules, GST rules, Support and Coupons in that order.
7. Admin order detail groups seller items, invoices, parcels, adjustments, payments, totals, addresses, status history and notes. Customer-visible messages and private notes remain separate. Gateway payment references require management access.
8. The shared Account disclosure floats above content. Use the arrow keys to move between My profile and Sign out. Escape returns focus to Account. Outside clicks close it. Sign out retains POST and CSRF protection.

Read-only reconciliation of local order 7 found confirmed and paid status and one captured Razorpay test attempt for INR 5,305.14. Merchandise INR 4,497.00 less INR 0.00 discounts plus INR 75.00 shipping and INR 733.14 additional GST equals INR 5,305.14. INR 53.46 already included plus INR 733.14 gives total GST INR 786.60.

| Seller order ID | Merchandise INR | Gross ledger INR | Stock before and after |
| --- | ---: | ---: | --- |
| 10 | 499.00 | 534.40 | 13 to 12 |
| 11 | 949.00 | 1,172.92 | 14 to 13 |
| 12 | 3,049.00 | 3,597.82 | 39 to 38 |

Each confirmed group has one unit and one commit. No units remain reserved on these three rows. Current on-hand stock was 6,707 including 1,787 on the selected products. Five order commits since the clothing transfer explain the change from 6,712. Three belong to this order.

The three sale entries total INR 5,305.14. Commission and hold days are null on all three. SellerFinance treats missing terms as exceptions, so no net payable can be certified. No invoice_versions rows were present for this order. Document downloads can create versions and were deliberately excluded from the read-only check. No financial records were changed.

Keep the existing acceptance totals of 43/44 and 359/366 unchanged. This local UI pass does not certify the outstanding release checks. Review missing commission and hold terms, invoice issuance and deployment prerequisites before staging sign-off. Preserve the 311 deferred images and the source workbook. The working tree includes earlier catalogue changes. Nothing was staged, committed, pushed or deployed.

## 31 December 2026 | Product image defect at a959d77

Read-only inspection found 100 public demo SVG references, including media 100 on product 100. Its file exists. A synthetic editor reproduced a 404 from the authenticated raster preview and a 403 after confirming a CSRF-protected multipart POST. Both edit and update require products.view, products.approve and products.update. The controller rejected the legacy path after product ownership checks. The account used for the original report was not inspected or changed.

### Results

Focused SQLite PHPUnit passed 11 tests with 114 assertions. Consolidated SQLite PHPUnit passed 236 tests with 4,124 assertions, including the focused tests. Previous baseline was 233 tests with 4,094 assertions. Acceptance remains 43/44 and 359/366.

- The first consolidated run overlapped a focused run on the same fake public disk and failed the rollback file assertion with a different UUID. A standalone rerun with a dedicated temporary storage root passed all 236 tests without changing the assertion.
- The SQLite and synthetic storage checks covered unauthorized staff, foreign product and seller access, SVG rejection, incomplete and oversized batches, ordering, alternative text, primary removal and replacement, shared file retention, missing previews and rollback after a failed review submission.
- Chromium at 390, 768 and 1440 px reproduced the original 403. After correction the SVG endpoint still returned 404, the editor rendered a fallback and the authorized POST returned 302. Reopening showed zero images. A separate HTTPS run verified Cancel retained an unsaved caption and the selection, then verified the removal notice. Two selections and Escape were checked at 1440 px.
- The HTTPS catalogue journey saved one image followed by four PNGs totalling about 20 MB with isolated server limits of 6M per upload and 64M per request. It verified the chosen primary, alt text, admin list, home and catalogue cards, gallery, enlarged viewer, wishlist and cart at all three widths. Comparison was checked at 390 px.
- Pint, node --check resources/js/admin.js, Vite build and git diff --check passed. Vite reported optional fontaine support missing. One refresh coincided with a Vite rebuild and returned 500. The isolated rerun passed at all three widths.
- The 23 local PNGs in storage/app/admin-qa/product-images-20261231 cover the original broken preview, corrected fallback, confirmation, pending uploads, saved images, admin list and storefront galleries. They contain synthetic data and are ignored by Git.

### Boundaries

Only public demo-qa SVG references are detachable as legacy placeholders. Managed raster files are deleted after commit only if no public product media record still references the path. Other out-of-scope paths remain protected. Display order starts at zero. When the selected primary is removed, the first remaining image in display order becomes primary. Zero images are allowed. Validation redirects require selecting local files again. No live mutations, production verification, role edits, dependency changes or workbook changes were performed.

### Changed files

- `ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md`
- `CODEX_HANDOVER.txt`
- `DEVELOPMENT_PROGRESS.md`
- `PHASE_15_FINAL_QA_REPORT.md`
- `app/Http/Controllers/AdminCatalogueController.php`
- `app/Http/Controllers/Api/V1/Admin/ProductModerationController.php`
- `app/Http/Controllers/Api/V1/Catalog/CatalogController.php`
- `app/Http/Controllers/Api/V1/Checkout/CheckoutController.php`
- `app/Http/Controllers/Api/V1/Seller/ProductMediaController.php`
- `app/Http/Controllers/Storefront/DiscoveryController.php`
- `app/Http/Controllers/Storefront/HomeController.php`
- `app/Models/ProductMedia.php`
- `app/Services/StorefrontContent.php`
- `resources/js/admin.js`
- `resources/views/admin/product-review.blade.php`
- `resources/views/admin/review.blade.php`
- `resources/views/components/admin-product-image-card.blade.php`
- `resources/views/components/admin-product-images.blade.php`
- `resources/views/components/admin-shell.blade.php`
- `resources/views/errors/403.blade.php`
- `resources/views/storefront/catalog/show.blade.php`
- `resources/views/storefront/components/product-card.blade.php`
- `tests/Feature/AdminPortalTest.php`
- `tests/visit_browser.py`

## 30 December 2026 | Admin presentation regression

Final isolated SQLite regression passed 233 tests with 4,094 assertions. The previous baseline was 233 with 4,093. The extra assertion checks the Inventory reconciliation column. The final focused run passed 14 tests with 295 assertions and overlaps the full suite. HTTPS Chromium passed 87 authenticated cases at five widths. The local screenshot index contains 989 PNG files, including comparison and intermediate states. Acceptance remains 43/44 and 359/366.

The HTTPS matrix passed 87 authenticated cases with 390, 768, 1024, 1440 and 1920 px viewport checks, plus a login layout check. The matrix verified active navigation where applicable, filter disclosure, connected header submit buttons and page overflow. A follow-up eight-case run included the offer-specific Inventory page, product preview and Escape focus return. Screenshots were reviewed as contact sheets with selected larger views. Empty fixtures provide layout evidence only. The detailed coverage table and changed file inventory are in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md.

Isolated operations passed at all five widths with low-stock filtering, CSV and XLSX, movement CSV, synthetic adjustments, carts and email outcomes. The voucher draft check passed. Isolated finance passed at five widths with ledger, discrepancy, payment and payout reports and masked exports. Additional checks covered synthetic credit, payment review, payout rejection, seller statements, refund messaging and commission reversal. No live funds or communications were used.

The initial focused and consolidated PHPUnit runs each encountered a Windows compiled-view rename conflict. The browser now compiles Blade into its own temporary folder. A separate retry of the location and Inventory cases passed 2 tests with 74 assertions. A first screenshot sweep also found System Health overflow at 390 px. The grid was corrected and the subsequent five-width pass succeeded. An exploratory capture left a locked temporary SQLite file at cleanup. The two temporary fixture files were removed after the lock cleared. Later runs used fresh temporary directories. The independent admin workflow passed at 390, 768 and 1440 px, including product approval, metadata import, filtering, support, seller groups and template management. A separate run exercised the compact campaign actions through archive in memory. The screenshot index covers 989 PNG files across nine directories. The frontend build passed with an optional fontaine warning. Pint, all five JS syntax checks and Git whitespace checks passed. No change to the 43/44 or 359/366 acceptance registers.

## 30 December 2026 | Admin coverage and checkout recovery

### Recovered verification

| Check | Evidence and outcome |
|---|---|
| Focused PHPUnit | 6 tests, 123 assertions. Overlaps the consolidated run. |
| One consolidated PHPUnit run | In-memory SQLite. 233 of 233 tests passed, 4,093 assertions, 241.414 seconds. Previous baseline 232 and 4,085. Exit 0. |
| Stable inputs | The newest application, test or template timestamp was 01:14:00 IST. The build manifest was written at 01:14:19. The full test log was created at 01:14:29 and completed at 01:18:45. No later writes in app, resources, tests, public/build, routes, config or database/migrations were found on recovery. This is timestamp evidence, without a pre-run checksum. |
| Browser matrix | Exit 0. Sign-in and 87 authenticated cases at 390, 768 and 1440 px. 49 filter panels checked closed and open. The admin-only run passed customer filters, taxonomy, pagination, moderation, simulated voucher history, restricted staff denials and activity. |
| Forms and modals | Category and product persistence, five images and primary selection after refresh, unsaved edit warning, invalid CSV recovery, metadata import, confirmation, focus return and outside click. Settings panels and form associations checked. Additional screen coverage and limits are in the route matrix. |
| Checkout | Synthetic HTTPS service with temporary SQLite, isolated storage and test identities. Both guest and member reached all four steps at each width. Verified separate billing, malformed PIN blocking, network failure, preserved fields on retry, expired quote and server refresh. Separate missing-tax and missing-shipping tests returned the expected pending component and no payment controls, including after retry. |
| Multiple sellers | Synthetic INR 272.00 COD order, two seller groups, coupon rejection and removal, applied coupon, no available methods, stale response, quote refresh and stock isolation passed. No real payment. Razorpay retry, capture and expiry are covered by automated doubles, without a live provider or webhook test. |
| Lightbox | Visual inspection at all three widths. Chromium measured 24 px SVGs in equal 46 px controls, with less than 1 px center deviation. Previous and next also matched the image area center. Covered keyboard, swipe events, wraparound, thumbnail state, counter, Escape and backdrop dismissal. |
| Static checks | Pint dirty formatting passed. Both changed JavaScript files passed node syntax checks. Vite built successfully with an optional fontaine optimization warning. Git whitespace check passed. No schema change or MySQL migration run. |

The manual base fixture returned 201 with shipping and tax pending. The immediate click reached Review. Clock advance reproduced the Address reset on expiry. History restoration had a second reset path. Both now require fresh server pricing instead of discarding the checkout step. The exact timing of the owner's click was not observed. The valid fixture uses paid delivery, seller registration and per-offer tax. One INR 94.50 paperback order was below the configured INR 100 COD minimum. Tests used the eligible hardcover without changing the minimum.

At recovery, the full, matrix and admin-only processes had already exited successfully. Their temporary logs were ui-full.log, ui-matrix.log and ui-ADMIN.log. No duplicate full run was started. Checkout JavaScript had changed after the earlier browser runs. Only the quote, no-tax, no-shipping and multi journeys were repeated against the final bundle. All four returned exit 0. Temporary logs use recovery- followed by the journey name and .log.

### Evidence

The private archive `storage/app/private/qa-admin-checkout.zip` contains 229 unique PNG names. File signatures, end markers, named viewport widths and archive integrity were checked. Original captures are under `storage/app/private/qa-admin-checkout/`. The 35 refreshed checkout captures in `storage/app/private/qa-admin-checkout-final/` take precedence in the archive. No screenshots are staged.

- Admin files are mapped by route in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md. Examples include `admin-customers-filter-390.png`, `admin-finance-ledger-filter-768.png` and `admin-catalogue-categories-filter-1440.png`.
- Gallery examples include `enlarged-390.png`, `enlarged-768.png` and `enlarged-1440.png`.
- Four-step evidence uses `guest-` or `member-`, followed by `address`, `delivery`, `review` or `payment`, then the width. Examples include `guest-payment-390.png` and `member-review-1440.png`. Negative cases are `no-tax.png` and `no-shipping.png`. The multi-seller receipt is `confirmation.png`.

No known failure remains in the exercised paths. The matrix does not claim all write operations or exports were individually executed. Chromium touch events are synthetic. Physical devices, assistive technology, other engines, real integrations and production settings were outside this pass.

Original acceptance remains **43/44** and supplementary acceptance **359/366**. No additional requirement was marked complete. Razorpay webhook integration, eight Composer advisory reviews, production infrastructure and provider approvals remain separate pending work.

## 30 December 2026 | Admin and gallery regression

- Clean Git baseline development 130b405. No changes to schema, dependencies, global PHP settings or the development database. No production services used.
- Focused SQLite runs passed 3 tests with 84 assertions and 4 tests with 256 assertions. These overlap with the final PHPUnit run of **232 tests, 4,085 assertions, 357.310 seconds**, including product publication, staff authorization, metadata validation and rollback, CSV and XLSX exports, image persistence, merchandising and checkout. Used the project PHPUnit binary with process-local CLI opcache. Application and build files were stable during regression.
- Pint dirty formatting, node syntax checks on admin.js, app.js and dialogs.js, Python browser test syntax, npm run build and git diff --check passed. Vite flagged optional fontaine fallback optimization. No package installed.
- HTTPS Chromium used temporary SQLite, storage and synthetic records. QA_JOURNEY=catalogue passed at 390, 768 and 1440. Checked single-open navigation, nested active links, desktop toolbar row, filters, import validation, inside and outside clicks, dismissal guard, focus return, all six review panels and header actions. At 390 declining navigation retained the edit. The process-only 6M/64M/20 upload settings accepted four additional PNGs alongside one saved image. All five survived reload with the selected primary caption and radio checked at each width.
- The public gallery passed counter wrap, thumbnail selection, keyboard arrows, Escape, backdrop, inside click, synthetic touch swipe and page synchronization. Compare, wishlist and cart paths also ran. QA_FEATURED_ONLY passed category and product placement and stock removal. QA_ADMIN_ONLY passed taxonomy, pagination, customer rating filter and moderation, simulated voucher history, staff role changes and support denials for ratings and staff review. The supplemental browser harness used a temporary copy during PHPUnit and its tested selectors and assertions were then copied into tests/visit_browser.py.
- The private archive `storage/app/private/qa-20261230.zip` contains 85 PNGs. Checked file signatures, named viewport widths and archive integrity. In `storage/app/private/qa-20261230/` use the pattern `<name>-<width>.png` with 390, 768 or 1440. Names include collapsed, active, products, products-filter, import, feedback, ratings, staff-review, add-product, edit-product, images, gallery and enlarged. The feedback captures show a populated review with escaped synthetic markup. Noise PNGs are deliberate large upload fixtures.
- No confirmed unresolved defect in the exercised paths. Browser coverage was targeted. Physical touch devices, other browser engines, screen readers and every individual management form were not separately verified. The default Apache OpenSSL failed locally. The successful harness used QA_OPENSSL pointing to the Git mingw64 executable. No production upload configuration changed.
- Original 43/44 and supplementary 359/366 unchanged. Eight Composer advisory reviews and external production requirements remain pending separately.

## 29 December 2026 | Second local acceptance follow-up

Base b9ea909. The local SQLite and Chromium checks use synthetic records only. There is no schema change. The previously reported 71 migrations and 96 tables are historical evidence only. No fresh MySQL migration or restore was required. The workbook, global PHP settings, development database and storage links were left untouched.

The real PHP upload probe and configuration requirements are recorded in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md. Four valid near-limit uploads and one retained image were checked on reopen. HTTPS Chromium verified three viewport widths for catalogue editing, gallery keyboard navigation and enlargement, order list and detail, admin template pages and seller preset selection. The older admin navigation and storefront, tracking, sales reports, featured placement and shared-order checks also passed.

The isolated multi-seller test passed 333 assertions after adapting PDF extraction to Windows Xpdf file input. Customer and seller emails used an array transport. The test verified order grouping, pending payment wording, deduplication, recipient addresses, PDF structure and extracted seller references. Earlier targeted counts overlap and are not additive.

The consolidated in-memory SQLite regression passed all 232 tests with 4,066 assertions in 344.398 seconds. The remaining Chromium journeys passed, including seller, address, replacement, notice, taxonomy, pagination, moderation, voucher history and staff permissions. The taxonomy journey now opens Filter before Add New. Pint, changed JavaScript syntax checks and the Vite build passed. The private archive storage/app/private/qa-20261229.zip contains 94 verified synthetic PNGs. Viewport evidence covers 390, 768 and 1440 pixels. The final 2M reproduction identified gallery-3.png and retained the original image.

At development b9ea909 there are 48 unstaged paths (39 modified, one deleted, eight new). Include the new files and the robots route change together during owner review. No schema change. Acceptance remains 43/44 and 359/366. Before release, review the eight Composer advisories and approve serving PHP limits of 6M per file, 64M per request and 20 files. Keep indexing disabled pending approval.

### Local change inventory

```text
 M ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md
 M ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md
 M ADMIN_PANEL_USER_GUIDE.md
 M CODEX_HANDOVER.txt
 M DEVELOPMENT_PROGRESS.md
 M PHASE_11_SELLER_DASHBOARD_REPORT.md
 M PHASE_13_TO_15_ACCEPTANCE_CHECKLIST.md
 M PHASE_15_FINAL_QA_REPORT.md
 M app/Http/Controllers/AdminCatalogueController.php
 M app/Http/Controllers/AdminNoticeController.php
 M app/Http/Controllers/AdminReviewController.php
 M app/Http/Controllers/Api/V1/Orders/InvoiceController.php
 M app/Http/Controllers/Api/V1/Payments/PaymentWebhookController.php
 M app/Http/Controllers/Api/V1/Seller/PortalController.php
 M app/Http/Controllers/Storefront/DiscoveryController.php
 M app/Jobs/DeliverOrderNotice.php
 M app/Services/OrderNotices.php
 M config/storefront.php
 M docs/implementation/MANUAL_QA_CHECKLIST.md
 D public/robots.txt
 M resources/css/storefront.css
 M resources/js/admin.js
 M resources/js/app.js
 M resources/js/seller-portal.js
 M resources/views/admin/notices.blade.php
 M resources/views/admin/product-form.blade.php
 M resources/views/admin/review.blade.php
 M resources/views/components/admin-product-images.blade.php
 M resources/views/components/admin-shell.blade.php
 M resources/views/layouts/storefront.blade.php
 M resources/views/storefront/account/seller.blade.php
 M resources/views/storefront/catalog/index.blade.php
 M resources/views/storefront/catalog/show.blade.php
 M routes/api.php
 M routes/web.php
 M tests/Feature/AdminPortalTest.php
 M tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php
 M tests/Feature/ShippingManagementTest.php
 M tests/admin_browser.py
 M tests/visit_browser.py
?? app/Services/IssuedInvoice.php
?? app/Services/OrderEmail.php
?? app/Services/StorefrontSeo.php
?? resources/robots-production.txt
?? resources/views/admin/email-editor.blade.php
?? resources/views/admin/email-templates.blade.php
?? resources/views/admin/notice-form.blade.php
?? resources/views/admin/order.blade.php
```

### Dependency review

Strict Composer validation and platform requirements passed. npm audit reported zero vulnerabilities. Composer audit reported eight advisories affecting four packages. No dependency update was authorised. Review before release and approve compatible upgrades, then rerun dependency audits and regression.

| Package | Severity | Advisory IDs |
| --- | --- | --- |
| egulias/email-validator | High | PKSA-q5t3-8g8c-p7t9, PKSA-vkg8-98zx-4wms, PKSA-drj8-zmg7-q2hs |
| league/commonmark | Medium | PKSA-xfng-ksst-nh51 |
| masterminds/html5 | High, medium, medium | PKSA-7dv8-vm1j-5q8t, PKSA-bhsb-cczp-5nys, PKSA-6wck-thwd-6py1 |
| nette/utils | Low | PKSA-n1cr-865k-z8y6 |

No production indexing, third-party registration, live communications, financial or courier activity was authorised. Acceptance remains 43/44 original and 359/366 supplementary.

## 28 December 2026 | Manual acceptance corrections | development eeddb8b

Started clean. Local changes remain unstaged. No development database, storage link, dependency, workbook, deployment or Git write. The status registry reuses versioned preferences and audits. No migration or MySQL restore was needed.

SQLite PHPUnit passed 230 tests and 3,978 assertions in 313.640 seconds. A subsequent focused rerun passed 9 tests and 149 assertions after minor layout corrections. Counts overlap. HTTPS Chromium passed the catalogue admin journey at 390, 768 and 1440 pixels. See storage/app/private/qa-catalogue-20261228.zip and PHASE_15_FINAL_QA_REPORT.md. Original 43/44 and supplementary 359/366 remain unchanged.

An additional HTTPS run decoded the saved product images on homepage and catalogue cards, product detail gallery, customer wishlist and cart at all three widths. Comparison image decoding was checked at 390 pixels. The dedicated catalogue journey ran, the broader legacy browser journeys were not rerun. The full PHPUnit run began before the last presentation-only corrections. Focused tests and browser checks covered the final layout.

Owner review pending. Check approved edits, seller isolation, tab behaviour and live server media mapping in the authorised environment. No new executable states. Proposed commit message is "feat: standardize admin catalogue management, image delivery and order labels".

The isolated public disk held the uploaded file. No public/storage link was present in this workspace. The HTTPS harness forwards category requests to the app. A generic storage route collided with Laravel's signed local file handler and reproduced HTTP 403. The corrected route is limited to catalogue and product paths. Tests checked PNG bytes, JPEG replacement, removal and denial of stale URLs. The browser decoded the uploaded category image after refresh in admin and on the homepage. No owner database or live server inspection was performed.

The ZIP contains 33 verified PNGs covering the product table closed and open, product add, edit and images, order label list, add and edit, the selected order filter, and both category views at three widths. The native select popup is outside the screenshot. PHP formatting, JavaScript syntax, Vite build and Git whitespace checks passed. The consolidated suite includes checkout, approval, stock reversal and ledger coverage. No external providers exercised.

Changed areas include routes/web.php, admin catalogue, review, taxonomy, status and settings controllers, seller product and media controllers, shopping cart lists, CatalogueImage and CatalogueSubmission, admin and storefront Blade views, admin.js and app.js, AdminPortalTest, admin_browser.py and visit_browser.py. See the implementation report, user guide and manual checklist for operating limits.

## 28 December 2026 | Premium storefront regression

The final consolidated PHPUnit run passed **228/228 tests with 3,927 assertions** in 234.695 seconds on isolated in-memory SQLite. Exit code 0. No files in app, resources, tests, routes, config or public/build changed during the run. This includes backup verification. The focused development run passed 8 tests with 62 assertions and overlaps the suite. Logs in Windows TEMP are premium-full.log and premium-focused.log.

| Chromium evidence in Windows TEMP | Result |
| --- | --- |
| premium-storefront.log | Passed home, keyboard departments, mobile menu, auth page rendering, dashboard, category, search, price filter, sort, page two, gallery, specifications, option selection, comparison, wishlist and cart add, update and remove. |
| premium-address.log | Passed synthetic address ownership, dismissal and confirmed removal. |
| premium-multi.log | Passed separate billing validation, invalid coupon, removal, missing tax, network failure, expired and stale quotes, unavailable payment, refreshed quote, synthetic INR 272.00 order, order detail and seller stock isolation. |
| premium-login.log | Passed staff, finance, seller and customer login, dashboard and rejection checks with temporary sessions and tokens. |

Responsive checks exercised 390, 768 and 1440 px. Fixed legacy rules hiding mobile cart actions and mobile pagination, clipping category art and wrapping Compare. The catalogue run passed again after adding variant specifications. Browser checks sample key journeys. They do not certify every route, assistive technology, browser or device.

**Visual evidence** is in %TEMP%\marketplace-premium-28 and %TEMP%\marketplace-premium-28.zip, 28 synthetic PNGs. Desktop examples include homepage.png, navigation.png, catalogue.png, search.png, product.png, cart.png, address.png, delivery.png, payment.png, confirmation.png, login.png, account.png and order.png. Mobile examples include mobile-homepage.png, mobile-catalogue.png, mobile-product.png, mobile-cart.png, mobile.png (delivery) and review.png.

Pint dirty, JavaScript syntax and Vite production passed. The optional fontaine warning remains. The offline npm check printed zero vulnerabilities. Offline Composer audit could not complete. Neither lockfile changed. Retain the preceding audit evidence and refresh advisories before release. The existing isolated market-mysql.log confirms 71 migrations, 96 tables, contention checks and settlement net 12,000 minor units with zero difference. No schema or transaction changes required replay. No production or development data audit was performed.

Acceptance remains 43/44 original and 359/366 supplementary. Owner walkthrough and all external production gates remain open.

## 28 December 2026 | Consolidated local verification

**Passed on development at 8e7632c with uncommitted changes.** The final in-memory SQLite PHPUnit run passed 227 of 227 tests with 3,911 assertions in 250.926 seconds. The process exited successfully. The log is in %TEMP%\market-resume-full.log. The focused admin run in market-resume-focused.log passed 6 tests with 161 assertions. These tests overlap the suite and are excluded from its count.

### Regression investigation

The earlier 226/227 run failed during encrypted application backup. That command hashes application sources, adds them to the ZIP and checks the archive against those hashes. Simultaneous edits or rebuilding public/build can invalidate or remove an input. The archive command suppressed the original exception, so the precise failing file is unknown. The standalone backup test passed with 13 assertions. The recovered frozen build then passed 227 tests with 3,900 assertions. After the final changes, Pint and Vite ran before the last full run. No files in app, resources, routes, tests, config or public/build had modification times newer than the start of that run. No archive checks were relaxed.

### Browser and integration evidence

All log names below are in Windows TEMP. These are synthetic local checks.

| Evidence | Observed result |
| --- | --- |
| market-resume-nav.log | Chromium session, menu, active text and background checks passed at 390, 768 and 1440 px. Admin forms and confirmation dialogs exercised. |
| market-resume-catalogue.log | Customer filters, attributes, categories, brands, pagination, moderation, voucher history, staff permissions and activity passed. |
| market-resume-quote2.log | Header and footer responsive checks, billing validation, invalid coupon 422, removal, unmatched tax block and address preservation passed. Network outage, expired quote, empty payment methods and delayed response were simulated in Chromium. An actual local quote refresh followed. Two sellers, INR 272.00 COD order, confirmation and stock isolation passed. |
| market-login.log | Four synthetic contexts authenticated. Rejection checks, web sessions and API tokens verified in the temporary SQLite fixture. |
| market-fields.log | Custom field retirement and preservation, order and return display settings, seller GST reconciliation, export and PDFs passed. |
| market-seller-browser.log | Profile review, seller orders, inventory, staff, finance and reports passed. |
| market-finance.log | Masked exports, scoped statements, rejection workflows, synthetic partial refund and commission reversal passed. |
| market-mysql.log | Isolated MySQL 8.4.13 instance qa-mysql-71ac4320a0b4 verified 71 migrations, 96 tables, keys, indexes, contention, backup replay and reconciliation. Settlement net 12,000 minor units, difference zero. Synthetic voucher containment left 400 minor units. No relevant schema or accounting changes followed. |

The failed first browser expiry simulation was a test interception issue. A single handler now selects the fixture scenario and is detached before submitting a fresh quote. An earlier Vite manifest error occurred during a concurrent asset rebuild. The subsequent completed-build browser runs passed. The owner's original failed browser request cannot be attributed to a specific cause without that request. Missing applicable tax or shipping rules legitimately block placement.

Pint, JavaScript syntax checks for admin.js and checkout.js, production Vite build, Git whitespace check and additional untracked-file whitespace scan passed. Vite warned that optional font optimization was unavailable. No dependency changes. Authorization, password confirmation, session isolation, masked finance exports and CSRF rejection were exercised. No live gateway, real voucher redemption, courier, external messaging or production acceptance was attempted.

### Evidence and decision

The 16 screenshots are in %TEMP%\marketplace-ui-28 and %TEMP%\marketplace-ui-28-resumed.zip. Categories, brands and attributes each have list, create and edit PNGs. The other files are home.png, address.png, delivery.png, mobile.png, review.png, payment.png and confirmation.png. The payment screenshot shows the synthetic COD path. No live payment evidence is implied.

The working tree is ready for owner review and manual local commit after checking the diff and including the new files. No approval for release. Start the remaining owner walkthrough in docs/implementation/MANUAL_QA_CHECKLIST.md. Check very large category trees, browser history and reload, keyboard and screen-reader behavior, and physical launcher shutdown. The responsive tests sample real workflows and do not certify every control or browser. Existing external blockers and acceptance totals remain unchanged.

## 27 December 2026 | Final local verification | development 57a74de

Baseline 57a74de6736d89cfdd1a14ce133acb5927cfa90d matched origin/development locally. Two pre-existing .pyc files remain untracked in tests/__pycache__/. No staging, commits, deployment, development database or workbook edits. See docs/implementation/MANUAL_QA_CHECKLIST.md for setup, routes, synthetic accounts and owner procedures. All passes below are local automation. Owner acceptance is pending throughout.

Original 43/44. Phases 13, 14 and 15 remain 10/10, 20/20 and 13/14. Supplementary 359/366 verified, six partial, one external, zero missing or pending. No acceptance credit added. Partial 11.23 authoritative voucher funding and delivery, 10.20 production campaigns and queue, 10.21 provider idempotency, 11.24 external abandoned-cart delivery, 11.25 external marketing and suppression, 17.3 production infrastructure. External 6.34 financial redemption. Original 15.12 operational verification and release remains open.

### Evidence by journey

| Journey and register | Local result and how to reproduce |
|---|---|
| 1 · 5, 7 | Pass across fixtures. ADMIN exercises customer filtering, attributes, category and brand management, pagination and moderation. Seller, product, offer and inventory tests cover permissions and stock. Checkout uses an approved two-variant fixture. |
| 2 · 5, 6, 10 | Pass. Checkout created order 2 for INR 209.50. Multi produced INR 272.00 and verified shared-order and stock isolation. COUPON and SHIPPING exercise targeting and PIN rules. Separate GST checks verify exports and PDFs. |
| 3 · 6.5 | Pass via ShoppingCheckoutOrdersTest with a fake Razorpay sequence. Failure, retry, capture and late status checks preserve a single multi-seller order. No gateway contact. |
| 4 · 6.4–9 | Pass. Authorized seller transitions, LOCAL123 customer tracking, private-note exclusion and stock checks in the checkout and replacement fixtures. |
| 5 · 6.11–15 | Pass. Customer request, approval and original-seller fulfillment through replacement mode, replacement_sent and duplicate/refund protections in feature coverage. Separate return with evidence and admin download in checkout mode. |
| 6 · 6.12, 6.16–17, 8 | Pass across refund, invoice and GST tests and FINANCE browser mode. Partial refund and commission reversal, credit review, payout rejection, original and credit PDFs and scoped CSV. |
| 7 · 6.20–33, 11.23, 16.15 | Pass locally. Staff draft, separate finance approval for 1000 paise, recipient reveal, reload, recovery with changed hash and fresh reveal. Two 400 splits on distinct orders. Full reversal restored 1000, partial review held 600, reversal forms disappeared. VoucherClaimTest covers repeat restoration, authorization, expiry, zero difference and deliberate funding mismatch detection. |
| 8 · 7, 8.4, 8.11 | Pass. Seller profile rejection and approval, payout reservation, orders, inventory, staff, finance and reports. LEDGER verifies 875 net from 1000 less 125 commission, statement, scoped CSV and withheld balance. SETTLEMENT verifies preview. MySQL contention evidence below. |
| 9 · 10, 11 | Pass locally. Admin campaigns and NOTICES exercise scheduled simulation, private voucher preview, one-shot worker, history and unsubscribe. Feature coverage includes consent, revision, group eligibility, signed outcomes, replay and uncertain delivery. |
| 10 · 14, 16.20–22 | Pass locally. HEALTH covers queue, redaction, empty backup and scheduler indicators. Operations tests and isolated recovery cover failures and integrity. Production monitoring and restore remain open. |

### Verification and defect record

- PHPUnit 12.5.44 on PHP 8.5.12 with isolated in-memory SQLite. Focused filter VoucherClaimTest|razorpay_retry|coupon_refund|replacement_requires passed 4 tests and 250 assertions. One consolidated run passed 226 tests and 3850 assertions. Counts are separate. Browser-only extensions run outside PHPUnit.
- MySQL 8.4.13 on loopback 13319, qa-mysql-ea783d93fd95. Forward upgrade and replay 71 migrations, 96 restored tables. Digest 1eaa1b8e4db49e85aaa810196d0633dbe1d20c31d66413c8c040171cf68f245e. InnoDB, orphan rejection, keys and indexes, two range plans and rollback of 1024 rows passed. Competing settlement claim rejected, net 12000 minor units, difference 0. Synthetic SQL voucher contention left 400. Campaign uniqueness and competing claims passed. Interrupted mail quarantined without replay. Instance shut down. Data directory retained locally.
- QA-01 · 16.10. The HTTPS harness omitted DELETE in its request handler. Address removal through that proxy could not reach the application. Forwarded the method through the same local handler as POST. The new address scenario checks cross-account denial, cancel, owner confirmation and repeat denial. No production route or permission changed.
- QA-02 · 16.22. Apache OpenSSL failed before TLS startup. The documented Git OpenSSL executable worked. The manual launcher now bypasses timing-sensitive visit assertions. Automated analytics assertions remain enabled. Retested four login contexts, temporary fixture and normal shutdown using an automated prompt response. Owner interaction remains unverified.
- A test edit temporarily corrupted the middle dot in the ledger expectation. Restored the original UTF-8 text and reran LEDGER successfully at all widths. No application defect established.
- Composer audit reported no advisories and npm audit found zero vulnerabilities. JavaScript syntax, Pint dirty and Vite production build passed. Optional fontaine optimization warning only. No dependency changes.

### Chromium and scope

- Passed admin_browser and the default HTTPS visit suite. Dashboard comparison checked 2 visits, 1 conversion, 50% and 1 online, plus DNT/GPC, secure visit cookie and date filtering. Admin checks include keyboard navigation, Escape, CSRF rejection (419), session behavior, console errors, page errors and failed requests. The HTTPS suites use focused assertions and do not collect every console event.
- Passed seller, multi, checkout, replacement and address journeys. Address uses keyboard form login, another account's DELETE (404), cancel, confirm (200), empty state and repeated DELETE (404). Seller and checkout journeys combine UI with API logins, setup and transitions.
- HEALTH, FINANCE, REPORTS, SETTLEMENT, NOTICES, COUPON, SHIPPING, LEDGER, FIELDS, SETTINGS, ADMIN, FEATURED and DATES passed, including the focused LEDGER rerun. Width checks at 390, 768 and 1440 cover selected screens in each role. Featured tests exercise skip link focus and stock removal. Selected reports check UTC, seller filtering, CSV and spreadsheet exports. Width checks resize existing pages. They do not repeat every action from a cold start.
- These are composed journey checks with independent synthetic fixtures. No claim of exhaustive control-by-control manual testing, screen-reader certification, live financial or external delivery evidence. The two older seller scripts require a different fixed database fixture and were left unused. The isolated seller and multi scenarios supplied coverage instead.

### Separate MySQL extensions

- QA_VOUCHER_ONLY in qa-mysql-a1b679d9d435 passed. Setup and two competing PHPUnit processes made 14, 5 and 4 assertions. One claim and one allocation, 400 remaining and 1400 other minor units.
- QA_REPLACEMENT_ONLY in qa-mysql-cff363ac9441 passed. Setup and two competing processes made 30, 3 and 4 assertions. One dispatch, one stock commitment, no outstanding hold.
- QA_OPERATIONS_ONLY in qa-mysql-510c262d0799 passed. The application backup restored into empty qa_restored. Compared table inventory, indexes, foreign keys, voucher ledger, campaign events, preferences and notice fields. Matched source digest 17fa1b31f8ff79d0897b9db080f94aa9cc2e1fc99dacce7e151919053206373c across 71 migrations and 96 tables. Settlement difference zero again. All four temporary MySQL instances shut down. Synthetic data directories remain under ignored storage/app.

### Handover

Ready for manual review of nine tracked edits (two browser harnesses and seven documentation files), zero staged. Exclude the two pre-existing bytecode files. Git whitespace clean. Suggested commit is `test: extend isolated marketplace journeys and document local handover`. Local owner acceptance and production release remain open.

Next unfinished task for Piyush is owner acceptance on 28 December. Start manual mode in docs/implementation/MANUAL_QA_CHECKLIST.md. Use staff, independent finance and author to repeat recovery, split 400 against order 1, verify full restoration to 1000 and repeat in a fresh session for partial review at 600. Record actual results, then complete role, device, exception and operations rows. Preserve finance source and mapping, GST and exceptional allocation treatment, provider selection, sender and recipient approvals, infrastructure, retention, production evidence and release authorization as separate decisions.

Historical reports follow.

## 27 December 2026 | Accelerated local QA | development 91bde2a

Piyush Koshti approved A1-A7, B1-B5 and C1-C8 for isolated local development. The target for local handover is 28 December 2026 EOD. No authorization for production access, live financial activity, provider delivery or deployment.
Original 43/44 (97.73%). Supplementary 359/366 (98.09%). No new acceptance credit. Partial 10.20, 10.21, 11.23, 11.24, 11.25 and 17.3. External 6.34. Original 15.12 remains incomplete.

SQLite consolidated run passed 226 tests / 3,850 assertions. Admin campaigns, receipt review and navigation passed Chromium at 390, 768 and 1440 px. The concurrent allocation extension ran separately on MySQL. Inventory and settlement checks passed in the isolated suite. No live stock audit or production recovery was performed. Pint and whitespace passed. Temporary QA processes closed.
Git started clean at 91bde2ae4d37e85f22ced4509e3edcbf1d459594 on development. Owner review checkpoint with 29 modified and 7 new files, none staged. Review the two new migrations and include the seven untracked files in manual review. No development database or workbook changes.
Next unfinished task for 28 December is manual end-to-end verification of the isolated voucher recovery and reversal workflow. With a fresh exact-value QA allocation, interrupt the recipient reveal, invalidate the unused code as finance, reveal again and split an owned INR order. Compare the ledger before and after full eligible restoration. Verify tax, shipping, partial return and multi-seller exceptions stay in review. Then check signed complaint suppression, transactional notices, campaign receipt quarantine and health exceptions. Record defects before final handover.
External dependencies remain finance source and mapping details, GST and exceptional return treatment, provider selection, approved sender, allowlisted external recipients, hosting, retention, operational contacts and separate release evidence. See the consolidated decision register in PHASE_13_TO_15_FINAL_REPORT.md. Preserve AGENTS.md, existing changes and the isolated database safeguards.

Isolated SQLite focused six tests / 183 assertions. Earlier overlapping results include voucher 1/68, signed provider 1/28 and operations plus provider 4/60. The first provider fixture omitted a required template variable and was corrected. Signed outcomes, unsigned event rejection, duplicate prevention, over-allocation rollback, recovery and review cases are covered.
MySQL 8.4.13 qa-mysql-627b08a59d04 passed 71 forward migrations and replay, application-generated backup and isolated restoration of 96 tables. Keys, indexes, counts, new voucher and event rows and order and ledger digest matched. Settlement net 12,000 paise and difference zero. Campaign contention and interrupted-email quarantine passed. Development schema untouched and unknown.
MySQL qa-mysql-0c017fd6d313 ran a separate voucher setup 1/14 and two concurrent PHPUnit processes 1/5 and 1/4. One verified claim and one allocation won. A 2,000 paise order used 600 voucher and 1,400 simulated other, leaving 400 of 1,000. The second allocation rolled back. No funds moved.
Chromium exercised three-role replacement, finance approval, claim and a simulated 400 paise allocation leaving 600 at 390, 768 and 1440 pixels. Vite build and JavaScript syntax passed. Vite reported optional fontaine optimization unavailable. Composer locked audit and npm audit reported zero advisories.

## 27 December 2026 | Piyush Koshti | development 022e98b

Original 43/44 (97.73%) unchanged. Phases 13 and 14 are 10/10 and 20/20. Phase 15 is 13/14 with 15.12 incomplete. Supplementary increased from 358/366 (97.81%) to 359/366 (98.09%). Both registers agree on every ID. Six partial (10.20, 10.21, 11.23, 11.24, 11.25, 17.3), one external (6.34), zero pending or absent.

SQLite consolidated regression passed 224 tests / 3,777 assertions. Overlapping focused results are separate. Replacement 1/44, replacement and voucher 2/86, campaign, replacement and preflight 7/163. Additional custom-label, missing reservation and uncertain capture checks 3/98. Final campaign rerun after Pint 2/51. The consolidated run started before the last test-only additions.
MySQL 8.4.13 on verified loopback instances. qa-mysql-5de4a0aa335e replacement setup 1/30, contenders 1/3 and 1/4. One dispatch and one unit committed with zero outstanding holds. qa-mysql-5f7973909a34 voucher setup 1/13, contenders 1/2 each. One winner and one claim audit. SQLite synthetic liability after unused cancellation was zero and after 1 paise simulated use on a separate 1,000 paise fixture was 999 paise.
qa-mysql-c74a642834dd verified forward migration and replay, 69 migrations, 94 restored tables, indexes, foreign keys, row counts, campaign contention, quarantine and unchanged financial digest. Application backup restored into an empty isolated target. Net settlement 12,000 minor units with zero difference. The three prior migrations plus campaign_simulation_receipts ran only in isolation. No development schema count inferred.
Chromium at 390, 768 and 1440 px passed replacement, finance approval, recipient code display and admin checks including campaign receipt review. Reload did not reissue the code. Resolution kept one attempt and no queued job. Composer locked audit and npm audit found no advisories. JavaScript syntax, Vite, Pint and Git whitespace passed. Vite skipped optional fontaine optimization. QA servers closed.

Resolved during QA. The original browser run lacked a usable OpenSSL binary. The installed Git OpenSSL enabled local HTTPS. The first replacement run exposed the separate seller portal projection. Connecting it fixed the missing form. Admin tests use the login session. A reused query builder after update returned an incomplete projection, so the receipt check now reads the persisted row independently. All affected checks passed on rerun.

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

# Interim verification

## 26 December 2026 · Isolated post-Carbon checkpoint

Carbon 3.17.0, development c47eebd. The initial tree was clean. Only tests and documentation changed. No frontend, backend, dependency or schema changes.

- SQLite in memory with array mail passed 220 tests and 3,659 assertions before the test edit. After the edit the overlapping voucher subset passed 2 tests and 75 assertions. A different super admin received 409 on synthetic preview replay. The original delivery and preview audit history remained unchanged. No extra job or redemption was recorded.
- Fresh loopback MySQL 8.4.13 qa-mysql-cdd16b7d2279 on port 13319 verified its data path before migration. Upgrade and replay passed 65 migrations. Recovery verified 91 tables and matching digest. Settlement net 12000 minor units, difference zero. Synthetic voucher SQL contention and duplicate rejection left 400 minor units. Campaign claims and interrupted mail quarantine passed without replay. This does not demonstrate funded issuance or external provider behavior.
- Chromium admin navigation and voucher draft form passed at 390, 768 and 1440 px using temporary SQLite and array mail. Draft CSV checked at 390. Pint dirty, four JS syntax checks, Vite, Composer installed and locked audits and npm audit passed. QA processes exited.
- No IDs advanced. Supplementary 358/366 verified, seven partial, one external, zero pending or absent. Original 43/44 with 13, 14 and 15 at 10/10, 20/20 and 13/14. Next is the 11.23 issuance policy decision.

## 20 December recovery

The 44-group register records 16 locally verified groups and 28 incomplete. The earlier full SQLite run passed 155 tests with 1,839 assertions. The later finance and workbook check passed 160 assertions. These counts overlap. No production approval. See the consolidated report for remaining work and the latest MySQL evidence.


The installed version and composer.lock both contained Guzzle 8.7.0. Composer reported [GHSA-jxpx-53gf-mvvw](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw). The advisory confirms 8.8.1 as the fixed 8.x release. The single-package dry run failed because that release requires guzzlehttp/psr7 ^3.6.2. The second dry run and actual update changed only Guzzle to 8.8.1 and PSR-7 to 3.6.2. No root manifest or major version changes. Composer validation and platform requirements passed. Installed and locked audits reported no vulnerabilities. The immediate post-update regression passed 137 tests and 1,381 assertions.

The browser harness in tests/admin_browser.py uses the installed Python Playwright Chromium, ephemeral loopback port, isolated temporary SQLite, a new application key, database sessions and array mail. It uses the Vite production build without modifying the existing public/hot marker. Run from the API root after npm run build with Python 3.13 and Playwright installed. This is real HTTP integration with synthetic fixtures. No external financial provider or message delivery is tested.

The admin route filter listed 63 routes. Git whitespace and scoped private-key, provider-key and environment credential scans found no matches in changed files. The existing optional fontaine warning remains. MySQL restore comparison, populated browser journeys, accessibility, concurrency and final deployment checks remain outstanding. Repeat all checks after remaining implementation.

The expanded suite passed 143 tests with 1,475 assertions. Chromium passed real session and navigation checks across three widths, including customer suspension and reactivation on each. The mobile run also rejected a missing CSRF token with HTTP 419, verified keyboard focus and Escape, and approved a product through the form.

## Isolated MySQL recovery evidence

Boost confirmed development ecommerce_marketplace on MySQL 8.4.13 port 3309, read only. A separate server using the same binary on 127.0.0.1 port 13319, PID 20432, ran 43 baseline migrations in qa_source, then seven forward migrations through notice_templates. A synthetic user, root category, cart, checkout session and order preceded the upgrade. The order digest over its number, subtotal, grand total, address snapshot, pricing snapshot and placement time was unchanged after migration and restore. SHA-256 was 114b8c92da0544dbcf90be65f28ddbe03fcf36b41f11d614ea8de99a518fcf6c. A single-transaction logical dump without drop statements was imported into qa_restored. Counts matched for each of 75 tables. Both schemas had 356 index metadata rows and 113 referential constraints. The isolated server shut down. Its synthetic dump remains in ignored storage/app/qa-mysql-1b4e6418f9. No live data was copied. This does not cover subsequent CMS migrations or concurrent settlement tests.

## 20 December isolated verification

The interrupted QA directory contained 67 baseline tables and no verified dump. The new tests/mysql_recovery.py starts a fresh local MySQL 8.4.13 instance on 13319, checks its data path and port, applies 43 baseline migrations, inserts synthetic order and ledger snapshots, applies nine forward migrations, then repeats migrate. The first fixture attempt needed MySQL identifier quoting for the ledger lines column. The corrected run passed all 52 migrations.

Two clients competed for ledger entry 1. The seller row lock timed out for a separate reader requesting an exclusive lock. The second insert waited for commit and failed with MySQL 1062. Exactly one claim remained. Gross 12,345 less 345 commission matched statement net 12,000 in minor units. The order and ledger digest was unchanged after migration and restore. The single-transaction dump excluded drop statements. All 77 table counts, index column definitions and key mappings matched qa_restored. Digest 0e05bfd729eda0270f533ce5c0179d44e32ea4bd36ecc7cbc8bb4fad95b855ad. Evidence and synthetic dump remain in ignored storage/app/qa-mysql-59651b7ba4e7. The QA server stopped. No development migration or data copy.

SettlementReview now uses a locking membership read before locking the selected orders to avoid an early repeatable-read snapshot. Pint formatted the pending changes. Four SQLite tests passed 303 assertions covering settlement preparation, distinct approval, duplicate rejection, financial reports, inventory, export, return and payout checks. These are separate from raw MySQL contention. Parallel full HTTP settlement approvals and reconciliation with a real provider were not tested.

Next resume 14.2 with the seller ledger statement, settlement claims and payout references. Keep payout reservations distinct from transfers and test application-level concurrency. Preserve all changes. External gates include 9.3 Razorpay test merchant, 9.4 professional GST and historical seller review, 9.9 delivery confirmation, staging, infrastructure, credentials, commercial policies and operational signoff. No release approval.

14.1 passed an additional 19 assertions in test_commission_priority_and_disabled_fallback_preserve_the_prior_snapshot. Two isolated COD orders verified category priority, authenticated deactivation, seller fallback and an unchanged original ledger row. The full suite has not been rerun since adding this test.

## Supplementary admin checkpoint

See [implementation report](ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md), [audit](ADMIN_MANAGEMENT_FEATURE_AUDIT.md), [supplementary register](ADMIN_MANAGEMENT_ACCEPTANCE_CHECKLIST.md) and [guide](ADMIN_PANEL_USER_GUIDE.md). Navigation passed three Chromium widths. Dashboard and order tests passed 320 assertions. The next supplementary task is first-party session attribution. Original 44 criteria retained. No new migrations.

## December 20 visitor and catalogue checkpoint

The original 44 groups retain their previous classifications. Supplementary items 4.23 through 4.27 move to implemented pending verification. Of 366 items, 12 are verified, 17 pending, 232 partial, 104 absent and 1 externally blocked. See ADMIN_PANEL_USER_GUIDE.md for session attribution, coverage and limits. No new privileges or public API response changes.

RecordStorefrontVisit and checkout quote attribution use two new tables in migration 53. Isolated MySQL 8.4.13 on 13319 passed upgrade, replay, contention, duplicate protection, zero reconciliation difference and restore comparison across 79 tables (qa-mysql-3ed6aafa3659). Development data unchanged. Collection defaults off. Verify populated HTTPS continuity and approve retention before enabling.

Focused PHPUnit passed 3 tests with 70 assertions on visits and taxonomy, then 26 assertions on product review and 7 on matching seller offers and variants. Chromium passed navigation, dashboard empty state and taxonomy selections at 390, 768 and 1440 before additional product filters. Vite built with the optional fontaine warning. Next verify populated product filters in Chromium and review attribute group management and bulk catalogue import. Customer groups, custom fields and the outstanding operations and release backlog remain open. No production approval.

## December 20 customer groups and catalogue verification

The original 44 acceptance groups remain 16 locally verified and 28 incomplete. The separate 366-item audit now has 17 verified, 18 pending verification, 232 partial, 98 absent and one external. Group items 9.8 to 9.12 passed. Item 9.13 awaits browser download checks. Release approval remains pending.

AdminReviewController, AdminTaxonomyController and the review and taxonomy views support product, variant, seller, group and type filters. AdminPortalController, routes/web.php and admin/portal.blade.php now support audited customer grouping and aggregate exports. Group definitions require super_admin and customer view/update. Membership changes require customer view/update. Exports require customer view and reports.view. No pricing, marketing, role grant or public API changes. Existing MarketplaceExport handles CSV and XLSX. Group selectors currently load all group definitions. Check volume before broad rollout.

Migration 54 adds customer_groups and customer_memberships. The isolated MySQL 8.4.13 run qa-mysql-346c1ae10504 on port 13319 passed all 54 migrations, replay, contention, duplicate rejection, reconciliation (12000 minor units with zero difference) and isolated restore checks across 81 tables. Development MySQL untouched.

Full isolated SQLite regression passed 161 tests with 1960 assertions. Export changes landed during that run and passed the separate 31-assertion customer group test. Earlier focused runs passed 5 tests with 95 assertions and 8 tests with 113 assertions. Counts overlap. Chromium exercised synthetic Laravel SQLite data at 390, 768 and 1440 pixels including product barcode matching, customer group creation, assignment, description and deactivation across the run. No live payment or communication. Vite, JS syntax, Pint, Composer validation, platform, Composer audit, npm audit and Git whitespace checks passed.

Branch development at f3f6c25 has 40 modified and 62 untracked files including prior work. No commit. Next check filtered customer-group CSV and XLSX downloads in tests/admin_browser.py, then implement configurable customer fields (9.14 to 9.29), preserving historical values across definition changes. Retain populated HTTPS analytics, catalogue bulk workflows, remaining finance, operations and release checks. External items 9.3, 9.4 and 9.9, staging, infrastructure, credentials, approved policies and operational approval remain open.

## December 20 customer field and order checkpoint

The original register retains 16 of 44 locally verified. Supplementary totals are 30 verified, 36 pending, 232 partial, 67 absent and one external. See ADMIN_MANAGEMENT_FEATURE_AUDIT.md and ADMIN_PANEL_USER_GUIDE.md. Customer group exports passed real Chromium downloads for filtered CSV and XLSX and header-only CSV. Chromium reported aborted download navigations while the files opened and matched expected values.

Migration 55 adds customer_fields and customer_field_answers. AdminCustomerFieldController limits definitions to super administrators with customer view and update. CustomerFields validates seven types within registration, profile and address transactions. New GET endpoints under /api/v1 are auth/fields/registration and customer/fields/{context}/{address?}. Customer endpoints scope stored answers by owner. Existing requests accept a custom_fields map keyed by field ID. Retired answers stay stored. Address identifiers in the answer table are owner-scoped but not foreign keys. Define retention before collecting personal data.

AdminSettingsController persists measurement preferences and return reason modes. ReturnController accepts optional reason_code with validated details and historical labels. AdminReviewController streams filtered order CSV and XLSX for staff with orders.view, reports.view and finance.view. Seller filters match whole orders. No snapshot rewrites or real transactions.

Isolated MySQL 8.4.13 qa-mysql-fc5418fd7009 on port 13319 passed all 55 migrations, replay and restore comparison across 83 tables. Lock timeout and duplicate rejection passed. Net 12000 minor units and zero discrepancy. Development MySQL unchanged.

SQLite regression passed 165 tests with 2038 assertions. The later required-checkbox and order export changes passed separate focused runs of 29 and 180 assertions. Settings and return tests passed 213 assertions. Counts overlap. Playwright Chromium passed 390, 768 and 1440 with real isolated Laravel HTTP. Mobile saved and reopened seven field types across profile and address. Desktop registration passed. Vite, JS syntax, Pint and Git whitespace passed. No dependency change.

Branch development f3f6c25 currently has 47 modified and 68 untracked files. Next implement isolated voucher drafts and disabled redemption, then close remaining localisation, catalogue, marketing and operational checks. Retain external 9.3, 9.4, 9.9, staging, infrastructure, credentials, commercial approvals and release approval.

## December 20 voucher and localisation checkpoint

The 44 original groups remain 16 verified and 28 incomplete. The supplementary register has 30 verified, 46 pending verification, 242 partial, 47 absent and one externally blocked. These counts refer to work items, not production approval.

AdminVoucherController, GiftVouchers, admin/vouchers.blade.php and routes/web.php add draft management with encrypted recipients, generated hash and suffix, idempotent submissions, revision checks and audit history. No spendable codes are issued. Draft changes require super_admin, finance.view, finance.reconcile and password confirmation. The simulator only accepts synthetic fixtures in PHPUnit in-memory SQLite. No payment, issuance, marketing delivery or redemption endpoint was added.

Migration 56 adds gift_vouchers and gift_voucher_redemptions. The isolated MySQL instance qa-mysql-158500b0a195 verified migration replay and restoration across 85 tables. Two SQL transactions competed over one synthetic 1000-unit voucher. Exactly one 600-unit claim was accepted, 400 remained and the duplicate reference was rejected. This is database-level coverage, separate from the PHP simulation. Original ledger locking and reconciliation remained clean.

MarketplaceLabels and settings support custom display text, descriptions, ordering of order filters and safe fallback for stock availability and four existing order selectors. Existing status keys and quantities remain authoritative. The focused voucher, order export and customer-field run passed 237 assertions. The settings and storefront run passed 68. Browser navigation passed all three widths for the empty draft listing. A later settings browser run and full regression are in progress. Branch development f3f6c25, 47 modified and 73 untracked at this checkpoint. No commits.

Next confirm saved labels and unit settings in Chromium and record final regression evidence. Remaining work includes location management, return mappings, catalogue bulk operations, marketing and the original incomplete operations and release groups. Preserve external verification obligations.

## December 20 store directory verification checkpoint

Branch development at f3f6c25 has 47 modified and 76 untracked files, including preserved prior changes. Original status stays Phase 13 10/10, Phase 14 6/20, Phase 15 0/14. Supplementary status is 39 verified, 43 pending verification, 242 partial, 41 absent and one externally blocked across 366 items. Additional requirements are tracked separately from the original groups.

Settings now includes a paginated directory with audited, password-confirmed writes for super administrators with roles.manage. StorefrontContentController exposes active public locations at /locations. Only approved seller accounts qualify. Existing owners and codes cannot be changed. Migration 57 creates store_locations. Admin and storefront Blade templates, web routes, footer and tests were updated. See ADMIN_PANEL_USER_GUIDE.md for usage.

Isolated QA run qa-mysql-4fe40a5b2922 on MySQL 8.4.13 port 13319 verified 57 migrations, 86 tables, restore counts, foreign keys, indexes and historical digest. Ledger difference zero, duplicate claim rejected, synthetic voucher contention passed. No development migration. SQLite full run passed 166 tests with 2088 assertions. Location coverage was added during the run and separately passed 21 assertions. Do not sum overlapping test totals. Rerun the complete suite at the next consolidated checkpoint.

Chromium passed at 390, 768 and 1440 on isolated Laravel HTTP and SQLite. The test now waits for fonts and layout before checking viewport overflow, after an initial transient failure. The rerun included creating and viewing a marketplace location, changing settings, default and converted dimensions, custom fields, group downloads and voucher navigation. Browser download events produced aborted navigation diagnostics for successful attachments. PHP formatting, Git whitespace, JS syntax, Vite build, Composer validation and platform checks passed. Composer and npm audits reported no vulnerabilities. No environment files, QA storage or SQL backups appeared in Git status.

Next unfinished task is 6.18, customer-visible order notes. Keep private staff notes separate and test customer ownership and staff permissions. Then continue return status and action labels, countries, zones, languages, catalogue bulk workflows, marketing, finance and outstanding release checks. External Razorpay, GST, delivery, staging and commercial and operational approvals remain outstanding. No commit, push or deployment.

## Extended admin checkpoint, 20 December 2026

Verified 6.18 and 12.33 through 12.35 plus 12.42. The owner order response includes customer_notes only on the authenticated detail endpoint. Publication requires super or operations staff with both order permissions and confirmation. Private notes remain separate. Location choices are versioned with settings and applied to store locations. Return labels are presentation only. Product CSV imports update approved product SEO in one transaction. Product CSV and XLSX exports reuse filtered queries and MarketplaceExport. No change to order amounts, offer prices or stock.

Chromium passed at 390, 768 and 1440 pixels through the catalogue batch. The full isolated suite passed 167 tests and 2,151 assertions before marketing. MySQL QA 3e79287e5bd8 passed 59 migrations, 87 tables, replay, restored digest, ledger contention, duplicate rejection, synthetic voucher checks and zero difference. Later changes add a marketing audience report, delivery counts and account suppression with fresh consent required after release. Verification of migration 60 and the latest marketing batch is pending. The previous browser assertion assumed the Readers group was inactive before its tablet edit. It now checks both states.

Original acceptance remains 16/44. Supplementary items remain tracked individually. Next verify marketing suppression across preference updates, queue and browser, then implement consent history and campaign drafts. External 9.3, 9.4, 9.9, staging, infrastructure, credentials, commercial policies and operational approval remain pending. No development database migration, live messages, payments or deployment.

## Marketing, notices and reporting checkpoint

Supplementary register 366 items. 46 verified, 48 pending verification, 261 partial, 10 absent and one external. Original scope 16/44 unchanged. Reviewed the current registers for all IDs and updated affected rows only. Historical baseline entries above remain as dated evidence.

Verified 10.16 and 10.17 for authenticated customer preferences. PATCH /api/v1/notifications/unsubscribe preserves channel preferences and ignores another user's ID. Suppression requires super administrator, role management, customer view, reports view and current password. Releasing suppression leaves consent off. Queue tests cover already queued and mandatory messages. Versioned preview-only templates use existing notice_templates and do not enable delivery or replace security emails. The marketing report omits addresses. Voucher exports exclude recipients and hashes, and separate drafts from synthetic entries. These reports and the SEO batch importer remain partial in the larger scope.

MySQL 8.4.13 QA 6c298f8d4475 verified 60 migrations and 87 tables with index, key and restored data comparison, lock timeout, duplicate claim rejection, synthetic voucher contention and net 12000 with zero difference. Migration 60 adds a nullable suppression timestamp. No changes to the development database. Apply new migrations only through an approved release procedure. Preserve the new notes, regional labels and suppression data on rollback.

Prior full regression reached 169 tests and 2,181 assertions. Focused unsubscribe, queue and consent tests passed 6 tests with 63 assertions. The later voucher and email draft checks passed 2 with 77 assertions. Browser automation now checks console errors and failed requests except aborted format downloads verified separately. Clean Chromium verification through unsubscribe and suppression passed 390, 768 and 1440 widths after an overlapping rebuild invalidated assets in an earlier run. Draft and voucher browser rerun pending. Composer validation, platform checks, dependency audits, JS syntax, Vite build, Pint and Git whitespace checks successful. Branch development, 52 modified and 80 untracked files. No commit or deployment.

Next verify the draft preview and voucher report browser assertions, finish the consolidated regression and then continue 10.10 campaign drafts and consent history. Outstanding requirements include campaign tests, abandoned carts, seller grouping, email metadata and safe HTML, catalogue imports beyond SEO, financial and operational coverage, QA and deployment checks. External Razorpay, GST, real delivery, staging, infrastructure, credentials, business policies and sign-off remain open.

## 20 December 2026 campaign recovery

The saved register already contained 46 verified items. Criterion 10.19 adds verified in-memory test delivery. The 366 items now include 47 verified, 48 pending verification, 267 partial, three absent and one externally blocked. The original register remains 16/44. Counts reflect the existing evidence plus targeted review, without blanket revalidation.

Recovered campaign and inactive cart changes. Added consent transition history in marketplace_audits, linked authorized activity search and scoped audience review, and extended regression coverage. No API contract change. SQLite passed 174 tests with 2279 assertions during recovery. Separate overlapping checks include six tests with 95 assertions, cart boundaries with 10 assertions and campaign isolation with 35 assertions. Chromium passed 390, 768 and 1440 including mobile draft capture and archival before the final audience link. Isolated MySQL 8.4.13 run 370ff8f5d143 verified 61 migrations and 88 tables, restored digest, competing claims, synthetic vouchers and zero reconciliation difference. Pint, JS syntax, Vite, Composer validation, platform checks, both dependency audits and Git whitespace passed. Development database untouched. Working tree on development has 52 modified and 82 untracked files including earlier changes.

Next address 10.20 and 10.21 with consent-aware queued test processing and duplicate protection. Keep external delivery disabled. Seller grouping 7.21, broader catalogue, operations, integration and QA remain open. Razorpay merchant testing, GST review, external delivery, commercial policies, staging, infrastructure, credentials and operational sign-off remain pending.

## 20 December 2026 seller groups and queued simulation

Supplementary scope now has 57 verified, 39 pending verification, 269 partial, zero absent and one external across 366 items. Original groups remain 16 verified and 28 incomplete. New local evidence covers 7.21, 4.14?4.19, 12.28, 12.31 and 12.32. Staff with sellers.view and sellers.approve can create groups and assign or remove sellers with password confirmation, affiliation protection, revision checks and audit history. Migration 62 adds seller_groups and seller_group_memberships without modifying historical seller data. No financial rules or API contracts changed.

Campaign criteria 10.20 and 10.21 remain partial. Admin drafts now support one isolated simulation per customer through the existing delivery queue. Workers recheck consent, email verification, customer role, group, suspension and archive status. Tests cover competing requests via duplicate keys, retries, repeated worker execution, suppression and unsubscribe. Results remain separate from actual delivery metrics and customer-visible history. The simulation does not authorize real mail. Ledger reports now accept exact event keys and reject reversed date ranges.

SQLite regression passed 177 tests with 2343 assertions. Later targeted checks of ledger, campaigns and dashboard passed three tests with 138 assertions. Counts overlap. MySQL run 3c756f449360 passed 62 migrations, 90 tables, restored digest, ledger and voucher contention and zero reconciliation difference. Chromium passed 390/768/1440. Expanded worker and measurement checks also reached all widths but left a temporary SQLite handle open. Explicit close added and clean rerun started. Composer validation, platform requirements, Composer and npm audits, JS syntax, Vite, Pint and whitespace checks passed. Working tree on development has 53 modified and 84 untracked files including earlier work. No development migration or external sends.

Next verify the expanded browser cleanup and MySQL campaign claim contention. Continue dashboard period comparisons 4.1 and 4.2 with historical ledger fixtures. External merchant refunds, GST validation, actual delivery, staging, infrastructure, credentials, policies and operational approval remain pending.

## 20 December 2026 verified continuation

The browser cleanup issue is resolved. The final isolated Chromium run passed at 390, 768 and 1440 pixels. It exercised the database queue with a real worker and an in-memory mailbox, seller grouping, populated dashboard comparisons, order chart values and measurement settings. MySQL e87e79213ea8 passed upgrade, replay, backup and restore across 62 migrations and 90 tables, unique campaign keys, competing campaign SQL claims, voucher contention and financial reconciliation with zero difference. SQL contention tests are distinct from end-to-end provider delivery.

Verified 4.1, 4.2, 4.9 and 4.20?4.22 after the prior register update. Total 63 verified, 33 awaiting verification, 269 partial, zero absent and one external. All 366 IDs match the audit. Original scope remains 16/44. No claim of live delivery for 10.20?10.22. The full 177-test, 2343-assertion run preceded final ledger filters and dashboard refinements. Later overlapping runs passed 3 tests with 138 assertions, 3 with 122 and 2 with 59. No unresolved failure from these runs. Limited credential-pattern and artifact checks found no matches across 137 changed paths. The working tree remains uncommitted on development at f3f6c25, 53 modified and 84 untracked. No external release approval.

Resume at 4.23?4.27. Exercise secure visit cookie continuity, exclusion rules and populated visit comparisons in isolated browser QA. Use synthetic visits only, keep normal test traffic excluded and verify conversion attribution against visit_quotes. Continue the partially implemented financial and operations groups including 14.2?14.7 and final QA. External dependencies remain as recorded above.

## HTTPS analytics and finance filters

Verified 4.23 through 4.27. Both supplementary registers match across 366 IDs with 68 verified, 28 pending verification, 269 partial, zero absent and one external. Original groups remain 16/44 verified. The temporary HTTPS harness uses a pinned local certificate and synthetic analytics in the isolated testing router. Run py -3.13 -B tests/visit_browser.py with QA_OPENSSL pointing to a working executable. The first Laragon OpenSSL binary failed to start, so QA used Git's bundled OpenSSL.

Chromium passed at 390, 768 and 1440 pixels. Checks covered cookie continuity, Secure, HttpOnly, SameSite, 30-minute lifetime, stale-session rotation, DNT, GPC, prefetch, bot and admin exclusions, the five-minute online boundary, UTC disclosure and populated comparison cohorts. Browser attribution used a fixture link. The real checkout path and deduplication were covered separately by SQLite. Analytics and period checks passed 2 tests with 33 assertions. No change to production tracking.

Finance now supports exact reference, provider, transaction type, payout request key and adjustment kind filtering using the existing scoped report and export builder. Five SQLite workflow tests passed with 396 assertions including settlement filtering, payouts, mocked captures, split fulfilment, returns and historical pricing. Pint and git diff --check passed. Original 14.2 through 14.7 remain incomplete. The previous full suite and MySQL run remain historical evidence. No migration added. The working tree on development contains 53 modified and 85 untracked files. Existing external checks remain pending.

Continue with keyboard and responsive finance filter verification, then seller statements and reconciliation coverage.

## Finance, documents and export verification

Current supplementary count is 75 verified, 21 awaiting verification, 269 partial, zero absent and one external. Original status stays 16 of 44. Added browser evidence for 5.12, 6.19, 6.21, 6.22, 6.23, 6.25 and 6.32. Filtered order and product CSV and XLSX downloads covered populated and empty results. Browser voucher drafts remained disabled with synthetic recipients and no redemption. No external transaction or delivery was performed.

SettlementReview checks seller ownership, ledger amounts, commission and claim state. Approval fails closed on mismatches. Authorized finance staff can export approved reconciled statements from GET /admin/settlements/{seller}/{batch}/statement with format csv or xlsx. Verification streams by ledger ID before exporting. Invoice, credit note and summary registers list issued references only. Billing and snapshot data stay out of these exports. Existing finance route authorization remains in force.

Full isolated PHPUnit completed with 177 tests and 2402 assertions during development. The later settlement statement changes were verified separately by the split fulfilment test with 121 assertions and Chromium. Document register coverage passed 216 assertions. Counts overlap. MySQL 8.4.13 isolated run 63549f0c9b7a verified 62 migrations, 90 tables, replay and restoration, campaign, voucher and financial contention and zero difference. Composer validation and platform checks, both dependency audits, Vite, JS syntax and Pint passed. Optional fontaine optimization was unavailable. No dependencies changed. Chromium passed analytics, finance, statement download and draft workflows at 390, 768 and 1440 pixels. Next verify customer-field retirement, ordering and preservation in the focused QA_FIELDS_ONLY browser mode. External release blockers remain open.

## Statement downloads and profile field verification

Approved settlement exports now check ownership, status and matching entries before streaming through MarketplaceExport. Cross-seller requests fail, invalid formats are rejected and the download is audited. The targeted fulfilment and settlement test passed 121 assertions after the export change. Chromium checked the matching CSV net amount and verified that the mismatch alert excludes approval. Profile browser QA saved an answer, retired the definition, saved again, reactivated the field and confirmed ordering, mandatory validation attributes and retained content.

Verified 8.11, 9.21, 9.22, 9.23 and 9.29. The supplementary register now has 80 verified, 17 pending verification, 268 partial and one external. Original groups stay at 16 of 44. Next verify inventory labels and location ownership with return and order display settings. Historical workflow states and quantities remain authoritative.

## Localisation and profile recovery

Chromium passed the isolated profile retention check and settings workflows at 390, 768 and 1440 px. Verified seller location ownership, reserved stock filtering, configured labels and fallback, order descriptions, return stages, refund display, five reason options, required details and original reason retention. The focused SQLite inventory test passed 36 assertions including escaped text and inactive label fallback. No migration. The last full run remains 177 tests and 2,402 assertions.

Supplementary 12.6-8, 12.10-15, 12.17 and 12.19-25 bring verification to 97/366 with 268 partial, one external and none pending or absent. Original verification remains 16/44 with 28 incomplete. Next inspect historical tax reporting for 14.7. Development f3f6c25 had 53 modified and 85 untracked files at recovery. External approvals remain open.

## Seller document filtering

The issued invoice and credit note registers now filter seller accounts through the original seller order and order ID. Consolidated summaries remain order-wide. Focused SQLite verification passed four tests and 334 assertions including CSV exclusion, inventory, settings and location ownership. Pint ran. Acceptance remains 97/366 and 16/44. Next add historical order GST review and filtered exports.

## GST review and document register verification

Finance now displays and exports recorded order tax and checked GST components. HistoricalPricing shares the invoice field check with the console review. The report excludes snapshot payloads and flags incomplete history. A first test received a login redirect after the test switched from API to web authentication. The revised test verifies this redirect and signs in through the admin form. It passed 22 assertions. Chromium passed HTTPS analytics, report filters, missing history alerts, seller filters, profile and settings at 390, 768 and 1440 px. No migrations. Seller-level tax breakdown and credit treatment still need work. Supplementary totals remain 97 verified, 268 partial and one external. Original 16 verified, 28 incomplete. Audit rows now retain a single next-task column. Next verify stock status ordering under 12.9.

## Inventory status ordering

12.9 verified. Inventory uses the configured stock label order and offers a positive availability filter with the same server calculation for exports. Fixed a Blade directive conflict found by both automated checks. SQLite inventory verification passed 45 assertions and Chromium passed normal and reversed label order, reserved stock exclusion and profile persistence at 390, 768 and 1440 px. Supplementary 98/366 verified, 267 partial and one external. Original 16/44 verified. Next reconcile the consolidated run and verify seller tax breakdowns. No migration.

## Seller GST and consolidated verification

The Seller GST register uses the original validated item and delivery components with server-side seller and order filters and streamed exports. No current tax rules or unmasked seller details enter the report. Two focused SQLite tests passed 266 assertions, including comparison of each component across two sellers, filtered CSV exclusion and XLSX response. 8.12 and 13.13 remain partial pending credit adjustments and further reconciliation. No migration or public API changes.

Earlier consolidated SQLite run passed 177 tests and 2,445 assertions before the latest seller report and stock filter checks. MySQL 8.4.13 QA c498df77e063 on isolated port 13319 passed 62 migrations and 90 tables, matching restored digest, index and key checks, competing ledger, synthetic voucher and campaign SQL claims, net 12000 and zero difference. No development migration. Composer validation and platform requirements passed, both audits reported zero vulnerabilities. Pint and whitespace checks passed. Development f3f6c25 has 54 modified and 85 untracked files. Supplementary 98/366 and original 16/44 verified. Next collect final browser and PHPUnit results then verify credit note reconciliation.

## Credit note recovery point

The HTTPS Chromium run including GST report filters passed at 390, 768 and 1440 px. Vite build exited successfully. CreditNoteReview now projects only whitelisted document metadata and checked amounts. Tests cover matching amounts, damaged encrypted input and mismatched adjustments using copies. Verification is pending. No operational record was edited. Next check the focused multi-seller test and consolidated run. Working tree 54 modified, 86 untracked. Acceptance totals unchanged.

## Credit component verification

The focused multi-seller checkout test passed 259 assertions. An initial positive IGST assumption was incorrect. The test now compares CGST, SGST, UTGST and IGST against recorded item and freight amounts, including zero, and checks that unreadable snapshots and mismatched adjustments return blank amounts. CreditNoteReview keeps encrypted and personal fields out of the report. Pint passed after formatting. No schema or dependency changes. Next check the full regression output and add populated browser coverage for 6.17. Supplementary verification remains 98/366 and original 16/44. No release approval.

## 21 December continuation after credit register checks

Latest consolidated SQLite run passed 177 tests and 2,466 assertions. It started before the credit projection change. The later multi-seller test passed 259 assertions separately. Do not add these totals. Chromium then checked synthetic encrypted and unreadable credit versions, matched IGST, redaction and overflow at 390, 768 and 1440 px using the temporary browser database. No financial or external delivery calls. The latest MySQL restore and concurrency results remain at 62 migrations and 90 tables. The MySQL harness does not exercise the new web report queries.

Registers agree on 98 verified, 267 partial, zero pending or absent and one external across 366 items. Original 16/44 verified and 28 incomplete. Development f3f6c25 has 54 modified and 86 untracked files. No commits. Next finish 6.16 and 6.17 by checking authenticated admin PDF downloads, cross-order rejection and audit records using complete synthetic history. Then compare seller credits against the original seller documents and test new report queries on isolated MySQL. Continue 14.2-7 and remaining registers. Existing external gates include refund test merchant, GST professional review, delivery checks, commercial policies, staging and operational signoff. No production approval.

## 21 December bounded handover for orders 6.16 and 6.17

Verified Invoices (6.16) and Credit notes (6.17). The existing admin order controls and PDF generator are reused. Unreadable encrypted or invalid JSON versions now return 409. Successful staff credit downloads record the credit ID alongside order and seller order IDs. No schema, dependency or frontend changes. Tests used synthetic SQLite records only.

Focused multi-seller COD PHPUnit passed one test and 277 assertions covering customer and seller ownership, staff restrictions, operations access, finance denial, invalid requests, private PDF headers, unchanged versions and access logging. Chromium opened the order and downloaded both PDFs at 390, 768 and 1440 px. Installed pypdf verified the order, original invoice link and INR 10.00 invoice and INR 1.00 credit totals. Cross-order selection returned 404 and unreadable history returned 409. Six successful download audits matched and snapshots remained unchanged. The initial browser locator timeout was resolved by expanding the order. Pint ran. Previous consolidated 177 tests and 2,466 assertions and MySQL 62 migrations and 90 tables remain earlier evidence.

Supplementary 100 verified, zero pending, 265 partial, zero absent, one external. Original 16 verified and 28 incomplete across 44 groups. Development has 55 modified and 86 untracked files. Workbook mapping by feature name uses 6.16 and 6.17 under Orders, related to 13.8 and 14.7. No workbook row numbering inferred. Next compare seller credits with original invoice tax components under 8.12 and 13.13, then check report queries on isolated MySQL. GST statutory review, merchant refund tests, delivery checks and release approvals remain external.

## 21 December bounded handover for 8.12 and 13.13

Finance GST reports (8.12) and Reports Tax (13.13) locally verified. Workbook mapping uses these feature names and IDs under original 14.7, 14.16 and 14.17. Those larger groups remain incomplete. Supplementary 102 verified, 263 partial, zero awaiting verification, zero absent and one external. Original groups remain 16 verified and 28 incomplete.

Invoice GST uses seller order dates and latest issued document versions. CreditNoteReview shares the original partial allocation calculation with issuance. InvoiceTaxReport checks original references, seller scope, amounts, item and shipping tax, credits and remaining GST in paise. Review rows omit unverified amounts. Finance shows page totals. Authorized CSV and Excel cover all filtered rows and record export access. No migrations, dependency changes or public API changes.

Focused SQLite passed two tests and 337 assertions. Isolated MySQL 8.4.13 e20b4d413186 on port 13319 migrated all 62 files and passed InvoiceTaxReportTest with 45 assertions, including CSV and XLSX cell equality. The synthetic partial credits reduced 110 paise of tax to 78 then 44. Multi-seller COD coverage verified missing credit exclusion and zero remaining tax once both credits were issued. HTTPS Chromium passed at 390, 768 and 1440 px with 120 invoice, 12 credit and 108 net GST paise and filtered CSV. Pint and Git whitespace passed. Previous full run 177 tests and 2466 assertions remains historical. No real transfer or external delivery. No repeat restore or full regression.

Development working tree has 55 modified and 88 untracked files. Next address seller payable and ledger end-to-end verification (8.3 and 8.4, original 14.2). GST statutory and historical seller review, merchant refund tests, delivery confirmation and staging and release approvals remain outstanding.

## 22 December 2026 - seller payables and ledger

Verified supplementary 8.3 Payables and 8.4 Ledger and original 14.2 Seller financial ledger. Supplementary 104 verified, zero pending verification, 261 partial, zero absent and one external (6.34). Original 17 verified and 27 incomplete (13: 10/10, 14: 7/20, 15: 0/14).

Admin balance now links to seller ledger and shows net commission and permission-scoped payout references. Ledger filters sales, reversals, credits, debits and current statement claims. Filtered downloads include adjustment and statement references with references=1, retaining the old default export layout. No new ledger or migration. Payouts remain account reservations and approvals do not transfer money.

Focused SQLite 4 tests / 332 assertions passed after correcting the encoding of new INR test labels. Verified commission snapshots, approved and released claims, duplicate and excessive adjustments, audit records, returns, payout reservations, access and isolation. MySQL 8.4.13 QA 283f49169bfb on port 13319 applied 62 migrations and passed LedgerReportTest (1 test / 30 assertions). Chromium passed ledger totals, current claim, CSV, withheld balance, filters and navigation at 390, 768 and 1440 px. Pint passed. No full regression or GST rerun. Prior consolidated 177 tests / 2466 assertions predates this work.

Next 8.5 Settlements and original 14.3. Check settlement preview against eligible transaction selection, review decisions, duplicate claims and statement reconciliation. Keep external gates in place. Development base 82bc3a8, no commit or deployment.

## 22 December 2026 - settlement management

Workbook mapping: supplementary 8.5 Finance / Settlements and original 14.3
Seller settlement management verified locally. Match workbook rows by feature
name and ID. No workbook row number inferred. 105/366 verified, 260 partial,
zero verification pending, zero absent, one external. Original 18/44 verified,
26 incomplete. Phase 13 10/10, Phase 14 8/20, Phase 15 0/14.

Admin settlement selection now previews eligible ledger IDs, amount, fees and
net without claiming entries. Preparation recomputes under lock and compares
the submitted preview fingerprint. Legacy requests without a fingerprint
still use server-calculated eligibility. Decision validation rejects invalid
states and missing reasons. Audits include seller and statement IDs. No new
migration or transfer. Rejected claims are released and history retained.

Focused SQLite split_packing passed 1 test / 156 assertions including hold
expiry, INR 376.50 less 37.65 commission = 338.85, stale and duplicate
selections, role and password restrictions, self-approval denial, rejection,
independent approval, seller isolation, statement exports and audit history.
Isolated MySQL 8.4.13 QA 8619977e5da1 port 13319 replayed 62 migrations.
Two SQL clients competed for one entry. Lock timeout and duplicate rejection
were verified, one claim remained, net 12000 minor units, difference zero,
order and ledger digest unchanged. This was database-level contention,
not concurrent HTTP requests. HTTPS Chromium verified preview and no writes
at 390/768/1440 px and then preparation, self-approval UI exclusion, rejection
and release at 1440 px. Pint ran. Earlier full regression remains historical.
Next 8.6 Payouts and original 14.4. Check request and balance eligibility,
duplicate reservation prevention, approval and rejection, masked references,
audit history and reports with synthetic fixtures only. No actual transfers.

## 22 December 2026 - finance decisions and account statements

Locally verified supplementary 8.6 through 8.10 and original 14.4 through 14.6.
8.11 already counted approved settlement exports. Period statements extend that coverage.
The register confirmed 260 partial at entry. The earlier handover value of 263 was stale.
Supplementary totals are 110/366 verified, 255 partial, zero pending verification,
zero absent and one blocked (6.34). Original totals are 21/44 verified and 23 incomplete.
Phases 13, 14 and 15 are respectively 10/10, 11/20 and 0/14.

Payouts reserve eligible funds. Optional approved settlement links retain compatibility
with general balance requests. Requests, approvals and instruction previews check
linked ledger claims. Rejection releases the reservation. Displays and admin CSV
mask references. Existing authorized API clients retain their request UUIDs.
An approved request moves no money. The return fixture reserved 11295 paise,
released it on rejection and reserved it once on retry with a new key.

Capture checks compare order, currency, reference, amount and state. A 1000 paise
payment matched two refunds of 500 paise through partial and full states. A missing
transaction or unmatched refund remained visible. Finance reviewers record a reason
and reauthenticate. Resolution rechecks the finding under lock. Reviews preserve
history and never change provider records. Manual credits and debits append ledger
entries. Customer order detail distinguishes partial and full refunds.

Period CSV and Excel exports cover opening and closing earnings, sales, commission,
reversals, adjustments, approved settlements and reservations. Refunded reversals
are a subset of reversals. The 1000 paise fixture less 125 commission and 100
reserved left 775. Missing commissions withhold closing figures.
The new finance review migration ran only in disposable databases.

Financial SQLite regression passed 11 tests and 958 assertions. Isolated MySQL
8.4.13 on port 13319 (qa-mysql-58a89bd9b0a5) passed 1 test and 52 assertions.
Two SQL clients contested the remaining 775 paise. One won, leaving zero difference.
This exercised database locking. Concurrent HTTP requests were not tested.
HTTPS Chromium checked finance reports and masked CSV at 390, 768 and 1440 px,
then a credit, discrepancy review and payout rejection on desktop.
Seller statement CSV showed 885 paise after the credit and rejection. The seller
view, scoped download and customer partial refund message passed at all three
widths. Final SQLite statement checks passed 2 tests and 216 assertions.
These overlap the financial regression and must be reported separately.
Pint, Vite and Git whitespace passed. Full application regression remains outstanding.
Live merchant verification, professional review, delivery checks and production
approval remain outstanding. No real transfer, development migration or workbook edit.

Next 8.13 Finance / Exports. Verify cross-report CSV and Excel permissions, filters, masking and spreadsheet safety. Original 14.7 GST and invoices remains the next incomplete group. Reuse the verified tax and invoice work.

## 22 December 2026 - financial exports, GST and reporting

Verified locally against synthetic data. Supplementary 8.13 and 13.14 through
13.17 bring the register to 115/366 verified, 250 partial, zero pending
verification, zero absent and one externally blocked (6.34). No repeat credit
for 8.11, 8.12 or 13.13. Original 14.7 and 14.17 bring the original register
to 23/44 verified and 21 incomplete. Phases 13, 14 and 15 are 10/10, 13/20
and 0/14 respectively.

The finance screen separates earned commissions from rule definitions.
Filtered totals span pages and group settlement and payout states separately.
Payment and discrepancy totals distinguish currency and matching result.
Seller-specific payment filters exclude shared orders to avoid attributing
other sellers' amounts. Collection and refund references are masked on export.
Settlement notes stay in the application. Seller owners can export CSV or
Excel, inspect batches and reconcile ledger rows to statement claims.
CSV protects formula-like text. Excel stores values as literal inline strings.
Existing detail downloads remain available. The totals option adds footer rows.

The 26-row commission fixture reconciled 1000 less 25 in signed corrections
and 125 in commission to 850 paise. Screen and download totals agreed even
on page two. The GST fixture used the issued invoice and two partial credits.
Tax moved from 110 to 78 to 44 paise, with 22 CGST and 22 SGST remaining.
Snapshot bytes were unchanged. Missing, inconsistent or unsupported currency
records require review. No tax recalculation or rewrite of issued documents.

Two independent loopback Laravel servers used an isolated MySQL 8.4.13 fixture
on port 13319 (qa-mysql-eceea94eff51). Concurrent duplicate 100-paise requests
returned 201 and 409. Distinct requests competing for the remaining 775 also
returned 201 and 409. Two payout rows and two events reserved exactly 875,
leaving zero available. Separate SQL contention also produced one winner.
No new migration. Only disposable test databases received migrations.

Final SQLite regression passed 179 tests and 2765 assertions. The first run
caught an Excel literal SKU altered by CSV escaping. Inline text now preserves
the SKU and the existing inventory test passed unchanged. Overlapping SQLite
runs passed 4 tests / 222 assertions, 2 / 149 and 5 / 536. Do not add counts.
MySQL 8.4.13 on 13319 passed the final export fixture (qa-mysql-e7723b52eacd,
1 test / 124 assertions) and a separate GST fixture (qa-mysql-f8e791f036c3,
1 / 51). Earlier export checks (1 / 113) and the HTTP fixture setup (1 / 52)
overlap. Chromium at 390, 768 and 1440 px verified admin CSV totals, invoice
Excel, seller reconciliation Excel, statements and refund messaging.
Vite, Pint and Git whitespace passed. Full filtered totals scan matching
records in batches. Production-volume latency has not been measured.

The optional Vite font optimization dependency remains absent. No dependency,
development database, live payment, external messaging, workbook or deployment
change. GST statutory review, merchant verification, external delivery and
production signoff remain open. Retain the unverified navigation permissions
and remaining management screens in their existing register rows.

Next 13.18 Reports / Dates. Check inclusive ranges, reversed dates, empty results and retained filters across the remaining report screens, then 13.19 seller filters. Original 14.8 Shipping is the next incomplete Phase 14 group.

## 22 December 2026 - report dates and seller filters

Supplementary 13.18 and 13.19 verified locally. The two 366-item registers
agree on 117 verified, 248 partial, zero pending verification, zero absent
and one blocked (6.34). Original acceptance remains 23/44 verified, with
21 incomplete. Phase 13 is 10/10, Phase 14 is 13/20 and Phase 15 is 0/14.

ReportFilters validates dates and applies UTC midnight through the start of
the next day, excluding that next midnight. Stock uses the last update date.
The overview applies the same seller restriction to both comparison periods.
A seller filter excludes shared orders from whole-order finance reports.
Seller ledger and invoice GST retain the seller's share. Global visits are
hidden for seller comparisons. Seller report downloads require active ownership.
Finance navigation retains date and seller filters where applicable.

Five focused SQLite tests passed with 555 assertions. On 29 February 2024
the two boundary orders for the selected seller contributed 200 paise,
20 commission and 180 net. The prior day counted one order. The next midnight
and another seller's order were excluded. Invalid and reversed dates, open
bounds, empty results, CSV and Excel filters were checked.
Isolated MySQL 8.4.13 (qa-mysql-213f6076d6ef on port 13319) passed
1 overlapping test with 159 assertions. HTTPS Chromium at 390, 768 and
1440 px checked same-day filters, navigation retention, empty seller results
and a matching 875-paise CSV total. The browser fixture reads the existing
ledger date to respect append-only history.
Pint, Vite and Git whitespace passed. No full regression in this batch.
The earlier 179 tests and 2765 assertions remain the prior baseline.
No new migration, development data change, transaction with a provider,
workbook edit, deployment or shipping work. Existing external gates remain.

Next 13.20 Reports / Category filters. Verify category scope, seller and date combinations, retained pagination and matching CSV and Excel exports. Original 14.8 Shipping remains untouched.

## 22 December 2026 - Reporting and statistics

Original 14.16 Reporting locally verified. Supplementary Reports 13.1-13.12 and 13.20-13.32 add 25 verified items. The full Reports section now has 32 locally verified items. Supplementary totals are 142 verified, 223 partial, zero pending, zero absent and one external. Original totals are 24/44 verified and 20 incomplete. Phases 13, 14 and 15 stand at 10/10, 14/20 and 0/14.

AdminReportController and the Sales reports screen group order lines by day, seller order, product, category, seller, coupon, registered customer or customer group. ReportFilters resolves nested categories for sales and stock. Seller order status, UTC dates and seller selections apply before grouping. Totals count distinct orders by currency across all pages. Category and group assignments are current. Gross includes cancelled lines and excludes subsequent adjustments. Coupon results describe ordered value within the coupon seller scope.

The inventory monitor now exports movement history. The marketing and dashboard screens export aggregate email outcomes and conversion comparisons. Consecutive GET downloads remain usable. Existing adjustment reports mask refund references on export. Voucher reports cover drafts only. Inactive cart review is consent scoped. Supplementary 10.12 remains partial for simulated follow-up. External redemption 6.34 and production approvals remain gated.

SQLite AdminReportTest passed 1 test with 167 assertions. Eleven related SQLite tests passed 290 assertions. The overlapping isolated MySQL 8.4.13 run passed 1 test with 168 assertions. HTTPS Chromium passed sales and operational report journeys at 390, 768 and 1440 pixels plus a voucher draft check at 1440. Pint, Vite and Git whitespace passed. The optional fontaine package was absent. No dependency changes. Prior full regression of 179 tests and 2765 assertions was not repeated.

Next original 14.8 Shipping, starting with supplementary 14.7 System / Shipping and 6.9 Orders / Tracking. Check seller overrides, location eligibility and multi-seller checkout charges using isolated fixtures before changing fulfillment.

## 23 December 2026 - Shipping, fulfillment and tracking

**24 December recovery check.** Shipping was already complete. Both supplementary registers agree on 152 verified, 213 partial and one external. Original groups remain at 25/44. The isolated MySQL runner now supports QA_SHIPPING_ONLY=1. Fresh migrations and tracking passed on MySQL 8.4.13 (1 test, 36 assertions). In-memory SQLite passed 4 tests with 235 assertions. HTTPS Chromium passed the PIN rule, seller and admin corrections, registered and guest tracking, cross-session denial and width checks at 390, 768 and 1440 pixels. Both temporary servers stopped. These checks overlap earlier evidence.

Original 14.8 Shipping and supplementary 6.1-6.9 Orders plus 14.7 System / Shipping locally verified. The two supplementary registers agree on 152 verified, 213 partial, zero pending, zero absent and one external. Original acceptance is 25/44 verified with 19 incomplete. Phases 13, 14 and 15 stand at 10/10, 15/20 and 0/14.

The existing checkout engine applies marketplace exclusions, PIN and state checks, seller overrides and per-seller free-shipping thresholds. Existing packing and dispatch controls account for cancelled and previously assigned quantities. No database migration, repricing or changes to financial records. ParcelTracking serializes corrections, rejects stale values and duplicate carrier references within a seller order, and records history. Sellers can correct created parcels before dispatch. Authorized operations staff can also correct parcels in transit. Delivery locks tracking.

The admin order list matches seller, seller order and tracking number on the same group. A matched order shows all splits, payment attempts, address snapshots and history. Seller and admin screens support corrections. Registered and verified guest views show parcel references, units, carrier, status and recorded dates. Guest tracking links still require the original session. The admin guide describes rule precedence and correction limits.

Full in-memory SQLite regression passed 181 tests and 3035 assertions. An earlier focused run passed eight tests and 482 assertions before the final cancellation and transition checks were added. These checks overlap.
The isolated MySQL 8.4.13 tracking test passed 36 assertions on port 13319 and the temporary server was stopped. HTTPS Chromium verified a marketplace PIN rule, seller and admin corrections, registered multi-seller tracking, guest verification and cross-session denial. Admin, registered and guest views passed width checks at 390, 768 and 1440 pixels. Pint, Vite and Git whitespace passed. Vite warned that optional fontaine is unavailable.

Live courier booking, carrier status synchronization and proof of delivery remain outside local verification. Production credentials and approval are required before live checks. Voucher redemption 6.34 remains blocked. Shipping tests cover cancellation boundaries. The wider supplementary cancellation item 6.10 remains partial. No production messages, workbook changes, commit, push or deployment.

Next original 14.9 Coupons. Start with supplementary 10.1 Marketplace coupons and 10.2 Seller coupons. Verify ownership, stacking rules where applicable, eligibility, expiry and usage limits against isolated fixtures. Retain completed coupon reporting 13.12.


## 24 December 2026 - 14.9

Workbook mapping 10.1 marketplace coupons, 10.2 seller coupons, 10.4 restrictions, 10.5 validity, 10.6 limits and 10.7 audit. Existing 13.12 reporting retained. Product targeting in both editors, marketplace-only customer and active group targeting, private eligibility lists, locked redemption checks, single-code checkout guidance and API audit records. No schema changes. SQLite 7 tests/411 assertions including featured placement plus 2 tests/69 assertions including mocked discounted capture and refund after rule edit. MySQL 8.4.13 QA_COUPON_ONLY=1 concurrent last use produced one success and one rejection. Same flag for HTTPS Chromium verified marketplace targeting, seller save and checkout layout at 390/768/1440. Vite passed with optional fontaine warning. Previous consolidated baseline 181/3035. Live payments and external communications remain excluded.

Supplementary 158/366 verified, 207 partial, 0 pending, 0 absent, 1 external (6.34). Original 26/44 verified, 18 incomplete. Phase 13 10/10, Phase 14 16/20, Phase 15 0/14.

Next original 14.12 Featured collections and supplementary 5.9 Featured products.


## 24 December 2026 - 14.12

Workbook mapping 5.9 Featured products and original 14.12 Featured collections. Product priority applies within root and child category collections, with deterministic tie ordering. Admin placement status and schedule clearing added. SQLite 2 tests/22 assertions passed including authorization, schedule, stock, search and audit. QA_FEATURED_ONLY=1 HTTPS Chromium verified category and product forms, storefront at 390/768/1440 and stock removal. No schema or historical finance changes.

Supplementary 159/366 verified, 206 partial, 0 pending, 0 absent, 1 external (6.34). Original 27/44 verified, 17 incomplete. Phase 13 10/10, Phase 14 17/20, Phase 15 0/14.

Consolidated in-memory SQLite regression passed 184 tests with 3,108 assertions on 24 December. Focused runs overlap this total. Pint, Vite and git diff --check passed. Optional fontaine was unavailable. The MySQL race used a separate temporary server. No development migration, live payment, messaging, deployment or workbook change. Next original 14.15 Notifications, including 14.5 System notifications and 3.10 Navigation notifications. Keep external delivery disabled.


## 24 December 2026 - 14.15

Workbook mapping 10.18 Preview, 14.4 Email and 14.5 Notifications. Added event and outcome filtering, review guidance, subject and allowlisted formatted previews with plain fallback. SQLite 12 tests/213 assertions passed covering authorization, variables, retries, seller preferences, consent, suppression and duplicate safeguards. HTTPS Chromium QA_NOTICES_ONLY=1 passed in-memory delivery through the database worker, event history and unsubscribe at 390/768/1440. MySQL QA_OPERATIONS_ONLY=1 rejected duplicate inserts and competing campaign claims and restored the delivery state. Vite passed with optional fontaine warning. Production campaigns and provider idempotency remain unverified. No external delivery.

Supplementary 162/366 verified, 203 partial, 0 pending, 0 absent, 1 external (6.34). Original 28/44 verified, 16 incomplete. Phase 13 10/10, Phase 14 18/20, Phase 15 0/14.

Next 14.18 Settings. Align quote options with deployment and admin pauses, check protected defaults and revision history.


## 24 December 2026 - 14.18

Workbook mapping 14.1 General settings, 14.2 Store details, 14.3 Branding, 14.6 Payments, 14.8 Checkout and 14.17 Maintenance. Settings now show changed field names and actors for ten revisions and retain omitted optional values. Quotes respect checkout, COD and online pauses without enabling deployment-disabled methods. SQLite 5 tests/106 assertions passed including stale updates, denied roles, file validation, logo retention, localization and stale placement. QA_SETTINGS_ONLY=1 Chromium verified history, directory, units, pauses, public contact and maintenance notice at 390/768/1440. The isolated MySQL restore matched two preference revisions and the financial digest. No changes to financial rules or development data.

Supplementary 168/366 verified, 197 partial, 0 pending, 0 absent, 1 external (6.34). Original 29/44 verified, 15 incomplete. Phase 13 10/10, Phase 14 19/20, Phase 15 0/14.

Next 14.20 System health and backups. Verify scheduler and queue visibility, archive integrity and isolated database restoration.


## 24 December 2026 - 14.20

Workbook mappings 3.10 Notification navigation, 14.13 Health, 14.14 Queue, 14.15 Scheduler and 14.16 Backup. Added queue breakdown and age, scheduler heartbeat, empty artifact warnings, encrypted manifest readback and per-file verification. Isolated MySQL 8.4.13 restored an application-generated SQL dump to an empty QA database, checked 63 migrations, 91 table counts, keys, indexes, preference versions, delivery states and unchanged order and ledger digest. Settlement difference zero. SQLite 6 tests/81 assertions including encrypted application restore, negative access and stale heartbeat. QA_HEALTH_ONLY=1 Chromium passed admin notification navigation, queue, log redaction, heartbeat, backup warning and settings link with isolated storage at 390/768/1440. Initial browser attempt displayed local artifact metadata before explicit test storage binding. No existing backup modified. No host scheduler, live queue, external storage or production recovery approval inferred.

Supplementary 173/366 verified, 192 partial, 0 pending, 0 absent, 1 external (6.34). Original 30/44 verified, 14 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 0/14.

Consolidated in-memory SQLite regression passed 187 tests with 3,157 assertions. Focused checks overlap. Pint, Vite and Git whitespace passed. Vite warned about optional fontaine. All temporary QA processes stopped. Next 15.1 Customer journey in a separate execution. Usage unavailable, stop before Phase 15.

## 24 December 2026 - 15.1 Customer journey

Supplementary 6.10 through 6.15. Product selection and checkout now fall back to the public seller slug when a display name is missing. This prevents a null checkout item and preserves historical orders. QA_JOURNEY=customer in tests/visit_browser.py passed HTTPS Chromium with 390/768/1440 layout checks. Signed-in search, variant, wishlist, cart, shipping, INR 10 coupon, GST and INR 209.50 COD placement, invoice PDF, cancellation decline, private notes, tracking, evidence download, return approval, synthetic manual refund, credit PDF and support verified. SQLite focused 56 tests/1500 assertions including mocked Razorpay and isolation, then updated checkout test 1/6. MySQL 8.4.13 qa-mysql-8975302a4e17 one coupon redemption and one rejection. No external calls. Pint passed. Consolidated regression in progress.

Supplementary 179/366 verified, 186 partial, 0 pending, 0 absent, 1 external (6.34). Original 31/44 verified, 13 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 1/14.

Next 15.2 Seller journey.

## 24 December 2026 - 15.2 Seller journey

Supplementary 7.1 through 7.20. A valid replacement profile from a rejected seller now restores pending review inside the submission transaction. Invalid proof leaves the rejection intact and stale approval fails. No change to approved or suspended account rules. QA_JOURNEY=seller in tests/visit_browser.py verified registration, private proof, masked GST and bank details, rejection, resubmission, approval, GST profile creation, directory search, staff, linked products and orders, performance, stock adjustment, statement CSV, approval history and suspension blocking portal and storefront visibility. HTTPS Chromium used temporary SQLite and storage with 390/768/1440 layout checks. A delivered fixture yielded 1000 minor units less 125 commission. The owner requested 875 against the approved statement. Admin approval reserved 875 with zero unreserved and no transfer. Existing ownership, staff permission, fulfilment and finance failure cases passed in regression.

SQLite seller focus 7 tests/94 assertions. Consolidated SQLite after 15.1 passed 187/3158 and final after 15.2 passed 187 tests/3165 assertions. Focused checks overlap. Pint and git diff --check passed. Isolated MySQL 8.4.13 QA_LEDGER_ONLY=1 QA_HTTP_CLAIMS=1 initially hit two conflicts because the fixture assumed ledger ID 3. Linked the new statement to the actual inserted ledger row. Rerun qa-mysql-e2afa6db8e43 passed 1 test/159 assertions, duplicate and competing HTTP claims each returned 201 and 409, SQL reservation one winner, zero difference. Use py -3.13 -B with QA_OPENSSL=C:/Program Files/Git/usr/bin/openssl.exe for browser runs. No real provider, external message, development data, deployment or workbook change. Live usage unavailable, stopped after the two requested groups.

Supplementary 199/366 verified, 166 partial, 0 pending, 0 absent, 1 external (6.34). Original 32/44 verified, 12 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 2/14.

Next 15.3 Admin journey.

## 24 December 2026 - 15.3 Admin journey

Supplementary 3.6-3.9, 5.1-5.7, 5.13-5.20, 6.20, 6.24, 6.26-6.31, 6.33, 9.1-9.6 and 14.9-14.12. Customer ID filtering now applies to the scoped list and group exports alongside name, group and status. Invalid IDs and staff exclusion covered. SQLite 48 tests/1104 assertions. Chromium tests/admin_browser.py passed all three widths across dashboard, menus, product approval, metadata, customer groups and fields, support, settings, localisation, campaigns, templates and operations. QA_ADMIN_ONLY=1 tests/visit_browser.py passed customer address minimisation, taxonomy creation and deactivation, grouped choices and mapping, filtered pagination, escaped review moderation, private vouchers, staff role change, revoked session and audit filtering. Reused earlier order, return, refund, seller, inventory, coupon, report, statistics and health evidence. Synthetic journal only. Real redemption 6.34 remains blocked. MySQL 8.4.13 qa-mysql-7ccc71e1a1f6 verified 63 migrations, 91 tables, restore digest, keys, indexes, voucher and campaign contention, duplicate rejection and zero ledger difference.

Supplementary 237/366 verified, 128 partial, 0 pending, 0 absent, 1 external (6.34). Original 33/44 verified, 11 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 3/14.

Next 15.4 Multi-seller integration.

## 24 December 2026 - 15.4 Multi-seller integration

Supplementary 5.10 and 5.23. Product review links each stocked offer to its inventory history for inventory-authorized warehouse and super admin roles. Available stock excludes reservations and damage. Cart quantity controls identify sellers and use public slugs when display names are missing. Public catalogue and cart nested seller records now select only id, display_name, slug and status to exclude private contacts and reviewer notes.

QA_JOURNEY=multi in tests/visit_browser.py verified two offers on the same variant, distinct cart labels, INR 272 after coupon, shipping and GST, two seller groups and invoice controls, one redemption, independent inventory deductions, seller-only order lists, both cross-seller status denials and scoped inventory drilldown. SQLite focused 6 tests/520 assertions including mocked payment capture, invoicing, credits and mixed seller filtering. QA_SHIPPING_ONLY=1 MySQL 8.4.13 qa-mysql-6675da84fd9f passed one test/36 assertions for seller and parcel matching, stale updates and history. Final in-memory SQLite 187 tests/3189 assertions. Focused counts overlap.

Supplementary verification 16.1-16.10 uses the administrator role matrix, denied routes, validation, status, event history, filtered pagination, exports and shared order checks. 16.11-16.17 uses group assignment, custom fields, localisation and unit conversion, synthetic vouchers, template safety and consent in AdminPortalTest and the admin browser runs. 16.18-16.19 uses finance tests and QA_OPERATIONS_REPORTS=1 for conversion, inventory, refund and campaign reports. 16.20-16.26 and 16.29 use SQLite, isolated MySQL, consolidated regression, HTTPS Chromium at 390/768/1440, Pint, node --check on all four JS sources, Vite build with optional fontaine warning and git diff --check. Verification scores cover these local checks only. Later original release gates remain open.

Use py -3.13 -B with Git OpenSSL for HTTPS tests. QA processes exited. No development database migration, real redemption, transfer, external delivery, commit, deployment or master workbook edit. Live allowance unavailable. Stopped at the requested boundary.

Supplementary 266/366 verified, 99 partial, 0 pending, 0 absent, 1 external (6.34). Original 34/44 verified, 10 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 4/14.

Next 15.5 Reconciliation.

## 24 December 2026 - 15.5 Reconciliation

Supplementary 4.3-4.8, 4.10-4.13 and 8.1-8.2. Both dashboard periods and the order-date ledger now use seller-matched entries and withhold totals for missing sales, commission or required reversal amounts. Pending payment and expired groups are excluded. Net sales include shipping and tax after discounts and recorded reversals, separately from manual corrections. The recent orders table links to order search. Transactions group minor units by intent currency, type and status on screen and in exports. No historical financial changes.

Focused SQLite 12 tests/761 assertions covering capture retries, GST rounding, coupons, returns, credits, commission priority, multi-seller orders and access. Final isolated MySQL 8.4.13 qa-mysql-c848d77b1dbf LedgerReportTest 1 test/185 assertions including missing reversals, shared-order exclusions and filtered export totals. QA_LEDGER_ONLY=1 QA_HTTP_CLAIMS=1 produced one 201 and one 409 per concurrent pair at 100 and 775 paise, zero available afterwards. SQL reservation race produced one winner and zero difference. QA_FINANCE_ONLY=1 HTTPS Chromium at 390/768/1440 verified seller dates, GMV chart, recent order link, transaction CSV, commissions, settlement, payout rejection, unmatched refund, masked data, seller statements and GST. Partial reversal left INR 9.00 net, 1.13 commission and 7.87 earnings. Manual credit affected earnings only. Reused dashboard alert and role checks from the administrator journey. Pint passed. Consolidated run started. Real payments and transfers remain outside local approval.

Supplementary 278/366 verified, 87 partial, 0 pending, 0 absent, 1 external (6.34). Original 35/44 verified, 9 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 5/14.

Next 15.6 Security.

## 25 December 2026 - 15.6 Security

Supplementary 15.1-15.7. Product::CUSTOMER_COLUMNS limits catalogue list/detail, cart add/update/show and wishlist add/show. The API keeps the existing nesting and excludes creator and approver IDs, moderation notes and workflow dates. Seller and administrator queries are unchanged.

Focused in-memory SQLite passed 8 tests with 89 assertions in ProductOfferInventoryTest and the two new ShoppingCheckoutOrdersTest cases. Verified all seven product paths, owner and operations access to moderation notes, cross-seller rejection, denied self-approval, draft persistence, invalid sort rejection, quoted search and escaped product names. Pint formatted the changed PHP files.

Isolated Chromium admin_browser.py passed 390/768/1440 including HTTP 419 without CSRF and a successful confirmed review at 390. HTTPS QA_JOURNEY=multi verified customer product, wishlist and cart privacy, separate seller order views and denied both cross-seller updates. Reused unchanged isolated MySQL 8.4.13 LedgerReportTest evidence from 15.5 for finance access and export denials (1 test, 185 assertions). No new MySQL run.

Consolidated in-memory SQLite passed 189 tests with 3,260 assertions, including the 15.5 reconciliation changes and AdminPortalTest staff access matrix. This supersedes the unconfirmed 15.5 run. Focused counts overlap. Local verification only.

Supplementary 285/366 verified, 80 partial, 0 pending, 0 absent, 1 external (6.34). Original 36/44 verified, 8 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 6/14.

Next 15.7 MySQL and migrations. Not started.

## 25 December 2026 - 15.7 MySQL and migrations

Supplementary 15.8 Transactions, 15.10 Migration preservation and 15.11 Indexes. Extended tests/mysql_recovery.py. Isolated MySQL 8.4.13 qa-mysql-055dfebe3d71 upgraded a populated 43-migration baseline to 63. All filenames matched and replay preserved migration batches. The synthetic order and ledger digest survived upgrade, replay and restore. All 91 table counts matched after restore, as did index metadata, key mappings and foreign key actions.

InnoDB and enforcement checks passed. MySQL rejected an orphan seller order (1452), rolled back 512 ledger rows and 512 notice rows, and used composite range indexes for seller/date and notice status/update time. Settlement contention produced one claim with zero difference. Synthetic voucher and campaign claims rejected duplicates. No real delivery or redemption. Local database verification only.

No application or migration changes required. Reused 15.6 SQLite regression (189 tests, 3,260 assertions). Live allowance unavailable. Stopped after 15.7.

Supplementary 288/366 verified, 77 partial, 0 pending, 0 absent, 1 external (6.34). Original 37/44 verified, 7 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 7/14.

Next original 15.8 Performance. Not started.

## 25 December 2026 - 15.8 Performance and 15.9 Accessibility

Original completed 15.8, 15.9. Supplementary completed 15.12, 15.13, 16.27.

HomeController batches card relations across sections and narrows columns. Four categories with 1 and 128 synthetic products took 34 and 49 SQLite queries before, 23 and 23 after. No shared price or inventory cache. Storefront and API exclude inactive variants from price filters and break name and price ties by ID. Focused SQLite 4 tests and 54 assertions passed. Reused 15.7 MySQL range plans and 15.6 seller isolation, finance and staff role evidence. No schema changes.

The storefront skip link now targets a focusable main landmark. HTTPS Chromium QA_FEATURED_ONLY passed 390/768/1440 including keyboard focus transfer, accessible card controls, placement and removal after reservation. Reused admin menu and confirmation keyboard checks. Pint, four node syntax checks, Vite and Composer validate --strict and check-platform-reqs passed. Gzip CSS 20.40 kB and app JS 20.08 kB. Optional fontaine warning. npm audit clean. Composer reported PKSA-pfdn-kcbw-n4m7 on league/commonmark 2.10.12. Dependency approval requested.

Supplementary 291/366 verified, 74 partial, 0 pending, 0 absent, 1 external (6.34). Original 39/44 verified, 5 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 9/14.

Next 15.10 Playwright. Confirm QA_JOURNEY=multi, QA_NOTICES_ONLY and consolidated SQLite results. Keep 15.11 open for the Composer advisory.

## 25 December 2026 - 15.10 Playwright and release checks

Original completed 15.10. Supplementary completed 15.9.

New HTTPS Playwright multi-seller journey passed cart, wishlist, privacy, INR 272 synthetic checkout, separate seller lists, stock and cross-account denials. New notification journey passed consent and in-memory delivery. Reused 15.6 admin session and CSRF checks and 15.8 featured checks. The performance milestone SQLite suite passed 191 tests and 3,292 assertions before subsequent campaign changes.

15.11 remains open for the CommonMark advisory. 15.12 has local restore evidence from 15.7 and health checks from 14.20. Host scheduler, workers, protected off-site storage, deployment and recovery authorization remain outstanding. 15.13 and 15.14 require final documentation and working tree review. No deployment or Git writes.

Supplementary 292/366 verified, 73 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

In progress: saved email preview and inactive cart simulation checks. Confirm focused SQLite and QA_NOTICES_ONLY. Then finish documentation and Git preparation and continue remaining supplementary work. Original 15.11 awaits dependency approval.

## 25 December 2026 - Marketing and saved email simulations

Original completed none. Supplementary completed 10.8, 10.9, 10.10, 10.11, 10.12, 10.13, 10.23, 11.11, 11.12, 11.13, 11.14, 11.15, 11.16, 11.17.

The report, queue and worker share cart activity rules. Cart reminders use midnight on the draft creation date in application time and recheck the audience and cart before simulation. Saved email revisions across topics support a password-protected audited in-memory test. No schema change or external delivery. Guide updated.

Focused SQLite 9 tests and 186 assertions passed for campaign restrictions, inactive cart and conversion suppression, consent, retries, version history, active override and fallback, markup, variables, mock delivery, permission and non-email rejection. HTTPS QA_NOTICES_ONLY passed at 390/768/1440 including the worker, version test, simulated outcome, unsubscribe, empty audience and redacted withdrawal in Activity. Reused earlier administrator suppression and aggregate email reports. Production queue and provider idempotency remain open. Composer update authorized for league/commonmark only.

Supplementary 306/366 verified, 59 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

Verify approved CommonMark patch and rerun audits and full regression. Continue transactional event template coverage and documentation. Keep live provider requirements open.

## 25 December 2026 - Transactional templates and dependency audits

Original completed none. Supplementary completed 11.1, 11.2, 11.3, 11.4, 11.5, 11.6, 11.7, 11.8, 11.9, 11.10, 16.28.

Order confirmation, shipment including partial, delivery, cancellation, return request, return acceptance, completed refund and seller approval now allow channel-specific overrides. Packed status and payout use their existing families. Disabled overrides fall back to the existing family and then the configured default. History keeps existing event keys. No historical edits. Admin guide updated.

SQLite 18 tests and 158 assertions passed including 11 event cases, disabled fallback, channel isolation, duplicate handling, permissions and mocked notifications. HTTPS QA_NOTICES_ONLY verified all ten selectors, payout activation and preview, marketing and consent at 390/768/1440. Production integration for draft-only emails remains outstanding.

User approved targeted CommonMark update. Only league/commonmark changed in composer.lock, 2.10.12 to 2.11.5. Composer scripts disabled. Strict validation, platform requirements and Composer audit passed. npm audit clean. Await final regression for 15.11.

Supplementary 317/366 verified, 48 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

Catalogue links, extended CSV and media in progress. Focused SQLite 9 tests and 284 assertions passed. Confirm QA_JOURNEY=multi including temporary banner assets. Finish 15.11 regression, document 15.12 external gates and review 15.13 and 15.14.

## 25 December 2026 - Catalogue, inventory and banners

Original completed none. Supplementary completed 5.8, 5.11, 5.21, 5.22, 5.24, 10.3.

Inventory now links users who have product access to exact products and variants. Catalogue filters bind variant, barcode and seller offer together and carry product and variant IDs to exports. Approved-product CSV updates optionally include description, retaining legacy three-column imports and atomic ownership and status checks.

Focused SQLite 9 tests and 284 assertions passed for media validation, stock history and exports, link permissions, CSV rollback and publication windows. Corrected the isolated public fixture URL after the first banner run. Final HTTPS QA_JOURNEY=multi passed with byte-matched admin cover preview, movement history, product and variant links, catalogue export filters, CSV description on the storefront, and banner publication and navigation using 64px and 128px fixture sources at 390/768/1440. No schema changes.

Supplementary 323/366 verified, 42 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

In progress: offer GST class, region and effective window tests. Confirm tax SQLite and updated HTTPS multi journey. Complete consolidated regression and release documentation.

## 26 December 2026 - GST configuration and checkout recovery

Original completed none. Supplementary completed 12.36, 12.38, 12.39, 12.40, 12.41.

Recovered 25 December results after interruption. SQLite 5 tests and 128 assertions passed for offer rules, invalid state and date rejection, inclusive start and exclusive end, destination mismatch, no payment options on missing tax, audit events, historical snapshot, rounding and invoices. HTTPS Chromium multi passed GST editing, persistence, 390/768/1440 layout, INR 272 multi-seller checkout and class in the order snapshot. No schema changes. Class is a per-offer label, not a reusable rate directory. No statutory or production sign-off.

Confirmed installed league/commonmark 2.11.5 and clean Composer audit on 26 December. Previous performance baseline and Phase 15.7 MySQL checks remain relevant.

Supplementary 328/366 verified, 37 partial, 0 pending, 0 absent, 1 external (6.34). Original 40/44 verified, 4 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 10/14.

Complete campaign segmentation verification and consolidated regression, then reconcile release gates and outstanding supplementary items.

## 26 December 2026 - 15.11 Regression and audits

Original completed 15.11. Supplementary completed 10.14, 10.15, 10.22, 12.16, 17.1, 17.2.

Campaign results now filter by draft group and creation dates and show attempts per outcome. Tests cover changed membership between queue and processing, invalid periods, retries, consent and suppressed counts. QA_NOTICES_ONLY confirmed filtered results, preview and consent history. This does not establish provider performance. Credit issued uses the configured display label only when CreditNoteReview matches the issued version. No change to financial data or calculations.

Consolidated isolated SQLite 206 tests, 3,443 assertions passed. The subsequent credit display assertion was separately verified by the overlapping COD and document test (1 test, 296 assertions). QA_FIELDS_ONLY passed after matching the exact pipe separators in the invoice summary. Chromium verified custom labels, unreadable credit warnings, INR seller GST (120 minus 12 equals 108 paise), CSV, PDFs, audit and preserved versions at 390/768/1440. Both QA processes exited. Reused the 15.7 MySQL upgrade and restore evidence and the 15.6 admin security journey. No new schema changes. Pint, four JavaScript syntax checks, Vite production build, Composer validation and platform checks, Composer and npm audits and Git whitespace passed. Optional fontaine warning only.

Supplementary 334/366 verified, 31 partial, 0 pending, 0 absent, 1 external (6.34). Original 41/44 verified, 3 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 11/14.

Original 15.12 deployment and recovery remains open for host evidence, protected off-site storage and approvals. Complete documentation and Git review. Continue remaining local partial rows.

## 26 December 2026 - Reusable GST class assignments

Original completed none. Supplementary completed 12.37.

GST rules now support class filtering and copying terms from a saved offer assignment onto a new offer. Each copy needs explicit review and a new offer ID. The existing revision guard rejects overwriting an assigned offer. Class reuse is copy-based and never propagates edits across offers. No migration or financial history changes.

Pint and SQLite 6 tests with 140 assertions passed. HTTPS QA_JOURNEY=multi created a class, copied its date, region and price terms to a second seller offer, filtered two assignments and completed INR 272 synthetic multi-seller checkout. The order retained its pricing snapshot. Stock isolation, admin catalogue and banner checks passed. Guide updated.

Supplementary 335/366 verified, 30 partial, 0 pending, 0 absent, 1 external (6.34). Original 41/44 verified, 3 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 11/14.

Final in-memory regression started after class reuse. Confirm result before closing documentation and Git preparation. 15.12 remains gated by host and recovery approvals.

## 26 December 2026 - 15.13 Documentation and 15.14 Git preparation

Original completed 15.13, 15.14. Supplementary completed 18.1, 18.2, 18.3, 18.4, 18.5, 18.6, 18.7, 19.1, 19.2, 19.3, 19.4.

The existing admin guide covers class reuse and date boundaries, event overrides and mock delivery, segmentation and suppression, inventory links, CSV safety, credit review and recovery. Phase 13 and 14 integration reports and the consolidated registers are synchronized. Prior dated entries are historical. Original 15.12 is still incomplete. New QA_HEALTH_ONLY Chromium checks passed at 390/768/1440 for queue state, heartbeat absence, empty backups and redaction. Reused 15.7 isolated MySQL restoration and transaction checks. Local testing is not deployment evidence.

Manual Git review: development at 1e2ec88, 45 modified tracked files, no staged or untracked files. Review the approved league/commonmark lockfile patch separately, then review controller, view, service, route, test and report changes together with the preserved 15.5 finance work. No migration, environment, workbook, dependency manifest or generated build file in the diff. Git whitespace clean. No automatic commit, push or deployment. No real provider activity.

Supplementary 346/366 verified, 19 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Confirm final suite after GST class reuse and reconcile 20.1 and 20.2. Local remaining template integration starts with approved revision pinning for transactional email. 15.12 needs operational approvals.

## 26 December 2026 - Consolidated acceptance and release assessment

Original completed none. Supplementary completed 20.1, 20.2.

Final consolidated SQLite after GST class reuse and credit display changes passed 207 tests and 3,456 assertions in 232.335 seconds. Counts include overlapping targeted checks. Previously measured 23 homepage queries at both 1 and 128 products versus 34 and 49 before. Reused isolated MySQL 8.4.13 evidence from 15.7 for 63 migrations, 91 restored tables, rollback, contention and zero settlement difference. No subsequent migration changes. No active QA processes or pending test sessions.

Local checkpoint only. Deployment is not approved. Original 15.12 and supplementary 17.3 require host scheduler and worker confirmation, protected off-site backup, recovery authorization and release sign-off. Live payments, courier operations, production campaign queue and provider idempotency (10.20 and 10.21) remain unverified. 6.34 real voucher redemption remains external. No workbook changes.

Partial 11.18-11.28 covers event email integration beyond draft previews. Current saved email tests use an in-memory mailbox. Production transactional email still uses a fixed subject and plain body. 12.18 lacks a replacement dispatch event. 12.43 and 12.44 lack configurable currency and timezone management. Preserve INR financial history and stored instants. Do not grant acceptance for unavailable workflows.

Supplementary 348/366 verified, 17 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Next local work: 11.26-11.28. Pin the approved email template revision to queued transactional notices, verify safe subject, HTML, plain fallback and retry behavior with isolated mail, then continue 11.18-11.25. Original 15.12 remains open.

## 26 December 2026 - Transactional email revisions and payment and seller notices

Supplementary completed 11.21, 11.22, 11.26, 11.27, 11.28. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

OrderNotices saves immutable revision, name, safe subject and escaped HTML alongside plain text. DeliverOrderNotice retries the same content and checks recipient eligibility. Opt-in payment capture and seller registration overrides default to inactive. SQLite 17 tests and 291 assertions passed including simulated payment capture and an array transport retry. Chromium saved and reloaded both overrides and checked campaign simulation at 390, 768 and 1440. Isolated MySQL 8.4.13 qa-mysql-8142c6a9f38d upgraded 43 to 64 migrations, restored 91 tables including nullable JSON snapshots, verified indexes, keys, contention and 1024-row rollback. Net 12000, difference zero. No provider delivery. Consolidated regression still due.

Supplementary 353/366 verified, 12 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Next local work is 11.18-11.20 account email templates. Keep security links out of storage and subjects. Continue 11.23 and localisation.

## 26 December 2026 - Account templates and verification

Supplementary completed 11.18, 11.19, 11.20. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

Registration welcomes are queued once for opted-in customers on first email verification. Verification uses a signed URL and reset uses a broker token with the storefront URL. Security messages render directly with required link placement, protected subjects, expiry text and default fallback. No link is saved in notice history. SQLite 22 tests and 150 assertions passed. Chromium saved and reloaded five overrides including all three account topics and checked responsive layouts at 390, 768 and 1440. Marketing remains simulation only.

Supplementary 356/366 verified, 9 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Finance localisation 12.43 and 12.44 implementation present. Confirm focused SQLite and Chromium results before credit. Inspect voucher issuance and replacement records.

## 26 December 2026 - Finance currency directory and reporting timezone

Supplementary completed 12.43, 12.44. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

Versioned settings provide editable currency display names and a finance timezone. Names supplement recorded codes and filter suggestions without conversion. Finance reports filter on local days and display creation times with offsets. Exports use the same boundaries and retain raw timestamps. No checkout, tax, seller API calendar or ledger currency change. Focused SQLite 4 tests and 262 assertions passed including New York spring-forward boundaries, duplicate codes, invalid timezone and CSV. Chromium settings save, reload, finance options and storefront passed at 390, 768 and 1440.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Reconcile 11.23 with approved voucher issuance and 12.18 with a verified replacement dispatch source. Production campaign rows 10.20, 10.21, 11.24 and 11.25 require provider authorization. Run consolidated regression and reconcile 17.3.

## 26 December 2026 - Consolidated email and finance verification

Supplementary completed none. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

Newly verified in this execution, counted once across the preceding checkpoints, are 11.18-11.22, 11.26-11.28 and 12.43-12.44. The previous 348 verified and 17 partial are now 358 verified and 7 partial. Compared both supplementary registers by unique ID and status, and reconciled all 44 original rows. 15.12 remains incomplete. Phase 13 and 14 are at 100 percent each and Phase 15 is at 92.86 percent.

Final isolated SQLite regression after Pint and shared mail rendering passed 211 tests and 3,517 assertions in 446.813 seconds. Focused suites overlap. Query growth checks passed for homepage and seller dashboard. Reused homepage measurements of 23 queries for 1 and 128 products, previously 34 and 49. New Chromium notices and settings journeys passed at 390, 768 and 1440. Reused prior keyboard and multi-seller checkout evidence. Isolated MySQL 8.4.13 passed 43 to 64 migration upgrade and 91-table restore with email snapshots, concurrency, rollback, net 12000 and zero difference. No development migration. Composer audit of the lock including CommonMark 2.11.5 and npm audit found zero advisories. Four JavaScript syntax checks, Pint, Vite and Git whitespace passed. Vite reported optional fontaine unavailable. No dependency changes this execution. QA sessions finished.

Remaining partial IDs are 10.20 and 10.21 for authorized production queue and provider idempotency, 11.23 for the missing approved voucher issuance trigger, 11.24 and 11.25 for provider-backed cart and marketing campaigns, 12.18 for approved replacement dispatch evidence and 17.3 for 15.12 host workers, scheduler, protected off-site backup and recovery approval. 6.34 stays externally blocked. No live payments, courier or provider verification. Local review only. Production requires release authorization. Review all 58 modifications and include both new files together in a manual checkpoint. Apply the additive migration before workers consume new notices in any approved environment. No commit, push, deployment or workbook edit.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Next unfinished task is 11.23. Confirm an approved voucher issuance event before connecting gift voucher email. Existing vouchers are unissued drafts only. For 12.18 obtain the dispatch source and authorization before displaying Replacement sent. Do not infer a dispatch from a return or send live campaigns.

## 26 December 2026 - Synthetic voucher and campaign queue safeguards

Supplementary completed none. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

11.23 remains partial. Finance and template authority, password, synthetic flag, enabled date range, unused balance and revision checks guard one audited preview per voucher. No recipient data is decrypted. 10.20, 10.21, 11.24 and 11.25 remain partial. Approved schedules use a nullable indexed available_at, a pinned template, eligibility checks and a stable test key. Uncertain transport results stop in review. Six focused SQLite tests and 163 assertions passed. Chromium captured a synthetic voucher and campaign with isolated queue workers, checked unsubscribe and responsive layouts at 390, 768 and 1440. MySQL 8.4.13 qa-mysql-7f873086936a passed 43 to 65 migration upgrade, 91 table restoration, rollback, contention and zero difference. No live delivery or issuance.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Verify remaining operations checks, return safeguards and consolidated regression. Authorization still needed for voucher issuance and replacement dispatch.

## 26 December 2026 - Operations and return authorization checks

Supplementary completed none. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

The deployment guide now specifies the scheduler, worker retry interval, secure backup handling and reconciliation. marketplace:ops-status --preflight reports configuration gaps without printing secrets. Health shows a cached completion age for the configured database or Redis worker. Five SQLite tests and 246 assertions passed including a redacted preflight, worker versus synchronous dispatch, encrypted restore, return transitions and rejected replacement status. Health Chromium passed 390, 768 and 1440. MySQL qa-mysql-47fdfaf23c0c passed application backup and restored all 91 tables after the populated 43 to 65 migration upgrade. Reconciliation difference zero. Composer strict validation, platform, audit, npm audit, JavaScript checks and Vite passed with optional fontaine warning.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Confirm full SQLite regression and scheduled Chromium rerun. Replacement remains blocked. Approved in ReturnController means approved for refund only. Do not repurpose it for inventory dispatch.

## 26 December 2026 - Final local verification and unresolved authorizations

Supplementary completed none. Original 15.12 and supplementary 17.3 remain open for operational evidence and approvals.

All 44 original and 366 supplementary IDs were reconciled. Both supplementary registers agree item by item. No new acceptance credit. Phase 13 and 14 remain at 100 percent and Phase 15 at 92.86 percent. Original 43/44 and supplementary 358/366 unchanged.

New final isolated SQLite suite passed 214 tests and 3575 assertions in 403.148 seconds after formatting. Focused runs overlap. Scheduled simulation, revoked approver, transport review, duplicate claim, voucher preview, consent, event history, access control, encrypted upload recovery, preflight and invalid replacement status covered. New HTTPS Chromium QA_NOTICES_ONLY passed including scheduled test creation, in-memory worker processing, synthetic voucher and unsubscribe at 390, 768 and 1440. QA_HEALTH_ONLY also passed. Reused prior seller, customer, multi-seller checkout and keyboard browser journeys for unchanged functionality. Prior homepage baseline 23 queries at 1 and 128 products. The bounded query regression passed. Two isolated MySQL 8.4.13 restore runs verified 43 to 65 migrations, 91 tables, metadata, historical digest, contention, 1024 row rollback and zero settlement difference on 12000 net. One used the application backup command. Pint, four JS syntax checks, Vite, strict Composer validation, platform checks, Composer and npm audits and Git whitespace passed. Optional Vite fontaine warning only. No pending QA processes or interrupted tests.

Outstanding 11.23 and external 6.34 require authorized issuance and separate redemption policy. Current voucher creation stores a hash and suffix only. Approve the issuing authority, funded event, liability, revocation, secure code delivery and recipient verification before live work. For 12.18 provide an approved replacement request source, who may approve and fulfil it, allowed quantities, stock reservation, return disposition, shipment tracking and refund exclusion rules. No such source exists in the return state machine. For 10.20, 10.21, 11.24 and 11.25 provide authorized production campaign execution, provider idempotency and delivery reconciliation evidence. Current tests only capture in memory. Missing campaign approval metadata suppresses old pending simulations. For 15.12 and 17.3 verify host supervision, scheduler, alerts, protected off-site restoration, recovery and release authorization. Live payment and courier verification remain separate. No development database writes, real sends, workbook edits or release actions. Include the NoticeEmail service and both additive migrations in a manual Git review before any separately approved deployment.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Next unfinished task is 11.23. Obtain an approved issuance event and recipient delivery requirements. Keep issuance disabled until authorized. The local synthetic voucher preview, campaign scheduler and preflight checks are complete. No further local acceptance credit without the listed evidence.

## 26 December 2026 - Notification corrections and verified Git checkpoint

Both review findings are resolved. Queued email cancellations retain bounded retry with the original revision. An interrupted send, a transport exception or an exception after handoff leaves an uncertain submission in review. The worker checks the attempt before recording the outcome. Security email rejects a missing sent message. Authenticated verification responds with a generic 503 on failure. Reset and OTP responses preserve account privacy. Warnings omit recipients, tokens, OTPs and provider exception details. Customer, seller and administrator workflows retain existing authorization and review controls.

The owner approved only nesbot/carbon 3.15.2 to 3.17.0 in this batch after PKSA-b3p7-s4gx-q5h5 and PKSA-nd2j-dhbc-377c. No other package changed this round. The earlier approved CommonMark patch remains. Composer strict validation, platform, installed and locked audits passed. npm audit found zero vulnerabilities. Pint, four JS syntax checks, Vite and Git whitespace passed. Vite skipped optional fontaine fallback optimization.

Final patched SQLite regression passed 220 tests and 3659 assertions in 172.551 seconds. Focused 28 tests and 242 assertions and the pre-update regression overlap and are excluded from this count. Patched HTTPS Chromium passed 390, 768 and 1440 including keyboard submission, simulated verification 503 and re-enabled control, queued campaign, synthetic voucher, history and unsubscribe. The API error itself was verified separately in SQLite. Earlier unchanged seller and multi-seller browser evidence remains applicable. No live email or financial operation ran.

Before the Carbon patch, isolated MySQL 8.4.13 qa-mysql-e3e19383eb07 verified the actual worker failure callback, recovery without replay, accepted and failed states, populated 43 to 65 migration upgrade, 91 restored tables from the application backup, historical digest, 1024 row rollback, duplicate and competing claims. Settlement net 12000, difference zero. No schema changes this batch. No development migration or database writes.

Reverified existing supplementary 11.19, 11.20, 11.26-11.28 and 16.28 and original 15.11 without duplicate credit. Partial 10.20, 10.21, 11.23, 11.24, 11.25, 12.18 and 17.3 remain open. External 6.34 and original 15.12 remain outstanding. Operational approval requires live provider evidence, protected recovery, worker and scheduler confirmation and release sign-off.

Supplementary 358/366 verified, 7 partial, 0 pending, 0 absent, 1 external (6.34). Original 43/44 verified, 1 incomplete. Phase 13 10/10, Phase 14 20/20, Phase 15 13/14.

Git development at 1e2ec88. 67 modified, 3 untracked, zero staged. Include NoticeEmail and both additive notice migrations. QA sessions finished. No commit, push, deployment or workbook edits.

Ready for owner review, manual commit and push on development. Next unfinished task is 11.23. Obtain an approved funded issuance event, authority and secure delivery rules. See the consolidated decision and approval register in PHASE_13_TO_15_FINAL_REPORT.md. No deployment approval.


## 31 December 2026 · Coupon, media and navigation QA

The authenticated Chromium fixture used temporary SQLite, local storage and HTTPS. Six screens at 390, 768, 1024, 1280 and 1440 px produced 30 before and 30 after screenshots. See storage/app/catalogue-refresh/{before,after}/{sidebar,coupons,add,edit,settings,images}-WIDTH.png. The baseline settings screenshot shows the original page before the section existed. Post-change checks covered page overflow, four-group order, one current link, Overview default, Operations, Catalogue and Administration. The fixture saved 10 MiB, reloaded Settings and verified the product instructions. Separate marketplace targeting and seller coupon creation passed at 390, 768 and 1440 px.

Pint, JavaScript syntax checks, Vite production build and git diff --check passed. Vite noted optional fontaine was absent. Git warned about CRLF normalization in documents. No dependencies were added.

The manifest regenerated identically with SHA-256 df3f405d56a8d5d1e313f5c0c512abaa317461e9022075587e7a6176de59a05f. All 99 image filenames and 100 resulting product slugs were unique. The development package check failed closed as expected without incoming files. No production or development uploads were stored. See ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md for the protected mapping, server limits and owner actions. Acceptance totals remain 43/44 and 359/366.


31 December verification — PHPUnit on isolated in-memory SQLite passed 236 tests with 4,157 assertions in the consolidated run. The additional standalone mapping test passed with 13 assertions. After final edits the focused regression passed 11 tests with 281 assertions, including seller image limits, coupon filters, settings, historical orders, dry-run package validation and gallery removal. Runs overlap and are reported separately. Authenticated Chromium passed at all five widths, including settings persistence. Pint, JavaScript syntax, Vite and Git diff checks passed. Evidence is in storage/app/catalogue-refresh/before and storage/app/catalogue-refresh/after. Acceptance remains 43/44 and 359/366. The server upload ceiling and owner-approved image import remain open.


## Media settings follow-up · 31 December 2026

Focused in-memory SQLite PHPUnit passed 11 tests and 250 assertions, covering access, setting limits, revisions, banners, category and brand images, seller uploads and gallery rollback, removal and replacement. Authenticated Chromium used temporary SQLite and storage with the real php.ini and no upload-size overrides. The same running server accepted exact 5 MiB and 10 MiB PNG uploads at their corresponding limits. Chromium rejected each one-byte overflow. Direct multipart submissions bypassing the browser check returned 422 for photos.0. Settings persisted through 5 → 10 → 5 and both saved images remained. New settings require no server restart.

Screenshots are under storage/app/catalogue-refresh/media, including settings-5.png, settings-10.png, uploaded-5.png, uploaded-10.png, rejected-5.png, rejected-10.png and retained-images.png. The existing Apache workers still need a one-time Laragon restart to adopt the new local php.ini. Acceptance totals unchanged.


## 1 January 2027 - Advanced clothing preparation verified

The proposal at storage/app/catalogue-refresh/catalogue-image-manifest.json matched the current ClothingPlan output byte for byte in a read-only database transaction. SHA-256 f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. The existing file was preserved. No development import, image generation, payment, configuration or application code changes were made during resumption.

Of 100 products, 87 are candidates and 13 remain excluded. The 174 eligible seller offers supply 870 unique proposed SKUs across two colours and five sizes per product. The proposal retains the original SKU and offer on M, with 696 additional offers. All 5,922 eligible units reconcile by offer. The other 790 remain protected. The database has 200 distinct seller SKUs and 6,712 units with zero differences against the latest movement on each inventory row. All five orders, ordered variants 4, 11, 183 and 199 and four non-demo media references remain present.

Five views per eligible product yield 435 requests. Twelve categories each require one image. Total 447 unique WebPs. No images are requested for excluded products. Real artwork and owner approval are pending.

The 1 January isolated SQLite run passed 10 tests with 216 assertions in 29.012 seconds. It covered catalogue discovery, product and seller data, filtering, cart scope, inventory rechecks and storefront pages. The prior 24-test run with 440 assertions is recorded in storage/logs/clothing-final.log. These are overlapping runs. The earlier in-memory rehearsal covered rollback, duplicate and corrupt files, stale mappings and idempotency. Prior Chromium checks at 390, 768 and 1440 px covered gallery navigation, zoom, colour and size changes, price, availability, quantity and cart selection. See storage/app/catalogue-refresh/clothing/choices-{390,768,1440}.png. Those fixture-generating tests and the full suite were not rerun on 1 January.

Independent manifest checks confirmed the role and allowed values of all ten attributes, distinct size-colour pairs, source variant and offer links, per-offer price and quantity, seller consistency, primary and display order, colour-specific variant keys, unique names and all exclusions. Laravel Pint passed. Node syntax checks passed for all six resources/js files. Vite built successfully with an optional fontaine warning. Git diff --check passed with document line-ending warnings. No staged files.


## 1 January 2027 - Visual pilot awaiting Piyush Koshti's approval

Veylan Loom, product 001, Harbour Cotton Round Neck T-Shirt. Five studio views and the Round Neck T-Shirts category flat lay are in storage/app/catalogue-refresh/incoming. Review midnight navy front, back and collar detail, rust front and adult model side view, and the category arrangement. The category uses ribbed folded tees as a collection illustration. Product 001 has a smooth jersey body with ribbed trim.

The master manifest SHA-256 remains f5f3c4cdf63520059b32018541a327fb53c33a57d54ccad14f8737141ed9c078. Built-in image generation used the navy front as the reference and also used the rust front for the model view. The resumable storage/app/catalogue-refresh/generation-progress.json records final prompts, reference filenames, sizes and checksums. Six files generated, zero approved. Do not regenerate approved files. Wait for explicit visual approval before the remaining 430 product and 11 category images. Keep the complete-package checksums separate from this pilot record.

The package is incomplete. No stock, tax, mapping, final artwork or import approval is implied. No development import, backup, restoration, application changes, new PHPUnit run or post-import verification took place at this checkpoint.

All six filenames matched the manifest. WebP MIME and decoding passed, sampled colours showed nonblank content and six distinct SHA-256 digests were rechecked. Five portraits measure 1120 by 1400 after trimming a one-pixel border. The category is 1254 square. All are below 5 MiB. Prior automated results remain separate.


## Limited catalogue imported locally - 1 January 2027

Local ecommerce_marketplace now contains the approved update to products 1, 4, 5 and 7 through 28. The 250 selected variants hold 1,790 units and the remaining 75 products hold 4,922. Total inventory is unchanged at 6,712. The limited package uses 136 of 447 images. The remaining 311 are deferred.

The earlier 123/124 result was consistent with overlapping fake disk cleanup. Both tests used the same public root and Laravel cleans it on fake initialization. No per-file deletion trace was available. Tests/TestCase.php now preserves runner tokens and gives standalone processes their own suffix. One PHPUnit process ran ShoppingCheckoutOrdersTest, ProductOfferInventoryTest and AdminPortalTest in sequence, including AdminPortalTest line 1329. All 124 passed with 3,004 assertions, zero failures or errors in 460.699 seconds. Pint and git diff --check passed.

The approved database and all non-cache tables matched before import. The only cache change was a project roster entry. After QA, the isolated baseline comparison confirmed all 75 outside products, their media, offers, variants and inventory, five orders and all financial history unchanged. All 250 SKU allocations, prices, sellers, attribute values, source IDs, tax copies, gallery positions and alt text matched. All 136 Laravel media responses returned matching decodable WebPs.

Chromium used local Laravel responses and built assets at 390, 768 and 1440 pixels. Verified home and department links, parent and child listings, search and price filters, product 1 and 28 colour and size changes, price, available quantity, zoom and admin edit form. No page overflow was detected. The seller product API returned ten variants and five images for product 1. Isolated requests used application-level test identities. Cart, recent views, wishlist and quote checks rolled back. Two Rust L shirts at INR 449 yielded INR 898 subtotal, INR 25 shipping, INR 166.14 exclusive tax and INR 1,089.14 total with no pending rules. No order or payment was initiated. Evidence in storage/app/catalogue-refresh includes 9 before/limited-* and 26 after/limited-* screenshots and reconciliation.json. This was local QA without a deployed server or live login flow.


## Customer management | 2 January 2027

Sequential PHPUnit passed 238 tests and 4,326 assertions in 600.827 seconds on isolated in-memory SQLite. The previous baseline was 237 tests and 4,302 assertions. The focused run passed 5 tests and 126 assertions. Dirty Pint, node --check for resources/js, npm run build and git diff --check passed. Vite warned that optional fontaine optimization is unavailable.

Chromium used tests/admin_browser.py fixtures with temporary SQLite, local storage and array mail. After an initial login timeout, the longer-timeout run passed. All three pages fit the viewport at 390, 768, 1024, 1440 and 1920 px with table scrolling contained. Sidebar navigation and keyboard account controls passed. Synthetic data covered saved localities, custom answers, private notes, order links, returns, refunds and support. Group and export checks ran at 390 and 768 px. Additional checks exercised pagination, invalid passwords, suspension and reactivation. These were targeted browser journeys.

Local evidence includes 20 PNG files under storage/app/customer-management-qa. Each width has customers-before-WIDTH.png for the original list, plus customers-list-WIDTH.png, customers-view-WIDTH.png and customers-edit-WIDTH.png. Dedicated View and Edit pages had no earlier equivalents.
