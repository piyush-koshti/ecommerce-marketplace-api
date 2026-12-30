## 30 December 2026 | Admin coverage and checkout recovery

Use the isolated test harness and synthetic records. Never use a development or production database. The implementation report lists the admin paths and evidence filenames. Repeat responsive checks at 390, 768 and 1440 pixels.

- [ ] Check Overview and profile, active nested navigation, single-open groups and mobile drawer. Confirm restricted staff cannot see or directly open unauthorized routes.
- [ ] For every filter panel check initial collapse, persistence, ordering, page size, filters, active indicator, clear action and empty results. Inspect the export scope, filename, row data and permissions. Confirm admin dialogs keep focus, resist accidental dismissal and restore focus.
- [ ] Submit valid and invalid edits. Check tab restoration, unsaved changes, duplicate clicks, multipart persistence, Settings tabs and independent approval or finance controls.
- [ ] Select each gallery thumbnail, check SVG center alignment on both arrows and close, swipe, use arrow keys, close by Escape and backdrop, then reopen.
- [ ] Use separate guest and member carts, different shipping and billing lines, Gujarat 380001 and the eligible hardcover. Verify Address, Delivery, Review order and Payment. Stop before any real payment.
- [ ] Exercise a malformed PIN, unavailable PIN, changed coupon, two sellers, a stale response, network loss and expiry. Verify inputs survive refresh and changed costs require renewed review.
- [ ] Run the no-tax and no-shipping fixtures separately. Confirm Payment stays inaccessible on retry. Check below-minimum COD independently. Keep Razorpay mocked and real messaging disabled.

## 30 December 2026 | Catalogue administration and product gallery

Use synthetic fixtures in isolated storage and a disposable database. Repeat at 390, 768 and 1440 pixels.

- [ ] Open Overview, switch groups by keyboard and close the active group. Refresh Products, Add, Edit, staff Review and customer Product Reviews. Check the active link and permitted groups for each staff role.
- [ ] Confirm all five Products controls fit one desktop row. Apply and clear filters, change sort and page size, then compare matching CSV and XLSX rows. Try invalid headers, duplicate IDs, 101 rows and omitted versus blank descriptions.
- [ ] Check focus return, focus containment, scroll lock, inside clicks, outside clicks, close icon, Escape and dirty-file confirmation in Import. Confirm one submission after double-clicking.
- [ ] Check all six staff tabs, approval reasons, hidden inventory for restricted users, validation recovery, schedule, SEO and recorded decisions. Independently test feedback filtering and moderation rights.
- [ ] Cancel a dirty edit, decline the warning, then save using the header. Reopen and verify five images, selected primary, alternative text and order. Verify draft and publishing actions separately.
- [ ] Test zero, one and five approved photos, including arrow wrap, swipe, keyboard, counter, thumbnail synchronization, reduced motion and focus restoration. Check offer selection, cart, wishlist and checkout with simulated services only.

## 29 December 2026 | Local acceptance follow-up

- Confirm a temporary SQLite database and temporary storage, synthetic identities and no external transports. Keep production indexing disabled.
- Save one primary image, add four near-limit PNGs, save, reload and reopen. Check five records, order, keyboard thumbnail navigation and enlarge/close. Test incorrect MIME, missing files, over-limit count, replacement and failure retention. A failed save must not show success.
- Check the order table, preserved filter values, configured status labels, page size, total sort, exports and seller-specific views. Verify permitted and denied order actions.
- Check public titles, social metadata, configured origin, pagination, catalogue filtering, retired slugs, eligible sitemap records and robots directives. Compare structured data with visible offers and approved reviews.
- Save a draft and publish an email revision. Check unsupported placeholders and HTML are rejected. Verify seller-only preview and cross-seller denial. Inspect a synthetic two-seller order in memory. Confirm pending payment language, grouped customer totals, seller isolation, no duplicate delivery and readable issued PDFs without other sellers' order numbers.
- Use isolated HTTPS Chromium at widths 390, 768 and 1440. Record owner review separately from test outcomes.

## 28 December 2026 | Catalogue and order administration

Use only the temporary SQLite fixture. For HTTPS screenshots set QA_JOURNEY=catalogue, QA_SCREENSHOTS to a private output directory and QA_OPENSSL to the Git OpenSSL executable. Run py -3.13 -B tests/visit_browser.py after building assets. Clear those overrides afterwards.

