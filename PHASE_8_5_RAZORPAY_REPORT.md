# Phase 8.5 Razorpay verification report

The approved Composer security updates and official Razorpay SDK installation are complete. The checkout and webhook services use the SDK to verify signatures using the stored gateway order ID and the raw webhook body, respectively. The existing gateway uses its Laravel HTTP client for requests to Razorpay.

## Dependency changes

PHP remains at 8.5.12. Composer updated Laravel from 13.42.0 to 13.46.0. It also updated Guzzle to 8.7.0, Guzzle Promises to 3.2.0, Guzzle PSR-7 to 3.6.1, CommonMark to 2.10.12, Carbon to 3.15.2, Symfony HTTP Foundation to 8.2.1, and Symfony HTTP Kernel, Mailer, and Routing to 8.1.14. Composer added Symfony Polyfill Deepclone 1.44.1, Razorpay SDK 2.9.3, and Requests 2.0.21. No packages were removed.

Phase 8.6 removed the two obsolete Composer copies after verifying both Git blobs and finding only documentation references in the project and adjacent scripts. Recover composer.json and composer.lock from commit 78233cb under .phase-8-5-composer-backup-20261212-004603-6953/ using git show 78233cb:<backup-path>/<filename>. Root Composer files are unchanged. Composer validation and platform checks passed. The lock-file audit reported zero advisories with security checks enabled.

## Implementation and review

- `CheckoutController.php`, `CheckoutPlacement.php`, and `CashOnDelivery.php` enforce checkout ownership, server pricing, quote expiry, payment availability, COD rules, and inventory handling. One marketplace order retains its seller orders and pricing snapshot through payment.
- `RazorpayGateway.php` restricts gateway requests to Test Mode. `RazorpayPayments.php` verifies checkout signatures before retrieving payment details, rejects mismatched provider identifiers, amounts, and currencies, keeps an authorized payment pending capture, and protects captured payments from duplicate fulfillment. A late failed response for an already-authorized payment no longer regresses its state.
- `RazorpayWebhooks.php` verifies the untouched request body, deduplicates event identifiers, and records provider-confirmed payment or refund state. The webhook logs the local event record ID. The payment API exposes the public Test Mode key ID only. Refund events record externally initiated refunds and do not initiate a refund or approve one.
- `resources/js/checkout.js` uses Razorpay Standard Checkout and distinguishes pending, success, failure, modal dismissal, and expiry. Completed payments clear the browser's resume marker. Expired payments offer a way back to the cart, and the quote timer no longer interrupts payment initiation.
- `RazorpaySignatureTest.php` and `ShoppingCheckoutOrdersTest.php` cover signatures, Test Mode gating, verified capture, authorization without capture, failure and retry on one gateway order, expiry without a charge, guest ownership, registered checkout, amount and currency checks, duplicate callbacks and webhooks, out-of-order delivery, and multi-seller COD and online fulfillment with mocked gateway responses.

## Routes and payment lifecycle

- `POST /api/v1/checkout/{checkout}/place` accepts online or eligible COD placement. Online placement creates a local pending marketplace order and payment intent before submitting the calculated INR total in paise to Razorpay.
- `POST /api/v1/checkout/{checkout}/payment/verify` verifies the Standard Checkout callback. `POST /api/v1/checkout/{checkout}/payment/reconcile` checks gateway state, including after a browser refresh or missing callback. The reconciliation command can also target a local attempt UUID.
- `POST /api/v1/webhooks/payments/razorpay` handles signed payment, order, and refund events. Capture confirms the marketplace and seller orders and commits stock. A failed payment can retry on the same Razorpay order while eligible. A dismissal leaves the gateway state available for reconciliation. Expiry releases reservations and closes the checkout payment option. Late capture may require manual review if stock is unavailable.

## Verification results

