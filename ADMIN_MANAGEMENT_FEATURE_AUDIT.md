## 30 December 2026 | Admin coverage and checkout recovery

Local regression evidence is in PHASE_15_FINAL_QA_REPORT.md and the route matrix in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md. All 44 original and 366 supplementary requirements are retained. Verified counts remain **43/44** and **359/366**. Admin layout checks, checkout recovery and SVG centering did not close additional requirements. Owner acceptance, Razorpay webhook integration, eight Composer advisory reviews and production dependencies stay open separately.

## 30 December 2026 | Catalogue administration and product gallery

Keep all 44 original and 366 supplementary requirements. Verified totals remain **43/44 original** and **359/366 supplementary**. Local coverage of navigation, catalogue review, management forms and storefront media is recorded in PHASE_15_FINAL_QA_REPORT.md. No additional acceptance item was closed. Owner acceptance, the eight Composer advisory reviews and external production requirements remain separate.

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

# Admin management feature audit

26 December 2026 · Post-Carbon verification at development c47eebd. The synthetic voucher replay test now checks that a second administrator cannot replace the delivery or change preview history. No new acceptance credit. 11.23 remains partial and 6.34 externally blocked. See PHASE_15_FINAL_QA_REPORT.md for separate test results and PHASE_13_TO_15_FINAL_REPORT.md for approvals.

26 December 2026 Notification corrections and Carbon security update checkpoint. 358 verified, 7 partial, zero pending, zero absent and one external (6.34). All 366 scores agree. See PHASE_15_FINAL_QA_REPORT.md for evidence.

1 Implemented and verified. 2 Implemented but verification pending. 3 Partially implemented. 4 Not implemented. 5 Blocked by external requirements. Scores reflect the admin scope. A partial module score does not establish individual test coverage. A dash means no separate layer required. Browser 4 means no dedicated journey identified.

