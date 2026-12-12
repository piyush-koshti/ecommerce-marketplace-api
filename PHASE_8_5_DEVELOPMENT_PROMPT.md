# Phase 8.5 — Razorpay Payment Integration

Start actual development of Phase 8.5 in my existing Ecommerce Marketplace project. Do not stop after analysis or planning.

## 1. Project environment

- Project path: `C:\laragon\www\ecommerce-marketplace\api`
- Laravel 13
- PHP 8.5.12
- Composer 2.11.2
- Node.js 22.12.0
- MySQL 8.4.13, port 3309
- Database: `ecommerce_marketplace`
- Frontend: Laravel Blade, JavaScript, Tailwind CSS 4 and Vite
- Authentication: Laravel Sanctum
- Git branch: `development`
- Payment gateway: Razorpay
- Payment environment: Test Mode only
- Currency: INR

## 2. Existing development status

Phase 8.1–8.4 has already been implemented and pushed to Git.

Existing functionality includes:

- Guest and registered customer checkout.
- Shipping and billing addresses.
- Configurable marketplace and seller shipping rules.
- PIN-code-based shipping.
- Configurable Indian GST calculation.
- CGST, SGST, IGST and UTGST.
- Marketplace and seller coupons.
- Secure checkout ownership.
- Expiring checkout quotes.
- Immutable pricing snapshots.
- Duplicate-order protection.

Previous verification reported 95 passing tests with 440 assertions.

Before implementation, inspect:

- `AGENTS.md`
- `DEVELOPMENT_PROGRESS.md`
- `PHASE_8_1_TO_8_4_REPORT.md`
- Existing checkout controllers and services.
- Existing payment controllers and services.
- Order and payment database models.
- Existing migrations.
- API and web routes.
- Checkout Blade templates and JavaScript.
- Existing automated tests.

Reuse existing architecture and functionality. Do not create duplicate payment systems.

## 3. Development safety requirements

- Preserve all existing functionality and database records.
- Do not run `migrate:fresh`, `migrate:reset`, `db:wipe` or destructive SQL commands.
- Never run destructive automated tests against the existing marketplace database.
- Use isolated test databases.
- Keep Composer security advisory checks enabled.
- Do not install vulnerable dependencies.
- Do not downgrade Laravel, PHP or existing dependencies.
- Continue without Laravel Boost under the previously approved exception if it remains incompatible.
- Follow all other AGENTS.md instructions.
- Do not expose or print Razorpay credentials.
- Do not commit `.env` or API secrets.
- Do not automatically commit or push changes.
- Use additive, backward-compatible database migrations.

## 4. Razorpay configuration

Implement centralized Razorpay configuration using Laravel configuration files and environment variables.

Inspect existing configuration before introducing new variable names. Reuse existing names where appropriate.

Required configuration:

```env
RAZORPAY_ENABLED=false
RAZORPAY_MODE=test
RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=
```

My Razorpay account is activated, and Test Mode API credentials have already been generated.

Check whether credentials are configured without displaying their values.

Update `.env.example` with empty placeholders only.

Requirements:

- Test Mode and Live Mode must be explicitly separated.
- Reject mismatched credential modes.
- Live payment processing must remain disabled.
- Never expose the key secret or webhook secret to frontend JavaScript.
- Missing configuration must produce a controlled error.
- Use the official Razorpay PHP SDK if compatible and security checks pass.
- Otherwise, use Laravel HTTP Client with the official Razorpay REST API.
- Consult official Razorpay integration documentation.

## 5. Payment gateway architecture

Create or extend a maintainable payment gateway architecture that supports future payment providers.

Implement:

- Payment gateway interface or contract.
- Razorpay gateway service.
- Payment initiation service.
- Payment verification service.
- Webhook processing service.
- Payment reconciliation service.
- Payment status management.
- Configurable payment method availability.
- Structured payment error handling.

Reuse existing services and models wherever possible.

## 6. Razorpay order creation

Implement server-side Razorpay order creation.

Requirements:

- Validate checkout ownership for guest and registered customers.
- Validate checkout quote expiry.
- Validate shipping and billing addresses.
- Validate seller, product, offer and inventory availability.
- Revalidate pricing, shipping, GST and discounts.
- Reject changed or invalid checkout quotes.
- Calculate the final payable amount exclusively on the backend.
- Convert INR to integer paise without floating-point rounding errors.
- Create a local payment attempt before contacting Razorpay.
- Create a Razorpay order through the backend.
- Store the Razorpay order ID against the local payment attempt.
- Implement duplicate-payment and duplicate-order protection.
- Handle concurrent requests safely.
- Handle uncertain gateway responses without blindly creating another payable order.

Never accept the payable amount directly from frontend input.

## 7. Checkout payment interface

Upgrade the existing Blade checkout page with a professional, responsive payment section.

Display:

