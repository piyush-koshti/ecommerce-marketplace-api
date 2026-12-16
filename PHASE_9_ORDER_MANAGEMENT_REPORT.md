# Phase 9 order management

## Current result on 17 December 2026

The post-update Chromium check covered owner invoice download and guest tracking. Signed-link isolation passed with intercepted OTP email. The three external checks below remain open.

Seven criteria passed locally. Three need external verification. The current project suite passed 124 tests and 1,234 assertions with zero failures. The earlier 122-test run is superseded.

- **9.5 and 9.10** — `InvoiceController::download` now requires verified email and active ownership of the approved seller for seller access to `POST /api/v1/orders/{order}/documents`. Staff, inactive owners, suspended sellers, unrelated accounts and unverified owners are refused even for an existing version. The buyer and authorized administrators retain access. A seller must specify its own group. Credit notes must match that group. A consolidated summary remains restricted to buyer and authorized administrators.
- **9.6** — Read-only inspection of `ecommerce_marketplace` found six NULL item tax snapshots across four confirmed orders. All six offer IDs, gross amounts and quantities matched pricing lines. Orders 1 and 2 lack the seller ID in their pricing lines and remain blocked for review. Four lines across orders 3 and 4 matched seller IDs too. All six lack a historical seller address. The review command exited 1 to signal these exceptions. No current tax settings were applied to old records.
- **9.7** — The global middleware now preserves the tracking page’s `no-referrer` header. Regression coverage includes OTP replay, expiry, tampering, ownership and partial dispatch.
- **9.10** — `ShoppingCheckoutOrdersTest` includes partial cancellation, COD collection, captured payment obligations, excess returns, rejection, evidence access, stock, refund matching, commission reversal, immutable documents and cross-account checks. The focused invoice, token, dispatch and dashboard run passed 4 tests with 221 assertions. Browser checks used a local order and the real PDF endpoint.

### External evidence still required

| ID | Local result | External dependency |
|---|---|---|
| 9.3 | Administrator-controlled Razorpay test submission, idempotency, processed lookup and manual COD reference checks passed with simulated provider responses. | Approved test merchant integration. Keep live money disabled. |
| 9.4 | Seller PDF, customer summary and credit note tests passed. A prior visual check confirmed the synthetic GST breakdown and missing address warning. | Statutory review and original evidence for incomplete records. |
| 9.9 | Consent, mandatory inbox, suppression, duplicate handling, stale delivery recovery and retry tests passed. | Confirm external email, SMS and WhatsApp receipt with configured providers. Log output is not delivery evidence. |

To repeat locally, sign in to a seeded QA account. Open `/seller#orders` as the owner and download the seller PDF. Compare it with the customer’s corresponding group under `/account/orders`. Verify that a staff account has no document buttons and receives 404 on direct requests. Run `php artisan marketplace:invoice-review --no-interaction` only after confirming database identity. It does not correct or backfill records.

## Earlier records retained for reference

The current assessment above supersedes the following historical notes and continuation prompts.

<details>
<summary>Previous checkpoints</summary>

## Implemented and checked

- [x] GET /api/v1/orders accepts q, status and page. OrderHistoryRequest validates shape and length. Search matches literal order numbers or historical item names within the authenticated user's orders. Results use 20 rows per page with ID as a tie breaker.
- [x] /account/orders retains filters when paging and ignores stale responses. /account/orders/{order} adds historical shipping and billing fields, payment method, variant and unit price to existing seller groups, shipments and history.
- [x] GET /track, POST /track/send and POST /track/verify use web sessions and CSRF. GET /track/{order} requires a relative signature valid for 15 minutes and the verified session. The view lists group and tracking information without addresses or email.
- [x] Guest challenges use a separate cache key per session, email and number, a hashed ten-minute code, a five-failure limit and a verification lock. Sending is throttled by IP and recipient. The log mailer is excluded. The array mailer captures mail only for tests. Use a shared atomic cache, secure sessions and a configured mail transport before deployment.

## Remaining work

- [ ] Complete initial architecture and policy review. Check real mail delivery, transport failure, timing differences, concurrent resend, session separation and lock contention. Delivery currently runs synchronously. Review access logs for signed query strings.
- [ ] Add product images and current-offer reorder through existing cart validation.
- [ ] Implement configurable cancellation and product/category returns, evidence storage, review, history and inventory reversal guarantees.
- [ ] Implement capped allocations and idempotent refund approvals, COD manual reconciliation and mocked Razorpay refunds. Never infer transferred funds from approval.
- [ ] Validate order, seller and item mappings against orders.pricing_snapshot when order_items.tax_snapshot is null. Flag insufficient history for review. Add immutable seller invoice versions, financial-year numbering, GST breakdowns, PDF access and credit notes. No historical values were recomputed.
- [ ] Extend existing notifications with preferences, retryable queued channels and duplicate protection.

See [verification checkpoint](PHASE_9_TO_12_FINAL_REPORT.md). Phase 9 remains open.


## 2026-12-15 local checkpoint

Customer order detail now supports reordering a line and submitting a reason for cancelling one unshipped seller group. Reorder resolves the original seller and variant, locks cart, offer and inventory, and uses current pricing. The existing cart add endpoint uses the same checks.

Under /api/v1 the new authenticated endpoints are POST /order-items/{item}/reorder, POST /seller-orders/{sellerOrder}/cancellation, GET /cancellations and PATCH /admin/seller-orders/{sellerOrder}/cancellation. The seller uses PATCH /seller/accounts/{sellerAccount}/orders/{sellerOrder}/status. The review page at /account/cancellations requires a bearer token for data. Active members of approved accounts with orders.manage see their own groups. Operations and super administrators can review across sellers.

