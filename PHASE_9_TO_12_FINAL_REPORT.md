# Ecommerce Marketplace consolidated report for Phases 9 to 12

## Final local verification on 17 December 2026

**42 of 45 criteria passed local verification.** The three remaining criteria need external evidence. No local development blockers remain. The updated working project passed 124 tests with 1,234 assertions and zero failures. Both installed and locked Composer audits found zero advisories. The npm audit found zero vulnerabilities. Production signoff remains pending.

| Phase | Complete and verified | External verification required | Blocked | Incomplete |
|---|---:|---:|---:|---:|
| 9 · Order management | 7 | 3 | 0 | 0 |
| 10 · Integration and production readiness | 10 | 0 | 0 | 0 |
| 11 · Seller dashboard | 10 | 0 | 0 | 0 |
| 12 · Seller operations | 15 | 0 | 0 | 0 |
| **Total** | **42** | **3** | **0** | **0** |

The local checkpoint on `development` builds on `fcbe75e`. The 15 December session stopped after 122 tests and 1,203 assertions. The saved register then held 37 verified, three external and five incomplete. Local verification closed 9.10, 10.9, 10.10 and 11.2. The approved security updates and successful project checks closed 10.7. The checkpoint is local only. No push or deployment occurred. No real payment, refund, collection or payout ran. Phase 13 was not started.

## What changed after the interruption

- **Invoice authorization and order regression** — A verified active owner of the approved seller can download that group’s invoice and eligible credit notes. Order management staff cannot download those documents. Customer and administrative access remains available. The portal reads eligible credit IDs in batches. Browser downloads use the existing POST endpoint and show errors without exposing another seller’s details.
- **Seller accounts** — Expired authentication clears the portal, business options and invitations. Outdated finance and administration responses cannot replace newer views. The browser regression signs in through the form, downloads a PDF, signs out and confirms rejection of the revoked token. Signed tracking pages retain the stricter referrer policy.
- **Inventory and security** — Direct reports and queued inventory files now protect spreadsheet cells consistently. Regressions cover product names, variant names, SKUs and revoked download access. Portal query growth is bounded in the one-to-six-order test.
- **Deployment configuration** — The health API reads the database and cache and returns the configured release. A simulated database failure returned a generic 503. The SSH workflow runs manually on main. The release helper requires a healthy response matching the requested revision and restores the previous release link on probe failure when available. Shell syntax and the expected, stale and unhealthy response cases were tested locally. Simulated activation chose the previous release on a version mismatch and requested a worker restart only after success.

## Approved security updates for 10.7

The previous audit reported 28 advisories across seven transitive packages. Approval covered the previously tested updates. Only those seven package entries changed in composer.lock. The root manifest, development dependencies and all other package entries were preserved. There were no package additions, removals or major upgrades. Installed source references matched the tested candidate. The final project lock SHA-256 is 522A678D20EB1FD670194625007F803C3EE0BC59F1E5C544FFBDD6E2DDD6F8A1.

| Package | Previous | Installed and verified |
|---|---:|---:|
| symfony/error-handler | 8.1.10 | 8.2.2 |
| symfony/http-foundation | 8.2.1 | 8.2.2 |
| symfony/http-kernel | 8.1.14 | 8.1.15 |
| symfony/mailer | 8.1.14 | 8.1.15 |
| symfony/mime | 8.1.10 | 8.2.2 |
| symfony/routing | 8.1.14 | 8.1.15 |
| vlucas/phpdotenv | 5.8.0 | 5.8.1 |

Composer validation, package discovery, platform requirements, installed audit and locked audit passed on PHP 8.5.12. Both audits reported zero advisories. The project regression passed 124 tests and 1,234 assertions on in-memory SQLite with no failures. Repository-wide Pint left all 246 inspected PHP files unchanged. JavaScript syntax, the production Vite build, npm audit and Git whitespace checks passed. The optional fontaine warning remains.

Chromium used the real local application and the populated QA database. Seller sign-in, owner PDF download, tab switching, logout and revoked-token rejection passed. Guest OTP tracking, signed-link isolation in a second session and responsive layouts passed at 390, 768 and 1440 pixels. The guest email was intercepted. No external message receipt is claimed.

## Recommended next steps

1. Arrange the three external checks below. Keep live payments, refunds and payouts disabled during verification.
2. Review the historical invoice exceptions with original seller documentation. Preserve missing fields until verified evidence is available.
3. Rehearse deployment and rollback in approved staging, verify monitoring and protected backups, then request release approval. No deployment authorization is implied.

## External verification and historical exceptions

| ID | Evidence already available | Open decision |
|---|---|---|
| 9.3 | Mocked Razorpay request, stable key, processed reference and mismatch rejection. COD manual reconciliation tested. | Verify against an authorized test merchant. Keep live execution disabled. |
| 9.4 | Dompdf invoices, summaries and credits, authorization, historical versions and visual check of synthetic GST amounts. | Review statutory fields and obtain documented evidence for missing historical details. |
| 9.9 | Queued delivery, templates, consent, retry, failure handling, duplicate suppression and local inbox checks. | Confirm actual provider receipts for email, SMS and WhatsApp. |

**Release operations** — Configuration and local recovery checks are complete. A provisioned staging rehearsal, monitored workers, protected off-host backups, approved commercial settings and separate deployment authorization remain release prerequisites.

