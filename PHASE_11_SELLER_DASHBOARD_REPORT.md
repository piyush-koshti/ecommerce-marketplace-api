## 29 December 2026 | Seller email preferences

Verified active owners of approved sellers can open Email templates in the seller workspace. Platform keeps marketplace wording. Branded uses the seller's stored display or legal name. Fulfilment adds a fixed reminder. Review the synthetic example, then save. Reload before editing if a newer revision exists. Only these approved presets are selectable. A seller cannot target another address, change global text, remove transaction facts or supply an attachment.

This setting affects the seller's own new order and issued invoice emails. The account must have email enabled. Membership is checked again when the job prepares seller information. The dashboard continues to provide authenticated access regardless of email delivery.

# Phase 11 seller dashboard

## Current result on 17 December 2026

The [external checks](PHASE_9_TO_12_FINAL_REPORT.md#external-verification-and-historical-exceptions) still require an authorized Razorpay test merchant (9.3), statutory GST review and historical seller evidence (9.4), and email, SMS and WhatsApp delivery receipts (9.9).

After the seven approved dependency updates, Chromium verified form login, owner PDF download, tab switching, logout and revoked-token rejection. The working project passed the full regression again.

All ten seller dashboard criteria passed local verification. The full project run passed 124 tests with 1,234 assertions. Production signoff remains subject to the application-wide security and integration checks in the consolidated report.

**11.2 authentication and authorization** — The shared login, logout, password reset and email verification flows use Sanctum. Token expiration defaults to 43,200 minutes, configurable through `SANCTUM_EXPIRATION`. Seller access requires a verified account and active membership. Approved account status is required for operations. Suspended accounts cannot enter the portal or obtain seller documents. Pending and rejected owners can use the onboarding path where permitted. Finance and invoice controls remain owner-only.

The real-token test in `SellerAccountTest` covers anonymous requests, verified and unverified access, hidden contact data, token revocation, expiry and staff restrictions. `SellerPortalTest` exercises document scope, staff grants, escalation attempts and suspension. The Auth suite checks login, verification, reset and revocation. `ShoppingCheckoutOrdersTest` extends authorization to invoices and credits.

**Browser evidence** — `tests/seller_documents.py` used Chromium and the real local login form. It checked the seller PDF, switching between finance and orders, logout and a rejected revoked token. At 390, 768 and 1440 pixels the order view fit the viewport. The portal clears data after session expiry, restores sign-in options and ignores stale finance responses. Existing Playwright evidence covers the dashboard tabs and a staff invitation, limited access and deactivation.

**Manual check** — Use `/seller` with the QA owner, open Orders, download an invoice and switch quickly between tabs. Log out and confirm the sign-in prompt. As the inventory viewer verify that finances, order details and other sellers’ documents remain inaccessible. Use `/seller/review` for authorized operations administrators and `/seller/finance-review` for finance administrators. Role-sensitive menus only provide navigation. The API enforces access.

## Earlier records retained for reference

The current assessment above supersedes the following historical notes and continuation prompts.

<details>
<summary>Previous checkpoints</summary>

Existing seller account and staff routes are in routes/api.php. No additional permissions or portal pages were introduced.

- [ ] Trace onboarding, approval, account selection, membership, invitation and role enforcement.
- [ ] Build responsive dashboard navigation, scoped date-filtered metrics, sales charts, fulfilment breakdown, inventory alerts and recent activity.
- [ ] Implement profile, business address, GST, protected payout settings, shipping, preferences and staff administration.
- [ ] Prove isolation across two sellers for products, orders, stock, finance and staff. Include inactive and unapproved memberships.


## 2026-12-15 local checkpoint

The cancellation queue uses the existing approved seller account, membership and orders.manage checks. This is a standalone page. The dashboard and onboarding acceptance criteria remain open.


## 2026-12-15 desktop verification

The existing seller membership system gates cancellation and return queues. Owner alerts cover placement and adjustment events. Shared authenticated inbox is /account/notifications. Full seller portal and staff permission validation remain open.


## 2026-12-15 desktop pause

PortalController, SellerAccountController, User::canForSeller, CheckPermission and seller-portal.js now cover dashboard, profile review, encrypted details, invitations and scoped permissions. /seller and /seller/review are the entry pages. SellerPortalTest and focused permission tests passed. Chromium measured overview, inventory, orders, business and staff at 1440/768/390 before later changes. Recheck staff grants, account verification, legacy seller approval and finance restrictions across all routes.

## 2026-12-15 resumed development

PortalController now reports returned orders separately, displays all standard status counts and derives net from sale and reversal ledger entries. Missing fees require review. Seller order destinations restricted to fulfilment managers before completion.

## 2026-12-15 integration checks

Staff browser run used a synthetic verified account, accepted invitation, inventory view only, then deactivation. Portal widths passed on nine tabs. Legacy approval without proof now returns 409. Opt-in storefront description and logo derive from the approved encrypted profile. Admin approval updates the checkout GST profile for future purchases.

## 2026-12-15 populated QA and workflow checks

Seller notifications use /account/notifications. Tests distinguished opted-out owners and eligible staff. Inventory reconciliation flags missing movements and checks active holds. Account verification, suspension, deactivation, denied permission changes and finance data hiding are covered by seller tests.

</details>