- **Isolated MySQL 8.4.13.** Applied all preceding migrations, inserted representative checkout, order, and legacy payment records, then applied `2026_12_12_000001_extend_payment_intents_for_razorpay.php`. All three records survived and a linked Razorpay Test Mode intent with an integer minor amount inserted successfully. The marketplace database was untouched.
- **Automated and static verification.** The full Laravel suite passed with 101 tests and 538 assertions, with the provider mocked and SQLite in memory. Phase 8.5 Pint and the Vite production build passed. Composer validation and platform checks passed, and its locked audit reported zero security advisories.
- **Credential review.** An exact-match check found zero matches for the configured payment secret or its encoded Authorization value in the frontend source, Blade views, compiled assets, and application logs. The webhook secret is not configured locally. Tests used a separate fixture webhook secret.
- **Real Razorpay Test Mode API.** The API accepted one INR 125.50 order with the expected receipt, amount, and created status. A later read by receipt found the order and its payment list was empty. PHP's default trust setup initially failed with cURL error 60. The verification process used the Windows certificate store with TLS verification enabled.
- **Pending.** Real browser checkout, payment failure, retry, dismissal, authorization, capture, and reconciliation after a completed payment remain unverified against Razorpay. Provider-delivered webhook and refund events also remain pending. No payment was attempted on the Test Mode order. Phase 8.5 remains open.

## Step 2 manual checkout blocker

On 2026-12-12, `POST /api/v1/checkout/quote` returned 201 for one Number Puzzle (offer 183, Demo Seller 2, INR 1,999.00) to Gujarat 382445. Local quote 7 recorded `rules_pending=["tax","shipping"]`. The reported response had `payment_methods=[]`. The local Razorpay Test Mode availability check passed.

The local `checkout_rules` table was empty. MarketplaceDemoSeeder supplies no checkout rules. CheckoutPricing found no offer tax, seller GST profile or applicable delivery rule. CheckoutController correctly withheld payment options. The missing profile would also prevent positive GST calculation.

### Pricing resolved on 2026-12-13

Confirmed APP_ENV=local and MySQL database `ecommerce_marketplace` on configured and actual server port 3309. No existing user held the tax administrator role. One approved transaction created verified Phase 8.5 Finance Admin user **14** with a randomly generated, hashed password and only the existing `finance_admin` role. Existing users, roles and permissions were unchanged.

**Local synthetic fixtures only. Never transfer this account, its role assignment or these rules to production.** The validated checkout configuration controller saved the following records.

| Rule ID | Actor | Type / scope / code | Test settings |
| --- | --- | --- | --- |
| 1 | Finance Admin 14 | tax / 0 / 183 | Dummy HSN 123456, 18% exclusive |
| 2 | Seller 2 owner | seller_gst / 2 / profile | Demo Seller 2, dummy 24ABCDE1234F1Z5, Gujarat 24 |
| 3 | Seller 2 owner | shipping / 2 / 382445 | Serviceable, Gujarat 24, INR 30.00, 0% exclusive shipping GST |

The checkout controller returned 201 for fresh quote **8**, cart 5, one unit of offer 183 to 382445. Verified INR 1,999.00 subtotal, 179.91 CGST, 179.91 SGST, 30.00 shipping and **2,388.82 total**. Verified `rules_pending=[]`, `payment_methods=["online"]` and Razorpay Test Mode availability before commit. This was an in-process controller check. Browser checkout and pending order creation remain open. No payment was initiated.

## Manual Razorpay Test Mode verification