Read-only inspection identified MySQL 8.4.13 on port 3309, PID 1936, database `ecommerce_marketplace`, data directory `C:\laragon\data\mysql84`. All six historical items have NULL tax snapshots. Their offer, quantity and gross amount match the saved parent pricing lines. Orders 1 and 2 lack a seller identifier in those lines and remain blocked for pricing review. Orders 3 and 4 account for four verified seller mappings. All six lack seller addresses in their original pricing. The review command returned a nonzero status to flag these conditions. No current tax rules, replacement identity fields or ledger changes were applied.

## Verification record

| Check | Evidence |
|---|---|
| Laravel and PHPUnit | PHP 8.5.12, Laravel 13.46.0, PHPUnit 12.5.44. 124 tests, 1,234 assertions, zero failures. The test trait requires SQLite in memory and runs forward migrations. |
| Focused regression | Four invoice, dispatch, query and token tests passed with 221 assertions. Five API foundation tests passed with 91 assertions. Both inventory export paths and access revocation passed 10 assertions. These counts overlap the full suite. |
| Isolated MySQL | QA server on 127.0.0.1 port 13319 with a separate data directory. All 43 migrations were applied. Prior forward migration evidence included unchanged hashes over populated financial records, paired client lock contention and rollback. The new restore had nothing pending. |
| SQL backup | `storage/app/private/backups/marketplace-20261216-181537-005729.sql` restored from `marketplace_qa_1215` into the newly created `marketplace_qa_1216_1815`. All 67 tables matched the sorted data digest. There were 14 triggers and 157 audit rows. |
| Restore control total | Source and restore SHA-256 `1ECC287D44B117B4C845B6A0CD784D01B578DB40301184756C22CE25A5852A49`. This comparison covers table data. Trigger count was checked separately. |
| Application backup | Isolated encrypted ZIP extraction, manifest checks, private proof and public upload recovery, missing-password refusal, environment and prior backup exclusion passed. SQL dumps still need separate protection. |
| Finance and stock | Synthetic COD order and original gross ledger entry both equalled 85,314 paise. Missing commission terms prevent assuming a payable balance. No submitted refunds, payout rows or payment intents in that fixture. Zero negative availability, hold discrepancies and latest movement discrepancies. |
| Chromium | Real local UI and MySQL test on port 8924. Seller form login, document download, tab change, logout and rejected token passed. Order layout and PDF control checked at 390, 768 and 1440 pixels. Receipt of a PDF verified by its signature. |
| Earlier browser coverage reused | Seller creation and editing of catalogue drafts, image management, shared offers, inventory CSV, invitation and deactivation, category coupon, product moderation, comparison, seller tabs, guest tracking and two-parcel delivery. Guest OTP delivery was intercepted. Provider calls used test doubles. Earlier isolated mock browser checks do not count as end-to-end delivery. |
| Build and code quality | Repository and dirty Pint, syntax of all JavaScript in resources/js, Vite production build under Node 22.12, Composer validation and platform check, npm audit and Git diff whitespace passed. Optional fontaine warning. The checkpoint scan found no credentials. Reviewed pattern matches were test fixtures and a model password cast. |
| Runtime | Local HTTP 200 from /up, /api/v1/health, /products, /seller and /account/moderation. These are smoke checks. No production throughput claim. |
| Recovery | Fixed an accidental release-field assertion on a rate-limit response. Reran the rate-limit and full suite without weakening the 429 assertion. A shell quoting error during read-only inspection was corrected. No unfinished QA migrations or known failing application tests remain. |

QA PHP and MySQL were stopped after verification. Only the original server remained on 3309 among the three inspected ports. The disposable QA directories and backups were retained. Keep them private. The regular database, .env, MAIL_MAILER=log and existing Vite hot file were preserved. QA used an isolated router with compiled assets. No environment or authentication credentials are included here.

## How to verify the release locally

| Area | Page and request | Role and expected behavior |
|---|---|---|
| Orders | `/account/orders`, `/account/cancellations`, `/track`, POST `/api/v1/orders/{order}/documents` | Customer, group owner or authorized administrator according to document scope. Guest links require OTP and the same session. |
| Refunds | `/api/v1/adjustments`, `/api/v1/order-items/{item}/returns` | Customer submits a request. Authorized seller reviews and inspects. Administrator confirms the refund. Keep all financial adapters mocked during QA. |
| Shopping | `/products`, `/lists`, `/cart`, `/account/moderation`, `/account/notifications` | Compare compatible products, restore a saved line at current prices, verify review ownership and update notification consent. Use an operations administrator to moderate submissions. |
| Business | `/seller#business`, `/seller#staff`, `/seller/review` | Owner submits encrypted proof and invites verified staff. Operations review controls activation. Check suspension and revocation. |
| Operations | `/seller#catalogue`, `/seller#bulk`, `/seller#inventory`, `/seller#orders` | Select a QA seller. Review a draft, validate the import preview and check inventory history. Dispatch separate parcels and confirm invoice controls are restricted. |
| Finance | `/seller#finance`, `/seller#reports`, `/seller/finance-review` | Owner reviews ledger exceptions and scoped exports. Finance administrator reviews rules and payout reservations. Approval cannot transfer funds. |
| Oversight | `/account/audit`, `/api/v1/admin/audits`, `/api/v1/health` | Super administrator checks redacted events. Health returns readiness and release identity without disclosing connection details. |