- At 390, 768 and 1440 pixels, check keyboard access, visible navigation, filters, the table scroll area, paging, exports and empty results.
- Create a draft, cancel a changed form, try a duplicate slug, then submit a valid draft. Check review decisions and verify seller SKUs, prices and stock remain independent.
- Upload two images, change primary, reorder and replace. Check alt text, image retention, invalid content and cross-product removal denial. Check approved images on cards, detail, cart, wishlist and comparison.
- Upload a category image, reload admin and home, replace and remove it. Check real bytes and fallback. Do not change any storage link.
- Add a label for a system state and filter Orders by that label. Disable the override. Verify canonical values, audit and restricted roles. Recheck the other filter panels and export parameters.

## 28 December 2026 | Storefront owner review

Use the isolated launch steps below. Compare with the 28 synthetic PNGs in %TEMP%\marketplace-premium-28.zip. For automated catalogue coverage use the same QA_OPENSSL and project directory, clear QA_CHECK_LOGINS, set QA_JOURNEY to storefront and run the browser command below. The catalogue fixture uses temporary book covers. Run multi separately for checkout and address separately for address isolation. Restore QA_JOURNEY to manual for interactive review.

- [ ] At 390, 768 and 1440 px check the logo, long names, department hierarchy, menu dismissal, tab order, visible focus, contrast, reduced motion, zoom, touch targets and footer. Repeat with missing images and a large category tree.
- [ ] Check configured campaigns, pages, FAQ, locations, brand links, filters, sorting, grid/list, pagination and Back. Verify empty results and unavailable products.
- [ ] Inspect gallery alternatives, specifications, different offers, save, compare, cart quantities and seller totals. Review the four checkout steps, billing choices, coupon removal and retry after an expired quote. Keep live actions disabled.
- [ ] Check account registration, recovery, verification, profile, preferences, address editing, order history, tracking, documents, eligible after-sales information, notifications and support with synthetic data. Keep mail and other delivery channels isolated.
- [ ] Complete keyboard and screen-reader review on target devices, review the entire combined diff, repeat dependency advisories in an approved environment and close the manual harness using Enter or Ctrl+C. Retain all outstanding acceptance gates.

## 28 December 2026 | Interface walkthrough

Keep the isolated launcher and shutdown steps below. Finish the Vite build before launching Chromium. A concurrent rebuild briefly removes the manifest. Use only temporary fixture credentials. Do not capture login pages or production data.

- At 390, 768 and 1440 pixels use Tab and Enter to open the menu and groups. Check visible focus, active text, group expansion and no page overflow. Follow Categories through Add, Cancel and Edit. Test parent selection and rejection of a cycle.
- Search for a partial name, change page size, sort and clear filters. Confirm the expected records, last page recovery and unchanged permissions with a restricted account. Check brands, attributes, content, locations, staff, customer groups and custom fields.
- Verify the final homepage banner gap and footer links. Contact details should appear only when configured.
- In isolated checkout check saved and manual addresses, billing choices, invalid and removed coupons, back navigation and seller totals. Check that pending configuration prevents payment. Recheck expiration, stale requests, browser reload and network interruption. Use only the automated synthetic order path. Never submit a real payment or redemption.
- Confirm the receipt, order link and stock changes in the synthetic journey. Verify Ctrl+C and Enter release the local launcher port. Record owner acceptance separately.

# Manual QA Checklist

## 28 December 2026 | Isolated Windows handover | 8e7632c with local changes

Use a new Laragon Cmder **cmd.exe** tab. Installed tools used here are PHP 8.5 with PDO SQLite, Composer dependencies in vendor, Node with the locked packages in node_modules, Python 3.13 with Playwright and its Chromium, and Git OpenSSL. No Apache, running MySQL, development server, Vite hot server or development login is needed. Stop if a guard prints STOP. Do not clear someone else's configuration or change .env.

```bat
cd /d C:\laragon\www\ecommerce-marketplace\api
where php
php -v
php -m | findstr /i sqlite
py -3.13 -B -c "import playwright"
if exist bootstrap\cache\config.php echo STOP cached Laravel configuration
if not exist public\build\manifest.json echo STOP build Vite assets first
set "QA_OPENSSL=C:\laragon\bin\git\mingw64\bin\openssl.exe"
"%QA_OPENSSL%" version
set "QA_CHECK_LOGINS="
set "QA_JOURNEY=manual"
py -3.13 -B tests\visit_browser.py
```

The current local build passed regression. Compare with %TEMP%\marketplace-ui-28-resumed.zip. Set QA_SCREENSHOTS only for an automated synthetic test run, never for personal or production data.