MARKETPLACE_CANCELLATION_STATUSES defaults to confirmed,accepted,processing, matching the prior seller transition list. Only pending COD is eligible. Review pauses fulfilment until decline or cancellation. Decline restores the previous state. Approval reverses stock. No collection amount adjustment has been implemented. Do not use partial cancellations for live COD collection. Captured payments fail closed.

In an isolated fixture, open /account/orders/{order}, reorder a line after changing its price, and compare the bag with the unchanged receipt. Request cancellation, sign in separately as seller, decline, resubmit as buyer and approve as administrator. Check stock movements and history and confirm an unrelated seller sees no request. These browser steps remain unverified.


## 2026-12-15 desktop verification

The previous pending COD-only checkpoint is superseded. OrderAdjustments validates historical seller and offer mapping, unit amounts, GST components, discounts and freight via HistoricalPricing. Each partial amount is the difference between cumulative integer paise allocations. Freight and its exclusive GST reverse on final cancellation of a group. Returns do not reverse freight. Confirm these commercial policies before release. Original order amounts and old item snapshots remain untouched. Legacy pending requests without a ledger entry must be declined and resubmitted.

Customer account order details expose line quantities, collection balances, return windows and document downloads. API paths below are relative to /api/v1.

- POST seller-orders/{sellerOrder}/cancellation accepts reason and optional quantities keyed by order item. Review at /account/cancellations. Seller fulfilment ships remaining quantities. Paid cancellations create refund_pending obligations.
- POST order-items/{item}/returns accepts multipart reason, quantity and optional JPEG, PNG or WebP. MARKETPLACE_RETURN_DAYS is disabled unless configured. Product and category maps in config/marketplace.php override the default, including zero for no returns. GET adjustments, GET adjustments/{adjustment}/evidence and PATCH adjustments/{adjustment} enforce ownership or operational access. Seller receipt and inspection precede refund recommendation. Administrators approve and reconcile. POST admin/seller-orders/{sellerOrder}/collection requires the exact delivered group amount and unique reference. MARKETPLACE_COD_REFUNDS=manual permits reference recording only after collection. No transfers are sent. Razorpay reconciliation reads an existing processed reference and checks the captured payment, amount and currency. No provider refund creation endpoint is invoked.
- POST orders/{order}/documents accepts optional seller_order_id and credit_id. Owners can read their group, buyers their own order, operations and super administrators both. Dompdf renders encrypted version-one snapshots. Missing registration or historical pricing can block generation. Financial-year numbering is assigned at first generation. Review statutory invoice content, seller addresses and tax treatment before external use.
- GET notifications and PUT notifications/preferences power /account/notifications. Configure queue workers, verified mail, SMS_NOTICE_URL and SMS_NOTICE_TOKEN and WHATSAPP_NOTICE_URL and WHATSAPP_NOTICE_TOKEN. HTTPS adapters use bearer auth, Idempotency-Key and JSON channel, to, message. Accepted does not establish delivery. No live provider evidence.

Manual verification on synthetic data: purchase two units with COD, cancel one, verify pending balances before and after approval, ship one, deliver, return within policy, inspect once and verify the stock movement. Compare all three original and credit documents with the captured receipt. Test a different buyer, an unrelated seller and repeated decisions.


## 2026-12-15 desktop pause

The interrupted terminal command finished with exit 0. PHPUnit on SQLite memory passed **112 tests, 954 assertions, zero failures**. Seller JS syntax and Vite build passed. Dirty Pint applied fixes. Git diff whitespace check passed with line-ending warnings. No regression run was started for this pause. Order, return and invoice work remains as described above. See rows 9.1–9.10 for gaps. Historical item snapshots remain untouched. No real refunds. External mail, SMS, WhatsApp and Razorpay delivery remain unverified.

## 2026-12-15 resumed development

Return evidence access tested with valid private JPEG. Append-only update and delete triggers added for invoice versions and financial events. ShoppingCheckoutOrdersTest passed 22 tests and 584 assertions.

## 2026-12-15 integration checks

Approved profile addresses now enter new GST snapshots. Legacy addresses are never reconstructed. Stale queued notices are recovered by marketplace:recover-notices and ambiguous sends require review.

## 2026-12-15 populated QA and workflow checks

OrderController now supports PATCH /api/v1/seller/accounts/{sellerAccount}/orders/{sellerOrder}/shipments/{parcel}/dispatch. A partially dispatched group remains packed until final dispatch, preserving parcel timestamps. Customer history includes parcel_shipped. MARKETPLACE_COURIER_URLS accepts a JSON map from lowercase carrier to an HTTPS template with {tracking}.

Use php artisan marketplace:invoice-review --no-interaction for read-only review. It exits 1 on discrepancies. QA had 1 valid pricing record and 1 missing seller address. No historical update was made. The six original NULL items require access to the offline source for an individual audit. A new in-memory test checks verified NULL fallback and conflicting snapshots. The guest browser used intercepted OTP delivery with database cache. Storing numeric expiry fixed an unserializable cache value.

Administrator POST /api/v1/adjustments/{adjustment}/test-refund is opt-in with RAZORPAY_SUBMIT_TEST_REFUNDS and test credentials. The refund_submissions migration records the attempt. Check the receipt before retrying any ambiguous submission. The [Razorpay refund API](https://razorpay.com/docs/api/refunds/create-normal/) and [idempotency guidance](https://razorpay.com/blog/payment-gateway-webhooks-india) informed the adapter. Only fake HTTP responses were used.

</details>