1. Verify `development` and compare against `fcbe75e`. Keep all existing working files. Use PHP 8.5.12 and the project dependencies. Run `php vendor/bin/phpunit --no-progress` only with APP_ENV testing, DB_CONNECTION sqlite, DB_DATABASE :memory:, empty DB_URL and array cache, session and mail. Keep the local project mailer on log outside tests.
2. For MySQL checks start a disposable instance on an unoccupied loopback port. Verify version, data directory, port and selected database before running forward migrations. Preserve the original 3309 service. The December fixture resides at `%TEMP%\marketplace-qa-1215-8924\data` with databases `marketplace_qa_1215`, `marketplace_qa_1215_restore`, `marketplace_qa_1215_final` and `marketplace_qa_1216_1815`.
3. Use the compiled Vite assets and a local QA-only server on 8924 with the verified fixture on 13319. Set QA_PASSWORD from the local demo fixture without logging it. Run `py -3.13 tests/seller_documents.py` for the populated order, then `py -3.13 tests/seller_portal.py` only on disposable data since the catalogue test creates and edits fixtures. Disable real providers.
4. Use the [Phase 10 operating procedures](PHASE_10_PRODUCTION_READINESS_REPORT.md) for schedules, credentials, backups, restore comparison, manual SSH, GitHub Actions and rollback. Production approval and a separate host rehearsal remain outstanding.

Local Git checkpoint on `development` with the message `feat(marketplace): complete phases 9-12 and resolve security advisories`.

## All 45 acceptance decisions