- Shipping address.
- Billing address.
- Products grouped by seller.
- Product quantities and prices.
- Merchandise subtotal.
- Shipping charges.
- Coupon discount.
- GST breakdown.
- Final payable amount.
- Available payment methods.

Support:

- Razorpay online payment.
- Cash on Delivery when eligible.
- UPI through Razorpay.
- Cards through Razorpay.
- Net banking through Razorpay.
- Wallets when supported by Razorpay.

Use official Razorpay Standard Checkout.

Do not collect or store card numbers, CVV, UPI PINs or banking credentials directly.

Add:

- Pay Now button.
- Loading indicator.
- Disabled button during payment initiation.
- Payment success state.
- Payment failed state.
- Payment cancelled state.
- Payment pending state.
- Retry payment option.
- Inline validation errors.
- Responsive mobile checkout.
- Accessible form controls.

Prevent duplicate payment initiation caused by repeated clicks.

## 8. Payment signature verification

Implement secure server-side Razorpay payment verification.

Handle:

- `razorpay_order_id`
- `razorpay_payment_id`
- `razorpay_signature`

Requirements:

- Use the locally stored Razorpay order ID for signature verification.
- Verify the signature using the official Razorpay verification mechanism.
- Reject invalid signatures.
- Verify payment ownership.
- Verify the payment amount and currency.
- Verify the provider order ID.
- Verify the actual payment status with Razorpay.
- Distinguish authorized payments from captured payments.
- Never mark an order as paid based only on frontend callbacks.
- Never mark an authorized but uncaptured payment as fully paid.
- Prevent replay attacks and duplicate payment processing.
- Process verified payment transitions transactionally.

## 9. Razorpay webhook integration

Implement a dedicated Razorpay webhook endpoint following existing API route conventions.

Support relevant official Razorpay events, including:

- `payment.authorized`
- `payment.captured`
- `payment.failed`
- `order.paid`
- `refund.created`
- `refund.processed`
- `refund.failed`

Requirements:

- Verify `X-Razorpay-Signature` using the raw request body and webhook secret.
- Reject invalid webhook signatures.
- Store webhook event identifiers for deduplication.
- Process duplicate events safely.
- Handle out-of-order webhook delivery.
- Prevent payment status regression.
- Verify provider identifiers and amounts before updating financial records.
- Handle webhook retries.
- Log webhook processing without exposing secrets or sensitive customer information.
- Return appropriate HTTP responses.
- Apply appropriate middleware and security controls.

Refund event support must not bypass the future seller and admin refund approval workflow.

Provide documentation for configuring Razorpay Test Mode webhooks.

For local development, document how to test signed webhook requests and optionally use a secure HTTPS tunnel. Do not expose the local application publicly without my approval.

## 10. Payment database structure

Inspect and extend existing payment tables instead of creating duplicate structures.

Support the necessary fields for:

- Local payment identifier.
- Checkout identifier.
- Marketplace order identifier.
- Customer or guest ownership.
- Payment provider.
- Payment method.
- Payment environment.
- Provider order ID.
- Provider payment ID.
- Amount in minor currency units.
- Currency.
- Payment status.
- Failure code and safe failure description.
- Payment attempt identifier.
- Idempotency identifier.
- Authorized timestamp.
- Captured timestamp.
- Failed timestamp.
- Reconciliation timestamp.
- Created and updated timestamps.

Add appropriate indexes, unique constraints and foreign keys.

Support multiple payment attempts without allowing multiple successful charges for the same checkout.

Do not store raw card data, CVV, API secrets or unnecessary sensitive gateway payloads.

## 11. Payment lifecycle

Implement explicit payment states and validated transitions using existing project conventions.

Required lifecycle coverage:

- Created.
- Pending.
- Authorized.
- Captured.
- Failed.
- Cancelled or expired, where applicable.
- Partially refunded.
- Refunded.

Keep payment status separate from marketplace order status.

Handle:

- Successful payment.
- Failed payment.
- Customer closing Razorpay Checkout.
- Payment timeout.
- Browser refresh during payment.
- Lost frontend callback.
- Delayed webhook.
- Duplicate webhook.
- Payment retry.
- Already-paid checkout.
- Network failure.
- Gateway API timeout.
- Captured payment with incomplete local order processing.

Implement safe reconciliation for uncertain payment states.

## 12. Cash on Delivery

Implement or extend configurable COD eligibility.

Support:

- Global COD enable/disable.
- Seller-level COD availability.
- PIN-code-based eligibility.
- Minimum order value.
- Maximum order value.
- Multi-seller cart eligibility.

COD must never be marked as prepaid or captured.

Do not invent business limits or enable COD automatically without valid configuration.

## 13. Multi-seller marketplace requirements

Preserve the existing marketplace architecture.

