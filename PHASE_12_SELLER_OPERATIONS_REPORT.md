# Phase 12 seller operations

## Current result on 17 December 2026

The [external checks](PHASE_9_TO_12_FINAL_REPORT.md#external-verification-and-historical-exceptions) still require an authorized Razorpay test merchant (9.3), statutory GST review and historical seller evidence (9.4), and email, SMS and WhatsApp delivery receipts (9.9).

After the approved updates, the owner document workflow passed again in Chromium and all inventory, seller isolation and financial regressions passed. No external money movement was tested.

All fifteen seller operations criteria passed local verification. The full project suite passed 124 tests and 1,234 assertions. The seven approved security updates are installed. Both Composer audits passed and the lockfile changes preserved the business logic.

- **Catalogue and inventory** — Prior real Chromium coverage includes two variants, shared lookup, image upload, sort and removal, offer activation, CSV preview and application, export and administrator approval. Catalogue uploads support CSV and TSV with up to 2,000 rows per batch. `CsvCell` now applies the same spreadsheet formula protection in `ExportSellerInventory` and `ReportController`. The new regression covers formula-like SKU, product and variant text plus a revoked member’s download.
- **Orders and delivery** — `/seller#orders` uses the owner-only document links. The portal batches confirmation and adjustment data by page. The earlier two-parcel test verified partial dispatch, remaining allocation and delivery. A fresh Chromium run downloaded the populated seller invoice from the portal. Staff with order management rights still cannot download owner documents.
- **Finance** — QA gross and seller ledger amounts were both 85,314 paise for one synthetic COD order. No commission was invented where terms were missing. The QA check does not establish that these funds are payable. Isolated tests cover permitted reversals, payment discrepancies, payout reservation, duplicate protection, decision history and non-executing provider instructions. No external payment, refund or payout was made.
- **Isolation** — Tests include direct URL access, guessed record IDs, manipulated seller IDs, restricted reports, staff permissions, fulfilment privacy, documents, inactive memberships and cross-seller media. The restored database had zero negative availability, hold differences or mismatches against latest movements.

Recheck inventory on `/seller#inventory` and use `/seller#reports` to compare catalogue, sales, product, order, stock, movement, coupon, commission, return, refund, settlement and payout exports. Compare ledger exceptions under `/seller#finance`. Do not treat an approved payout reference as proof of transfer.

## Earlier records retained for reference

The current assessment above supersedes the following historical notes and continuation prompts.

<details>
<summary>Previous checkpoints</summary>

Existing API controllers cover portions of catalogue, offers, inventory, checkout rules, seller orders and shipments. Their presence does not establish complete operational coverage.

- [ ] Complete seller interfaces and ownership checks for shared catalogue submissions, variants, media, pricing, approval and bulk operations.
- [ ] Reconcile reservations, movements, adjustments and low-stock thresholds under concurrent updates.
- [ ] Complete fulfilment, tracking, returns, inspection, refund recommendations, shipping and promotions.
- [ ] Verify append-only ledger adjustments, commission snapshots, reconciliation and payout approvals with mocked providers. Block processing without explicit commercial configuration.
- [ ] Add permission-scoped reports and exports. Repeat Phase 10 checks across the completed application.


## 2026-12-15 local checkpoint

Order review now filters requests by active membership and approved account. Status responses omit parent order details. The COD test covers outsider list and write restrictions, a pending fulfilment block, seller decline, administrator approval and duplicate prevention. Other isolation checks remain open.


## 2026-12-15 desktop verification

Seller list excludes other seller totals, shows remaining quantity and pending group COD. Shipment allocations use remaining units. Seller inspection controls restocking. Ledger records collection references and refund reconciliation. No bank transfer or payout initiated. Cross-seller cancellation and return tests cover unrelated actors. The broader isolation matrix remains open.


## 2026-12-15 desktop pause

Resume at **12.1** in `resources/js/seller-portal.js`, function `catalogue()`. The last edit connected catalogue, offers, bulk and reports. The build and suite finished, but the browser run for these screens never started. First use an isolated seller session at /seller#catalogue, create and edit a draft with variants, verify persistence and the shared catalogue lookup response against CatalogController. Then test media, offer controls, bulk preview and reports. Revisit earlier open criteria starting at 9.2.

Portal, Bulk, Report and Finance controllers have working paths but incomplete coverage. See 12.1–12.15 for specifics. Synthetic commission snapshot, reversal, payout reservation and approval tests passed. No default rates, external payout or transfer. /seller/finance-review and the latest catalogue, offer, report and bulk UI remain unverified. The report ledger currently shares the sales, commissions and settlements query. Verify allocations and eligibility before relying on balances.

## 2026-12-15 resumed development

tests/seller_portal.py exercised real local Chromium against synthetic MySQL records. Verified draft creation, two variants, edit, shared lookup, upload, preview, sort, remove, submit, deactivate, activate, bulk preview and apply and inventory CSV. Width checks at 390, 768 and 1440. Follow-up split packing, order timeline and category targeting tested via PHPUnit. Migration 2026_12_15_172644 preserves shipment FK and allows multiple parcels.

## 2026-12-15 integration checks

New product CSV and TSV templates support one draft per slug and additional variants in the editor. Reports include catalogue, per-entry commission calculations and settlement detail. Fixed a 404 caused by the account wildcard hiding checkout rules. A synthetic category coupon was saved and reopened in Chromium. Read-only staff cannot view order destinations.

## 2026-12-15 populated QA and workflow checks

The seller can now dispatch a parcel early or dispatch all remaining parcels at once. Delivery completes the group. /account/moderation lists submissions, photos and variants. The administration API uses conditional status changes to reject stale reviews. Finance reconciliation holds questionable payments and exposes issues. GET /api/v1/admin/payouts/{payout}/instructions produces an approved reference only. No bank credentials or money moved.

</details>