Use the current built assets. Run `npm run build` first if missing or stale. The QA router points Vite at a temporary hot file, so leave any development `public/hot` alone.

Type a fresh 12-64 character printable ASCII password twice at the hidden prompts. Avoid surrounding whitespace and console paste shortcuts. Never reuse a password. Each window starts with its synthetic email filled in. Use the password from this run only. Wait for the QA ready message and funding reference. The harness creates a temporary SQLite file, migrates it, seeds RolePermissionSeeder, hashes the supplied password, creates synthetic records, and starts PHP on a random loopback port behind a temporary HTTPS proxy. It uses database sessions and queue, array mail and cache, an ephemeral key, enabled test COD and disabled Razorpay. Use only the launched Chromium windows with the pinned test certificate. Use the four fresh contexts in order below. Keep each account in its own window.

| Role and synthetic email | Sign in | Destination |
|---|---|---|
| Super admin staff@example.test | https://127.0.0.1:8897/admin/login | https://127.0.0.1:8897/admin |
| Seller owner@example.test | https://127.0.0.1:8897/account/login | https://127.0.0.1:8897/seller |
| Customer author@example.test | https://127.0.0.1:8897/account/login | https://127.0.0.1:8897/ and https://127.0.0.1:8897/account |
| Finance finance@example.test | https://127.0.0.1:8897/admin/login | https://127.0.0.1:8897/admin/vouchers |

Press **Enter in Cmder** to close Chromium, stop the proxy and PHP and discard the temporary fixture. Close the tab to discard variables. For interruption use Ctrl+C in that same tab. Never kill all PHP or MySQL processes.

### Login regression

In the same tab with the manual settings above, run the following commands. Enter and confirm a fresh temporary password. The check uses the four real browser forms, verifies wrong passwords, dashboards, access denials, secure session cookies and CSRF rejection, checks sessions and tokens in the fixture, then exits automatically. Clear the flag before interactive QA.

```bat
set "QA_CHECK_LOGINS=1"
py -3.13 -B tests\visit_browser.py
set "QA_CHECK_LOGINS="
```

If credentials fail, check the window and address against the table. Restart with a new password and run the login regression. Record only the failing role and step. Never share passwords, cookies or tokens.

### Reproducible checks

For registration fill Reader alias. Address forms include six required Extra fields. Use dummy details only. After the manual run use the same directory and QA_OPENSSL setting. Each invocation creates fresh data. Run one selection at a time. The notices scenario invokes its own bounded database worker. Health checks inspect scheduler state. Manual mode leaves jobs queued. No persistent worker or scheduler is required. Never start an unscoped worker or scheduler from a development shell.

```bat
set "QA_JOURNEY="
py -3.13 -B tests\admin_browser.py
py -3.13 -B tests\visit_browser.py
set "QA_JOURNEY=replacement"
py -3.13 -B tests\visit_browser.py
set "QA_JOURNEY="
set "QA_NOTICES_ONLY=1"
py -3.13 -B tests\visit_browser.py
set "QA_NOTICES_ONLY="
set "DB_CONNECTION=sqlite"
set "DB_DATABASE=:memory:"
set "DB_URL=(null)"
set "APP_ENV=testing"
set "MAIL_MAILER=array"
set "QUEUE_CONNECTION=sync"
php vendor\bin\phpunit --filter=VoucherClaimTest
php vendor\bin\phpunit
```

Other QA_JOURNEY choices are address, seller, checkout and multi. With QA_JOURNEY cleared, substitute HEALTH, FINANCE, SETTLEMENT, LEDGER, REPORTS, ADMIN, DATES, SETTINGS, FIELDS, COUPON, SHIPPING or FEATURED for NOTICES and clear the flag afterwards. Optional recovery from a fresh tab in the project root uses `py -3.13 -B tests\mysql_recovery.py` with Laragon MySQL 8.4.13 binaries and free port 13319. The script starts and shuts down its own instance and leaves a unique storage/app/qa-mysql-* directory. Do not reuse it or point commands at development.

To check races and the application backup, use a new Cmder tab with no previous QA flags. Wait for success and shutdown before each next command. Each run needs exclusive use of loopback port 13319.