- One customer checkout may contain products from multiple sellers.
- The Razorpay payment must represent the validated consolidated checkout amount.
- Preserve seller-level order grouping.
- Preserve seller-level pricing, shipping, GST and discount allocations.
- Maintain financial consistency between marketplace and seller orders.
- Do not implement arbitrary commission percentages.
- Do not automatically transfer payments to sellers.
- Do not assume standard Razorpay payment gateway activation includes Razorpay Route or marketplace split settlements.

Document Razorpay Route, seller onboarding, commission accounting and seller settlements as separate future requirements.

## 14. Order placement integration

Integrate the payment lifecycle with existing order placement architecture.

Ensure:

- A verified captured payment cannot create duplicate marketplace orders.
- Payment attempts remain traceable to the checkout and resulting order.
- Inventory reservations are handled safely.
- Failed or expired attempts release reservations according to existing rules.
- Concurrent checkout and payment requests cannot oversell inventory.
- Captured payments with local order creation failures remain recoverable.
- Payment reconciliation can safely resume incomplete order processing.
- Existing cart conversion and order history functionality is preserved.

Keep live order placement disabled.

Implement the minimum safe order integration necessary for complete Test Mode payment testing. Document remaining Phase 8.6 order confirmation functionality separately.

## 15. Security requirements

Implement and verify:

- Authentication and authorization.
- Guest checkout ownership.
- Payment ownership validation.
- Server-side amount calculation.
- Signature verification.
- Webhook authentication.
- Idempotency.
- Replay protection.
- Rate limiting.
- Input validation.
- Secure error handling.
- Sensitive information redaction.
- Database transaction consistency.
- Concurrent payment protection.
- Secure payment configuration.
- Separation of test and live transactions.

Never expose API secrets through logs, API responses, Blade templates, JavaScript, Git or development reports.

## 16. Automated testing

Create comprehensive automated tests covering:

### Payment initiation

- Valid registered customer checkout.
- Valid guest checkout.
- Invalid checkout ownership.
- Expired checkout quote.
- Invalid shipping or GST configuration.
- Invalid coupon.
- Insufficient stock.
- Changed product price.
- Missing Razorpay configuration.
- Incorrect credential mode.
- Duplicate payment initiation.
- Correct INR-to-paise conversion.

### Payment verification

- Valid signature.
- Invalid signature.
- Incorrect provider order ID.
- Incorrect payment ID.
- Incorrect payment amount.
- Incorrect currency.
- Authorized but uncaptured payment.
- Successfully captured payment.
- Duplicate payment verification.
- Unauthorized payment access.

### Webhooks

- Valid webhook signature.
- Invalid webhook signature.
- Duplicate webhook.
- Out-of-order webhook.
- Payment captured.
- Payment failed.
- Unknown payment.
- Amount mismatch.
- Reconciliation after missing frontend callback.

### COD

- Eligible COD order.
- Disabled COD.
- Invalid PIN code.
- Seller restriction.
- Minimum and maximum order value restrictions.
- Multi-seller eligibility.

### Regression

- Authentication.
- Customer accounts.
- Product catalogue.
- Cart.
- Wishlist.
- Checkout.
- Shipping.
- GST.
- Coupons.
- Inventory.
- Existing orders.
- Seller isolation.
- Role-based permissions.

Use mocked Razorpay responses for automated tests.

Do not make real financial transactions during automated testing.

## 17. Verification commands

Verify the PHP version and database isolation before running tests.

Run:

```bash
php -v
composer validate
composer audit
php artisan optimize:clear
php artisan migrate:status
php artisan test
vendor/bin/pint --test
npm run build
php artisan route:list
git diff --check
git status --short
```

Apply new migrations to an isolated MySQL verification database and confirm that existing seeded checkout and order records are preserved.

Do not migrate my existing marketplace database automatically.

If any test fails, investigate and fix the issue before completing the phase.

Do not claim tests passed unless they were actually executed successfully.

## 18. Documentation and delivery

Update:

- `DEVELOPMENT_PROGRESS.md`
- Create `PHASE_8_5_RAZORPAY_REPORT.md`

The final report must include:

1. Implementation summary.
2. Completed functionality.
3. Files created.
4. Files modified.
5. Database migrations.
6. New API endpoints.
7. Razorpay configuration requirements.
8. Payment lifecycle.
9. Webhook configuration steps.
10. Security implementation.
11. Automated test results.
12. Regression test results.
13. Laravel Pint results.
14. Frontend build results.
15. Local installation and migration instructions.
16. Manual Razorpay Test Mode testing instructions.
17. Known limitations.
18. Pending Phase 8.6 functionality.
19. Recommended Git commit message.

Do not include API secrets in the reports.

## Final instructions

Start actual Phase 8.5 development immediately.

Complete the implementation, automated testing, regression testing, bug fixes, code formatting and frontend build.

Do not stop after creating a development plan.

Do not ask me to provide requirements that have already been approved.

Ask for approval only when an operation genuinely requires additional permission or a new business decision.

Do not automatically enable live payments, commit changes or push code.

Deliver the final development report when the implementation and verification are complete.