|ID|Requirement|Status|Implementation|Verification|
|---|---|---|---|---|
|9.1|Cancellation|COMPLETE AND VERIFIED|OrderAdjustments, COD collection ledger, captured payment obligations|Partial and full, retries, stock and COD tests. Local browser partial cancellation. Legacy requests require decline and resubmission.|
|9.2|Returns and refund requests|COMPLETE AND VERIFIED|ReturnController, OrderAdjustments, private evidence and customer order page|ShoppingCheckoutOrdersTest valid photo for buyer, seller and admin, outsider denied, invalid type and quantity rejected. Prior browser return.|
|9.3|Refund approvals and reconciliation|IMPLEMENTED — EXTERNAL VERIFICATION REQUIRED|ReturnController, OrderAdjustments, refund_submissions and cancellation/return UI. Explicit Razorpay test submission only, stable idempotency key and processed lookup. Manual COD reference.|ShoppingCheckoutOrdersTest faked requests, duplicate and mismatch paths. Test merchant verification outstanding. Live initiation disabled.|
|9.4|GST PDFs and credit notes|IMPLEMENTED — EXTERNAL VERIFICATION REQUIRED|InvoiceController, invoice_versions, Dompdf seller and credit PDFs. Approved GST address captured for future orders.|PDF API tests and Poppler visual inspection of synthetic INR 853.14 CGST/SGST invoice. Missing address flagged. Statutory review outstanding.|
|9.5|Seller invoices and summary|COMPLETE AND VERIFIED|InvoiceController::download handles buyer summaries and seller invoices and credits. PortalController exposes document actions to owners. app.js and seller-portal.js handle the PDF download.|ShoppingCheckoutOrdersTest and tests/seller_documents.py passed. Verified owner, buyer, admin, unverified owner, inactive owner, suspended seller, wrong seller and staff. Browser PDF signature checked.|
|9.6|Immutable invoice snapshots|COMPLETE AND VERIFIED|HistoricalPricing, marketplace:invoice-review and encrypted, append-only invoice_versions. Incomplete source records remain flagged.|Read-only inspection of all six NULL items on 3309. Orders 1 and 2 lacked a seller ID on the price line. Orders 3 and 4 mapped four items. All six lacked seller address. No backfill.|
|9.7|Tracking and history|COMPLETE AND VERIFIED|Signed session-bound guest links, email OTP, manual carrier URLs, Shipment, order timeline and seller parcels. AssignRequestId preserves no-referrer.|Guest OTP, expiry, reuse and tampering tested. Chromium guest flow used intercepted email. Seller dispatched and delivered two parcels.|
|9.8|Reorder|COMPLETE AND VERIFIED|CartController reorder|Pricing, inventory, ownership and Chromium 201.|
|9.9|Notifications|IMPLEMENTED — EXTERNAL VERIFICATION REQUIRED|OrderNotices, DeliverOrderNotice and scheduled recovery. Provider templates, optional channels and mandatory inbox.|OrderNoticesTest, consent, failure, duplicate suppression and stale send handling. External receipt unverified.|
|9.10|Order regression|COMPLETE AND VERIFIED|ShoppingCheckoutOrdersTest, MarketplaceOperationsTest, SellerPortalTest, OrderNoticesTest, ProductOfferInventoryTest and tests/seller_documents.py|124 tests and 1,234 assertions passed across the project. Coverage includes ownership, COD, stock, invoices, returns, mocked refunds, guest links and seller isolation.|
|10.1|Reviews|COMPLETE AND VERIFIED|ReviewController and verified purchase moderation|Delivered-only, ownership, validation, duplicate, edit and summary assertions. Moderation UI not browser tested.|
|10.2|Comparison|COMPLETE AND VERIFIED|CartController and app.js compare category-compatible products and variant values|Chromium two Audio products, removal and three widths. PHPUnit rejects incompatible categories.|
|10.3|Recent views|COMPLETE AND VERIFIED|Bounded recent list, clear and remove|Guest and authenticated API tests plus browser clear.|
|10.4|Save for later|COMPLETE AND VERIFIED|Save and restore cart lines|Owner isolation, stock changes, current prices and Chromium restore.|
|10.5|Preferences|COMPLETE AND VERIFIED|Notification preferences and mandatory inbox|Privacy, suppression, consent, read tests and browser save.|
|10.6|SEO|COMPLETE AND VERIFIED|DiscoveryController, storefront layout, product schema, category routes and sitemap|Browser verified price offers, absent ratings, page 2 canonical and filtered noindex. Laravel discovery tests passed.|
|10.7|Security and performance|COMPLETE AND VERIFIED|Approved seven-package composer.lock update, scoped access, private response headers, CSV protections, indexed queries, WebP processing, rate limits and bounded dashboard query growth.|Both Composer audits found zero advisories. Validation, platform check, 124 tests with 1,234 assertions, repository Pint, JS syntax, Vite, npm audit and Chromium seller document and guest tracking flows passed.|
|10.8|Audit logs|COMPLETE AND VERIFIED|AuditMarketplaceActions and AuditController, authenticated audit page, transition allowlist and append-only MySQL and SQLite triggers.|Actor, route, transition, redaction, seller denial, protected mutations and real QA audit records checked.|
|10.9|Backup and deployment|COMPLETE AND VERIFIED|MarketplaceDatabaseBackup and MarketplaceApplicationBackup, scheduled commands, Redis configuration, health API, .github/marketplace-release and manual workflow. Phase 10 contains operating procedures.|67-table QA restore matched, archive restore and checksum test passed. Scheduler entries, shell syntax, readiness failure and release matching checked locally. Staging and production infrastructure untested.|
|10.10|MySQL and Playwright|COMPLETE AND VERIFIED|Isolated MySQL 8.4.13, 43 forward migrations, tests/seller_portal.py and tests/seller_documents.py.|Reused prior data preservation and locking tests. Repeated restore on 13319 with 14 triggers. Chromium login, PDF and logout passed at 390, 768 and 1440 layout widths. After the seven updates, Chromium also passed guest OTP tracking and signed link isolation with intercepted mail.|
|11.1|Onboarding|COMPLETE AND VERIFIED|PortalController onboarding and SellerReviewController approval path require proof per configuration|SellerPortalTest denies approval before submission and verifies approval and suspension.|
|11.2|Authentication|COMPLETE AND VERIFIED|Shared login and password reset, Sanctum, User::canForSeller, SellerAccountController, PortalController and InvoiceController. Session expiry clears the seller interface.|SellerAccountTest, Auth suite and SellerPortalTest. Chromium login, logout and rejection of a revoked token. Membership, verification, staff limitations, suspension and cross-account checks.|
|11.3|Dashboard|COMPLETE AND VERIFIED|Seller Blade and seller-portal.js dashboard, actions, orders, finance, staff, business and stock|Nine portal tabs checked at 390/768/1440. Catalogue CRUD and offer flow passed separately.|
|11.4|Sales analytics|COMPLETE AND VERIFIED|PortalController and seller-portal.js use dated order cohorts and ledger reversals. Unknown fees hide net.|Delivered quantity scenario asserts 1255 paise commission and 11295 net after cancellation and refund.|
|11.5|Order and stock statistics|COMPLETE AND VERIFIED|PortalController, explicit status totals and separate return counts, active stock and threshold cards|SellerPortalTest, MarketplaceOperationsTest and ShoppingCheckoutOrdersTest cover zero state, depletion and returned orders.|
|11.6|Profile|COMPLETE AND VERIFIED|Encrypted profile revisions, opt-in description and approved logo on product detail|SellerPortalTest approved logo response and private proof isolation. Profile tab in Chromium.|
|11.7|GST and banking|COMPLETE AND VERIFIED|PortalController masks registration and bank data and synchronizes approved checkout GST. Registration changes require approval.|SellerPortalTest checks encrypted account, masked display, checkout profile address and denied direct edit.|
|11.8|Staff|COMPLETE AND VERIFIED|SellerAccountController invitations and granular staff access in seller-portal.js|Chromium invited a synthetic user, accepted, granted inventory view only and deactivated. API tests cover removal and escalation.|
|11.9|Roles and permissions|COMPLETE AND VERIFIED|User::canForSeller, CheckPermission, seller controllers and jobs|Seven focused tests, 104 assertions including cross-seller owner as staff, financial restrictions and order privacy.|
|11.10|Notification centre|COMPLETE AND VERIFIED|Shared notification preferences, seller inbox, LowStockNotification and owner order, profile, adjustment and payout events|MarketplaceOperationsTest opted-out owner suppressed while eligible staff received the alert via fake. Inbox/read tests. External receipt tracked under 9.9.|
|12.1|Products and offers|COMPLETE AND VERIFIED|SellerProductController, SellerOfferController, shared catalog API, seller-portal.js|Chromium draft persisted, edit, lookup, submission and offer toggles. ProductOfferInventoryTest covers approval and unauthorized access.|
|12.2|Variants|COMPLETE AND VERIFIED|Locked draft editing and submission, combination checks and per-variant offers|Duplicate edit rollback, inactive seller denial and two-variant Chromium save.|
|12.3|Images|COMPLETE AND VERIFIED|ProductMediaController, authenticated preview endpoint, gallery and WebP uploads|Chromium rendered, reordered and removed photos. Tenant and suspension checks passed.|
|12.4|Bulk exchange|COMPLETE AND VERIFIED|BulkController CSV/TSV creates inactive drafts, updates existing prices and counts, ReportController exports catalogue|MarketplaceOperationsTest covers duplicate, stale replay, draft export scope, stock and activation denial. Chromium CSV preview and application.|
|12.5|Inventory|COMPLETE AND VERIFIED|InventoryController, stock ledger, active holds, alerts and stock exports. ExportSellerInventory and ReportController share CsvCell.|Inventory mismatch, reservation and concurrency checks passed. Both CSV paths escaped formula prefixes and the download denied revoked access. MySQL counts matched.|
|12.6|Stock alerts|COMPLETE AND VERIFIED|InventoryItem threshold crossings, import jobs, adjustments, reservations, notifications and portal|MarketplaceOperationsTest verifies distinct low and zero transitions and suppresses repeats.|
|12.7|Orders|COMPLETE AND VERIFIED|OrderController, PortalController, seller-portal.js and app.js provide orders, packing, notes, timeline and owner-only seller documents.|Multi-seller isolation and partial shipping tests. Chromium owner PDF download and return from the finance tab passed.|
|12.8|Shipping|COMPLETE AND VERIFIED|Shipping rules, shipment_items quantity allocation, OrderController::dispatchParcel, seller-portal.js and carrier URL adapter. Delivery confirmed by group.|Split packing 43 assertions including early group refusal, two parcels, nonmember and viewer denial, replay rejection and original dispatch time preserved.|
|12.9|Coupons|COMPLETE AND VERIFIED|CheckoutConfigurationController, CheckoutPricing and checkout.js support categories and offers. Account route fixed.|Chromium saved and reopened category coupon. Seller coupon pricing tests pass.|
|12.10|Returns and refunds|COMPLETE AND VERIFIED|ReturnController, seller queue, OrderAdjustments and SellerFinance|Prior Chromium seller workflow plus SQLite restock, COD collection, refund, commission reversal and net assertions.|
|12.11|Commission|COMPLETE AND VERIFIED|SellerFinance sale and adjustment snapshots and commission calculation report, immutable rules|Commission change retains original fee and reversal. Trigger and seller scope checks.|
|12.12|Settlement and payout|COMPLETE AND VERIFIED|SellerFinance eligibility, seller_payouts, immutable payout_events and PayoutInstructions approval-only preview. No executing provider.|Synthetic reservation, duplicate prevention, owner scope, denial, approval and opaque instruction assertions. Seller lock contention checked on MySQL.|
|12.13|Reconciliation|COMPLETE AND VERIFIED|SellerFinance balance checks indexed order records, immutable ledger entries, collection, payment, refund and reserved amounts. Finance tab lists exceptions.|SQLite tests for discrepancies, COD, processed refunds, historical gross, commission reversal, payout and inventory. No real transfers.|
|12.14|Reports|COMPLETE AND VERIFIED|ReportController and reports tab, scoped catalogue, commissions, settlement, sales, stock, returns and payouts|MarketplaceOperationsTest all report endpoints and outsider denial. Chromium inventory export.|
|12.15|Seller isolation|COMPLETE AND VERIFIED|Scoped seller endpoints, verified membership, role checks, owner-only finance and PDFs. Authorization is rechecked when exporting and downloading.|MarketplaceOperationsTest, ShoppingCheckoutOrdersTest, SellerPortalTest, SellerAccountTest and ProductOfferInventoryTest. Includes outsider, staff and deactivated user attempts.|

