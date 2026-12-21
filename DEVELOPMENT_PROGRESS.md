# Development progress

## 20 December recovery

The 44-group register records 16 locally verified groups and 28 incomplete. The earlier full SQLite run passed 155 tests with 1,839 assertions. The later finance and workbook check passed 160 assertions. These counts overlap. No production approval. See the consolidated report for remaining work and the latest MySQL evidence.


## Phase 13 in progress, 17 December 2026

Latest full SQLite regression passed 143 tests and 1,475 assertions. Chromium sessions, CSRF, moderation, customer controls and navigation passed at 390, 768 and 1440 pixels. Guzzle 8.8.1 and its required PSR-7 3.6.2 dependency are installed. Both Composer audits are clean. See [current checkpoint](PHASE_13_TO_15_FINAL_REPORT.md) and [acceptance register](PHASE_13_TO_15_ACCEPTANCE_CHECKLIST.md).

Preserve the working tree and historical records. Follow the latest checkpoint above.

## Historical Phase 9–12 checkpoint for 17 December 2026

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