1. Use existing Laragon test data. Record the original cart ID, quantities and stock per offer before placement. Keep all test records.
2. Confirm Test Mode in the dashboard and app, a Test Mode key pair and enabled TLS verification. Stop on certificate errors. Leave the local webhook secret unset and reject missing or invalid webhook authentication.
3. Check the capture setting. Open DevTools Network with Preserve log enabled. For normal success, confirm a successful `payment/verify` response before reconciliation. A recovered payment alone cannot demonstrate that the checkout signature passed.
4. In a browser, create a guest cart with offers from two sellers. Quote checkout and verify shipping, billing, seller groupings, GST, coupons, and the final total. Select **Pay Now** twice quickly and confirm there is only one Razorpay order with the correct INR amount in the dashboard.
5. Use Razorpay's official Test Mode payment details. Choose **Failure** on the mock bank page, close the modal, then select **Check payment status**. Confirm no stock is committed and the local order is unpaid. Select **Retry payment** and confirm the gateway order ID is unchanged. Separately dismiss the modal without entering payment details, reload, and confirm the same payment is recovered.
6. On the retry, choose **Success**. Compare the dashboard's captured payment with the local confirmed order and both seller orders. Confirm stock committed once. For the authorization-only case, use Test Mode capture settings to delay capture and confirm the marketplace order remains unpaid until Razorpay reports capture.
7. Repeat as a signed-in customer. To test a missing callback, block the browser's verification request during a test payment and then use **Check payment status** or run `php artisan payments:reconcile-razorpay --attempt=<local-attempt-uuid>` in the isolated environment. Verify that the resulting order and stock movements are not duplicated.
8. Check the original cart for conversion after capture. Compare stock against the baseline less each purchased quantity. Repeat reconciliation and verify unchanged stock, one marketplace order and one seller order per seller. Record sanitized outcomes for each case.
9. Place a qualifying multi-seller COD order. Confirm the order remains unpaid and no Razorpay intent is created. Repeat with one disallowed seller or postal code and confirm COD is unavailable. Inspect payment API responses and the browser's network panel for public key and checkout fields only, and inspect local logs for the event record ID without credentials.