## Local commit inventory

The checkpoint contains 61 new files and 55 modified files relative to `fcbe75e`. It excludes local environment files, credentials, generated assets, logs, private backups and temporary QA files.

| State | Path |
|---|---|
|Modified|`DEVELOPMENT_PROGRESS.md`|
|Modified|`app/Console/Commands/MarketplaceDatabaseBackup.php`|
|Modified|`app/Http/Controllers/Api/V1/Admin/ProductModerationController.php`|
|Modified|`app/Http/Controllers/Api/V1/Admin/SellerReviewController.php`|
|Modified|`app/Http/Controllers/Api/V1/Checkout/CheckoutConfigurationController.php`|
|Modified|`app/Http/Controllers/Api/V1/Customer/NotificationController.php`|
|Modified|`app/Http/Controllers/Api/V1/Orders/OrderController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/DataOperationController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/InventoryController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/ProductMediaController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/SellerAccountController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/SellerOfferController.php`|
|Modified|`app/Http/Controllers/Api/V1/Seller/SellerProductController.php`|
|Modified|`app/Http/Controllers/Api/V1/Shopping/CartController.php`|
|Modified|`app/Http/Controllers/Storefront/DiscoveryController.php`|
|Modified|`app/Http/Middleware/AssignRequestId.php`|
|Modified|`app/Http/Middleware/CheckPermission.php`|
|Modified|`app/Jobs/ExportSellerInventory.php`|
|Modified|`app/Jobs/ImportSellerInventory.php`|
|Modified|`app/Models/InventoryItem.php`|
|Modified|`app/Models/SellerAccount.php`|
|Modified|`app/Models/Shipment.php`|
|Modified|`app/Models/User.php`|
|Modified|`app/Notifications/LowStockNotification.php`|
|Modified|`app/Services/Checkout/CheckoutPlacement.php`|
|Modified|`app/Services/Checkout/CheckoutPricing.php`|
|Modified|`app/Services/Inventory/StockReservationService.php`|
|Modified|`app/Services/Payments/RazorpayGateway.php`|
|Modified|`app/Services/Payments/RazorpayPayments.php`|
|Modified|`app/Services/Payments/RazorpayWebhooks.php`|
|Modified|`bootstrap/app.php`|
|Modified|`composer.json`|
|Modified|`composer.lock`|
|Modified|`config/marketplace.php`|
|Modified|`config/razorpay.php`|
|Modified|`config/sanctum.php`|
|Modified|`config/session.php`|
|Modified|`public/robots.txt`|
|Modified|`resources/css/app.css`|
|Modified|`resources/js/app.js`|
|Modified|`resources/js/checkout.js`|
|Modified|`resources/views/layouts/storefront.blade.php`|
|Modified|`resources/views/storefront/account/orders.blade.php`|
|Modified|`resources/views/storefront/catalog/index.blade.php`|
|Modified|`resources/views/storefront/catalog/show.blade.php`|
|Modified|`resources/views/storefront/components/product-card.blade.php`|
|Modified|`resources/views/storefront/shopping/cart.blade.php`|
|Modified|`routes/api.php`|
|Modified|`routes/console.php`|
|Modified|`routes/web.php`|
|Modified|`tests/Feature/Api/V1/ApiFoundationTest.php`|
|Modified|`tests/Feature/Api/V1/MarketplaceOperationsTest.php`|
|Modified|`tests/Feature/Api/V1/ProductOfferInventoryTest.php`|
|Modified|`tests/Feature/Api/V1/SellerAccountTest.php`|
|Modified|`tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php`|
|New|`.github/marketplace-release`|
|New|`.github/workflows/deploy.yml`|
|New|`PHASE_10_PRODUCTION_READINESS_REPORT.md`|
|New|`PHASE_11_SELLER_DASHBOARD_REPORT.md`|
|New|`PHASE_12_SELLER_OPERATIONS_REPORT.md`|
|New|`PHASE_9_ORDER_MANAGEMENT_REPORT.md`|
|New|`PHASE_9_TO_12_ACCEPTANCE_CHECKLIST.md`|
|New|`PHASE_9_TO_12_FINAL_REPORT.md`|
|New|`app/Console/Commands/MarketplaceApplicationBackup.php`|
|New|`app/Http/Controllers/Api/V1/Admin/AuditController.php`|
|New|`app/Http/Controllers/Api/V1/Orders/InvoiceController.php`|
|New|`app/Http/Controllers/Api/V1/Orders/ReturnController.php`|
|New|`app/Http/Controllers/Api/V1/Seller/BulkController.php`|
|New|`app/Http/Controllers/Api/V1/Seller/FinanceController.php`|
|New|`app/Http/Controllers/Api/V1/Seller/PortalController.php`|
|New|`app/Http/Controllers/Api/V1/Seller/ReportController.php`|
|New|`app/Http/Controllers/Api/V1/Shopping/ReviewController.php`|
|New|`app/Http/Controllers/GuestTrackingController.php`|
|New|`app/Http/Middleware/AuditMarketplaceActions.php`|
|New|`app/Http/Requests/Orders/GuestTrackingRequest.php`|
|New|`app/Http/Requests/Orders/OrderHistoryRequest.php`|
|New|`app/Jobs/DeliverOrderNotice.php`|
|New|`app/Services/Checkout/HistoricalPricing.php`|
|New|`app/Services/Checkout/OrderAdjustments.php`|
|New|`app/Services/OrderNotices.php`|
|New|`app/Services/Payments/PayoutInstructions.php`|
|New|`app/Services/SellerFinance.php`|
|New|`app/Support/CsvCell.php`|
|New|`database/migrations/2026_12_14_193544_create_order_adjustments_table.php`|
|New|`database/migrations/2026_12_14_194842_create_cod_collections_table.php`|
|New|`database/migrations/2026_12_14_195158_create_invoice_versions_table.php`|
|New|`database/migrations/2026_12_14_202732_create_notification_preferences_table.php`|
|New|`database/migrations/2026_12_14_203742_create_product_reviews_table.php`|
|New|`database/migrations/2026_12_14_204134_create_shopping_lists_table.php`|
|New|`database/migrations/2026_12_14_204715_create_marketplace_audits_table.php`|
|New|`database/migrations/2026_12_14_204935_create_seller_profiles_table.php`|
|New|`database/migrations/2026_12_14_205631_add_permissions_to_seller_users_table.php`|
|New|`database/migrations/2026_12_14_210534_create_seller_finance_tables.php`|
|New|`database/migrations/2026_12_15_172644_support_split_shipments_and_protect_marketplace_history.php`|
|New|`database/migrations/2026_12_15_173849_create_refund_submissions_table.php`|
|New|`database/migrations/2026_12_15_174952_index_marketplace_activity_for_portal.php`|
|New|`resources/js/seller-portal.js`|
|New|`resources/views/errors/403.blade.php`|
|New|`resources/views/errors/404.blade.php`|
|New|`resources/views/errors/429.blade.php`|
|New|`resources/views/errors/500.blade.php`|
|New|`resources/views/errors/503.blade.php`|
|New|`resources/views/errors/status.blade.php`|
|New|`resources/views/storefront/account/audit.blade.php`|
|New|`resources/views/storefront/account/cancellations.blade.php`|
|New|`resources/views/storefront/account/invoice.blade.php`|
|New|`resources/views/storefront/account/moderation.blade.php`|
|New|`resources/views/storefront/account/notifications.blade.php`|
|New|`resources/views/storefront/account/seller.blade.php`|
|New|`resources/views/storefront/account/tracking.blade.php`|
|New|`resources/views/storefront/shopping/lists.blade.php`|
|New|`tests/Feature/Api/V1/OrderNoticesTest.php`|
|New|`tests/Feature/Api/V1/SellerPortalTest.php`|
|New|`tests/Feature/MarketplaceApplicationBackupTest.php`|
|New|`tests/seller_documents.py`|
|New|`tests/seller_portal.py`|