|ID|Module|Feature|Existing implementation|Overall|Backend|Frontend|Database|Authorization|Automated|Browser|Missing|Next task|
|---|---|---|---|---|---|---|---|---|---|---|---|---|
|3.1|Navigation|Header|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.2|Navigation|Breadcrumbs|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.3|Navigation|Responsive links|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.4|Navigation|Confirmation dialog|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.5|Navigation|Loading and success feedback|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.6|Navigation|Permission navigation|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.7|Navigation|Empty and error states|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.8|Navigation|Tables forms pagination|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.9|Navigation|Sorting search filters|Admin shell|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|3.10|Navigation|Notifications|AdminSettingsController, scheduler, backup commands and admin navigation|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|3.11|Navigation|Sidebar collapse|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.12|Navigation|Expandable groups|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.13|Navigation|Active link|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|3.14|Navigation|Profile dropdown|Admin shell and admin.js|1|-|1|-|-|1|1|Repeat in regression|Retain Chromium coverage|
|4.1|Dashboard|Seven-day order comparison|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.2|Dashboard|Revenue comparison|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.3|Dashboard|Date ranges|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.4|Dashboard|Gross and net sales|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.5|Dashboard|Marketplace commission|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.6|Dashboard|Seller earnings|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.7|Dashboard|Refund treatment|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.8|Dashboard|Sales chart|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.9|Dashboard|Order chart|AdminPortalController populated period comparisons and Chromium chart values|1|1|1|1|1|1|1|Retain historic commission fixture|Regression|
|4.10|Dashboard|Recent orders table|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.11|Dashboard|Seller performance|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.12|Dashboard|Operational alerts|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.13|Dashboard|Activity feed|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|4.14|Dashboard|Total orders|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.15|Dashboard|Customers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.16|Dashboard|Sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.17|Dashboard|Active sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.18|Dashboard|Pending sellers|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.19|Dashboard|Pending products|AdminPortalController metrics, dashboard_separates and Chromium 390/768/1440|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.20|Dashboard|Pending returns|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.21|Dashboard|Pending payouts|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.22|Dashboard|Low stock|Dashboard cards, lifecycle and stock tests, responsive browser counts|1|1|1|1|1|1|1|Retain coverage|Regression|
|4.23|Dashboard|Visitor tracking and exclusions|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.24|Dashboard|Online window|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.25|Dashboard|Conversion attribution|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.26|Dashboard|Previous week visits|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|4.27|Dashboard|Timezone and coverage disclosure|RecordStorefrontVisit, visit_browser.py and visit_conversion PHPUnit|1|1|1|1|1|1|1|Isolated synthetic evidence|Retain HTTPS and checkout tests|
|5.1|Catalogue|Category lifecycle|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.2|Catalogue|Products|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.3|Catalogue|Brands|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.4|Catalogue|Options and variants|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.5|Catalogue|Attributes|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.6|Catalogue|Groups|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.7|Catalogue|Reviews and ratings|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.8|Catalogue|Product media|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.9|Catalogue|Featured products|AdminReviewController, admin-placement and HomeController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|5.10|Catalogue|Stock visibility|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.11|Catalogue|Bulk import|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.12|Catalogue|Bulk export|AdminReviewController, MarketplaceExport, filtered CSV and XLSX Chromium downloads|1|1|1|1|1|1|1|Retain permission and filtering tests|Regression|
|5.13|Catalogue|Search|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.14|Catalogue|Filters|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.15|Catalogue|Sorting|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.16|Catalogue|Pagination|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.17|Catalogue|Validation|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.18|Catalogue|Duplicate prevention|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.19|Catalogue|Metadata|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.20|Catalogue|Slugs|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.21|Catalogue|Product links|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.22|Catalogue|Variant links|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.23|Catalogue|Offer links|AdminTaxonomyController and AdminReviewController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.24|Catalogue|History|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|5.25|Catalogue|Product approval|ProductModerationController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.1|Orders|Listing|Admin order list and detail panels|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.2|Orders|Detail|Order totals, items and parcel details|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.3|Orders|Search and filters|Same-group seller, split and tracking filters|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.4|Orders|Seller splits|Multi-seller order visibility|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.5|Orders|Payments|Payment status and attempt summaries|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.6|Orders|Addresses|Restricted delivery address snapshots|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.7|Orders|History|Seller order history and parcel correction events|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.8|Orders|Shipment controls|Packing, split dispatch and delivery controls|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.9|Orders|Tracking|ParcelTracking, customer details and session-bound guest view|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|6.10|Orders|Cancellation|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.11|Orders|Returns|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.12|Orders|Refunds|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.13|Orders|Evidence|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.14|Orders|Approvals|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.15|Orders|Private notes|AdminReviewController and ReturnController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.16|Orders|Invoices|InvoiceController, RequireAdminSession, ShoppingCheckoutOrdersTest and visit_browser.py|1|1|1|1|1|1|1|External statutory review separate|Retain PDF ownership and audit regression|
|6.17|Orders|Credit notes|InvoiceController, RequireAdminSession, ShoppingCheckoutOrdersTest and visit_browser.py|1|1|1|1|1|1|1|External statutory review separate|Retain PDF ownership and audit regression|
|6.18|Orders|Customer-visible order notes|AdminReviewController, owner order API and admin_browser.py|1|1|1|1|1|1|1|None in local scope|Retain ownership and private-note tests Implement Customer-visible order notes|
|6.19|Orders|Order export|AdminReviewController, registered multi-seller COD test and HTTPS Chromium filtered exports|1|1|1|1|1|1|1|Preserve address exclusion|Regression|
|6.20|Vouchers|Code generation|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.21|Vouchers|Value|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.22|Vouchers|Currency|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.23|Vouchers|Recipient|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.24|Vouchers|Issue date|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.25|Vouchers|Expiry|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.26|Vouchers|Activation|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.27|Vouchers|Redemption journal|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.28|Vouchers|Balance|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.29|Vouchers|Duplicate prevention|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.30|Vouchers|Locks|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.31|Vouchers|Idempotency|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.32|Vouchers|Audit|AdminVoucherController, draft isolation PHPUnit and HTTPS Chromium|1|1|1|1|1|1|1|Unissued test drafts only|Retain live redemption block|
|6.33|Vouchers|Management|AdminVoucherController and GiftVouchers|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|6.34|Vouchers|Real financial redemption|Isolated allocation, voucher ledger and restoration|5|5|5|5|5|3|4|Local policy approved. Live accounting, tax and financial evidence outstanding|Keep real redemption disabled|
|7.1|Sellers|Directory|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.2|Sellers|Onboarding|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.3|Sellers|Approval and rejection|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.4|Sellers|Activation and suspension|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.5|Sellers|Business profile|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.6|Sellers|Documents|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.7|Sellers|GST|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.8|Sellers|Bank masking|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.9|Sellers|Staff|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.10|Sellers|Products|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.11|Sellers|Orders|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.12|Sellers|Performance|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.13|Sellers|Stock|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.14|Sellers|Commission|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.15|Sellers|Balance|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.16|Sellers|Statements|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.17|Sellers|Payout requests|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.18|Sellers|Approval|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.19|Sellers|Payout history|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.20|Sellers|Suspension propagation|AdminReviewController and SellerFinance|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|7.21|Sellers|Seller grouping|AdminReviewController groups, locked revisions, audited assignment and filters|1|1|1|1|1|1|1|No financial effects|Retain regression coverage|
|8.1|Finance|Transactions|AdminFinanceController transaction filters, mock capture and HTTPS Chromium|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|8.2|Finance|Commission|AdminFinanceController and SettlementReview|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|8.3|Finance|Payables|SellerFinance, AdminFinanceController, AdminReviewController and MarketplaceExport|1|1|1|1|1|1|1|Retain payment and statement safeguards|Repeat LedgerReportTest and ledger browser checks|
|8.4|Finance|Ledger|SellerFinance, AdminFinanceController, AdminReviewController and MarketplaceExport|1|1|1|1|1|1|1|Retain payment and statement safeguards|Repeat LedgerReportTest and ledger browser checks|
|8.5|Finance|Settlements|SettlementReview, AdminFinanceController, admin settlements Blade|1|1|1|1|1|1|1|No transfer implied|Retain split_packing, isolated contention and settlement browser tests|
|8.6|Finance|Payouts|Payout reservations and approved statement checks|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.7|Finance|Refund matching|Two-way adjustment and processed refund checks|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.8|Finance|Payment matching|Capture reference, amount, currency and state checks|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.9|Finance|Discrepancies|Payment reviews with locked resolution and audit history|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.10|Finance|Adjustments|Signed ledger corrections, reasons and duplicate controls|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.11|Finance|Statements|SettlementReview, scoped CSV and XLSX export, Chromium and split packing|1|1|1|1|1|1|1|Approved statements only|Retain mismatch and ownership coverage|
|8.12|Finance|GST reports|InvoiceTaxReport, CreditNoteReview, AdminFinanceController, MarketplaceExport and finance Blade|1|1|1|1|1|1|1|Statutory and live refund verification separate|Retain InvoiceTaxReportTest and HTTPS finance regression|
|8.13|Finance|Exports|Scoped CSV and inline-text Excel exports with optional totals|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|8.14|Finance|Concurrent ledger claim exclusion|mysql_recovery.py|1|1|-|1|1|1|-|Repeat in regression|Retain test|
|9.1|Customers|Listing|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.2|Customers|Details|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.3|Customers|Search and filters|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.4|Customers|Addresses|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.5|Customers|Orders|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.6|Customers|Activity|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.7|Customers|Suspension and reactivation|AdminPortalController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|9.8|Groups|Name|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.9|Groups|Description|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.10|Groups|Status|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.11|Groups|Default|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.12|Groups|Assignment|AdminPortalController and customer memberships|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.13|Groups|Filters and reports|AdminPortalController and MarketplaceExport|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.14|Custom fields|Text|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.15|Custom fields|Textarea|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.16|Custom fields|Number|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.17|Custom fields|Select|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.18|Custom fields|Radio|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.19|Custom fields|Checkbox|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.20|Custom fields|Date|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.21|Custom fields|Required flags|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.22|Custom fields|Ordering|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.23|Custom fields|Status|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|9.24|Custom fields|Registration|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.25|Custom fields|Profile|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.26|Custom fields|Address|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.27|Custom fields|Validation|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.28|Custom fields|Rendering|CustomerFields and AdminCustomerFieldController|1|1|1|1|1|1|1|Retain coverage|Regression|
|9.29|Custom fields|Historical preservation|AdminCustomerFieldController and profile retirement/re-activation browser test|1|1|1|1|1|1|1|Retain historical answer checks|Regression|
|10.1|Marketing|Marketplace coupons|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.2|Marketing|Seller coupons|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.3|Marketing|Banners|AdminReviewController, inventory, media and scheduled content|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.4|Marketing|Restrictions|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.5|Marketing|Validity|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.6|Marketing|Limits|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.7|Marketing|Audit|CheckoutConfigurationController, CheckoutPricing and checkout forms|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.8|Marketing|Consent|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.9|Marketing|Overview|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.10|Marketing|Campaigns|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.11|Marketing|Subscribers|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.12|Marketing|Abandoned carts|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.13|Marketing|Marketing email|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.14|Marketing|Performance|Campaign reporting and membership rechecks, simulated outcomes separate from provider records|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.15|Marketing|Segmentation|Campaign reporting and membership rechecks, simulated outcomes separate from provider records|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.16|Marketing|Unsubscribe|NotificationController, OrderNotices, marketing suppression and Chromium|1|1|1|1|1|1|1|Verified for account-based marketing|Retain queued suppression and opt-out tests Implement Unsubscribe|
|10.17|Marketing|Suppression|NotificationController, OrderNotices, marketing suppression and Chromium|1|1|1|1|1|1|1|Verified for account-based marketing|Retain queued suppression and opt-out tests Implement Suppression|
|10.18|Marketing|Preview|AdminNoticeController, OrderNotices, CampaignPreview and DeliverOrderNotice|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|10.19|Marketing|Test send|Campaign preview using ArrayTransport and synthetic recipients|1|1|1|1|1|1|1|No external delivery by design|Keep isolated transport|
|10.20|Marketing|Queue|CampaignPreview and DeliverOrderNotice via database queue|3|3|3|1|1|1|1|Scheduled password-approved simulations recheck eligibility. External delivery remains disabled|Production campaign workflow requires separate authorization|
|10.21|Marketing|Duplicate prevention|Unique key, conditional claim, retry tests and MySQL contention e87e79213ea8|3|3|3|1|1|1|1|Local receipts, replay rejection and quarantine verified|Verify provider idempotency before external activation|
|10.22|Marketing|Outcomes|Campaign reporting and membership rechecks, simulated outcomes separate from provider records|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|10.23|Marketing|Permissions|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.1|Templates|Order confirmation|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.2|Templates|Order status|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.3|Templates|Shipment|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.4|Templates|Delivery|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.5|Templates|Cancellation|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.6|Templates|Return request|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.7|Templates|Return approval|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.8|Templates|Refund|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.9|Templates|Seller approval|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.10|Templates|Payout|OrderNotices and AdminNoticeController event overrides|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.11|Templates|Variables|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.12|Templates|Preview|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.13|Templates|Activation|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.14|Templates|Versions|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.15|Templates|Fallback|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.16|Templates|Plain text|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.17|Templates|Mock delivery|AdminNoticeController, CampaignPreview, OrderNotices and isolated queue checks|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|11.18|Templates|Registration|Account templates and verification|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.19|Templates|Verification|Override and default submission failure, signed links and accessible recovery response|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.20|Templates|Reset|Broker support and private failure responses for overrides and default notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.21|Templates|Payment confirmation|Transactional email revisions and payment and seller notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.22|Templates|Seller registration|Transactional email revisions and payment and seller notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.23|Templates|Gift voucher|GiftVouchers, finance controls and recipient claim API|3|3|3|1|1|1|1|Exact funding, recovery, liability and one-time claim simulated|Live funding, handoff and reconciliation pending|
|11.24|Templates|Abandoned cart|Pinned cart and template, rolling limits and worker eligibility|3|3|3|1|1|1|1|Only in-memory simulation verified|Verify authorized production integration and provider outcomes|
|11.25|Templates|Marketing|Simulated provider events, suppression and worker eligibility|3|3|3|1|1|1|1|Only simulated outcomes verified|Verify authorized production integration and provider outcomes|
|11.26|Templates|Name|Transactional email revisions and payment and seller notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.27|Templates|Subject|Transactional email revisions and payment and seller notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|11.28|Templates|Sanitized HTML|Transactional email revisions and payment and seller notices|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|12.1|Localisation|Location name|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.2|Localisation|Address|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.3|Localisation|Contact|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.4|Localisation|Hours|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.5|Localisation|Active|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.6|Localisation|Ownership|AdminSettingsController and StorefrontContentController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.7|Localisation|Stock labels|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.8|Localisation|Availability mapping|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.9|Localisation|Status ordering|MarketplaceLabels and inventory status filter|1|1|1|1|1|1|1|Retain stock calculation safeguards|Repeat inventory_monitor and visit_browser.py|
|12.10|Localisation|Order labels|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.11|Localisation|Descriptions|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.12|Localisation|Safe activation|MarketplaceLabels and AdminSettingsController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.13|Localisation|Awaiting products|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.14|Localisation|Complete|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.15|Localisation|Pending|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.16|Localisation|Credit issued|CreditNoteReview matched issued versions and MarketplaceLabels|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.17|Localisation|Refunded|MarketplaceLabels and return settings|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.18|Localisation|Replacement sent|Scoped order and seller APIs, MarketplaceLabels, Replacements, admin Orders and QA_JOURNEY=replacement|1|1|1|1|1|1|1|Local synthetic shipment verified. No real fulfilment|Retain three-role check and concurrent dispatch test|
|12.19|Localisation|Dead on arrival|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.20|Localisation|Faulty|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.21|Localisation|Order error|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.22|Localisation|Other|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.23|Localisation|Wrong item|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.24|Localisation|Details required|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.25|Localisation|Reason history|ReturnReasons and ReturnController|1|1|1|1|1|1|1|Retain workflow and stock safeguards|Repeat tests/visit_browser.py with QA_FIELDS_ONLY=1|
|12.26|Localisation|Centimeter|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.27|Localisation|Inch|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.28|Localisation|Millimeter|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.29|Localisation|Gram|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.30|Localisation|Kilogram|ProductMeasurements and AdminSettingsController|1|1|1|1|1|1|1|Retain coverage|Regression|
|12.31|Localisation|Ounce|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.32|Localisation|Pound|ProductMeasurements and saved unit settings in Chromium|1|1|1|1|1|1|1|Stored units unchanged|Regression|
|12.33|Localisation|Countries|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Countries|
|12.34|Localisation|Zones|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Zones|
|12.35|Localisation|Languages|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Implement Languages|
|12.36|Localisation|Tax rates|CheckoutConfigurationController, CheckoutPricing and saved pricing snapshots|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.37|Localisation|Classes|Finance class filter, copied rule and independent offer assignment|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.38|Localisation|Regions|CheckoutConfigurationController, CheckoutPricing and saved pricing snapshots|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.39|Localisation|Effective dates|CheckoutConfigurationController, CheckoutPricing and saved pricing snapshots|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.40|Localisation|Assignments|CheckoutConfigurationController, CheckoutPricing and saved pricing snapshots|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.41|Localisation|Historical reference|CheckoutConfigurationController, CheckoutPricing and saved pricing snapshots|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|12.42|Localisation|States|Versioned settings and location directory|1|1|1|1|1|1|1|Directory labels only|Retain seller suspension tests Verify States and close gaps|
|12.43|Localisation|Currencies|Finance currency directory and reporting timezone|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|12.44|Localisation|Timezone|Finance currency directory and reporting timezone|1|1|1|1|1|1|1|Retain regression coverage|Review provider outcomes separately|
|13.1|Reports|Sales|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.2|Reports|Orders|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.3|Reports|Products|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.4|Reports|Product performance|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.5|Reports|Customers|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.6|Reports|Seller performance|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.7|Reports|Seller sales|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.8|Reports|Inventory|Inventory monitor and low stock filters|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.9|Reports|Movements|Stock history and scoped movement exports|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.10|Reports|Returns|Finance adjustment kind and seller filters|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.11|Reports|Refunds|Refunded adjustments and masked exports|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.12|Reports|Coupons|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.13|Reports|Tax|InvoiceTaxReport, CreditNoteReview, AdminFinanceController, MarketplaceExport and finance Blade|1|1|1|1|1|1|1|Statutory and live refund verification separate|Retain InvoiceTaxReportTest and HTTPS finance regression|
|13.14|Reports|Commission|Earned fees and signed reversals across pages|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.15|Reports|Settlement|Status totals and seller settlement batches|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.16|Reports|Payout|Masked reservations and filtered payout totals|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.17|Reports|Reconciliation|Capture and refund findings and seller ledger claims|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.18|Reports|Dates|Inclusive UTC date ranges and comparison windows|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.19|Reports|Seller filters|Seller-scoped overview, finance reports and downloads|1|1|1|1|1|1|1|Verified locally with synthetic data|Retain finance regression and Chromium checks|
|13.20|Reports|Category filters|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.21|Reports|Status|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.22|Reports|Pagination|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.23|Reports|Totals|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.24|Reports|Charts|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.25|Reports|CSV|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.26|Reports|Excel|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.27|Reports|Permission scope|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.28|Reports|Formula protection|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.29|Reports|Customer groups|AdminReportController and MarketplaceExport|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.30|Reports|Vouchers|Voucher draft totals and exports only|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.31|Reports|Marketing|Aggregate email outcomes and consent-aware inactive carts|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|13.32|Reports|Visits and conversion|Dashboard cohorts and conversion export|1|1|1|1|1|1|1|Verified locally with synthetic fixtures|Retain focused regression and Chromium checks|
|14.1|System|General settings|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.2|System|Store details|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.3|System|Branding|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.4|System|Email|AdminNoticeController, OrderNotices, CampaignPreview and DeliverOrderNotice|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.5|System|Notifications|AdminNoticeController, OrderNotices, CampaignPreview and DeliverOrderNotice|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.6|System|Payments|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.7|System|Shipping|CheckoutConfigurationController and CheckoutPricing|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain shipping and tracking regression|
|14.8|System|Checkout|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.9|System|Users|AdminSettingsController and AdminStaffController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|14.10|System|Roles|AdminSettingsController and AdminStaffController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|14.11|System|Activity|AdminSettingsController and AdminStaffController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|14.12|System|Audit|AdminSettingsController and AdminStaffController|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|14.13|System|Health|AdminSettingsController, scheduler, backup commands and admin navigation|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.14|System|Queue|AdminSettingsController, scheduler, backup commands and admin navigation|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.15|System|Scheduler|AdminSettingsController, scheduler, backup commands and admin navigation|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.16|System|Backup|AdminSettingsController, scheduler, backup commands and admin navigation|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|14.17|System|Maintenance|AdminSettingsController, StorefrontContent and CheckoutController|1|1|1|1|1|1|1|Locally verified with synthetic data|Retain regression coverage|
|15.1|Standards|Authorization|AdminPortalTest staff matrix|1|1|1|-|1|1|1|Repeat in regression|Retain test|
|15.2|Standards|CSRF|Admin review session|1|1|1|-|-|1|1|Repeat in regression|Retain test|
|15.3|Standards|IDOR|Seller order and product scope|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|15.4|Standards|SQL safety|Catalogue sort validation and query bindings|1|1|-|1|-|1|-|Repeat in regression|Retain test|
|15.5|Standards|Escaping|Blade product page|1|-|1|-|-|1|-|Repeat in regression|Retain test|
|15.6|Standards|Mass assignment|SellerProductController validated fields|1|1|-|1|1|1|-|Repeat in regression|Retain test|
|15.7|Standards|Privacy|Product customer columns|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|15.8|Standards|Transactions|MySQL rollback and competing claims|1|1|-|1|-|1|-|Repeat in regression|Retain test|
|15.9|Standards|API compatibility|V1 checkout, catalogue pagination, privacy and seller journeys|1|1|1|-|1|1|1|Repeat in regression|Retain test|
|15.10|Standards|Migration preservation|Populated upgrade, replay and restore|1|1|-|1|-|1|-|Repeat in regression|Retain test|
|15.11|Standards|Indexes|MySQL range plans and restored indexes|1|1|-|1|-|1|-|Repeat in regression|Retain test|
|15.12|Standards|Query growth|HomeController and seller dashboard query tests|1|1|1|1|-|1|1|Repeat in regression|Retain test|
|15.13|Standards|Responsive UI|Chromium keyboard and viewport checks|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.1|Verification|Authentication|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.2|Verification|Role matrix|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.3|Verification|Denied routes|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.4|Verification|Validation|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.5|Verification|Status|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.6|Verification|History|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.7|Verification|Search|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.8|Verification|Pagination|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.9|Verification|Exports|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.10|Verification|Isolation|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.11|Verification|Groups|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.12|Verification|Fields|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.13|Verification|Localisation|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.14|Verification|Conversions|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.15|Verification|Voucher safety|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.16|Verification|Template security|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.17|Verification|Consent|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.18|Verification|Finance|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.19|Verification|Analytics|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.20|Verification|SQLite|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.21|Verification|MySQL|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.22|Verification|Regression|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.23|Verification|Browser widths|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.24|Verification|Pint|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.25|Verification|JS|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.26|Verification|Build|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|16.27|Verification|Composer checks|Composer strict validation and platform checks|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|16.28|Verification|Dependency audits|Composer installed and locked audits after CommonMark 2.11.5 and Carbon 3.17.0 updates, npm audit clean|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|16.29|Verification|Whitespace|PHPUnit and Chromium|1|-|1|-|-|1|1|Repeat in regression|Retain test|
|17.1|Integration|Phase 13 additions|Phase 13 and 14 integration, AdminPortalTest and multi-seller journeys|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|17.2|Integration|Phase 14 additions|Phase 13 and 14 integration, AdminPortalTest and multi-seller journeys|1|1|1|1|1|1|1|Repeat in regression|Retain test|
|17.3|Integration|Phase 15 integration|Original register|3|-|3|-|-|3|4|Preflight, worker telemetry and isolated 71 migration recovery checked. Original 15.12 host evidence incomplete|Reconcile Phase 15 after host and recovery approval|
|18.1|Documentation|Audit|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.2|Documentation|Supplementary acceptance|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.3|Documentation|Implementation report|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.4|Documentation|User guide|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.5|Documentation|Progress|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.6|Documentation|Master report|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|18.7|Documentation|Phase reports|26 December acceptance reconciliation, guide and phase reports|1|-|-|-|-|-|-|Repeat in regression|Retain test|
|19.1|Safeguards|Data preservation|QA isolation, approved lockfile change and Git review|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|19.2|Safeguards|External side effects|QA isolation, approved lockfile change and Git review|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|19.3|Safeguards|Dependencies|QA isolation, approved lockfile change and Git review|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|19.4|Safeguards|Release controls|QA isolation, approved lockfile change and Git review|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|20.1|Acceptance|Totals and evidence|Item-level reconciliation and local release assessment|1|-|-|-|-|1|-|Repeat in regression|Retain test|
|20.2|Acceptance|Release assessment|Item-level reconciliation and local release assessment|1|-|-|-|-|1|-|Repeat in regression|Retain test|