```bat
cd /d C:\laragon\www\ecommerce-marketplace\api
set "QA_VOUCHER_ONLY=1"
py -3.13 -B tests\mysql_recovery.py
set "QA_VOUCHER_ONLY="
set "QA_REPLACEMENT_ONLY=1"
py -3.13 -B tests\mysql_recovery.py
set "QA_REPLACEMENT_ONLY="
set "QA_OPERATIONS_ONLY=1"
py -3.13 -B tests\mysql_recovery.py
set "QA_OPERATIONS_ONLY="
```

### Owner walkthrough and route register

Paths below use the HTTPS origin above. Braces identify values from visible links. Slash-separated alternatives inside braces represent separate pages. Use only synthetic data. All owner results are **pending**. Record date, width, actual outcome, pass/fail/blocked/N/A and defect ID per row. Automated observations are in PHASE_15_FINAL_QA_REPORT.md. Each scenario starts with the indicated account and uses the prior order where required. Run isolated automation for scenarios needing signed events, financial fixtures or unavailable identities.

For every editable list check blank and invalid submissions, save a uniquely named valid record, reopen and edit it, search by new and old value, combine and clear filters, follow page two with enough rows and try a restricted account. Expect inline errors without writes, durable edits, scoped rows and denied restricted changes. Where supported, cancel deletion then confirm on a disposable unused record. Expect referenced history to survive. Mark unsupported controls N/A. At 390, 768 and 1440 px tab through menus, labels, dropdowns and dialogs, check focus and cancellation, loading, empty, error and success messages, table scrolling, visible actions, console and network. Record unexpected failures without tokens or personal data.

| Criteria | Role and routes | Procedure and expected result |
|---|---|---|
| 4, 13.32, 16.19 | Staff /admin, /admin/activity | Compare blank dates with a customer visit and placed order. Check chart, online, conversion, sales, recent activity and latest order against the same interval. |
| 5, 7 | Staff /admin/catalogue/{categories/brands/attributes}, /admin/products, /admin/inventory, /admin/ratings, /admin/sellers | Add parent and child, review seller media and variants, approve and check stock. Moderate a delivered buyer review. Expect only approved records in discovery. |
| 7, 8, 16.10 | Owner /seller. Staff /seller/review and finance /seller/finance-review via /account/login in separate contexts | Review profile, add product and image, edit price and inventory, inspect orders, staff, returns, statements and exports. Repeat with the multi fixture for other-seller denial. |
| 9, 16.1–12 | Staff /admin/customers, /admin/customers/{customer}/history, /admin/customer-fields, /admin/staff, /admin/profile | Filter group and status, edit permitted fields, retire a field and verify history and private data scope. |
| 16.1–4, 16.10 | Buyer /account/{register/login/forgot-password/reset-password/verify-email/verify-otp}, /account, /account/profile, /account/security, /account/addresses, /account/addresses/create, /account/addresses/{address}/edit | Register a test identity, log out and back in, edit profile and address, cancel and confirm removal. Check password reset via PasswordResetTest since mail is discarded. Another identity must not see the address. QA-01. |
| 5, 6, 10 | Buyer /, /products, /products/browser-fixture, /categories/books, /brands/{slug}, /wishlist, /lists, /cart, /checkout | Search, filter, sort, compare paperback 80 and hardcover 100 with five each, change quantity, try invalid then eligible coupons, select address and configured shipping and place COD. Verify one order and stock movement. Use checkout mode for configured shipping. |
| 6.1–19 | Buyer /account/orders, /account/orders/{order}, /account/cancellations, /track, /track/{order}. Staff /admin/orders. Owner /seller | Compare splits and invoice, process and enter synthetic tracking, deliver, request replacement, approve and ship once. Check replacement_sent and reject repeat or overlapping refund. On separate eligible lines test cancellation and refund, compare credit note and original invoice. |
| 6.20–34, 11.23 | Staff and finance /admin/vouchers, buyer /account/orders | Draft 1000 minor units for author with an issue date today and a future expiry. Reject mismatched funding then approve independently with printed reference. Reveal, reload, recover unused code as finance, reveal again, simulate 400 against the seeded eligible INR order ID 1. Expect 600 left. Full eligible reversal restores 1000 once. On a fresh run partial scope must leave 600 in review. Use VoucherClaimTest for eligible reversal. |
| 8, 16.18 | Finance /admin/balances/{seller}, /admin/settlements/{seller}, /admin/finance/{section} | Check delivered amount less commission, hold and adjustment, request settlement as owner, review simulated payout and compare statement and ledger. Expect zero difference. Statement suffixes are /balances/{seller}/statement and /settlements/{seller}/{batch}/statement under /admin. |
| 10, 11, 16.16–17 | Staff /admin/marketing, /admin/notices, /admin/campaigns, /admin/checkout/coupon. Buyer /account/notifications | Opt in, revise template, approve and schedule, run notices simulation, unsubscribe and verify no further marketing. Use provider tests for complaint, bounce, replay and uncertain receipt quarantine. |
| 12, 14 | Staff /admin/locations, /admin/settings, /admin/checkout/{tax/shipping}, /admin/content | Check locations, status and reason labels, units and rates. Verify historical snapshots after changing display values. Check /locations, /faq and /pages/{slug}. |
| 13, 14, 15.12 original | Staff /admin/reports, /admin/health, /admin/support. Authorized account /account/{support/audit/moderation/checkout-rules} | Filter available dates, seller and category, compare CSV and Excel totals and permitted columns. Inspect queue, heartbeat, log masking and backup warnings. Confirm recovery separately. |