## Earlier records retained for reference

The current assessment above supersedes the following historical notes and continuation prompts.

<details>
<summary>Previous checkpoints</summary>

The filename follows the requested handover convention. This is an interim record on development. Phase 13 is blocked.

| Phase | Status |
| --- | --- |
| [9](PHASE_9_ORDER_MANAGEMENT_REPORT.md) | Order history and guest tracking increment tested. Remaining workflows open. |
| [10](PHASE_10_PRODUCTION_READINESS_REPORT.md) | Preliminary checks only |
| [11](PHASE_11_SELLER_DASHBOARD_REPORT.md) | Pending |
| [12](PHASE_12_SELLER_OPERATIONS_REPORT.md) | Pending |

## Evidence

- PHP 8.5.12 and PHPUnit 12.5.44 ran the full suite against SQLite in memory. Baseline 105 tests and 640 assertions. After filters 105 and 650. After guest tracking 105 and 665. Added assertions to existing multi-seller and guest checkout cases. No assertions removed.
- The test process loaded a temporary in-memory version of Laravel's RefreshDatabase trait with its migration call replaced by plain forward migrate. The installed framework stayed unchanged. Standard RefreshDatabase invokes a forbidden fresh migration, so preserve this precaution on reruns.
- Tests checked product search, status, wildcard escaping, malformed input, cross-customer denial, wrong email, mocked OTP, invalid code, replay, tampering and expiry. No new seller isolation, inventory or financial reconciliation evidence.
- Headless Playwright Chrome with the Vite JS bundle, extracted form and intercepted synthetic API responses passed search, status and next-page checks at 390, 768 and 1440 pixels. No live browser or manual verification. The smoke check ran inline.
- Dirty and repository Pint passed. Git diff check reported only a line-ending warning. JavaScript syntax checks emitted no errors. Vite passed with an optional fontaine warning. Composer validation passed, platform check reported no failed requirements, Composer audit reported no advisories and npm audit reported zero vulnerabilities.
- No migrations, live database writes, MySQL preservation comparison, restore drill, role changes, dependency changes, external payments, refunds or payouts. Previous [Razorpay](PHASE_8_5_RAZORPAY_REPORT.md) and [checkout](PHASE_8_6_CHECKOUT_REPORT.md) evidence remains separate. No new Test Mode or production evidence.

