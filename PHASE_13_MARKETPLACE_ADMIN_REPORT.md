# Phase 13 implementation checkpoint

## 20 December recovery

The 44-group register records 16 locally verified groups and 28 incomplete. The earlier full SQLite run passed 155 tests with 1,839 assertions. The later finance and workbook check passed 160 assertions. These counts overlap. No production approval. See the consolidated report for remaining work and the latest MySQL evidence.


## Authentication and authorization

The Blade portal uses the web guard, existing six staff roles, verified email, CSRF protection, rate limiting and session regeneration. Login stores Laravel's web password fingerprint immediately. Reset through the existing API before the first protected request invalidates the session. Password changes revoke bearer tokens. Suspended users cannot log in or use protected API endpoints. The admin permission check ignores seller and customer roles.

Super administrators can inspect the seeded role matrix, create staff and change the role or status of a dedicated single-role staff account. The operator must confirm their password. The transaction locks the staff role records, rechecks the actor and denies all self-modification. This leaves an active verified super administrator. Role changes record old and new role IDs, invalidate previous sessions and revoke tokens. New staff must recover their password and verify their email. Creation sends no messages. Direct permission overrides are outside the existing role model. Mixed-role edits are intentionally excluded.

## Portal

The overview shows operational counts, recent orders, seller registrations and staff events by permission. The date range selects order creation dates. GMV uses stored merchandise subtotals before discounts. Order totals include shipping and applicable tax. Neither implies receipt. Commission and earnings use signed ledger entries belonging to selected orders. Missing commission values suppress the corresponding totals. Refunded adjustments are separate from COD adjustments.

Customer-only records support search, verification status, address locality, order links, private notes and confirmed suspension or activation. Seller review includes business identity, membership, offer counts, proof links and status transitions. Products include variants, media links, offers, rejection, approval and deactivation. Categories, brands and attributes support create and update using existing validators. Category updates lock the ancestor chain and reject cycles.

Orders support order number, customer, seller, payment status, date and order status filters. Expanded records show group lines, historical charge totals, shipments, adjustments and status history. Staff notes are restricted to operations, support and super administrators. Their text is excluded from audit events. Activity is read-only with actor, action, prefix and date filters.

## Local acceptance

The dashboard links finance staff to SellerFinance balance checks, suppressing values when reconciliation exceptions exist. The seller-specific rule list reads existing commission records. Operations staff can download a seller invoice using the existing document service. Order address displays use allowlisted fields from historical snapshots. Seller and product views show web moderation events. Attribute mappings update individual associations without detaching other mappings.

The first two forward migrations add indexed users.suspended_at, users.admin_session_version and an admin_notes table with author, customer and order foreign keys. Both ran only on disposable SQLite. Leave these additions in place during code rollback. Older versions do not enforce suspension, so restrict access before reverting. No development migration has been run.

The third forward migration adds catalogue media, metadata, named attribute groups, allowed choices and homepage placement fields. Group names are stored per attribute. Seller-authoring validation uses these choices. The existing shared catalogue is retained. Category and brand images are validated and served from public storage. Bulk decisions lock products in ID order and roll back on stale state. Homepage placement orders eligible products within the existing selection. Expiry removes priority, not organic visibility.

Seller performance counts each order once and each order with a return request once. Profile history excludes payment account details. Finance staff can append seller commission terms using password confirmation and a revision check. The dashboard shows pending eligibility separately from available and reserved funds. The last delivered parcel controls the existing hold period. Partial delivery evidence and missing terms fail closed. Order details display stored line taxes, discounts and adjustment events. No historical values were replaced.

Local checkpoint passed 147 tests with 1,539 assertions. Chromium tested the admin session, responsive navigation, customer changes and moderation on isolated SQLite at 390, 768 and 1440 pixels. The admin filter listed 66 routes. These checks cover representative workflows. MySQL concurrency, complete release QA and external sign-off remain outstanding.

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

## 22 December 2026 - finance integration

Phase 13 remains 10/10 locally verified. The Phase 14 report records linked payout decisions, review history and account statement evidence. Original acceptance now stands at 21/44.

## 22 December 2026 - financial reporting

Phase 13 remains 10/10 locally verified. The Phase 14 report records historical invoice reconciliation, filtered Excel and CSV totals, and HTTP contention results. Original acceptance is 23/44.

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