Finance section values are invoice-gst, seller-gst, gst-review, commissions, issued-invoices, credit-notes, order-summaries, earned-commissions, ledger, settlements, payouts, payments, discrepancies, transactions, collections, webhooks and adjustments. Existing checklist below remains a separate record of pending owner actions.


Use a staging or disposable environment. Do not perform destructive tests against production.

| ID | Prerequisite | Steps | Expected result | Status / Notes |
|---|---|---|---|---|
| OPS-01 | Seller owner with inventory.manage | Upload valid inventory CSV using exact header `seller_sku,quantity_on_hand,reason` | HTTP 202; operation completes; stock and stock movement update | Pending |
| OPS-02 | CSV with unknown SKU | Import a CSV containing one valid and one unknown SKU | Operation fails; no row is applied | Pending |
| OPS-03 | Inventory with reserved/damaged units | Import a quantity below reserved + damaged | Operation fails atomically | Pending |
| OPS-04 | Seller owner with inventory.view | Request inventory export, poll operation, download file | Private CSV contains only that seller's inventory | Pending |
| OPS-05 | Two seller accounts | Attempt to view/download another seller's operation | 404; no data disclosure | Pending |
| OPS-06 | Inventory threshold configured | Adjust stock from above to at/below threshold | Active seller members receive in-app low-stock notification | Pending |
| OPS-07 | Customer order with seller fulfilment | Change seller order status | Customer receives in-app status notification | Pending |
| OPS-08 | MySQL staging DB and mysqldump | Run `php artisan marketplace:db-backup` | SQL backup created in private storage | Pending |
| OPS-09 | Disposable MySQL database | Restore a backup and compare key records | Restore succeeds and key relationships match | Pending |
| OPS-10 | Queue worker running | Dispatch inventory import/export | Queue processes job; failed jobs are visible | Pending |
| OPS-11 | Operations command | Run `php artisan marketplace:ops-status` | DB, migrations, queue, failed jobs and low-stock status are reported | Pending |
| UX-01 | Frontend build available | Review keyboard, contrast, mobile, loading/empty/error states | Record frontend-specific results; not testable from this backend ZIP | Blocked: frontend absent |


## Admin listings and dialogs

Use the disposable SQLite harness with array mail and synthetic records. Run `py -3.13 -B tests/admin_browser.py` after building assets. For HTTPS use `tests/visit_browser.py` with QA_OPENSSL set to Git's OpenSSL executable and QA_SCREENSHOTS pointing to a private capture directory. Run QA_JOURNEY=matrix, QA_OPERATIONS_REPORTS=1 and QA_FINANCE_ONLY=1 in separate processes with only the relevant journey flag set.

- [ ] At 390, 768, 1024, 1440 and 1920 px, compare the matrix in ADMIN_MANAGEMENT_IMPLEMENTATION_REPORT.md with the screenshots. Tab into wide tables and scroll to the last action without moving the page.
- [ ] Check populated, empty and permission-limited rows. Exercise long names, sorting, page size, second-page filters, export scope, validation and focus on the first invalid field.
- [ ] Compare available units, on-hand, reservations, damage and the movement history for two distinct sellers. Verify a restricted account cannot access protected links or corrections.
- [ ] Open Products, More actions and View details. Check Escape and focus return. Check outside click, keyboard cycling, selected-file dismissal, confirmation cancellation and duplicate submission prevention on import.
- [ ] Review seller and customer controls, staff permissions, case history, ledger and payout masking with synthetic data only. Never connect this run to a provider.