## File inventory

New application files

- app/Http/Controllers/GuestTrackingController.php
- app/Http/Requests/Orders/GuestTrackingRequest.php
- app/Http/Requests/Orders/OrderHistoryRequest.php
- resources/views/storefront/account/tracking.blade.php

Modified application and test files

- app/Http/Controllers/Api/V1/Orders/OrderController.php
- resources/js/app.js
- resources/views/storefront/account/orders.blade.php
- routes/web.php
- tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php

Documentation includes the four linked reports, this checkpoint and DEVELOPMENT_PROGRESS.md.

## Manual checks still needed

1. In an isolated environment use two customer accounts with synthetic orders. Search by number and product, filter, paginate and compare detail values with saved snapshots. Verify the second account cannot access the first order.
2. Use a synthetic guest order and a private test inbox. Open /track, verify the code and check shipment data. Try the link in another browser session and after 15 minutes. Both should fail.
3. Complete the phase checklists in order before staging. Do not deploy this checkpoint as a completed release.

Suggested commits are `feat(orders): filter customer history and display purchase snapshots` and `feat(tracking): verify guest orders with session-bound signed links`. No commit or push performed.


## 2026-12-15 local checkpoint

See [the 45-row register](PHASE_9_TO_12_ACCEPTANCE_CHECKLIST.md). All phases remain open. The first unfinished criterion is 9.1. Resolve line-level quantities, immutable COD collection adjustments, prepaid refund linkage and mixed group reconciliation before live use. No migration or external transfer was performed.

Files changed in this increment include app/Http/Controllers/Api/V1/Orders/OrderController.php, app/Http/Controllers/Api/V1/Shopping/CartController.php, config/marketplace.php, routes/api.php, routes/web.php, resources/js/app.js and tests/Feature/Api/V1/ShoppingCheckoutOrdersTest.php. Added resources/views/storefront/account/cancellations.blade.php and the acceptance register. Updated all four phase reports, this report and DEVELOPMENT_PROGRESS.md.

PHPUnit on SQLite in memory passed 105 tests with 699 assertions. The focused COD scenario passed 80 assertions. The captured payment scenario uses mocked HTTP. Repository Pint, JavaScript syntax, production build, Composer validation, platform checks, Composer and npm audits and git diff --check passed. Playwright was absent from project dependencies. No browser, responsive layout, isolated MySQL, historical preservation or provider delivery result is claimed. See Phase 9 for routes and manual checks. No production release is recommended.

Suggested commit message is feat(orders): support current-offer reorder and pending COD cancellation review


## 2026-12-15 desktop verification