Official Razorpay references for [PHP checkout and test payments](https://razorpay.com/docs/payments/server-integration/php/integration-steps/), [order lookup](https://razorpay.com/docs/api/orders/fetch-all/), and [webhook testing](https://razorpay.com/docs/webhooks/validate-test/).

## Staging dependency and release gate

Laragon has no public domain or HTTPS webhook endpoint. Defer provider delivery until staging. No tunnel or deployment is needed for local verification. Once local checks pass, mark Phase 8.5 development complete with external webhook integration verification pending before production release.

On staging, register the public HTTPS route `/api/v1/webhooks/payments/razorpay` in Test Mode with a dedicated matching webhook secret. Verify signed delivery of `payment.authorized`, `payment.captured`, `payment.failed`, `order.paid`, `refund.created`, `refund.processed` and `refund.failed`. Confirm invalid signatures fail closed, replay cannot duplicate fulfillment, delayed authorization cannot regress capture, and partial and full refunds match provider state. Record delivery evidence before release.

## Later phases

Phase 8.6 can continue with the customer follow-up experience. Razorpay Route, seller onboarding, commission accounting, split settlements, and seller or administrator refund approval require separate work.

Suggested commit message

`Install Razorpay SDK and verify payment and webhook signatures`

## 2026-12-13 · Completed Test Mode payment and confirmation

This verification supersedes earlier pending manual checkout notes. The customer reported completing the browser flow. A read-only Razorpay payment lookup matched both provider identifiers and the local amount for ORD-BJGQPAAAIGSD, checkout 9. Razorpay returned captured, capture flag true, Netbanking, INR 238,882 paise and zero refunded. No new payment or reconciliation was initiated against this order.

| Local evidence | Result |
| --- | --- |
| Order history | Customer pending payment → Razorpay confirmed, paid |
| Cart and checkout | Converted and ordered |
| Counts for the cart | One order, one captured intent, one captured transaction, one confirmed seller order and one line |
| Line | Number Puzzle, Standard, quantity 1 at INR 1,999.00 |
| Totals | Discount INR 0.00, shipping INR 30.00, GST INR 359.82, paid INR 2,388.82 |
| Inventory | Committed reservation and one order commit, 22 → 21 |

The callback checks the signature over the stored provider order ID and submitted payment ID before fetching the payment. Tests cover valid and invalid signatures. The retained history records Razorpay confirmation without identifying the callback, webhook or reconciliation path. The original callback signature could not be independently replayed.

The existing owner-scoped payment response now includes a limited receipt only for a captured intent with a payment ID and capture timestamp linked to the paid, confirmed order. Guest access requires the public checkout ID and matching cart token. Signed-in access requires the checkout owner. Order snapshots provide line details and totals. Images use current catalog media with a product initial fallback. Dates use India time.

The native dialog opens once per successful payment view. Close, X and Escape return focus to the original confirmation. Continue Shopping opens the catalog. The stale header came from skipping a cart refresh after conversion. The header and mini-cart now fetch the active cart and ignore stale responses. No historical lines are deleted.

Existing cart locks, unique payment identifiers and locked fulfillment guards remain in place. Retry, repeated verification and duplicate webhook tests check single fulfillment. In-memory SQLite passed 15 checkout tests and the full 102-test suite (566 assertions). Pint, Vite and git diff --check passed. Vite warned about optional font fallback optimization. The new dialog still needs browser verification of mobile layout, keyboard focus, dismissal and cart updates. No further payment was attempted.

## 2026-12-13 · Final verification for ORD-Y7V3QAYH5K0P

This entry supersedes earlier pending browser checks. The tester reported automatic opening, correct details, header count changing from 2 to 0, keyboard operation and the confirmation remaining after dismissal. No additional payment was initiated.

### Read-only evidence

| Check | Result |
| --- | --- |
| Razorpay Test Mode payment GET | HTTP 200. Both payment and provider order IDs matched. Netbanking, captured with capture flag true, INR 474764 paise, zero refunded. |
| Cart and checkout | Converted cart, ordered checkout, one confirmed and paid order across the cart's checkouts |
| Payment | One Test Mode intent for the cart with capture timestamp and one captured payment transaction for INR 4,747.64 |
| Item | Number Puzzle, Standard, Demo Seller 2, two at INR 1,999.00 each |
| Totals | INR 3,998.00 subtotal + 719.64 GST + 30.00 shipping = 4,747.64 |
| Stock | One committed reservation for two units and one seller order commit from 21 to 19 |

### Browser and replay checks

Headless Chrome ran a loopback fixture with the checkout Blade markup, checkout JS module, production CSS and mocked API responses. Artisan confirmed storefront.catalog resolves to GET /products. The fixture substituted that path for the Blade expression and verified the browser reached /products on click. The catalog page itself was stubbed.

All checks passed at 320 × 568, 375 × 800, 390 × 800, 414 × 800, 768 × 1024 and 1440 × 800 CSS pixels, including a second run with mobile viewport emulation for the first five widths.

- The dialog opened with title focus and fit the viewport without horizontal scrolling. Receipts of 40–42 lines with long unbroken names scrolled vertically. Both bottom actions were reachable by scrolling. X was clickable at the top.
- Escape, X and Close dismissed the dialog and returned focus to the retained confirmation at the original scroll position. A modal-only CSS rule locked background scrolling. Wheel input scrolled the receipt, left the backdrop stationary and scrolled the page again after dismissal. Focus restoration now uses preventScroll.
- Reload after confirmation requested only the mocked cart and did not reopen the dialog or repeat reconciliation. In a separate SQLite test, a second authorized reconciliation returned the same captured order. After retry, repeat verification and simulated duplicate events, counts stayed at one order, one intent and two transaction records for the failed and successful attempts. Each seller's stock fell once from 20 to 19 with no units left reserved.

### Regression results and limits

PHP 8.5.12 with in-memory SQLite passed 18 checkout and signature tests (239 assertions) and all 102 PHPUnit tests (569 assertions). Pint dirty formatting, Vite production build and git diff --check passed. Vite warned about optional fontaine optimization. Git reported line-ending warnings.

The recorded order was never replayed. These checks cover sequential retries and isolated Chrome layouts. Physical devices, other engines, concurrent production requests and actual Razorpay webhook delivery remain unverified. The payment lookup cannot identify the original confirmation path or independently verify the original callback signature.

## 2026-12-13 Phase 8.6 checkout validation

Phase 8.5 was already committed as 78233cb with a tracked Composer backup. The SQLite baseline passed 102 tests with 569 assertions. Phase 8.6 added synthetic checkout rules, COD revalidation and receipts, coupon caps and seller shipping detail. Final SQLite results were 105 tests and 640 assertions. No further provider payment was initiated. See [Phase 8.6 evidence and remaining checks](PHASE_8_6_CHECKOUT_REPORT.md).