Branch development. See the acceptance register and Phase 9/10 desktop sections for route, role and verification detail. PHPUnit passed 108 tests / 808 assertions, SQLite memory. Repository Pint, JavaScript syntax, Vite, Composer validation, platform check, dependency audits and diff whitespace checks ran. No deployment or live financial calls.

Files include OrderController, ReturnController, InvoiceController, NotificationController, CheckoutPlacement, HistoricalPricing, OrderAdjustments, OrderNotices, DeliverOrderNotice, RazorpayPayments, RazorpayWebhooks, bootstrap/app.php, config/marketplace.php, composer.json and lock, routes/api.php and web.php, resources/js/app.js, account orders, cancellations, notifications and invoice Blade templates, ShoppingCheckoutOrdersTest and OrderNoticesTest. Forward migrations create order_adjustments with adjustment_events, cod_collections, invoice_versions with invoice_sequences, notification_preferences with notice_deliveries.

Suggested commit message is feat(orders): reconcile quantities, returns, GST documents and queued notices. No commit or push.


## 2026-12-15 desktop pause

**Paused by owner. This section supersedes earlier checkpoints.** 7 locally verified, 9 implemented with verification outstanding, 29 partial. No release sign-off.

The interrupted terminal command finished with exit 0. PHPUnit on SQLite memory passed **112 tests, 954 assertions, zero failures**. Seller JS syntax and Vite build passed. Dirty Pint applied fixes. Git diff whitespace check passed with line-ending warnings. No regression run was started for this pause.

Resume at **12.1** in `resources/js/seller-portal.js`, function `catalogue()`. The last edit connected catalogue, offers, bulk and reports. The build and suite finished, but the browser run for these screens never started. First use an isolated seller session at /seller#catalogue, create and edit a draft with variants, verify persistence and the shared catalogue lookup response against CatalogController. Then test media, offer controls, bulk preview and reports. Revisit earlier open criteria starting at 9.2.

**State**

- C:/laragon/www/ecommerce-marketplace/api, development at fcbe75e. Tracked edits and untracked files remain in place, including the workflow, controllers, migrations, JS, views, tests and reports. No staged changes seen. No commit, push, reset, deletion or deployment. Reinspect with git status -sb -uall. No known truncated source file or unfinished migration command.
- Isolated MySQL 8.4.13 port 3309 database marketplace_qa_1797277162970 contains synthetic fixtures and all ten new forward migrations through 2026_12_14_210534_create_seller_finance_tables. Earlier seeded digest matched across the first migration and the FK test returned 1452. Subsequent local flows intentionally changed synthetic rows. The existing marketplace database was inspected read-only and still needs the new schema before running this code. Do not run against it for QA.
- Restore database marketplace_qa_1797277162970_restore and storage/app/private/backups/marketplace-20261214-204709-153422.sql retained. Restore drill predates later migrations. See Phase 10 for browser and restore details. No active Codex command or QA PHP server observed. Existing mysqld PIDs 4384, 5632, 14736 and Node PIDs 18624, 20400, 22300 were left untouched. Ownership of those processes was not confirmed. Check public/hot before browser work. QA used a temporary loopback router on 8924 and Python 3.13 Playwright 1.63 with local Chromium. The temporary router was removed by its runner after use. Browser scripts were inline, not committed.
- Desktop defaults caused PHP 8.3 platform failure, Node 20.11 Vite styleText failure and missing Playwright on Python 3.10. Use Laragon PHP 8.5.12, Node 22.12, Laragon Composer 2.11.2 and Python 3.13. Windows sandbox setup failed, approved commands ran outside it. Initial Boost JSON and direct MySQL connection attempts failed. Laravel configuration worked. Older Composer produced deprecations and a nonzero combined command. Approved Dompdf 3.1.6 installed, autoload and three PDF downloads subsequently passed. Optional fontaine warning remains.
- Resolved test or tooling failures included numeric JSON comparison, missing placement flag in a fixture, transient collection_due being saved, shared throttle 429, missing DB import, early PDF autoload, a leading bootstrap newline and Playwright navigation timing. No known outstanding failing PHPUnit test. Browser and business gaps remain in the register. External provider credentials, statutory invoice review, commercial policies, staging, queue operations and deployment host configuration require separate verification.

**Continuation prompt**

Resume on development from the 2026-12-15 desktop pause in PHASE_9_TO_12_FINAL_REPORT.md and the 45-row checklist. Preserve all uncommitted files and data. Start with 12.1 seller catalogue Chromium verification, then close all remaining Phase 9–12 gaps. Use isolated QA only. No live money, destructive commands, commit, push, deploy or Phase 13.

## 2026-12-15 resumed development

Desktop pause superseded. Resumed 12.1 on development. Playwright seller catalogue run passed. QA Vite hot file bypassed only by the temporary router. Initial stale Vite asset URLs and missing upload click fixed in QA. PHPUnit invoked directly because artisan test forwarded --no-interaction. The split parcel test exposed a unique constraint, resolved in a forward migration. See the acceptance register for remaining work.

## 2026-12-15 integration checks

Interim full run passed 116 tests and 1,041 assertions. Later seller authorization tests passed 7 tests with 104 assertions. Composer validation and platform checks passed. Composer and npm reported no advisories. Scoped credential patterns had no matches. Git checked whitespace with line ending warnings.

## 2026-12-15 populated QA and workflow checks

The latest change set includes individual parcel dispatch, historical mapping review, administrator catalogue moderation, notification preference tests, portal query checks, indexing and the release helper. The previous pause prompt is obsolete.

</details>
